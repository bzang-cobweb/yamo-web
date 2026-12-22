<?php

namespace Modules\Subscription\Tests\Feature;

use App\Models\Setting;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Modules\Auth\Enums\PermissionEnum;
use Modules\Auth\Filament\Resources\UserResource;
use Modules\Auth\Models\User;
use Modules\Auth\Tests\Feature\Filament\AuthFilamentTestCase;
use Modules\Conversation\Models\Conversation;
use Modules\Offer\Filament\PackOffersRelationManager;
use Modules\Offer\Filament\Resources\OfferResource;
use Modules\Offer\Models\Offer;
use Modules\Partner\Models\Partner;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Filament\Resources\SubscriptionPackResource;
use Modules\Subscription\Filament\Resources\SubscriptionPackResource\Pages\ListSubscriptionPacks;
use Modules\Subscription\Filament\Resources\SubscriptionPackResource\Pages\ViewSubscriptionPack;
use Modules\Subscription\Filament\Resources\SubscriptionPackResource\RelationManagers\SubscriptionsRelationManager;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Models\UserSubscription;
use Modules\Subscription\Services\SubscriptionService;
use Modules\Subscription\Support\SubscriptionMessages;

/** Les packs au back-office (contrat 2026-12-22-page-packs-back-office). */
class SubscriptionPackResourceTest extends AuthFilamentTestCase
{
    /** @param array<string, mixed> $attributes */
    private function pack(array $attributes = []): SubscriptionPack
    {
        $plan = Subscription::factory()->create(['type' => $attributes['type'] ?? 'offer', 'max_items' => 5, 'price' => 2000]);

        return SubscriptionPack::query()->create(['type' => 'offer', 'user_id' => User::factory()->create(['locale' => 'fr'])->getKey(), 'country_id' => $plan->country_id, 'subscription_id' => $plan->getKey(), 'max_items' => 5, ...$attributes]);
    }

    private function bought(SubscriptionPack $pack, SubscriptionStatusEnum $status = SubscriptionStatusEnum::VALIDATED): UserSubscription
    {
        return UserSubscription::factory()->for($pack, 'pack')->create(['user_id' => $pack->user_id, 'status' => $status, 'months' => 1, 'amount' => 2000, 'currency' => 'XAF']);
    }

    public function test_each_pack_is_listed_once_with_its_state_and_filters(): void
    {
        $this->actingAsUserWith();
        $this->get(SubscriptionPackResource::getUrl())->assertForbidden();

        $running = $this->pack(['name' => 'Mes maisons', 'starts_at' => today()->subMonth(), 'expires_at' => today()->addMonths(2)]);
        $this->bought($running);
        $this->bought($running);
        $pending = $this->pack();
        $this->bought($pending, SubscriptionStatusEnum::PENDING);
        $refused = $this->pack();
        $this->bought($refused, SubscriptionStatusEnum::REFUSED);
        $ended = $this->pack(['starts_at' => today()->subMonths(2), 'expires_at' => today()->subDay()]);
        $this->bought($ended);
        $paused = $this->pack(['starts_at' => today()->subMonth(), 'expires_at' => today()->addMonth()]);
        $paused->user->forceFill(['suspended_at' => now()])->save();
        // Celui d'un partenaire : son nom, sans places.
        $partnerPack = $this->pack(['type' => 'partner', 'max_items' => 1, 'starts_at' => today(), 'expires_at' => today()->addMonth()]);
        Partner::factory()->create(['name' => ['fr' => 'Déménagement Éclair'], 'subscription_pack_id' => $partnerPack->getKey()]);

        $this->actingAsUserWith(PermissionEnum::VIEW_SUBSCRIPTIONS);
        $this->get(SubscriptionPackResource::getUrl())->assertOk();
        $list = fn () => Livewire::test(ListSubscriptionPacks::class);
        $list()->assertCountTableRecords(6)
            ->assertTableColumnStateSet('name', 'Mes maisons', $running)
            ->assertTableColumnStateSet('type', 'Annonce', $running)
            ->assertTableColumnStateSet('type', 'Partenaire', $partnerPack)
            ->assertTableColumnStateSet('places', '0/5 annonces', $running)
            ->assertTableColumnStateSet('subscriptions_count', 2, $running)
            ->assertTableColumnStateSet('state', ['Paiement en attente'], $pending)
            ->assertTableColumnStateSet('name', 'Déménagement Éclair', $partnerPack)
            ->assertTableColumnStateSet('places', null, $partnerPack)
            // Sans la permission de les traiter, pas de « Messages ».
            ->assertActionHidden(TestAction::make('messages')->table($running));
        $this->assertContains('En pause', array_keys(SubscriptionPackResource\Tables\SubscriptionPackTable::states($paused->fresh(), 'fr')));

        foreach (['running' => [$running, $paused, $partnerPack], 'awaiting_payment' => [$pending], 'refused' => [$refused], 'ended' => [$ended], 'paused' => [$paused]] as $state => $packs) {
            $list()->filterTable('state', $state)->assertCanSeeTableRecords($packs)->assertCountTableRecords(count($packs));
        }
        // Le filtre dit ce que contient le pack, jamais « Pack ».
        $this->assertSame(['offer' => 'Annonce', 'partner' => 'Partenaire'], $list()->instance()->getTable()->getFilter('type')->getOptions());
        $list()->filterTable('type', 'partner')->assertCanSeeTableRecords([$partnerPack])->assertCountTableRecords(1);
        // Par pays : chaque pack a ici le sien.
        $list()->filterTable('country_id', $running->country_id)->assertCanSeeTableRecords(SubscriptionPack::query()->where('country_id', $running->country_id)->get())->assertCanNotSeeTableRecords(SubscriptionPack::query()->where('country_id', '!=', $running->country_id)->get());
        $list()->filterTable('user_id', $running->user_id)->assertCanSeeTableRecords([$running])->assertCountTableRecords(1);
        $list()->searchTable('maisons')->assertCanSeeTableRecords([$running])->assertCountTableRecords(1);
        $list()->searchTable('ménagement')->assertCanSeeTableRecords([$partnerPack])->assertCountTableRecords(1);
        $list()->searchTable($pending->user->email)->assertCanSeeTableRecords([$pending])->assertCountTableRecords(1);
    }

    public function test_its_page_shows_its_holder_its_offers_and_all_its_subscriptions(): void
    {
        $pack = $this->pack(['name' => 'Mes maisons', 'starts_at' => today()->subMonth(), 'expires_at' => today()->addMonths(2)]);
        $first = $this->bought($pack);
        $renewal = $this->bought($pack, SubscriptionStatusEnum::PENDING);
        $other = $this->bought($this->pack());
        $offer = Offer::factory()->for($pack->user)->create(['country_id' => $pack->country_id, 'subscription_pack_id' => $pack->getKey()]);

        $elsewhere = Offer::factory()->for($pack->user)->create(['country_id' => $pack->country_id]);

        // Sans voir les annonces : pas d'onglet, la fiche les nomme.
        $this->actingAsUserWith(PermissionEnum::VIEW_SUBSCRIPTIONS);
        $this->assertFalse(PackOffersRelationManager::canViewForRecord($pack, ViewSubscriptionPack::class));
        $this->get(SubscriptionPackResource::getUrl('view', ['record' => $pack]))->assertOk()->assertSee($offer->getTranslation('title', 'fr'));

        $this->actingAsUserWith(PermissionEnum::VIEW_SUBSCRIPTIONS, PermissionEnum::VIEW_OFFERS, PermissionEnum::UPDATE_OFFERS, PermissionEnum::UPDATE_USERS);
        $this->get(SubscriptionPackResource::getUrl('view', ['record' => $pack]))
            ->assertOk()
            ->assertSee('Mes maisons')
            ->assertSee('1/5 annonces')
            ->assertSee('Pack 5 annonces · 1 mois')
            ->assertSee(UserResource::getUrl('edit', ['record' => $pack->user]), false)
            ->assertSee('Annonces (1)');
        // L'onglet « Annonces » : les siennes seulement, une ligne ouvre l'annonce, sans action (« mettre la relation manager
        // pour les annonces »).
        Livewire::test(PackOffersRelationManager::class, ['ownerRecord' => $pack, 'pageClass' => ViewSubscriptionPack::class])
            ->assertCanSeeTableRecords([$offer])
            ->assertCanNotSeeTableRecords([$elsewhere])
            ->assertTableColumnHidden('user.name')
            ->assertActionDoesNotExist(TestAction::make('delete')->table($offer))
            ->assertSee(OfferResource::getUrl('edit', ['record' => $offer]), false);
        // Une mise en avant, sur sa colonne à elle ; un partenaire n'a pas cet onglet.
        $boost = $this->pack(['type' => 'offer_boosted', 'max_items' => 1]);
        $offer->forceFill(['boosted_pack_id' => $boost->getKey()])->saveQuietly();
        Livewire::test(PackOffersRelationManager::class, ['ownerRecord' => $boost, 'pageClass' => ViewSubscriptionPack::class])->assertCanSeeTableRecords([$offer])->assertCountTableRecords(1);
        $this->assertFalse(PackOffersRelationManager::canViewForRecord($this->pack(['type' => 'partner', 'max_items' => 1]), ViewSubscriptionPack::class));
        // Tous ses abonnements, quel que soit leur statut.
        Livewire::test(SubscriptionsRelationManager::class, ['ownerRecord' => $pack, 'pageClass' => ViewSubscriptionPack::class])
            ->assertCanSeeTableRecords([$first, $renewal])
            ->assertCanNotSeeTableRecords([$other]);
    }

    public function test_its_messages_are_read_together_and_count_until_the_team_opens_them(): void
    {
        Notification::fake();
        $this->actingAsUserWith(PermissionEnum::VIEW_SUBSCRIPTIONS, PermissionEnum::UPDATE_SUBSCRIPTIONS);
        Setting::current()->update(['subscription_notify_user_id' => auth()->id()]);
        $pack = $this->pack(['name' => 'Mes maisons', 'starts_at' => today()->subMonth(), 'expires_at' => today()->addMonths(2)]);
        [$first, $renewal] = [$this->bought($pack), $this->bought($pack)];
        $quiet = $this->pack();
        $service = app(SubscriptionService::class);
        $service->message($first, $pack->user, 'Question sur le premier.', fromTeam: false);
        $service->message($renewal, $pack->user, 'Question sur le second.', fromTeam: false);

        $this->assertSame([2, [$pack->getKey()], '1', '1 pack avec des messages non lus'], [SubscriptionMessages::unread($pack), SubscriptionMessages::unreadPackIds(), SubscriptionPackResource::getNavigationBadge(), SubscriptionPackResource::getNavigationBadgeTooltip()]);
        // Le panneau : les deux, chacun avec la référence de son abonnement ; ouvert, tout est lu, même sans réponse.
        Livewire::test(ViewSubscriptionPack::class, ['record' => $pack->getKey()])
            ->assertActionHasLabel('messages', 'Messages (2)')
            ->mountAction('messages')
            ->assertMountedActionModalSee(['Question sur le premier.', $first->reference, 'Question sur le second.', $renewal->reference])
            ->unmountAction()
            ->assertActionHasLabel('messages', 'Messages');
        $this->assertSame([0, [], null], [SubscriptionMessages::unread($pack), SubscriptionMessages::unreadPackIds(), SubscriptionPackResource::getNavigationBadge()]);
        // Lu sans réponse : le filtre le retrouve.
        Livewire::test(ListSubscriptionPacks::class)->filterTable('unanswered', true)->assertCanSeeTableRecords([$pack])->assertCanNotSeeTableRecords([$quiet]);

        $this->travel(1)->minutes();
        $service->message($first, $pack->user, 'Encore une.', fromTeam: false);
        $this->assertSame([1, [$pack->getKey()]], [SubscriptionMessages::unread($pack), SubscriptionMessages::unreadPackIds()]);
        $this->travel(1)->minutes();
        // La réponse, obligatoire, va au plus récent de ses abonnements ; plus rien sans réponse.
        Livewire::test(ViewSubscriptionPack::class, ['record' => $pack->getKey()])->callAction('messages', ['reply' => ''])->assertHasFormErrors(['reply' => 'required']);
        Livewire::test(ViewSubscriptionPack::class, ['record' => $pack->getKey()])->callAction('messages', ['reply' => 'Voici la réponse.'])->assertHasNoFormErrors();
        $reply = $pack->conversation(Conversation::TOPIC_SUBSCRIPTION)->messages()->get()->last();
        $this->assertSame(['Voici la réponse.', true, (int) $renewal->getKey()], [$reply->body, $reply->data['from_team'], (int) $reply->data['subscription_id']]);
        $this->assertSame([0, [], []], [SubscriptionMessages::unread($pack), SubscriptionMessages::unreadPackIds(), SubscriptionMessages::unansweredPackIds()]);
    }

    public function test_a_super_administrator_sees_them_in_the_back_office_only(): void
    {
        $pack = $this->pack();
        $admin = $this->actingAsSuperAdmin();
        $this->get(SubscriptionPackResource::getUrl('view', ['record' => $pack]))->assertOk();
        Livewire::test(ViewSubscriptionPack::class, ['record' => $pack->getKey()])->assertActionVisible('messages');

        // Dans l'app, le pack d'un autre reste introuvable.
        $gate = Gate::forUser(auth()->user());
        $this->assertSame([false, false, false], [$gate->allows('manage', $pack), $gate->allows('delete', $pack), $gate->allows('extend', $pack)]);
        Filament::setServingStatus(false);
        $this->assertFalse($gate->allows('view', $pack));
    }
}
