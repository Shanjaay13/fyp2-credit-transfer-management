<?php

namespace App\Services;

use App\Models\Application;
use App\Models\IntakeCohort;
use App\Models\Module;
use App\Models\Program;
use App\Models\User;

class FictionalPresentation
{
    public const PEOPLE = ['admin' => 'Amir Hakim', 'officer' => 'Nur Aisyah Rahman', 'admissions' => 'Cheryl Tan', 'pd' => 'Dr Adrian Lim', 'dean' => 'Prof Farah Abdullah', 'lecturer' => 'Dr Kavitha Raman', 'student' => 'Daniel Wong'];

    public const EXTRA_CASE_PREFIX = 'CT-2027-T';

    public static function map(): array
    {
        $map = [];
        foreach (User::withTrashed()->whereIn('data_origin', ['demo_account', 'local_test'])->get() as $u) {
            $key = explode('@', str_replace('demo.', '', $u->email))[0];
            $map[$u->name] = self::PEOPLE[$key] ?? $u->name;
            $map[$u->email] = ($key === 'planning' ? 'sarah.lee' : strtolower(str_replace(['Dr ', 'Prof ', ' '], ['', '', '.'], self::PEOPLE[$key] ?? $key))).'@example.test';
            if ($u->student_id) {
                $map[$u->student_id] = self::clean($u->student_id);
            }
        }
        foreach ([Program::class => ['code', 'name'], Module::class => ['module_code', 'module_name'], IntakeCohort::class => ['code', 'name']] as $model => $fields) {
            foreach ($model::where('data_origin', 'local_test')->get() as $row) {
                foreach ($fields as $field) {
                    $map[$row->$field] = self::clean($row->$field);
                }
            }
        }
        foreach (Application::where(fn ($q) => $q->whereIn('reference', SampleApplicationDocuments::REFERENCES)
            ->orWhere(fn ($q) => $q->where('reference', 'like', self::EXTRA_CASE_PREFIX.'%')->where('email', 'like', '%@example.test')))
            ->when(! auth()->user()->isAdmin() && ! auth()->user()->isAdministrationOfficer() && ! auth()->user()->isConsultant(), fn ($q) => $q->where(fn ($b) => $b->where('user_id', auth()->id())->orWhere(fn ($b) => $b->where('assigned_pic_id', auth()->id())->whereNotNull('assigned_at'))))->get() as $a) {
            foreach (['name', 'email', 'student_id', 'reference', 'program_code', 'intake', 'source_institution', 'source_qualification', 'payment_reference'] as $field) {
                if ($a->$field) {
                    $map[$a->$field] = self::clean($a->$field);
                }
            }
        }
        // Never mark a value that also belongs to an operational identity.
        foreach (User::whereNotIn('data_origin', ['demo_account', 'local_test'])->get(['name', 'email', 'student_id']) as $u) {
            foreach (['name', 'email', 'student_id'] as $f) {
                unset($map[$u->$f]);
            }
        }
        uksort($map, fn ($a, $b) => strlen($b) <=> strlen($a));

        return $map;
    }

    public static function clean(string $v): string
    {
        return strtr($v, ['DEMO - Personalised Planning Student' => 'Sarah Lee', 'DEMO - Test Applicant 1' => 'Daniel Wong', 'DEMO - Test Applicant 2' => 'Aisha Zulkifli', 'DEMO - Test Applicant 3' => 'Marcus Tan', 'DEMO - Previous College' => 'Westbridge College', 'DEMO - Diploma in Computing' => 'Diploma in Computing', 'DEMO - Computing (testing only)' => 'Bachelor of Computer Science', 'DEMO-PLANNING-001' => 'CT-2027-004', 'DEMO-CT-001' => 'CT-2027-001', 'DEMO-CT-002' => 'CT-2027-002', 'DEMO-CT-003' => 'CT-2027-003', 'DEMO-CT' => 'BCS', 'DEMO-JAN27' => 'JAN-2027', 'DEMO-MAY27' => 'MAY-2027', 'DEMO-SEP27' => 'SEP-2027', 'DEMO-STUDENT' => '20270041', 'DEMO-PAYMENT-' => 'PAY-2027-', 'DEMO - ' => '', 'DEMO' => 'CS', 'demo.planning' => 'sarah.lee']);
    }
}
