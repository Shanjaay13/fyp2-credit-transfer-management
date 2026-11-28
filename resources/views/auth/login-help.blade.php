@extends('layouts.app')

@section('title', 'Login Assistance & Account Recovery | Raffles University')

@section('content')
<style>
    .auth-canvas {
        min-height: calc(100vh - 4.5rem);
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 3rem 1.25rem;
        background: radial-gradient(circle at 50% 0%, #fff7ed 0%, #f8fafc 60%, #f1f5f9 100%);
        font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    }

    .auth-card {
        width: 100%;
        max-width: 420px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 16px 36px -12px rgba(15, 23, 42, 0.08), 0 0 1px 1px rgba(0, 0, 0, 0.02);
        padding: 28px 26px;
        box-sizing: border-box;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .help-option-card {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 10px 14px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        text-decoration: none;
        color: inherit;
        margin-bottom: 8px;
        transition: all 0.2s ease;
    }

    .help-option-card:hover {
        background: #fff7ed;
        border-color: #fdba74;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(234, 88, 12, 0.1);
    }

    .help-icon-wrap {
        width: 32px;
        height: 32px;
        border-radius: 7px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #ea580c;
        flex-shrink: 0;
    }
</style>

<div class="auth-canvas" role="region" aria-label="Login Assistance & Troubleshooting">
    <div class="auth-card">
        
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.25rem;">
            <h1 style="font-size: 1.25rem; font-weight: 700; color: #0f172a; margin: 0; letter-spacing: -0.015em;">
                Can't Log In?
            </h1>
            <a href="{{ route('login') }}" style="font-size: 11.5px; font-weight: 600; color: #ea580c; text-decoration: none;">
                &larr; Back to Login
            </a>
        </div>

        <!-- Recovery Option 1: Reset Password -->
        <a href="{{ route('password.request') }}" class="help-option-card">
            <div class="help-icon-wrap">
                <span class="material-symbols-outlined" style="font-size: 18px;">lock_reset</span>
            </div>
            <div style="flex: 1;">
                <span style="font-size: 0.85rem; font-weight: 700; color: #0f172a;">Reset Forgotten Password</span>
            </div>
            <span class="material-symbols-outlined" style="color: #94a3b8; font-size: 16px;">arrow_forward</span>
        </a>

        <!-- Recovery Option 2: Forgot Username -->
        <a href="{{ route('username.request') }}" class="help-option-card">
            <div class="help-icon-wrap">
                <span class="material-symbols-outlined" style="font-size: 18px;">badge</span>
            </div>
            <div style="flex: 1;">
                <span style="font-size: 0.85rem; font-weight: 700; color: #0f172a;">Retrieve Username or Student ID</span>
            </div>
            <span class="material-symbols-outlined" style="color: #94a3b8; font-size: 16px;">arrow_forward</span>
        </a>

        <!-- Recovery Option 3: Register New Student Account -->
        <a href="{{ route('register') }}" class="help-option-card">
            <div class="help-icon-wrap">
                <span class="material-symbols-outlined" style="font-size: 18px;">person_add</span>
            </div>
            <div style="flex: 1;">
                <span style="font-size: 0.85rem; font-weight: 700; color: #0f172a;">Student Registration Information</span>
            </div>
            <span class="material-symbols-outlined" style="color: #94a3b8; font-size: 16px;">arrow_forward</span>
        </a>

        <!-- Office of the Registrar Contact Card -->
        <div style="margin-top: 1.15rem; padding: 14px; background: #fff7ed; border: 1.5px solid #fdba74; border-radius: 10px;">
            <div style="display: flex; align-items: center; gap: 6px; margin-bottom: 5px;">
                <span class="material-symbols-outlined" style="font-size: 17px; color: #ea580c;">account_balance</span>
                <span style="font-size: 11px; font-weight: 800; color: #9a3412; text-transform: uppercase;">Office of the Academic Registrar</span>
            </div>
            <p style="margin: 0 0 8px 0; font-size: 0.78rem; color: #7c2d12; line-height: 1.35;">
                For profile verification, official grade dispute, or institutional credential locking:
            </p>
            <div style="font-size: 0.78rem; color: #9a3412; display: flex; flex-direction: column; gap: 3px;">
                <div>&bull; Email: <a href="mailto:registrar@raffles.edu.my" style="color: #ea580c; font-weight: 700;">registrar@raffles.edu.my</a></div>
                <div>&bull; Campus Desk: Level 2, Administration Wing, Raffles Campus</div>
                <div>&bull; Operating Hours: Mon &ndash; Fri (08:30 AM &ndash; 05:30 PM MYT)</div>
            </div>
        </div>

        <div style="margin-top: 1.25rem; text-align: center;">
            <a href="{{ route('login') }}" style="display: inline-block; background: #ea580c; color: #ffffff; text-decoration: none; padding: 8px 20px; border-radius: 7px; font-weight: 700; font-size: 12px;">
                Return to Login
            </a>
        </div>
    </div>

    <div style="margin-top: 1.25rem; text-align: center; width: 100%; max-width: 420px;">
        <a href="{{ route('lobby') }}" style="display: inline-flex; align-items: center; justify-content: center; gap: 6px; font-size: 12px; font-weight: 600; padding: 7px 16px; border-radius: 9999px; background: #ffffff; border: 1px solid #e2e8f0; color: #475569; text-decoration: none; box-shadow: 0 1px 4px rgba(0,0,0,0.04);">
            <span style="font-size: 14px; color: #ea580c; font-weight: 800; line-height: 1;">&larr;</span>
            <span>Academic Hub</span>
        </a>
    </div>
</div>
@endsection
