<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class HubServiceStatus
{
    public function check(?string $url): string
    {
        if (! $url) {
            return 'not_configured';
        }
        if (app()->environment('testing')) {
            return 'unavailable';
        }

        return Cache::remember('hub-service-'.hash('sha256', $url), 30, function () use ($url) {
            $parts = parse_url($url);
            if (! $parts || ! in_array($parts['scheme'] ?? '', ['http', 'https'], true) || empty($parts['host'])) {
                return 'unavailable';
            }
            $socket = @fsockopen($parts['host'], (int) ($parts['port'] ?? ($parts['scheme'] === 'https' ? 443 : 80)), $errno, $error, 0.2);
            if (! $socket) {
                return 'unavailable';
            }fclose($socket);

            return 'reachable';
        });
    }
}
