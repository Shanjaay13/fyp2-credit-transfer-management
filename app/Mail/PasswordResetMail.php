<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;

class PasswordResetMail extends Mailable
{
    public function __construct(public User $user, public string $resetUrl) {}

    public function build(): static
    {
        return $this->subject('Reset your Academic Portal password')
            ->view('emails.password-reset');
    }
}
