<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class ResetPasswordNotification extends ResetPassword
{
    protected function buildMailMessage($url): MailMessage
    {
        $viewData = [
            'resetUrl' => $url,
            'expiration' => config(
                'auth.passwords.'.config('auth.defaults.passwords').'.expire'
            ),
        ];

        return (new MailMessage)
            ->subject('Reset your Estate Luxe password')
            ->view('emails.password-reset', $viewData)
            ->text('emails.password-reset-text', $viewData);
    }
}
