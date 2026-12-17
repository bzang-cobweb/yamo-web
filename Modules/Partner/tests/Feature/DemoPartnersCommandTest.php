<?php

namespace Modules\Partner\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Location\Models\Country;
use Modules\Partner\Enums\PartnerStatusEnum;
use Modules\Partner\Models\Partner;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Models\UserSubscription;
use Tests\TestCase;

/**
 * `partner:demo` : vide tous les partenaires, puis recrée ceux de démonstration (décision 2026-12-17-partenaires-de-demo).
 */
class DemoPartnersCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_empties_the_partners_and_seeds_one_per_display_case(): void
    {
        Notification::fake();
        $country = Country::factory()->create(['code' => 'CM', 'currency' => 'XAF']);
        $admin = User::factory()->create(['locale' => 'fr']);
        $member = User::factory()->create(['locale' => 'fr']);
        $old = Partner::factory()->for($country)->create();
        $old->users()->attach($admin, ['is_admin' => true]);
        $trashed = Partner::factory()->for($country)->create();
        $trashed->delete();

        $this->artisan('partner:demo', ['--admin' => [(string) $admin->getKey()], '--member' => [$member->email], '--force' => true])
            ->expectsOutput('Supprimés : 2 partenaires. Recréés : 8.')
            ->assertSuccessful();

        // Les anciens, même en corbeille, sont partis.
        $this->assertSame(0, Partner::query()->withTrashed()->whereKey([$old->getKey(), $trashed->getKey()])->count());
        $partners = Partner::query()->get()->keyBy(fn (Partner $partner): string => $partner->getTranslation('name', 'fr'));
        // Ses comptes : l'administrateur et le membre ; chacun son fil de validation.
        foreach ($partners as $partner) {
            $this->assertSame([[$admin->getKey(), true], [$member->getKey(), false]], $partner->users()->orderBy('users.id')->get()->map(fn (User $user): array => [$user->getKey(), (bool) $user->pivot->is_admin])->all());
            $this->assertNotNull($partner->conversation(Conversation::TOPIC_VALIDATION));
        }
        // Un par cas d'affichage.
        $this->assertSame(PartnerStatusEnum::PENDING, $partners['Peinture Akwa']->status);
        $this->assertSame(PartnerStatusEnum::REJECTED, $partners['Studio Bonapriso']->status);
        $this->assertTrue($partners['Meubles Akwa']->isInDisplayPeriod());
        // Accepté sans formule gratuite : ni pack ni abonnement, pas affiché.
        $this->assertTrue($partners['Plomberie Ndokoti']->hasNoSubscriptionYet());
        $this->assertNull($partners['Plomberie Ndokoti']->subscription_pack_id);
        $this->assertSame('Pas affiché', $partners['Plomberie Ndokoti']->displayTag()['label']);
        $this->assertTrue($partners['Imprimerie du Littoral']->expires_at->greaterThan(today()->addMonths(11)));
        $this->assertNotNull($partners['Traiteur de Bonanjo']->pendingSubscription());
        $this->assertTrue($partners['Traiteur de Bonanjo']->isInDisplayPeriod());
        $this->assertFalse($partners['Déménageurs du Wouri']->isInDisplayPeriod());
        $this->assertNull($partners['Déménageurs du Wouri']->pendingSubscription());
        $this->assertFalse($partners['Clim Express']->isInDisplayPeriod());
        $this->assertNotNull($partners['Clim Express']->pendingSubscription());
        // Ses pastilles (carte, page, page « Abonnement ») : expiré avec un paiement en attente, « Paiement en attente »
        // seul ; en cours, son affichage puis « Paiement en attente » ; expiré sans paiement, « Expiré le … » (décision
        // 2026-12-17-expire-masque-si-paiement-en-attente).
        $labels = fn (string $name): array => array_column($partners[$name]->stateTags(), 'label');
        $this->assertSame(['Paiement en attente'], $labels('Clim Express'));
        $this->assertSame(['Expire dans 3 jours', 'Paiement en attente'], $labels('Traiteur de Bonanjo'));
        $this->assertStringStartsWith('Expiré le ', $labels('Déménageurs du Wouri')[0]);
        $this->assertCount(1, $labels('Déménageurs du Wouri'));
        // Leurs packs : un chacun, sauf ceux qui n'ont jamais été acceptés, détenus par l'administrateur.
        $this->assertSame(5, SubscriptionPack::query()->where('type', 'partner')->where('user_id', $admin->getKey())->count());
        $this->assertSame(2, UserSubscription::query()->where('status', 'pending')->count());
    }

    public function test_it_needs_an_admin_account(): void
    {
        $this->artisan('partner:demo', ['--force' => true])->assertFailed();
        $this->artisan('partner:demo', ['--admin' => ['999999'], '--force' => true])->expectsOutput('Compte introuvable : 999999.')->assertFailed();
    }
}
