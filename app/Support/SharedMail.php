<?php

namespace App\Support;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Le même modèle pour tous les e-mails (« utiliser le même template de mail pour tous les mails ») : celui des notifications,
 * avec « Bonjour », les paragraphes et « L'équipe Stay ». Pour les e-mails du compte, qui partent à une adresse et pas à un
 * membre (un code avant l'inscription, une ancienne adresse).
 */
final class SharedMail
{
    public static function content(string|Htmlable ...$paragraphs): Content
    {
        $message = (new MailMessage)
            ->greeting((string) __('mail.greeting'))
            ->lines($paragraphs)
            ->salutation((string) __('mail.salutation', ['app' => (string) config('app.name')]));

        return new Content(markdown: $message->markdown, with: $message->data());
    }
}
