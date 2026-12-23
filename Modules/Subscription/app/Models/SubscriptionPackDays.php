<?php

namespace Modules\Subscription\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Modules\Auth\Models\User;

/**
 * Des jours ajoutés à un pack par l'équipe (contrat 2026-12-23-ajouter-des-jours-a-un-pack). Pas un achat : ni montant ni
 * référence. Le motif reste à l'équipe.
 *
 * @property int $subscription_pack_id
 * @property int $days
 * @property Carbon $previous_end
 * @property Carbon $new_end
 * @property string $reason
 * @property int|null $added_by
 */
#[Table('subscription_pack_days')]
#[Fillable(['subscription_pack_id', 'days', 'previous_end', 'new_end', 'reason', 'added_by'])]
class SubscriptionPackDays extends Model
{
    protected function casts(): array
    {
        return ['days' => 'integer', 'previous_end' => 'date', 'new_end' => 'date'];
    }

    /** @return BelongsTo<SubscriptionPack, $this> */
    public function pack(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPack::class, 'subscription_pack_id');
    }

    /** Qui les a ajoutés, son compte supprimé compris. @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'added_by')->withTrashed();
    }
}
