<?php

namespace App\Services;

use App\Models\Application;
use App\Models\ExemptionAssessment;
use App\Models\Program;

class ExemptionWorksheet
{
    public function data(Application $a, ?ExemptionAssessment $assessment): array
    {
        $template = json_decode(file_get_contents(base_path('docs/templates/exemption-layout.json')), true);
        $values = array_map(fn ($c) => $c['value'], $template['cells']);
        $values = array_merge($values, ['A7' => Program::where('code', $a->program_code)->value('name') ?? $a->program_code, 'A8' => '', 'C10' => ': '.($assessment?->form_reference ?? 'Not yet assessed'), 'C11' => ': '.$a->name, 'H11' => $a->intake, 'C12' => ': '.$a->source_institution, 'C13' => ': '.$a->source_qualification, 'C14' => ': '.($assessment?->study_from ?? '').' to '.($assessment?->study_to ?? ''), 'C15' => ': '.str_replace('_', ' ', $assessment?->prior_study_status ?? ''), 'C16' => ': '.($assessment?->source_cgpa ?? ''), 'A71' => 'Name: '.($assessment?->reviewer?->name ?? ''), 'A72' => 'Designation: Academic assessor', 'A73' => 'Date: '.($assessment?->reviewed_at?->format('d M Y') ?? ''), 'E71' => 'Name:', 'E72' => 'Designation:', 'E73' => 'Date:', 'I71' => 'Name:', 'I73' => 'Date:']);
        $modules = $assessment?->plan?->modules ?? collect();
        abort_if($modules->count() > 40, 422, 'This supplied form has 40 module slots. A larger approved course template is required; no modules were omitted.');
        foreach ($modules->sortBy('pivot.semester_no')->values() as $i => $module) {
            $r = 20 + $i;
            $rows = $assessment->rows->where('module_id', $module->id);
            $values['A'.$r] = $i + 1;
            $pre = $module->pivot->prerequisites !== null ? (json_decode($module->pivot->prerequisites, true) ?? []) : ($module->prerequisite ? [$module->prerequisite->module_code] : []);
            $values['B'.$r] = $module->module_code.' · '.$module->module_name.($pre ? ' ('.implode(', ', $pre).')' : '');
            $values['D'.$r] = $module->credit_hours;
            $values['E'.$r] = $rows->map(fn ($x) => $x->source_code.' · '.$x->source_title)->implode("\n");
            $values['H'.$r] = $rows->pluck('source_grade')->implode("\n");
            $values['I'.$r] = $rows->isNotEmpty() ? $rows->sum('source_credits') : '';
            $values['J'.$r] = $rows->isNotEmpty() ? $rows->where('decision', 'recommend')->sum('exempted_credits') : '';
            $values['K'.$r] = $rows->map(fn ($x) => $x->decision.'; '.$x->mapped_grade.'; '.$x->rationale)->implode("\n");
        }
        $recommended = $assessment?->rows?->where('decision', 'recommend') ?? collect();
        $values['C61'] = $recommended->where('exempted_credits', '>', 0)->unique('module_id')->count();
        $values['C63'] = $recommended->sum('exempted_credits');
        $values['H61'] = $modules->sum('credit_hours');
        $values['H62'] = '';
        $values['H63'] = '';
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

        return compact('template', 'values', 'spans', 'covered', 'assessment', 'a');
    }

    public function xlsx(array $data): string
    {
        $path = tempnam(sys_get_temp_dir(), 'exemption-');
        copy(base_path('docs/templates/exemption-layout.xlsx'), $path);
        $z = new \ZipArchive;
        $z->open($path);
        $xml = new \DOMDocument;
        $xml->loadXML($z->getFromName('xl/worksheets/sheet1.xml'), LIBXML_NONET);
        $xp = new \DOMXPath($xml);
        $xp->registerNamespace('s', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        foreach ($xp->query('//s:sheetData/s:row/s:c') as $cell) {
            $ref = $cell->getAttribute('r');
            if (! array_key_exists($ref, $data['values'])) {
                continue;
            }while ($cell->firstChild) {
                $cell->removeChild($cell->firstChild);
            }$cell->setAttribute('t', 'inlineStr');
            $is = $xml->createElementNS('http://schemas.openxmlformats.org/spreadsheetml/2006/main', 'is');
            $t = $xml->createElementNS('http://schemas.openxmlformats.org/spreadsheetml/2006/main', 't');
            $t->appendChild($xml->createTextNode((string) $data['values'][$ref]));
            $is->appendChild($t);
            $cell->appendChild($is);
        }$z->addFromString('xl/worksheets/sheet1.xml', $xml->saveXML());
        $z->close();
        $bytes = file_get_contents($path);
        unlink($path);

        return $bytes;
    }
}
