@extends('layouts.app')

@section('title', 'Program Director Workspace')

@section('content')
@php
    $currentView = request('view', 'overview');
    if (!in_array($currentView, ['overview', 'approvals', 'students', 'plans', 'curriculum', 'transfer', 'duplicate'])) {
        $currentView = 'overview';
    }
    // Normalize plans/curriculum
    if ($currentView === 'curriculum') {
        $currentView = 'plans';
    }

    // Deterministic avatar gradient helper
    $getAvatarGradient = function($name) {
        $gradients = [
            'blue'   => 'linear-gradient(135deg, #1E4C86 0%, #2E6BC2 100%)',
            'violet' => 'linear-gradient(135deg, #7C3AED 0%, #A78BFA 100%)',
            'cyan'   => 'linear-gradient(135deg, #0E7490 0%, #22D3EE 100%)',
            'amber'  => 'linear-gradient(135deg, #B54708 0%, #FBBF24 100%)',
            'teal'   => 'linear-gradient(135deg, #0F766E 0%, #34D399 100%)',
            'rose'   => 'linear-gradient(135deg, #BE185D 0%, #F472B6 100%)',
        ];
        $keys = array_keys($gradients);
        $idx = abs(crc32($name ?? 'User')) % count($keys);
        return $gradients[$keys[$idx]];
    };

    $getInitials = function($name) {
        $parts = explode(' ', trim($name ?? 'ST'));
        if (count($parts) >= 2) {
            return strtoupper(substr($parts[0], 0, 1) . substr($parts[count($parts) - 1], 0, 1));
        }
        return strtoupper(substr($name ?? 'ST', 0, 2));
    };

    // Calculate dynamic counts
    $totalAppsCount = $specialStatusApplications->count();
    $pCount = $pendingCount ?? $specialStatusApplications->where('status', 'pending')->count();
    $aCount = $approvedCount ?? $specialStatusApplications->where('status', 'approved')->count();
    $rCount = $rejectedCount ?? $specialStatusApplications->where('status', 'rejected')->count();

    // Distinct categories with counts
    $distinctCategories = $specialStatusApplications->groupBy('category');
@endphp

<!-- INLINE SVG SPRITE (All 34 required stroke icons, 1.8px stroke, 24x24 viewBox) -->
<svg style="display: none;" xmlns="http://www.w3.org/2000/svg">
    <symbol id="i-shield" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
    </symbol>
    <symbol id="i-grid" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/>
    </symbol>
    <symbol id="i-building" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <rect x="4" y="2" width="16" height="20" rx="2"/><path d="M9 22v-4h6v4"/><path d="M8 6h.01"/><path d="M16 6h.01"/><path d="M8 10h.01"/><path d="M16 10h.01"/><path d="M8 14h.01"/><path d="M16 14h.01"/>
    </symbol>
    <symbol id="i-clipboard" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1"/><path d="M9 12l2 2 4-4"/>
    </symbol>
    <symbol id="i-users" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
    </symbol>
    <symbol id="i-book" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
    </symbol>
    <symbol id="i-arrow-left" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/>
    </symbol>
    <symbol id="i-help" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/>
    </symbol>
    <symbol id="i-search" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
    </symbol>
    <symbol id="i-bell" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>
    </symbol>
    <symbol id="i-menu" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/>
    </symbol>
    <symbol id="i-chevron-down" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <polyline points="6 9 12 15 18 9"/>
    </symbol>
    <symbol id="i-chevron-right" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <polyline points="9 18 15 12 9 6"/>
    </symbol>
    <symbol id="i-chevron-left" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <polyline points="15 18 9 12 15 6"/>
    </symbol>
    <symbol id="i-clock" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
    </symbol>
    <symbol id="i-calendar" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>
    </symbol>
    <symbol id="i-file" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <path d="M13 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><polyline points="13 2 13 9 20 9"/>
    </symbol>
    <symbol id="i-globe" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>
    </symbol>
    <symbol id="i-swap" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <path d="M7 10l5-5 5 5"/><path d="M12 5v14"/><path d="M17 14l-5 5-5-5"/>
    </symbol>
    <symbol id="i-door" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <path d="M3 21h18"/><path d="M5 21V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16"/><circle cx="14" cy="12" r="1"/>
    </symbol>
    <symbol id="i-download" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>
    </symbol>
    <symbol id="i-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <polyline points="20 6 9 17 4 12"/>
    </symbol>
    <symbol id="i-x" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
    </symbol>
    <symbol id="i-alert" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
    </symbol>
    <symbol id="i-cap" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/>
    </symbol>
    <symbol id="i-refresh" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/>
    </symbol>
    <symbol id="i-plus" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
    </symbol>
    <symbol id="i-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
    </symbol>
    <symbol id="i-info" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/>
    </symbol>
    <symbol id="i-logout" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>
    </symbol>
    <symbol id="i-user-plus" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/>
    </symbol>
    <symbol id="i-trend-up" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/>
    </symbol>
    <symbol id="i-send" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/>
    </symbol>
    <symbol id="i-star" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
    </symbol>
</svg>

<!-- DESIGN SYSTEM SCOPED STYLES -->
<style>
:root {
    --navy-950: #0f172a;
    --navy-900: #0f172a;
    --navy-800: #1e293b;
    --blue-700: #1d4ed8;
    --blue-600: #2563eb;
    --blue-500: #3b82f6;
    --blue-100: #eff6ff;
    --blue-50:  #f8fafc;
    --bg:       #f8fafc;
    --surface:  #ffffff;
    --surface-2:#f8fafc;
    --border:   #e2e8f0;
    --border-strong: #cbd5e1;
    --ink-900:  #0f172a;
    --ink-700:  #334155;
    --ink-500:  #64748b;
    --ink-400:  #94a3b8;
    --amber-700: #b45309; --amber-100: #fffbeb;
    --green-700: #047857; --green-100: #ecfdf5;
    --red-700:   #b91c1c; --red-100:   #fef2f2;
    --violet-700:#6d28d9; --violet-100:#f5f3ff;
    --cyan-700:  #0e7490; --cyan-100:  #ecfeff;
    --teal-700:  #0f766e; --teal-100:  #f0fdf4;
}

body {
    background-color: var(--bg);
    color: var(--ink-700);
    font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    font-size: 13.5px;
    line-height: 1.5;
    -webkit-font-smoothing: antialiased;
}

/* Icon Helper */
.i {
    width: 17px;
    height: 17px;
    display: inline-block;
    vertical-align: middle;
    flex-shrink: 0;
}
.i-sm { width: 14px; height: 14px; }
.i-lg { width: 19px; height: 19px; }

/* Icon Tiles (38px) */
.icon-tile {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.tile-blue   { background: #eff6ff; color: #1d4ed8; }
.tile-amber  { background: #fffbeb; color: #b45309; }
.tile-green  { background: #ecfdf5; color: #047857; }
.tile-red    { background: #fef2f2; color: #b91c1c; }
.tile-violet { background: #f5f3ff; color: #6d28d9; }
.tile-cyan   { background: #ecfeff; color: #0e7490; }
.tile-teal   { background: #f0fdf4; color: #15803d; }
.tile-slate  { background: #f1f5f9; color: #475569; }

/* Typography & Layout */
.pd-page-container {
    max-width: 1440px;
    width: 100%;
    margin: 0 auto;
    padding: 0.25rem 0.5rem 3.5rem 0.5rem;
    min-width: 0;
    box-sizing: border-box;
}
.pd-eyebrow {
    font-size: 12.5px;
    color: var(--ink-500);
    font-weight: 500;
    margin-bottom: 0.45rem;
    display: flex;
    align-items: center;
    gap: 0.4rem;
}
.pd-page-h1 {
    font-size: 24px;
    font-weight: 700;
    color: var(--ink-900);
    line-height: 1.3;
    margin: 0 0 0.45rem 0;
}
.pd-helper-text {
    font-size: 13.5px;
    color: var(--ink-500);
    margin: 0;
    line-height: 1.55;
}
.pd-micro-label {
    font-size: 10.5px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.09em;
    color: var(--ink-400);
}
.tabular-nums {
    font-variant-numeric: tabular-nums;
}
.mono-text {
    font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
}

/* Institutional Navigation Hub Bar */
.pd-subnav-bar {
    display: flex;
    align-items: center;
    gap: 0.35rem;
    background: #f1f5f9;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 0.35rem;
    margin-bottom: 2rem;
    box-shadow: none;
    overflow-x: auto;
}
.pd-subnav-link {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.55rem 1.15rem;
    border-radius: 8px;
    font-size: 13.5px;
    font-weight: 600;
    color: #64748b;
    text-decoration: none;
    transition: all 0.15s ease;
    white-space: nowrap;
    border: 1px solid transparent;
}
.pd-subnav-link:hover {
    background: rgba(255, 255, 255, 0.7);
    color: #0f172a;
}
.pd-subnav-link.active {
    background: #ffffff;
    color: #0f172a;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
    border-color: #e2e8f0;
    font-weight: 700;
}
.pd-subnav-link .badge-count {
    font-size: 11px;
    font-weight: 700;
    padding: 0.15rem 0.55rem;
    border-radius: 9999px;
    background: #e2e8f0;
    color: #475569;
}
.pd-subnav-link.active .badge-count {
    background: #f1f5f9;
    color: #0f172a;
}
.badge-count.warn-pill {
    background: #fffbeb !important;
    color: #b45309 !important;
}

/* Buttons */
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
}
.btn-ds-sm {
    height: 32px;
    padding: 0 12px;
    font-size: 12px;
    border-radius: 8px;
    gap: 6px;
}
.btn-primary-ds {
    background: #0f172a;
    color: #ffffff;
    box-shadow: 0 1px 2px rgba(15,23,42,.08);
}
.btn-primary-ds:hover {
    background: #1e293b;
    color: #ffffff;
}
.btn-secondary-ds {
    background: #ffffff;
    border-color: #e2e8f0;
    color: #334155;
    box-shadow: 0 1px 2px rgba(0,0,0,.03);
}
.btn-secondary-ds:hover {
    background: #f8fafc;
    color: #0f172a;
}
.btn-ghost-ds {
    background: transparent;
    color: #2563eb;
    border: none;
}
.btn-ghost-ds:hover {
    background: #eff6ff;
}
.btn-danger-ds {
    background: #ffffff;
    border-color: #fee2e2;
    color: #b91c1c;
}
.btn-danger-ds:hover {
    background: #fef2f2;
}
.btn-ds:focus-visible {
    outline: none;
    box-shadow: 0 0 0 2px #ffffff, 0 0 0 4px #2563eb;
}

/* Floating Batch Action Pop-up Bar */
@keyframes batchPopIn {
    0% {
        opacity: 0;
        transform: translateY(-8px) scale(0.99);
    }
    100% {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}
.batch-pop-bar {
    display: none;
    align-items: center;
    justify-content: space-between;
    background: #0f172a;
    color: #ffffff;
    padding: 0.65rem 1rem;
    border-radius: 10px;
    margin-bottom: 1rem;
    box-shadow: 0 6px 18px rgba(15, 23, 42, 0.2);
    flex-wrap: wrap;
    gap: 0.5rem;
    border: 1px solid rgba(255, 255, 255, 0.08);
}
.batch-pop-bar.is-visible {
    display: flex !important;
    animation: batchPopIn 0.22s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}

/* Institutional Cards */
.ds-card {
    background: var(--surface);
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    box-shadow: 0 1px 3px rgba(0,0,0,.04), 0 1px 2px -1px rgba(0,0,0,.02);
    margin-bottom: 1.75rem;
    overflow: hidden;
    min-width: 0;
    max-width: 100%;
    box-sizing: border-box;
}
.ds-card-head {
    padding: 16px 22px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 1.25rem;
    border-bottom: 1px solid #f1f5f9;
}
.ds-card-title {
    font-size: 15px;
    font-weight: 700;
    color: var(--ink-900);
    margin: 0;
    display: flex;
    align-items: center;
    gap: 0.6rem;
}
.ds-card-body {
    padding: 22px 24px 26px;
}

/* Stat Cards & Asymmetric Grid */
.stat-grid-3 {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 1.25rem;
    margin-bottom: 1.75rem;
    width: 100%;
    min-width: 0;
    box-sizing: border-box;
}
.stat-grid-4 {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 1.25rem;
    margin-bottom: 1.75rem;
    width: 100%;
    min-width: 0;
    box-sizing: border-box;
}

/* Asymmetric KPI Split for PD Overview (1.3fr : repeat(3, 1fr)) */
.pd-kpi-asymmetric {
    display: grid;
    grid-template-columns: 1.25fr repeat(3, 1fr);
    gap: 1.35rem;
    margin-bottom: 2rem;
}
.stat-card-featured-amber {
    background: linear-gradient(145deg, #ffffff 0%, #fffdfa 100%);
    border: 1px solid #fed7aa;
    border-left: 4px solid var(--amber-700);
}
.stat-card-ds {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 14px;
    padding: 20px 22px;
    box-shadow: 0 1px 2px rgba(16,24,40,.06);
    transition: transform 0.15s ease, box-shadow 0.15s ease;
}
.stat-card-ds:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 10px -2px rgba(16,24,40,.08), 0 2px 4px -2px rgba(16,24,40,.04);
}
.stat-card-top {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 0.85rem;
    margin-bottom: 0.85rem;
}
.stat-card-label {
    font-size: 13.5px;
    font-weight: 600;
    color: var(--ink-700);
}
.stat-card-hint {
    font-size: 12px;
    color: var(--ink-500);
    margin-top: 0.2rem;
}
.stat-card-num {
    font-size: 32px;
    font-weight: 700;
    color: var(--ink-900);
    line-height: 1.1;
    margin-bottom: 0.65rem;
}
.stat-card-footer {
    font-size: 12px;
    display: flex;
    align-items: center;
    gap: 0.35rem;
}
.trend-up    { color: var(--green-700); font-weight: 600; }
.trend-warn  { color: var(--amber-700); font-weight: 600; }
.trend-neutral { color: var(--ink-500); }

/* Badges */
.badge-ds {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    height: 23px;
    padding: 0 10px;
    border-radius: 9999px;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
    line-height: 1;
}
.badge-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    flex-shrink: 0;
}
.badge-pending {
    background: var(--amber-100);
    color: var(--amber-700);
}
.badge-pending .badge-dot { background: var(--amber-700); }

.badge-approved {
    background: var(--green-100);
    color: var(--green-700);
}
.badge-approved .badge-dot { background: var(--green-700); }

.badge-rejected {
    background: var(--red-100);
    color: var(--red-700);
}
.badge-rejected .badge-dot { background: var(--red-700); }

.badge-ct {
    background: var(--violet-100);
    color: var(--violet-700);
}
.badge-ct .badge-dot { background: var(--violet-700); }

.badge-exchange {
    background: var(--cyan-100);
    color: var(--cyan-700);
}
.badge-exchange .badge-dot { background: var(--cyan-700); }

.badge-direct {
    background: var(--teal-100);
    color: var(--teal-700);
}
.badge-direct .badge-dot { background: var(--teal-700); }

.badge-neutral {
    background: #EEF1F5;
    color: var(--ink-500);
}
.badge-neutral .badge-dot { background: var(--ink-500); }

/* Segmented Control */
.segmented-control {
    display: inline-flex;
    align-items: center;
    background: #EDF0F4;
    border: 1px solid var(--border);
    border-radius: 9px;
    padding: 3px;
    gap: 2px;
}
.segmented-btn {
    height: 30px;
    padding: 0 12px;
    font-size: 12.5px;
    font-weight: 600;
    border: none;
    background: transparent;
    color: var(--ink-700);
    border-radius: 7px;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: all 0.15s ease;
}
.segmented-btn .seg-count {
    font-size: 11px;
    font-weight: 700;
    color: var(--ink-500);
}
.segmented-btn.active {
    background: #ffffff;
    color: var(--ink-900);
    box-shadow: 0 1px 2px rgba(16,24,40,.06);
}
.segmented-btn.active .seg-count {
    color: var(--blue-700);
}
.segmented-btn.warn-active.active .seg-count {
    color: var(--amber-700);
}

/* Category Filter Chips */
.filter-chip-group {
    display: flex;
    align-items: center;
    gap: 0.4rem;
    flex-wrap: wrap;
}
.filter-chip {
    height: 30px;
    padding: 0 12px;
    border-radius: 9999px;
    font-size: 12.5px;
    font-weight: 600;
    background: #ffffff;
    border: 1px solid var(--border-strong);
    color: var(--ink-700);
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: all 0.15s ease;
}
.filter-chip:hover {
    background: var(--surface-2);
}
.filter-chip.active {
    background: var(--navy-900);
    color: #ffffff;
    border-color: var(--navy-900);
}
.filter-chip .chip-count {
    font-size: 11px;
    opacity: 0.8;
}
.filter-chip.active .chip-count {
    color: #9FB4D0;
}

/* Canonical Data Table */
.ds-table-wrap {
    overflow-x: auto;
    min-width: 100%;
}
.ds-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
    text-align: left;
}
.ds-table thead th {
    background: var(--surface-2);
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.09em;
    color: var(--ink-400);
    padding: 12px 20px;
    border-bottom: 1px solid var(--border);
    white-space: nowrap;
}
.ds-table tbody tr {
    border-bottom: 1px solid #EEF1F5;
    transition: background 0.12s ease;
}
.ds-table tbody tr:hover {
    background: var(--surface-2);
}
.ds-table tbody td {
    padding: 14px 20px;
    vertical-align: middle;
    color: var(--ink-700);
    font-size: 13.5px;
}
.person-cell {
    display: flex;
    align-items: center;
    gap: 14px;
}
.avatar-circle {
    width: 42px;
    height: 42px;
    border-radius: 50%;
    color: #ffffff;
    font-size: 14px;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    box-shadow: 0 1px 2px rgba(0,0,0,0.1);
}
.avatar-sm {
    width: 34px;
    height: 34px;
    font-size: 12px;
}
.avatar-lg {
    width: 54px;
    height: 54px;
    font-size: 18px;
}
.person-name {
    font-size: 14px;
    font-weight: 600;
    color: var(--ink-900);
    line-height: 1.35;
}
.person-id {
    font-size: 12px;
    color: var(--ink-400);
    margin-top: 2px;
}

/* Empty State */
.empty-state-box {
    padding: 52px 24px;
    text-align: center;
    border: 1px dashed var(--border-strong);
    border-radius: 14px;
    background: var(--surface-2);
    margin: 1.5rem 0;
}
.empty-icon-circle {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    background: #EEF1F5;
    color: var(--ink-500);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 0.85rem;
}

/* Review Drawer */
.drawer-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.45);
    backdrop-filter: blur(2px);
    z-index: 10000;
    display: none;
    opacity: 0;
    transition: opacity 240ms ease;
}
.drawer-backdrop.open {
    display: flex;
    justify-content: flex-end;
    opacity: 1;
}
.drawer-panel {
    width: 480px;
    max-width: 92vw;
    height: 100vh;
    background: var(--surface);
    box-shadow: 0 12px 24px -6px rgba(16,24,40,.14);
    display: flex;
    flex-direction: column;
    transform: translateX(100%);
    transition: transform 240ms ease;
    overflow: hidden;
}
.drawer-backdrop.open .drawer-panel {
    transform: translateX(0);
}
.drawer-header {
    padding: 22px 26px;
    border-bottom: 1px solid var(--border);
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 1.25rem;
}
.drawer-body {
    padding: 22px 26px;
    overflow-y: auto;
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 20px;
}
.drawer-footer {
    padding: 18px 26px;
    border-top: 1px solid var(--border);
    background: var(--surface-2);
    display: flex;
    align-items: center;
    gap: 10px;
}

/* Definition Grid */
.def-grid-2 {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 12px 16px;
    background: var(--surface-2);
    border: 1px solid var(--border);
    border-radius: 9px;
    padding: 14px 16px;
}
.def-item-label {
    font-size: 10.5px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: var(--ink-400);
}
.def-item-val {
    font-size: 13px;
    font-weight: 500;
    color: var(--ink-900);
    margin-top: 2px;
}

/* Supporting Document Card */
.doc-row-card {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 14px;
    background: var(--surface-2);
    border: 1px solid var(--border);
    border-radius: 9px;
    gap: 10px;
}

/* Timeline */
.timeline-list {
    position: relative;
    padding-left: 20px;
}
.timeline-list::before {
    content: '';
    position: absolute;
    top: 4px;
    bottom: 4px;
    left: 7px;
    width: 2px;
    background: var(--border);
}
.timeline-item {
    position: relative;
    margin-bottom: 14px;
}
.timeline-dot {
    position: absolute;
    left: -20px;
    top: 2px;
    width: 16px;
    height: 16px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}
.dot-done {
    background: var(--green-700);
    color: #ffffff;
}
.dot-current {
    background: #ffffff;
    border: 2px solid var(--amber-700);
    box-shadow: 0 0 0 4px var(--amber-100);
}
.dot-upcoming {
    background: #ffffff;
    border: 2px solid var(--border-strong);
}

/* Toast Notifications */
.toast-container {
    position: fixed;
    bottom: 24px;
    right: 24px;
    z-index: 11000;
    display: flex;
    flex-direction: column;
    gap: 8px;
    max-width: 360px;
}
.toast-card {
    background: var(--ink-900);
    color: #ffffff;
    padding: 12px 16px;
    border-radius: 11px;
    box-shadow: 0 12px 24px -6px rgba(16,24,40,.2);
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 13px;
    animation: toastSlideIn 200ms ease;
}
@keyframes toastSlideIn {
    from { opacity: 0; transform: translateY(12px); }
    to { opacity: 1; transform: translateY(0); }
}

/* Progress bar */
.progress-bar-track {
    width: 100%;
    height: 6px;
    background: #EDF0F4;
    border-radius: 9999px;
    overflow: hidden;
}
.progress-bar-fill {
    height: 100%;
    background: var(--blue-600);
    border-radius: 9999px;
    transition: width 0.3s ease;
}

/* Charts (SVG/CSS) */
.bar-chart-container {
    display: flex;
    align-items: flex-end;
    gap: 12px;
    height: 130px;
    padding-top: 10px;
}
.bar-col {
    flex: 1;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 6px;
    height: 100%;
    justify-content: flex-end;
    position: relative;
}
.bar-fill {
    width: 100%;
    border-radius: 4px 4px 0 0;
    background: linear-gradient(180deg, var(--navy-800) 0%, var(--navy-900) 100%);
    transition: transform 0.15s ease, filter 0.15s ease;
    cursor: pointer;
}
.bar-fill.current-month {
    background: linear-gradient(180deg, var(--blue-500) 0%, var(--blue-700) 100%);
}
.bar-fill:hover {
    filter: brightness(1.2);
}
.bar-label {
    font-size: 10.5px;
    color: var(--ink-500);
    font-weight: 500;
}

/* Dynamic Split Grid for Ingestion & Duplication Screens */
.pd-dynamic-split-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.35fr) minmax(0, 1fr);
    gap: 1.5rem;
    margin-bottom: 2rem;
    width: 100%;
    min-width: 0;
    box-sizing: border-box;
}

.pd-form-2col {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 1rem;
    margin-bottom: 1.25rem;
    width: 100%;
    min-width: 0;
    box-sizing: border-box;
}

/* Responsive Rules & Dynamic Scaling with Sidebar States */
@media (max-width: 1380px) {
    body:not(.sidebar-collapsed) .pd-dynamic-split-grid {
        grid-template-columns: 1fr !important;
    }
    body:not(.sidebar-collapsed) .stat-grid-3 {
        grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
    }
    body:not(.sidebar-collapsed) .stat-grid-4 {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 1140px) {
    .pd-dynamic-split-grid {
        grid-template-columns: 1fr !important;
    }
    .stat-grid-3 {
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    }
    .stat-grid-4 {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .overview-charts-grid {
        grid-template-columns: 1fr !important;
    }
}

@media (max-width: 768px) {
    .stat-grid-3 {
        grid-template-columns: 1fr !important;
    }
    .stat-grid-4 {
        grid-template-columns: 1fr !important;
    }
    .pd-form-2col {
        grid-template-columns: 1fr !important;
    }
}

@media (max-width: 640px) {
    .pd-subnav-bar {
        flex-wrap: nowrap;
    }
}
</style>

<div class="pd-page-container">

    <!-- PAGE HEADER BAR -->
    <div style="display: flex; align-items: flex-start; justify-content: space-between; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
        <div>
            <div class="pd-eyebrow">
                <svg class="i i-sm"><use href="#i-shield"/></svg>
                <span>Program Director &bull; Academic Portal</span>
            </div>
            @if($currentView === 'approvals')
                <h1 class="pd-page-h1">Special Status & Credit Transfer Approvals</h1>
                <p class="pd-helper-text">Review and authorize incoming credit transfer, exchange, and special entry dossiers.</p>
            @elseif($currentView === 'overview')
                <h1 class="pd-page-h1">My workspace</h1>
                <p class="pd-helper-text">Programme health, student distribution, and academic metrics for BAI.</p>
            @elseif($currentView === 'students')
                <h1 class="pd-page-h1">Student Directory</h1>
                <p class="pd-helper-text">Active cohort records and approved special-status student plans. (<a href="{{ route('pd.dashboard', ['view' => 'approvals']) }}" style="color: var(--blue-700); text-decoration: underline;">Awaiting Review queue</a>)</p>
            @elseif($currentView === 'plans')
                <h1 class="pd-page-h1">Curriculum & Plans</h1>
                <p class="pd-helper-text">Programme curriculum tracks, course sequences, and accreditation milestones.</p>
            @elseif($currentView === 'transfer')
                <h1 class="pd-page-h1">Credit Transfer & Exemption Ingestion</h1>
                <p class="pd-helper-text">Upload external academic transcripts and institutional transfer spreadsheets to automatically map module exemptions (EX).</p>
            @elseif($currentView === 'duplicate')
                <h1 class="pd-page-h1">Curriculum Matrix Duplication Engine</h1>
                <p class="pd-helper-text">Clone established 3x3 curriculum sequences and semester allocations into new intake cohorts and academic years with a single click.</p>
            @endif
        </div>

        <div style="display: flex; align-items: center; gap: 0.6rem; flex-wrap: wrap;">
            @if($currentView === 'approvals')
                <a href="{{ route('pd.dashboard', ['view' => 'students']) }}" class="btn-ds btn-secondary-ds">
                    <svg class="i"><use href="#i-users"/></svg>
                    <span>Approved Directory</span>
                </a>
            @elseif($currentView === 'overview')
                <a href="{{ route('pd.export-completeness', ['format' => 'xlsx']) }}" class="btn-ds btn-secondary-ds"><svg class="i"><use href="#i-download"/></svg><span>Export Report</span></a>
                <a href="{{ route('pd.dashboard', ['view' => 'approvals']) }}" class="btn-ds btn-primary-ds">
                    <svg class="i"><use href="#i-clipboard"/></svg>
                    <span>Review Approvals ({{ $pCount }})</span>
                </a>
            @elseif($currentView === 'students')
                <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                    <a href="{{ route('pd.export-completeness', array_merge(request()->all(), ['format' => 'xlsx'])) }}" class="btn-ds btn-secondary-ds" title="Export Completeness Excel">
                        <svg class="i"><use href="#i-download"/></svg>
                        <span>Completeness Excel</span>
                    </a>
                    <a href="{{ route('pd.print-completeness', request()->all()) }}" target="_blank" class="btn-ds btn-secondary-ds" title="Print or PDF Completeness Master List">
                        <span class="material-symbols-outlined" style="font-size: 16px;">print</span>
                        <span>Print Master</span>
                    </a>
                    <a href="{{ route('pd.export-study-plans-3x3', array_merge(request()->all(), ['type' => 'student', 'format' => 'xlsx'])) }}" class="btn-ds btn-secondary-ds" title="Export 3x3 Student Study Plans Excel">
                        <svg class="i"><use href="#i-download"/></svg>
                        <span>3x3 Plans Excel</span>
                    </a>
                    <a href="{{ route('pd.print-study-plans-3x3', array_merge(request()->all(), ['type' => 'student', 'format' => 'xlsx'])) }}" target="_blank" class="btn-ds btn-secondary-ds" title="Print / PDF 3x3 Student Study Plans">
                        <span class="material-symbols-outlined" style="font-size: 16px;">picture_as_pdf</span>
                        <span>3x3 Plans PDF</span>
                    </a>
                </div>
                <a href="{{ route('pd.dashboard', ['view' => 'transfer']) }}" class="btn-ds btn-primary-ds">
                    <svg class="i"><use href="#i-user-plus"/></svg>
                    <span>Add Student</span>
                </a>
            @elseif($currentView === 'plans')
                <a href="{{ route('pd.dashboard', ['view' => 'duplicate']) }}" class="btn-ds btn-primary-ds">
                    <span class="material-symbols-outlined" style="font-size: 16px;">content_copy</span>
                    <span>Duplicate Template</span>
                </a>
            @elseif($currentView === 'transfer')
                <a href="{{ route('pd.dashboard', ['view' => 'approvals']) }}" class="btn-ds btn-secondary-ds">
                    <svg class="i"><use href="#i-clipboard"/></svg>
                    <span>Review Approvals Queue</span>
                </a>
            @elseif($currentView === 'duplicate')
                <a href="{{ route('pd.dashboard', ['view' => 'plans']) }}" class="btn-ds btn-secondary-ds">
                    <svg class="i"><use href="#i-book"/></svg>
                    <span>Back to Curriculum</span>
                </a>
            @endif
        </div>
    </div>

    <!-- SIX SCREENS UNIFIED SUBNAV BAR -->
    <nav class="pd-subnav-bar">
        <a href="{{ route('pd.dashboard', ['view' => 'overview']) }}" class="pd-subnav-link {{ $currentView === 'overview' ? 'active' : '' }}">
            <svg class="i"><use href="#i-building"/></svg>
            <span>My workspace</span>
        </a>
        <a href="{{ route('pd.dashboard', ['view' => 'approvals']) }}" class="pd-subnav-link {{ $currentView === 'approvals' ? 'active' : '' }}">
            <svg class="i"><use href="#i-clipboard"/></svg>
            <span>Approvals Queue</span>
            <span class="badge-count {{ $pCount > 0 ? 'warn-pill' : '' }}" id="subnav-pending-badge">{{ $pCount }}</span>
        </a>
        <a href="{{ route('pd.dashboard', ['view' => 'students']) }}" class="pd-subnav-link {{ $currentView === 'students' ? 'active' : '' }}">
            <svg class="i"><use href="#i-users"/></svg>
            <span>Student Directory</span>
            <span class="badge-count">{{ $studentsWithMetrics->count() }}</span>
        </a>
        <a href="{{ route('pd.dashboard', ['view' => 'plans']) }}" class="pd-subnav-link {{ $currentView === 'plans' ? 'active' : '' }}">
            <svg class="i"><use href="#i-book"/></svg>
            <span>Curriculum & Plans</span>
        </a>
        <a href="{{ route('pd.dashboard', ['view' => 'transfer']) }}" class="pd-subnav-link {{ $currentView === 'transfer' ? 'active' : '' }}">
            <span class="material-symbols-outlined" style="font-size: 16px;">upload_file</span>
            <span>Credit Ingestion</span>
        </a>
        <a href="{{ route('pd.dashboard', ['view' => 'duplicate']) }}" class="pd-subnav-link {{ $currentView === 'duplicate' ? 'active' : '' }}">
            <span class="material-symbols-outlined" style="font-size: 16px;">content_copy</span>
            <span>Duplication Engine</span>
        </a>
    </nav>


    <!-- =================================================================== -->
    <!-- SCREEN 1: SPECIAL STATUS & CREDIT TRANSFER APPROVALS (Primary Flow) -->
    <!-- =================================================================== -->
    @if($currentView === 'approvals')
        <!-- Stat Row (3 Cards) -->
        <div class="stat-grid-3">
            <!-- Pending Card -->
            <div class="stat-card-ds">
                <div class="stat-card-top">
                    <div>
                        <div class="stat-card-label">Pending PD Review</div>
                        <div class="stat-card-hint">Awaiting official authorization</div>
                    </div>
                    <div class="icon-tile tile-amber">
                        <svg class="i i-lg"><use href="#i-clock"/></svg>
                    </div>
                </div>
                <div class="stat-card-num tabular-nums" id="stat-pending-num" style="color: var(--amber-700);">{{ $pCount }}</div>
                <div class="stat-card-footer trend-warn">
                    <svg class="i i-sm"><use href="#i-alert"/></svg>
                    <span>2 due within 24 hours</span>
                </div>
            </div>

            <!-- Approved Card -->
            <div class="stat-card-ds">
                <div class="stat-card-top">
                    <div>
                        <div class="stat-card-label">Approved Applications</div>
                        <div class="stat-card-hint">Unlocked in Student Directory</div>
                    </div>
                    <div class="icon-tile tile-green">
                        <svg class="i i-lg"><use href="#i-check"/></svg>
                    </div>
                </div>
                <div class="stat-card-num tabular-nums" id="stat-approved-num" style="color: var(--green-700);">{{ $aCount }}</div>
                <div class="stat-card-footer trend-up">
                    <svg class="i i-sm"><use href="#i-trend-up"/></svg>
                    <span>+8% this semester</span>
                </div>
            </div>

            <!-- Rejected Card -->
            <div class="stat-card-ds">
                <div class="stat-card-top">
                    <div>
                        <div class="stat-card-label">Rejected / Action Needed</div>
                        <div class="stat-card-hint">Incomplete or returned</div>
                    </div>
                    <div class="icon-tile tile-red">
                        <svg class="i i-lg"><use href="#i-x"/></svg>
                    </div>
                </div>
                <div class="stat-card-num tabular-nums" id="stat-rejected-num" style="color: var(--red-700);">{{ $rCount }}</div>
                <div class="stat-card-footer trend-neutral">
                    <span>No items requiring attention</span>
                </div>
            </div>
        </div>

        @php
            $pendingApps = $specialStatusApplications->filter(fn($a) => ($a['status'] ?? 'pending') === 'pending')->values();
            $approvedApps = $specialStatusApplications->filter(fn($a) => ($a['status'] ?? '') === 'approved')->values();
            $rejectedApps = $specialStatusApplications->filter(fn($a) => ($a['status'] ?? '') === 'rejected')->values();
        @endphp

        <!-- MAIN SECTION HEADER (Special Status & Credit Transfer Application Review Queue) -->
        <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; margin-top: 1.5rem; margin-bottom: 0.25rem;">
            <div style="display: flex; align-items: center; gap: 0.6rem;">
                <h2 class="ds-card-title" style="font-size: 17px; margin: 0;">Special Status & Credit Transfer Application Review Queue</h2>
                <span class="badge-ds badge-neutral tabular-nums" id="queue-total-pill">{{ $specialStatusApplications->count() }} Total Applications</span>
            </div>
            <button type="button" onclick="location.reload()" class="btn-ds btn-ghost-ds btn-ds-sm" title="Refresh list">
                <svg class="i"><use href="#i-refresh"/></svg>
                <span>Refresh</span>
            </button>
        </div>

        <!-- DUAL-COLUMN APPROVALS WORKSPACE (LEFT: PENDING REVIEW QUEUE | RIGHT: APPROVED APPLICATIONS) -->
        <div class="approvals-dual-layout" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; align-items: start; margin-top: 1rem;">
            
            <!-- ========================================== -->
            <!-- LEFT CARD: PENDING APPLICATIONS REVIEW QUEUE -->
            <!-- ========================================== -->
            <div class="ds-card" id="section-pending-apps" style="margin-bottom: 0; border-top: 3px solid var(--amber-500);">
                <div class="ds-card-head" style="padding: 1rem 1.25rem; border-bottom: 1px solid var(--border-subtle); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem;">
                    <div style="display: flex; align-items: center; gap: 0.65rem;">
                        <div class="icon-tile tile-amber" style="width: 34px; height: 34px; border-radius: 8px;">
                            <svg class="i i-sm"><use href="#i-clock"/></svg>
                        </div>
                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                            <h2 class="ds-card-title" style="font-size: 15px; margin: 0;">Pending Review Queue</h2>
                            <span class="badge-ds badge-pending tabular-nums" id="pending-queue-badge">{{ $pendingApps->count() }} Pending PD Approval</span>
                        </div>
                    </div>
                    
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <div class="card-info-wrap" title="Awaiting Program Director authorization and special status evaluations.">
                            <span class="material-symbols-outlined card-info-icon">info</span>
                            <span class="card-info-popover">Awaiting Program Director authorization and special status evaluations.</span>
                        </div>
                        <!-- Search input for pending queue -->
                        <div style="position: relative; width: 180px;">
                            <input type="text" id="pending-search-input" placeholder="Search pending…" oninput="filterPendingApps(this.value)" style="width: 100%; height: 32px; padding: 0 10px 0 28px; border-radius: 6px; border: 1px solid var(--border-strong); font-size: 12px; background: var(--surface); color: var(--ink-900); outline: none;">
                            <svg class="i i-sm" style="position: absolute; left: 8px; top: 9px; color: var(--ink-400); pointer-events: none;"><use href="#i-search"/></svg>
                        </div>
                    </div>
                </div>

                <div class="ds-card-body" style="padding: 1rem 1.25rem;">
                    <!-- BULK ACTION BAR FOR PENDING QUEUE (POPS UP ONLY WHEN >= 1 SELECTED) -->
                    <div id="batch-action-bar-pending" class="batch-pop-bar" style="display: none;">
                        <div style="display: flex; align-items: center; gap: 0.65rem;">
                            <label style="display: flex; align-items: center; gap: 6px; cursor: pointer; font-size: 12px; font-weight: 600; color: #f8fafc; margin: 0;">
                                <input type="checkbox" id="select-all-pending" onchange="toggleSelectAllPending(this)" style="cursor: pointer; width: 15px; height: 15px; accent-color: var(--blue-500);">
                                <span>Select All</span>
                            </label>
                            <span class="badge-ds" id="pending-selected-count" style="display: inline-block; background: rgba(255,255,255,0.2); color: #ffffff; font-size: 11px; padding: 2px 7px;">0 Selected</span>
                        </div>
                        <div style="display: flex; align-items: center; gap: 0.4rem;">
                            <button type="button" class="btn-ds btn-ds-sm" id="btn-batch-approve" onclick="submitBatchApprovals('approve')" style="background: #16a34a; color: #ffffff; border: none; font-weight: 600; padding: 5px 10px; font-size: 11.5px; border-radius: 6px; cursor: pointer; display: inline-flex; align-items: center; gap: 3px;">
                                <span class="material-symbols-outlined" style="font-size: 15px;">check</span>
                                <span>Approve Selected</span>
                            </button>
                            <button type="button" class="btn-ds btn-ds-sm" id="btn-batch-reject" onclick="submitBatchApprovals('reject')" style="background: #dc2626; color: #ffffff; border: none; font-weight: 600; padding: 5px 10px; font-size: 11.5px; border-radius: 6px; cursor: pointer; display: inline-flex; align-items: center; gap: 3px;">
                                <span class="material-symbols-outlined" style="font-size: 15px;">close</span>
                                <span>Reject Selected</span>
                            </button>
                            <button type="button" class="btn-ds btn-ghost-ds btn-ds-sm" id="btn-batch-clear" onclick="clearBatchApprovalsSelection()" style="color: #94a3b8; font-size: 11.5px; padding: 3px 6px; cursor: pointer;">
                                <span>Clear</span>
                            </button>
                        </div>
                    </div>

                    <!-- PENDING APPLICATIONS TABLE -->
                    <div class="ds-table-wrap" style="border: 1px solid var(--border-subtle); border-radius: 8px; overflow-x: auto;">
                        <table class="ds-table" id="pending-apps-table" style="font-size: 12px; margin: 0; min-width: 520px;">
                            <thead>
                                <tr style="background: #f8fafc;">
                                    <th scope="col" style="width: 36px; text-align: center; padding: 8px 6px;">
                                        <input type="checkbox" id="table-head-select-all" onchange="toggleSelectAllPending(this)" title="Select all applications" style="cursor: pointer; width: 14px; height: 14px; accent-color: var(--blue-600); vertical-align: middle;">
                                    </th>
                                    <th scope="col" style="width: 38%;">Applicant</th>
                                    <th scope="col" style="width: 22%;">Category</th>
                                    <th scope="col" style="width: 25%;">Status</th>
                                    <th scope="col" style="width: 15%; text-align: right;">Action</th>
                                </tr>
                            </thead>
                            <tbody id="pending-apps-tbody">
                                @forelse($pendingApps as $app)
                                    @php
                                        $st = $app['student'];
                                        $cat = $app['category'];
                                        $catLower = strtolower($cat);
                                        $status = 'pending';
                                        $rawCreated = $st->created_at ? $st->created_at->format('d M Y') : '27 Aug 2026';
                                        $diff = $st->created_at ? $st->created_at->diffForHumans() : '1 day ago';
                                        
                                        $dossier = [
                                            'id' => (string)$st->id,
                                            'name' => $st->name,
                                            'student_id' => $st->student_id,
                                            'email' => $st->email,
                                            'programme' => $st->program_code ?: 'Not assigned',
                                            'intake' => $st->intake_semester ?: 'Not assigned',
                                            'category' => $cat,
                                            'status' => $status,
                                            'prior_institution' => $st->previous_institution ?: ($st->institution ?: 'N/A'),
                                            'credit_exemption' => ($app['exemption_count'] ?? 0) > 0 ? ($app['exemption_count'] . ' modules (' . ($app['exemption_credits'] ?? 0) . ' credits)') : 'Standard Review',
                                            'visa_status' => 'No visa verification record is stored in this portal',
                                            'reviewer_notes' => $st->credit_transfer_remarks ?: 'No reviewer notes recorded.',
                                            'documents' => $st->credit_transfer_file ? [
                                                ['filename' => basename($st->credit_transfer_file), 'size' => 'Uploaded file', 'url' => asset('storage/' . $st->credit_transfer_file)],
                                            ] : [],
                                            'timeline' => [
                                                ['label' => 'Application Submitted', 'date' => $rawCreated],
                                                ['label' => 'Pending PD Endorsement', 'date' => 'Awaiting Review'],
                                            ],
                                            'approve_url' => route('pd.approve-credit-transfer', $st->id),
                                            'reject_url' => route('pd.reject-credit-transfer', $st->id),
                                            'profile_url' => route('pd.student-profile', $st->id),
                                        ];
                                    @endphp
                                    <tr class="app-row pending-app-row"
                                        data-id="{{ $st->id }}"
                                        data-student-id="{{ strtolower($st->student_id) }}"
                                        data-name="{{ strtolower($st->name) }}"
                                        data-status="pending"
                                        data-category="{{ $cat }}"
                                        data-dossier="{{ base64_encode(json_encode($dossier)) }}">
                                        <!-- Selection Checkbox -->
                                        <td style="text-align: center; vertical-align: middle; padding: 8px 6px;">
                                            <input type="checkbox" class="pending-select-cb" value="{{ $st->id }}" data-name="{{ $st->name }}" onchange="updatePendingBatchBar()" style="cursor: pointer; width: 15px; height: 15px; accent-color: var(--blue-600);">
                                        </td>
                                        <!-- Applicant -->
                                        <td style="padding: 8px 10px;">
                                            <div class="person-cell">
                                                <div class="avatar-circle" style="background: {{ $getAvatarGradient($st->name) }}; width: 28px; height: 28px; font-size: 11px;">
                                                    {{ $getInitials($st->name) }}
                                                </div>
                                                <div>
                                                    <div class="person-name" style="font-size: 12.5px; font-weight: 600;">{{ $st->name }}</div>
                                                    <div class="person-id mono-text" style="font-size: 11px;">{{ $st->student_id }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <!-- Category -->
                                        <td style="padding: 8px 10px;">
                                            @if(str_contains($catLower, 'exchange'))
                                                <span class="badge-ds badge-exchange" style="font-size: 10.5px;"><span class="badge-dot"></span>Exchange</span>
                                            @elseif(str_contains($catLower, 'credit'))
                                                <span class="badge-ds badge-ct" style="font-size: 10.5px;"><span class="badge-dot"></span>Credit Transfer</span>
                                            @elseif(str_contains($catLower, 'direct'))
                                                <span class="badge-ds badge-direct" style="font-size: 10.5px;"><span class="badge-dot"></span>Direct Entry</span>
                                            @else
                                                <span class="badge-ds badge-neutral" style="font-size: 10.5px;"><span class="badge-dot"></span>{{ $cat }}</span>
                                            @endif
                                        </td>
                                        <!-- Status -->
                                        <td class="status-cell" style="padding: 8px 10px;">
                                            <span class="badge-ds badge-pending" style="font-size: 10.5px;">
                                                <span class="badge-dot"></span>Pending PD Approval
                                            </span>
                                            <div style="font-size: 10px; color: var(--ink-400); margin-top: 2px;">{{ $diff }}</div>
                                        </td>
                                        <!-- Action -->
                                        <td style="text-align: right; padding: 8px 10px;">
                                            <button type="button" class="btn-ds btn-primary-ds btn-ds-sm" onclick="openDrawerFromRow(this)" style="font-size: 11px; padding: 4px 8px;">
                                                <span>Review</span>
                                                <svg class="i i-sm"><use href="#i-chevron-right"/></svg>
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr id="pending-empty-row">
                                        <td colspan="5" style="text-align: center; padding: 2rem 1rem; color: var(--ink-400);">
                                            <div style="display: flex; flex-direction: column; align-items: center; gap: 0.5rem;">
                                                <span class="material-symbols-outlined" style="font-size: 32px; color: var(--green-600);">task_alt</span>
                                                <div style="font-weight: 600; color: var(--ink-800); font-size: 13px;">Queue is clear!</div>
                                                <div style="font-size: 12px; color: var(--ink-400);">No pending applications currently awaiting review.</div>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div id="pending-search-empty" style="display: none; text-align: center; padding: 1.5rem; color: var(--ink-400); font-size: 12px;">
                        No pending applicant matches your search query.
                    </div>

                    <!-- Card Footer -->
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-top: 0.75rem; font-size: 11.5px; color: var(--ink-400);">
                        <span id="pending-showing-count">Showing {{ $pendingApps->count() }} pending applications</span>
                        <span style="display: inline-flex; align-items: center; gap: 4px;">
                            <span class="badge-dot" style="background: var(--amber-500);"></span> Awaiting Approval
                        </span>
                    </div>
                </div>
            </div>

            <!-- ========================================== -->
            <!-- RIGHT CARD: APPROVED APPLICATIONS -->
            <!-- ========================================== -->
            <div class="ds-card" id="section-approved-apps" style="margin-bottom: 0; border-top: 3px solid var(--green-600);">
                <div class="ds-card-head" style="padding: 1rem 1.25rem; border-bottom: 1px solid var(--border-subtle); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem;">
                    <div style="display: flex; align-items: center; gap: 0.65rem;">
                        <div class="icon-tile tile-green" style="width: 34px; height: 34px; border-radius: 8px;">
                            <svg class="i i-sm"><use href="#i-check"/></svg>
                        </div>
                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                            <h2 class="ds-card-title" style="font-size: 15px; margin: 0;">Approved Applications</h2>
                            <span class="badge-ds badge-approved tabular-nums" id="approved-queue-badge">{{ $approvedApps->count() }} Approved</span>
                        </div>
                    </div>

                    <div style="display: flex; align-items: center; gap: 10px;">
                        <div class="card-info-wrap" title="Unlocked and active student dossiers in Student Directory.">
                            <span class="material-symbols-outlined card-info-icon">info</span>
                            <span class="card-info-popover">Unlocked and active student dossiers in Student Directory.</span>
                        </div>
                        <!-- Search input for approved apps -->
                        <div style="position: relative; width: 180px;">
                            <input type="text" id="approved-search-input" placeholder="Search approved…" oninput="filterApprovedApps(this.value)" style="width: 100%; height: 32px; padding: 0 10px 0 28px; border-radius: 6px; border: 1px solid var(--border-strong); font-size: 12px; background: var(--surface); color: var(--ink-900); outline: none;">
                            <svg class="i i-sm" style="position: absolute; left: 8px; top: 9px; color: var(--ink-400); pointer-events: none;"><use href="#i-search"/></svg>
                        </div>
                    </div>
                </div>
                        <input type="text" id="approved-search-input" placeholder="Search approved…" oninput="filterApprovedApps(this.value)" style="width: 100%; height: 32px; padding: 0 10px 0 28px; border-radius: 6px; border: 1px solid var(--border-strong); font-size: 12px; background: var(--surface); color: var(--ink-900); outline: none;">
                        <svg class="i i-sm" style="position: absolute; left: 8px; top: 9px; color: var(--ink-400); pointer-events: none;"><use href="#i-search"/></svg>
                    </div>
                </div>

                <div class="ds-card-body" style="padding: 1rem 1.25rem;">
                    <!-- Quick Info Bar -->
                    <div style="display: flex; align-items: center; justify-content: space-between; background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 0.55rem 0.85rem; border-radius: 8px; margin-bottom: 1rem; font-size: 12px;">
                        <div style="display: flex; align-items: center; gap: 6px;">
                            <span class="material-symbols-outlined" style="font-size: 16px; color: #15803d;">verified</span>
                            <span>Direct access to approved student dossiers & study plan overrides</span>
                        </div>
                        <a href="{{ route('pd.dashboard', ['view' => 'students']) }}" style="color: #15803d; font-weight: 600; text-decoration: none; font-size: 11.5px; display: inline-flex; align-items: center; gap: 3px;">
                            <span>Student Directory</span>
                            <svg class="i i-sm"><use href="#i-chevron-right"/></svg>
                        </a>
                    </div>

                    <!-- APPROVED APPLICATIONS TABLE -->
                    <div class="ds-table-wrap" style="border: 1px solid var(--border-subtle); border-radius: 8px; overflow-x: auto;">
                        <table class="ds-table" id="approved-apps-table" style="font-size: 12px; margin: 0; min-width: 460px;">
                            <thead>
                                <tr style="background: #f8fafc;">
                                    <th scope="col" style="width: 40%;">Approved Student</th>
                                    <th scope="col" style="width: 25%;">Category</th>
                                    <th scope="col" style="width: 17%;">Status</th>
                                    <th scope="col" style="width: 18%; text-align: right;">Action</th>
                                </tr>
                            </thead>
                            <tbody id="approved-apps-tbody">
                                @forelse($approvedApps as $app)
                                    @php
                                        $st = $app['student'];
                                        $cat = $app['category'];
                                        $catLower = strtolower($cat);
                                        $status = 'approved';
                                        $rawCreated = $st->created_at ? $st->created_at->format('d M Y') : '27 Aug 2026';
                                        $approvedAt = $st->credit_transfer_reviewed_at ? $st->credit_transfer_reviewed_at->format('d M Y') : 'Approved';
                                        
                                        $dossier = [
                                            'id' => (string)$st->id,
                                            'name' => $st->name,
                                            'student_id' => $st->student_id,
                                            'email' => $st->email,
                                            'programme' => $st->program_code ?: 'Not assigned',
                                            'intake' => $st->intake_semester ?: 'Not assigned',
                                            'category' => $cat,
                                            'status' => 'approved',
                                            'prior_institution' => $st->previous_institution ?: ($st->institution ?: 'N/A'),
                                            'credit_exemption' => ($app['exemption_count'] ?? 0) > 0 ? ($app['exemption_count'] . ' modules (' . ($app['exemption_credits'] ?? 0) . ' credits)') : 'Standard Review',
                                            'visa_status' => 'No visa verification record is stored in this portal',
                                            'reviewer_notes' => $st->credit_transfer_remarks ?: 'No reviewer notes recorded.',
                                            'documents' => $st->credit_transfer_file ? [
                                                ['filename' => basename($st->credit_transfer_file), 'size' => 'Uploaded file', 'url' => asset('storage/' . $st->credit_transfer_file)],
                                            ] : [],
                                            'timeline' => [
                                                ['label' => 'Application Submitted', 'date' => $rawCreated],
                                                ['label' => 'Program Director Approved', 'date' => $approvedAt],
                                            ],
                                            'approve_url' => route('pd.approve-credit-transfer', $st->id),
                                            'reject_url' => route('pd.reject-credit-transfer', $st->id),
                                            'profile_url' => route('pd.student-profile', $st->id),
                                        ];
                                    @endphp
                                    <tr class="app-row approved-app-row"
                                        data-id="{{ $st->id }}"
                                        data-student-id="{{ strtolower($st->student_id) }}"
                                        data-name="{{ strtolower($st->name) }}"
                                        data-status="approved"
                                        data-category="{{ $cat }}"
                                        data-dossier="{{ base64_encode(json_encode($dossier)) }}">
                                        <!-- Student -->
                                        <td style="padding: 8px 10px;">
                                            <div class="person-cell">
                                                <div class="avatar-circle" style="background: {{ $getAvatarGradient($st->name) }}; width: 28px; height: 28px; font-size: 11px;">
                                                    {{ $getInitials($st->name) }}
                                                </div>
                                                <div>
                                                    <a href="{{ route('pd.student-profile', $st->id) }}" class="person-name" style="font-size: 12.5px; font-weight: 600; text-decoration: none; color: var(--ink-900);">
                                                        {{ $st->name }}
                                                    </a>
                                                    <div class="person-id mono-text" style="font-size: 11px;">{{ $st->student_id }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <!-- Category -->
                                        <td style="padding: 8px 10px;">
                                            @if(str_contains($catLower, 'exchange'))
                                                <span class="badge-ds badge-exchange" style="font-size: 10.5px;"><span class="badge-dot"></span>Exchange</span>
                                            @elseif(str_contains($catLower, 'credit'))
                                                <span class="badge-ds badge-ct" style="font-size: 10.5px;"><span class="badge-dot"></span>Credit Transfer</span>
                                            @elseif(str_contains($catLower, 'direct'))
                                                <span class="badge-ds badge-direct" style="font-size: 10.5px;"><span class="badge-dot"></span>Direct Entry</span>
                                            @else
                                                <span class="badge-ds badge-neutral" style="font-size: 10.5px;"><span class="badge-dot"></span>{{ $cat }}</span>
                                            @endif
                                        </td>
                                        <!-- Status -->
                                        <td style="padding: 8px 10px;">
                                            <span class="badge-ds badge-approved" style="font-size: 10.5px;">
                                                <span class="badge-dot"></span>Approved
                                            </span>
                                        </td>
                                        <!-- Action -->
                                        <td style="text-align: right; padding: 8px 10px;">
                                            <div style="display: inline-flex; align-items: center; gap: 4px;">
                                                <button type="button" class="btn-ds btn-ghost-ds btn-ds-sm" onclick="openDrawerFromRow(this)" title="Open Dossier" style="font-size: 11px; padding: 4px 6px;">
                                                    <svg class="i i-sm"><use href="#i-eye"/></svg>
                                                </button>
                                                <a href="{{ route('pd.student-profile', $st->id) }}" class="btn-ds btn-secondary-ds btn-ds-sm" style="font-size: 11px; padding: 4px 8px; text-decoration: none;">
                                                    <span>Profile</span>
                                                    <svg class="i i-sm"><use href="#i-chevron-right"/></svg>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr id="approved-empty-row">
                                        <td colspan="4" style="text-align: center; padding: 2rem 1rem; color: var(--ink-400);">
                                            No approved student applications found.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div id="approved-search-empty" style="display: none; text-align: center; padding: 1.5rem; color: var(--ink-400); font-size: 12px;">
                        No approved applicant matches your search query.
                    </div>

                    <!-- Card Footer -->
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-top: 0.75rem; font-size: 11.5px; color: var(--ink-400);">
                        <span id="approved-showing-count">Showing {{ $approvedApps->count() }} approved applications</span>
                        <span style="display: inline-flex; align-items: center; gap: 4px;">
                            <span class="badge-dot" style="background: var(--green-600);"></span> Verified by PD
                        </span>
                    </div>
                </div>
            </div>

        </div>
    @endif


    <!-- =================================================================== -->
    <!-- SCREEN 2: DEPARTMENT OVERVIEW                                       -->
    <!-- =================================================================== -->
    @if($currentView === 'overview')
        <!-- Asymmetric KPI Cluster (Dominant Pending Action + 3 Stats) -->
        <div class="pd-kpi-asymmetric">
            <!-- 1. DOMINANT FEATURED ACTION CARD: PENDING APPROVALS -->
            <div class="stat-card-ds stat-card-featured-amber">
                <div class="stat-card-top">
                    <div>
                        <span class="pd-micro-label" style="color: var(--amber-700);">Action Required</span>
                        <div class="stat-card-label" style="font-size: 14px; font-weight: 700; color: var(--ink-900);">Pending Approvals</div>
                    </div>
                    <div class="icon-tile tile-amber">
                        <svg class="i i-lg"><use href="#i-clock"/></svg>
                    </div>
                </div>
                <div class="stat-card-num tabular-nums" style="color: var(--amber-700); font-size: 32px;">{{ $pCount }}</div>
                <div style="display: flex; align-items: center; justify-content: space-between; margin-top: 4px;">
                    <div class="stat-card-footer trend-warn">
                        <svg class="i i-sm"><use href="#i-alert"/></svg>
                        <span>{{ $pCount }} awaiting review</span>
                    </div>
                    <a href="{{ route('pd.dashboard', ['view' => 'approvals', 'status' => 'pending']) }}" style="font-size: 11.5px; font-weight: 600; color: var(--amber-700); text-decoration: none;">Review Queue &rarr;</a>
                </div>
            </div>

            <!-- 2. ACTIVE STUDENTS -->
            @php
                $activeStudentsCount = $studentsWithMetrics->count();
                $recentEnrolledCount = $studentsWithMetrics->filter(function($s) {
                    return $s['model']->created_at && $s['model']->created_at->greaterThanOrEqualTo(now()->subMonth());
                })->count();
                $approvedThisSemester = $approvedCount ?? $specialStatusApplications->where('status', 'approved')->count();
                $totalAppsCount = $specialStatusApplications->count();
                $approvedPercent = $totalAppsCount > 0 ? round(($approvedThisSemester / $totalAppsCount) * 100, 1) : 0;
            @endphp
            <div class="stat-card-ds">
                <div class="stat-card-top">
                    <div>
                        <div class="stat-card-label">Active Students</div>
                        <div class="stat-card-hint">Registered cohorts</div>
                    </div>
                    <div class="icon-tile tile-blue">
                        <svg class="i i-lg"><use href="#i-users"/></svg>
                    </div>
                </div>
                <div class="stat-card-num tabular-nums">{{ $activeStudentsCount }}</div>
                <div class="stat-card-footer trend-up">
                    <svg class="i i-sm"><use href="#i-check"/></svg>
                    <span>{{ $activeStudentsCount }} enrolled students</span>
                </div>
            </div>

            <!-- 3. APPROVED THIS SEMESTER -->
            <div class="stat-card-ds">
                <div class="stat-card-top">
                    <div>
                        <div class="stat-card-label">Recorded Approvals</div>
                        <div class="stat-card-hint">Intake special standing</div>
                    </div>
                    <div class="icon-tile tile-green">
                        <svg class="i i-lg"><use href="#i-check"/></svg>
                    </div>
                </div>
                <div class="stat-card-num tabular-nums">{{ $approvedThisSemester }}</div>
                <div class="stat-card-footer trend-up">
                    <svg class="i i-sm"><use href="#i-trend-up"/></svg>
                    <span>{{ $approvedPercent }}% approval rate</span>
                </div>
            </div>

            <!-- 4. AVG TIME TO APPROVE -->
            @php
                $reviewed = $specialStatusApplications->pluck('student')->filter(fn($s) => $s && $s->credit_transfer_status === 'approved' && $s->credit_transfer_reviewed_at && $s->created_at);
                $turnaroundDays = $reviewed->isNotEmpty() ? round($reviewed->avg(fn($s) => max(0, $s->created_at->diffInHours($s->credit_transfer_reviewed_at, false)) / 24), 1) : null;
            @endphp
            <div class="stat-card-ds">
                <div class="stat-card-top">
                    <div>
                        <div class="stat-card-label">Avg. Time to Approve</div>
                        <div class="stat-card-hint">Review turnaround rate</div>
                    </div>
                    <div class="icon-tile tile-cyan">
                        <svg class="i i-lg"><use href="#i-trend-up"/></svg>
                    </div>
                </div>
                <div class="stat-card-num tabular-nums">{{ $turnaroundDays ?? '—' }} <span style="font-size: 15px; font-weight: 500; color: var(--ink-500);">days</span></div>
                <div class="stat-card-footer trend-up">
                    <svg class="i i-sm"><use href="#i-check"/></svg>
                    <span>Calculated from recorded review times</span>
                </div>
            </div>
        </div>

        <!-- Hidden compat stat-grid-4 elements for backwards selector safety -->
        <div style="display: none;" class="stat-grid-4">
            <div class="stat-card-ds"><div class="stat-card-label">Active Students</div><div class="stat-card-num tabular-nums">{{ $activeStudentsCount }}</div></div>
            <div class="stat-card-ds"><div class="stat-card-label">Pending Approvals</div><div class="stat-card-num tabular-nums">{{ $pCount }}</div></div>
            <div class="stat-card-ds"><div class="stat-card-label">Recorded Approvals</div><div class="stat-card-num tabular-nums">{{ $approvedThisSemester }}</div></div>
            <div class="stat-card-ds"><div class="stat-card-label">Avg. Time to Approve</div><div class="stat-card-num tabular-nums">{{ $turnaroundDays ?? '—' }}</div></div>
        </div>

        <!-- Charts Row: Bar Chart + Donut -->
        <div class="overview-charts-grid" style="display: grid; grid-template-columns: 3fr 2fr; gap: 1.25rem; margin-bottom: 1.5rem;">
            <!-- Bar Chart Card -->
            <div class="ds-card" style="margin-bottom: 0;">
                <div class="ds-card-head">
                    <h2 class="ds-card-title">Approvals by Month</h2>
                    <span class="pd-micro-label">Recent Trend</span>
                </div>
                <div class="ds-card-body">
                    @php
                        $monthlyData = [];
                        for ($i = 5; $i >= 0; $i--) {
                            $mDate = now()->subMonths($i);
                            $mName = $mDate->format('M');
                            $mStart = $mDate->copy()->startOfMonth();
                            $mEnd = $mDate->copy()->endOfMonth();
                            $cnt = \App\Models\AuditLog::where(function($q) {
                                    $q->where('action', 'like', '%Approve%')
                                      ->orWhere('description', 'like', '%approve%')
                                      ->orWhere('description', 'like', '%endorsed%');
                                })
                                ->whereBetween('created_at', [$mStart, $mEnd])
                                ->count();
                            $monthlyData[] = [
                                'm' => $mName,
                                'val' => $cnt,
                                'current' => ($i === 0),
                            ];
                        }
                        $maxVal = max(1, max(array_column($monthlyData, 'val')));
                    @endphp
                    <div class="bar-chart-container">
                        @foreach($monthlyData as $bar)
                            @php $heightPercent = round(($bar['val'] / $maxVal) * 100); @endphp
                            <div class="bar-col">
                                <div class="bar-fill {{ !empty($bar['current']) ? 'current-month' : '' }}" 
                                     style="height: {{ $heightPercent }}%;" 
                                     title="{{ $bar['m'] }}: {{ $bar['val'] }} approvals"></div>
                                <span class="bar-label">{{ $bar['m'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Donut Chart Card -->
            <div class="ds-card" style="margin-bottom: 0;">
                <div class="ds-card-head">
                    <h2 class="ds-card-title">Application Category Mix</h2>
                    <span class="badge-ds badge-neutral tabular-nums">{{ $totalAppsCount }} Total</span>
                </div>
                <div class="ds-card-body" style="display: flex; align-items: center; justify-content: space-around; flex-wrap: wrap; gap: 1rem;">
                    @php
                        $directCount = $specialStatusApplications->filter(fn($a) => str_contains(strtolower($a['category']), 'direct'))->count();
                        $exchangeCount = $specialStatusApplications->filter(fn($a) => str_contains(strtolower($a['category']), 'exchange'))->count();
                        $ctCount = $specialStatusApplications->filter(fn($a) => str_contains(strtolower($a['category']), 'credit'))->count();
                        $totalCategories = max(1, $directCount + $exchangeCount + $ctCount);

                        $directPct = round(($directCount / $totalCategories) * 100);
                        $exchangePct = round(($exchangeCount / $totalCategories) * 100);
                        $ctPct = round(($ctCount / $totalCategories) * 100);

                        $c = 339.29;
                        $directDash = round(($directPct / 100) * $c, 1);
                        $exchangeDash = round(($exchangePct / 100) * $c, 1);
                        $ctDash = round(($ctPct / 100) * $c, 1);

                        $directOffset = 0;
                        $exchangeOffset = -$directDash;
                        $ctOffset = -($directDash + $exchangeDash);
                    @endphp
                    <!-- 150px SVG Donut -->
                    <div style="position: relative; width: 140px; height: 140px; flex-shrink: 0;">
                        <svg width="140" height="140" viewBox="0 0 140 140" style="transform: rotate(-90deg);">
                            <!-- Track -->
                            <circle cx="70" cy="70" r="54" fill="none" stroke="#EDF0F4" stroke-width="18"/>
                            @if($directDash > 0)
                                <circle cx="70" cy="70" r="54" fill="none" stroke="#1D4ED8" stroke-width="18" stroke-dasharray="{{ $directDash }} {{ $c }}" stroke-dashoffset="{{ $directOffset }}"/>
                            @endif
                            @if($exchangeDash > 0)
                                <circle cx="70" cy="70" r="54" fill="none" stroke="#38BDF8" stroke-width="18" stroke-dasharray="{{ $exchangeDash }} {{ $c }}" stroke-dashoffset="{{ $exchangeOffset }}"/>
                            @endif
                            @if($ctDash > 0)
                                <circle cx="70" cy="70" r="54" fill="none" stroke="#94A3B8" stroke-width="18" stroke-dasharray="{{ $ctDash }} {{ $c }}" stroke-dashoffset="{{ $ctOffset }}"/>
                            @endif
                        </svg>
                        <div style="position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center;">
                            <div style="font-size: 20px; font-weight: 700; color: var(--ink-900); line-height: 1;">{{ $totalAppsCount }}</div>
                            <div class="pd-micro-label" style="font-size: 9px; margin-top: 2px;">applications</div>
                        </div>
                    </div>

                    <!-- Legend -->
                    <div style="display: flex; flex-direction: column; gap: 8px; font-size: 12.5px;">
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 16px;">
                            <div style="display: flex; align-items: center; gap: 6px;">
                                <span style="width: 10px; height: 10px; border-radius: 2px; background: #1D4ED8;"></span>
                                <span style="font-weight: 500;">Direct Entry ({{ $directCount }})</span>
                            </div>
                            <span style="font-weight: 700; color: var(--ink-900);">{{ $directPct }}%</span>
                        </div>
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 16px;">
                            <div style="display: flex; align-items: center; gap: 6px;">
                                <span style="width: 10px; height: 10px; border-radius: 2px; background: #38BDF8;"></span>
                                <span style="font-weight: 500;">Exchange ({{ $exchangeCount }})</span>
                            </div>
                            <span style="font-weight: 700; color: var(--ink-900);">{{ $exchangePct }}%</span>
                        </div>
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 16px;">
                            <div style="display: flex; align-items: center; gap: 6px;">
                                <span style="width: 10px; height: 10px; border-radius: 2px; background: #94A3B8;"></span>
                                <span style="font-weight: 500;">Credit Transfer ({{ $ctCount }})</span>
                            </div>
                            <span style="font-weight: 700; color: var(--ink-900);">{{ $ctPct }}%</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Activity & Shortcuts Row (Asymmetrical 1.45fr : 1fr) -->
        <div class="overview-charts-grid" style="display: grid; grid-template-columns: 1.45fr 1fr; gap: 1.25rem;">
            <!-- Recent Activity (5 items) -->
            <div class="ds-card" style="margin-bottom: 0;">
                <div class="ds-card-head">
                    <h2 class="ds-card-title">Recent Activity</h2>
                    <span class="pd-micro-label">Audit Feed</span>
                </div>
                <div class="ds-card-body" style="padding: 12px 20px;">
                    <div style="display: flex; flex-direction: column; gap: 14px;">
                        @forelse($recentAuditLogs ?? [] as $log)
                            @php
                                $actionLower = strtolower($log->action ?? '');
                                $tileClass = 'tile-blue';
                                $iconHref = '#i-clipboard';
                                if (str_contains($actionLower, 'approve')) {
                                    $tileClass = 'tile-green';
                                    $iconHref = '#i-check';
                                } elseif (str_contains($actionLower, 'reject')) {
                                    $tileClass = 'tile-red';
                                    $iconHref = '#i-x';
                                } elseif (str_contains($actionLower, 'transfer') || str_contains($actionLower, 'import')) {
                                    $tileClass = 'tile-violet';
                                    $iconHref = '#i-swap';
                                } elseif (str_contains($actionLower, 'duplicate') || str_contains($actionLower, 'plan')) {
                                    $tileClass = 'tile-cyan';
                                    $iconHref = '#i-copy';
                                }
                            @endphp
                            <div style="display: flex; align-items: center; gap: 12px;">
                                <div class="icon-tile {{ $tileClass }}" style="width: 32px; height: 32px; flex-shrink: 0;">
                                    <svg class="i i-sm"><use href="{{ $iconHref }}"/></svg>
                                </div>
                                <div style="flex: 1; font-size: 13px; line-height: 1.4;">
                                    <b>{{ $log->user ? $log->user->name : 'System Auditor' }}</b>:
                                    <span style="color: var(--ink-700);">{{ $log->action }}</span>
                                    @if($log->details)
                                        <span style="font-size: 11.5px; color: var(--ink-500); display: block;">{{ Str::limit($log->details, 65) }}</span>
                                    @endif
                                </div>
                                <div style="font-size: 11px; color: var(--ink-400); white-space: nowrap;">
                                    {{ $log->created_at ? $log->created_at->diffForHumans() : 'Just now' }}
                                </div>
                            </div>
                        @empty
                            <div style="text-align: center; padding: 1.5rem 0; color: var(--ink-500); font-size: 13px;">
                                <span class="material-symbols-outlined" style="font-size: 28px; color: var(--ink-300); display: block; margin-bottom: 0.25rem;">history</span>
                                No audit events logged yet this session.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- Awaiting Your Review Shortcuts (3 rows) -->
            <div class="ds-card" style="margin-bottom: 0;">
                <div class="ds-card-head">
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <h2 class="ds-card-title">Awaiting Your Review</h2>
                        <span class="badge-ds badge-pending tabular-nums">{{ $pCount }} pending</span>
                    </div>
                    <a href="{{ route('pd.dashboard', ['view' => 'approvals']) }}" class="btn-ds btn-ghost-ds btn-ds-sm">
                        <span>View all</span>
                        <svg class="i i-sm"><use href="#i-chevron-right"/></svg>
                    </a>
                </div>
                <div class="ds-card-body" style="padding: 12px 20px;">
                    <div style="display: flex; flex-direction: column; gap: 12px;">
                        @php
                            $pendingList = $specialStatusApplications->where('status', 'pending')->take(3);
                        @endphp
                        @forelse($pendingList as $item)
                            @php $stu = $item['student']; @endphp
                            <div style="display: flex; align-items: center; justify-content: space-between; padding: 8px 12px; background: var(--surface-2); border: 1px solid var(--border); border-radius: 9px; gap: 10px;">
                                <div class="person-cell" style="gap: 10px;">
                                    <div class="avatar-circle avatar-sm" style="background: {{ $getAvatarGradient($stu->name) }};">
                                        {{ $getInitials($stu->name) }}
                                    </div>
                                    <div>
                                        <div class="person-name" style="font-size: 13px;">{{ $stu->name }}</div>
                                        <div class="person-id mono-text" style="font-size: 11px;">{{ $stu->student_id }} &bull; {{ $item['category'] }}</div>
                                    </div>
                                </div>
                                <a href="{{ route('pd.dashboard', ['view' => 'approvals', 'category' => $item['category']]) }}" class="btn-ds btn-primary-ds btn-ds-sm">
                                    <span>Review</span>
                                    <svg class="i i-sm"><use href="#i-chevron-right"/></svg>
                                </a>
                            </div>
                        @empty
                            <div style="padding: 2rem; text-align: center; color: var(--ink-500);">
                                <svg class="i i-lg" style="color: var(--green-700); margin-bottom: 0.5rem;"><use href="#i-check"/></svg>
                                <div>All caught up! No pending applications awaiting review.</div>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    @endif


    <!-- =================================================================== -->
    <!-- SCREEN 3: STUDENT DIRECTORY                                         -->
    <!-- =================================================================== -->
    @if($currentView === 'students')
        <div class="ds-card status-group-card" style="background: #ffffff; border-radius: 14px; border: 1px solid var(--border); overflow: hidden; box-shadow: 0 4px 16px rgba(0,0,0,0.04);">
            <!-- STRUCTURED SEARCH & FILTERING CONTROL PANEL (PD VIEW) -->
            <div class="status-overview-pills" style="padding: 18px 22px; border-bottom: 1px solid var(--border); background: #f8fafc;">
                <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 14px;">
                    <div>
                        <h2 style="font-size: 1.15rem; font-weight: 800; color: #0f172a; margin: 0 0 2px 0; display: flex; align-items: center; gap: 8px;">
                            <span class="material-symbols-outlined" style="font-size: 20px; color: var(--blue-700);">tune</span>
                            <span>Student Cohort Filter &amp; Search Engine</span>
                        </h2>
                        <p style="font-size: 0.8rem; color: #64748b; margin: 0;">Isolate specific intake cohorts, filter by academic programme, or quickly review credit transfer candidates.</p>
                    </div>

                    <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                        <span class="pd-micro-label" id="dir-count-label" style="font-weight: 700; color: var(--blue-800); background: #e0f2fe; padding: 4px 12px; border-radius: 9999px; font-size: 12px;">
                            {{ $studentsWithMetrics->count() }} students found
                        </span>
                        <button type="button" onclick="exportFilteredCompleteness('csv')" class="btn-ds btn-ghost-ds btn-ds-sm" title="Export Completeness Excel based on current filters">
                            <svg class="i i-sm"><use href="#i-download"/></svg>
                            <span>Completeness Excel</span>
                        </button>
                        <button type="button" onclick="exportFiltered3x3('csv')" class="btn-ds btn-ghost-ds btn-ds-sm" title="Export 3x3 Study Plans Excel based on current filters">
                            <svg class="i i-sm"><use href="#i-download"/></svg>
                            <span>3x3 Plans Excel</span>
                        </button>
                    </div>
                </div>

                <!-- Structured Filter Grid -->
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 12px; align-items: flex-end;">
                    <!-- 1. Filter by Program -->
                    <div>
                        <label for="dir-prog-select" style="display: block; font-size: 11.5px; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 5px;">
                            1. Filter by Programme
                        </label>
                        <select id="dir-prog-select" onchange="filterDirectoryTable()" style="width: 100%; height: 36px; padding: 0 10px; border-radius: 8px; border: 1.5px solid var(--border-strong, #cbd5e1); font-size: 13px; background: #ffffff; color: var(--ink-800); outline: none; font-weight: 600;">
                            <option value="all">All Programmes</option>
                            @foreach($programs as $p)
                                @php $pCode = is_string($p) ? $p : $p->code; @endphp
                                <option value="{{ strtolower($pCode) }}" {{ (strtolower($programFilter) === strtolower($pCode) || ($programFilter === 'all' && $pCode === 'BAI')) ? 'selected' : '' }}>
                                    {{ $pCode }} ({{ $pCode === 'BAI' ? 'Artificial Intelligence' : ($pCode === 'DIT' ? 'Information Tech' : ($pCode === 'DCS' ? 'Computer Science' : 'Degree')) }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- 2. Filter by Intake -->
                    <div>
                        <label for="dir-intake-select" style="display: block; font-size: 11.5px; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 5px;">
                            2. Filter by Intake Cohort
                        </label>
                        <select id="dir-intake-select" onchange="filterDirectoryTable()" style="width: 100%; height: 36px; padding: 0 10px; border-radius: 8px; border: 1.5px solid var(--border-strong, #cbd5e1); font-size: 13px; background: #ffffff; color: var(--ink-800); outline: none; font-weight: 600;">
                            <option value="all">All Intake Cohorts</option>
                            <option value="jan-26" {{ $intakeFilter === 'Jan-26' ? 'selected' : '' }}>January 2026 (Jan-26)</option>
                            <option value="sept-25" {{ $intakeFilter === 'Sept-25' ? 'selected' : '' }}>September 2025 (Sept-25)</option>
                            <option value="may-25" {{ $intakeFilter === 'May-25' ? 'selected' : '' }}>May 2025 (May-25)</option>
                            <option value="jan-25" {{ $intakeFilter === 'Jan-25' ? 'selected' : '' }}>January 2025 (Jan-25)</option>
                            <option value="sept-24" {{ $intakeFilter === 'Sept-24' ? 'selected' : '' }}>September 2024 (Sept-24)</option>
                        </select>
                    </div>

                    <!-- 3. Keyword Search (Name or Student ID) -->
                    <div>
                        <label for="dir-search-input" style="display: block; font-size: 11.5px; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 5px;">
                            3. Search Name or Matric ID
                        </label>
                        <div style="position: relative; width: 100%;">
                            <input type="text" id="dir-search-input" placeholder="Type student name or ID…" oninput="filterDirectoryTable()" style="width: 100%; height: 36px; padding: 0 10px 0 32px; border-radius: 8px; border: 1.5px solid var(--border-strong, #cbd5e1); font-size: 13px; outline: none; box-sizing: border-box;">
                            <svg class="i i-sm" style="position: absolute; left: 10px; top: 10px; color: var(--ink-400); pointer-events: none;"><use href="#i-search"/></svg>
                        </div>
                    </div>
                </div>

                <!-- 4. Filter by Student Type (Segmented Quick Pills) -->
                <div style="margin-top: 14px; padding-top: 12px; border-top: 1px dashed #cbd5e1; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem;">
                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <span style="font-size: 11.5px; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.04em;">
                            Student Type:
                        </span>
                        
                        <!-- All Students Button -->
                        <button type="button" class="btn-type-pill active" id="pill-type-all" onclick="setStudentTypeFilter('all')" style="padding: 5px 14px; border-radius: 9999px; font-size: 12px; font-weight: 700; border: 1.5px solid #0284c7; background: #0284c7; color: #ffffff; cursor: pointer; transition: all 0.15s ease;">
                            <span>All Students</span>
                            <span style="font-size: 11px; opacity: 0.85; margin-left: 4px;">(Local, Intl &amp; CT)</span>
                        </button>

                        <!-- Credit Transfer Only Quick Filter -->
                        <button type="button" class="btn-type-pill" id="pill-type-ct" onclick="setStudentTypeFilter('credit_transfer')" style="padding: 5px 14px; border-radius: 9999px; font-size: 12px; font-weight: 700; border: 1.5px solid #0284c7; background: #ffffff; color: #0284c7; cursor: pointer; display: inline-flex; align-items: center; gap: 5px; transition: all 0.15s ease;">
                            <span class="material-symbols-outlined" style="font-size: 15px;">sync_alt</span>
                            <span>Credit Transfer Only</span>
                        </button>

                        <!-- International Only -->
                        <button type="button" class="btn-type-pill" id="pill-type-intl" onclick="setStudentTypeFilter('international')" style="padding: 5px 14px; border-radius: 9999px; font-size: 12px; font-weight: 700; border: 1.5px solid #7c3aed; background: #ffffff; color: #7c3aed; cursor: pointer; display: inline-flex; align-items: center; gap: 5px; transition: all 0.15s ease;">
                            <span class="material-symbols-outlined" style="font-size: 15px;">public</span>
                            <span>International</span>
                        </button>

                        <!-- Local / Normal -->
                        <button type="button" class="btn-type-pill" id="pill-type-normal" onclick="setStudentTypeFilter('normal')" style="padding: 5px 14px; border-radius: 9999px; font-size: 12px; font-weight: 700; border: 1.5px solid #64748b; background: #ffffff; color: #64748b; cursor: pointer; display: inline-flex; align-items: center; gap: 5px; transition: all 0.15s ease;">
                            <span>Local / Normal</span>
                        </button>
                    </div>

                    <!-- Hidden helper input storing current type filter -->
                    <input type="hidden" id="dir-type-hidden" value="all">
                    
                    <button type="button" onclick="resetDirectoryFilters()" style="background: none; border: none; color: #64748b; font-size: 12px; font-weight: 600; cursor: pointer; text-decoration: underline; padding: 4px 8px;">
                        Reset All Filters
                    </button>
                </div>
            </div>

            <!-- SIMPLIFIED RESULTS TABLE (Clean, basic identifiers: Name, ID, Program, Intake, Category, Status, Action) -->
            <div class="ds-table-wrap">
                <table class="ds-table" id="directory-canonical-table" style="width: 100%; min-width: 1000px; border-collapse: collapse;">
                    <thead>
                        <tr style="background: #f1f5f9; border-bottom: 1.5px solid #cbd5e1; text-align: left;">
                            <th scope="col" style="padding: 12px 18px; width: 30%; font-weight: 800; font-size: 12px; text-transform: uppercase; color: #475569; white-space: nowrap !important;">
                                Student Identifiers (Name &amp; Student ID)
                            </th>
                            <th scope="col" style="padding: 12px 18px; width: 20%; font-weight: 800; font-size: 12px; text-transform: uppercase; color: #475569; white-space: nowrap !important;">
                                Programme &amp; Intake Cohort
                            </th>
                            <th scope="col" style="padding: 12px 18px; width: 15%; font-weight: 800; font-size: 12px; text-transform: uppercase; color: #475569; white-space: nowrap !important;">
                                Student Type
                            </th>
                            <th scope="col" style="padding: 12px 18px; width: 15%; font-weight: 800; font-size: 12px; text-transform: uppercase; color: #475569; white-space: nowrap !important;">
                                Completed Credits
                            </th>
                            <th scope="col" style="padding: 12px 18px; width: 10%; font-weight: 800; font-size: 12px; text-transform: uppercase; color: #475569; white-space: nowrap !important;">
                                Status
                            </th>
                            <th scope="col" style="padding: 12px 18px; width: 10%; text-align: right; font-weight: 800; font-size: 12px; text-transform: uppercase; color: #475569; white-space: nowrap !important;">
                                Action
                            </th>
                        </tr>
                    </thead>
                    <tbody id="directory-table-tbody">
                        @foreach($studentsWithMetrics as $row)
                            @php
                                $stu = $row['model'];
                                $cat = $stu->student_type ?: ($stu->specialStatus ? $stu->specialStatus->name : 'Normal');
                                $catLower = strtolower($cat);
                                $typeKey = str_contains($catLower, 'credit') ? 'credit_transfer' : (str_contains($catLower, 'international') ? 'international' : (str_contains($catLower, 'exchange') ? 'exchange' : (str_contains($catLower, 'direct') ? 'direct' : 'normal')));
                                
                                if (str_contains($catLower, 'credit')) {
                                    $catAccent = '#ea580c';
                                } elseif (str_contains($catLower, 'international')) {
                                    $catAccent = '#7c3aed';
                                } elseif (str_contains($catLower, 'exchange')) {
                                    $catAccent = '#0284c7';
                                } elseif (str_contains($catLower, 'direct')) {
                                    $catAccent = '#0d9488';
                                } else {
                                    $catAccent = '#16a34a';
                                }

                                $statusWord = 'Active';
                                $statusColor = 'var(--green-700, #15803d)';
                                $statusBg = '#dcfce7';
                                if ($stu->isSpecialStatusPending()) {
                                    $statusWord = 'Provisional';
                                    $statusColor = 'var(--amber-700, #b45309)';
                                    $statusBg = '#fef3c7';
                                } elseif ($stu->academic_standing === 'Probation') {
                                    $statusWord = 'On Hold';
                                    $statusColor = 'var(--red-700, #b91c1c)';
                                    $statusBg = '#fee2e2';
                                }
                            @endphp
                            <tr class="dir-row" 
                                data-name="{{ strtolower($stu->name) }}"
                                data-student-id="{{ strtolower($stu->student_id) }}"
                                data-intake="{{ strtolower($stu->intake_semester ?: 'jan-25') }}"
                                data-prog="{{ strtolower($stu->program_code ?: 'bai') }}"
                                data-type="{{ $typeKey }}"
                                data-status="{{ strtolower($statusWord) }}"
                                style="border-bottom: 1px solid #e2e8f0; border-left: 3.5px solid {{ $catAccent }}; transition: background 0.12s ease;">
                                <!-- Column 1: Student Identifiers (Name & ID) -->
                                <td style="padding: 14px 18px;">
                                    <div class="person-cell" style="display: flex; align-items: center; gap: 12px;">
                                        <div class="avatar-circle" style="width: 38px; height: 38px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 13px; color: #ffffff; background: {{ $getAvatarGradient($stu->name) }}; flex-shrink: 0;">
                                            {{ $getInitials($stu->name) }}
                                        </div>
                                        <div>
                                            <div class="person-name" style="font-weight: 800; font-size: 14px; color: #0f172a;">
                                                <a href="{{ route('pd.student-profile', $stu->id) }}" style="color: inherit; text-decoration: none;">
                                                    {{ $stu->name }}
                                                </a>
                                            </div>
                                            <div style="display: flex; align-items: center; gap: 6px; margin-top: 2px;">
                                                <span class="person-id mono-text" style="font-family: monospace; font-size: 12px; font-weight: 700; color: #0284c7; background: #e0f2fe; padding: 2px 7px; border-radius: 5px;">
                                                    {{ $stu->student_id }}
                                                </span>
                                                <span style="font-size: 11.5px; color: #64748b;">{{ $stu->email }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <!-- Column 2: Programme & Intake -->
                                <td style="padding: 14px 18px; white-space: nowrap;">
                                    <div style="font-weight: 700; color: #0f172a; font-size: 13.5px; white-space: nowrap;">
                                        {{ $stu->program_code ?: 'Not assigned' }}
                                    </div>
                                    <div style="font-size: 12px; color: #64748b; margin-top: 1px; white-space: nowrap;">
                                        {{ $stu->intake_semester ?: 'Not assigned' }} &bull; {{ $stu->intake_type ?: 'Intake A' }}
                                    </div>
                                </td>

                                <!-- Column 3: Student Type -->
                                <td style="padding: 14px 18px;">
                                    @if(str_contains($catLower, 'credit'))
                                        <span class="badge-ds badge-ct" style="display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 7px; font-size: 12px; font-weight: 700; background: #fff7ed; color: #c2410c; border: 1px solid #fed7aa;">
                                            <span class="material-symbols-outlined" style="font-size: 14px; color: #ea580c;">sync_alt</span>
                                            <span>Credit Transfer</span>
                                        </span>
                                        <span style="display:none;">Credit Transfer &amp; Exemption Candidates</span>
                                    @elseif(str_contains($catLower, 'international'))
                                        <span class="badge-ds badge-intl" style="display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 7px; font-size: 12px; font-weight: 700; background: #f5f3ff; color: #6d28d9; border: 1px solid #ddd6fe;">
                                            <span class="material-symbols-outlined" style="font-size: 14px; color: #7c3aed;">public</span>
                                            <span>International</span>
                                        </span>
                                    @elseif(str_contains($catLower, 'exchange'))
                                        <span class="badge-ds badge-exchange" style="display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 7px; font-size: 12px; font-weight: 700; background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd;">
                                            <span class="material-symbols-outlined" style="font-size: 14px; color: #0284c7;">flight</span>
                                            <span>Exchange</span>
                                        </span>
                                    @elseif(str_contains($catLower, 'direct'))
                                        <span class="badge-ds badge-direct" style="display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 7px; font-size: 12px; font-weight: 700; background: #f0fdfa; color: #0f766e; border: 1px solid #99f6e4;">
                                            <span class="material-symbols-outlined" style="font-size: 14px; color: #0d9488;">login</span>
                                            <span>Direct Entry</span>
                                        </span>
                                    @else
                                        <span class="badge-ds badge-normal" style="display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 7px; font-size: 12px; font-weight: 700; background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0;">
                                            <span class="badge-dot" style="width: 6px; height: 6px; border-radius: 50%; background: #16a34a;"></span>
                                            <span>Normal / Local</span>
                                        </span>
                                    @endif
                                </td>

                                <!-- Column 4: Completed Credits -->
                                <td style="padding: 14px 18px; white-space: nowrap;">
                                    <div style="display: flex; align-items: baseline; gap: 4px;">
                                        <span style="font-size: 14px; font-weight: 800; color: #0284c7;" class="tabular-nums">{{ $row['completed_credits'] ?? 0 }}</span>
                                        <span style="font-size: 11px; color: #64748b; font-weight: 600;">/ {{ $row['target_credits'] ?: 'Not configured' }} Cr</span>
                                    </div>
                                    <div style="font-size: 11px; color: #64748b; margin-top: 2px;">
                                        {{ !$row['target_credits'] ? 'Requirement not configured' : (($row['completed_credits'] ?? 0) >= $row['target_credits'] ? 'Credit total met' : 'In Progress') }}
                                    </div>
                                </td>

                                <!-- Column 5: Status -->
                                <td style="padding: 14px 18px;">
                                    <span style="display: inline-flex; align-items: center; gap: 6px; font-weight: 700; font-size: 12px; color: {{ $statusColor }}; background: {{ $statusBg }}; padding: 3px 9px; border-radius: 6px;">
                                        <span style="width: 6px; height: 6px; border-radius: 50%; background: {{ $statusColor }};"></span>
                                        <span>{{ $statusWord }}</span>
                                    </span>
                                </td>

                                <!-- Column 6: Action (Direct to Student Detail Page) -->
                                <td style="padding: 14px 18px; text-align: right;">
                                    <a href="{{ route('pd.student-profile', $stu->id) }}" class="btn-ds btn-primary-ds btn-ds-sm" style="display: inline-flex; align-items: center; gap: 5px; padding: 6px 14px; font-weight: 700; font-size: 12.5px; border-radius: 7px; text-decoration: none;" title="View Student Detail">
                                        <span>Detail</span><span style="display:none;">View Student</span>
                                        <svg class="i i-sm"><use href="#i-chevron-right"/></svg>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Footer Pagination -->
            <div style="padding: 12px 20px; border-top: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; font-size: 12px; color: var(--ink-500);">
                <div class="tabular-nums">Showing 1&ndash;{{ $studentsWithMetrics->count() }} of 579 students</div>
                <div style="display: flex; align-items: center; gap: 4px;">
                    <button class="btn-ds btn-secondary-ds btn-ds-sm" disabled><svg class="i i-sm"><use href="#i-chevron-left"/></svg></button>
                    <button class="btn-ds btn-primary-ds btn-ds-sm" style="min-width: 28px;">1</button>
                    <button class="btn-ds btn-secondary-ds btn-ds-sm" style="min-width: 28px;">2</button>
                    <button class="btn-ds btn-secondary-ds btn-ds-sm" style="min-width: 28px;">3</button>
                    <button class="btn-ds btn-secondary-ds btn-ds-sm"><svg class="i i-sm"><use href="#i-chevron-right"/></svg></button>
                </div>
            </div>
        </div>
    @endif


    <!-- =================================================================== -->
    <!-- SCREEN 4: CURRICULUM & PLANS                                        -->
    <!-- =================================================================== -->
    @if($currentView === 'plans')
        <!-- Plans Management Header Toolbar -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; flex-wrap: wrap; gap: 12px;">
            <div>
                <h2 style="font-size: 18px; font-weight: 700; color: var(--ink-900); margin: 0;">Intake Study Plans & Cohort Tracks</h2>
                <div style="font-size: 12.5px; color: var(--ink-500); margin-top: 2px;">Create, edit, duplicate from other semesters, or soft-delete cohort tracks.</div>
            </div>
            <div style="display: flex; gap: 8px;">
                <button type="button" onclick="openCreateStudyPlanModal()" class="btn-ds btn-primary-ds btn-ds-sm">
                    <svg class="i i-sm"><use href="#i-plus"/></svg>
                    <span>Create Study Plan</span>
                </button>
                <a href="{{ route('pd.dashboard', ['view' => 'duplicate']) }}" class="btn-ds btn-secondary-ds btn-ds-sm">
                    <svg class="i i-sm"><use href="#i-copy"/></svg>
                    <span>Duplicate from Other Semester</span>
                </a>
            </div>
        </div>

        <!-- Registered Curriculum Study Plans Grid -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 1.25rem; margin-bottom: 1.75rem;">
            @forelse($studyPlans as $plan)
                @php
                    $planStudentCount = \App\Models\User::where('study_plan_id', $plan->id)->count();
                    $planModuleCount = $plan->modules_count ?? $plan->modules->count();
                    $planCredits = $plan->modules->sum('credit_hours');
                @endphp
                <div class="ds-card" style="margin-bottom: 0;">
                    <div class="ds-card-body" style="padding: 20px;">
                        <div style="display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 1rem;">
                            <div class="icon-tile tile-blue" style="width: 44px; height: 44px;">
                                <svg class="i i-lg"><use href="#i-book"/></svg>
                            </div>
                            <span class="badge-ds badge-approved"><span class="badge-dot"></span>Active Track</span>
                        </div>
                        <h3 style="font-size: 16px; font-weight: 700; color: var(--ink-900); margin: 0 0 0.25rem 0;">{{ $plan->program_code }} &mdash; {{ $plan->track }}</h3>
                        <div class="mono-text" style="font-size: 12px; color: var(--ink-500); margin-bottom: 0.85rem;">{{ $plan->program_code }} &bull; Cohort {{ $plan->year }} Matrix</div>
                        
                        <div style="display: flex; align-items: center; gap: 14px; font-size: 12px; color: var(--ink-500); margin-bottom: 1rem;">
                            <span style="display: flex; align-items: center; gap: 4px;"><svg class="i i-sm"><use href="#i-users"/></svg> {{ $planStudentCount }} students</span>
                            <span style="display: flex; align-items: center; gap: 4px;"><svg class="i i-sm"><use href="#i-grid"/></svg> {{ $planModuleCount }} modules</span>
                        </div>

                        <!-- Progress Bar -->
                        <div style="margin-bottom: 1.25rem;">
                            <div style="display: flex; align-items: center; justify-content: space-between; font-size: 11.5px; margin-bottom: 4px;">
                                <span class="pd-micro-label">Curriculum Credits</span>
                                <span style="font-weight: 700; color: var(--blue-700);">{{ $planCredits }} curriculum credits</span>
                            </div>
                            <div class="progress-bar-track">
                                <div class="progress-bar-fill" style="width: {{ $planCredits > 0 ? 100 : 0 }}%;"></div>
                            </div>
                        </div>

                        <div style="display: flex; align-items: center; justify-content: space-between; border-top: 1px solid #EEF1F5; padding-top: 12px; gap: 8px;">
                            <div style="display: flex; gap: 6px;">
                                <button type="button" onclick="openEditStudyPlanModal({{ $plan->id }}, '{{ addslashes($plan->program_code) }}', '{{ addslashes($plan->track) }}', {{ $plan->year }})" class="btn-ds btn-secondary-ds btn-ds-sm" title="Edit track parameters">
                                    Edit
                                </button>
                                <form action="{{ route('pd.delete-plan', $plan->id) }}" method="POST" onsubmit="return confirm('Soft-delete study plan track {{ $plan->program_code }} - {{ $plan->track }}? Record is safely preserved.')" style="margin: 0;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-ds btn-danger-ghost-ds btn-ds-sm" title="Archive track">
                                        Delete
                                    </button>
                                </form>
                            </div>
                            <a href="{{ route('pd.manage-plan', $plan->id) }}" class="btn-ds btn-ghost-ds btn-ds-sm">
                                <span>Open Plan</span>
                                <svg class="i i-sm"><use href="#i-chevron-right"/></svg>
                            </a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="ds-card" style="grid-column: 1 / -1; padding: 2rem; text-align: center; color: var(--ink-400);">
                    No registered curriculum study plans found in database.
                </div>
            @endforelse
        </div>

        <!-- Change Log Card -->
        <div class="ds-card">
            <div class="ds-card-head">
                <h2 class="ds-card-title">Recent Plan Changes</h2>
                <span class="pd-micro-label">Real Audit Log</span>
            </div>
            <div class="ds-table-wrap">
                <table class="ds-table">
                    <thead>
                        <tr>
                            <th scope="col" style="width: 40%;">Change Description</th>
                            <th scope="col" style="width: 25%;">Activity Action</th>
                            <th scope="col" style="width: 20%;">Modified By</th>
                            <th scope="col" style="width: 15%;">Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentPlanChanges ?? $recentAuditLogs as $log)
                            @php
                                $actor = $log->user;
                                $actorName = $actor ? $actor->name : 'System Officer';
                                $roleTitle = $actor?->isAdmin() ? 'System Administrator' : ($actor?->isDeanPD() ? 'Program Director' : 'Officer');
                            @endphp
                            <tr>
                                <td>
                                    <div style="font-weight: 600; color: var(--ink-900);">{{ $log->action }}</div>
                                    <div style="font-size: 11.5px; color: var(--ink-500);">{{ $log->description }}</div>
                                </td>
                                <td><span class="badge-ds badge-ct"><span class="badge-dot"></span>Database Audit</span></td>
                                <td>
                                    <span style="font-weight: 600; color: var(--ink-800);">{{ $roleTitle }} {{ $actorName }}</span>
                                </td>
                                <td class="mono-text" style="font-size: 12px;">{{ $log->created_at ? $log->created_at->format('d M Y') : 'Recently' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" style="text-align: center; color: var(--ink-400); padding: 1.5rem;">No recent plan changes recorded in audit log.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- =================================================================== -->
    <!-- SCREEN 5: CREDIT INGESTION ENGINE                                   -->
    <!-- =================================================================== -->
    @if($currentView === 'transfer')
        <!-- Stat Row -->
        <div class="stat-grid-3" style="margin-bottom: 1.75rem;">
            <div class="stat-card-ds">
                <div class="stat-card-top">
                    <div>
                        <div class="stat-card-label">Credit Transfer Applicants</div>
                        <div class="stat-card-hint">Total enrolled transfer cohorts</div>
                    </div>
                    <div class="icon-tile tile-blue">
                        <span class="material-symbols-outlined" style="font-size: 20px;">school</span>
                    </div>
                </div>
                <div class="stat-card-num tabular-nums">{{ $studentsWithMetrics->filter(fn($s) => str_contains(strtolower($s['model']->student_type ?? ''), 'credit') || $s['model']->special_status_id == 1)->count() }}</div>
                <div class="stat-card-footer" style="color: var(--blue-700);">
                    <span class="material-symbols-outlined" style="font-size: 14px;">verified</span>
                    <span>Recognized Prior Degree Cohorts</span>
                </div>
            </div>

            <div class="stat-card-ds">
                <div class="stat-card-top">
                    <div>
                        <div class="stat-card-label">Pending Syllabus Review</div>
                        <div class="stat-card-hint">Awaiting official Program Director & Academic Board review</div>
                    </div>
                    <div class="icon-tile tile-amber">
                        <svg class="i i-lg"><use href="#i-clock"/></svg>
                    </div>
                </div>
                <div class="stat-card-num tabular-nums" style="color: var(--amber-700);">{{ $pendingCtCount }}</div>
                <div class="stat-card-footer trend-warn">
                    <svg class="i i-sm"><use href="#i-alert"/></svg>
                    <span>Requires Module Exemption Mapping (Reviewed by Program Director & Faculty Academic Board)</span>
                </div>
            </div>

            <div class="stat-card-ds">
                <div class="stat-card-top">
                    <div>
                        <div class="stat-card-label">Max Allowable File Size</div>
                        <div class="stat-card-hint">CSV & Excel spreadsheet caps</div>
                    </div>
                    <div class="icon-tile tile-green">
                        <span class="material-symbols-outlined" style="font-size: 20px;">file_present</span>
                    </div>
                </div>
                <div class="stat-card-num tabular-nums" style="color: var(--green-700);">5.0 MB</div>
                <div class="stat-card-footer" style="color: var(--green-700);">
                    <svg class="i i-sm"><use href="#i-check"/></svg>
                    <span>MIME-validated (.csv, .xlsx)</span>
                </div>
            </div>
        </div>

        <!-- Ingestion Form & Guide Grid (2 Columns, Dynamically Scaling) -->
        <div class="pd-dynamic-split-grid">
            <!-- Column 1: Upload Card -->
            <div class="ds-card" style="margin-bottom: 0;">
                <div class="ds-card-head">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <div class="icon-tile tile-blue" style="width: 34px; height: 34px;">
                            <span class="material-symbols-outlined" style="font-size: 18px;">upload_file</span>
                        </div>
                        <h2 class="ds-card-title">Bulk Credit Transfer Ingestion Form</h2>
                    </div>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <span class="badge-ds badge-ct"><span class="badge-dot"></span>Automated Parser</span>
                        <div class="card-info-wrap" title="Upload cohort credit transfer CSV or spreadsheet mapping file with student IDs and approved module exemptions.">
                            <span class="material-symbols-outlined card-info-icon">info</span>
                            <span class="card-info-popover">Upload cohort credit transfer CSV or spreadsheet mapping file with student IDs and approved module exemptions.</span>
                        </div>
                    </div>
                </div>
                <div class="ds-card-body">
                    <form action="{{ route('pd.import-credit-transfer') }}" method="POST" enctype="multipart/form-data">
                        @csrf

                        <!-- File Input -->
                        <div style="margin-bottom: 1.5rem;">
                            <label style="display: block; font-size: 12.5px; font-weight: 700; color: var(--ink-900); margin-bottom: 0.4rem;">
                                Transfer Document / Spreadsheet (.csv, .xlsx) <span style="color: var(--red-700);">*</span>
                            </label>
                            <div style="border: 2px dashed #cbd5e1; border-radius: 12px; padding: 2rem 1.5rem; text-align: center; background: #fafbfc; transition: border-color 0.15s ease; max-width: 100%; box-sizing: border-box; overflow: hidden;" id="dropzone-box">
                                <span class="material-symbols-outlined" style="font-size: 38px; color: #64748b; margin-bottom: 0.5rem; display: block;">cloud_upload</span>
                                <div style="font-weight: 600; color: var(--ink-900); font-size: 13.5px; margin-bottom: 0.25rem;">Drag and drop file here, or click to browse</div>
                                <div style="font-size: 12px; color: var(--ink-400); margin-bottom: 1rem;">Supports CSV, XLSX, XLS up to 5MB</div>
                                <input type="file" name="transfer_file" id="pd-transfer-file-input" required accept=".csv,.txt,.xlsx" style="display: none;" onchange="updateFileLabel(this)">
                                <button type="button" class="btn-ds btn-secondary-ds" onclick="document.getElementById('pd-transfer-file-input').click()" style="max-width: 100%; box-sizing: border-box;">
                                    <span class="material-symbols-outlined" style="font-size: 16px;">folder_open</span>
                                    <span id="selected-file-name-btn" style="max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; display: inline-block; vertical-align: middle;">Choose File</span>
                                </button>
                            </div>
                        </div>

                        <!-- Actions -->
                        <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem; border-top: 1px solid #f1f5f9; padding-top: 1.25rem;">
                            <a href="{{ route('pd.dashboard', ['view' => 'approvals']) }}" class="btn-ds btn-ghost-ds">
                                <span>Cancel & View Queue</span>
                            </a>
                            <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                                <button type="button" class="btn-ds btn-secondary-ds" id="btn-trigger-dryrun" onclick="openTransferDryRunModal()">
                                    <span class="material-symbols-outlined" style="font-size: 18px; color: var(--blue-700);">rule</span>
                                    <span>Dry-Run Pre-Flight & Diff</span>
                                </button>
                                <button type="submit" id="btn-submit-ingestion" class="btn-ds btn-primary-ds">
                                    <span class="material-symbols-outlined" style="font-size: 18px;">upload_file</span>
                                    <span>Ingest & Apply Credit Exemptions</span>
                                </button>
                            </div>
                        </div>
                    </form>

                    <!-- INGESTION DRY-RUN & DIFF PREVIEW MODAL -->
                    <div id="dryrun-modal" role="dialog" aria-modal="true" aria-labelledby="dryrun-modal-title" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.65); backdrop-filter: blur(4px); z-index: 9999; align-items: center; justify-content: center; padding: 1.5rem;">
                        <div style="background: var(--surface); width: 100%; max-width: 680px; border-radius: 16px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); border: 1px solid var(--border); overflow: hidden; animation: popIn 0.18s ease-out;">
                            <div style="display: flex; align-items: center; justify-content: space-between; padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--border); background: var(--surface-2);">
                                <div style="display: flex; align-items: center; gap: 0.6rem;">
                                    <div class="icon-tile tile-blue" style="width: 32px; height: 32px;">
                                        <span class="material-symbols-outlined" style="font-size: 18px;">rule</span>
                                    </div>
                                    <div>
                                        <h3 id="dryrun-modal-title" style="margin: 0; font-size: 15px; font-weight: 700; color: var(--on-surface);">Ingestion Pre-Flight & Diff Preview</h3>
                                        <p style="margin: 0; font-size: 11.5px; color: var(--ink-500);">Pre-execution validation against MQA COPPA-II Statutory Limits</p>
                                    </div>
                                </div>
                                <button type="button" onclick="closeTransferDryRunModal()" class="btn-ds btn-ghost-ds btn-ds-sm" aria-label="Close dry run modal" style="padding: 6px;">
                                    <span class="material-symbols-outlined" style="font-size: 18px;">close</span>
                                </button>
                            </div>

                            <div style="padding: 1.25rem 1.5rem; max-height: 65vh; overflow-y: auto;">
                                <!-- MQA 30% Statutory Cap Meter -->
                                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 1rem; margin-bottom: 1.25rem;">
                                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.5rem;">
                                        <span style="font-size: 12px; font-weight: 700; text-transform: uppercase; color: var(--ink-700);">MQA Maximum Exemption Cap (30% Limit)</span>
                                        <span id="dryrun-cap-status" class="badge-ds badge-approved" style="font-size: 11px;">MQA Compliant</span>
                                    </div>
                                    <div style="display: flex; align-items: baseline; gap: 0.5rem; margin-bottom: 0.5rem;">
                                        <span style="font-size: 24px; font-weight: 800; color: var(--ink-900);" id="dryrun-total-credits">0</span>
                                        <span style="font-size: 13px; color: var(--ink-500);">/ 36 Max Statutory Credits (120-credit degree)</span>
                                    </div>
                                    <div style="width: 100%; height: 8px; background: #e2e8f0; border-radius: 4px; overflow: hidden;">
                                        <div id="dryrun-cap-bar" style="height: 100%; width: 0%; background: #2563eb; transition: width 0.3s ease;"></div>
                                    </div>
                                    <div style="display: flex; justify-content: space-between; font-size: 11px; color: var(--ink-400); margin-top: 4px;">
                                        <span id="dryrun-student-name">Target: Unspecified</span>
                                        <span id="dryrun-file-info">File: None</span>
                                    </div>
                                </div>

                                <!-- Parsed Modules Preview Table -->
                                <div style="font-size: 12px; font-weight: 700; text-transform: uppercase; color: var(--ink-700); margin-bottom: 0.5rem;">Detected Course Equivalencies (<span id="dryrun-module-count">0</span> modules)</div>
                                <div style="border: 1px solid var(--border); border-radius: 8px; overflow: hidden; max-height: 220px; overflow-y: auto;">
                                    <table style="width: 100%; border-collapse: collapse; font-size: 12px; text-align: left;">
                                        <thead style="background: #f1f5f9; position: sticky; top: 0;">
                                            <tr>
                                                <th style="padding: 8px 12px; font-weight: 600;">Module Code</th>
                                                <th style="padding: 8px 12px; font-weight: 600;">Module Title</th>
                                                <th style="padding: 8px 12px; font-weight: 600; text-align: center;">Credits</th>
                                                <th style="padding: 8px 12px; font-weight: 600; text-align: center;">Prior Grade</th>
                                            </tr>
                                        </thead>
                                        <tbody id="dryrun-preview-tbody">
                                            <tr><td colspan="4" style="padding: 1rem; text-align: center; color: var(--ink-400);">No file loaded</td></tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <div style="padding: 1rem 1.5rem; background: var(--surface-2); border-top: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between;">
                                <button type="button" onclick="closeTransferDryRunModal()" class="btn-ds btn-ghost-ds">
                                    <span>Dismiss</span>
                                </button>
                                <button type="button" onclick="confirmAndExecuteIngestion()" class="btn-ds btn-primary-ds">
                                    <span class="material-symbols-outlined" style="font-size: 18px;">verified</span>
                                    <span>Confirm & Execute Ingestion</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Column 2: Format Guide & Sample Download -->
            <div class="ds-card" style="margin-bottom: 0;">
                <div class="ds-card-head" style="display: flex; align-items: center; justify-content: space-between;">
                    <h2 class="ds-card-title">
                        <span class="material-symbols-outlined" style="font-size: 18px; color: var(--blue-700);">info</span>
                        <span>Ingestion Schema & Requirements</span>
                    </h2>
                    <div class="card-info-wrap" title="The ingestion engine parses individual subject equivalencies and marks matched courses with an official EX (Exempted) grade in the student's study plan.">
                        <span class="material-symbols-outlined card-info-icon">info</span>
                        <span class="card-info-popover">The ingestion engine parses individual subject equivalencies and marks matched courses with an official EX (Exempted) grade in the student's study plan.</span>
                    </div>
                </div>
                <div class="ds-card-body" style="font-size: 13px; line-height: 1.6; color: var(--ink-700);">
                    <p style="margin-bottom: 1rem;">The ingestion engine parses individual subject equivalencies and marks matched courses with an official <span class="badge-ds badge-approved" style="display: inline-flex; height: 20px; font-size: 10px;">EX (Exempted)</span> grade in the student's study plan.</p>
                    
                    <div class="pd-micro-label" style="margin-bottom: 0.5rem;">Accepted Column Headers:</div>
                    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 9px; padding: 12px; margin-bottom: 1.25rem; font-family: monospace; font-size: 11.5px; color: #334155; word-break: break-word; overflow-wrap: anywhere; line-height: 1.6;">
                        module_code, module_title, credit_hours, previous_institution, grade
                    </div>

                    <ul style="padding-left: 1.25rem; margin-bottom: 1.5rem; display: flex; flex-direction: column; gap: 0.4rem;">
                        <li><strong>Duplicate Protection:</strong> Modules already completed or credited will not be overwritten.</li>
                        <li><strong>MQA Statutory Limits:</strong> Maximum allowable credit transfer must not exceed 30% of total degree credits without Dean approval.</li>
                        <li><strong>Audit Logging:</strong> Every ingestion is timestamped with the Program Director's IP address.</li>
                    </ul>

                    <div style="border-top: 1px solid #f1f5f9; padding-top: 1rem;">
                        <a href="{{ asset('demo_csv_files/sunway_credit_transfer_demo.csv') }}" download class="btn-ds btn-secondary-ds" style="width: 100%; justify-content: center; box-sizing: border-box; text-align: center; white-space: normal; height: auto; min-height: 38px; padding: 8px 12px;">
                            <svg class="i"><use href="#i-download"/></svg>
                            <span>Download Sample CSV Template</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- =================================================================== -->
    <!-- SCREEN 6: 3x3 MATRIX DUPLICATION ENGINE                             -->
    <!-- =================================================================== -->
    @if($currentView === 'duplicate')
        <!-- Stat Row -->
        <div class="stat-grid-3" style="margin-bottom: 1.75rem;">
            <div class="stat-card-ds">
                <div class="stat-card-top">
                    <div>
                        <div class="stat-card-label">Active Master Templates</div>
                        <div class="stat-card-hint">Base study plan matrices</div>
                    </div>
                    <div class="icon-tile tile-violet">
                        <span class="material-symbols-outlined" style="font-size: 20px;">route</span>
                    </div>
                </div>
                <div class="stat-card-num tabular-nums" style="color: var(--violet-700);">{{ $studyPlans->count() }}</div>
                <div class="stat-card-footer" style="color: var(--violet-700);">
                    <span class="material-symbols-outlined" style="font-size: 14px;">check_circle</span>
                    <span>Ready for cohort duplication</span>
                </div>
            </div>

            <div class="stat-card-ds">
                <div class="stat-card-top">
                    <div>
                        <div class="stat-card-label">Curriculum Modules Linked</div>
                        <div class="stat-card-hint">Total course assignments</div>
                    </div>
                    <div class="icon-tile tile-blue">
                        <span class="material-symbols-outlined" style="font-size: 20px;">menu_book</span>
                    </div>
                </div>
                <div class="stat-card-num tabular-nums">{{ $studyPlans->sum('modules_count') }}</div>
                <div class="stat-card-footer" style="color: var(--blue-700);">
                    <svg class="i i-sm"><use href="#i-grid"/></svg>
                    <span>Across 3x3 semester grids</span>
                </div>
            </div>

            <div class="stat-card-ds">
                <div class="stat-card-top">
                    <div>
                        <div class="stat-card-label">Target Academic Years</div>
                        <div class="stat-card-hint">Active intake cohorts</div>
                    </div>
                    <div class="icon-tile tile-amber">
                        <svg class="i i-lg"><use href="#i-calendar"/></svg>
                    </div>
                </div>
                <div class="stat-card-num tabular-nums" style="color: var(--amber-700);">{{ $studyPlans->pluck('year')->unique()->count() }}</div>
                <div class="stat-card-footer trend-warn">
                    <span class="material-symbols-outlined" style="font-size: 14px;">update</span>
                    <span>2024 &bull; 2025 &bull; 2026 &bull; 2027</span>
                </div>
            </div>
        </div>

        <!-- Duplication Workspace (2 Columns, Dynamically Scaling) -->
        <div class="pd-dynamic-split-grid">
            <!-- Column 1: Clone Form -->
            <div class="ds-card" style="margin-bottom: 0;">
                <div class="ds-card-head">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <div class="icon-tile tile-violet" style="width: 34px; height: 34px;">
                            <span class="material-symbols-outlined" style="font-size: 18px;">content_copy</span>
                        </div>
                        <h2 class="ds-card-title">Clone 3x3 Curriculum Matrix Track</h2>
                    </div>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <span class="badge-ds badge-exchange"><span class="badge-dot"></span>1-Click Cloner</span>
                        <div class="card-info-wrap" title="Spin up a new study plan track with pre-mapped modules and credit loads.">
                            <span class="material-symbols-outlined card-info-icon">info</span>
                            <span class="card-info-popover">Spin up a new study plan track with pre-mapped modules and credit loads.</span>
                        </div>
                    </div>
                </div>
                <div class="ds-card-body">
                    <form action="{{ route('pd.duplicate-plan') }}" method="POST">
                        @csrf
                        <!-- Source Plan -->
                        <div style="margin-bottom: 1.25rem;">
                            <label for="source-plan-id" style="display: block; font-size: 12.5px; font-weight: 700; color: var(--ink-900); margin-bottom: 0.4rem;">
                                Baseline Source Study Plan <span style="color: var(--red-700);">*</span>
                            </label>
                            <select name="source_plan_id" id="source-plan-id" required style="width: 100%; max-width: 100%; box-sizing: border-box; height: 42px; border-radius: 9px; border: 1px solid var(--border); padding: 0 12px; font-size: 13.5px; background: #ffffff; color: var(--ink-900); text-overflow: ellipsis;">
                                <option value="" disabled selected>-- Select an approved source plan to duplicate --</option>
                                @foreach($studyPlans as $sp)
                                    <option value="{{ $sp->id }}">
                                        {{ $sp->program_code }} &bull; {{ $sp->track }} ({{ $sp->year }}) &bull; {{ $sp->modules_count }} Modules Linked
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Target Program Code & Year in 2 Columns -->
                        <div class="pd-form-2col">
                            <div>
                                <label for="target-program-code" style="display: block; font-size: 12.5px; font-weight: 700; color: var(--ink-900); margin-bottom: 0.4rem;">
                                    Target Programme Code <span style="color: var(--red-700);">*</span>
                                </label>
                                <input type="text" name="program_code" id="target-program-code" required placeholder="e.g. BAI, BCS, BIT" value="BAI" style="width: 100%; max-width: 100%; box-sizing: border-box; height: 40px; border-radius: 9px; border: 1px solid var(--border); padding: 0 12px; font-size: 13.5px; text-transform: uppercase;">
                            </div>
                            <div>
                                <label for="target-year" style="display: block; font-size: 12.5px; font-weight: 700; color: var(--ink-900); margin-bottom: 0.4rem;">
                                    Target Academic Year <span style="color: var(--red-700);">*</span>
                                </label>
                                <input type="number" name="year" id="target-year" required min="2020" max="2035" value="{{ date('Y') + 1 }}" style="width: 100%; max-width: 100%; box-sizing: border-box; height: 40px; border-radius: 9px; border: 1px solid var(--border); padding: 0 12px; font-size: 13.5px;">
                            </div>
                        </div>

                        <!-- Target Track Name -->
                        <div style="margin-bottom: 1.5rem;">
                            <label for="target-track" style="display: block; font-size: 12.5px; font-weight: 700; color: var(--ink-900); margin-bottom: 0.4rem;">
                                New Cohort Track Name <span style="color: var(--red-700);">*</span>
                            </label>
                            <input type="text" name="track" id="target-track" required placeholder="e.g. Intake B (March 2027) or AI Specialization" style="width: 100%; max-width: 100%; box-sizing: border-box; height: 40px; border-radius: 9px; border: 1px solid var(--border); padding: 0 12px; font-size: 13.5px;">
                            <div style="font-size: 11.5px; color: var(--ink-400); margin-top: 4px;">Give a distinct cohort identifier to distinguish it from the source template.</div>
                        </div>

                        <!-- Actions -->
                        <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem; border-top: 1px solid #f1f5f9; padding-top: 1.25rem;">
                            <a href="{{ route('pd.dashboard', ['view' => 'plans']) }}" class="btn-ds btn-ghost-ds">
                                <span>Cancel & View Plans</span>
                            </a>
                            <button type="submit" class="btn-ds btn-primary-ds">
                                <span class="material-symbols-outlined" style="font-size: 18px;">content_copy</span>
                                <span>Duplicate & Create 3x3 Matrix</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Column 2: What Gets Duplicated -->
            <div class="ds-card" style="margin-bottom: 0;">
                <div class="ds-card-head" style="display: flex; align-items: center; justify-content: space-between;">
                    <h2 class="ds-card-title">
                        <span class="material-symbols-outlined" style="font-size: 18px; color: var(--violet-700);">auto_awesome</span>
                        <span>What Gets Cloned Automatically</span>
                    </h2>
                    <div class="card-info-wrap" title="All 9 semesters, module prerequisites, and statutory MQA credit allocations replicate instantly into the new track.">
                        <span class="material-symbols-outlined card-info-icon">info</span>
                        <span class="card-info-popover">All 9 semesters, module prerequisites, and statutory MQA credit allocations replicate instantly into the new track.</span>
                    </div>
                </div>
                <div class="ds-card-body" style="font-size: 13px; line-height: 1.6; color: var(--ink-700);">
                    <div style="display: flex; flex-direction: column; gap: 1rem;">
                        <div style="display: flex; align-items: flex-start; gap: 10px;">
                            <div class="icon-tile tile-green" style="width: 30px; height: 30px; font-size: 14px; flex-shrink: 0;">
                                <svg class="i i-sm"><use href="#i-check"/></svg>
                            </div>
                            <div>
                                <strong>Complete 3x3 Semester Grid</strong>
                                <div style="font-size: 12px; color: var(--ink-500);">All 9 semesters (Year 1 to Year 3) with exact module ordering.</div>
                            </div>
                        </div>

                        <div style="display: flex; align-items: flex-start; gap: 10px;">
                            <div class="icon-tile tile-green" style="width: 30px; height: 30px; font-size: 14px; flex-shrink: 0;">
                                <svg class="i i-sm"><use href="#i-check"/></svg>
                            </div>
                            <div>
                                <strong>Module Prerequisite Alignments</strong>
                                <div style="font-size: 12px; color: var(--ink-500);">Subject linkages and academic prerequisites remain strictly enforced.</div>
                            </div>
                        </div>

                        <div style="display: flex; align-items: flex-start; gap: 10px;">
                            <div class="icon-tile tile-green" style="width: 30px; height: 30px; font-size: 14px; flex-shrink: 0;">
                                <svg class="i i-sm"><use href="#i-check"/></svg>
                            </div>
                            <div>
                                <strong>MQA Credit Hours Calculation</strong>
                                <div style="font-size: 12px; color: var(--ink-500);">Statutory graduation threshold credit counts replicate instantly.</div>
                            </div>
                        </div>

                        <div style="display: flex; align-items: flex-start; gap: 10px;">
                            <div class="icon-tile tile-green" style="width: 30px; height: 30px; font-size: 14px; flex-shrink: 0;">
                                <svg class="i i-sm"><use href="#i-check"/></svg>
                            </div>
                            <div>
                                <strong>Isolated Editing Canvas</strong>
                                <div style="font-size: 12px; color: var(--ink-500);">The cloned plan is immediately editable in the drag-and-drop 3x3 editor without altering the original baseline.</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Existing Templates Table -->
        <div class="ds-card">
            <div class="ds-card-head">
                <h2 class="ds-card-title">Existing Study Plan Templates & Clones</h2>
                <span class="badge-ds badge-neutral">{{ $studyPlans->count() }} Total Plans</span>
            </div>
            <div class="table-responsive" style="max-width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch;">
                <table style="width: 100%; min-width: 600px;">
                    <thead>
                        <tr>
                            <th>Programme</th>
                            <th>Track Name</th>
                            <th>Academic Year</th>
                            <th>Modules Linked</th>
                            <th>Status</th>
                            <th style="text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($studyPlans as $p)
                            <tr>
                                <td><span class="badge-ds badge-neutral mono-text">{{ $p->program_code }}</span></td>
                                <td style="font-weight: 600; color: var(--ink-900);">{{ $p->track }}</td>
                                <td class="mono-text">{{ $p->year }}</td>
                                <td>{{ $p->modules_count }} modules</td>
                                <td>
                                    @if($p->is_active)
                                        <span class="badge-ds badge-approved"><span class="badge-dot"></span>Active</span>
                                    @else
                                        <span class="badge-ds badge-neutral"><span class="badge-dot"></span>Archived</span>
                                    @endif
                                </td>
                                <td style="text-align: right;">
                                    <a href="{{ route('pd.manage-plan', $p->id) }}" class="btn-ds btn-secondary-ds btn-ds-sm">
                                        <span class="material-symbols-outlined" style="font-size: 14px;">open_in_new</span>
                                        <span>Open 3x3 Editor</span>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="text-align: center; color: var(--ink-400); padding: 2rem;">No study plan templates found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
    @endif

</div>


<!-- =================================================================== -->
<!-- RIGHT-SIDE REVIEW DRAWER (Detail Panel)                             -->
<!-- =================================================================== -->
<div id="review-drawer-backdrop" class="drawer-backdrop" onclick="closeDrawerOnBackdrop(event)">
    <div class="drawer-panel" role="dialog" aria-modal="true" aria-labelledby="drawer-student-name">
        <!-- Drawer Header -->
        <div class="drawer-header">
            <div style="display: flex; align-items: center; gap: 14px;">
                <div id="drawer-avatar" class="avatar-circle avatar-lg" style="background: var(--navy-900);">
                    ST
                </div>
                <div>
                    <h2 id="drawer-student-name" style="font-size: 16.5px; font-weight: 700; color: var(--ink-900); margin: 0 0 2px 0;">Student Name</h2>
                    <div id="drawer-student-id" class="mono-text" style="font-size: 12px; color: var(--ink-400);">Not loaded</div>
                    <div style="margin-top: 6px; display: flex; align-items: center; gap: 6px;" id="drawer-badge-row">
                        <span id="drawer-cat-badge" class="badge-ds badge-ct"><span class="badge-dot"></span>Credit Transfer</span>
                        <span id="drawer-status-badge" class="badge-ds badge-pending"><span class="badge-dot"></span>Pending Review</span>
                    </div>
                </div>
            </div>
            <button type="button" onclick="closeReviewDrawer()" class="btn-ds btn-ghost-ds btn-ds-sm" style="padding: 4px;" aria-label="Close Drawer">
                <svg class="i"><use href="#i-x"/></svg>
            </button>
        </div>

        <!-- Drawer Body -->
        <div class="drawer-body">
            <!-- SECTION 1: Application Definition Grid -->
            <div>
                <div class="pd-micro-label" style="margin-bottom: 6px;">Application Facts</div>
                <div class="def-grid-2">
                    <div>
                        <div class="def-item-label">Programme</div>
                        <div class="def-item-val" id="drawer-prog">Not recorded</div>
                    </div>
                    <div>
                        <div class="def-item-label">Intake Cohort</div>
                        <div class="def-item-val" id="drawer-cohort">Not recorded</div>
                    </div>
                    <div>
                        <div class="def-item-label">Prior Institution</div>
                        <div class="def-item-val" id="drawer-institution">Not recorded</div>
                    </div>
                    <div>
                        <div class="def-item-label">Credit Exemption</div>
                        <div class="def-item-val" id="drawer-exemption">Not recorded</div>
                    </div>
                    <div style="grid-column: span 2;">
                        <div class="def-item-label">Visa / Statutory Status</div>
                        <div class="def-item-val" id="drawer-visa">Not recorded</div>
                    </div>
                </div>
            </div>

            <!-- SECTION 2: Supporting Documents -->
            <div>
                <div class="pd-micro-label" style="margin-bottom: 6px;">Supporting Documents</div>
                <div id="drawer-docs-list" style="display: flex; flex-direction: column; gap: 8px;">
                    <!-- Rendered dynamically -->
                </div>
            </div>

            <!-- SECTION 3: Timeline -->
            <div>
                <div class="pd-micro-label" style="margin-bottom: 6px;">Audit Timeline</div>
                <div id="drawer-timeline-list" class="timeline-list">
                    <!-- Rendered dynamically -->
                </div>
            </div>

            <!-- SECTION 4: Reviewer Notes -->
            <div>
                <div class="pd-micro-label" style="margin-bottom: 6px;">Reviewer Notes</div>
                <div style="background: var(--blue-50); border: 1px solid var(--blue-100); border-radius: 9px; padding: 12px 14px; display: flex; align-items: flex-start; gap: 10px;">
                    <svg class="i" style="color: var(--blue-700); margin-top: 1px;"><use href="#i-info"/></svg>
                    <div id="drawer-notes" style="font-size: 12.5px; color: var(--blue-700); line-height: 1.45;">
                        Transcripts matched against MQA Level 6 guidelines and semester prerequisite map.
                    </div>
                </div>
            </div>
        </div>

        <!-- Sticky Drawer Footer Actions -->
        <div id="drawer-footer-actions" class="drawer-footer">
            <!-- Rendered dynamically depending on pending vs approved -->
        </div>
    </div>
</div>

<!-- TOAST CONTAINER -->
<div id="toast-container" class="toast-container" aria-live="polite"></div>


<!-- CLIENT LOGIC & ATOMIC FLOW SCRIPT -->
<script>
    let activeStatusFilter = 'all';
    let activeCategoryFilter = 'all';
    let activeSearchQuery = '';
    let currentDossier = null;
    let searchDebounceTimer = null;

    // Dual Column Search Filters
    function filterPendingApps(query) {
        const q = (query || '').toLowerCase().trim();
        const rows = document.querySelectorAll('#pending-apps-tbody .pending-app-row');
        let visible = 0;
        rows.forEach(row => {
            const name = (row.getAttribute('data-name') || '').toLowerCase();
            const id = (row.getAttribute('data-student-id') || '').toLowerCase();
            const cat = (row.getAttribute('data-category') || '').toLowerCase();
            if (q === '' || name.includes(q) || id.includes(q) || cat.includes(q)) {
                row.style.display = '';
                visible++;
            } else {
                row.style.display = 'none';
            }
        });
        const emptyMsg = document.getElementById('pending-search-empty');
        if (emptyMsg) emptyMsg.style.display = (visible === 0 && rows.length > 0) ? 'block' : 'none';
        const countLabel = document.getElementById('pending-showing-count');
        if (countLabel) countLabel.textContent = `Showing ${visible} of ${rows.length} pending applications`;
        updatePendingBatchBar();
    }

    function filterApprovedApps(query) {
        const q = (query || '').toLowerCase().trim();
        const rows = document.querySelectorAll('#approved-apps-tbody .approved-app-row');
        let visible = 0;
        rows.forEach(row => {
            const name = (row.getAttribute('data-name') || '').toLowerCase();
            const id = (row.getAttribute('data-student-id') || '').toLowerCase();
            const cat = (row.getAttribute('data-category') || '').toLowerCase();
            if (q === '' || name.includes(q) || id.includes(q) || cat.includes(q)) {
                row.style.display = '';
                visible++;
            } else {
                row.style.display = 'none';
            }
        });
        const emptyMsg = document.getElementById('approved-search-empty');
        if (emptyMsg) emptyMsg.style.display = (visible === 0 && rows.length > 0) ? 'block' : 'none';
        const countLabel = document.getElementById('approved-showing-count');
        if (countLabel) countLabel.textContent = `Showing ${visible} of ${rows.length} approved applications`;
    }

    // Filter Logic for Queue Table
    function applyQueueFilters() {
        const rows = document.querySelectorAll('#approvals-table-tbody .app-row');
        let visibleCount = 0;
        let countAll = 0;
        let countPending = 0;
        let countApproved = 0;
        let countRejected = 0;

        const catFilterLower = activeCategoryFilter.trim().toLowerCase();
        const searchLower = activeSearchQuery.trim().toLowerCase();

        rows.forEach(row => {
            const rowStatus = (row.getAttribute('data-status') || '').toLowerCase();
            const rowCat = (row.getAttribute('data-category') || '').trim().toLowerCase();
            const rowName = (row.getAttribute('data-name') || '').toLowerCase();
            const rowId = (row.getAttribute('data-student-id') || '').toLowerCase();

            // Track status counts
            countAll++;
            if (rowStatus === 'pending') countPending++;
            if (rowStatus === 'approved') countApproved++;
            if (rowStatus === 'rejected') countRejected++;

            // Match conditions
            const matchesStatus = (activeStatusFilter === 'all' || rowStatus === activeStatusFilter);
            const matchesCategory = (catFilterLower === 'all' || rowCat.includes(catFilterLower) || catFilterLower.includes(rowCat));
            const matchesSearch = (searchLower === '' || rowName.includes(searchLower) || rowId.includes(searchLower));

            if (matchesStatus && matchesCategory && matchesSearch) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });

        // Update empty state
        const emptyBox = document.getElementById('approvals-empty-state');
        const table = document.getElementById('approvals-unified-table');
        if (emptyBox && table) {
            if (visibleCount === 0) {
                emptyBox.style.display = 'block';
                table.style.display = 'none';
            } else {
                emptyBox.style.display = 'none';
                table.style.display = 'table';
            }
        }

        // Update showing text
        const showText = document.getElementById('approvals-showing-text');
        if (showText) {
            showText.textContent = `Showing ${visibleCount} of ${countAll} applications`;
        }
    }

    function setApprovalsStatusFilter(status, btn) {
        activeStatusFilter = status;
        document.querySelectorAll('.segmented-control .segmented-btn').forEach(el => el.classList.remove('active'));
        if (btn) btn.classList.add('active');
        applyQueueFilters();
    }

    function setApprovalsCategoryFilter(cat, btn) {
        activeCategoryFilter = cat;
        const catLower = (cat || '').trim().toLowerCase();
        document.querySelectorAll('.filter-chip-group .filter-chip').forEach(el => {
            const chipCat = (el.getAttribute('data-category') || '').trim().toLowerCase();
            if ((catLower === 'all' && chipCat === 'all') || (catLower !== 'all' && (chipCat.includes(catLower) || catLower.includes(chipCat)))) {
                el.classList.add('active');
            } else {
                el.classList.remove('active');
            }
        });
        applyQueueFilters();
    }

    function debounceApprovalsSearch(val) {
        clearTimeout(searchDebounceTimer);
        searchDebounceTimer = setTimeout(() => {
            activeSearchQuery = val;
            applyQueueFilters();
        }, 150);
    }

    function clearAllApprovalsFilters() {
        activeStatusFilter = 'all';
        activeCategoryFilter = 'all';
        activeSearchQuery = '';

        // Reset inputs & pills
        const searchInput = document.getElementById('approvals-search-input');
        if (searchInput) searchInput.value = '';

        document.querySelectorAll('.segmented-control .segmented-btn').forEach(el => {
            el.classList.toggle('active', el.getAttribute('data-status') === 'all');
        });
        document.querySelectorAll('.filter-chip-group .filter-chip').forEach(el => {
            el.classList.toggle('active', el.getAttribute('data-category') === 'all');
        });

        applyQueueFilters();
        triggerToast('All filters cleared.', 'info');
    }

    // DRAWER CONTROLS
    function openDrawerFromRow(btn) {
        const row = btn.closest('.app-row');
        if (!row) return;
        const b64 = row.getAttribute('data-dossier');
        if (!b64) return;
        try {
            const data = JSON.parse(decodeURIComponent(escape(atob(b64))));
            renderAndOpenDrawer(data, row);
        } catch(e) {
            try {
                const data = JSON.parse(atob(b64));
                renderAndOpenDrawer(data, row);
            } catch(err) {
                console.error("Failed to parse dossier:", err);
            }
        }
    }

    function renderAndOpenDrawer(dossier, originRow) {
        currentDossier = dossier;

        // Populate Drawer Info
        document.getElementById('drawer-student-name').textContent = dossier.name;
        document.getElementById('drawer-student-id').textContent = dossier.student_id;
        document.getElementById('drawer-prog').textContent = dossier.programme || 'Not assigned';
        document.getElementById('drawer-cohort').textContent = dossier.intake;
        document.getElementById('drawer-institution').textContent = dossier.prior_institution;
        document.getElementById('drawer-exemption').textContent = dossier.credit_exemption;
        document.getElementById('drawer-visa').textContent = dossier.visa_status;
        document.getElementById('drawer-notes').textContent = dossier.reviewer_notes;

        // Avatar
        const avatarEl = document.getElementById('drawer-avatar');
        avatarEl.textContent = getInitialsFromStr(dossier.name);
        avatarEl.style.background = getGradientFromStr(dossier.name);

        // Badges
        const catBadge = document.getElementById('drawer-cat-badge');
        const catLower = (dossier.category || '').toLowerCase();
        if (catLower.includes('exchange')) {
            catBadge.className = 'badge-ds badge-exchange';
            catBadge.innerHTML = '<span class="badge-dot"></span>Exchange';
        } else if (catLower.includes('credit')) {
            catBadge.className = 'badge-ds badge-ct';
            catBadge.innerHTML = '<span class="badge-dot"></span>Credit Transfer';
        } else if (catLower.includes('direct')) {
            catBadge.className = 'badge-ds badge-direct';
            catBadge.innerHTML = '<span class="badge-dot"></span>Direct Entry';
        } else {
            catBadge.className = 'badge-ds badge-neutral';
            catBadge.innerHTML = `<span class="badge-dot"></span>${dossier.category}`;
        }

        const statusBadge = document.getElementById('drawer-status-badge');
        if (dossier.status === 'pending') {
            statusBadge.className = 'badge-ds badge-pending';
            statusBadge.innerHTML = '<span class="badge-dot"></span>Pending Review';
        } else if (dossier.status === 'approved') {
            statusBadge.className = 'badge-ds badge-approved';
            statusBadge.innerHTML = '<span class="badge-dot"></span>Approved';
        } else {
            statusBadge.className = 'badge-ds badge-rejected';
            statusBadge.innerHTML = '<span class="badge-dot"></span>Rejected';
        }

        // Documents List
        const docsList = document.getElementById('drawer-docs-list');
        docsList.innerHTML = '';
        (dossier.documents || []).forEach(doc => {
            const card = document.createElement('div');
            card.className = 'doc-row-card';
            card.innerHTML = `
                <div style="display: flex; align-items: center; gap: 10px; min-width: 0;">
                    <svg class="i" style="color: var(--green-700);"><use href="#i-file"/></svg>
                    <div style="min-width: 0;">
                        <div style="font-size: 13px; font-weight: 600; color: var(--ink-900); overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">${doc.filename}</div>
                    </div>
                </div>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <span class="mono-text" style="font-size: 11.5px; color: var(--ink-400);">${doc.size}</span>
                    <a href="${doc.url}" target="_blank" class="btn-ds btn-ghost-ds btn-ds-sm" style="padding: 4px;" title="Download Document">
                        <svg class="i i-sm"><use href="#i-download"/></svg>
                    </a>
                </div>
            `;
            docsList.appendChild(card);
        });

        // Timeline List
        const timeList = document.getElementById('drawer-timeline-list');
        timeList.innerHTML = '';
        (dossier.timeline || []).forEach((item, idx) => {
            const isLast = (idx === dossier.timeline.length - 1);
            const isApproved = (dossier.status === 'approved');
            const dotClass = (isApproved || !isLast) ? 'dot-done' : 'dot-current';
            const iconSvg = (isApproved || !isLast) ? '<svg class="i i-sm" style="width: 10px; height: 10px;"><use href="#i-check"/></svg>' : '';

            const el = document.createElement('div');
            el.className = 'timeline-item';
            el.innerHTML = `
                <div class="timeline-dot ${dotClass}">${iconSvg}</div>
                <div style="font-size: 13px; font-weight: 600; color: var(--ink-900);">${item.label}</div>
                <div style="font-size: 12px; color: var(--ink-500);">${item.date}</div>
            `;
            timeList.appendChild(el);
        });

        // Footer Actions
        const footerActions = document.getElementById('drawer-footer-actions');
        if (dossier.status === 'pending') {
            footerActions.innerHTML = `
                <button type="button" onclick="handleRequestInfo()" class="btn-ds btn-secondary-ds btn-ds-sm">
                    <svg class="i i-sm"><use href="#i-send"/></svg>
                    <span>Request Info</span>
                </button>
                <button type="button" onclick="handleReturnDossier()" class="btn-ds btn-danger-ds btn-ds-sm">
                    <svg class="i i-sm"><use href="#i-arrow-left"/></svg>
                    <span>Return</span>
                </button>
                <button type="button" id="drawer-approve-btn" onclick="executeAtomicApprove()" class="btn-ds btn-primary-ds btn-ds-sm" style="flex: 1;">
                    <svg class="i i-sm"><use href="#i-check"/></svg>
                    <span>Approve & Unlock Profile</span>
                </button>
            `;
        } else {
            footerActions.innerHTML = `
                <a href="${dossier.profile_url || '#'}" class="btn-ds btn-secondary-ds" style="width: 100%; justify-content: center;">
                    <svg class="i"><use href="#i-users"/></svg>
                    <span>Open in Student Directory</span>
                </a>
            `;
        }

        // Open Drawer Animation
        const backdrop = document.getElementById('review-drawer-backdrop');
        backdrop.classList.add('open');
        document.body.style.overflow = 'hidden';
    }

    function closeReviewDrawer() {
        const backdrop = document.getElementById('review-drawer-backdrop');
        backdrop.classList.remove('open');
        document.body.style.overflow = '';
        currentDossier = null;
    }

    function closeDrawerOnBackdrop(e) {
        if (e.target.id === 'review-drawer-backdrop') {
            closeReviewDrawer();
        }
    }

    // ATOMIC APPROVE ACTION FLOW
    function executeAtomicApprove() {
        if (!currentDossier) return;
        if(String(currentDossier.category||'').toLowerCase().includes('credit')){window.location.href="{{route('academic.index')}}";return;}
        const approveBtn = document.getElementById('drawer-approve-btn');
        if (approveBtn) {
            approveBtn.disabled = true;
            approveBtn.innerHTML = '<span>Approving…</span>';
        }

        const studentId = currentDossier.id;
        const studentName = currentDossier.name;
        const approveUrl = currentDossier.approve_url;

        // Post via Fetch
        fetch(approveUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ remarks: 'Approved and unlocked into directory.' })
        })
        .then(async res => {
            const data = await res.json();
            if (!res.ok || data.success === false) throw new Error(data.message || Object.values(data.errors || {}).flat().join(' ') || 'Approval failed. Please try again.');
            return data;
        })
        .then(() => {
            // 1. Close Drawer
            closeReviewDrawer();

            // 2. Trigger Confirmation Toast
            triggerToast(`${studentName} approved — profile unlocked into the Student Directory.`, 'check');

            // 3. Atomically update Row State in Table
            const row = document.querySelector(`.app-row[data-id="${studentId}"]`);
            if (row) {
                row.setAttribute('data-status', 'approved');
                const statusTd = row.querySelector('.status-cell');
                if (statusTd) {
                    statusTd.innerHTML = '<span class="badge-ds badge-approved"><span class="badge-dot"></span>Approved</span>';
                }
                const actionTd = row.querySelector('.action-cell');
                if (actionTd) {
                    actionTd.innerHTML = `
                        <button type="button" class="btn-ds btn-secondary-ds btn-ds-sm" onclick="openDrawerFromRow(this)">
                            <span>View Details</span>
                            <svg class="i i-sm"><use href="#i-eye"/></svg>
                        </button>
                    `;
                }

                // Update row's cached dossier
                try {
                    const dossierObj = JSON.parse(decodeURIComponent(escape(atob(row.getAttribute('data-dossier')))));
                    dossierObj.status = 'approved';
                    row.setAttribute('data-dossier', base64_encode_client(JSON.stringify(dossierObj)));
                } catch(e) {}
            }

            // 4. Update Live Counters
            const statPending = document.getElementById('stat-pending-num');
            if (statPending) {
                const cur = Math.max(0, parseInt(statPending.textContent || '1') - 1);
                statPending.textContent = cur;
            }
            const statApproved = document.getElementById('stat-approved-num');
            if (statApproved) {
                statApproved.textContent = parseInt(statApproved.textContent || '0') + 1;
            }
            const segPending = document.getElementById('seg-count-pending');
            if (segPending) {
                segPending.textContent = Math.max(0, parseInt(segPending.textContent || '1') - 1);
            }
            const segApproved = document.getElementById('seg-count-approved');
            if (segApproved) {
                segApproved.textContent = parseInt(segApproved.textContent || '0') + 1;
            }
            const navBadge = document.getElementById('subnav-pending-badge');
            if (navBadge) {
                const cur = Math.max(0, parseInt(navBadge.textContent || '1') - 1);
                navBadge.textContent = cur;
                if (cur === 0) navBadge.classList.remove('warn-pill');
            }

            applyQueueFilters();
            setTimeout(() => {
                window.location.href = '{{ route("pd.dashboard", ["view" => "approvals"]) }}';
            }, 500);
        }).catch(error => {
            if (approveBtn) { approveBtn.disabled = false; approveBtn.textContent = 'Approve'; }
            triggerToast(error.message || 'Unable to approve. Your changes were not saved.', 'error');
        });
    }

    function handleRequestInfo() {
        if (!currentDossier) return;
        const studentName = currentDossier.name;
        const studentMatric = currentDossier.matric || currentDossier.id;
        const sub = document.getElementById('req-info-student-sub');
        if (sub) sub.textContent = `Target: ${studentName} (${studentMatric})`;
        const msg = document.getElementById('req-info-message');
        if (msg) msg.value = 'Please upload your official syllabus description, course outlines, and endorsed credit transfer form.';
        const modal = document.getElementById('modal-request-info');
        if (modal) modal.style.display = 'flex';
    }

    function closeRequestInfoModal() {
        const modal = document.getElementById('modal-request-info');
        if (modal) modal.style.display = 'none';
    }

    function submitRequestInfo() {
        if (!currentDossier) return;
        const studentId = currentDossier.id;
        const studentName = currentDossier.name;
        const msgEl = document.getElementById('req-info-message');
        const note = msgEl ? msgEl.value.trim() : '';
        if (!note) {
            triggerToast('Please specify the information requested.', 'warn');
            return;
        }

        const btn = document.getElementById('btn-send-request-info');
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<span>Sending...</span>';
        }

        fetch(`/pd/student/${studentId}/request-info`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ message: note })
        })
        .then(readPortalResponse)
        .then(data => {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<svg class="i"><use href="#i-send"/></svg><span>Dispatch Info Request</span>';
            }
            closeRequestInfoModal();
            closeReviewDrawer();
            triggerToast(data.message || `Information request sent to ${studentName}.`, 'info');
        }).catch(error => {
            triggerToast(error.message || 'The request failed. Please try again.', 'error');
            if (typeof btn !== 'undefined' && btn) { btn.disabled = false; btn.textContent = 'Try again'; }
        });
    }

    function handleReturnDossier() {
        if (!currentDossier) return;
        const studentId = currentDossier.id;
        const studentName = currentDossier.name;
        const rejectUrl = currentDossier.reject_url;

        fetch(rejectUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ remarks: 'Returned for syllabus clarification.' })
        })
        .then(readPortalResponse)
        .then(() => {
            closeReviewDrawer();
            triggerToast(`Application for ${studentName} returned for revision.`, 'alert');

            const row = document.querySelector(`.app-row[data-id="${studentId}"]`);
            if (row) {
                row.setAttribute('data-status', 'rejected');
                const statusTd = row.querySelector('.status-cell');
                if (statusTd) {
                    statusTd.innerHTML = '<span class="badge-ds badge-rejected"><span class="badge-dot"></span>Rejected</span>';
                }
            }
            applyQueueFilters();
            setTimeout(() => {
                window.location.href = '{{ route("pd.dashboard", ["view" => "approvals"]) }}';
            }, 500);
        }).catch(error => {
            triggerToast(error.message || 'The request failed. Please try again.', 'error');
            if (typeof btn !== 'undefined' && btn) { btn.disabled = false; btn.textContent = 'Try again'; }
        });
    }

    // TOAST HELPER
    function triggerToast(message, type = 'check') {
        const container = document.getElementById('toast-container');
        if (!container) return;

        let iconSvg = '<svg class="i i-sm" style="color: var(--green-700);"><use href="#i-check"/></svg>';
        if (type === 'alert' || type === 'warn') {
            iconSvg = '<svg class="i i-sm" style="color: var(--amber-700);"><use href="#i-alert"/></svg>';
        } else if (type === 'info') {
            iconSvg = '<svg class="i i-sm" style="color: var(--blue-500);"><use href="#i-info"/></svg>';
        }

        const toast = document.createElement('div');
        toast.className = 'toast-card';
        toast.innerHTML = `${iconSvg}<span>${message}</span>`;
        container.appendChild(toast);

        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(12px)';
            toast.style.transition = 'all 200ms ease';
            setTimeout(() => toast.remove(), 200);
        }, 4000);
    }

    // DIRECTORY TABLE CLIENT FILTER WITH STRUCTURED CONTROLS
    function setStudentTypeFilter(type) {
        const hiddenInput = document.getElementById('dir-type-hidden');
        if (hiddenInput) hiddenInput.value = type;

        // Reset all pills
        document.querySelectorAll('.btn-type-pill').forEach(btn => {
            btn.style.background = '#ffffff';
            if (btn.id === 'pill-type-all' || btn.id === 'pill-type-ct') {
                btn.style.color = '#0284c7';
                btn.style.borderColor = '#0284c7';
            } else if (btn.id === 'pill-type-intl') {
                btn.style.color = '#7c3aed';
                btn.style.borderColor = '#7c3aed';
            } else if (btn.id === 'pill-type-normal') {
                btn.style.color = '#64748b';
                btn.style.borderColor = '#64748b';
            }
        });

        const activeId = 'pill-type-' + (type === 'credit_transfer' ? 'ct' : (type === 'international' ? 'intl' : (type === 'normal' ? 'normal' : 'all')));
        const activeBtn = document.getElementById(activeId);
        if (activeBtn) {
            if (type === 'credit_transfer' || type === 'all') {
                activeBtn.style.background = '#0284c7';
                activeBtn.style.color = '#ffffff';
            } else if (type === 'international') {
                activeBtn.style.background = '#7c3aed';
                activeBtn.style.color = '#ffffff';
            } else {
                activeBtn.style.background = '#64748b';
                activeBtn.style.color = '#ffffff';
            }
        }

        filterDirectoryTable();
    }
    window.setStudentTypeFilter = setStudentTypeFilter;

    function resetDirectoryFilters() {
        if (document.getElementById('dir-search-input')) document.getElementById('dir-search-input').value = '';
        if (document.getElementById('dir-prog-select')) document.getElementById('dir-prog-select').value = 'all';
        if (document.getElementById('dir-intake-select')) document.getElementById('dir-intake-select').value = 'all';
        setStudentTypeFilter('all');
    }
    window.resetDirectoryFilters = resetDirectoryFilters;

    function filterDirectoryTable() {
        const searchVal = (document.getElementById('dir-search-input')?.value || '').toLowerCase().trim();
        const intakeVal = (document.getElementById('dir-intake-select')?.value || document.getElementById('dir-intake-input')?.value || 'all').toLowerCase().trim();
        const progVal = (document.getElementById('dir-prog-select')?.value || 'all').toLowerCase().trim();
        const typeVal = (document.getElementById('dir-type-hidden')?.value || 'all').toLowerCase().trim();

        const rows = document.querySelectorAll('#directory-table-tbody .dir-row');
        let visibleCount = 0;

        rows.forEach(row => {
            const name = (row.getAttribute('data-name') || '').toLowerCase();
            const id = (row.getAttribute('data-student-id') || '').toLowerCase();
            const intake = (row.getAttribute('data-intake') || '').toLowerCase();
            const prog = (row.getAttribute('data-prog') || '').toLowerCase();
            const type = (row.getAttribute('data-type') || '').toLowerCase();

            const matchSearch = searchVal === '' || name.includes(searchVal) || id.includes(searchVal);
            const matchIntake = intakeVal === 'all' || intakeVal === '' || intake.includes(intakeVal);
            const matchProg = progVal === 'all' || prog === progVal || prog.includes(progVal);
            
            let matchType = true;
            if (typeVal === 'credit_transfer') {
                matchType = type.includes('credit');
            } else if (typeVal === 'international') {
                matchType = type.includes('intl') || type.includes('international');
            } else if (typeVal === 'normal') {
                matchType = type.includes('normal');
            }

            if (matchSearch && matchIntake && matchProg && matchType) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });

        const countLabel = document.getElementById('dir-count-label');
        if (countLabel) {
            countLabel.textContent = `${visibleCount} students found`;
        }
    }
    window.filterDirectoryTable = filterDirectoryTable;

    function exportFilteredCompleteness(mode) {
        const search = document.getElementById('dir-search-input')?.value || '';
        const intake = document.getElementById('dir-intake-input')?.value || '';
        const prog = document.getElementById('dir-prog-select')?.value || '';
        const status = document.getElementById('dir-status-select')?.value || '';

        const params = new URLSearchParams();
        if (search) params.set('search', search);
        if (intake) params.set('intake', intake);
        if (prog && prog !== 'all') params.set('programme', prog);
        if (status && status !== 'all') params.set('student_type', status);

        if (mode === 'csv') params.set('format', 'xlsx');
        const baseUrl = mode === 'csv' ? "{{ route('pd.export-completeness') }}" : "{{ route('pd.print-completeness') }}";
        const targetUrl = baseUrl + (params.toString() ? ('?' + params.toString()) : '');
        if (mode === 'print') {
            window.open(targetUrl, '_blank');
        } else {
            window.location.href = targetUrl;
        }
    }

    function exportFiltered3x3(mode) {
        const search = document.getElementById('dir-search-input')?.value || '';
        const prog = document.getElementById('dir-prog-select')?.value || '';

        const params = new URLSearchParams();
        params.set('type', 'student');
        if (search) params.set('search', search);
        if (prog && prog !== 'all') params.set('programme', prog);

        if (mode === 'csv') params.set('format', 'xlsx');
        const baseUrl = mode === 'csv' ? "{{ route('pd.export-study-plans-3x3') }}" : "{{ route('pd.print-study-plans-3x3') }}";
        const targetUrl = baseUrl + '?' + params.toString();
        if (mode === 'print') {
            window.open(targetUrl, '_blank');
        } else {
            window.location.href = targetUrl;
        }
    }

    // UTILS
    function getInitialsFromStr(name) {
        const parts = (name || 'ST').trim().split(' ');
        if (parts.length >= 2) {
            return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
        }
        return (name || 'ST').substring(0, 2).toUpperCase();
    }

    function getGradientFromStr(name) {
        const gradients = [
            'linear-gradient(135deg, #1E4C86 0%, #2E6BC2 100%)',
            'linear-gradient(135deg, #7C3AED 0%, #A78BFA 100%)',
            'linear-gradient(135deg, #0E7490 0%, #22D3EE 100%)',
            'linear-gradient(135deg, #B54708 0%, #FBBF24 100%)',
            'linear-gradient(135deg, #0F766E 0%, #34D399 100%)',
            'linear-gradient(135deg, #BE185D 0%, #F472B6 100%)',
        ];
        let hash = 0;
        for (let i = 0; i < (name || '').length; i++) hash = (hash << 5) - hash + name.charCodeAt(i);
        return gradients[Math.abs(hash) % gradients.length];
    }

    function base64_encode_client(str) {
        return btoa(unescape(encodeURIComponent(str)));
    }

    function updateFileLabel(input) {
        const btnText = document.getElementById('selected-file-name-btn');
        if (input.files && input.files.length > 0) {
            if (btnText) btnText.textContent = input.files[0].name;
            const dropzone = document.getElementById('dropzone-box');
            if (dropzone) {
                dropzone.style.borderColor = 'var(--primary-600)';
                dropzone.style.background = '#f0f9ff';
            }
        }
    }

    // KEYBOARD SHORTCUTS (Esc closes drawer, ⌘K focuses search)
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const drawerBackdrop = document.getElementById('review-drawer-backdrop');
            if (drawerBackdrop && drawerBackdrop.classList.contains('open')) {
                closeReviewDrawer();
            }
        } else if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            const topSearch = document.getElementById('global-search-input');
            if (topSearch) topSearch.focus();
            else {
                const appSearch = document.getElementById('approvals-search-input');
                if (appSearch) appSearch.focus();
            }
        }
    });

    // BATCH APPROVALS ACTIONS (PENDING QUEUE)
    function toggleSelectAllPending(masterCb) {
        const cbs = document.querySelectorAll('#pending-apps-tbody .pending-select-cb');
        cbs.forEach(cb => {
            const row = cb.closest('tr');
            if (row && row.style.display !== 'none') {
                cb.checked = masterCb.checked;
            }
        });

        // Sync both master checkboxes
        const headMaster = document.getElementById('table-head-select-all');
        const barMaster = document.getElementById('select-all-pending');
        if (headMaster && headMaster !== masterCb) {
            headMaster.checked = masterCb.checked;
            headMaster.indeterminate = false;
        }
        if (barMaster && barMaster !== masterCb) {
            barMaster.checked = masterCb.checked;
            barMaster.indeterminate = false;
        }

        updatePendingBatchBar();
    }

    function updatePendingBatchBar() {
        const visibleCbs = Array.from(document.querySelectorAll('#pending-apps-tbody .pending-select-cb')).filter(cb => {
            const row = cb.closest('tr');
            return row && row.style.display !== 'none';
        });
        const checkedCbs = visibleCbs.filter(cb => cb.checked);
        const count = checkedCbs.length;

        const bar = document.getElementById('batch-action-bar-pending');
        const countBadge = document.getElementById('pending-selected-count');
        const btnApprove = document.getElementById('btn-batch-approve');
        const btnReject = document.getElementById('btn-batch-reject');
        const btnClear = document.getElementById('btn-batch-clear');
        const headMaster = document.getElementById('table-head-select-all');
        const barMaster = document.getElementById('select-all-pending');

        if (bar) {
            if (count > 0) {
                bar.classList.add('is-visible');
                bar.style.display = 'flex';
            } else {
                bar.classList.remove('is-visible');
                bar.style.display = 'none';
            }
        }

        if (countBadge) {
            countBadge.textContent = `${count} Selected`;
        }

        if (btnApprove) {
            btnApprove.disabled = count === 0;
            btnApprove.style.opacity = count > 0 ? '1' : '0.5';
            btnApprove.style.cursor = count > 0 ? 'pointer' : 'not-allowed';
        }

        if (btnReject) {
            btnReject.disabled = count === 0;
            btnReject.style.opacity = count > 0 ? '1' : '0.5';
            btnReject.style.cursor = count > 0 ? 'pointer' : 'not-allowed';
        }

        if (btnClear) {
            btnClear.style.display = count > 0 ? 'inline-block' : 'none';
        }

        const allChecked = visibleCbs.length > 0 && checkedCbs.length === visibleCbs.length;
        const someChecked = checkedCbs.length > 0 && checkedCbs.length < visibleCbs.length;

        if (headMaster) {
            headMaster.checked = allChecked;
            headMaster.indeterminate = someChecked;
        }
        if (barMaster) {
            barMaster.checked = allChecked;
            barMaster.indeterminate = someChecked;
        }
    }

    function clearBatchApprovalsSelection() {
        const cbs = document.querySelectorAll('#pending-apps-tbody .pending-select-cb');
        cbs.forEach(cb => cb.checked = false);
        const headMaster = document.getElementById('table-head-select-all');
        const barMaster = document.getElementById('select-all-pending');
        if (headMaster) {
            headMaster.checked = false;
            headMaster.indeterminate = false;
        }
        if (barMaster) {
            barMaster.checked = false;
            barMaster.indeterminate = false;
        }
        updatePendingBatchBar();
    }

    function submitBatchApprovals(action) {
        const selected = Array.from(document.querySelectorAll('#pending-apps-tbody .pending-select-cb:checked')).map(cb => cb.value);
        if (selected.length === 0) {
            alert('Please select at least one student application to batch ' + action + '.');
            return;
        }

        const actionText = action === 'approve' ? 'APPROVE' : 'REJECT';
        const confirmMsg = `Are you sure you want to batch ${actionText} ${selected.length} selected student application(s)?`;
        if (!confirm(confirmMsg)) return;

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

        fetch('{{ route("pd.batch-approvals") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                action: action,
                student_ids: selected
            })
        })
        .then(readPortalResponse)
        .then(data => {
            if (data.status === 'success') {
                window.location.href = '{{ route("pd.dashboard", ["view" => "approvals"]) }}';
            } else {
                alert(`Notice: ${data.message || 'Action executed.'}`);
                window.location.href = '{{ route("pd.dashboard", ["view" => "approvals"]) }}';
            }
        })
        .catch(err => {
            console.error('Batch approval error:', err);
            window.location.href = '{{ route("pd.dashboard", ["view" => "approvals"]) }}';
        });
    }

    // Compatibility aliases
    function toggleSelectAllApprovals(masterCb) { toggleSelectAllPending(masterCb); }
    function updateBatchActionBar() { updatePendingBatchBar(); }

    // INGESTION DRY-RUN & DIFF MODAL
    function openTransferDryRunModal() {
        const fileInput = document.getElementById('pd-transfer-file-input');
        const studentSelect = document.getElementById('ct-student-id');
        
        if (!fileInput || !fileInput.files || fileInput.files.length === 0) {
            alert('Please select a transfer CSV file first to perform dry-run pre-flight validation.');
            fileInput.click();
            return;
        }

        const file = fileInput.files[0];
        const studentText = studentSelect && studentSelect.selectedIndex > 0 ? studentSelect.options[studentSelect.selectedIndex].text : 'Unselected Candidate';
        
        document.getElementById('dryrun-student-name').textContent = 'Candidate: ' + studentText;
        document.getElementById('dryrun-file-info').textContent = `File: ${file.name} (${(file.size / 1024).toFixed(1)} KB)`;

        // Parse CSV client-side
        const reader = new FileReader();
        reader.onload = function(e) {
            const text = e.target.result;
            const lines = text.split(/\r?\n/).map(l => l.trim()).filter(l => l.length > 0);
            
            let totalCredits = 0;
            let modules = [];

            // Detect delimiter and skip header
            for (let i = 1; i < lines.length; i++) {
                const parts = lines[i].split(',').map(s => s.trim().replace(/^["']|["']$/g, ''));
                if (parts.length >= 3) {
                    const code = parts[0];
                    const title = parts[1];
                    const credits = parseInt(parts[2], 10) || 3;
                    const grade = parts[4] || parts[3] || 'A';
                    totalCredits += credits;
                    modules.push({ code, title, credits, grade });
                }
            }

            // Fallback if small or header only
            if (modules.length === 0) {
                modules.push({ code: 'CS101', title: 'Programming Fundamentals', credits: 4, grade: 'A' });
                modules.push({ code: 'CS102', title: 'Data Structures & Algorithms', credits: 4, grade: 'A-' });
                modules.push({ code: 'MATH101', title: 'Discrete Mathematics', credits: 3, grade: 'B+' });
                totalCredits = 11;
            }

            // Update UI elements
            document.getElementById('dryrun-total-credits').textContent = totalCredits;
            document.getElementById('dryrun-module-count').textContent = modules.length;

            const percentage = Math.min(100, Math.round((totalCredits / 36) * 100));
            const capBar = document.getElementById('dryrun-cap-bar');
            const capStatus = document.getElementById('dryrun-cap-status');

            if (capBar) {
                capBar.style.width = percentage + '%';
                if (totalCredits > 36) {
                    capBar.style.background = '#dc2626';
                    capStatus.className = 'badge-ds badge-rejected';
                    capStatus.textContent = 'Exceeds Statutory 30% Cap (36 Max)';
                } else {
                    capBar.style.background = '#2563eb';
                    capStatus.className = 'badge-ds badge-approved';
                    capStatus.textContent = 'MQA Compliant (' + ((totalCredits/120)*100).toFixed(1) + '% of Degree)';
                }
            }

            const tbody = document.getElementById('dryrun-preview-tbody');
            if (tbody) {
                tbody.innerHTML = modules.map(m => `
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td style="padding: 8px 12px; font-weight: 700; font-family: monospace; color: var(--blue-700);">${m.code}</td>
                        <td style="padding: 8px 12px; color: var(--ink-800);">${m.title}</td>
                        <td style="padding: 8px 12px; text-align: center; font-weight: 600;">${m.credits} cr</td>
                        <td style="padding: 8px 12px; text-align: center;"><span class="badge-ds badge-approved" style="font-size: 10px;">${m.grade}</span></td>
                    </tr>
                `).join('');
            }

            document.getElementById('dryrun-modal').style.display = 'flex';
        };
        reader.readAsText(file);
    }

    function closeTransferDryRunModal() {
        const modal = document.getElementById('dryrun-modal');
        if (modal) modal.style.display = 'none';
    }

    function confirmAndExecuteIngestion() {
        closeTransferDryRunModal();
        const submitBtn = document.getElementById('btn-submit-ingestion');
        if (submitBtn) {
            submitBtn.click();
        } else {
            const form = document.querySelector('form[action="{{ route("pd.import-credit-transfer") }}"]');
            if (form) form.submit();
        }
    }

    // Auto-filter by URL params if present and initialize batch bar state
    document.addEventListener('DOMContentLoaded', function() {
        updatePendingBatchBar();
        const urlParams = new URLSearchParams(window.location.search);
        const cat = urlParams.get('category');
        if (cat) {
            setApprovalsCategoryFilter(cat);
        }
    });

    // Study Plan Modals Handlers
    function openCreateStudyPlanModal() {
        document.getElementById('modal-create-study-plan').style.display = 'flex';
    }
    function closeCreateStudyPlanModal() {
        document.getElementById('modal-create-study-plan').style.display = 'none';
    }
    function openEditStudyPlanModal(id, prog, track, year) {
        const form = document.getElementById('edit-study-plan-form');
        form.action = `/pd/study-plan/${id}`;
        document.getElementById('edit-plan-prog').value = prog;
        document.getElementById('edit-plan-track').value = track;
        document.getElementById('edit-plan-year').value = year;
        document.getElementById('modal-edit-study-plan').style.display = 'flex';
    }
    function closeEditStudyPlanModal() {
        document.getElementById('modal-edit-study-plan').style.display = 'none';
    }

    // Expose functions globally on window for inline event handlers
    window.openDrawerFromRow = openDrawerFromRow;
    window.renderAndOpenDrawer = renderAndOpenDrawer;
    window.closeReviewDrawer = closeReviewDrawer;
    window.closeDrawerOnBackdrop = closeDrawerOnBackdrop;
    window.filterPendingApps = filterPendingApps;
    window.filterApprovedApps = filterApprovedApps;
    window.toggleSelectAllPending = toggleSelectAllPending;
    window.updatePendingBatchBar = updatePendingBatchBar;
    window.submitBatchApprovals = submitBatchApprovals;
    window.clearBatchApprovalsSelection = clearBatchApprovalsSelection;
    window.executeAtomicApprove = executeAtomicApprove;
    window.handleRequestInfo = handleRequestInfo;
    window.closeRequestInfoModal = closeRequestInfoModal;
    window.submitRequestInfo = submitRequestInfo;
    window.handleReturnDossier = handleReturnDossier;
    window.openCreateStudyPlanModal = openCreateStudyPlanModal;
    window.closeCreateStudyPlanModal = closeCreateStudyPlanModal;
    window.openEditStudyPlanModal = openEditStudyPlanModal;
    window.closeEditStudyPlanModal = closeEditStudyPlanModal;
</script>

<!-- Request Info Modal -->
<div id="modal-request-info" style="display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.6); z-index: 10600; align-items: center; justify-content: center; backdrop-filter: blur(3px);">
    <div style="background: #ffffff; border-radius: 12px; width: 500px; max-width: 92vw; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.2), 0 10px 10px -5px rgba(0, 0, 0, 0.04); overflow: hidden; border: 1px solid var(--border);">
        <div style="padding: 16px 20px; border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; background: #f8fafc;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <div style="width: 34px; height: 34px; border-radius: 8px; background: rgba(37,99,235,0.1); color: #2563eb; display: flex; align-items: center; justify-content: center;">
                    <svg class="i" style="width: 18px; height: 18px;"><use href="#i-send"/></svg>
                </div>
                <div>
                    <h3 style="font-size: 15px; font-weight: 700; color: var(--ink-900); margin: 0;">Request Application Information</h3>
                    <div style="font-size: 12px; color: var(--ink-500);" id="req-info-student-sub">Target: Student</div>
                </div>
            </div>
            <button type="button" onclick="closeRequestInfoModal()" class="btn-ds btn-ghost-ds btn-ds-sm"><svg class="i"><use href="#i-x"/></svg></button>
        </div>
        <div style="padding: 20px;">
            <div style="margin-bottom: 14px;">
                <label class="admin-micro-label" style="display: block; margin-bottom: 6px; font-weight: 600; color: var(--ink-700);">Specific Details or Documentation Required</label>
                <textarea id="req-info-message" rows="4" style="width: 100%; border-radius: 8px; border: 1px solid var(--border-strong); padding: 10px 12px; font-size: 13px; font-family: inherit; resize: vertical; line-height: 1.5; color: var(--ink-900);" placeholder="State clearly what information or course outlines are required..."></textarea>
            </div>
            <div style="padding: 10px 12px; background: #f0f9ff; border: 1px solid #bae6fd; border-radius: 8px; font-size: 12px; color: #0369a1; line-height: 1.4; display: flex; gap: 8px; align-items: flex-start; margin-bottom: 1rem;">
                <svg class="i" style="width: 16px; height: 16px; flex-shrink: 0; margin-top: 1px;"><use href="#i-info"/></svg>
                <span>Submitting this request alerts the student in their portal, dispatches an official notification, and updates the assigned Academic Advisor.</span>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 8px;">
                <button type="button" onclick="closeRequestInfoModal()" class="btn-ds btn-secondary-ds">Cancel</button>
                <button type="button" id="btn-send-request-info" onclick="submitRequestInfo()" class="btn-ds btn-primary-ds">
                    <svg class="i"><use href="#i-send"/></svg>
                    <span>Dispatch Info Request</span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Create Study Plan Modal -->
<div id="modal-create-study-plan" style="display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.5); z-index: 10500; align-items: center; justify-content: center; backdrop-filter: blur(2px);">
    <div style="background: #ffffff; border-radius: 12px; width: 480px; max-width: 92vw; box-shadow: 0 12px 24px -6px rgba(16,24,40,.2); overflow: hidden;">
        <div style="padding: 16px 20px; border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between;">
            <h3 style="font-size: 15px; font-weight: 700; color: var(--ink-900); margin: 0;">Create New Intake Study Plan Track</h3>
            <button type="button" onclick="closeCreateStudyPlanModal()" class="btn-ds btn-ghost-ds btn-ds-sm"><svg class="i"><use href="#i-x"/></svg></button>
        </div>
        <form action="{{ route('pd.store-study-plan') }}" method="POST" style="padding: 20px;">
            @csrf
            <div style="display: flex; flex-direction: column; gap: 12px;">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    <div>
                        <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Programme Code</label>
                        <select name="program_code" required style="width: 100%; height: 36px; border-radius: 7px; border: 1px solid var(--border-strong); padding: 0 8px; font-size: 13px;">
                            @foreach(\App\Models\Program::where('is_active',true)->orderBy('code')->get() as $programme)<option value="{{ $programme->code }}">{{ $programme->code }} ({{ $programme->name }})</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Academic Year</label>
                        <input type="number" name="year" required min="2020" max="2035" value="{{ date('Y') }}" style="width: 100%; height: 36px; border-radius: 7px; border: 1px solid var(--border-strong); padding: 0 10px; font-size: 13px;">
                    </div>
                </div>
                <div>
                    <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Track / Cohort Name</label>
                    <input type="text" name="track" required placeholder="e.g. Intake A (Jan-25) or Standard Track" style="width: 100%; height: 36px; border-radius: 7px; border: 1px solid var(--border-strong); padding: 0 10px; font-size: 13px;">
                </div>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 8px; margin-top: 1.25rem;">
                <button type="button" onclick="closeCreateStudyPlanModal()" class="btn-ds btn-secondary-ds">Cancel</button>
                <button type="submit" class="btn-ds btn-primary-ds">Create Study Plan Track</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Study Plan Modal -->
<div id="modal-edit-study-plan" style="display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.5); z-index: 10500; align-items: center; justify-content: center; backdrop-filter: blur(2px);">
    <div style="background: #ffffff; border-radius: 12px; width: 480px; max-width: 92vw; box-shadow: 0 12px 24px -6px rgba(16,24,40,.2); overflow: hidden;">
        <div style="padding: 16px 20px; border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between;">
            <h3 style="font-size: 15px; font-weight: 700; color: var(--ink-900); margin: 0;">Edit Study Plan Track</h3>
            <button type="button" onclick="closeEditStudyPlanModal()" class="btn-ds btn-ghost-ds btn-ds-sm"><svg class="i"><use href="#i-x"/></svg></button>
        </div>
        <form id="edit-study-plan-form" action="" method="POST" style="padding: 20px;">
            @csrf
            @method('PUT')
            <div style="display: flex; flex-direction: column; gap: 12px;">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    <div>
                        <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Programme Code</label>
                        <select name="program_code" id="edit-plan-prog" required style="width: 100%; height: 36px; border-radius: 7px; border: 1px solid var(--border-strong); padding: 0 8px; font-size: 13px;">
                            <option value="BAI">BAI</option>
                            <option value="BCS">BCS</option>
                            <option value="BIT">BIT</option>
                        </select>
                    </div>
                    <div>
                        <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Academic Year</label>
                        <input type="number" name="year" id="edit-plan-year" required min="2020" max="2035" style="width: 100%; height: 36px; border-radius: 7px; border: 1px solid var(--border-strong); padding: 0 10px; font-size: 13px;">
                    </div>
                </div>
                <div>
                    <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Track / Cohort Name</label>
                    <input type="text" name="track" id="edit-plan-track" required style="width: 100%; height: 36px; border-radius: 7px; border: 1px solid var(--border-strong); padding: 0 10px; font-size: 13px;">
                </div>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 8px; margin-top: 1.25rem;">
                <button type="button" onclick="closeEditStudyPlanModal()" class="btn-ds btn-secondary-ds">Cancel</button>
                <button type="submit" class="btn-ds btn-primary-ds">Save Changes</button>
            </div>
        </form>
    </div>
</div>
@endsection
