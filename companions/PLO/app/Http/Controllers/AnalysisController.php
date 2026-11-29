<?php

namespace App\Http\Controllers;

use App\Models\Module;
use App\Models\Assessment;
use App\Models\Clo;
use App\Models\Plo;
use App\Models\AssessmentClo;
use App\Models\CloPlo;
use App\Models\Result;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AnalysisController extends Controller
{
    public function show($module_id)
    {
        $lecturerId = Auth::guard('lecturer')->id();

        $module = Module::where('id', $module_id)
            ->where('lect_id', $lecturerId)
            ->firstOrFail();

        // Fetch related data
        $assessments = Assessment::where('module_id', $module_id)->get();
        $clos = Clo::where('module_id', $module_id)->get();
        $plos = Plo::all();

        // Get assessment-CLO mappings
        $assessment_clo_mappings = [];
        $assessmentClos = AssessmentClo::whereIn('assessment_id', $assessments->pluck('id'))->get();
        foreach ($assessmentClos as $mapping) {
            $assessment_clo_mappings[$mapping->assessment_id][] = $mapping->clo_id;
        }

        // Calculate pass rates for each assessment
        $assessment_pass_rates = [];
        foreach ($assessments as $assessment) {
            $total_students = Result::where('assessment_id', $assessment->id)
                ->distinct()
                ->count('std_id');

            $passed_students = Result::where('assessment_id', $assessment->id)
                ->where('o_marks', '>=', 50)
                ->distinct()
                ->count('std_id');

            $pass_rate = $total_students > 0 ? round(($passed_students / $total_students) * 100) : 0;
            $assessment_pass_rates[$assessment->id] = $pass_rate;
        }

        // Calculate CLO achievement
        $clo_achievement = [];
        foreach ($clos as $clo) {
            $total_pass_rate = 0;
            $count = 0;

            foreach ($assessment_clo_mappings as $assessment_id => $clo_ids) {
                if (in_array($clo->id, $clo_ids)) {
                    $total_pass_rate += $assessment_pass_rates[$assessment_id];
                    $count++;
                }
            }

            $clo_achievement[$clo->id] = $count > 0 ? round($total_pass_rate / $count) : 0;
        }

        // Get CLO-PLO mappings
        $clo_plo_mappings = [];
        $cloPlos = CloPlo::whereIn('clo_id', $clos->pluck('id'))->get();
        foreach ($cloPlos as $mapping) {
            $clo_plo_mappings[$mapping->clo_id][] = $mapping->plo_id;
        }

        // Grading scheme
        $grading_scheme = [
            'A+' => ['min' => 90, 'max' => 100],
            'A'  => ['min' => 80, 'max' => 89.99],
            'A-' => ['min' => 75, 'max' => 79.99],
            'B+'  => ['min' => 70, 'max' => 74.99],
            'B'  => ['min' => 65, 'max' => 69.99],
            'B-'  => ['min' => 60, 'max' => 64.99],
            'C+'  => ['min' => 55, 'max' => 59.99],
            'C'  => ['min' => 50, 'max' => 54.99],
            'F'  => ['min' => 0,  'max' => 49.99]
        ];

        $grades = array_fill_keys(array_keys($grading_scheme), 0);

        // Get coursework weightage (sum of all non-final assessments)
        $courseworkWeightage = Assessment::where('module_id', $module_id)
            ->where('is_final', 0)
            ->sum('weightage');

        // Calculate student grades with pass condition enforcement
        $studentTotals = Student::select('students.id', 'students.student_id')
            ->join('results', 'students.id', '=', 'results.std_id')
            ->join('assessments', 'results.assessment_id', '=', 'assessments.id')
            ->where('assessments.module_id', $module_id)
            ->groupBy('students.id', 'students.student_id')
            ->get();

        foreach ($studentTotals as $student) {
            $studentId = $student->id;

            // Get coursework total (weighted marks)
            $coursework_total = Result::join('assessments', 'results.assessment_id', '=', 'assessments.id')
                ->where('results.std_id', $studentId)
                ->where('assessments.module_id', $module_id)
                ->where('assessments.is_final', 0)
                ->sum('results.w_marks');

            // Get final exam
            $final_result = Result::join('assessments', 'results.assessment_id', '=', 'assessments.id')
                ->where('results.std_id', $studentId)
                ->where('assessments.module_id', $module_id)
                ->where('assessments.is_final', 1)
                ->selectRaw('SUM(results.o_marks) as raw, SUM(results.w_marks) as weighted')
                ->first();

            $final_marks = $final_result ? $final_result->raw : 0;
            $final_weighted = $final_result ? $final_result->weighted : 0;

            // Overall total
            $total = $coursework_total + $final_weighted;

            // Apply same logic as Blade (compound pass conditions)
            if ($total >= 50) {
                // Check if both components meet pass requirements
                if ($final_marks >= 50 && $coursework_total >= ($courseworkWeightage / 2)) {
                    // PASS → assign grade normally
                    foreach ($grading_scheme as $grade => $range) {
                        if ($total >= $range['min'] && $total <= $range['max']) {
                            $grades[$grade]++;
                            break;
                        }
                    }
                } else {
                    // FAIL RESUBMIT or FAIL RESIT - assign F grade
                    $grades['F']++;
                }
            } else {
                // FAIL REPEAT - assign F grade
                $grades['F']++;
            }
        }

        $total_students = array_sum($grades);
        $passing_students = $total_students - ($grades['F'] ?? 0);
        $passing_rate = $total_students > 0 ? round(($passing_students / $total_students) * 100) : 0;

        // Calculate overall CLO achievement
        $overall_total_pass_rate = 0;
        $overall_count = 0;
        foreach ($clos as $clo) {
            $total_pass_rate = 0;
            $count = 0;

            foreach ($assessments as $assessment) {
                $show_pass_rate = isset($assessment_clo_mappings[$assessment->id]) &&
                    in_array($clo->id, $assessment_clo_mappings[$assessment->id]);

                if ($show_pass_rate) {
                    $total_pass_rate += $assessment_pass_rates[$assessment->id];
                    $count++;
                }
            }

            if ($count > 0) {
                $overall_total_pass_rate += round($total_pass_rate / $count);
                $overall_count++;
            }
        }
        $overall_achievement = $overall_count > 0 ? round($overall_total_pass_rate / $overall_count) : 0;

        // Calculate PLO achievements
        $plo_totals = [];
        $plo_counts = [];
        foreach ($plos as $plo) {
            $plo_totals[$plo->id] = 0;
            $plo_counts[$plo->id] = 0;
        }

        foreach ($clos as $clo) {
            foreach ($plos as $plo) {
                if (isset($clo_plo_mappings[$clo->id]) && in_array($plo->id, $clo_plo_mappings[$clo->id])) {
                    $plo_totals[$plo->id] += $clo_achievement[$clo->id];
                    $plo_counts[$plo->id]++;
                }
            }
        }

        return view('analysis.show', compact(
            'module',
            'assessments',
            'clos',
            'plos',
            'assessment_clo_mappings',
            'assessment_pass_rates',
            'clo_achievement',
            'clo_plo_mappings',
            'grading_scheme',
            'grades',
            'total_students',
            'passing_rate',
            'overall_achievement',
            'plo_totals',
            'plo_counts'
        ));
    }
}