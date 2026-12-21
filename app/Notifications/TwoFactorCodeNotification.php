<?php

namespace App\Notifications;

use App\Models\InstitutionSetting;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TwoFactorCodeNotification extends Notification
{
    public function __construct(public string $code) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $institutionName = InstitutionSetting::current()->name;

        return (new MailMessage)
            ->subject('Kode verifikasi Presensi '.$institutionName)
            ->greeting('Halo, '.$notifiable->name.'.')
            ->line('Kode verifikasi login administrator Anda:')
            ->line($this->code)
            ->line('Kode berlaku selama 10 menit. Abaikan email ini jika Anda tidak mencoba masuk.');
    }
}
