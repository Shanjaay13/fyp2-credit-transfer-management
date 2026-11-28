<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\SpecialStatus;
use App\Models\StudyPlan;
use App\Models\SystemNotification;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class OfficerController extends Controller
{
    /**
     * Administration Officer Dashboard Overview
     */
    public function index(Request $request)
    {
        $officer = Auth::user();

        // 1. All Students (active and soft-deleted)
        $studentsQuery = User::where('role_id', 4)->with(['assignedPic', 'specialStatus', 'studyPlan']);
        if ($request->filled('search_student')) {
            $term = $request->search_student;
            $studentsQuery->where(function ($q) use ($term) {
                $q->whereLike('name', "%{$term}%")
                  ->orWhereLike('student_id', "%{$term}%")
                  ->orWhereLike('email', "%{$term}%");
            });
        }
        if ($request->filled('prog_filter') && $request->prog_filter !== 'all') {
            $studentsQuery->where('program_code', $request->prog_filter);
        }
        $students = $studentsQuery->latest('id')->get();
        $trashedStudents = User::onlyTrashed()->where('role_id', 4)->latest('deleted_at')->get();

        // 2. All Academic Staff (Lecturers, PD, Dean)
        $lecturers = User::whereIn('role_id', [2, 3])->with('role')->latest('id')->get();
        $trashedLecturers = User::onlyTrashed()->whereIn('role_id', [2, 3])->with('role')->latest('deleted_at')->get();

        // 3. Subaccounts (All system users for subaccount management)
        $subaccounts = User::with('role')->latest('id')->get();

        // 4. Roles and Staff Members for PIC assignment
        $roles = Role::where('id','!=',1)->get();
        $staffMembers = User::whereIn('role_id', [2, 3])->with('role')->get();
        $specialStatuses = SpecialStatus::all();

        // 5. CT Review Queue & Action Log
        $ctPendingStudents = $students->filter(fn($s) => $s->isCreditTransferPending() || !empty($s->credit_transfer_file) || str_contains(strtolower($s->student_type ?? ''), 'credit'));

        // 6. Audit Trail for CRUD actions (Who did what)
        $crudAuditLogs = AuditLog::with('user.role')
            ->latest('id')
            ->take(80)
            ->get();

        $ctAuditLogs = AuditLog::with('user.role')
            ->where(function($q) {
                $q->whereLike('action', '%Credit Transfer%')
                  ->orWhereLike('action', '%PIC%')
                  ->orWhereLike('description', '%Credit Transfer%')
                  ->orWhereLike('description', '%PIC%');
            })
            ->latest('id')
            ->take(50)
            ->get();

        return view('officer.dashboard', compact(
            'officer',
            'students',
            'trashedStudents',
            'lecturers',
            'trashedLecturers',
            'subaccounts',
            'roles',
            'staffMembers',
            'specialStatuses',
            'ctPendingStudents',
            'crudAuditLogs',
            'ctAuditLogs'
        ));
    }

    /**
     * Add a Subaccount (Admin, Dean, PD, Lecturer, Student, Administration Officer)
     */
    public function storeSubaccount(Request $request)
    {
        $data = $request->validate([
            'staff_position'=>'nullable|in:pd,dean',
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'role_id' => 'required|in:2,3,4,5,6',
            'student_id' => 'required_if:role_id,4|nullable|string|unique:users,student_id',
            'program_code' => 'nullable|string|max:10',
            'intake_semester' => 'nullable|string|max:20',
            'intake_type' => 'nullable|string|in:Intake A,Intake B',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role_id' => $data['role_id'],
            'staff_position'=>(int)$data['role_id'] === 2 ? ($data['staff_position'] ?? 'pd') : null,
            'student_id' => $data['student_id'] ?? null,
            'program_code' => $data['program_code'] ?? null,
            'intake_semester' => $data['intake_semester'] ?? null,
            'intake_type' => $data['intake_type'] ?? 'Intake A',
            'payment_status' => ((int) $data['role_id'] === 4 ? 'pending' : 'paid'),
        ]);

        $roleName = $user->role ? $user->role->name : 'User';

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'Created Subaccount',
            'description' => "Administration Officer " . Auth::user()->name . " added subaccount for {$user->name} ({$user->email}) with role: {$roleName}.",
            'ip_address' => $request->ip()
        ]);

        return back()->with('success', "Subaccount created successfully for {$user->name} ({$roleName}).");
    }

    /**
     * Register New Person (Submit info, documents, payment status)
     * "if the student had register and paid then only admin/officer will register the student with attached file"
     */
    public function registerStudent(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'student_id' => 'required|string|unique:users,student_id',
            'email' => 'required|email|unique:users,email',
            'password' => 'nullable|string|min:6',
            'program_code' => 'required|string|max:10',
            'intake_semester' => 'required|string|max:20',
            'intake_type' => 'required|string|in:Intake A,Intake B',
            'student_type' => 'required|string',
            'payment_status' => 'required|string|in:paid',
            'assigned_pic_id' => ['nullable', \Illuminate\Validation\Rule::exists('users', 'id')->where(fn ($q) => $q->whereIn('role_id', [2, 3])->whereNull('deleted_at'))],
            'registration_notes' => 'nullable|string|max:1000',
            'registration_file' => 'required|file|mimes:pdf,jpg,jpeg,png,doc,docx,xlsx,xls,csv|max:10240',
            'credit_transfer_file' => [\Illuminate\Validation\Rule::requiredIf(fn () => str_contains(strtolower($request->input('student_type', '')), 'credit transfer')), 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx,xlsx,xls,csv', 'max:10240'],
        ]);

        $regFilePath = null;
        if ($request->hasFile('registration_file')) {
            $regFilePath = $request->file('registration_file')->store('registrations', 'public');
        }

        $ctFilePath = null;
        if ($request->hasFile('credit_transfer_file')) {
            $ctFilePath = $request->file('credit_transfer_file')->store('credit_transfers', 'public');
        }

        // Match initial study plan
        $matchingPlan = StudyPlan::where('program_code', $data['program_code'])
            ->where('track', $data['intake_type'])
            ->first()
            ?? StudyPlan::where('program_code', $data['program_code'])->first();

        $ctStatus = null;
        if ($data['student_type'] === 'Credit Transfer' || !empty($ctFilePath)) {
            $ctStatus = 'pending';
        }

        $student = User::create([
            'name' => $data['name'],
            'student_id' => $data['student_id'],
            'email' => $data['email'],
            'password' => Hash::make($data['password'] ?? \Illuminate\Support\Str::random(32)),
            'role_id' => 4, // Student
            'program_code' => $data['program_code'],
            'intake_semester' => $data['intake_semester'],
            'intake_type' => $data['intake_type'],
            'student_type' => $data['student_type'],
            'payment_status' => $data['payment_status'],
            'registration_file' => $regFilePath,
            'registration_notes' => $data['registration_notes'] ?? null,
            'credit_transfer_file' => $ctFilePath,
            'credit_transfer_status' => $ctStatus,
            'assigned_pic_id' => $data['assigned_pic_id'] ?? null,
            'study_plan_id' => $matchingPlan ? $matchingPlan->id : null,
        ]);

        // Audit Log
        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'Registered New Student',
            'description' => "Administration Officer " . Auth::user()->name . " registered student {$student->name} ({$student->student_id}, {$student->program_code}) - Payment: " . strtoupper($student->payment_status) . ($regFilePath ? " with attached registration documents." : "."),
            'ip_address' => $request->ip()
        ]);

        // If PIC was assigned right away, trigger email and notification
        if ($student->assigned_pic_id) {
            $this->notifyPicAndAdmin($student, $student->assigned_pic_id);
        }

        return back()->with('success', "Student {$student->name} ({$student->student_id}) registered successfully.");
    }

    /**
     * Update Student Details (including documents, payment status, track, etc.)
     */
    public function updateStudent(Request $request, $id)
    {
        $student = User::where('role_id', 4)->findOrFail($id);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'program_code' => 'required|string|max:10',
            'intake_semester' => 'required|string|max:20',
            'intake_type' => 'required|string|in:Intake A,Intake B',
            'student_type' => 'required|string',
            'payment_status' => 'required|string|in:paid,pending,waived',
            'assigned_pic_id' => ['nullable', \Illuminate\Validation\Rule::exists('users', 'id')->where(fn ($q) => $q->whereIn('role_id', [2, 3])->whereNull('deleted_at'))],
            'registration_notes' => 'nullable|string|max:1000',
            'registration_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png,doc,docx,xlsx,xls,csv|max:10240',
            'credit_transfer_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png,doc,docx,xlsx,xls,csv|max:10240',
        ]);

        if ($request->hasFile('registration_file')) {
            $data['registration_file'] = $request->file('registration_file')->store('registrations', 'public');
        }

        if ($request->hasFile('credit_transfer_file')) {
            $data['credit_transfer_file'] = $request->file('credit_transfer_file')->store('credit_transfers', 'public');
            if (empty($student->credit_transfer_status) || $student->credit_transfer_status === 'none') {
                $data['credit_transfer_status'] = 'pending';
            }
        }

        $oldPicId = $student->assigned_pic_id;
        $student->update($data);

        // Audit Log
        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'Updated Student Profile',
            'description' => "Administration Officer " . Auth::user()->name . " updated student profile for {$student->name} ({$student->student_id}).",
            'ip_address' => $request->ip()
        ]);

        // If PIC changed, notify PIC and Admin
        if (!empty($data['assigned_pic_id']) && $data['assigned_pic_id'] != $oldPicId) {
            $this->notifyPicAndAdmin($student, $data['assigned_pic_id']);
        }

        return back()->with('success', "Student profile for {$student->name} updated successfully.");
    }

    /**
     * Soft Delete Student Profile (Data is NOT permanently deleted, just hidden)
     */
    public function destroyStudent(Request $request, $id)
    {
        $student = User::where('role_id', 4)->findOrFail($id);
        $studentName = $student->name;
        $studentId = $student->student_id;

        $student->delete(); // Soft delete via SoftDeletes trait

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'Soft Deleted Student',
            'description' => "Administration Officer " . Auth::user()->name . " soft deleted student {$studentName} ({$studentId}). Record retained in database for recovery.",
            'ip_address' => $request->ip()
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Student {$studentId} has been soft deleted (retained safely in ledger)."
            ]);
        }

        return back()->with('success', "Student {$studentName} ({$studentId}) soft deleted. Data retained in soft-delete ledger.");
    }

    /**
     * Restore Soft-Deleted Student
     */
    public function restoreStudent(Request $request, $id)
    {
        $student = User::onlyTrashed()->where('role_id', 4)->findOrFail($id);
        $student->restore();

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'Restored Student',
            'description' => "Administration Officer " . Auth::user()->name . " restored student {$student->name} ({$student->student_id}) back to active status.",
            'ip_address' => $request->ip()
        ]);

        return back()->with('success', "Student {$student->name} restored successfully.");
    }

    /**
     * Add Academic Staff (Lecturer, Program Director, Dean)
     */
    public function storeLecturer(Request $request)
    {
        $data = $request->validate([
            'staff_position' => 'nullable|in:pd,dean',
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'role_id' => 'required|in:2,3', // 2: Dean/PD, 3: Lecturer
            'password' => 'required|string|min:6',
        ]);

        $staff = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'role_id' => $data['role_id'],
            'staff_position' => (int)$data['role_id'] === 2 ? ($data['staff_position'] ?? 'pd') : null,
            'password' => Hash::make($data['password']),
            'payment_status' => 'paid',
        ]);

        $roleName = $staff->role ? $staff->role->name : 'Staff';

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'Created Academic Staff',
            'description' => "Administration Officer " . Auth::user()->name . " created academic staff {$staff->name} ({$staff->email}) as {$roleName}.",
            'ip_address' => $request->ip()
        ]);

        return back()->with('success', "Academic staff {$staff->name} ({$roleName}) created successfully.");
    }

    /**
     * Update Academic Staff (Lecturer, PD, Dean)
     */
    public function updateLecturer(Request $request, $id)
    {
        $staff = User::whereIn('role_id', [2, 3])->findOrFail($id);

        $data = $request->validate([
            'staff_position' => 'nullable|in:pd,dean',
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $staff->id,
            'role_id' => 'required|in:2,3',
        ]);

        $data['staff_position'] = (int)$data['role_id'] === 2 ? ($data['staff_position'] ?? $staff->staff_position ?? 'pd') : null;
        $staff->update($data);

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'Updated Academic Staff',
            'description' => "Administration Officer " . Auth::user()->name . " updated academic staff {$staff->name}.",
            'ip_address' => $request->ip()
        ]);

        return back()->with('success', "Staff record for {$staff->name} updated successfully.");
    }

    /**
     * Soft Delete Academic Staff (PD, Dean, Lecturer)
     */
    public function destroyLecturer(Request $request, $id)
    {
        $staff = User::whereIn('role_id', [2, 3])->findOrFail($id);
        $staffName = $staff->name;
        $roleName = $staff->role ? $staff->role->name : 'Staff';

        $staff->delete(); // Soft delete

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'Soft Deleted Academic Staff',
            'description' => "Administration Officer " . Auth::user()->name . " soft deleted staff member {$staffName} ({$roleName}). Record retained in database.",
            'ip_address' => $request->ip()
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Staff member {$staffName} soft deleted successfully."
            ]);
        }

        return back()->with('success', "Staff member {$staffName} soft deleted. Data safely retained in ledger.");
    }

    /**
     * Restore Soft-Deleted Academic Staff
     */
    public function restoreLecturer(Request $request, $id)
    {
        $staff = User::onlyTrashed()->whereIn('role_id', [2, 3])->findOrFail($id);
        $staff->restore();

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'Restored Academic Staff',
            'description' => "Administration Officer " . Auth::user()->name . " restored staff member {$staff->name}.",
            'ip_address' => $request->ip()
        ]);

        return back()->with('success', "Staff member {$staff->name} restored successfully.");
    }

    /**
     * Assign Role to Any User
     */
    public function assignRole(Request $request, $id)
    {
        $user = User::findOrFail($id);
        abort_if($user->isAdmin() || $user->id === Auth::id(), 403, 'Only a system administrator may change protected account roles.');

        $data = $request->validate([
            'role_id' => 'required|in:2,3,4,5,6',
        ]);

        $oldRole = $user->role ? $user->role->name : 'None';
        $user->update(['role_id' => $data['role_id']]);
        $newRole = Role::find($data['role_id'])->name ?? 'Role ' . $data['role_id'];

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'Assigned User Role',
            'description' => "Administration Officer " . Auth::user()->name . " changed role for {$user->name} from '{$oldRole}' to '{$newRole}'.",
            'ip_address' => $request->ip()
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Role for {$user->name} changed to {$newRole}."
            ]);
        }

        return back()->with('success', "Role for {$user->name} updated to {$newRole}.");
    }

    /**
     * Assign PIC to conduct Credit Transfer evaluation
     * Sends email notification to the PIC and generates admin-visible notifications.
     */
    public function assignPic(Request $request, $id)
    {
        $student = User::where('role_id', 4)->findOrFail($id);

        $data = $request->validate([
            'assigned_pic_id' => ['required', \Illuminate\Validation\Rule::exists('users', 'id')->where(fn ($q) => $q->whereIn('role_id', [2, 3])->whereNull('deleted_at'))],
        ]);

        $student->update([
            'assigned_pic_id' => $data['assigned_pic_id']
        ]);

        $pic = User::findOrFail($data['assigned_pic_id']);

        $delivered = $this->notifyPicAndAdmin($student, $pic->id);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Assigned {$pic->name} as PIC for {$student->student_id}. In-app notification created. Email: " . ($delivered ? "sent" : "not sent; check SMTP settings") . ".",
                'pic_name' => $pic->name,
            ]);
        }

        return back()->with('success', "Assigned {$pic->name} to review credit transfer for {$student->name}. PIC and Admin notified.");
    }

    /**
     * Helper to notify PIC and Admin, send email, and log audit trail
     */
    protected function notifyPicAndAdmin(User $student, int $picId): bool
    {
        return app(\App\Services\PicAssignmentNotifier::class)->notify($student, $picId);
    }
}
