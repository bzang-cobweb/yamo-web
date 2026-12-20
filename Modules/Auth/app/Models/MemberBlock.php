<?php

namespace Modules\Auth\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Un membre en bloque un autre (contrat 2026-12-20-bloquer-un-membre) : dans les deux sens, ni l'un ni l'autre ne voit
 * plus le profil ni les annonces de l'autre, ni ne peut lui faire une demande ou lui poser une question ; leurs
 * réservations existantes continuent. Le membre bloqué n'en sait rien.
 *
 * @property int $id
 * @property int $blocker_id qui bloque
 * @property int $blocked_id qui est bloqué
 * @property Carbon|null $created_at
 */
class MemberBlock extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['blocker_id', 'blocked_id'];

    /** La clé, dans le conteneur, des comptes en blocage lus pendant la requête (neuf à chaque requête, à chaque test). */
    private const CACHE = 'auth.member_blocks';

    protected static function booted(): void
    {
        // Un blocage posé ou levé : la mémoire de la requête est oubliée.
        static::saved(fn () => self::forget());
        static::deleted(fn () => self::forget());
    }

    /** @return BelongsTo<User, $this> */
    public function blocker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocker_id');
    }

    /** @return BelongsTo<User, $this> */
    public function blocked(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocked_id');
    }

    /**
     * Les comptes en blocage avec `$userId`, dans un sens ou dans l'autre : ceux qu'il a bloqués et ceux qui l'ont bloqué.
     *
     * @return list<int>
     */
    public static function idsBetween(int $userId): array
    {
        /** @var array<int, list<int>> $cache */
        $cache = app()->bound(self::CACHE) ? app(self::CACHE) : [];
        if (! isset($cache[$userId])) {
            $cache[$userId] = array_values(array_unique([
                ...self::query()->where('blocker_id', $userId)->pluck('blocked_id')->map(fn ($id): int => (int) $id)->all(),
                ...self::query()->where('blocked_id', $userId)->pluck('blocker_id')->map(fn ($id): int => (int) $id)->all(),
            ]));
            app()->instance(self::CACHE, $cache);
        }

        return $cache[$userId];
    }

    /** `$a` et `$b` sont-ils en blocage, dans un sens ou dans l'autre ? */
    public static function between(int $a, int $b): bool
    {
        return $a !== $b && in_array($b, self::idsBetween($a), true);
    }

    /** Le compte qui lit (l'app, sinon le back-office) ; aucun : un invité, une tâche de fond. */
    public static function viewer(): ?User
    {
        $user = auth('sanctum')->user() ?? auth()->user();

        return $user instanceof User ? $user : null;
    }

    /**
     * Les comptes en blocage avec le lecteur ; aucun lecteur, aucun.
     *
     * @return list<int>
     */
    public static function idsBetweenViewer(): array
    {
        $viewer = self::viewer();

        return $viewer === null ? [] : self::idsBetween((int) $viewer->getKey());
    }

    /** `$blocker` a-t-il bloqué `$blocked` ? */
    public static function has(int $blocker, int $blocked): bool
    {
        return self::query()->where('blocker_id', $blocker)->where('blocked_id', $blocked)->exists();
    }

    /** Oublier ce que la requête a lu. */
    public static function forget(): void
    {
        app()->forgetInstance(self::CACHE);
    }
}
