<?php

namespace App\Services;

use RuntimeException;

class OutboundMail
{
    /** Prevent a development log transport being reported as delivered email. */
    public static function assertDeliverable(): void
    {
        if (app()->environment('testing')) {
            return;
        }
        if (config('portal.mail_capture') && !app()->environment('local','testing')) throw new RuntimeException('Local email capture is disabled outside local development.');
        $mailer = config('mail.default');
        $transport = config("mail.mailers.{$mailer}.transport");
        if (!in_array($transport, ['smtp', 'sendmail', 'ses', 'ses-v2', 'postmark', 'resend', 'mailgun'], true)) {
            throw new RuntimeException('A delivering mail transport must be configured.');
        }
        if ($transport === 'smtp' && (!config('mail.mailers.smtp.host') || !config('mail.from.address'))) {
            throw new RuntimeException('SMTP host and sender address are required.');
        }
    }
}
