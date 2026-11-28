<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Your Password - Raffles University</title>
</head>
<body style="font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, Roboto, sans-serif; background-color: #f8fafc; margin: 0; padding: 32px 16px; color: #1e293b; line-height: 1.5;">
    <div style="max-width: 580px; margin: 0 auto; background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.05);">
        
        <!-- Header -->
        <div style="background: #0f172a; padding: 24px 32px; border-bottom: 3px solid #ea580c; display: flex; align-items: center; gap: 14px;">
            <div style="width: 38px; height: 38px; border-radius: 8px; background: #ea580c; color: #ffffff; text-align: center; line-height: 38px; font-weight: 800; font-size: 20px; flex-shrink: 0;">R</div>
            <div>
                <h2 style="margin: 0; color: #ffffff; font-size: 16px; font-weight: 700; letter-spacing: 0.5px;">RAFFLES UNIVERSITY</h2>
                <p style="margin: 2px 0 0 0; color: #94a3b8; font-size: 11px; letter-spacing: 0.3px;">ACADEMIC OUTCOME &amp; MANAGEMENT SYSTEM</p>
            </div>
        </div>

        <!-- Body -->
        <div style="padding: 32px 32px 28px 32px;">
            <div style="display: inline-block; background: #fff7ed; color: #c2410c; border: 1px solid #fed7aa; padding: 4px 10px; border-radius: 6px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 12px;">
                Password Recovery Verification
            </div>

            <h3 style="margin: 0 0 16px 0; color: #0f172a; font-size: 21px; font-weight: 700;">Password Reset Request</h3>
            
            <p style="font-size: 14.5px; line-height: 1.6; color: #334155; margin: 0 0 14px 0;">
                Dear <strong>{{ $user->name }}</strong>,
            </p>
            
            <p style="font-size: 14px; line-height: 1.6; color: #334155; margin: 0 0 18px 0;">
                We received a verified request to reset the password for your Raffles University Academic Portal account linked to <strong>{{ $user->email }}</strong>@if($user->student_id) (Student ID: <strong>{{ $user->student_id }}</strong>)@endif.
            </p>

            <!-- Real Step-by-Step Instructions -->
            <div style="background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 10px; padding: 18px 20px; margin: 22px 0;">
                <h4 style="margin: 0 0 12px 0; font-size: 13.5px; font-weight: 700; color: #0f172a; text-transform: uppercase; letter-spacing: 0.4px;">
                    Step-by-Step Instructions to Reset Your Password:
                </h4>
                <ol style="margin: 0; padding-left: 20px; font-size: 13.5px; line-height: 1.65; color: #334155;">
                    <li style="margin-bottom: 10px;">
                        <strong>Open the Reset Form:</strong> Click the <strong>Reset Password</strong> button below (or copy and paste the actual direct link provided below into your browser address bar).
                    </li>
                    <li style="margin-bottom: 10px;">
                        <strong>Enter Your New Password:</strong> On the secure page, ensure your email address (<strong>{{ $user->email }}</strong>) matches, then type your new password (minimum 6 characters, combining letters and numbers).
                    </li>
                    <li style="margin-bottom: 10px;">
                        <strong>Confirm and Save:</strong> Retype your password in the confirmation field and click <strong>Set New Password</strong> to update your credentials immediately.
                    </li>
                    <li style="margin-bottom: 0;">
                        <strong>Log In to Your Account:</strong> You will be returned to the portal sign-in page where you can log in with your updated password and access your academic records.
                    </li>
                </ol>
            </div>

            <!-- Primary Action Button with actual link -->
            <div style="margin: 28px 0; text-align: center;">
                <a href="{{ $resetUrl }}" target="_blank" rel="noopener noreferrer" style="display: inline-block; background: #ea580c; color: #ffffff; text-decoration: none; padding: 13px 32px; border-radius: 8px; font-weight: 700; font-size: 14.5px; box-shadow: 0 4px 12px rgba(234, 88, 12, 0.35); letter-spacing: 0.2px;">
                    Reset Password
                </a>
            </div>

            <!-- Actual Email Link Fallback Box (No Fabrication) -->
            <div style="background: #fff7ed; border: 1px solid #fed7aa; border-radius: 8px; padding: 14px 18px; margin: 22px 0;">
                <span style="font-size: 11.5px; font-weight: 700; text-transform: uppercase; color: #9a3412; display: block; margin-bottom: 4px; letter-spacing: 0.3px;">
                    Actual Direct Reset Link:
                </span>
                <p style="margin: 0 0 6px 0; font-size: 12px; color: #7c2d12; line-height: 1.4;">
                    If the button above does not open directly in your mail client, copy and paste this complete URL into your browser:
                </p>
                <div style="padding: 8px 10px; background: #ffffff; border: 1px solid #fdba74; border-radius: 6px; word-break: break-all;">
                    <a href="{{ $resetUrl }}" target="_blank" rel="noopener noreferrer" style="color: #ea580c; font-family: monospace; font-size: 11.5px; font-weight: 600; text-decoration: underline;">{{ $resetUrl }}</a>
                </div>
            </div>

            <!-- Expiry & Security Notice -->
            <div style="margin-top: 24px; padding-top: 18px; border-top: 1px solid #f1f5f9; font-size: 12.5px; line-height: 1.55; color: #64748b;">
                <p style="margin: 0 0 8px 0;">
                    <strong>Security Expiration:</strong> For your protection, this single-use password reset link will expire in <strong>60 minutes</strong>. After expiration, a new link will need to be requested.
                </p>
                <p style="margin: 0;">
                    If you did not request a password reset, you can safely disregard this email. Your current password will remain unchanged and your account is secure. For assistance, contact the Academic IT Registry at <a href="mailto:support@raffles.edu.my" style="color: #ea580c; text-decoration: underline;">support@raffles.edu.my</a>.
                </p>
            </div>
        </div>

        <!-- Footer -->
        <div style="background: #f8fafc; padding: 16px 32px; border-top: 1px solid #e2e8f0; font-size: 11px; color: #94a3b8; text-align: center; line-height: 1.5;">
            &copy; {{ date('Y') }} Raffles University &bull; Institutional Academic Outcome &amp; Management System.<br>
            All Rights Reserved.
        </div>
    </div>
</body>
</html>
