<?php

namespace Modules\Auth\Mail;

use App\Support\SharedMail;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\HtmlString;

/**
 * E-mail du code de vérification, dans la langue de la requête. Envoyé tout de
 * suite (pas de file d'attente : aucun worker ne tourne).
 */
class VerificationCodeMail extends Mailable
{
    use Queueable;

    public function __construct(public readonly string $code, public readonly int $minutes) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('auth::verification.mail.subject', ['code' => $this->code, 'app' => config('app.name')]));
    }

    public function content(): Content
    {
        return SharedMail::content(
            (string) __('auth::verification.mail.intro', ['app' => config('app.name')]),
            // Le code en grand ; en texte brut, le code seul.
            new HtmlString('<strong style="font-size: 28px; letter-spacing: 4px;">'.e($this->code).'</strong>'),
            (string) __('auth::verification.mail.expires', ['minutes' => $this->minutes]),
            (string) __('auth::verification.mail.ignore'),
        );
    }
}
