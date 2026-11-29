<?php

namespace App\Services;

use App\Models\Assessment;
use App\Models\Result;
use App\Models\Student;

class AnalysisService
{
    public static function calculateGrades($module)
    {
        // Grading scheme
        $grading_scheme = [
            'A+' => ['min' => 90, 'max' => 100],
            'A'  => ['min' => 80, 'max' => 89.99],
            'A-' => ['min' => 75, 'max' => 79.99],
            'B+' => ['min' => 70, 'max' => 74.99],
            'B'  => ['min' => 65, 'max' => 69.99],
            'B-' => ['min' => 60, 'max' => 64.99],
            'C+' => ['min' => 55, 'max' => 59.99],
            'C'  => ['min' => 50, 'max' => 54.99],
            'F'  => ['min' => 0,  'max' => 49.99],
        ];

        $grades = array_fill_keys(array_keys($grading_scheme), 0);

        // Coursework weightage (non-final)
        $courseworkWeightage = $module->assessments->where('is_final', 0)->sum('weightage');

        // Get all students in this module
        $students = Student::select('students.id', 'students.student_id')
            ->join('results', 'students.id', '=', 'results.std_id')
            ->join('assessments', 'results.assessment_id', '=', 'assessments.id')
            ->where('assessments.module_id', $module->id)
            ->groupBy('students.id', 'students.student_id')
            ->get();

        foreach ($students as $student) {
            $studentId = $student->id;

            // Coursework total (weighted)
            $coursework_total = Result::join('assessments', 'results.assessment_id', '=', 'assessments.id')
                ->where('results.std_id', $studentId)
                ->where('assessments.module_id', $module->id)
                ->where('assessments.is_final', 0)
                ->sum('results.w_marks');

            // Final exam
            $final_result = Result::join('assessments', 'results.assessment_id', '=', 'assessments.id')
                ->where('results.std_id', $studentId)
                ->where('assessments.module_id', $module->id)
                ->where('assessments.is_final', 1)
                ->selectRaw('SUM(results.o_marks) as raw, SUM(results.w_marks) as weighted')
                ->first();

            $final_marks = $final_result ? $final_result->raw : 0;
            $final_weighted = $final_result ? $final_result->weighted : 0;

            // Total
            $total = $coursework_total + $final_weighted;

            // Pass/Fail enforcement
            if ($total >= 50) {
                if ($final_marks >= 50 && $coursework_total >= ($courseworkWeightage / 2)) {
                    foreach ($grading_scheme as $grade => $range) {
                        if ($total >= $range['min'] && $total <= $range['max']) {
                            $grades[$grade]++;
                            break;
                        }
                    }
                } else {
                    $grades['F']++;
                }
            } else {
                $grades['F']++;
            }
        }

        $total_students = array_sum($grades);
        $passing_students = $total_students - ($grades['F'] ?? 0);
        $passing_rate = $total_students > 0 ? round(($passing_students / $total_students) * 100) : 0;

        return [
            'grading_scheme' => $grading_scheme,
            'grades' => $grades,
            'total_students' => $total_students,
            'passing_rate' => $passing_rate,
        ];
    }
}
