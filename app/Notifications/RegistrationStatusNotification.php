<?php

namespace App\Notifications;

use App\Models\InstitutionSetting;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RegistrationStatusNotification extends Notification
{
    use Queueable;

    public function __construct(public bool $approved, public ?string $reason = null) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $institutionName = InstitutionSetting::current()->name;
        $mail = (new MailMessage)
            ->subject($this->approved ? 'Akun Presensi '.$institutionName.' Anda telah aktif' : 'Status pendaftaran akun Presensi '.$institutionName)
            ->greeting('Halo, '.$notifiable->name.'.');

        if ($this->approved) {
            return $mail->line('Pendaftaran pegawai Anda telah disetujui oleh administrator.')
                ->action('Masuk ke Presensi', route('login'))
                ->line('Gunakan email atau ID pegawai dan kata sandi yang Anda buat saat mendaftar.');
        }

        return $mail->line('Pendaftaran pegawai Anda belum dapat disetujui.')
            ->line('Alasan: '.($this->reason ?: 'Silakan hubungi administrator instansi.'));
    }
}
