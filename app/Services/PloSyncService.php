<?php

namespace App\Services;

use App\Models\User;
use App\Models\Module;
use App\Models\AcademicRecord;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;

class PloSyncService
{
    /**
     * Run the synchronization from PLO API to Academic Lobby (Method B).
     */
    public function sync(): array
    {
        $source = config('services.plo.source', 'database');
        $stats = ['synced_students' => 0, 'imported_records' => 0, 'warnings' => [], 'status' => 'unavailable', 'source' => $source === 'database' ? 'plo_database' : 'plo_api'];
        $url = null;
        try {
            if ($source === 'database') {
                if (!config('database.connections.plo_source.database') || !config('database.connections.plo_source.username')) throw new \RuntimeException('Configure the real read-only PLO database account.');
                $url = 'database:'.config('database.connections.plo_source.host').'/'.config('database.connections.plo_source.database');
                $payload = app(ExternalPloReader::class)->read($stats['warnings']);
            } elseif ($source === 'api') {
                $url = trim((string) config('services.plo.url'));
                $parts = parse_url($url);
                if (!$url || !is_array($parts) || !in_array($parts['scheme'] ?? '', ['http','https'], true) || isset($parts['user']) || isset($parts['pass']) || isset($parts['query'])) throw new \RuntimeException('Configure the real PLO API export endpoint.');
                $response = Http::withHeaders(['X-PLO-API-Token' => (string) config('services.plo.token'), 'Accept' => 'application/json'])
                    ->withOptions(['allow_redirects' => false])->connectTimeout(2)->timeout(8)->get($url);
                if (!$response->successful()) throw new \RuntimeException('PLO export failed.');
                $payload = $response->json();
            } else {
                throw new \RuntimeException('Choose database or api as the explicit PLO source.');
            }
            if (!is_array($payload) || !array_is_list($payload)) {
                throw new \RuntimeException('PLO export must be a JSON list of students.');
            }
            $validator = \Illuminate\Support\Facades\Validator::make(['students' => $payload], [
                'students' => 'present|array|max:10000',
                'students.*.student_id' => 'required|string|max:50|distinct',
                'students.*.results' => 'present|array|max:1000',
                'students.*.results.*.module_code' => 'required|string|max:50',
                'students.*.results.*.completion_semester' => 'required|string|max:50',
                'students.*.results.*.coursework_weightage' => 'required|numeric|min:0|max:100',
                'students.*.results.*.coursework_weighted' => 'required|numeric|min:0|max:100',
                'students.*.results.*.final_raw' => 'required|numeric|min:0|max:100',
                'students.*.results.*.final_weighted' => 'required|numeric|min:0|max:100',
                'students.*.results.*.has_final_exam' => 'required|boolean',
            ]);
            if ($validator->fails()) {
                throw new \RuntimeException('PLO response failed validation. No academic results were changed.');
            }
            // Validate the complete batch before modifying any student results.
            foreach ($payload as $studentData) {
                $seen = [];
                foreach ($studentData['results'] as $module) {
                    $key = $module['module_code'].'|'.$module['completion_semester'];
                    if (isset($seen[$key]) || $module['coursework_weighted'] > $module['coursework_weightage'] || $module['coursework_weighted'] + $module['final_weighted'] > 100) {
                        throw new \RuntimeException('PLO response contains duplicate attempts or invalid mark totals. No academic results were changed.');
                    }
                    $seen[$key] = true;
                }
            }
            DB::transaction(function () use ($payload, $url, &$stats) {
                foreach ($payload as $studentData) {
                    $student = User::where('student_id', $studentData['student_id'])->where('role_id', 4)->first();
                    if (!$student) {
                        $stats['warnings'][] = 'A PLO matric number has no active registered portal account; its results were skipped.';
                        continue;
                    }
                    $stats['synced_students']++;
                    foreach ($studentData['results'] as $moduleData) {
                        $module = Module::where('module_code', $moduleData['module_code'])->first();
                        if (!$module) {
                            $stats['warnings'][] = 'A PLO module has no approved local curriculum mapping; its result was skipped.';
                            continue;
                        }
                        $grade = $this->calculateFinalGradeFromPayload($moduleData);
                        // Reverify a legacy result if its exact student/module/semester matches.
                        // Credit transfer decisions belong to their own source and are never overwritten.
                        $record = AcademicRecord::withoutGlobalScope('verified_source')
                            ->where('student_id', $student->id)->where('module_id', $module->id)
                            ->where('completion_semester', $moduleData['completion_semester'])
                            ->whereIn('source_system', ['legacy_unverified', $stats['source']])->first();
                        $record ??= new AcademicRecord(['student_id' => $student->id, 'module_id' => $module->id, 'completion_semester' => $moduleData['completion_semester']]);
                        $record->fill([
                            'grade' => $grade['grade'], 'grade_points' => $grade['points'],
                            'is_latest_passing_attempt' => false, 'source_system' => $stats['source'],
                            'source_reference' => $url,
                            'source_payload_hash' => hash('sha256', json_encode(['student_id' => $studentData['student_id'], 'result' => $moduleData], JSON_THROW_ON_ERROR)),
                            'source_synced_at' => now(),
                        ])->save();
                        $stats['imported_records']++;
                    }
                    $this->applyGradeOverrides($student->id);
                }
            });
            $stats['status'] = empty($stats['warnings']) ? 'success' : 'partial';
            return $this->finish($stats, $url);
        } catch (\Throwable $e) {
            $stats['synced_students'] = $stats['imported_records'] = 0;
            // Transport exceptions can contain credentials or response content; do not expose them.
            $stats['warnings'] = ['The real PLO service is unavailable or its export failed validation. Previously verified results are retained; no mock data was substituted.'];
            Log::warning('PLO API sync failed.', ['exception' => get_class($e)]);
            return $this->finish($stats, $url);
        }
    }

    private function finish(array $stats, ?string $url): array
    {
        DB::table('plo_sync_runs')->insert([
            'status' => $stats['status'], 'endpoint' => $url,
            'synced_students' => $stats['synced_students'], 'imported_records' => $stats['imported_records'],
            'message' => implode(' ', array_unique($stats['warnings'])), 'created_at' => now(),
        ]);
        return $stats;
    }

    /**
     * Compute final grade and points using the payload data values.
     */
    private function calculateFinalGradeFromPayload(array $moduleInfo): array
    {
        $courseworkWeightage = (float) $moduleInfo['coursework_weightage'];
        $courseworkWeighted = (float) $moduleInfo['coursework_weighted'];
        $finalRaw = (float) $moduleInfo['final_raw'];
        $finalWeighted = (float) $moduleInfo['final_weighted'];
        $hasFinalExam = (bool) $moduleInfo['has_final_exam'];

        // Overall total
        $total = $courseworkWeighted + $finalWeighted;

        // Compound Pass Conditions:
        $passesFinal = !$hasFinalExam || ($finalRaw >= 50.0);
        $passesCoursework = ($courseworkWeightage == 0) || ($courseworkWeighted >= ($courseworkWeightage / 2));

        $isPass = ($total >= 50.0) && $passesFinal && $passesCoursework;

        if ($isPass) {
            $grade = $this->getGradeLetter($total);
        } else {
            $grade = 'F';
        }

        return [
            'grade' => $grade,
            'points' => $this->getGradePoints($grade),
            'total_score' => $total
        ];
    }

    /**
     * Map total percentage score to Alphanumeric Grade letter.
     */
    private function getGradeLetter(float $score): string
    {
        if ($score >= 90.0) return 'A+';
        if ($score >= 80.0) return 'A';
        if ($score >= 75.0) return 'A-';
        if ($score >= 70.0) return 'B+';
        if ($score >= 65.0) return 'B';
        if ($score >= 60.0) return 'B-';
        if ($score >= 55.0) return 'C+';
        if ($score >= 50.0) return 'C';
        return 'F';
    }

    /**
     * Map Grade letter to Grade Points for CGPA calculation.
     */
    private function getGradePoints(string $grade): float
    {
        return match ($grade) {
            'A+' => 4.00,
            'A'  => 4.00,
            'A-' => 3.67,
            'B+' => 3.33,
            'B'  => 3.00,
            'B-' => 2.67,
            'C+' => 2.33,
            'C'  => 2.00,
            default => 0.00,
        };
    }

    /**
     * Apply Transcript Grade Override Logic:
     * Mark only the latest passing attempt as the active study plan state.
     */
    public function applyGradeOverrides(int $studentId): void
    {
        // Get all academic records for this student grouped by module_id
        $recordsByModule = AcademicRecord::where('student_id', $studentId)
            ->get()
            ->groupBy('module_id');

        foreach ($recordsByModule as $moduleId => $records) {
            // Sort by ID/completion chronological order (assuming higher ID or semester sequence is later)
            // We'll use ID here, which preserves insert order.
            $sortedRecords = $records->sortBy(fn ($r) => $this->semesterKey($r->completion_semester).'-'.str_pad((string) $r->id, 12, '0', STR_PAD_LEFT));

            // Reset all attempts to false first
            foreach ($sortedRecords as $record) {
                $record->is_latest_passing_attempt = false;
                $record->save();
            }

            // Find the latest passing attempt (grade is not F)
            $latestPassingAttempt = $sortedRecords->filter(function ($rec) {
                return in_array($rec->grade, ['A+','A','A-','B+','B','B-','C+','C','P','EX'], true);
            })->last();

            if ($latestPassingAttempt) {
                // If there is a passing attempt, set it to true.
                $latestPassingAttempt->is_latest_passing_attempt = true;
                $latestPassingAttempt->save();
            }
        }
    }

    private function semesterKey(?string $semester): string
    {
        if (!preg_match('/^([A-Za-z]+)[\s-]+(\d{2}|\d{4})$/', trim($semester ?? ''), $match)) return '9999-99';
        $month = ['jan'=>1,'feb'=>2,'mar'=>3,'apr'=>4,'may'=>5,'jun'=>6,'jul'=>7,'aug'=>8,'sep'=>9,'oct'=>10,'nov'=>11,'dec'=>12][strtolower(substr($match[1],0,3))] ?? 12;
        $year = strlen($match[2]) === 2 ? 2000 + (int) $match[2] : (int) $match[2];
        return sprintf('%04d-%02d', $year, $month);
    }
}
