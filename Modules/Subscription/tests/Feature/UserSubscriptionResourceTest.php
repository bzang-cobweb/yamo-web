<?php

namespace Modules\Subscription\Tests\Feature;

use App\Models\Setting;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Modules\Auth\Enums\PermissionEnum;
use Modules\Auth\Filament\Resources\UserResource;
use Modules\Auth\Models\User;
use Modules\Auth\Tests\Feature\Filament\AuthFilamentTestCase;
use Modules\Conversation\Models\Conversation;
use Modules\Location\Models\Country;
use Modules\Offer\Filament\Resources\OfferResource;
use Modules\Offer\Models\Offer;
use Modules\Partner\Enums\PartnerStatusEnum;
use Modules\Partner\Models\Partner;
use Modules\Subscription\Enums\PaymentMethodEnum;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Filament\Resources\SubscriptionResource;
use Modules\Subscription\Filament\Resources\SubscriptionResource\Pages\CreateSubscription;
use Modules\Subscription\Filament\Resources\SubscriptionResource\Pages\EditSubscription;
use Modules\Subscription\Filament\Resources\SubscriptionResource\Pages\ListSubscriptions;
use Modules\Subscription\Filament\Resources\UserSubscriptionResource;
use Modules\Subscription\Filament\Resources\UserSubscriptionResource\Pages\ListUserSubscriptions;
use Modules\Subscription\Filament\Resources\UserSubscriptionResource\Pages\ViewUserSubscription;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Models\UserSubscription;
use Modules\Subscription\Notifications\SubscriptionNotification;
use Modules\Subscription\Services\SubscriptionService;
use Modules\Subscription\Support\SubscriptionMessages;

/**
 * Les abonnements au back-office (décision 2026-12-03-abonnements) : les voir (`subscriptions.view`), valider ou refuser
 * un paiement en attente (`subscriptions.update`).
 */
class UserSubscriptionResourceTest extends AuthFilamentTestCase
{
    /** Un abonnement en attente pour un partenaire qui finit dans 2 jours, son administrateur prévenu. */
    private function pending(): UserSubscription
    {
        $partner = Partner::factory()->for(Country::factory()->create(['currency' => 'XAF']))->create(['status' => PartnerStatusEnum::PUBLISHED, 'starts_at' => today()->subMonth(), 'expires_at' => today()->addDays(2)]);
        $admin = User::factory()->create(['locale' => 'fr']);
        $partner->users()->attach($admin->getKey(), ['is_admin' => true]);
        // Par son pack d'une place (décision 2026-12-16-pack-partenaire).
        $pack = SubscriptionPack::query()->create(['type' => 'partner', 'user_id' => $admin->getKey(), 'country_id' => $partner->country_id, 'max_items' => 1, 'starts_at' => $partner->starts_at, 'expires_at' => $partner->expires_at]);
        $partner->forceFill(['subscription_pack_id' => $pack->getKey()])->saveQuietly();

        return UserSubscription::factory()->for($pack, 'pack')->create(['months' => 3, 'amount' => 10000, 'currency' => 'XAF']);
    }

    public function test_the_list_needs_the_view_permission_and_shows_the_pending_ones(): void
    {
        $this->actingAsUserWith();
        $this->get(UserSubscriptionResource::getUrl())->assertForbidden();

        $subscription = $this->pending();
        $done = UserSubscription::factory()->for($subscription->pack, 'pack')->create(['status' => SubscriptionStatusEnum::VALIDATED]);
        $this->actingAsUserWith(PermissionEnum::VIEW_SUBSCRIPTIONS);
        $this->get(UserSubscriptionResource::getUrl())->assertOk();
        // « Abonnements membres » (« renommer packs abonnements membres »).
        $this->assertSame('Abonnements membres', UserSubscriptionResource::getPluralModelLabel());
        // Plus de colonne « Pour » (« enlever la colonne pour »).
        Livewire::test(ListUserSubscriptions::class)->assertTableColumnDoesNotExist('subscribable');
        // Un pack : ses places seulement, « 0/5 offres », pas les titres de ses offres (« elle doit juste indiquer x / x offres »).
        $plan = Subscription::factory()->create(['type' => 'offer', 'max_items' => 5]);
        $pack = SubscriptionPack::query()->create(['type' => 'offer', 'user_id' => User::factory()->create()->getKey(), 'country_id' => $plan->country_id, 'subscription_id' => $plan->getKey(), 'max_items' => 5]);
        $bought = UserSubscription::factory()->for($pack, 'pack')->create(['status' => SubscriptionStatusEnum::VALIDATED]);
        Livewire::test(ListUserSubscriptions::class)->filterTable('status', null)->assertTableColumnStateSet('pack', '0/5 annonces', $bought);
        // Le filtre « Membre » : ceux qui ont au moins un pack (celui du partenaire compris) ; choisi, ses packs seulement.
        $this->assertContains($pack->user_id, array_keys(Livewire::test(ListUserSubscriptions::class)->instance()->getTable()->getFilter('member')->getOptions()));
        Livewire::test(ListUserSubscriptions::class)->filterTable('status', null)->filterTable('member', $pack->user_id)
            ->assertCanSeeTableRecords([$bought])
            ->assertCanNotSeeTableRecords([$subscription, $done]);
        // Le filtre « Type » : ceux qui ont des abonnements, « Pack » et « Partenaire » ; un pack se lit « Pack ».
        $this->assertSame(['Pack', 'Partenaire'], array_values(Livewire::test(ListUserSubscriptions::class)->instance()->getTable()->getFilter('type')->getOptions()));
        Livewire::test(ListUserSubscriptions::class)->filterTable('status', null)->filterTable('type', 'offer')
            ->assertCanSeeTableRecords([$bought])
            ->assertCanNotSeeTableRecords([$subscription, $done])
            ->assertTableColumnStateSet('type', 'Pack', $bought);
        // En attente d'abord (le filtre par défaut) ; plus aucune action sur la ligne, elle ouvre sa fiche (« enlever les liens
        // voir, valider le paiement, refuser et messages ») ; sur sa fiche, ni valider ni refuser sans `subscriptions.update`.
        Livewire::test(ListUserSubscriptions::class)
            ->assertCanSeeTableRecords([$subscription])
            ->assertCanNotSeeTableRecords([$done])
            ->assertTableActionDoesNotExist('validate')
            ->assertActionExists(TestAction::make('messages')->table($subscription))
            // Son nom (« liste abonnements membre et détail afficher le nom »).
            ->assertTableColumnStateSet('name', $subscription->pack->owner()->getTranslation('name', 'fr'), $subscription);
        Livewire::test(ViewUserSubscription::class, ['record' => $subscription->getKey()])
            ->assertActionHidden('validate')
            ->assertActionHidden('refuse');
        $this->assertSame('1', UserSubscriptionResource::getNavigationBadge());
    }

    public function test_validating_extends_and_refusing_needs_a_reason(): void
    {
        Notification::fake();
        $this->actingAsUserWith(PermissionEnum::VIEW_SUBSCRIPTIONS, PermissionEnum::UPDATE_SUBSCRIPTIONS);
        $subscription = $this->pending();
        /** @var Partner $partner */
        $partner = $subscription->pack->owner();

        Livewire::test(ViewUserSubscription::class, ['record' => $subscription->getKey()])
            ->callAction('validate', ['payment_method' => PaymentMethodEnum::MTN_MOMO->value, 'payment_reference' => 'TX-998877'])
            ->assertHasNoFormErrors();
        $subscription->refresh();
        $this->assertSame([SubscriptionStatusEnum::VALIDATED, PaymentMethodEnum::MTN_MOMO, 'TX-998877'], [$subscription->status, $subscription->payment_method, $subscription->payment_reference]);
        $this->assertSame(today()->addDays(2)->addMonthsNoOverflow(3)->toDateString(), $partner->fresh()->expires_at->toDateString());
        // Son administrateur prévenu par ses canaux ; l'étape dans la conversation d'abonnement du partenaire (contrat
        // 2026-12-09-sans-notifications).
        Notification::assertSentToTimes($partner->users()->first(), SubscriptionNotification::class, 1);
        $this->assertSame(['validated'], $partner->subscriptionPack->conversation(Conversation::TOPIC_SUBSCRIPTION)->messages()->pluck('event')->all());

        // Avec un message (« un abonnement validé avec un message, le message de l'admin ne s'affiche pas ») : dans le fil,
        // sous « Abonnement validé », de l'équipe ; la référence de la transaction reste interne.
        $thanked = $this->pending();
        Livewire::test(ViewUserSubscription::class, ['record' => $thanked->getKey()])
            ->callAction('validate', ['payment_method' => PaymentMethodEnum::MTN_MOMO->value, 'payment_reference' => 'TX-1', 'message' => 'Merci pour votre confiance.'])
            ->assertHasNoFormErrors();
        $messages = $thanked->pack->conversation(Conversation::TOPIC_SUBSCRIPTION)->messages()->orderBy('id')->get();
        $last = $messages->last();
        $this->assertSame(['validated', 'Merci pour votre confiance.', true], [$messages->get($messages->count() - 2)?->event, $last->body, ((array) $last->data)['from_team'] ?? null]);
        $this->assertSame((int) $thanked->getKey(), (int) (((array) $last->data)['subscription_id'] ?? 0));

        // Refuser : le motif est obligatoire.
        $other = $this->pending();
        Livewire::test(ViewUserSubscription::class, ['record' => $other->getKey()])
            ->callAction('refuse', ['refusal_reason' => ''])
            ->assertHasFormErrors(['refusal_reason' => 'required']);
        Livewire::test(ViewUserSubscription::class, ['record' => $other->getKey()])
            ->callAction('refuse', ['refusal_reason' => 'Aucun paiement reçu.']);
        $this->assertSame([SubscriptionStatusEnum::REFUSED, 'Aucun paiement reçu.'], [$other->fresh()->status, $other->fresh()->refusal_reason]);
    }

    public function test_the_team_reads_the_messages_and_replies_to_the_owner(): void
    {
        // Décision 2026-12-04-messages-abonnement.
        $this->actingAsUserWith(PermissionEnum::VIEW_SUBSCRIPTIONS, PermissionEnum::UPDATE_SUBSCRIPTIONS);
        $subscription = $this->pending();
        /** @var Partner $partner */
        $partner = $subscription->pack->owner();
        $admin = $partner->users()->first();

        // Le propriétaire écrit : à répondre, dans le compteur du menu et le filtre, même validé (décision
        // 2026-12-04-messages-sans-reponse).
        // Le compte du back-office des abonnements reçoit les messages des propriétaires (décision 2026-12-04-compte-des-abonnements).
        Setting::current()->update(['subscription_notify_user_id' => auth()->id()]);
        $validated = UserSubscription::factory()->for($partner->subscriptionPack, 'pack')->create(['status' => SubscriptionStatusEnum::VALIDATED]);
        $this->assertSame('1', UserSubscriptionResource::getNavigationBadge());
        app(SubscriptionService::class)->message($validated, $admin, "J'ai une question.", fromTeam: false);
        $this->assertTrue(SubscriptionMessages::isAwaitingReply($validated));
        $this->assertFalse(SubscriptionMessages::isAwaitingReply($subscription));
        $this->assertSame('2', UserSubscriptionResource::getNavigationBadge());
        $this->assertSame('1 en attente de paiement, 1 message sans réponse', UserSubscriptionResource::getNavigationBadgeTooltip());
        Livewire::test(ListUserSubscriptions::class)
            ->removeTableFilter('status')
            ->filterTable('awaiting_reply', true)
            ->assertCanSeeTableRecords([$validated])
            ->assertCanNotSeeTableRecords([$subscription]);
        // La réponse de l'équipe : plus à répondre.
        $this->travel(1)->minutes();
        Livewire::test(ViewUserSubscription::class, ['record' => $validated->getKey()])
            ->callAction('messages', ['reply' => 'Voici la réponse.'])
            ->assertHasNoFormErrors();
        $this->assertFalse(SubscriptionMessages::isAwaitingReply($validated));
        // « Messages » ouvert : le fil est lu pour le compte de l'équipe (décision 2026-12-22-lu-par-l-equipe).
        $readers = $partner->subscriptionPack->conversation(Conversation::TOPIC_SUBSCRIPTION)->participants()->wherePivot('role', 'team')->get();
        $this->assertTrue($readers->every(fn ($reader): bool => $reader->pivot->last_read_at !== null && (int) $reader->pivot->unread_count === 0));
        $this->assertSame('1', UserSubscriptionResource::getNavigationBadge());

        Livewire::test(ViewUserSubscription::class, ['record' => $subscription->getKey()])
            ->assertActionVisible('messages')
            ->callAction('messages', ['reply' => ''])
            ->assertHasFormErrors(['reply' => 'required']);
        Livewire::test(ViewUserSubscription::class, ['record' => $subscription->getKey()])
            ->callAction('messages', ['reply' => 'Paiement bien reçu.'])
            ->assertHasNoFormErrors();

        // Une ligne dans la conversation d'abonnement du partenaire, de l'équipe ; une non lue chez son administrateur
        // (chantier 2026-12-08-conversations).
        $reply = $partner->subscriptionPack->conversation(Conversation::TOPIC_SUBSCRIPTION)->messages()->where('type', 'message')->get()->last();
        $this->assertSame(['Paiement bien reçu.', true, (int) $subscription->getKey()], [$reply->body, $reply->data['from_team'], $reply->data['subscription_id']]);
        // Deux non lues : la validation de l'abonnement, puis la réponse.
        $this->assertSame(2, $partner->subscriptionPack->conversationUnreadFor(Conversation::TOPIC_SUBSCRIPTION, $admin));
    }

    public function test_the_offered_subscriptions_are_set_in_the_back_office_with_their_months(): void
    {
        // Décision 2026-12-04-formules-abonnement : type, pays, durée en mois saisie, prix ; une durée par type et pays.
        $cameroon = Country::factory()->create(['code' => 'CM', 'currency' => 'XAF']);
        $this->actingAsUserWith(PermissionEnum::VIEW_SUBSCRIPTIONS);
        $this->get(SubscriptionResource::getUrl())->assertOk();
        $this->get(SubscriptionResource::getUrl('create'))->assertForbidden();

        $this->actingAsUserWith(PermissionEnum::VIEW_SUBSCRIPTIONS, PermissionEnum::UPDATE_SUBSCRIPTIONS);
        // La durée, celle d'un partenaire : une formule d'offre dure un mois (décision 2026-12-14-packs-mensuels).
        Livewire::test(CreateSubscription::class)
            ->fillForm(['type' => 'partner', 'country_id' => $cameroon->getKey(), 'months' => 18, 'price' => 60000, 'active' => true])
            ->call('create')
            ->assertHasNoFormErrors();
        $plan = Subscription::query()->where('months', 18)->sole();
        $this->assertSame(['partner', $cameroon->getKey(), 60000, true], [$plan->type, $plan->country_id, $plan->price, $plan->active]);

        // La même durée pour le même type et pays : refusée.
        Livewire::test(CreateSubscription::class)
            ->fillForm(['type' => 'partner', 'country_id' => $cameroon->getKey(), 'months' => 18, 'price' => 1])
            ->call('create')
            ->assertHasFormErrors(['months' => 'unique']);
        // Pour une offre, la durée cachée et enregistrée à 1 mois, quelle qu'en soit la valeur ; son nombre d'offres ; le
        // même nombre pour le même pays, refusé (décision 2026-12-14-packs-mensuels).
        Livewire::test(CreateSubscription::class)
            ->fillForm(['type' => 'offer', 'country_id' => $cameroon->getKey(), 'months' => 18, 'max_items' => 5, 'price' => 1])
            ->call('create')
            ->assertHasNoFormErrors();
        $pack = Subscription::query()->where('type', 'offer')->sole();
        $this->assertSame([1, 5], [$pack->months, $pack->max_items]);
        Livewire::test(CreateSubscription::class)
            ->fillForm(['type' => 'offer', 'country_id' => $cameroon->getKey(), 'max_items' => 5, 'price' => 2])
            ->call('create')
            ->assertHasFormErrors(['max_items' => 'unique']);
        // Sa période de proposition : une fin avant le début, refusée ; sinon enregistrée (décision 2026-12-14-formule-periode).
        Livewire::test(CreateSubscription::class)
            ->fillForm(['type' => 'offer', 'country_id' => $cameroon->getKey(), 'max_items' => 10, 'price' => 2000, 'starts_at' => '2027-03-31', 'expires_at' => '2027-01-01'])
            ->call('create')
            ->assertHasFormErrors(['expires_at']);
        Livewire::test(CreateSubscription::class)
            ->fillForm(['type' => 'offer', 'country_id' => $cameroon->getKey(), 'max_items' => 10, 'price' => 2000, 'starts_at' => '2027-01-01', 'expires_at' => '2027-03-31'])
            ->call('create')
            ->assertHasNoFormErrors();
        $this->assertSame(['2027-01-01', '2027-03-31'], [Subscription::query()->where('max_items', 10)->sole()->starts_at->toDateString(), Subscription::query()->where('max_items', 10)->sole()->expires_at->toDateString()]);

        // Modifier son prix ; ne plus le proposer.
        Livewire::test(EditSubscription::class, ['record' => $plan->getKey()])
            ->fillForm(['price' => 55000, 'active' => false])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame([55000, false], [$plan->fresh()->price, $plan->fresh()->active]);
        // Une seule fois par offre ou partenaire : décochée par défaut, se coche (décision 2026-12-13-formule-une-seule-fois).
        $this->assertFalse($plan->fresh()->once_per_target);
        Livewire::test(EditSubscription::class, ['record' => $plan->getKey()])
            ->fillForm(['once_per_target' => true])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertTrue($plan->fresh()->once_per_target);
        Livewire::test(ListSubscriptions::class)->assertCanSeeTableRecords([$plan])->assertTableColumnExists('once_per_target');
    }

    public function test_the_type_of_a_promotion_is_said_once(): void
    {
        // « Abonnement En vedette dans la région · Abonnement En vedette dans la région » : le type d'une mise en avant le dit
        // déjà, sa taille ne s'ajoute pas.
        $plan = Subscription::factory()->create(['type' => 'offer_boosted', 'max_items' => 1, 'price' => 5000]);
        $holder = User::factory()->create();
        $pack = SubscriptionPack::query()->create(['type' => 'offer_boosted', 'user_id' => $holder->getKey(), 'country_id' => $plan->country_id, 'subscription_id' => $plan->getKey(), 'max_items' => 1]);
        $bought = UserSubscription::factory()->for($pack, 'pack')->create(['user_id' => $holder->getKey(), 'months' => 1, 'amount' => 5000, 'currency' => 'XAF']);

        $this->actingAsUserWith(PermissionEnum::VIEW_SUBSCRIPTIONS);
        $this->get(UserSubscriptionResource::getUrl('view', ['record' => $bought]))
            ->assertOk()
            ->assertSee('Abonnement En vedette dans la région')
            ->assertDontSee('Abonnement En vedette dans la région · Abonnement En vedette dans la région');
    }

    public function test_the_detail_page_of_a_pack_subscription(): void
    {
        $plan = Subscription::factory()->create(['type' => 'offer', 'max_items' => 5, 'price' => 2000]);
        $holder = User::factory()->create(['first_name' => 'Awa', 'last_name' => 'Ndiaye']);
        $pack = SubscriptionPack::query()->create(['type' => 'offer', 'user_id' => $holder->getKey(), 'country_id' => $plan->country_id, 'subscription_id' => $plan->getKey(), 'max_items' => 5, 'name' => 'Studios de Douala']);
        $bought = UserSubscription::factory()->for($pack, 'pack')->create(['user_id' => $holder->getKey(), 'months' => 1, 'amount' => 2000, 'currency' => 'XAF']);

        $this->actingAsUserWith(PermissionEnum::VIEW_SUBSCRIPTIONS);
        // Sa fiche (« faire une page de detail abonnement membre ») : sa référence, le pack, son détenteur, ses places.
        $this->get(UserSubscriptionResource::getUrl('view', ['record' => $bought]))
            ->assertOk()
            ->assertSee($bought->reference)
            ->assertSee('Studios de Douala')
            ->assertSee('Pack · Pack 5 annonces')
            ->assertSee($holder->getFilamentName())
            ->assertSee('0/5 annonces');
        // En tête, ni valider ni refuser sans `subscriptions.update`.
        Livewire::test(ViewUserSubscription::class, ['record' => $bought->getKey()])
            ->assertActionHidden('validate')
            ->assertActionHidden('refuse');

        // Une offre par ligne, en lien vers sa fiche ; le membre et qui l'a demandé, en lien vers la leur, pour qui peut les
        // ouvrir (« une offre par ligne et lien sur chaque offre », « lien vers le membre et vers celui qui fait la demande »).
        $offers = Offer::factory()->count(2)->for($holder)->create(['country_id' => $plan->country_id, 'subscription_pack_id' => $pack->getKey()]);
        $this->actingAsUserWith(PermissionEnum::VIEW_SUBSCRIPTIONS, PermissionEnum::UPDATE_OFFERS, PermissionEnum::UPDATE_USERS);
        $page = $this->get(UserSubscriptionResource::getUrl('view', ['record' => $bought]))->assertOk();
        foreach ($offers as $offer) {
            $page->assertSee(OfferResource::getUrl('edit', ['record' => $offer]), false);
        }
        $page->assertSee('2/5 annonces')->assertSee(UserResource::getUrl('edit', ['record' => $holder]), false);
    }
}
