<?php

namespace Modules\Offer\Tests\Feature\Conversation;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Modules\Auth\Models\MemberBlock;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Models\ConversationMessage;
use Modules\Conversation\Notifications\MessageReceived;
use Modules\Conversation\Services\MessageService;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Enums\BookingCancellationEnum;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Events\BookingUpdated;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferQuestion;
use Modules\Offer\Services\BookingService;
use Tests\TestCase;

/** Une demande et sa conversation (chantier 2026-12-08-conversations, étape 3). */
class BookingConversationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['offer.domain' => 'rental']);
        Country::factory()->create(['code' => 'CM', 'currency' => 'XAF']);
        $this->seed(OfferDatabaseSeeder::class);
        Notification::fake();
    }

    private function stay(Offer $offer, User $guest, int $from, int $to, string $message = ''): Booking
    {
        return app(BookingService::class)->request($guest, $offer, [
            'check_in' => today()->addDays($from)->toDateString(),
            'check_out' => today()->addDays($to)->toDateString(),
            'guests' => 2,
            'message' => $message,
        ]);
    }

    private function home(): Offer
    {
        return Offer::factory()->create(['status' => 'published', 'price' => '45000', 'details' => ['property_type' => 'studio', 'rental_type' => 'furnished']]);
    }

    private function unread(Conversation $conversation, int|string $userId): int
    {
        return (int) $conversation->participants()->newPivotQuery()->where('user_id', $userId)->value('unread_count');
    }

    /** @return list<array{0: string, 1: string|null, 2: int|null}> */
    private function steps(Conversation $conversation): array
    {
        return $conversation->messages()->get()->map(fn (ConversationMessage $step): array => [(string) $step->event, $step->body, $step->user_id === null ? null : (int) $step->user_id])->all();
    }

    public function test_a_request_writes_its_steps_once_in_its_conversation(): void
    {
        $offer = $this->home();
        $guest = User::factory()->create();
        $owner = $offer->user;
        $booking = $this->stay($offer, $guest, 10, 13, 'Bonjour, arrivée vers 18 h.');

        // Créée avec la demande : le membre et le propriétaire ; « Demande envoyée » et son message.
        $conversation = $booking->conversation(Conversation::TOPIC_BOOKING);
        $this->assertNotNull($conversation);
        $this->assertEqualsCanonicalizing(['member', 'owner'], $conversation->participants()->pluck('role')->all());
        $first = $conversation->messages()->first();
        $this->assertSame(['requested', 'Bonjour, arrivée vers 18 h.', ['type' => 'stay', 'check_in' => today()->addDays(10)->toDateString(), 'check_out' => today()->addDays(13)->toDateString(), 'guests' => 2]], [$first->event, $first->body, $first->data]);
        $this->assertSame(1, $this->unread($conversation, $owner->getKey()));

        // Modifiée : ce qui a changé, avant et après ; le message s'il a changé.
        app(BookingService::class)->update($booking, ['check_in' => today()->addDays(11)->toDateString(), 'check_out' => today()->addDays(13)->toDateString(), 'guests' => 2, 'message' => 'Bonjour, arrivée vers 18 h.']);
        $updated = $conversation->messages()->get()->last();
        $this->assertSame(['updated', null, ['check_in' => [today()->addDays(10)->toDateString(), today()->addDays(11)->toDateString()]]], [$updated->event, $updated->body, $updated->data]);

        // Acceptée avec un mot, par le propriétaire.
        app(BookingService::class)->answer($booking->refresh(), true, 'À bientôt !');
        $this->assertSame(['accepted', 'À bientôt !', (int) $owner->getKey()], $this->steps($conversation)[2]);
        $this->assertSame([3, 1], [count($this->steps($conversation)), $this->unread($conversation, $guest->getKey())]);
        $this->assertSame(1, Conversation::query()->count());
    }

    public function test_a_request_stays_edited_when_only_its_dates_change_afterwards(): void
    {
        Event::fake([BookingUpdated::class]);
        $booking = $this->stay($this->home(), User::factory()->create(), 10, 13, 'Bonjour.');
        $bookingService = app(BookingService::class);
        $edit = fn (int $from, string $message) => $bookingService->update($booking->refresh(), ['check_in' => today()->addDays($from)->toDateString(), 'check_out' => today()->addDays(13)->toDateString(), 'guests' => 2, 'message' => $message]);

        // Son message change : « Modifiée ».
        $edit(11, 'Bonjour, arrivée vers 18 h.');
        Event::assertDispatched(BookingUpdated::class, fn (BookingUpdated $event): bool => $event->edited);
        // Puis ses dates seules changent : toujours « Modifiée », lu dans sa conversation (chantier
        // 2026-12-08-conversations ; plus de notifications en base, décision 2026-12-09-contrat-sans-notifications).
        $edit(12, 'Bonjour, arrivée vers 18 h.');
        Event::assertDispatchedTimes(BookingUpdated::class, 2);
        Event::assertDispatched(BookingUpdated::class, fn (BookingUpdated $event): bool => $event->edited && $event->booking->check_in->isSameDay(today()->addDays(12)));
    }

    public function test_a_request_whose_message_never_changed_is_not_edited(): void
    {
        Event::fake([BookingUpdated::class]);
        $booking = $this->stay($this->home(), User::factory()->create(), 10, 13, 'Bonjour.');

        app(BookingService::class)->update($booking, ['check_in' => today()->addDays(11)->toDateString(), 'check_out' => today()->addDays(13)->toDateString(), 'guests' => 2, 'message' => 'Bonjour.']);

        Event::assertDispatched(BookingUpdated::class, fn (BookingUpdated $event): bool => ! $event->edited);
    }

    public function test_an_overlap_refusal_has_no_author_and_a_cancellation_is_the_members(): void
    {
        $offer = $this->home();
        $chosen = $this->stay($offer, User::factory()->create(), 10, 13);
        // En français : le refus d'office est écrit dans la langue du membre.
        $other = $this->stay($offer, User::factory()->create(['locale' => 'fr']), 11, 14);

        app(BookingService::class)->answer($chosen, true);

        $this->assertSame(['refused', 'Ces dates sont déjà prises.', null], $this->steps($other->conversation(Conversation::TOPIC_BOOKING))[1]);

        app(BookingService::class)->cancel($chosen->refresh(), 'Changement de programme.');
        $this->assertSame(['cancelled', 'Changement de programme.', (int) $chosen->user_id], $this->steps($chosen->conversation(Conversation::TOPIC_BOOKING))[2]);
    }

    public function test_messages_are_accepted_whatever_the_status(): void
    {
        // Décision 2026-12-25-fil-de-reservation-toujours-ouvert.
        $booking = $this->stay($this->home(), User::factory()->create(), 10, 13);

        foreach (BookingStatusEnum::cases() as $status) {
            $this->assertTrue($booking->forceFill(['status' => $status])->acceptsMessages(Conversation::TOPIC_BOOKING), $status->value);
        }
        $this->assertFalse($booking->forceFill(['status' => BookingStatusEnum::PENDING])->acceptsMessages(Conversation::TOPIC_SUBSCRIPTION));
    }

    public function test_a_past_booking_thread_closes_between_members_who_can_no_longer_talk(): void
    {
        $offer = $this->home();
        $guest = User::factory()->create();
        $booking = $this->stay($offer, $guest, 10, 13);
        $open = fn (): bool => Booking::query()->findOrFail($booking->getKey())->acceptsMessages(Conversation::TOPIC_BOOKING);

        // En blocage : la demande en cours continue ; refusée, son fil se ferme, et rouvre une fois débloqué.
        $block = MemberBlock::query()->create(['blocker_id' => $offer->user_id, 'blocked_id' => $guest->getKey()]);
        $this->assertTrue($open());
        app(BookingService::class)->answer($booking, false, 'Désolé.');
        $this->assertFalse($open());
        $this->actingAs($guest, 'sanctum')->withHeaders(['X-Country' => 'CM'])
            ->postJson("/api/v1/bookings/{$booking->getKey()}/messages", ['message' => 'Pourquoi ?'])->assertForbidden();
        $block->delete();
        MemberBlock::forget();
        $this->assertTrue($open());

        // L'un des deux suspendu : fermé, puis rouvert à son retour.
        $guest->forceFill(['suspended_at' => now()])->save();
        $this->assertFalse($open());
        $guest->forceFill(['suspended_at' => null])->save();
        $this->assertTrue($open());

        // Son compte supprimé : fermé.
        $guest->delete();
        $this->assertFalse($open());

        // Annulée par Stay : fermé, avec ou sans raison gardée.
        $other = $this->stay($offer, User::factory()->create(), 20, 23);
        app(BookingService::class)->cancelForOffer($other);
        $this->assertFalse($other->refresh()->acceptsMessages(Conversation::TOPIC_BOOKING));
        $this->assertFalse($other->forceFill(['cancellation_reason' => null])->acceptsMessages(Conversation::TOPIC_BOOKING));
    }

    public function test_a_message_on_a_request_goes_in_its_conversation_even_once_cancelled(): void
    {
        $offer = $this->home();
        $guest = User::factory()->create();
        $booking = $this->stay($offer, $guest, 10, 13);
        $conversation = $booking->conversation(Conversation::TOPIC_BOOKING);
        $send = fn (User $from, string $text) => $this->actingAs($from, 'sanctum')->withHeaders(['X-Country' => 'CM'])
            ->postJson("/api/v1/bookings/{$booking->getKey()}/messages", ['message' => $text]);

        // Le propriétaire a déjà une non lue (la demande) ; le message en ajoute une, chez lui seul.
        $send($guest, 'Arrivée vers 18 h.')->assertNoContent();
        $this->assertSame(['message', 'Arrivée vers 18 h.'], [$conversation->messages()->get()->last()->type, $conversation->messages()->get()->last()->body]);
        $this->assertSame([2, 0], [$this->unread($conversation, $offer->user_id), $this->unread($conversation, $guest->getKey())]);
        // Prévenu par l'alerte de la conversation, sans notification dans l'onglet (chantier 2026-12-08-conversations, 5c).
        Notification::assertSentTo($offer->user, MessageReceived::class);
        Notification::assertNotSentTo($guest, MessageReceived::class);

        // Annulée : on y écrit encore (décision 2026-12-25-fil-de-reservation-toujours-ouvert).
        app(BookingService::class)->cancel($booking->refresh());
        $send($guest, 'Encore là ?')->assertNoContent();
        $this->assertSame(1, $conversation->messages()->where('body', 'Encore là ?')->count());
    }

    public function test_a_message_on_an_offer_opens_one_exchange_per_visitor(): void
    {
        $offer = $this->home();
        $visitor = User::factory()->create();
        $send = fn (string $text) => $this->actingAs($visitor, 'sanctum')->withHeaders(['X-Country' => 'CM'])
            ->postJson("/api/v1/offers/{$offer->getKey()}/messages", ['message' => $text]);

        $send('Encore libre ?')->assertNoContent();
        $send('Pour trois nuits.')->assertNoContent();

        $exchange = OfferQuestion::query()->sole();
        $this->assertSame([(int) $offer->getKey(), (int) $visitor->getKey()], [(int) $exchange->offer_id, (int) $exchange->user_id]);
        $this->assertSame(['Encore libre ?', 'Pour trois nuits.'], $exchange->conversation(Conversation::TOPIC_QUESTION)->messages()->pluck('body')->all());
        $this->assertSame(2, $this->unread($exchange->conversation(Conversation::TOPIC_QUESTION), $offer->user_id));
    }

    public function test_the_conversation_page_list_and_unread_count_are_served_to_participants_only(): void
    {
        $offer = $this->home();
        $guest = User::factory()->create(['locale' => 'fr', 'name' => 'zeph.ondoua', 'first_name' => 'Awa', 'last_name' => 'Bella']);
        $owner = $offer->user;
        $owner->forceFill(['locale' => 'fr'])->save();
        $booking = $this->stay($offer, $guest, 10, 13, 'Bonjour.');
        $conversation = $booking->conversation(Conversation::TOPIC_BOOKING);
        $api = fn (User $user, string $uri) => $this->actingAs($user, 'sanctum')->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])->getJson('/api/v1'.$uri);

        // La pastille de « Messages » : une non lue chez le propriétaire.
        $this->assertSame(1, $api($owner, '/conversations/unread-count')->assertOk()->json('data.unread'));
        // L'onglet « Messages » : sa carte, l'autre partie en titre, la demande et l'offre dessous, et
        // en dernière ligne le texte envoyé, le mot de la demande (décision 2026-12-09-carte-derniere-ligne-message).
        $card = $api($owner, '/lists/conversations')->assertOk()->json('data.items.0');
        $this->assertSame([(string) $guest->display_name, '/conversations/'.$conversation->uuid, 'Bonjour.'], [$card['title'], $card['link'], $card['quote']]);
        // Un message sur plusieurs lignes : en entier, ses retours à la ligne en espaces (décision 2026-12-09-carte-message-entier).
        app(MessageService::class)->send($conversation, $owner, "Bonjour,\n\noui, c'est libre.\nÀ bientôt.");
        $this->assertSame("Bonjour, oui, c'est libre. À bientôt.", $api($guest, '/lists/conversations')->json('data.items.0.quote'));
        // L'autre partie en petit devant son nom, ses initiales sans photo montrée ; pas de photo de carte (décisions
        // 2026-12-09-cartes-messages-sans-image et 2026-12-09-cartes-messages-avatar) ; une demande n'est pas un groupe : pas
        // d'initiales, l'app montre une icône d'utilisateur (décision 2026-12-09-icone-utilisateur).
        $this->assertSame(['avatar_inline', '', null], [$card['image_layout'] ?? null, $card['initials'] ?? null, $card['image'] ?? null]);

        // La page : la même forme que la page d'une notification ; ses lignes ; « Écrire ».
        $page = $api($owner, '/conversations/'.$conversation->uuid)->assertOk()->json('data');
        $this->assertSame([(string) $conversation->uuid, 'Réservation de séjour envoyée', 'Bonjour.'], [$page['id'], $page['history'][0]['label'], $page['history'][0]['message']]);
        $this->assertSame('/forms/offer.booking.message?record='.$booking->getKey(), $page['link']);
        // Pas un groupe : l'auteur de la demande sans initiales, l'app montre une icône (décision 2026-12-09-icone-utilisateur).
        $this->assertSame([(string) $guest->display_name, ''], [$page['history'][0]['actor']['name'], $page['history'][0]['actor']['initials']]);
        $this->assertFalse($page['group']);
        $this->assertNotEmpty($page['booking']['lines']);
        // Ouverte : lue.
        $this->assertSame(0, $api($owner, '/conversations/unread-count')->json('data.unread'));
        // Chez l'auteur : sa demande lue par l'autre.
        $this->assertSame('read', $api($guest, '/conversations/'.$conversation->uuid)->json('data.history.0.delivery'));

        // Un autre compte : 404.
        $api(User::factory()->create(), '/conversations/'.$conversation->uuid)->assertNotFound();

        // Annulée par le client : « Écrire » reste ; par Stay : plus d'« Écrire ».
        app(BookingService::class)->cancel($booking->refresh());
        $this->assertNotNull($api($guest, '/conversations/'.$conversation->uuid)->json('data.link'));
        $booking->forceFill(['cancellation_reason' => BookingCancellationEnum::OFFER_DEACTIVATED])->save();
        $this->assertNull($api($guest, '/conversations/'.$conversation->uuid)->json('data.link'));
    }

    public function test_the_card_gives_the_offer_and_the_dates(): void
    {
        // La ligne grise de sa carte : l'offre, puis le client pour l'annonceur, puis le type et ses dates, quel que soit le statut
        // (décisions 2026-12-10-demande-carte-comme-fil, 2026-12-13-carte-message-nom-client).
        $offer = $this->home();
        $offer->update(['title' => ['fr' => 'Studio Bastos']]);
        $owner = $offer->user;
        $owner->forceFill(['locale' => 'fr'])->save();
        $line = function (Booking $booking) use ($owner): string {
            $conversation = $booking->conversation(Conversation::TOPIC_BOOKING);
            $items = $this->actingAs($owner, 'sanctum')->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])->getJson('/api/v1/lists/conversations')->json('data.items');

            return (string) collect($items)->firstWhere('id', $conversation->uuid)['subtitle'];
        };
        $service = app(BookingService::class);

        $pending = $this->stay($offer, User::factory()->create(['name' => 'paul1']), 10, 12);
        $this->assertSame("Studio Bastos\nSéjour ".$pending->period('fr'), $line($pending));
        $accepted = $service->answer($this->stay($offer, User::factory()->create(['name' => 'paul2']), 20, 22), true);
        $this->assertSame("Studio Bastos\npaul2\nSéjour ".$accepted->period('fr').' · Acceptée', $line($accepted));
        $refused = $service->answer($this->stay($offer, User::factory()->create(['name' => 'paul3']), 30, 32), false, 'Complet');
        $this->assertSame("Studio Bastos\npaul3\nSéjour ".$refused->period('fr').' · Refusée', $line($refused));
        $cancelled = $service->cancel($this->stay($offer, User::factory()->create(['name' => 'paul4']), 40, 42));
        $this->assertSame("Studio Bastos\nSéjour ".$cancelled->period('fr').' · Annulée', $line($cancelled));
        $expired = $this->stay($offer, User::factory()->create(['name' => 'paul5']), 50, 52);
        $expired->forceFill(['status' => BookingStatusEnum::EXPIRED])->save();
        $this->assertSame("Studio Bastos\nSéjour ".$expired->period('fr').' · Expirée', $line($expired));
        // Acceptée et passée : terminée.
        $this->travel(25)->days();
        $this->assertSame("Studio Bastos\npaul2\nSéjour ".$accepted->period('fr').' · Terminée', $line($accepted));
        // En attente, annulée ou expirée, le client a écrit en dernier : déjà en tête, pas répété dans la ligne.
        $vowel = $service->answer($this->stay($offer, User::factory()->create(['name' => 'awa', 'locale' => 'fr']), 60, 62), true);
        $this->assertSame("Studio Bastos\nawa\nSéjour ".$vowel->period('fr').' · Acceptée', $line($vowel));
        // Le client, lui, n'y lit pas son propre nom.
        $guestLine = collect($this->actingAs($vowel->user, 'sanctum')->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])->getJson('/api/v1/lists/conversations')->json('data.items'))
            ->firstWhere('id', $vowel->conversation(Conversation::TOPIC_BOOKING)->uuid)['subtitle'];
        $this->assertSame("Studio Bastos\nSéjour ".$vowel->period('fr').' · Acceptée', $guestLine);
    }

    public function test_a_step_without_text_gives_its_name_as_the_last_line(): void
    {
        // Toujours une dernière ligne : le rappel de l'administrateur, sans texte, y met « C'est demain » (décision
        // 2026-12-13-carte-toujours-derniere-ligne).
        $offer = $this->home();
        $guest = User::factory()->create(['locale' => 'fr']);
        $booking = app(BookingService::class)->answer($this->stay($offer, $guest, 1, 3), true);
        app(BookingService::class)->remind($booking);

        $item = collect($this->actingAs($guest, 'sanctum')->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])->getJson('/api/v1/lists/conversations')->json('data.items'))
            ->firstWhere('id', $booking->conversation(Conversation::TOPIC_BOOKING)->uuid);
        $this->assertSame('C’est demain', $item['quote']);
    }

    public function test_a_long_conversation_opens_on_its_last_page_and_serves_the_earlier_ones(): void
    {
        $offer = $this->home();
        $guest = User::factory()->create(['locale' => 'fr']);
        $booking = $this->stay($offer, $guest, 10, 13, 'Bonjour.');
        $conversation = $booking->conversation(Conversation::TOPIC_BOOKING);
        $messageService = app(MessageService::class);
        // 1 demande + 119 messages, dont plusieurs dans la même seconde : 120 lignes, trois pages.
        for ($i = 1; $i <= 119; $i++) {
            if ($i % 3 === 0) {
                $this->travel(1)->seconds();
            }
            $messageService->send($conversation, $i % 2 === 0 ? $offer->user : $guest, "Message {$i}", alert: false);
        }
        $api = fn (string $uri) => $this->actingAs($guest, 'sanctum')->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])->getJson('/api/v1'.$uri);

        // La page : les 50 derniers, dans l'ordre, et le bouton des précédents (décision
        // 2026-12-09-conversation-par-pages-et-mes-offres).
        $page = $api('/conversations/'.$conversation->uuid)->assertOk()->json('data');
        $this->assertSame(['Message 70', 'Message 119'], [$page['history'][0]['message'], $page['history'][49]['message']]);
        $this->assertCount(50, $page['history']);
        $this->assertSame('Voir les messages précédents', $page['history_more']['label']);

        $older = $api(substr($page['history_more']['link'], 3))->assertOk()->json('data');
        $this->assertSame(['Message 20', 'Message 69'], [$older['history'][0]['message'], $older['history'][49]['message']]);
        $oldest = $api(substr($older['history_more']['link'], 3))->assertOk()->json('data');
        $this->assertSame(['Bonjour.', 'Message 19'], [$oldest['history'][0]['message'], $oldest['history'][19]['message']]);
        $this->assertCount(20, $oldest['history']);
        $this->assertNull($oldest['history_more']);
        // Chaque ligne une fois, de la première à la dernière.
        $ids = array_column([...$oldest['history'], ...$older['history'], ...$page['history']], 'id');
        $this->assertSame($conversation->messages()->pluck('id')->map(fn (int $id): string => (string) $id)->all(), $ids);
        // Pas pour un autre compte.
        $this->actingAs(User::factory()->create(), 'sanctum')->getJson('/api/v1/conversations/'.$conversation->uuid.'/history?before=1')->assertNotFound();
    }

    public function test_deleting_a_request_deletes_its_conversation(): void
    {
        $booking = $this->stay($this->home(), User::factory()->create(), 10, 13);

        $booking->delete();

        $this->assertSame(0, Conversation::query()->count());
        $this->assertSame(0, ConversationMessage::query()->count());
    }
}
