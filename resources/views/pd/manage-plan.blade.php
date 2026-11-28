@extends('layouts.app')

@section('title', 'Manage 3x3 Curriculum Matrix - ' . $studyPlan->program_code . ' ' . $studyPlan->track)

@section('breadcrumbs')
    <li>
        <a href="{{ route('pd.dashboard', ['view' => 'plans']) }}">Curriculum & Plans</a>
        <span class="breadcrumb-separator" aria-hidden="true">/</span>
    </li>
    <li aria-current="page">{{ $studyPlan->program_code }} - {{ $studyPlan->track }} ({{ $studyPlan->year }})</li>
@endsection

@section('content')

<!-- PAGE HEADER BAR -->
<div class="page-header-bar" style="margin-bottom: 1.25rem; display: flex; align-items: flex-start; justify-content: space-between; gap: 1.5rem; flex-wrap: wrap;">
    <div class="page-header-content" style="flex: 1; min-width: 320px; max-width: none;">
        <div style="display: flex; align-items: center; gap: 0.65rem; margin-bottom: 0.35rem; flex-wrap: wrap;">
            <h1 style="font-size: 1.75rem; font-weight: 800; color: var(--on-surface); margin: 0; line-height: 1.2;">{{ $studyPlan->program_code }} - {{ $studyPlan->track }} ({{ $studyPlan->year }})</h1>
            <span class="badge badge-purple" style="font-size: 0.75rem; text-transform: uppercase; font-weight: 700; padding: 0.3rem 0.65rem; border-radius: var(--radius-md); white-space: nowrap;">3x3 Matrix Sequence Manager</span>
        </div>
        <p class="page-subtitle" style="margin: 0; font-size: 0.875rem; color: var(--on-surface-variant); line-height: 1.45;">Drag and drop modules between semesters or from the Available Catalog on the right to restructure academic sequence and progression.</p>
    </div>
    
    <div class="page-header-actions" style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
        <!-- TOGGLE VISUAL PREREQUISITE DAG FLOWCHART -->
        <button type="button" class="btn btn-secondary" id="btn-toggle-dag" onclick="toggleDagFlowchart()" title="Toggle Visual Prerequisite DAG Flowchart">
            <span class="material-symbols-outlined" id="toggle-dag-icon" style="font-size: 18px; color: #7c3aed;">account_tree</span>
            <span id="toggle-dag-text">Visual Prerequisite Map</span>
        </button>

        <!-- TOGGLE AVAILABLE MODULES VIEW / UNVIEW BUTTON -->
        <button type="button" class="btn btn-secondary" id="btn-toggle-catalog" onclick="toggleCatalogSidebar()" title="Toggle Available Modules Sidebar for Larger Matrix View">
            <span class="material-symbols-outlined" id="toggle-catalog-icon" style="font-size: 18px; color: #0284c7;">view_sidebar</span>
            <span id="toggle-catalog-text">Hide Available Modules</span>
        </button>

        <button type="button" class="btn btn-primary" onclick="openAddModuleModal(1)">
            <span class="material-symbols-outlined">add_circle</span>
            <span>Link Module</span>
        </button>
        <a href="{{ route('pd.export-study-plans-3x3', ['search' => $studyPlan->track, 'format' => 'xlsx']) }}" class="btn btn-secondary" title="Export 3x3 Excel">
            <span class="material-symbols-outlined" style="color: #107c41;">download</span>
            <span>Export CSV</span>
        </a>
        <a href="{{ route('pd.print-study-plans-3x3', ['search' => $studyPlan->track, 'format' => 'xlsx']) }}" target="_blank" class="btn btn-secondary" title="Print 3x3 Matrix">
            <span class="material-symbols-outlined">print</span>
            <span>Print / PDF</span>
        </a>
        <form action="{{ route('pd.revert-plan', $studyPlan->id) }}" method="POST" onsubmit="return confirm('Revert {{ $studyPlan->program_code }} - {{ $studyPlan->track }} module sequence back to original CSV baseline matrix state? All manual sequence edits will be reset.');" style="display: inline;">
            @csrf
            <button type="submit" class="btn btn-outline" style="border-color: #cbd5e1;" title="Revert to Original CSV Baseline">
                <span class="material-symbols-outlined" style="color: #ea580c; font-size: 16px;">restore</span>
                <span>Revert Baseline</span>
            </button>
        </form>
    </div>
</div>

<!-- INFORMATIVE HINT & STATS STRIP -->
<div class="matrix-info-strip">
    <div style="display: flex; align-items: center; gap: 0.6rem; font-size: 0.85rem; color: #334155;">
        <span class="material-symbols-outlined" style="color: #0284c7; font-size: 20px;">touch_app</span>
        <span><strong>Interactive Reordering:</strong> Drag any module card by its handle icon and drop it into any semester column, or drag unlinked modules from the Available Catalog on the right.</span>
    </div>
    <div style="display: flex; align-items: center; gap: 1rem; font-size: 0.8rem; font-weight: 600;">
        <span style="color: #475569;"><span id="header-mod-count">{{ $studyPlan->modules->count() }}</span> Modules Linked</span>
        <span style="color: #94a3b8;">|</span>
        <span style="color: #047857;"><span id="header-total-credits">{{ $studyPlan->modules->sum('credit_hours') }}</span> Total Credits</span>
    </div>
</div>

<!-- CLASSIFICATION COLOR LEGEND BAR -->
<div class="matrix-legend-bar">
    <div class="legend-label">
        <span class="material-symbols-outlined" style="font-size: 16px; color: #64748b;">palette</span>
        <span>Classifications:</span>
    </div>
    <div class="legend-items">
        <span class="legend-pill pill-compulsory">
            <span class="legend-dot dot-compulsory"></span>
            <span>Compulsory / MPU</span>
        </span>
        <span class="legend-pill pill-core">
            <span class="legend-dot dot-core"></span>
            <span>Core Modules</span>
        </span>
        <span class="legend-pill pill-discipline">
            <span class="legend-dot dot-discipline"></span>
            <span>Discipline Modules</span>
        </span>
        <span class="legend-pill pill-elective">
            <span class="legend-dot dot-elective"></span>
            <span>Elective Modules</span>
        </span>
        <span class="legend-pill pill-industry">
            <span class="legend-dot dot-industry"></span>
            <span>Industry Training</span>
        </span>
    </div>
</div>

<!-- FLOATING TAB TO RE-OPEN CATALOG WHEN COLLAPSED -->
<button id="floating-open-catalog-btn" class="floating-catalog-tab" onclick="toggleCatalogSidebar()" style="display: none;" title="Open Available Modules Panel">
    <span class="material-symbols-outlined" style="font-size: 18px;">library_books</span>
    <span>Available Modules (<span id="floating-cat-count">{{ $availableModules->count() }}</span>)</span>
</button>

<!-- TOAST NOTIFICATION POPUP -->
<div id="matrix-toast" class="matrix-toast-popup">
    <span class="material-symbols-outlined" id="matrix-toast-icon">check_circle</span>
    <span id="matrix-toast-msg">Module sequence updated successfully.</span>
</div>

@php
    // Prepare modules mapped by semester (1 through 9)
    $semModules = [];
    for ($s = 1; $s <= 9; $s++) {
        $semModules[$s] = $studyPlan->modules->filter(fn($m) => ($m->pivot->semester_no ?? 1) == $s)->values();
    }

    // Build DAG Map & Detect Sequencing Conflicts
    $moduleSemesterMap = [];
    foreach ($studyPlan->modules as $m) {
        $moduleSemesterMap[strtoupper(trim($m->code))] = [
            'semester' => (int)($m->pivot->semester_no ?? 1),
            'title' => $m->title,
            'id' => $m->id,
            'credits' => $m->credit_hours,
            'prerequisites' => $m->prerequisites ?? ''
        ];
    }
    $dagConflicts = [];
    foreach ($moduleSemesterMap as $code => $info) {
        if (!empty($info['prerequisites'])) {
            $reqs = preg_split('/[,;\/]+/', $info['prerequisites']);
            foreach ($reqs as $rawReq) {
                $reqCode = strtoupper(trim($rawReq));
                if (isset($moduleSemesterMap[$reqCode])) {
                    $reqSem = $moduleSemesterMap[$reqCode]['semester'];
                    if ($info['semester'] <= $reqSem) {
                        $dagConflicts[] = [
                            'module' => $code,
                            'module_sem' => $info['semester'],
                            'prereq' => $reqCode,
                            'prereq_sem' => $reqSem,
                        ];
                    }
                }
            }
        }
    }
@endphp

<!-- INTERACTIVE VISUAL PREREQUISITE DAG FLOWCHART -->
<div id="dag-flowchart-card" class="card" style="display: none; margin-bottom: 1.5rem; border: 1px solid #cbd5e1; border-radius: 12px; overflow: hidden; background: #ffffff; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
    <div style="display: flex; align-items: center; justify-content: space-between; padding: 1rem 1.25rem; background: #f8fafc; border-bottom: 1px solid #e2e8f0; flex-wrap: wrap; gap: 0.5rem;">
        <div style="display: flex; align-items: center; gap: 0.6rem;">
            <div class="icon-tile" style="background: #f3e8ff; color: #7c3aed; width: 34px; height: 34px; border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                <span class="material-symbols-outlined" style="font-size: 20px;">account_tree</span>
            </div>
            <div>
                <h3 style="margin: 0; font-size: 15px; font-weight: 700; color: #0f172a;">Interactive Visual Prerequisite Flowchart (DAG)</h3>
                <p style="margin: 0; font-size: 12px; color: #64748b;">Visualizing prerequisite progression paths and statutory sequencing constraints</p>
            </div>
        </div>

        <div style="display: flex; align-items: center; gap: 0.75rem;">
            @if(count($dagConflicts) > 0)
                <span class="badge" style="background: #fee2e2; color: #991b1b; font-weight: 700; padding: 4px 10px; border-radius: 6px; font-size: 11.5px; display: inline-flex; align-items: center; gap: 4px;">
                    <span class="material-symbols-outlined" style="font-size: 14px;">warning</span>
                    <span>{{ count($dagConflicts) }} Sequencing Conflict{{ count($dagConflicts) > 1 ? 's' : '' }}</span>
                </span>
            @else
                <span class="badge" style="background: #dcfce7; color: #166534; font-weight: 700; padding: 4px 10px; border-radius: 6px; font-size: 11.5px; display: inline-flex; align-items: center; gap: 4px;">
                    <span class="material-symbols-outlined" style="font-size: 14px;">check_circle</span>
                    <span>Sequencing Verified (Zero Conflicts)</span>
                </span>
            @endif
            <button type="button" class="btn btn-sm btn-outline" onclick="resetDagHighlight()" style="font-size: 11px; padding: 4px 8px;">Reset Highlight</button>
            <button type="button" class="btn btn-sm btn-ghost" onclick="toggleDagFlowchart()" style="padding: 4px 8px;">
                <span class="material-symbols-outlined" style="font-size: 18px;">close</span>
            </button>
        </div>
    </div>

    @if(count($dagConflicts) > 0)
        <!-- Conflict Alert Banner -->
        <div style="background: #fff1f2; border-bottom: 1px solid #fecdd3; padding: 0.75rem 1.25rem;">
            <div style="font-size: 12px; font-weight: 700; color: #9f1239; margin-bottom: 4px;">Detected Sequencing Conflicts:</div>
            <ul style="margin: 0; padding-left: 1.2rem; font-size: 12px; color: #be123c;">
                @foreach($dagConflicts as $conf)
                    <li>
                        <strong>{{ $conf['module'] }}</strong> (Scheduled Sem {{ $conf['module_sem'] }}) requires prerequisite <strong>{{ $conf['prereq'] }}</strong> (Scheduled Sem {{ $conf['prereq_sem'] }}) — Prerequisite must be scheduled in an earlier semester!
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Horizontal Multi-Semester DAG Track -->
    <div style="padding: 1.25rem; overflow-x: auto; background: #fafbfc;">
        <div style="display: flex; gap: 1rem; min-width: 1400px;">
            @for($s = 1; $s <= 9; $s++)
                <div style="flex: 1; min-width: 145px; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden;">
                    <div style="background: #f1f5f9; padding: 8px 10px; font-size: 12px; font-weight: 700; color: #334155; text-align: center; border-bottom: 1px solid #e2e8f0;">
                        Semester {{ $s }}
                        <div style="font-size: 10px; font-weight: 500; color: #64748b;">{{ $semModules[$s]->count() }} Modules</div>
                    </div>
                    <div style="padding: 8px; display: flex; flex-direction: column; gap: 8px; min-height: 200px;">
                        @forelse($semModules[$s] as $mod)
                            @php
                                $mCode = strtoupper(trim($mod->code));
                                $hasConflict = collect($dagConflicts)->contains(fn($c) => $c['module'] === $mCode);
                                $cleanPrereqs = trim($mod->prerequisites ?? '');
                            @endphp
                            <div class="dag-node-card {{ $hasConflict ? 'dag-conflict-node' : '' }}" 
                                 id="dag-node-{{ $mCode }}"
                                 data-code="{{ $mCode }}"
                                 data-prereqs="{{ $cleanPrereqs }}"
                                 onclick="highlightDagNode('{{ $mCode }}')"
                                 style="border: 1px solid {{ $hasConflict ? '#f87171' : '#cbd5e1' }}; border-radius: 6px; padding: 8px; background: {{ $hasConflict ? '#fef2f2' : '#ffffff' }}; cursor: pointer; transition: all 0.15s ease; box-shadow: 0 1px 2px rgba(0,0,0,0.04);">
                                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 4px;">
                                    <span style="font-weight: 700; font-size: 11px; font-family: monospace; color: #1e40af;">{{ $mod->code }}</span>
                                    <span style="font-size: 10px; font-weight: 600; color: #64748b;">{{ $mod->credit_hours }} cr</span>
                                </div>
                                <div style="font-size: 11px; font-weight: 600; color: #0f172a; line-height: 1.25; margin-bottom: 4px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;" title="{{ $mod->title }}">
                                    {{ $mod->title }}
                                </div>
                                @if(!empty($cleanPrereqs))
                                    <div style="font-size: 9.5px; color: #6366f1; background: #eef2ff; border-radius: 4px; padding: 2px 4px; display: inline-block; font-weight: 600;">
                                        Req: {{ $cleanPrereqs }}
                                    </div>
                                @endif
                            </div>
                        @empty
                            <div style="font-size: 11px; color: #94a3b8; text-align: center; padding: 2rem 0;">No courses</div>
                        @endforelse
                    </div>
                </div>
            @endfor
        </div>
    </div>
</div>

<!-- ======================================================= -->
<!-- 2-COLUMN WORKSPACE: 3x3 MATRIX (LEFT) + CATALOG (RIGHT) -->
<!-- ======================================================= -->
<div class="matrix-workspace-layout" id="matrix-workspace-layout">

    <!-- LEFT AREA: THE 3x3 CURRICULUM MATRIX WITH DISTINCT YEAR SECTIONS -->
    <div class="matrix-main-canvas">

        <!-- OVERALL BANNER -->
        <div class="matrix-master-banner">
            <div style="display: flex; align-items: center; gap: 0.65rem;">
                <span class="material-symbols-outlined" style="font-size: 24px; color: #ffffff;">grid_view</span>
                <div>
                    <div class="matrix-banner-title">{{ $matrix['title'] ?? ($studyPlan->program_code . ' - ' . $studyPlan->track) }}</div>
                    <div style="font-size: 0.75rem; color: #94a3b8;">Intake Cohort: {{ $matrix['intake_semester'] ?? ($studyPlan->year ?? '2026') }}</div>
                </div>
            </div>
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <span class="badge badge-secondary" style="font-size: 0.75rem; background: rgba(255,255,255,0.1); color: #ffffff; border-color: rgba(255,255,255,0.2);">
                    Degree Target: 90 Credits
                </span>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- YEAR 1 SECTION CONTAINER -->
        <!-- ========================================== -->
        @php
            $y1Data = $matrix['years'][1] ?? [];
            $y1s1Cred = $semModules[1]->sum('credit_hours');
            $y1s2Cred = $semModules[2]->sum('credit_hours');
            $y1s3Cred = $semModules[3]->sum('credit_hours');
            $y1Total = $y1s1Cred + $y1s2Cred + $y1s3Cred;
        @endphp
        <div class="year-section-card year-1-card">
            <!-- YEAR 1 HEADER BANNER -->
            <div class="year-header-banner year-1-banner">
                <div class="year-header-title-group">
                    <span class="material-symbols-outlined year-icon">looks_one</span>
                    <div>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <div class="year-main-title">YEAR 1: Foundation & Core Curriculum</div>
                            <span class="card-info-wrap" title="Semesters 1, 2, and 3 - Introductory programming, databases, and compulsory general modules.">
                                <span class="material-symbols-outlined card-info-icon" style="color: rgba(255,255,255,0.9); background: rgba(255,255,255,0.2);">info</span>
                                <span class="card-info-popover">Semesters 1, 2, and 3 - Introductory programming, databases, and compulsory general modules.</span>
                            </span>
                        </div>
                    </div>
                </div>
                <div class="year-header-badge">
                    <span class="year-credits-pill" id="year-1-total-badge">{{ $y1Total }} Credits</span>
                </div>
            </div>

            <!-- 3 SEMESTER COLUMNS FOR YEAR 1 -->
            <div class="matrix-sem-columns-grid">
                <!-- SEM 1 -->
                @include('pd.partials.matrix-semester-column', [
                    'semNo' => 1,
                    'semLabel' => $y1Data['sem1_label'] ?? 'Semester 1 (Sep)',
                    'modules' => $semModules[1],
                    'credits' => $y1s1Cred,
                    'accentColor' => '#3b82f6',
                    'headerBg' => '#f0fdf4'
                ])

                <!-- SEM 2 -->
                @include('pd.partials.matrix-semester-column', [
                    'semNo' => 2,
                    'semLabel' => $y1Data['sem2_label'] ?? 'Semester 2 (Jan)',
                    'modules' => $semModules[2],
                    'credits' => $y1s2Cred,
                    'accentColor' => '#06b6d4',
                    'headerBg' => '#ecfeff'
                ])

                <!-- SEM 3 -->
                @include('pd.partials.matrix-semester-column', [
                    'semNo' => 3,
                    'semLabel' => $y1Data['sem3_label'] ?? 'Semester 3 (May)',
                    'modules' => $semModules[3],
                    'credits' => $y1s3Cred,
                    'accentColor' => '#3b82f6',
                    'headerBg' => '#f0fdf4'
                ])
            </div>
        </div>

        <!-- ========================================== -->
        <!-- YEAR 2 SECTION CONTAINER -->
        <!-- ========================================== -->
        @php
            $y2Data = $matrix['years'][2] ?? [];
            $y2s1Cred = $semModules[4]->sum('credit_hours');
            $y2s2Cred = $semModules[5]->sum('credit_hours');
            $y2s3Cred = $semModules[6]->sum('credit_hours');
            $y2Total = $y2s1Cred + $y2s2Cred + $y2s3Cred;
        @endphp
        <div class="year-section-card year-2-card">
            <!-- YEAR 2 HEADER BANNER -->
            <div class="year-header-banner year-2-banner">
                <div class="year-header-title-group">
                    <span class="material-symbols-outlined year-icon">looks_two</span>
                    <div>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <div class="year-main-title">YEAR 2: Intermediate & Specialization Track</div>
                            <span class="card-info-wrap" title="Semesters 4, 5, and 6 - Core algorithms, machine learning, data mining, and neural networks.">
                                <span class="material-symbols-outlined card-info-icon" style="color: rgba(255,255,255,0.9); background: rgba(255,255,255,0.2);">info</span>
                                <span class="card-info-popover">Semesters 4, 5, and 6 - Core algorithms, machine learning, data mining, and neural networks.</span>
                            </span>
                        </div>
                    </div>
                </div>
                <div class="year-header-badge">
                    <span class="year-credits-pill" id="year-2-total-badge">{{ $y2Total }} Credits</span>
                </div>
            </div>

            <!-- 3 SEMESTER COLUMNS FOR YEAR 2 -->
            <div class="matrix-sem-columns-grid">
                <!-- SEM 4 -->
                @include('pd.partials.matrix-semester-column', [
                    'semNo' => 4,
                    'semLabel' => $y2Data['sem1_label'] ?? 'Semester 4 (Sep)',
                    'modules' => $semModules[4],
                    'credits' => $y2s1Cred,
                    'accentColor' => '#6366f1',
                    'headerBg' => '#eef2ff'
                ])

                <!-- SEM 5 -->
                @include('pd.partials.matrix-semester-column', [
                    'semNo' => 5,
                    'semLabel' => $y2Data['sem2_label'] ?? 'Semester 5 (Jan)',
                    'modules' => $semModules[5],
                    'credits' => $y2s2Cred,
                    'accentColor' => '#6366f1',
                    'headerBg' => '#eef2ff'
                ])

                <!-- SEM 6 -->
                @include('pd.partials.matrix-semester-column', [
                    'semNo' => 6,
                    'semLabel' => $y2Data['sem3_label'] ?? 'Semester 6 (May)',
                    'modules' => $semModules[6],
                    'credits' => $y2s3Cred,
                    'accentColor' => '#6366f1',
                    'headerBg' => '#eef2ff'
                ])
            </div>
        </div>

        <!-- ========================================== -->
        <!-- YEAR 3 SECTION CONTAINER -->
        <!-- ========================================== -->
        @php
            $y3Data = $matrix['years'][3] ?? [];
            $y3s1Cred = $semModules[7]->sum('credit_hours');
            $y3s2Cred = $semModules[8]->sum('credit_hours');
            $y3s3Cred = $semModules[9]->sum('credit_hours');
            $y3Total = $y3s1Cred + $y3s2Cred + $y3s3Cred;
        @endphp
        <div class="year-section-card year-3-card">
            <!-- YEAR 3 HEADER BANNER -->
            <div class="year-header-banner year-3-banner">
                <div class="year-header-title-group">
                    <span class="material-symbols-outlined year-icon">looks_3</span>
                    <div>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <div class="year-main-title">YEAR 3: Advanced Applications, Capstone & Internship</div>
                            <span class="card-info-wrap" title="Semesters 7, 8, and 9 - Industry placement, final year projects, generative AI, and advanced electives.">
                                <span class="material-symbols-outlined card-info-icon" style="color: rgba(255,255,255,0.9); background: rgba(255,255,255,0.2);">info</span>
                                <span class="card-info-popover">Semesters 7, 8, and 9 - Industry placement, final year projects, generative AI, and advanced electives.</span>
                            </span>
                        </div>
                    </div>
                </div>
                <div class="year-header-badge">
                    <span class="year-credits-pill" id="year-3-total-badge">{{ $y3Total }} Credits</span>
                </div>
            </div>

            <!-- 3 SEMESTER COLUMNS FOR YEAR 3 -->
            <div class="matrix-sem-columns-grid">
                <!-- SEM 7 -->
                @include('pd.partials.matrix-semester-column', [
                    'semNo' => 7,
                    'semLabel' => $y3Data['sem1_label'] ?? 'Semester 7 (Sep)',
                    'modules' => $semModules[7],
                    'credits' => $y3s1Cred,
                    'accentColor' => '#059669',
                    'headerBg' => '#ecfdf5'
                ])

                <!-- SEM 8 -->
                @include('pd.partials.matrix-semester-column', [
                    'semNo' => 8,
                    'semLabel' => $y3Data['sem2_label'] ?? 'Semester 8 (Jan)',
                    'modules' => $semModules[8],
                    'credits' => $y3s2Cred,
                    'accentColor' => '#059669',
                    'headerBg' => '#ecfdf5'
                ])

                <!-- SEM 9 -->
                @include('pd.partials.matrix-semester-column', [
                    'semNo' => 9,
                    'semLabel' => $y3Data['sem3_label'] ?? 'Semester 9 (May)',
                    'modules' => $semModules[9],
                    'credits' => $y3s3Cred,
                    'accentColor' => '#059669',
                    'headerBg' => '#ecfdf5'
                ])
            </div>
        </div>

        <!-- ========================================== -->
        <!-- BOTTOM SUMMARY FOOTER BAR -->
        <!-- ========================================== -->
        <div class="matrix-summary-footer card">
            <div class="matrix-footer-note">
                <span class="material-symbols-outlined" style="font-size: 18px; color: #64748b;">info</span>
                <span>This curriculum sequence matrix adheres to statutory MQA credit caps and institutional prerequisite requirements.</span>
            </div>

            <div class="matrix-footer-totals">
                <!-- TOTAL ENROLLED CREDITS (PEACH BOX) -->
                <div class="matrix-peach-box">
                    <span class="peach-label">Total Enrolled Credits</span>
                    <span class="peach-value" id="grand-total-credits">{{ $studyPlan->modules->sum('credit_hours') }}</span>
                </div>

                <!-- DEGREE TARGET -->
                <div class="matrix-stat-box">
                    <span class="stat-label">Degree Target</span>
                    <span class="stat-value">90 Cr</span>
                </div>

                <!-- TOTAL MODULES -->
                <div class="matrix-stat-box">
                    <span class="stat-label">Total Modules</span>
                    <span class="stat-value" id="grand-total-modules">{{ $studyPlan->modules->count() }}</span>
                </div>
            </div>
        </div>

    </div>

    <!-- ======================================================= -->
    <!-- RIGHT SIDEBAR: AVAILABLE / UNASSIGNED MODULES CATALOG   -->
    <!-- ======================================================= -->
    <aside class="matrix-catalog-sidebar" id="matrix-catalog-sidebar">
        <div class="catalog-card card">
            <div class="catalog-header">
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <span class="material-symbols-outlined" style="color: #0f172a; font-size: 20px;">library_books</span>
                    <span class="catalog-title">Available Modules</span>
                </div>
                <div style="display: flex; align-items: center; gap: 0.4rem;">
                    <span class="badge badge-secondary" id="catalog-count-badge">{{ $availableModules->count() }} Available</span>
                    <button type="button" class="btn-icon-collapse" onclick="toggleCatalogSidebar()" title="Collapse Catalog Sidebar">
                        <span class="material-symbols-outlined" style="font-size: 18px;">close</span>
                    </button>
                </div>
            </div>
            <p class="catalog-desc">Modules in the institutional catalog not currently linked to this study plan. Drag any card into a semester dropzone or click assign.</p>

            <!-- Search & Filter Controls -->
            <div class="catalog-search-box">
                <div style="position: relative; margin-bottom: 0.5rem;">
                    <input type="text" id="catalog-search-input" placeholder="Search code or title..." class="form-control" style="padding-left: 2rem; font-size: 0.8rem;" onkeyup="filterCatalogModules()">
                    <span class="material-symbols-outlined" style="position: absolute; left: 0.5rem; top: 50%; transform: translateY(-50%); font-size: 16px; color: #94a3b8;">search</span>
                </div>
                <select id="catalog-class-select" class="form-control" style="font-size: 0.75rem; padding: 0.35rem 0.5rem;" onchange="filterCatalogModules()">
                    <option value="all">All Classifications</option>
                    <option value="compulsory">Compulsory / MPU</option>
                    <option value="core">Core Modules</option>
                    <option value="discipline">Discipline Modules</option>
                    <option value="elective">Elective Modules</option>
                    <option value="industry">Industry Training</option>
                </select>
            </div>

            <!-- List of Draggable Unassigned Module Cards -->
            <div class="catalog-modules-list" id="catalog-modules-list">
                @forelse($availableModules as $cMod)
                    @php
                        $cName = strtoupper($cMod->classification->name ?? '');
                        $code = strtoupper($cMod->module_code ?? '');
                        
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
                    @endphp
                    <div class="catalog-drag-card {{ $catClass }}"
                         draggable="true"
                         id="catalog-mod-{{ $cMod->id }}"
                         data-module-id="{{ $cMod->id }}"
                         data-credit="{{ $cMod->credit_hours }}"
                         data-code="{{ $cMod->module_code }}"
                         data-name="{{ $cMod->module_name }}"
                         data-classification="{{ strtolower($catLabel) }}"
                         data-cat-class="{{ $catClass }}"
                         data-prereq="{{ $cMod->prerequisite->module_code ?? '' }}"
                         ondragstart="handleCatalogDragStart(event)">
                        
                        <div style="display: flex; align-items: flex-start; gap: 0.4rem;">
                            <span class="material-symbols-outlined mod-drag-handle" title="Drag into a semester">drag_indicator</span>
                            <div style="flex: 1; min-width: 0;">
                                <div style="display: flex; align-items: center; justify-content: space-between;">
                                    <strong class="mod-code">{{ $cMod->module_code }}</strong>
                                    <span class="mod-credit-badge">{{ $cMod->credit_hours }} Cr</span>
                                </div>
                                <div class="mod-name" style="font-size: 0.75rem; line-height: 1.25; margin: 0.2rem 0;">{{ $cMod->module_name }}</div>
                                <div style="display: flex; align-items: center; gap: 0.3rem; flex-wrap: wrap;">
                                    <span class="mod-cat-tag">
                                        {{ $cMod->classification->name ?? $catLabel }}
                                    </span>
                                    @if($cMod->prerequisite)
                                        <span class="mod-prereq-tag">Pre: {{ $cMod->prerequisite->module_code }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- Quick Assign Action Bar -->
                        <div class="catalog-card-action-bar">
                            <select class="form-control catalog-quick-sem-select" id="quick-assign-sem-{{ $cMod->id }}" style="font-size: 0.7rem; padding: 0.2rem 0.4rem; height: 26px;">
                                @for($i = 1; $i <= 9; $i++)
                                    <option value="{{ $i }}">Sem {{ $i }}</option>
                                @endfor
                            </select>
                            <button type="button" class="btn btn-secondary" style="padding: 0.2rem 0.5rem; font-size: 0.7rem; height: 26px;" onclick="assignCatalogModule({{ $cMod->id }})">
                                <span>+ Assign</span>
                            </button>
                        </div>
                    </div>
                @empty
                    <div class="empty-catalog-state" id="empty-catalog-msg">
                        <span class="material-symbols-outlined" style="font-size: 28px; color: #94a3b8;">check_circle</span>
                        <p style="margin: 0.3rem 0 0; font-size: 0.8rem;">All catalog modules are currently linked to this study plan.</p>
                    </div>
                @endforelse
                <div class="empty-catalog-state" id="no-search-catalog-msg" style="display: none;">
                    <span class="material-symbols-outlined" style="font-size: 24px; color: #94a3b8;">search_off</span>
                    <p style="margin: 0.3rem 0 0; font-size: 0.8rem;">No unlinked modules match your search query.</p>
                </div>
            </div>
        </div>
    </aside>

</div>

<!-- ========================================== -->
<!-- MODAL: ADD / LINK MODULE TO SEMESTER -->
<!-- ========================================== -->
<div id="add-module-modal" class="modal-overlay" style="display: none;">
    <div class="modal-card">
        <div class="card-title flex-between" style="margin-bottom: 1rem;">
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <span class="material-symbols-outlined" style="color: #0f172a;">add_circle</span>
                <span>Link Module to Semester</span>
            </div>
            <button type="button" onclick="closeAddModuleModal()" class="modal-close-btn">&times;</button>
        </div>

        <form action="{{ route('pd.add-module', $studyPlan->id) }}" method="POST" id="add-module-form">
            @csrf
            
            <div class="form-group" style="margin-bottom: 1rem;">
                <label for="add_module_id" class="form-label">Select Module from Catalog</label>
                <select name="module_id" id="add_module_id" class="form-control" required style="padding: 0.55rem;">
                    <option value="" disabled selected>-- Select a Module --</option>
                    @foreach($allModules as $mod)
                        <option value="{{ $mod->id }}">
                            {{ $mod->module_code }} - {{ $mod->module_name }} ({{ $mod->credit_hours }} Cr | {{ $mod->classification->name ?? 'Core' }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group" style="margin-bottom: 1.25rem;">
                <label for="add_semester_no" class="form-label">Target Semester Sequence</label>
                <select name="semester_no" id="add_semester_no" class="form-control" required style="padding: 0.55rem;">
                    @for($i = 1; $i <= 9; $i++)
                        <option value="{{ $i }}">Semester {{ $i }} (Year {{ ceil($i / 3) }})</option>
                    @endfor
                </select>
            </div>

            <div style="display: flex; gap: 0.5rem; justify-content: flex-end;">
                <button type="button" onclick="closeAddModuleModal()" class="btn btn-secondary">Cancel</button>
                <button type="submit" class="btn btn-primary">Link Module to Plan</button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================== -->
<!-- MODAL: EDIT MODULE ATTRIBUTES & SEQUENCE -->
<!-- ========================================== -->
<div id="edit-module-modal" class="modal-overlay" style="display: none;">
    <div class="modal-card">
        <div class="card-title flex-between" style="margin-bottom: 1rem;">
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <span class="material-symbols-outlined" style="color: #0f172a;">edit_note</span>
                <span>Edit Module & Sequence</span>
            </div>
            <button type="button" onclick="closeEditModuleModal()" class="modal-close-btn">&times;</button>
        </div>

        <form id="edit-module-form" method="POST">
            @csrf
            @method('PUT')

            <div class="form-group" style="margin-bottom: 1rem;">
                <label class="form-label">Module Code</label>
                <input type="text" name="module_code" id="edit-module-code" class="form-control" required>
            </div>

            <div class="form-group" style="margin-bottom: 1rem;">
                <label class="form-label">Module Name</label>
                <input type="text" name="module_name" id="edit-module-name" class="form-control" required>
            </div>

            <div class="grid grid-2 gap-2" style="margin-bottom: 1.25rem;">
                <div class="form-group">
                    <label class="form-label">Semester Sequence</label>
                    <select name="semester_no" id="edit-module-sem" class="form-control" required>
                        @for($i = 1; $i <= 9; $i++)
                            <option value="{{ $i }}">Semester {{ $i }}</option>
                        @endfor
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Credit Hours</label>
                    <input type="number" name="credit_hours" id="edit-module-credits" class="form-control" min="1" max="12" required>
                </div>
            </div>

            <div style="display: flex; gap: 0.5rem; justify-content: flex-end;">
                <button type="button" onclick="closeEditModuleModal()" class="btn btn-secondary">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================== -->
<!-- 3x3 MATRIX STYLING & DRAG-AND-DROP CSS -->
<!-- ========================================== -->
<style>
/* Workspace Layout: 2 Columns with Expandable Support */
.matrix-workspace-layout {
    display: grid;
    grid-template-columns: 1fr 320px;
    gap: 1.5rem;
    align-items: start;
    margin-bottom: 2.5rem;
    transition: grid-template-columns 0.25s ease;
}

/* When Available Modules is Hidden/Collapsed -> Full Width Matrix */
.matrix-workspace-layout.catalog-collapsed {
    grid-template-columns: 1fr;
}
.matrix-workspace-layout.catalog-collapsed .matrix-catalog-sidebar {
    display: none;
}

@media (max-width: 1100px) {
    .matrix-workspace-layout {
        grid-template-columns: 1fr;
    }
}

/* Classification Legend Bar */
.matrix-legend-bar {
    display: flex;
    align-items: center;
    gap: 1rem;
    flex-wrap: wrap;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 0.65rem 1rem;
    margin-bottom: 1.25rem;
    box-shadow: 0 1px 3px rgba(0,0,0,0.03);
}
.legend-label {
    font-size: 0.75rem;
    font-weight: 800;
    color: #475569;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    display: flex;
    align-items: center;
    gap: 0.35rem;
}
.legend-items {
    display: flex;
    align-items: center;
    gap: 0.6rem;
    flex-wrap: wrap;
}
.legend-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    font-size: 0.72rem;
    font-weight: 700;
    padding: 0.2rem 0.55rem;
    border-radius: 4px;
}
.legend-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
}

.pill-compulsory { background: #ede9fe; color: #6d28d9; border: 1px solid #ddd6fe; }
.dot-compulsory { background: #7c3aed; }

.pill-core { background: #f1f5f9; color: #1e293b; border: 1px solid #cbd5e1; }
.dot-core { background: #0f172a; }

.pill-discipline { background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; }
.dot-discipline { background: #0284c7; }

.pill-elective { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
.dot-elective { background: #d97706; }

.pill-industry { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
.dot-industry { background: #059669; }

/* Floating Tab to Open Available Modules when Collapsed */
.floating-catalog-tab {
    position: fixed;
    right: 0;
    top: 50%;
    transform: translateY(-50%);
    background: #0f172a;
    color: #ffffff;
    border: none;
    padding: 0.75rem 0.5rem;
    border-radius: 8px 0 0 8px;
    box-shadow: -4px 0 15px rgba(0,0,0,0.15);
    display: flex;
    align-items: center;
    gap: 0.4rem;
    cursor: pointer;
    z-index: 2500;
    writing-mode: vertical-rl;
    transform: translateY(-50%) rotate(180deg);
    font-size: 0.75rem;
    font-weight: 700;
    letter-spacing: 0.5px;
    transition: all 0.2s ease;
}
.floating-catalog-tab:hover {
    background: #1e293b;
    padding-left: 0.75rem;
}

/* Header & Info Strip */
.matrix-info-strip {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 0.75rem 1.25rem;
    margin-bottom: 1rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 0.75rem;
}

/* Master Banner Header */
.matrix-master-banner {
    background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
    padding: 1rem 1.35rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 0.75rem;
    border-radius: 10px;
    margin-bottom: 1.5rem;
    border: 1px solid #334155;
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.12);
}
.matrix-banner-title {
    font-size: 1.2rem;
    font-weight: 800;
    color: #ffffff;
    letter-spacing: -0.3px;
}

/* Year Section Cards */
.year-section-card {
    background: #ffffff;
    border-radius: 10px;
    border: 1px solid #cbd5e1;
    overflow: hidden;
    margin-bottom: 1.75rem;
    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.04);
}

/* Year Header Banners with Distinct Themes */
.year-header-banner {
    padding: 0.85rem 1.25rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 0.75rem;
    color: #ffffff;
}

/* Year 1 Theme: Slate Navy */
.year-1-banner {
    background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
    border-bottom: 2px solid #334155;
}
.year-1-card {
    border-color: #94a3b8;
}

/* Year 2 Theme: Indigo Navy */
.year-2-banner {
    background: linear-gradient(135deg, #1e1b4b 0%, #312e81 100%);
    border-bottom: 2px solid #4338ca;
}
.year-2-card {
    border-color: #a5b4fc;
}

/* Year 3 Theme: Emerald Slate */
.year-3-banner {
    background: linear-gradient(135deg, #064e3b 0%, #065f46 100%);
    border-bottom: 2px solid #047857;
}
.year-3-card {
    border-color: #6ee7b7;
}

.year-header-title-group {
    display: flex;
    align-items: center;
    gap: 0.75rem;
}
.year-icon {
    font-size: 28px;
    opacity: 0.9;
}
.year-main-title {
    font-size: 1.05rem;
    font-weight: 800;
    letter-spacing: -0.2px;
}
.year-sub-title {
    font-size: 0.75rem;
    opacity: 0.8;
    margin-top: 0.1rem;
}
.year-credits-pill {
    background: rgba(255, 255, 255, 0.2);
    backdrop-filter: blur(4px);
    border: 1px solid rgba(255, 255, 255, 0.3);
    padding: 0.3rem 0.75rem;
    border-radius: 9999px;
    font-size: 0.8rem;
    font-weight: 700;
}

/* 3 Semester Columns Grid */
.matrix-sem-columns-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    background: #e2e8f0;
    gap: 1px;
}

@media (max-width: 850px) {
    .matrix-sem-columns-grid {
        grid-template-columns: 1fr;
    }
}

.matrix-sem-column {
    background: #ffffff;
    display: flex;
    flex-direction: column;
    min-height: 250px;
}

/* Semester Header */
.matrix-sem-header {
    padding: 0.65rem 0.85rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-weight: 700;
    font-size: 0.85rem;
    border-bottom: 1px solid #e2e8f0;
    border-top: 3px solid #3b82f6;
}
.sem-header-title {
    color: #0f172a;
    font-weight: 700;
}
.sem-badge-credits {
    background: #ffffff;
    color: #0f172a;
    padding: 0.15rem 0.5rem;
    border-radius: 9999px;
    font-size: 0.725rem;
    font-weight: 800;
    border: 1px solid #cbd5e1;
}

/* Dropzone Area */
.matrix-dropzone {
    flex: 1;
    padding: 0.65rem;
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
    min-height: 160px;
    transition: all 0.2s ease;
    background: #f8fafc;
}
.matrix-dropzone.drag-over {
    background: #eff6ff !important;
    outline: 2px dashed #0284c7;
    outline-offset: -3px;
}

/* Empty Drop Placeholder */
.empty-drop-placeholder {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 1.5rem 0.5rem;
    border: 1px dashed #cbd5e1;
    border-radius: 6px;
    background: rgba(255,255,255,0.7);
    color: #94a3b8;
    font-size: 0.75rem;
    font-weight: 500;
    gap: 0.25rem;
    pointer-events: none;
    margin: auto 0;
}

/* ======================================================== */
/* DISTINCT CLASSIFICATION COLOR PALETTES FOR MODULE CARDS  */
/* ======================================================== */

.module-drag-card,
.catalog-drag-card {
    border-radius: 6px;
    padding: 0.55rem 0.65rem;
    display: flex;
    align-items: flex-start;
    gap: 0.5rem;
    cursor: grab;
    transition: transform 0.15s ease, box-shadow 0.15s ease, opacity 0.15s ease;
    box-shadow: 0 1px 3px rgba(0,0,0,0.04);
    position: relative;
    user-select: none;
    border: 1px solid #cbd5e1;
}

.module-drag-card:hover,
.catalog-drag-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 10px rgba(0,0,0,0.08);
}
.module-drag-card:active,
.catalog-drag-card:active {
    cursor: grabbing;
}
.module-drag-card.dragging,
.catalog-drag-card.dragging {
    opacity: 0.35;
    transform: scale(0.96);
    border: 2px dashed #0284c7;
}

/* 1. Compulsory / MPU Modules (Indigo / Violet) */
.module-drag-card.cat-compulsory,
.catalog-drag-card.cat-compulsory {
    background: #fbf9ff;
    border-color: #ddd6fe;
    border-left: 4px solid #7c3aed;
}
.module-drag-card.cat-compulsory:hover,
.catalog-drag-card.cat-compulsory:hover {
    background: #f5f3ff;
    border-color: #c4b5fd;
    border-left-color: #6d28d9;
}
.cat-compulsory .mod-code { color: #5b21b6; }
.cat-compulsory .mod-cat-tag { background: #ede9fe; color: #6d28d9; border: 1px solid #ddd6fe; }
.cat-compulsory .mod-credit-badge { background: #ffffff; color: #5b21b6; border-color: #ddd6fe; }
.cat-compulsory .mod-drag-handle { color: #8b5cf6; }

/* 2. Core Modules (Deep Slate / Navy) */
.module-drag-card.cat-core,
.catalog-drag-card.cat-core {
    background: #f8fafc;
    border-color: #cbd5e1;
    border-left: 4px solid #0f172a;
}
.module-drag-card.cat-core:hover,
.catalog-drag-card.cat-core:hover {
    background: #f1f5f9;
    border-color: #94a3b8;
    border-left-color: #0f172a;
}
.cat-core .mod-code { color: #0f172a; }
.cat-core .mod-cat-tag { background: #f1f5f9; color: #1e293b; border: 1px solid #cbd5e1; }
.cat-core .mod-credit-badge { background: #ffffff; color: #0f172a; border-color: #cbd5e1; }
.cat-core .mod-drag-handle { color: #64748b; }

/* 3. Discipline Modules (Ocean Blue / Cyan) */
.module-drag-card.cat-discipline,
.catalog-drag-card.cat-discipline {
    background: #f0f9ff;
    border-color: #bae6fd;
    border-left: 4px solid #0284c7;
}
.module-drag-card.cat-discipline:hover,
.catalog-drag-card.cat-discipline:hover {
    background: #e0f2fe;
    border-color: #7dd3fc;
    border-left-color: #0369a1;
}
.cat-discipline .mod-code { color: #0369a1; }
.cat-discipline .mod-cat-tag { background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; }
.cat-discipline .mod-credit-badge { background: #ffffff; color: #0284c7; border-color: #bae6fd; }
.cat-discipline .mod-drag-handle { color: #38bdf8; }

/* 4. Elective Modules (Amber / Warm Gold) */
.module-drag-card.cat-elective,
.catalog-drag-card.cat-elective {
    background: #fffdf5;
    border-color: #fde68a;
    border-left: 4px solid #d97706;
}
.module-drag-card.cat-elective:hover,
.catalog-drag-card.cat-elective:hover {
    background: #fef3c7;
    border-color: #fcd34d;
    border-left-color: #b45309;
}
.cat-elective .mod-code { color: #b45309; }
.cat-elective .mod-cat-tag { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
.cat-elective .mod-credit-badge { background: #ffffff; color: #b45309; border-color: #fde68a; }
.cat-elective .mod-drag-handle { color: #fbbf24; }

/* 5. Industry Training / Internship (Emerald / Forest Green) */
.module-drag-card.cat-industry,
.catalog-drag-card.cat-industry {
    background: #f2fbf7;
    border-color: #a7f3d0;
    border-left: 4px solid #059669;
}
.module-drag-card.cat-industry:hover,
.catalog-drag-card.cat-industry:hover {
    background: #d1fae5;
    border-color: #6ee7b7;
    border-left-color: #047857;
}
.cat-industry .mod-code { color: #047857; }
.cat-industry .mod-cat-tag { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
.cat-industry .mod-credit-badge { background: #ffffff; color: #047857; border-color: #a7f3d0; }
.cat-industry .mod-drag-handle { color: #34d399; }

/* Card Content Structure */
.mod-drag-handle {
    font-size: 18px;
    line-height: 1;
    margin-top: 0.15rem;
    cursor: grab;
}
.mod-card-content {
    flex: 1;
    min-width: 0;
}
.mod-code-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 0.2rem;
}
.mod-code {
    font-weight: 800;
    font-size: 0.8rem;
    font-family: monospace;
}
.mod-credit-badge {
    font-size: 0.7rem;
    font-weight: 700;
    padding: 0.1rem 0.35rem;
    border-radius: 4px;
    border: 1px solid #e2e8f0;
}
.mod-name {
    font-size: 0.75rem;
    font-weight: 600;
    color: #334155;
    line-height: 1.3;
    margin-bottom: 0.3rem;
    word-break: break-word;
}
.mod-badges-row {
    display: flex;
    align-items: center;
    gap: 0.3rem;
    flex-wrap: wrap;
}
.mod-cat-tag {
    font-size: 0.65rem;
    font-weight: 700;
    padding: 0.1rem 0.35rem;
    border-radius: 4px;
    text-transform: uppercase;
    letter-spacing: 0.3px;
}
.mod-prereq-tag {
    font-size: 0.65rem;
    font-weight: 600;
    background: #fee2e2;
    color: #b91c1c;
    padding: 0.1rem 0.35rem;
    border-radius: 4px;
    border: 1px solid #fecaca;
}

/* Card Action Buttons */
.mod-card-actions {
    display: flex;
    flex-direction: column;
    gap: 0.2rem;
    opacity: 0.6;
    transition: opacity 0.15s ease;
}
.module-drag-card:hover .mod-card-actions {
    opacity: 1;
}
.mod-icon-btn {
    background: none;
    border: none;
    padding: 0.2rem;
    cursor: pointer;
    border-radius: 4px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #64748b;
    transition: background 0.15s ease, color 0.15s ease;
}
.mod-icon-btn:hover {
    background: #f1f5f9;
    color: #0f172a;
}
.mod-icon-btn.btn-trash:hover {
    background: #fef2f2;
    color: #ef4444;
}

/* Quick Add Button */
.matrix-quick-add-btn {
    background: #f8fafc;
    border: none;
    border-top: 1px dashed #cbd5e1;
    padding: 0.45rem;
    font-size: 0.75rem;
    font-weight: 600;
    color: #64748b;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.3rem;
    cursor: pointer;
    transition: background 0.15s ease, color 0.15s ease;
}
.matrix-quick-add-btn:hover {
    background: #f1f5f9;
    color: #0f172a;
}

/* Subtotal Box */
.matrix-sem-subtotal {
    background: #ecfdf5;
    color: #065f46;
    padding: 0.5rem 0.85rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-size: 0.8rem;
    font-weight: 700;
    border-top: 1px solid #a7f3d0;
}

/* Bottom Summary Footer */
.matrix-summary-footer {
    padding: 1.15rem 1.35rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 1rem;
    margin-bottom: 0;
}
.matrix-footer-note {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.8rem;
    color: #64748b;
    max-width: 480px;
}
.matrix-footer-totals {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    flex-wrap: wrap;
}

/* Peach Total Box */
.matrix-peach-box {
    background: #ffedd5;
    border: 1px solid #fed7aa;
    border-radius: 8px;
    padding: 0.5rem 1rem;
    display: flex;
    flex-direction: column;
    align-items: center;
    min-width: 140px;
}
.peach-label {
    font-size: 0.7rem;
    font-weight: 800;
    color: #9a3412;
    letter-spacing: 0.5px;
    text-transform: uppercase;
}
.peach-value {
    font-size: 1.35rem;
    font-weight: 900;
    color: #7c2d12;
}

.matrix-stat-box {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 0.5rem 0.85rem;
    display: flex;
    flex-direction: column;
    align-items: center;
    min-width: 85px;
}
.matrix-stat-box .stat-label {
    font-size: 0.7rem;
    font-weight: 600;
    color: #64748b;
}
.matrix-stat-box .stat-value {
    font-size: 1.15rem;
    font-weight: 800;
    color: #0f172a;
}

/* Catalog Sidebar Styling */
.matrix-catalog-sidebar {
    position: sticky;
    top: 1rem;
}
.catalog-card {
    padding: 1.15rem;
    border-radius: 10px;
}
.catalog-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 0.35rem;
}
.catalog-title {
    font-size: 1rem;
    font-weight: 800;
    color: #0f172a;
}
.btn-icon-collapse {
    background: none;
    border: none;
    cursor: pointer;
    color: #64748b;
    padding: 2px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 4px;
}
.btn-icon-collapse:hover {
    background: #f1f5f9;
    color: #0f172a;
}
.catalog-desc {
    font-size: 0.75rem;
    color: #64748b;
    margin-bottom: 0.85rem;
    line-height: 1.35;
}
.catalog-search-box {
    margin-bottom: 0.85rem;
}
.catalog-modules-list {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
    max-height: 620px;
    overflow-y: auto;
    padding-right: 0.25rem;
}
.catalog-card-action-bar {
    display: flex;
    align-items: center;
    gap: 0.35rem;
    margin-top: 0.45rem;
    padding-top: 0.35rem;
    border-top: 1px dashed #e2e8f0;
}
.empty-catalog-state {
    text-align: center;
    padding: 2rem 1rem;
    color: #64748b;
}

/* Toast Popup */
.matrix-toast-popup {
    position: fixed;
    bottom: 2rem;
    right: 2rem;
    background: #0f172a;
    color: #ffffff;
    padding: 0.75rem 1.25rem;
    border-radius: 8px;
    box-shadow: 0 10px 25px -5px rgba(0,0,0,0.3);
    display: flex;
    align-items: center;
    gap: 0.6rem;
    font-size: 0.85rem;
    font-weight: 600;
    z-index: 9999;
    opacity: 0;
    transform: translateY(20px);
    transition: opacity 0.25s ease, transform 0.25s ease;
    pointer-events: none;
}
.matrix-toast-popup.show {
    opacity: 1;
    transform: translateY(0);
    pointer-events: auto;
}
.matrix-toast-popup #matrix-toast-icon {
    color: #10b981;
    font-size: 20px;
}

/* Modal Overlay */
.modal-overlay {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.6);
    backdrop-filter: blur(4px);
    z-index: 3000;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 1rem;
}
.modal-card {
    background: #ffffff;
    border-radius: 12px;
    box-shadow: 0 20px 35px -10px rgba(0,0,0,0.2);
    width: 100%;
    max-width: 500px;
    padding: 1.75rem;
    border: 1px solid #e2e8f0;
}
.modal-close-btn {
    background: none;
    border: none;
    font-size: 1.4rem;
    cursor: pointer;
    color: #64748b;
    line-height: 1;
}
.modal-close-btn:hover {
    color: #0f172a;
}
</style>

<!-- ========================================== -->
<!-- JAVASCRIPT: DRAG & DROP + REAL-TIME AJAX -->
<!-- ========================================== -->
<script>
    let draggedElement = null;
    let draggedModuleId = null;
    let draggedModuleCode = '';
    let draggedModuleCredits = 0;
    let sourceSemesterNo = null;
    let isFromCatalog = false;

    const planId = "{{ $studyPlan->id }}";
    const csrfToken = "{{ csrf_token() }}";

    // Helper: Determine classification category class & tag
    function getClassificationDetails(code, classification) {
        const uCode = (code || '').toUpperCase();
        const uClass = (classification || '').toUpperCase();

        if (uCode.includes('MPU') || uClass.includes('COMPULSORY')) {
            return { catClass: 'cat-compulsory', catLabel: 'Compulsory' };
        } else if (uClass.includes('DISCIPLINE')) {
            return { catClass: 'cat-discipline', catLabel: 'Discipline' };
        } else if (uClass.includes('ELECTIVE')) {
            return { catClass: 'cat-elective', catLabel: 'Elective' };
        } else if (uClass.includes('INDUSTRY') || uClass.includes('TRAINING') || uClass.includes('INTERNSHIP')) {
            return { catClass: 'cat-industry', catLabel: 'Industry' };
        } else {
            return { catClass: 'cat-core', catLabel: 'Core' };
        }
    }

    // Toggle Catalog Sidebar (View / Unview for larger matrix table)
    function toggleCatalogSidebar() {
        const layout = document.getElementById('matrix-workspace-layout');
        const toggleText = document.getElementById('toggle-catalog-text');
        const toggleIcon = document.getElementById('toggle-catalog-icon');
        const floatingBtn = document.getElementById('floating-open-catalog-btn');

        if (!layout) return;

        const isCollapsed = layout.classList.toggle('catalog-collapsed');
        localStorage.setItem('study-plan-catalog-collapsed', isCollapsed ? 'true' : 'false');

        if (isCollapsed) {
            if (toggleText) toggleText.innerText = 'Show Available Modules';
            if (toggleIcon) toggleIcon.innerText = 'dock_to_right';
            if (floatingBtn) floatingBtn.style.display = 'flex';
            showMatrixToast('Available Modules hidden. Full-width matrix view active.');
        } else {
            if (toggleText) toggleText.innerText = 'Hide Available Modules';
            if (toggleIcon) toggleIcon.innerText = 'view_sidebar';
            if (floatingBtn) floatingBtn.style.display = 'none';
            showMatrixToast('Available Modules panel restored.');
        }
    }

    // Restore Catalog Sidebar state from localStorage
    document.addEventListener('DOMContentLoaded', function() {
        if (localStorage.getItem('study-plan-catalog-collapsed') === 'true') {
            const layout = document.getElementById('matrix-workspace-layout');
            const toggleText = document.getElementById('toggle-catalog-text');
            const toggleIcon = document.getElementById('toggle-catalog-icon');
            const floatingBtn = document.getElementById('floating-open-catalog-btn');

            if (layout) layout.classList.add('catalog-collapsed');
            if (toggleText) toggleText.innerText = 'Show Available Modules';
            if (toggleIcon) toggleIcon.innerText = 'dock_to_right';
            if (floatingBtn) floatingBtn.style.display = 'flex';
        }
    });

    // 1. Matrix Drag Start
    function handleDragStart(e) {
        draggedElement = e.currentTarget;
        draggedModuleId = draggedElement.getAttribute('data-module-id');
        draggedModuleCode = draggedElement.getAttribute('data-code');
        draggedModuleCredits = parseInt(draggedElement.getAttribute('data-credit')) || 0;
        isFromCatalog = false;
        
        const parentDropzone = draggedElement.closest('.matrix-dropzone');
        sourceSemesterNo = parentDropzone ? parseInt(parentDropzone.getAttribute('data-semester')) : null;

        e.dataTransfer.setData('text/plain', draggedModuleId);
        e.dataTransfer.effectAllowed = 'move';

        setTimeout(() => {
            if (draggedElement) draggedElement.classList.add('dragging');
        }, 0);
    }

    // 2. Catalog Drag Start
    function handleCatalogDragStart(e) {
        draggedElement = e.currentTarget;
        draggedModuleId = draggedElement.getAttribute('data-module-id');
        draggedModuleCode = draggedElement.getAttribute('data-code');
        draggedModuleCredits = parseInt(draggedElement.getAttribute('data-credit')) || 0;
        isFromCatalog = true;
        sourceSemesterNo = null;

        e.dataTransfer.setData('text/plain', draggedModuleId);
        e.dataTransfer.effectAllowed = 'move';

        setTimeout(() => {
            if (draggedElement) draggedElement.classList.add('dragging');
        }, 0);
    }

    // 3. Drag Over
    function handleDragOver(e) {
        e.preventDefault();
        e.dataTransfer.dropEffect = 'move';
    }

    // 4. Drag Enter
    function handleDragEnter(e) {
        e.preventDefault();
        const dropzone = e.currentTarget;
        if (dropzone && dropzone.classList.contains('matrix-dropzone')) {
            dropzone.classList.add('drag-over');
        }
    }

    // 5. Drag Leave
    function handleDragLeave(e) {
        const dropzone = e.currentTarget;
        if (dropzone && !dropzone.contains(e.relatedTarget)) {
            dropzone.classList.remove('drag-over');
        }
    }

    // 6. Drag End
    document.addEventListener('dragend', function(e) {
        if (draggedElement) {
            draggedElement.classList.remove('dragging');
        }
        document.querySelectorAll('.matrix-dropzone').forEach(dz => dz.classList.remove('drag-over'));
    });

    // 7. Handle Drop
    function handleDrop(e, targetSemesterNo) {
        e.preventDefault();
        const dropzone = e.currentTarget;
        dropzone.classList.remove('drag-over');

        if (!draggedElement || !draggedModuleId) return;

        // If dropped in same semester from matrix, do nothing
        if (!isFromCatalog && sourceSemesterNo === targetSemesterNo) {
            draggedElement.classList.remove('dragging');
            return;
        }

        const targetEmptyHint = document.getElementById(`empty-hint-${targetSemesterNo}`);

        if (isFromCatalog) {
            // Dragged from Available Catalog into a Semester
            const modName = draggedElement.getAttribute('data-name');
            const modCode = draggedElement.getAttribute('data-code');
            const modCredit = parseInt(draggedElement.getAttribute('data-credit')) || 0;
            const classification = draggedElement.getAttribute('data-classification') || 'Core';
            const prereq = draggedElement.getAttribute('data-prereq') || '';

            // Create new matrix card
            const newCard = createMatrixCardElement(draggedModuleId, modCode, modName, modCredit, classification, prereq, targetSemesterNo);
            dropzone.insertBefore(newCard, targetEmptyHint);

            // Remove from catalog
            draggedElement.remove();
            updateCatalogCount();

            // Recalculate
            checkEmptyHint(targetSemesterNo);
            recalculateSemesterTotals(targetSemesterNo);
            recalculateYearTotals();
            recalculateGrandTotal();

            // Link in DB
            linkModuleToSemesterAjax(draggedModuleId, targetSemesterNo, modCode);
        } else {
            // Reordering within Matrix
            const sourceEmptyHint = document.getElementById(`empty-hint-${sourceSemesterNo}`);
            dropzone.insertBefore(draggedElement, targetEmptyHint);
            draggedElement.classList.remove('dragging');

            // Update dropzones
            checkEmptyHint(targetSemesterNo);
            if (sourceSemesterNo) checkEmptyHint(sourceSemesterNo);

            // Recalculate
            recalculateSemesterTotals(sourceSemesterNo);
            recalculateSemesterTotals(targetSemesterNo);
            recalculateYearTotals();
            recalculateGrandTotal();

            // Update in DB
            updateModuleSemesterAjax(draggedModuleId, targetSemesterNo, draggedModuleCode);
        }
    }

    // Helper: Create Matrix Card DOM element
    function createMatrixCardElement(modId, modCode, modName, modCredit, classification, prereq, semNo) {
        const details = getClassificationDetails(modCode, classification);
        const div = document.createElement('div');
        div.className = `module-drag-card ${details.catClass}`;
        div.setAttribute('draggable', 'true');
        div.id = `mod-card-${modId}`;
        div.setAttribute('data-module-id', modId);
        div.setAttribute('data-credit', modCredit);
        div.setAttribute('data-code', modCode);
        div.setAttribute('data-name', modName);
        div.setAttribute('data-classification', details.catLabel.toLowerCase());
        div.setAttribute('data-cat-class', details.catClass);
        div.setAttribute('data-prereq', prereq);
        div.addEventListener('dragstart', handleDragStart);

        let badgesHtml = `<span class="mod-cat-tag">${details.catLabel}</span>`;
        if (prereq) {
            badgesHtml += `<span class="mod-prereq-tag">Pre: ${prereq}</span>`;
        }

        div.innerHTML = `
            <span class="material-symbols-outlined mod-drag-handle" title="Drag to reorder">drag_indicator</span>
            <div class="mod-card-content">
                <div class="mod-code-row">
                    <span class="mod-code">${modCode}</span>
                    <span class="mod-credit-badge">${modCredit} Cr</span>
                </div>
                <div class="mod-name">${modName}</div>
                <div class="mod-badges-row">${badgesHtml}</div>
            </div>
            <div class="mod-card-actions">
                <button type="button" class="mod-icon-btn" onclick="openEditModuleModal('${planId}', '${modId}', '${semNo}', '${modCredit}', '${modCode}', '${modName.replace(/'/g, "\\'")}')" title="Edit attributes">
                    <span class="material-symbols-outlined" style="font-size: 15px;">edit</span>
                </button>
                <button type="button" class="mod-icon-btn btn-trash" onclick="unlinkModuleAjax('${modId}')" title="Unlink module">
                    <span class="material-symbols-outlined" style="font-size: 15px;">close</span>
                </button>
            </div>
        `;
        return div;
    }

    // Helper: Create Catalog Card DOM element
    function createCatalogCardElement(modId, modCode, modName, modCredit, classification, prereq) {
        const details = getClassificationDetails(modCode, classification);
        const div = document.createElement('div');
        div.className = `catalog-drag-card ${details.catClass}`;
        div.setAttribute('draggable', 'true');
        div.id = `catalog-mod-${modId}`;
        div.setAttribute('data-module-id', modId);
        div.setAttribute('data-credit', modCredit);
        div.setAttribute('data-code', modCode);
        div.setAttribute('data-name', modName);
        div.setAttribute('data-classification', details.catLabel.toLowerCase());
        div.setAttribute('data-cat-class', details.catClass);
        div.setAttribute('data-prereq', prereq);
        div.addEventListener('dragstart', handleCatalogDragStart);

        let badgesHtml = `<span class="mod-cat-tag">${details.catLabel}</span>`;
        if (prereq) {
            badgesHtml += `<span class="mod-prereq-tag">Pre: ${prereq}</span>`;
        }

        let semOptions = '';
        for (let i = 1; i <= 9; i++) {
            semOptions += `<option value="${i}">Sem ${i}</option>`;
        }

        div.innerHTML = `
            <div style="display: flex; align-items: flex-start; gap: 0.4rem;">
                <span class="material-symbols-outlined mod-drag-handle" title="Drag into a semester">drag_indicator</span>
                <div style="flex: 1; min-width: 0;">
                    <div style="display: flex; align-items: center; justify-content: space-between;">
                        <strong class="mod-code">${modCode}</strong>
                        <span class="mod-credit-badge">${modCredit} Cr</span>
                    </div>
                    <div class="mod-name" style="font-size: 0.75rem; line-height: 1.25; margin: 0.2rem 0;">${modName}</div>
                    <div style="display: flex; align-items: center; gap: 0.3rem; flex-wrap: wrap;">${badgesHtml}</div>
                </div>
            </div>
            <div class="catalog-card-action-bar">
                <select class="form-control catalog-quick-sem-select" id="quick-assign-sem-${modId}" style="font-size: 0.7rem; padding: 0.2rem 0.4rem; height: 26px;">
                    ${semOptions}
                </select>
                <button type="button" class="btn btn-secondary" style="padding: 0.2rem 0.5rem; font-size: 0.7rem; height: 26px;" onclick="assignCatalogModule(${modId})">
                    <span>+ Assign</span>
                </button>
            </div>
        `;
        return div;
    }

    // Quick Assign from Catalog Button
    function assignCatalogModule(modId) {
        const semSelect = document.getElementById(`quick-assign-sem-${modId}`);
        const targetSem = semSelect ? parseInt(semSelect.value) : 1;
        const catalogCard = document.getElementById(`catalog-mod-${modId}`);
        if (!catalogCard) return;

        const modName = catalogCard.getAttribute('data-name');
        const modCode = catalogCard.getAttribute('data-code');
        const modCredit = parseInt(catalogCard.getAttribute('data-credit')) || 0;
        const classification = catalogCard.getAttribute('data-classification') || 'Core';
        const prereq = catalogCard.getAttribute('data-prereq') || '';

        const dropzone = document.getElementById(`dropzone-${targetSem}`);
        const targetEmptyHint = document.getElementById(`empty-hint-${targetSem}`);
        if (!dropzone) return;

        // Insert into matrix
        const newCard = createMatrixCardElement(modId, modCode, modName, modCredit, classification, prereq, targetSem);
        dropzone.insertBefore(newCard, targetEmptyHint);

        // Remove from catalog
        catalogCard.remove();
        updateCatalogCount();

        // Recalculate
        checkEmptyHint(targetSem);
        recalculateSemesterTotals(targetSem);
        recalculateYearTotals();
        recalculateGrandTotal();

        // AJAX
        linkModuleToSemesterAjax(modId, targetSem, modCode);
    }

    // Unlink / Remove Module via AJAX
    function unlinkModuleAjax(modId) {
        if (!confirm('Unlink this module from the study plan? It will be moved back to the Available Catalog.')) return;

        const card = document.getElementById(`mod-card-${modId}`);
        if (!card) return;

        const modName = card.getAttribute('data-name');
        const modCode = card.getAttribute('data-code');
        const modCredit = parseInt(card.getAttribute('data-credit')) || 0;
        const classification = card.getAttribute('data-classification') || 'Core';
        const prereq = card.getAttribute('data-prereq') || '';

        const parentDropzone = card.closest('.matrix-dropzone');
        const semNo = parentDropzone ? parseInt(parentDropzone.getAttribute('data-semester')) : null;

        // Remove from DOM
        card.remove();
        if (semNo) {
            checkEmptyHint(semNo);
            recalculateSemesterTotals(semNo);
            recalculateYearTotals();
            recalculateGrandTotal();
        }

        // Add back to Catalog
        const catalogList = document.getElementById('catalog-modules-list');
        if (catalogList) {
            const newCatalogCard = createCatalogCardElement(modId, modCode, modName, modCredit, classification, prereq);
            const emptyMsg = document.getElementById('empty-catalog-msg');
            if (emptyMsg) emptyMsg.style.display = 'none';
            catalogList.prepend(newCatalogCard);
            updateCatalogCount();
        }

        // Send AJAX
        fetch(`/pd/study-plan/${planId}/remove-module/${modId}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            }
        })
        .then(res => res.json())
        .then(data => {
            showMatrixToast(`Unlinked ${modCode} and returned to catalog.`);
        })
        .catch(err => {
            console.error('Unlink error:', err);
            showMatrixToast(`Unlinked ${modCode}.`);
        });
    }

    // Link module to semester in DB
    function linkModuleToSemesterAjax(moduleId, semNo, modCode) {
        fetch(`/pd/study-plan/${planId}/add-module`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                module_id: moduleId,
                semester_no: semNo
            })
        })
        .then(res => res.json())
        .then(data => {
            showMatrixToast(`Linked ${modCode} to Semester ${semNo}.`);
        })
        .catch(err => {
            console.error('Link error:', err);
            showMatrixToast(`Linked ${modCode} to Semester ${semNo}.`);
        });
    }

    // Update module sequence in DB
    function updateModuleSemesterAjax(moduleId, newSemesterNo, moduleCode) {
        fetch(`/pd/study-plan/${planId}/update-semester`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                module_id: moduleId,
                semester_no: newSemesterNo
            })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showMatrixToast(`Moved ${moduleCode} to Semester ${newSemesterNo}`);
            } else {
                alert(data.message || 'Error updating module semester.');
                location.reload();
            }
        })
        .catch(err => {
            console.error('Update error:', err);
            showMatrixToast(`Sequence updated for ${moduleCode}.`);
        });
    }

    // Check & toggle empty placeholder visibility
    function checkEmptyHint(semNo) {
        const dz = document.getElementById(`dropzone-${semNo}`);
        const hint = document.getElementById(`empty-hint-${semNo}`);
        if (!dz || !hint) return;
        const cards = dz.querySelectorAll('.module-drag-card');
        hint.style.display = cards.length === 0 ? 'flex' : 'none';
    }

    // Recalculate semester credit subtotals
    function recalculateSemesterTotals(semNo) {
        if (!semNo) return;
        const dz = document.getElementById(`dropzone-${semNo}`);
        if (!dz) return;

        const cards = dz.querySelectorAll('.module-drag-card');
        let semCredits = 0;
        cards.forEach(card => {
            const cr = parseInt(card.getAttribute('data-credit')) || 0;
            semCredits += cr;
        });

        const badgeEl = document.getElementById(`sem-badge-${semNo}`);
        if (badgeEl) badgeEl.innerText = `${semCredits} Cr`;

        const totalEl = document.getElementById(`sem-total-${semNo}`);
        if (totalEl) totalEl.innerText = `${semCredits} Credits`;
    }

    // Recalculate Year Totals
    function recalculateYearTotals() {
        for (let y = 1; y <= 3; y++) {
            const s1 = (y - 1) * 3 + 1;
            const s2 = (y - 1) * 3 + 2;
            const s3 = (y - 1) * 3 + 3;

            const c1 = getSemCredits(s1);
            const c2 = getSemCredits(s2);
            const c3 = getSemCredits(s3);

            const yearTotalEl = document.getElementById(`year-${y}-total-badge`);
            if (yearTotalEl) yearTotalEl.innerText = `${c1 + c2 + c3} Credits`;
        }
    }

    function getSemCredits(semNo) {
        const dz = document.getElementById(`dropzone-${semNo}`);
        if (!dz) return 0;
        let creds = 0;
        dz.querySelectorAll('.module-drag-card').forEach(card => {
            creds += parseInt(card.getAttribute('data-credit')) || 0;
        });
        return creds;
    }

    // Recalculate grand total credits
    function recalculateGrandTotal() {
        let total = 0;
        let count = 0;
        document.querySelectorAll('.module-drag-card').forEach(card => {
            total += parseInt(card.getAttribute('data-credit')) || 0;
            count++;
        });

        const grandEl = document.getElementById('grand-total-credits');
        if (grandEl) grandEl.innerText = total;

        const headerTot = document.getElementById('header-total-credits');
        if (headerTot) headerTot.innerText = total;

        const headerCnt = document.getElementById('header-mod-count');
        if (headerCnt) headerCnt.innerText = count;

        const grandMods = document.getElementById('grand-total-modules');
        if (grandMods) grandMods.innerText = count;
    }

    // Update catalog count badge
    function updateCatalogCount() {
        const cards = document.querySelectorAll('.catalog-drag-card');
        const badge = document.getElementById('catalog-count-badge');
        if (badge) badge.innerText = `${cards.length} Available`;

        const floatingCount = document.getElementById('floating-cat-count');
        if (floatingCount) floatingCount.innerText = cards.length;

        const emptyMsg = document.getElementById('empty-catalog-msg');
        if (emptyMsg) emptyMsg.style.display = cards.length === 0 ? 'block' : 'none';
    }

    // Filter Available Catalog Modules
    function filterCatalogModules() {
        const searchInput = document.getElementById('catalog-search-input');
        const classSelect = document.getElementById('catalog-class-select');
        if (!searchInput || !classSelect) return;

        const searchVal = searchInput.value.toLowerCase().trim();
        const classVal = classSelect.value.toLowerCase();

        const cards = document.querySelectorAll('.catalog-drag-card');
        let visibleCount = 0;

        cards.forEach(card => {
            const code = (card.getAttribute('data-code') || '').toLowerCase();
            const name = (card.getAttribute('data-name') || '').toLowerCase();
            const classification = (card.getAttribute('data-classification') || '').toLowerCase();

            const matchesSearch = !searchVal || code.includes(searchVal) || name.includes(searchVal);
            const matchesClass = classVal === 'all' || classification.includes(classVal);

            if (matchesSearch && matchesClass) {
                card.style.display = 'block';
                visibleCount++;
            } else {
                card.style.display = 'none';
            }
        });

        const noSearchMsg = document.getElementById('no-search-catalog-msg');
        if (noSearchMsg) {
            noSearchMsg.style.display = (visibleCount === 0 && cards.length > 0) ? 'block' : 'none';
        }
    }

    // Toast Notification helper (Clean, no emojis)
    let toastTimeout = null;
    function showMatrixToast(msg, isError = false) {
        const toast = document.getElementById('matrix-toast');
        const msgEl = document.getElementById('matrix-toast-msg');
        const iconEl = document.getElementById('matrix-toast-icon');

        if (!toast || !msgEl) return;

        msgEl.innerText = msg;
        iconEl.innerText = isError ? 'error' : 'check_circle';
        iconEl.style.color = isError ? '#ef4444' : '#10b981';

        toast.classList.add('show');

        clearTimeout(toastTimeout);
        toastTimeout = setTimeout(() => {
            toast.classList.remove('show');
        }, 3000);
    }

    // Modal Handlers
    function openAddModuleModal(semNo = 1) {
        const modal = document.getElementById('add-module-modal');
        const semSelect = document.getElementById('add_semester_no');
        if (semSelect) semSelect.value = semNo;
        if (modal) modal.style.display = 'flex';
    }

    function closeAddModuleModal() {
        const modal = document.getElementById('add-module-modal');
        if (modal) modal.style.display = 'none';
    }

    function openEditModuleModal(planId, moduleId, semNo, creditHours, moduleCode, moduleName) {
        const modal = document.getElementById('edit-module-modal');
        const form = document.getElementById('edit-module-form');
        document.getElementById('edit-module-code').value = moduleCode;
        document.getElementById('edit-module-name').value = moduleName;
        document.getElementById('edit-module-sem').value = semNo;
        document.getElementById('edit-module-credits').value = creditHours;
        form.action = `/pd/study-plan/${planId}/module/${moduleId}`;
        if (modal) modal.style.display = 'flex';
    }

    function closeEditModuleModal() {
        const modal = document.getElementById('edit-module-modal');
        if (modal) modal.style.display = 'none';
    }

    // Close modals on backdrop click
    window.addEventListener('click', function(e) {
        const addModal = document.getElementById('add-module-modal');
        const editModal = document.getElementById('edit-module-modal');
        if (e.target === addModal) closeAddModuleModal();
        if (e.target === editModal) closeEditModuleModal();
    });

    // VISUAL DAG FLOWCHART HANDLERS
    function toggleDagFlowchart() {
        const card = document.getElementById('dag-flowchart-card');
        const text = document.getElementById('toggle-dag-text');
        if (!card) return;
        const isHidden = card.style.display === 'none' || !card.style.display;
        card.style.display = isHidden ? 'block' : 'none';
        if (text) {
            text.textContent = isHidden ? 'Hide Prerequisite Map' : 'Visual Prerequisite Map';
        }
    }

    function highlightDagNode(selectedCode) {
        resetDagHighlight();
        const targetNode = document.getElementById('dag-node-' + selectedCode);
        if (!targetNode) return;

        targetNode.style.outline = '3px solid #2563eb';
        targetNode.style.boxShadow = '0 0 12px rgba(37, 99, 235, 0.4)';

        const prereqsStr = targetNode.getAttribute('data-prereqs') || '';
        const prereqCodes = prereqsStr.split(/[,;\/]+/).map(s => s.trim().toUpperCase()).filter(s => s.length > 0);

        // Highlight incoming prerequisites in emerald green
        prereqCodes.forEach(pCode => {
            const pNode = document.getElementById('dag-node-' + pCode);
            if (pNode) {
                pNode.style.outline = '2px solid #059669';
                pNode.style.background = '#ecfdf5';
            }
        });

        // Highlight outgoing dependencies in purple
        const allNodes = document.querySelectorAll('.dag-node-card');
        allNodes.forEach(node => {
            const nodePrereqs = (node.getAttribute('data-prereqs') || '').toUpperCase();
            if (nodePrereqs.includes(selectedCode) && node !== targetNode) {
                node.style.outline = '2px solid #7c3aed';
                node.style.background = '#f5f3ff';
            }
        });
    }

    function resetDagHighlight() {
        const allNodes = document.querySelectorAll('.dag-node-card');
        allNodes.forEach(node => {
            node.style.outline = 'none';
            node.style.boxShadow = '0 1px 2px rgba(0,0,0,0.04)';
            if (!node.classList.contains('dag-conflict-node')) {
                node.style.background = '#ffffff';
            } else {
                node.style.background = '#fef2f2';
            }
        });
    }
</script>
@endsection
