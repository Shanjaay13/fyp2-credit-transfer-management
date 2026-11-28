<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Your Account Credentials - Raffles University</title>
</head>
<body style="font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, Roboto, sans-serif; background-color: #f8fafc; margin: 0; padding: 30px 15px; color: #1e293b;">
    <div style="max-width: 540px; margin: 0 auto; background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; overflow: hidden; box-shadow: 0 4px 16px rgba(0,0,0,0.04);">
        <div style="background: #0f172a; padding: 24px 32px; border-bottom: 3px solid #ea580c; display: flex; align-items: center; gap: 12px;">
            <div style="width: 36px; height: 36px; border-radius: 8px; background: #ea580c; color: #ffffff; text-align: center; line-height: 36px; font-weight: 800; font-size: 20px;">R</div>
            <div>
                <h2 style="margin: 0; color: #ffffff; font-size: 16px; font-weight: 700; letter-spacing: 0.5px;">RAFFLES UNIVERSITY</h2>
                <p style="margin: 0; color: #94a3b8; font-size: 11px;">ACADEMIC OUTCOME & MANAGEMENT SYSTEM</p>
            </div>
        </div>
        <div style="padding: 32px;">
            <h3 style="margin-top: 0; color: #0f172a; font-size: 20px;">Account Username Reminder</h3>
            <p style="font-size: 14px; line-height: 1.6; color: #334155;">Hello <strong>{{ $user->name }}</strong>,</p>
            <p style="font-size: 14px; line-height: 1.6; color: #334155;">
                Here are your registered credentials for the Raffles University Academic Portal:
            </p>
            <div style="background: #fff7ed; border: 1px solid #fdba74; border-radius: 8px; padding: 16px 20px; margin: 20px 0;">
                <p style="margin: 0 0 8px 0; font-size: 13px; color: #9a3412;">
                    <strong>Login Email / Username:</strong> <code style="font-weight: 700; font-size: 14px; color: #ea580c;">{{ $user->email }}</code>
                </p>
                @if($user->student_id)
                <p style="margin: 0 0 8px 0; font-size: 13px; color: #9a3412;">
                    <strong>Student ID:</strong> <code style="font-weight: 700; font-size: 14px; color: #ea580c;">{{ $user->student_id }}</code>
                </p>
                @endif
                <p style="margin: 0; font-size: 13px; color: #9a3412;">
                    <strong>Degree Program:</strong> {{ $user->program_code ?? 'General' }}
                </p>
            </div>
            <div style="margin: 24px 0; text-align: center;">
                <a href="{{ route('login') }}" style="display: inline-block; background: #ea580c; color: #ffffff; text-decoration: none; padding: 12px 28px; border-radius: 8px; font-weight: 700; font-size: 14px;">
                    Proceed to Sign In
                </a>
            </div>
        </div>
        <div style="background: #f8fafc; padding: 16px 32px; border-top: 1px solid #e2e8f0; font-size: 11px; color: #94a3b8; text-align: center;">
            &copy; {{ date('Y') }} Raffles University &bull; Institutional Academic Portal Hub.
        </div>
    </div>
</body>
</html>
