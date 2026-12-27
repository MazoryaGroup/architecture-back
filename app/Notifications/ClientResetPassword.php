<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class ClientResetPassword extends Notification
{
    public function __construct(
        public string $token
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = rtrim(config('duna.frontend_url'), '/')
            . '/#/reset-password?'
            . http_build_query([
                'token' => $this->token,
                'email' => $notifiable->email,
            ]);

        $isFa = $notifiable->locale === 'fa';

        return (new MailMessage)
            ->subject($isFa
                ? 'بازیابی رمز عبور | Duna Design'
                : 'Reset Password | Duna Design')
            ->greeting($isFa
                ? 'سلام ' . $notifiable->name
                : 'Hello ' . $notifiable->name)
            ->line($isFa
                ? 'درخواست بازیابی رمز عبور شما دریافت شد.'
                : 'We received your password reset request.')
            ->action(
                $isFa ? 'تغییر رمز عبور' : 'Reset Password',
                $url
            )
            ->line($isFa
                ? 'این لینک تا ۳۰ دقیقه معتبر است.'
                : 'This link expires in 30 minutes.')
            ->line($isFa
                ? 'اگر این درخواست متعلق به شما نیست، آن را نادیده بگیرید.'
                : 'If you did not request this, ignore this email.')
            ->salutation('Duna Design');
    }
}
