<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * La période d'affichage (`starts_at`, `expires_at`) d'une offre ou d'un partenaire, toujours appliquée, sans
 * condition de paiement (décision 2026-12-03-periode-affichage-toujours) : affiché seulement une fois commencé (sans
 * début : commencé) et jusqu'à sa fin comprise (sans fin : sans limite). La période se compte en jours, bornes comprises
 * (décision 2026-11-24-periode-payee-en-jours). En scopes pour les requêtes et en méthodes pour un modèle chargé. Pour
 * sa pastille, sa fin d'affichage (« … jusqu'au 23 févr. 2027 ») et, les `DISPLAY_EXPIRING_DAYS` derniers jours, un
 * compte à rebours (« … expire dans 5 jours », « … demain », « … aujourd'hui ») ; le modèle donne ses textes
 * (`displayUntilKeys()`). Le modèle garde les deux colonnes dans ses attributs remplissables ; le trait les lit
 * en dates.
 *
 * @property Carbon|null $starts_at
 * @property Carbon|null $expires_at
 */
trait HasDisplayPeriod
{
    /** Les derniers jours d'affichage, où la pastille compte à rebours (décision 2026-12-03-statut-compte-a-rebours). */
    public const DISPLAY_EXPIRING_DAYS = 7;

    /**
     * Les clés de traduction de sa pastille : `until` (`:date`), `in` (`:count` jours), `tomorrow`, `today`.
     *
     * @return array{until: string, in: string, tomorrow: string, today: string}
     */
    abstract protected function displayUntilKeys(): array;

    /** Les deux bornes, des dates sans heure. */
    public function initializeHasDisplayPeriod(): void
    {
        $this->mergeCasts(['starts_at' => 'date', 'expires_at' => 'date']);
    }

    /**
     * Ceux dans leur période d'affichage : commencée et pas terminée (sans date de fin : pas terminée).
     *
     * @param  Builder<static>  $query
     */
    public function scopeInDisplayPeriod(Builder $query): void
    {
        $end = $query->qualifyColumn('expires_at');
        $query->displayStarted()
            ->where(fn (Builder $running) => $running->whereNull($end)->orWhereDate($end, '>=', today()));
    }

    /**
     * Ceux dont la période a commencé (sans début : commencée).
     *
     * @param  Builder<static>  $query
     */
    public function scopeDisplayStarted(Builder $query): void
    {
        $query->where(fn (Builder $start) => $start->whereNull($query->qualifyColumn('starts_at'))->orWhereDate($query->qualifyColumn('starts_at'), '<=', today()));
    }

    /** La règle de `scopeInDisplayPeriod()`, pour un modèle chargé. */
    public function isInDisplayPeriod(): bool
    {
        if (! $this->isDisplayStarted()) {
            return false;
        }

        return $this->getAttribute('expires_at') === null || $this->isDisplayRunning();
    }

    /** La période a-t-elle commencé ? La règle de `scopeDisplayStarted()`, pour un modèle chargé. */
    public function isDisplayStarted(): bool
    {
        $start = $this->getAttribute('starts_at');

        return $start === null || $start->lte(today());
    }

    /**
     * Le texte de sa pastille dans sa période d'affichage avec une date de fin : « En ligne jusqu'au 23 févr. 2027 », ou
     * les `DISPLAY_EXPIRING_DAYS` derniers jours « … expire dans 5 jours », « … demain », « … aujourd'hui ». Hors de sa
     * période, ou sans date de fin : `null`.
     */
    public function displayUntilLabel(?string $locale = null): ?string
    {
        $end = $this->getAttribute('expires_at');
        if ($end === null || ! $this->isInDisplayPeriod()) {
            return null;
        }
        $locale ??= app()->getLocale();
        $keys = $this->displayUntilKeys();
        $days = (int) today()->diffInDays($end->copy()->startOfDay());

        return (string) match (true) {
            $days === 0 => __($keys['today'], [], $locale),
            $days === 1 => __($keys['tomorrow'], [], $locale),
            $days <= self::DISPLAY_EXPIRING_DAYS => __($keys['in'], ['count' => $days], $locale),
            default => __($keys['until'], ['date' => $end->copy()->locale($locale)->isoFormat('ll')], $locale),
        };
    }

    /** Sa date de fin est-elle aujourd'hui ou plus tard ? Sans fin, non. */
    public function isDisplayRunning(): bool
    {
        $end = $this->getAttribute('expires_at');

        return $end !== null && $end->gte(today());
    }
}
