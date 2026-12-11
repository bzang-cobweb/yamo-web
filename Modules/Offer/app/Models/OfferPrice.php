<?php

namespace Modules\Offer\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Le prix d'une offre sur une période, premier et dernier jour compris (décision 2026-12-11-prix-par-periode).
 *
 * @property int $offer_id
 * @property Carbon $starts_on
 * @property Carbon $ends_on
 * @property string $price
 */
#[Fillable(['offer_id', 'starts_on', 'ends_on', 'price'])]
class OfferPrice extends Model
{
    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'price' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Offer, $this> */
    public function offer(): BelongsTo
    {
        return $this->belongsTo(Offer::class);
    }

    /** « 20 déc. – 3 janv. 2027 » : ses deux jours, l'année une fois si c'est la même. */
    public static function periodLabel(self $price, string $locale): string
    {
        $from = $price->starts_on->copy()->locale($locale);
        $to = $price->ends_on->copy()->locale($locale);
        if ($from->isSameDay($to)) {
            return $from->isoFormat('D MMM YYYY');
        }

        return $from->isoFormat($from->year === $to->year ? 'D MMM' : 'D MMM YYYY').' – '.$to->isoFormat('D MMM YYYY');
    }

    /** Le jour `$day` est dans la période. */
    public function covers(Carbon $day): bool
    {
        return ! $day->lessThan($this->starts_on) && ! $day->greaterThan($this->ends_on);
    }
}
