<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * La période d'affichage (`starts_at`, `expires_at`) d'une offre ou d'un partenaire, toujours appliquée, sans
 * condition de paiement (décisions 2026-12-03-periode-affichage-toujours et 2026-12-03-periode-a-la-publication) :
 * affiché seulement de son début à sa fin comprise, en jours (décision 2026-11-24-periode-payee-en-jours). Une date
 * vide rend la période invalide : pas affiché. À la publication, une période est posée s'il lui manque une date :
 * d'aujourd'hui (ou de son début, déjà posé) pour `displayDays()` jours, le réglage de la page Application. Une période
 * finie ne se renouvelle pas en republiant : payer, le jour venu, ne fera que poser ou prolonger ces dates.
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

    /** Est-il publié ? Alors sa période est posée à l'enregistrement s'il lui manque une date. */
    abstract public function isPublishedForDisplay(): bool;

    /** La durée, en jours, de la période posée à la publication (le réglage de la page Application). */
    abstract public static function displayDays(): int;

    /** À chaque enregistrement qui le publie : sa période, s'il lui manque une date. */
    public static function bootHasDisplayPeriod(): void
    {
        static::saving(function (self $model): void {
            $model->fillDisplayPeriodOnPublish();
        });
    }

    /** Les deux bornes, des dates sans heure. */
    public function initializeHasDisplayPeriod(): void
    {
        $this->mergeCasts(['starts_at' => 'date', 'expires_at' => 'date']);
    }

    /**
     * Publié à cet enregistrement (créé publié, ou son statut changé pour publié) : ses deux dates posées, elles sont
     * gardées, même finies ; sinon la période commence à son début s'il est posé, aujourd'hui sinon, et dure
     * `displayDays()` jours.
     */
    public function fillDisplayPeriodOnPublish(): void
    {
        if (! $this->isPublishedForDisplay()) {
            return;
        }
        if ($this->exists && ! $this->isDirty('status')) {
            return;
        }
        $start = $this->getAttribute('starts_at');
        $end = $this->getAttribute('expires_at');
        if ($start !== null && $end !== null) {
            return;
        }

        $start = $start !== null ? $start->copy() : today();
        $this->setAttribute('starts_at', $start);
        $this->setAttribute('expires_at', $end ?? $start->copy()->addDays(max(0, static::displayDays() - 1)));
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

        return $start !== null && $start->lte(today());
    }

    /** A-t-il ses deux dates ? Sans l'une d'elles, la période est invalide. */
    public function hasDisplayPeriod(): bool
    {
        return $this->getAttribute('starts_at') !== null && $this->getAttribute('expires_at') !== null;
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
     * `extendDays()` derniers jours ; pas une période à venir ni loin de sa fin.
     */
    public function canExtendDisplay(): bool
    {
        if (! $this->isPublishedForDisplay()) {
            return false;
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
     * Sa nouvelle date de fin, une fois prolongé de `$months` mois (la durée d'une formule d'abonnement, décision
     * 2026-12-04-formules-abonnement) ou, sans durée, de `displayDays()` jours : après sa fin si elle court encore, sinon
     * à partir d'aujourd'hui.
     */
    public function extendedDisplayEnd(?int $months = null): Carbon
    {
        $running = $this->hasDisplayPeriod() && $this->isDisplayRunning();
        if ($months !== null && $months > 0) {
            return $running
                ? $this->getAttribute('expires_at')->copy()->addMonthsNoOverflow($months)
                : today()->addMonthsNoOverflow($months)->subDay();
        }
        $days = max(1, static::displayDays());

        return $running ? $this->getAttribute('expires_at')->copy()->addDays($days) : today()->addDays($days - 1);
    }

    /**
     * Le prolonge (décisions 2026-12-03-prolonger-offre et 2026-12-04-formules-abonnement) : une période qui court
     * s'allonge, son début gardé ; finie ou invalide, une nouvelle commence aujourd'hui. Valider un abonnement l'appelle
     * avec la durée de sa formule.
     */
    public function extendDisplay(?int $months = null): void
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
