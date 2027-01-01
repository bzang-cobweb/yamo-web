<?php

namespace Modules\Offer\Rules;

use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * La réduction au mois, jamais plus petite que celle à la semaine : sinon 28 jours coûtent plus cher que 27 (décision
 * 2027-01-02-saisie-d-une-annonce). Vide ou 0 : celle de la semaine vaut aussi au mois.
 */
class NotBelowWeeklyDiscount implements DataAwareRule, ValidationRule
{
    /** @var array<string, mixed> */
    private array $data = [];

    /** @param  array<string, mixed>  $data */
    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Le champ voisin : `weekly_discount` dans l'app, `data.details.weekly_discount` au back-office.
        $weekly = data_get($this->data, substr($attribute, 0, -strlen('monthly_discount')).'weekly_discount');
        if (! is_numeric($value) || ! is_numeric($weekly) || (int) $value <= 0) {
            return;
        }
        if ((int) $value < (int) $weekly) {
            $fail((string) __('offer::rental.monthly_discount_too_low', ['percent' => (int) $weekly]));
        }
    }
}
