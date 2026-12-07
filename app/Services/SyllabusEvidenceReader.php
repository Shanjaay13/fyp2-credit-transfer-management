<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

class SyllabusEvidenceReader
{
    public function __construct(private CurriculumWorkbookReader $reader) {}

    public function read(string $path, string $extension): array
    {
        $sheets = $extension === 'docx' ? $this->reader->wordPreview($path) : $this->reader->read($path, $extension);
        $sections = ['source_outline' => [], 'source_outcomes' => []];
        $moduleCodes = [];
        $active = null;

        foreach ($sheets[0]['rows'] ?? [] as $cells) {
            $line = trim(implode(' ', $cells));
            if (preg_match('/^(?:module|course|unit|subject)\s+code\s*[:\-]?\s+([A-Z0-9._\/-]+)$/i', $line, $match)) {
                $moduleCodes[strtoupper($match[1])] = true;
                $active = null;
                continue;
            }
            if (preg_match('/^(?:(?:module|course|unit|subject)\s+(?:outline|description|content)|indicative content|topics covered|syllabus content)(?=\s|:|$)\s*:?\s*(.*)$/i', $line, $match)) {
                $active = 'source_outline';
                $line = $match[1];
            } elseif (preg_match('/^(?:(?:(?:intended|expected|module|course|unit)\s+)?learning outcomes?|clos?)(?=\s|:|$)\s*:?\s*(.*)$/i', $line, $match)) {
                $active = 'source_outcomes';
                $line = $match[1];
            } elseif (preg_match('/^(?:assessment(?: methods?| weighting)?|grading|references|reading list|bibliography|prerequisites|credits|contact hours|(?:module|course|unit|subject) title|teaching methods)(?=\s|:|$)/i', $line)) {
                $active = null;
            }
            if ($active && $line !== '') {
                $sections[$active][] = $line;
            }
        }

        if (count($moduleCodes) > 1) {
            throw ValidationException::withMessages(['syllabus' => 'This file names multiple module codes. Copy the relevant outline and outcomes into the row for the module you are reviewing.']);
        }
        if (! array_filter($sections)) {
            throw ValidationException::withMessages(['syllabus' => 'No labelled outline or learning-outcome text was found. Open the document and enter the relevant excerpts manually.']);
        }

        return [
            'module_code' => array_key_first($moduleCodes),
            'source_outline' => mb_substr(implode("\n", $sections['source_outline']), 0, 4000),
            'source_outcomes' => mb_substr(implode("\n", $sections['source_outcomes']), 0, 4000),
            'truncated' => collect($sections)->contains(fn ($lines) => mb_strlen(implode("\n", $lines)) > 4000),
        ];
    }
}
