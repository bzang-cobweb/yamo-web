<?php

namespace Modules\Subscription\Support;

use Illuminate\Database\Eloquent\Model;
use Modules\Subscription\Contracts\Packable;
use Modules\Subscription\Contracts\Promotable;
use Modules\Subscription\Contracts\Subscribable;

/**
 * Ce qui se prolonge par un abonnement, déclaré par chaque module (décision 2026-12-04-formules-abonnement) : son type
 * (`offer`, `partner`, celui des formules), son modèle, et la route qui prend un abonnement (`api.v1.offers.extend`)
 * avec le nom de son paramètre. Le module Subscription ne connaît ni les offres ni les partenaires.
 */
final class SubscribableTypes
{
    /** @var array<string, array{model: class-string<Model&Subscribable>, route: string, parameter: string, plans: bool, column: string, parameters: array<string, string>}> */
    private array $types = [];

    /** La colonne de son pack sur une cible, par défaut : le pack qui porte sa période d'affichage. */
    public const DEFAULT_COLUMN = 'subscription_pack_id';

    /**
     * `$plans` : le type a ses formules au back-office (`offer`, `partner`) ; un pack (`pack`) s'abonne aux formules de
     * ses offres (contrat 2026-12-14-acheter-un-pack). `$column` : la colonne de la cible qui dit dans quel pack de ce type
     * elle est (`featured_pack_id` d'une offre pour `offer_featured`, contrat 2026-12-18-mise-en-avant-par-packs) ;
     * `$parameters` : les paramètres fixes de sa route, en plus de la cible.
     *
     * @param  class-string<Model&Subscribable>  $model
     * @param  array<string, string>  $parameters
     */
    public function register(string $type, string $model, string $route, string $parameter, bool $plans = true, string $column = self::DEFAULT_COLUMN, array $parameters = []): void
    {
        $this->types[$type] = ['model' => $model, 'route' => $route, 'parameter' => $parameter, 'plans' => $plans, 'column' => $column, 'parameters' => $parameters];
    }

    /** La colonne d'une cible qui dit dans quel pack du type `$type` elle est (`subscription_pack_id` par défaut). */
    public function column(?string $type): string
    {
        return $this->types[$type ?? '']['column'] ?? self::DEFAULT_COLUMN;
    }

    /**
     * Les types en packs d'un modèle (une offre : `offer`, `offer_featured`, `offer_boosted`), le sien d'abord.
     *
     * @return list<string>
     */
    public function packedTypesOf(Model $model): array
    {
        return array_values(array_filter(
            array_keys($this->types),
            fn (string $type): bool => $model instanceof $this->types[$type]['model'] && $this->isPacked($type),
        ));
    }

    /** Un type de mise en avant : en packs, sur une autre colonne que la période d'affichage. */
    public function isPromotion(?string $type): bool
    {
        return $this->isPacked($type) && $this->column($type) !== self::DEFAULT_COLUMN;
    }

    /**
     * Le modèle de chaque type déclaré.
     *
     * @return array<string, class-string<Model&Subscribable>>
     */
    public function models(): array
    {
        return array_map(fn (array $entry): string => $entry['model'], $this->types);
    }

    /**
     * Le type `$type` est-il en packs (contrat 2026-12-14-abonnements-packs) : son modèle est `Packable` (une offre), ou
     * c'est une mise en avant, sur sa propre colonne, d'un modèle `Promotable` (« En vedette » d'un partenaire, dont
     * l'abonnement à lui n'est pas en packs : contrat 2026-12-20-partenaire-en-vedette) ? Décidé par type, pas par modèle.
     */
    public function isPacked(mixed $type): bool
    {
        $model = is_string($type) ? ($this->types[$type]['model'] ?? null) : null;
        if ($model === null) {
            return false;
        }
        if (is_subclass_of($model, Packable::class)) {
            return true;
        }

        return $this->column($type) !== self::DEFAULT_COLUMN && is_subclass_of($model, Promotable::class);
    }

    /**
     * Les types qui ont leurs formules (ceux du back-office) ; pas `pack`.
     *
     * @return list<string>
     */
    public function keys(): array
    {
        return array_keys(array_filter($this->types, fn (array $entry): bool => $entry['plans']));
    }

    /** Le type d'un modèle (« offer »), ou `null` s'il n'est pas déclaré. */
    public function typeOf(Model $model): ?string
    {
        foreach ($this->types as $type => $entry) {
            if ($model instanceof $entry['model']) {
                return $type;
            }
        }

        return null;
    }

    /** L'enregistrement `$id` du type `$type`, ou `null`. */
    public function find(string $type, int|string $id): (Model&Subscribable)|null
    {
        $model = $this->types[$type]['model'] ?? null;
        if ($model === null) {
            return null;
        }
        $found = $model::query()->find($id);

        return $found instanceof Subscribable ? $found : null;
    }

    /** @return array{route: string, parameter: string, parameters: array<string, string>}|null */
    public function route(string $type): ?array
    {
        $entry = $this->types[$type] ?? null;

        return $entry === null ? null : ['route' => $entry['route'], 'parameter' => $entry['parameter'], 'parameters' => $entry['parameters']];
    }
}
