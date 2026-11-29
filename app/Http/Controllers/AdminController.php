<?php

namespace App\Http\Controllers;

use App\Models\AcademicRecord;
use App\Models\Application;
use App\Models\AuditLog;
use App\Models\Module;
use App\Models\MqaClassification;
use App\Models\Role;
use App\Models\SpecialStatus;
use App\Models\StudyPlan;
use App\Models\SystemNotification;
use App\Models\User;
use App\Services\AdminAuditTrail;
use App\Services\DatabaseInspector;
use App\Services\PicAssignmentNotifier;
use App\Services\PloSyncService;
use App\Services\TabularFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    protected $syncService;

    public function __construct(PloSyncService $syncService)
    {
        $this->syncService = $syncService;
    }

    public function index(Request $request)
    {
        if ($request->input('view', 'overview') === 'overview') {
            $cases = Application::where('student_type', 'Credit Transfer');
            $adminOverview = [
                'open' => (clone $cases)->where('status', '!=', 'enrolled')->count(),
                'unassigned' => (clone $cases)->where('status', '!=', 'enrolled')->whereNull('assigned_at')->count(),
                'completed' => (clone $cases)->where('status', 'enrolled')->count(),
                'cases' => (clone $cases)->where('status', '!=', 'enrolled')->latest('id')->limit(8)->get(),
            ];

            return view('admin.home', compact('adminOverview'));
        }

        // Automatically sync latest results from PLO
        $syncStats = $this->syncService->sync();

        // Ensure all students have a valid mapped study plan ID
        $this->autoSyncStudentStudyPlans();

        // Fetch students & lecturers
        $students = User::where('role_id', 4)->with('specialStatus', 'studyPlan', 'assignedPic')->get();
        $trashedStudents = User::onlyTrashed()->where('role_id', 4)->get();

        $lecturers = User::whereIn('role_id', [2, 3])->with('role')->get();
        $trashedLecturers = User::onlyTrashed()->whereIn('role_id', [2, 3])->get();

        $staffMembers = User::whereIn('role_id', [2, 3])->get();
        $allUsers = User::with('role')->get();
        $allModules = Module::with('classification')->orderBy('module_code')->get();
        $studyPlans = StudyPlan::with('modules.classification')->get();
        $auditLogs = app(AdminAuditTrail::class)->results($request);
        $auditGroups = AdminAuditTrail::GROUPS;
        $auditStudents = User::withTrashed()->where('role_id', 4)->orderBy('name')->get(['id', 'name', 'student_id', 'deleted_at']);
        $inspectorTables = app(DatabaseInspector::class)->catalogue();

        $roles = Role::all();
        $classifications = MqaClassification::all();
        $specialStatuses = SpecialStatus::all();

        // Real PLO metrics from database
        $realPloRecordCount = AcademicRecord::whereIn('source_system', ['plo_api', 'plo_database'])->count();
        $lastSuccessfulPlo = DB::table('plo_sync_runs')->whereIn('status', ['success', 'partial'])->latest('id')->value('created_at');
        $realPloLastSync = $lastSuccessfulPlo ?: 'Never verified';

        // Real uploaded roster files
        $recentRosters = collect();
        $rosterDir = storage_path('app/public/rosters');
        if (is_dir($rosterDir)) {
            $files = scandir($rosterDir);
            foreach ($files as $f) {
                if ($f === '.' || $f === '..') {
                    continue;
                }
                $filePath = $rosterDir.'/'.$f;
                $recentRosters->push([
                    'filename' => $f,
                    'size' => round(filesize($filePath) / 1024, 1).' KB',
                    'date' => date('d M Y', filemtime($filePath)),
                    'url' => route('admin.view-roster', $f),
                ]);
            }
        }

        // Calculate pending approval counts for Admin Overview dynamically
        $pendingApprovalsCount = $students->filter(fn ($u) => $u->isSpecialStatusPending())->count();
        $pendingCtCount = $students->filter(fn ($u) => $u->isSpecialStatusPending() && (str_contains(strtolower($u->student_type ?? ''), 'credit') || $u->special_status_id == 1))->count();
        $pendingIntlCount = $students->filter(fn ($u) => $u->isSpecialStatusPending() && (str_contains(strtolower($u->student_type ?? ''), 'international') || $u->special_status_id == 2))->count();
        $pendingExchangeCount = $students->filter(fn ($u) => $u->isSpecialStatusPending() && (str_contains(strtolower($u->student_type ?? ''), 'exchange') || $u->special_status_id == 3))->count();
        $pendingDirectCount = $students->filter(fn ($u) => $u->isSpecialStatusPending() && (str_contains(strtolower($u->student_type ?? ''), 'direct') || $u->special_status_id == 4))->count();

        return view('admin.dashboard', compact(
            'students',
            'trashedStudents',
            'lecturers',
            'trashedLecturers',
            'staffMembers',
            'allUsers',
            'allModules',
            'studyPlans',
            'auditLogs', 'auditGroups', 'inspectorTables', 'auditStudents',
            'roles',
            'classifications',
            'specialStatuses',
            'pendingApprovalsCount',
            'pendingCtCount',
            'pendingIntlCount',
            'pendingExchangeCount',
            'pendingDirectCount',
            'realPloRecordCount',
            'syncStats',
            'realPloLastSync',
            'recentRosters'
        ));
    }

    /**
     * Auto-assign StudyPlan IDs to students with unmapped study plan IDs.
     */
    private function autoSyncStudentStudyPlans()
    {
        $unmappedStudents = User::where('role_id', 4)->whereNull('study_plan_id')->get();
        foreach ($unmappedStudents as $st) {
            $program = $st->program_code;
            if (! $program) {
                continue;
            }
            $track = $st->intake_type ?: 'Intake A';

            $plan = StudyPlan::where('program_code', $program)->where('track', $track)->first()
                 ?? StudyPlan::where('program_code', $program)->first();

            if ($plan) {
                $st->update(['study_plan_id' => $plan->id]);
            }
        }
    }

    /**
     * Store new student profile manually.
     */
    public function storeStudent(Request $request)
    {
        if ($request->has('intake_month') && $request->has('intake_year')) {
            $request->merge([
                'intake_semester' => $request->input('intake_month').'-'.$request->input('intake_year'),
            ]);
        }

        $data = $request->validate([
            'student_id' => 'required|string|unique:users,student_id',
            'name' => 'required|string',
            'email' => 'required|email|unique:users,email',
            'program_code' => 'required|string',
            'intake_semester' => 'required|string',
            'intake_type' => 'required|string|in:Intake A,Intake B',
            'student_type' => 'required|string',
            'assigned_pic_id' => ['nullable', Rule::exists('users', 'id')->where(fn ($q) => $q->whereIn('role_id', [2, 3])->whereNull('deleted_at'))],
            'payment_status' => 'required|string|in:paid',
            'registration_file' => 'required|file|mimes:pdf,jpg,jpeg,png,doc,docx,xlsx,xls,csv|max:10240',
            'registration_notes' => 'nullable|string|max:1000',
            'credit_transfer_file' => [Rule::requiredIf(fn () => str_contains(strtolower($request->input('student_type', '')), 'credit transfer')), 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx,xlsx,xls,csv', 'max:10240'],
            'password' => 'required|string|min:6',
        ]);

        $matchingPlan = StudyPlan::where('program_code', $data['program_code'])
            ->where('track', $data['intake_type'])
            ->first()
            ?? StudyPlan::where('program_code', $data['program_code'])->first();

        $specialStatusId = null;
        if ($data['student_type'] !== 'Normal') {
            $statusRecord = SpecialStatus::where('name', $data['student_type'])
                ->orWhere('id', is_numeric($data['student_type']) ? (int) $data['student_type'] : 0)
                ->orWhereLike('name', $data['student_type'].'%')
                ->first();
            $specialStatusId = $statusRecord ? $statusRecord->id : null;
            if ($statusRecord && ! in_array($data['student_type'], ['Credit Transfer', 'International', 'Exchange', 'Direct Entry'])) {
                $data['student_type'] = $statusRecord->name;
            }
        }

        $filePath = null;
        if ($request->hasFile('credit_transfer_file')) {
            $filePath = $request->file('credit_transfer_file')->store('credit_transfers', 'public');
        }

        $regFilePath = null;
        if ($request->hasFile('registration_file')) {
            $regFilePath = $request->file('registration_file')->store('registrations', 'public');
        }

        $student = User::create([
            'student_id' => $data['student_id'],
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role_id' => 4,
            'special_status_id' => $specialStatusId,
            'program_code' => $data['program_code'],
            'intake_semester' => $data['intake_semester'],
            'intake_type' => $data['intake_type'],
            'student_type' => $data['student_type'],
            'payment_status' => $data['payment_status'] ?? 'paid',
            'registration_file' => $regFilePath,
            'registration_notes' => $data['registration_notes'] ?? null,
            'assigned_pic_id' => $data['assigned_pic_id'] ?? null,
            'credit_transfer_file' => $filePath,
            'credit_transfer_status' => ($data['student_type'] !== 'Normal' || $filePath) ? 'pending' : null,
            'current_semester' => 1,
            'study_plan_id' => $matchingPlan ? $matchingPlan->id : null,
        ]);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Created Student Profile',
            'description' => "Created student record for {$student->name} ({$student->student_id})".($filePath ? ' with attached document' : '').'.',
            'ip_address' => $request->ip(),
        ]);

        if ($student->assigned_pic_id) {
            app(PicAssignmentNotifier::class)->notify($student, $student->assigned_pic_id);
        }

        return back()->with('success', 'Student profile created successfully.');
    }

    /**
     * Update student details.
     */
    public function updateStudent(Request $request, $id)
    {
        $student = User::where('role_id', 4)->findOrFail($id);

        if ($request->has('intake_month') && $request->has('intake_year')) {
            $request->merge([
                'intake_semester' => $request->input('intake_month').'-'.$request->input('intake_year'),
            ]);
        }

        $data = $request->validate([
            'name' => 'required|string',
            'program_code' => 'required|string',
            'intake_semester' => 'required|string',
            'intake_type' => 'required|string|in:Intake A,Intake B',
            'student_type' => 'required|string',
            'assigned_pic_id' => ['nullable', Rule::exists('users', 'id')->where(fn ($q) => $q->whereIn('role_id', [2, 3])->whereNull('deleted_at'))],
            'payment_status' => 'nullable|string|in:paid,pending,waived',
            'credit_transfer_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png,doc,docx,xlsx,xls,csv|max:10240',
        ]);

        $matchingPlan = StudyPlan::where('program_code', $data['program_code'])
            ->where('track', $data['intake_type'])
            ->first()
            ?? StudyPlan::where('program_code', $data['program_code'])->first();

        if ($matchingPlan) {
            $data['study_plan_id'] = $matchingPlan->id;
        }

        if ($data['student_type'] !== 'Normal') {
            $statusRecord = SpecialStatus::where('name', $data['student_type'])
                ->orWhere('id', is_numeric($data['student_type']) ? (int) $data['student_type'] : 0)
                ->orWhereLike('name', $data['student_type'].'%')
                ->first();
            $data['special_status_id'] = $statusRecord ? $statusRecord->id : null;
            if ($statusRecord && ! in_array($data['student_type'], ['Credit Transfer', 'International', 'Exchange', 'Direct Entry'])) {
                $data['student_type'] = $statusRecord->name;
            }

            // If newly assigned special status or pending review
            if ($student->student_type !== $data['student_type'] || empty($student->credit_transfer_status)) {
                $data['credit_transfer_status'] = 'pending';
                $data['credit_transfer_reviewed_by'] = null;
                $data['credit_transfer_reviewed_at'] = null;
                $data['credit_transfer_remarks'] = null;
            }
        } else {
            $data['special_status_id'] = null;
            $data['credit_transfer_status'] = null;
            $data['credit_transfer_reviewed_by'] = null;
            $data['credit_transfer_reviewed_at'] = null;
            $data['credit_transfer_remarks'] = null;
        }

        if ($request->hasFile('credit_transfer_file')) {
            $data['credit_transfer_file'] = $request->file('credit_transfer_file')->store('credit_transfers', 'public');
            if ($data['student_type'] !== 'Normal' && empty($student->credit_transfer_status)) {
                $data['credit_transfer_status'] = 'pending';
            }
        }

        $student->update($data);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Updated Student Profile',
            'description' => "Updated student record for {$student->name} ({$student->student_id}).",
            'ip_address' => $request->ip(),
        ]);

        return back()->with('success', "Student profile for {$student->name} updated successfully.");
    }

    /**
     * Store new Special Status category.
     */
    public function storeSpecialStatus(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100|unique:special_statuses,name',
        ]);

        $status = SpecialStatus::create([
            'name' => $request->name,
        ]);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Created Special Status Category',
            'description' => "Created new special profile status category '{$status->name}'.",
            'ip_address' => $request->ip(),
        ]);

        if ($request->wantsJson() || $request->ajax() || $request->header('Accept') === 'application/json') {
            return response()->json([
                'success' => true,
                'message' => "Category “{$status->name}” added — now available across PD review queues and student profiles.",
                'category' => [
                    'id' => $status->id,
                    'name' => $status->name,
                ],
            ]);
        }

        return back()->with('success', "Special profile status category '{$status->name}' created successfully.");
    }

    /**
     * Delete Special Status category.
     */
    public function destroySpecialStatus(Request $request, $id)
    {
        $status = SpecialStatus::findOrFail($id);
        $name = $status->name;

        // Archive the category while preserving students and their review history.
        $status->delete();

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Deleted Special Status Category',
            'description' => "Deleted special profile status category '{$name}'.",
            'ip_address' => $request->ip(),
        ]);

        if ($request->wantsJson() || $request->ajax() || $request->header('Accept') === 'application/json') {
            return response()->json([
                'success' => true,
                'message' => "Special profile status category '{$name}' removed.",
                'id' => $id,
            ]);
        }

        return back()->with('success', "Special profile status category '{$name}' deleted successfully.");
    }

    /**
     * Assign PIC to a student for credit transfer review.
     */
    public function assignPic(Request $request, $id)
    {
        $student = User::where('role_id', 4)->findOrFail($id);
        $data = $request->validate([
            'assigned_pic_id' => ['nullable', Rule::exists('users', 'id')->where(fn ($q) => $q->whereIn('role_id', [2, 3])->whereNull('deleted_at'))],
        ]);

        $student->update([
            'assigned_pic_id' => $data['assigned_pic_id'],
        ]);

        if ($student->assigned_pic_id) {
            app(PicAssignmentNotifier::class)->notify($student, $student->assigned_pic_id);
        }

        $picName = $student->assignedPic ? $student->assignedPic->name : 'Unassigned';

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Assigned Credit Transfer PIC',
            'description' => "Assigned PIC {$picName} to student {$student->name} ({$student->student_id}).",
            'ip_address' => $request->ip(),
        ]);

        if ($request->wantsJson() || $request->ajax() || $request->header('Accept') === 'application/json') {
            return response()->json([
                'success' => true,
                'message' => "PIC assignment saved for {$student->student_id} ({$picName}).",
                'student_id' => $student->student_id,
                'pic_name' => $picName,
            ]);
        }

        return back()->with('success', "Person In Charge for {$student->name} set to {$picName}.");
    }

    /**
     * Soft delete student profile.
     */
    public function destroyStudent($id)
    {
        $student = User::where('role_id', 4)->findOrFail($id);
        $studentName = $student->name;
        $studentId = $student->student_id;
        $student->delete(); // Soft delete

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Soft Deleted Student',
            'description' => "Soft deleted student {$studentName}. Record retained in database for administrative recovery.",
            'ip_address' => request()->ip(),
        ]);

        if (request()->wantsJson() || request()->ajax() || request()->header('Accept') === 'application/json') {
            return response()->json([
                'success' => true,
                'message' => "{$studentId} moved to soft-delete trash ledger (recoverable for 30 days).",
                'student_id' => $studentId,
                'name' => $studentName,
            ]);
        }

        return back()->with('success', "Student {$studentName} soft deleted (hidden from active records).");
    }

    /**
     * Restore soft deleted student.
     */
    public function restoreStudent($id)
    {
        $student = User::onlyTrashed()->where('role_id', 4)->findOrFail($id);
        $student->restore();

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Restored Student Profile',
            'description' => "Restored soft deleted student {$student->name}.",
            'ip_address' => request()->ip(),
        ]);

        return back()->with('success', "Student profile for {$student->name} restored successfully.");
    }

    /**
     * Store new lecturer/academic staff profile.
     */
    public function storeLecturer(Request $request)
    {
        $data = $request->validate([
            'staff_position' => 'nullable|in:pd,dean',
            'name' => 'required|string',
            'email' => 'required|email|unique:users,email',
            'role_id' => 'required|in:1,2,3,5,6',
            'password' => 'required|string|min:6',
        ]);

        $lecturer = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role_id' => $data['role_id'],
            'staff_position' => (int) $data['role_id'] === 2 ? ($data['staff_position'] ?? 'pd') : null,
        ]);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Created Lecturer Profile',
            'description' => "Created academic staff profile for {$lecturer->name} with Role ID {$lecturer->role_id}.",
            'ip_address' => $request->ip(),
        ]);

        return back()->with('success', 'Staff profile created successfully.');
    }

    /**
     * Update lecturer details.
     */
    public function updateLecturer(Request $request, $id)
    {
        $lecturer = User::whereIn('role_id', [2, 3])->findOrFail($id);

        $data = $request->validate([
            'staff_position' => 'nullable|in:pd,dean',
            'name' => 'required|string',
            'email' => "required|email|unique:users,email,{$id}",
            'role_id' => 'required|exists:roles,id',
        ]);

        $data['staff_position'] = (int) $data['role_id'] === 2 ? ($data['staff_position'] ?? $lecturer->staff_position ?? 'pd') : null;
        $lecturer->update($data);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Updated Lecturer Profile',
            'description' => "Updated staff profile for {$lecturer->name}.",
            'ip_address' => $request->ip(),
        ]);

        return back()->with('success', 'Staff profile updated successfully.');
    }

    /**
     * Soft delete lecturer/staff profile.
     */
    public function destroyLecturer($id)
    {
        $lecturer = User::whereIn('role_id', [2, 3])->where('id', '!=', auth()->id())->findOrFail($id);
        $name = $lecturer->name;
        $lecturer->delete(); // Soft delete

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Soft Deleted Staff',
            'description' => "Soft deleted staff record for {$name}.",
            'ip_address' => request()->ip(),
        ]);

        return back()->with('success', "Staff record for {$name} soft deleted.");
    }

    /**
     * Restore soft deleted lecturer profile.
     */
    public function restoreLecturer($id)
    {
        $lecturer = User::onlyTrashed()->whereIn('role_id', [2, 3])->findOrFail($id);
        $lecturer->restore();

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Restored Staff Profile',
            'description' => "Restored soft deleted staff profile for {$lecturer->name}.",
            'ip_address' => request()->ip(),
        ]);

        return back()->with('success', "Staff profile for {$lecturer->name} restored successfully.");
    }

    /**
     * Assign / change role for staff/users.
     */
    public function assignRole(Request $request, $id)
    {
        $request->validate([
            'role_id' => 'required|exists:roles,id',
        ]);

        $user = User::findOrFail($id);
        abort_if($user->id === auth()->id() && (int) $request->role_id !== 1, 403, 'An administrator cannot remove their own administrator access.');
        $oldRoleId = $user->role_id;
        $extra = $request->validate(['staff_position' => 'nullable|in:pd,dean']);
        $user->update(['role_id' => $request->role_id, 'staff_position' => (int) $request->role_id === 2 ? ($extra['staff_position'] ?? $user->staff_position ?? 'pd') : null]);

        $newRole = Role::find($request->role_id);
        $newRoleName = $user->isDeanPD() ? ($user->isDean() ? 'Faculty Dean' : 'Program Director') : ($newRole ? $newRole->name : 'Staff');

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Assigned Role',
            'description' => "Reassigned role for user {$user->name} from Role ID {$oldRoleId} to Role ID {$request->role_id} ({$newRoleName}).",
            'ip_address' => $request->ip(),
        ]);

        if ($request->wantsJson() || $request->ajax() || $request->header('Accept') === 'application/json') {
            return response()->json([
                'success' => true,
                'message' => "Role for {$user->name} updated to {$newRoleName}.",
                'user_id' => $user->id,
                'role_id' => $request->role_id,
                'role_name' => $newRoleName,
            ]);
        }

        return back()->with('success', "Updated role for {$user->name} successfully.");
    }

    /**
     * Bulk Roster Upload via CSV.
     */
    public function importRoster(Request $request)
    {
        $request->validate([
            'roster_file' => 'required|file|mimes:csv,txt|max:5120',
            'payment_status' => 'required|in:paid',
            'registration_file' => 'required|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:10240',
            'intake_semester' => 'required|string|max:20',
            'intake_type' => 'required|in:Intake A,Intake B',
        ], [
            'roster_file.required' => 'Please select a student roster CSV file to upload.',
            'roster_file.mimes' => 'The student roster must be a valid comma-separated text file (.csv or .txt).',
            'roster_file.max' => 'The uploaded roster file size must not exceed 5MB.',
        ]);

        $file = $request->file('roster_file');
        $path = $file->getRealPath();
        $handle = TabularFile::openCsv($path);

        $headers = fgetcsv($handle, 0, ',', '"', '');
        $headers = array_map(function ($h) {
            return trim(strtolower(str_replace(['[', ']', ' '], ['', '', '_'], $h)));
        }, $headers);

        $required = ['student_id', 'full_name', 'academic_program', 'current_semester', 'institutional_email', 'default_password'];
        foreach ($required as $req) {
            if (! in_array($req, $headers)) {
                fclose($handle);

                return back()->withErrors(['roster_file' => "Invalid file layout. Missing column: [{$req}]. Required: [Student ID], [Full Name], [Academic Program], [Current Semester], [Institutional Email], [Default Password]"]);
            }
        }

        $position = ftell($handle);
        while (($row = fgetcsv($handle, 0, ',', '"', '')) !== false) {
            if (empty(array_filter($row))) {
                continue;
            }
            $entry = array_combine($headers, $row);
            $validator = Validator::make($entry, [
                'student_id' => 'required|string|max:50', 'full_name' => 'required|string|max:255',
                'academic_program' => 'required|string|max:10', 'current_semester' => 'required|integer|min:1|max:9',
                'institutional_email' => 'required|email|max:255', 'default_password' => 'required|string|min:6',
            ]);
            if ($validator->fails()) {
                fclose($handle);

                return back()->withErrors(['roster_file' => 'Invalid roster row: '.$validator->errors()->first()]);
            }
        }
        fseek($handle, $position);
        $origName = $file->getClientOriginalName();
        $storedFileName = time().'_'.preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $origName);
        $file->storeAs('rosters', $storedFileName, 'public');

        $registrationPath = $request->file('registration_file')->store('registrations', 'public');
        $imported = 0;
        $collisions = [];
        $rowCount = 1;

        while (($row = fgetcsv($handle, 0, ',', '"', '')) !== false) {
            $rowCount++;
            if (empty(array_filter($row))) {
                continue;
            }

            $data = array_combine($headers, $row);

            $studentId = trim($data['student_id']);
            $fullName = trim($data['full_name']);
            $program = trim($data['academic_program']);
            $currentSemester = (int) trim($data['current_semester']);
            $email = trim($data['institutional_email']);
            $password = trim($data['default_password']);

            $exists = User::withTrashed()->where('student_id', $studentId)->orWhere('email', $email)->exists();
            if ($exists) {
                $collisions[] = "Row {$rowCount}: Student ID '{$studentId}' matches an existing record in database.";

                continue;
            }

            $matchingPlan = StudyPlan::where('program_code', $program)
                ->where('track', 'Intake A')
                ->first()
                ?? StudyPlan::where('program_code', $program)->first();

            User::create([
                'student_id' => $studentId,
                'name' => $fullName,
                'email' => $email,
                'password' => Hash::make($password),
                'role_id' => 4,
                'program_code' => $program,
                'current_semester' => $currentSemester,
                'intake_semester' => $request->intake_semester,
                'intake_type' => $request->intake_type,
                'student_type' => 'Normal',
                'payment_status' => 'paid',
                'registration_file' => $registrationPath,
                'study_plan_id' => $matchingPlan ? $matchingPlan->id : null,
            ]);

            $imported++;
        }

        fclose($handle);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Roster Ingestion',
            'description' => 'System Administrator '.auth()->user()->name." uploaded roster file '{$origName}' ({$imported} student records ingested).",
            'ip_address' => $request->ip(),
        ]);

        // Send system notification
        SystemNotification::create([
            'user_id' => auth()->id(),
            'actor_id' => auth()->id(),
            'title' => 'Roster Ingestion Completed',
            'message' => "Imported {$imported} student profiles from {$origName} into directory.",
            'type' => 'roster',
        ]);

        $message = "Successfully imported {$imported} student records from {$origName}.";
        if (count($collisions) > 0) {
            $message .= ' ('.count($collisions).' duplicate collisions detected and skipped).';
        }

        $response = back()->with('success', $message);
        if (count($collisions) > 0) {
            $response = $response->with('collisions', $collisions);
        }

        return $response;
    }

    /**
     * Update MQA Classification Minimum Credit criteria dynamically.
     */
    public function updateCredits(Request $request)
    {
        $data = $request->validate([
            'credits' => 'required|array',
            'credits.*' => 'required|integer|min:0',
        ]);

        foreach ($data['credits'] as $id => $val) {
            $mqa = MqaClassification::find($id);
            if ($mqa) {
                $mqa->update(['min_credits' => $val]);
            }
        }

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Updated MQA Thresholds',
            'description' => 'Modified statutory credit classification parameters dynamically.',
            'ip_address' => $request->ip(),
        ]);

        if ($request->wantsJson() || $request->ajax() || $request->header('Accept') === 'application/json') {
            $c1 = $data['credits'][1] ?? 30;
            $c2 = $data['credits'][2] ?? 36;
            $c3 = $data['credits'][3] ?? 10;
            $c4 = $data['credits'][4] ?? 6;

            return response()->json([
                'success' => true,
                'message' => "Core {$c1} · Discipline {$c2} · Industry {$c3} · Elective {$c4} saved.",
            ]);
        }

        return back()->with('success', 'MQA credit requirements updated successfully.');
    }

    /**
     * Trigger manual sync from PLO.
     */
    public function triggerSync()
    {
        $results = $this->syncService->sync();

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Triggered PLO Sync',
            'description' => "Synced {$results['synced_students']} students and {$results['imported_records']} academic records manually.",
            'ip_address' => request()->ip(),
        ]);

        $ok = in_array($results['status'], ['success', 'partial'], true);
        $msg = $ok ? "PLO source sync: {$results['synced_students']} students, {$results['imported_records']} results imported." : 'PLO verification failed. No mock data was imported.';

        if (request()->wantsJson() || request()->ajax() || request()->header('Accept') === 'application/json') {
            return response()->json([
                'success' => $ok,
                'message' => $msg,
                'warnings' => $results['warnings'],
                'synced_students' => $results['synced_students'],
                'imported_records' => $results['imported_records'],
                'last_sync' => $ok ? now()->toIso8601String() : null,
            ], $ok ? 200 : 503);
        }

        if (! $ok) {
            return back()->withErrors(['plo' => $msg]);
        }

        if (count($results['warnings']) > 0) {
            return back()->with('success', $msg)->with('warnings', $results['warnings']);
        }

        return back()->with('success', $msg);
    }

    /**
     * Web Database Viewer for SQLite Tables.
     */
    public function auditEvents(Request $request)
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        $auditLogs = app(AdminAuditTrail::class)->results($request);
        if ($request->expectsJson()) {
            return response()->json(['html' => view('admin.partials.audit-results', compact('auditLogs'))->render(), 'total' => $auditLogs->total()]);
        }

        return redirect()->route('admin.dashboard', array_merge($request->only('audit_q', 'event', 'student'), ['view' => 'compliance', 'tab' => 'audit']));
    }

    public function databaseViewer(Request $request)
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        $table = $request->query('table', 'users');
        abort_unless(is_string($table) && array_key_exists($table, DatabaseInspector::FIELDS), 404);
        $request->validate(['record' => 'nullable|integer|min:1']);
        $service = app(DatabaseInspector::class);
        $tables = $service->catalogue();
        $validTables = array_column($tables, 'table');
        ['columns' => $columns,'rows' => $rows] = $service->inspect($table, $request->query('record'));

        return view('admin.database-viewer', compact('table', 'tables', 'validTables', 'columns', 'rows'));
    }

    /**
     * Ingest Credit Transfer form / spreadsheet by Admin.
     * Parses uploaded files to automatically populate transferred modules into student actual study plan / records.
     */
    public function importCreditTransfer(Request $request)
    {
        return app(AcademicGovernanceController::class)->stage($request, 'transfer_file');
    }

    /**
     * Download or view recent uploaded roster CSV file.
     */
    public function viewRosterFile($filename)
    {
        $safeName = basename($filename);
        $path = storage_path('app/public/rosters/'.$safeName);
        if (! file_exists($path)) {
            $path = storage_path('app/rosters/'.$safeName);
        }

        if (! file_exists($path)) {
            return back()->withErrors(['The requested roster file does not exist in storage.']);
        }

        return response()->download($path, $safeName, [
            'Content-Type' => 'text/csv',
        ]);
    }

    /**
     * Specify / update MQA classification for a module.
     */
    public function updateModuleClassification(Request $request, $id)
    {
        $request->validate([
            'classification_id' => 'required|exists:mqa_classifications,id',
        ]);

        $module = Module::findOrFail($id);
        $oldClass = $module->classification?->name ?? 'Unassigned';
        $module->update(['classification_id' => $request->classification_id]);
        $newClass = MqaClassification::find($request->classification_id)?->name ?? 'Unassigned';

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Updated Module Classification',
            'description' => 'System Administrator '.auth()->user()->name." updated classification for module {$module->module_code} ({$module->module_name}) from '{$oldClass}' to '{$newClass}'.",
            'ip_address' => $request->ip(),
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Module {$module->module_code} classification updated to {$newClass}.",
                'classification_name' => $newClass,
            ]);
        }

        return back()->with('success', "Module {$module->module_code} classification updated to {$newClass}.");
    }

    /**
     * Add a module into a course / study plan.
     */
    public function addModuleToCourse(Request $request, $studyPlanId)
    {
        $request->validate([
            'module_id' => 'nullable|exists:modules,id',
            'module_code' => 'nullable|string|max:20',
            'module_name' => 'nullable|string|max:150',
            'credit_hours' => 'nullable|integer|min:1|max:10',
            'classification_id' => 'required|exists:mqa_classifications,id',
            'semester_no' => 'required|integer|min:1|max:9',
        ]);

        $plan = StudyPlan::findOrFail($studyPlanId);

        if ($request->filled('module_id')) {
            $module = Module::findOrFail($request->module_id);
            $module->update(['classification_id' => $request->classification_id]);
        } else {
            $request->validate([
                'module_code' => 'required|string|max:20',
                'module_name' => 'required|string|max:150',
                'credit_hours' => 'required|integer|min:1|max:10',
            ]);

            $module = Module::firstOrCreate(
                ['module_code' => strtoupper(trim($request->module_code))],
                [
                    'module_name' => trim($request->module_name),
                    'credit_hours' => (int) $request->credit_hours,
                    'classification_id' => $request->classification_id,
                ]
            );
        }

        $plan->linkModule($module->id, ['semester_no' => (int) $request->semester_no]);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Added Module to Course',
            'description' => 'System Administrator '.auth()->user()->name." added module {$module->module_code} to course {$plan->program_code} ({$plan->track}) for Semester {$request->semester_no}.",
            'ip_address' => $request->ip(),
        ]);

        return back()->with('success', "Module {$module->module_code} ({$module->module_name}) successfully added to course {$plan->program_code} ({$plan->track}) Semester {$request->semester_no}.");
    }

    /**
     * Retrieve real Credit Transfer action logs for a student.
     */
    public function studentCtLogs($id)
    {
        $student = User::withTrashed()->findOrFail($id);
        $logs = AuditLog::with('user')
            ->where('is_important', true)->where(function ($q) use ($student) {
                $q->where('subject_user_id', $student->id)->orWhere('user_id', $student->id)->orWhereHas('application', fn ($a) => $a->where('user_id', $student->id));
            })
            ->latest('id')
            ->take(15)
            ->get()
            ->map(function ($l) {
                return [
                    'action' => $l->action,
                    'description' => $l->description,
                    'actor' => $l->user ? $l->user->name : 'System Officer',
                    'time' => $l->created_at ? $l->created_at->diffForHumans() : 'Recently',
                ];
            });

        return response()->json([
            'student' => [
                'id' => $student->id,
                'name' => $student->name,
                'student_id' => $student->student_id,
                'email' => $student->email,
                'program_code' => $student->program_code,
                'intake_semester' => $student->intake_semester,
                'intake_type' => $student->intake_type,
                'student_type' => $student->student_type,
                'credit_transfer_status' => $student->credit_transfer_status,
                'credit_transfer_file' => $student->credit_transfer_file,
                'assigned_pic' => $student->assignedPic ? $student->assignedPic->name : 'Unassigned',
                'assigned_pic_id' => $student->assigned_pic_id,
                'payment_status' => $student->payment_status ?? 'paid',
            ],
            'logs' => $logs,
        ]);
    }
}
