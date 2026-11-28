<?php

namespace App\Services;

class SampleApplicationDocuments
{
    public const REFERENCES = ['DEMO-CT-001', 'DEMO-CT-002', 'DEMO-CT-003', 'DEMO-PLANNING-001'];

    public const KINDS = ['application_checklist', 'registration', 'payment', 'transcript', 'credit_transfer', 'syllabus'];

    public function bytes(string $reference, string $kind): string
    {
        if (! in_array($reference, self::REFERENCES, true) || ! in_array($kind, self::KINDS, true)) {
            throw new \InvalidArgumentException('Unknown sample application document.');
        }

        return file_get_contents(base_path('docs/sample-applications/'.$reference.'/'.$kind.'.pdf'));
    }

    public function identity(string $reference): array
    {
        if (! in_array($reference, self::REFERENCES, true)) {
            throw new \InvalidArgumentException('Unknown sample case.');
        }

        return json_decode(file_get_contents(base_path('docs/sample-applications/'.$reference.'/metadata.json')), true, 512, JSON_THROW_ON_ERROR);
    }
}
