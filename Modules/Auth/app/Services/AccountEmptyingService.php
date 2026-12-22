<?php

namespace Modules\Auth\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Modules\Auth\Contracts\EmptiesAccount;
use Modules\Auth\Contracts\MemberModeration;
use Modules\Auth\Models\BlockedIdentifier;
use Modules\Auth\Models\User;
use Throwable;

/**
 * Vider un compte supprimé (contrat 2026-12-22-compte-vide-au-lieu-d-efface) : ses données personnelles partent pour de bon,
 * sa ligne reste avec son nom d'utilisateur, et tout ce qui concerne les autres membres ou la comptabilité aussi. Le même code
 * pour la tâche de chaque nuit et le bouton du back-office.
 */
final class AccountEmptyingService
{
    /** Les fichiers d'un compte vidé sont repassés pendant ces jours, si une nuit a été interrompue entre la base et le disque. */
    private const FILES_RETRY_DAYS = 7;

    /** Le dernier jour de son dernier séjour pas terminé, client ou annonceur : d'ici là, le compte n'est pas vidé. */
    public static function heldUntil(User $user): ?CarbonInterface
    {
        return app()->bound(MemberModeration::class) ? app(MemberModeration::class)->lastStayDay($user) : null;
    }

    /** Les comptes supprimés depuis plus que le délai, sans séjour en cours. Renvoie combien ont été vidés. */
    public function emptyExpired(): int
    {
        User::onlyTrashed()->where('emptied_at', '>=', now()->subDays(self::FILES_RETRY_DAYS))
            ->eachById(fn (User $user) => $this->guarded(fn () => $this->deleteFiles($user)));

        $limit = now()->subDays((int) config('auth.account_deletion.grace_days'));
        $emptied = 0;
        User::onlyTrashed()->whereNull('emptied_at')->where('deleted_at', '<=', $limit)
            ->eachById(function (User $user) use (&$emptied): void {
                $emptied += (int) $this->guarded(fn (): bool => $this->empty($user));
            });

        return $emptied;
    }

    /** Vide `$user` ; faux, sans rien toucher, s'il n'est pas supprimé, déjà vidé, ou si un séjour est en cours. */
    public function empty(User $user): bool
    {
        $emptied = DB::transaction(function () use ($user): bool {
            // Relu verrouillé : récupéré ou vidé entre-temps, il n'est plus à vider.
            $locked = User::onlyTrashed()->whereNull('emptied_at')->lockForUpdate()->find($user->getKey());
            if ($locked === null || self::heldUntil($locked) !== null) {
                return false;
            }
            // Encore suspendu : sans cette empreinte, supprimer son compte lèverait la suspension.
            if ($locked->isSuspended()) {
                BlockedIdentifier::block($locked);
            }
            foreach (app()->tagged(EmptiesAccount::TAG) as $emptier) {
                $emptier->emptyAccount($locked);
            }
            $locked->forceFill(['emptied_at' => now()])->saveQuietly();

            return true;
        });
        if ($emptied) {
            $this->deleteFiles($user);
        }

        return $emptied;
    }

    private function deleteFiles(User $user): void
    {
        foreach (app()->tagged(EmptiesAccount::TAG) as $emptier) {
            $emptier->deleteFiles($user);
        }
    }

    /** Un compte en erreur est signalé et repris la nuit suivante, sans arrêter les autres. */
    private function guarded(callable $work): mixed
    {
        try {
            return $work();
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }
    }
}
