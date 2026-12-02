<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Process;
use ZipArchive;

/** Reads values and merged/date headers without executing formulas, links or macros. */
class CurriculumWorkbookReader
{
    public function read(string $path, string $extension): array
    {
        if (strtolower($extension) === 'pdf') {
            return $this->pdf($path);
        }
        if (in_array(strtolower($extension), ['csv', 'txt'], true)) {
            $h = fopen($path, 'rb');
            $rows = [];
            while (($r = fgetcsv($h, 0, ',', '"', '')) !== false) {
                if (count($rows) >= 10000) {
                    $this->fail('At most 10,000 rows are supported.');
                }
                $rows[] = $r;
            } fclose($h);
            if (isset($rows[0][0])) {
                $rows[0][0] = preg_replace('/^\xEF\xBB\xBF/', '', $rows[0][0]);
            }

            return [['name' => 'CSV', 'rows' => $rows, 'merges' => []]];
        }
        $z = $this->openOfficeArchive($path);
        try {
            $shared = [];
            if ($s = $z->getFromName('xl/sharedStrings.xml')) {
                foreach ($this->xml($s)->xpath('//*[local-name()="si"]') as $x) {
                    $shared[] = implode('', array_map('strval', $x->xpath('.//*[local-name()="t"]')));
                }
            }
            $styles = [];
            if ($s = $z->getFromName('xl/styles.xml')) {
                $x = $this->xml($s);
                $custom = [];
                foreach ($x->xpath('//*[local-name()="numFmt"]') as $f) {
                    $custom[(int) $f['numFmtId']] = (string) $f['formatCode'];
                }
                foreach ($x->xpath('//*[local-name()="cellXfs"]/*[local-name()="xf"]') as $i => $f) {
                    $id = (int) $f['numFmtId'];
                    $fmt = $custom[$id] ?? '';
                    $styles[$i] = in_array($id, range(14, 22)) || preg_match('/[ymd]/i', preg_replace('/"[^"]*"|\[[^\]]*\]/', '', $fmt));
                }
            }
            $rels = [];
            foreach ($this->xml($z->getFromName('xl/_rels/workbook.xml.rels') ?: '')->xpath('//*[local-name()="Relationship"]') as $rel) {
                if ((string) $rel['TargetMode'] === 'External') {
                    continue;
                }
                $t = (string) $rel['Target'];
                $rels[(string) $rel['Id']] = str_starts_with($t, '/') ? ltrim($t, '/') : 'xl/'.$t;
            }
            $book = $this->xml($z->getFromName('xl/workbook.xml') ?: '');
            $date1904 = (string) ($book->xpath('//*[local-name()="workbookPr"]')[0]['date1904'] ?? '') === '1';
            $sheets = [];
            foreach ($book->xpath('//*[local-name()="sheets"]/*[local-name()="sheet"]') as $sheet) {
                if (count($sheets) >= 30) {
                    $this->fail('At most 30 worksheets are supported.');
                }
                $id = (string) $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
                $name = $rels[$id] ?? '';
                if (! $name || str_contains($name, '..')) {
                    $this->fail('Unsupported worksheet relationship.');
                }
                $xml = $this->xml($z->getFromName($name) ?: '');
                $rows = [];
                $merges = [];
                foreach ($xml->xpath('//*[local-name()="row"]') as $row) {
                    $rn = (int) $row['r'];
                    if ($rn < 1 || $rn > 10000) {
                        $this->fail('Worksheet row limit exceeded.');
                    }
                    $values = [];
                    foreach ($row->xpath('./*[local-name()="c"]') as $c) {
                        $col = $this->column(preg_replace('/\d/', '', (string) $c['r']));
                        if ($col < 0 || $col > 255) {
                            $this->fail('Worksheet column limit exceeded.');
                        }
                        $v = (string) ($c->xpath('./*[local-name()="v"]')[0] ?? '');
                        $type = (string) $c['t'];
                        if ($c->xpath('./*[local-name()="f"]')) {
                            // Read the supplied cached value only; never execute a workbook formula.
                            // Totals are checked independently against the reviewed module rows.
                            $v = $v !== '' ? $v : '[formula without cached value]';
                        } elseif ($type === 's') {
                            $v = $shared[(int) $v] ?? '';
                        } elseif ($type === 'inlineStr') {
                            $v = implode('', array_map('strval', $c->xpath('.//*[local-name()="t"]')));
                        } elseif (is_numeric($v) && ($styles[(int) $c['s']] ?? false)) {
                            $v = (new \DateTimeImmutable($date1904 ? '1904-01-01' : '1899-12-30'))->modify('+'.(int) $v.' days')->format('Y-m');
                        }
                        $values[$col] = trim($v);
                    }
                    $rows[$rn - 1] = $values;
                }
                foreach ($xml->xpath('//*[local-name()="mergeCell"]') as $m) {
                    if (preg_match('/^([A-Z]+)(\d+):([A-Z]+)(\d+)$/', (string) $m['ref'], $a)) {
                        $l = $this->column($a[1]);
                        $r = $this->column($a[3]);
                        $top = (int) $a[2] - 1;
                        $bottom = (int) $a[4] - 1;
                        if ($bottom > 9999 || $r > 255) {
                            $this->fail('Merged range exceeds import limits.');
                        }
                        $merges[] = (string) $m['ref'];
                        // Horizontal date headers belong to every column in the merged term.
                        if ($top === $bottom && preg_match('/^\d{4}-\d{2}$/', $rows[$top][$l] ?? '')) {
                            for ($j = $l; $j <= $r; $j++) {
                                $rows[$top][$j] = $rows[$top][$l];
                            }
                        }
                    }
                }
                ksort($rows);
                $columns = [];
                foreach ($xml->xpath('//*[local-name()="cols"]/*[local-name()="col"]') as $col) {
                    $columns[] = ['min' => (int) $col['min'], 'max' => (int) $col['max'], 'width' => (float) $col['width']];
                }
                $sheets[] = ['name' => (string) $sheet['name'], 'rows' => $rows, 'merges' => $merges, 'columns' => $columns];
            }

            return $sheets;
        } finally {
            $z->close();
        }
    }

    /** Render the document body as escaped paragraphs and table rows in the evidence preview. */
    public function wordPreview(string $path): array
    {
        $archive = $this->openOfficeArchive($path);
        try {
            $xml = $this->xml($archive->getFromName('word/document.xml') ?: '');
            $body = $xml->xpath('/*[local-name()="document"]/*[local-name()="body"]');
            if (! $body) {
                $this->fail('This Word file has no readable document body.');
            }
            $text = fn ($element) => implode('', array_map('strval', $element->xpath('.//*[local-name()="t"]')));
            $rows = [];
            foreach ($body[0]->xpath('./*[local-name()="p" or local-name()="tbl"]') as $block) {
                if ($block->getName() === 'p') {
                    $rows[] = [$text($block)];
                } else {
                    foreach ($block->xpath('./*[local-name()="tr"]') as $row) {
                        $rows[] = array_map($text, $row->xpath('./*[local-name()="tc"]'));
                        if (count($rows) > 150) {
                            break;
                        }
                    }
                }
                if (count($rows) > 150) {
                    break;
                }
            }

            return [['name' => 'Word document', 'rows' => $rows]];
        } finally {
            $archive->close();
        }
    }

    private function openOfficeArchive(string $path): ZipArchive
    {
        $archive = new ZipArchive;
        if ($archive->open($path) !== true) {
            $this->fail('The Office document could not be opened.');
        }
        $total = 0;
        for ($i = 0; $i < $archive->numFiles; $i++) {
            $total += $archive->statIndex($i)['size'];
            if ($total > 40 * 1024 * 1024) {
                $archive->close();
                $this->fail('Expanded Office document exceeds 40 MB.');
            }
        }

        return $archive;
    }

    private function pdf(string $path): array
    {
        $bin = config('curriculum.pdftotext_binary', 'pdftotext');
        try {
            $p = new Process([$bin, '-f', '1', '-l', '50', '-layout', '-enc', 'UTF-8', $path, '-']);
            $p->setTimeout(20);
            $p->mustRun();
            $text = $p->getOutput();
        } catch (\Throwable $e) {
            try {
                $p = new Process([config('curriculum.pdf_python', 'python3'), base_path('tools/extract_curriculum_pdf.py'), $path]);
                $p->setTimeout(20);
                $p->mustRun();
                $text = $p->getOutput();
            } catch (\Throwable $fallback) {
                $this->fail('PDF extraction is unavailable or the PDF is protected. Install Poppler, or configure CURRICULUM_PDF_PYTHON with tools/requirements-curriculum.txt; the original XLSX also works.');
            }
        }
        if (strlen(trim($text)) < 40) {
            $this->fail('This PDF has no usable text. Upload the original workbook or an OCR searchable PDF.');
        }
        // Searchable table PDFs preserve columns separated by pipes, tabs or layout spaces.
        $rows = [];
        foreach (preg_split('/\R/', $text) as $line) {
            if (trim($line) !== '') {
                $rows[] = array_map('trim', preg_split('/\s*\|\s*|\t+| {2,}/', trim($line)));
            }
        }

        return [['name' => 'PDF extracted table', 'rows' => $rows, 'merges' => []]];
    }

    private function column(string $ref): int
    {
        $n = 0;
        foreach (str_split($ref) as $c) {
            $n = $n * 26 + ord($c) - 64;
        }

        return $n - 1;
    }

    private function xml(string $s): \SimpleXMLElement
    {
        if (! $s || stripos($s, '<!DOCTYPE') !== false || stripos($s, '<!ENTITY') !== false) {
            $this->fail('Unsupported workbook XML.');
        }
        $old = libxml_use_internal_errors(true);
        try {
            $x = simplexml_load_string($s, \SimpleXMLElement::class, LIBXML_NONET);
            if ($x === false) {
                $this->fail('Invalid workbook XML.');
            }

            return $x;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($old);
        }
    }

    private function fail(string $s): never
    {
        throw ValidationException::withMessages(['file' => $s]);
    }
}
