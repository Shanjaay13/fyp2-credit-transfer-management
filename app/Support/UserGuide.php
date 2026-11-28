<?php

namespace App\Support;

use App\Models\User;

class UserGuide
{
    public static function forUser(User $user): array
    {
        $key = match (true) {
            $user->isAdmin() => 'admin',
            $user->isDean() => 'dean',
            $user->isPD() => 'pd',
            $user->isLecturer() => 'lecturer',
            $user->isStudent() => 'student',
            $user->isAdministrationOfficer() => 'officer',
            $user->isCreditTransferAdmin() => 'admissions',
            default => abort(403),
        };
        $catalog = require resource_path('guides/user-guides.php');
        $guide = $catalog[$key];
        $guide['key'] = $key;
        if ($user->isConsultant()) {
            $guide['intro'] = 'Complete application and payment checks, then release the case to one PD or Dean for exemption assessment.';
            $guide['journey'] = ['Collect forms and transcript', 'Verify checklist and payment', 'Assign PD or Dean', 'Follow up on assessment'];
        }
        if ($user->isPD()) {
            $guide['intro'] = 'Review assigned credit-transfer cases and record evidence-based exemption mappings.';
            $guide['start'] = 'exemptions.index';
            $guide['query'] = [];
            $guide['journey'] = ['Open assigned case', 'Check evidence', 'Map modules and grades', 'Save assessment version'];
        }
        $guide['sections'] = array_merge($guide['sections'], $catalog['common']);

        $article = fn ($title, $summary, $steps, $result, $note = null) => compact('title', 'summary', 'steps', 'result', 'note');
        $section = fn ($title, $icon, $route, $articles) => ['title' => $title, 'icon' => $icon, 'route' => $route, 'query' => [], 'articles' => $articles];
        if ($user->isAdmin()) {
            $guide['sections'][] = $section('Credit transfer applications', 'fact_check', 'applications.index', [
                $article('Review a complete case in one place', 'Open only the information needed for the current task.', [
                    'Choose + New credit transfer application to expand registration. Attach checklist 1.0, form 1.1 and transcript; payment evidence is required before handoff. Working PDF templates can be downloaded from the expanded form.',
                    'Type a name, student ID or application reference. Results update as you type. A red message distinguishes an unknown record from one hidden by the selected status.',
                    'Open a case card to show its large review window. Use the eight stages on the left; on a phone, expand Application stages. Applicant information, documents, decisions and enrollment remain within this case.',
                    'Under Documents, select View document to read a PDF or image. Download preserves the original. Expand Upload or replace only when a correction is needed; earlier files remain archived.',
                    'Read the signed checklist, application, transcript and payment evidence. Under Complete application review, enter the unique finance reference and an optional remark, then choose Confirm complete review & payment. This one staff decision records the document and checklist review; it is not an academic award.',
                    'Assign one PD or Dean after all required evidence is ready. Changed evidence pauses the handoff. Check the assessment, semester proposal, formal award and enrollment stages as the case progresses.',
                ], 'Only the chosen assessor receives the assignment alert and email attempt. Academic exemptions, awards and semester approval retain their own controls.', 'Sample packets are explicitly fictional. The working templates follow the supplied document sections and require university approval; they are not signed official forms.'),
            ]);
            $guide['sections'][] = $section('Staff, audit and database records', 'manage_accounts', 'admin.dashboard', [
                $article('Manage access and inspect retained information', 'Keep each control within its own expandable section.', [
                    'In Staff & roles, find the account and expand Manage access. Select its role and, for academic leadership, Dean or Programme Director. Save role applies the change. Role details shows the access summary.',
                    'In Compliance & System → Audit trail, filter by event group or exact student, or search a name, ID, application reference or event description. Important events are searched across all retained pages. Routine reading and login activity is hidden from this screen and retained in storage.',
                    'In Database inspector, select a table and expand an individual record. The viewer shows approved columns only, including archived rows. It cannot edit data and excludes passwords, MFA secrets, sessions and private conversations.',
                    'Information icons open a bounded help bubble. Activate with a click or keyboard, then press Escape to close. Long selected dropdown labels are repeated in full below the control.',
                ], 'Access changes and meaningful workflow changes remain audited. Historical data is not deleted by display filters.'),
            ]);
        } else {
            $guide['sections'][] = $section('Credit transfer applications', 'fact_check', 'applications.index', [
                $article('Track application requirements', 'Follow the credit-transfer evidence checklist.', [
                    'Open Applications or Application Progress from the sidebar. Students see only their own linked application; lecturers see only assigned applications.',
                    'Review the stage strip, assigned reviewer and application checklist. Expand Application documents & actions to download evidence you may access.',
                    'Administration creates pre-enrollment applications, uploads documents, reviews each file and marks it verified. A replacement file must be verified again.',
                    'Administration verifies payment evidence and a unique finance reference. Complete the 1.0 checklist, with reasons for any optional item marked not applicable. The consultant (Credit Transfer & Admissions Administrator), or system admin, releases the completed case to one PD or Dean.',
                    'Administration enrolls the applicant only after every outstanding check is complete. The student uses email password recovery to set their password.',
                ], 'Applications remain separate from active student accounts until enrollment. All verification actions are recorded.', 'Existing accounts may have no linked historical application. No artificial application or academic result is generated. Payment verification is a human review, not a bank integration.'),
            ]);
        }
        if ($user->isDeanPD()) {
            $guide['sections'][] = $section('Plan publication', 'published_with_changes', 'plans.index', [
                $article('Review and publish a version', 'Use draft, approved and published states.', [
                    'Prepare or duplicate a real intake study plan in Programme Management. Add its modules and semester allocations.',
                    'Open Plan Publication, select the draft and enter change notes. Capture draft version to create an immutable snapshot.',
                    'Expand the captured module details and review credits and prerequisites. A Dean can approve the current draft.',
                    'The Dean publishes the approved version. Assign it to a matching programme application through Applications.',
                    'Duplicate an approved or published plan before revising it. Editing a draft supersedes its prior captured snapshot.',
                ], 'Published plans are locked and version history is retained.', 'Publication covers the intake plan snapshot. Existing student-specific credit transfer overrides remain separately audited.'),
            ]);
        }
        if ($user->isLecturer() || $user->isStudent()) {
            $guide['sections'][] = $section('Follow-up tasks', 'task_alt', 'tasks.index', [
                $article('Manage follow-ups and deadlines', 'Keep advising actions visible to the right person.', [
                    'Open Follow-up Tasks. Lecturers see their assigned-advisee queue and can open an individual student profile.',
                    'Lecturers create a task for one assigned student, set a due date and add details. Leave sharing off for a private lecturer note.',
                    'Enable Share this task only when the student should see its title and details. Only that student receives the alert.',
                    'Tasks show open, overdue or completed status. The creating lecturer marks the task completed after follow-up.',
                ], 'Students see only their own shared tasks. Other lecturers cannot access or complete them.'),
            ]);
        }
        if ($user->isAdmin()) {
            $guide['sections'][] = $section('Operations & recovery', 'monitor_heart', 'operations.index', [
                $article('Check health and verified backups', 'Review operational readiness without viewing private inboxes.', [
                    'Open Operations & Recovery. Check database connectivity, failed jobs, staff MFA enrollment and scheduler heartbeat.',
                    'Choose Create & verify encrypted backup. For SQLite, the portal creates a consistent database copy plus uploaded documents, verifies checksums and tests restoration in a temporary directory.',
                    'University IT must retain encrypted off-server copies and a separate copy of APP_KEY. Read the README before restoring into a new directory.',
                    'To link SSO, obtain the exact verified subject from university IT, select the existing account and confirm your own password. Configure and test the university issuer before enabling SSO.',
                ], 'Backups and operational checks are recorded.', 'Bundled backups support SQLite. MySQL needs database-native backup and restore procedures. The local test inbox captures email only on this computer.'),
            ]);
        }
        $guide['sections'][] = $section('Account security', 'verified_user', 'security.index', [
            $article('Enable an authenticator', 'Protect sign-in with a second factor.', [
                'Open Account Security and enter your current portal password to begin setup.',
                'Add the private setup key manually to a university-approved authenticator: time-based, SHA-1, six digits, 30 seconds.',
                'Enter a current code to enable MFA. Save the eight one-use recovery codes securely when they are displayed.',
                'On future sign-in, enter a fresh authenticator code or unused recovery code. Contact university IT if both are lost.',
            ], 'MFA secrets are encrypted, recovery codes are hashed, and already-used time steps are rejected.', 'University SSO requires IT-supplied configuration and an explicit identity link. A password reset does not remove MFA.'),
        ]);

        array_unshift($guide['sections'], $section('Academic Hub & My workspace', 'space_dashboard', $key.'.dashboard', [
            $article('Start with your next action', 'Find the right service and the work assigned to your role.', [
                'Academic Hub is the service entrance. Choose Credit Transfer Management, or Continue to my workspace when signed in.',
                'Review Needs your attention. Queue counts and deadlines follow your role; private alerts and messages belong to your own account.',
                'Use workspace shortcuts or the sidebar to open dedicated records, plans, applications and advising pages. More summaries & reports contains the older overview reports.',
                'Application progress tracks enrollment stages. Academic progress tracks verified results and approved credits. Check the PLO verification timestamp before relying on academic totals.',
                'Applications identify the current stage, outstanding requirements, next action and responsible role. A document is complete only after it is verified.',
                'On a validation error, review the highlighted field. Safe entries are retained for the affected form; select files again and re-enter passwords or authentication codes.',
                'Use Simple view for clear charts or select 3D view. Keyboard users can Tab through controls and chart bars; Enter/Space inspects a bar and Escape closes supported dialogs.',
            ], 'You can identify what to do next without searching through overview tables.', 'Assessment and advising services show their availability. The separate advising card appears only when configured; unavailable results are not represented as a GPA of zero.'),
        ]));
        if ($user->isPD()) {
            $guide['sections'] = array_values(array_filter($guide['sections'], fn ($s) => in_array($s['route'], ['messages.index', 'security.index'], true)));
            array_unshift($guide['sections'], $section('Exemption assessment', 'fact_check', 'exemptions.index', [
                $article('Review an assigned credit-transfer case', 'Assess previous modules against the selected Intake A or B curriculum.', [
                    'Open Exemption Assessment. Only applications assigned to your PD account are listed.',
                    'The consultant releases only completed and paid applications. Review the transcript, additional exemption evidence and available syllabus. Financial and identity documents remain with administration.',
                    'Enter the assessment reference, prior study period, completion status and original CGPA/scale where available. Choose Intake A or B and its programme curriculum.',
                    'Choose a target module from that plan. Optional title-matching suggestions only compare shared words; they do not prove equivalence or convert grades.',
                    'Enter each previous module, original credits, grade and scale. Record its target module, mapped grade, recommended RU credits and rationale. Declined or clarification rows must carry zero exempted credits.',
                    'Save a draft or explicitly confirm a completed review. Each save creates a retained assessment version; no credits or PLO grades change automatically.',
                ], 'A traceable assessment version is retained for the assigned case.', 'Based on RU-ADM-FR-095-v1.0. Admission Committee verification and Registrar approval are later institutional sign-offs; a saved review does not complete them. External AI is not enabled.'),
            ]));
        }
        if ($user->isDean()) {
            array_unshift($guide['sections'], $section('Assigned exemption assessments', 'fact_check', 'exemptions.index', [
                $article('Assess a completed case', 'Review only cases assigned to you by the consultant.', [
                    'Open Exemption Assessment. An application appears only after its documents, 1.0 checklist and payment have been verified and the consultant has released it to your account.',
                    'Complete the RU-ADM-FR-095-v1.0 academic fields, select an approved intake track and matching course curriculum, and map previous modules, grades and credits with a rationale.',
                    'Save a draft or confirm a completed review. Changes to evidence pause access until a new consultant handoff. Prior assessment versions remain retained.',
                ], 'Your academic recommendation is retained. Admission Committee verification and Registrar approval remain separate.'),
            ]));
        }
        if ($user->canAssignExemptionCases()) {
            array_unshift($guide['sections'], $section('Consultant case handoff', 'assignment_ind', 'applications.index', [
                $article('Release a complete and paid application', 'The consultant is the Credit Transfer & Admissions Administrator.', [
                    'Create the credit-transfer application with 1.0 Application checklist, 1.1 Application form and an official transcript. Additional exemption details and module outlines are optional evidence.',
                    $user->isAdmin() ? 'Upload payment evidence, read the files in the case window, then use Complete application review to confirm the signed checklist, evidence and unique finance reference together.' : 'Upload payment evidence. Review and verify all four required document types; confirm a unique payment reference against finance records.',
                    $user->isAdmin() ? 'The consolidated confirmation records your review of the supplied checklist. Add an optional remark. Final academic exemption approval is a later decision.' : 'Complete all application checklist items. Optional items may be not applicable only with a reason. Final exemption approval is a later outcome, so it is not a pre-assignment requirement.',
                    'Select one PD or Dean under Assign completed case and confirm the handoff. Only that assessor receives the private high-priority alert and email attempt.',
                    'Replacing evidence or changing checklist/payment verification pauses the handoff. Verify the changed information and release the case again. Retained older reviews do not satisfy a changed case.',
                ], 'Only the selected PD / Dean can assess the released case.', 'Administration Officers can prepare and verify applications but cannot assign the academic assessor. Email delivery requires configured SMTP.'),
            ]));
        }
        if ($user->isAdmin() || $user->isDean()) {
            $guide['sections'][] = $section('Course curricula and offerings', 'calendar_month', 'curricula.index', [
                $article('Import and confirm each course template', 'Create versioned intake tracks and semester offering records.', [
                    'Open Curriculum & Offerings and upload XLSX, CSV or a searchable table PDF. Every worksheet is inspected; a duplicate template sheet is excluded by default.',
                    'Review programme identity, intake keys, module codes/names, credits, classification, semester positions and YYYY-MM offering dates. Resolve elective/alternative codes and unusual labels.',
                    'Confirm prerequisites from the approved course specification. Blank offering cells are unavailable; future dates are never inferred.',
                    'Enter an academic review note and confirm the version. A/B/C or other tracks are created under their own programme. Upload a new version for later changes.',
                    'To add modules to an editable draft, open the administrator Courses & modules page and expand Add modules from PDF or Excel. Choose the receiving plan, upload the source and review its detected course and intake. Select exactly one matching source intake before confirming. Existing allocations are preserved; locked plans require a new version.',
                ], 'The approved curriculum becomes a planning reference; previous curricula remain retained.'),
            ]);
        }
        if ($user->isDeanPD()) {
            $guide['sections'][] = $section('Personalised semester planning', 'event_note', 'exemptions.index', [
                $article('Propose and review the remaining semesters', 'Use approved exemptions and confirmed semester availability.', [
                    'Open an assigned assessment. A verified RU exemption workbook can prefill recommendation rows; complete missing source details and review every target match.',
                    'Save the completed assessment, resolve clarification rows, then open Review exemptions and plan semesters. Approve the reviewed exemption set for planning.',
                    'Enter the first attendance semester and maximum credits per semester. Generate a proposal; the search compares tracks and records each module\'s offering intake.',
                    'Review approved exclusions, prerequisites, semester totals and alternatives. Modules without a feasible placement remain visibly unallocated and block approval.',
                    'Return the proposal for correction or approve the complete current version. Changed evidence, results or assessment requires a fresh proposal. Export to Excel or print/save PDF.',
                ], 'The current approved schedule, or an explicitly marked historical last approval, is shown to its linked student. Master curricula and PLO grades are not overwritten.'),
            ]);
        }
        if ($user->isStudent()) {
            $guide['sections'][] = $section('Personalised semester plan', 'event_note', 'student-personal-plan', [
                $article('Read the approved credit-transfer schedule', 'View the modules remaining after approved exemptions.', [
                    'Open Personalised Semester Plan. Your own current approved plan is displayed. If academic inputs changed, the last-approved plan is retained with a historical-reference warning.',
                    'Review the actual offering semester, modules and credit totals. Approved exemptions and verified completed modules are shown separately.',
                    'Use Excel export or Print / Save PDF. Default curriculum and academic records remain available from Study Plan.',
                    'If no current schedule is available, ask your assigned academic reviewer to complete or refresh the proposal.',
                ], 'The personal timetable of semesters reflects confirmed offerings and the entered credit limit; it does not invent grades or class meeting times.'),
            ]);
        }
        if (! $user->isLecturer()) {
            $guide['sections'][] = $section('Credit decisions, policy and later reviews', 'policy', 'academic.index', [
                $article('Follow a credit decision from recommendation to award', 'Keep academic recognition separate from the remaining semester schedule.', [
                    'Administrators or Deans configure a referenced programme policy, its transfer limits, residency, accepted source grades, credit conversion and authorised award roles. Cohort-specific rules override course-wide rules.',
                    'The assigned PD or Dean reviews source documents and module equivalence, then confirms recognition, grade scale, prior-study eligibility and transfer category before approving exemptions for planning.',
                    'An authorised role records the formal award in Academic decisions. Credits are posted once in a separate award ledger; original PLO marks remain intact. Imports only stage private drafts.',
                    'Generate and review the remaining semester schedule. Before approval, check actual teaching times, class capacity and co-requisites with the faculty.',
                    'Open an appeal, amendment or revocation request with a reason, optional private evidence and one independent decision maker. Only that reviewer receives the high-priority alert.',
                    'After an accepted amendment, administration verifies changed evidence and the consultant hands the case back to its assessor. A new reviewed version is required; awarded credits must be formally revoked before replacement.',
                    'Students can read their own recorded decisions. A last-approved schedule remains visible as historical reference when later results require a refreshed plan.',
                ], 'Academic recommendations, formal credit awards and semester plans each have their own retained history.', 'Non-credit waivers and partial recommendations never count as full-module credits. An approved replacement curriculum is required before a non-credit waiver can progress.'),
            ]);
        }
        if ($user->isAdmin()) {
            foreach ($guide['sections'] as &$part) {
                if ($part['route'] === 'summary') {
                    $part['route'] = 'admin.dashboard';
                    $part['query'] = ['view' => 'overview'];
                    $part['articles'] = [$article('Navigate the administrator workspace', 'Use one home and task-based sidebar groups.', ['Overview shows current credit-transfer cases. Applications holds document review and case handoff. Academic decisions holds awards and later reviews. Student records holds registered students.', 'Expand Academic setup for Staff & roles and Courses & modules. Open Import intake curriculum within the course page for offering documents.', 'Expand System tools for Audit trail, University rules & PLO, Backups & health and Database inspector. Messages, Help and Account Security remain below.'], 'Navigation opens a task; it does not save a form or approve an academic decision.')];
                }
                foreach ($part['articles'] as &$item) {
                    if ($item['title'] === 'Read the overview and use quick actions') {
                        $item = $article('Review current credit-transfer cases', 'Start from the single Credit transfer overview.', ['Check applications in progress, cases not yet handed over and completed cases.', 'Open a current application to inspect its evidence and next action. View all applications opens search and registration.', 'Use the sidebar for student records, academic decisions, academic setup and system tools.'], 'The overview reads case status without assigning study plans or starting a PLO sync.');
                    }
                }
                unset($item);
            }
            unset($part);
        }
        // Older guide entries describe the same import endpoints: retain their navigation but explain the governed behaviour.
        foreach ($guide['sections'] as &$part) {
            foreach ($part['articles'] as &$item) {
                if (preg_match('/(ingest|import.*(credit|exemption)|preview and apply a credit)/i', $item['title']) && ! str_contains(strtolower($part['title']), 'curricul')) {
                    $item = $article('Stage a credit file for review', 'Upload recommendations without changing results.', [
                        'Choose a CSV or XLSX file up to 5 MB in the credit import screen.',
                        'Submit the file. Academic decisions opens its private staged preview; no grades, student classifications or credit awards change.',
                        'Match the recommendations against a verified application, complete the assigned academic assessment and obtain the formal award decision.',
                    ], 'The draft remains available to its uploader and authorised administrators.', 'A spreadsheet is supporting evidence and cannot approve itself.');
                }
                if (str_contains($item['title'], 'Review, approve, reject or reconsider')) {
                    $item = $article('Review a credit-transfer decision', 'Use the verified case and the recorded award workflow.', [
                        'Open the assigned Exemption Assessment and check the source documents.',
                        'Record the reviewed mappings, then confirm the course policy checks for planning.',
                        'Use Academic decisions for the formal award. For a later correction, open an independently reviewed appeal, amendment or revocation.',
                    ], 'Directory status buttons cannot award credits.');
                }
                if (str_contains($item['title'], 'reset credit transfers')) {
                    $item['note'] = 'Formal awards are protected from the legacy reset action. Use an independently approved revocation request for awarded credits.';
                }
            }
        }
        unset($part,$item);
        foreach ($guide['sections'] as $index => &$section) {
            $section['id'] = $section['route'] === 'messages.index' ? 'private-messages' : 'topic-'.($index + 1);
        }
        unset($section);

        return $guide;
    }
}
