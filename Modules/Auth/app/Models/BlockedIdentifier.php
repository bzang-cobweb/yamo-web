<?php

namespace Modules\Auth\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Un identifiant (e-mail, numéro) qui ne peut plus servir à créer un compte (contrat
 * 2026-12-21-mesures-d-un-signalement) : celui d'un compte fermé par l'équipe, ou suspendu quand il a été vidé, gardé en empreinte. Ceux
 * d'un compte suspendu le sont tant qu'il l'est, sans empreinte : il les porte encore.
 *
 * @property int $id
 * @property string $hash
 * @property int|null $user_id
 */
class BlockedIdentifier extends Model
{
    protected $fillable = ['hash', 'user_id'];

    /** L'empreinte d'un identifiant : HMAC-SHA256, l'e-mail en minuscules, le numéro tel quel (E.164). */
    public static function hashOf(string $value): string
    {
        return hash_hmac('sha256', mb_strtolower(trim($value)), (string) config('app.key'));
    }

    /** Bloque l'e-mail et le numéro d'un compte fermé. */
    public static function block(User $user): void
    {
        foreach (array_filter([$user->email, $user->phone]) as $value) {
            self::query()->firstOrCreate(['hash' => self::hashOf((string) $value)], ['user_id' => $user->getKey()]);
        }
    }

    /** Un compte restauré retrouve ses identifiants. */
    public static function release(User $user): void
    {
        self::query()->where('user_id', $user->getKey())->delete();
    }

    /**
     * L'identifiant ne peut pas servir à un autre compte : celui d'un compte fermé, ou d'un compte suspendu (autre que
     * `$ignoreUserId`).
     */
    public static function isBlocked(string $column, ?string $value, ?int $ignoreUserId = null): bool
    {
        if ($value === null || trim($value) === '') {
            return false;
        }
        if (self::query()->where('hash', self::hashOf($value))->when($ignoreUserId !== null, fn ($query) => $query->where(fn ($other) => $other->whereNull('user_id')->orWhere('user_id', '!=', $ignoreUserId)))->exists()) {
            return true;
        }

        return User::withTrashed()->whereNotNull('suspended_at')->where($column, $value)
            ->when($ignoreUserId !== null, fn ($query) => $query->whereKeyNot($ignoreUserId))
            ->exists();
    }
}
