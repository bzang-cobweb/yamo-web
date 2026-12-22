<?php

namespace Modules\Partner\Models;

use App\Models\Setting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Modules\Auth\Models\User;
use Modules\Auth\Support\PhoneNumbers;
use Modules\Partner\Enums\PartnerInvitationStatusEnum;

/**
 * Une invitation à rejoindre un partenaire (décision 2026-12-05-invitations-partenaire) : le contact saisi par un
 * administrateur (`channel` : `email` ou `phone`, `contact` normalisé), le compte rattaché (`user_id`) quand ce contact
 * est vérifié sur un compte, le statut, l'expiration (14 jours par défaut, réglable dans le back-office). Elle ne vit
 * que tant qu'elle attend une réponse : acceptée, refusée ou annulée, elle est supprimée ; expirée, elle est purgée chaque
 * jour par `partner:purge-invitations` (décisions 2026-12-13-invitations-supprimees et 2026-12-14-purge-invitations).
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
 * @property-read User|null $inviter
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

    /** L'administrateur qui a invité ; `null` si son compte a été supprimé. @return BelongsTo<User, $this> */
    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by')->withTrashed();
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
     * « 1 invitation reçue », les invitations ouvertes reçues par `$user` ; `null` sans invitation (décisions
     * 2026-12-05-invitations-en-attente-mes-partenaires, 2026-12-13-invitations-recues).
     */
    public static function pendingLabel(User $user): ?string
    {
        $count = self::pendingCount($user);

        return $count === 0 ? null : (string) trans_choice('partner::partner.invitation.received_count', $count, ['count' => $count]);
    }

    /** Le nombre d'invitations ouvertes reçues par `$user`. */
    public static function pendingCount(User $user): int
    {
        return self::query()->open()->where('user_id', $user->getKey())->count();
    }

    /** En attente d'une réponse, et pas expirée. */
    public function isOpen(): bool
    {
        return $this->status === PartnerInvitationStatusEnum::PENDING && $this->expires_at->isFuture();
    }

    /**
     * Le contact, en entier : l'e-mail, ou le téléphone au format international ; jamais un nom (décision
     * 2026-12-13-invitations-contact-entier, comme les coordonnées des membres).
     */
    public function displayContact(): string
    {
        return $this->channel === self::EMAIL ? $this->contact : PhoneNumbers::international($this->contact);
    }
}
