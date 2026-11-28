<?php

namespace App\Services;

use App\Models\AcademicRecord;
use App\Models\Application;
use App\Models\FollowUpTask;
use App\Models\PlanRevision;
use App\Models\PortalMessage;
use App\Models\SystemNotification;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class WorkspaceOverview
{
    public function forUser(User $u): array
    {
        $role = match (true) {
            $u->isAdmin() => 'System Administrator',$u->isDean() => 'Dean',$u->isPD() => 'Programme Director',$u->isLecturer() => 'Lecturer',$u->isOfficer() => 'Administration Officer',$u->isAdmissionsAdmin() => 'Admissions & Credit Transfer',default => 'Student'
        };
        $attention = [];
        $links = [];
        $metrics = [];
        $due = collect();
        $add = function ($title, $count, $description, $url, $priority = 'normal') use (&$attention) {
            if ($count > 0) {
                $attention[] = ['title' => $title, 'count' => $count, 'description' => $description, 'url' => $url, 'priority' => $priority];
            }
        };
        $link = function ($title, $description, $url) use (&$links) {
            $links[] = compact('title', 'description', 'url');
        };
        $alerts = SystemNotification::where('user_id', $u->id)->whereNull('read_at')->whereIn('priority', ['urgent', 'high'])->count();
        $add('Priority alerts', $alerts, 'Open your private alerts and review the next action.', '#workspace-alerts', 'high');
        $unread = PortalMessage::where('recipient_id', $u->id)->whereNull('read_at')->count();
        $add('Unread messages', $unread, 'Reply to your private conversations.', route('messages.index'));
        $apps = Application::where('status', '!=', 'enrolled');
        if ($u->isStudent()) {
            $apps->where('user_id', $u->id);
        } elseif ($u->isLecturer()) {
            $apps->where('assigned_pic_id', $u->id);
        }
        if ($u->isAdmin() || $u->isOfficer()) {
            $add('Applications in progress', (clone $apps)->count(), 'Review document checks, payment references and enrollment blockers.', route('applications.index'));
            $link('Applications', 'Track applicants and complete enrollment checks.', route('applications.index'));
            $prefix = $u->isAdmin() ? 'admin' : 'officer';
            $sectionKey = $u->isOfficer() ? 'tab' : 'view';
            $link('Student records', 'Find a student or update a verified registration.', route($prefix.'.dashboard', [$sectionKey => 'students']));
            $link('Staff & roles', 'Manage staff records and permitted access.', route($prefix.'.dashboard', [$sectionKey => 'staff']));
            $metrics[] = ['label' => 'Active students', 'value' => User::where('role_id', 4)->count(), 'detail' => 'All registered student categories'];
            if ($u->isAdmin()) {
                $failed = DB::table('failed_jobs')->count();
                $add('Failed background jobs', $failed, 'Review operational failures before retrying jobs.', route('operations.index'), 'high');
                $link('Operations & recovery', 'Check services and verify encrypted backups.', route('operations.index'));
            }
        } elseif ($u->isDeanPD()) {
            $drafts = PlanRevision::where('status', $u->isDean() ? 'draft' : 'approved')->count();
            $add($u->isDean() ? 'Proposals awaiting review' : 'Approved plans to publish', $drafts, 'Review captured versions before the next publication step.', route('plans.index'), 'high');
            $pending = User::where('role_id', 4)->where(fn ($q) => $q->where('credit_transfer_status', 'pending')->orWhere(fn ($q) => $q->whereNull('credit_transfer_status')->where('student_type', 'Credit Transfer')))->count();
            $add('Credit transfer reviews', $pending, 'Check student evidence and record the academic decision.', route($u->isDean() ? 'dean.dashboard' : 'pd.dashboard', ['view' => 'approvals']));
            $link('Plan publication', 'Capture versions, review proposals and publish plans.', route('plans.index'));
            $link('Student completeness', 'Search students and inspect their academic progress.', route('pd.dashboard', ['view' => 'students']));
            $link('Intake study plans', 'Prepare curriculum plans and semester allocations.', route('pd.dashboard', ['view' => 'plans']));
            $link('Applications', 'Assign a published proposal to the right programme.', route('applications.index'));
        } elseif ($u->isLecturer()) {
            $tasks = FollowUpTask::where('lecturer_id', $u->id)->whereNull('completed_at');
            $due = (clone $tasks)->with('student')->orderBy('due_date')->limit(3)->get();
            $add('Follow-ups due soon', (clone $tasks)->whereDate('due_date', '<=', today()->addDays(2))->count(), 'Review overdue tasks and deadlines in the next two days.', route('tasks.index'), 'high');
            $add('Assigned applications', (clone $apps)->count(), 'Review the applications assigned to you.', route('applications.index'));
            $metrics[] = ['label' => 'Assigned advisees', 'value' => User::where('role_id', 4)->where('assigned_pic_id', $u->id)->count(), 'detail' => 'Students assigned to you'];
            $link('Advisee queue', 'Open assigned profiles and manage follow-up tasks.', route('tasks.index'));
            $link('Assigned applications', 'Review applicant requirements and deadlines.', route('applications.index'));
        } elseif ($u->isStudent()) {
            $tasks = FollowUpTask::where('student_id', $u->id)->where('student_visible', true)->whereNull('completed_at');
            $due = (clone $tasks)->with('student')->orderBy('due_date')->limit(3)->get();
            $add('Tasks due soon', (clone $tasks)->whereDate('due_date', '<=', today()->addDays(2))->count(), 'Review tasks shared with you by your lecturer.', route('tasks.index'), 'high');
            if ($u->student_type === 'Credit Transfer' && ! $u->credit_transfer_file) {
                $add('Credit transfer evidence', 1, 'Upload the required form so your reviewer can assess it.', route('student.dashboard').'#ct-upload-section', 'high');
            }
            $application = Application::with(['documents', 'proposal'])->where('user_id', $u->id)->first();
            if ($application && count($application->outstanding())) {
                $add('Application requirements', count($application->outstanding()), 'Check the checklist and who acts next.', route('applications.index'));
            }
            $graded = AcademicRecord::where('student_id', $u->id)->whereIn('source_system', ['plo_api', 'plo_database'])->count();
            $metrics[] = ['label' => 'Academic results', 'value' => $graded ? $graded.' verified records' : 'Not available yet', 'detail' => $graded ? 'Source-verified records; open Academic progress for details.' : 'No source-verified graded results are available for your account.'];
            $metrics[] = ['label' => 'Application progress', 'value' => $application ? ucfirst($application->status) : 'No linked application', 'detail' => 'Enrollment checks are separate from academic completion.'];
            $link('My study plan', 'View your default and personal actual study plans.', route('student.dashboard', ['view' => 'plan']));
            $link('Academic progress', 'Review verified results, credits and prerequisites.', route('student.dashboard', ['view' => 'performance']));
            $link('Application progress', 'See enrollment stages, documents and your reviewer.', route('applications.index'));
            $link('My follow-up tasks', 'Check shared actions and their deadlines.', route('tasks.index'));
        } else {
            $missing = User::where('role_id', 4)->where('student_type', 'Credit Transfer')->whereNull('credit_transfer_file')->count();
            $add('Missing credit transfer forms', $missing, 'Find applicable students and attach their supporting evidence.', route('admissions.dashboard'), 'high');
            $link('Credit transfer submissions', 'Review forms, imports and endorsements.', route('admissions.dashboard', ['view' => 'submissions']));
            $link('Applications', 'Review application evidence and requirements.', route('applications.index'));
        }
        usort($attention, fn ($a, $b) => ($a['priority'] === 'high' ? 0 : 1) <=> ($b['priority'] === 'high' ? 0 : 1));
        $link('Messages', 'Contact an eligible colleague, reviewer or support person.', route('messages.index'));
        $link('Help & user guide', 'Step-by-step instructions for your role.', route('help'));

        return compact('role', 'attention', 'links', 'metrics', 'due');
    }
}
