<?php

namespace Modules\Partner\Models;

use App\Models\Setting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Modules\Auth\Models\User;
use Modules\Auth\Support\Masks;
use Modules\Partner\Enums\PartnerInvitationStatusEnum;
use Modules\Partner\Notifications\PartnerInvitationReceived;

/**
 * Une invitation à rejoindre un partenaire (décision 2026-12-05-invitations-partenaire) : le contact saisi par un
 * administrateur (`channel` : `email` ou `phone`, `contact` normalisé), le compte rattaché (`user_id`) quand ce contact
 * est vérifié sur un compte, le statut, l'expiration (14 jours par défaut, réglable dans le back-office).
 *
 * @property int $id
 * @property int $partner_id
 * @property int|null $invited_by
 * @property string $channel
 * @property string $contact
 * @property int|null $user_id
 * @property PartnerInvitationStatusEnum $status
 * @property Carbon $expires_at
 * @property Carbon|null $responded_at
 * @property-read Partner $partner
 * @property-read User|null $user
 */
class PartnerInvitation extends Model
{
    /** Combien de jours une invitation reste valable : le réglage du back-office, 14 sans réglage (décision 2026-12-06-invitation-partenaire-duree-reglage). */
    public static function days(): int
    {
        return Setting::partnerInvitationDays();
    }

    public const EMAIL = 'email';

    public const PHONE = 'phone';

    protected $fillable = ['partner_id', 'invited_by', 'channel', 'contact', 'user_id', 'status', 'expires_at', 'responded_at'];

    protected function casts(): array
    {
        return [
            'status' => PartnerInvitationStatusEnum::class,
            'expires_at' => 'datetime',
            'responded_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Partner, $this> */
    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Les invitations qui attendent encore une réponse : en attente et pas expirées.
     *
     * @param  Builder<PartnerInvitation>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->where('status', PartnerInvitationStatusEnum::PENDING->value)->where('expires_at', '>', now());
    }

    /**
     * « 1 invitation en attente », les invitations ouvertes reçues par `$user` ; `null` sans invitation (décision
     * 2026-12-05-invitations-en-attente-mes-partenaires).
     */
    public static function pendingLabel(User $user): ?string
    {
        $count = self::pendingCount($user);

        return $count === 0 ? null : (string) trans_choice('partner::partner.invitation.pending_count', $count, ['count' => $count]);
    }

    /** Le nombre d'invitations ouvertes reçues par `$user`. */
    public static function pendingCount(User $user): int
    {
        return self::query()->open()->where('user_id', $user->getKey())->count();
    }

    /** La page de cette invitation chez `$user` (`/notifications/{id}`), où il répond ; `null` sans notification. */
    public function notificationLink(User $user): ?string
    {
        $notification = $user->notifications()->where('type', PartnerInvitationReceived::class)->where('data->invitation_id', $this->getKey())->latest()->value('id');

        return $notification === null ? null : '/notifications/'.$notification;
    }

    /** En attente d'une réponse, et pas expirée. */
    public function isOpen(): bool
    {
        return $this->status === PartnerInvitationStatusEnum::PENDING && $this->expires_at->isFuture();
    }

    /** Le contact, masqué : « j•••@domaine », « +237 ••• 67 » ; jamais un nom. */
    public function maskedContact(): string
    {
        return $this->channel === self::EMAIL ? Masks::email($this->contact) : Masks::phone($this->contact);
    }

    /**
     * Sa pastille : « En attente », « Acceptée », « Refusée », « Annulée » ou « Expirée ».
     *
     * @return array{label: string, tone: string}
     */
    public function statusTag(): array
    {
        $key = $this->status === PartnerInvitationStatusEnum::PENDING && ! $this->isOpen() ? 'expired' : $this->status->value;

        return [
            'label' => (string) __('partner::partner.invitation.statuses.'.$key),
            'tone' => match ($key) {
                'pending' => 'warning',
                'accepted' => 'success',
                'declined' => 'danger',
                default => 'neutral',
            },
        ];
    }
}
