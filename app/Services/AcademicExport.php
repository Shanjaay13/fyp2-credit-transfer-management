<?php

namespace App\Services;

use App\Support\StudentDownload;
use RuntimeException;
use ZipArchive;

class AcademicExport
{
    /** Keep CSV compatibility while offering an actual Excel workbook. */
    public static function respond(callable $callback, string $filename, array $headers, array $columnWidths = [])
    {
        if (request('format') !== 'xlsx') {
            return response()->stream($callback, 200, $headers);
        }
        ob_start();
        try {
            $callback();
            $csv = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        $stream = fopen('php://temp', 'w+');
        fwrite($stream, $csv);
        rewind($stream);
        $sheet = '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols>';
        if ($columnWidths) {
            foreach ($columnWidths as $index => $width) {
                $column = $index + 1;
                $sheet .= '<col min="'.$column.'" max="'.$column.'" width="'.(float) $width.'" customWidth="1"/>';
            }
        } else {
            $sheet .= '<col min="1" max="20" width="24" customWidth="1"/>';
        }
        $sheet .= '</cols><sheetData>';
        $rowNo = 0;
        $inMatrix = false;
        while (($row = fgetcsv($stream, 0, ',', '"', '')) !== false) {
            $rowNo++;
            $semesterHeader = count($row) === 7 && in_array($row[2] ?? null, ['Credit', 'Credit hours'], true)
                && str_starts_with($row[0], 'Year ');
            $inMatrix = $semesterHeader || ($inMatrix && $row[0] === '');
            $semesterTotal = $inMatrix && ($row[1] ?? null) === 'Semester total';
            $scheduleTotal = count($row) === 2 && $row[0] === 'Total scheduled credits';
            $sheet .= '<row r="'.$rowNo.'">';
            foreach ($row as $index => $value) {
                $column = '';
                for ($n = $index + 1; $n > 0; $n = intdiv($n - 1, 26)) {
                    $column = chr(65 + ($n - 1) % 26).$column;
                }
                // Inline strings cannot execute spreadsheet formulas from student names.
                $credit = ($inMatrix && $index > 0 && $index % 2 === 0) || ($scheduleTotal && $index === 1);
                $style = $semesterHeader ? 2 : (($semesterTotal || $scheduleTotal) && $credit ? 3 : ($rowNo === 1 || $semesterTotal || $scheduleTotal ? 1 : 0));
                if ($credit && is_numeric($value)) {
                    $sheet .= '<c r="'.$column.$rowNo.'" s="'.$style.'"><v>'.(float) $value.'</v></c>';
                } else {
                    $safe = htmlspecialchars(preg_replace('/[^\P{C}\t\n\r]/u', '', (string) $value), ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    $sheet .= '<c r="'.$column.$rowNo.'" t="inlineStr" s="'.$style.'"><is><t xml:space="preserve">'.$safe.'</t></is></c>';
                }
            }
            $sheet .= '</row>';
        }
        fclose($stream);
        $sheet .= '</sheetData></worksheet>';
        $path = tempnam(sys_get_temp_dir(), 'academic-export-');
        try {
            $zip = new ZipArchive;
            if ($zip->open($path, ZipArchive::OVERWRITE) !== true) throw new RuntimeException('Cannot create Excel export.');
            $zip->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>');
            $zip->addFromString('_rels/.rels', '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
            $zip->addFromString('xl/workbook.xml', '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Academic Report" sheetId="1" r:id="rId1"/></sheets></workbook>');
            $zip->addFromString('xl/_rels/workbook.xml.rels', '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
            $zip->addFromString('xl/styles.xml', <<<'XML'
                <styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
                    <fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>
                    <fills count="4">
                        <fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>
                        <fill><patternFill patternType="solid"><fgColor rgb="FFFFF1C6"/><bgColor indexed="64"/></patternFill></fill>
                        <fill><patternFill patternType="solid"><fgColor rgb="FFDEF0D4"/><bgColor indexed="64"/></patternFill></fill>
                    </fills>
                    <borders count="1"><border/></borders><cellStyleXfs count="1"><xf/></cellStyleXfs>
                    <cellXfs count="4">
                        <xf fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>
                        <xf fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>
                        <xf fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center" wrapText="1"/></xf>
                        <xf fontId="1" fillId="3" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center"/></xf>
                    </cellXfs>
                    <cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>
                </styleSheet>
                XML);
            $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
            $zip->close();
            return response(file_get_contents($path), 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => StudentDownload::disposition(pathinfo($filename, PATHINFO_FILENAME).'.xlsx'),
                'Cache-Control' => 'private, no-store',
            ]);
        } finally {
            if (is_file($path)) unlink($path);
        }
    }
}
