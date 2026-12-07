<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

class TranscriptReader
{
    private const HEADERS = [
        'source_code' => ['code', 'prior code', 'course code', 'module code', 'subject code', 'unit code', 'paper code'],
        'source_title' => ['title', 'prior module', 'course', 'course title', 'course name', 'module', 'module title', 'module name', 'subject', 'subject title', 'subject name', 'unit title', 'paper title', 'unit name', 'course description'],
        'source_credits' => ['credit', 'credits', 'credit hours', 'credit value', 'course credits', 'module credits', 'units', 'credit units', 'ects', 'ects credits', 'credits earned', 'credit points'],
        'source_grade' => ['grade', 'original grade', 'final grade', 'letter grade', 'grade awarded', 'result', 'mark', 'marks'],
    ];

    public function read(string $path, string $extension = 'pdf', ?string $expectedApplicant = null): array
    {
        $sheets = app(CurriculumWorkbookReader::class)->read($path, $extension);
        $rows = [];
        $skipped = 0;
        $scale = null;
        $metadata = [];
        $normalise = fn ($name) => mb_convert_case(trim(preg_replace('/\s+/u', ' ', $name)), MB_CASE_FOLD);
        foreach (array_merge(...array_map(fn ($sheet) => array_values($sheet['rows']), $sheets)) as $line) {
            $text = implode(' ', $line);
            if ($expectedApplicant !== null && preg_match('/^(?:applicant(?: name)?|student name)\s*:\s*(.+)$/iu', $text, $match)
                && $normalise($match[1]) !== $normalise($expectedApplicant)) {
                throw ValidationException::withMessages(['transcript' => 'The applicant name on the transcript differs from this case.']);
            }
            if ($scale === null && preg_match('/(?:grading|grade) scale[^:]{0,32}:\s*(\d(?:\.\d{1,2})?\s*GPA|letter grades|percentage)/i', $text, $match)) {
                $scale = $match[1];
            }
            if (preg_match('/^CGPA(?: obtained)?\s*:?\s*(\d{1,2}(?:\.\d{1,2})?(?:\s*\/\s*\d{1,2}(?:\.\d{1,2})?)?)$/i', trim($text), $match)) {
                $metadata['source_cgpa'] = $match[1];
            }
            if (preg_match('/^(?:prior study status|study status|status)\s*:?\s*(completed|partially completed|withdrawn)$/i', trim($text), $match)) {
                $metadata['prior_study_status'] = str_replace(' ', '_', strtolower($match[1]));
            }
            if (preg_match('/^(?:study period|period of study|year)\s*:?\s*(\d{4}-(?:0[1-9]|1[0-2]))\s+to\s+(\d{4}-(?:0[1-9]|1[0-2]))$/i', trim($text), $match)
                && $match[1] <= $match[2]) {
                [$metadata['study_from'], $metadata['study_to']] = [$match[1], $match[2]];
            }
        }
        foreach ($sheets as $sheet) {
            $headings = [];
            $columns = 0;
            $lines = array_values($sheet['rows']);
            for ($index = 0; $index < count($lines); $index++) {
                $line = $lines[$index];
                $matched = $this->headings($line);
                if (! $matched && isset($lines[$index + 1])) {
                    $matched = $this->wrappedHeadings($line, $lines[$index + 1]);
                    if ($matched) {
                        $index++;
                    }
                }
                if ($matched) {
                    $headings = $matched;
                    $columns = count($line);
                    continue;
                }
                if (! $headings) {
                    continue;
                }
                $code = $line[$headings['source_code']] ?? '';
                $title = $line[$headings['source_title']] ?? '';
                if (! preg_match('/^(?=.*\p{L})(?=.*\d)[\p{L}\d._\/-]{2,40}(?: [A-Z0-9]{1,8})?$/u', $code)) {
                    continue;
                }
                if (count($line) !== $columns || ! preg_match('/\p{L}/u', $title) || mb_strlen($title) > 255) {
                    $skipped++;
                    continue;
                }
                $rawCredits = $line[$headings['source_credits']];
                $credits = preg_match('/^\d{1,3}(?:[.,]\d{1,2})?$/', $rawCredits) ? (float) str_replace(',', '.', $rawCredits) : null;
                $grade = $line[$headings['source_grade']];
                $credits = $credits > 0 && $credits <= 100 ? $credits : null;
                $grade = preg_match('/^(?:[A-E][+-]?|F|P|S|U|\d{1,3}(?:[.,]\d{1,2})?\s*%?|Pass|Fail|Distinction|Merit|Credit|Pending|Withdrawn|Incomplete|Absent|EX|IP)$/iu', $grade)
                    ? $grade : '';
                $rows[] = [
                    'source_code' => $code, 'source_title' => $title, 'source_credits' => $credits,
                    'source_grade' => $grade, 'missing' => array_values(array_filter([$credits === null ? 'Credits' : null, $grade === '' ? 'Grade' : null])),
                ];
                if (count($rows) > 100) {
                    throw ValidationException::withMessages(['transcript' => 'More than 100 transcript rows were found. Use a PDF containing the relevant pages, or enter the modules manually.']);
                }
            }
        }

        if (! $rows) {
            throw ValidationException::withMessages(['transcript' => 'No readable module table was found. Use a searchable transcript PDF with separate columns for module code, title, grade and credits, or enter the modules from the preview.']);
        }

        $attempts = collect($rows)->countBy(fn ($row) => mb_strtoupper($row['source_code']));
        foreach ($rows as &$row) {
            $row['repeated'] = $attempts[mb_strtoupper($row['source_code'])] > 1;
        }
        unset($row);

        return ['rows' => $rows, 'skipped' => $skipped] + ($scale ? ['scale' => $scale] : []) + $metadata;
    }

    private function headings(array $line): array
    {
        $normal = array_map(fn ($value) => preg_replace('/\s+/', ' ', mb_strtolower(trim($value, " \t:"))), $line);
        $headings = [];
        foreach (self::HEADERS as $field => $alternatives) {
            $matches = array_intersect($normal, $alternatives);
            if (count($matches) !== 1) {
                return [];
            }
            $headings[$field] = array_key_first($matches);
        }

        return $headings;
    }

    private function wrappedHeadings(array $line, array $next): array
    {
        $labels = array_merge(...array_values(self::HEADERS));
        $unrecognised = array_keys(array_filter($line, fn ($cell) => ! in_array(mb_strtolower(trim($cell)), $labels, true)));
        if (count($line) < count(self::HEADERS) || ! $unrecognised || count($unrecognised) !== count($next)) {
            return [];
        }
        foreach ($unrecognised as $offset => $column) {
            $line[$column] .= ' '.$next[$offset];
        }

        return $this->headings($line);
    }
}
