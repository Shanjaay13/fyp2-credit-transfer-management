<?php

namespace App\Http\Controllers;

use App\Models\AcademicRecord;
use App\Models\IntakeCohort;
use App\Models\Module;
use App\Models\Program;
use App\Models\StudyPlan;
use App\Models\StudentPlanChangeRequest;
use App\Models\User;
use App\Services\AcademicScope;
use App\Services\TransferReviewQueue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        } elseif ($user->isDeanPD()) {
            if ($user->isDean()) {
                return redirect()->route('dean.dashboard');
            }

            return redirect()->route('pd.dashboard');
        } elseif ($user->isLecturer()) {
            return redirect()->route('lecturer.dashboard');
        } elseif ($user->isStudent()) {
            return redirect()->route('student.dashboard');
        } elseif ($user->isAdministrationOfficer()) {
            return redirect()->route('officer.dashboard');
        } elseif ($user->isCreditTransferAdmin()) {
            return redirect()->route('admissions.dashboard');
        }

        Auth::logout();

        return redirect()->route('login')->withErrors(['email' => 'Unauthorized role access.']);
    }

    public function academic(Request $request, TransferReviewQueue $queue)
    {
        $user = $request->user();
        $isDean = $user->isDean();
        abort_unless($request->routeIs('dean.dashboard') ? $isDean : $user->isPD(), 403);

        $programmes = AcademicScope::programmes($user)->orderBy('name')->get(['code', 'name']);

        $reviewItems = $queue->planning($user)->whereNotNull('priority');
        $reviewCount = $reviewItems->count();
        $reviewItems = $reviewItems->take(5);
        $requests = StudentPlanChangeRequest::forReviewer($user)->where('status', 'pending');
        $requestCount = (clone $requests)->count();
        $reviewRequests = $requests->with(['student', 'module'])->latest('id')->limit(5)->get();

        return response()->view('roles.academic-dashboard', compact('user', 'isDean', 'programmes', 'reviewItems', 'reviewCount',
            'reviewRequests', 'requestCount') + ['dashboardTitle' => $isDean ? 'Dean dashboard' : 'Programme Director dashboard'])
            ->header('Cache-Control', 'private, no-store');
    }

    public function summary()
    {
        if (Auth::user()->isAdmin()) {
            return redirect()->route('admin.dashboard', ['view' => 'overview']);
        }
        $user = Auth::user();

        if ($user->isStudent()) {
            $student = $user;
            $academicRecords = AcademicRecord::where('student_id', $student->id)->with('module')->get();

            $passingRecords = $academicRecords->filter(function ($r) {
                return $r->is_latest_passing_attempt || $r->grade === 'EX';
            });

            $totalCreditsCompleted = $passingRecords->sum(function ($r) {
                return $r->module ? $r->module->credit_hours : 0;
            });

            $totalQualityPoints = 0;
            $totalGPAHours = 0;
            foreach ($academicRecords as $r) {
                if ($r->module && $r->grade !== 'EX') {
                    $totalQualityPoints += ($r->module->credit_hours ?? 3) * ($r->grade_points ?? 0.0);
                    $totalGPAHours += ($r->module->credit_hours ?? 3);
                }
            }
            $cgpa = $totalGPAHours > 0 ? round($totalQualityPoints / $totalGPAHours, 2) : 0.00;

            $currentSem = $student->current_semester ?? 1;
            $studyPlan = $student->studyPlan ?? StudyPlan::first();
            $currentModules = $studyPlan ? $studyPlan->modules()->with('classification')->where('semester_no', $currentSem)->get() : collect();

            return view('simple-summary', compact('user', 'student', 'totalCreditsCompleted', 'cgpa', 'currentModules', 'currentSem'));
        } elseif ($user->isLecturer()) {
            $studentCount = User::where('role_id', 4)->count();
            $studyPlanCount = StudyPlan::count();
            $recentPlans = StudyPlan::latest()->take(4)->get();

            return view('simple-summary', compact('user', 'studentCount', 'studyPlanCount', 'recentPlans'));
        } elseif ($user->isDeanPD()) {
            $studentCount = User::where('role_id', 4)->count();
            $studyPlanCount = StudyPlan::count();
            $programCount = Program::count();
            $cohortCount = IntakeCohort::count();

            return view('simple-summary', compact('user', 'studentCount', 'studyPlanCount', 'programCount', 'cohortCount'));
        } else {
            $studentCount = User::where('role_id', 4)->count();
            $staffCount = User::whereIn('role_id', [1, 2, 3])->count();
            $programCount = Program::count();
            $deletedCount = User::onlyTrashed()->count();

            return view('simple-summary', compact('user', 'studentCount', 'staffCount', 'programCount', 'deletedCount'));
        }
    }

    public function globalSearch(Request $request)
    {
        $query = trim($request->input('q', ''));
        if (strlen($query) < 1) {
            return response()->json(['results' => []]);
        }

        $user = Auth::user();
        $results = [];

        // 1. Search Student Users (Staff-Only to protect student privacy)
        if (! $user->isStudent()) {
            $students = User::where('role_id', 4)
                ->where(function ($q) use ($query) {
                    $q->whereLike('name', "%{$query}%")
                        ->orWhereLike('student_id', "%{$query}%")
                        ->orWhereLike('email', "%{$query}%")
                        ->orWhereLike('program_code', "%{$query}%");
                })
                ->limit(5)
                ->get();

            foreach ($students as $student) {
                if ($user->isDean()) {
                    $url = route('dean.student-transcript', $student->id);
                } elseif ($user->isPD()) {
                    $url = route('pd.student-profile', $student->id);
                } elseif ($user->isAdmin()) {
                    $url = route('admin.dashboard', ['view' => 'students', 'search' => $student->student_id]);
                } elseif ($user->isLecturer()) {
                    $url = route('lecturer.dashboard', ['view' => 'students', 'search' => $student->student_id]);
                } elseif ($user->isAdministrationOfficer()) {
                    $url = route('officer.dashboard', ['search' => $student->student_id]);
                } elseif ($user->isCreditTransferAdmin()) {
                    $url = route('admissions.dashboard', ['search' => $student->student_id]);
                } else {
                    $url = route('dashboard');
                }

                $results[] = [
                    'category' => 'Students',
                    'title' => $student->name,
                    'subtitle' => ($student->student_id ?? 'No ID').' • '.($student->program_code ?? 'General').' (Sem '.($student->current_semester ?? 1).')',
                    'icon' => 'school',
                    'url' => $url,
                ];
            }
        }

        // 2. Search Master Study Plans
        $studyPlans = StudyPlan::whereLike('track', "%{$query}%")
            ->orWhereLike('program_code', "%{$query}%")
            ->orWhereLike('year', "%{$query}%")
            ->limit(5)
            ->get();

        foreach ($studyPlans as $plan) {
            if ($user->isPD()) {
                $url = route('pd.manage-plan', $plan->id);
            } elseif ($user->isDean()) {
                $url = route('dean.dashboard');
            } elseif ($user->isAdmin()) {
                $url = route('admin.dashboard', ['view' => 'database']);
            } elseif ($user->isLecturer()) {
                $url = route('lecturer.dashboard', ['view' => 'plans']);
            } elseif ($user->isAdministrationOfficer()) {
                $url = route('officer.dashboard');
            } elseif ($user->isCreditTransferAdmin()) {
                $url = route('admissions.dashboard');
            } elseif ($user->isStudent()) {
                $url = route('student.dashboard');
            } else {
                $url = route('dashboard');
            }

            $results[] = [
                'category' => 'Master Study Plans',
                'title' => "{$plan->program_code} - {$plan->track} ({$plan->year})",
                'subtitle' => 'Curriculum Progression Track',
                'icon' => 'table_chart',
                'url' => $url,
            ];
        }

        // 3. Search Curriculum Modules
        $modules = Module::with('classification')->whereLike('module_code', "%{$query}%")
            ->orWhereLike('module_name', "%{$query}%")
            ->limit(5)
            ->get();

        foreach ($modules as $module) {
            if ($user->isPD()) {
                $url = route('pd.dashboard', ['view' => 'plans']);
            } elseif ($user->isDean()) {
                $url = route('dean.dashboard');
            } elseif ($user->isAdmin()) {
                $url = route('admin.dashboard', ['view' => 'database']);
            } elseif ($user->isLecturer()) {
                $url = route('lecturer.dashboard', ['view' => 'plans']);
            } elseif ($user->isAdministrationOfficer()) {
                $url = route('officer.dashboard');
            } elseif ($user->isCreditTransferAdmin()) {
                $url = route('admissions.dashboard');
            } elseif ($user->isStudent()) {
                $url = route('student.dashboard');
            } else {
                $url = route('dashboard');
            }

            $results[] = [
                'category' => 'Curriculum Modules',
                'title' => $module->module_code.' - '.$module->module_name,
                'subtitle' => $module->credit_hours.' Credit Hours • '.($module->classification->name ?? 'Core'),
                'icon' => 'menu_book',
                'url' => $url,
            ];
        }

        return response()->json(['results' => $results]);
    }
}
