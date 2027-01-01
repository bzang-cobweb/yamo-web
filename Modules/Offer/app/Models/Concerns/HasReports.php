<?php

namespace Modules\Offer\Models\Concerns;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Auth\Models\MemberReport;

/** Un texte public qui se signale à l'équipe : un avis, ou la réponse à un avis (contrat 2027-01-01-signaler-un-avis). */
trait HasReports
{
    /** Sa sorte dans un signalement : `MemberReport::OFFER_REVIEW`, `GUEST_REVIEW` ou `REVIEW_REPLY`. */
    abstract public static function reportType(): string;

    /** @return HasMany<MemberReport, $this> */
    public function reports(): HasMany
    {
        return $this->hasMany(MemberReport::class, 'review_id')->where('review_type', static::reportType());
    }
}
