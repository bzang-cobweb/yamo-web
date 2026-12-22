<?php

namespace Modules\Auth\Mail;

use App\Support\SharedMail;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Str;

/**
 * « Mes données » : les données du compte en pièce jointe JSON (décision 2026-11-27-confidentialite).
 */
class PersonalDataMail extends Mailable
{
    use Queueable;

    /**
     * @param  string  $json  les données, en JSON
     */
    public function __construct(public readonly string $json) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('auth::privacy.data.mail.subject', ['app' => config('app.name')]));
    }

    public function content(): Content
    {
        return SharedMail::content(
            (string) __('auth::privacy.data.mail.intro', ['app' => config('app.name')]),
            (string) __('auth::privacy.data.mail.ignore'),
        );
    }

    /**
     * @return list<Attachment>
     */
    public function attachments(): array
    {
        return [Attachment::fromData(fn (): string => $this->json, Str::slug(config('app.name')).'-donnees.json')->withMime('application/json')];
    }
}
