<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Academic Hub') | Raffles Academic Hub</title>
    
    <!-- SEO Optimization -->
    <meta name="description" content="Integrated academic management dashboard for mapping intakes, tracking dual-track study plans, auditing MQA credit compliance, and syncing PLO grades.">
    <meta name="author" content="Shanjaay Sivaniswaran">
    
    <!-- Text uses the device’s system fonts; interface icons have accessible text labels. -->
    <link rel="preload" href="{{ asset('css/academic-design.css') }}?v=20261202a" as="style">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" media="print" onload="this.media='all'" />

    <!-- Custom Vanilla CSS matching Stitch portal -->
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=20261123">
    
    <style>
        html {
            scroll-behavior: smooth;
        }
        /* Notification Drawer Styles */
        .notif-drawer-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.45);
            backdrop-filter: blur(3px);
            z-index: 10000;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.25s ease;
        }
        .notif-drawer-backdrop.open {
            opacity: 1;
            pointer-events: auto;
        }
        .notif-drawer-panel {
            position: fixed;
            top: 0;
            right: 0;
            bottom: 0;
            width: 440px;
            max-width: 90vw;
            background: #ffffff;
            box-shadow: -4px 0 24px rgba(0, 0, 0, 0.15);
            z-index: 10001;
            transform: translateX(100%);
            transition: transform 0.28s cubic-bezier(0.16, 1, 0.3, 1);
            display: flex;
            flex-direction: column;
        }
        .notif-drawer-backdrop.open .notif-drawer-panel {
            transform: translateX(0);
        }
        .notif-item {
            padding: 12px 14px;
            border-radius: 9px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            margin-bottom: 8px;
            transition: background 0.15s ease;
        }
        .notif-item.unread {
            background: #f0fdf4;
            border-color: #bbf7d0;
        }
        .notif-item.req-info {
            background: #fffbeb;
            border-color: #fef08a;
        }

        /* Universal Card Info Tooltip System */
        .card-info-wrap {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            flex-shrink: 0;
            margin-left: auto;
            vertical-align: middle;
        }
        .card-info-icon {
            font-size: 15px !important;
            width: 22px;
            height: 22px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #64748b;
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            border-radius: 50%;
            transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
            user-select: none;
        }
        .card-info-wrap:hover .card-info-icon,
        .card-info-wrap:focus-within .card-info-icon {
            color: #1d4ed8;
            background: #eff6ff;
            border-color: #93c5fd;
            transform: scale(1.1);
            box-shadow: 0 2px 6px rgba(37, 99, 235, 0.15);
        }
        .card-info-popover {
            visibility: hidden;
            opacity: 0;
            position: absolute;
            bottom: calc(100% + 8px);
            right: 0;
            transform: translateY(4px);
            transition: opacity 0.2s ease, transform 0.2s ease, visibility 0.2s ease;
            background: #0f172a;
            color: #f8fafc;
            font-size: 11.5px;
            font-weight: 500;
            line-height: 1.45;
            padding: 8px 12px;
            border-radius: 8px;
            width: max-content;
            max-width: 270px;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.25), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
            z-index: 1000;
            pointer-events: none;
            text-align: left;
            white-space: normal;
            word-break: normal;
            text-transform: none;
            letter-spacing: normal;
        }
        .card-info-popover::after {
            content: '';
            position: absolute;
            top: 100%;
            right: 6px;
            border-width: 5px;
            border-style: solid;
            border-color: #0f172a transparent transparent transparent;
        }
        .card-info-wrap:hover .card-info-popover,
        .card-info-wrap:focus-within .card-info-popover {
            visibility: visible;
            opacity: 1;
            transform: translateY(0);
        }
    </style>
<link rel="stylesheet" href="{{ asset('css/portal.css') }}?v=20261027e">
<link rel="stylesheet" href="{{ asset('css/workspace.css') }}?v=20261028d">
</head>
<body class="portal">
    <!-- WCAG 2.4.1 Skip to Main Content Link -->
    <a href="#main-content" class="skip-to-content-link">Skip to main content</a>

    <!-- Screen Reader Live Status Region -->
    <div id="a11y-live-region" role="status" aria-live="polite" style="position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); border: 0;"></div>

    @auth
        <!-- SIDEBAR NAVIGATION -->
        <aside class="aside-sidebar" aria-label="Primary Portal Navigation">
            <div class="sidebar-brand">
                <p class="brand-title" style="margin:0">Raffles Academic Hub</p>
                <p class="brand-subtitle">University services</p>
            </div>

            <!-- Lobby navigation adapts to the sidebar width. -->
            <div style="padding: 0 0.85rem 0.75rem 0.85rem;">
                <a href="{{ route('lobby') }}" class="btn-return-lobby-sidebar" aria-label="Academic Hub" title="Academic Hub" style="display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; padding: 9px 12px; background: #fff7ed; border: 1.5px solid #fdba74; border-radius: 10px; color: #ea580c; text-decoration: none; font-weight: 700; font-size: 13px; transition: all 0.2s ease; box-shadow: 0 1px 3px rgba(234, 88, 12, 0.08);">
                    <span class="material-symbols-outlined" style="font-size: 18px; color: #ea580c;">arrow_back</span>
                    <span class="lobby-link-label">Academic Hub</span>
                </a>
            </div>
            
            @include('roles.navigation')
            
            <div class="sidebar-footer">
                <div class="user-profile-summary">
                    <div>
                        <p class="user-name" style="font-weight: 700; font-size: 0.85rem; color: var(--on-surface); max-width: 140px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">{{ Auth::user()->name }}</p>
                        <p class="user-role" style="font-size: 0.7rem; color: var(--on-surface-variant); text-transform: uppercase;">
                            @if(Auth::user()->isAdmin())
                                Administrator
                            @elseif(Auth::user()->isCreditTransferAdmin())
                                Admissions &amp; CT Admin
                            @elseif(Auth::user()->isAdministrationOfficer())
                                Administration Officer
                            @elseif(Auth::user()->isDeanPD())
                                Dean / PD
                            @elseif(Auth::user()->isLecturer())
                                Lecturer (View-Only)
                            @elseif(Auth::user()->isStudent())
                                Student
                            @endif
                        </p>
                    </div>
                </div>
            </div>
        </aside>

        <button type="button" class="mobile-nav-backdrop" aria-label="Close navigation"></button>
        <!-- TOP BAR NAVIGATION -->
        <header class="header-topbar" role="banner">
            <div style="display: flex; align-items: center; gap: 1rem;">
                <button id="sidebar-toggle-btn" class="btn btn-secondary" style="padding: 0.4rem; font-size: 1rem; border-radius: var(--radius-lg); display: flex; align-items: center; justify-content: center; height: 36px; width: 36px;" aria-label="Toggle navigation sidebar" aria-expanded="false">
                    <span class="material-symbols-outlined" style="font-size: 20px;">menu</span>
                </button>

            </div>
            
            <div class="header-actions">
                <a href="{{ route('lobby') }}" class="btn-return-lobby-header" title="Academic Hub">
                    <span class="material-symbols-outlined" style="font-size: 16px; line-height: 1;" aria-hidden="true">arrow_back</span>
                    <span>Academic Hub</span>
                </a>

                <!-- Notification Drawer Bell Trigger -->
                
                
                <div style="text-align: right;">
                    <p style="font-weight: 700; font-size: 0.9rem; color: var(--on-surface);">{{ Auth::user()->name }}</p>
                    <p style="font-size: 0.75rem; color: var(--on-surface-variant);">{{ auth()->user()->isAdmin()?'System Administrator':(auth()->user()->isDean()?'Dean':(auth()->user()->isPD()?'Programme Director':(auth()->user()->isConsultant()?'Admissions Consultant':(auth()->user()->isOfficer()?'Administration Officer':(auth()->user()->isLecturer()?'Lecturer':'Student'))))) }}</p>
                </div>
                
                <form action="{{ route('logout') }}" method="POST" id="logout-form" style="display: none;">
                    @csrf
                </form>
            </div>
        </header>
    @endauth

    <!-- MAIN CONTENT CANVAS -->
    <main class="@auth main-canvas @else login-wrapper @endauth" id="main-content" tabindex="-1" role="main">
        <div class="@auth canvas-container @endauth">
@auth<button type="button" class="portal-back" data-portal-back data-back-scope="{{ auth()->user()->portalRole() }}-{{ hash('sha256', session()->getId()) }}" data-fallback="{{ route(request()->routeIs('pd.dashboard', 'dean.dashboard') ? 'lobby' : 'dashboard') }}"><span aria-hidden="true">←</span> Back</button>@endauth
        @if(session('warning'))
            <div role="alert" style="padding:16px;margin-bottom:20px;border:1px solid #f0ce8a;background:#fffbeb;border-radius:8px;color:#854d0e;">{{ session('warning') }}</div>
        @endif

            <!-- Accessible Breadcrumb Navigation Container -->
            @hasSection('breadcrumbs')
                <nav aria-label="Breadcrumb" class="accessible-breadcrumb">
                    <ol>
                        <li>
                            <a href="{{ route('dashboard') }}">Dashboard</a>
                            <span class="breadcrumb-separator" aria-hidden="true">/</span>
                        </li>
                        @yield('breadcrumbs')
                    </ol>
                </nav>
            @endif
            
            <!-- System-wide success alerts -->
            @if(session('success'))
                <div class="alert alert-success" id="success-alert" role="status" aria-live="polite">
                    <div class="flex gap-2 align-center">
                        <span class="material-symbols-outlined" style="font-size: 20px; color: var(--success);" aria-hidden="true">check_circle</span>
                        <span style="font-weight: 700;">Success:</span>
                        <span>{{ session('success') }}</span>
                    </div>
                </div>
            @endif

            <!-- High-Visibility Duplicate Collision Alert Visual Cue -->
            @if(session('collisions'))
                <div class="alert alert-danger" id="collision-alert" style="background-color: #fef2f2; border: 2px solid #ef4444; color: #991b1b; padding: 1.25rem; border-radius: var(--radius-md); margin-bottom: 1.5rem; box-shadow: 0 4px 6px -1px rgba(239, 68, 68, 0.1);">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.75rem; border-bottom: 1px solid #fca5a5; padding-bottom: 0.5rem;">
                        <div style="display: flex; align-items: center; gap: 0.5rem; font-weight: 700; font-size: 1rem; color: #991b1b;">
                            <span class="material-symbols-outlined" style="font-size: 22px; color: #dc2626;">warning</span>
                            <span>DUPLICATE STUDENT ID COLLISIONS DETECTED (Skipped Operations)</span>
                        </div>
                        <span class="badge badge-warning" style="background-color: #dc2626; color: #ffffff; padding: 0.25rem 0.65rem; border-radius: 9999px; font-weight: 700; font-size: 0.75rem;">
                            {{ count(session('collisions')) }} Duplicates Ignored
                        </span>
                    </div>
                    <p style="font-size: 0.85rem; margin-bottom: 0.75rem; color: #7f1d1d; font-weight: 500;">
                        The following student IDs in the uploaded CSV file match pre-existing database records. Duplicate profile creation was automatically bypassed to protect system integrity:
                    </p>
                    <ul class="collision-list" id="collision-list-element" style="margin: 0; padding-left: 1.25rem; font-size: 0.85rem; color: #991b1b;">
                        @foreach(session('collisions') as $collision)
                            <li style="margin-bottom: 0.35rem; font-weight: 600;">{{ $collision }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- System-wide warning alerts -->
            @if(session('warnings'))
                <div class="alert alert-danger" id="warning-alert" style="background-color: var(--warning-bg); border-color: rgba(245, 158, 11, 0.2); color: #92400e;">
                    <div class="flex gap-2 align-center">
                        <span style="font-weight: 700; color: var(--warning);">Warning:</span>
                        <span>System notice:</span>
                    </div>
                    <ul class="collision-list" id="warning-list-element">
                        @foreach(session('warnings') as $warning)
                            <li>{{ $warning }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- System-wide error alerts (suppressed on login page as per requirement) -->
            @if(!empty($errors) && (is_array($errors) ? count($errors) > 0 : $errors->any()) && !request()->routeIs('login'))
                <div class="alert alert-danger" id="error-alert">
                    <div class="flex gap-2 align-center">
                        <span style="font-weight: 700;">Error:</span>
                        <span>Please fix the following:</span>
                    </div>
                    <ul class="collision-list" id="error-list-element">
                        @foreach((is_array($errors) ? $errors : $errors->all()) as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const toggleBtn = document.getElementById('sidebar-toggle-btn');
            const body = document.body;
            
            const mobile = window.matchMedia('(max-width: 900px)');
            const sidebar = document.querySelector('.aside-sidebar');
            const syncNavigation = () => {
                if (mobile.matches) body.classList.remove('sidebar-collapsed');
                toggleBtn?.setAttribute('aria-expanded', String(mobile.matches ? body.classList.contains('mobile-nav-open') : !body.classList.contains('sidebar-collapsed')));
                if (sidebar) sidebar.inert = mobile.matches && !body.classList.contains('mobile-nav-open');
            };
            if (!mobile.matches && localStorage.getItem('sidebar-collapsed') === 'true') body.classList.add('sidebar-collapsed');
            toggleBtn?.addEventListener('click', () => {
                if (mobile.matches) body.classList.toggle('mobile-nav-open');
                else {
                    body.classList.toggle('sidebar-collapsed');
                    localStorage.setItem('sidebar-collapsed', body.classList.contains('sidebar-collapsed'));
                }
                syncNavigation();
            });
            const closeNavigation = () => { body.classList.remove('mobile-nav-open'); syncNavigation(); };
            document.querySelector('.mobile-nav-backdrop')?.addEventListener('click', closeNavigation);
            document.addEventListener('keydown', e => { if (e.key === 'Escape') { closeNavigation(); closeNotificationsDrawer(); } });
            mobile.addEventListener('change', closeNavigation);
            syncNavigation();

            // Global Academic Record Real-Time Live Search
            const searchInput = document.getElementById('global-search-input');
            const searchDropdown = document.getElementById('search-results-dropdown');
            const liveRegion = document.getElementById('a11y-live-region');
            let searchDebounce = null;

            if (searchInput && searchDropdown) {
                searchInput.addEventListener('input', function() {
                    const query = this.value.trim();
                    clearTimeout(searchDebounce);

                    if (query.length < 1) {
                        searchDropdown.classList.remove('active');
                        searchDropdown.innerHTML = '';
                        return;
                    }

                    searchDebounce = setTimeout(() => {
                        fetch(`/global-search?q=${encodeURIComponent(query)}`, {
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json'
                            }
                        })
                        .then(res => res.json())
                        .then(data => {
                            const results = data.results || [];
                            if (results.length === 0) {
                                searchDropdown.innerHTML = `
                                    <div style="padding: 1rem; text-align: center; color: var(--on-surface-variant); font-size: 0.85rem;" role="status">
                                        No matching academic records found for "${escapePortalText(query)}"
                                    </div>
                                `;
                                if (liveRegion) liveRegion.textContent = `No matching academic records found for ${query}`;
                            } else {
                                let html = '';
                                let currentCategory = '';
                                results.forEach((item, idx) => {
                                    if (item.category !== currentCategory) {
                                        currentCategory = item.category;
                                        html += `<div class="search-result-group-header" role="presentation">${escapePortalText(currentCategory)}</div>`;
                                    }
                                    html += `
                                        <a href="${safePortalUrl(item.url)}" class="search-result-item" role="option" tabindex="0" data-index="${idx}">
                                            <div class="search-result-icon" aria-hidden="true">
                                                <span class="material-symbols-outlined">${escapePortalText(item.icon)}</span>
                                            </div>
                                            <div>
                                                <div class="search-result-title">${escapePortalText(item.title)}</div>
                                                <div class="search-result-subtitle">${escapePortalText(item.subtitle)}</div>
                                            </div>
                                        </a>
                                    `;
                                });
                                searchDropdown.innerHTML = html;
                                if (liveRegion) liveRegion.textContent = `${results.length} matching academic records found`;
                            }
                            searchDropdown.classList.add('active');
                            searchInput.setAttribute('aria-expanded', 'true');
                        })
                        .catch(() => {
                            searchDropdown.classList.remove('active');
                            searchInput.setAttribute('aria-expanded', 'false');
                        });
                    }, 150);
                });

                // Dismiss search
                document.addEventListener('click', function(e) {
                    if (!searchInput.contains(e.target) && !searchDropdown.contains(e.target)) {
                        searchDropdown.classList.remove('active');
                        searchInput.setAttribute('aria-expanded', 'false');
                    }
                });

                // Keyboard Accessibility: Hotkey & Navigation
                document.addEventListener('keydown', function(e) {
                    // Global Hotkey: '/' or Ctrl/Cmd + K
                    if ((e.key === '/' || ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k')) && document.activeElement !== searchInput) {
                        const tag = document.activeElement.tagName.toLowerCase();
                        if (tag !== 'input' && tag !== 'textarea' && tag !== 'select') {
                            e.preventDefault();
                            searchInput.focus();
                            searchInput.select();
                        }
                    }

                    if (e.key === 'Escape') {
                        searchDropdown.classList.remove('active');
                        searchInput.setAttribute('aria-expanded', 'false');
                    }

                    // Arrow Key navigation in search results
                    if (searchDropdown.classList.contains('active')) {
                        const items = searchDropdown.querySelectorAll('.search-result-item');
                        if (items.length > 0) {
                            let currentIndex = Array.from(items).indexOf(document.activeElement);

                            if (e.key === 'ArrowDown') {
                                e.preventDefault();
                                const nextIndex = (currentIndex + 1) % items.length;
                                items[nextIndex].focus();
                            } else if (e.key === 'ArrowUp') {
                                e.preventDefault();
                                const prevIndex = (currentIndex - 1 + items.length) % items.length;
                                items[prevIndex].focus();
                            }
                        }
                    }
                });
            }
        });

        function escapePortalText(value) {
            return String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
        }
        function safePortalUrl(value) {
            try { const url = new URL(value, location.origin); return url.origin === location.origin && ['http:', 'https:'].includes(url.protocol) ? escapePortalText(url.pathname + url.search + url.hash) : ''; }
            catch { return ''; }
        }
        // NOTIFICATIONS DRAWER SCRIPT
        function toggleNotificationsDrawer() {
            const backdrop = document.getElementById('notifications-drawer-backdrop');
            if (!backdrop) return;
            if (backdrop.classList.contains('open')) {
                closeNotificationsDrawer();
            } else {
                openNotificationsDrawer();
            }
        }

        function openNotificationsDrawer() {
            const backdrop = document.getElementById('notifications-drawer-backdrop');
            if (backdrop) {
                backdrop.classList.add('open');
                document.body.style.overflow = 'hidden';
                loadNotifications();
            }
        }

        function closeNotificationsDrawer() {
            const backdrop = document.getElementById('notifications-drawer-backdrop');
            if (backdrop) {
                backdrop.classList.remove('open');
                document.body.style.overflow = '';
            }
        }

        function switchNotifTab(tab) {
            const alertsPane = document.getElementById('notif-tab-alerts');
            const feedPane = document.getElementById('notif-tab-feed');
            const btnAlerts = document.getElementById('tab-btn-alerts');
            const btnFeed = document.getElementById('tab-btn-feed');

            const filters = document.getElementById('notification-filter-controls');
            if (filters) filters.style.display = tab === 'feed' ? 'none' : 'block';
            if (tab === 'feed') {
                if (alertsPane) alertsPane.style.display = 'none';
                if (feedPane) feedPane.style.display = 'block';
                if (btnAlerts) {
                    btnAlerts.style.color = '#64748b';
                    btnAlerts.style.background = 'transparent';
                    btnAlerts.style.borderBottom = '2px solid transparent';
                }
                if (btnFeed) {
                    btnFeed.style.color = '#2563eb';
                    btnFeed.style.background = '#ffffff';
                    btnFeed.style.borderBottom = '2px solid #2563eb';
                }
            } else {
                if (alertsPane) alertsPane.style.display = 'block';
                if (feedPane) feedPane.style.display = 'none';
                if (btnAlerts) {
                    btnAlerts.style.color = '#2563eb';
                    btnAlerts.style.background = '#ffffff';
                    btnAlerts.style.borderBottom = '2px solid #2563eb';
                }
                if (btnFeed) {
                    btnFeed.style.color = '#64748b';
                    btnFeed.style.background = 'transparent';
                    btnFeed.style.borderBottom = '2px solid transparent';
                }
            }
        }

        let notificationLoadVersion = 0;
        function loadNotifications() {
            const version = ++notificationLoadVersion;
            const chosenPriority = document.getElementById('notification-priority-filter')?.value || 'all';
            fetch('/notifications?priority=' + encodeURIComponent(chosenPriority), {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
                .then(res => {
                    if (!res.ok) throw new Error('Notifications unavailable');
                    return res.json();
                })
                .then(data => {
                    if (version !== notificationLoadVersion) return;
                    // Update badge
                    const unreadCount = data.unread_count || 0;
                    const badge = document.getElementById('notif-badge-count');
                    const tabCount = document.getElementById('notif-count-tab');
                    if (badge) {
                        badge.textContent = unreadCount;
                        badge.style.display = unreadCount > 0 ? 'inline-block' : 'none';
                    }
                    if (tabCount) tabCount.textContent = (data.notifications || []).length;

                    // Render Alerts
                    const listContainer = document.getElementById('notif-list-container');
                    if (listContainer) {
                        const filter = chosenPriority;
                        const notifs = (data.notifications || []).filter(n => filter === 'all' || (filter === 'unread' ? !n.is_read : n.priority === filter));
                        if (notifs.length === 0) {
                            listContainer.innerHTML = `<div style="text-align: center; color: #94a3b8; padding: 2.5rem 0; font-size: 13px;">${filter === 'all' ? 'No alerts are addressed to your account.' : 'No alerts match this filter.'}</div>`;
                        } else {
                            let html = '';
                            notifs.forEach(n => {
                                const isReq = ['request_info','info_request'].includes(n.type);
                                const priority = ['normal','high','urgent'].includes(n.priority) ? n.priority : 'normal';
                                const actionUrl = n.action_url ? safePortalUrl(n.action_url) : '';
                                html += `
                                    <div class="notif-item ${n.is_read ? '' : 'unread'} ${isReq ? 'req-info' : ''}">
                                        <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 8px;">
                                            <div style="font-weight: 700; font-size: 13px; color: #0f172a;">${escapePortalText(n.title)}</div>
                                            <span style="font-size: 11px; color: #94a3b8; white-space: nowrap;">${escapePortalText(n.time)}</span>
                                        </div>
                                        <div style="font-size: 12.5px; color: #334155; margin-top: 4px; line-height: 1.4;">${escapePortalText(n.message)}</div>
                                        <div class="notification-priority priority-${priority}">${priority === 'urgent' ? 'Urgent · time-sensitive' : priority === 'high' ? 'High · action required' : 'Normal'}</div>
                                        ${actionUrl ? `<a class="notification-open" href="${actionUrl}">Open related page</a>` : ''}
                                        ${!n.is_read ? `
                                            <div style="margin-top: 6px; text-align: right;">
                                                <button type="button" onclick="markNotificationRead(${n.id})" style="background: none; border: none; font-size: 11.5px; font-weight: 600; color: #2563eb; cursor: pointer; padding: 0;">Mark read</button>
                                            </div>
                                        ` : ''}
                                    </div>
                                `;
                            });
                            listContainer.innerHTML = html;
                        }
                    }

                    // Render Activity Feed (Confidentiality Attributed)
                    const feedContainer = document.getElementById('notif-feed-container');
                    if (feedContainer) {
                        const feed = data.feed || [];
                        if (feed.length === 0) {
                            feedContainer.innerHTML = '<div style="text-align: center; color: #94a3b8; padding: 2.5rem 0; font-size: 13px;">No recent activity logs.</div>';
                        } else {
                            let html = '';
                            feed.forEach(f => {
                                html += `
                                    <div style="padding: 10px 12px; border-bottom: 1px solid #f1f5f9; font-size: 12.5px;">
                                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 2px;">
                                            <strong style="color: #0f172a;">${escapePortalText(f.actor)}</strong>
                                            <span style="font-size: 11px; color: #94a3b8;">${escapePortalText(f.time)}</span>
                                        </div>
                                        <div style="font-weight: 600; color: #2563eb; font-size: 12px;">${escapePortalText(f.action)}</div>
                                        <div style="color: #475569; margin-top: 2px; font-size: 11.5px; line-height: 1.4;">${escapePortalText(f.details)}</div>
                                    </div>
                                `;
                            });
                            feedContainer.innerHTML = html;
                        }
                    }
                })
                .catch(() => {
                    const list = document.getElementById('notif-list-container');
                    if (list) list.textContent = 'Notifications could not be loaded. Close and reopen this panel to retry.';
                });
        }

        function markNotificationRead(id) {
            fetch(`/notifications/${id}/read`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            }).then(response => { if (!response.ok) throw new Error('Read state could not be saved.'); loadNotifications(); }).catch(() => { document.getElementById('notif-list-container').textContent = 'Read state could not be saved. Reopen this panel to retry.'; });
        }

        function markAllNotificationsRead() {
            fetch('/notifications/mark-all-read', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            }).then(response => { if (!response.ok) throw new Error('Read state could not be saved.'); loadNotifications(); }).catch(() => { document.getElementById('notif-list-container').textContent = 'Read state could not be saved. Reopen this panel to retry.'; });
        }

        document.addEventListener('DOMContentLoaded', function() {
            @auth
                loadNotifications();
                setInterval(loadNotifications, 30000);
            @endauth
        });
    </script>

    @auth
    <!-- NOTIFICATIONS & ACTIVITY FEED DRAWER -->
    <div id="notifications-drawer-backdrop" class="notif-drawer-backdrop" onclick="if(event.target.id === 'notifications-drawer-backdrop') closeNotificationsDrawer()">
        <div class="notif-drawer-panel" role="dialog" aria-modal="true" aria-labelledby="notif-drawer-title">
            <div style="padding: 16px 20px; border-bottom: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between;">
                <div>
                    <h2 id="notif-drawer-title" style="font-size: 16px; font-weight: 700; color: #0f172a; margin: 0;">Notifications & Activity</h2>
                    <p style="font-size: 12px; color: #64748b; margin: 2px 0 0 0;">Private alerts and your own activity</p>
                </div>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <button type="button" onclick="markAllNotificationsRead()" class="btn btn-secondary" style="font-size: 11.5px; padding: 4px 10px; border-radius: 6px;" title="Mark all alerts as read">
                        Mark read
                    </button>
                    <button type="button" onclick="closeNotificationsDrawer()" style="background: none; border: none; cursor: pointer; color: #64748b; line-height: 1; padding: 4px; display: inline-flex; align-items: center; justify-content: center;" aria-label="Close notifications drawer">
                        <span class="material-symbols-outlined" style="font-size: 20px;">close</span>
                    </button>
                </div>
            </div>

            <!-- Drawer Tabs -->
            <div style="display: flex; border-bottom: 1px solid #e2e8f0; background: #f8fafc;">
                <button type="button" id="tab-btn-alerts" onclick="switchNotifTab('alerts')" style="flex: 1; padding: 10px 12px; font-size: 12.5px; font-weight: 700; color: #2563eb; background: #ffffff; border: none; border-bottom: 2px solid #2563eb; cursor: pointer;">
                    Direct Alerts (<span id="notif-count-tab">0</span>)
                </button>
                <button type="button" id="tab-btn-feed" onclick="switchNotifTab('feed')" style="flex: 1; padding: 10px 12px; font-size: 12.5px; font-weight: 600; color: #64748b; background: transparent; border: none; border-bottom: 2px solid transparent; cursor: pointer;">
                    My Activity
                </button>
            </div>

            <div id="notification-filter-controls" style="padding: 14px 20px; border-bottom: 1px solid #e2e8f0;">
                <label for="notification-priority-filter" style="font-size:12px;color:#64748b;">Show alerts</label>
                <select id="notification-priority-filter" onchange="loadNotifications()" style="width:100%;margin-top:8px;padding:9px;border:1px solid #dbe3ed;border-radius:7px;background:white;">
                    <option value="all">All · unread and highest priority first</option><option value="unread">Unread only</option><option value="urgent">Urgent</option><option value="high">High priority</option><option value="normal">Normal priority</option>
                </select>
            </div>
            <!-- Tab 1: Direct Alerts -->
            <div id="notif-tab-alerts" style="flex: 1; overflow-y: auto; padding: 14px 18px;">
                <div id="notif-list-container">
                    <div style="text-align: center; color: #94a3b8; padding: 2rem 0; font-size: 13px;">Loading notifications…</div>
                </div>
            </div>

            <!-- Tab 2: Activity Feed (Confidentiality Protected) -->
            <div id="notif-tab-feed" style="flex: 1; overflow-y: auto; padding: 14px 18px; display: none;">
                <div style="font-size: 11.5px; color: #64748b; margin-bottom: 10px; background: #f1f5f9; padding: 8px 10px; border-radius: 6px;">
                    Only actions performed by your account appear here. Authorized audit roles can review the wider audit ledger in their own consoles.
                </div>
                <div id="notif-feed-container">
                    <div style="text-align: center; color: #94a3b8; padding: 2rem 0; font-size: 13px;">Loading activity feed…</div>
                </div>
            </div>
        </div>
    </div>
    @endauth
<script src="{{ asset('js/portal.js') }}?v=20261028d" defer></script>
<script type="application/json" id="portal-form-feedback">{!! json_encode(['old'=>collect(session()->getOldInput())->reject(fn($value,$key)=>preg_match('/password|token|secret|credential|mfa|recovery|^code$/i',$key))->all(),'errors'=>$errors->getMessages()],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!}</script>
<script src="{{ asset('js/usability.js') }}?v=20261128b" defer></script>
<link rel="stylesheet" href="{{ asset('css/academic-design.css') }}?v=20261202a">
<script src="{{asset('js/portal-hints.js')}}?v=20261125h" defer></script>
@auth<script type="application/json" id="fictional-value-map">{!! json_encode(\App\Services\FictionalPresentation::map(),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!}</script>@endauth
<script src="{{asset('js/portal-navigation.js')}}?v=20261202" defer></script>
<script src="{{asset('js/clean-tables.js')}}?v=20261125h" defer></script>
<link rel="stylesheet" href="{{asset('css/exemption-sheet.css')}}?v=20261202b"><script src="{{asset('js/worksheet-window.js')}}?v=20261125i" defer></script>
</body>
</html>
