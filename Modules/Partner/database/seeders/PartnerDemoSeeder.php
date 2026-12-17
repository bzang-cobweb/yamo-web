<?php

namespace Modules\Partner\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Modules\Auth\Models\User;
use Modules\Location\Models\Country;
use Modules\Partner\Enums\PartnerStatusEnum;
use Modules\Partner\Models\Partner;
use Modules\Partner\Services\PartnerNotifierService;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Services\SubscriptionService;

/**
 * Partenaires de démonstration, en développement seulement (décision 2026-12-17-partenaires-de-demo) : un par cas
 * d'affichage, au Cameroun, administrés par `$admins` (le premier détient leur pack), `$members` rattachés sans être
 * administrateurs :
 *
 * - « Peinture Akwa » : en validation ;
 * - « Studio Bonapriso » : refusé ;
 * - « Meubles Akwa » : accepté, son essai gratuit en cours ;
 * - « Plomberie Ndokoti » : accepté sans formule gratuite, aucun abonnement encore (pas affiché) ;
 * - « Imprimerie du Littoral » : un abonnement payant validé, affiché un an ;
 * - « Traiteur de Bonanjo » : affiché, expire dans 3 jours, sa prolongation en attente de paiement ;
 * - « Déménageurs du Wouri » : expiré ;
 * - « Clim Express » : expiré, un abonnement en attente de paiement.
 *
 * Chacun a son fil de validation, lu ; les abonnements passent par `SubscriptionService`, comme dans l'app. Les formules
 * partenaire du Cameroun manquantes sont créées (gratuite 6 mois, 1, 3 et 12 mois payants). Ne vide rien : la commande
 * `partner:demo` vide d'abord les partenaires.
 */
class PartnerDemoSeeder extends Seeder
{
    /** @var list<User> */
    public array $admins = [];

    /** @var list<User> */
    public array $members = [];

    public function run(): void
    {
        if (app()->isProduction() || $this->admins === []) {
            return;
        }
        $cameroon = Country::query()->where('code', 'CM')->firstOrFail();
        $plans = $this->plans($cameroon);
        $subscriptions = app(SubscriptionService::class);
        $holder = $this->admins[0];

        $this->partner($cameroon, 'Peinture Akwa', 'Vos murs comme neufs', 'Peinture intérieure et extérieure, ravalement de façades.', PartnerStatusEnum::PENDING);
        $this->partner($cameroon, 'Studio Bonapriso', 'Photos et vidéos', 'Shootings, mariages et vidéos d\'entreprise.', PartnerStatusEnum::REJECTED);
        // Accepté : l'essai gratuit d'office (décision 2026-12-13-abonnement-gratuit-d-office).
        $this->partner($cameroon, 'Meubles Akwa', 'Le mobilier sur mesure', 'Meubles en bois massif, livrés et montés.', PartnerStatusEnum::PUBLISHED);

        // Accepté là où aucune formule gratuite n'est proposée : son essai retiré, il n'a ni pack ni abonnement.
        $plumber = $this->partner($cameroon, 'Plomberie Ndokoti', 'Dépannage 7 j/7', 'Fuites, chauffe-eau et sanitaires.', PartnerStatusEnum::PUBLISHED);
        $this->withoutSubscription($plumber);

        $printer = $this->partner($cameroon, 'Imprimerie du Littoral', 'Imprimé demain', 'Cartes, flyers, bâches et enseignes.', PartnerStatusEnum::PUBLISHED);
        $this->period($printer, today()->subMonths(6)->subDay(), today()->subDay());
        $subscriptions->validate($subscriptions->request($printer, $plans['12'], $holder), null, notify: false);

        $caterer = $this->partner($cameroon, 'Traiteur de Bonanjo', 'Vos réceptions, notre cuisine', 'Buffets, cocktails et repas d\'entreprise.', PartnerStatusEnum::PUBLISHED);
        $this->period($caterer, today()->subMonths(6)->addDays(3), today()->addDays(3));
        $subscriptions->request($caterer, $plans['3'], $holder);

        $movers = $this->partner($cameroon, 'Déménageurs du Wouri', 'On s\'occupe de tout', 'Déménagements clés en main à Douala et Yaoundé.', PartnerStatusEnum::PUBLISHED);
        $this->period($movers, today()->subMonths(6)->subDays(10), today()->subDays(10));

        $clim = $this->partner($cameroon, 'Clim Express', 'Le frais en 24 h', 'Installation et entretien de climatiseurs.', PartnerStatusEnum::PUBLISHED);
        $this->period($clim, today()->subMonths(6)->subDays(20), today()->subDays(20));
        $subscriptions->request($clim, $plans['1'], $holder);
    }

    /** Un partenaire, d'abord en validation avec ses comptes et son fil, puis à `$status` (son fil le dit, comme au back-office). */
    private function partner(Country $country, string $name, string $slogan, string $description, PartnerStatusEnum $status): Partner
    {
        $partner = Partner::query()->create([
            'country_id' => $country->getKey(),
            'name' => ['fr' => $name, 'en' => $name],
            'slogan' => ['fr' => $slogan, 'en' => $slogan],
            'description' => ['fr' => $description, 'en' => $description],
            'website' => ['fr' => 'https://example.test', 'en' => 'https://example.test'],
            'status' => PartnerStatusEnum::PENDING,
        ]);
        foreach ($this->admins as $admin) {
            $partner->users()->attach($admin->getKey(), ['is_admin' => true]);
        }
        foreach ($this->members as $member) {
            $partner->users()->syncWithoutDetaching([$member->getKey() => ['is_admin' => false]]);
        }
        app(PartnerNotifierService::class)->startThread($partner, read: true);
        if ($status !== PartnerStatusEnum::PENDING) {
            $partner->update(['status' => $status]);
        }

        return $partner->refresh();
    }

    /** Sans pack ni abonnement, comme accepté sans formule gratuite proposée. */
    private function withoutSubscription(Partner $partner): void
    {
        $pack = $partner->subscriptionPack;
        $partner->newQuery()->whereKey($partner->getKey())->update(['subscription_pack_id' => null]);
        // Ses achats suivent son pack.
        $pack?->delete();
    }

    /** La période de son pack (son essai gratuit, posé à son acceptation), avancée dans le temps. */
    private function period(Partner $partner, Carbon $from, Carbon $to): void
    {
        $pack = $partner->subscriptionPack;
        if ($pack instanceof SubscriptionPack) {
            $pack->forceFill(['starts_at' => $from, 'expires_at' => $to])->save();
            $partner->unsetRelation('subscriptionPack');
        }
    }

    /**
     * Les formules partenaire du Cameroun, créées si elles manquent, par durée (« 1 », « 3 », « 12 ») ; la gratuite de
     * 6 mois aussi, pour l'essai d'office.
     *
     * @return array<string, Subscription>
     */
    private function plans(Country $country): array
    {
        $plan = fn (int $months, int $price): Subscription => Subscription::query()->firstOrCreate(
            ['type' => 'partner', 'country_id' => $country->getKey(), 'months' => $months, 'price' => $price],
            ['active' => true],
        );
        $plan(6, 0);

        return ['1' => $plan(1, 2000), '3' => $plan(3, 5000), '12' => $plan(12, 10000)];
    }
}
