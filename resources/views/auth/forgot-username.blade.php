@extends('layouts.app')

@section('title', 'Forgot Username | Raffles University Academic Portal')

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
        margin-bottom: 0.35rem;
    }

    .auth-input-group {
        position: relative;
        display: flex;
        align-items: center;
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

<div class="auth-canvas" role="region" aria-label="Forgot Username Recovery">
    <div class="auth-card">
        
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.25rem;">
            <h1 class="auth-title" style="margin: 0;">Forgot Username?</h1>
            <a href="{{ route('login') }}" style="font-size: 11.5px; font-weight: 600; color: #ea580c; text-decoration: none;">
                &larr; Back to Login
            </a>
        </div>

        @if (session('status'))
            <div role="status" style="margin-bottom: 1rem; padding: 0.7rem 0.85rem; border-radius: 8px; font-size: 0.8rem; background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46;">
                <div style="display: flex; align-items: flex-start; gap: 6px;">
                    <span class="material-symbols-outlined" style="font-size: 18px; color: #10b981; flex-shrink: 0;">badge</span>
                    <div style="flex: 1;">
                        <strong style="display: block; margin-bottom: 0.15rem;">Account Located:</strong>
                        <p style="margin: 0 0 6px 0;">{{ session('status') }}</p>
                        @if(session('retrieved_email'))
                            <div style="margin-top: 6px; padding: 6px 10px; background: #ffffff; border: 1px solid #a7f3d0; border-radius: 6px;">
                                <div style="font-size: 11px; color: #065f46;"><strong>Login Username / Email:</strong> <code style="color: #ea580c; font-weight: 700;">{{ session('retrieved_email') }}</code></div>
                                @if(session('retrieved_id'))
                                    <div style="font-size: 11px; color: #065f46; margin-top: 2px;"><strong>Student ID:</strong> <code style="color: #ea580c; font-weight: 700;">{{ session('retrieved_id') }}</code></div>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" style="margin-bottom: 1rem; padding: 0.7rem 0.85rem; border-radius: 8px; font-size: 0.8rem; background: #fff1f2; border: 1px solid #fecdd3; color: #9f1239; display: flex; align-items: flex-start; gap: 6px;">
                <span class="material-symbols-outlined" style="font-size: 18px; color: #e11d48; flex-shrink: 0;">error</span>
                <div style="flex: 1;">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            </div>
        @endif

        <form action="{{ route('username.email') }}" method="POST">
            @csrf

            <div style="margin-bottom: 1.15rem;">
                <label for="email" class="auth-label">Registered Email Address</label>
                <div class="auth-input-group">
                    <span class="material-symbols-outlined auth-input-icon">mail</span>
                    <input 
                        type="email" 
                        name="email" 
                        id="email" 
                        class="auth-input" 
                        value="{{ old('email') }}" 
                        required 
                        autofocus
                    >
                </div>
            </div>

            <button type="submit" class="auth-submit-btn">
                <span class="material-symbols-outlined" style="font-size: 16px;">search</span>
                <span>Retrieve My Username &amp; Student ID</span>
            </button>
        </form>

        <div style="margin-top: 1.15rem; text-align: center; padding-top: 0.85rem; border-top: 1px solid #f1f5f9; display: flex; justify-content: space-between; font-size: 0.78rem;">
            <a href="{{ route('password.request') }}" style="color: #64748b; text-decoration: none; font-weight: 600;">
                Forgot password?
            </a>
            <a href="{{ route('login') }}" style="color: #ea580c; text-decoration: none; font-weight: 700;">
                Return to Sign In &rarr;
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
