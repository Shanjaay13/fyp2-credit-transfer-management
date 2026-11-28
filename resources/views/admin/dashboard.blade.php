@extends('layouts.app')

@section('title', 'System Administration Console')

@section('content')
<link rel="stylesheet" href="{{asset('css/admin-workspace.css')}}?v=20261125">
<script src="{{asset('js/admin-workspace.js')}}?v=20261125" defer></script>
@php
    $currentView = request('view', 'overview');
    $currentTab = request('tab', '');

    // Map legacy or subnav views to the 4 primary screens + tabs
    if (in_array($currentView, ['overview'])) {
        $activeScreen = 'overview';
    } elseif (in_array($currentView, ['students', 'roster', 'transfer'])) {
        $activeScreen = 'students';
        if (empty($currentTab)) {
            $currentTab = ($currentView === 'roster' ? 'roster' : ($currentView === 'transfer' ? 'ct' : 'profiles'));
        }
    } elseif (in_array($currentView, ['staff', 'users'])) {
        $activeScreen = 'staff';
    } elseif (in_array($currentView, ['curriculum', 'modules', 'courses'])) {
        $activeScreen = 'curriculum';
    } elseif (in_array($currentView, ['compliance', 'regulations', 'logs', 'database', 'system'])) {
        $activeScreen = 'compliance';
        if (empty($currentTab)) {
            $currentTab = ($currentView === 'logs' ? 'audit' : ($currentView === 'database' ? 'db' : 'regs'));
        }
    } else {
        $activeScreen = 'overview';
    }

    if ($activeScreen === 'students' && empty($currentTab)) {
        $currentTab = 'profiles';
    }
    if ($activeScreen === 'compliance' && empty($currentTab)) {
        $currentTab = 'regs';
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

    // Category Grouping for Students Directory
    $ctStudents = $students->filter(fn($u) => str_contains(strtolower($u->student_type ?? ''), 'credit') || $u->special_status_id == 1 || $u->credit_transfer_file);
    $intlStudents = $students->filter(fn($u) => (str_contains(strtolower($u->student_type ?? ''), 'international') || $u->special_status_id == 2) && !in_array($u->id, $ctStudents->pluck('id')->toArray()));
    $exStudents = $students->filter(fn($u) => (str_contains(strtolower($u->student_type ?? ''), 'exchange') || $u->special_status_id == 3) && !in_array($u->id, $ctStudents->pluck('id')->merge($intlStudents->pluck('id'))->toArray()));
    $deStudents = $students->filter(fn($u) => (str_contains(strtolower($u->student_type ?? ''), 'direct') || $u->special_status_id == 4) && !in_array($u->id, $ctStudents->pluck('id')->merge($intlStudents->pluck('id'))->merge($exStudents->pluck('id'))->toArray()));
    $normalStudents = $students->filter(fn($u) => !in_array($u->id, $ctStudents->pluck('id')->merge($intlStudents->pluck('id'))->merge($exStudents->pluck('id'))->merge($deStudents->pluck('id'))->toArray()));

    // Pending special status applications
    $pendingApps = $students->filter(fn($u) => $u->isSpecialStatusPending());
@endphp

<!-- INLINE SVG SPRITE (Shared 34 icons + Admin stroke symbols) -->
<svg style="display: none;" xmlns="http://www.w3.org/2000/svg">
    <symbol id="i-shield" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
    </symbol>
    <symbol id="i-shield-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/>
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
    <symbol id="i-file-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><path d="m9 15 2 2 4-4"/>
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
    <symbol id="i-upload" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>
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
    <symbol id="i-trash" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/>
    </symbol>
    <symbol id="i-id" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><line x1="15" y1="8" x2="17" y2="8"/><line x1="15" y1="12" x2="17" y2="12"/><line x1="7" y1="16" x2="17" y2="16"/>
    </symbol>
    <symbol id="i-db" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/>
    </symbol>
    <symbol id="i-list" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/>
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
.admin-page-container {
    max-width: 1440px;
    margin: 0 auto;
    padding: 0.25rem 0.5rem 3.5rem 0.5rem;
}
.admin-eyebrow {
    font-size: 12.5px;
    color: var(--ink-500);
    font-weight: 500;
    margin-bottom: 0.45rem;
    display: flex;
    align-items: center;
    gap: 0.4rem;
}
.admin-page-h1 {
    font-size: 24px;
    font-weight: 700;
    color: var(--ink-900);
    line-height: 1.3;
    margin: 0 0 0.45rem 0;
}
.admin-helper-text {
    font-size: 13.5px;
    color: var(--ink-500);
    margin: 0;
    line-height: 1.55;
}
.admin-micro-label {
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

/* Institutional Subnav Hub Bar */
.admin-subnav-bar {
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
.admin-subnav-link {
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
.admin-subnav-link:hover {
    background: rgba(255, 255, 255, 0.7);
    color: #0f172a;
}
.admin-subnav-link.active {
    background: #ffffff;
    color: #0f172a;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
    border-color: #e2e8f0;
    font-weight: 700;
}
.admin-subnav-link .badge-count {
    font-size: 11px;
    font-weight: 700;
    padding: 0.15rem 0.55rem;
    border-radius: 9999px;
    background: #e2e8f0;
    color: #475569;
}
.badge-count.warn-pill {
    background: #fffbeb !important;
    color: #b45309 !important;
}

/* Tabs */
.tab-bar-ds {
    display: flex;
    align-items: center;
    gap: 2rem;
    border-bottom: 1px solid var(--border);
    padding: 0 24px;
    background: var(--surface);
}
.tab-btn-ds {
    padding: 16px 4px;
    font-size: 13.5px;
    font-weight: 600;
    color: var(--ink-500);
    background: transparent;
    border: none;
    border-bottom: 2px solid transparent;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.15s ease;
}
.tab-btn-ds:hover {
    color: var(--ink-900);
}
.tab-btn-ds.active {
    color: var(--blue-700);
    border-bottom-color: var(--blue-700);
}
.tab-btn-ds .tab-count-pill {
    font-size: 11px;
    padding: 2px 8px;
    border-radius: 9999px;
    background: var(--surface-2);
    border: 1px solid var(--border);
    color: var(--ink-700);
}
.tab-btn-ds.active .tab-count-pill {
    background: var(--blue-100);
    color: var(--blue-700);
    border-color: var(--blue-100);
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
    background: var(--blue-700);
    color: #ffffff;
    box-shadow: 0 1px 2px rgba(16,24,40,.06);
}
.btn-primary-ds:hover {
    background: var(--blue-600);
    color: #ffffff;
}
.btn-secondary-ds {
    background: #ffffff;
    border-color: var(--border-strong);
    color: var(--ink-700);
    box-shadow: 0 1px 2px rgba(16,24,40,.04);
}
.btn-secondary-ds:hover {
    background: var(--surface-2);
    color: var(--ink-900);
}
.btn-ghost-ds {
    background: transparent;
    color: var(--blue-700);
    border: none;
}
.btn-ghost-ds:hover {
    background: var(--blue-50);
}
.btn-danger-ghost-ds {
    background: transparent;
    color: var(--red-700);
    border: 1px solid transparent;
}
.btn-danger-ghost-ds:hover {
    background: var(--red-100);
    border-color: var(--red-100);
}
.btn-ds:focus-visible {
    outline: none;
    box-shadow: 0 0 0 2px #ffffff, 0 0 0 4px var(--blue-500);
}

/* Institutional Cards */
.ds-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 14px;
    box-shadow: 0 1px 2px rgba(16,24,40,.06);
    margin-bottom: 2rem;
    overflow: hidden;
}
.ds-card-head {
    padding: 18px 24px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 1.25rem;
    border-bottom: 1px solid var(--border);
}
.ds-card-title {
    font-size: 15.5px;
    font-weight: 650;
    color: var(--ink-900);
    margin: 0;
    display: flex;
    align-items: center;
    gap: 0.6rem;
}
.ds-card-body {
    padding: 22px 24px 26px;
}

/* Stat Cards (Asymmetric Weighted Grid of 5) */
.stat-grid-5 {
    display: grid;
    grid-template-columns: 1.25fr 1fr 1fr 1.25fr 1fr;
    gap: 1.25rem;
    margin-bottom: 2rem;
}
.stat-card-ds {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 14px;
    padding: 18px 20px;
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
    gap: 0.75rem;
    margin-bottom: 0.75rem;
}
.stat-card-label {
    font-size: 13px;
    font-weight: 600;
    color: var(--ink-700);
}
.stat-card-num-23 {
    font-size: 25px;
    font-weight: 700;
    color: var(--ink-900);
    line-height: 1.1;
    margin-bottom: 0.5rem;
}
.stat-card-footer {
    font-size: 12px;
    color: var(--ink-500);
    line-height: 1.4;
}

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
.badge-pending   { background: var(--amber-100);  color: var(--amber-700); }
.badge-pending .badge-dot { background: var(--amber-700); }
.badge-approved  { background: var(--green-100);  color: var(--green-700); }
.badge-approved .badge-dot { background: var(--green-700); }
.badge-rejected  { background: var(--red-100);    color: var(--red-700); }
.badge-rejected .badge-dot { background: var(--red-700); }
.badge-ct        { background: var(--violet-100); color: var(--violet-700); }
.badge-ct .badge-dot { background: var(--violet-700); }
.badge-exchange  { background: var(--cyan-100);   color: var(--cyan-700); }
.badge-exchange .badge-dot { background: var(--cyan-700); }
.badge-direct    { background: var(--teal-100);   color: var(--teal-700); }
.badge-direct .badge-dot { background: var(--teal-700); }
.badge-neutral   { background: #EEF1F5;           color: var(--ink-700); }
.badge-neutral .badge-dot { background: var(--ink-500); }

/* Live Pulsing Dot Pill */
.live-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 3px 9px;
    border-radius: 9999px;
    font-size: 10.5px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    background: var(--green-100);
    color: var(--green-700);
}
.live-pulse-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: var(--green-700);
    box-shadow: 0 0 0 rgba(6, 118, 71, 0.4);
    animation: pulse 1.8s infinite;
}
@keyframes pulse {
    0% { box-shadow: 0 0 0 0 rgba(6, 118, 71, 0.6); }
    70% { box-shadow: 0 0 0 6px rgba(6, 118, 71, 0); }
    100% { box-shadow: 0 0 0 0 rgba(6, 118, 71, 0); }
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

/* Canonical Data Tables */
.ds-table-wrap {
    overflow-x: auto !important;
    width: 100%;
    -webkit-overflow-scrolling: touch;
}
.ds-table {
    width: 100%;
    min-width: 1060px;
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
    white-space: nowrap !important;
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

/* Category Group Header Band */
.group-head-band {
    background: var(--surface-2);
    border-top: 1px solid var(--border);
    border-bottom: 1px solid var(--border);
    padding: 10px 20px;
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: var(--ink-700);
    display: flex;
    align-items: center;
    justify-content: space-between;
}

/* Attached Form File Chip */
.file-chip-btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 3px 8px;
    border-radius: 6px;
    font-size: 11.5px;
    font-weight: 600;
    background: var(--green-100);
    color: var(--green-700);
    border: 1px solid rgba(6, 118, 71, 0.2);
    cursor: pointer;
    text-decoration: none;
    transition: all 0.15s ease;
}
.file-chip-btn:hover {
    background: #c3eed6;
}

/* System Integrity Toggle Switch */
.toggle-switch {
    width: 36px;
    height: 20px;
    background: #D0D7E1;
    border-radius: 9999px;
    position: relative;
    cursor: pointer;
    transition: background 0.2s ease;
    border: none;
    padding: 0;
}
.toggle-switch.on {
    background: var(--green-700);
}
.toggle-thumb {
    width: 16px;
    height: 16px;
    background: #ffffff;
    border-radius: 50%;
    position: absolute;
    top: 2px;
    left: 2px;
    transition: transform 0.2s ease;
    box-shadow: 0 1px 3px rgba(0,0,0,0.15);
}
.toggle-switch.on .toggle-thumb {
    transform: translateX(16px);
}
.toggle-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 0;
    border-bottom: 1px solid #EEF1F5;
}
.toggle-row:last-child {
    border-bottom: none;
    padding-bottom: 0;
}

/* Dropzone */
.dropzone-box {
    border: 2px dashed var(--border-strong);
    border-radius: 12px;
    padding: 36px 20px;
    text-align: center;
    background: var(--surface);
    transition: all 0.2s ease;
    cursor: pointer;
}
.dropzone-box:hover, .dropzone-box.dragover {
    border-color: var(--blue-500);
    background: var(--blue-50);
}

/* Tag Chips */
.tag-chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 10px;
    border-radius: 8px;
    background: var(--surface-2);
    border: 1px solid var(--border);
    font-size: 12.5px;
    font-weight: 600;
    color: var(--ink-700);
}
.tag-chip-remove {
    background: transparent;
    border: none;
    color: var(--ink-400);
    cursor: pointer;
    font-size: 14px;
    line-height: 1;
    padding: 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    width: 16px;
    height: 16px;
    transition: color 0.15s ease;
}
.tag-chip-remove:hover {
    color: var(--red-700);
}

/* Drawers */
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

/* Toasts */
.toast-container {
    position: fixed;
    bottom: 24px;
    right: 24px;
    z-index: 11000;
    display: flex;
    flex-direction: column;
    gap: 8px;
    max-width: 380px;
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

/* Responsive */
@media (max-width: 1200px) {
    .stat-grid-5 { grid-template-columns: repeat(2, 1fr); }
    .admin-overview-grid { grid-template-columns: 1fr !important; }
    .compliance-triple-grid { grid-template-columns: 1fr !important; }
}
@media (max-width: 640px) {
    .stat-grid-5 { grid-template-columns: 1fr; }
}
</style>

<div class="admin-page-container">

    <!-- PAGE HEADER BAR -->
    <div style="display: flex; align-items: flex-start; justify-content: space-between; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
        <div>
            <div class="admin-eyebrow">
                <svg class="i i-sm"><use href="#i-shield-check"/></svg>
                <span>System Administration &bull; Academic Portal</span>
            </div>
            @if($activeScreen === 'overview')
                <h1 class="admin-page-h1">Credit transfer overview</h1>
                <p class="admin-helper-text">Platform health, user access controls, and core institutional services.</p>
            @elseif($activeScreen === 'students')
                <h1 class="admin-page-h1">
                    @if($currentTab === 'roster') Bulk Roster Ingestion
                    @elseif($currentTab === 'ct') Credit Transfer Ingestion
                    @else Student Management
                    @endif
                </h1>
                <p class="admin-helper-text">
                    @if($currentTab === 'roster') Ingest CSV rosters with automatic ID collision detection.
                    @elseif($currentTab === 'ct') Upload and parse official credit exemption records.
                    @else Student accounts, special categories, and academic advisor assignments.
                    @endif
                </p>
            @elseif($activeScreen === 'staff')
                <h1 class="admin-page-h1">User Directory & Role Assignments</h1>
                <p class="admin-helper-text">Manage institutional user accounts, faculty staff, students, and specify role authorization privileges.</p>
            @elseif($activeScreen === 'curriculum')
                <h1 class="admin-page-h1">Courses & Module Classification Management</h1>
                <p class="admin-helper-text">Add modules to degree courses and specify MQA graduation classifications for all curriculum modules.</p>
            @elseif($activeScreen === 'compliance')
                <h1 class="admin-page-h1">
                    @if($currentTab === 'audit') System Audit Trail & Logs
                    @elseif($currentTab === 'db') Database Inspector
                    @else Compliance & Regulations
                    @endif
                </h1>
                <p class="admin-helper-text">
                    @if($currentTab === 'audit') Authenticated activity timeline and security audit logs.
                    @elseif($currentTab === 'db') Database table metrics and system integrity controls.
                    @else MQA graduation credit regulations and PLO learning outcome sync.
                    @endif
                </p>
            @endif
        </div>

        <div style="display: flex; align-items: center; gap: 0.6rem; flex-wrap: wrap;">
            @if($activeScreen === 'overview')
                <button type="button" onclick="openAddStaffModal()" class="btn-ds btn-primary-ds">
                    <svg class="i"><use href="#i-user-plus"/></svg>
                    <span>Add Staff</span>
                </button>
            @elseif($activeScreen === 'students')
                <a href="{{ route('admin.dashboard', ['view' => 'students', 'tab' => 'roster']) }}" class="btn-ds btn-secondary-ds">
                    <svg class="i"><use href="#i-upload"/></svg>
                    <span>Roster Ingestion</span>
                </a>
                <button type="button" onclick="openAddStudentModal()" class="btn-ds btn-primary-ds">
                    <svg class="i"><use href="#i-user-plus"/></svg>
                    <span>Add Student</span>
                </button>
            @elseif($activeScreen === 'staff')
                <button type="button" onclick="openAddStaffModal()" class="btn-ds btn-primary-ds">
                    <svg class="i"><use href="#i-user-plus"/></svg>
                    <span>Add Staff Member</span>
                </button>
            @elseif($activeScreen === 'curriculum')
                <a class="btn-ds btn-secondary-ds" href="{{route('curricula.index')}}">Import intake curriculum</a>
                <button type="button" onclick="document.getElementById('card-add-module-form')?.scrollIntoView({behavior: 'smooth'})" class="btn-ds btn-primary-ds">
                    <svg class="i"><use href="#i-plus"/></svg>
                    <span>Add Module to Course</span>
                </button>
            @endif
        </div>
    </div>




    <!-- =================================================================== -->
    <!-- SCREEN 1: CONSOLE OVERVIEW                                          -->
    <!-- =================================================================== -->
    @if($activeScreen === 'overview')
        <!-- 5-Card Stat Row -->
        <div class="stat-grid-5">
            <!-- Active Students -->
            <div class="stat-card-ds">
                <div class="stat-card-top">
                    <div class="stat-card-label">Active Students</div>
                    <div class="icon-tile tile-blue" style="width: 34px; height: 34px;">
                        <svg class="i i-sm"><use href="#i-users"/></svg>
                    </div>
                </div>
                <div class="stat-card-num-23 tabular-nums">{{ $students->count() }}</div>
                <div class="stat-card-footer">{{ $realPloRecordCount }} records system-wide</div>
            </div>

            <!-- Academic Staff -->
            <div class="stat-card-ds">
                <div class="stat-card-top">
                    <div class="stat-card-label">Academic Staff</div>
                    <div class="icon-tile tile-slate" style="width: 34px; height: 34px;">
                        <svg class="i i-sm"><use href="#i-cap"/></svg>
                    </div>
                </div>
                <div class="stat-card-num-23 tabular-nums">{{ $staffMembers->count() }}</div>
                <div class="stat-card-footer">{{ $lecturers->count() }} active academic accounts</div>
            </div>

            <!-- Archived -->
            <div class="stat-card-ds">
                <div class="stat-card-top">
                    <div class="stat-card-label">Archived</div>
                    <div class="icon-tile tile-slate" style="width: 34px; height: 34px;">
                        <svg class="i i-sm"><use href="#i-trash"/></svg>
                    </div>
                </div>
                <div class="stat-card-num-23 tabular-nums" id="stat-softdeleted-count">{{ $trashedStudents->count() }}</div>
                <div class="stat-card-footer">Archived records retained</div>
            </div>

            <!-- PLO Sync Engine -->
            <div class="stat-card-ds">
                <div class="stat-card-top">
                    <div class="stat-card-label">PLO Sync Engine</div>
                    <div class="icon-tile tile-green" style="width: 34px; height: 34px;">
                        <svg class="i i-sm"><use href="#i-refresh"/></svg>
                    </div>
                </div>
                <div class="stat-card-num-23" style="font-size: 18px; color: var(--green-700);">{{ empty($syncStats['warnings']) ? 'Available' : 'Offline' }}</div>
                <div class="stat-card-footer">{{ empty($syncStats['warnings']) ? 'Latest sync completed' : 'Using saved records; external PLO unavailable' }}</div>
            </div>

            <!-- MQA Caps -->
            <div class="stat-card-ds">
                <div class="stat-card-top">
                    <div class="stat-card-label">MQA Caps</div>
                    <div class="icon-tile tile-blue" style="width: 34px; height: 34px;">
                        <svg class="i i-sm"><use href="#i-clipboard"/></svg>
                    </div>
                </div>
                <div class="stat-card-num-23 tabular-nums">{{ $classifications->count() }}</div>
                <div class="stat-card-footer">{{ $classifications->count() }} classification requirements configured</div>
            </div>
        </div>

        <!-- Card: Special Status Applications In Review -->
        <!-- Card: Special Status Applications In Review -->
        <div class="ds-card">
            <div class="ds-card-head">
                <div style="display: flex; align-items: center; gap: 0.6rem;">
                    <h2 class="ds-card-title">Special Status Applications In Review</h2>
                    <span class="badge-ds badge-pending tabular-nums">{{ $pendingApprovalsCount }} pending</span>
                </div>
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div class="card-info-wrap" title="Special status students remain held in pending status until reviewed by the Program Director or Dean.">
                        <span class="material-symbols-outlined card-info-icon">info</span>
                        <span class="card-info-popover">Special status students remain held in pending status until reviewed by the Program Director or Dean.</span>
                    </div>
                    <a href="{{ route('admin.dashboard', ['view' => 'students', 'tab' => 'profiles']) }}" class="btn-ds btn-ghost-ds btn-ds-sm">
                        <span>View Student Directory</span>
                        <svg class="i i-sm"><use href="#i-chevron-right"/></svg>
                    </a>
                </div>
            </div>
            <div class="ds-card-body">
                <div style="display: flex; flex-direction: column; gap: 10px;">
                    @forelse($pendingApps as $app)
                        @php
                            $c = $app->student_type ?: ($app->specialStatus ? $app->specialStatus->name : 'Credit Transfer');
                            $cLower = strtolower($c);
                            $tileClass = str_contains($cLower, 'exchange') ? 'tile-cyan' : (str_contains($cLower, 'direct') ? 'tile-teal' : 'tile-violet');
                            $iconSymbol = str_contains($cLower, 'exchange') ? 'i-globe' : (str_contains($cLower, 'direct') ? 'i-door' : 'i-swap');
                        @endphp
                        <div style="display: flex; align-items: center; justify-content: space-between; padding: 10px 14px; background: var(--surface-2); border: 1px solid var(--border); border-radius: 9px; gap: 1rem;">
                            <div style="display: flex; align-items: center; gap: 12px;">
                                <div class="icon-tile {{ $tileClass }}" style="width: 32px; height: 32px;">
                                    <svg class="i i-sm"><use href="#{{ $iconSymbol }}"/></svg>
                                </div>
                                <div>
                                    <div style="font-size: 13.5px; font-weight: 600; color: var(--ink-900);">{{ $app->name }}</div>
                                    <div class="mono-text" style="font-size: 11.5px; color: var(--ink-400);">{{ $app->student_id }}</div>
                                </div>
                            </div>
                            <div style="display: flex; align-items: center; gap: 12px;">
                                @if(str_contains($cLower, 'exchange'))
                                    <span class="badge-ds badge-exchange"><span class="badge-dot"></span>Exchange</span>
                                @elseif(str_contains($cLower, 'direct'))
                                    <span class="badge-ds badge-direct"><span class="badge-dot"></span>Direct Entry</span>
                                @else
                                    <span class="badge-ds badge-ct"><span class="badge-dot"></span>Credit Transfer</span>
                                @endif
                                <button type="button" onclick="openAdminApplicantDrawer('{{ $app->name }}', '{{ $app->student_id }}', '{{ $c }}', '{{ $app->created_at ? $app->created_at->format('d M Y') : 'Not recorded' }}')" class="btn-ds btn-secondary-ds btn-ds-sm">
                                    <span>View Records</span>
                                    <svg class="i i-sm"><use href="#i-chevron-right"/></svg>
                                </button>
                            </div>
                        </div>
                    @empty
                        <div style="padding: 1.5rem; text-align: center; color: var(--ink-500);">
                            No special status applications currently in review queue.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Grid 1.7fr / 1fr: Recent Students Snapshot + Quick Actions -->
        <div class="admin-overview-grid" style="display: grid; grid-template-columns: 1.7fr 1fr; gap: 1.25rem;">
            <!-- Left: Recent Students Snapshot -->
            <div class="ds-card" style="margin-bottom: 0;">
                <div class="ds-card-head">
                    <div style="display: flex; align-items: center; gap: 0.6rem;">
                        <h2 class="ds-card-title">Recent Students Snapshot</h2>
                        <span class="badge-ds badge-neutral tabular-nums">{{ $students->take(5)->count() }} records</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <div class="card-info-wrap" title="Quick summary of newly registered students and pending profile reviews.">
                            <span class="material-symbols-outlined card-info-icon">info</span>
                            <span class="card-info-popover">Quick summary of newly registered students and pending profile reviews.</span>
                        </div>
                        <a href="{{ route('admin.dashboard', ['view' => 'students', 'tab' => 'profiles']) }}" class="btn-ds btn-ghost-ds btn-ds-sm">
                            <span>View All</span>
                            <svg class="i i-sm"><use href="#i-chevron-right"/></svg>
                        </a>
                    </div>
                </div>
                <div class="ds-table-wrap">
                    <table class="ds-table">
                        <thead>
                            <tr>
                                <th scope="col">Student ID</th>
                                <th scope="col">Name</th>
                                <th scope="col">Programme</th>
                                <th scope="col">Status</th>
                                <th scope="col" style="text-align: right;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($students->take(5) as $st)
                                <tr>
                                    <td class="mono-text" style="font-weight: 600; color: var(--ink-900);">{{ $st->student_id }}</td>
                                    <td>
                                        <div style="font-weight: 500; color: var(--ink-900);">{{ $st->name }}</div>
                                        <div style="font-size: 11px; color: var(--ink-400);">{{ $st->email }}</div>
                                    </td>
                                    <td><span class="badge-ds badge-neutral">{{ $st->program_code ?: 'Not assigned' }}</span></td>
                                    <td>
                                        @if($st->isSpecialStatusPending())
                                            <span class="badge-ds badge-pending"><span class="badge-dot"></span>Provisional</span>
                                        @else
                                            <span class="badge-ds badge-approved"><span class="badge-dot"></span>Active</span>
                                        @endif
                                    </td>
                                    <td style="text-align: right;">
                                        <button type="button" onclick="openStudentDrawer('{{ $st->id }}', '{{ addslashes($st->name) }}', '{{ $st->student_id }}', '{{ $st->email }}', '{{ $st->program_code ?: 'Not assigned' }}', '{{ $st->intake_semester ?: 'Not assigned' }}', '{{ $st->assignedPic ? $st->assignedPic->name : 'Unassigned' }}', '{{ $st->student_type ?? 'Normal' }}', '{{ $st->credit_transfer_status ?? 'None' }}')" class="btn-ds btn-secondary-ds btn-ds-sm">
                                            <span>Inspect</span>
                                            <svg class="i i-sm"><use href="#i-eye"/></svg>
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Right: Quick Actions & System Integrity Toggles -->
            <div class="ds-card" style="margin-bottom: 0;">
                <div class="ds-card-head" style="display: flex; align-items: center; justify-content: space-between;">
                    <h2 class="ds-card-title">Quick Actions</h2>
                    <div class="card-info-wrap" title="Direct shortcuts to register students, recruit academic staff, and audit rosters.">
                        <span class="material-symbols-outlined card-info-icon">info</span>
                        <span class="card-info-popover">Direct shortcuts to register students, recruit academic staff, and audit rosters.</span>
                    </div>
                </div>
                <div class="ds-card-body" style="padding-bottom: 12px;">
                    <div style="display: flex; flex-direction: column; gap: 8px; margin-bottom: 1.25rem;">
                        <button type="button" onclick="openAddStudentModal()" class="btn-ds btn-secondary-ds" style="justify-content: flex-start;">
                            <svg class="i" style="color: var(--blue-700);"><use href="#i-plus"/></svg>
                            <span>Add New Student</span>
                        </button>
                        <button type="button" onclick="openAddStaffModal()" class="btn-ds btn-secondary-ds" style="justify-content: flex-start;">
                            <svg class="i" style="color: var(--blue-700);"><use href="#i-plus"/></svg>
                            <span>Add Academic Staff</span>
                        </button>
                        <a href="{{ route('admin.dashboard', ['view' => 'students', 'tab' => 'roster']) }}" class="btn-ds btn-secondary-ds" style="justify-content: flex-start;">
                            <svg class="i" style="color: var(--blue-700);"><use href="#i-upload"/></svg>
                            <span>Bulk Roster Ingestion</span>
                        </a>
                        <a href="{{ route('admin.dashboard', ['view' => 'compliance', 'tab' => 'regs']) }}" class="btn-ds btn-secondary-ds" style="justify-content: flex-start;">
                            <svg class="i" style="color: var(--blue-700);"><use href="#i-clipboard"/></svg>
                            <span>MQA Credit Regulations</span>
                        </a>
                        <a href="{{ route('admin.dashboard', ['view' => 'compliance', 'tab' => 'db']) }}" class="btn-ds btn-secondary-ds" style="justify-content: flex-start;">
                            <svg class="i" style="color: var(--blue-700);"><use href="#i-db"/></svg>
                            <span>Database Inspector</span>
                        </a>
                    </div>

                    <!-- System Integrity Section -->
                    <div style="border-top: 1px solid var(--border); padding-top: 12px;">
                        <div class="admin-micro-label" style="margin-bottom: 8px;">System Integrity</div>
                        
                        <div class="toggle-row">
                            <div>
                                <div style="font-size: 12.5px; font-weight: 600; color: var(--ink-900);">Duplicate Collision Guard</div>
                                <div style="font-size: 11px; color: var(--ink-500);">Pre-import matric check</div>
                            </div>
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <span class="badge-ds badge-approved" id="toggle-guard-pill"><span class="badge-dot"></span>ON</span>
                                
                            </div>
                        </div>

                        <div class="toggle-row">
                            <div>
                                <div style="font-size: 12.5px; font-weight: 600; color: var(--ink-900);">PLO Sync Engine</div>
                                <div style="font-size: 11px; color: var(--ink-500);">Hourly schedule; server scheduler required</div>
                            </div>
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <span class="badge-ds badge-approved" id="toggle-plo-pill"><span class="badge-dot"></span>Scheduled</span>
                                
                            </div>
                        </div>

                        <div class="toggle-row">
                            <div>
                                <div style="font-size: 12.5px; font-weight: 600; color: var(--ink-900);">Soft-Delete Recovery</div>
                                <div style="font-size: 11px; color: var(--ink-500);">Archive and restore; no automatic purge</div>
                            </div>
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <span class="badge-ds badge-approved" id="toggle-trash-pill"><span class="badge-dot"></span>ON</span>
                                
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif


    <!-- =================================================================== -->
    <!-- SCREEN 2: STUDENT MANAGEMENT (3 Tabs)                               -->
    <!-- =================================================================== -->
    @if($activeScreen === 'students')
        <div class="ds-card status-group-card">
            <!-- Full-Width Tab Bar -->
            <div class="tab-bar-ds" role="tablist">
                <a href="{{ route('admin.dashboard', ['view' => 'students', 'tab' => 'profiles']) }}" class="tab-btn-ds {{ $currentTab === 'profiles' ? 'active' : '' }}" role="tab">
                    <svg class="i i-sm"><use href="#i-users"/></svg>
                    <span>Student Profiles Directory</span>
                    <span class="tab-count-pill">{{ $students->count() }}</span>
                </a>
                <a href="{{ route('admin.dashboard', ['view' => 'students', 'tab' => 'roster']) }}" class="tab-btn-ds {{ $currentTab === 'roster' ? 'active' : '' }}" role="tab">
                    <svg class="i i-sm"><use href="#i-upload"/></svg>
                    <span>Roster Ingestion</span>
                </a>
                <a href="{{ route('admin.dashboard', ['view' => 'students', 'tab' => 'ct']) }}" class="tab-btn-ds {{ $currentTab === 'ct' ? 'active' : '' }}" role="tab">
                    <svg class="i i-sm"><use href="#i-swap"/></svg>
                    <span>Credit Transfer Ingestion</span>
                </a>
            </div>

            <!-- TAB 2.1: STUDENT PROFILES DIRECTORY -->
            @if($currentTab === 'profiles')
                <div class="admin-directory-toolbar">
                    <!-- Category Filter Chips -->
                    <div class="filter-chip-group">
                        <button type="button" class="filter-chip active" data-cat="all" onclick="filterAdminDirectoryCategory('all', this)">
                            <span>All Categories</span>
                            <span class="chip-count">{{ $students->count() }}</span>
                        </button>
                        <button type="button" class="filter-chip" data-cat="credit" onclick="filterAdminDirectoryCategory('credit', this)">
                            <svg class="i i-sm" style="color: #ea580c;"><use href="#i-swap"/></svg>
                            <span>Credit Transfer</span>
                            <span class="chip-count">{{ $ctStudents->count() }}</span>
                        </button>
                        <button type="button" class="filter-chip" data-cat="international" onclick="filterAdminDirectoryCategory('international', this)">
                            <svg class="i i-sm" style="color: #7c3aed;"><use href="#i-globe"/></svg>
                            <span>International</span>
                            <span class="chip-count">{{ $intlStudents->count() }}</span>
                        </button>
                        <button type="button" class="filter-chip" data-cat="exchange" onclick="filterAdminDirectoryCategory('exchange', this)">
                            <svg class="i i-sm" style="color: #0284c7;"><use href="#i-globe"/></svg>
                            <span>Exchange</span>
                            <span class="chip-count">{{ $exStudents->count() }}</span>
                        </button>
                        <button type="button" class="filter-chip" data-cat="direct" onclick="filterAdminDirectoryCategory('direct', this)">
                            <svg class="i i-sm" style="color: #0d9488;"><use href="#i-door"/></svg>
                            <span>Direct Entry</span>
                            <span class="chip-count">{{ $deStudents->count() }}</span>
                        </button>
                        <button type="button" class="filter-chip" data-cat="normal" onclick="filterAdminDirectoryCategory('normal', this)">
                            <svg class="i i-sm" style="color: #16a34a;"><use href="#i-shield-check"/></svg>
                            <span>Normal</span>
                            <span class="chip-count">{{ $normalStudents->count() }}</span>
                        </button>
                    </div>

                    <!-- Search Input -->
                    <div class="admin-directory-search">
                        <input type="text" id="admin-dir-search" aria-label="Search student directory" placeholder="Search name, ID or email…" oninput="filterAdminDirectorySearch(this.value)" onkeydown="if(event.key === 'Enter') { event.preventDefault(); return false; }" style="width: 100%; height: 32px; padding: 0 10px 0 28px; border-radius: 7px; border: 1px solid var(--border-strong); font-size: 12.5px; outline: none;">
                        <svg class="i i-sm" style="position: absolute; left: 8px; top: 9px; color: var(--ink-400); pointer-events: none;"><use href="#i-search"/></svg>
                    </div>
                </div>

                <!-- GROUP 1: Credit Transfer & Advanced Standing (Orange) -->
                <div class="dir-category-section" id="sec-ct">
                    <div class="group-head-band band-ct">
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <svg class="i i-sm" style="color: #ea580c;"><use href="#i-swap"/></svg>
                            <span>Credit Transfer &amp; Advanced Standing</span>
                        </div>
                        <span class="badge-ds badge-ct tabular-nums">{{ $ctStudents->count() }} students</span>
                    </div>
                    <div class="ds-table-wrap">
                        <table class="ds-table">
                            <thead>
                                <tr>
                                    <th scope="col" style="width: 11%;">ID</th>
                                    <th scope="col" style="width: 25%;">Name &amp; Email</th>
                                    <th scope="col" style="width: 8%;">Program</th>
                                    <th scope="col" style="width: 14%;">Intake</th>
                                    <th scope="col" style="width: 12%;">Category</th>
                                    <th scope="col" style="width: 10%;">Review Status</th>
                                    <th scope="col" style="width: 12%;">Attached Form</th>
                                    <th scope="col" style="width: 8%; text-align: right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($ctStudents as $st)
                                    @include('admin.partials.student-row', ['st' => $st, 'staffMembers' => $staffMembers, 'getAvatarGradient' => $getAvatarGradient, 'getInitials' => $getInitials])
                                @empty
                                    <tr><td colspan="8" style="text-align: center; color: var(--ink-400); padding: 16px;">No Credit Transfer students found.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- GROUP 2: International Students (Purple) -->
                <div class="dir-category-section" id="sec-international">
                    <div class="group-head-band band-intl">
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <svg class="i i-sm" style="color: #7c3aed;"><use href="#i-globe"/></svg>
                            <span>International Students</span>
                        </div>
                        <span class="badge-ds badge-intl tabular-nums">{{ $intlStudents->count() }} students</span>
                    </div>
                    <div class="ds-table-wrap">
                        <table class="ds-table">
                            <thead>
                                <tr>
                                    <th scope="col" style="width: 11%;">ID</th>
                                    <th scope="col" style="width: 25%;">Name &amp; Email</th>
                                    <th scope="col" style="width: 8%;">Program</th>
                                    <th scope="col" style="width: 14%;">Intake</th>
                                    <th scope="col" style="width: 12%;">Category</th>
                                    <th scope="col" style="width: 10%;">Review Status</th>
                                    <th scope="col" style="width: 12%;">Attached Form</th>
                                    <th scope="col" style="width: 8%; text-align: right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($intlStudents as $st)
                                    @include('admin.partials.student-row', ['st' => $st, 'staffMembers' => $staffMembers, 'getAvatarGradient' => $getAvatarGradient, 'getInitials' => $getInitials])
                                @empty
                                    <tr><td colspan="8" style="text-align: center; color: var(--ink-400); padding: 16px;">No International students found.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- GROUP 3: Exchange & Inbound Mobility (Sky Blue) -->
                <div class="dir-category-section" id="sec-exchange">
                    <div class="group-head-band band-exchange">
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <svg class="i i-sm" style="color: #0284c7;"><use href="#i-globe"/></svg>
                            <span>Exchange &amp; Inbound Mobility</span>
                        </div>
                        <span class="badge-ds badge-exchange tabular-nums">{{ $exStudents->count() }} students</span>
                    </div>
                    <div class="ds-table-wrap">
                        <table class="ds-table">
                            <thead>
                                <tr>
                                    <th scope="col" style="width: 11%;">ID</th>
                                    <th scope="col" style="width: 25%;">Name &amp; Email</th>
                                    <th scope="col" style="width: 8%;">Program</th>
                                    <th scope="col" style="width: 14%;">Intake</th>
                                    <th scope="col" style="width: 12%;">Category</th>
                                    <th scope="col" style="width: 10%;">Review Status</th>
                                    <th scope="col" style="width: 12%;">Attached Form</th>
                                    <th scope="col" style="width: 8%; text-align: right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($exStudents as $st)
                                    @include('admin.partials.student-row', ['st' => $st, 'staffMembers' => $staffMembers, 'getAvatarGradient' => $getAvatarGradient, 'getInitials' => $getInitials])
                                @empty
                                    <tr><td colspan="8" style="text-align: center; color: var(--ink-400); padding: 16px;">No Exchange students found.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- GROUP 4: Direct Entry (Teal) -->
                <div class="dir-category-section" id="sec-direct">
                    <div class="group-head-band band-direct">
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <svg class="i i-sm" style="color: #0d9488;"><use href="#i-door"/></svg>
                            <span>Direct Entry</span>
                        </div>
                        <span class="badge-ds badge-direct tabular-nums">{{ $deStudents->count() }} students</span>
                    </div>
                    <div class="ds-table-wrap">
                        <table class="ds-table">
                            <thead>
                                <tr>
                                    <th scope="col" style="width: 11%;">ID</th>
                                    <th scope="col" style="width: 25%;">Name &amp; Email</th>
                                    <th scope="col" style="width: 8%;">Program</th>
                                    <th scope="col" style="width: 14%;">Intake</th>
                                    <th scope="col" style="width: 12%;">Category</th>
                                    <th scope="col" style="width: 10%;">Review Status</th>
                                    <th scope="col" style="width: 12%;">Attached Form</th>
                                    <th scope="col" style="width: 8%; text-align: right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($deStudents as $st)
                                    @include('admin.partials.student-row', ['st' => $st, 'staffMembers' => $staffMembers, 'getAvatarGradient' => $getAvatarGradient, 'getInitials' => $getInitials])
                                @empty
                                    <tr><td colspan="8" style="text-align: center; color: var(--ink-400); padding: 16px;">No Direct Entry students found.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- GROUP 5: Standard / Normal Intake (Emerald Green) -->
                <div class="dir-category-section" id="sec-normal">
                    <div class="group-head-band band-normal">
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <svg class="i i-sm" style="color: #16a34a;"><use href="#i-shield-check"/></svg>
                            <span>Standard / Normal Intake</span>
                        </div>
                        <span class="badge-ds badge-normal tabular-nums">{{ $normalStudents->count() }} students</span>
                    </div>
                    <div class="ds-table-wrap">
                        <table class="ds-table">
                            <thead>
                                <tr>
                                    <th scope="col" style="width: 11%;">ID</th>
                                    <th scope="col" style="width: 25%;">Name &amp; Email</th>
                                    <th scope="col" style="width: 8%;">Program</th>
                                    <th scope="col" style="width: 14%;">Intake</th>
                                    <th scope="col" style="width: 12%;">Category</th>
                                    <th scope="col" style="width: 10%;">Review Status</th>
                                    <th scope="col" style="width: 12%;">Attached Form</th>
                                    <th scope="col" style="width: 8%; text-align: right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($normalStudents as $st)
                                    @include('admin.partials.student-row', ['st' => $st, 'staffMembers' => $staffMembers, 'getAvatarGradient' => $getAvatarGradient, 'getInitials' => $getInitials])
                                @empty
                                    <tr><td colspan="8" style="text-align: center; color: var(--ink-400); padding: 16px;">No Normal students found.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div id="admin-directory-empty" hidden role="status" style="padding:28px;color:var(--ink-500);">No students match these filters. Clear the search or choose another category.</div>
                <!-- Directory Footer -->
                <div style="padding: 12px 20px; border-top: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; font-size: 12px; color: var(--ink-500);">
                    <div class="tabular-nums" id="admin-dir-count-summary">
                        Showing {{ $students->count() }} of {{ $students->count() }} students &bull; category filter: All
                    </div>
                    <div style="font-size: 11px; color: var(--ink-400);">
                        Assigned reviewer = Person in charge of the review &bull; Archived records remain available to restore
                    </div>
                </div>
            @endif

            <!-- TAB 2.2: ROSTER INGESTION -->
            @if($currentTab === 'roster')
                <div class="ds-card-body">
                    <form action="{{ route('admin.import-roster') }}" method="POST" enctype="multipart/form-data" id="roster-upload-form">
                        @csrf
                        <div class="dropzone-box" id="roster-dropzone" onclick="document.getElementById('roster-file-input').click()">
                            <div class="icon-tile tile-blue" style="width: 44px; height: 44px; margin-bottom: 0.75rem;">
                                <svg class="i i-lg"><use href="#i-upload"/></svg>
                            </div>
                            <div style="font-size: 14px; font-weight: 700; color: var(--ink-900); margin-bottom: 0.25rem;">
                                Drag & drop a .csv roster file here, or <span style="color: var(--blue-700); text-decoration: underline;">click to browse</span>
                            </div>
                            <div style="font-size: 12px; color: var(--ink-500); margin-bottom: 0.75rem;">
                                Supported formats: .csv only &bull; Maximum file size: 5 MB
                            </div>
                            <input type="file" name="roster_file" id="roster-file-input" accept=".csv,text/csv" style="display: none;" required onchange="handleRosterFileSelect(this)">
                        </div>
                    
                        <div style="display:grid;gap:12px;margin-top:16px;">
                            <label>Intake semester<input class="form-control" name="intake_semester" required placeholder="e.g. Sep-26"></label>
                            <label>Intake<select class="form-control" name="intake_type"><option>Intake A</option><option>Intake B</option></select></label>
                            <label>Payment<select class="form-control" name="payment_status" required><option value="paid">All listed students paid and verified</option></select></label>
                            <label>Batch registration / payment evidence<input class="form-control" type="file" name="registration_file" required accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"></label>
                            <button class="btn-ds btn-primary-ds" type="submit">Import verified roster</button>
                        </div>
                    </form>

                    <div style="display: flex; align-items: center; justify-content: space-between; margin: 1rem 0 1.5rem 0; font-size: 12px;">
                        <span style="color: var(--ink-500);">Required columns: <code>[Student ID], [Full Name], [Academic Program], [Current Semester], [Institutional Email], [Default Password]</code></span>
                        <a href="data:text/csv;charset=utf-8,Student ID,Full Name,Academic Program,Current Semester,Institutional Email,Default Password" download="student_roster_template.csv" class="btn-ds btn-ghost-ds btn-ds-sm">
                            <svg class="i i-sm"><use href="#i-download"/></svg>
                            <span>Download CSV template</span>
                        </a>
                    </div>

                    <!-- Recent Ingestions Table -->
                    @if($recentRosters->isNotEmpty())
                    <div class="admin-micro-label" style="margin-bottom: 8px;">Recent Roster Ingestions</div>
                    <div class="ds-table-wrap">
                        <table class="ds-table">
                            <thead>
                                <tr>
                                    <th scope="col">File Name</th>
                                    <th scope="col">Size</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Actions</th>
                                    <th scope="col" style="text-align: right;">Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($recentRosters as $r)
                                <tr>
                                    <td class="mono-text" style="font-weight: 600;">{{ $r['filename'] }}</td>
                                    <td class="tabular-nums">{{ $r['size'] }}</td>
                                    <td><span class="badge-ds badge-approved"><span class="badge-dot"></span>Imported</span></td>
                                    <td>
                                        <a href="{{ $r['url'] }}" target="_blank" class="btn-ds btn-ghost-ds btn-ds-sm">
                                            <svg class="i i-sm"><use href="#i-download"/></svg>
                                            <span>View File</span>
                                        </a>
                                    </td>
                                    <td class="tabular-nums" style="text-align: right;">{{ $r['date'] }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @endif
                </div>
            @endif

            <!-- TAB 2.3: CREDIT TRANSFER INGESTION -->
            @if($currentTab === 'ct')
                <div class="ds-card-body">
                    <div class="admin-micro-label" style="margin-bottom: 8px;">Standardized Ingestion Form</div>
                    <form action="{{ route('admin.import-credit-transfer') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1rem; margin-bottom: 1.5rem;">
                            <div class="dropzone-box" onclick="document.getElementById('ct-file-input').click()">
                                <div class="icon-tile tile-violet" style="width: 44px; height: 44px; margin-bottom: 0.75rem;">
                                    <svg class="i i-lg"><use href="#i-swap"/></svg>
                                </div>
                                <div style="font-size: 14px; font-weight: 700; color: var(--ink-900); margin-bottom: 0.25rem;">
                                    Drag & drop a credit transfer batch (.csv, .xlsx, .pdf)
                                </div>
                                <div style="font-size: 12px; color: var(--ink-500);">
                                    Upload official syllabus exemption slips & transcripts (max 20 MB)
                                </div>
                                <input type="file" name="transfer_file" id="ct-file-input" accept=".csv,.xlsx,.xls,.pdf" style="display: none;">
                            </div>

                            <div style="background: var(--surface-2); border: 1px solid var(--border); border-radius: 12px; padding: 16px; display: flex; flex-direction: column; justify-content: space-between;">
                                <div>
                                    <label class="admin-micro-label" style="display: block; margin-bottom: 6px;">Target Student Account</label>
                                    <select name="student_id" class="form-control" style="width: 100%; height: 36px; border-radius: 8px; border: 1px solid var(--border-strong); padding: 0 10px; font-size: 12.5px;">
                                        @foreach($students as $s)
                                            <option value="{{ $s->id }}">{{ $s->name }} ({{ $s->student_id }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <button type="submit" class="btn-ds btn-primary-ds" style="width: 100%;">
                                    <svg class="i i-sm"><use href="#i-upload"/></svg>
                                    <span>Ingest Transfer File</span>
                                </button>
                            </div>
                        </div>
                    </form>

                    <!-- Real Submitted Credit Transfer Dossiers -->
                    @php
                        $submittedCtStudents = $students->filter(fn($u) => !empty($u->credit_transfer_file));
                    @endphp
                    @if($submittedCtStudents->isNotEmpty())
                    <div class="admin-micro-label" style="margin-bottom: 8px;">Submitted Credit Transfer Dossiers</div>
                    <div class="ds-table-wrap">
                        <table class="ds-table">
                            <thead>
                                <tr>
                                    <th scope="col">Student Name</th>
                                    <th scope="col">Student ID</th>
                                    <th scope="col">Submitted Document</th>
                                    <th scope="col">Review Status</th>
                                    <th scope="col" style="text-align: right;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($submittedCtStudents as $st)
                                <tr>
                                    <td><strong style="color: var(--ink-900);">{{ $st->name }}</strong></td>
                                    <td class="mono-text">{{ $st->student_id }}</td>
                                    <td class="mono-text" style="font-size: 11.5px;">{{ basename($st->credit_transfer_file) }}</td>
                                    <td>
                                        @if($st->isSpecialStatusApproved())
                                            <span class="badge-ds badge-approved"><span class="badge-dot"></span>Approved</span>
                                        @elseif($st->isSpecialStatusRejected())
                                            <span class="badge-ds badge-rejected"><span class="badge-dot"></span>Rejected</span>
                                        @else
                                            <span class="badge-ds badge-pending"><span class="badge-dot"></span>Under PD Review</span>
                                        @endif
                                    </td>
                                    <td style="text-align: right;">
                                        <a href="{{ asset('storage/' . $st->credit_transfer_file) }}" target="_blank" class="btn-ds btn-ghost-ds btn-ds-sm">
                                            <svg class="i i-sm"><use href="#i-download"/></svg>
                                            <span>View File</span>
                                        </a>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @endif
                </div>
            @endif
        </div>
    @endif


    <!-- =================================================================== -->
    <!-- SCREEN 3: USER DIRECTORY & ROLE ASSIGNMENT                          -->
    <!-- =================================================================== -->
    @if($activeScreen === 'staff')
        @include('admin.partials.staff')
    @endif

    <!-- =================================================================== -->
    <!-- SCREEN: COURSES & MODULES MANAGEMENT                                -->
    <!-- =================================================================== -->
    @if($activeScreen === 'curriculum')
        <details class="ds-card admin-document-import"><summary><span aria-hidden="true">＋</span> Add modules from PDF or Excel</summary><div class="ds-card-body"><p>Choose a draft, upload the module list and review the recognised course and module details before adding them.</p><form method="POST" action="{{route('curricula.store')}}" enctype="multipart/form-data">@csrf<label>Receiving draft study plan<select name="target_study_plan_id" required><option value="">Choose the course and study plan</option>@foreach($studyPlans->filter(fn($p)=>!in_array($p->publication_status,['approved','published'],true)&&!$p->curriculum_import_id) as $plan)<option value="{{$plan->id}}">{{$plan->program_code}} · {{$plan->track}} · {{$plan->year}}</option>@endforeach</select></label><label>Module list<input type="file" name="file" required accept=".pdf,.xlsx,.csv"></label><p class="wf-meta">Up to 10 MB. Searchable PDF, Excel or CSV. Course identity, credits, prerequisites and semester placements need confirmation. Source documents are processed locally; no external AI receives them.</p><button class="btn-ds btn-primary-ds">Recognise course & modules</button></form><p><a href="{{route('curricula.index')}}">Import a complete curriculum as a new version</a></p></div></details>
        <!-- Section 1: Add Module to Course Form Card -->
        <div class="ds-card" id="card-add-module-form" style="margin-bottom: 1.5rem;">
            <div class="ds-card-head" style="display: flex; align-items: center; justify-content: space-between;">
                <div style="display: flex; align-items: center; gap: 0.6rem;">
                    <div class="icon-tile tile-blue" style="width: 32px; height: 32px;">
                        <svg class="i i-sm"><use href="#i-plus"/></svg>
                    </div>
                    <h2 class="ds-card-title">Add Module to Degree Course / Study Plan</h2>
                </div>
                <div class="card-info-wrap" title="Link new curriculum modules to cohort study plans with semester placement and MQA classification.">
                    <span class="material-symbols-outlined card-info-icon">info</span>
                    <span class="card-info-popover">Link new curriculum modules to cohort study plans with semester placement and MQA classification.</span>
                </div>
            </div>
            <div class="ds-card-body">
                <form action="{{ route('admin.add-module-to-course', $studyPlans->first()?->id ?? 1) }}" method="POST" id="form-add-mod-to-course">
                    @csrf
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin-bottom: 1.25rem;">
                        <div>
                            <label class="admin-micro-label" style="display: block; margin-bottom: 6px;">Target Course / Study Plan</label>
                            <select name="study_plan_id" class="form-control" style="width: 100%; height: 38px; border-radius: 8px; border: 1px solid var(--border-strong); padding: 0 10px; font-size: 13px;" onchange="document.getElementById('form-add-mod-to-course').action = '/admin/course/' + this.value + '/add-module'">
                                @foreach($studyPlans as $sp)
                                    <option value="{{ $sp->id }}">{{ $sp->program_code }} - {{ $sp->track }} ({{ $sp->year ?? '2024/2025' }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="admin-micro-label" style="display: block; margin-bottom: 6px;">Module Code</label>
                            <input type="text" name="module_code" placeholder="e.g. BAI22013" required class="form-control" style="width: 100%; height: 38px; border-radius: 8px; border: 1px solid var(--border-strong); padding: 0 10px; font-size: 13px; text-transform: uppercase;">
                        </div>

                        <div>
                            <label class="admin-micro-label" style="display: block; margin-bottom: 6px;">Module Name</label>
                            <input type="text" name="module_name" placeholder="e.g. Neural Networks & Deep Learning" required class="form-control" style="width: 100%; height: 38px; border-radius: 8px; border: 1px solid var(--border-strong); padding: 0 10px; font-size: 13px;">
                        </div>

                        <div>
                            <label class="admin-micro-label" style="display: block; margin-bottom: 6px;">Credit Hours</label>
                            <input type="number" name="credit_hours" min="1" max="12" value="3" required class="form-control" style="width: 100%; height: 38px; border-radius: 8px; border: 1px solid var(--border-strong); padding: 0 10px; font-size: 13px;">
                        </div>

                        <div>
                            <label class="admin-micro-label" style="display: block; margin-bottom: 6px;">MQA Classification</label>
                            <select name="classification_id" class="form-control" style="width: 100%; height: 38px; border-radius: 8px; border: 1px solid var(--border-strong); padding: 0 10px; font-size: 13px;" required>
                                @foreach($classifications as $c)
                                    <option value="{{ $c->id }}">{{ $c->name }} ({{ $c->category_code ?? 'CAT' }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="admin-micro-label" style="display: block; margin-bottom: 6px;">Semester Allocation</label>
                            <select name="semester_no" class="form-control" style="width: 100%; height: 38px; border-radius: 8px; border: 1px solid var(--border-strong); padding: 0 10px; font-size: 13px;" required>
                                @for($s = 1; $s <= 9; $s++)
                                    <option value="{{ $s }}">Semester {{ $s }}</option>
                                @endfor
                            </select>
                        </div>
                    </div>

                    <div style="display: flex; justify-content: flex-end;">
                        <button type="submit" class="btn-ds btn-primary-ds">
                            <svg class="i i-sm"><use href="#i-plus"/></svg>
                            <span>Add Module to Course Plan</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Section 2: Module MQA Classification Directory -->
        <div class="ds-card">
            <div class="ds-card-head">
                <div style="display: flex; align-items: center; justify-content: space-between; width: 100%; flex-wrap: wrap; gap: 0.5rem;">
                    <div style="display: flex; align-items: center; gap: 0.6rem;">
                        <h2 class="ds-card-title">Module MQA Classification Directory</h2>
                        <span class="badge-ds badge-neutral tabular-nums">{{ $allModules->count() }} modules</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <input type="text" id="module-search-input" placeholder="Search module code or title…" oninput="filterModuleTable(this.value)" style="height: 32px; border-radius: 7px; border: 1px solid var(--border-strong); padding: 0 10px; font-size: 12.5px; width: 220px;">
                    </div>
                </div>
            </div>
            <div class="ds-table-wrap">
                <table class="ds-table" id="all-modules-table">
                    <thead>
                        <tr>
                            <th scope="col" style="width: 12%;">Code</th>
                            <th scope="col" style="width: 32%;">Module Title</th>
                            <th scope="col" style="width: 10%;">Credits</th>
                            <th scope="col" style="width: 18%;">Current Classification</th>
                            <th scope="col" style="width: 18%;">Specify Classification</th>
                            <th scope="col" style="width: 10%; text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($allModules as $mod)
                            <tr class="module-table-row" data-code="{{ strtolower($mod->module_code) }}" data-name="{{ strtolower($mod->module_name) }}">
                                <td class="mono-text" style="font-weight: 700; color: var(--blue-700);">{{ $mod->module_code }}</td>
                                <td><strong style="color: var(--ink-900);">{{ $mod->module_name }}</strong></td>
                                <td class="tabular-nums">{{ $mod->credit_hours }} cr</td>
                                <td>
                                    <span class="badge-ds badge-ct" id="mod-class-badge-{{ $mod->id }}">
                                        {{ $mod->classification?->name ?? 'Unassigned' }}
                                    </span>
                                </td>
                                <td>
                                    <select class="form-control" id="mod-class-select-{{ $mod->id }}" style="height: 30px; font-size: 12px; border-radius: 6px; border: 1px solid var(--border-strong); padding: 0 6px; background: #ffffff;">
                                        @foreach($classifications as $c)
                                            <option value="{{ $c->id }}" {{ $mod->classification_id == $c->id ? 'selected' : '' }}>
                                                {{ $c->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </td>
                                <td style="text-align: right;">
                                    <button type="button" onclick="updateModuleClassification({{ $mod->id }}, '{{ addslashes($mod->module_code) }}')" class="btn-ds btn-primary-ds btn-ds-sm">
                                        Save
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div style="padding: 12px 20px; border-top: 1px solid var(--border); font-size: 12px; color: var(--ink-500);">
                Total {{ $allModules->count() }} registered syllabus modules &bull; Updating classification immediately logs to audit ledger and recalculates degree requirements.
            </div>
        </div>
    @endif


    <!-- =================================================================== -->
    <!-- SCREEN 4: COMPLIANCE & SYSTEM (3 Tabs)                              -->
    <!-- =================================================================== -->
    @if($activeScreen === 'compliance')
        <div class="ds-card">
            <!-- Tab Bar -->
            <div class="tab-bar-ds" role="tablist">
                <a href="{{ route('admin.dashboard', ['view' => 'compliance', 'tab' => 'regs']) }}" class="tab-btn-ds {{ $currentTab === 'regs' ? 'active' : '' }}" role="tab">
                    <svg class="i i-sm"><use href="#i-clipboard"/></svg>
                    <span>MQA Regulations & PLO Sync</span>
                </a>
                <a href="{{ route('admin.dashboard', ['view' => 'compliance', 'tab' => 'audit']) }}" class="tab-btn-ds {{ $currentTab === 'audit' ? 'active' : '' }}" role="tab">
                    <svg class="i i-sm"><use href="#i-list"/></svg>
                    <span>Audit Trail & Logs</span>
                    <span class="tab-count-pill">{{ $auditLogs->count() }}</span>
                </a>
                <a href="{{ route('admin.dashboard', ['view' => 'compliance', 'tab' => 'db']) }}" class="tab-btn-ds {{ $currentTab === 'db' ? 'active' : '' }}" role="tab">
                    <svg class="i i-sm"><use href="#i-db"/></svg>
                    <span>Database Inspector</span>
                </a>
            </div>

            <!-- TAB 4.1: REGULATIONS & PLO SYNC -->
            @if($currentTab === 'regs')
                <div class="ds-card-body">
                    <div class="compliance-triple-grid" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 1.25rem;">
                        <!-- Card 1: Statutory MQA Credit Caps -->
                        <div style="background: var(--surface-2); border: 1px solid var(--border); border-radius: 12px; padding: 18px; display: flex; flex-direction: column; justify-content: space-between;">
                            <div>
                                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.85rem;">
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <div class="icon-tile tile-blue" style="width: 32px; height: 32px;">
                                            <svg class="i i-sm"><use href="#i-clipboard"/></svg>
                                        </div>
                                        <h3 style="font-size: 14px; font-weight: 700; color: var(--ink-900); margin: 0;">Statutory MQA Credit Caps</h3>
                                    </div>
                                    <div class="card-info-wrap" title="Configured minimum classification credits. Review these values against the approved university requirements.">
                                        <span class="material-symbols-outlined card-info-icon">info</span>
                                        <span class="card-info-popover">Configured minimum classification credits. Review these values against the approved university requirements.</span>
                                    </div>
                                </div>

                                <form id="mqa-credits-form" action="{{ route('admin.update-credits') }}" method="POST">
                                    @csrf
                                    <div style="display: flex; flex-direction: column; gap: 8px; margin-bottom: 1.25rem;">
                                        @foreach($classifications as $c)
                                            <div style="display: flex; align-items: center; justify-content: space-between; padding: 8px 12px; background: #ffffff; border: 1px solid var(--border); border-radius: 9px;">
                                                <div style="display: flex; align-items: center; gap: 6px;">
                                                    <span style="font-size: 12.5px; font-weight: 600; color: var(--ink-900);">{{ $c->name }}</span>
                                                    
                                                </div>
                                                <input type="number" name="credits[{{ $c->id }}]" value="{{ $c->min_credits }}" min="0" max="150" class="tabular-nums" style="width: 76px; height: 30px; text-align: right; border-radius: 6px; border: 1px solid var(--border-strong); padding: 0 6px; font-size: 13px; font-weight: 700; outline: none;">
                                            </div>
                                        @endforeach
                                    </div>
                                    <button type="button" onclick="saveMqaRegulations()" class="btn-ds btn-primary-ds" style="width: 100%;">
                                        <span>Save Credit Regulations</span>
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- Card 2: Special Profile Status Categories -->
                        <div style="background: var(--surface-2); border: 1px solid var(--border); border-radius: 12px; padding: 18px; display: flex; flex-direction: column; justify-content: space-between;">
                            <div>
                                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.85rem;">
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <div class="icon-tile tile-violet" style="width: 32px; height: 32px;">
                                            <svg class="i i-sm"><use href="#i-star"/></svg>
                                        </div>
                                        <h3 style="font-size: 14px; font-weight: 700; color: var(--ink-900); margin: 0;">Special Status Categories</h3>
                                    </div>
                                    <div class="card-info-wrap" title="Globally accessible status tags for review queues and profiles.">
                                        <span class="material-symbols-outlined card-info-icon">info</span>
                                        <span class="card-info-popover">Globally accessible status tags for review queues and profiles.</span>
                                    </div>
                                </div>

                                <div id="category-tags-list" style="display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 1.25rem;">
                                    @foreach($specialStatuses as $st)
                                        <span class="tag-chip" id="tag-chip-{{ $st->id }}">
                                            <span>{{ $st->name }}</span>
                                            <button type="button" onclick="removeSpecialStatusCategory({{ $st->id }}, '{{ addslashes($st->name) }}')" class="tag-chip-remove" title="Remove category">&times;</button>
                                        </span>
                                    @endforeach
                                </div>
                            </div>

                            <form id="add-category-tag-form" onsubmit="event.preventDefault(); addSpecialStatusCategory();">
                                <div style="display: flex; gap: 6px;">
                                    <input type="text" id="new-category-input" placeholder="e.g., Scholarship Recipient" style="flex: 1; height: 34px; border-radius: 7px; border: 1px solid var(--border-strong); padding: 0 10px; font-size: 12px; outline: none; background: #ffffff;">
                                    <button type="submit" class="btn-ds btn-primary-ds btn-ds-sm">
                                        <svg class="i i-sm"><use href="#i-plus"/></svg>
                                        <span>Add</span>
                                    </button>
                                </div>
                            </form>
                        </div>

                        <!-- Card 3: PLO Grade Sync Engine -->
                        <div style="background: var(--surface-2); border: 1px solid var(--border); border-radius: 12px; padding: 18px; display: flex; flex-direction: column; justify-content: space-between;">
                            <div>
                                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.85rem;">
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <div class="icon-tile tile-green" style="width: 32px; height: 32px;">
                                            <svg class="i i-sm"><use href="#i-refresh"/></svg>
                                        </div>
                                        <h3 style="font-size: 14px; font-weight: 700; color: var(--ink-900); margin: 0;">PLO Grade Sync Engine</h3>
                                    </div>
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <span class="live-pill"><span class="live-pulse-dot"></span>LIVE INTEGRATION</span>
                                        <div class="card-info-wrap" title="Synchronizes student results from the live PLO database.">
                                            <span class="material-symbols-outlined card-info-icon">info</span>
                                            <span class="card-info-popover">Synchronizes student results from the live PLO database.</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="admin-micro-label" style="margin-bottom: 8px;">Automated Sync Protocol</div>
                                <div style="display: flex; flex-direction: column; gap: 8px; margin-bottom: 1.25rem;">
                                    <div style="display: flex; align-items: center; gap: 8px; font-size: 12.5px;">
                                        <div style="width: 16px; height: 16px; border-radius: 50%; background: var(--green-700); color: #ffffff; display: flex; align-items: center; justify-content: center;"><svg class="i" style="width: 10px; height: 10px;"><use href="#i-check"/></svg></div>
                                        <span>Fetch published grades from PLO endpoint</span>
                                    </div>
                                    <div style="display: flex; align-items: center; gap: 8px; font-size: 12.5px;">
                                        <div style="width: 16px; height: 16px; border-radius: 50%; background: var(--green-700); color: #ffffff; display: flex; align-items: center; justify-content: center;"><svg class="i" style="width: 10px; height: 10px;"><use href="#i-check"/></svg></div>
                                        <span>Update academic records & recalculate CGPA</span>
                                    </div>
                                    <div style="display: flex; align-items: center; gap: 8px; font-size: 12.5px;">
                                        <div style="width: 16px; height: 16px; border-radius: 50%; background: var(--green-700); color: #ffffff; display: flex; align-items: center; justify-content: center;"><svg class="i" style="width: 10px; height: 10px;"><use href="#i-check"/></svg></div>
                                        <span>Verify prerequisite constraints against retakes</span>
                                    </div>
                                </div>

                                <div style="font-size: 11.5px; color: var(--ink-500); margin-bottom: 1rem;" id="plo-sync-meta">
                                    Last sync: {{ $realPloLastSync }} &bull; Records: {{ $realPloRecordCount }}
                                </div>
                            </div>

                            <button type="button" id="btn-manual-sync" onclick="triggerManualPloSync()" class="btn-ds btn-primary-ds" style="width: 100%;">
                                <svg class="i i-sm"><use href="#i-refresh"/></svg>
                                <span>Execute Manual PLO Sync Now</span>
                            </button>
                        </div>
                    </div>
                </div>
            @endif

            <!-- TAB 4.2: AUDIT TRAIL & LOGS -->
            @if($currentTab === 'audit')
                @include('admin.partials.audit')
            @endif

            <!-- TAB 4.3: DATABASE INSPECTOR -->
            @if($currentTab === 'db')<div class="ds-card-body"><h2>Database tables</h2><p>Choose a table to view its retained records. This inspector cannot edit or delete data.</p><div class="admin-database-catalogue">@foreach($inspectorTables as $item)<a class="admin-database-link" href="{{route('admin.database-viewer',['table'=>$item['table']])}}"><span><strong>{{$item['label']}}</strong><small>{{$item['table']}}</small></span><span>{{$item['count']}} records →</span></a>@endforeach</div></div>@endif

        </div>
    @endif

</div>


<!-- =================================================================== -->
<!-- DRAWERS                                                             -->
<!-- =================================================================== -->

<!-- 1. Student Detail Drawer -->
<div id="student-drawer-backdrop" class="drawer-backdrop" onclick="if(event.target.id === 'student-drawer-backdrop') closeStudentDrawer()">
    <div class="drawer-panel" role="dialog" aria-modal="true" aria-labelledby="drawer-st-name">
        <div class="drawer-header">
            <div>
                <h2 id="drawer-st-name" style="font-size: 16.5px; font-weight: 700; color: var(--ink-900); margin: 0 0 2px 0;">Student Name</h2>
                <div id="drawer-st-id" class="mono-text" style="font-size: 12px; color: var(--ink-400);">Not loaded</div>
            </div>
            <button type="button" onclick="closeStudentDrawer()" class="btn-ds btn-ghost-ds btn-ds-sm" aria-label="Close Drawer"><svg class="i"><use href="#i-x"/></svg></button>
        </div>
        <div class="drawer-body">
            <div>
                <div class="admin-micro-label" style="margin-bottom: 6px;">Account Facts</div>
                <div class="def-grid-2">
                    <div>
                        <div class="def-item-label">Programme</div>
                        <div class="def-item-val" id="drawer-st-prog">BAI</div>
                    </div>
                    <div>
                        <div class="def-item-label">Intake</div>
                        <div class="def-item-val" id="drawer-st-cohort">Jan-25</div>
                    </div>
                    <div>
                        <div class="def-item-label">Category / Status</div>
                        <div class="def-item-val" id="drawer-st-type">Normal</div>
                    </div>
                    <div>
                        <div class="def-item-label">Credit Transfer Status</div>
                        <div class="def-item-val" id="drawer-st-ct-status">None</div>
                    </div>
                    <div>
                        <div class="def-item-label">Assigned reviewer</div>
                        <div class="def-item-val" id="drawer-st-pic">Unassigned</div>
                    </div>
                    <div>
                        <div class="def-item-label">Email</div>
                        <div class="def-item-val mono-text" id="drawer-st-email" style="font-size: 11.5px;">email@student.com</div>
                    </div>
                </div>
            </div>

            <!-- Real Credit Transfer Action History Log -->
            <div style="margin-top: 1.25rem;">
                <div class="admin-micro-label" style="margin-bottom: 6px; display: flex; align-items: center; justify-content: space-between;">
                    <span>Credit Transfer Action Log</span>
                    <span style="font-size: 11px; color: var(--ink-400);">Action Trail</span>
                </div>
                <div id="drawer-st-ct-logs" style="background: var(--surface-2, #f8fafc); border: 1px solid var(--border); border-radius: 8px; padding: 10px 12px; max-height: 180px; overflow-y: auto;">
                    <div style="font-size: 11.5px; color: var(--ink-400);">Select a student to load activity trail.</div>
                </div>
            </div>

            <div style="margin-top: 1rem; background: var(--blue-50); border: 1px solid var(--blue-100); border-radius: 9px; padding: 10px 12px; display: flex; align-items: flex-start; gap: 8px;">
                <svg class="i i-sm" style="color: var(--blue-700); margin-top: 1px;"><use href="#i-info"/></svg>
                <div style="font-size: 12px; color: var(--blue-700); line-height: 1.45;">
                    Soft-deleting this student account will move the record to the administrative trash ledger where it remains available to restore. Records are retained; this action does not purge them.
                </div>
            </div>
        </div>
        <div class="drawer-footer">
            <button type="button" onclick="const studentId=currentDrawerStudentId; closeStudentDrawer(); openEditStudentModal(studentId)" class="btn-ds btn-secondary-ds" style="flex: 1;">Edit Record</button>
            <button type="button" id="drawer-soft-delete-btn" onclick="executeDrawerSoftDelete()" class="btn-ds btn-danger-ghost-ds">Archive</button>
        </div>
    </div>
</div>

<!-- 2. Staff Drawer -->
<div id="staff-drawer-backdrop" class="drawer-backdrop" onclick="if(event.target.id === 'staff-drawer-backdrop') closeStaffDrawer()">
    <div class="drawer-panel" role="dialog" aria-modal="true" aria-labelledby="drawer-staff-name">
        <div class="drawer-header">
            <div>
                <h2 id="drawer-staff-name" style="font-size: 16.5px; font-weight: 700; color: var(--ink-900); margin: 0 0 2px 0;">Staff Name</h2>
                <div id="drawer-staff-email" class="mono-text" style="font-size: 12px; color: var(--ink-400);">staff@gmail.com</div>
            </div>
            <button type="button" onclick="closeStaffDrawer()" class="btn-ds btn-ghost-ds btn-ds-sm" aria-label="Close Drawer"><svg class="i"><use href="#i-x"/></svg></button>
        </div>
        <div class="drawer-body">
            <div id="drawer-staff-edit-fields" style="display:grid;gap:18px;margin-bottom:20px;">
                <label>Full name<input id="drawer-staff-edit-name" class="form-control" required maxlength="255"></label>
                <label>Email<input id="drawer-staff-edit-email" class="form-control" type="email" required maxlength="255"></label>
                <label>Academic designation (for Dean / PD role)<select id="drawer-staff-position" class="form-control"><option value="pd">Program Director</option><option value="dean">Dean</option></select></label>
            </div>
            <div>
                <label class="admin-micro-label" style="display: block; margin-bottom: 6px;">Re-assign System Role</label>
                <select id="drawer-role-select" style="width: 100%; height: 36px; border-radius: 8px; border: 1px solid var(--border-strong); padding: 0 10px; font-size: 13px;">
                    @foreach($roles as $r)
                        <option value="{{ $r->id }}">{{ $r->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="drawer-footer">
            <button type="button" onclick="closeStaffDrawer()" class="btn-ds btn-secondary-ds">Cancel</button>
            <button type="button" id="drawer-save-staff" onclick="saveStaffRoleFromDrawer()" class="btn-ds btn-primary-ds" style="flex: 1;">Save Role Change</button>
        </div>
    </div>
</div>

<!-- 3. Applicant Drawer (Read-Only for Admin) -->
<div id="applicant-drawer-backdrop" class="drawer-backdrop" onclick="if(event.target.id === 'applicant-drawer-backdrop') closeApplicantDrawer()">
    <div class="drawer-panel" role="dialog" aria-modal="true" aria-labelledby="drawer-app-name">
        <div class="drawer-header">
            <div>
                <h2 id="drawer-app-name" style="font-size: 16.5px; font-weight: 700; color: var(--ink-900); margin: 0 0 2px 0;">Applicant Name</h2>
                <div id="drawer-app-id" class="mono-text" style="font-size: 12px; color: var(--ink-400);">Not loaded</div>
            </div>
            <button type="button" onclick="closeApplicantDrawer()" class="btn-ds btn-ghost-ds btn-ds-sm" aria-label="Close Drawer"><svg class="i"><use href="#i-x"/></svg></button>
        </div>
        <div class="drawer-body">
            <div class="def-grid-2">
                <div>
                    <div class="def-item-label">Category</div>
                    <div class="def-item-val" id="drawer-app-cat">Credit Transfer</div>
                </div>
                <div>
                    <div class="def-item-label">Held Since</div>
                    <div class="def-item-val" id="drawer-app-date">Not recorded</div>
                </div>
                <div style="grid-column: span 2;">
                    <div class="def-item-label">Holding Rule</div>
                    <div class="def-item-val">Pending PD / Dean Syllabus & Exemption Audit</div>
                </div>
            </div>

            <div style="background: var(--amber-100); border: 1px solid rgba(181,71,8,0.2); border-radius: 9px; padding: 12px 14px; display: flex; align-items: flex-start; gap: 10px;">
                <svg class="i" style="color: var(--amber-700); margin-top: 1px;"><use href="#i-alert"/></svg>
                <div style="font-size: 12.5px; color: var(--amber-700); line-height: 1.45;">
                    Administrative Read-Only View: Special-status and credit exemption applications must be formally audited and endorsed by the Program Director or Faculty Dean before unlocking.
                </div>
            </div>
        </div>
        <div class="drawer-footer">
            <a href="{{ route('admin.dashboard', ['view' => 'students', 'tab' => 'profiles']) }}" class="btn-ds btn-secondary-ds" style="width: 100%; justify-content: center;">
                <span>View Full Application Records</span>
            </a>
        </div>
    </div>
</div>


<!-- =================================================================== -->
<!-- MODALS                                                              -->
<!-- =================================================================== -->

<!-- Add Student Modal -->
<div id="modal-add-student" style="display:none;position:fixed;inset:0;background:#0f172a70;z-index:10500;align-items:center;justify-content:center;">
    <div style="background:white;border-radius:12px;width:620px;">
        <div class="ds-card-head"><h2 class="ds-card-title">Register New Student</h2><button type="button" class="btn-ds btn-secondary-ds" onclick="document.getElementById('modal-add-student').style.display='none'">Close</button></div>
        <form action="{{ route('admin.store-student') }}" method="POST" enctype="multipart/form-data" style="padding:20px;display:grid;gap:16px;">
            @csrf
            <p class="stu-helper-text">Register after payment is verified. Attach registration evidence and a credit transfer form where applicable.</p>
            <label>Full name<input class="form-control" name="name" required maxlength="255"></label>
            <label>Student ID<input class="form-control" name="student_id" required></label>
            <label>Email<input class="form-control" type="email" name="email" required></label>
            <label>Programme<select class="form-control" name="program_code" required>@foreach(\App\Models\Program::orderBy('code')->get() as $program)<option value="{{ $program->code }}">{{ $program->code }} — {{ $program->name }}</option>@endforeach</select></label>
            <label>Intake semester<input class="form-control" name="intake_semester" required placeholder="e.g. Sep-26"></label>
            <label>Intake<select class="form-control" name="intake_type"><option>Intake A</option><option>Intake B</option></select></label>
            <label>Student status<select class="form-control" name="student_type" data-registration-type><option>Normal</option><option>Credit Transfer</option><option>Exchange</option><option>International</option><option>Direct Entry</option>
@foreach($specialStatuses as $status)
    @if(!preg_match('/credit transfer|international|exchange|direct entry/i', $status->name))
        <option>{{ $status->name }}</option>
    @endif
@endforeach
</select></label>
            <label>Payment<select class="form-control" name="payment_status" required><option value="paid">Paid and verified</option></select></label>
            <label>Registration evidence (required)<input class="form-control" type="file" name="registration_file" required accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xlsx,.xls,.csv"></label>
            <label>Credit transfer form (required for credit transfer)<input class="form-control" type="file" name="credit_transfer_file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xlsx,.xls,.csv"></label>
            <label>Credit transfer evaluator<select class="form-control" name="assigned_pic_id"><option value="">Assign later</option>@foreach($staffMembers as $staff)<option value="{{ $staff->id }}">{{ $staff->name }}</option>@endforeach</select></label>
            <label>Initial password<input class="form-control" type="password" name="password" required minlength="8" autocomplete="new-password"></label>
            <button type="submit" class="btn-ds btn-primary-ds">Register Student</button>
        </form>
    </div>
</div>

<!-- Edit Student Modal -->
<div id="modal-edit-student" style="display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.45); z-index: 10500; align-items: center; justify-content: center; backdrop-filter: blur(2px);">
    <div style="background: #ffffff; border-radius: 12px; width: 500px; max-width: 94vw; box-shadow: 0 12px 24px -6px rgba(16,24,40,.2); overflow: hidden;">
        <div style="padding: 16px 20px; border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between;">
            <h3 style="font-size: 15px; font-weight: 700; color: var(--ink-900); margin: 0;">Edit Student Record</h3>
            <button type="button" onclick="document.getElementById('modal-edit-student').style.display='none'" class="btn-ds btn-ghost-ds btn-ds-sm"><svg class="i"><use href="#i-x"/></svg></button>
        </div>
        <form id="edit-student-form" action="" method="POST" enctype="multipart/form-data" style="padding: 20px;">
            @csrf
            <div style="display: flex; flex-direction: column; gap: 12px;">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    <div>
                        <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Student ID / Matric</label>
                        <input type="text" id="edit-st-id" readonly style="width: 100%; height: 34px; border-radius: 7px; border: 1px solid var(--border); background: var(--bg-surface); padding: 0 10px; font-size: 12.5px; font-weight: 600; color: var(--ink-700);">
                    </div>
                    <div>
                        <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Institutional Email</label>
                        <input type="email" id="edit-st-email" readonly style="width: 100%; height: 34px; border-radius: 7px; border: 1px solid var(--border); background: var(--bg-surface); padding: 0 10px; font-size: 12.5px; color: var(--ink-700);">
                    </div>
                </div>
                <div>
                    <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Student Name</label>
                    <input type="text" name="name" id="edit-st-name" required style="width: 100%; height: 34px; border-radius: 7px; border: 1px solid var(--border-strong); padding: 0 10px; font-size: 12.5px;">
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    <div>
                        <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Programme</label>
                        <select name="program_code" id="edit-st-prog" style="width: 100%; height: 34px; border-radius: 7px; border: 1px solid var(--border-strong); padding: 0 8px; font-size: 12.5px;">
                            <option value="BAI">BAI (AI)</option>
                            <option value="BCS">BCS (CS)</option>
                            <option value="BIT">BIT (IT)</option>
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
                        <input type="text" name="intake_semester" id="edit-st-intake-sem" placeholder="e.g. Jan-25" style="width: 100%; height: 34px; border-radius: 7px; border: 1px solid var(--border-strong); padding: 0 10px; font-size: 12.5px;">
                    </div>
                    <div>
                        <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Student Category / Status</label>
                        <select name="student_type" id="edit-st-type" style="width: 100%; height: 34px; border-radius: 7px; border: 1px solid var(--border-strong); padding: 0 8px; font-size: 12.5px;">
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
                        <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Assigned CT PIC</label>
                        <select name="assigned_pic_id" id="edit-st-pic" style="width: 100%; height: 34px; border-radius: 7px; border: 1px solid var(--border-strong); padding: 0 8px; font-size: 12.5px;">
                            <option value="">-- Unassigned --</option>
                            @foreach($staffMembers as $staff)
                                <option value="{{ $staff->id }}">{{ $staff->name }} ({{ $staff->role->name ?? 'Staff' }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Payment Status</label>
                        <select name="payment_status" id="edit-st-payment" style="width: 100%; height: 34px; border-radius: 7px; border: 1px solid var(--border-strong); padding: 0 8px; font-size: 12.5px;">
                            <option value="paid">Paid & Verified</option>
                            <option value="pending">Pending Payment</option>
                            <option value="waived">Fee Waived / Scholarship</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Replace / Upload CT Form (Optional)</label>
                    <input type="file" name="credit_transfer_file" style="width: 100%; font-size: 12px; border: 1px dashed var(--border-strong); border-radius: 7px; padding: 6px 10px;">
                </div>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 8px; margin-top: 1.25rem;">
                <button type="button" onclick="document.getElementById('modal-edit-student').style.display='none'" class="btn-ds btn-secondary-ds">Cancel</button>
                <button type="submit" class="btn-ds btn-primary-ds">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<!-- Add Staff Modal -->
<div id="modal-add-staff" style="display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.45); z-index: 10500; align-items: center; justify-content: center; backdrop-filter: blur(2px);">
    <div style="background: #ffffff; border-radius: 12px; width: 460px; max-width: 92vw; box-shadow: 0 12px 24px -6px rgba(16,24,40,.2); overflow: hidden;">
        <div style="padding: 16px 20px; border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between;">
            <h3 style="font-size: 15px; font-weight: 700; color: var(--ink-900); margin: 0;">Add Academic Staff</h3>
            <button type="button" onclick="document.getElementById('modal-add-staff').style.display='none'" class="btn-ds btn-ghost-ds btn-ds-sm"><svg class="i"><use href="#i-x"/></svg></button>
        </div>
        <form action="{{ route('admin.store-lecturer') }}" method="POST" style="padding: 20px;">
            @csrf
            <div style="display: flex; flex-direction: column; gap: 12px;">
                <div>
                    <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Staff Name</label>
                    <input type="text" name="name" required placeholder="Dr. Jane Doe" style="width: 100%; height: 34px; border-radius: 7px; border: 1px solid var(--border-strong); padding: 0 10px; font-size: 12.5px;">
                </div>
                <div>
                    <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Email</label>
                    <input type="email" name="email" required placeholder="staff@gmail.com" style="width: 100%; height: 34px; border-radius: 7px; border: 1px solid var(--border-strong); padding: 0 10px; font-size: 12.5px;">
                </div>
                <div>
                    <label class="admin-micro-label" style="display: block; margin-bottom: 4px;">Assigned Role</label>
                    <select name="role_id" style="width: 100%; height: 34px; border-radius: 7px; border: 1px solid var(--border-strong); padding: 0 8px; font-size: 12.5px;">
                        @foreach($roles->where('id', '!=', 4) as $r)
                            <option value="{{ $r->id }}">{{ $r->name }}</option>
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
                <button type="button" onclick="document.getElementById('modal-add-staff').style.display='none'" class="btn-ds btn-secondary-ds">Cancel</button>
                <button type="submit" class="btn-ds btn-primary-ds">Create Staff Account</button>
            </div>
        </form>
    </div>
</div>

<!-- TOAST CONTAINER -->
<div id="toast-container" class="toast-container" aria-live="polite"></div>


<!-- CLIENT LOGIC SCRIPTS -->
<script>
    let activeDirCategory = 'all';
    let activeDirSearch = '';
    document.addEventListener('DOMContentLoaded',()=>{if(document.getElementById('admin-dir-search'))filterAdminDirectorySearch('');});
    let currentDrawerStudentId = null;
    let currentDrawerStaffId = null;
    let auditDebounceTimer = null;

    // Toast Trigger Helper
    function triggerToast(message, type = 'check') {
        const container = document.getElementById('toast-container');
        if (!container) return;

        let iconSvg = '<svg class="i i-sm" style="color: var(--green-700);"><use href="#i-check"/></svg>';
        if (type === 'alert' || type === 'warn') {
            iconSvg = '<svg class="i i-sm" style="color: var(--amber-700);"><use href="#i-alert"/></svg>';
        } else if (type === 'info') {
            iconSvg = '<svg class="i i-sm" style="color: var(--blue-500);"><use href="#i-info"/></svg>';
        } else if (type === 'danger') {
            iconSvg = '<svg class="i i-sm" style="color: var(--red-700);"><use href="#i-x"/></svg>';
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

    // Directory Filtering
    function filterAdminDirectoryCategory(cat, btn) {
        activeDirCategory = cat;
        document.querySelectorAll('.filter-chip-group .filter-chip').forEach(el => {
            el.classList.toggle('active', el.getAttribute('data-cat') === cat);
        });

        const secCt = document.getElementById('sec-ct');
        const secIntl = document.getElementById('sec-international');
        const secEx = document.getElementById('sec-exchange');
        const secDe = document.getElementById('sec-direct');
        const secNorm = document.getElementById('sec-normal');

        if (secCt) secCt.style.display = (cat === 'all' || cat === 'credit') ? '' : 'none';
        if (secIntl) secIntl.style.display = (cat === 'all' || cat === 'international') ? '' : 'none';
        if (secEx) secEx.style.display = (cat === 'all' || cat === 'exchange') ? '' : 'none';
        if (secDe) secDe.style.display = (cat === 'all' || cat === 'direct') ? '' : 'none';
        if (secNorm) secNorm.style.display = (cat === 'all' || cat === 'normal') ? '' : 'none';

        const summary = document.getElementById('admin-dir-count-summary');
        if (summary) {
            summary.textContent = `Showing student records • category filter: ${cat.toUpperCase()}`;
        }
        filterAdminDirectorySearch(activeDirSearch);
    }

    function filterAdminDirectorySearch(query) {
        const q = query.toLowerCase().trim();
        activeDirSearch = q;

        let totalMatching = 0;
        const sections = [
            { id: 'sec-ct', cat: 'credit' },
            { id: 'sec-international', cat: 'international' },
            { id: 'sec-exchange', cat: 'exchange' },
            { id: 'sec-direct', cat: 'direct' },
            { id: 'sec-normal', cat: 'normal' }
        ];

        sections.forEach(secInfo => {
            const secEl = document.getElementById(secInfo.id);
            if (!secEl) return;

            let visibleInSec = 0;
            const rows = secEl.querySelectorAll('.admin-student-row');
            rows.forEach(row => {
                const name = (row.getAttribute('data-name') || '').toLowerCase();
                const id = (row.getAttribute('data-id') || '').toLowerCase();
                const email = (row.getAttribute('data-email') || '').toLowerCase();
                const rowCat = row.getAttribute('data-cat') || '';

                const matchesQuery = (q === '' || name.includes(q) || id.includes(q) || email.includes(q));
                const matchesCat = (activeDirCategory === 'all' || rowCat === activeDirCategory);

                if (matchesQuery && matchesCat) {
                    row.style.display = '';
                    visibleInSec++;
                    totalMatching++;
                } else {
                    row.style.display = 'none';
                }
            });

            // If a category filter is active, only show if it matches
            const categoryAllowed = (activeDirCategory === 'all' || activeDirCategory === secInfo.cat);
            if (!categoryAllowed || visibleInSec === 0) {
                secEl.style.display = 'none';
            } else {
                secEl.style.display = '';
            }
        });

        const empty = document.getElementById('admin-directory-empty');
        if (empty) empty.hidden = totalMatching > 0;
        const summary = document.getElementById('admin-dir-count-summary');
        if (summary) {
            if (q !== '') {
                summary.textContent = `Search results for "${q}" • ${totalMatching} student(s) matching • filter: ${activeDirCategory.toUpperCase()}`;
            } else {
                summary.textContent = `Showing student records • category filter: ${activeDirCategory.toUpperCase()}`;
            }
        }
    }

    // Track Reviewer assignment
    function handlePicChange(studentId, studentMatric, picId) {
        fetch(`/admin/student/${studentId}/assign-pic`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ assigned_pic_id: picId || null })
        })
        .then(readPortalResponse)
        .then(data => {
            triggerToast(`PIC assignment saved for ${studentMatric}.`, 'check');
        }).catch(error => {
            triggerToast(error.message || 'The request failed. Please try again.', 'error');
            if (typeof btn !== 'undefined' && btn) { btn.disabled = false; btn.textContent = 'Try again'; }
        });
    }

    // Attached Form Toast Helper
    function openAttachedForm(docRef) {
        if (docRef && (docRef.startsWith('/storage/') || docRef.startsWith(window.location.origin + '/storage/'))) window.open(docRef, '_blank', 'noopener');
        else triggerToast('No document is available for this record.', 'warn');
    }

    // Archive Action
    function executeSoftDelete(studentId, studentMatric) {
        if (!confirm(`Move ${studentMatric} to the archive (restore available)?`)) return;

        fetch(`/admin/student/${studentId}/delete`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        })
        .then(readPortalResponse)
        .then(() => {
            const row = document.getElementById(`student-row-${studentId}`);
            if (row) row.remove();
            triggerToast(`${studentMatric} moved to the archive (available to restore).`, 'alert');
            const delCount = document.getElementById('stat-softdeleted-count');
            if (delCount) delCount.textContent = parseInt(delCount.textContent || '0') + 1;
        }).catch(error => {
            triggerToast(error.message || 'The request failed. Please try again.', 'error');
            if (typeof btn !== 'undefined' && btn) { btn.disabled = false; btn.textContent = 'Try again'; }
        });
    }

    // Staff Role Management
    function handleStaffRoleChange(staffId, staffName, roleId) {
        const designation=document.getElementById(`designation-label-${staffId}`);if(designation)designation.hidden=String(roleId)!=='2';
        const draft=document.getElementById(`role-draft-${staffId}`);if(draft)draft.hidden=false;
    }
    async function saveStaffRole(staffId, staffName) {
        const select=document.getElementById(`role-select-${staffId}`);if(!select)return;
        try{await fetch(`/admin/user/${staffId}/assign-role`,{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':'{{csrf_token()}}'},body:JSON.stringify({role_id:select.value,staff_position:document.getElementById(`designation-select-${staffId}`)?.value})}).then(readPortalResponse);
            triggerToast('Role saved.','check');location.reload();
        }catch(error){triggerToast(error.message||'Unable to save the role.','error');}
    }

    // MQA Regulations Save
    function saveMqaRegulations() {
        const form = document.getElementById('mqa-credits-form');
        const formData = new FormData(form);

        fetch(form.action, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: formData
        })
        .then(readPortalResponse)
        .then(data => {
            triggerToast(data.message || 'MQA credit requirements saved.', 'check');
        }).catch(error => {
            triggerToast(error.message || 'The request failed. Please try again.', 'error');
            if (typeof btn !== 'undefined' && btn) { btn.disabled = false; btn.textContent = 'Try again'; }
        });
    }

    // Special Status Category Tags
    function addSpecialStatusCategory() {
        const input = document.getElementById('new-category-input');
        const name = (input.value || '').trim();
        if (!name) {
            triggerToast('Please enter a category name.', 'warn');
            return;
        }

        fetch('/admin/special-status', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ name: name })
        })
        .then(readPortalResponse)
        .then(data => {
            if (data.success) {
                const list = document.getElementById('category-tags-list');
                const chip = document.createElement('span');
                chip.className = 'tag-chip';
                chip.id = `tag-chip-${data.category.id}`;
                chip.innerHTML = `
                    <span>${data.category.name}</span>
                    <button type="button" onclick="removeSpecialStatusCategory(${data.category.id}, '${data.category.name}')" class="tag-chip-remove">&times;</button>
                `;
                list.appendChild(chip);
                input.value = '';
                triggerToast(data.message, 'check');
            } else {
                triggerToast('Category already exists or invalid.', 'warn');
            }
        })
        .catch(() => {
            triggerToast('Category was not saved. Please try again.', 'error');
        });
    }

    function removeSpecialStatusCategory(id, name) {
        if (!confirm(`Delete special status category '${name}'?`)) return;

        fetch(`/admin/special-status/${id}/delete`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        })
        .then(readPortalResponse)
        .then(() => {
            const chip = document.getElementById(`tag-chip-${id}`);
            if (chip) chip.remove();
            triggerToast(`Special status category '${name}' removed.`, 'alert');
        }).catch(error => {
            triggerToast(error.message || 'The request failed. Please try again.', 'error');
            if (typeof btn !== 'undefined' && btn) { btn.disabled = false; btn.textContent = 'Try again'; }
        });
    }

    // Manual PLO Sync Trigger
    function triggerManualPloSync() {
        const btn = document.getElementById('btn-manual-sync');
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<span class="live-pulse-dot" style="display:inline-block;margin-right:6px;"></span><span>Syncing…</span>';
        }

        fetch('/admin/trigger-sync', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        })
        .then(readPortalResponse)
        .then(data => {
            setTimeout(() => {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = '<svg class="i i-sm"><use href="#i-refresh"/></svg><span>Execute Manual PLO Sync Now</span>';
                }
                const meta = document.getElementById('plo-sync-meta');
                if (meta) meta.textContent = 'Last sync: just now • Records: {{ $realPloRecordCount }}';
                triggerToast(data.message || 'PLO grade sync completed — {{ $realPloRecordCount }} records recalculated.', 'check');
            }, 1800);
        }).catch(error => {
            triggerToast(error.message || 'The request failed. Please try again.', 'error');
            if (typeof btn !== 'undefined' && btn) { btn.disabled = false; btn.textContent = 'Try again'; }
        });
    }

    // Module MQA Classification Update
    function updateModuleClassification(moduleId, moduleCode) {
        const select = document.getElementById(`mod-class-select-${moduleId}`);
        if (!select) return;
        const classId = select.value;

        fetch(`/admin/module/${moduleId}/classification`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ classification_id: classId })
        })
        .then(readPortalResponse)
        .then(data => {
            const badge = document.getElementById(`mod-class-badge-${moduleId}`);
            if (badge && data.classification_name) {
                badge.textContent = data.classification_name;
            }
            triggerToast(data.message || `Module ${moduleCode} classification updated.`, 'check');
        })
        .catch(() => {
            triggerToast('Failed to update module classification.', 'warn');
        });
    }

    // Module Table Filter
    function filterModuleTable(query) {
        query = (query || '').toLowerCase().trim();
        document.querySelectorAll('#all-modules-table .module-table-row').forEach(row => {
            const code = row.getAttribute('data-code') || '';
            const name = row.getAttribute('data-name') || '';
            if (query === '' || code.includes(query) || name.includes(query)) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }

    // User Directory Role Filter
    function filterUserRoleTable(type) {
        document.querySelectorAll('#users-role-table .user-role-row').forEach(row => {
            const roleType = row.getAttribute('data-role-type');
            if (type === 'all' || roleType === type) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
        const btnAll = document.getElementById('btn-filter-role-all');
        const btnStaff = document.getElementById('btn-filter-role-staff');
        const btnStudent = document.getElementById('btn-filter-role-student');
        if (btnAll) btnAll.className = type === 'all' ? 'btn-ds btn-primary-ds btn-ds-sm' : 'btn-ds btn-secondary-ds btn-ds-sm';
        if (btnStaff) btnStaff.className = type === 'staff' ? 'btn-ds btn-primary-ds btn-ds-sm' : 'btn-ds btn-secondary-ds btn-ds-sm';
        if (btnStudent) btnStudent.className = type === 'student' ? 'btn-ds btn-primary-ds btn-ds-sm' : 'btn-ds btn-secondary-ds btn-ds-sm';
    }

    // Drawer Helpers
    function openStudentDrawer(id, name, matric, email, prog, cohort, pic, type = 'Normal', ctStatus = 'None') {
        currentDrawerStudentId = id;
        if (document.getElementById('drawer-st-name')) document.getElementById('drawer-st-name').textContent = name;
        if (document.getElementById('drawer-st-id')) document.getElementById('drawer-st-id').textContent = matric;
        if (document.getElementById('drawer-st-email')) document.getElementById('drawer-st-email').textContent = email;
        if (document.getElementById('drawer-st-prog')) document.getElementById('drawer-st-prog').textContent = prog;
        if (document.getElementById('drawer-st-cohort')) document.getElementById('drawer-st-cohort').textContent = cohort;
        if (document.getElementById('drawer-st-pic')) document.getElementById('drawer-st-pic').textContent = pic || 'Unassigned';
        if (document.getElementById('drawer-st-type')) document.getElementById('drawer-st-type').textContent = type || 'Normal';
        if (document.getElementById('drawer-st-ct-status')) document.getElementById('drawer-st-ct-status').textContent = ctStatus || 'None';

        const avatar = document.getElementById('drawer-st-avatar');
        if (avatar) {
            avatar.textContent = (name.substring(0, 2)).toUpperCase();
            avatar.style.background = 'var(--navy-900)';
        }

        // Fetch real CT logs for this student
        const logContainer = document.getElementById('drawer-st-ct-logs');
        if (logContainer) {
            logContainer.innerHTML = '<div style="font-size: 11.5px; color: var(--ink-400); padding: 8px 0;">Loading credit transfer action trail…</div>';
            fetch(`/admin/student/${id}/ct-logs`)
                .then(r => r.json())
                .then(data => {
                    if (!data.logs || data.logs.length === 0) {
                        logContainer.innerHTML = '<div style="font-size: 11.5px; color: var(--ink-400); padding: 8px 0;">No credit transfer actions logged for this student.</div>';
                    } else {
                        let html = '';
                        data.logs.forEach(l => {
                            html += `
                                <div style="padding: 6px 0; border-bottom: 1px solid var(--border); font-size: 11.5px;">
                                    <div style="display: flex; justify-content: space-between; align-items: center;">
                                        <strong style="color: var(--ink-900); font-size: 11.5px;">${l.action}</strong>
                                        <span style="font-size: 10.5px; color: var(--ink-400);">${l.time}</span>
                                    </div>
                                    <div style="color: var(--ink-600); margin-top: 2px; font-size: 11px;">${l.description || ''}</div>
                                    <div style="font-size: 10.5px; color: var(--blue-700); margin-top: 1px;">Actor: ${l.actor}</div>
                                </div>
                            `;
                        });
                        logContainer.innerHTML = html;
                    }
                    if (data.student) {
                        if (data.student.student_type && document.getElementById('drawer-st-type')) {
                            document.getElementById('drawer-st-type').textContent = data.student.student_type;
                        }
                        if (data.student.credit_transfer_status && document.getElementById('drawer-st-ct-status')) {
                            document.getElementById('drawer-st-ct-status').textContent = data.student.credit_transfer_status;
                        }
                        if (data.student.assigned_pic && document.getElementById('drawer-st-pic')) {
                            document.getElementById('drawer-st-pic').textContent = data.student.assigned_pic;
                        }
                    }
                })
                .catch(() => {
                    logContainer.innerHTML = '<div style="font-size: 11.5px; color: var(--ink-400);">Unable to load the audit trail. No verification is available.</div>';
                });
        }

        const backdrop = document.getElementById('student-drawer-backdrop');
        if (backdrop) {
            backdrop.classList.add('open');
            document.body.style.overflow = 'hidden';
        }
    }

    function closeStudentDrawer() {
        const backdrop = document.getElementById('student-drawer-backdrop');
        if (backdrop) backdrop.classList.remove('open');
        document.body.style.overflow = '';
        currentDrawerStudentId = null;
    }

    function executeDrawerSoftDelete() {
        if (!currentDrawerStudentId) return;
        const matric = document.getElementById('drawer-st-id') ? document.getElementById('drawer-st-id').textContent : '';
        const studentId=currentDrawerStudentId;
        closeStudentDrawer();
        executeSoftDelete(studentId, matric);
    }

    function openStaffDrawer(id, name, email, roleId, position = 'pd') {
        window.drawerAcademicStaff = [2,3].includes(Number(roleId));
        document.getElementById('drawer-staff-edit-fields').style.display = window.drawerAcademicStaff ? 'grid' : 'none';
        document.getElementById('drawer-staff-edit-name').value = name;
        document.getElementById('drawer-staff-edit-email').value = email;
        document.getElementById('drawer-staff-position').value = position || 'pd';
        document.getElementById('drawer-save-staff').textContent = window.drawerAcademicStaff ? 'Save Staff Changes' : 'Save Role Change';
        currentDrawerStaffId = id;
        if (document.getElementById('drawer-staff-name')) document.getElementById('drawer-staff-name').textContent = name;
        if (document.getElementById('drawer-staff-email')) document.getElementById('drawer-staff-email').textContent = email;
        if (document.getElementById('drawer-role-select')) document.getElementById('drawer-role-select').value = roleId;

        const avatar = document.getElementById('drawer-staff-avatar');
        if (avatar) {
            avatar.textContent = (name.substring(0, 2)).toUpperCase();
            avatar.style.background = 'var(--navy-900)';
        }

        const backdrop = document.getElementById('staff-drawer-backdrop');
        if (backdrop) {
            backdrop.classList.add('open');
            document.body.style.overflow = 'hidden';
        }
    }

    function closeStaffDrawer() {
        const backdrop = document.getElementById('staff-drawer-backdrop');
        if (backdrop) backdrop.classList.remove('open');
        document.body.style.overflow = '';
        currentDrawerStaffId = null;
    }

    function openEditStudentModal(id) {
        if (!id) return;
        fetch(`/admin/student/${id}/ct-logs`)
            .then(r => r.json())
            .then(data => {
                if (data.student) {
                    const st = data.student;
                    const form = document.getElementById('edit-student-form');
                    if (form) form.action = `/admin/student/${st.id}/update`;
                    if (document.getElementById('edit-st-name')) document.getElementById('edit-st-name').value = st.name || '';
                    if (document.getElementById('edit-st-id')) document.getElementById('edit-st-id').value = st.student_id || '';
                    if (document.getElementById('edit-st-email')) document.getElementById('edit-st-email').value = st.email || '';
                    if (document.getElementById('edit-st-prog')) document.getElementById('edit-st-prog').value = st.program_code || '';
                    if (document.getElementById('edit-st-intake-sem')) document.getElementById('edit-st-intake-sem').value = st.intake_semester || '';
                    if (document.getElementById('edit-st-intake-type')) document.getElementById('edit-st-intake-type').value = st.intake_type || 'Intake A';
                    if (document.getElementById('edit-st-type')) document.getElementById('edit-st-type').value = st.student_type || 'Normal';
                    if (document.getElementById('edit-st-pic')) document.getElementById('edit-st-pic').value = st.assigned_pic_id || '';
                    if (document.getElementById('edit-st-payment')) document.getElementById('edit-st-payment').value = st.payment_status || 'paid';
                    
                    const modal = document.getElementById('modal-edit-student');
                    if (modal) modal.style.display = 'flex';
                }
            })
            .catch(() => {
                triggerToast('Could not load student details for editing.', 'error');
            });
    }

    async function saveStaffRoleFromDrawer() {
        if (!currentDrawerStaffId) return;
        if (window.drawerAcademicStaff) {
            const name = document.getElementById('drawer-staff-edit-name');
            const email = document.getElementById('drawer-staff-edit-email');
            if (!name.reportValidity() || !email.reportValidity()) return;
            const button = document.getElementById('drawer-save-staff');
            button.disabled = true;
            try {
                const response = await fetch(`/admin/lecturer/${currentDrawerStaffId}/update`, {
                    method:'POST', headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}'},
                    body:JSON.stringify({name:name.value,email:email.value,role_id:document.getElementById('drawer-role-select').value,staff_position:document.getElementById('drawer-staff-position').value})
                });
                if (!response.ok) {
                    const error = await response.json();
                    throw new Error(Object.values(error.errors || {}).flat()[0] || error.message || 'Staff changes could not be saved.');
                }
                location.reload();
            } catch (error) { triggerToast(error.message, 'error'); button.disabled = false; }
            return;
        }
        const staffName = document.getElementById('drawer-staff-name').textContent;
        const roleId = document.getElementById('drawer-role-select').value;

        // Update table select
        const tableSelect = document.getElementById(`role-select-${currentDrawerStaffId}`);
        if (tableSelect) tableSelect.value = roleId;

        closeStaffDrawer();
        saveStaffRole(currentDrawerStaffId, staffName);
    }

    function openAdminApplicantDrawer(name, id, category, date) {
        document.getElementById('drawer-app-name').textContent = name;
        document.getElementById('drawer-app-id').textContent = id;
        document.getElementById('drawer-app-cat').textContent = category;
        document.getElementById('drawer-app-date').textContent = date;

        document.getElementById('applicant-drawer-backdrop').classList.add('open');
        document.body.style.overflow = 'hidden';
    }

    function closeApplicantDrawer() {
        document.getElementById('applicant-drawer-backdrop').classList.remove('open');
        document.body.style.overflow = '';
    }

    // Modal Helpers
    function openAddStudentModal() {
        document.getElementById('modal-add-student').style.display = 'flex';
    }
    function openAddStaffModal() {
        document.getElementById('modal-add-staff').style.display = 'flex';
    }

    function handleRosterFileSelect(input) {
        if (input.files && input.files[0]) {
            triggerToast(`${input.files[0].name} selected. Complete the intake and payment evidence, then import.`, 'info');
        }
    }

    // Keyboard Shortcuts
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeStudentDrawer();
            closeStaffDrawer();
            closeApplicantDrawer();
            document.getElementById('modal-add-student').style.display = 'none';
            document.getElementById('modal-add-staff').style.display = 'none';
        } else if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            const search = document.getElementById('global-search-input') || document.getElementById('admin-dir-search');
            if (search) search.focus();
        }
    });
</script>
@endsection
