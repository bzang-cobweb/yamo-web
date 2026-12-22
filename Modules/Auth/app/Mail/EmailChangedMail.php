<?php

namespace Modules\Auth\Mail;

use App\Support\SharedMail;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Prévient l'ancienne adresse d'un compte que son adresse e-mail a été changée (décision
 * 2026-11-29-changement-email-securise). Dans la langue du compte.
 */
class EmailChangedMail extends Mailable
{
    use Queueable;

    /**
     * @param  string  $maskedEmail  nouvelle adresse, masquée (`j•••@example.com`)
     */
    public function __construct(public readonly string $maskedEmail) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('auth::email.changed.subject', ['app' => config('app.name')]));
    }

    public function content(): Content
    {
        return SharedMail::content(
            (string) __('auth::email.changed.intro', ['email' => $this->maskedEmail, 'app' => config('app.name')]),
            (string) __('auth::email.changed.not_you'),
        );
    }
}
