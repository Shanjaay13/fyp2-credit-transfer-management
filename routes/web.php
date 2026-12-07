<?php

use App\Http\Controllers\AcademicGovernanceController;
use App\Http\Controllers\AdminApplicationController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdmissionsAdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CurriculumImportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeanController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\ExemptionAssessmentController;
use App\Http\Controllers\HelpController;
use App\Http\Controllers\HubController;
use App\Http\Controllers\LecturerController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OfficerController;
use App\Http\Controllers\OperationsController;
use App\Http\Controllers\PersonalStudyPlanController;
use App\Http\Controllers\PlanPublicationController;
use App\Http\Controllers\ProgramDirectorController;
use App\Http\Controllers\SecurityController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\WorkflowController;
use App\Http\Controllers\IntakeCaseController;
use App\Http\Controllers\BlankTemplateController;
use App\Http\Controllers\RoleAdministrationController;
use App\Http\Controllers\RoleStudyController;
use App\Http\Controllers\RolePlanningController;
use App\Services\HubServiceStatus;
use Illuminate\Support\Facades\Route;

// Master Ecosystem Landing Page & Lobby Gateway
Route::get('/', HubController::class)->name('home');
Route::get('/lobby', HubController::class)->name('lobby');

// Standalone Study Plan application; never routes to the Credit Transfer dashboard.
Route::get('/study-plan', function (HubServiceStatus $services) {
    $url = config('services.study_plan.app_url');
    if ($services->check($url) === 'reachable') {
        return redirect()->away($url);
    }

    return view('errors.study-plan-unavailable');
})->name('study-plan');

// External PLO Assessment System
Route::get('/plo', function () {
    $targetUrl = config('services.plo.app_url', 'http://127.0.0.1:8001');

    if (app()->environment('testing')) {
        return redirect()->away($targetUrl);
    }

    $parts = parse_url($targetUrl);
    $host = $parts['host'] ?? '127.0.0.1';
    $port = $parts['port'] ?? (($parts['scheme'] ?? 'http') === 'https' ? 443 : 80);

    $fp = @fsockopen($host, (int) $port, $errno, $errstr, 0.4);
    if ($fp) {
        fclose($fp);

        return redirect()->away($targetUrl);
    }

    return view('errors.plo-offline', compact('targetUrl'));
})->name('plo');

// Interactive ALO Academic Learning & Advisory Portal
Route::get('/alo', function () {
    $url = config('services.alo.app_url');
    if ($url) {
        return redirect()->away($url);
    }

    return view('errors.alo-unavailable');
})->name('alo');

// Guest Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    // Registration
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);

    // Password Recovery Lifecycle
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:10,1')->name('password.update');

    // Username & Credential Recovery
    Route::get('/forgot-username', [AuthController::class, 'showForgotUsername'])->name('username.request');
    Route::post('/forgot-username', [AuthController::class, 'retrieveUsername'])->name('username.email');

    // Troubleshooting & Help Desk
    Route::get('/login-help', [AuthController::class, 'showLoginHelp'])->name('login.help');
});

Route::middleware('guest')->group(function () {
    Route::get('/mfa-challenge', [SecurityController::class, 'challenge'])->name('mfa.challenge');
    Route::post('/mfa-challenge', [SecurityController::class, 'verify'])->middleware('throttle:mfa-verification')->name('mfa.verify');
    Route::get('/sso/login', [SecurityController::class, 'sso'])->middleware('throttle:10,1')->name('sso.login');
    Route::get('/sso/callback', [SecurityController::class, 'sso'])->middleware('throttle:10,1')->name('sso.callback');
});
// Authenticated Routes
Route::middleware(['auth', 'mfa'])->group(function () {
    Route::get('/storage/{path}', [DocumentController::class, 'show'])->where('path', '.+')->name('documents.show');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/messages', [MessageController::class, 'index'])->name('messages.index');
    Route::post('/messages', [MessageController::class, 'store'])->middleware('throttle:20,1')->name('messages.store');
    Route::post('/messages/{thread}/read', [MessageController::class, 'markRead'])->name('messages.read');
    Route::get('/help', [HelpController::class, 'index'])->name('help');
    Route::get('/summary', [DashboardController::class, 'summary'])->name('summary');
    Route::get('/global-search', [DashboardController::class, 'globalSearch'])->name('global-search');

    // Admin-only routes
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [AdminController::class, 'index'])->name('dashboard');

        // Student Profile CRUD & Soft Delete / Restore
        Route::post('/student', [AdminController::class, 'storeStudent'])->name('store-student');
        Route::post('/student/{id}/update', [AdminController::class, 'updateStudent'])->name('update-student');
        Route::post('/student/{id}/delete', [AdminController::class, 'destroyStudent'])->name('delete-student');
        Route::post('/student/{id}/restore', [AdminController::class, 'restoreStudent'])->name('restore-student');

        // Lecturer Profile CRUD, Soft Delete / Restore & Role Assignment
        Route::post('/lecturer', [AdminController::class, 'storeLecturer'])->name('store-lecturer');
        Route::post('/lecturer/{id}/update', [AdminController::class, 'updateLecturer'])->name('update-lecturer');
        Route::post('/lecturer/{id}/delete', [AdminController::class, 'destroyLecturer'])->name('delete-lecturer');
        Route::post('/lecturer/{id}/restore', [AdminController::class, 'restoreLecturer'])->name('restore-lecturer');
        Route::post('/user/{id}/assign-role', [AdminController::class, 'assignRole'])->name('assign-role');
        Route::post('/student/{id}/assign-pic', [AdminController::class, 'assignPic'])->name('assign-pic');

        Route::post('/special-status', [AdminController::class, 'storeSpecialStatus'])->name('store-special-status');
        Route::post('/special-status/{id}/delete', [AdminController::class, 'destroySpecialStatus'])->name('delete-special-status');
        Route::post('/import-roster', [AdminController::class, 'importRoster'])->name('import-roster');
        Route::post('/import-credit-transfer', [AdminController::class, 'importCreditTransfer'])->name('import-credit-transfer');
        Route::post('/update-credits', [AdminController::class, 'updateCredits'])->name('update-credits');
        Route::post('/trigger-sync', [AdminController::class, 'triggerSync'])->name('trigger-sync');
        Route::get('/database-viewer', [AdminController::class, 'databaseViewer'])->name('database-viewer');
        Route::get('/audit-events', [AdminController::class, 'auditEvents'])->name('audit-events');
        Route::get('/application-templates/{kind}', [AdminApplicationController::class, 'template'])->name('application-template');
        Route::get('/applications/{application}/review', [AdminApplicationController::class, 'show'])->name('application-review');
        Route::post('/applications/{application}/review', [AdminApplicationController::class, 'review'])->name('application-review.save');
        Route::post('/module/{id}/classification', [AdminController::class, 'updateModuleClassification'])->name('update-module-classification');
        Route::post('/course/{id}/add-module', [AdminController::class, 'addModuleToCourse'])->name('add-module-to-course');
        Route::get('/roster/{filename}/view', [AdminController::class, 'viewRosterFile'])->name('view-roster');
        Route::get('/student/{id}/ct-logs', [AdminController::class, 'studentCtLogs'])->name('student-ct-logs');
    });

    // Administration Officer routes (Dedicated Officer role)
    Route::middleware('role:officer')->prefix('officer')->name('officer.')->group(function () {
        Route::get('/dashboard', [OfficerController::class, 'index'])->name('dashboard');
        Route::post('/subaccount', [OfficerController::class, 'storeSubaccount'])->name('store-subaccount');
        Route::post('/student/register', [OfficerController::class, 'registerStudent'])->name('register-student');
        Route::post('/student/{id}/update', [OfficerController::class, 'updateStudent'])->name('update-student');
        Route::post('/student/{id}/delete', [OfficerController::class, 'destroyStudent'])->name('delete-student');
        Route::post('/student/{id}/restore', [OfficerController::class, 'restoreStudent'])->name('restore-student');
        Route::post('/lecturer', [OfficerController::class, 'storeLecturer'])->name('store-lecturer');
        Route::post('/lecturer/{id}/update', [OfficerController::class, 'updateLecturer'])->name('update-lecturer');
        Route::post('/lecturer/{id}/delete', [OfficerController::class, 'destroyLecturer'])->name('delete-lecturer');
        Route::post('/lecturer/{id}/restore', [OfficerController::class, 'restoreLecturer'])->name('restore-lecturer');
        Route::post('/user/{id}/assign-role', [OfficerController::class, 'assignRole'])->name('assign-role');
        Route::post('/student/{id}/assign-pic', [OfficerController::class, 'assignPic'])->name('assign-pic');
    });

    // Dedicated Admissions & Credit Transfer Administrator routes (SAS / Marketing Consultancy)
    Route::middleware('role:admissions_admin')->prefix('admissions')->name('admissions.')->group(function () {
        Route::get('/dashboard', [AdmissionsAdminController::class, 'index'])->name('dashboard');
        Route::post('/import-credit-transfer', [AdmissionsAdminController::class, 'importCreditTransfer'])->name('import-ct');
        Route::post('/student/{id}/endorse-credit-transfer', [AdmissionsAdminController::class, 'endorseCreditTransfer'])->name('endorse-ct');
        Route::post('/student/{id}/upload-form', [AdmissionsAdminController::class, 'uploadForm'])->name('upload-form');
    });

    Route::post('/applications/{application}/checklist', [WorkflowController::class, 'checklist'])->name('applications.checklist');
    Route::post('/applications/{application}/assign', [WorkflowController::class, 'assign'])->name('applications.assign');
    Route::get('/exemptions', [ExemptionAssessmentController::class, 'index'])->name('exemptions.index');
    Route::get('/curriculum-imports', [CurriculumImportController::class, 'index'])->name('curricula.index');
    Route::post('/curriculum-imports', [CurriculumImportController::class, 'store'])->middleware('throttle:10,1')->name('curricula.store');
    Route::get('/curriculum-imports/{curriculum}', [CurriculumImportController::class, 'show'])->name('curricula.show');
    Route::get('/curriculum-imports/{curriculum}/source', [CurriculumImportController::class, 'download'])->name('curricula.download');
    Route::post('/curriculum-imports/{curriculum}/confirm', [CurriculumImportController::class, 'confirm'])->name('curricula.confirm');
    Route::get('/personal-study-plan', [RoleStudyController::class, 'student'])->name('student-personal-plan');
    Route::get('/study-plan-review', [\App\Http\Controllers\StudentPlanChangeController::class, 'inbox'])->name('portal.plan-requests.index');
    Route::get('/study-plan-review/{change}', [\App\Http\Controllers\StudentPlanChangeController::class, 'review'])->name('portal.plan-requests.show');
    Route::post('/study-plan-review/{change}', [\App\Http\Controllers\StudentPlanChangeController::class, 'decide'])->name('portal.plan-requests.decide');
    Route::get('/case-planning/{application}', [RolePlanningController::class, 'index'])->name('personal-plans.index');
    Route::get('/case-planning/{application}/review', [RolePlanningController::class, 'review'])->name('personal-plans.review');
    Route::post('/case-planning/{application}/{plan}/insights/{mode}', [RolePlanningController::class, 'insights'])
        ->whereIn('mode', ['revision', 'explain'])->middleware('throttle:10,1')->name('personal-plans.insights');
    Route::post('/case-planning/{application}/{plan}/return', [RolePlanningController::class, 'returnPlan'])->name('personal-plans.return');
    Route::post('/case-planning/{application}/notes/{note}/resolve', [RolePlanningController::class, 'resolveNote'])->name('personal-plans.resolve-note');
    Route::post('/case-planning/{application}/generate', [RolePlanningController::class, 'generate'])->middleware('throttle:10,1')->name('personal-plans.generate');
    Route::post('/case-planning/{application}/{plan}/decide', [RolePlanningController::class, 'decide'])->name('personal-plans.decide');
    Route::get('/case-planning/{application}/{plan}/export', [RolePlanningController::class, 'export'])->name('personal-plans.export');
    Route::post('/exemptions/{application}/import-form', [ExemptionAssessmentController::class, 'importForm'])->name('exemptions.import-form');
    Route::post('/exemptions/{application}/extract-transcript', [ExemptionAssessmentController::class, 'extractTranscript'])
        ->middleware('throttle:10,1')->name('exemptions.extract-transcript');
    Route::post('/exemptions/{application}/extract-syllabus', [ExemptionAssessmentController::class, 'extractSyllabus'])->middleware('throttle:20,1')->name('exemptions.extract-syllabus');
    Route::get('/exemptions/{application}/export/{format}', [ExemptionAssessmentController::class, 'export'])->name('exemptions.export');
    Route::get('/exemptions/{application}', [ExemptionAssessmentController::class, 'show'])->name('exemptions.show');
    Route::post('/exemptions/{application}', [ExemptionAssessmentController::class, 'store'])->name('exemptions.store');
    Route::post('/exemptions/{application}/suggest', [ExemptionAssessmentController::class, 'suggest'])->middleware('throttle:30,1')->name('exemptions.suggest');
    Route::get('/academic-decisions', [AcademicGovernanceController::class, 'index'])->name('academic.index');
    Route::post('/academic-decisions/policies', [AcademicGovernanceController::class, 'policy'])->name('academic.policy');
    Route::post('/academic-decisions/{application}/award', [AcademicGovernanceController::class, 'award'])->name('academic.award');
    Route::post('/academic-decisions/{application}/request', [AcademicGovernanceController::class, 'request'])->name('academic.request');
    Route::post('/academic-requests/{academicRequest}/resolve', [AcademicGovernanceController::class, 'resolve'])->name('academic.resolve');
    Route::get('/academic-requests/{academicRequest}/evidence', [AcademicGovernanceController::class, 'evidence'])->name('academic.evidence');
    Route::post('/academic-precedents/{assessment}', [AcademicGovernanceController::class, 'precedent'])->name('academic.precedent');
    // Notification Drawer & Feed API
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-read');

    // Combined Dean / Program Director (PD) routes
    Route::middleware('role:dean_pd')->prefix('pd')->name('pd.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'academic'])->name('dashboard');
        Route::get('/export-completeness', [ProgramDirectorController::class, 'exportCompletenessCsv'])->name('export-completeness');
        Route::get('/print-completeness', [ProgramDirectorController::class, 'printCompleteness'])->name('print-completeness');
        Route::get('/export-study-plans-3x3', [ProgramDirectorController::class, 'exportStudyPlans3x3Csv'])->name('export-study-plans-3x3');
        Route::get('/print-study-plans-3x3', [ProgramDirectorController::class, 'printStudyPlans3x3'])->name('print-study-plans-3x3');
        Route::get('/student/{id}/export-proposal', [ProgramDirectorController::class, 'exportStudentProposal'])->name('export-student-proposal');
        Route::get('/student/{id}/print-proposal', [ProgramDirectorController::class, 'printStudentProposal'])->name('print-student-proposal');
        Route::post('/study-plan', [ProgramDirectorController::class, 'storeStudyPlan'])->name('store-study-plan');
        Route::put('/study-plan/{id}', [ProgramDirectorController::class, 'updateStudyPlan'])->name('update-plan');
        Route::post('/duplicate-plan', [ProgramDirectorController::class, 'duplicateStudyPlan'])->name('duplicate-plan');
        Route::post('/import-study-plan-matrix', [ProgramDirectorController::class, 'importStudyPlanMatrix'])->name('import-plan-matrix');
        Route::get('/study-plan/{id}/manage', [ProgramDirectorController::class, 'manageStudyPlanModules'])->name('manage-plan');
        Route::post('/study-plan/{id}/add-module', [ProgramDirectorController::class, 'addModuleToStudyPlan'])->name('add-module');
        Route::post('/study-plan/{id}/update-semester', [ProgramDirectorController::class, 'updateModuleSemester'])->name('update-plan-semester');
        Route::put('/study-plan/{id}/module/{moduleId}', [ProgramDirectorController::class, 'updateModuleInStudyPlan'])->name('update-plan-module');
        Route::post('/study-plan/{id}/remove-module/{moduleId}', [ProgramDirectorController::class, 'removeModuleFromStudyPlan'])->name('remove-module');
        Route::post('/study-plan/{id}/revert', [ProgramDirectorController::class, 'revertStudyPlanToOriginal'])->name('revert-plan');
        Route::post('/map-intake', [ProgramDirectorController::class, 'mapIntakeToStudyPlan'])->name('map-intake');
        Route::post('/import-credit-transfer', [ProgramDirectorController::class, 'importCreditTransfer'])->name('import-credit-transfer');
        Route::get('/student/{id}/profile', [ProgramDirectorController::class, 'showStudentProfile'])->name('student-profile');
        Route::post('/student/{id}/update-status', [ProgramDirectorController::class, 'updateSpecialStatus'])->name('update-status');
        Route::post('/student/{id}/request-info', [ProgramDirectorController::class, 'requestInfo'])->name('request-info');
        Route::post('/student/{id}/add-override', [ProgramDirectorController::class, 'addOverride'])->name('add-override');
        Route::post('/student/{id}/remove-override/{overrideId}', [ProgramDirectorController::class, 'removeOverride'])->name('remove-override');
        Route::post('/student/{id}/approve-credit-transfer', [ProgramDirectorController::class, 'approveCreditTransfer'])->name('approve-credit-transfer');
        Route::post('/student/{id}/reject-credit-transfer', [ProgramDirectorController::class, 'rejectCreditTransfer'])->name('reject-credit-transfer');
        Route::post('/student/{id}/reset-credit-transfers', [ProgramDirectorController::class, 'resetCreditTransfers'])->name('reset-credit-transfers');
        Route::get('/student/{id}/graduation-dossier', [ProgramDirectorController::class, 'graduationDossier'])->name('graduation-dossier');
        Route::post('/batch-approvals', [ProgramDirectorController::class, 'batchApprovals'])->name('batch-approvals');
        Route::delete('/study-plan/{id}', [ProgramDirectorController::class, 'deleteStudyPlan'])->name('delete-plan');
    });

    // Dean routes
    Route::middleware('role:dean_pd')->prefix('dean')->name('dean.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'academic'])->name('dashboard');
        Route::get('/student/{id}/transcript', [DeanController::class, 'showStudentTranscript'])->name('student-transcript');
        Route::post('/student/{id}/approve-special-status', [DeanController::class, 'approveSpecialStatus'])->name('approve-special-status');
        Route::post('/student/{id}/reject-special-status', [DeanController::class, 'rejectSpecialStatus'])->name('reject-special-status');
    });

    // Lecturer-only routes (View Only)
    Route::middleware('role:lecturer')->prefix('lecturer')->name('lecturer.')->group(function () {
        Route::get('/dashboard', [LecturerController::class, 'index'])->name('dashboard');
        Route::get('/student/{id}', [LecturerController::class, 'showStudent'])->name('student-detail');
        Route::get('/study-plan/{id}', [LecturerController::class, 'showStudyPlan'])->name('study-plan');
    });

    // Student-only routes
    Route::middleware('role:student')->prefix('student')->name('student.')->group(function () {
        Route::get('/dashboard', [RoleStudyController::class, 'dashboard'])->name('dashboard');
        Route::get('/study-plan', [RoleStudyController::class, 'student'])->name('study-plan');
        Route::get('/plan-requests', [\App\Http\Controllers\StudentPlanChangeController::class, 'student'])->name('plan-requests.index');
        Route::post('/plan-requests', [\App\Http\Controllers\StudentPlanChangeController::class, 'store'])->middleware('throttle:10,1')->name('plan-requests.store');
        Route::post('/plan-requests/{change}/retry', [\App\Http\Controllers\StudentPlanChangeController::class, 'retry'])->middleware('throttle:5,1')->name('plan-requests.retry');
        Route::post('/upload-credit-transfer', [StudentController::class, 'uploadCreditTransferForm'])->name('upload-credit-transfer');
        Route::get('/print-proposal', [StudentController::class, 'printProposal'])->name('print-proposal');
        Route::get('/export-proposal', [StudentController::class, 'exportProposal'])->name('export-proposal');
        Route::get('/graduation-dossier', [StudentController::class, 'graduationDossier'])->name('graduation-dossier');
    });
});

Route::middleware(['auth', 'mfa'])->group(function () {
    Route::get('/security', [SecurityController::class, 'index'])->name('security.index');
    Route::post('/security/setup', [SecurityController::class, 'setup'])->middleware('throttle:5,1')->name('security.setup');
    Route::post('/security/confirm', [SecurityController::class, 'confirm'])->middleware('throttle:5,1')->name('security.confirm');
    Route::post('/security/disable', [SecurityController::class, 'disable'])->middleware('throttle:5,1')->name('security.disable');
    Route::get('/applications', [WorkflowController::class, 'index'])->name('applications.index');
    Route::post('/applications', [WorkflowController::class, 'store'])->name('applications.store');
    Route::post('/applications/{application}/update', [WorkflowController::class, 'update'])->name('applications.update');
    Route::post('/applications/{application}/documents', [WorkflowController::class, 'upload'])->name('applications.upload');
    Route::get('/application-documents/{document}', [IntakeCaseController::class, 'document'])->withTrashed()->name('applications.document');
    Route::get('/application-documents/{document}/preview', [IntakeCaseController::class, 'document'])->withTrashed()->name('applications.preview');
    Route::post('/application-documents/{document}/verify', [WorkflowController::class, 'verify'])->name('applications.verify');
    Route::post('/applications/{application}/payment', [WorkflowController::class, 'payment'])->name('applications.payment');
    Route::post('/applications/{application}/proposal', [WorkflowController::class, 'proposal'])->name('applications.proposal');
    Route::post('/applications/{application}/enroll', [WorkflowController::class, 'enroll'])->name('applications.enroll');
    Route::get('/follow-ups', [WorkflowController::class, 'tasks'])->name('tasks.index');
    Route::post('/follow-ups', [WorkflowController::class, 'taskStore'])->name('tasks.store');
    Route::post('/follow-ups/{task}/complete', [WorkflowController::class, 'taskComplete'])->name('tasks.complete');
    Route::get('/plan-publication', [PlanPublicationController::class, 'index'])->name('plans.index');
    Route::post('/plan-publication', [PlanPublicationController::class, 'store'])->name('plans.store');
    Route::post('/plan-publication/{revision}/approve', [PlanPublicationController::class, 'approve'])->name('plans.approve');
    Route::post('/plan-publication/{revision}/publish', [PlanPublicationController::class, 'publish'])->name('plans.publish');
    Route::get('/operations', [OperationsController::class, 'index'])->name('operations.index');
    Route::post('/operations/backup', [OperationsController::class, 'backup'])->middleware('throttle:2,1')->name('operations.backup');
    Route::post('/operations/sso-link', [OperationsController::class, 'link'])->middleware('throttle:5,1')->name('operations.link');
});

Route::middleware(['auth', 'mfa'])->name('portal.')->group(function () {
    Route::get('/blank-templates/{template}', BlankTemplateController::class)->name('blank-templates');
    Route::prefix('management')->name('admin.')->group(function () {
        Route::get('/students', [RoleAdministrationController::class, 'students'])->name('students');
        Route::get('/students/{student}', [RoleAdministrationController::class, 'student'])->name('student');
        Route::post('/students/{student}', [RoleAdministrationController::class, 'updateStudent'])->name('student.update');
        Route::get('/staff', [RoleAdministrationController::class, 'staff'])->name('staff');
        Route::post('/staff/{staff?}', [RoleAdministrationController::class, 'saveStaff'])->name('staff.save');
        Route::post('/people/{id}/archive', [RoleAdministrationController::class, 'archive'])->name('archive');
        Route::post('/people/{id}/restore', [RoleAdministrationController::class, 'archive'])->name('restore');
        Route::get('/audit', [RoleAdministrationController::class, 'audit'])->name('audit');
        Route::post('/plo/check', [AdminController::class, 'triggerSync'])->middleware('throttle:3,1')->name('plo.check');
        Route::match(['get', 'post'], '/intake-rotation', [RoleAdministrationController::class, 'rotation'])->name('rotation');
        Route::match(['get', 'post'], '/credit-limits', [RoleAdministrationController::class, 'creditLimits'])->name('credit-limits');
    });
    Route::get('/intake-cases', [IntakeCaseController::class, 'index'])->name('cases');
    Route::get('/intake-cases/new', [IntakeCaseController::class, 'create'])->name('cases.new');
    Route::get('/intake-cases/intake-groups', [IntakeCaseController::class, 'intakeGroups'])->name('cases.intake-groups');
    Route::post('/intake-cases', [IntakeCaseController::class, 'store'])->name('cases.store');
    Route::get('/intake-cases/{application}', [IntakeCaseController::class, 'show'])->name('cases.show');
    Route::get('/intake-cases/{application}/study-plan', [IntakeCaseController::class, 'studyPlan'])->name('cases.study-plan');
    Route::post('/intake-cases/{application}', [IntakeCaseController::class, 'update'])->name('cases.update');
    Route::post('/intake-cases/{application}/upload', [IntakeCaseController::class, 'upload'])->name('cases.upload');
    Route::post('/intake-cases/{application}/documents/{document}/verify', [IntakeCaseController::class, 'verifyDocument'])->name('cases.documents.verify');
    Route::post('/intake-cases/{application}/assign', [IntakeCaseController::class, 'assign'])->name('cases.assign');
    Route::post('/intake-cases/{application}/retry', [IntakeCaseController::class, 'retry'])->name('cases.retry');
    Route::post('/intake-cases/{application}/activate', [IntakeCaseController::class, 'activate'])->name('cases.activate');
    Route::get('/intake-accounts', [RoleAdministrationController::class, 'subaccounts'])->name('officer.accounts');
    Route::post('/intake-accounts/{staff?}', [RoleAdministrationController::class, 'saveSubaccount'])->name('officer.accounts.save');
    Route::post('/intake-accounts/{staff}/deactivate', [RoleAdministrationController::class, 'deactivateSubaccount'])->name('officer.accounts.deactivate');
    Route::get('/intake-audit', [RoleAdministrationController::class, 'audit'])->name('officer.audit');

    Route::get('/intake-templates', [RoleStudyController::class, 'templates'])->name('templates');
    Route::post('/intake-templates', [RoleStudyController::class, 'saveTemplate'])->name('templates.store');
    Route::get('/intake-templates/{template}', [RoleStudyController::class, 'template'])->name('templates.show');
    Route::post('/intake-templates/{template}', [RoleStudyController::class, 'saveTemplate'])->name('templates.update');
    Route::post('/intake-templates/{template}/duplicate', [RoleStudyController::class, 'saveTemplate'])->name('templates.duplicate');
    Route::post('/intake-templates/{template}/modules', [RoleStudyController::class, 'module'])->name('templates.module');
    Route::post('/intake-templates/{template}/placement', [RoleStudyController::class, 'placeModule'])->name('templates.placement');
    Route::post('/intake-templates/{template}/placement/undo', [RoleStudyController::class, 'undoPlacement'])->name('templates.placement.undo');
    Route::post('/intake-templates/{template}/modules/{module}/matching-evidence', [RoleStudyController::class, 'saveMappingEvidence'])->name('templates.mapping-evidence');
    Route::post('/intake-templates/{template}/modules/{module}/archive', [RoleStudyController::class, 'removeModule'])->name('templates.module.archive');
    Route::post('/intake-templates/{template}/archive', [RoleStudyController::class, 'templateState'])->name('templates.archive');
    Route::post('/intake-templates/{template}/publish', [RoleStudyController::class, 'templateState'])->name('templates.publish');
    Route::get('/study-reports/credit-completion', [RoleStudyController::class, 'reports'])->name('reports.credits');
    Route::get('/study-reports/study-plans', [RoleStudyController::class, 'reports'])->name('reports.plans');
    Route::get('/study-reports/students/{student}', [RoleStudyController::class, 'detail'])->name('reports.student');
    Route::post('/planning-rules/{programme}', [RoleStudyController::class, 'rules'])->name('academic.rules');
    Route::get('/personalised-planning', [RolePlanningController::class, 'index'])->name('planning');
    Route::get('/personalised-planning/impact', [RolePlanningController::class, 'impact'])->name('planning.impact');
});

Route::middleware(['auth', 'mfa'])->post('/case-planning/{application}/{plan}/edit', [RolePlanningController::class, 'edit'])->name('personal-plans.edit');

Route::middleware(['auth', 'mfa'])->post('/case-planning/{application}/{plan}/preview', [RolePlanningController::class, 'edit'])->name('personal-plans.preview');
