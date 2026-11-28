<?php

namespace App\Providers;

use App\Services\AcademicSourceStatus;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (config('portal.mail_capture') && ! app()->environment('local', 'testing')) {
            throw new \RuntimeException('Disable MAIL_LOCAL_CAPTURE and configure approved SMTP before production startup.');
        }
        RateLimiter::for('mfa-verification', fn (Request $request) => Limit::perMinute(5)->by($request->ip().'.'.$request->session()->get('mfa_pending', 'guest')));
        View::composer(['layouts.app', 'simple-summary'], function ($view) {
            if (! Auth::check()) {
                return;
            }
            $view->with('ploSourceStatus', app(AcademicSourceStatus::class)->get());

        });
    }
}
