<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\OidcRedirect;
use App\Services\PortalOidc;
use App\Services\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class SecurityController extends Controller
{
    public static function finish(Request $r, User $user, bool $remember = false)
    {
        Auth::login($user, $remember);
        $r->session()->regenerate();
        $r->session()->put('mfa_verified_user', $user->id);
        $r->session()->forget(['mfa_pending', 'mfa_started', 'mfa_remember']);
        $r->session()->forget('url.intended');

        return redirect()->route('dashboard');
    }

    public static function begin(Request $r, User $user, bool $remember = false)
    {
        $r->session()->regenerate();
        $r->session()->put(['mfa_pending' => $user->id, 'mfa_started' => time(), 'mfa_remember' => $remember]);

        return redirect()->route('mfa.challenge');
    }

    public function challenge(Request $r)
    {
        abort_unless($r->session()->get('mfa_pending') && time() - (int) $r->session()->get('mfa_started') < 300, 403);

        return view('security.challenge');
    }

    public function verify(Request $r)
    {
        $r->validate(['code' => 'required|string|max:100']);
        abort_unless($r->session()->get('mfa_pending') && time() - (int) $r->session()->get('mfa_started') < 300, 403);
        $user = DB::transaction(function () use ($r) {
            $u = User::lockForUpdate()->findOrFail($r->session()->get('mfa_pending'));
            abort_unless($u->mfa_confirmed_at, 403);
            $step = Totp::step($u->mfa_secret, trim($r->code), $u->mfa_last_step);
            if ($step !== null) {
                $u->forceFill(['mfa_last_step' => $step])->save();

                return $u;
            }$codes = $u->mfa_recovery_codes ?? [];
            foreach ($codes as $i => $hash) {
                if (Hash::check(trim($r->code), $hash)) {
                    unset($codes[$i]);
                    $u->forceFill(['mfa_recovery_codes' => array_values($codes)])->save();

                    return $u;
                }
            }

            return null;
        });
        if (! $user) {
            return back()->withErrors(['code' => 'Invalid or already used authentication code.']);
        }

        return self::finish($r, $user, (bool) $r->session()->get('mfa_remember'));
    }

    public function index(Request $r)
    {
        return view('security.index', ['u' => $r->user(), 'pending' => $r->session()->get('mfa_setup_secret')]);
    }

    public function setup(Request $r)
    {
        $r->validate(['password' => 'required|current_password']);
        abort_if($r->user()->mfa_confirmed_at, 422);
        $r->session()->put('mfa_setup_secret', Totp::secret());

        return back()->with('success', 'Add the setup key to your authenticator, then confirm a current code.');
    }

    public function confirm(Request $r)
    {
        $r->validate(['code' => 'required|string']);
        $secret = $r->session()->get('mfa_setup_secret');
        abort_unless($secret, 422);
        $step = Totp::step($secret, trim($r->code));
        if ($step === null) {
            return back()->withErrors(['code' => 'The code did not match. Check your authenticator time and try again.']);
        }$codes = [];
        for ($i = 0; $i < 8; $i++) {
            $codes[] = Str::random(16);
        }DB::transaction(function () use ($r, $secret, $step, $codes) {
            $r->user()->forceFill(['mfa_secret' => $secret, 'mfa_confirmed_at' => now(), 'mfa_last_step' => $step, 'mfa_recovery_codes' => array_map(fn ($c) => Hash::make($c), $codes), 'remember_token' => Str::random(60)])->save();
            if (config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))->where('user_id', $r->user()->id)->where('id', '!=', $r->session()->getId())->delete();
            }AuditLog::log($r->user()->id, 'MFA enabled', 'Authenticator protection enabled.');
        });
        $r->session()->forget('mfa_setup_secret');
        $r->session()->put('mfa_verified_user', $r->user()->id);

        return back()->with('recovery_codes', $codes)->with('success', 'MFA enabled. Store these one-use recovery codes securely; they are shown only now.');
    }

    public function disable(Request $r)
    {
        $r->validate(['password' => 'required|current_password', 'code' => 'required|string']);
        $u = $r->user();
        abort_if(config('portal.require_staff_mfa') && ! $u->isStudent(), 422, 'University policy requires staff MFA.');
        $step = $u->mfa_confirmed_at ? Totp::step($u->mfa_secret, trim($r->code), $u->mfa_last_step) : null;
        if ($step === null) {
            return back()->withErrors(['code' => 'A fresh authenticator code is required.']);
        }$u->forceFill(['mfa_secret' => null, 'mfa_confirmed_at' => null, 'mfa_recovery_codes' => null, 'mfa_last_step' => null, 'remember_token' => Str::random(60)])->save();
        AuditLog::log($u->id, 'MFA disabled', 'Authenticator protection disabled after password and code verification.');

        return back()->with('success', 'MFA disabled.');
    }

    public function sso(Request $r)
    {
        abort_unless(config('portal.sso.enabled'), 404);
        $cfg = config('portal.sso');
        foreach (['issuer', 'redirect_uri'] as $key) {
            abort_unless(filter_var($cfg[$key], FILTER_VALIDATE_URL) && str_starts_with($cfg[$key], 'https://'), 503, 'SSO requires university HTTPS configuration.');
        }abort_unless($cfg['client_id'] && $cfg['client_secret'], 503, 'University SSO is not configured.');
        if ($r->routeIs('sso.callback')) {
            abort_unless($r->filled('code') && is_string($r->state) && is_string(session('oidc.openid_connect_state')) && hash_equals(session('oidc.openid_connect_state'), $r->state), 403, 'Invalid SSO state. Start sign in again.');
        } else {
            session()->forget('oidc');
        }
        $client = new PortalOidc($cfg['issuer'], $cfg['client_id'], $cfg['client_secret']);
        $client->setRedirectURL($cfg['redirect_uri']);
        $client->addScope(['openid', 'profile', 'email']);
        $client->setCodeChallengeMethod('S256');
        $old = $_REQUEST;
        $_REQUEST = $r->query();
        try {
            if ($client->authenticate()) {
                $subject = $client->getVerifiedClaims('sub');
                $u = is_string($subject) ? User::where('sso_subject', $subject)->where('sso_issuer', $cfg['issuer'])->first() : null;
                abort_unless($u, 403, 'This university identity is not linked to an active portal account. Contact administration.');
                session()->forget('oidc');

                return $u->mfa_confirmed_at ? self::begin($r, $u) : self::finish($r, $u);
            }
        } catch (OidcRedirect $e) {
            return redirect()->away($e->url);
        } catch (HttpExceptionInterface $e) {
            throw $e;
        } catch (\Throwable $e) {
            session()->forget('oidc');
            Log::warning('SSO failed', ['exception' => get_class($e)]);

            return redirect()->route('login')->withErrors(['email' => 'University sign in could not be verified. Please try again or contact IT.']);
        } finally {
            $_REQUEST = $old;
        }
        abort(403);
    }
}
