@extends('layouts.app')

@section('title', 'Admissions & Credit Transfer Dashboard')

@section('breadcrumbs')
    <li aria-current="page">Admissions &amp; Credit Transfer (SAS)</li>
@endsection

@section('content')
<style>
    /* Admissions Status Queue Navigation Tabs */
    .adm-status-tab {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 14px;
        border-radius: 9999px;
        font-size: 12.5px;
        font-weight: 700;
        cursor: pointer;
        background: #ffffff;
        color: #475569;
        border: 1.5px solid #cbd5e1;
        transition: all 0.15s ease;
    }
    .adm-status-tab:hover {
        background: #f8fafc;
        border-color: #94a3b8;
    }
    .adm-status-tab.active[data-status="pending"] {
        background: #fffbeb !important;
        color: #b45309 !important;
        border-color: #f59e0b !important;
        box-shadow: 0 1px 4px rgba(245, 158, 11, 0.2);
    }
    .adm-status-tab.active[data-status="approved"] {
        background: #f0fdf4 !important;
        color: #166534 !important;
        border-color: #22c55e !important;
        box-shadow: 0 1px 4px rgba(34, 197, 94, 0.2);
    }
    .adm-status-tab.active[data-status="rejected"] {
        background: #fef2f2 !important;
        color: #991b1b !important;
        border-color: #ef4444 !important;
        box-shadow: 0 1px 4px rgba(239, 68, 68, 0.2);
    }
    .adm-status-tab.active[data-status="all"] {
        background: #0f172a !important;
        color: #ffffff !important;
        border-color: #0f172a !important;
        box-shadow: 0 1px 4px rgba(15, 23, 42, 0.2);
    }

    .adm-badge-counter {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 2px 7px;
        border-radius: 9999px;
        font-size: 11px;
        font-weight: 800;
    }
    .badge-amber { background: #fef3c7; color: #b45309; }
    .badge-green { background: #dcfce7; color: #166534; }
    .badge-red { background: #fee2e2; color: #991b1b; }
    .badge-slate { background: #f1f5f9; color: #334155; }
    .adm-status-tab.active[data-status="all"] .badge-slate { background: rgba(255,255,255,0.25); color: #ffffff; }

    /* Category chips */
    .adm-cat-chip {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 10px;
        border-radius: 9999px;
        font-size: 12px;
        font-weight: 700;
        cursor: pointer;
        background: #ffffff;
        color: #475569;
        border: 1px solid #cbd5e1;
        transition: all 0.15s ease;
    }
    .adm-cat-chip:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
    }
    .adm-cat-chip.active {
        background: #0f172a !important;
        color: #ffffff !important;
        border-color: #0f172a !important;
    }
    .adm-cat-chip.active span.material-symbols-outlined {
        color: #ffffff !important;
    }
    .cat-chip-count {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 1px 6px;
        border-radius: 9999px;
        font-size: 10.5px;
        font-weight: 800;
        background: #f1f5f9;
        color: #475569;
    }
    .adm-cat-chip.active .cat-chip-count {
        background: rgba(255,255,255,0.25) !important;
        color: #ffffff !important;
    }

    /* View mode toggles */
    .btn-view-toggle {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 4px 10px;
        font-size: 12px;
        font-weight: 700;
        border-radius: 6px;
        border: none;
        cursor: pointer;
        background: transparent;
        color: #64748b;
        transition: all 0.15s ease;
    }
    .btn-view-toggle.active {
        background: #ffffff !important;
        color: #0f172a !important;
        box-shadow: 0 1px 2px rgba(0,0,0,0.08);
    }
    
    /* 2x2 Category Layout & Vertical Stacked Pills */
    .adm-categories-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 1rem;
        padding: 1rem 1.25rem;
    }
    @media (max-width: 900px) {
        .adm-categories-grid {
            grid-template-columns: 1fr;
        }
    }
    .adm-pills-stack {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }
    .adm-student-pill {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        width: 100%;
        padding: 6px 12px 6px 8px;
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 9999px;
        font-size: 13px;
        font-weight: 600;
        color: #0f172a;
        cursor: pointer;
        transition: all 0.15s ease;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
        text-align: left;
    }
    .adm-student-pill:hover {
        border-color: #0284c7 !important;
        background: #f0f9ff !important;
        transform: translateY(-1px);
        box-shadow: 0 4px 10px rgba(2, 132, 199, 0.14) !important;
    }
    .adm-pill-avatar {
        width: 24px;
        height: 24px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 11px;
        font-weight: 800;
        flex-shrink: 0;
    }
    .adm-pill-name {
        font-weight: 700;
        color: #0f172a;
    }
    .adm-pill-id {
        font-family: monospace;
        font-size: 11px;
        padding: 2px 7px;
        border-radius: 4px;
        font-weight: 700;
    }
    .adm-pill-action {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 11.5px;
        font-weight: 800;
        padding: 5px 12px;
        border-radius: 9999px;
        margin-left: 4px;
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        letter-spacing: 0.02em;
        flex-shrink: 0;
        border: none;
    }
    .adm-student-pill:hover .adm-pill-action {
        transform: scale(1.08);
        filter: brightness(1.15);
    }
</style>
<div style="max-width: 1400px; margin: 0 auto; padding-bottom: 3rem;">
    <!-- HEADER -->
    <div style="display: flex; align-items: flex-start; justify-content: space-between; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
        <div>
            <div style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 9999px; background: #e0f2fe; color: #0369a1; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 6px;">
                <span class="material-symbols-outlined" style="font-size: 14px;">verified_user</span>
                <span>Department of Admissions &bull; Student Advisory Services (SAS)</span>
            </div>
            <h1 style="font-size: 1.75rem; font-weight: 800; color: #0f172a; margin: 0 0 4px 0; font-family: 'Outfit', sans-serif;">Credit Transfer &amp; Admissions Console</h1>
            <p style="font-size: 0.875rem; color: #64748b; margin: 0;">Dedicated administrative console for processing marketing consultancy intakes, international credentials, and institutional credit transfer exemptions.</p>
        </div>

        <div style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap;">
            <a href="#csv-ingest" style="display: inline-flex; align-items: center; gap: 6px; padding: 8px 16px; font-size: 13px; font-weight: 700; background: linear-gradient(135deg, #4f46e5 0%, #3730a3 100%); color: #ffffff; border-radius: 8px; text-decoration: none; box-shadow: 0 2px 8px rgba(79, 70, 229, 0.35); transition: transform 0.15s ease;">
                <span class="material-symbols-outlined" style="font-size: 18px; color: #ffffff;">upload_file</span>
                <span>Stage credit recommendations CSV</span>
            </a>
            <a href="{{ route('lobby') }}" style="display: inline-flex; align-items: center; gap: 6px; padding: 8px 16px; font-size: 13px; font-weight: 700; background: #0f172a; color: #ffffff; border-radius: 8px; text-decoration: none; box-shadow: 0 2px 6px rgba(15, 23, 42, 0.25); transition: transform 0.15s ease;">
                <span class="material-symbols-outlined" style="font-size: 18px;">hub</span>
                <span>Master Lobby</span>
            </a>
        </div>
    </div>

    @if(session('success'))
        <div style="margin-bottom: 1.25rem; padding: 12px 18px; border-radius: 10px; background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; font-size: 13.5px; font-weight: 600; display: flex; align-items: center; gap: 8px;">
            <span class="material-symbols-outlined" style="color: #16a34a;">check_circle</span>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div style="margin-bottom: 1.25rem; padding: 12px 18px; border-radius: 10px; background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; font-size: 13.5px; font-weight: 600;">
            <ul style="margin: 0; padding-left: 20px;">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- DEPARTMENT METRICS -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin-bottom: 1.75rem;">
        <div class="ds-card" style="padding: 1.25rem; background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0;">
            <div style="font-size: 12px; font-weight: 700; text-transform: uppercase; color: #64748b; margin-bottom: 4px;">Total Registered Intake</div>
            <div style="font-size: 2rem; font-weight: 800; color: #0f172a; font-family: 'Outfit', sans-serif;">{{ $totalRegistered }}</div>
            <div style="font-size: 11.5px; color: #64748b; margin-top: 4px;">Active applicants in database</div>
        </div>

        <div class="ds-card" style="padding: 1.25rem; background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; border-left: 4px solid #0284c7;">
            <div style="font-size: 12px; font-weight: 700; text-transform: uppercase; color: #0284c7; margin-bottom: 4px;">Credit Transfer Candidates</div>
            <div style="font-size: 2rem; font-weight: 800; color: #0284c7; font-family: 'Outfit', sans-serif;">{{ $totalCreditTransfer }}</div>
            <div style="font-size: 11.5px; color: #64748b; margin-top: 4px;">Transfers &amp; advanced standing</div>
        </div>

        <div class="ds-card" style="padding: 1.25rem; background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; border-left: 4px solid #7c3aed;">
            <div style="font-size: 12px; font-weight: 700; text-transform: uppercase; color: #7c3aed; margin-bottom: 4px;">International / Consultancy</div>
            <div style="font-size: 2rem; font-weight: 800; color: #7c3aed; font-family: 'Outfit', sans-serif;">{{ $totalInternational }}</div>
            <div style="font-size: 11.5px; color: #64748b; margin-top: 4px;">Foreign qualifications &amp; agents</div>
        </div>

        <div class="ds-card" style="padding: 1.25rem; background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; border-left: 4px solid #16a34a;">
            <div style="font-size: 12px; font-weight: 700; text-transform: uppercase; color: #16a34a; margin-bottom: 4px;">Endorsed Credit Transfers</div>
            <div style="font-size: 2rem; font-weight: 800; color: #16a34a; font-family: 'Outfit', sans-serif;">{{ $totalEndorsed }}</div>
            <div style="font-size: 11.5px; color: #64748b; margin-top: 4px;">Verified by Admissions / SAS</div>
        </div>

        <div class="ds-card" onclick="switchAdmissionsStatusTab('pending'); document.getElementById('ct-queue').scrollIntoView({behavior: 'smooth'});" style="padding: 1.25rem; background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; border-left: 4px solid #ea580c; cursor: pointer; transition: transform 0.15s ease, box-shadow 0.15s ease;" onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 4px 12px rgba(234,88,12,0.15)';" onmouseout="this.style.transform=''; this.style.boxShadow='';">
            <div style="display: flex; align-items: center; justify-content: space-between;">
                <div style="font-size: 12px; font-weight: 700; text-transform: uppercase; color: #ea580c; margin-bottom: 4px;">Pending Admissions Review</div>
                <span class="material-symbols-outlined" style="font-size: 16px; color: #ea580c;">touch_app</span>
            </div>
            <div style="font-size: 2rem; font-weight: 800; color: #ea580c; font-family: 'Outfit', sans-serif;">{{ $pendingReviews }}</div>
            <div style="font-size: 11.5px; color: #64748b; margin-top: 4px;">Click to filter pending tickets &bull; Awaiting action</div>
        </div>
    </div>

    <!-- MAIN ADMISSIONS & CREDIT TRANSFER APPLICATION QUEUE -->
    <div class="ds-card" id="ct-queue" style="background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; margin-bottom: 2rem; overflow: hidden;">
        <div style="padding: 1rem 1.5rem; border-bottom: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; background: #f8fafc;">
            <div style="display: flex; align-items: center; gap: 8px;">
                <h2 style="font-size: 1.1rem; font-weight: 800; color: #0f172a; margin: 0;">Admissions &amp; Credit Transfer Applications Queue</h2>
                <span class="card-info-wrap" title="Independent department queue for verifying transfer credits and special intake dossiers.">
                    <span class="material-symbols-outlined card-info-icon">info</span>
                    <span class="card-info-popover">Independent department queue for verifying transfer credits and special intake dossiers.</span>
                </span>
            </div>

            <!-- FILTERS -->
            <form method="GET" action="{{ route('admissions.dashboard') }}" id="admissions-filter-form" style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;" onsubmit="return false;">
                <div style="position: relative; display: inline-flex; align-items: center;">
                    <span class="material-symbols-outlined" style="position: absolute; left: 8px; font-size: 16px; color: #94a3b8; pointer-events: none;">search</span>
                    <input type="text" id="admissions-search-input" name="search" value="{{ $search }}" placeholder="Search name or ID..." oninput="handleAdmissionsLiveSearch(this.value)" onkeydown="if(event.key === 'Enter') { event.preventDefault(); return false; }" autocomplete="off" style="height: 32px; padding: 0 28px 0 28px; border-radius: 6px; border: 1px solid #cbd5e1; font-size: 12.5px; outline: none; min-width: 190px;">
                    <button type="button" id="admissions-search-clear" onclick="clearAdmissionsLiveSearch()" style="position: absolute; right: 6px; background: none; border: none; padding: 0; color: #94a3b8; cursor: pointer; display: {{ $search ? 'flex' : 'none' }}; align-items: center;" title="Clear search">
                        <span class="material-symbols-outlined" style="font-size: 16px;">close</span>
                    </button>
                </div>
                
                <select name="program_code" onchange="this.form.submit()" style="height: 32px; padding: 0 8px; border-radius: 6px; border: 1px solid #cbd5e1; font-size: 12.5px; outline: none; background: #ffffff;">
                    <option value="all">All Programmes</option>
                    @foreach($programs as $p)
                        <option value="{{ $p->code }}" {{ $programFilter === $p->code ? 'selected' : '' }}>{{ $p->code }}</option>
                    @endforeach
                </select>

                <select name="intake_semester" onchange="this.form.submit()" style="height: 32px; padding: 0 8px; border-radius: 6px; border: 1px solid #cbd5e1; font-size: 12.5px; outline: none; background: #ffffff;">
                    <option value="all">All Intakes</option>
                    @foreach($intakes as $i)
                        <option value="{{ $i }}" {{ $intakeFilter === $i ? 'selected' : '' }}>{{ $i }}</option>
                    @endforeach
                </select>

                <select name="student_type" onchange="this.form.submit()" style="height: 32px; padding: 0 8px; border-radius: 6px; border: 1px solid #cbd5e1; font-size: 12.5px; outline: none; background: #ffffff;">
                    <option value="all" {{ $typeFilter === 'all' ? 'selected' : '' }}>All Student Types</option>
                    <option value="credit_transfer" {{ $typeFilter === 'credit_transfer' ? 'selected' : '' }}>Credit Transfer Only</option>
                    <option value="international" {{ $typeFilter === 'international' ? 'selected' : '' }}>International Only</option>
                    <option value="Direct Entry" {{ $typeFilter === 'Direct Entry' ? 'selected' : '' }}>Direct Entry</option>
                    <option value="Exchange" {{ $typeFilter === 'Exchange' ? 'selected' : '' }}>Exchange</option>
                </select>

                @if($search || $programFilter !== 'all' || $intakeFilter !== 'all' || $typeFilter !== 'all')
                    <a href="{{ route('admissions.dashboard') }}" class="btn btn-secondary" style="height: 32px; padding: 0 10px; font-size: 12px; display: inline-flex; align-items: center;">Reset</a>
                @endif
            </form>
        </div>

        <!-- QUEUE STATUS TABS & VIEW CONTROLS -->
        <div class="admissions-queue-status-bar" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem; padding: 0.85rem 1.5rem; background: #ffffff; border-bottom: 1px solid #e2e8f0;">
            <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                <button type="button" class="adm-status-tab active" data-status="pending" onclick="switchAdmissionsStatusTab('pending', this)">
                    <span class="material-symbols-outlined" style="font-size: 16px;">hourglass_top</span>
                    <span>Needs Review (Pending)</span>
                    <span class="adm-badge-counter badge-amber">{{ $pendingReviews }}</span>
                </button>

                <button type="button" class="adm-status-tab" data-status="approved" onclick="switchAdmissionsStatusTab('approved', this)">
                    <span class="material-symbols-outlined" style="font-size: 16px;">check_circle</span>
                    <span>Endorsed Tickets</span>
                    <span class="adm-badge-counter badge-green">{{ $totalEndorsed }}</span>
                </button>

                <button type="button" class="adm-status-tab" data-status="rejected" onclick="switchAdmissionsStatusTab('rejected', this)">
                    <span class="material-symbols-outlined" style="font-size: 16px;">cancel</span>
                    <span>Declined</span>
                    <span class="adm-badge-counter badge-red">{{ $totalDeclined }}</span>
                </button>

                <button type="button" class="adm-status-tab" data-status="all" onclick="switchAdmissionsStatusTab('all', this)">
                    <span class="material-symbols-outlined" style="font-size: 16px;">list_alt</span>
                    <span>All Applications</span>
                    <span class="adm-badge-counter badge-slate">{{ $students->count() }}</span>
                </button>
            </div>

            <!-- View Mode Switcher -->
            <div id="adm-view-mode-toggle" style="display: flex; align-items: center; background: #f1f5f9; padding: 3px; border-radius: 8px; border: 1px solid #cbd5e1;">
                <button type="button" id="btn-view-mode-grouped" onclick="setAdmissionsViewMode('grouped')" class="btn-view-toggle active" title="Categorised by Intake Type">
                    <span class="material-symbols-outlined" style="font-size: 15px;">dashboard</span>
                    <span>Categorised Cards</span>
                </button>
                <button type="button" id="btn-view-mode-table" onclick="setAdmissionsViewMode('table')" class="btn-view-toggle" title="Tabular Queue View">
                    <span class="material-symbols-outlined" style="font-size: 15px;">table_rows</span>
                    <span>Table View</span>
                </button>
            </div>
        </div>

        <!-- CATEGORISATION TOOLBAR FOR PENDING TICKETS -->
        <div id="adm-pending-category-toolbar" style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; padding: 0.75rem 1.5rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem;">
            <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                <span style="font-size: 11.5px; font-weight: 800; text-transform: uppercase; color: #64748b; letter-spacing: 0.04em; margin-right: 4px;">Ticket Category:</span>

                <button type="button" class="adm-cat-chip active" data-cat="all" onclick="filterAdmissionsCategory('all', this)">
                    <span>All Categories</span>
                    <span class="cat-chip-count">{{ $pendingReviews }}</span>
                </button>

                <button type="button" class="adm-cat-chip" data-cat="credit_transfer" onclick="filterAdmissionsCategory('credit_transfer', this)">
                    <span class="material-symbols-outlined" style="font-size: 14px; color: #1d4ed8;">sync_alt</span>
                    <span>Credit Transfer</span>
                    <span class="cat-chip-count" style="background: #dbeafe; color: #1e40af; border: 1px solid #bfdbfe;">{{ $pendingCreditTransfer }}</span>
                </button>

                <button type="button" class="adm-cat-chip" data-cat="international" onclick="filterAdmissionsCategory('international', this)">
                    <span class="material-symbols-outlined" style="font-size: 14px; color: #059669;">public</span>
                    <span>International</span>
                    <span class="cat-chip-count" style="background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0;">{{ $pendingInternational }}</span>
                </button>

                <button type="button" class="adm-cat-chip" data-cat="exchange" onclick="filterAdmissionsCategory('exchange', this)">
                    <span class="material-symbols-outlined" style="font-size: 14px; color: #ea580c;">flight</span>
                    <span>Exchange</span>
                    <span class="cat-chip-count" style="background: #ffedd5; color: #9a3412; border: 1px solid #fed7aa;">{{ $pendingExchange }}</span>
                </button>

                <button type="button" class="adm-cat-chip" data-cat="direct_entry" onclick="filterAdmissionsCategory('direct_entry', this)">
                    <span class="material-symbols-outlined" style="font-size: 14px; color: #7c3aed;">login</span>
                    <span>Direct Entry</span>
                    <span class="cat-chip-count" style="background: #ede9fe; color: #5b21b6; border: 1px solid #ddd6fe;">{{ $pendingDirectEntry }}</span>
                </button>

                @if($pendingOther > 0)
                <button type="button" class="adm-cat-chip" data-cat="other" onclick="filterAdmissionsCategory('other', this)">
                    <span class="material-symbols-outlined" style="font-size: 14px; color: #e11d48;">person</span>
                    <span>Other Special</span>
                    <span class="cat-chip-count" style="background: #ffe4e6; color: #9f1239; border: 1px solid #fecdd3;">{{ $pendingOther }}</span>
                </button>
                @endif
            </div>

            <div id="adm-category-hint" style="font-size: 12px; color: #64748b; font-weight: 600;">
                Showing all pending review categories
            </div>
        </div>

        @php
            // Categorise pending students for the grouped cards hub
            $pendingCreditTransferList = $students->filter(function($s) {
                $cat = strtolower($s->student_type ?: ($s->specialStatus ? $s->specialStatus->name : 'Normal'));
                $isPending = ($s->credit_transfer_status === 'pending') || (empty($s->credit_transfer_status) && ($s->student_type !== 'Normal' || $s->special_status_id));
                return $isPending && (str_contains($cat, 'credit') || $s->special_status_id == 1 || !empty($s->credit_transfer_file));
            });

            $pendingInternationalList = $students->filter(function($s) {
                $cat = strtolower($s->student_type ?: ($s->specialStatus ? $s->specialStatus->name : 'Normal'));
                $isPending = ($s->credit_transfer_status === 'pending') || (empty($s->credit_transfer_status) && ($s->student_type !== 'Normal' || $s->special_status_id));
                return $isPending && (str_contains($cat, 'international') || $s->special_status_id == 2);
            });

            $pendingExchangeList = $students->filter(function($s) {
                $cat = strtolower($s->student_type ?: ($s->specialStatus ? $s->specialStatus->name : 'Normal'));
                $isPending = ($s->credit_transfer_status === 'pending') || (empty($s->credit_transfer_status) && ($s->student_type !== 'Normal' || $s->special_status_id));
                return $isPending && str_contains($cat, 'exchange');
            });

            $pendingDirectEntryList = $students->filter(function($s) {
                $cat = strtolower($s->student_type ?: ($s->specialStatus ? $s->specialStatus->name : 'Normal'));
                $isPending = ($s->credit_transfer_status === 'pending') || (empty($s->credit_transfer_status) && ($s->student_type !== 'Normal' || $s->special_status_id));
                return $isPending && str_contains($cat, 'direct');
            });

            $handledPendingIds = $pendingCreditTransferList->pluck('id')
                ->merge($pendingInternationalList->pluck('id'))
                ->merge($pendingExchangeList->pluck('id'))
                ->merge($pendingDirectEntryList->pluck('id'));

            $pendingOtherList = $students->filter(function($s) use ($handledPendingIds) {
                $isPending = ($s->credit_transfer_status === 'pending') || (empty($s->credit_transfer_status) && ($s->student_type !== 'Normal' || $s->special_status_id));
                return $isPending && !$handledPendingIds->contains($s->id);
            });

            $categoriesConfig = [
                'credit_transfer' => [
                    'name' => 'Credit Transfer & Course Exemptions',
                    'slug' => 'credit_transfer',
                    'initial' => 'C',
                    'icon' => 'sync_alt',
                    'color' => '#1d4ed8',
                    'bg' => '#dbeafe',
                    'border' => '#93c5fd',
                    'accent' => '#1e40af',
                    'card_bg' => 'linear-gradient(180deg, #eff6ff 0%, #f8fbff 100%)',
                    'card_border' => '#93c5fd',
                    'header_bg' => '#dbeafe',
                    'header_border' => '#bfdbfe',
                    'header_text' => '#1e3a8a',
                    'pill_border' => '#bfdbfe',
                    'id_bg' => '#eff6ff',
                    'id_color' => '#1e40af',
                    'badge_bg' => '#1d4ed8',
                    'badge_color' => '#ffffff',
                    'cta_bg' => 'linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%)',
                    'cta_text' => '#ffffff',
                    'cta_shadow' => 'rgba(29, 78, 216, 0.35)',
                    'shadow' => 'rgba(29, 78, 216, 0.12)',
                    'description' => 'Verify course syllabus alignment (minimum 80% syllabus equivalence match), inspect external transcripts, and authorize credit exemptions.',
                    'students' => $pendingCreditTransferList,
                ],
                'international' => [
                    'name' => 'International Applicant Dossiers',
                    'slug' => 'international',
                    'initial' => 'I',
                    'icon' => 'public',
                    'color' => '#059669',
                    'bg' => '#d1fae5',
                    'border' => '#6ee7b7',
                    'accent' => '#065f46',
                    'card_bg' => 'linear-gradient(180deg, #ecfdf5 0%, #f6fdf9 100%)',
                    'card_border' => '#6ee7b7',
                    'header_bg' => '#d1fae5',
                    'header_border' => '#a7f3d0',
                    'header_text' => '#064e3b',
                    'pill_border' => '#a7f3d0',
                    'id_bg' => '#ecfdf5',
                    'id_color' => '#065f46',
                    'badge_bg' => '#059669',
                    'badge_color' => '#ffffff',
                    'cta_bg' => 'linear-gradient(135deg, #10b981 0%, #059669 100%)',
                    'cta_text' => '#ffffff',
                    'cta_shadow' => 'rgba(5, 150, 105, 0.35)',
                    'shadow' => 'rgba(5, 150, 105, 0.12)',
                    'description' => 'Statutory foreign qualification equivalency evaluation, Visa clearance prerequisites, and statutory MQA English requirements.',
                    'students' => $pendingInternationalList,
                ],
                'exchange' => [
                    'name' => 'Exchange & Mobility Dossiers',
                    'slug' => 'exchange',
                    'initial' => 'E',
                    'icon' => 'flight',
                    'color' => '#ea580c',
                    'bg' => '#ffedd5',
                    'border' => '#fdba74',
                    'accent' => '#9a3412',
                    'card_bg' => 'linear-gradient(180deg, #fff7ed 0%, #fffcf8 100%)',
                    'card_border' => '#fdba74',
                    'header_bg' => '#ffedd5',
                    'header_border' => '#fed7aa',
                    'header_text' => '#7c2d12',
                    'pill_border' => '#fed7aa',
                    'id_bg' => '#fff7ed',
                    'id_color' => '#9a3412',
                    'badge_bg' => '#ea580c',
                    'badge_color' => '#ffffff',
                    'cta_bg' => 'linear-gradient(135deg, #f97316 0%, #ea580c 100%)',
                    'cta_text' => '#ffffff',
                    'cta_shadow' => 'rgba(234, 88, 12, 0.35)',
                    'shadow' => 'rgba(234, 88, 12, 0.12)',
                    'description' => 'Cross-institutional bilateral student exchange mobility, partner university agreements, and inbound/outbound learning agreements.',
                    'students' => $pendingExchangeList,
                ],
                'direct_entry' => [
                    'name' => 'Direct Entry & Diploma Articulation',
                    'slug' => 'direct_entry',
                    'initial' => 'D',
                    'icon' => 'login',
                    'color' => '#7c3aed',
                    'bg' => '#ede9fe',
                    'border' => '#d8b4fe',
                    'accent' => '#5b21b6',
                    'card_bg' => 'linear-gradient(180deg, #faf5ff 0%, #fdfaff 100%)',
                    'card_border' => '#d8b4fe',
                    'header_bg' => '#ede9fe',
                    'header_border' => '#ddd6fe',
                    'header_text' => '#4c1d95',
                    'pill_border' => '#ddd6fe',
                    'id_bg' => '#faf5ff',
                    'id_color' => '#5b21b6',
                    'badge_bg' => '#7c3aed',
                    'badge_color' => '#ffffff',
                    'cta_bg' => 'linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%)',
                    'cta_text' => '#ffffff',
                    'cta_shadow' => 'rgba(124, 58, 237, 0.35)',
                    'shadow' => 'rgba(124, 58, 237, 0.12)',
                    'description' => 'Articulated polytechnic / diploma graduates progressing into bachelor degree with advanced standing credit waivers.',
                    'students' => $pendingDirectEntryList,
                ],
            ];

            if ($pendingOtherList->isNotEmpty()) {
                $categoriesConfig['other'] = [
                    'name' => 'Other Special Admissions Dossiers',
                    'slug' => 'other',
                    'initial' => 'O',
                    'icon' => 'person',
                    'color' => '#e11d48',
                    'bg' => '#ffe4e6',
                    'border' => '#fca5a5',
                    'accent' => '#9f1239',
                    'card_bg' => 'linear-gradient(180deg, #fff1f2 0%, #fffcfc 100%)',
                    'card_border' => '#fca5a5',
                    'header_bg' => '#ffe4e6',
                    'header_border' => '#fecdd3',
                    'header_text' => '#881337',
                    'pill_border' => '#fecdd3',
                    'id_bg' => '#fff1f2',
                    'id_color' => '#9f1239',
                    'badge_bg' => '#e11d48',
                    'badge_color' => '#ffffff',
                    'cta_bg' => 'linear-gradient(135deg, #f43f5e 0%, #e11d48 100%)',
                    'cta_text' => '#ffffff',
                    'cta_shadow' => 'rgba(225, 29, 72, 0.35)',
                    'shadow' => 'rgba(225, 29, 72, 0.12)',
                    'description' => 'General special status admissions and exceptional entry candidates requiring administrative review.',
                    'students' => $pendingOtherList,
                ];
            }
        @endphp

        <!-- CATEGORISED GROUPS VIEW (ORGANIZED FOR EASY USAGE) -->
        <div id="adm-categorised-groups-container">
            @if($pendingReviews === 0)
                <div style="padding: 3rem 1.5rem; text-align: center; color: #64748b;">
                    <div style="width: 56px; height: 56px; border-radius: 50%; background: #f0fdf4; color: #16a34a; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem auto;">
                        <span class="material-symbols-outlined" style="font-size: 32px;">task_alt</span>
                    </div>
                    <h3 style="font-size: 1.15rem; font-weight: 800; color: #0f172a; margin: 0 0 6px 0;">All Clear &bull; No Tickets Pending Review</h3>
                    <p style="font-size: 0.875rem; color: #64748b; margin: 0; max-width: 480px; margin: auto;">
                        All admissions applications and transfer credit requests have been evaluated. Check the <strong>Endorsed Tickets</strong> tab to review previous approvals.
                    </p>
                </div>
            @else
                <div class="adm-categories-grid">
                    @foreach($categoriesConfig as $catKey => $cfg)
                        <div class="adm-category-group-card" data-category-slug="{{ $cfg['slug'] }}" style="border: 2px solid {{ $cfg['card_border'] }}; border-top: 6px solid {{ $cfg['color'] }}; border-radius: 14px; background: {{ $cfg['card_bg'] }}; display: flex; flex-direction: column; justify-content: flex-start; box-shadow: 0 4px 14px {{ $cfg['shadow'] }}; overflow: hidden; transition: all 0.2s ease;">
                            <!-- Prominent Header Banner with Category Theme -->
                            <div style="background: {{ $cfg['header_bg'] }}; border-bottom: 1.5px solid {{ $cfg['header_border'] }}; padding: 0.85rem 1.15rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem;">
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <div style="width: 32px; height: 32px; border-radius: 8px; background: {{ $cfg['color'] }}; display: flex; align-items: center; justify-content: center; box-shadow: 0 2px 6px {{ $cfg['cta_shadow'] }}; flex-shrink: 0;">
                                        <span class="material-symbols-outlined" style="font-size: 19px; color: #ffffff;">{{ $cfg['icon'] }}</span>
                                    </div>
                                    <div>
                                        <div style="font-size: 0.92rem; font-weight: 800; color: {{ $cfg['header_text'] }}; line-height: 1.2;">{{ $cfg['name'] }}</div>
                                        <div style="font-size: 11px; color: {{ $cfg['color'] }}; font-weight: 700;">Queue Dossiers</div>
                                    </div>
                                </div>
                                <span style="font-size: 11.5px; font-weight: 800; padding: 3px 11px; border-radius: 9999px; background: {{ $cfg['badge_bg'] }}; color: {{ $cfg['badge_color'] }}; box-shadow: 0 2px 4px {{ $cfg['cta_shadow'] }};">
                                    {{ $cfg['students']->count() }} {{ Str::plural('student', $cfg['students']->count()) }}
                                </span>
                            </div>

                            <div style="padding: 1rem 1.15rem; flex: 1; display: flex; flex-direction: column;">
                                @if($cfg['students']->isEmpty())
                                    <div style="font-size: 12.5px; color: #64748b; font-style: italic; display: flex; align-items: center; gap: 6px; padding: 1.25rem 0.5rem; justify-content: center; background: rgba(255,255,255,0.7); border-radius: 8px; border: 1.5px dashed {{ $cfg['card_border'] }};">
                                        <span class="material-symbols-outlined" style="font-size: 18px; color: {{ $cfg['color'] }};">task_alt</span>
                                        <span>No pending tickets in this category.</span>
                                    </div>
                                @else
                                    <div class="adm-pills-stack">
                                        @foreach($cfg['students'] as $stu)
                                            @php
                                                $cat = $stu->student_type ?: ($stu->specialStatus ? $stu->specialStatus->name : 'Normal');
                                                $exemptions = $stu->academicRecords ? $stu->academicRecords->where('grade', 'EX')->map(function($r) {
                                                    return [
                                                        'code' => $r->module ? $r->module->code : 'EXEMP',
                                                        'name' => $r->module ? $r->module->name : 'Exempted Module',
                                                        'credits' => $r->module ? $r->module->credit_hours : 3,
                                                        'grade' => $r->grade,
                                                    ];
                                                })->values() : collect();

                                                $appPayload = [
                                                    'id' => $stu->id,
                                                    'studentId' => $stu->student_id,
                                                    'name' => $stu->name,
                                                    'email' => $stu->email,
                                                    'program' => $stu->program_code ?? 'Not assigned',
                                                    'cohort' => ($stu->intake_semester ?? 'Not assigned') . ' (' . ($stu->intake_type ?? 'Intake A') . ')',
                                                    'category' => $cat,
                                                    'status' => $stu->credit_transfer_status ?? 'pending',
                                                    'remarks' => $stu->credit_transfer_remarks ?? '',
                                                    'pic' => $stu->assignedPic ? $stu->assignedPic->name : 'Unassigned',
                                                    'reviewer' => $stu->creditTransferReviewer ? $stu->creditTransferReviewer->name : null,
                                                    'reviewedAt' => $stu->credit_transfer_reviewed_at ? $stu->credit_transfer_reviewed_at->format('d M Y, H:i') : null,
                                                    'fileUrl' => $stu->credit_transfer_file ? asset('storage/' . $stu->credit_transfer_file) : null,
                                                    'fileName' => $stu->credit_transfer_file ? basename($stu->credit_transfer_file) : null,
                                                    'docketNo' => '#ADM-TICKET-' . $stu->student_id,
                                                    'actionUrl' => route('admissions.endorse-ct', $stu->id),
                                                    'exemptions' => $exemptions,
                                                    'createdAt' => $stu->created_at ? $stu->created_at->format('d M Y') : date('d M Y'),
                                                ];
                                                $appBase64 = base64_encode(json_encode($appPayload));
                                            @endphp
                                            <button type="button" class="adm-student-pill" data-app-base64="{{ $appBase64 }}" onclick="openAdmissionsTicketModalFromElement(this)" title="Click to review ticket for {{ $stu->name }} ({{ $stu->student_id }})" style="border: 1.5px solid {{ $cfg['pill_border'] }};">
                                                <div style="display: flex; align-items: center; gap: 8px; min-width: 0; overflow: hidden;">
                                                    <span class="adm-pill-avatar" style="background: {{ $cfg['bg'] }}; color: {{ $cfg['color'] }}; border: 1px solid {{ $cfg['border'] }};">
                                                        {{ strtoupper(substr($stu->name, 0, 1)) }}
                                                    </span>
                                                    <span class="adm-pill-name" style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $stu->name }}</span>
                                                    <span style="display: inline-flex; align-items: center; justify-content: center; font-size: 10px; font-weight: 800; padding: 1px 5px; border-radius: 4px; background: {{ $cfg['bg'] }}; color: {{ $cfg['color'] }}; border: 1px solid {{ $cfg['border'] }}; flex-shrink: 0;" title="Category: {{ $cfg['name'] }}">
                                                        {{ $cfg['initial'] }}
                                                    </span>
                                                    <span class="adm-pill-id" style="background: {{ $cfg['id_bg'] }}; color: {{ $cfg['id_color'] }}; border: 1px solid {{ $cfg['pill_border'] }};">{{ $stu->student_id }}</span>
                                                    @if($stu->credit_transfer_file)
                                                        <span class="material-symbols-outlined" style="font-size: 15px; color: {{ $cfg['color'] }}; flex-shrink: 0;" title="Documentation Attached">attach_file</span>
                                                    @endif
                                                </div>
                                                <span class="adm-pill-action" style="background: {{ $cfg['cta_bg'] }}; color: {{ $cfg['cta_text'] }}; box-shadow: 0 2px 6px {{ $cfg['cta_shadow'] }};">
                                                    <span class="material-symbols-outlined" style="font-size: 13.5px;">receipt_long</span>
                                                    <span>Review &rarr;</span>
                                                </span>
                                            </button>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- TABULAR VIEW CONTAINER (FILTERABLE DATA TABLE) -->
        <div id="adm-table-container" style="overflow-x: auto; display: none;">
            <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
                <thead>
                    <tr style="background: #f1f5f9; border-bottom: 1px solid #cbd5e1; text-align: left; color: #475569;">
                        <th style="padding: 10px 16px; font-weight: 700;">Student Applicant</th>
                        <th style="padding: 10px 16px; font-weight: 700;">Programme &amp; Intake</th>
                        <th style="padding: 10px 16px; font-weight: 700;">Intake Type / Category</th>
                        <th style="padding: 10px 16px; font-weight: 700;">Documentation</th>
                        <th style="padding: 10px 16px; font-weight: 700;">Admissions Status</th>
                        <th style="padding: 10px 16px; font-weight: 700; text-align: right;">Department Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($students as $stu)
                        @php
                            $cat = $stu->student_type ?: ($stu->specialStatus ? $stu->specialStatus->name : 'Normal');
                            $catLower = strtolower($cat);
                            
                            $categorySlug = 'other';
                            if (str_contains($catLower, 'credit') || $stu->special_status_id == 1 || !empty($stu->credit_transfer_file)) {
                                $categorySlug = 'credit_transfer';
                            } elseif (str_contains($catLower, 'international') || $stu->special_status_id == 2) {
                                $categorySlug = 'international';
                            } elseif (str_contains($catLower, 'exchange')) {
                                $categorySlug = 'exchange';
                            } elseif (str_contains($catLower, 'direct')) {
                                $categorySlug = 'direct_entry';
                            }

                            $isPending = ($stu->credit_transfer_status === 'pending') || (empty($stu->credit_transfer_status) && ($stu->student_type !== 'Normal' || $stu->special_status_id));
                            $rowStatus = $stu->credit_transfer_status === 'approved' ? 'approved' : ($stu->credit_transfer_status === 'rejected' ? 'rejected' : ($isPending ? 'pending' : 'normal'));

                            $exemptions = $stu->academicRecords ? $stu->academicRecords->where('grade', 'EX')->map(function($r) {
                                return [
                                    'code' => $r->module ? $r->module->code : 'EXEMP',
                                    'name' => $r->module ? $r->module->name : 'Exempted Module',
                                    'credits' => $r->module ? $r->module->credit_hours : 3,
                                    'grade' => $r->grade,
                                ];
                            })->values() : collect();

                            $appPayload = [
                                'id' => $stu->id,
                                'studentId' => $stu->student_id,
                                'name' => $stu->name,
                                'email' => $stu->email,
                                'program' => $stu->program_code ?? 'Not assigned',
                                'cohort' => ($stu->intake_semester ?? 'Not assigned') . ' (' . ($stu->intake_type ?? 'Intake A') . ')',
                                'category' => $cat,
                                'status' => $stu->credit_transfer_status ?? 'pending',
                                'remarks' => $stu->credit_transfer_remarks ?? '',
                                'pic' => $stu->assignedPic ? $stu->assignedPic->name : 'Unassigned',
                                'reviewer' => $stu->creditTransferReviewer ? $stu->creditTransferReviewer->name : null,
                                'reviewedAt' => $stu->credit_transfer_reviewed_at ? $stu->credit_transfer_reviewed_at->format('d M Y, H:i') : null,
                                'fileUrl' => $stu->credit_transfer_file ? asset('storage/' . $stu->credit_transfer_file) : null,
                                'fileName' => $stu->credit_transfer_file ? basename($stu->credit_transfer_file) : null,
                                'docketNo' => '#ADM-TICKET-' . $stu->student_id,
                                'actionUrl' => route('admissions.endorse-ct', $stu->id),
                                'exemptions' => $exemptions,
                                'createdAt' => $stu->created_at ? $stu->created_at->format('d M Y') : date('d M Y'),
                            ];
                            $appBase64 = base64_encode(json_encode($appPayload));
                        @endphp
                        <tr class="admissions-candidate-row" 
                            data-app-base64="{{ $appBase64 }}" 
                            data-status="{{ $rowStatus }}" 
                            data-category-slug="{{ $categorySlug }}"
                            data-category-name="{{ $cat }}"
                            style="border-bottom: 1px solid #e2e8f0; transition: background 0.1s ease;">
                            <td style="padding: 12px 16px;">
                                @php
                                    $initialLetter = 'O';
                                    $initialBg = '#f1f5f9';
                                    $initialColor = '#475569';
                                    $initialBorder = '#cbd5e1';
                                    $catName = 'Other / Normal';
                                    if ($categorySlug === 'credit_transfer') {
                                        $initialLetter = 'C';
                                        $initialBg = '#dbeafe';
                                        $initialColor = '#1e40af';
                                        $initialBorder = '#bfdbfe';
                                        $catName = 'Credit Transfer';
                                    } elseif ($categorySlug === 'international') {
                                        $initialLetter = 'I';
                                        $initialBg = '#d1fae5';
                                        $initialColor = '#065f46';
                                        $initialBorder = '#a7f3d0';
                                        $catName = 'International';
                                    } elseif ($categorySlug === 'exchange') {
                                        $initialLetter = 'E';
                                        $initialBg = '#ffedd5';
                                        $initialColor = '#9a3412';
                                        $initialBorder = '#fed7aa';
                                        $catName = 'Exchange';
                                    } elseif ($categorySlug === 'direct_entry') {
                                        $initialLetter = 'D';
                                        $initialBg = '#ede9fe';
                                        $initialColor = '#5b21b6';
                                        $initialBorder = '#ddd6fe';
                                        $catName = 'Direct Entry';
                                    }
                                @endphp
                                <div style="font-weight: 700; color: #0f172a; display: flex; align-items: center; gap: 6px;">
                                    <span>{{ $stu->name }}</span>
                                    <span style="font-size: 10px; font-weight: 800; padding: 1px 5px; border-radius: 4px; background: {{ $initialBg }}; color: {{ $initialColor }}; border: 1px solid {{ $initialBorder }}; line-height: 1.2;" title="Category: {{ $catName }}">
                                        {{ $initialLetter }}
                                    </span>
                                </div>
                                <div style="font-family: monospace; font-size: 11.5px; color: #0284c7;">{{ $stu->student_id }}</div>
                                <div style="font-size: 11px; color: #64748b;">{{ $stu->email }}</div>
                            </td>
                            <td style="padding: 12px 16px;">
                                <div style="font-weight: 700; color: #1e293b;">{{ $stu->program_code ?? 'Not assigned' }}</div>
                                <div style="font-size: 11.5px; color: #64748b;">Cohort: {{ $stu->intake_semester ?? 'Not assigned' }} ({{ $stu->intake_type ?? 'Intake A' }})</div>
                            </td>
                            <td style="padding: 12px 16px;">
                                @if(str_contains($catLower, 'credit'))
                                    <span style="display: inline-flex; align-items: center; gap: 4px; padding: 3px 8px; border-radius: 6px; font-size: 11.5px; font-weight: 700; background: #dbeafe; color: #1e40af; border: 1px solid #bfdbfe;">
                                        <span class="material-symbols-outlined" style="font-size: 13px;">sync_alt</span>
                                        <span>Credit Transfer</span>
                                    </span>
                                @elseif(str_contains($catLower, 'international'))
                                    <span style="display: inline-flex; align-items: center; gap: 4px; padding: 3px 8px; border-radius: 6px; font-size: 11.5px; font-weight: 700; background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0;">
                                        <span class="material-symbols-outlined" style="font-size: 13px;">public</span>
                                        <span>International</span>
                                    </span>
                                @elseif(str_contains($catLower, 'exchange'))
                                    <span style="display: inline-flex; align-items: center; gap: 4px; padding: 3px 8px; border-radius: 6px; font-size: 11.5px; font-weight: 700; background: #ffedd5; color: #9a3412; border: 1px solid #fed7aa;">
                                        <span class="material-symbols-outlined" style="font-size: 13px;">flight</span>
                                        <span>Exchange</span>
                                    </span>
                                @elseif(str_contains($catLower, 'direct'))
                                    <span style="display: inline-flex; align-items: center; gap: 4px; padding: 3px 8px; border-radius: 6px; font-size: 11.5px; font-weight: 700; background: #ede9fe; color: #5b21b6; border: 1px solid #ddd6fe;">
                                        <span class="material-symbols-outlined" style="font-size: 13px;">login</span>
                                        <span>Direct Entry</span>
                                    </span>
                                @else
                                    <span style="display: inline-flex; align-items: center; gap: 4px; padding: 3px 8px; border-radius: 6px; font-size: 11.5px; font-weight: 700; background: #f8fafc; color: #475569; border: 1px solid #e2e8f0;">
                                        <span>Normal / Local</span>
                                    </span>
                                @endif
                            </td>
                            <td style="padding: 12px 16px;">
                                @if($stu->credit_transfer_file)
                                    <a href="{{ asset('storage/' . $stu->credit_transfer_file) }}" target="_blank" style="display: inline-flex; align-items: center; gap: 4px; color: #1d4ed8; font-weight: 600; font-size: 12px; text-decoration: none;">
                                        <span class="material-symbols-outlined" style="font-size: 15px;">attach_file</span>
                                        <span>Attached Syllabus / Form</span>
                                    </a>
                                @else
                                    <form method="POST" action="{{ route('admissions.upload-form', $stu->id) }}" enctype="multipart/form-data" style="display: inline-flex; align-items: center; gap: 4px;">
                                        @csrf
                                        <input type="file" name="credit_transfer_file" required style="font-size: 11px; max-width: 140px;" onchange="this.form.submit()">
                                    </form>
                                @endif
                            </td>
                            <td style="padding: 12px 16px;">
                                @if($stu->credit_transfer_status === 'approved')
                                    <span style="display: inline-flex; align-items: center; gap: 4px; padding: 3px 8px; border-radius: 6px; font-size: 11.5px; font-weight: 700; background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0;">
                                        <span class="material-symbols-outlined" style="font-size: 13px;">check_circle</span>
                                        <span>Endorsed</span>
                                    </span>
                                @elseif($stu->credit_transfer_status === 'rejected')
                                    <span style="display: inline-flex; align-items: center; gap: 4px; padding: 3px 8px; border-radius: 6px; font-size: 11.5px; font-weight: 700; background: #fef2f2; color: #991b1b; border: 1px solid #fecaca;">
                                        <span class="material-symbols-outlined" style="font-size: 13px;">cancel</span>
                                        <span>Declined</span>
                                    </span>
                                @else
                                    <span style="display: inline-flex; align-items: center; gap: 4px; padding: 3px 8px; border-radius: 6px; font-size: 11.5px; font-weight: 700; background: #fffbeb; color: #92400e; border: 1px solid #fde68a;">
                                        <span class="material-symbols-outlined" style="font-size: 13px;">hourglass_top</span>
                                        <span>Pending Review</span>
                                    </span>
                                @endif
                                @if($stu->credit_transfer_remarks)
                                    <div style="font-size: 11px; color: #64748b; margin-top: 2px;">{{ $stu->credit_transfer_remarks }}</div>
                                @endif
                            </td>
                            <td style="padding: 12px 16px; text-align: right;">
                                <div style="display: inline-flex; align-items: center; gap: 6px; justify-content: flex-end;">
                                    @if($stu->credit_transfer_status !== 'approved')
                                        <button type="button" class="btn btn-primary" style="padding: 6px 12px; font-size: 11.5px; font-weight: 700; display: inline-flex; align-items: center; gap: 4px;" onclick="openAdmissionsTicketModalFromElement(this)">
                                            <span class="material-symbols-outlined" style="font-size: 14px;">receipt_long</span>
                                            <span>Review &amp; Endorse</span>
                                        </button>
                                    @else
                                        <button type="button" class="btn btn-secondary" style="padding: 6px 12px; font-size: 11.5px; font-weight: 600; display: inline-flex; align-items: center; gap: 4px;" onclick="openAdmissionsTicketModalFromElement(this)">
                                            <span class="material-symbols-outlined" style="font-size: 14px;">receipt</span>
                                            <span>View Ticket</span>
                                        </button>
                                    @endif
                                    @if($stu->credit_transfer_status !== 'rejected')
                                        <button type="button" class="btn btn-outline" style="padding: 5px 9px; font-size: 11.5px; font-weight: 600; color: #dc2626; border-color: #fca5a5; display: inline-flex; align-items: center; gap: 3px;" title="Review &amp; Decline Ticket" onclick="openAdmissionsTicketModalFromElement(this, 'reject')">
                                            <span class="material-symbols-outlined" style="font-size: 13px;">cancel</span>
                                            <span>Decline</span>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="padding: 2.5rem; text-align: center; color: #64748b;">
                                <span class="material-symbols-outlined" style="font-size: 32px; color: #94a3b8; display: block; margin-bottom: 6px;">search_off</span>
                                <div>No admissions or credit transfer candidates match the selected filters.</div>
                            </td>
                        </tr>
                    @endforelse
                    <tr id="adm-table-empty-row" style="display: none;">
                        <td colspan="6" style="padding: 2.5rem; text-align: center; color: #64748b;">
                            <span class="material-symbols-outlined" style="font-size: 32px; color: #94a3b8; display: block; margin-bottom: 6px;">filter_list_off</span>
                            <div>No applications match the current status or category filter.</div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- SPREADSHEET / CSV INGESTION PANEL (Independent Department Handling) -->
    <div class="ds-card" id="csv-ingest" style="background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; padding: 1.5rem; margin-bottom: 2rem;">
        <div style="display: flex; align-items: flex-start; justify-content: space-between; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.25rem;">
            <div>
                <div style="display: inline-flex; align-items: center; gap: 6px; padding: 3px 8px; border-radius: 6px; background: #e0f2fe; color: #0369a1; font-size: 11px; font-weight: 700; text-transform: uppercase;">
                    <span class="material-symbols-outlined" style="font-size: 14px;">upload_file</span>
                    <span>Admissions Batch Ingestion</span>
                </div>
                <div style="display: flex; align-items: center; gap: 8px; margin: 4px 0 0 0;">
                    <h3 style="font-size: 1.2rem; font-weight: 800; color: #0f172a; margin: 0;">Ingest Institutional Credit Transfer CSV Spreadsheet</h3>
                    <span class="card-info-wrap" title="Upload credit transfer exemption matrices received from marketing consultancy or partner institutions to stage a private import draft for assessment against a verified application.">
                        <span class="material-symbols-outlined card-info-icon">info</span>
                        <span class="card-info-popover">Upload credit transfer exemption matrices received from marketing consultancy or partner institutions to stage a private import draft for assessment against a verified application.</span>
                    </span>
                </div>
            </div>

            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 8px 12px; font-size: 12px; color: #475569;">
                <strong>Expected CSV Headers:</strong> <code style="color: #0284c7; background: #e0f2fe; padding: 2px 5px; border-radius: 4px;">student_id, module_code, grade, institution</code>
            </div>
        </div>

        <form method="POST" action="{{ route('admissions.import-ct') }}" enctype="multipart/form-data" style="display: flex; align-items: center; gap: 1rem; flex-wrap: wrap;">
            @csrf
            <div style="flex: 1; min-width: 280px;">
                <input type="file" name="csv_file" accept=".csv,.txt" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1.5px dashed #cbd5e1; font-size: 13px; background: #f8fafc;">
            </div>
            <button type="submit" class="btn btn-primary" style="display: inline-flex; align-items: center; gap: 7px; padding: 10px 20px; font-weight: 800; background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%); border: none; color: #ffffff; border-radius: 8px; box-shadow: 0 4px 12px rgba(37, 99, 235, 0.28); cursor: pointer;">
                <span class="material-symbols-outlined" style="font-size: 19px;">cloud_upload</span>
                <span>Process &amp; Stage credit recommendationss</span>
            </button>
        </form>
    </div>

    <!-- RECENT DEPARTMENT AUDIT TRAIL -->
    <div class="ds-card" style="background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; padding: 1.25rem;">
        <div style="display: flex; align-items: center; justify-content: space-between; margin: 0 0 1rem 0;">
            <h3 style="font-size: 1.05rem; font-weight: 800; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 6px;">
                <span class="material-symbols-outlined" style="font-size: 18px; color: #0284c7;">history</span>
                <span>Department Audit Trail &amp; Activity Log</span>
            </h3>
            <span class="card-info-wrap" title="Real-time log of credit transfer submissions, evaluations, and admissions actions.">
                <span class="material-symbols-outlined card-info-icon">info</span>
                <span class="card-info-popover">Real-time log of credit transfer submissions, evaluations, and admissions actions.</span>
            </span>
        </div>
        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; font-size: 12.5px;">
                <thead>
                    <tr style="border-bottom: 1px solid #e2e8f0; color: #64748b; text-align: left;">
                        <th style="padding: 6px 12px;">Timestamp</th>
                        <th style="padding: 6px 12px;">Officer / Actor</th>
                        <th style="padding: 6px 12px;">Action Executed</th>
                        <th style="padding: 6px 12px;">Details</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($auditLogs as $log)
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <td style="padding: 8px 12px; color: #64748b; white-space: nowrap;">{{ $log->created_at->format('d M Y, H:i') }}</td>
                            <td style="padding: 8px 12px; font-weight: 600; color: #1e293b;">{{ $log->user ? $log->user->name : 'System' }}</td>
                            <td style="padding: 8px 12px; font-weight: 700; color: #0284c7;">{{ $log->action }}</td>
                            <td style="padding: 8px 12px; color: #475569;">{{ $log->details ?: $log->description }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" style="padding: 1rem; text-align: center; color: #94a3b8;">No recent activity logs recorded.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- INTERACTIVE ADMISSIONS ENDORSEMENT DOCKET MODAL (OFFICIAL TICKET FORMAT) -->
<div id="modal-admissions-ticket" class="modal-backdrop" onclick="if(event.target === this) closeAdmissionsTicketModal();" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.65); backdrop-filter: blur(4px); z-index: 99999; align-items: center; justify-content: center; padding: 1.5rem; overflow-y: auto;">
    <div class="receipt-docket" onclick="event.stopPropagation();" style="width: 100%; max-width: 680px; max-height: 90vh; overflow-y: auto; margin: auto; background: #ffffff;">
        <!-- Top Brand Gradient Stripe -->
        <div class="receipt-top-stripe"></div>

        <!-- Receipt Header Banner -->
        <div class="receipt-header-banner" style="position: relative; padding: 1.25rem 1.5rem 1rem 1.5rem;">
            <button type="button" onclick="closeAdmissionsTicketModal()" style="position: absolute; right: 1rem; top: 1rem; background: none; border: none; cursor: pointer; color: #94a3b8; padding: 0.25rem; border-radius: 6px; display: flex; align-items: center;" title="Close Ticket">
                <span class="material-symbols-outlined" style="font-size: 22px;">close</span>
            </button>
            <div class="receipt-institution-title" style="font-size: 0.72rem; margin-bottom: 0.25rem;">
                <span class="material-symbols-outlined" style="font-size: 15px; color: #0284c7;">verified_user</span>
                <span>Academic Hub &bull; Admissions &amp; Student Administrative Services (SAS)</span>
            </div>
            <h2 class="receipt-main-title" id="modal-adm-receipt-title" style="margin: 0.15rem 0; font-size: 1.3rem; font-weight: 800; color: #0f172a;">Admissions Endorsement Ticket</h2>
            <div class="receipt-subtitle" style="font-size: 0.75rem; color: #64748b;">
                Candidate Authorization Slip &bull; <span id="modal-adm-docket-no" style="font-family: monospace; font-weight: 700; color: #0f172a;">#ADM-TICKET-2026</span>
            </div>
        </div>

        <!-- Compact Summary Pillbox (Always Visible at a Glance) -->
        <div class="ticket-summary-pillbox">
            <div class="ticket-pills-row">
                <span class="ticket-pill" style="font-family: monospace; color: #0284c7; font-weight: 700;">
                    <span class="material-symbols-outlined" style="font-size: 14px;">badge</span>
                    <span id="modal-adm-pill-id">Not loaded</span>
                </span>
                <span class="ticket-pill">
                    <span class="material-symbols-outlined" style="font-size: 14px; color: #475569;">school</span>
                    <span id="modal-adm-pill-program">BAI &bull; Jan-25</span>
                </span>
                <span id="modal-adm-category-badge">
                    <span class="badge badge-warning">Credit Transfer</span>
                </span>
                <span id="modal-adm-current-status">
                    <span class="badge badge-warning">Pending Review</span>
                </span>
            </div>
            <button type="button" class="ticket-toggle-all-btn" onclick="toggleAllTicketSections('adm-accordion-group')">
                <span class="material-symbols-outlined" style="font-size: 14px;">unfold_more</span>
                <span>Expand / Collapse All</span>
            </button>
        </div>

        <!-- Receipt Body Content with Collapsible Accordions -->
        <div class="receipt-body-content" style="padding: 1.15rem 1.5rem 0.75rem 1.5rem;">
            <div class="ticket-accordion-group" id="adm-accordion-group">

                <!-- Accordion 1: Applicant Profile Details -->
                <div class="ticket-accordion-card" id="adm-card-profile">
                    <div class="ticket-accordion-header" onclick="toggleTicketSection(this.closest('.ticket-accordion-card'))">
                        <div class="ticket-accordion-title">
                            <span class="material-symbols-outlined" style="font-size: 18px; color: #0284c7;">person</span>
                            <span>Applicant &amp; Enrolment Profile</span>
                        </div>
                        <div class="ticket-accordion-right">
                            <span class="ticket-accordion-badge" id="modal-adm-profile-badge">Details</span>
                            <span class="material-symbols-outlined ticket-chevron">expand_more</span>
                        </div>
                    </div>
                    <div class="ticket-accordion-content">
                        <div class="receipt-meta-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 0.75rem 1rem; padding: 0.5rem 0 0 0; background: transparent; border-bottom: none;">
                            <div class="receipt-meta-item">
                                <div class="meta-label">Applicant Name</div>
                                <div class="meta-val" id="modal-adm-student-name">Student Name</div>
                            </div>
                            <div class="receipt-meta-item">
                                <div class="meta-label">Student ID / Matric</div>
                                <div class="meta-val" id="modal-adm-student-id" style="font-family: monospace; color: #0284c7;">Not loaded</div>
                            </div>
                            <div class="receipt-meta-item">
                                <div class="meta-label">Program &amp; Cohort</div>
                                <div class="meta-val" id="modal-adm-program-cohort">BAI &bull; Cohort Jan-25</div>
                            </div>
                            <div class="receipt-meta-item">
                                <div class="meta-label">Assigned Academic PIC</div>
                                <div class="meta-val" id="modal-adm-assigned-pic" style="color: #0284c7;">Unassigned</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Accordion 2: Credit Transfer & Equivalence Audit Items -->
                <div class="ticket-accordion-card" id="adm-card-audit">
                    <div class="ticket-accordion-header" onclick="toggleTicketSection(this.closest('.ticket-accordion-card'))">
                        <div class="ticket-accordion-title">
                            <span class="material-symbols-outlined" style="font-size: 18px; color: #059669;">assignment_turned_in</span>
                            <span>Credit Transfer &amp; Equivalence Audit</span>
                        </div>
                        <div class="ticket-accordion-right">
                            <span class="ticket-accordion-badge" id="modal-adm-audit-badge">Audit Modules</span>
                            <span class="material-symbols-outlined ticket-chevron">expand_more</span>
                        </div>
                    </div>
                    <div class="ticket-accordion-content">
                        <div style="font-size: 0.7rem; color: #64748b; font-weight: 600; margin-bottom: 0.5rem; display: flex; align-items: center; justify-content: space-between;">
                            <span>Academic Equivalence Breakdown</span>
                            <span>Ref Date: <span id="modal-adm-receipt-timestamp">Today</span></span>
                        </div>
                        <table class="receipt-table" style="width: 100%; border-collapse: collapse; font-size: 0.8rem;">
                            <thead>
                                <tr style="border-bottom: 1.5px solid #cbd5e1; text-align: left; color: #475569;">
                                    <th style="padding: 6px 8px; width: 8%;">#</th>
                                    <th style="padding: 6px 8px; width: 52%;">Audit Module / Subject</th>
                                    <th style="padding: 6px 8px; width: 20%; text-align: center;">Verification</th>
                                    <th style="padding: 6px 8px; width: 20%; text-align: right;">Credits / Grade</th>
                                </tr>
                            </thead>
                            <tbody id="modal-adm-receipt-items-tbody">
                                <!-- Populated dynamically by JS -->
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Accordion 3: Supporting Documents & Syllabus -->
                <div class="ticket-accordion-card" id="adm-card-docs">
                    <div class="ticket-accordion-header" onclick="toggleTicketSection(this.closest('.ticket-accordion-card'))">
                        <div class="ticket-accordion-title">
                            <span class="material-symbols-outlined" style="font-size: 18px; color: #0284c7;">attach_file</span>
                            <span>Supporting Evidence &amp; Verification Syllabus</span>
                        </div>
                        <div class="ticket-accordion-right">
                            <span class="ticket-accordion-badge" id="modal-adm-doc-badge">Document File</span>
                            <span class="material-symbols-outlined ticket-chevron">expand_more</span>
                        </div>
                    </div>
                    <div class="ticket-accordion-content">
                        <div style="padding: 0.5rem 0.25rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem;">
                            <div style="display: flex; align-items: center; gap: 0.5rem;">
                                <span class="material-symbols-outlined" style="font-size: 22px; color: #0284c7;">description</span>
                                <div>
                                    <div style="font-size: 0.775rem; font-weight: 700; color: #0f172a;">Attached Application Evidence / Syllabus</div>
                                    <div id="modal-adm-doc-summary" style="font-size: 0.725rem; color: #64748b;">Syllabus outline &amp; transcripts</div>
                                </div>
                            </div>
                            <div id="modal-adm-doc-attachment">
                                <!-- Populated by JS -->
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Perforation Divider -->
            <div class="receipt-perforation" style="height: 1px; border-top: 2px dashed #cbd5e1; margin: 1rem 0;"></div>

            <!-- Decision Box on the Ticket -->
            <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 10px; padding: 1rem;">
                <div style="font-weight: 800; font-size: 0.85rem; color: #166534; margin-bottom: 0.5rem; display: flex; align-items: center; justify-content: space-between;">
                    <span style="display: inline-flex; align-items: center; gap: 0.35rem;">
                        <span class="material-symbols-outlined" style="font-size: 18px;">verified</span>
                        <span>Admissions &amp; SAS Office Formal Endorsement</span>
                    </span>
                    <span style="font-size: 0.7rem; font-weight: 700; color: #15803d; background: #dcfce7; padding: 0.15rem 0.5rem; border-radius: 4px;">OFFICIAL SAS SEAL</span>
                </div>

                <div style="margin-bottom: 0.75rem;">
                    <label style="display: block; font-size: 0.725rem; font-weight: 700; color: #374151; margin-bottom: 0.35rem;">Endorsement Remarks / Audit Comments:</label>
                    <input type="text" id="modal-adm-decision-remarks" class="form-control" placeholder="e.g., Application endorsed and verified by Admissions / SAS Office." style="width: 100%; font-size: 0.8rem; padding: 6px 10px; border-radius: 6px; border: 1px solid #cbd5e1; background: #ffffff;">
                </div>

                <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                    <!-- Approve Form -->
                    <form id="modal-adm-form-approve" method="POST" style="flex: 1.2; min-width: 180px;" onsubmit="return submitAdmissionsModalDecision('approve');">
                        @csrf
                        <input type="hidden" name="action" value="approve">
                        <input type="hidden" name="remarks" id="hidden-adm-approve-remarks">
                        <button type="submit" class="btn btn-primary" style="width: 100%; background: linear-gradient(135deg, #10b981 0%, #059669 100%); border: none; font-weight: 800; display: inline-flex; align-items: center; justify-content: center; gap: 0.4rem; padding: 0.65rem 1rem; color: #ffffff; border-radius: 8px; cursor: pointer; box-shadow: 0 4px 12px rgba(5, 150, 105, 0.28); transition: all 0.2s ease;">
                            <span class="material-symbols-outlined" style="font-size: 17px;">check_circle</span>
                            <span>Endorse Application</span>
                        </button>
                    </form>

                    <!-- Reject Form -->
                    <form id="modal-adm-form-reject" method="POST" style="flex: 0.8; min-width: 120px;" onsubmit="return submitAdmissionsModalDecision('reject');">
                        @csrf
                        <input type="hidden" name="action" value="reject">
                        <input type="hidden" name="remarks" id="hidden-adm-reject-remarks">
                        <button type="submit" class="btn btn-outline" style="width: 100%; color: #ffffff; border: none; background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); font-weight: 800; display: inline-flex; align-items: center; justify-content: center; gap: 0.4rem; padding: 0.65rem 1rem; border-radius: 8px; cursor: pointer; box-shadow: 0 4px 12px rgba(220, 38, 38, 0.28); transition: all 0.2s ease;">
                            <span class="material-symbols-outlined" style="font-size: 17px;">cancel</span>
                            <span>Decline Dossier</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Receipt Footer Bar -->
        <div style="padding: 0.85rem 1.5rem; border-top: 1px solid #e2e8f0; background: #f8fafc; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem;">
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <button type="button" onclick="window.print()" class="btn btn-secondary" style="font-size: 0.775rem; display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.35rem 0.75rem;">
                    <span class="material-symbols-outlined" style="font-size: 15px;">print</span>
                    <span>Print Ticket</span>
                </button>
            </div>
            <button type="button" onclick="closeAdmissionsTicketModal()" class="btn btn-outline" style="font-size: 0.775rem; padding: 0.35rem 0.85rem;">
                Close
            </button>
        </div>
    </div>
</div>

<script>
    function openAdmissionsTicketModalFromElement(elem, defaultFocus) {
        const row = elem.closest('.admissions-candidate-row') || elem.closest('.adm-student-pill') || elem.closest('.admissions-candidate-card') || elem.closest('tr');
        if (!row) {
            console.error("Candidate row/pill not found");
            return;
        }

        let data = null;
        const b64 = row.getAttribute('data-app-base64');
        if (b64) {
            try {
                const jsonStr = decodeURIComponent(escape(atob(b64)));
                data = JSON.parse(jsonStr);
            } catch(e) {
                try {
                    data = JSON.parse(atob(b64));
                } catch(err) {
                    console.error("Error parsing base64 payload:", err);
                }
            }
        }

        if (!data) {
            const jsonStr = row.getAttribute('data-app-json');
            if (jsonStr) {
                try {
                    data = JSON.parse(jsonStr);
                } catch(e) {
                    console.error("Error parsing json payload:", e);
                }
            }
        }

        if (data) {
            openAdmissionsTicketModal(data, defaultFocus);
        } else {
            console.error("No valid candidate data found on row:", row);
            alert("Unable to open candidate ticket. Please refresh the page.");
        }
    }

    function openAdmissionsTicketModal(data, defaultFocus) {
        if (typeof data === 'string') {
            try { data = JSON.parse(data); } catch(e) {}
        }

        // Category badge & Initial
        const catLower = (data.category || '').toLowerCase();
        let catBadgeStyle = 'background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1;';
        let initialLetter = 'O';
        if (catLower.includes('credit') || catLower.includes('transfer')) {
            catBadgeStyle = 'background: #dbeafe; color: #1e40af; border: 1px solid #bfdbfe;';
            initialLetter = 'C';
        } else if (catLower.includes('international')) {
            catBadgeStyle = 'background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0;';
            initialLetter = 'I';
        } else if (catLower.includes('exchange')) {
            catBadgeStyle = 'background: #ffedd5; color: #9a3412; border: 1px solid #fed7aa;';
            initialLetter = 'E';
        } else if (catLower.includes('direct')) {
            catBadgeStyle = 'background: #ede9fe; color: #5b21b6; border: 1px solid #ddd6fe;';
            initialLetter = 'D';
        }

        document.getElementById('modal-adm-student-name').innerHTML = (data.name || 'Student') + ' <span style="font-size: 10px; font-weight: 800; padding: 1px 5px; border-radius: 4px; ' + catBadgeStyle + ' vertical-align: middle; margin-left: 4px;" title="Category: ' + (data.category || 'Normal') + '">' + initialLetter + '</span>';
        document.getElementById('modal-adm-student-id').textContent = data.studentId || '';
        document.getElementById('modal-adm-docket-no').textContent = data.docketNo || ('#ADM-TICKET-' + data.studentId);
        document.getElementById('modal-adm-program-cohort').textContent = (data.program || 'Not assigned') + ' • ' + (data.cohort || 'Not assigned');
        document.getElementById('modal-adm-assigned-pic').textContent = data.pic || 'Unassigned';
        document.getElementById('modal-adm-receipt-timestamp').textContent = data.createdAt || 'Current Cycle';

        // Pillbox summary updates
        if (document.getElementById('modal-adm-pill-id')) {
            document.getElementById('modal-adm-pill-id').textContent = data.studentId || '';
        }
        if (document.getElementById('modal-adm-pill-program')) {
            document.getElementById('modal-adm-pill-program').textContent = (data.program || 'Not assigned') + ' • ' + (data.cohort || 'Not assigned');
        }
        if (document.getElementById('modal-adm-profile-badge')) {
            document.getElementById('modal-adm-profile-badge').textContent = (data.name ? data.name + ' • ' : '') + (data.studentId || '');
        }
        if (document.getElementById('modal-adm-audit-badge')) {
            document.getElementById('modal-adm-audit-badge').textContent = (data.exemptions && data.exemptions.length) ? (data.exemptions.length + ' Exemption Items') : 'No Exemptions';
        }
        if (document.getElementById('modal-adm-doc-badge')) {
            document.getElementById('modal-adm-doc-badge').textContent = data.fileUrl ? '1 Attached File' : 'No File';
        }

        // Reset accordions to compact state
        document.querySelectorAll('#adm-accordion-group .ticket-accordion-card').forEach(card => card.classList.remove('open'));

        document.getElementById('modal-adm-category-badge').innerHTML = '<span style="display: inline-flex; align-items: center; gap: 4px; padding: 3px 9px; border-radius: 6px; font-size: 11.5px; font-weight: 700; ' + catBadgeStyle + '">' + (data.category || 'Normal') + '</span>';
        document.getElementById('modal-adm-receipt-title').textContent = (data.category || 'Admissions') + ' Endorsement Ticket';

        // Status badge
        let statusHtml = '<span class="badge badge-warning"><span class="material-symbols-outlined" style="font-size: 13px;">hourglass_top</span> Pending Review</span>';
        if (data.status === 'approved') {
            statusHtml = '<span class="badge badge-success"><span class="material-symbols-outlined" style="font-size: 13px;">check_circle</span> Endorsed</span>';
        } else if (data.status === 'rejected') {
            statusHtml = '<span class="badge badge-danger"><span class="material-symbols-outlined" style="font-size: 13px;">cancel</span> Declined</span>';
        }
        document.getElementById('modal-adm-current-status').innerHTML = statusHtml;

        // Build Table Rows
        let itemsHtml = '';
        if (data.exemptions && data.exemptions.length > 0) {
            data.exemptions.forEach((ex, idx) => {
                itemsHtml += `
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td style="padding: 6px 8px; color: #64748b; font-weight: 700;">0${idx + 1}</td>
                        <td style="padding: 6px 8px;">
                            <div style="font-weight: 700; color: #0f172a;">${ex.code} - ${ex.name}</div>
                            <div style="font-size: 0.725rem; color: #64748b;">Exemption verified & mapped</div>
                        </td>
                        <td style="padding: 6px 8px; text-align: center;"><span class="badge badge-success" style="font-size: 0.675rem;">MQA Mapped</span></td>
                        <td style="padding: 6px 8px; text-align: right; font-weight: 700; color: #0f172a;">${ex.credits} Cr (EX)</td>
                    </tr>
                `;
            });
        } else {
            itemsHtml = '<tr><td colspan="4">No recorded exemptions. No accreditation, visa, or document verification is implied.</td></tr>';
        }
        document.getElementById('modal-adm-receipt-items-tbody').innerHTML = itemsHtml;

        // Document Attachment link
        const attachContainer = document.getElementById('modal-adm-doc-attachment');
        if (data.fileUrl) {
            document.getElementById('modal-adm-doc-summary').textContent = data.fileName || 'Official Syllabus / Transcript Document';
            attachContainer.innerHTML = `
                <a href="${data.fileUrl}" target="_blank" class="btn btn-secondary" style="font-size: 0.75rem; padding: 0.35rem 0.75rem; display: inline-flex; align-items: center; gap: 4px; text-decoration: none; font-weight: 700; color: #0284c7;">
                    <span class="material-symbols-outlined" style="font-size: 15px;">open_in_new</span>
                    <span>View Document</span>
                </a>
            `;
        } else {
            document.getElementById('modal-adm-doc-summary').textContent = 'No evidence document uploaded yet.';
            attachContainer.innerHTML = '<span style="font-size: 0.75rem; color: #94a3b8; font-style: italic;">No file attached</span>';
        }

        // Form action URLs
        document.getElementById('modal-adm-form-approve').action = data.actionUrl;
        document.getElementById('modal-adm-form-reject').action = data.actionUrl;

        // Existing remarks
        document.getElementById('modal-adm-decision-remarks').value = data.remarks || '';

        // Show modal
        const modal = document.getElementById('modal-admissions-ticket');
        if (modal) {
            modal.style.setProperty('display', 'flex', 'important');
        }

        if (defaultFocus === 'reject') {
            document.getElementById('modal-adm-decision-remarks').focus();
            document.getElementById('modal-adm-decision-remarks').placeholder = 'Enter reason for declining dossier...';
        }
    }

    function closeAdmissionsTicketModal() {
        const modal = document.getElementById('modal-admissions-ticket');
        if (modal) {
            modal.style.setProperty('display', 'none', 'important');
        }
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeAdmissionsTicketModal();
        }
    });

    function submitAdmissionsModalDecision(type) {
        const remarks = document.getElementById('modal-adm-decision-remarks').value.trim();
        if (type === 'approve') {
            document.getElementById('hidden-adm-approve-remarks').value = remarks || 'Endorsed and approved via Admissions Ticket Docket.';
            return confirm('Confirm official Admissions & SAS Endorsement for this student application?');
        } else {
            if (!remarks) {
                alert('Please enter a reason or audit remarks before declining the dossier.');
                document.getElementById('modal-adm-decision-remarks').focus();
                return false;
            }
            document.getElementById('hidden-adm-reject-remarks').value = remarks;
            return confirm('Decline this student application dossier?');
        }
    }

    function toggleTicketSection(cardElement) {
        if (!cardElement) return;
        cardElement.classList.toggle('open');
    }

    function toggleAllTicketSections(groupId) {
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
    }

    let currentAdmissionsStatus = '{{ in_array($statusFilter, ['pending', 'approved', 'endorsed', 'rejected', 'declined', 'all']) ? ($statusFilter === 'endorsed' ? 'approved' : ($statusFilter === 'declined' ? 'rejected' : $statusFilter)) : 'pending' }}';
    let currentAdmissionsCategory = '{{ in_array($categoryFilter, ['credit_transfer', 'international', 'exchange', 'direct_entry', 'other']) ? $categoryFilter : 'all' }}';
    let currentAdmissionsViewMode = 'grouped'; // 'grouped' or 'table'

    function switchAdmissionsStatusTab(status, elem) {
        currentAdmissionsStatus = status;

        document.querySelectorAll('.adm-status-tab').forEach(tab => {
            tab.classList.toggle('active', tab.getAttribute('data-status') === status);
        });

        const categoryToolbar = document.getElementById('adm-pending-category-toolbar');
        const groupedContainer = document.getElementById('adm-categorised-groups-container');
        const tableContainer = document.getElementById('adm-table-container');
        const viewToggle = document.getElementById('adm-view-mode-toggle');

        if (status === 'pending') {
            if (categoryToolbar) categoryToolbar.style.display = 'flex';
            if (viewToggle) viewToggle.style.display = 'flex';
            if (currentAdmissionsViewMode === 'grouped') {
                if (groupedContainer) groupedContainer.style.display = 'block';
                if (tableContainer) tableContainer.style.display = 'none';
            } else {
                if (groupedContainer) groupedContainer.style.display = 'none';
                if (tableContainer) tableContainer.style.display = 'block';
            }
        } else {
            // For Endorsed, Declined, All -> table view
            if (categoryToolbar) categoryToolbar.style.display = 'none';
            if (viewToggle) viewToggle.style.display = 'none';
            if (groupedContainer) groupedContainer.style.display = 'none';
            if (tableContainer) tableContainer.style.display = 'block';
        }

        applyAdmissionsFilters();
    }

    function setAdmissionsViewMode(mode) {
        currentAdmissionsViewMode = mode;
        document.getElementById('btn-view-mode-grouped')?.classList.toggle('active', mode === 'grouped');
        document.getElementById('btn-view-mode-table')?.classList.toggle('active', mode === 'table');

        const groupedContainer = document.getElementById('adm-categorised-groups-container');
        const tableContainer = document.getElementById('adm-table-container');

        if (mode === 'grouped' && currentAdmissionsStatus === 'pending') {
            if (groupedContainer) groupedContainer.style.display = 'block';
            if (tableContainer) tableContainer.style.display = 'none';
        } else {
            if (groupedContainer) groupedContainer.style.display = 'none';
            if (tableContainer) tableContainer.style.display = 'block';
        }
    }

    let currentAdmissionsLiveSearch = (document.getElementById('admissions-search-input')?.value || '').toLowerCase().trim();

    function handleAdmissionsLiveSearch(val) {
        currentAdmissionsLiveSearch = (val || '').toLowerCase().trim();
        const clearBtn = document.getElementById('admissions-search-clear');
        if (clearBtn) {
            clearBtn.style.display = currentAdmissionsLiveSearch ? 'flex' : 'none';
        }
        applyAdmissionsFilters();
    }

    function clearAdmissionsLiveSearch() {
        const input = document.getElementById('admissions-search-input');
        if (input) {
            input.value = '';
            input.focus();
        }
        handleAdmissionsLiveSearch('');
    }

    function filterAdmissionsCategory(category, elem) {
        currentAdmissionsCategory = category;
        document.querySelectorAll('.adm-cat-chip').forEach(chip => {
            chip.classList.toggle('active', chip.getAttribute('data-cat') === category);
        });

        applyAdmissionsFilters();
    }

    function applyAdmissionsFilters() {
        const q = currentAdmissionsLiveSearch;

        // 1. Filter categorized group cards and pills
        let totalVisibleCards = 0;
        let totalVisiblePillsAcrossCards = 0;

        document.querySelectorAll('.adm-category-group-card').forEach(groupCard => {
            const groupCat = groupCard.getAttribute('data-category-slug');
            const matchesCat = (currentAdmissionsCategory === 'all' || currentAdmissionsCategory === groupCat);

            if (!matchesCat) {
                groupCard.style.display = 'none';
                return;
            }

            let visiblePillsInGroup = 0;
            const pills = groupCard.querySelectorAll('.adm-student-pill');

            pills.forEach(pill => {
                const name = (pill.querySelector('.adm-pill-name')?.textContent || '').toLowerCase();
                const id = (pill.querySelector('.adm-pill-id')?.textContent || '').toLowerCase();
                const rawText = (pill.textContent || '').toLowerCase();

                let matchesQuery = true;
                if (q !== '') {
                    matchesQuery = name.includes(q) || id.includes(q) || rawText.includes(q);
                }

                if (matchesQuery) {
                    pill.style.display = 'flex';
                    visiblePillsInGroup++;
                    totalVisiblePillsAcrossCards++;
                } else {
                    pill.style.display = 'none';
                }
            });

            // If there's an active query and 0 pills match in this card, hide the category card
            if (q !== '' && visiblePillsInGroup === 0) {
                groupCard.style.display = 'none';
            } else {
                groupCard.style.display = 'block';
                totalVisibleCards++;
            }
        });

        // 2. Filter table rows
        let visibleRowCount = 0;
        document.querySelectorAll('.admissions-candidate-row').forEach(row => {
            const rowStatus = row.getAttribute('data-status');
            const rowCat = row.getAttribute('data-category-slug');
            const rowText = (row.textContent || '').toLowerCase();

            let matchStatus = false;
            if (currentAdmissionsStatus === 'all') {
                matchStatus = true;
            } else if (currentAdmissionsStatus === 'pending') {
                matchStatus = (rowStatus === 'pending');
            } else if (currentAdmissionsStatus === 'approved') {
                matchStatus = (rowStatus === 'approved');
            } else if (currentAdmissionsStatus === 'rejected') {
                matchStatus = (rowStatus === 'rejected');
            }

            let matchCategory = false;
            if (currentAdmissionsCategory === 'all' || currentAdmissionsStatus !== 'pending') {
                matchCategory = true;
            } else {
                matchCategory = (rowCat === currentAdmissionsCategory);
            }

            let matchQuery = true;
            if (q !== '') {
                matchQuery = rowText.includes(q);
            }

            if (matchStatus && matchCategory && matchQuery) {
                row.style.display = '';
                visibleRowCount++;
            } else {
                row.style.display = 'none';
            }
        });

        const emptyRow = document.getElementById('adm-table-empty-row');
        if (emptyRow) {
            emptyRow.style.display = visibleRowCount === 0 ? '' : 'none';
        }

        // 3. Filter Endorsed table rows
        document.querySelectorAll('#ct-approved-table-body tr').forEach(row => {
            const rowText = (row.textContent || '').toLowerCase();
            if (q === '' || rowText.includes(q)) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });

        // Update hint text
        const hint = document.getElementById('adm-category-hint');
        if (hint) {
            if (q !== '') {
                hint.textContent = `Search results for "${q}" • ${totalVisiblePillsAcrossCards} student pill(s) found`;
            } else if (currentAdmissionsCategory === 'all') {
                hint.textContent = 'Showing all pending review categories';
            } else {
                const labelMap = {
                    'credit_transfer': 'Credit Transfer Dossiers',
                    'international': 'International Applicant Dossiers',
                    'exchange': 'Exchange Mobility Dossiers',
                    'direct_entry': 'Direct Entry & Articulation',
                    'other': 'Other Special Admissions'
                };
                hint.textContent = 'Filtered: ' + (labelMap[currentAdmissionsCategory] || currentAdmissionsCategory);
            }
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        switchAdmissionsStatusTab(currentAdmissionsStatus);
        if (currentAdmissionsCategory !== 'all') {
            const activeChip = document.querySelector(`.adm-cat-chip[data-cat="${currentAdmissionsCategory}"]`);
            if (activeChip) filterAdmissionsCategory(currentAdmissionsCategory, activeChip);
        }
        if (currentAdmissionsLiveSearch) {
            handleAdmissionsLiveSearch(currentAdmissionsLiveSearch);
        }
    });
</script>
@endsection
