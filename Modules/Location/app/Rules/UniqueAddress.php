<?php

namespace Modules\Location\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Modules\Location\Models\Address;
use Modules\Location\Services\AddressService;

/**
 * Posée sur la rue : refuse une adresse qui existe déjà dans le pays et la région, ou sans région (même rue,
 * NPA et ville, sans casse ni espaces en trop), car une adresse n'existe qu'une
 * fois. `$ignore` est l'adresse modifiée, qui peut garder ses valeurs.
 */
class UniqueAddress implements ValidationRule
{
    public function __construct(
        private readonly int|string|null $regionId,
        private readonly ?string $zip,
        private readonly ?string $city,
        private readonly ?Address $ignore = null,
        private readonly int|string|null $countryId = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Ni région ni pays : la règle « obligatoire » répond.
        if (blank($this->regionId) && blank($this->countryId)) {
            return;
        }

        $existing = app(AddressService::class)->find([
            'country_id' => $this->countryId,
            'region_id' => $this->regionId,
            'street' => (string) $value,
            'zip' => (string) $this->zip,
            'city' => (string) $this->city,
        ]);

        if ($existing !== null && ! $existing->is($this->ignore)) {
            $fail(__('location::address.duplicate'));
        }
    }
}
