<?php

namespace Modules\Subscription\Contracts;

use Modules\Subscription\Models\SubscriptionPack;

/**
 * Une cible qu'on peut mettre en avant par un abonnement à elle, dans un pack d'une place sur sa colonne
 * (`featured_pack_id`…) : une offre (« À la une », « En vedette dans la région », contrat
 * 2026-12-18-mise-en-avant-par-packs), un partenaire (« En vedette », contrat 2026-12-20-partenaire-en-vedette). Ce sont
 * ses types de mise en avant qui sont en packs, pas forcément son abonnement à elle (un partenaire garde le sien).
 */
interface Promotable extends Subscribable
{
    /** Le compte qui détient ses packs ; `null` : ils sont à elle (`OwnsPack`), un partenaire. */
    public function packHolderId(): ?int;

    /**
     * Peut-elle entrer dans un pack du type `$type` (son pack de publication par défaut) ? Déjà dedans, elle y reste quoi qu'il
     * en soit (décision 2026-12-22-statut-sans-effet-sur-les-packs).
     */
    public function canHoldPackPlace(?string $type = null): bool;

    /** L'identifiant de son pack du type `$type` (son pack de publication par défaut), ou `null`. */
    public function packIdFor(?string $type = null): ?int;

    /** Entre dans `$pack`, sur la colonne de son type. */
    public function joinPack(SubscriptionPack $pack): void;

    /** Quitte son pack du type `$type` (son pack de publication par défaut). */
    public function leavePack(?string $type = null): void;

    /** Sa page dans l'app, où se trouvent ses mises en avant (`/pages/offer.12`, `/pages/partner.4`). */
    public function promotionPageLink(): string;
}
