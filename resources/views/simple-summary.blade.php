@extends('layouts.app')

@section('title', 'Simple Role Summary')

@section('breadcrumbs')
    <li aria-current="page">Quick summary</li>
@endsection

@section('content')
@php $summaryHasGrades=auth()->user()->isStudent() && auth()->user()->academicRecords()->whereIn('source_system',['plo_api','plo_database'])->exists(); $summaryHasCredits=auth()->user()->isStudent() && auth()->user()->academicRecords()->exists(); $summaryTarget = auth()->user()->isStudent() ? auth()->user()->requiredCreditTotal() : 0; @endphp
<div style="max-width: 1000px; margin: 0 auto;">

    <!-- Top Minimal Header Bar -->
    <div style="display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
        <div>
            <div style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: var(--primary); letter-spacing: 0.5px; margin-bottom: 0.25rem;">
                Essential Overview
            </div>
            <h1 style="font-size: 1.85rem; font-weight: 800; color: var(--on-surface); letter-spacing: -0.5px;">
                Welcome, {{ $user->name }}
            </h1>
            <p class="page-subtitle" style="margin-top: 0.25rem;">
                @if($user->isStudent())
                    Your key academic standing, current semester enrollment, and degree progress.
                @elseif($user->isLecturer())
                    Your teaching records, monitored students, and active curriculum plans.
                @elseif($user->isDeanPD())
                    Department cohort numbers, master plans, and faculty credit audit metrics.
                @else
                    Core system health indicators, user counts, and direct maintenance tools.
                @endif
            </p>
        </div>

        <div>
            <a href="{{ route('dashboard') }}" class="btn btn-primary" style="padding: 0.6rem 1.15rem; font-size: 0.85rem; font-weight: 700; display: inline-flex; align-items: center; gap: 0.4rem; border-radius: var(--radius-lg);">
                <span>Open Full Management Console</span>
                <span class="material-symbols-outlined" style="font-size: 18px;">arrow_forward</span>
            </a>
        </div>
    </div>

    <!-- ROLE 1: STUDENT SIMPLE VIEW -->
    @if($user->isStudent())
        <!-- 3 Core Student Metrics -->
        <div class="grid grid-3 gap-3" style="margin-bottom: 1.75rem;">
            <!-- CGPA -->
            <div class="card stat-card" style="margin-bottom: 0; padding: 1.5rem;">
                <div class="stat-label">Cumulative CGPA</div>
                <div class="stat-value" style="color: var(--primary); font-size: 2.25rem; font-weight: 800;">
                    {{ $summaryHasGrades?number_format($cgpa, 2):'Not available yet' }}
                </div>
                <p style="font-size: 0.8rem; margin-top: 0.25rem; color: var(--on-surface-variant);">
                    Academic Standing: <strong style="color: var(--success);">Good Standing</strong>
                </p>
            </div>

            <!-- Graduation Credits -->
            <div class="card stat-card" style="margin-bottom: 0; padding: 1.5rem;">
                <div class="stat-label">Degree Graduation Credits</div>
                <div class="stat-value" style="color: {{ $summaryTarget > 0 && $totalCreditsCompleted >= $summaryTarget ? 'var(--success)' : 'var(--on-surface)' }}; font-size: 2.25rem; font-weight: 800;">
                    {{ $summaryHasCredits?$totalCreditsCompleted:'Not available yet' }} <span style="font-size: 1.15rem; color: var(--on-surface-variant); font-weight: 600;">/ {{ $summaryTarget ?: 'Not configured' }}</span>
                </div>
                <div class="progress-bar-container" style="margin-top: 0.65rem;">
                    <div class="progress-bar {{ $summaryTarget > 0 && $totalCreditsCompleted >= $summaryTarget ? 'progress-bar-success' : '' }}" style="width: {{ min(($totalCreditsCompleted / max(1, $summaryTarget)) * 100, 100) }}%;"></div>
                </div>
            </div>

            <!-- Program & Cohort -->
            <div class="card stat-card" style="margin-bottom: 0; padding: 1.5rem;">
                <div class="stat-label">Program & Cohort</div>
                <div style="font-size: 1.35rem; font-weight: 800; color: var(--on-surface); margin: 0.4rem 0;">
                    {{ $student->program_code }}
                </div>
                <p style="font-size: 0.8rem; margin: 0; color: var(--on-surface-variant);">
                    Intake: <strong>{{ $student->intake_semester }}</strong> (Sem {{ $currentSem }})
                </p>
            </div>
        </div>

        <!-- Current Enrolled Modules (Compact) -->
        <div class="card" style="padding: 1.75rem;">
            <div class="card-title" style="margin-bottom: 1rem; display: flex; align-items: center; justify-content: space-between;">
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <span class="material-symbols-outlined" style="color: var(--primary);">auto_stories</span>
                    <span>Active Modules in Progress (Semester {{ $currentSem }})</span>
                </div>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <span class="badge badge-info">{{ $currentModules->count() }} Enrolled</span>
                    <span class="card-info-wrap" title="Current course registrations, enrolled credits, and subject classifications.">
                        <span class="material-symbols-outlined card-info-icon">info</span>
                        <span class="card-info-popover">Current course registrations, enrolled credits, and subject classifications.</span>
                    </span>
                </div>
            </div>

            @if($currentModules->isEmpty())
                <p style="color: var(--on-surface-variant); font-size: 0.9rem;">No active modules recorded for this semester.</p>
            @else
                <div class="table-responsive">
                    <table style="margin-bottom: 0;">
                        <thead>
                            <tr>
                                <th>Code</th>
                                <th>Module Name</th>
                                <th style="text-align: center;">Credits</th>
                                <th>Classification</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($currentModules as $mod)
                                <tr>
                                    <td><code style="font-weight: 700; color: var(--primary);">{{ $mod->module_code }}</code></td>
                                    <td style="font-weight: 600; color: var(--on-surface);">{{ $mod->module_name }}</td>
                                    <td style="text-align: center; font-weight: 700;">{{ $mod->credit_hours }} cr</td>
                                    <td>
                                        @php
                                            $rawName = is_object($mod->classification) ? ($mod->classification->name ?? '') : (is_string($mod->classification) ? $mod->classification : '');
                                            $upper = strtoupper($rawName);
                                            
                                            if (str_contains($upper, 'CORE')) {
                                                $cleanClass = 'Core Module';
                                                $badgeStyle = 'background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe;';
                                                $dotColor = '#2563eb';
                                            } elseif (str_contains($upper, 'ELECTIVE')) {
                                                $cleanClass = 'Elective Module';
                                                $badgeStyle = 'background: #faf5ff; color: #7e22ce; border: 1px solid #e9d5ff;';
                                                $dotColor = '#9333ea';
                                            } elseif (str_contains($upper, 'COMPULSORY') || str_contains($upper, 'MPU')) {
                                                $cleanClass = 'University Compulsory (MPU)';
                                                $badgeStyle = 'background: #fff7ed; color: #c2410c; border: 1px solid #fed7aa;';
                                                $dotColor = '#ea580c';
                                            } elseif (str_contains($upper, 'DISCIPLINE') || str_contains($upper, 'SPECIALIZATION')) {
                                                $cleanClass = 'Discipline Specialization';
                                                $badgeStyle = 'background: #eef2ff; color: #4338ca; border: 1px solid #c7d2fe;';
                                                $dotColor = '#4f46e5';
                                            } elseif (str_contains($upper, 'INDUSTR') || str_contains($upper, 'TRAIN') || str_contains($upper, 'INTERN')) {
                                                $cleanClass = 'Industrial Internship';
                                                $badgeStyle = 'background: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0;';
                                                $dotColor = '#16a34a';
                                            } else {
                                                $cleanClass = !empty($rawName) ? rtrim($rawName, 's') : 'Standard Curriculum';
                                                $badgeStyle = 'background: #f8fafc; color: #475569; border: 1px solid #e2e8f0;';
                                                $dotColor = '#64748b';
                                            }
                                        @endphp
                                        <span style="{{ $badgeStyle }} font-weight: 700; font-size: 0.78rem; padding: 5px 12px; border-radius: 9999px; display: inline-flex; align-items: center; gap: 6px; letter-spacing: 0.02em; white-space: nowrap;">
                                            <span style="width: 6px; height: 6px; border-radius: 50%; background: {{ $dotColor }}; display: inline-block;"></span>
                                            <span>{{ $cleanClass }}</span>
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

    <!-- ROLE 2: LECTURER SIMPLE VIEW -->
    @elseif($user->isLecturer())
        <!-- 3 Core Lecturer Metrics -->
        <div class="grid grid-3 gap-3" style="margin-bottom: 1.75rem;">
            <div class="card stat-card" style="margin-bottom: 0; padding: 1.5rem;">
                <div class="stat-label">Total Monitored Students</div>
                <div class="stat-value" style="color: var(--primary); font-size: 2.25rem; font-weight: 800;">
                    {{ $studentCount }}
                </div>
                <p style="font-size: 0.8rem; margin-top: 0.25rem; color: var(--on-surface-variant);">Active across faculties</p>
            </div>

            <div class="card stat-card" style="margin-bottom: 0; padding: 1.5rem;">
                <div class="stat-label">Master Study Plans</div>
                <div class="stat-value" style="color: var(--primary); font-size: 2.25rem; font-weight: 800;">
                    {{ $studyPlanCount }}
                </div>
                <p style="font-size: 0.8rem; margin-top: 0.25rem; color: var(--on-surface-variant);">Curriculum tracks in database</p>
            </div>

            <div class="card stat-card" style="margin-bottom: 0; padding: 1.5rem;">
                <div class="stat-label">Access Mode</div>
                <div class="stat-value" style="color: var(--success); font-size: 1.65rem; font-weight: 800;">
                    Read-Only
                </div>
                <p style="font-size: 0.8rem; margin-top: 0.25rem; color: var(--on-surface-variant);">Academic audit access</p>
            </div>
        </div>

        <!-- Recent Curriculum Tracks Preview -->
        <div class="card" style="padding: 1.75rem;">
            <div class="card-title" style="margin-bottom: 1rem; display: flex; align-items: center; justify-content: space-between;">
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <span class="material-symbols-outlined" style="color: var(--primary);">menu_book</span>
                    <span>Curriculum Tracks Overview</span>
                </div>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <a href="{{ route('lecturer.dashboard', ['view' => 'plans']) }}" class="btn btn-secondary" style="padding: 0.35rem 0.75rem; font-size: 0.8rem; display: inline-flex; align-items: center; gap: 4px;">
                        <span>View All</span>
                        <span class="material-symbols-outlined" style="font-size: 14px;">arrow_forward</span>
                    </a>
                    <span class="card-info-wrap" title="Overview of available academic curriculum plans and syllabus structures.">
                        <span class="material-symbols-outlined card-info-icon">info</span>
                        <span class="card-info-popover">Overview of available academic curriculum plans and syllabus structures.</span>
                    </span>
                </div>
            </div>

            <div class="table-responsive">
                <table style="margin-bottom: 0;">
                    <thead>
                        <tr>
                            <th>Program</th>
                            <th>Track Name</th>
                            <th>Year</th>
                            <th style="text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recentPlans as $p)
                            <tr>
                                <td><strong style="color: var(--primary);">{{ $p->program_code }}</strong></td>
                                <td style="font-weight: 600;">{{ $p->track }}</td>
                                <td><span class="badge badge-info">{{ $p->year ?? 'General' }}</span></td>
                                <td style="text-align: right;">
                                    <a href="{{ route('lecturer.dashboard', ['view' => 'plans']) }}" class="btn btn-secondary" style="padding: 0.25rem 0.6rem; font-size: 0.75rem;">Inspect</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

    <!-- ROLE 3: DEAN / PD SIMPLE VIEW -->
    @elseif($user->isDeanPD())
        <!-- 4 Core Dean/PD Metrics -->
        <div class="grid grid-4 gap-3" style="margin-bottom: 1.75rem;">
            <div class="card stat-card" style="margin-bottom: 0; padding: 1.5rem;">
                <div class="stat-label">Programs</div>
                <div class="stat-value" style="color: var(--primary); font-size: 2rem; font-weight: 800;">
                    {{ $programCount }}
                </div>
                <p style="font-size: 0.75rem; margin-top: 0.2rem; color: var(--on-surface-variant);">Active Degree Programs</p>
            </div>

            <div class="card stat-card" style="margin-bottom: 0; padding: 1.5rem;">
                <div class="stat-label">Intake Cohorts</div>
                <div class="stat-value" style="color: var(--primary); font-size: 2rem; font-weight: 800;">
                    {{ $cohortCount }}
                </div>
                <p style="font-size: 0.75rem; margin-top: 0.2rem; color: var(--on-surface-variant);">Mapped to tracks</p>
            </div>

            <div class="card stat-card" style="margin-bottom: 0; padding: 1.5rem;">
                <div class="stat-label">Study Plans</div>
                <div class="stat-value" style="color: var(--primary); font-size: 2rem; font-weight: 800;">
                    {{ $studyPlanCount }}
                </div>
                <p style="font-size: 0.75rem; margin-top: 0.2rem; color: var(--on-surface-variant);">Curriculum tracks</p>
            </div>

            <div class="card stat-card" style="margin-bottom: 0; padding: 1.5rem;">
                <div class="stat-label">Audited Students</div>
                <div class="stat-value" style="color: var(--primary); font-size: 2rem; font-weight: 800;">
                    {{ $studentCount }}
                </div>
                <p style="font-size: 0.75rem; margin-top: 0.2rem; color: var(--on-surface-variant);">Monitored credit records</p>
            </div>
        </div>

        <!-- Fast Actions -->
        <div class="grid grid-3 gap-3">
            <a href="{{ route('pd.dashboard', ['view' => 'plans']) }}" class="card action-card" style="padding: 1.5rem; text-decoration: none;">
                <div style="display: flex; align-items: center; justify-content: space-between;">
                    <div style="font-size: 1.1rem; font-weight: 700; color: var(--on-surface); display: flex; align-items: center; gap: 0.4rem;">
                        <span class="material-symbols-outlined" style="font-size: 20px; color: var(--primary);">menu_book</span>
                        <span>Master Study Plans</span>
                    </div>
                    <span class="card-info-wrap" title="Inspect, edit, and create curriculum tracks for student cohorts.">
                        <span class="material-symbols-outlined card-info-icon">info</span>
                        <span class="card-info-popover">Inspect, edit, and create curriculum tracks for student cohorts.</span>
                    </span>
                </div>
            </a>

            <a href="{{ route('pd.dashboard', ['view' => 'duplicate']) }}" class="card action-card" style="padding: 1.5rem; text-decoration: none;">
                <div style="display: flex; align-items: center; justify-content: space-between;">
                    <div style="font-size: 1.1rem; font-weight: 700; color: var(--on-surface); display: flex; align-items: center; gap: 0.4rem;">
                        <span class="material-symbols-outlined" style="font-size: 20px; color: #6366f1;">content_copy</span>
                        <span>Duplication Engine</span>
                    </div>
                    <span class="card-info-wrap" title="1-Click clone curriculum plans to incoming intake cohorts.">
                        <span class="material-symbols-outlined card-info-icon">info</span>
                        <span class="card-info-popover">1-Click clone curriculum plans to incoming intake cohorts.</span>
                    </span>
                </div>
            </a>

            <a href="{{ route('pd.dashboard', ['view' => 'transfer']) }}" class="card action-card" style="padding: 1.5rem; text-decoration: none;">
                <div style="display: flex; align-items: center; justify-content: space-between;">
                    <div style="font-size: 1.1rem; font-weight: 700; color: var(--on-surface); display: flex; align-items: center; gap: 0.4rem;">
                        <span class="material-symbols-outlined" style="font-size: 20px; color: #0284c7;">upload_file</span>
                        <span>Credit Transfer Ingestion</span>
                    </div>
                    <span class="card-info-wrap" title="Upload CSV/Excel transfer forms for automatic credit awards.">
                        <span class="material-symbols-outlined card-info-icon">info</span>
                        <span class="card-info-popover">Upload CSV/Excel transfer forms for automatic credit awards.</span>
                    </span>
                </div>
            </a>
        </div>

    <!-- ROLE 4: ADMIN SIMPLE VIEW -->
    @else
        <!-- 4 Core Admin Metrics -->
        <div class="grid grid-4 gap-3" style="margin-bottom: 1.75rem;">
            <div class="card stat-card" style="margin-bottom: 0; padding: 1.5rem;">
                <div class="stat-label">Enrolled Students</div>
                <div class="stat-value" style="color: var(--primary); font-size: 2rem; font-weight: 800;">
                    {{ $studentCount }}
                </div>
                <p style="font-size: 0.75rem; margin-top: 0.2rem; color: var(--on-surface-variant);">Active accounts</p>
            </div>

            <div class="card stat-card" style="margin-bottom: 0; padding: 1.5rem;">
                <div class="stat-label">Academic Staff</div>
                <div class="stat-value" style="color: var(--primary); font-size: 2rem; font-weight: 800;">
                    {{ $staffCount }}
                </div>
                <p style="font-size: 0.75rem; margin-top: 0.2rem; color: var(--on-surface-variant);">Faculty & Deans</p>
            </div>

            <div class="card stat-card" style="margin-bottom: 0; padding: 1.5rem;">
                <div class="stat-label">PLO Sync Status</div>
                <div class="stat-value" style="color: var(--success); font-size: 1.5rem; font-weight: 800;">
                    {{ $ploSourceStatus['status'] === 'success' ? 'Verified' : 'Not verified' }}
                </div>
                <p style="font-size: 0.75rem; margin-top: 0.2rem; color: var(--on-surface-variant);">See the academic data source notice above</p>
            </div>

            <div class="card stat-card" style="margin-bottom: 0; padding: 1.5rem;">
                <div class="stat-label">Trashed Records</div>
                <div class="stat-value" style="color: {{ $deletedCount > 0 ? 'var(--warning)' : 'var(--on-surface-variant)' }}; font-size: 2rem; font-weight: 800;">
                    {{ $deletedCount }}
                </div>
                <p style="font-size: 0.75rem; margin-top: 0.2rem; color: var(--on-surface-variant);">Soft-deleted entries</p>
            </div>
        </div>

        <!-- 3 Fast Action Links -->
        <div class="grid grid-3 gap-3">
            <a href="{{ route('admin.dashboard', ['view' => 'students']) }}" class="card action-card" style="padding: 1.5rem; text-decoration: none;">
                <div style="display: flex; align-items: center; justify-content: space-between;">
                    <div style="font-size: 1.1rem; font-weight: 700; color: var(--on-surface); display: flex; align-items: center; gap: 0.4rem;">
                        <span class="material-symbols-outlined" style="font-size: 20px; color: var(--primary);">school</span>
                        <span>Student Directory</span>
                    </div>
                    <span class="card-info-wrap" title="Add, edit, and manage all student profiles and degree tracks.">
                        <span class="material-symbols-outlined card-info-icon">info</span>
                        <span class="card-info-popover">Add, edit, and manage all student profiles and degree tracks.</span>
                    </span>
                </div>
            </a>

            <a href="{{ route('admin.dashboard', ['view' => 'roster']) }}" class="card action-card" style="padding: 1.5rem; text-decoration: none;">
                <div style="display: flex; align-items: center; justify-content: space-between;">
                    <div style="font-size: 1.1rem; font-weight: 700; color: var(--on-surface); display: flex; align-items: center; gap: 0.4rem;">
                        <span class="material-symbols-outlined" style="font-size: 20px; color: #0284c7;">upload_file</span>
                        <span>Bulk Roster Ingestion</span>
                    </div>
                    <span class="card-info-wrap" title="Upload CSV student rosters with duplicate ID collision protection.">
                        <span class="material-symbols-outlined card-info-icon">info</span>
                        <span class="card-info-popover">Upload CSV student rosters with duplicate ID collision protection.</span>
                    </span>
                </div>
            </a>

            <a href="{{ route('admin.dashboard', ['view' => 'regulations']) }}" class="card action-card" style="padding: 1.5rem; text-decoration: none;">
                <div style="display: flex; align-items: center; justify-content: space-between;">
                    <div style="font-size: 1.1rem; font-weight: 700; color: var(--on-surface); display: flex; align-items: center; gap: 0.4rem;">
                        <span class="material-symbols-outlined" style="font-size: 20px; color: #10b981;">sync_saved_locally</span>
                        <span>MQA & PLO Sync</span>
                    </div>
                    <span class="card-info-wrap" title="1-Click sync grades and attainment with the PLO system.">
                        <span class="material-symbols-outlined card-info-icon">info</span>
                        <span class="card-info-popover">1-Click sync grades and attainment with the PLO system.</span>
                    </span>
                </div>
            </a>
        </div>
    @endif

</div>
@endsection
