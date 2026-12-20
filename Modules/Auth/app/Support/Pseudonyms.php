<?php

namespace Modules\Auth\Support;

use Illuminate\Support\Str;
use Modules\Auth\Models\User;

/**
 * Pseudonyme (`users.name`, unique) d'un compte inscrit depuis l'app : l'inscription ne le demande plus, il est tiré du
 * prénom et du nom (décision 2026-11-28-connexion-panneau). Suffixe compris, jamais plus de `User::NAME_MAX_LENGTH`
 * caractères.
 */
final class Pseudonyms
{
    /**
     * Prénom et nom en minuscules, sans accent ni espace ni signe (« Jeanne d'Arc » → « jeannedarc ») ; le premier
     * libre parmi la base, puis la base suivie de 2, 3… Un compte en attente de suppression garde le sien.
     */
    public static function generate(string $firstName, string $lastName): string
    {
        $base = Str::of($firstName.$lastName)->ascii()->lower()->replaceMatches('/[^a-z0-9]/', '')->limit(User::NAME_MAX_LENGTH, '')->toString();
        $base = $base === '' ? 'membre' : $base;

        $candidate = $base;
        $suffix = 1;
        while (User::withTrashed()->where('name', $candidate)->exists()) {
            $suffix++;
            // La base raccourcie pour que le suffixe tienne dans la longueur permise.
            $candidate = substr($base, 0, User::NAME_MAX_LENGTH - strlen((string) $suffix)).$suffix;
        }

        return $candidate;
    }
}
