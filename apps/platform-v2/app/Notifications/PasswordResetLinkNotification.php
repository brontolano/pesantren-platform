<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PasswordResetLinkNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $token,
        private readonly string $routeName,
        private readonly string $baseUrl,
        private readonly string $accountLabel,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $path = route($this->routeName, [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false);

        return (new MailMessage)
            ->subject('Atur ulang kata sandi Pesantren.online')
            ->greeting('Assalamu’alaikum')
            ->line('Kami menerima permintaan untuk mengatur ulang kata sandi '.$this->accountLabel.'.')
            ->action('Atur ulang kata sandi', rtrim($this->baseUrl, '/').$path)
            ->line('Tautan berlaku selama 30 menit dan hanya dapat digunakan satu kali.')
            ->line('Jika Anda tidak meminta perubahan ini, abaikan email ini. Kata sandi Anda tidak berubah.');
    }
}
