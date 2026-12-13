<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * E-Mail des Befehls `mail` (B-142 P4.1, Nr. 91): reiner Text ohne HTML wie DocumentMail, Absenderadresse aus den
 * Einstellungen (SPF/DKIM des Hosters), Name aus dem Briefpapier der App. Wird sofort versendet – SAFT läuft ohne
 * Queue-Worker; der Befehl ruft sie erst nach dem Commit.
 */
final class ProcessMail extends Mailable
{
    public function __construct(
        public readonly string $mailSubject,
        public readonly string $text,
        public readonly ?string $senderName = null,
        public readonly ?string $replyToAddress = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address((string) config('mail.from.address'), filled($this->senderName) ? $this->senderName : (string) config('mail.from.name')),
            replyTo: $this->replyToAddress !== null ? [new Address($this->replyToAddress)] : [],
            subject: $this->mailSubject,
        );
    }

    public function content(): Content
    {
        return new Content(text: 'mail.document', with: ['text' => $this->text]);
    }
}
