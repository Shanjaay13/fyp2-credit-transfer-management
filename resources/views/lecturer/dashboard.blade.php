@extends('layouts.app')

@section('title', 'Lecturer Console')

@section('content')
@php
    $view = request('view', 'overview');
@endphp

<!-- CONTEXTUAL BREADCRUMBS -->
<nav class="breadcrumb">
    <a href="{{ route('lecturer.dashboard') }}">Lecturer Portal</a>
    <span class="material-symbols-outlined" style="font-size: 14px;">chevron_right</span>
    @if($view === 'overview')
        <span class="breadcrumb-active">Lecturer Overview</span>
    @elseif($view === 'students')
        <span class="breadcrumb-active">Student Directory</span>
    @elseif($view === 'plans')
        <span class="breadcrumb-active">Master Study Plans</span>
    @endif
</nav>

<!-- DYNAMIC CONTEXTUAL PAGE HEADER -->
<div class="page-header-bar">
    <div class="page-header-content">
        @if($view === 'overview')
            <h1>Academic Lecturer Console</h1>
            <p class="page-subtitle">Academic overview, student profile inspection, and curriculum track review.</p>
        @elseif($view === 'students')
            <h1>Student Academic Directory</h1>
            <p class="page-subtitle">View-only directory of student profiles, intake tracks, and credit completions.</p>
        @elseif($view === 'plans')
            <h1>Master Curriculum Plans</h1>
            <p class="page-subtitle">Read-only inspection of active master study plan curriculum tracks across program options.</p>
        @endif
    </div>
    <div class="page-header-actions">
        <span class="badge badge-secondary" style="padding: 0.45rem 0.85rem; font-size: 0.8rem;">
            <span class="material-symbols-outlined" style="font-size: 16px;">visibility</span>
            <span>View-Only Mode</span>
        </span>
    </div>
</div>

<!-- PERSISTENT SUB-NAVIGATION TABS (SEGMENTED PILL) -->
<div class="dashboard-tabs">
    <a href="{{ route('lecturer.dashboard', ['view' => 'overview']) }}" class="dashboard-tab {{ $view === 'overview' ? 'active' : '' }}">
        <span class="material-symbols-outlined">dashboard</span>
        <span>Lecturer Overview</span>
    </a>
    <a href="{{ route('lecturer.dashboard', ['view' => 'students']) }}" class="dashboard-tab {{ $view === 'students' ? 'active' : '' }}">
        <span class="material-symbols-outlined">school</span>
        <span>Student Directory</span>
    </a>
    <a href="{{ route('lecturer.dashboard', ['view' => 'plans']) }}" class="dashboard-tab {{ $view === 'plans' ? 'active' : '' }}">
        <span class="material-symbols-outlined">menu_book</span>
        <span>Master Study Plans</span>
    </a>
</div>

<!-- OVERVIEW MODE: CLEAN & INTUITIVE LECTURER PORTAL -->
@if($view === 'overview')
    <!-- 3 KPI Stat Widgets -->
    <div class="kpi-grid" style="grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));">
        <div class="kpi-card">
            <div class="kpi-icon kpi-icon-primary">
                <span class="material-symbols-outlined">badge</span>
            </div>
            <div>
                <div class="kpi-title">Monitored Students</div>
                <div class="kpi-val">{{ count($studentSummaries) }}</div>
                <div class="kpi-subtext">Active student records</div>
            </div>
        </div>

        <div class="kpi-card">
            <div class="kpi-icon kpi-icon-info">
                <span class="material-symbols-outlined">menu_book</span>
            </div>
            <div>
                <div class="kpi-title">Master Study Plans</div>
                <div class="kpi-val">{{ $studyPlans->count() }}</div>
                <div class="kpi-subtext">Active curriculum tracks</div>
            </div>
        </div>

        <div class="kpi-card">
            <div class="kpi-icon kpi-icon-success">
                <span class="material-symbols-outlined">visibility</span>
            </div>
            <div>
                <div class="kpi-title">Access Permission</div>
                <div class="kpi-val" style="font-size: 1.15rem; color: var(--success);">Read-Only</div>
                <div class="kpi-subtext">Academic inspection enabled</div>
            </div>
        </div>
    </div>

    <!-- 2-Column Overview Layout -->
    <div class="grid grid-3 gap-3" style="margin-bottom: 2rem;">
        <!-- Left: Students Snapshot (Span 2) -->
        <div class="card" style="grid-column: span 2; margin-bottom: 0; display: flex; flex-direction: column;">
            <div class="card-title flex-between">
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <span class="material-symbols-outlined" style="color: var(--primary);">recent_actors</span>
                    <span>Student Records Snapshot</span>
                </div>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <div class="card-info-wrap" title="Snapshot of enrolled students with completed credit counts and academic standing.">
                        <span class="material-symbols-outlined card-info-icon">info</span>
                        <span class="card-info-popover">Snapshot of enrolled students with completed credit counts and academic standing.</span>
                    </div>
                    <a href="{{ route('lecturer.dashboard', ['view' => 'students']) }}" class="btn btn-secondary" style="padding: 0.35rem 0.75rem; font-size: 0.8rem;">
                        View All ({{ count($studentSummaries) }}) <span class="material-symbols-outlined" style="font-size: 16px;">arrow_forward</span>
                    </a>
                </div>
            </div>

            @if($studentSummaries->isEmpty())
                <div style="padding: 2.5rem; text-align: center; color: var(--on-surface-variant);">
                    <span class="material-symbols-outlined" style="font-size: 3rem; color: var(--outline);">school</span>
                    <p style="margin-top: 0.5rem; font-size: 0.9rem;">No students found in the portal yet.</p>
                </div>
            @else
                <div class="table-container" style="border: none; flex: 1;">
                    <table class="table" style="margin-bottom: 0;">
                        <thead>
                            <tr>
                                <th style="white-space: nowrap !important; min-width: 110px;">Student ID</th>
                                <th style="white-space: nowrap !important; min-width: 180px;">Name</th>
                                <th style="white-space: nowrap !important; min-width: 110px;">Category</th>
                                <th style="white-space: nowrap !important; min-width: 140px;">Intake &amp; Track</th>
                                <th style="white-space: nowrap !important; min-width: 130px;">Completed Credits</th>
                                <th style="white-space: nowrap !important; text-align: right; min-width: 90px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($studentSummaries->take(6) as $item)
                                @php $st = $item['model']; @endphp
                                <tr>
                                    <td style="white-space: nowrap;">
                                        <span style="font-family: monospace; font-weight: 700; color: var(--primary);">{{ $st->student_id }}</span>
                                    </td>
                                    <td style="white-space: nowrap; min-width: 180px;">
                                        <div style="font-weight: 600; color: var(--on-surface); white-space: nowrap;">{{ $st->name }}</div>
                                    </td>
                                    <td style="white-space: nowrap;">
                                        <span class="badge badge-{{ $st->student_type === 'Credit Transfer' ? 'warning' : ($st->student_type === 'Exchange' ? 'info' : 'success') }}">
                                            {{ $st->student_type ?? 'Normal' }}
                                        </span>
                                    </td>
                                    <td style="white-space: nowrap; min-width: 140px;">
                                        <div style="font-size: 0.85rem; font-weight: 500; white-space: nowrap;">{{ $st->intake_semester ?? '-' }} ({{ $st->intake_type ?? 'Intake A' }})</div>
                                    </td>
                                    <td>
                                        <span style="font-weight: 700; color: var(--primary);">{{ $item['completed_credits'] }}</span>
                                        <span style="color: var(--on-surface-variant); font-size: 0.8rem;">/ 90 cr</span>
                                    </td>
                                    <td style="text-align: right;">
                                        <a href="{{ route('lecturer.student-detail', $st->id) }}" class="btn btn-secondary" style="padding: 0.25rem 0.6rem; font-size: 0.75rem;">
                                            Inspect
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <!-- Right: Portal Shortcuts & Information (Span 1) -->
        <div style="display: flex; flex-direction: column; gap: 1rem;">
            <!-- Quick Shortcuts -->
            <div class="card" style="margin-bottom: 0;">
                <div class="card-title flex-between" style="margin-bottom: 0.75rem;">
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <span class="material-symbols-outlined" style="color: var(--primary); font-size: 1.25rem;">bolt</span>
                        <span>Portal Shortcuts</span>
                    </div>
                    <div class="card-info-wrap" title="Quick navigation to the student directory and master degree study plans.">
                        <span class="material-symbols-outlined card-info-icon">info</span>
                        <span class="card-info-popover">Quick navigation to the student directory and master degree study plans.</span>
                    </div>
                </div>

                <a href="{{ route('lecturer.dashboard', ['view' => 'students']) }}" class="quick-action-link">
                    <div class="quick-action-link-left">
                        <span class="material-symbols-outlined" style="color: var(--primary);">school</span>
                        <span>Student Directory</span>
                    </div>
                    <span class="material-symbols-outlined" style="font-size: 18px; color: var(--on-surface-variant);">chevron_right</span>
                </a>

                <a href="{{ route('lecturer.dashboard', ['view' => 'plans']) }}" class="quick-action-link">
                    <div class="quick-action-link-left">
                        <span class="material-symbols-outlined" style="color: #6366f1;">menu_book</span>
                        <span>Master Study Plans</span>
                    </div>
                    <span class="material-symbols-outlined" style="font-size: 18px; color: var(--on-surface-variant);">chevron_right</span>
                </a>
            </div>

            <!-- Helpful Guidance -->
            <div class="card" style="margin-bottom: 0;">
                <div class="card-title flex-between" style="margin-bottom: 0;">
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <span class="material-symbols-outlined" style="color: var(--info); font-size: 1.25rem;">info</span>
                        <span>Lecturer Guidance</span>
                    </div>
                    <div class="card-info-wrap" title="Use the Global Search at the top bar or the Student Directory in the sidebar to look up student transcripts, credit completion rates, and intake curriculum paths.">
                        <span class="material-symbols-outlined card-info-icon">info</span>
                        <span class="card-info-popover">Use the Global Search at the top bar or the Student Directory in the sidebar to look up student transcripts, credit completion rates, and intake curriculum paths.</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif

<!-- DEEP-DIVE VIEW 1: STUDENT DIRECTORY -->
@if($view === 'students')
    @php
        $statusCategories = [
            'Credit Transfer' => [
                'label' => 'Credit Transfer & Exemption Candidates',
                'desc' => 'Students admitted with advanced standing and module exemptions from prior institutions.',
                'icon' => 'verified_user',
                'card_class' => 'group-credit-transfer',
                'badge_class' => 'badge-warning',
            ],
            'Normal' => [
                'label' => 'Normal Academic Track Students',
                'desc' => 'Standard undergraduate degree curriculum progression sequence.',
                'icon' => 'school',
                'card_class' => 'group-normal',
                'badge_class' => 'badge-success',
            ],
            'International' => [
                'label' => 'International Cohort Students',
                'desc' => 'International full-degree students requiring visa and MQA compliance tracking.',
                'icon' => 'public',
                'card_class' => 'group-international',
                'badge_class' => 'badge-purple',
            ],
            'Exchange' => [
                'label' => 'Exchange & Mobility Students',
                'desc' => 'Inbound/outbound mobility semester exchange students.',
                'icon' => 'swap_horiz',
                'card_class' => 'group-exchange',
                'badge_class' => 'badge-info',
            ],
            'Direct Entry' => [
                'label' => 'Direct Entry Track Students',
                'desc' => 'Students articulated directly into advanced semesters from diplomas or partner pathways.',
                'icon' => 'input',
                'card_class' => 'group-direct-entry',
                'badge_class' => 'badge-secondary',
            ],
        ];

        $groupedLecturerStudents = collect($studentSummaries)->groupBy(function($item) {
            return $item['model']->student_type ?: 'Normal';
        });

        $totalLecturerStudents = count($studentSummaries);
    @endphp

    <div class="card" style="margin-bottom: 1.5rem;">
        <div class="card-title flex-between">
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <span class="material-symbols-outlined" style="color: var(--primary);">groups</span>
                <span>Student Profiles & Intake Directory</span>
            </div>
            <div style="display: flex; align-items: center; gap: 10px;">
                <span class="badge badge-secondary">{{ $totalLecturerStudents }} Students</span>
                <div class="card-info-wrap" title="Detailed student roster filtered by intake cohort, category, and degree specialization.">
                    <span class="material-symbols-outlined card-info-icon">info</span>
                    <span class="card-info-popover">Detailed student roster filtered by intake cohort, category, and degree specialization.</span>
                </div>
            </div>
        </div>

        <!-- Filter form -->
        <form action="{{ route('lecturer.dashboard') }}" method="GET" style="display: flex; gap: 0.75rem; margin-bottom: 1rem; flex-wrap: wrap;" onsubmit="return false;">
            <input type="hidden" name="view" value="students">
            <input type="text" name="search" id="lecturer-search-input" class="form-control" placeholder="Search by student name or ID..." value="{{ $search }}" oninput="filterLecturerStudentsLive(this.value)" onkeydown="if(event.key === 'Enter') { event.preventDefault(); return false; }" style="max-width: 280px;">
            <select name="intake_filter" class="form-control" style="max-width: 180px;">
                <option value="">-- All Intakes --</option>
                <option value="Jan 22" {{ $intakeFilter === 'Jan 22' ? 'selected' : '' }}>Jan 22</option>
                <option value="May 25" {{ $intakeFilter === 'May 25' ? 'selected' : '' }}>May 25</option>
                <option value="Sept 24" {{ $intakeFilter === 'Sept 24' ? 'selected' : '' }}>Sept 24</option>
                <option value="Jan 25" {{ $intakeFilter === 'Jan 25' ? 'selected' : '' }}>Jan 25</option>
            </select>
            <button type="submit" class="btn btn-primary">Filter</button>
            @if($search || $intakeFilter)
                <a href="{{ route('lecturer.dashboard', ['view' => 'students']) }}" class="btn btn-secondary">Clear</a>
            @endif
        </form>

        <!-- Status Overview Pills -->
        <div class="status-overview-pills" style="margin-bottom: 0;">
            <span class="status-summary-pill active">
                <span class="material-symbols-outlined" style="font-size: 16px;">groups</span>
                <span>All Active</span>
                <span class="count-tag">{{ $totalLecturerStudents }}</span>
            </span>
            @foreach($statusCategories as $typeKey => $meta)
                @php $catCount = isset($groupedLecturerStudents[$typeKey]) ? $groupedLecturerStudents[$typeKey]->count() : 0; @endphp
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

    @if($totalLecturerStudents === 0)
        <div class="card">
            <div style="padding: 2.5rem; text-align: center; color: var(--text-secondary);">No student profiles found matching criteria.</div>
        </div>
    @else
        @foreach($statusCategories as $typeKey => $meta)
            @if(isset($groupedLecturerStudents[$typeKey]) && $groupedLecturerStudents[$typeKey]->count() > 0)
                @php $groupList = $groupedLecturerStudents[$typeKey]; @endphp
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
                                    <th style="width: 120px;">Student ID</th>
                                    <th>Name & Email</th>
                                    <th>Program & Track</th>
                                    <th>Intake Cohort</th>
                                    <th>Completed Credits</th>
                                    <th style="text-align: right; width: 150px;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($groupList as $item)
                                    @php $st = $item['model']; @endphp
                                    <tr>
                                        <td><code>{{ $st->student_id }}</code></td>
                                        <td>
                                            <div style="font-weight: 700; color: var(--on-surface);">{{ $st->name }}</div>
                                            <div style="font-size: 0.75rem; color: var(--on-surface-variant);">{{ $st->email }}</div>
                                        </td>
                                        <td>
                                            <span style="font-weight: 600;">{{ $st->program_code ?? 'Not assigned' }}</span>
                                            <span style="color: var(--on-surface-variant); font-size: 0.8rem;">&bull; {{ $item['study_plan'] }}</span>
                                        </td>
                                        <td>
                                            <span class="badge badge-secondary" style="font-size: 0.75rem;">{{ $st->intake_semester ?? '-' }}</span>
                                        </td>
                                        <td>
                                            <strong>{{ $item['completed_credits'] }}</strong> / 90 Credits
                                        </td>
                                        <td style="text-align: right;">
                                            <a href="{{ route('lecturer.student-detail', $st->id) }}" class="btn btn-secondary" style="padding: 0.35rem 0.65rem; font-size: 0.8rem; display: inline-flex; align-items: center; gap: 0.3rem;">
                                                <span>Plan & Trail</span>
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
        @endforeach
    @endif
@endif

<!-- DEEP-DIVE VIEW 2: MASTER STUDY PLANS -->
@if($view === 'plans')
    <div class="card">
        <div class="card-title">
            <span>Active Master Study Plans (Read-Only Inspection)</span>
        </div>
        <p style="font-size: 0.9rem; color: var(--on-surface-variant); margin-bottom: 1.5rem;">
            Inspect standard curriculum master tracks across academic years and intake streams.
        </p>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Program</th>
                        <th>Track</th>
                        <th>Year</th>
                        <th>Total Modules</th>
                        <th style="text-align: right; width: 200px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($studyPlans as $plan)
                        <tr>
                            <td><code>{{ $plan->program_code }}</code></td>
                            <td style="font-weight: 600;">{{ $plan->track }}</td>
                            <td>{{ $plan->year }}</td>
                            <td><span class="badge badge-secondary">{{ $plan->modules->count() }} Modules ({{ $plan->modules->sum('credit_hours') }} Cr)</span></td>
                            <td style="text-align: right;">
                                <a href="{{ route('lecturer.study-plan', $plan->id) }}" class="btn btn-primary" style="padding: 0.35rem 0.75rem; font-size: 0.8rem; display: inline-flex; align-items: center; gap: 0.35rem;">
                                    <span class="material-symbols-outlined" style="font-size: 16px;">grid_view</span>
                                    <span>View Study Plan (3&times;3)</span>
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

<script>
    function filterLecturerStudentsLive(query) {
        const q = (query || '').toLowerCase().trim();
        document.querySelectorAll('.status-group-card').forEach(card => {
            let visibleInCard = 0;
            card.querySelectorAll('tbody tr').forEach(row => {
                const text = (row.textContent || '').toLowerCase();
                if (!q || text.includes(q)) {
                    row.style.display = '';
                    visibleInCard++;
                } else {
                    row.style.display = 'none';
                }
            });
            card.style.display = (visibleInCard > 0 || !q) ? '' : 'none';
        });
    }

    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.getElementById('lecturer-search-input');
        if (searchInput && searchInput.value) {
            filterLecturerStudentsLive(searchInput.value);
        }
    });
</script>
@endsection
