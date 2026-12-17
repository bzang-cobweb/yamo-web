<?php

namespace Modules\Partner\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Partner\Database\Seeders\PartnerDemoSeeder;
use Modules\Partner\Models\Partner;
use Modules\Partner\Models\PartnerInvitation;
use Modules\Subscription\Models\SubscriptionPack;

use function Laravel\Prompts\confirm;

/**
 * Vide tous les partenaires et les recrée pour la démonstration (décision 2026-12-17-partenaires-de-demo) : les
 * partenaires (même en corbeille), leurs comptes, leurs invitations, leurs packs et leurs achats, leurs conversations
 * (validation et abonnement), leurs logos ; puis `PartnerDemoSeeder`, administrés par les comptes `--admin` et rattachés
 * aux comptes `--member` (numéro ou e-mail). Jamais en production.
 *
 *     ddev artisan partner:demo --admin=36 --admin=35 --member=37          # demande confirmation
 *     ddev artisan partner:demo --admin=36 --force                         # sans confirmation
 */
class DemoPartnersCommand extends Command
{
    protected $signature = 'partner:demo
        {--admin=* : Compte administrateur (numéro ou e-mail), le premier détient les packs}
        {--member=* : Compte rattaché sans être administrateur (numéro ou e-mail)}
        {--force : Sans demander de confirmation}';

    protected $description = 'Vide tous les partenaires, puis recrée les partenaires de démonstration';

    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->error('Refusé en production.');

            return self::FAILURE;
        }
        $admins = $this->accounts((array) $this->option('admin'));
        $members = $this->accounts((array) $this->option('member'));
        if ($admins === null || $members === null) {
            return self::FAILURE;
        }
        if ($admins === []) {
            $this->error('Au moins un --admin est requis.');

            return self::FAILURE;
        }

        $count = Partner::query()->withTrashed()->count();
        if (! $this->option('force') && ! confirm("Supprimer les {$count} partenaires, leurs packs, leurs achats et leurs conversations, puis recréer ceux de démonstration ?", default: false)) {
            $this->info('Rien n\'a été modifié.');

            return self::SUCCESS;
        }

        $this->wipe();
        $seeder = new PartnerDemoSeeder;
        $seeder->admins = $admins;
        $seeder->members = $members;
        $seeder->run();

        $this->info(sprintf('Supprimés : %d partenaires. Recréés : %d.', $count, Partner::query()->count()));

        return self::SUCCESS;
    }

    /** Tout ce qui est aux partenaires. */
    private function wipe(): void
    {
        DB::transaction(function (): void {
            $packs = SubscriptionPack::query()->where('type', 'partner')->pluck('id');
            // Leurs conversations : validation (le partenaire), abonnement (son pack) ; participants et messages suivent.
            Conversation::query()->where('subject_type', Conversation::typeOf(Partner::class))->delete();
            Conversation::query()->where('subject_type', Conversation::typeOf(SubscriptionPack::class))->whereIn('subject_id', $packs)->delete();
            PartnerInvitation::query()->delete();
            // Un à un : leurs logos partent avec eux ; leurs comptes (`partner_users`) suivent.
            Partner::query()->withTrashed()->each(fn (Partner $partner) => $partner->forceDelete());
            // Leurs achats suivent leur pack.
            SubscriptionPack::query()->whereIn('id', $packs)->delete();
        });
    }

    /**
     * Les comptes nommés (numéro ou e-mail) ; un introuvable, `null` et l'erreur dite.
     *
     * @param  list<string>  $keys
     * @return list<User>|null
     */
    private function accounts(array $keys): ?array
    {
        $accounts = [];
        foreach ($keys as $key) {
            $user = ctype_digit($key) ? User::query()->find((int) $key) : User::query()->where('email', $key)->first();
            if (! $user instanceof User) {
                $this->error("Compte introuvable : {$key}.");

                return null;
            }
            $accounts[] = $user;
        }

        return $accounts;
    }
}
