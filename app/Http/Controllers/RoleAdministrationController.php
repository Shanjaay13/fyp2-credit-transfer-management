<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\AuditLog;
use App\Models\IntakeCohort;
use App\Models\Program;
use App\Models\User;
use App\Services\FictionalPresentation;
use App\Services\IntakeRotation;
use App\Services\SampleApplicationDocuments;
use App\Services\TermCreditLimits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RoleAdministrationController extends Controller
{
    public const STAFF_ROLES = ['admin' => [1, null], 'officer' => [5, null], 'pd' => [2, 'pd'], 'dean' => [2, 'dean'], 'lecturer' => [3, null]];
    public const TASKS = ['entry' => 'Provisional records', 'documents' => 'Documents', 'assign' => 'Case assignment and email', 'activate' => 'Registration and payment'];

    public function students(Request $request)
    {
        $filters = $request->validate(['q' => 'nullable|string|max:120', 'programme' => 'nullable|string|max:50',
            'intake' => 'nullable|string|max:50', 'archived' => 'nullable|boolean']);
        $students = User::where('role_id', 4)->when($request->boolean('archived'), fn ($q) => $q->onlyTrashed())
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($q) => $q->whereLike('name', "%{$term}%")->orWhereLike('student_id', "%{$term}%")))
            ->when($filters['programme'] ?? null, fn ($q, $code) => $q->where('program_code', $code))
            ->when($filters['intake'] ?? null, fn ($q, $code) => $q->where('intake_semester', $code))
            ->orderBy('name')->paginate(25)->withQueryString();
        return view('roles.admin-students', compact('students') + $this->catalogues());
    }

    public function student(User $student)
    {
        abort_unless($student->isStudent(), 404);
        $case = Application::withTrashed()->where('user_id', $student->id)->latest('id')->first();
        AuditLog::log(auth()->id(), 'Restricted student record opened', 'Student #'.$student->id);
        return view('roles.admin-student', compact('student', 'case') + $this->catalogues());
    }

    public function updateStudent(Request $request, User $student, IntakeRotation $rotation)
    {
        abort_unless($student->isStudent(), 404);
        $data = $request->validate(['name' => 'required|string|max:255',
            'program_code' => ['required', Rule::exists('programs', 'code')->whereNull('deleted_at')],
            'intake_semester' => ['required', Rule::exists('intake_cohorts', 'code')->whereNull('deleted_at')],
            'intake_type' => ['required', 'regex:/^Intake [A-Z0-9_-]{1,20}$/'],
            'student_type' => ['required', Rule::in(array_keys(IntakeCaseController::CATEGORIES))]]);
        DB::transaction(function () use ($student, $data, $request, $rotation) {
            $record = User::lockForUpdate()->findOrFail($student->id);
            abort_unless($record->isStudent(), 404);
            $changed = array_keys(array_filter($data, fn ($value, $field) => $record->$field !== $value, ARRAY_FILTER_USE_BOTH));
            if (array_intersect(['program_code', 'intake_semester', 'intake_type'], $changed)) {
                $group = Str::after($data['intake_type'], 'Intake ');
                $choices = $rotation->choices($data['program_code'], $data['intake_semester']);
                if ($choices && ! in_array($group, $choices, true)) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['intake_type' => 'Choose a group from the published calendar: '.implode(', ', $choices).'.']);
                }
                $data['study_plan_id'] = $rotation->template($data['program_code'], $data['intake_semester'], $group)?->id;
            }
            if (! $changed) {
                return;
            }
            $record->fill($data);
            $changes = AuditLog::changes($record->getOriginal(), $record->only(['program_code', 'intake_semester', 'intake_type', 'student_type', 'study_plan_id']));
            $record->save();
            AuditLog::log($request->user()->id, 'Student profile updated', 'Student #'.$record->id.'. Changed: '.implode(', ', $changed), changes: $changes);
        });
        return back()->with('success', 'Student details saved.');
    }

    public function staff(Request $request)
    {
        $roleLabels = [
            'admin' => 'System Administrator',
            'dean' => 'Dean',
            'lecturer' => 'Lecturer',
            'officer' => 'Administration Officer',
            'pd' => 'Programme Director',
            'other' => 'Other staff roles',
        ];
        $filters = $request->validate([
            'q' => 'nullable|string|max:120',
            'roles' => 'nullable|array|max:6',
            'roles.*' => ['required', 'string', Rule::in(array_keys($roleLabels))],
        ]);
        $search = trim($filters['q'] ?? '');
        $selectedRoles = $filters['roles'] ?? [];
        $staffGroup = <<<'SQL'
            CASE
                WHEN role_id = 1 THEN 'admin'
                WHEN role_id = 2 AND staff_position = 'dean' THEN 'dean'
                WHEN role_id = 2 THEN 'pd'
                WHEN role_id = 3 THEN 'lecturer'
                WHEN role_id = 5 THEN 'officer'
                ELSE 'other'
            END
            SQL;
        $staff = User::select('users.*')->selectRaw("{$staffGroup} AS staff_group")
            ->where('role_id', '!=', 4)
            ->when($request->boolean('archived'), fn ($query) => $query->onlyTrashed())
            ->when($search !== '', fn ($query) => $query->where(fn ($match) => $match
                ->whereLike('name', "%{$search}%")->orWhereLike('email', "%{$search}%")))
            ->when($selectedRoles, fn ($query) => $query->whereIn(DB::raw($staffGroup), $selectedRoles))
            ->orderBy('staff_group')->orderBy('name')->orderBy('id')->paginate(25)->withQueryString();
        $staffGroups = $staff->getCollection()->groupBy('staff_group');
        $pending = Application::with(['pic' => fn ($q) => $q->withTrashed()])->whereNotNull('assigned_pic_id')
            ->where(fn ($q) => $q->whereDoesntHave('pic')->orWhereHas('pic', fn ($p) => $p->where('role_id', '!=', 2)->orWhere('staff_position', 'dean')))
            ->where(fn ($q) => $q->whereNull('user_id')->orWhereHas('student'))
            ->select(['id', 'reference', 'program_code', 'assigned_pic_id'])->latest('id')->get();
        return view('roles.staff', compact('staff', 'staffGroups', 'roleLabels', 'selectedRoles', 'pending', 'search') + $this->catalogues());
    }

    public function saveStaff(Request $request, ?User $staff = null)
    {
        abort_if($staff?->isStudent(), 404);
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $data = $request->validate(['name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($staff?->id)],
            'role' => ['required', Rule::in(array_keys(self::STAFF_ROLES))],
            'password' => $staff ? 'prohibited' : 'required|string|min:12|max:72',
            'assigned_programmes' => 'nullable|array', 'assigned_programmes.*' => [Rule::exists('programs', 'code')->whereNull('deleted_at')],
            'staff_faculty' => ['nullable', 'required_if:role,dean', Rule::exists('programs', 'department')->whereNull('deleted_at')],
            'can_import' => 'sometimes|boolean', 'can_publish' => 'sometimes|boolean']);
        abort_if($staff?->id === $request->user()->id && $data['role'] !== 'admin', 422, 'Your own administrator role must stay active.');
        DB::transaction(function () use ($staff, $data, $request) {
            $record = $staff ? User::lockForUpdate()->findOrFail($staff->id) : new User;
            abort_if($record->isStudent(), 404);
            [$role, $position] = self::STAFF_ROLES[$data['role']];
            $record->forceFill(['name' => $data['name'], 'email' => $data['email'], 'role_id' => $role, 'staff_position' => $position,
                'assigned_programmes' => ($position === 'pd' || $role === 3) ? array_values(array_unique($data['assigned_programmes'] ?? [])) : null,
                'staff_faculty' => ($position === 'dean' || $role === 3) ? ($data['staff_faculty'] ?? null) : null,
                'can_import_academic_data' => $position && $request->boolean('can_import'),
                'can_publish_academic_data' => $position && $request->boolean('can_publish'),
                'delegated_by' => $role === 5 ? $record->delegated_by : null,
                'delegated_tasks' => $role === 5 ? $record->delegated_tasks : null]);
            if (! $staff) {
                $record->password = Hash::make($data['password']);
            }
            $fields = array_diff(array_keys($record->getDirty()), ['password']);
            if ($staff && ! $fields) {
                return;
            }
            $tracked = ['role_id', 'staff_position', 'assigned_programmes', 'staff_faculty', 'can_import_academic_data', 'can_publish_academic_data'];
            $changes = AuditLog::changes($record->getOriginal(), $record->only($tracked));
            $record->save();
            AuditLog::log($request->user()->id, $staff ? 'Staff account and role updated' : 'Staff account created',
                'Staff #'.$record->id.'. Changed: '.implode(', ', $fields), changes: $changes);
        });
        return back()->with('success', 'Staff account saved.');
    }

    public function archive(Request $request, int $id)
    {
        $restore = $request->routeIs('portal.admin.restore');
        DB::transaction(function () use ($request, $id, $restore) {
            $user = User::withTrashed()->lockForUpdate()->findOrFail($id);
            abort_if($user->id === $request->user()->id, 422, 'You cannot archive your own account.');
            abort_unless($restore === $user->trashed(), 422);
            if ($restore) {
                $user->restore();
            } else {
                $user->delete();
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }
            AuditLog::log($request->user()->id, ($user->isStudent() ? 'Student' : 'Staff').' record '.($restore ? 'restored' : 'archived'),
                ($user->isStudent() ? 'Student #' : 'Staff #').$user->id, changes: [
                    'account_status' => ['before' => $restore ? 'Archived' : 'Active', 'after' => $restore ? 'Active' : 'Archived'],
                ]);
        });
        return back()->with('success', $restore ? 'Record restored.' : 'Record archived.');
    }

    public function subaccounts(Request $request)
    {
        abort_unless($request->user()->isOfficer() && ! $request->user()->delegated_by, 403);
        $staff = User::withTrashed()->where('delegated_by', $request->user()->id)->orderBy('name')->get();
        return view('roles.subaccounts', compact('staff'));
    }

    public function saveSubaccount(Request $request, ?User $staff = null)
    {
        abort_unless($request->user()->isOfficer() && ! $request->user()->delegated_by, 403);
        abort_if($staff && ($staff->delegated_by !== $request->user()->id || ! $staff->isOfficer()), 404);
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $data = $request->validate(['name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($staff?->id)],
            'password' => $staff ? 'prohibited' : 'required|string|min:12|max:72',
            'tasks' => 'required|array|min:1', 'tasks.*' => [Rule::in(['entry', 'documents', 'assign'])]]);
        DB::transaction(function () use ($staff, $data, $request) {
            $record = $staff ? User::where('delegated_by', $request->user()->id)->where('role_id', 5)->lockForUpdate()->findOrFail($staff->id) : new User;
            $record->forceFill(['name' => $data['name'], 'email' => $data['email'], 'role_id' => 5,
                'delegated_by' => $request->user()->id, 'delegated_tasks' => array_values(array_unique($data['tasks']))]);
            if (! $staff) {
                $record->password = Hash::make($data['password']);
            }
            $record->save();
            AuditLog::log($request->user()->id, $staff ? 'Administrative subaccount updated' : 'Administrative subaccount created', 'Staff #'.$record->id);
        });
        return back()->with('success', 'Subaccount saved.');
    }

    public function deactivateSubaccount(Request $request, User $staff)
    {
        abort_unless($request->user()->isOfficer() && ! $request->user()->delegated_by, 403);
        DB::transaction(function () use ($request, $staff) {
            $record = User::where('delegated_by', $request->user()->id)->where('role_id', 5)->lockForUpdate()->findOrFail($staff->id);
            $record->delete();
            DB::table('sessions')->where('user_id', $record->id)->delete();
            AuditLog::log($request->user()->id, 'Administrative subaccount deactivated', 'Staff #'.$record->id);
        });
        return back()->with('success', 'Subaccount deactivated.');
    }

    public function audit(Request $request)
    {
        $data = $request->validate(['staff' => 'nullable|integer', 'action' => 'nullable|string|max:100', 'student_id' => 'nullable|string|max:100',
            'case' => 'nullable|string|max:255', 'from' => 'nullable|date_format:Y-m-d',
            'to' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('from'), 'after_or_equal:from')]]);
        $reference = $data['case'] ?? null;
        if ($reference && ! Application::withTrashed()->where('reference', $reference)->exists()) {
            foreach (SampleApplicationDocuments::REFERENCES as $sample) {
                if (FictionalPresentation::clean($sample) === $reference) {
                    $reference = $sample;
                    break;
                }
            }
        }
        $actor = $request->user();
        $logs = AuditLog::with(['user', 'subject', 'application']);
        if ($actor->isOfficer()) {
            $logs->where(fn ($q) => $q->where('user_id', $actor->id)->orWhereIn('user_id', User::withTrashed()->where('delegated_by', $actor->id)->select('id')));
        }
        $logs->when($data['staff'] ?? null, fn ($q, $id) => $q->where('user_id', $id))
            ->when($data['action'] ?? null, fn ($q, $action) => $q->whereLike('action', "%{$action}%"))
            ->when($data['student_id'] ?? null, fn ($q, $id) => $q->where(fn ($q) => $q->whereHas('subject', fn ($u) => $u->where('student_id', $id))->orWhereHas('application', fn ($a) => $a->where('student_id', $id))))
            ->when($reference, fn ($q, $reference) => $q->whereHas('application', fn ($a) => $a->where('reference', $reference)))
            ->when($data['from'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '>=', $date))
            ->when($data['to'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '<=', $date));
        return view('roles.audit', ['logs' => $logs->latest('created_at')->latest('id')->paginate(30)->withQueryString(),
            'officerView' => $actor->isOfficer(), 'filtered' => (bool) array_filter($data),
            'staff' => User::withTrashed()->where('role_id', '!=', 4)
                ->when($actor->isOfficer(), fn ($q) => $q->where(fn ($q) => $q->where('id', $actor->id)->orWhere('delegated_by', $actor->id)))->orderBy('name')->get()]);
    }

    public function rotation(Request $request)
    {
        if ($request->isMethod('post')) {
            $data = $request->validate(['reference_term' => ['required', 'date_format:Y-m', 'regex:/-(01|05|09)$/'], 'reference_group' => 'required|in:A,B']);
            DB::transaction(function () use ($request, $data) {
                if (DB::connection()->getDriverName() === 'pgsql') {
                    DB::select('select pg_advisory_xact_lock(117694622)');
                }
                $previous = (array) DB::table('intake_rotations')->where('id', 1)->lockForUpdate()->first();
                $changes = AuditLog::changes($previous, $data);
                if (! $changes) {
                    return;
                }
                DB::table('intake_rotations')->upsert([['id' => 1] + $data + ['updated_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]], ['id'], ['reference_term', 'reference_group', 'updated_by', 'updated_at']);
                AuditLog::log($request->user()->id, 'Admission intake rotation configured', 'Reference '.$data['reference_term'].' Group '.$data['reference_group'], changes: $changes);
            });
            return back()->with('success', 'Intake rotation saved for future cases.');
        }
        return view('roles.rotation', ['rotation' => DB::table('intake_rotations')->first()]);
    }

    public function creditLimits(Request $request, TermCreditLimits $limits)
    {
        abort_unless($request->user()->isAdmin(), 403);
        $settings = $limits->settings();
        $types = Program::orderBy('level')->distinct()->pluck('level')
            ->filter(fn ($level) => filled($level))->map(fn ($level) => trim($level))
            ->concat(array_keys($settings['type_limits']))
            ->unique(fn ($level) => mb_strtolower($level))
            ->mapWithKeys(fn ($level) => [hash('sha256', mb_strtolower($level)) => $level]);

        if ($request->isMethod('get')) {
            return view('roles.credit-limits', compact('settings', 'types'));
        }

        $data = $request->validate([
            'scope' => 'nullable|in:all,by_type',
            'default_limit' => 'required_if:scope,all|nullable|integer|between:1,60',
            'type_limits' => 'exclude_if:scope,all|nullable|array',
            'type_limits.*' => 'nullable|integer|between:1,60',
        ]);
        $typeLimits = [];
        foreach ($data['type_limits'] ?? [] as $id => $value) {
            if (! $types->has($id)) {
                throw ValidationException::withMessages(['type_limits' => 'The list of programme types changed. Reload and try again.']);
            }
            if ($value !== null) {
                $typeLimits[mb_strtolower($types[$id])] = (int) $value;
            }
        }
        ksort($typeLimits);
        $next = ['default_limit' => isset($data['default_limit']) ? (int) $data['default_limit'] : null, 'type_limits' => $typeLimits];
        DB::transaction(function () use ($request, $limits, $next) {
            $previous = $limits->settings(lock: true);
            $changes = AuditLog::changes(['university-wide credit limit' => $previous['default_limit']], ['university-wide credit limit' => $next['default_limit']]);
            foreach (array_keys($previous['type_limits'] + $next['type_limits']) as $type) {
                $label = $type.' credit limit';
                $changes += AuditLog::changes([$label => $previous['type_limits'][$type] ?? null], [$label => $next['type_limits'][$type] ?? null]);
            }
            if ($changes) {
                DB::table('term_credit_limits')->where('id', 1)->update([
                    'default_limit' => $next['default_limit'], 'type_limits' => json_encode($next['type_limits'], JSON_THROW_ON_ERROR),
                ]);
                AuditLog::log($request->user()->id, 'Shared term credit limits updated', 'University and programme type planning limits.', changes: $changes);
            }
        });

        return redirect()->route('portal.admin.credit-limits')->with('success', 'Term credit limits saved.');
    }

    private function catalogues(): array
    {
        return ['programmes' => Program::orderBy('name')->get(), 'intakes' => IntakeCohort::latest('year')->get()];
    }
}
