<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\URL;

class VerifyEmailNotification extends VerifyEmail
{
    public function toMail($notifiable): MailMessage
    {
        $locale = in_array($notifiable->language, ['es', 'en'], true)
            ? $notifiable->language
            : config('app.locale');

        $url = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            [
                'locale' => $locale,
                'id' => $notifiable->getKey(),
                'hash' => sha1($notifiable->getEmailForVerification()),
            ]
        );

        return (new MailMessage)
            ->subject(__('auth.verify_email_subject', [], $locale))
            ->greeting(__('auth.verify_email_greeting', ['name' => $notifiable->name], $locale))
            ->line(__('auth.verify_email_line', [], $locale))
            ->action(__('auth.verify_email_action', [], $locale), $url)
            ->line(__('auth.verify_email_footer', [], $locale));
    }
}
