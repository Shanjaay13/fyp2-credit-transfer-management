@extends('layouts.app')

@section('title', 'Student Profile & Plan Overrides - ' . $student->name)

@section('breadcrumbs')
    <li>
        <a href="{{ route('pd.dashboard', ['view' => 'students']) }}">Student Directory</a>
        <span class="breadcrumb-separator" aria-hidden="true">/</span>
    </li>
    <li aria-current="page">{{ $student->name }} ({{ $student->student_id }})</li>
@endsection

@section('content')

<style>
/* FOCUSED DOSSIER STAGE: Rounded Frosted Scrim & Blurry Backtext Stage */
.student-profile-stage-wrapper {
    position: relative;
    min-height: calc(100vh - 120px);
    margin: 0.25rem 0 2.5rem 0;
    padding: 1.5rem 1.25rem 4rem 1.25rem;
    background: #f1f5f9;
    border-radius: 24px;
    overflow: hidden;
    border: 1px solid rgba(203, 213, 225, 0.85);
    box-shadow: 0 20px 50px -15px rgba(15, 23, 42, 0.18);
}

/* Background Underlay containing authentic blurred directory text and table */
.student-profile-backtext-underlay {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    z-index: 1;
    overflow: hidden;
    filter: blur(3.5px);
    -webkit-filter: blur(3.5px);
    opacity: 0.85;
    pointer-events: none;
    user-select: none;
    background: #f8fafc;
    border-radius: 24px;
    transform: scale(1.01);
}

/* Neutral Dim Scrim - Soft Dark Backdrop Tint with Rounded Edges, NO BLUE */
.student-profile-dim-scrim {
    position: absolute;
    inset: 0;
    z-index: 2;
    background: rgba(15, 23, 42, 0.42);
    backdrop-filter: blur(3px);
    -webkit-backdrop-filter: blur(3px);
    border-radius: 24px;
    cursor: pointer;
}

/* Sticky Action Nav (Constrained to 1060px) */
.student-profile-floating-nav {
    position: sticky;
    top: 1rem;
    z-index: 10;
    max-width: 1060px;
    width: 100%;
    margin: 0 auto 1rem auto;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 0.65rem;
    padding: 0.6rem 1rem;
    background: rgba(15, 23, 42, 0.94);
    backdrop-filter: blur(14px);
    -webkit-backdrop-filter: blur(14px);
    border: 1px solid rgba(255, 255, 255, 0.15);
    border-radius: 12px;
    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.4);
}

/* Centered Highlighted Card */
.student-profile-center-card {
    position: relative;
    z-index: 5;
    max-width: 1060px;
    width: 100%;
    margin: 0 auto;
    background: #ffffff;
    border-radius: 16px;
    border: 1px solid rgba(226, 232, 240, 0.95);
    box-shadow: 
        0 25px 60px -15px rgba(0, 0, 0, 0.5),
        0 0 0 1px rgba(0, 0, 0, 0.08);
    padding: 1.6rem 1.85rem;
    overflow: hidden;
    animation: fadeInScale 0.18s cubic-bezier(0.16, 1, 0.3, 1);
}

@keyframes fadeInScale {
    from {
        opacity: 0;
        transform: translateY(10px) scale(0.99);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

.student-profile-center-card .page-header-bar {
    border-bottom: 1px solid #e2e8f0;
    padding-bottom: 1rem;
    margin-bottom: 1.25rem;
    background: transparent;
}

/* Two-Tab Navigation Bar */
.profile-view-tab-nav {
    display: flex;
    gap: 0.5rem;
    border-bottom: 2px solid #e2e8f0;
    margin-bottom: 1.5rem;
    padding-bottom: 0;
}

.profile-nav-tab-btn {
    padding: 0.75rem 1.25rem;
    font-size: 0.85rem;
    font-weight: 700;
    border: none;
    background: transparent;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    border-bottom: 3px solid transparent;
    color: #64748b;
    margin-bottom: -2px;
    transition: all 0.15s ease;
    border-radius: 6px 6px 0 0;
}

.profile-nav-tab-btn:hover {
    color: #1e3a8a;
    background: #f8fafc;
}

.profile-nav-tab-btn.active {
    border-bottom-color: #1e3a8a;
    color: #1e3a8a;
    background: #f0f7ff;
}

/* View switcher pills */
.plan-view-switch-btn {
    padding: 5px 12px;
    font-size: 0.75rem;
    font-weight: 700;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    transition: all 0.15s ease;
}

.plan-view-switch-btn.active {
    background: #ffffff;
    color: #0f172a;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.12);
}

.plan-view-switch-btn:not(.active) {
    background: transparent;
    color: #64748b;
}

.plan-view-switch-btn:not(.active):hover {
    color: #0f172a;
}

/* Matrix Layout Styles */
.matrix-legend-bar {
    display: flex;
    align-items: center;
    gap: 1rem;
    flex-wrap: wrap;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 0.6rem 0.85rem;
    margin-bottom: 1rem;
    font-size: 0.75rem;
}

.matrix-legend-bar .legend-label {
    display: flex;
    align-items: center;
    gap: 0.35rem;
    font-weight: 700;
    color: #475569;
}

.matrix-legend-bar .legend-items {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.legend-pill {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 2px 8px;
    border-radius: 999px;
    font-size: 0.7rem;
    font-weight: 600;
    border: 1px solid #cbd5e1;
    background: #ffffff;
}

.legend-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
}

.dot-compulsory { background: #3b82f6; }
.dot-core { background: #10b981; }
.dot-discipline { background: #8b5cf6; }
.dot-elective { background: #f59e0b; }
.dot-industry { background: #64748b; }

.year-section-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    margin-bottom: 1.25rem;
    overflow: hidden;
}

.year-header-banner {
    padding: 0.75rem 1rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    background: #f1f5f9;
    border-bottom: 1px solid #e2e8f0;
}

.year-header-title-group {
    display: flex;
    align-items: center;
    gap: 0.6rem;
}

.year-main-title {
    font-weight: 800;
    font-size: 0.875rem;
    color: #0f172a;
}

.year-sub-title {
    font-size: 0.725rem;
    color: #64748b;
}

.year-credits-pill {
    font-size: 0.725rem;
    font-weight: 700;
    padding: 2px 8px;
    border-radius: 999px;
    background: #e2e8f0;
    color: #334155;
}

.matrix-sem-columns-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 0.75rem;
    padding: 0.85rem;
}

.matrix-sem-column {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 0.75rem;
    display: flex;
    flex-direction: column;
}

.matrix-sem-header {
    border-bottom: 1px solid #e2e8f0;
    padding-bottom: 0.5rem;
    margin-bottom: 0.5rem;
}

.matrix-sem-title {
    font-weight: 800;
    font-size: 0.8rem;
    color: #1e293b;
}

.matrix-sem-label {
    font-size: 0.7rem;
    color: #64748b;
}

.matrix-modules-container {
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
    margin-bottom: 0.5rem;
}

.module-matrix-card {
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    padding: 0.5rem 0.65rem;
    font-size: 0.75rem;
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 0.4rem;
}

.mod-code-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 2px;
}

.mod-code {
    font-weight: 800;
    color: #0f172a;
    font-family: monospace;
}

.mod-credit-badge {
    font-size: 0.65rem;
    font-weight: 700;
    color: #64748b;
}

.mod-name {
    font-weight: 600;
    color: #334155;
    line-height: 1.25;
    margin-bottom: 4px;
}

.mod-badges-row {
    display: flex;
    flex-wrap: wrap;
    gap: 3px;
    align-items: center;
}

.matrix-quick-add-btn {
    width: 100%;
    padding: 0.4rem;
    border: 1px dashed #cbd5e1;
    border-radius: 6px;
    background: #ffffff;
    color: #2563eb;
    font-size: 0.725rem;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 4px;
    cursor: pointer;
    margin-top: auto;
}

.matrix-sem-subtotal {
    margin-top: 0.5rem;
    padding-top: 0.4rem;
    border-top: 1px solid #e2e8f0;
    display: flex;
    justify-content: space-between;
    font-size: 0.725rem;
    color: #475569;
}

@media (max-width: 800px) {
    .student-profile-stage-wrapper {
        margin: -1rem -1rem;
        padding: 0.75rem 0.5rem;
    }
    .student-profile-floating-nav {
        max-width: 100%;
    }
    .student-profile-center-card {
        max-width: 100%;
        padding: 1.25rem 1rem;
        border-radius: 12px;
    }
    .matrix-sem-columns-grid {
        grid-template-columns: 1fr;
    }
}
</style>

@php
    $bgDirectoryStudents = \App\Models\User::where('role_id', 4)->with('studyPlan')->take(16)->get();

    $category = $student->student_type ?? 'Standard';
    if ($category === 'Normal' && $student->credit_transfer_file) {
        $category = 'Credit Transfer';
    }
    $docketNo = '#DOC-' . $student->student_id . '-' . date('y');
    $barcodeHash = 'SEC-PD-' . date('Y') . '-' . $student->student_id . '-V' . (abs(crc32($student->student_id)) % 90000 + 10000);
    $exemptions = $records->filter(function($r) { return $r->grade === 'EX'; });

    $intakeSemester = $student->intake_semester ?? 'Not assigned';
    $semLabels = \App\Http\Controllers\ProgramDirectorController::calculateSemesterLabels($intakeSemester);

    $semModules = [];
    for ($s = 1; $s <= 9; $s++) {
        $semModules[$s] = $activePlanModules->filter(fn($m) => ($m['semester_no'] ?? 1) == $s)->values();
    }

    $semCredits = [];
    for ($s = 1; $s <= 9; $s++) {
        $semCredits[$s] = $semModules[$s]->sum(fn($m) => $m['module']->credit_hours ?? 0);
    }

    $y1Total = $semCredits[1] + $semCredits[2] + $semCredits[3];
    $y2Total = $semCredits[4] + $semCredits[5] + $semCredits[6];
    $y3Total = $semCredits[7] + $semCredits[8] + $semCredits[9];

    $totalEnrolledCredits = $activePlanModules->sum(fn($m) => $m['module']->credit_hours ?? 0);
    $exemptionCredits = $activePlanModules->filter(fn($m) => str_contains($m['source'], 'Credit'))->sum(fn($m) => $m['module']->credit_hours ?? 0);

    if (!isset($cgpa)) {
        $totalGPEarned = 0;
        $totalGPAHours = 0;
        foreach ($records as $rec) {
            if ($rec->module && $rec->grade && $rec->grade !== 'EX') {
                $totalGPEarned += $rec->grade_points * $rec->module->credit_hours;
                $totalGPAHours += $rec->module->credit_hours;
            }
        }
        $cgpa = $totalGPAHours > 0 ? round($totalGPEarned / $totalGPAHours, 2) : 0.00;
    }

    if (!isset($currentGpa)) {
        $latestSem = $records->pluck('completion_semester')->filter(fn($s) => $s && $s !== 'Credit Transfer')->last();
        $currentGpa = 0.00;
        $latestSemCredits = 0;
        if ($latestSem) {
            $semRecords = $records->where('completion_semester', $latestSem)->where('grade', '!=', 'EX');
            $semGp = $semRecords->sum(fn($r) => $r->grade_points * ($r->module->credit_hours ?? 0));
            $latestSemCredits = $semRecords->sum(fn($r) => $r->module->credit_hours ?? 0);
            $currentGpa = $latestSemCredits > 0 ? round($semGp / $latestSemCredits, 2) : 0.00;
        }
    }

    if (!isset($pendingRetakes)) {
        $passedModuleIdsAll = $records->filter(function($r) {
            return $r->is_latest_passing_attempt || $r->grade === 'EX' || in_array(strtoupper($r->grade ?? ''), ['A+','A','A-','B+','B','B-','C+','C','P','EX']);
        })->pluck('module_id')->unique()->toArray();

        $pendingRetakes = $records->filter(function($r) use ($passedModuleIdsAll) {
            return (strtoupper($r->grade ?? '') === 'F' || $r->grade_points == 0) && !in_array($r->module_id, $passedModuleIdsAll);
        })->unique('module_id')->values();
    }

    if (!isset($totalCreditsCompleted)) {
        $totalCreditsCompleted = $records->filter(fn($r) => $r->is_latest_passing_attempt || $r->grade === 'EX')->sum(fn($r) => $r->module ? $r->module->credit_hours : 0);
    }
@endphp

<div class="student-profile-stage-wrapper" id="profile-stage-wrapper">
    <!-- BLURRED BACKTEXT UNDERLAY -->
    <div class="student-profile-backtext-underlay" aria-hidden="true">
        <div style="max-width: 1240px; margin: 0 auto; padding: 2rem 1.5rem;">
            <div style="margin-bottom: 1.5rem;">
                <div style="font-size: 1.4rem; font-weight: 800; color: #1e293b; margin-bottom: 0.25rem;">Program Director Workspace</div>
                <div style="font-size: 0.85rem; color: #64748b;">Official Academic Directory, Cohort Plan Overrides & Special Status Tracking</div>
            </div>
            <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; overflow-x: auto;">
                <table style="width: 100%; min-width: 600px; border-collapse: collapse; font-size: 13px;">
                    <thead>
                        <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; text-align: left; color: #64748b; font-size: 11.5px; text-transform: uppercase;">
                            <th style="padding: 10px 16px; white-space: nowrap !important;">Student</th>
                            <th style="padding: 10px 16px; white-space: nowrap !important;">Programme</th>
                            <th style="padding: 10px 16px; white-space: nowrap !important;">Intake</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($bgDirectoryStudents as $bgStu)
                            <tr style="border-bottom: 1px solid #f1f5f9;">
                                <td style="padding: 12px 16px; white-space: nowrap;">{{ $bgStu->name }} ({{ $bgStu->student_id }})</td>
                                <td style="padding: 12px 16px; white-space: nowrap;">{{ $bgStu->program_code ?? 'Not assigned' }}</td>
                                <td style="padding: 12px 16px; white-space: nowrap;">{{ $bgStu->intake_semester ?? 'Not assigned' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Neutral dimming scrim -->
    <div class="student-profile-dim-scrim" id="profile-dim-scrim" title="Click outside to return to Student Directory"></div>

    <!-- Floating Navigation Bar -->
    <div class="student-profile-floating-nav">
        <div style="display: flex; align-items: center; gap: 0.65rem;">
            <a href="{{ route('pd.dashboard', ['view' => 'students']) }}" style="display: inline-flex; align-items: center; gap: 5px; padding: 5px 12px; border-radius: 7px; font-size: 12px; font-weight: 600; color: #ffffff; background: rgba(255,255,255,0.12); border: 1px solid rgba(255,255,255,0.2); text-decoration: none; transition: all 0.15s ease;">
                <span class="material-symbols-outlined" style="font-size: 15px;">arrow_back</span>
                <span>Directory</span>
            </a>
            <span style="font-size: 12px; color: #94a3b8; display: inline-block;">
                <strong style="color: #ffffff;">{{ $student->name }}</strong> ({{ $student->student_id }})
            </span>
        </div>

        <div style="display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap;">
            <a href="{{ route('pd.graduation-dossier', $student->id) }}" target="_blank" style="display: inline-flex; align-items: center; gap: 5px; padding: 5px 10px; border-radius: 7px; font-size: 11.5px; font-weight: 600; color: #ffffff; background: #059669; border: 1px solid #059669; text-decoration: none;" title="View Official MQA Degree Audit & Graduation Clearance Dossier">
                <span class="material-symbols-outlined" style="font-size: 14px;">verified</span>
                <span>Dossier</span>
            </a>
            <a href="{{ route('pd.print-student-proposal', $student->id) }}" target="_blank" style="display: inline-flex; align-items: center; gap: 5px; padding: 5px 10px; border-radius: 7px; font-size: 11.5px; font-weight: 600; color: #e2e8f0; background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.18); text-decoration: none;">
                <span class="material-symbols-outlined" style="font-size: 14px;">print</span>
                <span>Print</span>
            </a>
            <a href="{{ route('pd.export-student-proposal', ['id' => $student->id, 'format' => 'xlsx']) }}" style="display: inline-flex; align-items: center; gap: 5px; padding: 5px 10px; border-radius: 7px; font-size: 11.5px; font-weight: 600; color: #e2e8f0; background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.18); text-decoration: none;">
                <span class="material-symbols-outlined" style="font-size: 14px;">download</span>
                <span>CSV</span>
            </a>
            <a href="{{ route('pd.dashboard', ['view' => 'students']) }}" style="display: inline-flex; align-items: center; justify-content: center; width: 26px; height: 26px; border-radius: 6px; color: #cbd5e1; background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.15); text-decoration: none; margin-left: 0.25rem;" title="Close (Esc)">
                <span class="material-symbols-outlined" style="font-size: 15px;">close</span>
            </a>
        </div>
    </div>

    <!-- Student Detail Center Card -->
    <div class="student-profile-center-card">

        <!-- PAGE HEADER BAR -->
        <div class="page-header-bar" style="flex-wrap: wrap;">
            <div class="page-header-content">
                <div style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap; margin-bottom: 0.35rem;">
                    <h1 style="font-size: 1.45rem; font-weight: 900; color: #0f172a; margin: 0;">{{ $student->name }}</h1>
                    @if($student->credit_transfer_status === 'approved')
                        <span class="badge badge-success" style="font-size: 0.725rem; padding: 3px 8px;">
                            <span class="material-symbols-outlined" style="font-size: 13px;">check_circle</span>
                            <span>CT Approved</span>
                        </span>
                    @elseif($student->credit_transfer_status === 'rejected')
                        <span class="badge badge-danger" style="font-size: 0.725rem; padding: 3px 8px;">
                            <span class="material-symbols-outlined" style="font-size: 13px;">cancel</span>
                            <span>CT Rejected</span>
                        </span>
                    @elseif($student->credit_transfer_status === 'pending')
                        <span class="badge badge-warning" style="font-size: 0.725rem; padding: 3px 8px;">
                            <span class="material-symbols-outlined" style="font-size: 13px;">hourglass_top</span>
                            <span>PENDING PD APPROVAL</span>
                        </span>
                    @endif
                </div>
                <p class="page-subtitle" style="font-size: 0.825rem; color: #64748b; margin: 0;">
                    ID: <strong style="color: #0f172a; font-family: monospace;">{{ $student->student_id }}</strong> &bull; 
                    Program: <strong>{{ $student->program_code }}</strong> &bull; 
                    Cohort: <strong>{{ $student->intake_semester }} ({{ $student->intake_type ?? 'Intake A' }})</strong> &bull;
                    Category: <span class="badge badge-secondary" style="font-size: 0.7rem; padding: 1px 6px;">{{ $category }}</span>
                </p>
            </div>

            <div class="page-header-actions" style="flex-wrap: wrap; display: flex; align-items: center; gap: 0.5rem;">
                @if($student->credit_transfer_file)
                    <a href="{{ asset('storage/' . $student->credit_transfer_file) }}" target="_blank" class="btn btn-secondary" style="font-size: 0.75rem; display: inline-flex; align-items: center; gap: 5px; padding: 0.35rem 0.75rem;">
                        <span class="material-symbols-outlined" style="font-size: 15px;">attachment</span>
                        <span>Attached Evidence</span>
                    </a>
                @endif
                <span class="badge" style="background: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe; font-weight: 700; padding: 5px 10px; border-radius: 6px; font-size: 11px;">
                    MQA Level 6 Portfolio
                </span>
            </div>
        </div>

        <!-- TWO DISTINCT VIEWS TAB NAVIGATION -->
        <div class="profile-view-tab-nav" role="tablist">
            <button type="button" id="tab-btn-plan" onclick="switchProfileTab('plan')" class="profile-nav-tab-btn active" role="tab" aria-selected="true" aria-controls="profile-tab-content-plan">
                <span class="material-symbols-outlined" style="font-size: 19px;">menu_book</span>
                <span>Study Plan</span>
                <span class="badge badge-secondary" style="font-size: 0.7rem; padding: 2px 7px;">{{ $activePlanModules->count() }} Modules</span>
            </button>
            <button type="button" id="tab-btn-results" onclick="switchProfileTab('results')" class="profile-nav-tab-btn" role="tab" aria-selected="false" aria-controls="profile-tab-content-results">
                <span class="material-symbols-outlined" style="font-size: 19px;">analytics</span>
                <span>Study Progress / Competence (Results)</span>
                <span class="badge badge-success" style="font-size: 0.7rem; padding: 2px 7px;">CGPA {{ number_format($cgpa, 2) }}</span>
            </button>
        </div>

        <!-- ======================================================== -->
        <!-- TAB 1: STUDY PLAN (Modules Taken vs Still Needs to Take) -->
        <!-- ======================================================== -->
        <div id="profile-tab-content-plan" style="display: block;">

            <!-- Header Controls Strip -->
            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 1.25rem; padding: 0.65rem 0.85rem; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px;">
                <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                    <span style="font-size: 0.725rem; font-weight: 800; text-transform: uppercase; color: #475569; letter-spacing: 0.05em;">Layout Format:</span>
                    <div style="display: inline-flex; background: #e2e8f0; padding: 3px; border-radius: 8px; gap: 2px;">
                        <button type="button" id="btn-view-list" onclick="setPlanDisplayMode('list')" class="plan-view-switch-btn active" title="View as organized list/table by semester">
                            <span class="material-symbols-outlined" style="font-size: 14px; vertical-align: middle;">format_list_bulleted</span>
                            <span>Organized List / Table</span>
                        </button>
                        <button type="button" id="btn-view-matrix" onclick="setPlanDisplayMode('matrix')" class="plan-view-switch-btn" title="View as official 3x3 matrix layout">
                            <span class="material-symbols-outlined" style="font-size: 14px; vertical-align: middle;">grid_view</span>
                            <span>3x3 Matrix View</span>
                        </button>
                    </div>
                </div>

                <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                    <span class="badge badge-secondary" style="font-size: 0.725rem;">{{ $activePlanModules->count() }} Modules Linked</span>
                    <span class="badge badge-success" style="font-size: 0.725rem;">{{ $totalEnrolledCredits }} Total Credits</span>
                    <button type="button" onclick="toggleStudyPlanEditor()" class="btn btn-secondary" id="btn-toggle-study-plan-editor" style="display: inline-flex; align-items: center; gap: 0.35rem; font-size: 0.75rem; padding: 0.35rem 0.75rem; font-weight: 700; border: 1px solid #cbd5e1; background: #ffffff; cursor: pointer; border-radius: 6px;">
                        <span class="material-symbols-outlined" style="font-size: 15px; color: #2563eb;" id="btn-editor-icon">edit_calendar</span>
                        <span id="btn-editor-text">Edit Study Plan Layout</span>
                    </button>
                </div>
            </div>

            <!-- VIEW 1A: ORGANIZED LIST / TABLE FORMAT (Intake Planning Style) -->
            <div id="study-plan-list-view" style="display: block;">
                <div style="font-size: 0.8rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: #0f172a; display: flex; align-items: center; gap: 0.4rem; margin-bottom: 0.35rem;">
                    <span class="material-symbols-outlined" style="font-size: 18px; color: #1e3a8a;">menu_book</span>
                    <span>Active Individualized Study Plan</span>
                </div>
                <div style="font-size: 0.75rem; color: #64748b; margin-bottom: 1.25rem;">
                    Chronological curriculum progression showing completed subjects, exemptions, and upcoming courses required for degree completion.
                </div>

                @php
                    $completedCount = 0;
                    $exemptedCount = 0;
                    $remainingCount = 0;
                    foreach($activePlanModules as $item) {
                        $mod = $item['module'];
                        $rec = $records->where('module_id', $mod->id)->last();
                        if ($rec && $rec->grade === 'EX') {
                            $exemptedCount++;
                        } elseif ($rec && in_array(strtoupper($rec->grade ?? ''), ['A+','A','A-','B+','B','B-','C+','C','P'])) {
                            $completedCount++;
                        } else {
                            $remainingCount++;
                        }
                    }
                @endphp

                <!-- Progress Summary Banner -->
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 0.75rem; margin-bottom: 1.5rem;">
                    <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 0.65rem 0.85rem;">
                        <div style="font-size: 0.675rem; font-weight: 800; color: #166534; text-transform: uppercase;">Taken & Passed</div>
                        <div style="font-size: 1.25rem; font-weight: 900; color: #15803d;">{{ $completedCount }} <span style="font-size: 0.75rem; font-weight: 600; color: #166534;">Modules</span></div>
                    </div>
                    <div style="background: #fffbeb; border: 1px solid #fde68a; border-radius: 8px; padding: 0.65rem 0.85rem;">
                        <div style="font-size: 0.675rem; font-weight: 800; color: #92400e; text-transform: uppercase;">Credit Exemptions (EX)</div>
                        <div style="font-size: 1.25rem; font-weight: 900; color: #b45309;">{{ $exemptedCount }} <span style="font-size: 0.75rem; font-weight: 600; color: #92400e;">Modules ({{ $exemptionCredits }} Cr)</span></div>
                    </div>
                    <div style="background: #f1f5f9; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0.65rem 0.85rem;">
                        <div style="font-size: 0.675rem; font-weight: 800; color: #475569; text-transform: uppercase;">Still Needs to Take</div>
                        <div style="font-size: 1.25rem; font-weight: 900; color: #334155;">{{ $remainingCount }} <span style="font-size: 0.75rem; font-weight: 600; color: #475569;">Modules</span></div>
                    </div>
                </div>

                <!-- Semester by Semester Organized List -->
                @for($s = 1; $s <= 9; $s++)
                    @php
                        $modsInSem = $semModules[$s] ?? collect();
                        $cTotalSem = $semCredits[$s] ?? 0;
                        $yearNum = (int)ceil($s / 3);
                        $semInYear = (($s - 1) % 3) + 1;
                        $semLabel = $semLabels[$s] ?? "Semester {$s}";
                    @endphp

                    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; margin-bottom: 1.25rem; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
                        <!-- Semester Header Strip -->
                        <div style="padding: 0.65rem 1rem; background: #f8fafc; border-bottom: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem;">
                            <div style="display: flex; align-items: center; gap: 0.5rem;">
                                <span class="badge" style="background: #1e3a8a; color: #ffffff; font-weight: 800; font-size: 0.7rem; padding: 2px 7px;">
                                    Year {{ $yearNum }} &bull; Sem {{ $semInYear }}
                                </span>
                                <span style="font-weight: 800; font-size: 0.85rem; color: #0f172a;">{{ $semLabel }}</span>
                                <span style="font-size: 0.725rem; color: #64748b;">(Sequence #{{ $s }})</span>
                            </div>
                            <div style="display: flex; align-items: center; gap: 0.5rem;">
                                <span style="font-size: 0.75rem; font-weight: 700; color: #334155; background: #e2e8f0; padding: 2px 8px; border-radius: 6px;">
                                    {{ $cTotalSem }} Credit Hours
                                </span>
                                <button type="button" onclick="quickSelectSemester({{ $s }})" style="font-size: 0.7rem; font-weight: 700; color: #2563eb; background: #eff6ff; border: 1px solid #bfdbfe; padding: 2px 7px; border-radius: 5px; cursor: pointer; display: inline-flex; align-items: center; gap: 3px;">
                                    <span class="material-symbols-outlined" style="font-size: 13px;">add</span>
                                    <span>Add Module</span>
                                </button>
                            </div>
                        </div>

                        <!-- Semester Table -->
                        @if($modsInSem->isNotEmpty())
                            <div class="table-responsive" style="margin: 0;">
                                <table style="width: 100%; border-collapse: collapse; font-size: 0.8rem;">
                                    <thead>
                                        <tr style="background: #ffffff; border-bottom: 1px solid #f1f5f9; color: #64748b; font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.05em; text-align: left;">
                                            <th style="padding: 0.5rem 0.85rem; width: 105px;">Code</th>
                                            <th style="padding: 0.5rem 0.85rem;">Module Name</th>
                                            <th style="padding: 0.5rem 0.85rem; text-align: center; width: 65px;">Cr</th>
                                            <th style="padding: 0.5rem 0.85rem; width: 130px;">Prerequisite</th>
                                            <th style="padding: 0.5rem 0.85rem; text-align: right; min-width: 210px; white-space: nowrap;">Progression Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($modsInSem as $item)
                                            @php
                                                $mod = $item['module'];
                                                $rec = $records->where('module_id', $mod->id)->last();
                                                $isPassed = $rec && in_array(strtoupper($rec->grade ?? ''), ['A+','A','A-','B+','B','B-','C+','C','P']);
                                                $isExempt = ($rec && $rec->grade === 'EX') || str_contains($item['source'] ?? '', 'Credit');
                                                $isFailed = $rec && strtoupper($rec->grade ?? '') === 'F';
                                            @endphp
                                            <tr style="border-bottom: 1px solid #f1f5f9;">
                                                <td style="padding: 0.55rem 0.85rem; font-weight: 800; font-family: monospace; color: #1e3a8a;">
                                                    {{ $mod->module_code }}
                                                </td>
                                                <td style="padding: 0.55rem 0.85rem;">
                                                    <div style="font-weight: 700; color: #1e293b; line-height: 1.3;">
                                                        {{ $mod->module_name }}
                                                    </div>
                                                    <div style="font-size: 0.675rem; color: #64748b; display: flex; align-items: center; gap: 0.35rem; margin-top: 2px;">
                                                        <span class="badge" style="background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; font-size: 0.65rem; padding: 1px 5px;">
                                                            {{ $mod->classification ? $mod->classification->name : 'Core' }}
                                                        </span>
                                                        @if(str_contains($item['source'], 'Credit'))
                                                            <span style="color: #b45309; font-weight: 600;">&bull; Transferred from {{ $item['transfer_institution'] ?? 'External' }}</span>
                                                        @endif
                                                    </div>
                                                </td>
                                                <td style="padding: 0.55rem 0.85rem; text-align: center; font-weight: 700; color: #334155;">
                                                    {{ $mod->credit_hours }}
                                                </td>
                                                <td style="padding: 0.55rem 0.85rem; font-size: 0.725rem;">
                                                    @if(!$item['prereq_met'])
                                                        <span style="display: inline-flex; align-items: center; gap: 2px; color: #dc2626; font-weight: 700;" title="Prerequisite not met: {{ $item['prereq_name'] }}">
                                                            <span class="material-symbols-outlined" style="font-size: 13px;">warning</span>
                                                            <span>Pre Unmet</span>
                                                        </span>
                                                    @elseif($mod->prerequisite)
                                                        <span style="color: #475569; font-weight: 600;">{{ $mod->prerequisite->module_code }}</span>
                                                    @else
                                                        <span style="color: #94a3b8; font-style: italic;">None</span>
                                                    @endif
                                                </td>
                                                <td style="padding: 0.55rem 0.85rem; text-align: right;">
                                                    @if($isPassed)
                                                        <span class="badge badge-success" style="font-size: 0.7rem; padding: 2px 7px; display: inline-flex; align-items: center; gap: 3px;">
                                                            <span class="material-symbols-outlined" style="font-size: 13px;">check_circle</span>
                                                            <span>Taken & Passed (Grade {{ $rec->grade }})</span>
                                                        </span>
                                                    @elseif($isExempt)
                                                        <span class="badge badge-warning" style="font-size: 0.7rem; padding: 2px 7px; display: inline-flex; align-items: center; gap: 3px;">
                                                            <span class="material-symbols-outlined" style="font-size: 13px;">verified</span>
                                                            <span>Credit Transferred (EX)</span>
                                                        </span>
                                                    @elseif($isFailed)
                                                        <span class="badge badge-danger" style="font-size: 0.7rem; padding: 2px 7px; display: inline-flex; align-items: center; gap: 3px;">
                                                            <span class="material-symbols-outlined" style="font-size: 13px;">sync_problem</span>
                                                            <span>Failed (Retake Required)</span>
                                                        </span>
                                                    @elseif($latestSem && $latestSem === $semLabel)
                                                        <span class="badge badge-info" style="font-size: 0.7rem; padding: 2px 7px; display: inline-flex; align-items: center; gap: 3px;">
                                                            <span class="material-symbols-outlined" style="font-size: 13px;">pending</span>
                                                            <span>In Progress</span>
                                                        </span>
                                                    @else
                                                        <span class="badge badge-secondary" style="font-size: 0.7rem; padding: 2px 7px; display: inline-flex; align-items: center; gap: 3px; background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1;">
                                                            <span class="material-symbols-outlined" style="font-size: 13px;">schedule</span>
                                                            <span>Still Needs to Take</span>
                                                        </span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div style="padding: 1.25rem; text-align: center; color: #94a3b8; font-size: 0.75rem;">
                                <span class="material-symbols-outlined" style="font-size: 20px; display: block; margin-bottom: 2px;">inbox</span>
                                <span>No modules enrolled in this semester</span>
                            </div>
                        @endif
                    </div>
                @endfor
            </div>

            <!-- VIEW 1B: 3X3 MATRIX VIEW (Official Layout Matching Reference) -->
            <div id="simplified-study-plan-view" style="display: none; overflow-x: auto; margin-top: 0.5rem;">
                <div style="width: 100%; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #000000;">
                    
                    <!-- Golden Header Banner -->
                    <div style="background-color: #f6c428; border: 1.5px solid #000000; padding: 7px 10px; text-align: center; margin-bottom: -1.5px;">
                        <div style="font-weight: 800; font-size: 12.5px; letter-spacing: 0.02em; color: #000000;">
                            {{ $student->name }}*
                        </div>
                        <div style="font-weight: 700; font-size: 9px; margin: 2px 0; color: #000000; letter-spacing: 0.03em;">
                            * PROPOSED STUDY PLAN — SUBJECT TO CHANGE PENDING FACULTY ENDORSEMENT *
                        </div>
                        <div style="font-weight: 700; font-size: 10px; color: #000000;">
                            ID: {{ $student->student_id }} | Programme: {{ $student->studyPlan->program_code ?? 'Not assigned' }} | Intake: {{ $intakeSemester }}
                        </div>
                    </div>

                    <!-- 3x3 Matrix Grid Table -->
                    <table style="width: 100%; table-layout: fixed; border-collapse: collapse; border: 1.5px solid #000000; font-size: 10px;">
                        <colgroup>
                            <col style="width: 8%;">
                            <col style="width: 24.5%;">
                            <col style="width: 6%;">
                            <col style="width: 24.5%;">
                            <col style="width: 6%;">
                            <col style="width: 25%;">
                            <col style="width: 6%;">
                        </colgroup>
                        <tbody>
                            @for($y = 1; $y <= 3; $y++)
                                @php
                                    $s1 = ($y - 1) * 3 + 1;
                                    $s2 = ($y - 1) * 3 + 2;
                                    $s3 = ($y - 1) * 3 + 3;
                                    $mList1 = $semModules[$s1] ?? collect();
                                    $mList2 = $semModules[$s2] ?? collect();
                                    $mList3 = $semModules[$s3] ?? collect();
                                    $maxRows = max(1, $mList1->count(), $mList2->count(), $mList3->count());
                                    $rowspan = $maxRows + 2;
                                @endphp

                                <!-- Year Header & Semester Headers Row -->
                                <tr>
                                    <td rowspan="{{ $rowspan }}" style="border: 1.5px solid #000000; background-color: #86efac; font-weight: 900; font-size: 11px; text-align: center; vertical-align: middle; padding: 4px; color: #000000;">
                                        Y{{ $y }}
                                    </td>
                                    <td colspan="2" style="border: 1px solid #000000; background-color: #fef08a; font-weight: 800; font-size: 10px; text-align: center; padding: 4px 2px; color: #000000;">
                                        Sem {{ $s1 }} ({{ $semLabels[$s1] ?? 'Term' }})
                                    </td>
                                    <td colspan="2" style="border: 1px solid #000000; background-color: #fef08a; font-weight: 800; font-size: 10px; text-align: center; padding: 4px 2px; color: #000000;">
                                        Sem {{ $s2 }} ({{ $semLabels[$s2] ?? 'Term' }})
                                    </td>
                                    <td colspan="2" style="border: 1px solid #000000; background-color: #fef08a; font-weight: 800; font-size: 10px; text-align: center; padding: 4px 2px; color: #000000;">
                                        Sem {{ $s3 }} ({{ $semLabels[$s3] ?? 'Term' }})
                                    </td>
                                </tr>

                                <!-- Module Rows -->
                                @for($r = 0; $r < $maxRows; $r++)
                                    @php
                                        $modItem1 = $mList1[$r] ?? null;
                                        $modItem2 = $mList2[$r] ?? null;
                                        $modItem3 = $mList3[$r] ?? null;
                                    @endphp
                                    <tr>
                                        <!-- Sem 1 Col -->
                                        @php
                                            $isPre1Unmet = $modItem1 && isset($modItem1['prereq_met']) && !$modItem1['prereq_met'];
                                        @endphp
                                        <td style="border: 1px solid #000000; padding: 3px 5px; font-weight: 600; color: #000000; @if($isPre1Unmet) background: #fef2f2 !important; border: 1.5px solid #ef4444 !important; @else background: #ffffff; @endif">
                                            @if($modItem1)
                                                <span style="@if($isPre1Unmet) color: #b91c1c; font-weight: 700; @endif">{{ $modItem1['module']->module_name }}</span>
                                                @if(str_contains($modItem1['source'], 'Credit'))
                                                    <span style="font-weight: 800; font-size: 8.5px; color: #b45309;">(EX)</span>
                                                @endif
                                                @if($isPre1Unmet)
                                                    <span style="color: #dc2626; font-weight: 800; font-size: 8.5px; display: block;">[Pre Unmet: {{ $modItem1['prereq_name'] ?? 'Required' }}]</span>
                                                @endif
                                            @else &nbsp; @endif
                                        </td>
                                        <td style="border: 1px solid #000000; padding: 3px 2px; text-align: center; font-weight: 700; color: #000000; @if($isPre1Unmet) background: #fef2f2; @else background: #ffffff; @endif">
                                            @if($modItem1) {{ $modItem1['module']->credit_hours }} @else &nbsp; @endif
                                        </td>

                                        <!-- Sem 2 Col -->
                                        @php
                                            $isPre2Unmet = $modItem2 && isset($modItem2['prereq_met']) && !$modItem2['prereq_met'];
                                        @endphp
                                        <td style="border: 1px solid #000000; padding: 3px 5px; font-weight: 600; color: #000000; @if($isPre2Unmet) background: #fef2f2 !important; border: 1.5px solid #ef4444 !important; @else background: #ffffff; @endif">
                                            @if($modItem2)
                                                <span style="@if($isPre2Unmet) color: #b91c1c; font-weight: 700; @endif">{{ $modItem2['module']->module_name }}</span>
                                                @if(str_contains($modItem2['source'], 'Credit'))
                                                    <span style="font-weight: 800; font-size: 8.5px; color: #b45309;">(EX)</span>
                                                @endif
                                                @if($isPre2Unmet)
                                                    <span style="color: #dc2626; font-weight: 800; font-size: 8.5px; display: block;">[Pre Unmet: {{ $modItem2['prereq_name'] ?? 'Required' }}]</span>
                                                @endif
                                            @else &nbsp; @endif
                                        </td>
                                        <td style="border: 1px solid #000000; padding: 3px 2px; text-align: center; font-weight: 700; color: #000000; @if($isPre2Unmet) background: #fef2f2; @else background: #ffffff; @endif">
                                            @if($modItem2) {{ $modItem2['module']->credit_hours }} @else &nbsp; @endif
                                        </td>

                                        <!-- Sem 3 Col -->
                                        @php
                                            $isPre3Unmet = $modItem3 && isset($modItem3['prereq_met']) && !$modItem3['prereq_met'];
                                        @endphp
                                        <td style="border: 1px solid #000000; padding: 3px 5px; font-weight: 600; color: #000000; @if($isPre3Unmet) background: #fef2f2 !important; border: 1.5px solid #ef4444 !important; @else background: #ffffff; @endif">
                                            @if($modItem3)
                                                <span style="@if($isPre3Unmet) color: #b91c1c; font-weight: 700; @endif">{{ $modItem3['module']->module_name }}</span>
                                                @if(str_contains($modItem3['source'], 'Credit'))
                                                    <span style="font-weight: 800; font-size: 8.5px; color: #b45309;">(EX)</span>
                                                @endif
                                                @if($isPre3Unmet)
                                                    <span style="color: #dc2626; font-weight: 800; font-size: 8.5px; display: block;">[Pre Unmet: {{ $modItem3['prereq_name'] ?? 'Required' }}]</span>
                                                @endif
                                            @else &nbsp; @endif
                                        </td>
                                        <td style="border: 1px solid #000000; padding: 3px 2px; text-align: center; font-weight: 700; color: #000000; @if($isPre3Unmet) background: #fef2f2; @else background: #ffffff; @endif">
                                            @if($modItem3) {{ $modItem3['module']->credit_hours }} @else &nbsp; @endif
                                        </td>
                                    </tr>
                                @endfor

                                <!-- Year Subtotals Row -->
                                <tr>
                                    <td style="border: 1px solid #000000; background: #86efac;">&nbsp;</td>
                                    <td style="border: 1px solid #000000; background: #86efac; font-weight: 800; font-size: 10.5px; text-align: center; padding: 3px 1px; color: #000000;">
                                        {{ $semCredits[$s1] ?? 0 }}
                                    </td>
                                    <td style="border: 1px solid #000000; background: #86efac;">&nbsp;</td>
                                    <td style="border: 1px solid #000000; background: #86efac; font-weight: 800; font-size: 10.5px; text-align: center; padding: 3px 1px; color: #000000;">
                                        {{ $semCredits[$s2] ?? 0 }}
                                    </td>
                                    <td style="border: 1px solid #000000; background: #86efac;">&nbsp;</td>
                                    <td style="border: 1px solid #000000; background: #86efac; font-weight: 800; font-size: 10.5px; text-align: center; padding: 3px 1px; color: #000000;">
                                        {{ $semCredits[$s3] ?? 0 }}
                                    </td>
                                </tr>
                            @endfor
                        </tbody>
                    </table>

                    <!-- Footer Notes & Summary Box -->
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-top: 6px; font-size: 10.5px;">
                        <div style="font-style: italic; color: #1e293b; padding-top: 3px; font-weight: 500;">
                            *This table is subject to change.
                        </div>
                        <div>
                            <table style="border-collapse: collapse; border: 1.5px solid #000000; font-size: 10.5px; min-width: 130px;">
                                <tr>
                                    <td style="border: 1px solid #000000; padding: 2px 6px; font-weight: 800; text-align: right; background: #ffffff; color: #000000;">TOTAL</td>
                                    <td style="border: 1px solid #000000; padding: 2px 8px; font-weight: 800; text-align: center; background-color: #fed7aa; width: 40px; color: #000000;">
                                        {{ $totalEnrolledCredits }}
                                    </td>
                                </tr>
                                <tr>
                                    <td style="border: 1px solid #000000; padding: 2px 6px; font-weight: 800; text-align: right; background: #ffffff; color: #000000;">Exemptions</td>
                                    <td style="border: 1px solid #000000; padding: 2px 8px; font-weight: 800; text-align: center; width: 40px; background: #ffffff; color: #000000;">
                                        {{ $exemptionCredits }}
                                    </td>
                                </tr>
                                <tr>
                                    <td style="border: 1px solid #000000; padding: 2px 6px; font-weight: 800; text-align: right; background: #ffffff; color: #000000;">Degree Target</td>
                                    <td style="border: 1px solid #000000; padding: 2px 8px; font-weight: 800; text-align: center; width: 40px; background: #ffffff; color: #000000;">
                                        {{ $totalEnrolledCredits }}
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- COLLAPSIBLE STUDY PLAN EDITOR & OVERRIDES PANEL -->
            <div id="customizable-study-plan-view" style="display: none; margin-top: 2rem; border-top: 1px dashed #cbd5e1; padding-top: 1.5rem;">
                <div class="card-title flex-between" style="margin-bottom: 1rem;">
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <span class="material-symbols-outlined" style="color: var(--on-surface);">grid_view</span>
                        <span style="font-size: 1.1rem; font-weight: 700;">Active Individualized Study Plan Layout</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 0.75rem; font-size: 0.825rem;">
                        <span class="badge badge-secondary">{{ $activePlanModules->count() }} Modules Linked</span>
                        <span class="badge badge-success">{{ $totalEnrolledCredits }} Total Credits</span>
                    </div>
                </div>

                <!-- Overrides Tool Form -->
                <div class="card" style="margin-bottom: 1.5rem; background: #f8fafc;">
                    <div class="card-title flex-between">
                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                            <span class="material-symbols-outlined" style="color: var(--on-surface);">edit_note</span>
                            <span>Individualized Plan Overrides</span>
                        </div>
                        <span class="badge badge-success">Custom Editor Active</span>
                    </div>

                    <form action="{{ route('pd.add-override', $student->id) }}" method="POST" id="override-action-form" style="padding: 0.5rem 0;">
                        @csrf
                        <div style="font-weight: 700; font-size: 0.875rem; margin-bottom: 0.85rem; color: var(--on-surface);">Apply Custom Module Override:</div>
                        
                        <div style="display: flex; flex-direction: column; gap: 0.85rem; margin-bottom: 1.25rem;" class="override-inputs-grid">
                            <div class="form-group" style="margin-bottom: 0; min-width: 0; width: 100%;">
                                <label for="override_module_id" class="form-label" style="font-weight: 700; font-size: 0.75rem; letter-spacing: 0.05em; text-transform: uppercase; color: #475569; margin-bottom: 0.4rem; display: block;">Module</label>
                                <select name="module_id" id="override_module_id" class="form-control" required style="width: 100%; min-width: 0; padding: 0.65rem 0.85rem; font-size: 0.85rem; border-radius: 8px; border: 1px solid var(--outline); background-color: #ffffff; color: var(--on-surface);">
                                    <option value="" disabled selected>-- Select Module --</option>
                                    @foreach($allModules as $mod)
                                        <option value="{{ $mod->id }}">{{ $mod->module_code }} - {{ $mod->module_name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="form-group" style="margin-bottom: 0; min-width: 0; width: 100%;">
                                <label for="override_type" class="form-label" style="font-weight: 700; font-size: 0.75rem; letter-spacing: 0.05em; text-transform: uppercase; color: #475569; margin-bottom: 0.4rem; display: block;">Action Type</label>
                                <select name="override_type" id="override_type" class="form-control" onchange="toggleSemInput(this.value)" required style="width: 100%; min-width: 0; padding: 0.65rem 0.85rem; font-size: 0.85rem; border-radius: 8px; border: 1px solid var(--outline); background-color: #ffffff; color: var(--on-surface);">
                                    <option value="" disabled selected>-- Select Action --</option>
                                    <option value="added">Add to Student Plan</option>
                                    <option value="removed">Remove / Exempt</option>
                                </select>
                            </div>

                            <div class="form-group" style="margin-bottom: 0; min-width: 0; width: 100%;" id="sem-no-wrapper">
                                <label for="override_semester_no" class="form-label" style="font-weight: 700; font-size: 0.75rem; letter-spacing: 0.05em; text-transform: uppercase; color: #475569; margin-bottom: 0.4rem; display: block;">Target Semester</label>
                                <select name="semester_no" id="override_semester_no" class="form-control" style="width: 100%; min-width: 0; padding: 0.65rem 0.85rem; font-size: 0.85rem; border-radius: 8px; border: 1px solid var(--outline); background-color: #ffffff; color: var(--on-surface);">
                                    @for($i = 1; $i <= 9; $i++)
                                        <option value="{{ $i }}">Semester {{ $i }}</option>
                                    @endfor
                                </select>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary" style="width: 100%;" id="btn-apply-override">
                            <span class="material-symbols-outlined" style="font-size: 18px;">add_task</span>
                            <span>Apply Override to Study Plan</span>
                        </button>
                    </form>
                </div>

                <!-- CLASSIFICATION COLOR LEGEND BAR -->
                <div class="matrix-legend-bar">
                    <div class="legend-label">
                        <span class="material-symbols-outlined" style="font-size: 16px; color: #64748b;">palette</span>
                        <span>Classifications:</span>
                    </div>
                    <div class="legend-items">
                        <span class="legend-pill pill-compulsory"><span class="legend-dot dot-compulsory"></span> Compulsory / MPU</span>
                        <span class="legend-pill pill-core"><span class="legend-dot dot-core"></span> Core Modules</span>
                        <span class="legend-pill pill-discipline"><span class="legend-dot dot-discipline"></span> Discipline Modules</span>
                        <span class="legend-pill pill-elective"><span class="legend-dot dot-elective"></span> Elective Modules</span>
                        <span class="legend-pill pill-industry"><span class="legend-dot dot-industry"></span> Industry Training</span>
                    </div>
                </div>

                <!-- 3 YEAR BLOCKS WITH INTERACTIVE QUICK-ADD -->
                <div id="active-study-plan-table">
                    @for($y = 1; $y <= 3; $y++)
                        @php
                            $startSem = ($y - 1) * 3 + 1;
                            $endSem = ($y - 1) * 3 + 3;
                            $yTotal = ($y == 1) ? $y1Total : (($y == 2) ? $y2Total : $y3Total);
                            $ySubtitle = ($y == 1) ? 'Semesters 1, 2, and 3 - Introductory programming, databases, and compulsory general modules.' : (($y == 2) ? 'Semesters 4, 5, and 6 - Core computer science, algorithms, software engineering, and discipline modules.' : 'Semesters 7, 8, and 9 - Advanced electives, capstone projects, and industry internship placement.');
                            $yTitle = ($y == 1) ? 'YEAR 1: Foundation & Core Curriculum' : (($y == 2) ? 'YEAR 2: Intermediate & Specialization Track' : 'YEAR 3: Advanced & Capstone/Internship');
                            $yIcon = ($y == 1) ? 'looks_one' : (($y == 2) ? 'looks_two' : 'looks_3');
                        @endphp

                        <div class="year-section-card year-{{ $y }}-card">
                            <div class="year-header-banner year-{{ $y }}-banner">
                                <div class="year-header-title-group">
                                    <span class="material-symbols-outlined year-icon">{{ $yIcon }}</span>
                                    <div>
                                        <div style="display: flex; align-items: center; gap: 8px;">
                                            <div class="year-main-title">{!! $yTitle !!}</div>
                                            <span class="card-info-wrap" title="{!! strip_tags($ySubtitle) !!}">
                                                <span class="material-symbols-outlined card-info-icon" style="color: rgba(255,255,255,0.9); background: rgba(255,255,255,0.2);">info</span>
                                                <span class="card-info-popover">{!! $ySubtitle !!}</span>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <div class="year-header-badge">
                                    <span class="year-credits-pill">{{ $yTotal }} Credits</span>
                                </div>
                            </div>

                            <div class="matrix-sem-columns-grid">
                                @for($s = $startSem; $s <= $endSem; $s++)
                                    @php
                                        $mods = $semModules[$s] ?? collect();
                                        $cTotal = $semCredits[$s] ?? 0;
                                    @endphp
                                    <div class="matrix-sem-column" id="sem-col-{{ $s }}">
                                        <div class="matrix-sem-header">
                                            <div class="matrix-sem-title">Semester {{ $s }}</div>
                                            <div class="matrix-sem-label">{{ $semLabels[$s] ?? 'Term' }}</div>
                                        </div>

                                        <div class="matrix-modules-container">
                                            @forelse($mods as $item)
                                                @php
                                                    $mod = $item['module'];
                                                    $cName = strtoupper($mod->classification->name ?? '');
                                                    $code = strtoupper($mod->module_code ?? '');
                                                    
                                                    if (str_contains($code, 'MPU') || str_contains($cName, 'COMPULSORY')) {
                                                        $catClass = 'cat-compulsory';
                                                        $catLabel = 'Compulsory';
                                                    } elseif (str_contains($cName, 'DISCIPLINE')) {
                                                        $catClass = 'cat-discipline';
                                                        $catLabel = 'Discipline';
                                                    } elseif (str_contains($cName, 'ELECTIVE')) {
                                                        $catClass = 'cat-elective';
                                                        $catLabel = 'Elective';
                                                    } elseif (str_contains($cName, 'INDUSTRY') || str_contains($cName, 'TRAINING') || str_contains($cName, 'INTERNSHIP')) {
                                                        $catClass = 'cat-industry';
                                                        $catLabel = 'Industry';
                                                    } else {
                                                        $catClass = 'cat-core';
                                                        $catLabel = 'Core';
                                                    }

                                                    $rec = $records->where('module_id', $mod->id)->last();
                                                @endphp
                                                <div class="module-matrix-card {{ $catClass }}" id="mod-card-{{ $mod->id }}">
                                                    <div style="flex: 1; min-width: 0;">
                                                        <div class="mod-code-row">
                                                            <span class="mod-code">{{ $mod->module_code }}</span>
                                                            <span class="mod-credit-badge">{{ $mod->credit_hours }} Cr</span>
                                                        </div>
                                                        <div class="mod-name">{{ $mod->module_name }}</div>
                                                        <div class="mod-badges-row">
                                                            <span class="mod-cat-tag">{{ $mod->classification->name ?? $catLabel }}</span>
                                                            @if(str_contains($item['source'], 'Credit'))
                                                                <span class="badge-warning" style="font-size: 0.65rem; padding: 1px 4px; border-radius: 4px;">EX</span>
                                                            @endif
                                                        </div>
                                                    </div>

                                                    <div style="margin-left: 0.25rem;">
                                                        @if($item['source'] === 'Master Plan')
                                                            <form action="{{ route('pd.add-override', $student->id) }}" method="POST" style="display:inline;">
                                                                @csrf
                                                                <input type="hidden" name="module_id" value="{{ $mod->id }}">
                                                                <input type="hidden" name="override_type" value="removed">
                                                                <button type="submit" style="background: none; border: none; color: #dc2626; cursor: pointer; padding: 2px;" title="Exempt Module">
                                                                    <span class="material-symbols-outlined" style="font-size: 15px;">close</span>
                                                                </button>
                                                            </form>
                                                        @else
                                                            @php
                                                                $override = $overrides->where('module_id', $mod->id)->where('override_type', 'added')->first();
                                                            @endphp
                                                            @if($override)
                                                                <form action="{{ route('pd.remove-override', ['id' => $student->id, 'overrideId' => $override->id]) }}" method="POST" style="display:inline;">
                                                                    @csrf
                                                                    <button type="submit" style="background: none; border: none; color: #dc2626; cursor: pointer; padding: 2px;" title="Remove Override">
                                                                        <span class="material-symbols-outlined" style="font-size: 15px;">delete</span>
                                                                    </button>
                                                                </form>
                                                            @endif
                                                        @endif
                                                    </div>
                                                </div>
                                            @empty
                                                <div style="padding: 0.75rem; text-align: center; color: #94a3b8; font-size: 0.7rem;">
                                                    Empty Semester
                                                </div>
                                            @endforelse
                                        </div>

                                        <button type="button" class="matrix-quick-add-btn" onclick="quickSelectSemester({{ $s }})" title="Add Module to Sem {{ $s }}">
                                            <span class="material-symbols-outlined" style="font-size: 14px;">add</span>
                                            <span>Add to Sem {{ $s }}</span>
                                        </button>

                                        <div class="matrix-sem-subtotal">
                                            <span>Subtotal:</span>
                                            <strong>{{ $cTotal }} Credits</strong>
                                        </div>
                                    </div>
                                @endfor
                            </div>
                        </div>
                    @endfor
                </div>
            </div>

        </div>

        <!-- ========================================================================= -->
        <!-- TAB 2: STUDY PROGRESS / COMPETENCE (RESULTS - Directly from ARO Records)  -->
        <!-- ========================================================================= -->
        <div id="profile-tab-content-results" style="display: none;">

            <!-- Academic Standing & Performance Record -->
            <div style="font-size: 0.75rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: #475569; margin-bottom: 0.75rem; display: flex; align-items: center; justify-content: space-between;">
                <span style="display: flex; align-items: center; gap: 0.4rem;">
                    <span class="material-symbols-outlined" style="font-size: 17px; color: #1e3a8a;">school</span>
                    <span>Official Academic Standing & Performance Record</span>
                </span>
                <span style="font-size: 0.7rem; color: #64748b; font-weight: 600;">Transcript Ref: {{ date('d M Y') }}</span>
            </div>

            <!-- CGPA, GPA & Credit Standing Grid -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1.25rem;">
                <!-- Current CGPA Card -->
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 1rem; position: relative; overflow: hidden;">
                    <div style="font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b; margin-bottom: 0.25rem;">Current Cumulative GPA (CGPA)</div>
                    <div style="display: flex; align-items: baseline; gap: 0.5rem; margin-bottom: 0.35rem;">
                        <span style="font-size: 1.85rem; font-weight: 900; color: #0f172a; font-family: 'Outfit', sans-serif;">{{ number_format($cgpa, 2) }}</span>
                        <span style="font-size: 0.8rem; color: #64748b; font-weight: 600;">/ 4.00</span>
                    </div>
                    <div>
                        @if($cgpa >= 3.70)
                            <span class="badge badge-success" style="font-size: 0.675rem; font-weight: 700;">First Class Standing</span>
                        @elseif($cgpa >= 3.00)
                            <span class="badge badge-info" style="font-size: 0.675rem; font-weight: 700;">Second Class Upper</span>
                        @elseif($cgpa >= 2.50)
                            <span class="badge badge-secondary" style="font-size: 0.675rem; font-weight: 700;">Second Class Lower</span>
                        @elseif($cgpa >= 2.00)
                            <span class="badge badge-warning" style="font-size: 0.675rem; font-weight: 700;">Pass Standing</span>
                        @else
                            <span class="badge badge-danger" style="font-size: 0.675rem; font-weight: 700;">Conditional Standing</span>
                        @endif
                    </div>
                </div>

                <!-- Latest Term GPA Card -->
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 1rem; position: relative; overflow: hidden;">
                    <div style="font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b; margin-bottom: 0.25rem;">Latest Semester GPA</div>
                    <div style="display: flex; align-items: baseline; gap: 0.5rem; margin-bottom: 0.35rem;">
                        <span style="font-size: 1.85rem; font-weight: 900; color: #1e3a8a; font-family: 'Outfit', sans-serif;">{{ number_format($currentGpa, 2) }}</span>
                        <span style="font-size: 0.8rem; color: #64748b; font-weight: 600;">/ 4.00</span>
                    </div>
                    <div style="font-size: 0.725rem; color: #475569; font-weight: 600;">
                        Term: <span style="color: #0f172a; font-weight: 700;">{{ $latestSem ?? 'Current Term' }}</span>
                        @if(($latestSemCredits ?? 0) > 0)
                            &bull; {{ $latestSemCredits }} Graded Cr
                        @endif
                    </div>
                </div>

                <!-- Completed Credits Card -->
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 1rem; position: relative; overflow: hidden;">
                    <div style="font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b; margin-bottom: 0.25rem;">Academic Credit Progress</div>
                    <div style="display: flex; align-items: baseline; gap: 0.5rem; margin-bottom: 0.35rem;">
                        <span style="font-size: 1.85rem; font-weight: 900; color: #059669; font-family: 'Outfit', sans-serif;">{{ $totalCreditsCompleted }}</span>
                        <span style="font-size: 0.8rem; color: #64748b; font-weight: 600;">Credits Earned</span>
                    </div>
                    <div style="font-size: 0.725rem; color: #059669; font-weight: 600; display: flex; align-items: center; gap: 4px;">
                        <span class="material-symbols-outlined" style="font-size: 14px;">check_circle</span>
                        <span>Passed / Verified Exemption</span>
                    </div>
                </div>
            </div>

            <!-- Pending Retakes Section -->
            <div style="margin-bottom: 1.5rem;">
                <div style="font-size: 0.725rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: #475569; margin-bottom: 0.5rem; display: flex; align-items: center; justify-content: space-between;">
                    <span style="display: flex; align-items: center; gap: 0.4rem;">
                        <span class="material-symbols-outlined" style="font-size: 16px; color: {{ $pendingRetakes->isNotEmpty() ? '#dc2626' : '#16a34a' }};">
                            {{ $pendingRetakes->isNotEmpty() ? 'warning' : 'task_alt' }}
                        </span>
                        <span>Modules Pending Retake Status</span>
                    </span>
                    <span style="font-size: 0.7rem; font-weight: 700; color: {{ $pendingRetakes->isNotEmpty() ? '#dc2626' : '#16a34a' }};">
                        {{ $pendingRetakes->isNotEmpty() ? $pendingRetakes->count() . ' Subject(s) Requiring Repeat' : 'Academic Standing Clear' }}
                    </span>
                </div>

                @if($pendingRetakes->isNotEmpty())
                    <div style="border: 1px solid #fecaca; border-radius: 8px; overflow: hidden; background: #fff5f5;">
                        <table style="width: 100%; border-collapse: collapse; font-size: 0.8rem;">
                            <thead>
                                <tr style="background: #fee2e2; border-bottom: 1px solid #fca5a5; color: #991b1b; text-align: left;">
                                    <th style="padding: 0.6rem 0.85rem; font-size: 0.7rem; font-weight: 800; text-transform: uppercase;">Module Code</th>
                                    <th style="padding: 0.6rem 0.85rem; font-size: 0.7rem; font-weight: 800; text-transform: uppercase;">Module Name</th>
                                    <th style="padding: 0.6rem 0.85rem; font-size: 0.7rem; font-weight: 800; text-transform: uppercase; text-align: center;">Attempted Term</th>
                                    <th style="padding: 0.6rem 0.85rem; font-size: 0.7rem; font-weight: 800; text-transform: uppercase; text-align: center;">Grade Received</th>
                                    <th style="padding: 0.6rem 0.85rem; font-size: 0.7rem; font-weight: 800; text-transform: uppercase; text-align: right;">Action Required</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($pendingRetakes as $retakeRec)
                                    @php $rMod = $retakeRec->module; @endphp
                                    <tr style="border-bottom: 1px solid #fecaca; background: #ffffff;">
                                        <td style="padding: 0.65rem 0.85rem; font-weight: 800; font-family: monospace; color: #991b1b;">
                                            {{ $rMod ? $rMod->module_code : 'N/A' }}
                                        </td>
                                        <td style="padding: 0.65rem 0.85rem; font-weight: 700; color: #1e293b;">
                                            {{ $rMod ? $rMod->module_name : 'Unknown Module' }}
                                            <div style="font-size: 0.7rem; color: #64748b; font-weight: normal;">{{ $rMod ? $rMod->credit_hours : 3 }} Credit Hours &bull; {{ $rMod && $rMod->classification ? $rMod->classification->name : 'Core' }}</div>
                                        </td>
                                        <td style="padding: 0.65rem 0.85rem; text-align: center; color: #475569; font-weight: 600;">
                                            {{ $retakeRec->completion_semester ?: 'Previous Term' }}
                                        </td>
                                        <td style="padding: 0.65rem 0.85rem; text-align: center;">
                                            <span class="badge badge-danger" style="font-size: 0.7rem; padding: 2px 7px;">Grade {{ $retakeRec->grade ?: 'F' }}</span>
                                        </td>
                                        <td style="padding: 0.65rem 0.85rem; text-align: right;">
                                            <span style="display: inline-flex; align-items: center; gap: 3px; font-weight: 700; font-size: 0.725rem; color: #dc2626; background: #fee2e2; padding: 3px 8px; border-radius: 4px; border: 1px solid #fca5a5;">
                                                <span class="material-symbols-outlined" style="font-size: 13px;">sync_problem</span>
                                                <span>Mandatory Retake</span>
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        <div style="padding: 0.6rem 0.85rem; font-size: 0.725rem; color: #991b1b; line-height: 1.4; background: #fff1f2;">
                            <strong>Advisory Mandate:</strong> The student must re-enroll in the above failed module(s) during the subsequent teaching period. Unresolved retakes impede prerequisite satisfaction and graduation clearance.
                        </div>
                    </div>
                @else
                    <div style="display: flex; align-items: center; gap: 0.85rem; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 0.85rem 1.15rem; color: #166534;">
                        <span class="material-symbols-outlined" style="font-size: 24px; color: #16a34a; flex-shrink: 0;">verified</span>
                        <div>
                            <div style="font-weight: 800; font-size: 0.85rem; color: #15803d;">No Retakes Pending &bull; Good Academic Standing</div>
                            <div style="font-size: 0.75rem; color: #166534; line-height: 1.4;">All attempted modules in the student's academic history have been successfully passed (Grade C or higher). There are no outstanding subject repeats required.</div>
                        </div>
                    </div>
                @endif
            </div>

            <!-- OFFICIAL ACADEMIC RECORDS TABLE (Pulls live from ARO database) -->
            <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; overflow: hidden; margin-bottom: 1.5rem; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
                <div style="padding: 0.75rem 1rem; background: #f8fafc; border-bottom: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem;">
                    <div>
                        <div style="font-size: 0.8rem; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 0.4rem;">
                            <span class="material-symbols-outlined" style="font-size: 17px; color: #1e3a8a;">receipt_long</span>
                            <span>Official Academic Performance Records (ARO Synchronization)</span>
                        </div>
                        <div style="font-size: 0.7rem; color: #64748b;">Direct institutional ledger records retrieved from the academic records table.</div>
                    </div>
                    <span class="badge badge-secondary" style="font-size: 0.725rem;">{{ $records->count() }} Total Entries Recorded</span>
                </div>

                @if($records->isNotEmpty())
                    <div class="table-responsive" style="margin: 0;">
                        <table style="width: 100%; border-collapse: collapse; font-size: 0.8rem;">
                            <thead>
                                <tr style="background: #ffffff; border-bottom: 1px solid #e2e8f0; color: #64748b; font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.05em; text-align: left;">
                                    <th style="padding: 0.6rem 0.85rem;">Term / Period</th>
                                    <th style="padding: 0.6rem 0.85rem;">Module Code</th>
                                    <th style="padding: 0.6rem 0.85rem;">Module Name</th>
                                    <th style="padding: 0.6rem 0.85rem; text-align: center;">Cr</th>
                                    <th style="padding: 0.6rem 0.85rem; text-align: center;">Grade</th>
                                    <th style="padding: 0.6rem 0.85rem; text-align: center;">GP</th>
                                    <th style="padding: 0.6rem 0.85rem; text-align: right;">Result Standing</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($records as $rec)
                                    @php
                                        $mod = $rec->module;
                                        $gradeStr = strtoupper($rec->grade ?? '');
                                        $isEx = ($gradeStr === 'EX');
                                        $isPass = in_array($gradeStr, ['A+','A','A-','B+','B','B-','C+','C','P']);
                                    @endphp
                                    <tr style="border-bottom: 1px solid #f1f5f9;">
                                        <td style="padding: 0.6rem 0.85rem; font-weight: 600; color: #475569;">
                                            {{ $rec->completion_semester ?: 'Credit Transfer' }}
                                        </td>
                                        <td style="padding: 0.6rem 0.85rem; font-weight: 800; font-family: monospace; color: #1e3a8a;">
                                            {{ $mod ? $mod->module_code : 'N/A' }}
                                        </td>
                                        <td style="padding: 0.6rem 0.85rem; font-weight: 600; color: #1e293b;">
                                            {{ $mod ? $mod->module_name : 'Unknown Module' }}
                                        </td>
                                        <td style="padding: 0.6rem 0.85rem; text-align: center; font-weight: 700;">
                                            {{ $mod ? $mod->credit_hours : 3 }}
                                        </td>
                                        <td style="padding: 0.6rem 0.85rem; text-align: center;">
                                            @if($isEx)
                                                <span class="badge badge-warning" style="font-size: 0.7rem; padding: 2px 6px;">EX</span>
                                            @elseif($gradeStr === 'F')
                                                <span class="badge badge-danger" style="font-size: 0.7rem; padding: 2px 6px;">F</span>
                                            @else
                                                <span class="badge badge-success" style="font-size: 0.7rem; padding: 2px 6px;">{{ $gradeStr }}</span>
                                            @endif
                                        </td>
                                        <td style="padding: 0.6rem 0.85rem; text-align: center; font-family: monospace; font-weight: 700; color: #334155;">
                                            {{ $isEx ? 'N/A' : number_format($rec->grade_points, 2) }}
                                        </td>
                                        <td style="padding: 0.6rem 0.85rem; text-align: right;">
                                            @if($isEx)
                                                <span style="font-size: 0.725rem; font-weight: 700; color: #b45309;">Verified Exemption</span>
                                            @elseif($isPass)
                                                <span style="font-size: 0.725rem; font-weight: 700; color: #15803d;">Competent / Passed</span>
                                            @else
                                                <span style="font-size: 0.725rem; font-weight: 700; color: #dc2626;">Repeat Required</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div style="padding: 2rem; text-align: center; color: #94a3b8; font-size: 0.8rem;">
                        <span class="material-symbols-outlined" style="font-size: 28px; display: block; margin-bottom: 4px;">school</span>
                        <span>No academic records currently logged in the ARO table for this student.</span>
                    </div>
                @endif
            </div>

            <!-- ADMISSION / CREDIT TRANSFER ENDORSEMENT DOSSIER -->
            @if($student->requiresApproval() || $student->credit_transfer_status || $student->credit_transfer_file)
                <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; overflow: hidden; margin-bottom: 1.5rem; padding: 1.25rem;">
                    <div style="font-size: 0.8rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: #0f172a; display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.85rem;">
                        <span style="display: flex; align-items: center; gap: 0.4rem;">
                            <span class="material-symbols-outlined" style="font-size: 18px; color: #1e3a8a;">verified_user</span>
                            <span>Credit Transfer & Exemption Verification Docket</span>
                        </span>
                        <span style="font-family: monospace; font-size: 0.725rem; color: #64748b;">{{ $docketNo }}</span>
                    </div>

                    <!-- Attached Application Evidence File -->
                    <div style="padding: 0.75rem 1rem; border-radius: 8px; background: #f8fafc; border: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 1rem;">
                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                            <span class="material-symbols-outlined" style="font-size: 20px; color: #1e3a8a;">attachment</span>
                            <div>
                                <div style="font-size: 0.75rem; font-weight: 700; color: #1e293b;">Attached Application Evidence File</div>
                                <div style="font-size: 0.7rem; color: #64748b;">Verification syllabus & official documentation from admissions</div>
                            </div>
                        </div>
                        <div>
                            @if($student->credit_transfer_file)
                                <a href="{{ asset('storage/' . $student->credit_transfer_file) }}" target="_blank" class="btn btn-secondary" style="font-size: 0.75rem; display: inline-flex; align-items: center; gap: 0.3rem; padding: 0.3rem 0.65rem;">
                                    <span class="material-symbols-outlined" style="font-size: 15px;">download</span>
                                    <span>Download Attached File</span>
                                </a>
                            @else
                                <span style="font-size: 0.75rem; color: #94a3b8; font-style: italic;">No attachment uploaded</span>
                            @endif
                        </div>
                    </div>

                    <!-- Authorization Decision Record / Forms -->
                    @if($student->credit_transfer_status === 'approved')
                        <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 10px; padding: 1.1rem;" id="docket-authorization-approved">
                            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.65rem;">
                                <span style="display: inline-flex; align-items: center; gap: 0.35rem; font-weight: 800; font-size: 0.85rem; color: #166534;">
                                    <span class="material-symbols-outlined" style="font-size: 20px; color: #16a34a;">verified</span>
                                    <span>Official Program Director Authorization Record</span>
                                </span>
                                <span style="font-size: 0.7rem; font-weight: 700; color: #15803d; background: #dcfce7; padding: 0.15rem 0.55rem; border-radius: 4px; border: 1px solid #bbf7d0;">
                                    APPLICATION APPROVED
                                </span>
                            </div>

                            <div style="font-size: 0.775rem; color: #166534; background: #ffffff; padding: 0.6rem 0.85rem; border-radius: 8px; border: 1px solid #bbf7d0; line-height: 1.5; margin-bottom: 0.65rem;">
                                <div>
                                    <strong>Decision Finalized:</strong> {{ $student->credit_transfer_reviewed_at ? $student->credit_transfer_reviewed_at->format('d M Y, h:i A') : 'Institutional Baseline Verified' }}
                                    @if($student->creditTransferReviewer) &bull; <strong>Authorized By:</strong> {{ $student->creditTransferReviewer->name }} @endif
                                </div>
                                @if($student->credit_transfer_remarks)
                                    <div style="margin-top: 0.25rem;">
                                        <strong>Authorization Remarks:</strong> <em>"{{ $student->credit_transfer_remarks }}"</em>
                                    </div>
                                @endif
                            </div>

                            <details style="font-size: 0.75rem; color: #475569;">
                                <summary style="cursor: pointer; color: #15803d; font-weight: 600; user-select: none;">
                                    Modify decision or revoke approval
                                </summary>
                                <div style="margin-top: 0.65rem; padding-top: 0.65rem; border-top: 1px dashed #bbf7d0;">
                                    <form action="{{ route('pd.reject-credit-transfer', $student->id) }}" method="POST" onsubmit="return confirm('Revoke approval and mark this student\'s application as rejected?');" style="display: inline-block;">
                                        @csrf
                                        <input type="hidden" name="remarks" value="Approval revoked by Program Director for re-evaluation.">
                                        <button type="submit" class="btn btn-outline" style="color: #dc2626; border-color: #fca5a5; font-size: 0.75rem; padding: 0.35rem 0.75rem; display: inline-flex; align-items: center; gap: 4px;">
                                            <span class="material-symbols-outlined" style="font-size: 14px;">cancel</span>
                                            <span>Revoke Approval</span>
                                        </button>
                                    </form>
                                </div>
                            </details>
                        </div>
                    @elseif($student->credit_transfer_status === 'rejected')
                        <div style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 10px; padding: 1.1rem;" id="docket-authorization-rejected">
                            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.65rem;">
                                <span style="display: inline-flex; align-items: center; gap: 0.35rem; font-weight: 800; font-size: 0.85rem; color: #991b1b;">
                                    <span class="material-symbols-outlined" style="font-size: 20px; color: #dc2626;">cancel</span>
                                    <span>Application Formally Rejected</span>
                                </span>
                                <span style="font-size: 0.7rem; font-weight: 700; color: #991b1b; background: #fee2e2; padding: 0.15rem 0.55rem; border-radius: 4px; border: 1px solid #fecaca;">
                                    STATUS: REJECTED
                                </span>
                            </div>

                            <div style="font-size: 0.775rem; color: #991b1b; background: #ffffff; padding: 0.6rem 0.85rem; border-radius: 8px; border: 1px solid #fecaca; line-height: 1.5; margin-bottom: 0.65rem;">
                                <div>
                                    <strong>Decision Date:</strong> {{ $student->credit_transfer_reviewed_at ? $student->credit_transfer_reviewed_at->format('d M Y, h:i A') : 'Recorded' }}
                                    @if($student->creditTransferReviewer) &bull; <strong>By:</strong> {{ $student->creditTransferReviewer->name }} @endif
                                </div>
                                @if($student->credit_transfer_remarks)
                                    <div style="margin-top: 0.25rem;">
                                        <strong>Rejection Reason:</strong> <em>"{{ $student->credit_transfer_remarks }}"</em>
                                    </div>
                                @endif
                            </div>

                            <details style="font-size: 0.75rem; color: #475569;">
                                <summary style="cursor: pointer; color: #991b1b; font-weight: 600; user-select: none;">
                                    Reconsider and grant approval
                                </summary>
                                <div style="margin-top: 0.65rem; padding-top: 0.65rem; border-top: 1px dashed #fecaca;">
                                    @if(str_contains(strtolower($student->student_type??''),'credit'))<a class="btn btn-primary" href="{{route('academic.index')}}">Review credit decision</a>@else
<form action="{{ route('pd.approve-credit-transfer', $student->id) }}" method="POST">
                                        @csrf
                                        <div style="margin-bottom: 0.5rem;">
                                            <input type="text" name="remarks" class="form-control" placeholder="Approval remarks upon reconsideration..." style="font-size: 0.75rem; background: #ffffff;">
                                        </div>
                                        <button type="submit" class="btn btn-primary" style="background: #059669; border-color: #059669; font-size: 0.75rem; padding: 0.4rem 0.85rem; display: inline-flex; align-items: center; gap: 4px;">
                                            <span class="material-symbols-outlined" style="font-size: 14px;">check_circle</span>
                                            <span>Reconsider & Approve</span>
                                        </button>
                                    </form>
@endif
                                </div>
                            </details>
                        </div>
                    @else
                        <!-- PENDING DECISION FORM -->
                        <div style="background: #fffbeb; border: 1px solid #fde68a; border-radius: 10px; padding: 1.1rem;" id="docket-authorization-pending">
                            <div style="font-weight: 800; font-size: 0.85rem; color: #92400e; margin-bottom: 0.65rem; display: flex; align-items: center; justify-content: space-between;">
                                <span style="display: inline-flex; align-items: center; gap: 0.35rem;">
                                    <span class="material-symbols-outlined" style="font-size: 18px;">gavel</span>
                                    <span>Program Director Authorization Decision</span>
                                </span>
                                <span style="font-size: 0.7rem; font-weight: 700; color: #b45309; background: #fef3c7; padding: 0.15rem 0.5rem; border-radius: 4px;">PENDING REVIEW</span>
                            </div>

                            <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
                                @if(str_contains(strtolower($student->student_type??''),'credit'))<a class="btn btn-primary" href="{{route('academic.index')}}">Review credit decision</a>@else
<form action="{{ route('pd.approve-credit-transfer', $student->id) }}" method="POST" style="flex: 1.2; min-width: 200px;" id="form-approve-credit-transfer">
                                    @csrf
                                    <div style="margin-bottom: 0.5rem;">
                                        <label class="form-label" style="font-size: 0.725rem; font-weight: 700; color: #374151;">Approval Remarks (Optional):</label>
                                        <input type="text" name="remarks" class="form-control" placeholder="e.g., Exemption verified against transcript." style="font-size: 0.8rem; background: #ffffff;">
                                    </div>
                                    <button type="submit" class="btn btn-primary" style="width: 100%; background: #059669; border-color: #059669; font-weight: 800; display: inline-flex; align-items: center; justify-content: center; gap: 0.4rem; padding: 0.6rem;" id="btn-approve-application">
                                        <span class="material-symbols-outlined" style="font-size: 17px;">check_circle</span>
                                        <span>Approve Application</span>
                                    </button>
                                </form>
@endif

                                <form action="{{ route('pd.reject-credit-transfer', $student->id) }}" method="POST" style="flex: 0.8; min-width: 160px;" onsubmit="return confirm('Reject this student\'s application?');" id="form-reject-credit-transfer">
                                    @csrf
                                    <div style="margin-bottom: 0.5rem;">
                                        <label class="form-label" style="font-size: 0.725rem; font-weight: 700; color: #374151;">Rejection Reason:</label>
                                        <input type="text" name="remarks" class="form-control" placeholder="e.g., Incomplete documentation." style="font-size: 0.8rem; background: #ffffff;">
                                    </div>
                                    <button type="submit" class="btn btn-outline" style="width: 100%; color: #dc2626; border-color: #fca5a5; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; gap: 0.4rem; padding: 0.6rem;" id="btn-reject-application">
                                        <span class="material-symbols-outlined" style="font-size: 17px;">cancel</span>
                                        <span>Reject</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endif
                </div>
            @endif

            <!-- PROFILE CATEGORY & OVERRIDE HISTORY SECTION -->
            <div class="grid grid-2 gap-3" style="margin-bottom: 1.5rem;">
                <!-- Special Profile Status Card -->
                <div class="card" style="margin-bottom: 0; background: #f8fafc;">
                    <div class="card-title">
                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                            <span class="material-symbols-outlined" style="color: var(--on-surface);">badge</span>
                            <span>Special Profile Status</span>
                        </div>
                    </div>
                    <form action="{{ route('pd.update-status', $student->id) }}" method="POST" id="status-flag-form">
                        @csrf
                        <div class="form-group" style="margin-bottom: 1rem;">
                            <label for="special_status_id" class="form-label" style="font-size: 0.75rem; font-weight: 700;">Profile Category Tag</label>
                            <select name="special_status_id" id="special_status_id" class="form-control" style="background: #ffffff;">
                                <option value="">-- Standard Student Profile --</option>
                                @foreach($specialStatuses as $status)
                                    <option value="{{ $status->id }}" {{ $student->special_status_id == $status->id ? 'selected' : '' }}>
                                        {{ $status->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary" style="width: 100%;" id="btn-update-status">
                            <span>Update Category Tag</span>
                        </button>
                    </form>
                </div>

                <!-- Reset Options Card -->
                <div class="card" style="margin-bottom: 0; background: #f8fafc;">
                    <div class="card-title flex-between">
                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                            <span class="material-symbols-outlined" style="color: var(--on-surface);">restart_alt</span>
                            <span>Revert Plan Baseline</span>
                        </div>
                        <div class="card-info-wrap" title="Wipes all ingested credit transfer exemptions and custom additions, reverting back to the standard cohort curriculum baseline.">
                            <span class="material-symbols-outlined card-info-icon">info</span>
                            <span class="card-info-popover">Wipes all ingested credit transfer exemptions and custom additions, reverting back to the standard cohort curriculum baseline.</span>
                        </div>
                    </div>
                    <form action="{{ route('pd.reset-credit-transfers', $student->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete all credit transfer details and revert this student back to their original study plan?');" id="reset-ct-form">
                        @csrf
                        <button type="submit" class="btn btn-outline" style="width: 100%; color: var(--danger); border-color: var(--danger-bg); font-weight: 600;" id="btn-reset-credit-transfers">
                            <span class="material-symbols-outlined" style="font-size: 16px;">restart_alt</span>
                            <span>Reset All Credit Transfers</span>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Applied Override Configuration Logs -->
            @if($overrides->count() > 0)
                <div class="card" style="margin-bottom: 0;">
                    <div class="card-title flex-between">
                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                            <span class="material-symbols-outlined" style="color: var(--on-surface);">history</span>
                            <span>Applied Individual Override Configuration Logs</span>
                        </div>
                        <span class="badge badge-secondary">{{ $overrides->count() }} Overrides</span>
                    </div>
                    <div class="table-responsive">
                        <table id="override-logs-table">
                            <thead>
                                <tr>
                                    <th>Module Code</th>
                                    <th>Module Name</th>
                                    <th>Override Type</th>
                                    <th>Target Semester</th>
                                    <th style="text-align: right;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($overrides as $ov)
                                    <tr>
                                        <td><code>{{ $ov->module->module_code }}</code></td>
                                        <td style="font-weight: 600; color: var(--on-surface);">{{ $ov->module->module_name }}</td>
                                        <td>
                                            @if($ov->override_type === 'added')
                                                <span class="badge badge-success">Added Custom Module</span>
                                            @else
                                                <span class="badge badge-danger">Exempted / Removed Module</span>
                                            @endif
                                        </td>
                                        <td>{{ $ov->semester_no ? 'Semester ' . $ov->semester_no : 'N/A' }}</td>
                                        <td style="text-align: right;">
                                            <form action="{{ route('pd.remove-override', ['id' => $student->id, 'overrideId' => $ov->id]) }}" method="POST" id="remove-override-log-form-{{ $ov->id }}">
                                                @csrf
                                                <button type="submit" class="btn btn-secondary" style="padding: 0.3rem 0.6rem; font-size: 0.75rem;" id="btn-delete-override-log-{{ $ov->id }}">
                                                    Restore Default
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

        </div>

    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var scrim = document.getElementById('profile-dim-scrim');
    if (scrim) {
        scrim.addEventListener('click', function() {
            window.location.href = "{{ route('pd.dashboard', ['view' => 'students']) }}";
        });
    }
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            window.location.href = "{{ route('pd.dashboard', ['view' => 'students']) }}";
        }
    });

    // Check URL query parameters or hash to activate proper tab
    var urlParams = new URLSearchParams(window.location.search);
    var tabParam = urlParams.get('tab');
    if (tabParam === 'results' || window.location.hash === '#results') {
        switchProfileTab('results');
    } else {
        switchProfileTab('plan');
    }
});

function switchProfileTab(tabName) {
    var planContent = document.getElementById('profile-tab-content-plan');
    var resultsContent = document.getElementById('profile-tab-content-results');
    var btnPlan = document.getElementById('tab-btn-plan');
    var btnResults = document.getElementById('tab-btn-results');

    if (tabName === 'results') {
        if (planContent) planContent.style.display = 'none';
        if (resultsContent) resultsContent.style.display = 'block';
        if (btnPlan) {
            btnPlan.classList.remove('active');
            btnPlan.setAttribute('aria-selected', 'false');
        }
        if (btnResults) {
            btnResults.classList.add('active');
            btnResults.setAttribute('aria-selected', 'true');
        }
        if (history.replaceState) {
            history.replaceState(null, null, '#results');
        }
    } else {
        if (planContent) planContent.style.display = 'block';
        if (resultsContent) resultsContent.style.display = 'none';
        if (btnPlan) {
            btnPlan.classList.add('active');
            btnPlan.setAttribute('aria-selected', 'true');
        }
        if (btnResults) {
            btnResults.classList.remove('active');
            btnResults.setAttribute('aria-selected', 'false');
        }
        if (history.replaceState) {
            history.replaceState(null, null, '#plan');
        }
    }
}
window.switchProfileTab = switchProfileTab;

function setPlanDisplayMode(mode) {
    var listView = document.getElementById('study-plan-list-view');
    var matrixView = document.getElementById('simplified-study-plan-view');
    var btnList = document.getElementById('btn-view-list');
    var btnMatrix = document.getElementById('btn-view-matrix');

    if (mode === 'matrix') {
        if (listView) listView.style.display = 'none';
        if (matrixView) matrixView.style.display = 'block';
        if (btnList) btnList.classList.remove('active');
        if (btnMatrix) btnMatrix.classList.add('active');
    } else {
        if (listView) listView.style.display = 'block';
        if (matrixView) matrixView.style.display = 'none';
        if (btnList) btnList.classList.add('active');
        if (btnMatrix) btnMatrix.classList.remove('active');
    }
}
window.setPlanDisplayMode = setPlanDisplayMode;

function toggleStudyPlanEditor() {
    var editor = document.getElementById('customizable-study-plan-view');
    var btnText = document.getElementById('btn-editor-text');
    var btnIcon = document.getElementById('btn-editor-icon');
    
    if (!editor) return;
    
    if (editor.style.display === 'none' || editor.style.display === '') {
        editor.style.display = 'block';
        if (btnText) btnText.textContent = 'Close Study Plan Editor';
        if (btnIcon) btnIcon.textContent = 'close';
        editor.scrollIntoView({ behavior: 'smooth', block: 'start' });
    } else {
        editor.style.display = 'none';
        if (btnText) btnText.textContent = 'Edit Study Plan Layout';
        if (btnIcon) btnIcon.textContent = 'edit_calendar';
    }
}
window.toggleStudyPlanEditor = toggleStudyPlanEditor;

function toggleSemInput(val) {
    var wrapper = document.getElementById('sem-no-wrapper');
    var input = document.getElementById('override_semester_no');
    if (val === 'removed') {
        wrapper.style.opacity = '0.5';
        input.disabled = true;
        input.required = false;
    } else {
        wrapper.style.opacity = '1';
        input.disabled = false;
        input.required = true;
    }
}
window.toggleSemInput = toggleSemInput;

function quickSelectSemester(semNo) {
    var editor = document.getElementById('customizable-study-plan-view');
    if (editor && editor.style.display === 'none') {
        toggleStudyPlanEditor();
    }
    
    var semSelect = document.getElementById('override_semester_no');
    var actSelect = document.getElementById('override_type');
    var modSelect = document.getElementById('override_module_id');
    var form = document.getElementById('override-action-form');
    
    if (semSelect) semSelect.value = semNo;
    if (actSelect) {
        actSelect.value = 'added';
        toggleSemInput('added');
    }
    if (form) {
        form.scrollIntoView({ behavior: 'smooth', block: 'center' });
        form.style.boxShadow = '0 0 0 3px rgba(37, 99, 235, 0.4)';
        setTimeout(function() { form.style.boxShadow = ''; }, 1500);
    }
    if (modSelect) modSelect.focus();
}
window.quickSelectSemester = quickSelectSemester;
</script>
@endsection
