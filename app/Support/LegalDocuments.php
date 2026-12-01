<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Les textes juridiques (décision 2026-11-29-consentements) : les conditions d'utilisation (`terms`) et la politique de
 * confidentialité (`privacy`), en Markdown par langue dans `resources/legal/<langue>/`, servis comme pages web publiques.
 * Le nom de l'application s'y écrit `:app`, rempli par `config('app.name')` (comme dans les fichiers de langue).
 */
final class LegalDocuments
{
    public const TERMS = 'terms';

    public const PRIVACY = 'privacy';

    /** @var list<string> */
    public const DOCUMENTS = [self::TERMS, self::PRIVACY];

    /** La version en vigueur, enregistrée à l'acceptation. */
    public static function version(): string
    {
        return (string) config('legal.version');
    }

    /** Le texte dans la langue demandée, sinon en français, le nom de l'application rempli ; `null` pour un document inconnu. */
    public static function markdown(string $document, string $locale): ?string
    {
        if (! in_array($document, self::DOCUMENTS, true)) {
            return null;
        }

        foreach ([$locale, 'fr'] as $candidate) {
            $path = resource_path("legal/{$candidate}/{$document}.md");
            if (is_file($path)) {
                return str_replace(':app', (string) config('app.name'), (string) file_get_contents($path));
            }
        }

        return null;
    }

    /** Le texte en HTML, pour sa page. */
    public static function html(string $document, string $locale): ?string
    {
        $markdown = self::markdown($document, $locale);

        return $markdown === null ? null : Str::markdown($markdown, ['html_input' => 'escape', 'allow_unsafe_links' => false]);
    }

    /**
     * L'adresse de sa page, sur l'hôte de la requête (l'app joint le serveur par une autre adresse que `APP_URL`), dans
     * la langue donnée.
     */
    public static function url(string $document, string $locale): string
    {
        return request()->getSchemeAndHttpHost().route('legal.show', ['document' => $document, 'lang' => $locale], absolute: false);
    }
}
