<?php

namespace Modules\Subscription\Support;

use Illuminate\Database\Eloquent\Model;
use Modules\Subscription\Contracts\Packable;
use Modules\Subscription\Contracts\Subscribable;

/**
 * Ce qui se prolonge par un abonnement, déclaré par chaque module (décision 2026-12-04-formules-abonnement) : son type
 * (`offer`, `partner`, celui des formules), son modèle, et la route qui prend un abonnement (`api.v1.offers.extend`)
 * avec le nom de son paramètre. Le module Subscription ne connaît ni les offres ni les partenaires.
 */
final class SubscribableTypes
{
    /** @var array<string, array{model: class-string<Model&Subscribable>, route: string, parameter: string}> */
    private array $types = [];

    /**
     * @param  class-string<Model&Subscribable>  $model
     */
    public function register(string $type, string $model, string $route, string $parameter): void
    {
        $this->types[$type] = ['model' => $model, 'route' => $route, 'parameter' => $parameter];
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

    /** Le type `$type` est-il en packs (contrat 2026-12-14-abonnements-packs) : son modèle est `Packable` (une offre) ? */
    public function isPacked(mixed $type): bool
    {
        $model = is_string($type) ? ($this->types[$type]['model'] ?? null) : null;

        return $model !== null && is_subclass_of($model, Packable::class);
    }

    /** @return list<string> */
    public function keys(): array
    {
        return array_keys($this->types);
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

    /** @return array{route: string, parameter: string}|null */
    public function route(string $type): ?array
    {
        $entry = $this->types[$type] ?? null;

        return $entry === null ? null : ['route' => $entry['route'], 'parameter' => $entry['parameter']];
    }
}
