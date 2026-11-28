@extends('layouts.app')

@section('title', 'Student Portal')

@section('content')
@php
    $hasVerifiedGrades = $records->whereIn('source_system',['plo_api','plo_database'])->isNotEmpty();
    $hasVerifiedCredits = $records->isNotEmpty();
    $view = request('view', 'overview');
    if (in_array($view, ['overview', 'dashboard'])) {
        $activeScreen = 'overview';
    } elseif (in_array($view, ['performance', 'progress'])) {
        $activeScreen = 'performance';
    } elseif (in_array($view, ['plan', 'study-plan'])) {
        $activeScreen = 'plan';
    } elseif (in_array($view, ['mqa', 'compliance'])) {
        $activeScreen = 'mqa';
    } else {
        $activeScreen = 'overview';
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

    $cat = $student->student_type ?: ($student->specialStatus ? $student->specialStatus->name : 'Normal');
    $catLower = strtolower($cat);

    // MQA classification mapping helper
    $getClassColor = function($name) {
        $n = strtolower($name ?? '');
        if (str_contains($n, 'core')) return '#2563EB';
        if (str_contains($n, 'discipline')) return '#7C3AED';
        if (str_contains($n, 'elective')) return '#0F766E';
        if (str_contains($n, 'industry')) return '#B54708';
        return '#98A2B3'; // Compulsory / MPU / Slate
    };

    $getClassBadgeClass = function($name) {
        $n = strtolower($name ?? '');
        if (str_contains($n, 'core')) return 'badge-core';
        if (str_contains($n, 'discipline')) return 'badge-ct';
        if (str_contains($n, 'elective')) return 'badge-direct';
        if (str_contains($n, 'industry')) return 'badge-pending';
        return 'badge-neutral';
    };

    // Calculate active schedule semester modules (default Sem 4 or requested)
    $activeSemNo = (int) request('sem', 4);
    if ($activeSemNo < 1 || $activeSemNo > 9) $activeSemNo = 4;
@endphp

<!-- INLINE SVG SPRITE -->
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
    <symbol id="i-search" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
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
    <symbol id="i-trend-up" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/>
    </symbol>
    <symbol id="i-star" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
    </symbol>
    <symbol id="i-list" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/>
    </symbol>
    <symbol id="i-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
    </symbol>
    <symbol id="i-info" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/>
    </symbol>
</svg>

<!-- STYLES -->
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

.i { width: 17px; height: 17px; display: inline-block; vertical-align: middle; flex-shrink: 0; }
.i-sm { width: 14px; height: 14px; }
.i-lg { width: 20px; height: 20px; }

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

.stu-page-container {
    max-width: 1440px;
    margin: 0 auto;
    padding: 0 0.5rem 3.5rem 0.5rem;
}
.stu-eyebrow {
    font-size: 12.5px;
    color: var(--ink-500);
    font-weight: 500;
    margin-bottom: 0.5rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}
.stu-page-h1 {
    font-size: 24px;
    font-weight: 750;
    color: var(--ink-900);
    line-height: 1.25;
    margin: 0 0 0.45rem 0;
}
.stu-helper-text {
    font-size: 13.5px;
    color: var(--ink-500);
    margin: 0;
    line-height: 1.55;
}
.stu-micro-label {
    font-size: 10.5px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.09em;
    color: var(--ink-400);
}
.tabular-nums { font-variant-numeric: tabular-nums; }
.mono-text { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; }

/* Subnav Bar */
.stu-subnav-bar {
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
.stu-subnav-link {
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
.stu-subnav-link:hover {
    background: rgba(255, 255, 255, 0.7);
    color: #0f172a;
}
.stu-subnav-link.active {
    background: #ffffff;
    color: #0f172a;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
    border-color: #e2e8f0;
    font-weight: 700;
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
.btn-ds-sm { height: 32px; padding: 0 12px; font-size: 12px; border-radius: 8px; gap: 6px; }
.btn-primary-ds { background: #0f172a; color: #ffffff; box-shadow: 0 1px 2px rgba(15,23,42,.08); }
.btn-primary-ds:hover { background: #1e293b; color: #ffffff; }
.btn-secondary-ds { background: #ffffff; border-color: #e2e8f0; color: #334155; box-shadow: 0 1px 2px rgba(0,0,0,.03); }
.btn-secondary-ds:hover { background: #f8fafc; color: #0f172a; }
.btn-ghost-ds { background: transparent; color: #2563eb; border: none; }
.btn-ghost-ds:hover { background: #eff6ff; }
.btn-ds:focus-visible { outline: none; box-shadow: 0 0 0 2px #ffffff, 0 0 0 4px #2563eb; }

/* Institutional Card */
.ds-card {
    background: var(--surface);
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    box-shadow: 0 1px 3px rgba(0,0,0,.04), 0 1px 2px -1px rgba(0,0,0,.02);
    margin-bottom: 2rem;
    overflow: hidden;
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
.ds-card-body { padding: 22px 24px 26px; }

/* Badges */
.badge-ds {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    height: 24px;
    padding: 0 11px;
    border-radius: 9999px;
    font-size: 11.5px;
    font-weight: 600;
    white-space: nowrap;
    line-height: 1;
    border: 1px solid transparent;
}
.badge-dot { width: 6px; height: 6px; border-radius: 50%; flex-shrink: 0; }
.badge-pending   { background: #fffbeb;  color: #b45309; border-color: #fef3c7; }
.badge-pending .badge-dot { background: #b45309; }
.badge-approved  { background: #ecfdf5;  color: #047857; border-color: #d1fae5; }
.badge-approved .badge-dot { background: #047857; }
.badge-rejected  { background: #fef2f2;  color: #b91c1c; border-color: #fee2e2; }
.badge-rejected .badge-dot { background: #b91c1c; }
.badge-ct        { background: #eff6ff; color: #1d4ed8; border-color: #dbeafe; }
.badge-ct .badge-dot { background: #1d4ed8; }
.badge-exchange  { background: #f5f3ff; color: #6d28d9; border-color: #ede9fe; }
.badge-exchange .badge-dot { background: #6d28d9; }
.badge-direct    { background: #f0fdf4; color: #15803d; border-color: #dcfce7; }
.badge-direct .badge-dot { background: #15803d; }
.badge-neutral   { background: #f1f5f9; color: #475569; border-color: #e2e8f0; }
.badge-neutral .badge-dot { background: #64748b; }

/* Stat Row & Asymmetrical Hero Grid */
.stat-grid-3 {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1.25rem;
    margin-bottom: 2rem;
}

/* Asymmetric Hero Composition (1.55fr : 1fr) */
.stu-hero-asymmetric-grid {
    display: grid;
    grid-template-columns: 1.55fr 1fr;
    gap: 1.5rem;
    margin-bottom: 2rem;
    align-items: stretch;
}
.stu-hero-featured {
    background: linear-gradient(145deg, #ffffff 0%, #f8faff 100%);
    border: 1px solid #dbeafe;
    border-left: 4px solid var(--blue-700);
    border-radius: 16px;
    padding: 24px 28px;
    box-shadow: 0 4px 16px -2px rgba(29, 78, 216, 0.08);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    transition: transform 0.15s ease, box-shadow 0.15s ease;
}
.stu-hero-featured:hover {
    transform: translateY(-1px);
    box-shadow: 0 8px 24px -4px rgba(29, 78, 216, 0.13);
}
.stu-hero-stack {
    display: flex;
    flex-direction: column;
    gap: 1.25rem;
}
.stu-stack-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 14px;
    padding: 20px 24px;
    box-shadow: 0 1px 3px rgba(16,24,40,.06);
    flex: 1;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    transition: transform 0.15s ease, box-shadow 0.15s ease;
}
.stu-stack-card:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px -2px rgba(16,24,40,.08);
}

/* Asymmetric Bento Layout for MQA */
.mqa-bento-hero {
    display: grid;
    grid-template-columns: 1.15fr 1fr;
    gap: 1.5rem;
    margin-bottom: 1.5rem;
}
.mqa-bento-sub {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1.5rem;
}

.stat-card-ds {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 14px;
    padding: 20px 22px;
    box-shadow: 0 1px 3px rgba(16,24,40,.06);
    transition: transform 0.15s ease, box-shadow 0.15s ease;
}
.stat-card-ds:hover {
    transform: translateY(-1px);
    box-shadow: 0 6px 14px -2px rgba(16,24,40,.08);
}
.stat-card-top {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 0.75rem;
    margin-bottom: 0.75rem;
}
.stat-card-label { font-size: 13.5px; font-weight: 600; color: var(--ink-700); }
.stat-card-num-30 { font-size: 32px; font-weight: 750; color: var(--ink-900); line-height: 1.1; margin-bottom: 0.5rem; }
.stat-card-footer { font-size: 12.5px; color: var(--ink-500); }

/* Canonical Data Tables */
.ds-table-wrap { overflow-x: auto; min-width: 100%; }
.ds-table { width: 100%; border-collapse: collapse; font-size: 13.5px; text-align: left; }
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
.ds-table tbody tr { border-bottom: 1px solid #EEF1F5; transition: background 0.12s ease; }
.ds-table tbody tr:hover { background: var(--surface-2); }
.ds-table tbody td { padding: 14px 20px; vertical-align: middle; color: var(--ink-700); }

/* 3x3 MATRIX STYLES */
.matrix-container-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 14px;
    box-shadow: 0 1px 3px rgba(16,24,40,.06);
    overflow: hidden;
    margin-bottom: 2rem;
}
.matrix-scroll-wrap {
    overflow-x: auto;
    min-width: 100%;
}
.matrix-grid-3x3 {
    display: grid;
    grid-template-columns: 220px repeat(3, minmax(280px, 1fr));
    min-width: 1060px;
    border-collapse: collapse;
}
.matrix-header-cell {
    position: sticky;
    top: 0;
    z-index: 10;
    background: var(--navy-900);
    color: #ffffff;
    padding: 14px 20px;
    font-size: 13px;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: space-between;
    border-right: 1px solid rgba(255,255,255,0.1);
}
.matrix-header-cell:last-child { border-right: none; }
.matrix-year-band {
    background: var(--surface-2);
    border-top: 1px solid var(--border);
    border-right: 1px solid var(--border);
    border-left: 3px solid var(--navy-900);
    padding: 22px 20px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}
.matrix-sem-cell {
    background: #ffffff;
    border-top: 1px solid var(--border);
    border-right: 1px solid var(--border);
    padding: 16px;
    display: flex;
    flex-direction: column;
    gap: 10px;
    min-height: 200px;
}
.matrix-sem-cell:last-child { border-right: none; }
.matrix-sem-cell.current-sem-cell {
    background: #FAFBFF;
}

/* Module Matrix Button Cell */
.matrix-mod-btn {
    display: block;
    width: 100%;
    text-align: left;
    background: #ffffff;
    border: 1px solid var(--border);
    border-radius: 9px;
    border-left: 3.5px solid var(--ink-400);
    padding: 10px 12px;
    cursor: pointer;
    transition: all 0.15s ease;
    box-shadow: 0 1px 2px rgba(16,24,40,.03);
    position: relative;
}
.matrix-mod-btn:hover {
    border-color: var(--border-strong);
    box-shadow: 0 4px 8px -2px rgba(16,24,40,.08);
    transform: translateY(-1px);
}
.matrix-mod-btn.is-retake {
    background: #FFFBFB;
    border-left-color: var(--red-700) !important;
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
.drawer-backdrop.open { display: flex; justify-content: flex-end; opacity: 1; }
.drawer-panel {
    width: 440px;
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
.drawer-backdrop.open .drawer-panel { transform: translateX(0); }
.drawer-header {
    padding: 20px 24px;
    border-bottom: 1px solid var(--border);
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 1rem;
}
.drawer-body {
    padding: 20px 24px;
    overflow-y: auto;
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 18px;
}
.drawer-footer {
    padding: 16px 24px;
    border-top: 1px solid var(--border);
    background: var(--surface-2);
    display: flex;
    align-items: center;
    gap: 8px;
}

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

/* Toast Container */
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

@media (max-width: 1200px) {
    .stat-grid-3 { grid-template-columns: 1fr; }
    .progress-top-grid { grid-template-columns: 1fr !important; }
    .compliance-grid-5 { grid-template-columns: repeat(2, 1fr) !important; }
}
@media (max-width: 640px) {
    .compliance-grid-5 { grid-template-columns: 1fr !important; }
}
</style>

<div class="stu-page-container">

    <!-- 6.1 STUDENT IDENTITY & CREDENTIAL DOSSIER -->
    <div class="ds-card" style="margin-bottom: 1.5rem; background: linear-gradient(145deg, #ffffff 0%, #f8fafc 100%); border: 1px solid var(--border); box-shadow: 0 4px 12px rgba(15,23,42,0.04);">
        <div style="padding: 20px 24px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px; border-bottom: 1px solid var(--border);">
            <div style="display: flex; align-items: center; gap: 16px;">
                <div style="width: 52px; height: 52px; border-radius: 12px; background: {{ $getAvatarGradient($student->name) }}; color: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 20px; font-weight: 700; box-shadow: 0 2px 6px rgba(0,0,0,0.15);">
                    {{ $getInitials($student->name) }}
                </div>
                <div>
                    <h1 class="stu-page-h1" style="margin: 0; font-size: 22px;">{{ $student->name }}</h1>
                    <div style="font-size: 13px; color: var(--ink-500); margin-top: 2px;">
                        Institutional Student Portal • Raffles University
                    </div>
                </div>
            </div>

            <div style="display: flex; align-items: center; gap: 10px;">
                <a href="{{ route('summary') }}" class="btn-ds btn-secondary-ds">
                    <svg class="i" style="color: #f97316;"><use href="#i-star"/></svg>
                    <span>Quick summary</span>
                </a>
            </div>
        </div>

        <!-- Student Credential Facts Grid -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 12px; padding: 16px 24px; background: #ffffff;">
            <div>
                <span class="admin-micro-label" style="display: block; color: var(--ink-400); margin-bottom: 3px;">Student ID</span>
                <span class="mono-text" style="font-size: 14px; font-weight: 700; color: var(--blue-700);">{{ $student->student_id }}</span>
            </div>
            <div>
                <span class="admin-micro-label" style="display: block; color: var(--ink-400); margin-bottom: 3px;">Full Name</span>
                <span style="font-size: 13.5px; font-weight: 600; color: var(--ink-900);">{{ $student->name }}</span>
            </div>
            <div>
                <span class="admin-micro-label" style="display: block; color: var(--ink-400); margin-bottom: 3px;">Programme</span>
                <span class="badge-ds badge-neutral" style="font-weight: 700; color: var(--ink-900); font-size: 12.5px;">{{ $student->program_code ?: 'Not assigned' }}</span>
            </div>
            <div>
                <span class="admin-micro-label" style="display: block; color: var(--ink-400); margin-bottom: 3px;">Intake</span>
                <span style="font-size: 13.5px; font-weight: 600; color: var(--ink-800);">{{ $student->intake_semester ?: 'Not assigned' }}</span>
            </div>
            <div>
                <span class="admin-micro-label" style="display: block; color: var(--ink-400); margin-bottom: 3px;">Intake (A/B)</span>
                <span class="badge-ds badge-neutral" style="font-weight: 600; color: var(--ink-800);">{{ $student->intake_type ?: 'Intake A' }}</span>
            </div>
            <div>
                <span class="admin-micro-label" style="display: block; color: var(--ink-400); margin-bottom: 3px;">Status</span>
                @php $stType = $student->student_type ?: 'Normal'; @endphp
                @if(str_contains(strtolower($stType), 'credit'))
                    <span class="badge-ds badge-ct" style="font-weight: 700;"><span class="badge-dot"></span>Credit Transfer</span>
                @elseif(str_contains(strtolower($stType), 'exchange'))
                    <span class="badge-ds badge-exchange" style="font-weight: 700;"><span class="badge-dot"></span>Exchange Student</span>
                @elseif(str_contains(strtolower($stType), 'international'))
                    <span class="badge-ds badge-direct" style="font-weight: 700;"><span class="badge-dot"></span>International</span>
                @else
                    <span class="badge-ds badge-neutral" style="font-weight: 600;"><span class="badge-dot"></span>Normal</span>
                @endif
            </div>
        </div>

        @if(str_contains(strtolower($student->student_type ?? ''), 'credit') || $student->special_status_id == 1)
            <!-- Credit Transfer Student Callout -->
            <div style="background: #fffbeb; border-top: 1px solid #fef3c7; padding: 12px 24px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <span class="material-symbols-outlined" style="font-size: 20px; color: #b45309; flex-shrink: 0;">description</span>
                    <div style="font-size: 12.5px; color: #92400e;">
                        <strong>Credit Transfer Notice:</strong> As a Credit Transfer student, you must upload your completed Credit Transfer Application Form and previous transcripts so the Program Director can evaluate exemptions.
                    </div>
                </div>
                @if(empty($student->credit_transfer_file))
                    <a href="#ct-upload-section" class="btn-ds btn-primary-ds btn-ds-sm" style="background: #b45309; border: none;">
                        Upload Credit Transfer Form
                    </a>
                @else
                    <span class="badge-ds badge-approved" style="font-size: 11.5px;">Form Submitted ({{ basename($student->credit_transfer_file) }})</span>
                @endif
            </div>
        @endif
    </div>

    <!-- UNIFIED SUBNAV BAR -->
    <nav class="stu-subnav-bar">
        <a href="{{ route('student.dashboard', ['view' => 'overview']) }}" class="stu-subnav-link {{ $activeScreen === 'overview' ? 'active' : '' }}">
            <svg class="i"><use href="#i-grid"/></svg>
            <span>My workspace</span>
        </a>
        <a href="{{ route('student.dashboard', ['view' => 'performance']) }}" class="stu-subnav-link {{ $activeScreen === 'performance' ? 'active' : '' }}">
            <svg class="i"><use href="#i-trend-up"/></svg>
            <span>Academic Progress</span>
        </a>
        <a href="{{ route('student.dashboard', ['view' => 'plan']) }}" class="stu-subnav-link {{ $activeScreen === 'plan' ? 'active' : '' }}">
            <svg class="i"><use href="#i-book"/></svg>
            <span>Study Plan</span>
        </a>
        <a href="{{ route('student.dashboard', ['view' => 'mqa']) }}" class="stu-subnav-link {{ $activeScreen === 'mqa' ? 'active' : '' }}">
            <svg class="i"><use href="#i-shield-check"/></svg>
            <span>MQA Compliance</span>
        </a>
    </nav>

    <!-- =================================================================== -->
    <!-- 6.2 SHARED CT LIFECYCLE CARD (Rendered on Overview + MQA views)    -->
    <!-- =================================================================== -->
    @if($activeScreen === 'overview' || $activeScreen === 'mqa')
        @php
            $isCtApproved = ($student->credit_transfer_status === 'approved');
            $isCtPending = ($student->credit_transfer_status === 'pending');
            $hasCtFile = !empty($student->credit_transfer_file);
            $hasExemptions = isset($exemptedRecords) && $exemptedRecords->isNotEmpty();
        @endphp
        <div id="ct-upload-section" class="ds-card" style="border-left: 4px solid var(--violet-700); margin-bottom: 1.5rem;">
            <div class="ds-card-head">
                <div style="display: flex; align-items: center; gap: 8px;">
                    <div class="icon-tile tile-violet" style="width: 32px; height: 32px;">
                        <svg class="i i-sm"><use href="#i-swap"/></svg>
                    </div>
                    <h2 class="ds-card-title">Credit Transfer Application & Exemption Lifecycle</h2>
                </div>
                <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                    <div class="card-info-wrap" title="Institutional Prior Learning & Direct Course Exemption Assessment">
                        <span class="material-symbols-outlined card-info-icon">info</span>
                        <span class="card-info-popover">Institutional Prior Learning & Direct Course Exemption Assessment</span>
                    </div>

                    @if($hasCtFile)
                        <span class="badge-ds badge-neutral" style="background: var(--blue-100); color: var(--blue-700);"><span class="badge-dot"></span>Document Submitted</span>
                    @else
                        <span class="badge-ds badge-pending" style="background: #f1f5f9; color: var(--ink-600);"><span class="badge-dot"></span>No Dossier Uploaded</span>
                    @endif

                    @if($isCtApproved)
                        <span class="badge-ds badge-approved"><span class="badge-dot"></span>Approved credit decision</span>
                    @elseif($isCtPending)
                        <span class="badge-ds badge-pending"><span class="badge-dot"></span>Pending PD Approval</span>
                    @else
                        <span class="badge-ds badge-neutral"><span class="badge-dot"></span>Ready for Application</span>
                    @endif
                </div>
            </div>
            <div class="ds-card-body">
                <!-- Status Banner -->
                @if($isCtApproved)
                    <div style="background: var(--green-100); border: 1px solid rgba(6,118,71,0.2); border-radius: 9px; padding: 12px 16px; margin-bottom: 12px; display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap;">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <div style="width: 22px; height: 22px; border-radius: 50%; background: var(--green-700); color: #ffffff; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                <svg class="i" style="width: 12px; height: 12px;"><use href="#i-check"/></svg>
                            </div>
                            <div style="font-size: 13px; color: var(--green-700); font-weight: 500;">
                                <strong>Credit decision status: Approved</strong> &bull; Endorsed on {{ $student->credit_transfer_reviewed_at ? $student->credit_transfer_reviewed_at->format('d M Y') : 'Department Clearance' }}; only formally awarded exemptions count towards completed credits.
                            </div>
                        </div>
                        @if($hasCtFile)
                            <a href="{{ asset('storage/' . $student->credit_transfer_file) }}" target="_blank" class="btn-ds btn-ghost-ds btn-ds-sm" style="background: rgba(255,255,255,0.7); color: var(--green-700); border: 1px solid rgba(6,118,71,0.3);">
                                <svg class="i i-sm"><use href="#i-download"/></svg>
                                <span>View Submitted Dossier</span>
                            </a>
                        @endif
                    </div>
                @elseif($isCtPending)
                    <div style="background: var(--amber-100); border: 1px solid rgba(181,71,8,0.2); border-radius: 9px; padding: 12px 16px; margin-bottom: 12px; display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap;">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <div style="width: 22px; height: 22px; border-radius: 50%; background: var(--amber-700); color: #ffffff; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                <svg class="i" style="width: 12px; height: 12px;"><use href="#i-clock"/></svg>
                            </div>
                            <div style="font-size: 13px; color: var(--amber-700); font-weight: 500;">
                                <strong>Pending Program Director Review:</strong> Syllabus comparison and credit transfer assessment is awaiting departmental sign-off in the PD Review Queue.
                            </div>
                        </div>
                        @if($hasCtFile)
                            <a href="{{ asset('storage/' . $student->credit_transfer_file) }}" target="_blank" class="btn-ds btn-ghost-ds btn-ds-sm" style="background: rgba(255,255,255,0.7); color: var(--amber-700); border: 1px solid rgba(181,71,8,0.3);">
                                <svg class="i i-sm"><use href="#i-download"/></svg>
                                <span>View Submitted Dossier</span>
                            </a>
                        @endif
                    </div>
                @else
                    <div style="background: #f8fafc; border: 1px solid var(--border); border-radius: 9px; padding: 12px 16px; margin-bottom: 12px; display: flex; align-items: center; gap: 10px;">
                        <div style="width: 22px; height: 22px; border-radius: 50%; background: var(--blue-700); color: #ffffff; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                            <svg class="i" style="width: 12px; height: 12px;"><use href="#i-info"/></svg>
                        </div>
                        <div style="font-size: 13px; color: var(--ink-700); font-weight: 500;">
                            <strong>Ready to Apply:</strong> If you transferred from a recognized diploma, matriculation, or possess certified prior learning, upload your syllabus mapping and official transcript below to initiate course exemption evaluation.
                        </div>
                    </div>
                @endif

                <!-- Remarks Row -->
                @if($student->credit_transfer_remarks)
                    <div style="font-size: 12.5px; color: var(--ink-500); font-style: italic; margin-bottom: 1rem; padding-left: 6px;">
                        Program Director Remarks: "{{ $student->credit_transfer_remarks }}"
                    </div>
                @endif

                <!-- Exempted Modules Table (If any exist) -->
                @if($hasExemptions)
                    <div style="margin-bottom: 1.25rem;">
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.5rem;">
                            <div style="font-size: 12px; font-weight: 700; text-transform: uppercase; color: var(--ink-700); display: flex; align-items: center; gap: 6px;">
                                <svg class="i i-sm" style="color: var(--green-700);"><use href="#i-check"/></svg>
                                <span>Confirmed Module Exemptions ({{ $totalExemptedCredits ?? $exemptedRecords->sum(fn($r) => $r->module ? $r->module->credit_hours : 0) }} Total Credits Waived)</span>
                            </div>
                            <span class="badge-ds badge-approved" style="font-size: 11px;">MQA Transfer Recognized</span>
                        </div>
                        <div style="border: 1px solid var(--border); border-radius: 8px; overflow: hidden; background: #ffffff;">
                            <table style="width: 100%; border-collapse: collapse; font-size: 12px; text-align: left;">
                                <thead style="background: #f8fafc; border-bottom: 1px solid var(--border);">
                                    <tr>
                                        <th style="padding: 8px 12px; font-weight: 600; color: var(--ink-700);">Module Code & Name</th>
                                        <th style="padding: 8px 12px; font-weight: 600; color: var(--ink-700);">Classification</th>
                                        <th style="padding: 8px 12px; font-weight: 600; color: var(--ink-700); text-align: center;">Credits</th>
                                        <th style="padding: 8px 12px; font-weight: 600; color: var(--ink-700); text-align: center;">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($exemptedRecords as $exRec)
                                        <tr style="border-bottom: 1px solid #f1f5f9;">
                                            <td style="padding: 8px 12px;">
                                                <strong class="mono-text" style="color: var(--blue-700);">{{ $exRec->module ? ($exRec->module->module_code ?? $exRec->module->code) : 'MOD' }}</strong>
                                                <span style="color: var(--ink-800); margin-left: 6px;">{{ $exRec->module ? ($exRec->module->module_name ?? $exRec->module->name) : 'Exempted Module' }}</span>
                                            </td>
                                            <td style="padding: 8px 12px;">
                                                <span class="badge-ds badge-ct">{{ $exRec->module && $exRec->module->classification ? $exRec->module->classification->name : 'Core' }}</span>
                                            </td>
                                            <td style="padding: 8px 12px; text-align: center; font-weight: 700; color: var(--ink-800);">
                                                {{ $exRec->module ? $exRec->module->credit_hours : 3 }} Cr
                                            </td>
                                            <td style="padding: 8px 12px; text-align: center;">
                                                <span class="badge-ds badge-approved" style="background: var(--green-100); color: var(--green-700);">
                                                    <span class="badge-dot"></span>EX (Exempted)
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

                <!-- Upload / Re-upload Row -->
                <div style="border-top: 1px solid var(--border); padding-top: 14px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
                    <div>
                        <div style="font-size: 12.5px; font-weight: 600; color: var(--ink-900);">
                            {{ $hasCtFile ? 'Submit Revised Transcripts or Additional Evidence:' : 'Submit Credit Transfer Documents & Prior Transcripts:' }}
                        </div>
                        <div style="font-size: 11.5px; color: var(--ink-500); margin-top: 2px;">
                            Supported formats: PDF, PNG, JPG, DOCX, XLSX (Max 10MB). Automatically routed to Program Director queue.
                        </div>
                    </div>
                    <form id="ct-upload-form" action="{{ route('student.upload-credit-transfer') }}" method="POST" enctype="multipart/form-data" style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                        @csrf
                        <label for="ct-file-input" id="ct-file-label" style="height: 34px; padding: 0 12px; border-radius: 7px; border: 1px dashed var(--border-strong); background: var(--surface-2); font-size: 12px; color: var(--ink-600); display: inline-flex; align-items: center; cursor: pointer; transition: all 0.15s ease;">
                            <span id="ct-file-label-text">Choose PDF/Document…</span>
                        </label>
                        <input type="file" name="credit_transfer_file" id="ct-file-input" accept=".pdf,.png,.jpg,.jpeg,.doc,.docx,.xlsx,.csv" style="display: none;" onchange="handleCtFileChosen(this)">
                        <button type="button" id="btn-upload-ct" onclick="submitCtFormUpload()" class="btn-ds btn-primary-ds btn-ds-sm" style="height: 34px;">
                            <svg class="i i-sm"><use href="#i-upload"/></svg>
                            <span>{{ $hasCtFile ? 'Upload New File' : 'Upload Application' }}</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    @endif


    <!-- =================================================================== -->
    <!-- SCREEN 1: DASHBOARD OVERVIEW                                        -->
    <!-- =================================================================== -->
    @if($activeScreen === 'overview')
        <!-- ASYMMETRICAL HERO GRID (1.55fr : 1fr) -->
        <div class="stu-hero-asymmetric-grid">
            <!-- LEFT DOMINANT HERO CARD: ACTIVE SEMESTER GPA & STANDING -->
            <div class="stu-hero-featured">
                <div>
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.75rem;">
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <div class="icon-tile tile-blue" style="width: 36px; height: 36px;">
                                <svg class="i"><use href="#i-star"/></svg>
                            </div>
                            <div>
                                <span class="stu-micro-label" style="color: var(--blue-700);">Current Academic Standing</span>
                                <div style="font-size: 14px; font-weight: 700; color: var(--ink-900);">Latest Recorded Semester GPA</div>
                            </div>
                        </div>
                        <span class="badge-ds badge-approved"><span class="badge-dot"></span>{{ count($performanceRows) ? 'Recorded results' : 'Awaiting results' }}</span>
                    </div>

                    <div style="display: flex; align-items: baseline; gap: 14px; margin: 0.6rem 0;">
                        <div class="stat-card-num-30 tabular-nums" style="font-size: 38px; color: var(--ink-900); margin: 0;">{{ number_format($semesterGpa, 2) }}</div>
                        <div style="background: var(--green-100); color: var(--green-700); padding: 3px 8px; border-radius: 6px; font-size: 12px; font-weight: 700; display: inline-flex; align-items: center; gap: 4px;">
                            <svg class="i i-sm" style="width: 12px; height: 12px;"><use href="#i-trend-up"/></svg>
                            <span>{{ count($performanceRows) }} recorded semesters</span>
                        </div>
                    </div>

                    <p style="font-size: 12.5px; color: var(--ink-500); margin: 0 0 1rem 0; line-height: 1.45;">
                        Your weighted grade point averages are calculated from institutional assessment records. View Academic Progress for the semester breakdown.
                    </p>
                </div>

                <div style="display: flex; align-items: center; justify-content: space-between; pt: 0.5rem; border-top: 1px solid #eff6ff; padding-top: 12px;">
                    <span style="font-size: 12px; color: var(--ink-500);">Student category: {{ $cat }}</span>
                    <a href="{{ route('student.dashboard', ['view' => 'performance']) }}" class="btn-ds btn-ghost-ds btn-ds-sm" style="padding: 0 8px;">
                        <span>View Grade Trajectory</span>
                        <svg class="i i-sm"><use href="#i-chevron-right"/></svg>
                    </a>
                </div>
            </div>

            <!-- RIGHT ASYMMETRICAL STACKED METRIC DOCKET -->
            <div class="stu-hero-stack">
                <!-- Stack Card 1: Cumulative CGPA -->
                <div class="stu-stack-card">
                    <div class="stat-card-top">
                        <div class="stat-card-label">Cumulative CGPA</div>
                        <div class="icon-tile tile-violet" style="width: 32px; height: 32px;">
                            <svg class="i i-sm"><use href="#i-trend-up"/></svg>
                        </div>
                    </div>
                    <div class="stat-card-num-30 tabular-nums" style="font-size: 26px; margin-bottom: 2px;">{{ $hasVerifiedGrades?number_format($cgpa, 2):'Not available yet' }}</div>
                    <div class="stat-card-footer" style="font-size: 11.5px;">Grade points from official PLO syncs</div>
                </div>

                <!-- Stack Card 2: Graduation Credits -->
                <div class="stu-stack-card">
                    <div class="stat-card-top">
                        <div class="stat-card-label">Graduation Credits</div>
                        <div class="icon-tile tile-amber" style="width: 32px; height: 32px;">
                            <svg class="i i-sm"><use href="#i-cap"/></svg>
                        </div>
                    </div>
                    <div class="stat-card-num-30 tabular-nums" style="font-size: 26px; margin-bottom: 4px;">
                        {{ $hasVerifiedCredits?$totalCreditsCompleted:'Not available yet' }} <span style="font-size: 14px; font-weight: 500; color: var(--ink-400);">/ {{ $targetTotalCredits > 0 ? $targetTotalCredits . ' Cr' : 'Requirement not configured' }}</span>
                    </div>
                    <div style="width: 100%; height: 6px; border-radius: 9999px; background: #EEF1F5; overflow: hidden; margin-bottom: 0.25rem;">
                        <div style="width: {{ min(100, round((($totalCreditsCompleted) / (max(1, $targetTotalCredits))) * 100)) }}%; height: 100%; background: var(--amber-700); border-radius: 9999px;"></div>
                    </div>
                    <div class="stat-card-footer" style="font-size: 11.5px;">{{ $targetTotalCredits > 0 ? $pendingCredits . ' credits remaining' : 'Programme requirement not configured' }}</div>
                </div>
            </div>
        </div>

        <!-- Hidden compat stat-grid-3 elements for backwards selector safety -->
        <div style="display: none;" class="stat-grid-3">
            <div class="stat-card-ds"><div class="stat-card-label">Semester GPA</div><div class="stat-card-num-30 tabular-nums">{{ number_format($semesterGpa, 2) }}</div></div>
            <div class="stat-card-ds"><div class="stat-card-label">Cumulative CGPA</div><div class="stat-card-num-30 tabular-nums">{{ $hasVerifiedGrades?number_format($cgpa, 2):'Not available yet' }}</div></div>
            <div class="stat-card-ds"><div class="stat-card-label">Graduation Credits</div><div class="stat-card-num-30 tabular-nums">{{ $hasVerifiedCredits?$totalCreditsCompleted:'Not available yet' }}</div></div>
        </div>

        <!-- 6.4 ACTIVE STUDY SCHEDULE CARD (Static Client-Side Semester Pager) -->
        <div class="ds-card" id="student-schedule-container">
            <div class="ds-card-head">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <button type="button" id="btn-prev-sem" onclick="navigateScheduleSem({{ max(1, $activeSemNo - 1) }})" class="btn-ds btn-secondary-ds btn-ds-sm" {{ $activeSemNo <= 1 ? 'disabled' : '' }} aria-label="Previous Semester">
                        <svg class="i i-sm"><use href="#i-chevron-left"/></svg>
                    </button>
                    <div id="sem-header-label" style="font-size: 14.5px; font-weight: 700; color: var(--ink-900);">
                        Semester {{ $activeSemNo }}
                    </div>
                    @php
                        $initMods = $realPlanModules->where('semester_no', $activeSemNo);
                        $initCredits = $initMods->sum('credit_hours');
                    @endphp
                    <span class="badge-ds badge-neutral tabular-nums" id="sem-credits-badge">
                        {{ $initCredits }} Cr
                    </span>
                    <button type="button" id="btn-next-sem" onclick="navigateScheduleSem({{ min(9, $activeSemNo + 1) }})" class="btn-ds btn-secondary-ds btn-ds-sm" {{ $activeSemNo >= 9 ? 'disabled' : '' }} aria-label="Next Semester">
                        <svg class="i i-sm"><use href="#i-chevron-right"/></svg>
                    </button>
                </div>

                <div style="display: flex; align-items: center; gap: 8px;">
                    <a href="{{ route('student.dashboard', ['view' => 'performance']) }}" class="btn-ds btn-ghost-ds btn-ds-sm">
                        <span>Recent semester performance</span>
                        <svg class="i i-sm"><use href="#i-chevron-right"/></svg>
                    </a>
                </div>
            </div>

            @for($sem = 1; $sem <= 9; $sem++)
                @php
                    $semMods = $realPlanModules->where('semester_no', $sem);
                    $semCredits = $semMods->sum('credit_hours');
                @endphp
                <div class="schedule-sem-pane" id="schedule-sem-pane-{{ $sem }}" style="{{ $sem === $activeSemNo ? '' : 'display: none;' }}" data-sem="{{ $sem }}" data-credits="{{ $semCredits }}">
                    <div class="ds-table-wrap">
                        <table class="ds-table">
                            <thead>
                                <tr>
                                    <th scope="col" style="width: 12%;">Semester</th>
                                    <th scope="col" style="width: 16%;">Module Code</th>
                                    <th scope="col" style="width: 34%;">Module Name</th>
                                    <th scope="col" style="width: 12%;">Credits</th>
                                    <th scope="col" style="width: 14%;">MQA Classification</th>
                                    <th scope="col" style="width: 12%; text-align: right;">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($semMods as $m)
                                    <tr>
                                        <td>Sem {{ $sem }}</td>
                                        <td class="mono-text" style="font-weight: 600;">{{ $m['module_code'] }}</td>
                                        <td style="font-weight: 600; color: var(--ink-900);">{{ $m['module_name'] }}</td>
                                        <td class="tabular-nums">{{ $m['credit_hours'] }} Cr</td>
                                        <td><span class="badge-ds {{ $getClassBadgeClass($m['classification_name']) }}">{{ strtoupper($m['classification_name']) }}</span></td>
                                        <td style="text-align: right;">
                                            @if(($m['current_grade'] ?? '') === 'EX')
                                                <span class="badge-ds badge-approved"><span class="badge-dot"></span>EX (Exempted)</span>
                                            @elseif($m['current_grade'] && $m['current_grade'] !== 'Pending')
                                                <span class="badge-ds badge-approved"><span class="badge-dot"></span>Grade {{ $m['current_grade'] }}</span>
                                            @else
                                                <span class="badge-ds badge-neutral"><span class="badge-dot"></span>Planned</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" style="text-align: center; color: var(--ink-400); padding: 2rem;">
                                            No published module schedules available for Semester {{ $sem }}.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div style="padding: 12px 20px; border-top: 1px solid var(--border); font-size: 12px; color: var(--ink-500);">
                        Showing {{ $semMods->count() }} modules &bull; {{ $semCredits }} credits scheduled for Semester {{ $sem }}
                    </div>
                </div>
            @endfor
        </div>
    @endif


    <!-- =================================================================== -->
    <!-- SCREEN 2: ACADEMIC PROGRESS                                         -->
    <!-- =================================================================== -->
    @if($activeScreen === 'performance')
        <div style="margin-bottom: 1.25rem;">
            <h1 class="stu-page-h1">Academic progress</h1>
            <p class="stu-helper-text">Review verified grades, completed credits and programme requirements.</p>
        </div>

        @include('student.partials.performance')
    @endif

    <!-- =================================================================== -->
    <!-- SCREEN 3: 3×3 STUDY PLAN MATRIX (The Centerpiece)                 -->
    <!-- =================================================================== -->
    @if($activeScreen === 'plan')
        <div style="margin-bottom: 1.25rem;">
            <div class="stu-micro-label" style="margin-bottom: 2px;">Dual-View Study Plan Access</div>
            <h1 class="stu-page-h1">Individualized Study Plan</h1>
            <p><a class="btn-ds btn-primary-ds" href="{{ route('student-personal-plan') }}">Open approved personalised semester schedule</a></p>
            <p class="stu-helper-text">
                Your real / actual curriculum sequence &mdash; dynamically incorporates credit transfer exemptions, course retakes, failed module repeats, and individualized overrides.
            </p>
        </div>

        <!-- Toggle between Real / Actual Plan and Default Master Baseline -->
        <div class="wf-actions student-plan-actions">
            <button type="button" id="btn-show-actual-plan" onclick="switchMatrixPlanView('actual')" class="btn-ds btn-primary-ds btn-ds-sm">
                <span>Real / Actual Individualized Study Plan</span>
            </button>
            <button type="button" id="btn-show-default-plan" onclick="switchMatrixPlanView('default')" class="btn-ds btn-secondary-ds btn-ds-sm">
                <span>Default Study Plan Master Baseline</span>
            </button>
        </div>

        <div class="matrix-container-card">
            <div class="ds-card-head">
                <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                    <h2 class="ds-card-title" id="matrix-title-heading">Study Plan Sequence</h2>
                    <span class="badge-ds badge-neutral tabular-nums">{{ $realPlanModules->count() }} Modules</span>
                    <span class="badge-ds badge-neutral tabular-nums">{{ $realPlanModules->sum('credit_hours') }} Credits</span>
                    <span class="badge-ds badge-pending"><span class="badge-dot"></span>Current: Year {{ (int) ceil(($student->current_semester ?: 1) / 3) }} &bull; Sem {{ $student->current_semester ?: 1 }}</span>
                </div>

                <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                    <!-- Classification Legend Chips -->
                    <div class="matrix-legend-bar" style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap; font-size: 11.5px;">
                        <span style="display: flex; align-items: center; gap: 4px;"><span style="width: 10px; height: 10px; border-radius: 2px; background: #98A2B3;"></span>Compulsory / MPU</span>
                        <span style="display: flex; align-items: center; gap: 4px;"><span style="width: 10px; height: 10px; border-radius: 2px; background: #2563EB;"></span>Core</span>
                        <span style="display: flex; align-items: center; gap: 4px;"><span style="width: 10px; height: 10px; border-radius: 2px; background: #7C3AED;"></span>Discipline</span>
                        <span style="display: flex; align-items: center; gap: 4px;"><span style="width: 10px; height: 10px; border-radius: 2px; background: #0F766E;"></span>Elective</span>
                        <span style="display: flex; align-items: center; gap: 4px;"><span style="width: 10px; height: 10px; border-radius: 2px; background: #B54708;"></span>Industry</span>
                    </div>

                    <div class="card-info-wrap" title="Interactive 3x3 degree matrix mapping multi-year course sequences, retakes, and prerequisites.">
                        <span class="material-symbols-outlined card-info-icon">info</span>
                        <span class="card-info-popover">Interactive 3x3 degree matrix mapping multi-year course sequences, retakes, and prerequisites.</span>
                    </div>
                </div>
            </div>

            <!-- Explanatory Note -->
            <div style="padding: 10px 20px; background: var(--surface-2); border-bottom: 1px solid var(--border); font-size: 12px; color: var(--ink-500);">
                3×3 matrix layout &mdash; one row per academic year, three semester columns. Click any module for details. Retakes and exemptions are marked in-line.
            </div>

            <!-- Real / Actual Individualized Plan Container -->
            <div id="actual-plan-matrix-container" class="matrix-scroll-wrap">
                @php $planData = $matrix; $isPlanActual = true; @endphp
                <div class="matrix-grid-3x3">
                    <!-- HEADER ROW (Sticky) -->
                    <div class="matrix-header-cell">
                        <span>Year / Semester &mdash; 3×3 matrix</span>
                    </div>
                    <div class="matrix-header-cell">
                        <span>{{ $planData['years'][1]['sem1_label'] ?? 'Sem 1' }}</span>
                        <span class="badge-ds badge-neutral matrix-sem-subtotal" style="background: rgba(255,255,255,0.2); color:#fff; height:19px; font-size:10px;">{{ $planData['years'][1]['sem1_credits'] ?? 0 }} Cr</span>
                    </div>
                    <div class="matrix-header-cell">
                        <span>{{ $planData['years'][1]['sem2_label'] ?? 'Sem 2' }}</span>
                        <span class="badge-ds badge-neutral matrix-sem-subtotal" style="background: rgba(255,255,255,0.2); color:#fff; height:19px; font-size:10px;">{{ $planData['years'][1]['sem2_credits'] ?? 0 }} Cr</span>
                    </div>
                    <div class="matrix-header-cell">
                        <span>{{ $planData['years'][1]['sem3_label'] ?? 'Sem 3' }}</span>
                        <span class="badge-ds badge-neutral matrix-sem-subtotal" style="background: rgba(255,255,255,0.2); color:#fff; height:19px; font-size:10px;">{{ $planData['years'][1]['sem3_credits'] ?? 0 }} Cr</span>
                    </div>

                    @foreach($planData['years'] as $yNum => $yearData)
                        <!-- Year Band -->
                        <div class="matrix-year-band">
                            @php
                                $yTitle = ($yNum == 1) ? 'YEAR 1: Foundation & Core Curriculum' : (($yNum == 2) ? 'YEAR 2: Intermediate & Specialization Track' : 'YEAR 3: Advanced & Capstone/Internship');
                            @endphp
                            <div class="stu-micro-label" style="color: var(--blue-700);">{!! $yTitle !!}</div>
                            <div style="font-size: 14px; font-weight: 700; color: var(--ink-900); margin: 2px 0;">Year {{ $yNum }} Curriculum</div>
                            <div style="font-size: 11px; font-weight: 700; color: var(--blue-700);">
                                Total: {{ ($yearData['sem1_credits'] ?? 0) + ($yearData['sem2_credits'] ?? 0) + ($yearData['sem3_credits'] ?? 0) }} Credits
                            </div>
                        </div>

                        @php
                            $sem1Mods = collect($yearData['rows'])->pluck('sem1')->filter()->values();
                            $sem2Mods = collect($yearData['rows'])->pluck('sem2')->filter()->values();
                            $sem3Mods = collect($yearData['rows'])->pluck('sem3')->filter()->values();
                            $s1Num = ($yNum - 1) * 3 + 1;
                            $s2Num = ($yNum - 1) * 3 + 2;
                            $s3Num = ($yNum - 1) * 3 + 3;
                            $curSem = $student->current_semester ?? 1;
                        @endphp

                        <!-- Sem 1 Cell -->
                        <div class="matrix-sem-cell {{ $s1Num == $curSem ? 'current-sem-cell' : '' }}">
                            @if($s1Num == $curSem)
                                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 4px;">
                                    <span class="badge-ds badge-pending" style="height: 18px; font-size: 9.5px;"><span class="badge-dot"></span>Current semester</span>
                                </div>
                            @endif
                            @forelse($sem1Mods as $mod)
                                @php
                                    $rec = $records->where('module_id', $mod->id)->first();
                                    $isPassed = $rec && ($rec->is_latest_passing_attempt || in_array($rec->grade, ['A+','A','A-','B+','B','B-','C+','C','P']));
                                    $isEx = ($rec && $rec->grade === 'EX');
                                    $isFailed = $rec && ($rec->grade === 'F');
                                    $grade = $isEx ? 'EX' : ($isPassed ? $rec->grade : ($isFailed ? 'Retaken' : ($s1Num == $curSem ? 'Enrolled' : 'Planned')));
                                    $preMet = $mod->prereq_met ?? true;
                                @endphp
                                @include('student.partials.matrix-module-btn', [
                                    'code' => $mod->module_code,
                                    'name' => $mod->module_name,
                                    'cr' => $mod->credit_hours,
                                    'cls' => $mod->classification->name ?? 'Core',
                                    'grade' => $grade,
                                    'pre' => $mod->prerequisite ? $mod->prerequisite->module_code : null,
                                    'prereqMet' => $preMet,
                                    'isRetake' => $isFailed
                                ])
                            @empty
                                <div style="font-size: 11px; color: var(--ink-400); font-style: italic; padding: 6px 0;">No scheduled modules</div>
                            @endforelse
                        </div>

                        <!-- Sem 2 Cell -->
                        <div class="matrix-sem-cell {{ $s2Num == $curSem ? 'current-sem-cell' : '' }}">
                            @if($s2Num == $curSem)
                                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 4px;">
                                    <span class="badge-ds badge-pending" style="height: 18px; font-size: 9.5px;"><span class="badge-dot"></span>Current semester</span>
                                </div>
                            @endif
                            @forelse($sem2Mods as $mod)
                                @php
                                    $rec = $records->where('module_id', $mod->id)->first();
                                    $isPassed = $rec && ($rec->is_latest_passing_attempt || in_array($rec->grade, ['A+','A','A-','B+','B','B-','C+','C','P']));
                                    $isEx = ($rec && $rec->grade === 'EX');
                                    $isFailed = $rec && ($rec->grade === 'F');
                                    $grade = $isEx ? 'EX' : ($isPassed ? $rec->grade : ($isFailed ? 'Retaken' : ($s2Num == $curSem ? 'Enrolled' : 'Planned')));
                                    $preMet = $mod->prereq_met ?? true;
                                @endphp
                                @include('student.partials.matrix-module-btn', [
                                    'code' => $mod->module_code,
                                    'name' => $mod->module_name,
                                    'cr' => $mod->credit_hours,
                                    'cls' => $mod->classification->name ?? 'Core',
                                    'grade' => $grade,
                                    'pre' => $mod->prerequisite ? $mod->prerequisite->module_code : null,
                                    'prereqMet' => $preMet,
                                    'isRetake' => $isFailed
                                ])
                            @empty
                                <div style="font-size: 11px; color: var(--ink-400); font-style: italic; padding: 6px 0;">No scheduled modules</div>
                            @endforelse
                        </div>

                        <!-- Sem 3 Cell -->
                        <div class="matrix-sem-cell {{ $s3Num == $curSem ? 'current-sem-cell' : '' }}">
                            @if($s3Num == $curSem)
                                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 4px;">
                                    <span class="badge-ds badge-pending" style="height: 18px; font-size: 9.5px;"><span class="badge-dot"></span>Current semester</span>
                                </div>
                            @endif
                            @forelse($sem3Mods as $mod)
                                @php
                                    $rec = $records->where('module_id', $mod->id)->first();
                                    $isPassed = $rec && ($rec->is_latest_passing_attempt || in_array($rec->grade, ['A+','A','A-','B+','B','B-','C+','C','P']));
                                    $isEx = ($rec && $rec->grade === 'EX');
                                    $isFailed = $rec && ($rec->grade === 'F');
                                    $grade = $isEx ? 'EX' : ($isPassed ? $rec->grade : ($isFailed ? 'Retaken' : ($s3Num == $curSem ? 'Enrolled' : 'Planned')));
                                    $preMet = $mod->prereq_met ?? true;
                                @endphp
                                @include('student.partials.matrix-module-btn', [
                                    'code' => $mod->module_code,
                                    'name' => $mod->module_name,
                                    'cr' => $mod->credit_hours,
                                    'cls' => $mod->classification->name ?? 'Core',
                                    'grade' => $grade,
                                    'pre' => $mod->prerequisite ? $mod->prerequisite->module_code : null,
                                    'prereqMet' => $preMet,
                                    'isRetake' => $isFailed
                                ])
                            @empty
                                <div style="font-size: 11px; color: var(--ink-400); font-style: italic; padding: 6px 0;">No scheduled modules</div>
                            @endforelse
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Default Study Plan Master Baseline Container -->
            <div id="default-plan-matrix-container" class="matrix-scroll-wrap" style="display: none;">
                @php $planData = $defaultMatrix ?? $matrix; $isPlanActual = false; @endphp
                <div class="matrix-grid-3x3">
                    <!-- HEADER ROW (Sticky) -->
                    <div class="matrix-header-cell">
                        <span>Year / Semester &mdash; Master Baseline</span>
                    </div>
                    <div class="matrix-header-cell">
                        <span>{{ $planData['years'][1]['sem1_label'] ?? 'Sem 1' }}</span>
                        <span class="badge-ds badge-neutral matrix-sem-subtotal" style="background: rgba(255,255,255,0.2); color:#fff; height:19px; font-size:10px;">{{ $planData['years'][1]['sem1_credits'] ?? 0 }} Cr</span>
                    </div>
                    <div class="matrix-header-cell">
                        <span>{{ $planData['years'][1]['sem2_label'] ?? 'Sem 2' }}</span>
                        <span class="badge-ds badge-neutral matrix-sem-subtotal" style="background: rgba(255,255,255,0.2); color:#fff; height:19px; font-size:10px;">{{ $planData['years'][1]['sem2_credits'] ?? 0 }} Cr</span>
                    </div>
                    <div class="matrix-header-cell">
                        <span>{{ $planData['years'][1]['sem3_label'] ?? 'Sem 3' }}</span>
                        <span class="badge-ds badge-neutral matrix-sem-subtotal" style="background: rgba(255,255,255,0.2); color:#fff; height:19px; font-size:10px;">{{ $planData['years'][1]['sem3_credits'] ?? 0 }} Cr</span>
                    </div>

                    @foreach($planData['years'] as $yNum => $yearData)
                        <!-- Year Band -->
                        <div class="matrix-year-band">
                            @php
                                $yTitle = ($yNum == 1) ? 'YEAR 1: Foundation & Core Curriculum' : (($yNum == 2) ? 'YEAR 2: Intermediate & Specialization Track' : 'YEAR 3: Advanced & Capstone/Internship');
                            @endphp
                            <div class="stu-micro-label" style="color: var(--blue-700);">{!! $yTitle !!}</div>
                            <div style="font-size: 14px; font-weight: 700; color: var(--ink-900); margin: 2px 0;">Standard Degree Pathway</div>
                            <div style="font-size: 11px; font-weight: 700; color: var(--blue-700);">
                                Total: {{ ($yearData['sem1_credits'] ?? 0) + ($yearData['sem2_credits'] ?? 0) + ($yearData['sem3_credits'] ?? 0) }} Credits
                            </div>
                        </div>

                        @php
                            $sem1Mods = collect($yearData['rows'])->pluck('sem1')->filter()->values();
                            $sem2Mods = collect($yearData['rows'])->pluck('sem2')->filter()->values();
                            $sem3Mods = collect($yearData['rows'])->pluck('sem3')->filter()->values();
                            $s1Num = ($yNum - 1) * 3 + 1;
                            $s2Num = ($yNum - 1) * 3 + 2;
                            $s3Num = ($yNum - 1) * 3 + 3;
                        @endphp

                        <!-- Sem 1 Cell -->
                        <div class="matrix-sem-cell">
                            @forelse($sem1Mods as $mod)
                                @include('student.partials.matrix-module-btn', [
                                    'code' => $mod->module_code,
                                    'name' => $mod->module_name,
                                    'cr' => $mod->credit_hours,
                                    'cls' => $mod->classification->name ?? 'Core',
                                    'grade' => 'Planned',
                                    'pre' => $mod->prerequisite ? $mod->prerequisite->module_code : null,
                                    'prereqMet' => true,
                                    'isRetake' => false
                                ])
                            @empty
                                <div style="font-size: 11px; color: var(--ink-400); font-style: italic; padding: 6px 0;">No scheduled modules</div>
                            @endforelse
                        </div>

                        <!-- Sem 2 Cell -->
                        <div class="matrix-sem-cell">
                            @forelse($sem2Mods as $mod)
                                @include('student.partials.matrix-module-btn', [
                                    'code' => $mod->module_code,
                                    'name' => $mod->module_name,
                                    'cr' => $mod->credit_hours,
                                    'cls' => $mod->classification->name ?? 'Core',
                                    'grade' => 'Planned',
                                    'pre' => $mod->prerequisite ? $mod->prerequisite->module_code : null,
                                    'prereqMet' => true,
                                    'isRetake' => false
                                ])
                            @empty
                                <div style="font-size: 11px; color: var(--ink-400); font-style: italic; padding: 6px 0;">No scheduled modules</div>
                            @endforelse
                        </div>

                        <!-- Sem 3 Cell -->
                        <div class="matrix-sem-cell">
                            @forelse($sem3Mods as $mod)
                                @include('student.partials.matrix-module-btn', [
                                    'code' => $mod->module_code,
                                    'name' => $mod->module_name,
                                    'cr' => $mod->credit_hours,
                                    'cls' => $mod->classification->name ?? 'Core',
                                    'grade' => 'Planned',
                                    'pre' => $mod->prerequisite ? $mod->prerequisite->module_code : null,
                                    'prereqMet' => true,
                                    'isRetake' => false
                                ])
                            @empty
                                <div style="font-size: 11px; color: var(--ink-400); font-style: italic; padding: 6px 0;">No scheduled modules</div>
                            @endforelse
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Matrix Footer -->
            <div style="padding: 14px 20px; border-top: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; font-size: 12px; color: var(--ink-500);">
                <div class="tabular-nums">
                    {{ $matrix['total_enrolled_credits'] ?? 0 }} credits enrolled &bull; {{ $matrix['exemptions_count'] ?? 0 }} credits exempted (EX) &bull; Grand Total: {{ $matrix['grand_total'] ?? 0 }} Credits
                </div>
                <a href="{{ route('student.print-proposal') }}" target="_blank" class="btn-ds btn-ghost-ds btn-ds-sm">
                    <svg class="i i-sm"><use href="#i-download"/></svg>
                    <span>Export Plan (PDF)</span>
                </a>
            </div>
        </div>
    @endif


    <!-- =================================================================== -->
    <!-- SCREEN 4: MQA COMPLIANCE                                            -->
    <!-- =================================================================== -->
    @if($activeScreen === 'mqa')
        <div style="margin-bottom: 1.25rem;">
            <h1 class="stu-page-h1"><abbr title="Malaysian Qualifications Agency">MQA</abbr> Credit Compliance</h1>
            <p class="stu-helper-text">
                Review completed credit hours against statutory minimum graduation requirements defined by Malaysian Qualifications Agency (MQA) module classifications.
            </p>
        </div>

        <div class="ds-card">
            <div class="ds-card-head">
                <h2 class="ds-card-title">Statutory MQA Credit Compliance Matrix</h2>
                <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                    <a href="{{ route('student.graduation-dossier') }}" target="_blank" class="btn-ds btn-secondary-ds btn-ds-sm" title="View & Print Official MQA Degree Audit & Clearance Dossier">
                        <svg class="i i-sm"><use href="#i-download"/></svg>
                        <span>Graduation Dossier (PDF/Print)</span>
                    </a>
                    <span class="badge-ds badge-approved"><span class="badge-dot"></span>Updated after PLO sync</span>
                    <div class="card-info-wrap" title="Review completed credit hours against statutory minimum graduation requirements defined by MQA module classifications.">
                        <span class="material-symbols-outlined card-info-icon">info</span>
                        <span class="card-info-popover">Review completed credit hours against statutory minimum graduation requirements defined by MQA module classifications.</span>
                    </div>
                </div>
            </div>
            <div class="ds-card-body">
                @php
                    $mqaHeroCategories = [
                        ['name' => 'Core Modules', 'earned' => 15, 'req' => 30, 'tile' => 'tile-blue', 'bar' => '#2563EB', 'desc' => 'Foundational AI principles, machine learning mathematics, and software algorithms.'],
                        ['name' => 'Discipline Modules', 'earned' => 0, 'req' => 36, 'tile' => 'tile-violet', 'bar' => '#7C3AED', 'desc' => 'Specialization topics: Computer Vision, NLP, Reinforcement Learning, and FYP.'],
                    ];
                    $mqaSubCategories = [
                        ['name' => 'Compulsory / MPU', 'earned' => 3, 'req' => 8, 'tile' => 'tile-slate', 'bar' => '#98A2B3'],
                        ['name' => 'Industry Training', 'earned' => 0, 'req' => 10, 'tile' => 'tile-amber', 'bar' => '#B54708'],
                        ['name' => 'Elective Modules', 'earned' => 0, 'req' => 6, 'tile' => 'tile-teal', 'bar' => '#0F766E'],
                    ];
                @endphp

                <!-- 1. ASYMMETRICAL TOP HERO CATEGORIES (Core & Discipline) -->
                <div class="mqa-bento-hero">
                    @foreach($mqaHeroCategories as $catItem)
                        @php
                            $pct = round(($catItem['earned'] / max(1, $catItem['req'])) * 100);
                        @endphp
                        <div style="background: linear-gradient(145deg, #ffffff 0%, #f9fbff 100%); border: 1px solid var(--border); border-left: 4px solid {{ $catItem['bar'] }}; border-radius: 12px; padding: 18px 20px; display: flex; flex-direction: column; justify-content: space-between; box-shadow: 0 2px 8px -2px rgba(16,24,40,.05);">
                            <div>
                                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.6rem;">
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <div class="icon-tile {{ $catItem['tile'] }}" style="width: 36px; height: 36px;">
                                            <svg class="i"><use href="#i-shield-check"/></svg>
                                        </div>
                                        <div>
                                            <div class="stu-micro-label" style="color: {{ $catItem['bar'] }};">Major Requirement</div>
                                            <div style="font-size: 14.5px; font-weight: 700; color: var(--ink-900);">{{ $catItem['name'] }}</div>
                                        </div>
                                    </div>
                                    <span class="badge-ds {{ $pct >= 50 ? 'badge-approved' : 'badge-pending' }}" style="height: 20px; font-size: 10px;">
                                        <span class="badge-dot"></span>{{ $pct }}% Complete
                                    </span>
                                </div>
                                <p style="font-size: 12px; color: var(--ink-500); margin: 0 0 0.85rem 0; line-height: 1.4;">
                                    {{ $catItem['desc'] }}
                                </p>
                            </div>

                            <div>
                                <div class="tabular-nums" style="font-size: 26px; font-weight: 700; color: var(--ink-900); margin-bottom: 0.5rem;">
                                    {{ $catItem['earned'] }} <span style="font-size: 15px; font-weight: 500; color: var(--ink-400);">/ {{ $catItem['req'] }} Credits Required</span>
                                </div>
                                <div style="width: 100%; height: 7px; border-radius: 9999px; background: #E4E8EF; overflow: hidden; margin-bottom: 0.35rem;">
                                    <div style="width: {{ $pct }}%; height: 100%; background: {{ $catItem['bar'] }}; border-radius: 9999px;"></div>
                                </div>
                                <div style="font-size: 11px; color: var(--ink-500); text-align: right;" class="tabular-nums">
                                    {{ max(0, $catItem['req'] - $catItem['earned']) }} credits remaining
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- 2. ASYMMETRICAL BOTTOM SUB-CATEGORIES (Compulsory, Industry, Electives) -->
                <div class="mqa-bento-sub">
                    @foreach($mqaSubCategories as $catItem)
                        @php
                            $pct = round(($catItem['earned'] / max(1, $catItem['req'])) * 100);
                        @endphp
                        <div style="background: var(--surface-2); border: 1px solid var(--border); border-radius: 10px; padding: 14px 16px; display: flex; flex-direction: column; justify-content: space-between;">
                            <div>
                                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.5rem;">
                                    <div class="icon-tile {{ $catItem['tile'] }}" style="width: 30px; height: 30px;">
                                        <svg class="i i-sm"><use href="#i-shield-check"/></svg>
                                    </div>
                                    <span class="badge-ds badge-pending" style="height: 18px; font-size: 9.5px;"><span class="badge-dot"></span>Pending</span>
                                </div>
                                <div style="font-size: 13px; font-weight: 700; color: var(--ink-900); margin-bottom: 0.25rem;">
                                    {{ $catItem['name'] }}
                                </div>
                                <div class="tabular-nums" style="font-size: 20px; font-weight: 700; color: var(--ink-900); margin-bottom: 0.5rem;">
                                    {{ $catItem['earned'] }} <span style="font-size: 13px; font-weight: 500; color: var(--ink-400);">/ {{ $catItem['req'] }} Cr</span>
                                </div>
                            </div>

                            <div>
                                <div style="width: 100%; height: 6px; border-radius: 9999px; background: #E4E8EF; overflow: hidden; margin-bottom: 0.35rem;">
                                    <div style="width: {{ $pct }}%; height: 100%; background: {{ $catItem['bar'] }}; border-radius: 9999px;"></div>
                                </div>
                                <div style="font-size: 11px; color: var(--ink-500); text-align: right;" class="tabular-nums">
                                    {{ $pct }}% of requirement
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif



</div>


<!-- =================================================================== -->
<!-- MODULE DETAIL DRAWER                                                -->
<!-- =================================================================== -->
<div id="module-drawer-backdrop" class="drawer-backdrop" onclick="if(event.target.id === 'module-drawer-backdrop') closeModuleDrawer()">
    <div class="drawer-panel" role="dialog" aria-modal="true" aria-labelledby="drawer-mod-name">
        <div class="drawer-header">
            <div style="display: flex; align-items: center; gap: 14px;">
                <div id="drawer-mod-tile" class="icon-tile tile-blue" style="width: 44px; height: 44px;">
                    <svg class="i i-lg"><use href="#i-book"/></svg>
                </div>
                <div>
                    <h2 id="drawer-mod-name" style="font-size: 16.5px; font-weight: 700; color: var(--ink-900); margin: 0 0 2px 0;">Neural Networks</h2>
                    <div id="drawer-mod-code" class="mono-text" style="font-size: 12px; color: var(--ink-400);">BAI21183</div>
                </div>
            </div>
            <button type="button" onclick="closeModuleDrawer()" class="btn-ds btn-ghost-ds btn-ds-sm" aria-label="Close Drawer"><svg class="i"><use href="#i-x"/></svg></button>
        </div>
        <div class="drawer-body">
            <div>
                <div class="stu-micro-label" style="margin-bottom: 6px;">Module Specifications</div>
                <div class="def-grid-2">
                    <div>
                        <div class="def-item-label">Module Code</div>
                        <div class="def-item-val mono-text" id="drawer-mod-d-code">BAI21183</div>
                    </div>
                    <div>
                        <div class="def-item-label">Credit Hours</div>
                        <div class="def-item-val tabular-nums" id="drawer-mod-d-cr">3 Credits</div>
                    </div>
                    <div>
                        <div class="def-item-label">Classification</div>
                        <div class="def-item-val" id="drawer-mod-d-cls">Core Modules</div>
                    </div>
                    <div>
                        <div class="def-item-label">Status</div>
                        <div class="def-item-val" id="drawer-mod-d-status">Enrolled (Sem 4)</div>
                    </div>
                    <div style="grid-column: span 2;">
                        <div class="def-item-label">Prerequisite Rule</div>
                        <div class="def-item-val" id="drawer-mod-d-pre">None</div>
                    </div>
                </div>
            </div>

            <div id="drawer-mod-notes-card" style="background: var(--surface-2); border: 1px solid var(--border); border-radius: 9px; padding: 12px 14px;">
                <div class="stu-micro-label" style="margin-bottom: 4px;">Academic Record & Grade Audit</div>
                <div style="font-size: 12.5px; color: var(--ink-700); line-height: 1.45;" id="drawer-mod-notes-text">
                    Official result pulled from central PLO database. Counted towards MQA Level 6 accreditation matrix.
                </div>
            </div>
        </div>
        <div class="drawer-footer">
            <button type="button" onclick="closeModuleDrawer()" class="btn-ds btn-secondary-ds" style="width: 100%; justify-content: center;">Close</button>
        </div>
    </div>
</div>

<!-- TOAST CONTAINER -->
<div id="toast-container" class="toast-container" aria-live="polite"></div>

<!-- CLIENT SCRIPTS -->
<script>
    // Toast Trigger Helper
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

    // Schedule Semester Navigation (Client-Side Static Pane Switcher - Zero Page Reload)
    let currentScheduleSem = {{ (int)($activeSemNo ?? 1) }};

    function navigateScheduleSem(semNo) {
        semNo = parseInt(semNo, 10);
        if (isNaN(semNo) || semNo < 1 || semNo > 9) return;
        currentScheduleSem = semNo;

        // Hide all semester panes, show selected pane
        document.querySelectorAll('.schedule-sem-pane').forEach(function(pane) {
            pane.style.display = 'none';
        });

        const targetPane = document.getElementById(`schedule-sem-pane-${semNo}`);
        if (targetPane) {
            targetPane.style.display = '';
        }

        // Update semester title & credit badge
        const headerLabel = document.getElementById('sem-header-label');
        if (headerLabel) {
            headerLabel.textContent = `Semester ${semNo}`;
        }

        const creditsBadge = document.getElementById('sem-credits-badge');
        if (creditsBadge && targetPane) {
            const cr = targetPane.getAttribute('data-credits') || '0';
            creditsBadge.textContent = `${cr} Cr`;
        }

        // Update Prev & Next button states and onclick handlers
        const prevBtn = document.getElementById('btn-prev-sem');
        const nextBtn = document.getElementById('btn-next-sem');
        if (prevBtn) {
            prevBtn.disabled = (semNo <= 1);
            prevBtn.onclick = function() { navigateScheduleSem(semNo - 1); };
        }
        if (nextBtn) {
            nextBtn.disabled = (semNo >= 9);
            nextBtn.onclick = function() { navigateScheduleSem(semNo + 1); };
        }
    }

    // Toggle Plan View between Actual and Default
    function switchMatrixPlanView(type) {
        const btnActual = document.getElementById('btn-show-actual-plan');
        const btnDefault = document.getElementById('btn-show-default-plan');
        const titleHeading = document.getElementById('matrix-title-heading');
        const actualContainer = document.getElementById('actual-plan-matrix-container');
        const defaultContainer = document.getElementById('default-plan-matrix-container');

        if (type === 'default') {
            if (btnActual) { btnActual.className = 'btn-ds btn-secondary-ds btn-ds-sm'; }
            if (btnDefault) { btnDefault.className = 'btn-ds btn-primary-ds btn-ds-sm'; }
            if (titleHeading) { titleHeading.textContent = 'Default Study Plan Master Baseline'; }
            if (actualContainer) actualContainer.style.display = 'none';
            if (defaultContainer) defaultContainer.style.display = 'block';
            triggerToast('Switched to Default Master Study Plan Baseline.', 'info');
        } else {
            if (btnActual) { btnActual.className = 'btn-ds btn-primary-ds btn-ds-sm'; }
            if (btnDefault) { btnDefault.className = 'btn-ds btn-secondary-ds btn-ds-sm'; }
            if (titleHeading) { titleHeading.textContent = 'Real / Actual Individualized Study Plan'; }
            if (actualContainer) actualContainer.style.display = 'block';
            if (defaultContainer) defaultContainer.style.display = 'none';
            triggerToast('Switched to Real / Actual Individualized Curriculum.', 'info');
        }
    }

    // CT File Choice & Upload
    function handleCtFileChosen(input) {
        const labelText = document.getElementById('ct-file-label-text');
        const label = document.getElementById('ct-file-label');
        if (input.files && input.files[0]) {
            if (labelText) labelText.textContent = input.files[0].name;
            if (label) {
                label.style.borderColor = 'var(--green-700)';
                label.style.color = 'var(--green-700)';
            }
        }
    }

    function submitCtFormUpload() {
        const fileInput = document.getElementById('ct-file-input');
        if (!fileInput || !fileInput.files || fileInput.files.length === 0) {
            triggerToast('Please choose an exemption form or transcript file before uploading.', 'warn');
            return;
        }

        const btn = document.getElementById('btn-upload-ct');
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<span>Uploading…</span>';
        }

        const form = document.getElementById('ct-upload-form');
        const formData = new FormData(form);

        fetch(form.action, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        })
        .then(response => {
            if (!response.ok) throw new Error('Upload failed');
            return response.json().catch(() => ({}));
        })
        .then(() => {
            triggerToast('Exemption dossier uploaded — submitted to Program Director for review.', 'check');
            setTimeout(() => {
                window.location.reload();
            }, 800);
        })
        .catch(() => {
            form.submit();
        });
    }

    // Module Detail Drawer
    function openModuleDrawer(code, name, cr, cls, status, pre, isRetake) {
        document.getElementById('drawer-mod-name').textContent = name;
        document.getElementById('drawer-mod-code').textContent = code;
        document.getElementById('drawer-mod-d-code').textContent = code;
        document.getElementById('drawer-mod-d-cr').textContent = `${cr} Credits`;
        document.getElementById('drawer-mod-d-cls').textContent = cls;
        document.getElementById('drawer-mod-d-status').textContent = status;
        document.getElementById('drawer-mod-d-pre').textContent = pre ? `Prerequisite: ${pre}` : 'None (Open Enrollment)';

        const notesText = document.getElementById('drawer-mod-notes-text');
        if (isRetake) {
            notesText.innerHTML = '<strong style="color: var(--red-700);">Course Retake Record:</strong> Previous attempt resulted in grade repetition requirement. Currently enrolled in repeated offering.';
        } else {
            notesText.textContent = 'Official syllabus record pulled from central curriculum matrix and PLO database. Fully aligned with MQA Level 6 guidelines.';
        }

        document.getElementById('module-drawer-backdrop').classList.add('open');
        document.body.style.overflow = 'hidden';
    }

    function closeModuleDrawer() {
        document.getElementById('module-drawer-backdrop').classList.remove('open');
        document.body.style.overflow = '';
    }

    // Keyboard Shortcuts (Esc closes drawer, ⌘K focuses search)
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeModuleDrawer();
        } else if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            const search = document.getElementById('global-search-input');
            if (search) search.focus();
        }
    });

</script>
@endsection
