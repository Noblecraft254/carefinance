<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class HospitalResetPassword extends Notification
{
    public function __construct(public string $url) {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Reset your password')
            ->line('You asked to reset your password for '.config('hospital.name').'.')
            ->action('Choose a new password', $this->url)
            ->line('The link expires in '.config('auth.passwords.users.expire', 60).' minutes. If you did not ask for this, ignore this email.');
    }
}
