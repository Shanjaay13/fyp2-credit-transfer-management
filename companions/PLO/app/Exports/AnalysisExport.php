<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use App\Exports\Sheets\StudentResultsSheet;
use App\Exports\Sheets\CloAchievementSheet;
use App\Exports\Sheets\PloAchievementSheet;
use App\Models\Plo;
use App\Services\AnalysisService;

class AnalysisExport implements WithMultipleSheets
{
    protected $module;
    protected $grades;
    protected $grading_scheme;
    protected $total_students;
    protected $passing_rate;
    protected $clos;
    protected $assessments;
    protected $assessment_clo_mappings;
    protected $assessment_pass_rates;
    protected $clo_achievement;
    protected $plos;
    protected $plo_achievement;
    protected $plo_totals;
    protected $plo_counts;

    public function __construct($module)
    {
        $this->module = $module;
        $this->calculateData();
    }

    protected function calculateData()
    {
        // ✅ Use shared AnalysisService
        $gradeData = AnalysisService::calculateGrades($this->module);
        $this->grades = $gradeData['grades'];
        $this->grading_scheme = $gradeData['grading_scheme'];
        $this->total_students = $gradeData['total_students'];
        $this->passing_rate = $gradeData['passing_rate'];

        $this->clos = $this->module->clos;
        $this->assessments = $this->module->assessments;
        $this->assessment_clo_mappings = $this->getAssessmentCloMappings();
        $this->assessment_pass_rates = $this->calculateAssessmentPassRates();
        $this->clo_achievement = $this->calculateCloAchievement();

        // PLO data
        $this->plos = Plo::all();
        $this->plo_achievement = $this->calculatePloAchievement();
        $this->plo_totals = $this->calculatePloTotals();
        $this->plo_counts = $this->calculatePloCounts();
    }

    protected function getAssessmentCloMappings()
    {
        $mappings = [];
        foreach ($this->module->assessments as $assessment) {
            $mappings[$assessment->id] = $assessment->clos->pluck('id')->toArray();
        }
        return $mappings;
    }

    protected function getCloPloMappings()
    {
        $mappings = [];
        foreach ($this->clos as $clo) {
            $mappings[$clo->id] = $clo->plos->pluck('id')->toArray();
        }
        return $mappings;
    }

    protected function calculateAssessmentPassRates()
    {
        $passRates = [];
        foreach ($this->module->assessments as $assessment) {
            $totalStudents = $assessment->results->count();
            $passingStudents = $assessment->results->where('o_marks', '>=', 50)->count();
            $passRates[$assessment->id] = $totalStudents > 0
                ? round(($passingStudents / $totalStudents) * 100)
                : 0;
        }
        return $passRates;
    }

    protected function calculateCloAchievement()
    {
        $cloAchievement = [];
        foreach ($this->module->clos as $clo) {
            $totalPassRate = 0;
            $count = 0;
            foreach ($this->module->assessments as $assessment) {
                if ($assessment->clos->contains($clo->id)) {
                    $totalStudents = $assessment->results->count();
                    $passingStudents = $assessment->results->where('o_marks', '>=', 50)->count();
                    if ($totalStudents > 0) {
                        $totalPassRate += round(($passingStudents / $totalStudents) * 100);
                        $count++;
                    }
                }
            }
            $cloAchievement[$clo->id] = $count > 0 ? round($totalPassRate / $count) : 0;
        }
        return $cloAchievement;
    }

    protected function calculatePloAchievement()
    {
        $ploAchievement = [];
        foreach ($this->plos as $plo) {
            $total = 0;
            $count = 0;
            foreach ($this->module->clos as $clo) {
                if ($clo->plos->contains($plo->id)) {
                    $total += $this->clo_achievement[$clo->id] ?? 0;
                    $count++;
                }
            }
            $ploAchievement[$plo->id] = $count > 0 ? round($total / $count) : 0;
        }
        return $ploAchievement;
    }

    protected function calculatePloTotals()
    {
        $ploTotals = [];
        foreach ($this->plos as $plo) {
            $ploTotals[$plo->id] = 0;
            foreach ($this->module->clos as $clo) {
                if ($clo->plos->contains($plo->id)) {
                    $ploTotals[$plo->id] += $this->clo_achievement[$clo->id] ?? 0;
                }
            }
        }
        return $ploTotals;
    }

    protected function calculatePloCounts()
    {
        $ploCounts = [];
        foreach ($this->plos as $plo) {
            $ploCounts[$plo->id] = 0;
            foreach ($this->module->clos as $clo) {
                if ($clo->plos->contains($plo->id)) {
                    $ploCounts[$plo->id]++;
                }
            }
        }
        return $ploCounts;
    }

    public function sheets(): array
    {
        $sheets = [];
        $sheets[] = new StudentResultsSheet(
            $this->module,
            $this->grades,
            $this->total_students,
            $this->passing_rate
        );

        $sheets[] = new CloAchievementSheet(
            $this->module,
            null,
            $this->clos,
            $this->assessments,
            $this->assessment_clo_mappings,
            $this->assessment_pass_rates,
            $this->clo_achievement
        );

        if ($this->plos && $this->plos->count() > 0) {
            $sheets[] = new PloAchievementSheet(
                $this->module,
                $this->clos,
                $this->plos,
                $this->clo_achievement,
                $this->getCloPloMappings(),
                $this->plo_totals,
                $this->plo_counts
            );
        }

        return $sheets;
    }
}
