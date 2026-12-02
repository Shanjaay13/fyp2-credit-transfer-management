<?php

namespace App\Services;

use App\Models\Application;
use App\Models\ExemptionAssessment;
use App\Models\ExemptionAssessmentRow;
use App\Models\Program;
use App\Models\StudyPlan;
use Illuminate\Support\Collection;

class ExemptionWorksheet
{
    public function data(Application $a, ?ExemptionAssessment $assessment): array
    {
        $template = json_decode(file_get_contents(base_path('docs/templates/exemption-layout.json')), true);
        $values = array_map(fn ($c) => $c['value'], $template['cells']);
        $studyPeriod = implode(' to ', array_filter([$assessment?->study_from, $assessment?->study_to]));
        $values = array_merge($values, ['A7' => Program::where('code', $a->program_code)->value('name') ?? $a->program_code, 'A8' => '', 'C10' => ': '.($assessment?->form_reference ?? 'Not yet assessed'), 'C11' => ': '.$a->name, 'H11' => $a->intake, 'C12' => ': '.$a->source_institution, 'C13' => ': '.$a->source_qualification, 'C14' => ': '.$studyPeriod, 'C15' => ': '.str_replace('_', ' ', $assessment?->prior_study_status ?? ''), 'C16' => ': '.($assessment?->source_cgpa ?? ''), 'A71' => 'Name: '.($assessment?->reviewer?->name ?? ''), 'A72' => 'Designation: Academic assessor', 'A73' => 'Date: '.($assessment?->reviewed_at?->format('d M Y') ?? ''), 'E71' => 'Name:', 'E72' => 'Designation:', 'E73' => 'Date:', 'I71' => 'Name:', 'I73' => 'Date:']);
        $rotation = app(IntakeRotation::class);
        $group = preg_match('/^Intake ([A-Z0-9_-]+)$/', $a->intake_type, $match) ? $match[1] : null;
        $home = $assessment?->plan ?? ($group ? $rotation->template($a->program_code, $a->intake, $group) : null);
        $homeModules = $home?->modules ?? collect();
        $catalogue = $this->catalogue($a, $home);
        $compulsory = $catalogue->filter(fn ($entry) => preg_match('/^MPU/i', $entry['module']->module_code)
            || str_contains(strtoupper($entry['module']->classification?->name ?? ''), 'MPU'));
        $modules = $catalogue->diffKeys($compulsory);
        $values = array_replace($values, $this->moduleCells($modules->take(40), $assessment, 20, 40));
        $mpuValues = $this->moduleCells($compulsory->take(8), $assessment, 4, 8);
        $recommended = $assessment?->rows?->where('decision', 'recommend') ?? collect();
        $values['A8'] = $assessment ? ucfirst($assessment->status).' assessment · Version '.$assessment->version : '';
        $values['A63'] = 'Recommended Exemption Credit:';
        $values['C61'] = $recommended->where('exempted_credits', '>', 0)->unique('module_id')->count();
        $values['C63'] = (float) $recommended->sum('exempted_credits');
        $values['H61'] = $home ? (float) ($home->requiredCreditTotal() ?: $homeModules->sum('credit_hours')) : '';
        $values['H62'] = '';
        $values['H63'] = '';

        $detailRows = [['Prior module code', 'Prior module title', 'Original grade', 'Original grade scale', 'Original credits',
            'RU module', 'Decision', 'Recommended credits for mapping', 'Rationale']];
        foreach ($assessment?->rows ?? [] as $row) {
            foreach (ExemptionAssessmentRow::sources($row->toArray()) as $index => $source) {
                $detailRows[] = [$source['source_code'], $source['source_title'], $source['source_grade'] ?? '',
                    $source['source_scale'] ?? '', ($source['source_credits'] ?? 0) > 0 ? (float) $source['source_credits'] : '',
                    $row->module?->module_code ?? 'Unmapped', ucfirst($row->decision),
                    $index === 0 ? (float) $row->exempted_credits : '', $row->rationale];
            }
        }
        $overflow = $modules->skip(40)->concat($compulsory->skip(8));
        $extraSheets = [];
        if (count($detailRows) > 1) {
            $extraSheets['Transcript and mappings'] = $detailRows;
        }
        if ($overflow->isNotEmpty()) {
            $extraSheets['Additional RU modules'] = $overflow->map(fn ($entry) => [
                $entry['module']->module_code, $entry['module']->module_name, (float) $entry['module']->credit_hours,
                $entry['groups']->implode(', '), $entry['home'] ? 'Receiving curriculum' : 'Other intake only',
            ])->prepend(['RU module code', 'RU module title', 'Credits', 'Intake groups', 'Curriculum'])->all();
        }
        $covered = [];
        $spans = [];
        foreach (array_merge($template['merges'], array_map(fn ($r) => 'C'.$r.':F'.$r, range(10, 16)), array_map(fn ($r) => 'A'.$r.':B'.$r, range(10, 16)), ['H11:L11', 'A61:B61', 'A63:B63', 'A66:D66', 'E66:H66', 'I66:L66', 'A71:D71', 'E71:H71', 'I71:L71', 'A72:D72', 'E72:H72', 'I72:L72', 'A73:D73', 'E73:H73', 'I73:L73']) as $merge) {
            preg_match('/([A-Z]+)(\d+):([A-Z]+)(\d+)/', $merge, $m);
            $first = $m[1].$m[2];
            $spans[$first] = ['cols' => ord($m[3]) - ord($m[1]) + 1, 'rows' => (int) $m[4] - (int) $m[2] + 1];
            for ($r = (int) $m[2]; $r <= (int) $m[4]; $r++) {
                for ($c = ord($m[1]); $c <= ord($m[3]); $c++) {
                    if (chr($c).$r !== $first) {
                        $covered[chr($c).$r] = true;
                    }
                }
            }
        }

        return compact('template', 'values', 'mpuValues', 'extraSheets', 'catalogue', 'spans', 'covered', 'assessment', 'a');
    }

    private function catalogue(Application $case, ?StudyPlan $home): Collection
    {
        $rotation = app(IntakeRotation::class);
        $alternates = StudyPlan::where('program_code', $case->program_code)->where('publication_status', 'published')->where('is_active', true)
            ->latest('updated_at')->latest('id')->get()->filter(fn (StudyPlan $plan) => in_array($plan->intakeKey(), ['A', 'B'], true))
            ->unique(fn (StudyPlan $plan) => $plan->intakeKey())
            ->map(fn (StudyPlan $plan) => $rotation->template($case->program_code, $case->intake, $plan->intakeKey()) ?? $plan)
            ->reject(fn (StudyPlan $plan) => $plan->intakeKey() === $home?->intakeKey());
        $plans = $home ? $alternates->prepend($home) : $alternates;
        $plans->each(fn (StudyPlan $plan) => $plan->loadMissing(['modules.prerequisite', 'modules.classification']));

        $catalogue = collect();
        foreach ($plans as $plan) {
            foreach ($plan->modules->sortBy('pivot.semester_no') as $module) {
                $code = mb_strtoupper($module->module_code);
                if (! $catalogue->has($code)) {
                    $catalogue[$code] = ['module' => $module, 'home' => $plan->id === $home?->id, 'groups' => collect()];
                }
                $catalogue[$code]['groups']->push($plan->intakeKey());
            }
        }

        return $catalogue;
    }

    private function moduleCells(Collection $modules, ?ExemptionAssessment $assessment, int $start, int $capacity): array
    {
        $values = [];
        $modules = $modules->values();
        for ($offset = 0; $offset < $capacity; $offset++) {
            $line = $start + $offset;
            foreach (str_split('ABDEHIJK') as $column) {
                $values[$column.$line] = '';
            }
            $entry = $modules->get($offset);
            if (! $entry) {
                continue;
            }

            $module = $entry['module'];
            $mapping = $assessment?->rows->firstWhere('module_id', $module->id);
            $sources = $mapping ? collect(ExemptionAssessmentRow::sources($mapping->toArray())) : collect();
            $prerequisites = $module->pivot->prerequisites !== null
                ? (json_decode($module->pivot->prerequisites, true) ?? [])
                : ($module->prerequisite ? [$module->prerequisite->module_code] : []);
            $values['A'.$line] = $offset + 1;
            $values['B'.$line] = $module->module_code.' · '.$module->module_name.($prerequisites ? ' ('.implode(', ', $prerequisites).')' : '');
            $values['D'.$line] = (float) $module->credit_hours;
            $values['E'.$line] = $sources->map(fn ($source) => $source['source_code'].' · '.$source['source_title'])->implode("\n");
            $values['H'.$line] = $sources->map(fn ($source) => $source['source_grade'] ?? '')->implode("\n");
            $values['I'.$line] = $sources->isNotEmpty() ? (float) $sources->sum('source_credits') : '';
            $values['J'.$line] = $mapping?->decision === 'recommend' ? (float) $mapping->exempted_credits : '';
            $groups = 'Intake '.$entry['groups']->implode(' / ');
            $values['K'.$line] = implode("\n", array_filter([
                $groups.($entry['home'] ? '' : ' only · outside receiving curriculum'),
                $mapping ? ucfirst($mapping->decision).' · '.$mapping->mapped_grade : '',
                $sources->count() > 1 ? 'Combined credits: '.$sources->pluck('source_credits')->implode(' + ') : '',
                $mapping?->rationale,
            ]));
        }

        return $values;
    }

    private const SHEET_NS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    private const OFFICE_REL_NS = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    public function xlsx(array $data): string
    {
        $path = tempnam(sys_get_temp_dir(), 'exemption-');
        try {
            $zip = new \ZipArchive;
            if (! copy(base_path('docs/templates/rpl-exemption-assessment-blank.xlsx'), $path) || $zip->open($path) !== true) {
                throw new \RuntimeException('The exemption workbook template could not be opened.');
            }
            $this->writeCells($zip, 1, $data['values']);
            if (isset($data['mpuValues'])) {
                $this->writeCells($zip, 2, $data['mpuValues']);
            }

            $workbook = $this->xml($zip, 'xl/workbook.xml');
            $relationships = $this->xml($zip, 'xl/_rels/workbook.xml.rels');
            $types = $this->xml($zip, '[Content_Types].xml');
            foreach (iterator_to_array($workbook->getElementsByTagNameNS('http://schemas.openxmlformats.org/markup-compatibility/2006', 'AlternateContent')) as $location) {
                $location->parentNode->removeChild($location);
            }
            foreach ([$relationships, $types] as $part) {
                foreach (iterator_to_array($part->documentElement->childNodes) as $node) {
                    if ($node instanceof \DOMElement && (str_ends_with($node->getAttribute('Target'), 'calcChain.xml')
                        || str_ends_with($node->getAttribute('PartName'), 'calcChain.xml'))) {
                        $part->documentElement->removeChild($node);
                    }
                }
            }
            $zip->deleteName('xl/calcChain.xml');

            $index = 3;
            foreach ($data['extraSheets'] ?? [] as $name => $rows) {
                $relId = 'rIdSheet'.$index;
                $sheet = $workbook->createElementNS(self::SHEET_NS, 'sheet');
                $sheet->setAttribute('name', $name);
                $sheet->setAttribute('sheetId', (string) $index);
                $sheet->setAttributeNS(self::OFFICE_REL_NS, 'r:id', $relId);
                $workbook->getElementsByTagNameNS(self::SHEET_NS, 'sheets')->item(0)->appendChild($sheet);
                $relationship = $relationships->createElementNS($relationships->documentElement->namespaceURI, 'Relationship');
                $relationship->setAttribute('Id', $relId);
                $relationship->setAttribute('Type', self::OFFICE_REL_NS.'/worksheet');
                $relationship->setAttribute('Target', 'worksheets/sheet'.$index.'.xml');
                $relationships->documentElement->appendChild($relationship);
                $override = $types->createElementNS($types->documentElement->namespaceURI, 'Override');
                $override->setAttribute('PartName', '/xl/worksheets/sheet'.$index.'.xml');
                $override->setAttribute('ContentType', 'application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml');
                $types->documentElement->appendChild($override);
                $zip->addFromString('xl/worksheets/sheet'.$index.'.xml', $this->detailSheet($rows));
                $index++;
            }
            $zip->addFromString('xl/workbook.xml', $workbook->saveXML());
            $zip->addFromString('xl/_rels/workbook.xml.rels', $relationships->saveXML());
            $zip->addFromString('[Content_Types].xml', $types->saveXML());
            $zip->close();

            return file_get_contents($path);
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    private function xml(\ZipArchive $zip, string $part): \DOMDocument
    {
        $document = new \DOMDocument;
        $document->loadXML($zip->getFromName($part), LIBXML_NONET);

        return $document;
    }

    private function writeCells(\ZipArchive $zip, int $index, array $values): void
    {
        $part = 'xl/worksheets/sheet'.$index.'.xml';
        $document = $this->xml($zip, $part);
        $xpath = new \DOMXPath($document);
        $xpath->registerNamespace('s', self::SHEET_NS);
        foreach ($xpath->query('//s:sheetData/s:row/s:c') as $cell) {
            $coordinate = $cell->getAttribute('r');
            if (! array_key_exists($coordinate, $values)) {
                continue;
            }
            $value = $values[$coordinate];
            $this->putValue($cell, $value);
            if (is_string($value) && str_contains($value, "\n")) {
                $row = $cell->parentNode;
                $row->setAttribute('ht', (string) min(400, max((float) $row->getAttribute('ht'), 17 * (substr_count($value, "\n") + 1))));
                $row->setAttribute('customHeight', '1');
            }
        }
        $zip->addFromString($part, $document->saveXML());
    }

    private function putValue(\DOMElement $cell, mixed $value): void
    {
        $document = $cell->ownerDocument;
        while ($cell->firstChild) {
            $cell->removeChild($cell->firstChild);
        }
        $cell->removeAttribute('t');
        if (is_int($value) || is_float($value)) {
            $cell->appendChild($document->createElementNS(self::SHEET_NS, 'v', (string) $value));

            return;
        }
        if ($value === '' || $value === null) {
            return;
        }
        $cell->setAttribute('t', 'inlineStr');
        $inline = $document->createElementNS(self::SHEET_NS, 'is');
        $text = $document->createElementNS(self::SHEET_NS, 't');
        $text->setAttributeNS('http://www.w3.org/XML/1998/namespace', 'xml:space', 'preserve');
        $text->appendChild($document->createTextNode(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string) $value)));
        $inline->appendChild($text);
        $cell->appendChild($inline);
    }

    private function detailSheet(array $rows): string
    {
        $document = new \DOMDocument('1.0', 'UTF-8');
        $sheet = $document->appendChild($document->createElementNS(self::SHEET_NS, 'worksheet'));
        $columns = $sheet->appendChild($document->createElementNS(self::SHEET_NS, 'cols'));
        foreach ([22, 46, 20, 22, 18, 24, 22, 34, 80] as $index => $width) {
            $column = $columns->appendChild($document->createElementNS(self::SHEET_NS, 'col'));
            $column->setAttribute('min', (string) ($index + 1));
            $column->setAttribute('max', (string) ($index + 1));
            $column->setAttribute('width', (string) $width);
            $column->setAttribute('customWidth', '1');
        }
        $body = $sheet->appendChild($document->createElementNS(self::SHEET_NS, 'sheetData'));
        foreach ($rows as $index => $values) {
            $row = $body->appendChild($document->createElementNS(self::SHEET_NS, 'row'));
            $row->setAttribute('r', (string) ($index + 1));
            foreach ($values as $column => $value) {
                $cell = $row->appendChild($document->createElementNS(self::SHEET_NS, 'c'));
                $cell->setAttribute('r', chr(65 + $column).($index + 1));
                $this->putValue($cell, $value);
            }
        }

        return $document->saveXML();
    }
}
