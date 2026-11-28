@extends('layouts.app')

@section('title', 'Student Profile Inspection (View Only)')

@section('breadcrumbs')
    <li>
        <a href="{{ route('lecturer.dashboard') }}">Lecturer Portal</a>
        <span class="breadcrumb-separator" aria-hidden="true">/</span>
    </li>
    <li>
        <a href="{{ route('lecturer.dashboard', ['view' => 'students']) }}">Student Directory</a>
        <span class="breadcrumb-separator" aria-hidden="true">/</span>
    </li>
    <li aria-current="page">{{ $student->name }} ({{ $student->student_id }})</li>
@endsection

@section('content')

<div class="flex-between" style="margin-bottom: 1.5rem;">
    <div>
        <h1>Student Profile: {{ $student->name }}</h1>
        <p class="page-subtitle" style="margin-bottom: 0;">Student ID: <code>{{ $student->student_id }}</code> &bull; Program: {{ $student->program_code }} &bull; Category: {{ $student->student_type ?? 'Normal' }}</p>
    </div>
    <div>
        <span class="badge badge-info">View-Only Access</span>
    </div>
</div>

<div class="grid grid-2" style="margin-bottom: 2rem;">
    <div class="card">
        <div class="card-title flex-between">
            <span>Profile Overview</span>
            <span class="card-info-wrap" title="Identity, intake semester, and assigned degree track.">
                <span class="material-symbols-outlined card-info-icon">info</span>
                <span class="card-info-popover">Identity, intake semester, and assigned degree track.</span>
            </span>
        </div>
        <p><strong>Email:</strong> {{ $student->email }}</p>
        <p><strong>Intake:</strong> {{ $student->intake_semester }} ({{ $student->intake_type ?? 'Intake A' }})</p>
        <p><strong>Current Semester:</strong> Semester {{ $student->current_semester ?? 1 }}</p>
        <p><strong>Assigned Master Track:</strong> {{ $student->studyPlan ? ($student->studyPlan->program_code . ' - ' . $student->studyPlan->track) : 'Unassigned' }}</p>
    </div>

    <div class="card">
        <div class="card-title flex-between">
            <span>Academic Records Summary</span>
            <span class="card-info-wrap" title="Total module completions, credit exemptions, and passed courses.">
                <span class="material-symbols-outlined card-info-icon">info</span>
                <span class="card-info-popover">Total module completions, credit exemptions, and passed courses.</span>
            </span>
        </div>
        <p><strong>Total Completed Records:</strong> {{ $records->count() }} Modules</p>
        <p><strong>Exempted / Credit Transferred:</strong> {{ $records->where('grade', 'EX')->count() }} Modules</p>
        <p><strong>Passed Modules:</strong> {{ $records->where('is_latest_passing_attempt', true)->count() }} Modules</p>
    </div>
</div>

@php
    $intakeSemester = $student->intake_semester ?? 'Not assigned';
    $semLabels = \App\Http\Controllers\ProgramDirectorController::calculateSemesterLabels($intakeSemester);

    $semModules = [];
    for ($s = 1; $s <= 9; $s++) {
        $semModules[$s] = $activePlanModules->filter(fn($item) => ($item['semester_no'] ?? 1) == $s)->values();
    }

    $semCredits = [];
    for ($s = 1; $s <= 9; $s++) {
        $semCredits[$s] = $semModules[$s]->sum(fn($item) => $item['module']->credit_hours ?? 0);
    }

    $y1Total = $semCredits[1] + $semCredits[2] + $semCredits[3];
    $y2Total = $semCredits[4] + $semCredits[5] + $semCredits[6];
    $y3Total = $semCredits[7] + $semCredits[8] + $semCredits[9];
@endphp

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

<div class="card-title flex-between" style="margin-bottom: 1rem;">
    <div style="display: flex; align-items: center; gap: 0.5rem;">
        <span class="material-symbols-outlined" style="color: var(--primary);">grid_view</span>
        <span style="font-size: 1.1rem; font-weight: 700;">Active Study Plan & Performance Trail</span>
    </div>
    <div style="display: flex; align-items: center; gap: 0.5rem;">
        <span class="badge badge-secondary">{{ $activePlanModules->count() }} Modules</span>
        <span class="badge badge-success">{{ $activePlanModules->sum(fn($i) => $i['module']->credit_hours ?? 0) }} Total Credits</span>
        <span class="card-info-wrap" title="Visual progression map displaying completed, in-progress, and planned curriculum modules.">
            <span class="material-symbols-outlined card-info-icon">info</span>
            <span class="card-info-popover">Visual progression map displaying completed, in-progress, and planned curriculum modules.</span>
        </span>
    </div>
</div>

<!-- ========================================== -->
<!-- YEAR 1 CONTAINER (SEMESTERS 1, 2, 3)       -->
<!-- ========================================== -->
<div class="year-section-card year-1-card">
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
            <span class="year-credits-pill">{{ $y1Total }} Credits</span>
        </div>
    </div>

    <div class="matrix-sem-columns-grid">
        @for($s = 1; $s <= 3; $s++)
            @php
                $accentColor = ($s == 1) ? '#3b82f6' : (($s == 2) ? '#06b6d4' : '#3b82f6');
                $mods = $semModules[$s];
                $cTotal = $semCredits[$s];
            @endphp
            <div class="matrix-sem-column">
                <div class="matrix-sem-header" style="border-top-color: {{ $accentColor }};">
                    <div class="sem-header-title">
                        <span>{{ $semLabels[$s] ?? "Semester {$s}" }}</span>
                    </div>
                    <div class="sem-header-badge">
                        <span class="sem-badge-credits">{{ $cTotal }} Cr</span>
                    </div>
                </div>

                <div class="matrix-sem-body">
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
                        <div class="module-matrix-card {{ $catClass }}">
                            <div class="mod-card-content">
                                <div class="mod-code-row">
                                    <span class="mod-code">{{ $mod->module_code }}</span>
                                    <span class="mod-credit-badge">{{ $mod->credit_hours }} Cr</span>
                                </div>
                                <div class="mod-name">{{ $mod->module_name }}</div>
                                <div class="mod-badges-row">
                                    <span class="mod-cat-tag">{{ $mod->classification->name ?? $catLabel }}</span>
                                    
                                    @if(str_contains($item['source'], 'Credit'))
                                        <span class="mod-source-tag badge-warning" style="background: rgba(245, 158, 11, 0.15); color: #d97706;">
                                            <span class="material-symbols-outlined" style="font-size: 12px;">verified</span>
                                            EX
                                        </span>
                                    @elseif($item['source'] !== 'Master Plan')
                                        <span class="mod-source-tag badge-info" style="background: rgba(59, 130, 246, 0.15); color: #2563eb;">{{ $item['source'] }}</span>
                                    @endif

                                    @if($rec)
                                        <span class="mod-grade-badge badge-{{ $rec->grade === 'F' ? 'danger' : ($rec->grade === 'EX' ? 'info' : 'success') }}" style="font-size: 0.68rem;">
                                            {{ $rec->grade === 'EX' ? 'Exempted (EX)' : 'Grade ' . $rec->grade }}
                                        </span>
                                    @else
                                        <span class="mod-grade-badge badge-secondary" style="font-size: 0.68rem;">Pending</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="empty-sem-placeholder">
                            <span class="material-symbols-outlined" style="font-size: 20px; color: #94a3b8;">inbox</span>
                            <span>No modules in Sem {{ $s }}</span>
                        </div>
                    @endforelse
                </div>

                <div class="matrix-sem-subtotal">
                    <span>Subtotal:</span>
                    <strong>{{ $cTotal }} Credits</strong>
                </div>
            </div>
        @endfor
    </div>
</div>

<!-- ========================================== -->
<!-- YEAR 2 CONTAINER (SEMESTERS 4, 5, 6)       -->
<!-- ========================================== -->
<div class="year-section-card year-2-card">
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
            <span class="year-credits-pill">{{ $y2Total }} Credits</span>
        </div>
    </div>

    <div class="matrix-sem-columns-grid">
        @for($s = 4; $s <= 6; $s++)
            @php
                $accentColor = '#6366f1';
                $mods = $semModules[$s];
                $cTotal = $semCredits[$s];
            @endphp
            <div class="matrix-sem-column">
                <div class="matrix-sem-header" style="border-top-color: {{ $accentColor }};">
                    <div class="sem-header-title">
                        <span>{{ $semLabels[$s] ?? "Semester {$s}" }}</span>
                    </div>
                    <div class="sem-header-badge">
                        <span class="sem-badge-credits">{{ $cTotal }} Cr</span>
                    </div>
                </div>

                <div class="matrix-sem-body">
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
                        <div class="module-matrix-card {{ $catClass }}">
                            <div class="mod-card-content">
                                <div class="mod-code-row">
                                    <span class="mod-code">{{ $mod->module_code }}</span>
                                    <span class="mod-credit-badge">{{ $mod->credit_hours }} Cr</span>
                                </div>
                                <div class="mod-name">{{ $mod->module_name }}</div>
                                <div class="mod-badges-row">
                                    <span class="mod-cat-tag">{{ $mod->classification->name ?? $catLabel }}</span>
                                    
                                    @if(str_contains($item['source'], 'Credit'))
                                        <span class="mod-source-tag badge-warning" style="background: rgba(245, 158, 11, 0.15); color: #d97706;">
                                            <span class="material-symbols-outlined" style="font-size: 12px;">verified</span>
                                            EX
                                        </span>
                                    @elseif($item['source'] !== 'Master Plan')
                                        <span class="mod-source-tag badge-info" style="background: rgba(59, 130, 246, 0.15); color: #2563eb;">{{ $item['source'] }}</span>
                                    @endif

                                    @if($rec)
                                        <span class="mod-grade-badge badge-{{ $rec->grade === 'F' ? 'danger' : ($rec->grade === 'EX' ? 'info' : 'success') }}" style="font-size: 0.68rem;">
                                            {{ $rec->grade === 'EX' ? 'Exempted (EX)' : 'Grade ' . $rec->grade }}
                                        </span>
                                    @else
                                        <span class="mod-grade-badge badge-secondary" style="font-size: 0.68rem;">Pending</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="empty-sem-placeholder">
                            <span class="material-symbols-outlined" style="font-size: 20px; color: #94a3b8;">inbox</span>
                            <span>No modules in Sem {{ $s }}</span>
                        </div>
                    @endforelse
                </div>

                <div class="matrix-sem-subtotal">
                    <span>Subtotal:</span>
                    <strong>{{ $cTotal }} Credits</strong>
                </div>
            </div>
        @endfor
    </div>
</div>

<!-- ========================================== -->
<!-- YEAR 3 CONTAINER (SEMESTERS 7, 8, 9)       -->
<!-- ========================================== -->
<div class="year-section-card year-3-card">
    <div class="year-header-banner year-3-banner">
        <div class="year-header-title-group">
            <span class="material-symbols-outlined year-icon">looks_3</span>
            <div>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <div class="year-main-title">YEAR 3: Advanced & Capstone/Internship</div>
                    <span class="card-info-wrap" title="Semesters 7, 8, and 9 - Final year research projects, industry training internship, and electives.">
                        <span class="material-symbols-outlined card-info-icon" style="color: rgba(255,255,255,0.9); background: rgba(255,255,255,0.2);">info</span>
                        <span class="card-info-popover">Semesters 7, 8, and 9 - Final year research projects, industry training internship, and electives.</span>
                    </span>
                </div>
            </div>
        </div>
        <div class="year-header-badge">
            <span class="year-credits-pill">{{ $y3Total }} Credits</span>
        </div>
    </div>

    <div class="matrix-sem-columns-grid">
        @for($s = 7; $s <= 9; $s++)
            @php
                $accentColor = '#10b981';
                $mods = $semModules[$s];
                $cTotal = $semCredits[$s];
            @endphp
            <div class="matrix-sem-column">
                <div class="matrix-sem-header" style="border-top-color: {{ $accentColor }};">
                    <div class="sem-header-title">
                        <span>{{ $semLabels[$s] ?? "Semester {$s}" }}</span>
                    </div>
                    <div class="sem-header-badge">
                        <span class="sem-badge-credits">{{ $cTotal }} Cr</span>
                    </div>
                </div>

                <div class="matrix-sem-body">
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
                        <div class="module-matrix-card {{ $catClass }}">
                            <div class="mod-card-content">
                                <div class="mod-code-row">
                                    <span class="mod-code">{{ $mod->module_code }}</span>
                                    <span class="mod-credit-badge">{{ $mod->credit_hours }} Cr</span>
                                </div>
                                <div class="mod-name">{{ $mod->module_name }}</div>
                                <div class="mod-badges-row">
                                    <span class="mod-cat-tag">{{ $mod->classification->name ?? $catLabel }}</span>
                                    
                                    @if(str_contains($item['source'], 'Credit'))
                                        <span class="mod-source-tag badge-warning" style="background: rgba(245, 158, 11, 0.15); color: #d97706;">
                                            <span class="material-symbols-outlined" style="font-size: 12px;">verified</span>
                                            EX
                                        </span>
                                    @elseif($item['source'] !== 'Master Plan')
                                        <span class="mod-source-tag badge-info" style="background: rgba(59, 130, 246, 0.15); color: #2563eb;">{{ $item['source'] }}</span>
                                    @endif

                                    @if($rec)
                                        <span class="mod-grade-badge badge-{{ $rec->grade === 'F' ? 'danger' : ($rec->grade === 'EX' ? 'info' : 'success') }}" style="font-size: 0.68rem;">
                                            {{ $rec->grade === 'EX' ? 'Exempted (EX)' : 'Grade ' . $rec->grade }}
                                        </span>
                                    @else
                                        <span class="mod-grade-badge badge-secondary" style="font-size: 0.68rem;">Pending</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="empty-sem-placeholder">
                            <span class="material-symbols-outlined" style="font-size: 20px; color: #94a3b8;">inbox</span>
                            <span>No modules in Sem {{ $s }}</span>
                        </div>
                    @endforelse
                </div>

                <div class="matrix-sem-subtotal">
                    <span>Subtotal:</span>
                    <strong>{{ $cTotal }} Credits</strong>
                </div>
            </div>
        @endfor
    </div>
</div>
@endsection
