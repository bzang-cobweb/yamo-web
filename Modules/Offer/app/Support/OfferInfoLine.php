<?php

namespace Modules\Offer\Support;

use Illuminate\Support\Facades\Gate;
use Modules\Auth\Models\User;
use Modules\Offer\Models\Offer;

/**
 * La ligne « Offre » en tête de « Info » de toute notification qui concerne une offre (demande, discussion, abonnement) :
 * son titre, en lien vers sa fiche (décisions 2026-12-06-info-message-lien-offre et 2026-12-06-info-lien-offre-partout).
 * Pas de ligne quand le lecteur ne peut pas ouvrir la fiche (la règle `show`) : offre supprimée, pas publiée et pas à lui…
 * Hors de sa période d'affichage, la fiche s'ouvre (décision 2026-12-03-offre-hors-periode-fiche) : la ligne reste.
 */
final class OfferInfoLine
{
    public const KEY = 'offer';

    /**
     * @return array{key: string, label: string, value: string, link: string}|null
     */
    public static function of(?Offer $offer, mixed $reader): ?array
    {
        $link = self::link($offer, $reader);
        $title = (string) $offer?->getTranslation('title', app()->getLocale());
        if ($link === null || $title === '') {
            return null;
        }

        return ['key' => self::KEY, 'label' => (string) __('offer::offer.info_line'), 'value' => $title, 'link' => $link];
    }

    /** Le lien vers sa fiche, si `$reader` peut l'ouvrir ; sinon `null`. */
    public static function link(?Offer $offer, mixed $reader): ?string
    {
        if ($offer === null || $offer->trashed()) {
            return null;
        }

        return Gate::forUser($reader instanceof User ? $reader : null)->allows('show', $offer) ? '/offers/'.$offer->getKey() : null;
    }

    /**
     * `$lines` avec la ligne « Offre » en tête (une seule, même appelé deux fois).
     *
     * @param  list<array<string, mixed>>  $lines
     * @return list<array<string, mixed>>
     */
    public static function prepend(array $lines, ?Offer $offer, mixed $reader): array
    {
        $line = self::of($offer, $reader);
        $others = array_values(array_filter($lines, fn (array $existing): bool => ($existing['key'] ?? null) !== self::KEY));

        return $line === null ? $others : [$line, ...$others];
    }
}
