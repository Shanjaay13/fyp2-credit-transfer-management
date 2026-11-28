@extends('layouts.app')

@section('title', 'Register New Student Account | Raffles University Academic Portal')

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
        margin-bottom: 0.3rem;
    }

    .auth-input {
        width: 100%;
        padding: 0.55rem 0.85rem;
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

    .auth-input:focus {
        border-color: #ea580c;
        box-shadow: 0 0 0 3px rgba(234, 88, 12, 0.15);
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
</style>

<div class="auth-canvas" role="region" aria-label="Student Registration">
    <div class="auth-card">
        
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.25rem;">
            <h1 class="auth-title" style="margin: 0;">Register New Account</h1>
            <a href="{{ route('login') }}" style="font-size: 11.5px; font-weight: 600; color: #ea580c; text-decoration: none;">
                Sign In &rarr;
            </a>
        </div>

        @if ($errors->any())
            <div role="alert" style="margin-bottom: 1rem; padding: 0.7rem 0.85rem; border-radius: 8px; font-size: 0.8rem; background: #fff1f2; border: 1px solid #fecdd3; color: #9f1239;">
                <strong style="display: block; margin-bottom: 0.15rem;">Registration notice:</strong>
                <ul style="margin: 0; padding-left: 1rem; line-height: 1.35;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('register') }}" method="POST">
            @csrf

            <!-- Full Name -->
            <div style="margin-bottom: 0.85rem;">
                <label for="name" class="auth-label">Full Legal Name</label>
                <input type="text" name="name" id="name" class="auth-input" value="{{ old('name') }}" required autofocus>
            </div>

            <!-- Email Address -->
            <div style="margin-bottom: 0.85rem;">
                <label for="email" class="auth-label">Student / Campus Email</label>
                <input type="email" name="email" id="email" class="auth-input" value="{{ old('email') }}" required>
            </div>

            <!-- Degree Program Selection (Full Width so full name is never cropped) -->
            <div style="margin-bottom: 0.85rem;">
                <label for="program_code" class="auth-label">Degree Program</label>
                <select name="program_code" id="program_code" class="auth-input" style="height: 38px; padding: 0.4rem 0.75rem;" required>
                    @foreach($programs as $p)
                        <option value="{{ $p->code }}" {{ old('program_code') === $p->code ? 'selected' : '' }}>
                            {{ $p->code }} &ndash; {{ $p->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Student ID -->
            <div style="margin-bottom: 0.85rem;">
                <label for="student_id" class="auth-label">Student ID <span style="font-weight: 400; color: #94a3b8;">(Auto-assigned if blank)</span></label>
                <input type="text" name="student_id" id="student_id" class="auth-input" value="{{ old('student_id') }}">
            </div>

            <!-- Password -->
            <div style="margin-bottom: 0.85rem;">
                <label for="password" class="auth-label">Password</label>
                <input type="password" name="password" id="password" class="auth-input" required>
            </div>

            <!-- Confirm Password -->
            <div style="margin-bottom: 1.25rem;">
                <label for="password_confirmation" class="auth-label">Confirm Password</label>
                <input type="password" name="password_confirmation" id="password_confirmation" class="auth-input" required>
            </div>

            <button type="submit" class="auth-submit-btn">
                <span class="material-symbols-outlined" style="font-size: 16px;">how_to_reg</span>
                <span>Register &amp; Enter Workspace</span>
            </button>
        </form>

        <div style="margin-top: 1.15rem; text-align: center; padding-top: 0.85rem; border-top: 1px solid #f1f5f9; font-size: 0.78rem; color: #64748b;">
            Already have an active account? 
            <a href="{{ route('login') }}" style="color: #ea580c; font-weight: 700; text-decoration: none;">Sign in here &rarr;</a>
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
