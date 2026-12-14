<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * E-Mail des Befehls `mail` (B-142 P4.1, Nr. 91): reiner Text ohne HTML wie DocumentMail, Absenderadresse aus den
 * Einstellungen (SPF/DKIM des Hosters), Name aus dem Briefpapier der App. Wird sofort versendet – SAFT läuft ohne
 * Queue-Worker; der Befehl ruft sie erst nach dem Commit. Anhänge: Ergebnisse von Auswertungen aus dem Ordner der
 * Instanz (B-142 P4.2).
 */
final class ProcessMail extends Mailable
{
    public function __construct(
        public readonly string $mailSubject,
        public readonly string $text,
        public readonly ?string $senderName = null,
        public readonly ?string $replyToAddress = null,
        /** @var list<array{path: string, name: string, mime: string}> Anhänge auf der Platte „local“ (B-142 P4.2) */
        public readonly array $files = [],
    ) {}

    /** @return list<Attachment> */
    public function attachments(): array
    {
        return array_map(
            static fn (array $file): Attachment => Attachment::fromStorageDisk('local', $file['path'])->as($file['name'])->withMime($file['mime']),
            $this->files,
        );
    }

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
