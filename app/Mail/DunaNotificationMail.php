<?php


namespace App\Mail;

use App\Services\Notifications\DunaNotificationContent;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use InvalidArgumentException;

class DunaNotificationMail extends Mailable
{
    private array $emailCopy;

    private ?string $ctaUrl;

    public function __construct(
        string  $eventCode,
        string  $language,
        string  $clientName,
        ?string $dashboardUrl = null
    )
    {

        if ($dashboardUrl !== null && (
                !filter_var($dashboardUrl, FILTER_VALIDATE_URL)
                || parse_url($dashboardUrl, PHP_URL_SCHEME) !== 'https'
            )) {
            throw new InvalidArgumentException(
                'Invalid dashboard URL.'
            );
        }

        $this->emailCopy = DunaNotificationContent::email(
            $eventCode,
            $language,
            $clientName
        );

        $this->ctaUrl = $dashboardUrl;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->emailCopy['title']
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.duna.notification',
            text: 'emails.duna.notification-text',
            with: array_merge(
                $this->emailCopy,
                ['dashboardUrl' => $this->ctaUrl]
            )
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
