@extends('layouts.app')

@section('title', 'Dean Dashboard')

@section('content')
@php
    $view = request('view', 'overview');
@endphp

<!-- CONTEXTUAL BREADCRUMBS -->
<nav class="breadcrumb">
    <a href="{{ route('dean.dashboard') }}">Dean of Faculty</a>
    <span class="material-symbols-outlined" style="font-size: 14px;">chevron_right</span>
    @if($view === 'overview')
        <span class="breadcrumb-active">Faculty Analytics & Overview</span>
    @elseif($view === 'approvals')
        <span class="breadcrumb-active">Special Status & CT Approvals Queue</span>
    @elseif($view === 'students')
        <span class="breadcrumb-active">Student Academic Directory</span>
    @endif
</nav>

<!-- DYNAMIC PAGE HEADER -->
<div class="page-header-bar">
    <div class="page-header-content">
        @if($view === 'overview')
            <h1>Dean Faculty Analytics & Approvals Hub</h1>
            <p class="page-subtitle">Monitor faculty-wide student performance metrics, module failure rates, and review special status endorsement requests.</p>
        @elseif($view === 'approvals')
            <h1>Special Status & Credit Transfer Approvals Queue</h1>
            <p class="page-subtitle">Review, audit, and endorse incoming Credit Transfer, International, Exchange, and Direct Entry student applications.</p>
        @elseif($view === 'students')
            <h1>Student Academic Directory</h1>
            <p class="page-subtitle">Search and inspect view-only transcript audits and statutory MQA graduation eligibility across student cohorts.</p>
        @endif
    </div>

    <div class="page-header-actions">
        @if($view === 'overview' && isset($pendingApprovalsCount) && $pendingApprovalsCount > 0)
            <a href="{{ route('dean.dashboard', ['view' => 'approvals']) }}" class="btn btn-primary" style="display: inline-flex; align-items: center; gap: 0.4rem;">
                <span class="material-symbols-outlined">pending_actions</span>
                <span>Review Pending ({{ $pendingApprovalsCount }})</span>
            </a>
        @endif
        <a href="{{ route('pd.dashboard') }}" class="btn btn-secondary" style="display: inline-flex; align-items: center; gap: 0.4rem;">
            <span class="material-symbols-outlined">domain</span>
            <span>Switch to PD View</span>
        </a>
    </div>
</div>

<!-- PERSISTENT SUB-NAVIGATION TABS (SEGMENTED PILL) -->
<div class="dashboard-tabs" style="margin-bottom: 1.5rem;">
    <a href="{{ route('dean.dashboard', ['view' => 'overview']) }}" class="dashboard-tab {{ $view === 'overview' ? 'active' : '' }}">
        <span class="material-symbols-outlined">analytics</span>
        <span>Faculty Analytics</span>
    </a>
    <a href="{{ route('dean.dashboard', ['view' => 'approvals']) }}" class="dashboard-tab {{ $view === 'approvals' ? 'active' : '' }}" style="position: relative;">
        <span class="material-symbols-outlined">rule_settings</span>
        <span>Special Status Approvals</span>
        @if(isset($pendingApprovalsCount) && $pendingApprovalsCount > 0)
            <span class="badge badge-warning" style="border-radius: 9999px; font-size: 0.72rem; padding: 0.15rem 0.5rem; margin-left: 0.35rem; font-weight: 800;">{{ $pendingApprovalsCount }}</span>
        @endif
    </a>
    <a href="{{ route('dean.dashboard', ['view' => 'students']) }}" class="dashboard-tab {{ $view === 'students' ? 'active' : '' }}">
        <span class="material-symbols-outlined">person_search</span>
        <span>Student Directory</span>
    </a>
</div>

<!-- ========================================== -->
<!-- VIEW 1: FACULTY OVERVIEW & ANALYTICS       -->
<!-- ========================================== -->
@if($view === 'overview')
    @if(isset($pendingApprovalsCount) && $pendingApprovalsCount > 0)
        @php
            $pendingBreakdown = isset($specialStatusApplications) ? $specialStatusApplications->groupBy('category')->map(function($apps, $catName) {
                return [
                    'category' => $catName,
                    'pending' => $apps->filter(fn($a) => $a['status'] === 'pending')->count(),
                ];
            })->filter(fn($r) => $r['pending'] > 0)->sortByDesc('pending') : collect();
        @endphp
        <!-- Executive Pending Approvals Docket Card -->
        <div class="card" style="margin-bottom: 1.75rem; border: 1px solid var(--outline); box-shadow: 0 1px 3px rgba(0,0,0,0.04); padding: 0; overflow: hidden; background: #ffffff; border-radius: var(--radius-lg);">
            <!-- Header Bar -->
            <div style="padding: 1.1rem 1.5rem; background: #fafbfc; border-bottom: 1px solid var(--outline); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
                <div style="display: flex; align-items: center; gap: 0.85rem;">
                    <div style="width: 38px; height: 38px; border-radius: var(--radius-md); background: rgba(245, 158, 11, 0.12); color: #d97706; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <span class="material-symbols-outlined" style="font-size: 22px;">pending_actions</span>
                    </div>
                    <div>
                        <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                            <h3 style="font-size: 1rem; font-weight: 800; color: var(--on-surface); margin: 0; line-height: 1.2;">Special Status Applications Awaiting Review</h3>
                            <span class="badge badge-warning" style="font-size: 0.7rem; font-weight: 800; padding: 0.15rem 0.5rem;">{{ $pendingApprovalsCount }} Pending</span>
                        </div>
                        <p style="font-size: 0.8rem; color: var(--on-surface-variant); margin: 0.2rem 0 0 0;">
                            Special status students require faculty executive sign-off before entering the active student directory.
                        </p>
                    </div>
                </div>
                <a href="{{ route('dean.dashboard', ['view' => 'approvals']) }}" class="btn btn-primary" style="padding: 0.45rem 0.95rem; font-size: 0.8rem; font-weight: 700; display: inline-flex; align-items: center; gap: 0.4rem;">
                    <span>Open Approvals Queue</span>
                    <span class="material-symbols-outlined" style="font-size: 16px;">arrow_forward</span>
                </a>
            </div>

            <!-- Crisp Data Table (Category, Count, Action) -->
            <div class="table-responsive" style="border: none; border-radius: 0; box-shadow: none; overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; font-size: 0.85rem;">
                    <thead>
                        <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                            <th style="padding: 0.75rem 1.5rem; text-align: left; font-size: 0.725rem; font-weight: 700; text-transform: uppercase; color: #475569; letter-spacing: 0.05em;">Applicant Category</th>
                            <th style="padding: 0.75rem 1.5rem; text-align: center; font-size: 0.725rem; font-weight: 700; text-transform: uppercase; color: #475569; letter-spacing: 0.05em; width: 220px;">Awaiting Review</th>
                            <th style="padding: 0.75rem 1.5rem; text-align: right; font-size: 0.725rem; font-weight: 700; text-transform: uppercase; color: #475569; letter-spacing: 0.05em; width: 140px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($pendingBreakdown as $row)
                            <tr style="border-bottom: 1px solid #f1f5f9; transition: background 0.15s ease; cursor: pointer;" 
                                onclick="window.location.href='{{ route('dean.dashboard', ['view' => 'approvals', 'category' => $row['category']]) }}'"
                                onmouseover="this.style.background='#f8fafc'" 
                                onmouseout="this.style.background='#ffffff'">
                                <td style="padding: 0.85rem 1.5rem; font-weight: 700; vertical-align: middle;">
                                    @if(str_contains($row['category'], 'Credit Transfer'))
                                        <div style="display: flex; align-items: center; gap: 0.45rem;">
                                            <span class="material-symbols-outlined" style="font-size: 17px; color: #d97706;">sync_alt</span>
                                            <span class="badge badge-warning" style="font-size: 0.75rem; font-weight: 700;">Credit Transfer</span>
                                        </div>
                                    @elseif(str_contains($row['category'], 'International'))
                                        <div style="display: flex; align-items: center; gap: 0.45rem;">
                                            <span class="material-symbols-outlined" style="font-size: 17px; color: #7c3aed;">public</span>
                                            <span class="badge badge-purple" style="font-size: 0.75rem; font-weight: 700;">International</span>
                                        </div>
                                    @elseif(str_contains($row['category'], 'Exchange'))
                                        <div style="display: flex; align-items: center; gap: 0.45rem;">
                                            <span class="material-symbols-outlined" style="font-size: 17px; color: #0284c7;">swap_horiz</span>
                                            <span class="badge badge-info" style="font-size: 0.75rem; font-weight: 700;">Exchange Student</span>
                                        </div>
                                    @elseif(str_contains($row['category'], 'Direct Entry'))
                                        <div style="display: flex; align-items: center; gap: 0.45rem;">
                                            <span class="material-symbols-outlined" style="font-size: 17px; color: #475569;">school</span>
                                            <span class="badge badge-secondary" style="font-size: 0.75rem; font-weight: 700;">Direct Entry</span>
                                        </div>
                                    @else
                                        <div style="display: flex; align-items: center; gap: 0.45rem;">
                                            <span class="material-symbols-outlined" style="font-size: 17px; color: #475569;">badge</span>
                                            <span class="badge badge-secondary" style="font-size: 0.75rem; font-weight: 700;">{{ $row['category'] }}</span>
                                        </div>
                                    @endif
                                </td>
                                <td style="padding: 0.85rem 1.5rem; text-align: center; vertical-align: middle;">
                                    <span style="display: inline-flex; align-items: center; gap: 0.35rem; font-weight: 700; color: #b45309; background: #fffbeb; border: 1px solid #fde68a; padding: 0.25rem 0.65rem; border-radius: 9999px; font-size: 0.775rem;">
                                        <span style="width: 6px; height: 6px; border-radius: 50%; background: #f59e0b;"></span>
                                        <span>{{ $row['pending'] }} {{ $row['pending'] === 1 ? 'Applicant' : 'Applicants' }}</span>
                                    </span>
                                </td>
                                <td style="padding: 0.85rem 1.5rem; text-align: right; vertical-align: middle;">
                                    <a href="{{ route('dean.dashboard', ['view' => 'approvals', 'category' => $row['category']]) }}" class="btn btn-outline" style="padding: 0.28rem 0.7rem; font-size: 0.75rem; font-weight: 700; border-color: #cbd5e1; display: inline-flex; align-items: center; gap: 0.25rem;" onclick="event.stopPropagation();">
                                        <span>Review</span>
                                        <span class="material-symbols-outlined" style="font-size: 14px;">arrow_forward</span>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Module Performance Analytics -->
    <div class="card">
        <div class="card-title flex-between">
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <span>Cross-Semester Module Quality & Failure Analytics</span>
                <span class="badge badge-info">Strategic Assessment</span>
            </div>
            <div class="card-info-wrap" title="Review cumulative failure rates to identify anomalous module difficulty levels, enabling immediate syllabus revisions or academic support interventions.">
                <span class="material-symbols-outlined card-info-icon">info</span>
                <span class="card-info-popover">Review cumulative failure rates to identify anomalous module difficulty levels, enabling immediate syllabus revisions or academic support interventions.</span>
            </div>
        </div>
        
        <div class="table-responsive">
            <table id="module-analytics-table">
                <thead>
                    <tr>
                        <th>Module Code</th>
                        <th>Module Name</th>
                        <th style="text-align: center;">Total Attempts</th>
                        <th style="text-align: center;">Passed</th>
                        <th style="text-align: center;">Failed</th>
                        <th>Failure Rate</th>
                        <th>Status / Assessment</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($moduleStats as $mod)
                        <tr>
                            <td><code>{{ $mod['module_code'] }}</code></td>
                            <td style="font-weight: 500;">{{ $mod['module_name'] }}</td>
                            <td style="text-align: center;">{{ $mod['total_attempts'] }}</td>
                            <td style="text-align: center; color: var(--success);">{{ $mod['passed_attempts'] }}</td>
                            <td style="text-align: center; color: var(--danger);">{{ $mod['failed_attempts'] }}</td>
                            <td style="font-weight: 600; color: {{ $mod['fail_rate'] >= 30.00 ? 'var(--danger)' : 'var(--text-primary)' }}">
                                {{ $mod['fail_rate'] }}%
                            </td>
                            <td>
                                @if($mod['fail_rate'] >= 30.00)
                                    <span class="badge badge-danger">High Failure Rate</span>
                                @elseif($mod['fail_rate'] >= 10.00)
                                    <span class="badge badge-warning">Moderate</span>
                                @else
                                    <span class="badge badge-success">Optimal</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align: center; color: var(--text-secondary);">No academic records synced in database. Analytics will populate upon database sync.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif

<!-- ========================================== -->
<!-- VIEW 2: SPECIAL STATUS APPROVALS QUEUE     -->
<!-- ========================================== -->
@if($view === 'approvals')
    <!-- KPI Stat Cards -->
    <div class="kpi-grid" style="margin-bottom: 2rem;">
        <div class="kpi-card" style="border-left: 4px solid #f59e0b;">
            <div class="kpi-icon" style="background: rgba(245, 158, 11, 0.15); color: #d97706;">
                <span class="material-symbols-outlined">hourglass_top</span>
            </div>
            <div>
                <div class="kpi-title">Pending Review</div>
                <div class="kpi-val" style="color: #d97706;">{{ $pendingCount }}</div>
                <div class="kpi-subtext">Awaiting Dean endorsement</div>
            </div>
        </div>

        <div class="kpi-card" style="border-left: 4px solid #10b981;">
            <div class="kpi-icon" style="background: rgba(16, 185, 129, 0.15); color: #059669;">
                <span class="material-symbols-outlined">check_circle</span>
            </div>
            <div>
                <div class="kpi-title">Approved / Endorsed</div>
                <div class="kpi-val" style="color: #059669;">{{ $approvedCount }}</div>
                <div class="kpi-subtext">Active in Student Directory</div>
            </div>
        </div>

        <div class="kpi-card" style="border-left: 4px solid #ef4444;">
            <div class="kpi-icon" style="background: rgba(239, 68, 68, 0.15); color: #dc2626;">
                <span class="material-symbols-outlined">gpp_bad</span>
            </div>
            <div>
                <div class="kpi-title">Rejected Applications</div>
                <div class="kpi-val" style="color: #dc2626;">{{ $rejectedCount }}</div>
                <div class="kpi-subtext">Returned for revisions</div>
            </div>
        </div>
    </div>

    <!-- Review Queue Card -->
    <div class="card">
        <div class="card-title flex-between" style="flex-wrap: wrap; gap: 1rem;">
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <span class="material-symbols-outlined" style="color: var(--primary);">fact_check</span>
                <span>Special Status Application Review & Endorsement Queue</span>
            </div>
            <div class="card-info-wrap" title="Dean-level review queue for student category endorsements, credit exemptions, and academic status modifications.">
                <span class="material-symbols-outlined card-info-icon">info</span>
                <span class="card-info-popover">Dean-level review queue for student category endorsements, credit exemptions, and academic status modifications.</span>
            </div>

            <!-- Filter Pills -->
            <div class="status-overview-pills" style="margin-bottom: 0;">
                <button type="button" class="status-pill pill-all active" onclick="filterDeanApprovalStatus('all', this)" id="pill-all">
                    <span>All Statuses</span>
                    <span class="status-pill-count">{{ $specialStatusApplications->count() }}</span>
                </button>
                <button type="button" class="status-pill pill-pending" onclick="filterDeanApprovalStatus('pending', this)" id="pill-pending">
                    <span class="material-symbols-outlined" style="font-size: 14px;">hourglass_top</span>
                    <span>Pending Review</span>
                    <span class="status-pill-count">{{ $pendingCount }}</span>
                </button>
                <button type="button" class="status-pill pill-approved" onclick="filterDeanApprovalStatus('approved', this)" id="pill-approved">
                    <span class="material-symbols-outlined" style="font-size: 14px;">check_circle</span>
                    <span>Approved</span>
                    <span class="status-pill-count">{{ $approvedCount }}</span>
                </button>
                <button type="button" class="status-pill pill-rejected" onclick="filterDeanApprovalStatus('rejected', this)" id="pill-rejected">
                    <span class="material-symbols-outlined" style="font-size: 14px;">cancel</span>
                    <span>Rejected</span>
                    <span class="status-pill-count">{{ $rejectedCount }}</span>
                </button>
            </div>
        </div>

        <!-- Interactive Category Quick-Filter Bar -->
        <div class="category-filter-toolbar" style="margin-bottom: 1.25rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem; background: #f8fafc; border: 1px solid var(--outline); padding: 0.6rem 0.85rem; border-radius: var(--radius-md);">
            <div style="display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap;">
                <span style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: #64748b; letter-spacing: 0.04em; margin-right: 0.25rem;">Category Filter:</span>
                <button type="button" class="btn btn-primary dean-category-filter-btn active" data-cat="all" onclick="filterDeanApprovalCategory('all', this)" style="padding: 0.25rem 0.65rem; font-size: 0.75rem; font-weight: 700; border-radius: var(--radius-full);">
                    <span>All Categories</span>
                    <span class="badge" style="background: rgba(0,0,0,0.08); font-size: 0.68rem; padding: 0.1rem 0.35rem; margin-left: 0.25rem;">{{ $specialStatusApplications->count() }}</span>
                </button>
                @php
                    $distinctCategories = $specialStatusApplications->groupBy('category');
                @endphp
                @foreach($distinctCategories as $catName => $items)
                    @php
                        $pCount = $items->where('status', 'pending')->count();
                    @endphp
                    <button type="button" class="btn btn-outline dean-category-filter-btn" data-cat="{{ $catName }}" onclick="filterDeanApprovalCategory('{{ addslashes($catName) }}', this)" style="padding: 0.25rem 0.65rem; font-size: 0.75rem; font-weight: 700; border-radius: var(--radius-full); border-color: #cbd5e1;">
                        <span>{{ $catName }}</span>
                        @if($pCount > 0)
                            <span class="badge badge-warning" style="font-size: 0.68rem; padding: 0.1rem 0.35rem; margin-left: 0.25rem; font-weight: 800;">{{ $pCount }} Pending</span>
                        @else
                            <span class="badge" style="background: rgba(0,0,0,0.06); font-size: 0.68rem; padding: 0.1rem 0.35rem; margin-left: 0.25rem;">{{ $items->count() }}</span>
                        @endif
                    </button>
                @endforeach
            </div>
        </div>

        <!-- High-Impact Visual Cue Banner when a Category is Filtered -->
        <div id="active-dean-category-banner" style="display: none; background: linear-gradient(135deg, #eff6ff 0%, #f0fdf4 100%); border: 1.5px solid #3b82f6; border-radius: var(--radius-md); padding: 0.85rem 1.25rem; margin-bottom: 1.5rem; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; box-shadow: 0 2px 8px rgba(59, 130, 246, 0.08);">
            <div style="display: flex; align-items: center; gap: 0.85rem;">
                <div style="width: 36px; height: 36px; border-radius: 8px; background: #3b82f6; color: #ffffff; display: flex; align-items: center; justify-content: center; font-weight: 800; flex-shrink: 0;">
                    <span class="material-symbols-outlined" style="font-size: 20px;">filter_alt</span>
                </div>
                <div>
                    <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                        <span style="font-size: 0.725rem; text-transform: uppercase; letter-spacing: 0.05em; font-weight: 800; color: #1d4ed8;">Active Category View:</span>
                        <span class="badge badge-info" id="active-dean-category-pill" style="font-size: 0.8rem; font-weight: 800; padding: 0.2rem 0.6rem;">ALL</span>
                    </div>
                    <p style="font-size: 0.825rem; color: #1e293b; margin: 0.15rem 0 0 0; font-weight: 600;">
                        Currently viewing <span id="active-dean-category-name" style="color: #2563eb; font-weight: 800;">Exchange Student</span> applicants waiting for evaluation. All other categories are hidden.
                    </p>
                </div>
            </div>
            <button type="button" onclick="filterDeanApprovalCategory('all')" class="btn btn-secondary" style="padding: 0.3rem 0.75rem; font-size: 0.775rem; font-weight: 700; background: #ffffff; border: 1px solid #bfdbfe; color: #1d4ed8; display: inline-flex; align-items: center; gap: 0.35rem;">
                <span class="material-symbols-outlined" style="font-size: 15px;">close</span>
                <span>Clear Filter / View All</span>
            </button>
        </div>

        <p style="font-size: 0.85rem; color: var(--on-surface-variant); margin-bottom: 1.25rem; line-height: 1.45;">
            Review incoming Credit Transfer, International, Exchange, and Direct Entry applications. Once endorsed by the Dean, students are unlocked into the faculty roster.
        </p>

        @if($specialStatusApplications->isEmpty())
            <div style="padding: 3rem; text-align: center; color: var(--on-surface-variant);">
                <span class="material-symbols-outlined" style="font-size: 3rem; color: var(--outline);">assignment_turned_in</span>
                <p style="margin-top: 0.75rem; font-size: 0.95rem; font-weight: 600;">No pending special status applications found.</p>
            </div>
        @else
            @php
                $pendingApps = $specialStatusApplications->where('status', 'pending');
                $approvedApps = $specialStatusApplications->where('status', 'approved');
                $rejectedApps = $specialStatusApplications->where('status', 'rejected');
            @endphp

            <!-- SECTION 1: PENDING DEAN ENDORSEMENT -->
            <div id="section-dean-pending-apps" class="status-group-section" style="margin-bottom: 2rem;">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.85rem; padding-bottom: 0.5rem; border-bottom: 2px solid rgba(245, 158, 11, 0.25);">
                    <div style="display: flex; align-items: center; gap: 0.6rem;">
                        <div style="width: 30px; height: 30px; border-radius: 8px; background: rgba(245, 158, 11, 0.15); display: flex; align-items: center; justify-content: center;">
                            <span class="material-symbols-outlined" style="font-size: 18px; color: #d97706;">hourglass_top</span>
                        </div>
                        <h3 style="font-size: 1rem; font-weight: 700; color: #92400e; margin: 0; display: inline-flex; align-items: center; gap: 0.5rem;">
                            <span>Pending Dean Endorsement</span>
                            <span class="status-pill-count" style="background: #fef3c7; color: #b45309; font-weight: 800;">{{ $pendingApps->count() }}</span>
                        </h3>
                    </div>
                    <span style="font-size: 0.8rem; color: var(--on-surface-variant); font-weight: 500;">Awaiting executive faculty review</span>
                </div>

                @if($pendingApps->isEmpty())
                    <div style="padding: 1.75rem; text-align: center; color: var(--on-surface-variant); background: #f8fafc; border-radius: var(--radius-md); border: 1px dashed #cbd5e1;">
                        <p style="margin: 0; font-size: 0.875rem; font-weight: 600;">No applications currently pending Dean endorsement.</p>
                    </div>
                @else
                    <div style="overflow-x: auto; width: 100%; border-radius: var(--radius-md); border: 1px solid var(--outline); background: #ffffff;">
                        <table style="width: 100%; table-layout: fixed; border-collapse: collapse; margin-bottom: 0;">
                            <thead>
                                <tr style="background: rgba(245, 158, 11, 0.05); border-bottom: 2px solid var(--outline);">
                                    <th style="width: 35%; padding: 0.85rem 1.25rem; text-align: left; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--on-surface-variant);">Applicant Profile</th>
                                    <th style="width: 22%; padding: 0.85rem 1.25rem; text-align: left; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--on-surface-variant);">Category</th>
                                    <th style="width: 27%; padding: 0.85rem 1.25rem; text-align: left; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--on-surface-variant);">Status</th>
                                    <th style="width: 16%; padding: 0.85rem 1.25rem; text-align: right; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--on-surface-variant);">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($pendingApps as $app)
                                    @php 
                                        $studentModel = $app['student']; 
                                        $cat = $app['category'];
                                        $docDesc = '';
                                        if (str_contains($cat, 'Credit Transfer')) {
                                            $docDesc = ($app['exemption_count'] ?? 0) . ' modules requested (' . ($app['exemption_credits'] ?? 0) . ' total credits).';
                                        } elseif (str_contains($cat, 'International')) {
                                            $docDesc = 'International applicant requiring statutory Visa clearance & MQA prerequisites verification.';
                                        } elseif (str_contains($cat, 'Exchange')) {
                                            $docDesc = 'Inbound/Outbound exchange mobility student. Verify partner institution agreement.';
                                        } elseif (str_contains($cat, 'Direct Entry')) {
                                            $docDesc = 'Articulated diploma direct entry student. Verify advanced standing semester level.';
                                        } else {
                                            $docDesc = $cat . ' applicant verification & syllabus alignment.';
                                        }
                                        $docUrl = $studentModel->credit_transfer_file ? asset('storage/' . $studentModel->credit_transfer_file) : '';

                                        $appData = [
                                            'id' => (string)$studentModel->id,
                                            'name' => $studentModel->name,
                                            'studentId' => $studentModel->student_id,
                                            'email' => $studentModel->email,
                                            'category' => $cat,
                                            'program' => $studentModel->program_code ?? 'Not assigned',
                                            'cohort' => $studentModel->intake_semester ?? 'Not assigned',
                                            'studyPlan' => $app['study_plan_name'] ?? 'Not assigned',
                                            'pic' => $studentModel->assignedPic ? $studentModel->assignedPic->name : 'Unassigned',
                                            'status' => 'pending',
                                            'docDesc' => $docDesc,
                                            'docUrl' => $docUrl,
                                            'exemptionCount' => $app['exemption_count'] ?? 0,
                                            'exemptionCredits' => $app['exemption_credits'] ?? 0,
                                            'exemptionModules' => $app['exemption_modules'] ?? [],
                                            'docketNo' => '#DEAN-DOC-' . $studentModel->student_id . '-' . date('y'),
                                            'createdAt' => $studentModel->created_at ? $studentModel->created_at->format('d M Y') : date('d M Y'),
                                            'approveUrl' => route('dean.approve-special-status', $studentModel->id),
                                            'rejectUrl' => route('dean.reject-special-status', $studentModel->id),
                                            'transcriptUrl' => route('dean.student-transcript', $studentModel->id),
                                        ];
                                    @endphp
                                    <tr class="dean-approval-row status-pending" 
                                        data-status="pending" 
                                        data-category="{{ $cat }}" 
                                        data-app-base64="{{ base64_encode(json_encode($appData)) }}"
                                        style="border-bottom: 1px solid var(--outline); cursor: pointer; transition: background 0.15s ease;"
                                        onclick="openDeanReviewModalFromElement(this)">
                                        <!-- Col 1: Applicant Profile -->
                                        <td style="padding: 0.9rem 1.25rem; vertical-align: middle;">
                                            <div style="display: flex; align-items: center; gap: 0.75rem;">
                                                <div style="width: 36px; height: 36px; border-radius: 8px; background: rgba(245, 158, 11, 0.15); color: #b45309; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 0.825rem; flex-shrink: 0;">
                                                    {{ strtoupper(substr($studentModel->name, 0, 2)) }}
                                                </div>
                                                <div>
                                                    <div style="font-weight: 700; color: var(--on-surface); font-size: 0.92rem;">
                                                        {{ $studentModel->name }}
                                                    </div>
                                                    <div style="font-size: 0.775rem; color: var(--on-surface-variant); margin-top: 0.1rem;">
                                                        <code style="font-size: 0.75rem; font-weight: 700; color: #334155; background: #f1f5f9; padding: 0.1rem 0.35rem; border-radius: 4px;">{{ $studentModel->student_id }}</code>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>

                                        <!-- Col 2: Category only -->
                                        <td style="padding: 0.9rem 1.25rem; vertical-align: middle;">
                                            @if(str_contains($cat, 'Credit Transfer'))
                                                <span class="badge badge-warning" style="font-size: 0.75rem; padding: 0.25rem 0.6rem;">Credit Transfer</span>
                                            @elseif(str_contains($cat, 'International'))
                                                <span class="badge badge-purple" style="font-size: 0.75rem; padding: 0.25rem 0.6rem;">International</span>
                                            @elseif(str_contains($cat, 'Exchange'))
                                                <span class="badge badge-info" style="font-size: 0.75rem; padding: 0.25rem 0.6rem;">Exchange</span>
                                            @elseif(str_contains($cat, 'Direct Entry'))
                                                <span class="badge badge-secondary" style="font-size: 0.75rem; padding: 0.25rem 0.6rem;">Direct Entry</span>
                                            @else
                                                <span class="badge badge-secondary" style="font-size: 0.75rem; padding: 0.25rem 0.6rem;">{{ $cat }}</span>
                                            @endif
                                        </td>

                                        <!-- Col 3: Status only -->
                                        <td style="padding: 0.9rem 1.25rem; vertical-align: middle;">
                                            <span class="badge badge-warning" style="font-size: 0.725rem; display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.3rem 0.65rem; white-space: nowrap; line-height: 1;">
                                                <span class="material-symbols-outlined" style="font-size: 15px; line-height: 1; flex-shrink: 0;">hourglass_top</span>
                                                <span style="line-height: 1;">Pending Dean Endorsement</span>
                                            </span>
                                        </td>

                                        <!-- Col 4: Action -->
                                        <td style="padding: 0.9rem 1.25rem; vertical-align: middle; text-align: right;">
                                            <button type="button" 
                                                class="btn btn-primary" 
                                                onclick="openDeanReviewModalFromElement(this); event.stopPropagation();"
                                                style="padding: 0.35rem 0.75rem; font-size: 0.78rem; font-weight: 700; display: inline-flex; align-items: center; gap: 0.3rem;"
                                                title="Review Application and Endorse">
                                                <span class="material-symbols-outlined" style="font-size: 15px;">rate_review</span>
                                                <span>Review</span>
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <!-- SECTION 2: APPROVED APPLICATIONS -->
            <div id="section-dean-approved-apps" class="status-group-section" style="margin-bottom: 1.5rem;">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.85rem; padding-bottom: 0.5rem; border-bottom: 2px solid rgba(16, 185, 129, 0.25);">
                    <div style="display: flex; align-items: center; gap: 0.6rem;">
                        <div style="width: 30px; height: 30px; border-radius: 8px; background: rgba(16, 185, 129, 0.15); display: flex; align-items: center; justify-content: center;">
                            <span class="material-symbols-outlined" style="font-size: 18px; color: #059669;">check_circle</span>
                        </div>
                        <h3 style="font-size: 1rem; font-weight: 700; color: #065f46; margin: 0; display: inline-flex; align-items: center; gap: 0.5rem;">
                            <span>Approved Applications</span>
                            <span class="status-pill-count" style="background: #d1fae5; color: #047857; font-weight: 800;">{{ $approvedApps->count() }}</span>
                        </h3>
                    </div>
                    <span style="font-size: 0.8rem; color: var(--on-surface-variant); font-weight: 500;">Endorsed & unlocked in Student Directory</span>
                </div>

                @if($approvedApps->isEmpty())
                    <div style="padding: 1.75rem; text-align: center; color: var(--on-surface-variant); background: #f8fafc; border-radius: var(--radius-md); border: 1px dashed #cbd5e1;">
                        <p style="margin: 0; font-size: 0.875rem; font-weight: 600;">No approved applications yet.</p>
                    </div>
                @else
                    <div style="overflow-x: auto; width: 100%; border-radius: var(--radius-md); border: 1px solid var(--outline); background: #ffffff;">
                        <table style="width: 100%; table-layout: fixed; border-collapse: collapse; margin-bottom: 0;">
                            <thead>
                                <tr style="background: rgba(16, 185, 129, 0.05); border-bottom: 2px solid var(--outline);">
                                    <th style="width: 35%; padding: 0.85rem 1.25rem; text-align: left; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--on-surface-variant);">Applicant Profile</th>
                                    <th style="width: 22%; padding: 0.85rem 1.25rem; text-align: left; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--on-surface-variant);">Category</th>
                                    <th style="width: 27%; padding: 0.85rem 1.25rem; text-align: left; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--on-surface-variant);">Status</th>
                                    <th style="width: 16%; padding: 0.85rem 1.25rem; text-align: right; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--on-surface-variant);">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($approvedApps as $app)
                                    @php 
                                        $studentModel = $app['student']; 
                                        $cat = $app['category'];
                                        $docDesc = '';
                                        if (str_contains($cat, 'Credit Transfer')) {
                                            $docDesc = ($app['exemption_count'] ?? 0) . ' modules requested (' . ($app['exemption_credits'] ?? 0) . ' total credits).';
                                        } elseif (str_contains($cat, 'International')) {
                                            $docDesc = 'International applicant requiring statutory Visa clearance & MQA prerequisites verification.';
                                        } elseif (str_contains($cat, 'Exchange')) {
                                            $docDesc = 'Inbound/Outbound exchange mobility student. Verify partner institution agreement.';
                                        } elseif (str_contains($cat, 'Direct Entry')) {
                                            $docDesc = 'Articulated diploma direct entry student. Verify advanced standing semester level.';
                                        } else {
                                            $docDesc = $cat . ' applicant verification & syllabus alignment.';
                                        }
                                        $docUrl = $studentModel->credit_transfer_file ? asset('storage/' . $studentModel->credit_transfer_file) : '';

                                        $appData = [
                                            'id' => (string)$studentModel->id,
                                            'name' => $studentModel->name,
                                            'studentId' => $studentModel->student_id,
                                            'email' => $studentModel->email,
                                            'category' => $cat,
                                            'program' => $studentModel->program_code ?? 'Not assigned',
                                            'cohort' => $studentModel->intake_semester ?? 'Not assigned',
                                            'studyPlan' => $app['study_plan_name'] ?? 'Not assigned',
                                            'pic' => $studentModel->assignedPic ? $studentModel->assignedPic->name : 'Unassigned',
                                            'status' => 'approved',
                                            'docDesc' => $docDesc,
                                            'docUrl' => $docUrl,
                                            'exemptionCount' => $app['exemption_count'] ?? 0,
                                            'exemptionCredits' => $app['exemption_credits'] ?? 0,
                                            'exemptionModules' => $app['exemption_modules'] ?? [],
                                            'docketNo' => '#DEAN-DOC-' . $studentModel->student_id . '-' . date('y'),
                                            'createdAt' => $studentModel->created_at ? $studentModel->created_at->format('d M Y') : date('d M Y'),
                                            'approveUrl' => route('dean.approve-special-status', $studentModel->id),
                                            'rejectUrl' => route('dean.reject-special-status', $studentModel->id),
                                            'transcriptUrl' => route('dean.student-transcript', $studentModel->id),
                                        ];
                                    @endphp
                                    <tr class="dean-approval-row status-approved" 
                                        data-status="approved" 
                                        data-category="{{ $cat }}" 
                                        data-app-base64="{{ base64_encode(json_encode($appData)) }}"
                                        style="border-bottom: 1px solid var(--outline); cursor: pointer; transition: background 0.15s ease;"
                                        onclick="openDeanReviewModalFromElement(this)">
                                        <!-- Col 1: Applicant Profile -->
                                        <td style="padding: 0.9rem 1.25rem; vertical-align: middle;">
                                            <div style="display: flex; align-items: center; gap: 0.75rem;">
                                                <div style="width: 36px; height: 36px; border-radius: 8px; background: rgba(16, 185, 129, 0.15); color: #047857; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 0.825rem; flex-shrink: 0;">
                                                    {{ strtoupper(substr($studentModel->name, 0, 2)) }}
                                                </div>
                                                <div>
                                                    <div style="font-weight: 700; color: var(--on-surface); font-size: 0.92rem;">
                                                        {{ $studentModel->name }}
                                                    </div>
                                                    <div style="font-size: 0.775rem; color: var(--on-surface-variant); margin-top: 0.1rem;">
                                                        <code style="font-size: 0.75rem; font-weight: 700; color: #334155; background: #f1f5f9; padding: 0.1rem 0.35rem; border-radius: 4px;">{{ $studentModel->student_id }}</code>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>

                                        <!-- Col 2: Category only -->
                                        <td style="padding: 0.9rem 1.25rem; vertical-align: middle;">
                                            @if(str_contains($cat, 'Credit Transfer'))
                                                <span class="badge badge-warning" style="font-size: 0.75rem; padding: 0.25rem 0.6rem;">Credit Transfer</span>
                                            @elseif(str_contains($cat, 'International'))
                                                <span class="badge badge-purple" style="font-size: 0.75rem; padding: 0.25rem 0.6rem;">International</span>
                                            @elseif(str_contains($cat, 'Exchange'))
                                                <span class="badge badge-info" style="font-size: 0.75rem; padding: 0.25rem 0.6rem;">Exchange</span>
                                            @elseif(str_contains($cat, 'Direct Entry'))
                                                <span class="badge badge-secondary" style="font-size: 0.75rem; padding: 0.25rem 0.6rem;">Direct Entry</span>
                                            @else
                                                <span class="badge badge-secondary" style="font-size: 0.75rem; padding: 0.25rem 0.6rem;">{{ $cat }}</span>
                                            @endif
                                        </td>

                                        <!-- Col 3: Status only -->
                                        <td style="padding: 0.9rem 1.25rem; vertical-align: middle;">
                                            <span class="badge badge-success" style="font-size: 0.725rem; display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.3rem 0.65rem; white-space: nowrap; line-height: 1;">
                                                <span class="material-symbols-outlined" style="font-size: 15px; line-height: 1; flex-shrink: 0;">check_circle</span>
                                                <span style="line-height: 1;">Approved</span>
                                            </span>
                                        </td>

                                        <!-- Col 4: Action -->
                                        <td style="padding: 0.9rem 1.25rem; vertical-align: middle; text-align: right;">
                                            <button type="button" 
                                                class="btn btn-secondary" 
                                                onclick="openDeanReviewModalFromElement(this); event.stopPropagation();"
                                                style="padding: 0.35rem 0.75rem; font-size: 0.78rem; font-weight: 700; display: inline-flex; align-items: center; gap: 0.3rem;"
                                                title="View Full Details & Dean Endorsement">
                                                <span class="material-symbols-outlined" style="font-size: 15px;">visibility</span>
                                                <span>View Details</span>
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <!-- SECTION 3: REJECTED APPLICATIONS -->
            @if($rejectedApps->isNotEmpty())
                <div id="section-dean-rejected-apps" class="status-group-section" style="margin-bottom: 1.5rem;">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.85rem; padding-bottom: 0.5rem; border-bottom: 2px solid rgba(239, 68, 68, 0.25);">
                        <div style="display: flex; align-items: center; gap: 0.6rem;">
                            <div style="width: 30px; height: 30px; border-radius: 8px; background: rgba(239, 68, 68, 0.15); display: flex; align-items: center; justify-content: center;">
                                <span class="material-symbols-outlined" style="font-size: 18px; color: #dc2626;">cancel</span>
                            </div>
                            <h3 style="font-size: 1rem; font-weight: 700; color: #991b1b; margin: 0; display: inline-flex; align-items: center; gap: 0.5rem;">
                                <span>Rejected Applications</span>
                                <span class="status-pill-count" style="background: #fee2e2; color: #b91c1c; font-weight: 800;">{{ $rejectedApps->count() }}</span>
                            </h3>
                        </div>
                        <span style="font-size: 0.8rem; color: var(--on-surface-variant); font-weight: 500;">Returned or requiring resubmission</span>
                    </div>

                    <div style="overflow-x: auto; width: 100%; border-radius: var(--radius-md); border: 1px solid var(--outline); background: #ffffff;">
                        <table style="width: 100%; table-layout: fixed; border-collapse: collapse; margin-bottom: 0;">
                            <thead>
                                <tr style="background: rgba(239, 68, 68, 0.05); border-bottom: 2px solid var(--outline);">
                                    <th style="width: 35%; padding: 0.85rem 1.25rem; text-align: left; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--on-surface-variant);">Applicant Profile</th>
                                    <th style="width: 22%; padding: 0.85rem 1.25rem; text-align: left; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--on-surface-variant);">Category</th>
                                    <th style="width: 27%; padding: 0.85rem 1.25rem; text-align: left; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--on-surface-variant);">Status</th>
                                    <th style="width: 16%; padding: 0.85rem 1.25rem; text-align: right; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--on-surface-variant);">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($rejectedApps as $app)
                                    @php 
                                        $studentModel = $app['student']; 
                                        $cat = $app['category'];
                                        $docDesc = 'Application rejected or returned.';
                                        $docUrl = $studentModel->credit_transfer_file ? asset('storage/' . $studentModel->credit_transfer_file) : '';

                                        $appData = [
                                            'id' => (string)$studentModel->id,
                                            'name' => $studentModel->name,
                                            'studentId' => $studentModel->student_id,
                                            'email' => $studentModel->email,
                                            'category' => $cat,
                                            'program' => $studentModel->program_code ?? 'Not assigned',
                                            'cohort' => $studentModel->intake_semester ?? 'Not assigned',
                                            'studyPlan' => $app['study_plan_name'] ?? 'Not assigned',
                                            'pic' => $studentModel->assignedPic ? $studentModel->assignedPic->name : 'Unassigned',
                                            'status' => 'rejected',
                                            'docDesc' => $docDesc,
                                            'docUrl' => $docUrl,
                                            'exemptionCount' => $app['exemption_count'] ?? 0,
                                            'exemptionCredits' => $app['exemption_credits'] ?? 0,
                                            'exemptionModules' => $app['exemption_modules'] ?? [],
                                            'docketNo' => '#DEAN-DOC-' . $studentModel->student_id . '-' . date('y'),
                                            'createdAt' => $studentModel->created_at ? $studentModel->created_at->format('d M Y') : date('d M Y'),
                                            'approveUrl' => route('dean.approve-special-status', $studentModel->id),
                                            'rejectUrl' => route('dean.reject-special-status', $studentModel->id),
                                            'transcriptUrl' => route('dean.student-transcript', $studentModel->id),
                                        ];
                                    @endphp
                                    <tr class="dean-approval-row status-rejected" 
                                        data-status="rejected" 
                                        data-category="{{ $cat }}" 
                                        data-app-base64="{{ base64_encode(json_encode($appData)) }}"
                                        style="border-bottom: 1px solid var(--outline); cursor: pointer; transition: background 0.15s ease;"
                                        onclick="openDeanReviewModalFromElement(this)">
                                        <!-- Col 1: Applicant Profile -->
                                        <td style="padding: 0.9rem 1.25rem; vertical-align: middle;">
                                            <div style="display: flex; align-items: center; gap: 0.75rem;">
                                                <div style="width: 36px; height: 36px; border-radius: 8px; background: rgba(239, 68, 68, 0.15); color: #dc2626; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 0.825rem; flex-shrink: 0;">
                                                    {{ strtoupper(substr($studentModel->name, 0, 2)) }}
                                                </div>
                                                <div>
                                                    <div style="font-weight: 700; color: var(--on-surface); font-size: 0.92rem;">
                                                        {{ $studentModel->name }}
                                                    </div>
                                                    <div style="font-size: 0.775rem; color: var(--on-surface-variant); margin-top: 0.1rem;">
                                                        <code style="font-size: 0.75rem; font-weight: 700; color: #334155; background: #f1f5f9; padding: 0.1rem 0.35rem; border-radius: 4px;">{{ $studentModel->student_id }}</code>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>

                                        <!-- Col 2: Category only -->
                                        <td style="padding: 0.9rem 1.25rem; vertical-align: middle;">
                                            <span class="badge badge-secondary" style="font-size: 0.75rem; padding: 0.25rem 0.6rem;">{{ $cat }}</span>
                                        </td>

                                        <!-- Col 3: Status only -->
                                        <td style="padding: 0.9rem 1.25rem; vertical-align: middle;">
                                            <span class="badge badge-danger" style="font-size: 0.725rem; display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.3rem 0.65rem; white-space: nowrap; line-height: 1;">
                                                <span class="material-symbols-outlined" style="font-size: 15px; line-height: 1; flex-shrink: 0;">cancel</span>
                                                <span style="line-height: 1;">Rejected</span>
                                            </span>
                                        </td>

                                        <!-- Col 4: Action -->
                                        <td style="padding: 0.9rem 1.25rem; vertical-align: middle; text-align: right;">
                                            <button type="button" 
                                                class="btn btn-secondary" 
                                                onclick="openDeanReviewModalFromElement(this); event.stopPropagation();"
                                                style="padding: 0.35rem 0.75rem; font-size: 0.78rem; font-weight: 700; display: inline-flex; align-items: center; gap: 0.3rem;"
                                                title="View Full Details">
                                                <span class="material-symbols-outlined" style="font-size: 15px;">visibility</span>
                                                <span>View Details</span>
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        @endif
    </div>

    <!-- INTERACTIVE REVIEW & APPROVAL MODAL (OFFICIAL RECEIPT DOCKET FORMAT) -->
    <div id="modal-dean-review-application" class="modal-backdrop" onclick="if(event.target === this) closeDeanReviewModal();" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.65); backdrop-filter: blur(4px); z-index: 99999; align-items: center; justify-content: center; padding: 1.5rem; overflow-y: auto;">
        <div class="receipt-docket" onclick="event.stopPropagation();" style="width: 100%; max-width: 680px; max-height: 90vh; overflow-y: auto; margin: auto; background: #ffffff;">
            <!-- Top Brand Gradient Stripe -->
            <div class="receipt-top-stripe"></div>

            <!-- Receipt Header -->
            <div class="receipt-header-banner" style="position: relative; padding: 1.25rem 1.5rem 1rem 1.5rem;">
                <button type="button" onclick="closeDeanReviewModal()" style="position: absolute; right: 1rem; top: 1rem; background: none; border: none; cursor: pointer; color: #94a3b8; padding: 0.25rem; border-radius: 6px; display: flex; align-items: center;" title="Close Modal">
                    <span class="material-symbols-outlined" style="font-size: 22px;">close</span>
                </button>
                <div class="receipt-institution-title" style="font-size: 0.72rem; margin-bottom: 0.25rem;">
                    <span class="material-symbols-outlined" style="font-size: 15px; color: #1e3a8a;">verified</span>
                    <span>Academic Hub &bull; Office of the Faculty Dean</span>
                </div>
                <h2 class="receipt-main-title" id="modal-dean-receipt-title" style="margin: 0.15rem 0; font-size: 1.3rem; font-weight: 800; color: #0f172a;">Dean Endorsement Docket</h2>
                <div class="receipt-subtitle" style="font-size: 0.75rem; color: #64748b;">
                    Official Faculty Authorization Slip &bull; <span id="modal-dean-receipt-docket-no" style="font-family: 'Courier New', Courier, monospace; font-weight: 700; color: #1e293b;">#DEAN-DOC-2026002-BAI</span>
                </div>
            </div>

            <!-- Compact Summary Pillbox (Always Visible at a Glance) -->
            <div class="ticket-summary-pillbox">
                <div class="ticket-pills-row">
                    <span class="ticket-pill" style="font-family: monospace; color: #1e3a8a; font-weight: 700;">
                        <span class="material-symbols-outlined" style="font-size: 14px;">badge</span>
                        <span id="modal-dean-pill-id">BAI2026002</span>
                    </span>
                    <span class="ticket-pill">
                        <span class="material-symbols-outlined" style="font-size: 14px; color: #475569;">school</span>
                        <span id="modal-dean-pill-program">BAI &bull; Jan-25</span>
                    </span>
                    <span id="modal-dean-category-badge">
                        <span class="badge badge-warning">Credit Transfer</span>
                    </span>
                    <span id="modal-dean-current-status">
                        <span class="badge badge-warning">Pending Dean Endorsement</span>
                    </span>
                </div>
                <button type="button" class="ticket-toggle-all-btn" onclick="toggleAllTicketSections('dean-accordion-group')">
                    <span class="material-symbols-outlined" style="font-size: 14px;">unfold_more</span>
                    <span>Expand / Collapse All</span>
                </button>
            </div>

            <!-- Receipt Body Content with Collapsible Accordions -->
            <div class="receipt-body-content" style="padding: 1.15rem 1.5rem 0.75rem 1.5rem;">
                <div class="ticket-accordion-group" id="dean-accordion-group">

                    <!-- Accordion 1: Applicant Profile Details -->
                    <div class="ticket-accordion-card" id="dean-card-profile">
                        <div class="ticket-accordion-header" onclick="toggleTicketSection(this.closest('.ticket-accordion-card'))">
                            <div class="ticket-accordion-title">
                                <span class="material-symbols-outlined" style="font-size: 18px; color: #1e3a8a;">person</span>
                                <span>Applicant &amp; Enrolment Profile</span>
                            </div>
                            <div class="ticket-accordion-right">
                                <span class="ticket-accordion-badge" id="modal-dean-profile-badge">Candidate Details</span>
                                <span class="material-symbols-outlined ticket-chevron">expand_more</span>
                            </div>
                        </div>
                        <div class="ticket-accordion-content">
                            <div class="receipt-meta-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 0.75rem 1rem; padding: 0.5rem 0 0 0; background: transparent; border-bottom: none;">
                                <div class="receipt-meta-item">
                                    <div class="meta-label">Applicant Name</div>
                                    <div class="meta-val" id="modal-dean-student-name">Student Name</div>
                                </div>
                                <div class="receipt-meta-item">
                                    <div class="meta-label">Student ID / Matric</div>
                                    <div class="meta-val" id="modal-dean-student-id" style="font-family: monospace; color: #1e3a8a;">BAI2026002</div>
                                </div>
                                <div class="receipt-meta-item">
                                    <div class="meta-label">Program &amp; Cohort</div>
                                    <div class="meta-val" id="modal-dean-program-cohort">BAI &bull; Cohort Jan-25</div>
                                </div>
                                <div class="receipt-meta-item">
                                    <div class="meta-label">Assigned Academic PIC</div>
                                    <div class="meta-val" id="modal-dean-assigned-pic" style="color: #0284c7;">Unassigned</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Accordion 2: Credit Transfer & Equivalence Audit Items -->
                    <div class="ticket-accordion-card" id="dean-card-audit">
                        <div class="ticket-accordion-header" onclick="toggleTicketSection(this.closest('.ticket-accordion-card'))">
                            <div class="ticket-accordion-title">
                                <span class="material-symbols-outlined" style="font-size: 18px; color: #059669;">assignment_turned_in</span>
                                <span>Academic Evaluation &amp; Credit Equivalence Audit</span>
                            </div>
                            <div class="ticket-accordion-right">
                                <span class="ticket-accordion-badge" id="modal-dean-audit-badge">Evaluation Items</span>
                                <span class="material-symbols-outlined ticket-chevron">expand_more</span>
                            </div>
                        </div>
                        <div class="ticket-accordion-content">
                            <div style="font-size: 0.7rem; color: #64748b; font-weight: 600; margin-bottom: 0.5rem; display: flex; align-items: center; justify-content: space-between;">
                                <span>Faculty Credit Equivalence Breakdown</span>
                                <span>Audit Ref: <span id="modal-dean-receipt-timestamp">23 Aug 2026</span></span>
                            </div>
                            <table class="receipt-table" style="width: 100%; border-collapse: collapse; font-size: 0.8rem;">
                                <thead>
                                    <tr style="border-bottom: 1.5px solid #cbd5e1; text-align: left; color: #475569;">
                                        <th style="padding: 6px 8px; width: 8%;">#</th>
                                        <th style="padding: 6px 8px; width: 52%;">Item Description &amp; Audit Subject</th>
                                        <th style="padding: 6px 8px; width: 20%; text-align: center;">Equivalence / Spec</th>
                                        <th style="padding: 6px 8px; width: 20%; text-align: right;">Credits / Status</th>
                                    </tr>
                                </thead>
                                <tbody id="modal-dean-receipt-items-tbody">
                                    <!-- Injected by JS -->
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Accordion 3: Supporting Documents & Syllabus -->
                    <div class="ticket-accordion-card" id="dean-card-docs">
                        <div class="ticket-accordion-header" onclick="toggleTicketSection(this.closest('.ticket-accordion-card'))">
                            <div class="ticket-accordion-title">
                                <span class="material-symbols-outlined" style="font-size: 18px; color: #1e3a8a;">attach_file</span>
                                <span>Attached Application Evidence File</span>
                            </div>
                            <div class="ticket-accordion-right">
                                <span class="ticket-accordion-badge" id="modal-dean-doc-badge">Document File</span>
                                <span class="material-symbols-outlined ticket-chevron">expand_more</span>
                            </div>
                        </div>
                        <div class="ticket-accordion-content">
                            <div style="padding: 0.5rem 0.25rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem;">
                                <div style="display: flex; align-items: center; gap: 0.5rem;">
                                    <span class="material-symbols-outlined" style="font-size: 22px; color: #1e3a8a;">attachment</span>
                                    <div>
                                        <div style="font-size: 0.775rem; font-weight: 700; color: #1e293b;">Attached Application Evidence File</div>
                                        <div id="modal-dean-doc-summary" style="font-size: 0.725rem; color: #64748b;">Verification syllabus &amp; official documentation</div>
                                    </div>
                                </div>
                                <div id="modal-dean-doc-attachment">
                                    <!-- Injected by JS -->
                                </div>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- Perforation Divider -->
                <div class="receipt-perforation" style="height: 1px; border-top: 2px dashed #cbd5e1; margin: 1rem 0;"></div>

                <!-- Decision Box on the Docket -->
                <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 10px; padding: 1rem; margin-top: 0.5rem;">
                    <div style="font-weight: 800; font-size: 0.85rem; color: #166534; margin-bottom: 0.5rem; display: flex; align-items: center; justify-content: space-between;">
                        <span style="display: inline-flex; align-items: center; gap: 0.35rem;">
                            <span class="material-symbols-outlined" style="font-size: 18px;">gavel</span>
                            <span>Dean of Faculty Formal Endorsement</span>
                        </span>
                        <span style="font-size: 0.7rem; font-weight: 700; color: #15803d; background: #dcfce7; padding: 0.15rem 0.5rem; border-radius: 4px;">FACULTY SEAL</span>
                    </div>

                    <div class="form-group" style="margin-bottom: 0.75rem;">
                        <label class="form-label" style="font-size: 0.725rem; font-weight: 700; color: #374151; margin-bottom: 0.35rem;">Endorsement Remarks / Audit Comments:</label>
                        <input type="text" id="modal-dean-decision-remarks" class="form-control" placeholder="e.g., Application endorsed and approved by Dean of Faculty." style="font-size: 0.8rem; background: #ffffff; width: 100%; padding: 6px 10px; border-radius: 6px; border: 1px solid #cbd5e1;">
                    </div>

                    <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                        <!-- Approve Form -->
                        <form id="modal-dean-form-approve" method="POST" style="flex: 1.2; min-width: 180px;" onsubmit="return submitDeanModalDecision('approve');">
                            @csrf
                            <input type="hidden" name="remarks" id="hidden-dean-approve-remarks">
                            <button type="submit" class="btn btn-primary" style="width: 100%; background: #059669; border-color: #059669; font-weight: 800; display: inline-flex; align-items: center; justify-content: center; gap: 0.4rem; padding: 0.6rem; color: #ffffff; border-radius: 6px; cursor: pointer;">
                                <span class="material-symbols-outlined" style="font-size: 17px;">check_circle</span>
                                <span>Endorse &amp; Approve</span>
                            </button>
                        </form>

                        <!-- Reject Form -->
                        <form id="modal-dean-form-reject" method="POST" style="flex: 0.8; min-width: 120px;" onsubmit="return submitDeanModalDecision('reject');">
                            @csrf
                            <input type="hidden" name="remarks" id="hidden-dean-reject-remarks">
                            <button type="submit" class="btn btn-outline" style="width: 100%; color: #dc2626; border: 1px solid #fca5a5; background: #ffffff; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; gap: 0.4rem; padding: 0.6rem; border-radius: 6px; cursor: pointer;">
                                <span class="material-symbols-outlined" style="font-size: 17px;">cancel</span>
                                <span>Reject</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Receipt Footer Bar -->
            <div style="padding: 0.85rem 1.5rem; border-top: 1px solid #e2e8f0; background: #f8fafc; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem;">
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <a id="modal-dean-transcript-link" href="#" class="btn btn-secondary" style="font-size: 0.775rem; display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.35rem 0.75rem;">
                        <span class="material-symbols-outlined" style="font-size: 15px;">open_in_new</span>
                        <span>Audit Transcript & MQA Rules</span>
                    </a>
                    <button type="button" onclick="window.print()" class="btn btn-secondary" style="font-size: 0.775rem; display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.35rem 0.75rem;">
                        <span class="material-symbols-outlined" style="font-size: 15px;">print</span>
                        <span>Print Docket</span>
                    </button>
                </div>
                <button type="button" onclick="closeDeanReviewModal()" class="btn btn-outline" style="font-size: 0.775rem; padding: 0.35rem 0.85rem;">
                    Close
                </button>
            </div>
        </div>
    </div>

    <script>
        let currentDeanStatusFilter = 'all';
        let currentDeanCategoryFilter = 'all';

        function applyDeanApprovalsFilters() {
            let visiblePending = 0;
            let visibleApproved = 0;
            let visibleRejected = 0;

            const filterLower = (currentDeanCategoryFilter || '').trim().toLowerCase();

            document.querySelectorAll('.dean-approval-row').forEach(row => {
                const rowStatus = row.getAttribute('data-status');
                const rowCat = (row.getAttribute('data-category') || '').trim().toLowerCase();
                
                const matchesStatus = (currentDeanStatusFilter === 'all' || rowStatus === currentDeanStatusFilter);
                const matchesCategory = (filterLower === 'all' || rowCat.includes(filterLower) || filterLower.includes(rowCat));

                if (matchesStatus && matchesCategory) {
                    row.style.display = '';
                    if (rowStatus === 'pending') visiblePending++;
                    if (rowStatus === 'approved') visibleApproved++;
                    if (rowStatus === 'rejected') visibleRejected++;
                } else {
                    row.style.display = 'none';
                }
            });

            // Update section counts
            const pendingCountEl = document.getElementById('dean-pending-section-count');
            if (pendingCountEl) pendingCountEl.textContent = visiblePending;
            const approvedCountEl = document.getElementById('dean-approved-section-count');
            if (approvedCountEl) approvedCountEl.textContent = visibleApproved;
            const rejectedCountEl = document.getElementById('dean-rejected-section-count');
            if (rejectedCountEl) rejectedCountEl.textContent = visibleRejected;

            // Update category active banner cue
            const banner = document.getElementById('active-dean-category-banner');
            const pill = document.getElementById('active-dean-category-pill');
            const nameEl = document.getElementById('active-dean-category-name');
            if (banner && pill && nameEl) {
                if (currentDeanCategoryFilter !== 'all') {
                    banner.style.display = 'flex';
                    pill.textContent = currentDeanCategoryFilter.toUpperCase();
                    nameEl.textContent = currentDeanCategoryFilter;
                } else {
                    banner.style.display = 'none';
                }
            }
        }

        function filterDeanApprovalCategory(cat, btn) {
            currentDeanCategoryFilter = cat;
            const catLower = (cat || '').trim().toLowerCase();
            document.querySelectorAll('.dean-category-filter-btn').forEach(el => {
                const btnCat = (el.getAttribute('data-cat') || '').trim().toLowerCase();
                if ((catLower === 'all' && btnCat === 'all') || (catLower !== 'all' && (btnCat.includes(catLower) || catLower.includes(btnCat)))) {
                    el.className = 'btn btn-primary dean-category-filter-btn active';
                } else {
                    el.className = 'btn btn-outline dean-category-filter-btn';
                }
            });
            applyDeanApprovalsFilters();
        }

        function filterDeanApprovalStatus(status, btn) {
            currentDeanStatusFilter = status;
            document.querySelectorAll('.status-overview-pills .status-pill').forEach(el => el.classList.remove('active'));
            if (btn) btn.classList.add('active');

            const pendingSec = document.getElementById('section-dean-pending-apps');
            const approvedSec = document.getElementById('section-dean-approved-apps');
            const rejectedSec = document.getElementById('section-dean-rejected-apps');

            if (pendingSec) pendingSec.style.display = (status === 'all' || status === 'pending') ? '' : 'none';
            if (approvedSec) approvedSec.style.display = (status === 'all' || status === 'approved') ? '' : 'none';
            if (rejectedSec) rejectedSec.style.display = (status === 'all' || status === 'rejected') ? '' : 'none';

            applyDeanApprovalsFilters();
        }

        document.addEventListener('DOMContentLoaded', function() {
            const urlParams = new URLSearchParams(window.location.search);
            const cat = urlParams.get('category');
            if (cat) {
                filterDeanApprovalCategory(cat);
                const pendingSec = document.getElementById('section-dean-pending-apps');
                if (pendingSec) {
                    pendingSec.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    pendingSec.style.transition = 'box-shadow 0.4s ease, border-color 0.4s ease';
                    pendingSec.style.borderRadius = 'var(--radius-md)';
                    pendingSec.style.boxShadow = '0 0 0 3px rgba(59, 130, 246, 0.45)';
                    setTimeout(() => {
                        pendingSec.style.boxShadow = 'none';
                    }, 2500);
                }
            }
        });

        function openDeanReviewModalFromElement(elem) {
            const row = elem.closest('.dean-approval-row');
            if (!row) return;
            const b64 = row.getAttribute('data-app-base64');
            if (b64) {
                try {
                    const jsonStr = decodeURIComponent(escape(atob(b64)));
                    const data = JSON.parse(jsonStr);
                    openDeanReviewModal(data);
                    return;
                } catch(e) {
                    try {
                        const data = JSON.parse(atob(b64));
                        openDeanReviewModal(data);
                        return;
                    } catch(err) {
                        console.error("Error parsing base64 data:", err);
                    }
                }
            }
            const jsonStr = row.getAttribute('data-app-json');
            if (jsonStr) {
                try {
                    const data = JSON.parse(jsonStr);
                    openDeanReviewModal(data);
                } catch(e) {
                    console.error("Error opening dean review modal:", e);
                }
            }
        }

        function openDeanReviewModal(data) {
            document.getElementById('modal-dean-student-name').textContent = data.name;
            document.getElementById('modal-dean-student-id').textContent = data.studentId;
            document.getElementById('modal-dean-receipt-docket-no').textContent = data.docketNo || ('#DEAN-DOC-' + data.studentId + '-26');
            document.getElementById('modal-dean-barcode-hash').textContent = 'SEC-DEAN-2026-' + data.studentId + '-V' + (Math.abs(data.studentId.split('').reduce((a,b)=>((a<<5)-a)+b.charCodeAt(0),0)) % 90000 + 10000);
            document.getElementById('modal-dean-receipt-timestamp').textContent = data.createdAt || new Date().toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });

            // Dynamic Category badge & title
            const catLower = (data.category || '').toLowerCase();
            let badgeColor = 'secondary';
            if (catLower.includes('credit') || catLower.includes('transfer')) {
                badgeColor = 'warning';
            } else if (catLower.includes('international')) {
                badgeColor = 'purple';
            } else if (catLower.includes('exchange')) {
                badgeColor = 'info';
            } else if (catLower.includes('direct')) {
                badgeColor = 'secondary';
            } else {
                badgeColor = 'info';
            }
            document.getElementById('modal-dean-category-badge').innerHTML = '<span class="badge badge-' + badgeColor + '">' + data.category + '</span>';
            document.getElementById('modal-dean-receipt-title').textContent = data.category + ' Endorsement Docket';

            // Program & cohort
            document.getElementById('modal-dean-program-cohort').textContent = (data.program || 'Not assigned') + ' • Cohort ' + (data.cohort || 'Not assigned');
            document.getElementById('modal-dean-assigned-pic').textContent = data.pic || 'Unassigned';

            // Pillbox summary updates
            if (document.getElementById('modal-dean-pill-id')) {
                document.getElementById('modal-dean-pill-id').textContent = data.studentId || '';
            }
            if (document.getElementById('modal-dean-pill-program')) {
                document.getElementById('modal-dean-pill-program').textContent = (data.program || 'Not assigned') + ' • ' + (data.cohort || 'Not assigned');
            }
            if (document.getElementById('modal-dean-profile-badge')) {
                document.getElementById('modal-dean-profile-badge').textContent = (data.name ? data.name + ' • ' : '') + (data.studentId || '');
            }
            if (document.getElementById('modal-dean-audit-badge')) {
                const count = (data.exemptionModules && data.exemptionModules.length) ? data.exemptionModules.length : 0;
                document.getElementById('modal-dean-audit-badge').textContent = count + ' Evaluation Items';
            }
            if (document.getElementById('modal-dean-doc-badge')) {
                document.getElementById('modal-dean-doc-badge').textContent = data.docUrl ? '1 Attached File' : 'No File';
            }

            // Reset accordions to compact state
            document.querySelectorAll('#dean-accordion-group .ticket-accordion-card').forEach(card => card.classList.remove('open'));

            // Status badge
            let statusHtml = '<span class="badge badge-warning"><span class="material-symbols-outlined" style="font-size: 13px;">hourglass_top</span> Pending Endorsement</span>';
            if (data.status === 'approved') {
                statusHtml = '<span class="badge badge-success"><span class="material-symbols-outlined" style="font-size: 13px;">check_circle</span> Endorsed</span>';
            } else if (data.status === 'rejected') {
                statusHtml = '<span class="badge badge-danger"><span class="material-symbols-outlined" style="font-size: 13px;">cancel</span> Rejected</span>';
            }
            document.getElementById('modal-dean-current-status').innerHTML = statusHtml;

            // Render only recorded exemption module codes and their actual aggregate credits.
            const tbody = document.getElementById('modal-dean-receipt-items-tbody');
            tbody.replaceChildren();
            const modules = Array.isArray(data.exemptionModules) ? data.exemptionModules : [];
            const addRow = values => {
                const tr = document.createElement('tr');
                values.forEach(value => { const td = document.createElement('td'); td.textContent = String(value); tr.appendChild(td); });
                tbody.appendChild(tr);
            };
            modules.forEach((code, index) => addRow([index + 1, code, 'Recorded exemption', 'Included in total']));
            if (modules.length) addRow(['', 'Total recorded exemptions', modules.length + ' modules', (data.exemptionCredits ?? 0) + ' credits']);
            else addRow(['', 'No exemption modules recorded', 'No academic verification claimed', '—']);

            // Doc details & summary
            document.getElementById('modal-dean-doc-summary').textContent = data.docDesc || 'No document review summary recorded.';

            // Attachment link
            const attachContainer = document.getElementById('modal-dean-doc-attachment');
            if (data.docUrl) {
                attachContainer.innerHTML = '<a href="' + data.docUrl + '" target="_blank" class="btn btn-secondary" style="font-size: 0.75rem; display: inline-flex; align-items: center; gap: 0.3rem; padding: 0.3rem 0.65rem;"><span class="material-symbols-outlined" style="font-size: 15px;">download</span><span>View Attached File</span></a>';
            } else {
                attachContainer.innerHTML = '<span style="font-size: 0.75rem; color: #94a3b8; font-style: italic;">No attachment uploaded</span>';
            }

            // Forms
            document.getElementById('modal-dean-form-approve').action = data.approveUrl;
            document.getElementById('modal-dean-form-reject').action = data.rejectUrl;
            document.getElementById('modal-dean-transcript-link').href = data.transcriptUrl;
            document.getElementById('modal-dean-decision-remarks').value = '';

            const modal = document.getElementById('modal-dean-review-application');
            modal.style.display = 'flex';
        }

        function closeDeanReviewModal() {
            const modal = document.getElementById('modal-dean-review-application');
            modal.style.display = 'none';
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeDeanReviewModal();
            }
        });

        function submitDeanModalDecision(type) {
            const remarks = document.getElementById('modal-dean-decision-remarks').value.trim();
            if (type === 'approve') {
                document.getElementById('hidden-dean-approve-remarks').value = remarks || 'Endorsed and approved via Dean Review Modal.';
                return confirm('Grant official Dean ENDORSEMENT and unlock this student into the active directory?');
            } else {
                if (!remarks) {
                    alert('Please enter a rejection reason or audit remarks before rejecting.');
                    document.getElementById('modal-dean-decision-remarks').focus();
                    return false;
                }
                document.getElementById('hidden-dean-reject-remarks').value = remarks;
                return confirm('Reject this student application?');
            }
        }

        if (typeof toggleTicketSection !== 'function') {
            window.toggleTicketSection = function(cardElement) {
                if (!cardElement) return;
                cardElement.classList.toggle('open');
            };
        }

        if (typeof toggleAllTicketSections !== 'function') {
            window.toggleAllTicketSections = function(groupId) {
                const group = document.getElementById(groupId);
                if (!group) return;
                const cards = group.querySelectorAll('.ticket-accordion-card');
                const anyClosed = Array.from(cards).some(c => !c.classList.contains('open'));
                cards.forEach(c => {
                    if (anyClosed) {
                        c.classList.add('open');
                    } else {
                        c.classList.remove('open');
                    }
                });
            };
        }
    </script>
@endif

<!-- ========================================== -->
<!-- VIEW 3: STUDENT ACADEMIC DIRECTORY         -->
<!-- ========================================== -->
@if($view === 'students')
    @php
        $statusCategories = [
            'Credit Transfer' => [
                'label' => 'Credit Transfer & Exemption Candidates',
                'icon' => 'verified_user',
                'card_class' => 'group-credit-transfer',
                'badge_class' => 'badge-warning',
            ],
            'Normal' => [
                'label' => 'Normal Academic Track Students',
                'icon' => 'school',
                'card_class' => 'group-normal',
                'badge_class' => 'badge-success',
            ],
            'International' => [
                'label' => 'International Cohort Students',
                'icon' => 'public',
                'card_class' => 'group-international',
                'badge_class' => 'badge-purple',
            ],
            'Exchange' => [
                'label' => 'Exchange & Mobility Students',
                'icon' => 'swap_horiz',
                'card_class' => 'group-exchange',
                'badge_class' => 'badge-info',
            ],
            'Direct Entry' => [
                'label' => 'Direct Entry Track Students',
                'icon' => 'input',
                'card_class' => 'group-direct-entry',
                'badge_class' => 'badge-secondary',
            ],
        ];

        $groupedDeanStudents = $directoryStudents->groupBy(function($st) {
            return $st->student_type ?: 'Normal';
        });
    @endphp

    <div class="card" style="margin-bottom: 1.5rem;">
        <div class="card-title flex-between">
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <span class="material-symbols-outlined" style="color: var(--primary);">person_search</span>
                <span>Faculty Student Roster (View-Only Transcript Audits)</span>
            </div>
            <div style="display: flex; align-items: center; gap: 10px;">
                <span class="badge badge-secondary">{{ $directoryStudents->count() }} Approved Students</span>
                <div class="card-info-wrap" title="Search and select any student profile to inspect their credit breakdown, GPAs, and graduation eligibility checks.">
                    <span class="material-symbols-outlined card-info-icon">info</span>
                    <span class="card-info-popover">Search and select any student profile to inspect their credit breakdown, GPAs, and graduation eligibility checks.</span>
                </div>
            </div>
        </div>

        <!-- Live Student Search Bar -->
        <div style="margin: 0.5rem 0 1rem 0; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem;">
            <div style="position: relative; max-width: 340px; width: 100%;">
                <span class="material-symbols-outlined" style="position: absolute; left: 10px; top: 8px; font-size: 18px; color: var(--text-secondary); pointer-events: none;">search</span>
                <input type="text" id="dean-student-search" placeholder="Search student name, ID or programme..." oninput="filterDeanStudentsLive(this.value)" onkeydown="if(event.key === 'Enter') { event.preventDefault(); return false; }" style="width: 100%; height: 34px; padding: 0 12px 0 34px; border-radius: 6px; border: 1px solid var(--border); font-size: 12.5px; outline: none; background: var(--surface);">
            </div>
            <div id="dean-search-count" style="font-size: 12px; color: var(--text-secondary);"></div>
        </div>

        <!-- Status Overview Pills -->
        <div class="status-overview-pills" style="margin-bottom: 0;">
            <span class="status-summary-pill active">
                <span class="material-symbols-outlined" style="font-size: 16px;">groups</span>
                <span>All Active</span>
                <span class="count-tag">{{ $directoryStudents->count() }}</span>
            </span>
            @foreach($statusCategories as $typeKey => $meta)
                @php $catCount = isset($groupedDeanStudents[$typeKey]) ? $groupedDeanStudents[$typeKey]->count() : 0; @endphp
                @if($catCount > 0)
                    <span class="status-summary-pill">
                        <span class="material-symbols-outlined" style="font-size: 16px;">{{ $meta['icon'] }}</span>
                        <span>{{ $typeKey }}</span>
                        <span class="count-tag">{{ $catCount }}</span>
                    </span>
                @endif
            @endforeach
        </div>
    </div>

    @forelse($statusCategories as $typeKey => $meta)
        @if(isset($groupedDeanStudents[$typeKey]) && $groupedDeanStudents[$typeKey]->count() > 0)
            @php $groupList = $groupedDeanStudents[$typeKey]; @endphp
            <div class="status-group-card {{ $meta['card_class'] }}">
                <div class="status-group-header">
                    <div class="status-group-header-left">
                        <div class="status-group-icon-badge">
                            <span class="material-symbols-outlined">{{ $meta['icon'] }}</span>
                        </div>
                        <div class="status-group-title">{{ $meta['label'] }}</div>
                    </div>
                    <div>
                        <span class="badge {{ $meta['badge_class'] }}" style="font-size: 0.8rem; padding: 0.35rem 0.75rem;">
                            {{ $groupList->count() }} {{ $groupList->count() === 1 ? 'Student' : 'Students' }}
                        </span>
                    </div>
                </div>

                <div class="table-responsive" style="border: none; box-shadow: none; margin-bottom: 0;">
                    <table>
                        <thead>
                            <tr>
                                <th style="white-space: nowrap !important; width: 120px;">Student ID</th>
                                <th style="white-space: nowrap !important; min-width: 180px;">Full Name</th>
                                <th style="white-space: nowrap !important; min-width: 110px;">Academic Program</th>
                                <th style="white-space: nowrap !important; min-width: 130px;">Current Intake</th>
                                <th style="white-space: nowrap !important; min-width: 110px;">Category</th>
                                <th style="white-space: nowrap !important; min-width: 120px;">Completed Credits</th>
                                <th style="white-space: nowrap !important; text-align: right; min-width: 130px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($groupList as $student)
                                @php
                                    $earnedCredits = $student->academicRecords
                                        ? $student->academicRecords->filter(fn($r) => $r->is_latest_passing_attempt || $r->grade === 'EX')->sum(fn($r) => $r->module ? $r->module->credit_hours : 0)
                                        : 0;
                                @endphp
                                <tr>
                                    <td style="white-space: nowrap;"><code>{{ $student->student_id }}</code></td>
                                    <td style="white-space: nowrap; font-weight: 500; min-width: 180px;">{{ $student->name }}</td>
                                    <td style="white-space: nowrap;">{{ $student->program_code }}</td>
                                    <td style="white-space: nowrap; min-width: 130px;">{{ $student->intake_semester ?? 'N/A' }}</td>
                                    <td style="white-space: nowrap;">
                                        <span class="badge {{ $meta['badge_class'] }}">
                                            {{ $student->student_type ?: 'Normal' }}
                                        </span>
                                    </td>
                                    <td style="white-space: nowrap;">
                                        <span style="font-weight: 700; color: #0284c7;">{{ $earnedCredits }}</span>
                                        <span style="font-size: 11px; color: #64748b;">/ {{ $student->program_code === 'DIT' ? '84' : '90' }} cr</span>
                                    </td>
                                    <td style="text-align: right; white-space: nowrap;">
                                        <a href="{{ route('dean.student-transcript', $student->id) }}" class="btn btn-secondary" style="padding: 0.35rem 0.65rem; font-size: 0.8rem; display: inline-flex; align-items: center; gap: 0.25rem; white-space: nowrap;">
                                            <span>View Transcript</span>
                                            <span class="material-symbols-outlined" style="font-size: 14px;">arrow_forward</span>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    @empty
        <div class="card" style="text-align: center; padding: 2.5rem; color: var(--text-secondary);">
            <span class="material-symbols-outlined" style="font-size: 2.5rem; color: var(--border);">person_off</span>
            <p style="margin-top: 0.5rem;">No student records found.</p>
        </div>
    @endforelse
@endif

<script>
    function filterDeanStudentsLive(query) {
        const q = (query || '').toLowerCase().trim();
        let totalFound = 0;
        document.querySelectorAll('.status-group-card').forEach(card => {
            let visibleInCard = 0;
            card.querySelectorAll('tbody tr').forEach(row => {
                const text = (row.textContent || '').toLowerCase();
                if (!q || text.includes(q)) {
                    row.style.display = '';
                    visibleInCard++;
                    totalFound++;
                } else {
                    row.style.display = 'none';
                }
            });
            card.style.display = (visibleInCard > 0 || !q) ? '' : 'none';
        });
        const countEl = document.getElementById('dean-search-count');
        if (countEl) {
            countEl.textContent = q ? `Found ${totalFound} student(s) matching "${q}"` : '';
        }
    }
</script>
@endsection
