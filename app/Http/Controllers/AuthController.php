<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Carbon\Carbon;
use App\Models\User;
use App\Models\Program;
use App\Models\StudyPlan;

class AuthController extends Controller
{
    /**
     * Show main institutional login view.
     */
    public function showLogin(Request $request)
    {
        $system = $request->query('system', 'lobby');

        if (Auth::check()) {
            if ($system === 'alo') {
                return redirect()->route('alo');
            } elseif ($system === 'plo') {
                return redirect()->route('plo');
            }
            return redirect()->route('dashboard');
        }

        if ($system === 'plo') {
            return redirect()->route('plo');
        }

        return view('auth.login', compact('system'));
    }

    /**
     * Process authentication credentials.
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'string'],
            'password' => ['required'],
        ]);

        $system = $request->input('system', 'lobby');
        $remember = $request->boolean('remember');

        // Allow login by email or student_id
        $loginInput = trim($credentials['email']);
        $user = User::where('email', $loginInput)
            ->orWhere('student_id', $loginInput)
            ->first();

        if ($user && Hash::check($credentials['password'], $user->password)) {
            if (! $user->portalRole() && $system === 'lobby') {
                return back()->withErrors(['email' => 'Ask the System Administrator to assign one of the five portal roles.'])->onlyInput('email');
            }
            if ($user->mfa_confirmed_at) return SecurityController::begin($request, $user, $remember);
            Auth::login($user, $remember);
            $request->session()->regenerate();

            if ($system === 'alo') {
                return redirect()->route('alo');
            } elseif ($system === 'plo') {
                return redirect()->route('plo');
            }

            // Sanitize intended URL: Never redirect to JSON/API endpoints or mismatching role dashboards
            $intended = session()->get('url.intended');
            if ($intended) {
                $isApiEndpoint = str_contains($intended, '/notifications') || 
                                 str_contains($intended, '/api/') ||
                                 str_contains($intended, '/global-search') ||
                                 str_contains($intended, '-logs') ||
                                 str_contains($intended, '/summary');
                
                $roleMismatch = false;
                if ($user->isStudent() && (str_contains($intended, '/admin') || str_contains($intended, '/pd') || str_contains($intended, '/officer') || str_contains($intended, '/dean') || str_contains($intended, '/lecturer'))) {
                    $roleMismatch = true;
                } elseif ($user->isLecturer() && (str_contains($intended, '/admin') || str_contains($intended, '/pd') || str_contains($intended, '/officer') || str_contains($intended, '/dean') || str_contains($intended, '/student'))) {
                    $roleMismatch = true;
                } elseif ($user->isDeanPD() && (str_contains($intended, '/admin') || str_contains($intended, '/officer') || str_contains($intended, '/student') || str_contains($intended, '/lecturer'))) {
                    $roleMismatch = true;
                } elseif ($user->isAdmin() && str_contains($intended, '/student')) {
                    $roleMismatch = true;
                } elseif ($user->isCreditTransferAdmin() && (str_contains($intended, '/pd') || str_contains($intended, '/dean') || str_contains($intended, '/student') || str_contains($intended, '/lecturer'))) {
                    $roleMismatch = true;
                }

                if ($isApiEndpoint || $roleMismatch) {
                    session()->forget('url.intended');
                }
            }

            return redirect()->intended(route('dashboard'));
        }

        return back()->withErrors([
            'email' => 'The provided credentials do not match our academic records.',
        ])->onlyInput('email');
    }

    /**
     * Terminate user session.
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->forget('url.intended');

        return redirect()->route('lobby');
    }

    /**
     * Show student registration form.
     */
    public function showRegister()
    {
        return view('auth.registration-info');
    }

    public function register(Request $request)
    {
        return redirect()->route('register')->with('error', 'Student accounts are registered by university administration after payment and supporting documents are verified.');
    }

    /**
     * Show forgot password view.
     */
    public function showForgotPassword()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.forgot-password');
    }

    /**
     * Dispatch secure password reset link to user email.
     */
    public function sendResetLink(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $email = strtolower(trim($request->email));
        $user = User::where('email', $email)->first();

        $status = 'If an active account matches that address, a password reset email has been sent. Check your inbox and junk folder.';

        if (app()->environment('local') && config('portal.mail_capture')) $status = 'If the account exists, its reset email was captured in the local test inbox on this computer (port 8025). Local testing does not deliver to real email addresses.';

        try {
            \App\Services\OutboundMail::assertDeliverable();
            if (!$user) {
                return back()->with('status', $status);
            }

            // Avoid invalidating the previous link on repeated clicks.
            $existing = DB::table('password_reset_tokens')->where('email', $user->email)->first();
            if ($existing && Carbon::parse($existing->created_at)->addSeconds(60)->isFuture()) {
                return back()->with('status', $status);
            }

            $token = Str::random(64);
            $hashedToken = Hash::make($token);
            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $user->email],
                ['token' => $hashedToken, 'created_at' => now()]
            );
            $resetUrl = route('password.reset', ['token' => $token, 'email' => $user->email]);
            try {
                Mail::to($user->email)->send(new \App\Mail\PasswordResetMail($user, $resetUrl));
            } catch (\Throwable $e) {
                DB::table('password_reset_tokens')->where('email', $user->email)->where('token', $hashedToken)->delete();
                throw $e;
            }
        } catch (\Throwable $e) {
            // Do not log the transport exception: it can contain credentials or reset URLs.
            Log::error('Password reset email delivery failed. Check university SMTP configuration.', ['exception' => get_class($e)]);
            return back()->withErrors(['email' => 'We could not send the recovery email right now. Please try again later or contact the university IT help desk.'])->onlyInput('email');
        }

        return back()->with('status', $status);
    }

    /**
     * Show password reset form.
     */
    public function showResetPassword(string $token, Request $request)
    {
        $email = $request->query('email', '');
        return view('auth.reset-password', compact('token', 'email'));
    }

    /**
     * Process password reset submission.
     */
    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $email = strtolower(trim($request->email));
        $record = DB::table('password_reset_tokens')->where('email', $email)->first();

        if (!$record || !Hash::check($request->token, $record->token)) {
            return back()->withErrors([
                'email' => 'This password reset token is invalid or has expired. Please request a new one.',
            ]);
        }

        // Verify token age (expires in 60 minutes)
        if (Carbon::parse($record->created_at)->addMinutes(60)->isPast()) {
            DB::table('password_reset_tokens')->where('email', $email)->delete();
            return back()->withErrors([
                'email' => 'This password reset link has expired. Please request a fresh reset link.',
            ]);
        }

        $user = User::where('email', $email)->first();
        if (!$user) {
            return back()->withErrors([
                'email' => 'Unable to locate user account for password update.',
            ]);
        }

        $user->forceFill([
            'password' => Hash::make($request->password),
            'remember_token' => Str::random(60),
        ])->save();

        DB::table('password_reset_tokens')->where('email', $email)->delete();
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }

        // Send confirmation notification
        try {
            Mail::send('emails.password-changed', ['user' => $user], function ($m) use ($user) {
                $m->to($user->email)->subject('Your Password Has Been Changed Successfully');
            });
        } catch (\Throwable $e) {
            Log::warning('Password changed confirmation email error: ' . $e->getMessage());
        }

        return redirect()->route('login')->with('success', 'Your password has been successfully reset! You can now log in with your new password.');
    }

    /**
     * Show forgot username / student ID view.
     */
    public function showForgotUsername()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.forgot-username');
    }

    /**
     * Retrieve and send username / student ID reminder.
     */
    public function retrieveUsername(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $email = strtolower(trim($request->email));
        $user = User::where('email', $email)->first();

        if (!$user) {
            return back()->withErrors([
                'email' => 'No academic account found associated with that email address. Please verify spelling or register a new account.',
            ])->onlyInput('email');
        }

        try {
            Mail::send('emails.username-reminder', ['user' => $user], function ($m) use ($user) {
                $m->to($user->email)->subject('Your Academic Portal Account Username & Details');
            });
        } catch (\Throwable $e) {
            Log::warning('Username reminder mail error: ' . $e->getMessage());
        }

        return back()->with([
            'status' => "Account located! Your login username/email is: {$user->email}" . ($user->student_id ? " (Student ID: {$user->student_id})" : "") . ". Details have also been emailed to your address.",
            'retrieved_email' => $user->email,
            'retrieved_id' => $user->student_id,
            'retrieved_name' => $user->name,
        ]);
    }

    /**
     * Show comprehensive account troubleshooting / login help.
     */
    public function showLoginHelp()
    {
        return view('auth.login-help');
    }
}
