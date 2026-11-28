<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;

class ExternalPloReader
{
    /** SELECT-only reader matching the lecturer-supplied comprumy_plo schema. */
    public function read(array &$warnings): array
    {
        $db = DB::connection('plo_source');
        foreach ([
            'students' => ['id','student_id'],
            'modules' => ['id','module_code','semester_id'],
            'semesters' => ['id','name'],
            'assessments' => ['id','module_id','weightage','is_final'],
            'results' => ['std_id','assessment_id','o_marks','w_marks'],
        ] as $table => $columns) {
            if (!$db->getSchemaBuilder()->hasColumns($table, $columns)) throw new RuntimeException('The external PLO schema does not match the lecturer export.');
        }
        $students = $db->table('students')->select('id','student_id')->get();
        $modules = $db->table('modules')->leftJoin('semesters', 'modules.semester_id', '=', 'semesters.id')
            ->select('modules.id', 'modules.module_code', 'semesters.name as semester')->get()->keyBy('id');
        $assessments = $db->table('assessments')->select('id','module_id','weightage','is_final')->get()->groupBy('module_id');
        $results = $db->table('results')->select('std_id','assessment_id','o_marks','w_marks')->get()->groupBy('std_id');
        $payload = [];
        foreach ($students as $student) {
            $marks = $results->get($student->id, collect());
            $rows = [];
            foreach ($assessments as $moduleId => $expected) {
                $attempt = $marks->whereIn('assessment_id', $expected->pluck('id'));
                if ($attempt->isEmpty()) continue;
                if ($attempt->count() !== $attempt->unique('assessment_id')->count()) throw new RuntimeException('Duplicate PLO assessment marks require correction.');
                if ($attempt->count() !== $expected->count() || $attempt->contains(fn ($r) => $r->o_marks === null || $r->w_marks === null)) {
                    $warnings[] = 'An incomplete PLO assessment set was skipped; missing marks were not treated as zero.';
                    continue;
                }
                if ((int) $expected->sum('weightage') !== 100) {
                    $warnings[] = 'A PLO module has assessment weights that do not total 100; it was skipped.';
                    continue;
                }
                $module = $modules->get($moduleId);
                if (!$module || !$module->semester) { $warnings[] = 'A PLO result has no module or semester mapping; it was skipped.'; continue; }
                $courseWeight = $courseWeighted = $finalWeight = $finalWeighted = 0.0;
                foreach ($expected as $assessment) {
                    $result = $attempt->firstWhere('assessment_id', $assessment->id);
                    $raw = (float) $result->o_marks;
                    $weighted = (float) $result->w_marks;
                    if ($raw < 0 || $raw > 100 || abs($weighted - $raw * $assessment->weightage / 100) > 0.05) {
                        throw new RuntimeException('PLO raw and weighted marks disagree. No results were imported.');
                    }
                    if ($assessment->is_final) { $finalWeight += $assessment->weightage; $finalWeighted += $weighted; }
                    else { $courseWeight += $assessment->weightage; $courseWeighted += $weighted; }
                }
                $rows[] = [
                    'module_code' => $module->module_code, 'completion_semester' => $module->semester,
                    'coursework_weightage' => $courseWeight, 'coursework_weighted' => $courseWeighted,
                    'final_raw' => $finalWeight ? $finalWeighted / $finalWeight * 100 : 0,
                    'final_weighted' => $finalWeighted, 'has_final_exam' => $finalWeight > 0,
                ];
            }
            $payload[] = ['student_id' => $student->student_id, 'results' => $rows];
        }
        return $payload;
    }
}
