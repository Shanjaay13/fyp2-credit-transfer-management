@extends('layouts.app')

@section('title', 'Log in | Raffles University Academic Portal')

@section('content')
<style>
    /* Ensure outer layout container expands to full width */
    .login-wrapper {
        padding: 1.25rem !important;
        width: 100%;
        box-sizing: border-box;
    }
    .login-wrapper > div {
        width: 100%;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
    }

    .auth-canvas {
        min-height: calc(100vh - 4.5rem);
        width: 100%;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 1.25rem;
        background: radial-gradient(circle at 50% 0%, #fff7ed 0%, #f8fafc 60%, #f1f5f9 100%);
        font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        box-sizing: border-box;
    }

    .login-split-card {
        width: 100%;
        max-width: 960px;
        min-height: 590px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 18px;
        box-shadow: 0 24px 60px -15px rgba(15, 23, 42, 0.12), 0 0 1px 1px rgba(0, 0, 0, 0.03);
        display: flex;
        overflow: hidden;
    }

    /* Left Column: Campus Images Transitioning Showcase */
    .login-split-left {
        flex: 1.1;
        position: relative;
        background: #0f172a;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        justify-content: flex-end;
    }

    .campus-showcase {
        position: relative;
        width: 100%;
        height: 100%;
        min-height: 580px;
        background: #0f172a;
        overflow: hidden;
    }

    .campus-slide {
        position: absolute;
        inset: 0;
        background-size: cover;
        background-position: center;
        opacity: 0;
        transform: scale(1.05);
        transition: opacity 1.2s cubic-bezier(0.4, 0, 0.2, 1), transform 6s cubic-bezier(0.25, 1, 0.5, 1);
        z-index: 1;
    }

    .campus-slide.active {
        opacity: 1;
        transform: scale(1);
        z-index: 2;
    }

    .campus-scrim {
        position: absolute;
        inset: 0;
        background: linear-gradient(180deg, rgba(15, 23, 42, 0.1) 0%, rgba(15, 23, 42, 0.4) 45%, rgba(15, 23, 42, 0.9) 100%);
        z-index: 3;
        pointer-events: none;
    }

    .campus-content {
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        padding: 2.25rem;
        z-index: 4;
        color: #ffffff;
    }

    .campus-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 10px;
        border-radius: 9999px;
        background: rgba(234, 88, 12, 0.92);
        backdrop-filter: blur(8px);
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.03em;
        text-transform: uppercase;
        color: #ffffff;
        margin-bottom: 0.65rem;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.25);
    }

    .campus-title {
        font-size: 1.35rem;
        font-weight: 800;
        margin: 0 0 0.35rem 0;
        color: #ffffff;
        letter-spacing: -0.015em;
        line-height: 1.25;
        text-shadow: 0 2px 4px rgba(0, 0, 0, 0.35);
    }

    .campus-desc {
        font-size: 0.825rem;
        color: #e2e8f0;
        margin: 0 0 1.25rem 0;
        line-height: 1.45;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
    }

    .campus-dots {
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .campus-dot {
        width: 22px;
        height: 4px;
        border-radius: 2px;
        background: rgba(255, 255, 255, 0.4);
        border: none;
        cursor: pointer;
        padding: 0;
        transition: all 0.3s ease;
    }

    .campus-dot.active {
        background: #ea580c;
        width: 36px;
    }

    /* Right Column: Authentication Form */
    .login-split-right {
        flex: 1;
        max-width: 480px;
        display: flex;
        flex-direction: column;
        justify-content: center;
        padding: 34px 36px;
        box-sizing: border-box;
        background: #ffffff;
    }

    .auth-title {
        font-size: 1.25rem;
        font-weight: 700;
        color: #0f172a;
        margin: 0;
        line-height: 1.2;
        letter-spacing: -0.015em;
    }

    .auth-label {
        display: block;
        font-size: 0.8rem;
        font-weight: 600;
        color: #334155;
        margin-bottom: 0.35rem;
    }

    .auth-input-group {
        position: relative;
        display: flex;
        align-items: center;
    }

    .auth-field-error {
        display: block;
        margin-top: 8px;
        color: #a92323;
        font-size: 0.875rem;
        line-height: 1.5;
        overflow-wrap: anywhere;
    }

    .auth-input-icon {
        position: absolute;
        left: 10px;
        color: #94a3b8;
        font-size: 17px;
        pointer-events: none;
    }

    .auth-input {
        width: 100%;
        padding: 0.55rem 0.85rem 0.55rem 2.25rem;
        font-size: 0.85rem;
        border: 1.5px solid #cbd5e1;
        border-radius: 7px;
        outline: none;
        background: #ffffff;
        color: #0f172a;
        box-sizing: border-box;
        height: 38px;
        transition: all 0.2s ease;
    }

    .auth-input-password {
        padding-right: 3.5rem;
    }

    .auth-input:focus {
        border-color: #ea580c;
        box-shadow: 0 0 0 3px rgba(234, 88, 12, 0.15);
        background: #ffffff;
    }

    .auth-show-btn {
        position: absolute;
        right: 8px;
        background: none;
        border: none;
        padding: 2px 4px;
        color: #64748b;
        font-size: 0.75rem;
        font-weight: 600;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 3px;
        border-radius: 4px;
        transition: color 0.15s ease;
    }

    .auth-show-btn:hover {
        color: #ea580c;
    }

    .auth-submit-btn {
        width: 100%;
        padding: 0.6rem 1rem;
        font-size: 0.85rem;
        font-weight: 700;
        color: #ffffff;
        background: linear-gradient(135deg, #ea580c 0%, #f97316 100%);
        border: none;
        border-radius: 7px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        height: 39px;
        box-shadow: 0 3px 10px rgba(234, 88, 12, 0.3);
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }

    .auth-submit-btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 5px 14px rgba(234, 88, 12, 0.4);
    }

    .auth-submit-btn:active {
        transform: translateY(0);
    }

    .auth-action-link {
        font-size: 0.775rem;
        font-weight: 600;
        color: #64748b;
        text-decoration: none;
        transition: color 0.15s ease;
    }

    .auth-action-link:hover {
        color: #ea580c;
        text-decoration: underline;
    }

    .demo-chip {
        padding: 3px 9px;
        border-radius: 6px;
        font-size: 10.5px;
        font-weight: 600;
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
        color: #475569;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .demo-chip:hover {
        background: #ea580c;
        color: #ffffff;
        border-color: #ea580c;
        transform: translateY(-1px);
        box-shadow: 0 2px 5px rgba(234, 88, 12, 0.2);
    }

    @media (max-width: 900px) {
        .login-split-card {
            flex-direction: column;
            max-width: 440px;
            min-height: auto;
        }
        .campus-showcase {
            min-height: 240px;
            max-height: 280px;
        }
        .campus-content {
            padding: 1.25rem;
        }
        .campus-title {
            font-size: 1.15rem;
        }
        .login-split-right {
            max-width: 100%;
            padding: 24px 20px;
        }
    }
</style>

<div class="auth-canvas" role="region" aria-label="Academic Portal Sign In">
    
    <div class="login-split-card">
        
        <!-- LEFT HAND SIDE: Transitioning Campus Images -->
        <div class="login-split-left" aria-label="Raffles University Iskandar Puteri Campus Showcase">
            <div class="campus-showcase" id="campus-showcase-container">
                <div class="campus-slide active" style="background-image: url('{{ asset('images/campus/ru_medini_exterior.jpg') }}');"></div>
                <div class="campus-slide" style="background-image: url('{{ asset('images/campus/ru_educity_campus.jpg') }}');"></div>
                <div class="campus-slide" style="background-image: url('{{ asset('images/campus/ru_campus_facility.jpg') }}');"></div>
                <div class="campus-slide" style="background-image: url('{{ asset('images/campus/ru_interior_commons.jpg') }}');"></div>
                <div class="campus-slide" style="background-image: url('{{ asset('images/campus/ru_campus_building.jpg') }}');"></div>
                
                <div class="campus-scrim"></div>

                <div class="campus-content">
                    <div class="campus-badge">
                        <span class="material-symbols-outlined" style="font-size: 13px;">location_on</span>
                        <span>Iskandar Puteri, Johor</span>
                    </div>
                    <div class="campus-title" id="campus-slide-caption">Raffles University Iskandar Puteri</div>
                    <div class="campus-desc" id="campus-slide-subtext">Medini 7 Campus &bull; Centre of Academic Excellence</div>

                    <div class="campus-dots">
                        <button type="button" class="campus-dot active" onclick="setCampusSlide(0)" aria-label="Campus View 1"></button>
                        <button type="button" class="campus-dot" onclick="setCampusSlide(1)" aria-label="Campus View 2"></button>
                        <button type="button" class="campus-dot" onclick="setCampusSlide(2)" aria-label="Campus View 3"></button>
                        <button type="button" class="campus-dot" onclick="setCampusSlide(3)" aria-label="Campus View 4"></button>
                        <button type="button" class="campus-dot" onclick="setCampusSlide(4)" aria-label="Campus View 5"></button>
                    </div>
                </div>
            </div>
        </div>

        <!-- RIGHT HAND SIDE: Login Form with Official PNG Logo replacing the title -->
        <div class="login-split-right">
            
            <!-- Replaced title with official PNG Logo -->
            <div style="text-align: center; margin-bottom: 1.35rem;">
                <a href="{{ route('lobby') }}" title="Raffles University Academic Portal" style="display: inline-block;">
                    <img src="{{ asset('images/raffles-university-logo.png') }}" alt="Raffles University Academic Portal" style="height: 48px; width: auto; max-width: 240px; object-fit: contain;">
                </a>
                <span class="sr-only" style="position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); border: 0;">
                    Raffles University Academic Portal
                </span>
            </div>

            <!-- Form Header & Lobby Exit -->
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.15rem;">
                <h1 class="auth-title" style="margin: 0;">Log in</h1>
                <a href="{{ route('lobby') }}" style="font-size: 11.5px; font-weight: 600; color: #64748b; text-decoration: none; display: inline-flex; align-items: center; gap: 3px; padding: 3px 7px; border-radius: 5px; background: #f8fafc; border: 1px solid #e2e8f0; transition: all 0.15s ease;" title="Exit to Master Lobby">
                    <span>Lobby</span>
                    <span class="material-symbols-outlined" style="font-size: 13px;">arrow_forward</span>
                </a>
            </div>

            <!-- Session Status Notifications -->
            @if (session('status'))
                <div role="status" style="margin-bottom: 1rem; padding: 0.7rem 0.85rem; border-radius: 8px; font-size: 0.8rem; background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; display: flex; align-items: flex-start; gap: 6px;">
                    <span class="material-symbols-outlined" style="font-size: 18px; color: #10b981; flex-shrink: 0;">check_circle</span>
                    <div style="flex: 1;">
                        {{ session('status') }}
                        @if(session('reset_url'))
                            <div style="margin-top: 4px;">
                                <a href="{{ session('reset_url') }}" style="font-weight: 700; color: #047857; text-decoration: underline;">Open Password Reset Link Now &rarr;</a>
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            @if (session('success'))
                <div role="status" style="margin-bottom: 1rem; padding: 0.7rem 0.85rem; border-radius: 8px; font-size: 0.8rem; background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; display: flex; align-items: flex-start; gap: 6px;">
                    <span class="material-symbols-outlined" style="font-size: 18px; color: #10b981; flex-shrink: 0;">check_circle</span>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            <!-- Authentication Form -->
            @if(config('portal.sso.enabled'))<p><a href="{{ route('sso.login') }}" class="btn btn-secondary" style="width:100%;margin-bottom:16px">Sign in with university SSO</a></p>@endif
            <form action="{{ route('login') }}" method="POST" id="login-form-element">
                @csrf
                <input type="hidden" name="system" value="{{ $system ?? 'lobby' }}">

                <!-- Username or Email Field -->
                <div style="margin-bottom: 0.95rem;">
                    <label for="email" class="auth-label">
                        Username or Email
                    </label>
                    <div class="auth-input-group">
                        <span class="material-symbols-outlined auth-input-icon">mail</span>
                        <input 
                            type="text" 
                            name="email" 
                            id="email" 
                            class="auth-input" 
                            value="{{ old('email') }}" 
                            required 
                            autofocus
                            autocomplete="username"
                            spellcheck="false"
                            aria-required="true"
                            @error('email') aria-invalid="true" aria-describedby="login-email-error" @enderror
                        >
                    </div>
                    @error('email')
                        <span class="field-error auth-field-error" id="login-email-error">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Password Field with Show/Hide Toggle -->
                <div style="margin-bottom: 0.95rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
                        <label for="password" class="auth-label" style="margin-bottom: 0;">
                            Password
                        </label>
                        <a href="{{ route('password.request') }}" class="auth-action-link" style="color: #ea580c; font-weight: 700;">
                            Forgot password?
                        </a>
                    </div>
                    <div class="auth-input-group">
                        <span class="material-symbols-outlined auth-input-icon">lock</span>
                        <input 
                            type="password" 
                            name="password" 
                            id="password" 
                            class="auth-input auth-input-password" 
                            required
                            autocomplete="current-password"
                            aria-required="true"
                            @error('password') aria-invalid="true" aria-describedby="login-password-error" @enderror
                        >
                        <button type="button" class="auth-show-btn" id="toggle-password-btn" aria-label="Show password as plain text" aria-pressed="false">
                            <span class="material-symbols-outlined" id="toggle-password-icon" style="font-size: 15px;">visibility</span>
                            <span id="toggle-password-text">Show</span>
                        </button>
                    </div>
                    @error('password')
                        <span class="field-error auth-field-error" id="login-password-error">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Remember Me & Username Recovery Line -->
                <div style="display: flex; align-items: center; justify-content: space-between; margin: 0.75rem 0 1rem 0; flex-wrap: wrap; gap: 6px;">
                    <label style="display: flex; align-items: center; gap: 6px; font-size: 0.78rem; font-weight: 500; color: #334155; cursor: pointer; user-select: none;">
                        <input type="checkbox" name="remember" id="remember" style="width: 15px; height: 15px; border: 1.5px solid #cbd5e1; border-radius: 3px; accent-color: #ea580c; cursor: pointer;">
                        <span>Keep me logged in</span>
                    </label>
                    <a href="{{ route('username.request') }}" class="auth-action-link">
                        Forgot username?
                    </a>
                </div>

                <!-- Submit Button -->
                <button type="submit" class="auth-submit-btn" id="login-submit-button">
                    <span>Sign In</span>
                    <span class="material-symbols-outlined" style="font-size: 16px;">arrow_forward</span>
                </button>
            </form>

            <!-- Secondary Diagnostic & Registrar Support Line -->
            <div style="margin-top: 1.15rem; text-align: center; padding-top: 0.85rem; border-top: 1px solid #f1f5f9; display: flex; justify-content: center; gap: 1rem;">
                <a href="{{ route('login.help') }}" class="auth-action-link" style="display: inline-flex; align-items: center; gap: 3px;">
                    <span class="material-symbols-outlined" style="font-size: 14px;">help</span>
                    <span>Can't log in?</span>
                </a>
                <span style="color: #cbd5e1;">&bull;</span>
                <a href="{{ route('register') }}" class="auth-action-link" style="color: #ea580c; font-weight: 700; display: inline-flex; align-items: center; gap: 3px;">
                    <span class="material-symbols-outlined" style="font-size: 14px;">person_add</span>
                    <span>Student Registration Information</span>
                </a>
            </div>



        </div>

    </div>

    <!-- Centered Academic Hub Button -->
    <div style="margin-top: 1.25rem; text-align: center; width: 100%; max-width: 980px;">
        <a href="{{ route('lobby') }}" style="display: inline-flex; align-items: center; justify-content: center; gap: 6px; font-size: 12px; font-weight: 600; padding: 7px 16px; border-radius: 9999px; background: #ffffff; border: 1px solid #e2e8f0; color: #475569; text-decoration: none; box-shadow: 0 1px 4px rgba(0,0,0,0.04); transition: all 0.2s ease;">
            <span class="material-symbols-outlined" style="font-size: 16px; color: #ea580c; line-height: 1;" aria-hidden="true">arrow_back</span>
            <span>Academic Hub</span>
        </a>
    </div>
</div>

<script>
    // Transitioning Campus Slideshow
    (function initCampusSlideshow() {
        const slides = document.querySelectorAll('.campus-slide');
        const dots = document.querySelectorAll('.campus-dot');
        const captionEl = document.getElementById('campus-slide-caption');
        const subtextEl = document.getElementById('campus-slide-subtext');

        const captions = [
            { title: 'Raffles University Iskandar Puteri', sub: 'Medini 7 Campus • Centre of Academic Excellence' },
            { title: 'EduCity Integrated Campus', sub: 'World-Class Sports & Collaborative Academic Hub' },
            { title: 'Cutting-Edge Design & Tech Studios', sub: 'Hands-On High-Tech Laboratories & Creative Suites' },
            { title: 'Interactive Learning Commons', sub: 'Collaborative Study Spaces Empowering Future Leaders' },
            { title: 'Vibrant Campus Life in Johor', sub: 'Nurturing Global Innovators at Iskandar Puteri' }
        ];

        let currentSlide = 0;
        let slideTimer = null;

        window.setCampusSlide = function(index) {
            if (!slides.length) return;
            slides[currentSlide].classList.remove('active');
            if (dots[currentSlide]) dots[currentSlide].classList.remove('active');

            currentSlide = (index + slides.length) % slides.length;

            slides[currentSlide].classList.add('active');
            if (dots[currentSlide]) dots[currentSlide].classList.add('active');

            if (captionEl && captions[currentSlide]) {
                captionEl.textContent = captions[currentSlide].title;
            }
            if (subtextEl && captions[currentSlide]) {
                subtextEl.textContent = captions[currentSlide].sub;
            }

            // Restart interval on manual click
            clearInterval(slideTimer);
            slideTimer = setInterval(() => {
                window.setCampusSlide(currentSlide + 1);
            }, 4500);
        };

        slideTimer = setInterval(() => {
            window.setCampusSlide(currentSlide + 1);
        }, 4500);
    })();

    // Password Toggle Functionality
    document.addEventListener('DOMContentLoaded', function() {
        const toggleBtn = document.getElementById('toggle-password-btn');
        const passwordInput = document.getElementById('password');
        const toggleIcon = document.getElementById('toggle-password-icon');
        const toggleText = document.getElementById('toggle-password-text');

        if (toggleBtn && passwordInput) {
            toggleBtn.addEventListener('click', function() {
                const isPassword = passwordInput.getAttribute('type') === 'password';
                if (isPassword) {
                    passwordInput.setAttribute('type', 'text');
                    toggleBtn.setAttribute('aria-label', 'Hide password');
                    toggleBtn.setAttribute('aria-pressed', 'true');
                    toggleIcon.textContent = 'visibility_off';
                    toggleText.textContent = 'Hide';
                } else {
                    passwordInput.setAttribute('type', 'password');
                    toggleBtn.setAttribute('aria-label', 'Show password as plain text');
                    toggleBtn.setAttribute('aria-pressed', 'false');
                    toggleIcon.textContent = 'visibility';
                    toggleText.textContent = 'Show';
                }
            });
        }
    });

    function fillCredentials(email, password) {
        const emailInput = document.getElementById('email');
        const passwordInput = document.getElementById('password');
        if (emailInput) {
            emailInput.value = email;
            emailInput.style.borderColor = '#ea580c';
        }
        if (passwordInput) {
            passwordInput.value = password;
            passwordInput.style.borderColor = '#ea580c';
        }
        const submitBtn = document.getElementById('login-submit-button');
        if (submitBtn) {
            submitBtn.focus();
        }
    }
</script>
@endsection
