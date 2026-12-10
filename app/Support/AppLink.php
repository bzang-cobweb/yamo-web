<?php

namespace App\Support;

/**
 * Un lien https qui ouvre une page de l'app (`stay://<chemin>`), pour un e-mail : beaucoup de messageries retirent les
 * liens qui ne sont pas en http(s) (décision 2026-12-09-avis-lien-direct-email). Le serveur redirige vers l'app.
 */
final class AppLink
{
    /** Le schéma de l'app mobile (`scheme` de `app.json`). */
    public const SCHEME = 'stay';

    /** `conversations/<uuid>` → `https://…/open/conversations/<uuid>`. */
    public static function to(string $path): string
    {
        return route('app.open', ['path' => ltrim($path, '/')]);
    }

    /** `conversations/<uuid>` → `stay://conversations/<uuid>`. */
    public static function target(string $path): string
    {
        return self::SCHEME.'://'.ltrim($path, '/');
    }
}
