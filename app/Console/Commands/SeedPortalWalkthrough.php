<?php

namespace App\Console\Commands;

use App\Models\AcademicRecord;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\AuditLog;
use App\Models\CreditPolicy;
use App\Models\CurriculumImport;
use App\Models\ExemptionAssessment;
use App\Models\IntakeCohort;
use App\Models\Module;
use App\Models\MqaClassification;
use App\Models\PersonalStudyPlan;
use App\Models\Program;
use App\Models\StudyPlan;
use App\Models\SystemNotification;
use App\Models\User;
use App\Services\Academic\Awards;
use App\Services\Academic\Eligibility;
use App\Services\CurriculumTemplateImporter;
use App\Services\ExemptionWorksheet;
use App\Services\IntakeRotation;
use App\Services\PersonalStudyPlanner;
use App\Services\PortalPlanningSnapshot;
use App\Support\ApplicationChecklist;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\Process;

class SeedPortalWalkthrough extends Command
{
    protected $signature = 'portal:seed-walkthrough {--degree : Install the nine-semester demonstration} {--python=python3 : Python executable with ReportLab installed}';

    protected $description = 'Add a complete set of fictional cases and documents to the local testing portal';

    private const PROGRAMMES = [
        'FCS' => ['Bachelor of Computer Science', ['Programming Fundamentals', 'Discrete Mathematics', 'Computer Systems', 'Object-Oriented Programming', 'Database Systems', 'Data Communications', 'Software Engineering', 'Web Application Development', 'Computing Project']],
        'FDA' => ['Diploma in Data Analytics', ['Introduction to Data Analytics', 'Business Statistics', 'Data Literacy', 'Python for Analytics', 'Data Management', 'Data Visualisation', 'Applied Machine Learning', 'Analytics Reporting', 'Data Analytics Project']],
        'FIS' => ['Bachelor of Information Systems', ['Business Information Systems', 'Business Mathematics', 'Digital Organisations', 'Systems Analysis', 'Enterprise Databases', 'Business Process Modelling', 'Enterprise Architecture', 'Information Systems Governance', 'Information Systems Project']],
    ];

    private const MONTHS = ['01' => ['JAN', 'January'], '05' => ['MAY', 'May'], '09' => ['SEP', 'September']];

    private const DEGREE = 'DCS9';
    private const DEGREE_NAME = 'Bachelor of Computer Science (Honours) · Demonstration';

    private const FIRST_NAMES = ['Aina', 'Ethan', 'Nadia', 'Haziq', 'Sofia', 'Lucas', 'Anika', 'Mei Lin', 'Irfan', 'Kavya', 'Daniel', 'Amelia', 'Aarav', 'Sarah', 'Hakim', 'Yasmin', 'Hana', 'Isaac', 'Naveen', 'Jia Min', 'Rayyan', 'Izzati', 'Victor', 'Elena'];

    private const SURNAMES = ['Rahman', 'Goh', 'Nair', 'Lim', 'Azlan', 'Tan', 'Kumar', 'Wong', 'Ng', 'Iskandar', 'Teh', 'Lee', 'Adam', 'Hassan', 'Raman', 'Saiful', 'Soh', 'Chong', 'Yusof', 'Liew', 'Kaur', 'Chia', 'Zain', 'Farid'];

    private const SCENARIOS = [
        'New application', 'Awaiting official transcript', 'Evidence ready for assignment',
        'Assignment email can be retried', 'Assigned to Programme Director', 'Draft assessment needs clarification',
        'Exemptions reviewed', 'Personalised plan draft', 'Personalised plan with unallocated subjects',
        'Ready to activate', 'Activated and awaiting publication', 'Personalised plan published',
    ];

    private array $pdfs = [];

    public function handle(): int
    {
        $database = DB::connection()->getConfig();
        if (! app()->environment(['local', 'testing']) ||
            ($database['driver'] !== 'sqlite' && ! in_array($database['host'] ?? '', ['127.0.0.1', '::1', 'localhost'], true))) {
            $this->error('The walkthrough is available only on a local or testing database.');
            return self::FAILURE;
        }

        $accounts = User::where('data_origin', 'demo_account')
            ->whereIn('email', ['demo.admin@example.test', 'demo.officer@example.test', 'demo.pd@example.test', 'demo.dean@example.test'])
            ->get()->keyBy(fn (User $user) => Str::before(Str::after($user->email, 'demo.'), '@'));
        if (! $accounts->get('admin')?->isAdmin() || ! $accounts->get('officer')?->isOfficer()
            || ! $accounts->get('pd')?->isPD() || ! $accounts->get('dean')?->isDean()
            || ! filled($accounts['dean']->staff_faculty)) {
            $this->error('Local Administrator, Officer, Programme Director and Dean walkthrough accounts are required. Set a faculty for the Dean first.');
            return self::FAILURE;
        }

        $base = 'local-testing/walkthrough/'.Str::uuid();
        try {
            $added = DB::transaction(function () use ($accounts, $base) {
                if (DB::connection()->getDriverName() === 'pgsql') {
                    DB::select('select pg_advisory_xact_lock(117694621)');
                }
                if ($this->option('degree')) {
                    return $this->degree($accounts, $base);
                }
                if (AuditLog::where('action', 'Fictional walkthrough dataset installed')->exists()
                    || Application::withTrashed()->where('reference', 'CT-2027-T201')->where('email', 'walkthrough.201@example.test')->exists()) {
                    return 0;
                }
                if (Program::withoutGlobalScopes()->whereIn('code', array_keys(self::PROGRAMMES))->exists()
                    || Application::withTrashed()->whereBetween('reference', ['CT-2027-T201', 'CT-2027-T320'])->exists()
                    || User::withoutGlobalScopes()->whereLike('email', 'walkthrough.%@example.test')->exists()) {
                    throw new RuntimeException('A reserved walkthrough identifier is already in use. No records changed.');
                }
                $plans = $this->catalogue($accounts['dean'], $base);
                $pd = User::lockForUpdate()->findOrFail($accounts['pd']->id);
                $pd->forceFill(['assigned_programmes' => array_values(array_unique([
                    ...($pd->assigned_programmes ?? array_filter([$pd->program_code])), ...array_keys(self::PROGRAMMES),
                ]))])->save();
                AuditLog::log($accounts['admin']->id, 'Fictional programmes added to PD scope', 'Staff #'.$pd->id);

                $officer = $accounts['officer'];
                $delegates = [
                    $this->delegate($officer, 'Alyssa Ho', 'intake', ['entry']),
                    $this->delegate($officer, 'Faiz Hadi', 'evidence', ['documents', 'assign']),
                ];
                $this->staffExamples($accounts['admin'], $accounts['dean']);
                foreach (range(0, 119) as $index) {
                    $programme = array_keys(self::PROGRAMMES)[$index % 3];
                    $stage = $index % count(self::SCENARIOS);
                    $year = $index >= 96 || $stage >= 10 ? 2026 : 2027;
                    $month = array_keys(self::MONTHS)[(intdiv($index, 12) + intdiv($index, 3)) % 3];
                    $track = $month === '05' ? 'B' : 'A';
                    $case = $this->makeCase($index, $programme, $year, $month, $track, $index % 2 ? $officer : $delegates[0]);
                    $plan = $plans[$programme][$track];
                    if ($index >= 96) {
                        $this->register($case, $plan, null, $officer, $base, $index);
                    } else {
                        $this->transfer($case, $plan, $pd, $accounts['dean'], $officer, $delegates[1], $base, $stage, $index);
                    }
                }
                $this->renderEvidence();
                AuditLog::log($accounts['admin']->id, 'Fictional walkthrough dataset installed', '120 local testing cases.');
                return 120;
            });
        } catch (\Throwable $error) {
            Storage::disk('local')->deleteDirectory($base);
            $this->error($error->getMessage());
            return self::FAILURE;
        }

        if ($this->option('degree')) {
            $this->info($added ? 'Added 18 fictional degree cases and two published nine-semester templates.' : 'The nine-semester demonstration is already installed. Existing work was preserved.');
        } else {
            $this->info($added ? 'Added 120 fictional cases, 3 programmes, 6 published templates and their private evidence.' : 'The walkthrough is already installed. Existing work was preserved.');
        }
        return self::SUCCESS;
    }

    private function catalogue(User $dean, string $base, ?array $degree = null): array
    {
        foreach ([2026, 2027] as $year) {
            foreach (self::MONTHS as [$code, $name]) {
                $cohort = IntakeCohort::withoutGlobalScopes()->firstOrNew(['code' => 'DEMO-'.$code.substr((string) $year, -2)]);
                if ($cohort->exists && ($cohort->data_origin !== 'local_test' || $cohort->trashed() || ! $cohort->is_active)) {
                    throw new RuntimeException('A reserved walkthrough intake is unavailable.');
                }
                if (! $cohort->exists) {
                    $cohort->forceFill(['name' => "$name $year", 'intake_month' => $name, 'year' => $year, 'is_active' => true, 'data_origin' => 'local_test'])->save();
                }
            }
        }
        $classification = MqaClassification::firstOrCreate(['name' => 'Core coursework'], ['min_credits' => 0]);
        $importer = app(CurriculumTemplateImporter::class);
        $plans = [];
        $programmes = $degree === null ? self::PROGRAMMES : [self::DEGREE => [self::DEGREE_NAME, $degree]];
        foreach ($programmes as $code => [$name, $subjects]) {
            Program::forceCreate(['code' => $code, 'name' => $name, 'level' => str_starts_with($name, 'Diploma') ? 'Diploma' : 'Degree',
                'department' => $dean->staff_faculty, 'total_required_credits' => $degree ? 120 : 27, 'is_active' => true, 'data_origin' => 'local_test',
                'planning_rules' => $degree ? ['cross_cohort' => true, 'confirmed_through' => '2030-09', 'minimum_prior_credits' => ['DCS9139' => 108]] : null]);
            $csv = $degree ? $this->degreeCalendar($code, $name, $subjects) : $this->calendarCsv($code, $name, $subjects);
            $file = "$base/calendars/$code.csv";
            $this->write($file, $csv);
            $draft = $importer->extract(Storage::disk('local')->path($file), 'csv');
            $import = CurriculumImport::create(['original_name' => "$code-intake-calendar.csv", 'path' => $file, 'source_hash' => hash('sha256', $csv),
                'extracted' => $draft, 'created_by' => $dean->id]);
            $review = $draft['tracks'];
            foreach ($review as &$track) {
                foreach ($track['modules'] as &$module) {
                    $module['classification_id'] = $classification->id;
                }
                unset($module);
            }
            unset($track);
            $importer->confirm($import, $review, $dean->id, 'Fictional teaching calendar checked for the local walkthrough.');
            foreach ($import->fresh()->confirmed['tracks'] as $track) {
                $plan = StudyPlan::findOrFail($track['study_plan_id']);
                $plan->forceFill(['publication_status' => 'published', 'is_active' => true, 'data_origin' => 'local_test'])->saveQuietly();
                $plan->modules()->update(['data_origin' => 'local_test']);
                $plans[$code][$track['key']] = $plan;
                AuditLog::log($dean->id, 'Intake study plan published', 'Study plan #'.$plan->id.'; fictional walkthrough.');
            }
            $draftPlan = StudyPlan::forceCreate(['program_code' => $code, 'track' => 'Intake B · January 2028', 'curriculum_track_key' => 'B',
                'year' => 2028, 'is_active' => false, 'publication_status' => 'draft', 'data_origin' => 'local_test', 'updated_by' => $dean->id]);
            if ($degree) {
                foreach ($plans[$code]['B']->modules as $module) {
                    $draftPlan->linkModule($module->id, ['semester_no' => $module->pivot->semester_no,
                        'prerequisites' => json_decode($module->pivot->prerequisites, true), 'offered_terms' => json_decode($module->pivot->offered_terms, true),
                        'cohort_offerings' => json_decode($module->pivot->cohort_offerings, true)]);
                }
            } else {
                $draftPlan->linkModule($plans[$code]['B']->modules->first()->id, ['semester_no' => 1, 'prerequisites' => [], 'offered_terms' => ['2028-01']]);
            }
            CreditPolicy::create(['program_code' => $code, 'version' => 1, 'authority_reference' => 'Fictional walkthrough policy',
                'approved_by' => $dean->id, 'rules' => ['award_authorities' => ['dean', 'admin'], 'maximum_percent' => 50,
                    'residency_credits' => 12, 'passing_grades' => ['A', 'A-', 'B+', 'B', 'C'], 'conversion_factor' => 1, 'transfer_types' => ['vertical', 'horizontal'], 'excluded_modules' => []]]);
        }

        return $plans;
    }

    private function calendarCsv(string $code, string $name, array $subjects): string
    {
        $csv = fopen('php://temp', 'w+');
        foreach (['A' => ['01', '09'], 'B' => ['05']] as $track => $months) {
            fputcsv($csv, ['Programme code', $code], escape: '');
            fputcsv($csv, ['Programme name', $name], escape: '');
            fputcsv($csv, ['Intake '.$track], escape: '');
            $calendar = [];
            foreach ([2026, 2027] as $year) {
                foreach ($months as $month) {
                    $cohort = CarbonImmutable::createFromDate($year, (int) $month, 1);
                    $label = substr(self::MONTHS[$month][0], 0, 1).$cohort->format('y');
                    foreach (range(0, 2) as $semester) {
                        $calendar[$semester][$cohort->addMonths(4 * $semester)->format('Y-m')] = $label;
                    }
                }
            }
            $terms = array_unique(array_merge(...array_map('array_keys', $calendar)));
            sort($terms);
            fputcsv($csv, ['Semester', 'Module Code', 'Module Name', 'Credit Value', 'Prerequisites', ...$terms], escape: '');
            foreach ($subjects as $index => $subject) {
                $semester = intdiv($index, 3);
                $prerequisite = match ($index) {3, 4 => $code.'101', 8 => $code.'104', default => ''};
                $cells = array_map(fn ($term) => $calendar[$semester][$term] ?? '', $terms);
                fputcsv($csv, [$semester + 1, $code.(101 + $index), $subject, 3, $prerequisite, ...$cells], escape: '');
            }
            fputcsv($csv, ['', '', 'Total', 27], escape: '');
        }
        rewind($csv);
        $contents = stream_get_contents($csv);
        fclose($csv);
        return $contents;
    }

    private function degree(Collection $accounts, string $base): int
    {
        if (AuditLog::where('action', 'Fictional nine-semester dataset installed')->exists()) {
            return 0;
        }
        if (Program::withoutGlobalScopes()->withTrashed()->where('code', self::DEGREE)->exists()
            || Module::withTrashed()->whereLike('module_code', self::DEGREE.'%')->exists()
            || Application::withTrashed()->whereBetween('reference', ['CT-2027-D901', 'CT-2027-D918'])->exists()
            || Application::withTrashed()->whereLike('email', 'degree.%@example.test')->exists()
            || User::withTrashed()->whereLike('email', 'degree.%@example.test')->exists()) {
            throw new RuntimeException('A reserved nine-semester demonstration identifier is in use. Existing work was preserved.');
        }

        $semesters = [
            ['Programming Fundamentals', 'Discrete Mathematics', 'Computer Systems', 'Academic Communication', 'Computing and Society'],
            ['Object-Oriented Programming', 'Data Structures', 'Database Fundamentals', 'Probability and Statistics', 'Web Development'],
            ['Algorithms', 'Operating Systems', 'Data Communications', 'Human–Computer Interaction'],
            ['Software Engineering', 'Database Design', 'Computer Networks', 'Linear Algebra for Computing', 'Community Engagement'],
            ['Software Testing', 'Cloud Computing', 'Cybersecurity Fundamentals', 'Artificial Intelligence', 'Mobile Application Development'],
            ['Distributed Systems', 'Data Engineering', 'Machine Learning', 'Research Methods'],
            ['Capstone Project I', 'DevOps and Automation', 'Applied Cryptography', 'Data Visualisation', 'Professional Practice in Computing'],
            ['Capstone Project II', 'Cloud-Native Applications', 'Secure Software Development', 'Computing Entrepreneurship', 'Technology Ethics and Governance'],
            ['Industry Placement'],
        ];
        $prerequisites = [106 => [101], 107 => [101], 111 => [107], 112 => [103], 115 => [106], 116 => [108],
            117 => [113], 120 => [115], 121 => [117], 122 => [117], 123 => [111], 124 => [106], 125 => [112, 117],
            126 => [116], 127 => [109, 123], 129 => [115, 128], 130 => [120], 131 => [122], 132 => [126],
            134 => [129], 135 => [121, 130], 136 => [120, 122], 139 => [133, 134]];
        $subjects = [];
        $number = 101;
        foreach ($semesters as $semester => $titles) {
            foreach ($titles as $title) {
                $subjects[$number] = ['name' => $title, 'semester' => $semester + 1, 'credits' => $number === 139 ? 6 : 3,
                    'prerequisites' => $prerequisites[$number] ?? []];
                $number++;
            }
        }

        $plans = $this->catalogue($accounts['dean'], $base, $subjects)[self::DEGREE];
        $pd = User::lockForUpdate()->findOrFail($accounts['pd']->id);
        $pd->forceFill(['assigned_programmes' => array_values(array_unique([
            ...($pd->assigned_programmes ?? array_filter([$pd->program_code])), self::DEGREE,
        ]))])->save();
        AuditLog::log($accounts['admin']->id, 'Fictional degree added to PD scope', 'Staff #'.$pd->id);
        $officer = $accounts['officer'];
        $cases = [
            ['Nadia Lim', 'upload'], ['Jia Min Teh', 'transcript-pending'], ['Aina Rahman', 'assignment-ready'],
            ['Ethan Wong', 'email-retry'], ['Sofia Hassan', 'extraction'], ['Haziq Tan', 'assessment-draft'],
            ['Anika Nair', 'assessment-reviewed'], ['Rayyan Iskandar', 'plan-draft'], ['Mei Chen', 'term-limit'],
            ['Kavya Raman', 'registration-ready'], ['Daniel Goh', 'publication-ready'], ['Avery Tan', 'transfer'],
            ['Isaac Lee', 'standard'], ['Elena Soh', 'standard-may'], ['Amelia Ng', 'international'],
            ['Naveen Kumar', 'exchange'], ['Yasmin Chong', 'standard-september'], ['Victor Low', 'standard-new'],
        ];
        foreach ($cases as $stage => [$name, $slug]) {
            $transfer = $stage < count(self::SCENARIOS);
            $group = in_array($stage, [2, 5, 8, 13, 15], true) ? 'B' : 'A';
            $cohort = $group === 'B' ? 'MAY' : ($stage === 16 ? 'SEP' : 'JAN');
            $case = Application::create([
                'reference' => 'CT-2027-D'.(901 + $stage), 'name' => $name, 'email' => "degree.$slug@example.test",
                'program_code' => self::DEGREE, 'intake' => 'DEMO-'.$cohort.'27', 'intake_type' => 'Intake '.$group,
                'student_type' => $transfer ? 'Credit Transfer' : match ($slug) {
                    'international' => 'International', 'exchange' => 'Exchange', default => 'Normal',
                },
                'status' => 'submitted', 'created_by' => $officer->id,
                'source_institution' => $transfer ? 'Westbridge College' : null,
                'source_qualification' => $transfer ? 'Diploma in Information Technology' : null,
                'requirements' => 'Fictional demonstration · '.(self::SCENARIOS[$stage] ?? 'Standard study route'),
            ]);
            AuditLog::log($officer->id, 'Fictional provisional student record created', 'Application #'.$case->id);
            if ($transfer) {
                $this->transfer($case, $plans[$group], $pd, $accounts['dean'], $officer, $officer, $base, $stage, $stage);
            } elseif ($stage < 17) {
                $this->register($case, $plans[$group], null, $officer, $base, $stage);
            } else {
                $this->document($case, 'registration', $officer, $base, [], true);
            }
        }

        $this->renderEvidence();
        AuditLog::log($accounts['admin']->id, 'Fictional nine-semester dataset installed', '18 local cases for '.self::DEGREE.'.');

        return count($cases);
    }

    private function degreeCalendar(string $code, string $name, array $subjects): string
    {
        $csv = fopen('php://temp', 'w+');
        foreach (['A' => ['01', '09'], 'B' => ['05']] as $track => $months) {
            fputcsv($csv, ['Programme code', $code], escape: '');
            fputcsv($csv, ['Programme name', $name], escape: '');
            fputcsv($csv, ['Intake '.$track], escape: '');
            $calendar = [];
            foreach ([2027, 2028] as $year) {
                foreach ($months as $month) {
                    $cohort = CarbonImmutable::createFromDate($year, (int) $month, 1);
                    $label = substr(self::MONTHS[$month][0], 0, 1).$cohort->format('y');
                    foreach (range(1, 9) as $semester) {
                        $calendar[$semester][$cohort->addMonths(4 * ($semester - 1))->format('Y-m')] = $label;
                    }
                }
            }
            $terms = array_unique(array_merge(...array_map('array_keys', $calendar)));
            sort($terms);
            fputcsv($csv, ['Semester', 'Module Code', 'Module Name', 'Credit Value', 'Prerequisites', ...$terms], escape: '');
            foreach ($subjects as $number => $subject) {
                $semester = $track === 'B' ? match ($number) {104 => 2, 109 => 1, default => $subject['semester']} : $subject['semester'];
                $prerequisites = implode(',', array_map(fn ($required) => $code.$required, $subject['prerequisites']));
                $cells = array_map(fn ($term) => $calendar[$semester][$term] ?? '', $terms);
                fputcsv($csv, [$semester, $code.$number, $subject['name'], $subject['credits'], $prerequisites, ...$cells], escape: '');
            }
            fputcsv($csv, ['', '', 'Total', array_sum(array_column($subjects, 'credits'))], escape: '');
        }
        rewind($csv);
        $contents = stream_get_contents($csv);
        fclose($csv);

        return $contents;
    }

    private function delegate(User $officer, string $name, string $slug, array $tasks): User
    {
        $user = User::forceCreate(['name' => $name, 'email' => "walkthrough.$slug@example.test", 'role_id' => 5,
            'data_origin' => 'local_test', 'delegated_by' => $officer->id, 'delegated_tasks' => $tasks, 'password' => Hash::make(Str::random(64))]);
        AuditLog::log($officer->id, 'Fictional administrative subaccount created', 'Staff #'.$user->id);
        return $user;
    }

    private function staffExamples(User $admin, User $dean): void
    {
        foreach ([
            ['Dr Suresh Menon', 2, 'pd'], ['Dr Evelyn Chia', 2, 'pd'], ['Prof Nadia Samsudin', 2, 'dean'],
            ['Adam Farid', 3, null], ['Dr Sofia Ishak', 3, null], ['Priya Gopal', 5, null], ['Marcus Leong', 3, null],
        ] as $index => [$name, $role, $position]) {
            $member = User::forceCreate(['name' => $name, 'email' => 'walkthrough.staff'.($index + 1).'@example.test',
                'data_origin' => 'local_test', 'role_id' => $role, 'staff_position' => $position, 'password' => Hash::make(Str::random(64)),
                'staff_faculty' => $position === 'dean' ? $dean->staff_faculty : null,
                'assigned_programmes' => $position === 'pd' ? ['FCS', 'FDA', 'FIS'] : null]);
            AuditLog::log($admin->id, 'Fictional staff account created', 'Staff #'.$member->id);
            if ($index === 6) {
                $member->delete();
                AuditLog::log($admin->id, 'Fictional staff account archived', 'Staff #'.$member->id);
            }
        }
    }

    private function makeCase(int $index, string $programme, int $year, string $month, string $track, User $creator): Application
    {
        $ordinal = 201 + $index;
        $first = self::FIRST_NAMES[$index % count(self::FIRST_NAMES)];
        $last = self::SURNAMES[(7 * $index + intdiv($index, 24)) % count(self::SURNAMES)];
        $transfer = $index < 96;
        $case = Application::create([
            'reference' => 'CT-2027-T'.$ordinal, 'name' => "$first $last", 'email' => "walkthrough.$ordinal@example.test",
            'program_code' => $programme, 'intake' => 'DEMO-'.self::MONTHS[$month][0].substr((string) $year, -2), 'intake_type' => 'Intake '.$track,
            'student_type' => $transfer ? 'Credit Transfer' : ['Normal', 'Exchange', 'International'][$index % 3],
            'status' => 'submitted', 'created_by' => $creator->id,
            'source_institution' => $transfer ? 'Westbridge College' : null,
            'source_qualification' => $transfer ? 'Diploma in Applied Studies' : null,
            'requirements' => $transfer ? 'Fictional walkthrough · '.self::SCENARIOS[$index % count(self::SCENARIOS)] : 'Fictional walkthrough · Registered student',
        ]);
        AuditLog::log($creator->id, 'Fictional provisional student record created', 'Application #'.$case->id);
        return $case;
    }

    private function transfer(Application $case, StudyPlan $plan, User $pd, User $dean, User $officer, User $delegate, string $base, int $stage, int $index): void
    {
        if ($stage === 0) {
            return;
        }

        $subjects = $plan->modules->sortBy('module_code')->values();
        $degree = $case->program_code === self::DEGREE;
        foreach (['application_checklist', 'registration', 'credit_transfer', 'transcript', 'syllabus'] as $kind) {
            if ($stage === 1 && $kind === 'transcript' || $stage === 2 && $kind === 'syllabus' && $index % 2 === 0) {
                continue;
            }
            $evidenceModules = $degree && $kind === 'credit_transfer' ? $subjects : $subjects->take($degree ? 5 : 3);
            $this->document($case, $kind, $delegate, $base, $evidenceModules->all(), $stage > 1,
                $kind === 'credit_transfer' && ($degree || ($stage === 4 && $index % 2 === 0)));
        }
        if ($stage === 2 || ($degree && $stage > 2)) {
            $case->update(['application_checklist' => collect(ApplicationChecklist::items())
                ->map(fn () => ['status' => 'verified', 'checked_by' => $delegate->id, 'checked_at' => now()->toISOString()])->all()]);
        }
        if ($stage < 3) {
            return;
        }

        $attempt = now()->subDays(5);
        DB::table('case_assignments')->insert(['application_id' => $case->id, 'pic_id' => $pd->id, 'assigned_by' => $delegate->id,
            'email_status' => $stage === 3 ? 'failed' : 'sent', 'email_attempted_at' => $attempt, 'created_at' => $attempt, 'updated_at' => $attempt]);
        $case->assigned_pic_id = $pd->id;
        $case->update(['assigned_by' => $delegate->id, 'assigned_at' => $attempt,
            'handoff_fingerprint' => $case->handoffFingerprint(), 'status' => 'review']);
        AuditLog::log($delegate->id, 'Fictional reviewer assignment recorded', 'Application #'.$case->id.'; simulated email '.($stage === 3 ? 'failure.' : 'delivery.'));
        SystemNotification::create(['user_id' => $pd->id, 'actor_id' => $delegate->id, 'priority' => 'high',
            'title' => 'Fictional review case assigned', 'message' => 'Review '.$case->reference.' when ready.',
            'action_url' => route('exemptions.show', $case), 'read_at' => $stage > 5 ? now() : null]);
        if ($stage < 5) {
            return;
        }

        $assessment = $this->assess($case, $plan, $pd, $subjects, $stage);
        if ($stage < 7) {
            return;
        }
        $planner = app(PersonalStudyPlanner::class);
        $snapshot = app(PortalPlanningSnapshot::class)->build($case, $assessment);
        $locked = $degree && $stage === 11 ? ['DCS9105' => '2027-05'] : [];
        $proposal = $planner->propose($snapshot, app(IntakeRotation::class)->cohortTerm($case->intake), $stage === 8 ? 2 : ($degree ? 15 : 9), $locked);
        if ($stage !== 8 && $proposal['unallocated']) {
            throw new RuntimeException('Walkthrough plan has unintended unallocated modules for '.$case->reference);
        }
        $reviewed = $stage >= 9;
        if ($reviewed) {
            $planner->validate($snapshot, $proposal);
        }
        $personal = $case->personalPlans()->create(['exemption_assessment_id' => $assessment->id, 'curriculum_import_id' => $plan->curriculum_import_id,
            'version' => 1, 'input_hash' => $planner->hash($snapshot), 'inputs' => $snapshot, 'proposal' => $proposal,
            'created_by' => $pd->id, 'status' => $reviewed ? 'approved' : 'draft', 'approved_by' => $reviewed ? $dean->id : null,
            'approved_at' => $reviewed ? now()->subDays(2) : null]);
        AuditLog::log($reviewed ? $dean->id : $pd->id, $reviewed ? 'Fictional study plan reviewed' : 'Fictional study plan drafted', 'Application #'.$case->id);
        if ($stage < 10) {
            return;
        }

        $student = $this->register($case, $plan, $personal, $officer, $base, $index);
        if ($stage === 11) {
            abort_unless($case->fresh()->currentPersonalPlan()?->id === $personal->id, 422, 'Published walkthrough plan would be stale on enrolment.');
            $personal->update(['published_at' => now()->subDay()]);
            AuditLog::log($pd->id, 'Fictional study plan published', 'Application #'.$case->id);
            if ($degree || $index % 24 === 11) {
                app(Awards::class)->approve($case, $dean->id, 'Fictional approved award for the local walkthrough.');
            }
            if ($index % 24 === 23 && $index > 23) {
                $this->result($student, $subjects[1]->id, 'B+', true, 3.33);
                AuditLog::log($dean->id, 'Fictional result added after publication', 'Application #'.$case->id.'; review the existing plan.');
            }
        }
    }

    private function assess(Application $case, StudyPlan $plan, User $pd, Collection $subjects, int $stage): ExemptionAssessment
    {
        $reviewed = $stage > 5;
        $term = app(IntakeRotation::class)->cohortTerm($case->intake);
        $end = CarbonImmutable::createFromFormat('!Y-m', $term)->subMonth();
        $assessment = $case->assessments()->create(['reviewer_id' => $pd->id, 'study_plan_id' => $plan->id, 'intake_track' => $plan->intakeKey(),
            'status' => $reviewed ? 'reviewed' : 'draft', 'version' => 1, 'form_reference' => 'RU/CT/'.$case->reference.'/'.$case->program_code,
            'template_version' => 'RU-ADM-FR-095-v1.0', 'handoff_fingerprint' => $case->handoff_fingerprint,
            'study_from' => $end->subMonths(23)->format('Y-m'), 'study_to' => $end->format('Y-m'), 'prior_study_status' => 'completed',
            'source_cgpa' => '3.33 / 4.00', 'reviewed_at' => $reviewed ? now()->subDays(3) : null]);
        $recommendations = $reviewed ? [['recommend', 3, 'B+'], [$stage === 6 ? 'recommend' : 'decline', $stage === 6 ? 2 : 0, 'B']]
            : [['clarify', 0, 'B+']];
        if ($case->program_code === self::DEGREE && $stage > 6) {
            $recommendations = [['recommend', 3, 'B+'], ['recommend', 3, 'B'], ['recommend', 3, 'A-'], ['recommend', 3, 'B+'], ['decline', 0, 'B']];
        }
        foreach ($recommendations as $i => [$decision, $credits, $grade]) {
            $assessment->rows()->create(['source_code' => 'WB'.(101 + $i), 'source_title' => $subjects[$i]->module_name, 'source_credits' => 3,
                'source_grade' => $grade, 'source_scale' => '4.00 GPA', 'module_id' => $subjects[$i]->id, 'mapped_grade' => $credits ? 'EX' : 'Not recorded',
                'credit_kind' => 'credit', 'decision' => $decision, 'exempted_credits' => $credits,
                'rationale' => match ($decision) {
                    'clarify' => 'Request a more detailed assessment breakdown before accepting this mapping.',
                    'decline' => 'The prior module omits a core learning outcome in the receiving curriculum.',
                    default => $credits === 3 ? 'Matching learning outcomes, level and credit value on the fictional evidence.' : 'Partial recommendation retained in the remaining study plan.',
                }]);
        }
        if ($reviewed) {
            $checks = ['recognition' => true, 'equivalence' => true, 'grade_scale' => true, 'source_status' => true, 'transfer_type' => 'vertical'];
            $snapshot = app(Eligibility::class)->check($assessment, $checks);
            $assessment->update(['credit_policy_id' => $snapshot['id'], 'policy_snapshot' => $snapshot, 'eligibility_checks' => $checks,
                'exemptions_approved_at' => now()->subDays(3), 'exemptions_approved_by' => $pd->id, 'approval_note' => 'Fictional academic review.']);
        }
        AuditLog::log($pd->id, $reviewed ? 'Fictional exemption assessment reviewed' : 'Fictional exemption assessment draft saved', 'Application #'.$case->id.', assessment #'.$assessment->id);
        return $assessment;
    }

    private function register(Application $case, StudyPlan $plan, ?PersonalStudyPlan $personal, User $officer, string $base, int $index): User
    {
        $degree = $case->program_code === self::DEGREE;
        $studentId = $degree ? 'D27'.(901 + $index) : 'T26'.(201 + $index);
        $demoLogin = $index === 11 || ($degree && $index === 12);
        $student = User::forceCreate(['name' => $case->name, 'email' => $case->email, 'student_id' => $studentId,
            'password' => Hash::make($demoLogin ? 'DemoPortal!2026' : Str::random(64)), 'data_origin' => 'local_test',
            'role_id' => 4, 'program_code' => $case->program_code, 'intake_semester' => $case->intake, 'intake_type' => $case->intake_type,
            'current_semester' => $degree && ! $personal ? 3 : ($index >= 96 ? 2 : 1), 'student_type' => $case->student_type, 'payment_status' => 'paid',
            'study_plan_id' => $plan->id, 'assigned_pic_id' => $case->assigned_pic_id]);
        $case->update(['user_id' => $student->id, 'student_id' => $student->student_id, 'status' => 'enrolled',
            'registered_at' => now()->subDays(2), 'payment_reference' => $degree ? 'PAY-DEMO-'.$studentId : 'PAY-T26-'.(201 + $index),
            'payment_verified_at' => now()->subDays(2), 'payment_verified_by' => $officer->id]);
        $this->document($case, 'payment', $officer, $base, [], true);
        if ($personal) {
            $document = $this->document($case, 'registration_plan', $officer, $base, $personal->proposal['allocations'], true);
            $case->update(['registration_plan_id' => $personal->id, 'registration_document_id' => $document->id]);
        } else {
            $subjects = $plan->modules->sortBy('module_code')->values();
            $this->document($case, 'registration', $officer, $base, [], true);
            if ($degree) {
                foreach ($subjects as $module) {
                    $semester = (int) $module->pivot->semester_no;
                    if ($semester < 3) {
                        $failed = (int) substr($module->module_code, -3) === 106 && $index !== 12;
                        $this->result($student, $module->id, $failed ? 'F' : 'B+', ! $failed, $failed ? 0 : 3.33, $semester);
                    } elseif ($semester === 3 && $index % 2 === 0) {
                        $this->result($student, $module->id, 'IP', false, 0, $semester);
                    }
                }
            } elseif ($index % 4 !== 0) {
                $this->result($student, $subjects[0]->id, 'A-', true, 3.67);
                $this->result($student, $subjects[1]->id, $index % 3 ? 'B' : 'F', $index % 3 !== 0, $index % 3 ? 3.0 : 0);
                $this->result($student, $subjects[2]->id, 'IP', false, 0);
            }
            if ($index >= 116) {
                $student->delete();
                AuditLog::log($officer->id, 'Fictional student record archived', 'Student #'.$student->id.', Application #'.$case->id);
            }
        }
        AuditLog::log($officer->id, 'Fictional student registration and payment confirmed', 'Student #'.$student->id.', Application #'.$case->id);
        return $student;
    }

    private function result(User $student, int $module, string $grade, bool $passed, float $points, int $semester = 1): void
    {
        AcademicRecord::create(['student_id' => $student->id, 'module_id' => $module, 'grade' => $grade, 'grade_points' => $points,
            'completion_semester' => 'Semester '.$semester, 'is_latest_passing_attempt' => $passed, 'source_system' => 'local_test',
            'source_reference' => 'Walkthrough '.$student->student_id.'-'.$module]);
    }

    private function document(Application $case, string $kind, User $author, string $base, array $subjects, bool $verified, bool $csv = false): ApplicationDocument
    {
        $names = ['application_checklist' => 'Application checklist', 'registration' => 'Application for admission',
            'credit_transfer' => 'Credit transfer request', 'transcript' => 'Academic transcript', 'syllabus' => 'Module outlines',
            'payment' => 'Payment verification record', 'registration_plan' => 'Reviewed personalised study plan'];
        $name = $names[$kind];
        $degree = $case->program_code === self::DEGREE;
        $workbook = $degree && $csv;
        $path = "$base/{$case->reference}/".Str::slug($name).($workbook ? '.xlsx' : ($csv ? '.csv' : '.pdf'));
        if ($workbook) {
            $this->write($path, $this->degreeExemptionForm($case, $subjects));
        } elseif ($csv) {
            $subject = $subjects[0];
            $buffer = fopen('php://temp', 'w+');
            fputcsv($buffer, ['Receiving programme code', '', $case->program_code], escape: '');
            fputcsv($buffer, ['Reference Number', '', 'RU/CT/'.$case->reference.'/'.$case->program_code], escape: '');
            fputcsv($buffer, [1, $subject->module_name, $subject->module_code, 3, $subject->module_name, '', '', 'B+', 3, 3, 'Fictional evidence for extraction testing.'], escape: '');
            rewind($buffer);
            $this->write($path, stream_get_contents($buffer));
            fclose($buffer);
        } else {
            $this->pdfs[] = ['path' => $path, 'kind' => $kind, 'title' => $name, 'name' => $case->name, 'reference' => $case->reference,
                'programme' => $case->program_code, 'programme_name' => $degree ? self::DEGREE_NAME : self::PROGRAMMES[$case->program_code][0],
                'intake' => app(IntakeRotation::class)->cohortTerm($case->intake), 'student_id' => $case->student_id,
                'institution' => $case->source_institution, 'qualification' => $case->source_qualification, 'payment' => $case->payment_reference,
                'subjects' => array_map(fn ($subject) => is_array($subject) ? $subject : ['code' => $subject->module_code, 'name' => $subject->module_name, 'credits' => $subject->credit_hours], $subjects)];
        }
        $document = $case->documents()->create(['kind' => $kind, 'path' => $path, 'original_name' => basename($path), 'uploaded_by' => $author->id,
            'verified_by' => $verified ? $author->id : null, 'verified_at' => $verified ? now()->subDays(5) : null]);
        AuditLog::log($author->id, $verified ? 'Fictional evidence uploaded and verified' : 'Fictional evidence uploaded', 'Application #'.$case->id.', document #'.$document->id);
        return $document;
    }

    private function degreeExemptionForm(Application $case, array $subjects): string
    {
        $end = CarbonImmutable::createFromFormat('!Y-m', app(IntakeRotation::class)->cohortTerm($case->intake))->subMonth();
        $values = [
            'A7' => self::DEGREE_NAME, 'A8' => 'FICTIONAL TEST DOCUMENT',
            'C10' => ': RU/CT/'.$case->reference.'/'.self::DEGREE, 'C11' => ': '.$case->name, 'H11' => $case->intake,
            'C12' => ': '.$case->source_institution, 'C13' => ': '.$case->source_qualification,
            'C14' => ': '.$end->subMonths(23)->format('m/Y').' to '.$end->format('m/Y'),
            'C15' => ': Completed', 'C16' => ': 3.33 / 4.00', 'H61' => 120,
            'C61' => 4, 'C63' => 12, 'H62' => '', 'H63' => '',
        ];
        foreach ($subjects as $index => $subject) {
            $row = 20 + $index;
            $values += ['A'.$row => $index + 1, 'B'.$row => $subject->module_name, 'D'.$row => $subject->credit_hours];
            if ($index < 4) {
                $values += ['E'.$row => $subject->module_name, 'H'.$row => ['B+', 'B', 'A-', 'B+'][$index], 'I'.$row => 3,
                    'J'.$row => 3, 'K'.$row => 'Fictional request. Review against the transcript.'];
            }
        }

        return app(ExemptionWorksheet::class)->xlsx(['values' => $values]);
    }

    private function renderEvidence(): void
    {
        $process = new Process([$this->option('python'), base_path('tools/build-walkthrough-evidence.py'),
            Storage::disk('local')->path(''), public_path('images/raffles-university-logo.png')]);
        $process->setInput(json_encode($this->pdfs, JSON_THROW_ON_ERROR))->setTimeout(120)->mustRun();
    }

    private function write(string $path, string $contents): void
    {
        if (! Storage::disk('local')->put($path, $contents)) {
            throw new RuntimeException('Could not write local walkthrough evidence.');
        }
    }
}
