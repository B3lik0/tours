<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class ResetPasswordNotification extends ResetPassword
{
    public function toMail($notifiable): MailMessage
    {
        $locale = in_array($notifiable->language, ['es', 'en'], true)
            ? $notifiable->language
            : config('app.locale');

        $url = route('password.reset', [
            'locale' => $locale,
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);

        return (new MailMessage)
            ->subject(__('auth.reset_email_subject', [], $locale))
            ->greeting(__('auth.reset_email_greeting', ['name' => $notifiable->name], $locale))
            ->line(__('auth.reset_email_line', [], $locale))
            ->action(__('auth.reset_email_action', [], $locale), $url)
            ->line(__('auth.reset_email_footer', [], $locale));
    }
}
