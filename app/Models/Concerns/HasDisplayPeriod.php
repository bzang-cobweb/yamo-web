<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * La période d'affichage (`starts_at`, `expires_at`) d'une offre ou d'un partenaire, toujours appliquée, sans
 * condition de paiement (décisions 2026-12-03-periode-affichage-toujours et 2026-12-03-periode-a-la-publication) :
 * affiché seulement de son début à sa fin comprise, en jours (décision 2026-11-24-periode-payee-en-jours). Une date
 * vide rend la période invalide : pas affiché. Plus de période posée à la publication (décision
 * 2026-12-05-sans-abonnement-gratuit) : seule la validation d'un abonnement pose ou prolonge ces dates. Une offre hors
 * pack n'est jamais affichée, quelles que soient ses dates (`displayHolderColumn()`, décision
 * 2026-12-15-offre-affichee-seulement-dans-un-pack).
 *
 * En scopes pour les requêtes et en méthodes pour un modèle chargé. Pour sa pastille, sa fin d'affichage (« … jusqu'au
 * 23 févr. 2027 ») et, les `extendDays()` derniers jours, un compte à rebours (« … expire dans 5 jours »,
 * « … demain », « … aujourd'hui ») ; le modèle donne ses textes (`displayUntilKeys()`). Le modèle garde les deux
 * colonnes dans ses attributs remplissables ; le trait les lit en dates.
 *
 * @property Carbon|null $starts_at
 * @property Carbon|null $expires_at
 */
trait HasDisplayPeriod
{
    /**
     * Combien de jours avant sa fin « Prolonger » apparaît et sa pastille compte à rebours (décisions
     * 2026-12-03-statut-compte-a-rebours et 2026-12-04-delai-prolonger-par-type) : le réglage de la page Application,
     * par type.
     */
    abstract public static function extendDays(): int;

    /**
     * Les clés de traduction de sa pastille : `until` (`:date`), `in` (`:count` jours), `tomorrow`, `today`.
     *
     * @return array{until: string, in: string, tomorrow: string, today: string}
     */
    abstract protected function displayUntilKeys(): array;

    /** Est-il publié (une offre publiée, un partenaire validé) ? Sinon, ni « Prolonger » ni affichage. */
    abstract public function isPublishedForDisplay(): bool;

    /**
     * La colonne qui doit être remplie pour que sa période compte : une offre n'est affichée que dans un pack (« pourquoi on
     * a encore des offres qui sont affichées alors qu'elles ne sont dans aucun pack ? ») ; `null` : aucune (un partenaire).
     */
    public static function displayHolderColumn(): ?string
    {
        return null;
    }

    /** Les deux bornes, des dates sans heure. */
    public function initializeHasDisplayPeriod(): void
    {
        $this->mergeCasts(['starts_at' => 'date', 'expires_at' => 'date']);
    }

    /**
     * Ceux dans leur période d'affichage : commencée et pas terminée ; une date vide, jamais.
     *
     * @param  Builder<static>  $query
     */
    public function scopeInDisplayPeriod(Builder $query): void
    {
        $query->displayStarted()->whereDate($query->qualifyColumn('expires_at'), '>=', today());
    }

    /**
     * Ceux dont la période a commencé ; sans début, jamais.
     *
     * @param  Builder<static>  $query
     */
    public function scopeDisplayStarted(Builder $query): void
    {
        $query->whereDate($query->qualifyColumn('starts_at'), '<=', today());
        if (($holder = static::displayHolderColumn()) !== null) {
            $query->whereNotNull($query->qualifyColumn($holder));
        }
    }

    /** La règle de `scopeInDisplayPeriod()`, pour un modèle chargé. */
    public function isInDisplayPeriod(): bool
    {
        return $this->isDisplayStarted() && $this->isDisplayRunning();
    }

    /** La période a-t-elle commencé ? La règle de `scopeDisplayStarted()`, pour un modèle chargé ; sans début, non. */
    public function isDisplayStarted(): bool
    {
        $start = $this->getAttribute('starts_at');

        return $start !== null && $start->lte(today()) && $this->hasDisplayHolder();
    }

    /** A-t-il ses deux dates ? Sans l'une d'elles, la période est invalide. */
    public function hasDisplayPeriod(): bool
    {
        return $this->getAttribute('starts_at') !== null && $this->getAttribute('expires_at') !== null && $this->hasDisplayHolder();
    }

    /** Sa colonne obligatoire (`displayHolderColumn()`) est-elle remplie ? Sans colonne obligatoire, oui. */
    public function hasDisplayHolder(): bool
    {
        $holder = static::displayHolderColumn();

        return $holder === null || $this->getAttribute($holder) !== null;
    }

    /**
     * Le texte de sa pastille dans sa période d'affichage : « En ligne jusqu'au 23 févr. 2027 », ou les
     * `extendDays()` derniers jours « … expire dans 5 jours », « … demain », « … aujourd'hui ». Hors de sa
     * période : `null`.
     */
    public function displayUntilLabel(?string $locale = null): ?string
    {
        if (! $this->isInDisplayPeriod()) {
            return null;
        }
        $end = $this->getAttribute('expires_at');
        $locale ??= app()->getLocale();
        $keys = $this->displayUntilKeys();
        $days = (int) today()->diffInDays($end->copy()->startOfDay());

        return (string) match (true) {
            $days === 0 => __($keys['today'], [], $locale),
            $days === 1 => __($keys['tomorrow'], [], $locale),
            $days <= static::extendDays() => __($keys['in'], ['count' => $days], $locale),
            default => __($keys['until'], ['date' => $end->copy()->locale($locale)->isoFormat('ll')], $locale),
        };
    }

    /**
     * Peut-il être prolongé (décision 2026-12-03-prolonger-offre) ? Publié, et sa période est invalide, finie, ou dans ses
     * `extendDays()` derniers jours ; pas une période à venir ni loin de sa fin. Sans aucun abonnement encore, le premier
     * se choisit à tout moment (décision 2026-12-05-premier-abonnement-a-tout-moment).
     */
    public function canExtendDisplay(): bool
    {
        if (! $this->isPublishedForDisplay()) {
            return false;
        }
        if ($this->hasNoSubscriptionYet()) {
            return true;
        }
        if (! $this->hasDisplayPeriod() || ! $this->isDisplayRunning()) {
            return true;
        }
        if (! $this->isDisplayStarted()) {
            return false;
        }

        return (int) today()->diffInDays($this->getAttribute('expires_at')->copy()->startOfDay()) <= static::extendDays();
    }

    /**
     * Aucun abonnement encore, quel que soit son statut : le prochain sera le premier. Dans un pack, il en a un : celui du
     * pack (contrat 2026-12-14-abonnements-packs).
     */
    public function hasNoSubscriptionYet(): bool
    {
        if ($this->getAttribute('subscription_pack_id') !== null) {
            return false;
        }

        return method_exists($this, 'subscriptions') && $this->subscriptions()->doesntExist();
    }

    /**
     * Sa nouvelle date de fin, une fois prolongé de `$months` mois (la durée d'un abonnement validé, décisions
     * 2026-12-04-formules-abonnement et 2026-12-05-sans-abonnement-gratuit) : après sa fin si elle court encore, sinon à
     * partir d'aujourd'hui.
     */
    public function extendedDisplayEnd(int $months): Carbon
    {
        $months = max(1, $months);

        return $this->hasDisplayPeriod() && $this->isDisplayRunning()
            ? $this->getAttribute('expires_at')->copy()->addMonthsNoOverflow($months)
            : today()->addMonthsNoOverflow($months)->subDay();
    }

    /**
     * Le prolonge (décisions 2026-12-03-prolonger-offre et 2026-12-04-formules-abonnement) : une période qui court
     * s'allonge, son début gardé ; finie ou invalide, une nouvelle commence aujourd'hui. Valider un abonnement l'appelle
     * avec la durée de sa formule.
     */
    public function extendDisplay(int $months): void
    {
        $end = $this->extendedDisplayEnd($months);
        if (! ($this->hasDisplayPeriod() && $this->isDisplayRunning())) {
            $this->setAttribute('starts_at', today());
        }
        $this->setAttribute('expires_at', $end);
        $this->save();
    }

    /**
     * Sa fin d'affichage, toujours avec sa date, sans compte à rebours : « En ligne jusqu'au 4 déc. 2026 », « Publiée
     * jusqu'au 4 déc. 2026 » (la note de « Prolonger », décision 2026-12-04-prolonger-note-par-type) ; hors de sa
     * période : `null`.
     */
    public function displayUntilDateLabel(?string $locale = null): ?string
    {
        if (! $this->isInDisplayPeriod()) {
            return null;
        }
        $locale ??= app()->getLocale();

        return (string) __($this->displayUntilKeys()['until'], ['date' => $this->getAttribute('expires_at')->copy()->locale($locale)->isoFormat('ll')], $locale);
    }

    /** Sa date de fin est-elle aujourd'hui ou plus tard ? Sans fin, non. */
    public function isDisplayRunning(): bool
    {
        $end = $this->getAttribute('expires_at');

        return $end !== null && $end->gte(today());
    }
}
