@extends('layouts.app')

@section('title', 'Administration Officer Portal')

@section('content')
@php
    $currentTab = request('tab', 'overview');

    $getInitials = function($name) {
        $parts = explode(' ', trim($name ?? 'AO'));
        if (count($parts) >= 2) {
            return strtoupper(substr($parts[0], 0, 1) . substr($parts[count($parts) - 1], 0, 1));
        }
        return strtoupper(substr($name ?? 'AO', 0, 2));
    };
@endphp

<!-- SVG Sprite Sheet -->
<svg xmlns="http://www.w3.org/2000/svg" style="display: none;">
    <symbol id="i-plus" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
    </symbol>
    <symbol id="i-users" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
    </symbol>
    <symbol id="i-file-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><path d="M9 15l2 2 4-4"/>
    </symbol>
    <symbol id="i-x" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
    </symbol>
    <symbol id="i-edit" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
    </symbol>
</svg>

<style>
/* Base Icons sizing */
svg.i {
    width: 16px;
    height: 16px;
    flex-shrink: 0;
    display: inline-block;
    vertical-align: middle;
}
svg.i-sm {
    width: 14px;
    height: 14px;
    flex-shrink: 0;
    display: inline-block;
    vertical-align: middle;
}

/* Institutional Design System Utilities */
.btn-ds {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    height: 38px;
    padding: 0 16px;
    border-radius: 9px;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
    transition: all 0.15s ease;
    border: 1px solid transparent;
    white-space: nowrap;
    box-sizing: border-box;
}
.btn-ds-sm {
    height: 32px;
    padding: 0 12px;
    font-size: 12px;
    border-radius: 8px;
    gap: 6px;
}
.btn-primary-ds {
    background: #2563eb;
    color: #ffffff !important;
    box-shadow: 0 1px 2px rgba(16,24,40,.06);
}
.btn-primary-ds:hover {
    background: #1d4ed8;
    color: #ffffff !important;
}
.btn-secondary-ds {
    background: #ffffff !important;
    border: 1px solid #cbd5e1 !important;
    color: #0f172a !important;
    box-shadow: 0 1px 2px rgba(16,24,40,.05);
}
.btn-secondary-ds:hover {
    background: #f8fafc !important;
    color: #0f172a !important;
    border-color: #94a3b8 !important;
}
.btn-ghost-ds {
    background: transparent;
    color: var(--blue-700, #2563eb);
    border: none;
}
.btn-ghost-ds:hover {
    background: var(--blue-50, #eff6ff);
}
.ds-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.05);
    margin-bottom: 2rem;
    overflow: hidden;
}
.ds-card-head {
    padding: 18px 24px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    border-bottom: 1px solid #e2e8f0;
}
.ds-card-title {
    font-size: 15px;
    font-weight: 700;
    color: #0f172a;
    margin: 0;
}
.table-container {
    overflow-x: auto !important;
    width: 100%;
    -webkit-overflow-scrolling: touch;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    background: #ffffff;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
    margin-bottom: 1.5rem;
}
.ds-table {
    width: 100%;
    min-width: 1080px;
    border-collapse: collapse;
    font-size: 13px;
}
.ds-table th {
    background: #f8fafc;
    color: #64748b;
    font-weight: 600;
    padding: 11px 16px;
    text-align: left;
    border-bottom: 1px solid #e2e8f0;
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    white-space: nowrap !important;
}
.ds-table td {
    padding: 14px 16px;
    border-bottom: 1px solid #f1f5f9;
    color: #334155;
    vertical-align: middle;
}
.badge-ds {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 3px 9px;
    border-radius: 9999px;
    font-size: 11.5px;
    font-weight: 600;
}
.badge-neutral { background: #f1f5f9; color: #475569; }
.badge-approved { background: #ecfdf5; color: #065f46; }
.badge-pending { background: #fffbeb; color: #b45309; }
.badge-dot { width: 6px; height: 6px; border-radius: 50%; background: currentColor; }

/* ---------------------------------------------------- */
/* Hero Card & Evenly Spaced Nav Tab Bar                */
/* ---------------------------------------------------- */
.officer-hero-card {
    background: linear-gradient(135deg, #0b132b 0%, #1c2541 60%, #1e293b 100%);
    color: #ffffff;
    border-radius: 16px;
    padding: 24px 28px 18px 28px;
    margin-bottom: 24px;
    box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.25), 0 8px 10px -6px rgba(15, 23, 42, 0.2);
    border: 1px solid rgba(255, 255, 255, 0.08);
}
.officer-hero-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 16px;
}
.officer-hero-info {
    display: flex;
    align-items: center;
    gap: 16px;
}
.officer-avatar {
    width: 52px;
    height: 52px;
    border-radius: 14px;
    background: rgba(56, 189, 248, 0.12);
    border: 1.5px solid rgba(56, 189, 248, 0.35);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    font-weight: 800;
    color: #38bdf8;
    flex-shrink: 0;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
}
.officer-title-row {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}
.officer-title {
    font-size: 22px;
    font-weight: 700;
    margin: 0;
    color: #ffffff;
    letter-spacing: -0.01em;
}
.officer-role-pill {
    background: rgba(56, 189, 248, 0.15);
    color: #7dd3fc;
    border: 1px solid rgba(56, 189, 248, 0.3);
    font-size: 11.5px;
    font-weight: 600;
    padding: 3px 10px;
    border-radius: 9999px;
    letter-spacing: 0.01em;
}
.officer-subtitle {
    font-size: 13px;
    color: #94a3b8;
    margin-top: 5px;
    line-height: 1.4;
}
.officer-subtitle strong {
    color: #f8fafc;
}
.officer-hero-actions {
    display: flex;
    gap: 10px;
    align-items: center;
    flex-wrap: wrap;
}
.officer-hero-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    height: 38px;
    padding: 0 16px;
    border-radius: 9px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.18s ease;
    white-space: nowrap;
    border: 1px solid transparent;
}
.officer-hero-btn svg {
    width: 14px;
    height: 14px;
    flex-shrink: 0;
}
.officer-hero-btn-primary {
    background: #2563eb;
    color: #ffffff;
    box-shadow: 0 2px 6px rgba(37, 99, 235, 0.35);
}
.officer-hero-btn-primary:hover {
    background: #1d4ed8;
    box-shadow: 0 4px 10px rgba(37, 99, 235, 0.45);
    transform: translateY(-1px);
}
.officer-hero-btn-secondary {
    background: rgba(255, 255, 255, 0.08);
    color: #ffffff !important;
    border: 1px solid rgba(255, 255, 255, 0.25);
    backdrop-filter: blur(8px);
}
.officer-hero-btn-secondary:hover {
    background: rgba(255, 255, 255, 0.16);
    border-color: rgba(255, 255, 255, 0.4);
    color: #ffffff !important;
    transform: translateY(-1px);
}

/* Evenly Spaced Nav Tab Grid */
.officer-nav-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
    gap: 10px;
    margin-top: 24px;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
    padding-top: 16px;
    width: 100%;
}
.officer-nav-tab,
.officer-nav-tab:link,
.officer-nav-tab:visited {
    display: flex;
    align-items: center;
    justify-content: center;
    text-align: center;
    min-height: 44px;
    height: auto;
    padding: 10px;
    border-radius: 6px;
    font-size: 13px !important;
    font-weight: 600 !important;
    line-height: 1.5 !important;
    white-space: normal !important;
    color: #94a3b8 !important;
    text-decoration: underline !important;
    text-decoration-color: rgba(148, 163, 184, 0.4) !important;
    text-underline-offset: 8px !important;
    text-decoration-thickness: 1.5px !important;
    background: transparent;
    border: none;
    transition: all 0.15s ease;
    cursor: pointer;
    box-sizing: border-box;
    width: 100%;
}
.officer-nav-tab:hover {
    color: #ffffff !important;
    text-decoration-color: #38bdf8 !important;
    background: rgba(255, 255, 255, 0.05);
}
.officer-nav-tab.active,
.officer-nav-tab.active:link,
.officer-nav-tab.active:visited {
    color: #38bdf8 !important;
    font-size: 13px !important;
    font-weight: 600 !important;
    text-decoration: underline !important;
    text-decoration-color: #38bdf8 !important;
    text-underline-offset: 8px !important;
    text-decoration-thickness: 2.5px !important;
    background: rgba(56, 189, 248, 0.08) !important;
}

@media (max-width: 1024px) {
    .officer-nav-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}
@media (max-width: 640px) {
    .officer-nav-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
</style>

<div class="ds-page" style="padding-bottom: 60px;">
    <!-- Top Identity Header Card -->
    <div class="officer-hero-card">
        <div class="officer-hero-top">
            <div class="officer-hero-info">
                <div class="officer-avatar">
                    {{ $getInitials($officer->name) }}
                </div>
                <div>
                    <div class="officer-title-row">
                        <h1 class="officer-title">Administration Officer Portal</h1>
                        <span class="officer-role-pill">
                            Role: Administration Officer (ID: 5)
                        </span>
                    </div>
                    <div class="officer-subtitle">
                        Officer: <strong>{{ $officer->name }}</strong> ({{ $officer->email }}) &bull; Operational Governance, Subaccounts, Registrations &amp; CT Assignments
                    </div>
                </div>
            </div>

            <div class="officer-hero-actions">
                <button type="button" onclick="openRegisterStudentModal()" class="officer-hero-btn officer-hero-btn-primary">
                    <svg class="i i-sm"><use href="#i-plus"/></svg>
                    <span>Register New Person</span>
                </button>
                <button type="button" onclick="openAddSubaccountModal()" class="officer-hero-btn officer-hero-btn-secondary">
                    <svg class="i i-sm"><use href="#i-users"/></svg>
                    <span>Add Subaccount</span>
                </button>
            </div>
        </div>

        <!-- Navigation Tabs: Symmetrical, Single-Line, Consistent 13px Font, Evenly Spaced with Aligned Underlines -->
        <div class="officer-nav-grid">
            <a href="{{ route('officer.dashboard', ['tab' => 'overview']) }}" class="officer-nav-tab {{ $currentTab === 'overview' ? 'active' : '' }}">
                Overview &amp; KPIs
            </a>
            <a href="{{ route('officer.dashboard', ['tab' => 'students']) }}" class="officer-nav-tab {{ $currentTab === 'students' ? 'active' : '' }}">
                All Students ({{ $students->count() }})
            </a>
            <a href="{{ route('officer.dashboard', ['tab' => 'staff']) }}" class="officer-nav-tab {{ $currentTab === 'staff' ? 'active' : '' }}" title="Academic Staff (PD, Dean, Lecturer)">
                Academic Staff ({{ $lecturers->count() }})
            </a>
            <a href="{{ route('officer.dashboard', ['tab' => 'subaccounts']) }}" class="officer-nav-tab {{ $currentTab === 'subaccounts' ? 'active' : '' }}">
                Subaccounts &amp; Roles ({{ $subaccounts->count() }})
            </a>
            <a href="{{ route('officer.dashboard', ['tab' => 'ct']) }}" class="officer-nav-tab {{ $currentTab === 'ct' ? 'active' : '' }}" title="Credit Transfer Review Queue & Reviewer assignment">
                Credit Transfer &amp; PIC ({{ $ctPendingStudents->count() }})
            </a>
            <a href="{{ route('officer.dashboard', ['tab' => 'audit']) }}" class="officer-nav-tab {{ $currentTab === 'audit' ? 'active' : '' }}">
                CRUD &amp; CT Action Logs ({{ $crudAuditLogs->count() }})
            </a>
        </div>
    </div>

    @if(session('success'))
        <div style="background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; padding: 12px 18px; border-radius: 8px; margin-bottom: 20px; font-weight: 500; font-size: 13.5px; display: flex; align-items: center; justify-content: space-between;">
            <div>{{ session('success') }}</div>
            <button onclick="this.parentElement.remove()" style="background: none; border: none; cursor: pointer; color: #065f46;">&times;</button>
        </div>
    @endif

    @if(!empty($errors) && (is_array($errors) ? count($errors) > 0 : $errors->any()))
        <div style="background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 18px; border-radius: 8px; margin-bottom: 20px; font-size: 13.5px;">
            <ul style="margin: 0; padding-left: 20px;">
                @foreach((is_array($errors) ? $errors : $errors->all()) as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- =================================================================== -->
    <!-- TAB 1: OVERVIEW & KPIS                                               -->
    <!-- =================================================================== -->
    @if($currentTab === 'overview')
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 24px;">
            <div class="ds-card" style="margin-bottom: 0; padding: 20px;">
                <div style="font-size: 12px; font-weight: 600; color: var(--ink-500); text-transform: uppercase;">Active Students</div>
                <div style="font-size: 28px; font-weight: 700; color: var(--ink-900); margin-top: 6px;">{{ $students->count() }}</div>
                <div style="font-size: 11.5px; color: var(--ink-400); margin-top: 4px;">{{ $trashedStudents->count() }} archived in ledger</div>
            </div>

            <div class="ds-card" style="margin-bottom: 0; padding: 20px;">
                <div style="font-size: 12px; font-weight: 600; color: var(--ink-500); text-transform: uppercase;">CT Reviews Pending</div>
                <div style="font-size: 28px; font-weight: 700; color: #b45309; margin-top: 6px;">{{ $ctPendingStudents->count() }}</div>
                <div style="font-size: 11.5px; color: var(--ink-400); margin-top: 4px;">Requires Reviewer assignment</div>
            </div>

            <div class="ds-card" style="margin-bottom: 0; padding: 20px;">
                <div style="font-size: 12px; font-weight: 600; color: var(--ink-500); text-transform: uppercase;">Academic Faculty</div>
                <div style="font-size: 28px; font-weight: 700; color: var(--ink-900); margin-top: 6px;">{{ $lecturers->count() }}</div>
                <div style="font-size: 11.5px; color: var(--ink-400); margin-top: 4px;">PDs, Deans & Lecturers</div>
            </div>

            <div class="ds-card" style="margin-bottom: 0; padding: 20px;">
                <div style="font-size: 12px; font-weight: 600; color: var(--ink-500); text-transform: uppercase;">Active Subaccounts</div>
                <div style="font-size: 28px; font-weight: 700; color: #1e40af; margin-top: 6px;">{{ $subaccounts->count() }}</div>
                <div style="font-size: 11.5px; color: var(--ink-400); margin-top: 4px;">Managed by Administration</div>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 20px;">
            <!-- Left: Pending Credit Transfer Queue -->
            <div class="ds-card">
                <div class="ds-card-head" style="display: flex; justify-content: space-between; align-items: center;">
                    <h2 class="ds-card-title">Credit Transfer Review Queue</h2>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <div class="card-info-wrap" title="Review incoming credit transfer dossiers, verify applicant payment status, and assign academic PICs.">
                            <span class="material-symbols-outlined card-info-icon">info</span>
                            <span class="card-info-popover">Review incoming credit transfer dossiers, verify applicant payment status, and assign academic PICs.</span>
                        </div>
                        <a href="{{ route('officer.dashboard', ['tab' => 'ct']) }}" class="btn-ds btn-ghost-ds btn-ds-sm">View All &rarr;</a>
                    </div>
                </div>
                <div class="table-container">
                    <table class="ds-table">
                        <thead>
                            <tr>
                                <th>Student ID</th>
                                <th>Name</th>
                                <th>Programme</th>
                                <th>Payment</th>
                                <th>Assigned reviewer</th>
                                <th style="text-align: right;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($ctPendingStudents->take(6) as $s)
                                <tr>
                                    <td class="mono-text" style="font-weight: 600;">{{ $s->student_id }}</td>
                                    <td>
                                        <div style="font-weight: 600; color: var(--ink-900);">{{ $s->name }}</div>
                                        <div style="font-size: 11px; color: var(--ink-400);">{{ $s->email }}</div>
                                    </td>
                                    <td><span class="badge-ds badge-neutral">{{ $s->program_code }}</span></td>
                                    <td>
                                        @if(($s->payment_status ?? 'paid') === 'paid')
                                            <span class="badge-ds badge-approved"><span class="badge-dot"></span>Paid</span>
                                        @else
                                            <span class="badge-ds badge-pending"><span class="badge-dot"></span>Pending</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($s->assignedPic)
                                            <span style="font-weight: 500; color: var(--blue-700);">{{ $s->assignedPic->name }}</span>
                                        @else
                                            <span style="color: var(--amber-700); font-weight: 600; display: inline-flex; align-items: center; gap: 3px;">
                                                <span class="material-symbols-outlined" style="font-size: 14px;">warning</span>
                                                <span>Unassigned</span>
                                            </span>
                                        @endif
                                    </td>
                                    <td style="text-align: right;">
                                        <button type="button" onclick="openAssignPicModal({{ $s->id }}, '{{ addslashes($s->name) }}', '{{ $s->student_id }}', '{{ $s->assigned_pic_id }}')" class="btn-ds btn-secondary-ds btn-ds-sm">
                                            Assign reviewer
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" style="text-align: center; color: var(--ink-400); padding: 24px;">No credit transfer reviews pending.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Right: Quick Officer Actions -->
            <div class="ds-card">
                <div class="ds-card-head" style="display: flex; align-items: center; justify-content: space-between;">
                    <h2 class="ds-card-title">Administrative Actions</h2>
                    <div class="card-info-wrap" title="Core officer workflows including student registration, subaccount provisioning, and faculty management.">
                        <span class="material-symbols-outlined card-info-icon">info</span>
                        <span class="card-info-popover">Core officer workflows including student registration, subaccount provisioning, and faculty management.</span>
                    </div>
                </div>
                <div style="padding: 16px; display: flex; flex-direction: column; gap: 12px;">
                    <div style="background: #f8fafc; border: 1px solid var(--border); border-radius: 8px; padding: 14px;">
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px;">
                            <h4 style="font-size: 13px; font-weight: 700; margin: 0; color: var(--ink-900);">New Person Registration</h4>
                            <div class="card-info-wrap" title="Register verified students who have completed payment and submitted official documents.">
                                <span class="material-symbols-outlined card-info-icon">info</span>
                                <span class="card-info-popover">Register verified students who have completed payment and submitted official documents.</span>
                            </div>
                        </div>
                        <button type="button" onclick="openRegisterStudentModal()" class="btn-ds btn-primary-ds" style="width: 100%;">
                            Register Student Dossier
                        </button>
                    </div>

                    <div style="background: #f8fafc; border: 1px solid var(--border); border-radius: 8px; padding: 14px;">
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px;">
                            <h4 style="font-size: 13px; font-weight: 700; margin: 0; color: var(--ink-900);">Subaccount Provisioning</h4>
                            <div class="card-info-wrap" title="Provision subaccounts for administration officers, academic advisors, program directors, and deans.">
                                <span class="material-symbols-outlined card-info-icon">info</span>
                                <span class="card-info-popover">Provision subaccounts for administration officers, academic advisors, program directors, and deans.</span>
                            </div>
                        </div>
                        <button type="button" onclick="openAddSubaccountModal()" class="btn-ds btn-secondary-ds" style="width: 100%;">
                            Add System Subaccount
                        </button>
                    </div>

                    <div style="background: #f8fafc; border: 1px solid var(--border); border-radius: 8px; padding: 14px;">
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px;">
                            <h4 style="font-size: 13px; font-weight: 700; margin: 0; color: var(--ink-900);">Academic Staff Directory</h4>
                            <div class="card-info-wrap" title="Add, update, or manage PD, Dean, and Lecturer profiles and assign operational roles.">
                                <span class="material-symbols-outlined card-info-icon">info</span>
                                <span class="card-info-popover">Add, update, or manage PD, Dean, and Lecturer profiles and assign operational roles.</span>
                            </div>
                        </div>
                        <button type="button" onclick="openAddStaffModal()" class="btn-ds btn-secondary-ds" style="width: 100%;">
                            Add Academic Staff Member
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- =================================================================== -->
    <!-- TAB 2: STUDENTS DIRECTORY & MANAGEMENT                               -->
    <!-- =================================================================== -->
    @if($currentTab === 'students')
        <div class="ds-card">
            <div class="ds-card-head" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
                <h2 class="ds-card-title">All Students Directory</h2>
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div class="card-info-wrap" title="Full soft-delete protection: records are hidden from active views but permanently preserved in audit ledgers.">
                        <span class="material-symbols-outlined card-info-icon">info</span>
                        <span class="card-info-popover">Full soft-delete protection: records are hidden from active views but permanently preserved in audit ledgers.</span>
                    </div>
                    <button type="button" onclick="openRegisterStudentModal()" class="btn-ds btn-primary-ds btn-ds-sm">
                        <svg class="i i-sm"><use href="#i-plus"/></svg>
                        <span>Register Student</span>
                    </button>
                </div>
            </div>

            <!-- Filter Bar -->
            <form method="GET" action="{{ route('officer.dashboard') }}" style="padding: 12px 20px; background: #f8fafc; border-bottom: 1px solid var(--border); display: flex; gap: 12px; flex-wrap: wrap; align-items: center;" onsubmit="return false;">
                <input type="hidden" name="tab" value="students">
                <input type="text" name="search_student" id="officer-student-search" value="{{ request('search_student') }}" placeholder="Search by name, student ID, email..." oninput="filterOfficerStudentsLive(this.value)" onkeydown="if(event.key === 'Enter') { event.preventDefault(); return false; }" style="height: 34px; padding: 0 12px; border-radius: 6px; border: 1px solid var(--border-strong); font-size: 12.5px; width: 260px;">
                <select name="prog_filter" style="height: 34px; padding: 0 10px; border-radius: 6px; border: 1px solid var(--border-strong); font-size: 12.5px;">
                    <option value="all">All Programmes</option>
                    <option value="BAI" {{ request('prog_filter') === 'BAI' ? 'selected' : '' }}>BAI</option>
                    <option value="BCS" {{ request('prog_filter') === 'BCS' ? 'selected' : '' }}>BCS</option>
                    <option value="BIT" {{ request('prog_filter') === 'BIT' ? 'selected' : '' }}>BIT</option>
                </select>
                <button type="submit" class="btn-ds btn-secondary-ds btn-ds-sm">Filter</button>
                @if(request()->has('search_student') || request()->has('prog_filter'))
                    <a href="{{ route('officer.dashboard', ['tab' => 'students']) }}" class="btn-ds btn-ghost-ds btn-ds-sm">Clear</a>
                @endif
            </form>

            <div class="table-container">
                <table class="ds-table">
                    <thead>
                        <tr>
                            <th style="white-space: nowrap !important; min-width: 110px;">Student ID</th>
                            <th style="white-space: nowrap !important; min-width: 190px;">Student Name</th>
                            <th style="white-space: nowrap !important; min-width: 100px;">Programme</th>
                            <th style="white-space: nowrap !important; min-width: 140px;">Intake &amp; Track</th>
                            <th style="white-space: nowrap !important; min-width: 150px;">Category / Status</th>
                            <th style="white-space: nowrap !important; min-width: 120px;">Payment Status</th>
                            <th style="white-space: nowrap !important; min-width: 160px;">Registration Document</th>
                            <th style="white-space: nowrap !important; min-width: 140px;">Assigned reviewer</th>
                            <th style="white-space: nowrap !important; min-width: 140px; text-align: right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($students as $st)
                            @php
                                $cat = $st->student_type ?: ($st->specialStatus ? $st->specialStatus->name : 'Normal');
                                $catLower = strtolower($cat);
                                if (str_contains($catLower, 'credit')) {
                                    $catAccent = '#ea580c';
                                    $catBadge = 'badge-ct';
                                    $catLabel = 'Credit Transfer';
                                } elseif (str_contains($catLower, 'international')) {
                                    $catAccent = '#7c3aed';
                                    $catBadge = 'badge-intl';
                                    $catLabel = 'International';
                                } elseif (str_contains($catLower, 'exchange')) {
                                    $catAccent = '#0284c7';
                                    $catBadge = 'badge-exchange';
                                    $catLabel = 'Exchange';
                                } elseif (str_contains($catLower, 'direct')) {
                                    $catAccent = '#0d9488';
                                    $catBadge = 'badge-direct';
                                    $catLabel = 'Direct Entry';
                                } else {
                                    $catAccent = '#16a34a';
                                    $catBadge = 'badge-normal';
                                    $catLabel = 'Normal';
                                }
                            @endphp
                            <tr style="border-left: 3.5px solid {{ $catAccent }};">
                                <td class="mono-text" style="font-weight: 600; white-space: nowrap;">
                                    <div style="display: inline-flex; align-items: center; gap: 6px;">
                                        <span style="width: 7px; height: 7px; border-radius: 50%; background: {{ $catAccent }}; flex-shrink: 0;" title="{{ $catLabel }} Category"></span>
                                        <code>{{ $st->student_id }}</code>
                                    </div>
                                </td>
                                <td style="min-width: 190px; white-space: nowrap;">
                                    <div style="font-weight: 600; color: var(--ink-900); white-space: nowrap;">{{ $st->name }}</div>
                                    <div style="font-size: 11px; color: var(--ink-400); white-space: nowrap;">{{ $st->email }}</div>
                                </td>
                                <td style="white-space: nowrap;"><span class="badge-ds badge-neutral">{{ $st->program_code }}</span></td>
                                <td style="white-space: nowrap; min-width: 140px;">
                                    <div style="font-weight: 600; color: var(--ink-800); white-space: nowrap;">{{ $st->intake_semester ?: 'Not assigned' }}</div>
                                    <div style="font-size: 11px; color: var(--ink-500); white-space: nowrap;">({{ $st->intake_type ?: 'Intake A' }})</div>
                                </td>
                                <td style="white-space: nowrap;">
                                    <span class="badge-ds {{ $catBadge }}"><span class="badge-dot"></span>{{ $catLabel }}</span>
                                </td>
                                <td style="white-space: nowrap;">
                                    @if(($st->payment_status ?? 'paid') === 'paid')
                                        <span class="badge-ds badge-approved"><span class="badge-dot"></span>Paid</span>
                                    @else
                                        <span class="badge-ds badge-pending"><span class="badge-dot"></span>Pending</span>
                                    @endif
                                </td>
                                <td style="white-space: nowrap;">
                                    @if($st->registration_file)
                                        <a href="{{ asset('storage/' . $st->registration_file) }}" target="_blank" class="file-chip-btn" style="text-decoration: none; white-space: nowrap;">
                                            <svg class="i i-sm"><use href="#i-file-check"/></svg>
                                            <span class="mono-text">{{ basename($st->registration_file) }}</span>
                                        </a>
                                    @elseif($st->credit_transfer_file)
                                        <a href="{{ asset('storage/' . $st->credit_transfer_file) }}" target="_blank" class="file-chip-btn" style="text-decoration: none; white-space: nowrap;">
                                            <svg class="i i-sm"><use href="#i-file-check"/></svg>
                                            <span class="mono-text">{{ basename($st->credit_transfer_file) }}</span>
                                        </a>
                                    @else
                                        <span style="font-size: 11.5px; color: var(--ink-400); font-style: italic; white-space: nowrap;">No doc attached</span>
                                    @endif
                                </td>
                                <td style="white-space: nowrap;">
                                    @if($st->assignedPic)
                                        <span style="font-weight: 500; color: var(--blue-700); white-space: nowrap;">{{ $st->assignedPic->name }}</span>
                                    @else
                                        <span style="color: var(--ink-400); font-size: 11.5px; white-space: nowrap;">Unassigned</span>
                                    @endif
                                </td>
                                <td style="text-align: right; white-space: nowrap;">
                                    <button type="button" onclick="openEditStudentModal({{ $st->id }}, '{{ addslashes($st->name) }}', '{{ $st->student_id }}', '{{ $st->email }}', '{{ $st->program_code }}', '{{ $st->intake_semester }}', '{{ $st->intake_type }}', '{{ $st->student_type }}', '{{ $st->payment_status ?? 'paid' }}', '{{ $st->assigned_pic_id }}')" class="btn-ds btn-secondary-ds btn-ds-sm">
                                        Edit
                                    </button>
                                    <button type="button" onclick="executeOfficerSoftDelete({{ $st->id }}, '{{ $st->student_id }}')" class="btn-ds btn-danger-ghost-ds btn-ds-sm">
                                        Archive
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" style="text-align: center; color: var(--ink-400); padding: 30px;">No students found matching query.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Archived Ledger -->
            @if($trashedStudents->count() > 0)
                <div style="background: #f8fafc; border-top: 1px solid var(--border); padding: 16px 20px;">
                    <h3 style="font-size: 13.5px; font-weight: 700; color: var(--ink-900); margin: 0 0 8px 0;">
                        Archived Students Ledger ({{ $trashedStudents->count() }} Records Retained in Database)
                    </h3>
                    <p style="font-size: 12px; color: var(--ink-600); margin: 0 0 12px 0;">
                        All data is preserved according to policy. Click <strong>Restore</strong> to reactivate any record.
                    </p>
                    <div style="display: flex; flex-direction: column; gap: 8px;">
                        @foreach($trashedStudents as $ts)
                            <div style="display: flex; justify-content: space-between; align-items: center; background: #ffffff; border: 1px solid var(--border); border-radius: 6px; padding: 8px 14px; font-size: 12.5px;">
                                <div>
                                    <strong style="color: var(--ink-900);">{{ $ts->name }}</strong>
                                    <span class="mono-text" style="color: var(--ink-500); margin-left: 6px;">({{ $ts->student_id }})</span>
                                    <span style="color: var(--ink-400); margin-left: 8px;">Archived: {{ $ts->deleted_at->diffForHumans() }}</span>
                                </div>
                                <form action="{{ route('officer.restore-student', $ts->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn-ds btn-secondary-ds btn-ds-sm">Restore Record</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    @endif

    <!-- =================================================================== -->
    <!-- TAB 3: ACADEMIC STAFF (PD, DEAN, LECTURER)                         -->
    <!-- =================================================================== -->
    @if($currentTab === 'staff')
        <div class="ds-card">
            <div class="ds-card-head" style="display: flex; justify-content: space-between; align-items: center;">
                <h2 class="ds-card-title">Academic Staff Directory (Lecturers, PD, Dean)</h2>
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div class="card-info-wrap" title="Administration officers can add, update, soft-delete, and reassign roles across faculty staff.">
                        <span class="material-symbols-outlined card-info-icon">info</span>
                        <span class="card-info-popover">Administration officers can add, update, soft-delete, and reassign roles across faculty staff.</span>
                    </div>
                    <button type="button" onclick="openAddStaffModal()" class="btn-ds btn-primary-ds btn-ds-sm">
                        <svg class="i i-sm"><use href="#i-plus"/></svg>
                        <span>Add Academic Staff</span>
                    </button>
                </div>
            </div>

            <div class="table-container">
                <table class="ds-table">
                    <thead>
                        <tr>
                            <th>Staff Name</th>
                            <th>Institutional Email</th>
                            <th>Role / Title</th>
                            <th>Assigned reviewer Count</th>
                            <th>Account Status</th>
                            <th style="text-align: right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($lecturers as $lec)
                            <tr>
                                <td>
                                    <div style="font-weight: 600; color: var(--ink-900);">{{ $lec->name }}</div>
                                </td>
                                <td class="mono-text" style="color: var(--ink-600); font-size: 12px;">{{ $lec->email }}</td>
                                <td>
                                    @if($lec->role_id === 2)
                                        <span class="badge-ds badge-direct" style="background: #eff6ff; color: #1e40af; border-color: #bfdbfe;">
                                            {{ $lec->isDean() ? 'Faculty Dean' : 'Program Director' }} (Role 2)
                                        </span>
                                    @else
                                        <span class="badge-ds badge-neutral">Lecturer / Advisor (Role 3)</span>
                                    @endif
                                </td>
                                <td>
                                    @php $assignedCount = \App\Models\User::where('assigned_pic_id', $lec->id)->count(); @endphp
                                    <span style="font-weight: 600; color: var(--ink-800);">{{ $assignedCount }} students</span>
                                </td>
                                <td>
                                    <span class="badge-ds badge-approved"><span class="badge-dot"></span>Active</span>
                                </td>
                                <td style="text-align: right; white-space: nowrap;">
                                    <button type="button" onclick="openEditStaffModal({{ $lec->id }}, '{{ addslashes($lec->name) }}', '{{ $lec->email }}', {{ $lec->role_id }}, '{{ $lec->staff_position ?? 'pd' }}')" class="btn-ds btn-secondary-ds btn-ds-sm">
                                        Edit
                                    </button>
                                    <button type="button" onclick="executeStaffSoftDelete({{ $lec->id }}, '{{ addslashes($lec->name) }}')" class="btn-ds btn-danger-ghost-ds btn-ds-sm">
                                        Archive
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="text-align: center; color: var(--ink-400); padding: 30px;">No academic staff registered.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Archived Staff Ledger -->
            @if($trashedLecturers->count() > 0)
                <div style="background: #f8fafc; border-top: 1px solid var(--border); padding: 16px 20px;">
                    <h3 style="font-size: 13.5px; font-weight: 700; color: var(--ink-900); margin: 0 0 8px 0;">
                        Archived Academic Staff Ledger ({{ $trashedLecturers->count() }} Records Retained)
                    </h3>
                    <div style="display: flex; flex-direction: column; gap: 8px;">
                        @foreach($trashedLecturers as $tl)
                            <div style="display: flex; justify-content: space-between; align-items: center; background: #ffffff; border: 1px solid var(--border); border-radius: 6px; padding: 8px 14px; font-size: 12.5px;">
                                <div>
                                    <strong style="color: var(--ink-900);">{{ $tl->name }}</strong>
                                    <span style="color: var(--ink-500); margin-left: 6px;">({{ $tl->email }})</span>
                                    <span style="color: var(--ink-400); margin-left: 8px;">Archived: {{ $tl->deleted_at->diffForHumans() }}</span>
                                </div>
                                <form action="{{ route('officer.restore-lecturer', $tl->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn-ds btn-secondary-ds btn-ds-sm">Restore Staff Member</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    @endif

    <!-- =================================================================== -->
    <!-- TAB 4: SUBACCOUNTS & ROLE ASSIGNMENT                                -->
    <!-- =================================================================== -->
    @if($currentTab === 'subaccounts')
        <div class="ds-card">
            <div class="ds-card-head" style="display: flex; justify-content: space-between; align-items: center;">
                <h2 class="ds-card-title">System Subaccounts & Role Assignment</h2>
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div class="card-info-wrap" title="Administration officers can provision subaccounts and assign or reassign roles for any member.">
                        <span class="material-symbols-outlined card-info-icon">info</span>
                        <span class="card-info-popover">Administration officers can provision subaccounts and assign or reassign roles for any member.</span>
                    </div>
                    <button type="button" onclick="openAddSubaccountModal()" class="btn-ds btn-primary-ds btn-ds-sm">
                        <svg class="i i-sm"><use href="#i-plus"/></svg>
                        <span>Create Subaccount</span>
                    </button>
                </div>
            </div>

            <div class="table-container">
                <table class="ds-table">
                    <thead>
                        <tr>
                            <th>User Name</th>
                            <th>Email Address</th>
                            <th>Current Role</th>
                            <th>Role Assignment</th>
                            <th>Joined</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($subaccounts as $sub)
                            <tr>
                                <td>
                                    <div style="font-weight: 600; color: var(--ink-900);">{{ $sub->name }}</div>
                                    @if($sub->student_id)
                                        <div class="mono-text" style="font-size: 11px; color: var(--ink-500);">{{ $sub->student_id }}</div>
                                    @endif
                                </td>
                                <td class="mono-text" style="font-size: 12px; color: var(--ink-600);">{{ $sub->email }}</td>
                                <td>
                                    <span class="badge-ds badge-neutral" style="font-weight: 600;">
                                        {{ $sub->role ? $sub->role->name : 'Unassigned' }}
                                    </span>
                                </td>
                                <td>
                                    @if($sub->isAdmin() || $sub->id === Auth::id())
                                        <span style="font-size:12px;color:#94a3b8;">Protected · administrator required</span>
                                    @else
                                    <form action="{{ route('officer.assign-role', $sub->id) }}" method="POST" style="display: inline-flex; align-items: center; gap: 8px;">
                                        @csrf
                                        <select name="role_id" style="height: 30px; font-size: 12px; border-radius: 6px; border: 1px solid var(--border-strong); padding: 0 6px;">
                                            @foreach($roles as $r)
                                                <option value="{{ $r->id }}" {{ $sub->role_id === $r->id ? 'selected' : '' }}>
                                                    {{ $r->name }} (ID: {{ $r->id }})
                                                </option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="btn-ds btn-secondary-ds btn-ds-sm" style="padding: 2px 8px;">
                                            Assign
                                        </button>
                                    </form>
                                    @endif
                                </td>
                                <td style="font-size: 11.5px; color: var(--ink-400);">
                                    {{ $sub->created_at ? $sub->created_at->format('d M Y') : 'Pre-seeded' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- =================================================================== -->
    <!-- TAB 5: CREDIT TRANSFER & PIC ASSIGNMENT                            -->
    <!-- =================================================================== -->
    @if($currentTab === 'ct')
        <div class="ds-card">
            <div class="ds-card-head" style="display: flex; align-items: center; justify-content: space-between;">
                <h2 class="ds-card-title">Credit Transfer Governance & Reviewer assignment</h2>
                <div class="card-info-wrap" title="When an officer assigns a PIC, an email is dispatched directly to the academic evaluator, and an alert is recorded for System Administrators.">
                    <span class="material-symbols-outlined card-info-icon">info</span>
                    <span class="card-info-popover">When an officer assigns a PIC, an email is dispatched directly to the academic evaluator, and an alert is recorded for System Administrators.</span>
                </div>
            </div>

            <div class="table-container">
                <table class="ds-table">
                    <thead>
                        <tr>
                            <th>Student ID</th>
                            <th>Name & Email</th>
                            <th>Programme</th>
                            <th>Submitted Form</th>
                            <th>Review Status</th>
                            <th>Current PIC</th>
                            <th style="text-align: right;">Assign & Dispatch</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($ctPendingStudents as $st)
                            <tr>
                                <td class="mono-text" style="font-weight: 600;">{{ $st->student_id }}</td>
                                <td>
                                    <div style="font-weight: 600; color: var(--ink-900);">{{ $st->name }}</div>
                                    <div style="font-size: 11px; color: var(--ink-500);">{{ $st->email }}</div>
                                </td>
                                <td><span class="badge-ds badge-neutral">{{ $st->program_code }}</span></td>
                                <td>
                                    @if($st->credit_transfer_file)
                                        <a href="{{ asset('storage/' . $st->credit_transfer_file) }}" target="_blank" class="file-chip-btn" style="text-decoration: none;">
                                            <svg class="i i-sm"><use href="#i-file-check"/></svg>
                                            <span class="mono-text">{{ basename($st->credit_transfer_file) }}</span>
                                        </a>
                                    @else
                                        <span style="font-size: 11px; color: var(--ink-400); font-style: italic;">No file attached</span>
                                    @endif
                                </td>
                                <td>
                                    @if($st->credit_transfer_status === 'approved')
                                        <span class="badge-ds badge-approved"><span class="badge-dot"></span>Approved</span>
                                    @elseif($st->credit_transfer_status === 'rejected')
                                        <span class="badge-ds badge-rejected"><span class="badge-dot"></span>Rejected</span>
                                    @else
                                        <span class="badge-ds badge-pending"><span class="badge-dot"></span>Pending Evaluation</span>
                                    @endif
                                </td>
                                <td>
                                    @if($st->assignedPic)
                                        <div style="font-weight: 600; color: var(--blue-700);">{{ $st->assignedPic->name }}</div>
                                        <div style="font-size: 10.5px; color: var(--ink-400);">{{ $st->assignedPic->email }}</div>
                                    @else
                                        <span style="color: var(--amber-700); font-weight: 600; font-size: 12px; display: inline-flex; align-items: center; gap: 3px;">
                                            <span class="material-symbols-outlined" style="font-size: 14px;">warning</span>
                                            <span>Pending PIC</span>
                                        </span>
                                    @endif
                                </td>
                                <td style="text-align: right;">
                                    <button type="button" onclick="openAssignPicModal({{ $st->id }}, '{{ addslashes($st->name) }}', '{{ $st->student_id }}', '{{ $st->assigned_pic_id }}')" class="btn-ds btn-primary-ds btn-ds-sm">
                                        Assign reviewer & Email
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" style="text-align: center; color: var(--ink-400); padding: 30px;">No credit transfer applications currently active.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- =================================================================== -->
    <!-- TAB 6: CRUD & CT ACTION AUDIT LOGS                                  -->
    <!-- =================================================================== -->
    @if($currentTab === 'audit')
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
            <!-- Credit Transfer Action Trail -->
            <div class="ds-card">
                <div class="ds-card-head" style="display: flex; align-items: center; justify-content: space-between;">
                    <h2 class="ds-card-title">Credit Transfer Action History</h2>
                    <div class="card-info-wrap" title="Historical audit log of credit transfer evaluations, approvals, and rejections.">
                        <span class="material-symbols-outlined card-info-icon">info</span>
                        <span class="card-info-popover">Historical audit log of credit transfer evaluations, approvals, and rejections.</span>
                    </div>
                </div>
                <div style="padding: 16px; max-height: 550px; overflow-y: auto;">
                    @forelse($ctAuditLogs as $log)
                        <div style="padding: 10px 0; border-bottom: 1px solid var(--border); font-size: 12px;">
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <strong style="color: var(--ink-900);">{{ $log->action }}</strong>
                                <span style="font-size: 11px; color: var(--ink-400);">{{ $log->created_at ? $log->created_at->diffForHumans() : 'Recently' }}</span>
                            </div>
                            <div style="color: var(--ink-600); margin-top: 3px;">{{ $log->description }}</div>
                            <div style="font-size: 11px; color: var(--blue-700); margin-top: 2px;">
                                Actor: {{ $log->user ? $log->user->name : 'System' }} ({{ $log->user?->role?->name ?? 'User' }})
                            </div>
                        </div>
                    @empty
                        <div style="color: var(--ink-400); font-size: 12px; text-align: center; padding: 20px;">No credit transfer actions logged yet.</div>
                    @endforelse
                </div>
            </div>

            <!-- Complete CRUD Activity Trail by Who -->
            <div class="ds-card">
                <div class="ds-card-head" style="display: flex; align-items: center; justify-content: space-between;">
                    <h2 class="ds-card-title">CRUD Audit Trail (Who Performed What)</h2>
                    <div class="card-info-wrap" title="Immutable logging of all administrative create, update, and delete actions with actor attribution.">
                        <span class="material-symbols-outlined card-info-icon">info</span>
                        <span class="card-info-popover">Immutable logging of all administrative create, update, and delete actions with actor attribution.</span>
                    </div>
                </div>
                <div style="padding: 16px; max-height: 550px; overflow-y: auto;">
                    @forelse($crudAuditLogs as $log)
                        <div style="padding: 10px 0; border-bottom: 1px solid var(--border); font-size: 12px;">
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <span class="badge-ds badge-neutral" style="font-size: 10.5px;">{{ $log->action }}</span>
                                <span style="font-size: 11px; color: var(--ink-400);">{{ $log->created_at ? $log->created_at->diffForHumans() : 'Recently' }}</span>
                            </div>
                            <div style="color: var(--ink-800); font-weight: 500; margin-top: 4px;">{{ $log->description }}</div>
                            <div style="font-size: 11px; color: var(--ink-500); margin-top: 2px;">
                                By: <strong style="color: var(--ink-900);">{{ $log->user ? $log->user->name : 'System' }}</strong> • IP: {{ $log->ip_address ?? '127.0.0.1' }}
                            </div>
                        </div>
                    @empty
                        <div style="color: var(--ink-400); font-size: 12px; text-align: center; padding: 20px;">No audit trail recorded.</div>
                    @endforelse
                </div>
            </div>
        </div>
    @endif
</div>

<!-- =================================================================== -->
<!-- MODALS                                                              -->
<!-- =================================================================== -->

<!-- Register Student Modal (with documents & payment status) -->
<div id="modal-register-student" style="display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.5); z-index: 10500; align-items: center; justify-content: center; backdrop-filter: blur(2px);">
    <div style="background: #ffffff; border-radius: 12px; width: 520px; max-width: 94vw; box-shadow: 0 12px 24px -6px rgba(16,24,40,.2); overflow: hidden;">
        <div style="padding: 16px 20px; border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between;">
            <div>
                <h3 style="font-size: 15px; font-weight: 700; color: var(--ink-900); margin: 0;">Register New Person / Student</h3>
                <span style="font-size: 11.5px; color: var(--ink-500);">Submit verified profile, uploaded documents & payment status</span>
            </div>
            <button type="button" onclick="closeRegisterStudentModal()" class="btn-ds btn-ghost-ds btn-ds-sm"><svg class="i"><use href="#i-x"/></svg></button>
        </div>
        <form action="{{ route('officer.register-student') }}" method="POST" enctype="multipart/form-data" style="padding: 20px;">
            @csrf
            <div style="display: flex; flex-direction: column; gap: 12px;">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    <div>
                        <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Student Name</label>
                        <input type="text" name="name" required placeholder="Full Legal Name" style="width: 100%; height: 34px; border-radius: 7px; border: 1px solid var(--border-strong); padding: 0 10px; font-size: 12.5px;">
                    </div>
                    <div>
                        <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Student ID / Matric</label>
                        <input type="text" name="student_id" required placeholder="e.g. BAI2026099" style="width: 100%; height: 34px; border-radius: 7px; border: 1px solid var(--border-strong); padding: 0 10px; font-size: 12.5px;">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    <div>
                        <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Institutional Email</label>
                        <input type="email" name="email" required placeholder="name@student.com" style="width: 100%; height: 34px; border-radius: 7px; border: 1px solid var(--border-strong); padding: 0 10px; font-size: 12.5px;">
                    </div>
                    <div>
                        <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Programme</label>
                        <select name="program_code" style="width: 100%; height: 34px; border-radius: 7px; border: 1px solid var(--border-strong); padding: 0 8px; font-size: 12.5px;">
                            <option value="BAI">BAI (Artificial Intelligence)</option>
                            <option value="BCS">BCS (Computer Science)</option>
                            <option value="BIT">BIT (Information Tech)</option>
                        </select>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    <div>
                        <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Intake Semester</label>
                        <input type="text" name="intake_semester" required placeholder="e.g. Jan-25" style="width: 100%; height: 34px; border-radius: 7px; border: 1px solid var(--border-strong); padding: 0 10px; font-size: 12.5px;">
                    </div>
                    <div>
                        <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Intake (A/B)</label>
                        <select name="intake_type" style="width: 100%; height: 34px; border-radius: 7px; border: 1px solid var(--border-strong); padding: 0 8px; font-size: 12.5px;">
                            <option value="Intake A">Intake A</option>
                            <option value="Intake B">Intake B</option>
                        </select>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    <div>
                        <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Student Status / Category</label>
                        <select name="student_type" data-registration-type id="reg-student-type" onchange="toggleRegCtFields(this.value)" style="width: 100%; height: 34px; border-radius: 7px; border: 1px solid var(--border-strong); padding: 0 8px; font-size: 12.5px;">
                            <option value="Normal">Normal</option>
                            <option value="Credit Transfer">Credit Transfer</option>
                            <option value="Exchange">Exchange Student</option>
                            <option value="International">International</option>
                            <option value="Direct Entry">Direct Entry</option>
                        </select>
                    </div>
                    <div>
                        <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Registration Payment Status</label>
                        <select name="payment_status" required style="width: 100%; height: 34px; border-radius: 7px; border: 1px solid var(--border-strong); padding: 0 8px; font-size: 12.5px; background: #f0fdf4; font-weight: 600; color: #166534;">
                            <option value="paid">Paid & Verified (Required for Admin Register)</option>
                            
                            
                        </select>
                    </div>
                </div>

                <div>
                    <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Registration Document (IC/Passport, Transcripts, Proof of Payment)</label>
                    <input type="file" name="registration_file" required style="width: 100%; font-size: 12px; border: 1px dashed var(--border-strong); border-radius: 7px; padding: 6px 10px;">
                </div>

                <div id="reg-ct-fields" style="display: none; background: #fffbeb; border: 1px solid #fde68a; border-radius: 8px; padding: 12px; margin-top: 4px;">
                    <div style="font-size: 12px; font-weight: 700; color: #92400e; margin-bottom: 8px;">Credit Transfer Application Dossier</div>
                    <div style="margin-bottom: 8px;">
                        <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Upload Credit Transfer Form (PDF / Excel / Images)</label>
                        <input type="file" name="credit_transfer_file" style="width: 100%; font-size: 12px; border: 1px dashed #d97706; border-radius: 7px; padding: 6px 10px; background: #fff;">
                    </div>
                    <div>
                        <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Assign Credit Transfer PIC (Evaluator)</label>
                        <select name="assigned_pic_id" style="width: 100%; height: 34px; border-radius: 7px; border: 1px solid #d97706; padding: 0 8px; font-size: 12.5px; background: #fff;">
                            <option value="">-- Assign Later --</option>
                            @foreach($staffMembers as $sm)
                                <option value="{{ $sm->id }}">{{ $sm->name }} ({{ $sm->role->name ?? 'Staff' }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Administrative Notes</label>
                    <textarea name="registration_notes" rows="2" placeholder="Optional notes regarding verification or sponsorship..." style="width: 100%; border-radius: 7px; border: 1px solid var(--border-strong); padding: 8px 10px; font-size: 12px;"></textarea>
                </div>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 8px; margin-top: 1.25rem;">
                <button type="button" onclick="closeRegisterStudentModal()" class="btn-ds btn-secondary-ds">Cancel</button>
                <button type="submit" class="btn-ds btn-primary-ds">Complete Registration</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Student Modal -->
<div id="modal-officer-edit-student" style="display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.5); z-index: 10500; align-items: center; justify-content: center; backdrop-filter: blur(2px);">
    <div style="background: #ffffff; border-radius: 12px; width: 520px; max-width: 94vw; box-shadow: 0 12px 24px -6px rgba(16,24,40,.2); overflow: hidden;">
        <div style="padding: 16px 20px; border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between;">
            <h3 style="font-size: 15px; font-weight: 700; color: var(--ink-900); margin: 0;">Edit Student Record</h3>
            <button type="button" onclick="closeEditStudentModal()" class="btn-ds btn-ghost-ds btn-ds-sm"><svg class="i"><use href="#i-x"/></svg></button>
        </div>
        <form id="officer-edit-student-form" action="" method="POST" enctype="multipart/form-data" style="padding: 20px;">
            @csrf
            <div style="display: flex; flex-direction: column; gap: 12px;">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    <div>
                        <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Student ID</label>
                        <input type="text" id="edit-st-matric" readonly style="width: 100%; height: 34px; border-radius: 7px; border: 1px solid var(--border); background: var(--bg-surface); padding: 0 10px; font-size: 12.5px; font-weight: 600;">
                    </div>
                    <div>
                        <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Institutional Email</label>
                        <input type="email" id="edit-st-email" readonly style="width: 100%; height: 34px; border-radius: 7px; border: 1px solid var(--border); background: var(--bg-surface); padding: 0 10px; font-size: 12.5px;">
                    </div>
                </div>

                <div>
                    <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Full Name</label>
                    <input type="text" name="name" id="edit-st-name" required style="width: 100%; height: 34px; border-radius: 7px; border: 1px solid var(--border-strong); padding: 0 10px; font-size: 12.5px;">
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    <div>
                        <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Programme</label>
                        <select name="program_code" id="edit-st-prog" style="width: 100%; height: 34px; border-radius: 7px; border: 1px solid var(--border-strong); padding: 0 8px; font-size: 12.5px;">
                            <option value="BAI">BAI</option>
                            <option value="BCS">BCS</option>
                            <option value="BIT">BIT</option>
                        </select>
                    </div>
                    <div>
                        <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Intake (A/B)</label>
                        <select name="intake_type" id="edit-st-intake-type" style="width: 100%; height: 34px; border-radius: 7px; border: 1px solid var(--border-strong); padding: 0 8px; font-size: 12.5px;">
                            <option value="Intake A">Intake A</option>
                            <option value="Intake B">Intake B</option>
                        </select>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    <div>
                        <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Intake Semester</label>
                        <input type="text" name="intake_semester" id="edit-st-intake-sem" style="width: 100%; height: 34px; border-radius: 7px; border: 1px solid var(--border-strong); padding: 0 10px; font-size: 12.5px;">
                    </div>
                    <div>
                        <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Status / Category</label>
                        <select name="student_type" id="edit-st-category" style="width: 100%; height: 34px; border-radius: 7px; border: 1px solid var(--border-strong); padding: 0 8px; font-size: 12.5px;">
                            <option value="Normal">Normal</option>
                            <option value="Credit Transfer">Credit Transfer</option>
                            <option value="Exchange">Exchange Student</option>
                            <option value="International">International</option>
                            <option value="Direct Entry">Direct Entry</option>
                        </select>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    <div>
                        <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Payment Status</label>
                        <select name="payment_status" id="edit-st-payment" style="width: 100%; height: 34px; border-radius: 7px; border: 1px solid var(--border-strong); padding: 0 8px; font-size: 12.5px;">
                            <option value="paid">Paid & Verified</option>
                            <option value="pending">Pending Payment</option>
                            <option value="waived">Waived / Sponsorship</option>
                        </select>
                    </div>
                    <div>
                        <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Assigned CT PIC</label>
                        <select name="assigned_pic_id" id="edit-st-pic" style="width: 100%; height: 34px; border-radius: 7px; border: 1px solid var(--border-strong); padding: 0 8px; font-size: 12.5px;">
                            <option value="">-- Unassigned --</option>
                            @foreach($staffMembers as $sm)
                                <option value="{{ $sm->id }}">{{ $sm->name }} ({{ $sm->role->name ?? 'Staff' }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Attach / Replace CT Form (Optional)</label>
                    <input type="file" name="credit_transfer_file" style="width: 100%; font-size: 12px; border: 1px dashed var(--border-strong); border-radius: 7px; padding: 6px 10px;">
                </div>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 8px; margin-top: 1.25rem;">
                <button type="button" onclick="closeEditStudentModal()" class="btn-ds btn-secondary-ds">Cancel</button>
                <button type="submit" class="btn-ds btn-primary-ds">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<!-- Add Subaccount Modal -->
<div id="modal-add-subaccount" style="display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.5); z-index: 10500; align-items: center; justify-content: center; backdrop-filter: blur(2px);">
    <div style="background: #ffffff; border-radius: 12px; width: 480px; max-width: 92vw; box-shadow: 0 12px 24px -6px rgba(16,24,40,.2); overflow: hidden;">
        <div style="padding: 16px 20px; border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between;">
            <h3 style="font-size: 15px; font-weight: 700; color: var(--ink-900); margin: 0;">Add System Subaccount</h3>
            <button type="button" onclick="closeAddSubaccountModal()" class="btn-ds btn-ghost-ds btn-ds-sm"><svg class="i"><use href="#i-x"/></svg></button>
        </div>
        <form action="{{ route('officer.store-subaccount') }}" method="POST" style="padding: 20px;">
            @csrf
            <div style="display: flex; flex-direction: column; gap: 12px;">
                <div>
                    <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Full Name</label>
                    <input type="text" name="name" required placeholder="User Full Name" style="width: 100%; height: 34px; border-radius: 7px; border: 1px solid var(--border-strong); padding: 0 10px; font-size: 12.5px;">
                </div>
                <div>
                    <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Institutional Email</label>
                    <input type="email" name="email" required placeholder="subaccount@university.edu" style="width: 100%; height: 34px; border-radius: 7px; border: 1px solid var(--border-strong); padding: 0 10px; font-size: 12.5px;">
                </div>
                <div>
                    <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Role Allocation</label>
                    <select name="role_id" required style="width: 100%; height: 34px; border-radius: 7px; border: 1px solid var(--border-strong); padding: 0 8px; font-size: 12.5px;">
                        @foreach($roles as $r)
                            <option value="{{ $r->id }}" {{ $r->id === 5 ? 'selected' : '' }}>
                                {{ $r->name }} (Role ID: {{ $r->id }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Default Password</label>
                    <input type="password" name="password" required autocomplete="new-password" style="width: 100%; height: 34px; border-radius: 7px; border: 1px solid var(--border-strong); padding: 0 10px; font-size: 12.5px;">
                </div>
            </div>
            <label style="display:block;margin:14px 0;font-size:12px;">Academic designation (for Dean / PD role)
<select name="staff_position" class="form-control" style="width:100%;margin-top:8px;"><option value="pd">Program Director</option><option value="dean">Dean</option></select></label>
            <div style="display: flex; justify-content: flex-end; gap: 8px; margin-top: 1.25rem;">
                <button type="button" onclick="closeAddSubaccountModal()" class="btn-ds btn-secondary-ds">Cancel</button>
                <button type="submit" class="btn-ds btn-primary-ds">Create Subaccount</button>
            </div>
        </form>
    </div>
</div>

<!-- Add Academic Staff Modal -->
<div id="modal-add-staff" style="display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.5); z-index: 10500; align-items: center; justify-content: center; backdrop-filter: blur(2px);">
    <div style="background: #ffffff; border-radius: 12px; width: 480px; max-width: 92vw; box-shadow: 0 12px 24px -6px rgba(16,24,40,.2); overflow: hidden;">
        <div style="padding: 16px 20px; border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between;">
            <h3 style="font-size: 15px; font-weight: 700; color: var(--ink-900); margin: 0;">Add Academic Staff Member</h3>
            <button type="button" onclick="closeAddStaffModal()" class="btn-ds btn-ghost-ds btn-ds-sm"><svg class="i"><use href="#i-x"/></svg></button>
        </div>
        <form action="{{ route('officer.store-lecturer') }}" method="POST" style="padding: 20px;">
            @csrf
            <div style="display: flex; flex-direction: column; gap: 12px;">
                <div>
                    <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Staff Name</label>
                    <input type="text" name="name" required placeholder="Dr. Jane Doe" style="width: 100%; height: 34px; border-radius: 7px; border: 1px solid var(--border-strong); padding: 0 10px; font-size: 12.5px;">
                </div>
                <div>
                    <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Email Address</label>
                    <input type="email" name="email" required placeholder="staff@university.edu" style="width: 100%; height: 34px; border-radius: 7px; border: 1px solid var(--border-strong); padding: 0 10px; font-size: 12.5px;">
                </div>
                <div>
                    <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Staff Role</label>
                    <select name="role_id" required style="width: 100%; height: 34px; border-radius: 7px; border: 1px solid var(--border-strong); padding: 0 8px; font-size: 12.5px;">
                        <option value="2">Program Director (PD) / Faculty Dean</option>
                        <option value="3" selected>Lecturer / Academic Advisor</option>
                    </select>
                </div>
                <div>
                    <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Password</label>
                    <input type="password" name="password" required autocomplete="new-password" style="width: 100%; height: 34px; border-radius: 7px; border: 1px solid var(--border-strong); padding: 0 10px; font-size: 12.5px;">
                </div>
            </div>
            <label style="display:block;margin:14px 0;font-size:12px;">Academic designation (for Dean / PD role)
<select name="staff_position" class="form-control" style="width:100%;margin-top:8px;"><option value="pd">Program Director</option><option value="dean">Dean</option></select></label>
            <div style="display: flex; justify-content: flex-end; gap: 8px; margin-top: 1.25rem;">
                <button type="button" onclick="closeAddStaffModal()" class="btn-ds btn-secondary-ds">Cancel</button>
                <button type="submit" class="btn-ds btn-primary-ds">Add Staff Member</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Academic Staff Modal -->
<div id="modal-edit-staff" style="display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.5); z-index: 10500; align-items: center; justify-content: center; backdrop-filter: blur(2px);">
    <div style="background: #ffffff; border-radius: 12px; width: 480px; max-width: 92vw; box-shadow: 0 12px 24px -6px rgba(16,24,40,.2); overflow: hidden;">
        <div style="padding: 16px 20px; border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between;">
            <h3 style="font-size: 15px; font-weight: 700; color: var(--ink-900); margin: 0;">Edit Academic Staff Member</h3>
            <button type="button" onclick="closeEditStaffModal()" class="btn-ds btn-ghost-ds btn-ds-sm"><svg class="i"><use href="#i-x"/></svg></button>
        </div>
        <form id="officer-edit-staff-form" action="" method="POST" style="padding: 20px;">
            @csrf
            <div style="display: flex; flex-direction: column; gap: 12px;">
                <div>
                    <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Staff Name</label>
                    <input type="text" name="name" id="edit-staff-name" required style="width: 100%; height: 34px; border-radius: 7px; border: 1px solid var(--border-strong); padding: 0 10px; font-size: 12.5px;">
                </div>
                <div>
                    <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Email Address</label>
                    <input type="email" name="email" id="edit-staff-email" required style="width: 100%; height: 34px; border-radius: 7px; border: 1px solid var(--border-strong); padding: 0 10px; font-size: 12.5px;">
                </div>
                <div>
                    <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Role Allocation</label>
                    <select name="role_id" id="edit-staff-role" required style="width: 100%; height: 34px; border-radius: 7px; border: 1px solid var(--border-strong); padding: 0 8px; font-size: 12.5px;">
                        <option value="2">Program Director (PD) / Faculty Dean (Role 2)</option>
                        <option value="3">Lecturer / Academic Advisor (Role 3)</option>
                    </select>
                </div>
            </div>
            <label style="display:block;margin:14px 0;font-size:12px;">Academic designation (for Dean / PD role)
<select name="staff_position" id="edit-staff-position" class="form-control" style="width:100%;margin-top:8px;"><option value="pd">Program Director</option><option value="dean">Dean</option></select></label>
            <div style="display: flex; justify-content: flex-end; gap: 8px; margin-top: 1.25rem;">
                <button type="button" onclick="closeEditStaffModal()" class="btn-ds btn-secondary-ds">Cancel</button>
                <button type="submit" class="btn-ds btn-primary-ds">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<!-- Assign reviewer Modal -->
<div id="modal-assign-pic" style="display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.5); z-index: 10500; align-items: center; justify-content: center; backdrop-filter: blur(2px);">
    <div style="background: #ffffff; border-radius: 12px; width: 480px; max-width: 92vw; box-shadow: 0 12px 24px -6px rgba(16,24,40,.2); overflow: hidden;">
        <div style="padding: 16px 20px; border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between;">
            <h3 style="font-size: 15px; font-weight: 700; color: var(--ink-900); margin: 0;">Assign Credit Transfer PIC & Dispatch Email</h3>
            <button type="button" onclick="closeAssignPicModal()" class="btn-ds btn-ghost-ds btn-ds-sm"><svg class="i"><use href="#i-x"/></svg></button>
        </div>
        <form id="officer-assign-pic-form" action="" method="POST" style="padding: 20px;">
            @csrf
            <div style="display: flex; flex-direction: column; gap: 12px;">
                <div style="background: #f8fafc; border: 1px solid var(--border); border-radius: 8px; padding: 12px;">
                    <div style="font-size: 11px; color: var(--ink-500); text-transform: uppercase;">Student Applicant</div>
                    <div id="pic-student-name" style="font-weight: 700; color: var(--ink-900); font-size: 14px;"></div>
                    <div id="pic-student-id" class="mono-text" style="font-size: 12px; color: var(--ink-600);"></div>
                </div>

                <div>
                    <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Select Person In Charge (PIC)</label>
                    <select name="assigned_pic_id" id="pic-select" required style="width: 100%; height: 36px; border-radius: 7px; border: 1px solid var(--border-strong); padding: 0 10px; font-size: 13px;">
                        <option value="">-- Choose Evaluator --</option>
                        @foreach($staffMembers as $sm)
                            <option value="{{ $sm->id }}">{{ $sm->name }} ({{ $sm->role->name ?? 'Staff' }} - {{ $sm->email }})</option>
                        @endforeach
                    </select>
                </div>

                <div style="background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 8px; padding: 10px 14px; font-size: 11.5px; color: #1e40af;">
                    <strong>Automatic Notification:</strong> Upon assignment, an official email notification will be dispatched to the selected PIC, and a real-time notification will appear in the System Administrator's event feed.
                </div>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 8px; margin-top: 1.25rem;">
                <button type="button" onclick="closeAssignPicModal()" class="btn-ds btn-secondary-ds">Cancel</button>
                <button type="submit" class="btn-ds btn-primary-ds">Assign & Send Notification</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openRegisterStudentModal() {
        document.getElementById('modal-register-student').style.display = 'flex';
    }
    function closeRegisterStudentModal() {
        document.getElementById('modal-register-student').style.display = 'none';
    }

    function toggleRegCtFields(type) {
        const ctBox = document.getElementById('reg-ct-fields');
        if (type === 'Credit Transfer') {
            ctBox.style.display = 'block';
        } else {
            ctBox.style.display = 'none';
        }
    }

    function openEditStudentModal(id, name, matric, email, prog, intakeSem, intakeType, cat, payment, picId) {
        const form = document.getElementById('officer-edit-student-form');
        form.action = `/officer/student/${id}/update`;
        document.getElementById('edit-st-name').value = name;
        document.getElementById('edit-st-matric').value = matric;
        document.getElementById('edit-st-email').value = email;
        document.getElementById('edit-st-prog').value = prog;
        document.getElementById('edit-st-intake-sem').value = intakeSem;
        document.getElementById('edit-st-intake-type').value = intakeType;
        document.getElementById('edit-st-category').value = cat;
        document.getElementById('edit-st-payment').value = payment;
        document.getElementById('edit-st-pic').value = picId || '';
        document.getElementById('modal-officer-edit-student').style.display = 'flex';
    }
    function closeEditStudentModal() {
        document.getElementById('modal-officer-edit-student').style.display = 'none';
    }

    function executeOfficerSoftDelete(id, matric) {
        if (!confirm(`Are you sure you want to archive student ${matric}? The record will be hidden from active views but safely preserved in the database.`)) {
            return;
        }
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = `/officer/student/${id}/delete`;
        const csrf = document.createElement('input');
        csrf.type = 'hidden';
        csrf.name = '_token';
        csrf.value = '{{ csrf_token() }}';
        form.appendChild(csrf);
        document.body.appendChild(form);
        form.submit();
    }

    function openAddSubaccountModal() {
        document.getElementById('modal-add-subaccount').style.display = 'flex';
    }
    function closeAddSubaccountModal() {
        document.getElementById('modal-add-subaccount').style.display = 'none';
    }

    function openAddStaffModal() {
        document.getElementById('modal-add-staff').style.display = 'flex';
    }
    function closeAddStaffModal() {
        document.getElementById('modal-add-staff').style.display = 'none';
    }

    function openEditStaffModal(id, name, email, roleId, position = 'pd') {
        document.getElementById('edit-staff-position').value = position || 'pd';
        const form = document.getElementById('officer-edit-staff-form');
        form.action = `/officer/lecturer/${id}/update`;
        document.getElementById('edit-staff-name').value = name;
        document.getElementById('edit-staff-email').value = email;
        document.getElementById('edit-staff-role').value = roleId;
        document.getElementById('modal-edit-staff').style.display = 'flex';
    }
    function closeEditStaffModal() {
        document.getElementById('modal-edit-staff').style.display = 'none';
    }

    function executeStaffSoftDelete(id, name) {
        if (!confirm(`Are you sure you want to archive ${name}? The record will be hidden from active views but safely retained in the database.`)) {
            return;
        }
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = `/officer/lecturer/${id}/delete`;
        const csrf = document.createElement('input');
        csrf.type = 'hidden';
        csrf.name = '_token';
        csrf.value = '{{ csrf_token() }}';
        form.appendChild(csrf);
        document.body.appendChild(form);
        form.submit();
    }

    function openAssignPicModal(studentId, name, matric, currentPicId) {
        const form = document.getElementById('officer-assign-pic-form');
        form.action = `/officer/student/${studentId}/assign-pic`;
        document.getElementById('pic-student-name').textContent = name;
        document.getElementById('pic-student-id').textContent = matric;
        document.getElementById('pic-select').value = currentPicId || '';
        document.getElementById('modal-assign-pic').style.display = 'flex';
    }
    function closeAssignPicModal() {
        document.getElementById('modal-assign-pic').style.display = 'none';
    }

    function filterOfficerStudentsLive(query) {
        const q = (query || '').toLowerCase().trim();
        document.querySelectorAll('.table-container .ds-table tbody tr').forEach(row => {
            const text = (row.textContent || '').toLowerCase();
            if (!q || text.includes(q)) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function() {
        const officerSearch = document.getElementById('officer-student-search');
        if (officerSearch && officerSearch.value) {
            filterOfficerStudentsLive(officerSearch.value);
        }
    });
</script>
@endsection
