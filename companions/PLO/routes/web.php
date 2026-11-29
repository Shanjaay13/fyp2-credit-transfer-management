<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\LecturerController;
use App\Http\Controllers\ModuleController;
use App\Http\Controllers\AssessmentController;
use App\Http\Controllers\MappingController;
use App\Http\Controllers\MarksController;
use App\Http\Controllers\AnalysisController;
use App\Http\Middleware\RedirectIfLecturer;
//use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use App\Http\Controllers\MarksheetController;
use App\Http\Controllers\AchievementController;
use App\Http\Controllers\LectAchievementController;
use App\Http\Controllers\ExportController;



Route::get('/', function () {
    return view('admin.admin_login');
});



// Route::get('/clientList', function () {
//     return view('admin.clientList');
// });

//--------------------------------------------------ROUTE FOR ADMIN-----------------------------------------------------
// Admin Routes Group

// Complete Admin Routes with proper CRUD operations
Route::prefix('admin')->group(function () {
    // Authentication
    Route::get('/login', [AdminController::class, 'Index'])->name('login_from');
    Route::post('/login/owner', [AdminController::class, 'Login'])->name('admin.login');
    Route::get('/dashboard', [AdminController::class, 'Dashboard'])->name('admin.dashboard')->middleware('AdminMiddleware');
    Route::get('/register', [AdminController::class, 'AdminRegister'])->name('admin.register');
    Route::post('/register/create', [AdminController::class, 'AdminRegisterCreate'])->name('admin.register.create');
    Route::get('/logout', [AdminController::class, 'AdminLogout'])->name('admin.logout')->middleware('AdminMiddleware');

    // Protected Admin Routes
    Route::middleware('AdminMiddleware')->group(function () {

        // Lecturer Management
        Route::get('/lecturers', [AdminController::class, 'lecturerIndex'])->name('admin.lecturers.index');
        Route::get('/lecturers/create', [AdminController::class, 'lecturerCreate'])->name('admin.lecturers.create');
        Route::post('/lecturers', [AdminController::class, 'lecturerStore'])->name('admin.lecturers.store');
        Route::get('/lecturers/{id}', [AdminController::class, 'lecturerShow'])->name('admin.lecturers.show');
        Route::get('/lecturers/{id}/edit', [AdminController::class, 'lecturerEdit'])->name('admin.lecturers.edit');
        Route::put('/lecturers/{id}', [AdminController::class, 'lecturerUpdate'])->name('admin.lecturers.update');
        Route::delete('/lecturers/{id}', [AdminController::class, 'lecturerDestroy'])->name('admin.lecturers.destroy');

        // Module Management
        Route::get('/modules', [AdminController::class, 'moduleIndex'])->name('admin.modules.index');
        Route::get('/modules/create', [AdminController::class, 'moduleCreate'])->name('admin.modules.create');
        Route::post('/modules', [AdminController::class, 'moduleStore'])->name('admin.modules.store');
        Route::get('/modules/{id}', [AdminController::class, 'moduleShow'])->name('admin.modules.show');
        Route::get('/modules/{id}/edit', [AdminController::class, 'moduleEdit'])->name('admin.modules.edit');
        Route::put('/modules/{id}', [AdminController::class, 'moduleUpdate'])->name('admin.modules.update');
        Route::delete('/modules/{id}', [AdminController::class, 'moduleDestroy'])->name('admin.modules.destroy');

        // Student Management
        Route::get('/students', [AdminController::class, 'studentIndex'])->name('admin.students.index');
        Route::get('/students/create', [AdminController::class, 'studentCreate'])->name('admin.students.create');
        Route::post('/students', [AdminController::class, 'studentStore'])->name('admin.students.store');
        Route::get('/students/{id}', [AdminController::class, 'studentShow'])->name('admin.students.show');
        Route::get('/students/{id}/edit', [AdminController::class, 'studentEdit'])->name('admin.students.edit');
        Route::put('/students/{id}', [AdminController::class, 'studentUpdate'])->name('admin.students.update');
        Route::delete('/students/{id}', [AdminController::class, 'studentDestroy'])->name('admin.students.destroy');
        Route::post('/admin/students/import', [AdminController::class, 'studentImport'])->name('admin.students.import');

        // PLO Management
        Route::get('/plos', [AdminController::class, 'ploIndex'])->name('admin.plos.index');
        Route::get('/plos/create', [AdminController::class, 'ploCreate'])->name('admin.plos.create');
        Route::post('/plos', [AdminController::class, 'ploStore'])->name('admin.plos.store');
        Route::get('/plos/{id}', [AdminController::class, 'ploShow'])->name('admin.plos.show');
        Route::get('/plos/{id}/edit', [AdminController::class, 'ploEdit'])->name('admin.plos.edit');
        Route::put('/plos/{id}', [AdminController::class, 'ploUpdate'])->name('admin.plos.update');
        Route::delete('/plos/{id}', [AdminController::class, 'ploDestroy'])->name('admin.plos.destroy');

        // Assessment Management
        Route::get('/assessments', [AdminController::class, 'assessmentIndex'])->name('admin.assessments.index');
        Route::get('/assessments/create', [AdminController::class, 'assessmentCreate'])->name('admin.assessments.create');
        Route::post('/assessments', [AdminController::class, 'assessmentStore'])->name('admin.assessments.store');
        Route::get('/assessments/{id}/edit', [AdminController::class, 'assessmentEdit'])->name('admin.assessments.edit');
        Route::put('/assessments/{id}', [AdminController::class, 'assessmentUpdate'])->name('admin.assessments.update');
        Route::delete('/assessments/{id}', [AdminController::class, 'assessmentDestroy'])->name('admin.assessments.destroy');

        // CLO Management
        Route::get('/clos', [AdminController::class, 'cloIndex'])->name('admin.clos.index');
        Route::get('/clos/create', [AdminController::class, 'cloCreate'])->name('admin.clos.create');
        Route::post('/clos', [AdminController::class, 'cloStore'])->name('admin.clos.store');
        Route::get('/clos/{id}/edit', [AdminController::class, 'cloEdit'])->name('admin.clos.edit');
        Route::put('/clos/{id}', [AdminController::class, 'cloUpdate'])->name('admin.clos.update');
        Route::delete('/clos/{id}', [AdminController::class, 'cloDestroy'])->name('admin.clos.destroy');

        // Semester Management
        Route::get('/semesters', [AdminController::class, 'semesterIndex'])->name('admin.semesters.index');
        Route::get('/semesters/create', [AdminController::class, 'semesterCreate'])->name('admin.semesters.create');
        Route::post('/semesters', [AdminController::class, 'semesterStore'])->name('admin.semesters.store');
        Route::get('/semesters/{id}/edit', [AdminController::class, 'semesterEdit'])->name('admin.semesters.edit');
        Route::put('/semesters/{id}', [AdminController::class, 'semesterUpdate'])->name('admin.semesters.update');
        Route::delete('/semesters/{id}', [AdminController::class, 'semesterDestroy'])->name('admin.semesters.destroy');

        // Programme Management
        Route::get('/programmes', [AdminController::class, 'programmeIndex'])->name('admin.programmes.index');
        Route::get('/programmes/create', [AdminController::class, 'programmeCreate'])->name('admin.programmes.create');
        Route::post('/programmes', [AdminController::class, 'programmeStore'])->name('admin.programmes.store');
        Route::get('/programmes/{id}/edit', [AdminController::class, 'programmeEdit'])->name('admin.programmes.edit');
        Route::put('/programmes/{id}', [AdminController::class, 'programmeUpdate'])->name('admin.programmes.update');
        Route::delete('/programmes/{id}', [AdminController::class, 'programmeDestroy'])->name('admin.programmes.destroy');

        // Additional Management Routes
        Route::get('/reports', [AdminController::class, 'reportsIndex'])->name('admin.reports.index');
        Route::get('/settings', [AdminController::class, 'settingsIndex'])->name('admin.settings.index');
        Route::post('/settings', [AdminController::class, 'settingsUpdate'])->name('admin.settings.update');

        // ✅ Achievement Analysis Routes (Admin only)
        Route::get('/achievement', [AchievementController::class, 'index'])->name('admin.achievement.index');
        Route::post('/achievement/filter', [AchievementController::class, 'filter'])->name('admin.achievement.filter');

        Route::get('/student', [AchievementController::class, 'studentIndex'])->name('achievement.student.index');
        Route::post('/student/result', [AchievementController::class, 'studentAchievement'])->name('achievement.student.result');
    });
});
//----------------------------------------END ROUTE FOR ADMIN-------------------------------------------------------------

//-----------------------------------ROUTE FOR LECTURER---------------------------------------------------------------------
Route::prefix('lecturer')->group(function () {
    Route::middleware(RedirectIfLecturer::class)->group(function () {
        Route::get('/login', [LecturerController::class, 'Index'])->name('lecturer_login_from');
        Route::get('/register', [LecturerController::class, 'LecturerRegister'])->name('lecturer.register');
    });

    Route::post('/login/owner', [LecturerController::class, 'LecturerLogin'])->name('lecturer.login');
    Route::post('/register/create', [LecturerController::class, 'LecturerRegisterCreate'])->name('lecturer.register.create');

    Route::middleware('auth:lecturer')->group(function () {
        Route::get('/dashboard', [LecturerController::class, 'LecturerDashboard'])->name('lecturer.dashboard');
        Route::get('/logout', [LecturerController::class, 'LecturerLogout'])->name('lecturer.logout');
    });
});
//-----------------------------------END ROUTE FOR LECTURER-----------------------------------------------------------------


//-------------------ROUTE FOR CLIENT DASHBOARD------------------------------------------------
Route::get('/Client', function () {
    return view('ClientDashboard');
});


Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

// Route::middleware('auth')->group(function () {
//     Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
//     Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
//     Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
// });

Route::middleware(['auth', 'isAdmin'])->group(function () {
    Route::get('/admin', function () {
        return view('AdminDashboard');
    })->name('AdminDashboard');
});

Route::post('NewClient', [UserController::class, 'NewClient']);
require __DIR__ . '/auth.php';
//-----------------------------------END ROUTE FOR CLIENT DASHBOARD-----------------------------------------------------------------

//-------------------ROUTE FOR MODULE CONTROLLER------------------------------------------------//

Route::middleware(['auth:lecturer'])->group(function () {
    Route::get('/modules', [ModuleController::class, 'index'])->name('modules.index');
    Route::get('/modules/create', [ModuleController::class, 'create'])->name('modules.create');
    Route::post('/modules', [ModuleController::class, 'store'])->name('modules.store');
	// Student Management
    Route::get('/students', [AdminController::class, 'studentLIndex'])->name('students.index');
	// Route::get('/students', [AdminController::class, 'studentIndex'])->name('admin.students.index');
});

//-------------------END ROUTE FOR MODULE CONTROLLER------------------------------------------------//

//-------------------ROUTE FOR ASSESSMENT CONTROLLER------------------------------------------------//

Route::middleware(['auth:lecturer'])->group(function () {
    Route::get('/modules/{module_id}/assessments/create', [AssessmentController::class, 'create'])
        ->name('assessments.create');

    Route::post('/modules/{module_id}/assessments', [AssessmentController::class, 'store'])
        ->name('assessments.store');

    Route::delete('/modules/{module}', [ModuleController::class, 'destroy'])->name('modules.destroy');
});

//-------------------END ROUTE FOR ASSESSMENT CONTROLLER------------------------------------------------//

//-------------------ROUTE FOR MAPPING CONTROLLER------------------------------------------------//

Route::middleware(['auth:lecturer'])->group(function () {
    // Use explicit parameter names
    Route::get('/modules/{module_id}/mapping/create', [MappingController::class, 'create'])
        ->name('mapping.create');

    Route::post('/modules/{module_id}/mapping', [MappingController::class, 'store'])
        ->name('mapping.store');
});

//-------------------END ROUTE FOR MAPPING CONTROLLER------------------------------------------------//

//------------------- ROUTE FOR MARKS CONTROLLER------------------------------------------------//

Route::middleware(['auth:lecturer'])->group(function () {
    Route::get('/modules/{module}/results', [MarksController::class, 'show'])->name('marks.show');
    Route::get('/modules/{module}/edit', [MarksController::class, 'edit'])->name('marks.edit');
    Route::put('/modules/{module}', [MarksController::class, 'update'])->name('marks.update');
    Route::delete('/modules/{module}/results', [MarksController::class, 'destroy'])->name('marks.destroy');
});

//------------------- END ROUTE FOR MARKS CONTROLLER------------------------------------------------//

//------------------- ROUTE FOR ANALYSIS CONTROLLER------------------------------------------------//
Route::middleware(['auth:lecturer'])->group(function () {
    Route::get('/modules/{module}/analysis', [AnalysisController::class, 'show'])
        ->name('analysis.show');
});
//------------------- END ROUTE FOR ANALYSIS CONTROLLER------------------------------------------------//

Route::middleware(['auth:lecturer'])->group(function () {
    Route::get('achievement', [\App\Http\Controllers\LectAchievementController::class, 'index'])->name('achievement.index');
    Route::post('achievement/filter', [\App\Http\Controllers\LectAchievementController::class, 'filter'])->name('achievement.filter');
    Route::get('achievement/export', [\App\Http\Controllers\LectAchievementController::class, 'export'])->name('achievement.export');
});

Route::middleware(['auth:lecturer'])->group(function () {
    // GET for showing the form
    Route::get('/marksheet/import', [MarksheetController::class, 'showImportForm'])->name('marksheet.import');

    // POST for processing the import
    Route::post('/marksheet/import', [MarksheetController::class, 'import'])->name('marksheet.import.post');

    // POST for confirmation
    Route::post('/marksheet/confirm', [MarksheetController::class, 'confirmImport'])->name('marksheet.confirm');
});

Route::get('/modules/{module_id}/export-analysis', [ExportController::class, 'export'])
    ->name('export.analysis')
    ->middleware('auth:lecturer');
