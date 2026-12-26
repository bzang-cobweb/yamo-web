<?php

namespace Modules\Offer\Tests\Feature\Api;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Modules\Auth\Contracts\MemberModeration;
use Modules\Auth\Enums\MemberReportReasonEnum;
use Modules\Auth\Models\MemberBlock;
use Modules\Auth\Models\MemberMeasure;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\User;
use Modules\Auth\Notifications\MemberNotice;
use Modules\Auth\Services\AccountClosureService;
use Modules\Auth\Services\MemberMeasureService;
use Modules\Auth\Services\SuspensionService;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Enums\OfferStatusEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Notifications\BookingRequestAccepted;
use Modules\Offer\Services\OfferModerationService;
use Modules\Offer\Support\OfferSpaceMenu;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Models\SubscriptionPack;
use Tests\TestCase;

/**
 * L'annonce désactivée par l'équipe et la fermeture d'un compte (contrat 2026-12-21-mesures-d-un-signalement) : un statut
 * que l'annonceur ne change pas, hors des packs, sans duplication ; réactivée par l'équipe seule ; un compte fermé voit
 * ses réservations à venir annulées et l'autre membre prévenu.
 */
class OfferMeasureApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['offer.domain' => 'rental']);
        Country::factory()->create(['code' => 'CM', 'currency' => 'XAF', 'name' => ['fr' => 'Cameroun', 'en' => 'Cameroon']]);
        $this->seed(OfferDatabaseSeeder::class);
        Setting::current()->update(['partner_notify_user_id' => User::factory()->create(['locale' => 'fr'])->getKey()]);
    }

    private function api(User $user, string $method, string $uri, array $data = []): TestResponse
    {
        $this->app['auth']->forgetGuards();
        MemberBlock::forget();

        return $this->withToken($user->createToken('iPhone')->plainTextToken)->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])->json($method, '/api/v1'.$uri, $data);
    }

    public function test_a_deactivated_offer_keeps_its_packs_and_only_the_team_reactivates_it(): void
    {
        Notification::fake();
        $host = User::factory()->create(['locale' => 'fr']);
        $guest = User::factory()->create(['locale' => 'fr']);
        $offer = Offer::factory()->for($host, 'user')->create(['status' => 'published', 'title' => ['fr' => 'Studio à Bonapriso']]);
        $plan = Subscription::factory()->create(['type' => Offer::FEATURED, 'country_id' => $offer->country_id, 'months' => 1, 'max_items' => 1]);
        $pack = SubscriptionPack::query()->create(['type' => Offer::FEATURED, 'user_id' => $host->getKey(), 'country_id' => $offer->country_id, 'subscription_id' => $plan->getKey(), 'max_items' => 1, 'starts_at' => today(), 'expires_at' => today()->addMonth()]);
        $offer->forceFill(['featured_pack_id' => $pack->getKey()])->save();
        $report = MemberReport::query()->create(['reporter_id' => $guest->getKey(), 'reported_id' => $host->getKey(), 'offer_id' => $offer->getKey(), 'reason' => MemberReportReasonEnum::FALSE_INFO, 'message' => 'Fausses photos.']);

        $this->assertTrue(app(MemberModeration::class)->canDeactivateReportedOffer($report));
        $measure = app(MemberMeasureService::class)->deactivateReportedOffer($report, null);

        // Le statut ; elle garde sa mise en avant, sans pouvoir entrer dans un pack ; plus ouvrable par les autres.
        $offer->refresh();
        $this->assertSame([OfferStatusEnum::DEACTIVATED, $pack->getKey()], [$offer->status, $offer->featured_pack_id]);
        $this->assertFalse($offer->canHoldPackPlace(Offer::FEATURED));
        $this->assertFalse(app(MemberModeration::class)->canDeactivateReportedOffer($report));
        $this->api($guest, 'GET', "/offers/{$offer->getKey()}")->assertNotFound();
        Notification::assertSentTo($host, MemberNotice::class, fn (MemberNotice $notice): bool => $notice->subject === 'Votre annonce « Studio à Bonapriso » a été désactivée');

        // L'annonceur ne change pas ce statut : ni publier, ni dépublier, ni dupliquer, ni pack.
        $this->api($host, 'POST', "/offers/{$offer->getKey()}/publish")->assertForbidden();
        $this->api($host, 'POST', "/offers/{$offer->getKey()}/unpublish")->assertForbidden();
        $this->api($host, 'POST', "/offers/{$offer->getKey()}/duplicate")->assertForbidden();
        $this->api($host, 'POST', "/offers/{$offer->getKey()}/extend")->assertForbidden();
        // Dans son formulaire, le statut en lecture seule, sans autre choix.
        $field = collect($this->api($host, 'GET', '/forms/offer.offer?record='.$offer->getKey())->assertOk()->json('data.fields'))->firstWhere('name', 'status');
        $this->assertSame([['deactivated'], true], [array_column($field['options'], 'value'), $field['readonly'] ?? null]);
        // Une autre annonce : jamais ce statut parmi les choix.
        $other = Offer::factory()->for($host, 'user')->create(['status' => 'draft']);
        $field = collect($this->api($host, 'GET', '/forms/offer.offer?record='.$other->getKey())->assertOk()->json('data.fields'))->firstWhere('name', 'status');
        $this->assertSame(['draft', 'published', 'archived'], array_column($field['options'], 'value'));

        // « Mes annonces » : la pastille ; la carte ouvre sa page, comme toute annonce, où il la modifie ; le filtre le
        // montre puisqu'il en a une.
        $list = $this->api($host, 'GET', '/lists/offer.mine')->assertOk()->json('data');
        $card = collect($list['items'])->firstWhere('id', (string) $offer->getKey());
        $this->assertSame(["Désactivée par l'équipe", OfferSpaceMenu::link($offer)], [$card['tag']['label'], $card['link']]);
        $this->assertContains('deactivated', array_column(collect($list['filters'])->firstWhere('name', 'status')['options'], 'value'));
        // Le fil est dans « Messages » de sa page et sous « Équipe Stay » (décision 2026-12-25-filtre-messages-equipe).
        $filter = ['offer' => (string) $offer->getKey(), 'about' => 'offers'];
        $this->assertContains($measure->conversationFor()->uuid, array_column($this->api($host, 'GET', '/lists/offer.space.messages?'.http_build_query(['filter' => $filter]))->assertOk()->json('data.items'), 'id'));

        $threads = fn (array $filter): array => array_column($this->api($host, 'GET', '/lists/conversations?'.http_build_query(['filter' => $filter]))->assertOk()->json('data.items'), 'id');
        $uuid = $measure->conversationFor()->uuid;
        $this->assertSame([[$uuid], [$uuid], [$uuid], []], [$threads(['about' => 'team']), $threads(['about' => 'team', 'topic' => ['measure_offer_deactivated']]), $threads(['about' => 'offers', 'topic' => ['offer_measure']]), $threads(['about' => 'team', 'topic' => ['measure_review_removed']])]);

        // Son fil : « Annonce désactivée · <motif> », l'annonce dessous, la règle, le message ; il peut répondre.
        $page = $this->api($host, 'GET', '/conversations/'.$measure->conversationFor()->uuid)->assertOk()->json('data');
        $this->assertSame(['Annonce désactivée · Informations fausses', 'Studio à Bonapriso', 'Désactivée', 'Écrire'], [$page['title'], $page['type_label'], $page['tag']['label'], $page['link_label']]);
        $this->assertStringContainsString('Une annonce doit dire vrai', $page['history'][0]['message']);
        // Elle est dans un pack en cours : il peut l'en retirer.
        $this->assertStringEndsWith("Elle garde sa place dans votre pack ; vous pouvez l'en retirer pour y mettre une autre annonce.", $page['history'][0]['message']);
        // Menu ⋮ : « Voir l'annonce », sa page de « Mes annonces », comme sa carte.
        $this->assertSame([["Voir l'annonce", OfferSpaceMenu::link($offer)]], array_map(fn (array $entry): array => [$entry['label'], $entry['link']], $page['menu']));

        // L'équipe la réactive : publiée, toujours à la une, et le fil le dit.
        app(OfferModerationService::class)->reactivate($offer);
        app(MemberMeasureService::class)->offerReactivated((int) $offer->getKey(), $offer->status->value);
        $offer->refresh();
        $this->assertSame([OfferStatusEnum::PUBLISHED, $pack->getKey(), true], [$offer->status, $offer->featured_pack_id, $offer->isFeatured()]);
        $page = $this->api($host, 'GET', '/conversations/'.$measure->conversationFor()->uuid)->assertOk()->json('data');
        $this->assertSame(['Réactivée', 'Votre annonce « Studio à Bonapriso » est de nouveau en ligne.'], [$page['tag']['label'], end($page['history'])['message']]);
        $this->assertSame(1, MemberMeasure::query()->count());

        // Annonce supprimée : plus de menu.
        $offer->delete();
        $this->assertSame([], $this->api($host, 'GET', '/conversations/'.$measure->conversationFor()->uuid)->assertOk()->json('data.menu'));
    }

    public function test_suspending_an_account_cancels_what_has_not_started_and_tells_the_other_member(): void
    {
        // Contrat 2026-12-22-suspension-et-reservations.
        Notification::fake();
        $host = User::factory()->create(['locale' => 'fr', 'name' => 'paul.etoa', 'phone' => '+237699112233']);
        $guest = User::factory()->create(['locale' => 'fr']);
        $offer = Offer::factory()->for($host, 'user')->create(['status' => 'published', 'title' => ['fr' => 'Studio à Akwa']]);
        $stay = fn (BookingStatusEnum $status, int $from, int $to): Booking => Booking::factory()->for($guest)->for($offer)->create(['status' => $status, 'check_in' => today()->addDays($from), 'check_out' => today()->addDays($to)]);
        $pending = $stay(BookingStatusEnum::PENDING, 10, 12);
        $upcoming = $stay(BookingStatusEnum::ACCEPTED, 5, 7);
        $today = $stay(BookingStatusEnum::ACCEPTED, 0, 2);
        $past = $stay(BookingStatusEnum::ACCEPTED, -9, -7);
        // Lui-même client chez un autre : annulée aussi, ses dates rendues à l'annonceur.
        $otherHost = User::factory()->create(['locale' => 'fr']);
        $asGuest = Booking::factory()->for($host, 'user')->for(Offer::factory()->for($otherHost, 'user')->create(['status' => 'published', 'title' => ['fr' => 'Villa à Kribi']]))->visit()->create(['status' => BookingStatusEnum::ACCEPTED, 'check_in' => today()->addDays(3)]);

        // Annoncé au back-office avant de confirmer.
        $this->assertSame(['cancelled' => 3, 'kept' => 1, 'visits' => 0], app(MemberModeration::class)->suspensionEffects($host));
        app()->setLocale('fr');
        $this->assertSame('Ses 3 réservations pas commencées seront annulées. Une réservation déjà commencée est gardée.', SuspensionService::effects($host));

        app(SuspensionService::class)->suspend($host, 'Motif interne', null);

        // Il lit ce qu'elles deviennent, dans son fil et son alerte, SMS compris (contrat 2026-12-22-suspension-et-packs).
        $note = "Vos réservations pas commencées sont annulées. Un séjour déjà commencé continue : l'autre membre a votre téléphone.";
        $this->assertStringEndsWith("\n\n".$note, (string) MemberMeasure::query()->sole()->conversationFor()->messages()->first()->body);
        Notification::assertSentTo($host, MemberNotice::class, fn (MemberNotice $notice): bool => str_ends_with($notice->text, $note) && str_ends_with($notice->toSms($host), $note));

        $status = fn (Booking $booking): BookingStatusEnum => $booking->fresh()->status;
        $this->assertSame([BookingStatusEnum::CANCELLED, BookingStatusEnum::CANCELLED, BookingStatusEnum::CANCELLED], [$status($pending), $status($upcoming), $status($asGuest)]);
        $this->assertSame([BookingStatusEnum::ACCEPTED, BookingStatusEnum::ACCEPTED], [$status($today), $status($past)]);
        $last = fn (Booking $booking): string => (string) $booking->conversations()->first()->messages()->reorder()->latest('id')->first()->body;
        $sorry = "est annulée : l'annonceur n'est plus disponible. Nous sommes désolés pour ce contretemps.";
        $this->assertSame("Votre réservation de séjour « Studio à Akwa » {$sorry}", $last($pending));
        $this->assertSame("Ne versez rien. Votre réservation de séjour « Studio à Akwa » {$sorry} Les paiements se font entre membres : ".config('app.name').' ne peut pas les rembourser.', $last($upcoming));
        $this->assertStringStartsWith('La réservation de visite de paul.etoa pour « Villa à Kribi » est annulée', $last($asGuest));
        $this->assertStringContainsString('Vos dates sont de nouveau libres.', $last($asGuest));
        $this->assertStringStartsWith("paul.etoa n'est plus joignable dans l'app.", $last($today));
        // Une alerte par réservation, jamais un mot sur la suspension ; rien pour un séjour terminé.
        Notification::assertSentToTimes($guest, MemberNotice::class, 3);
        Notification::assertSentToTimes($otherHost, MemberNotice::class, 1);
        Notification::assertNotSentTo($guest, MemberNotice::class, fn (MemberNotice $notice): bool => str_contains(mb_strtolower($notice->subject.$notice->text), 'suspen') || str_contains($notice->text, 'signal'));

        // Annulée par l'équipe : les annonces de la même région, pour le client.
        $region = $offer->address?->region;
        $page = $this->api($guest, 'GET', '/auth/me/menu/booking.'.$upcoming->getKey())->assertOk()->json('data');
        $entry = $page['footer'] ?? null;
        $region === null ? $this->assertNull($entry) : $this->assertSame(['offer.browse', (string) $region->getKey()], [$entry['list'], $entry['filter']['region']]);

        // Son téléphone reste joignable depuis le séjour en cours, pas autrement.
        $this->api($guest, 'GET', '/members/'.$host->getKey())->assertNotFound();
        $this->api($guest, 'GET', '/members/'.$host->getKey().'?booking='.$upcoming->getKey())->assertNotFound();
        $panel = $this->api($guest, 'GET', '/members/'.$host->getKey().'?panel=1&booking='.$today->getKey())->assertOk()->json('data');
        $this->assertNotEmpty(array_filter($panel['facts'], fn (array $fact): bool => str_starts_with((string) ($fact['link'] ?? ''), 'tel:')));
        $this->assertSame([], $panel['links']);

        // Plus aucun lien vers son profil : la fiche de son annonce, les pages de ses réservations et leurs fils ; le séjour en
        // cours garde son panneau, pour le téléphone (décision 2026-12-22-membre-suspendu-sans-lien-profil).
        $block = function (User $reader, Booking $booking, string $key): array {
            $page = $this->api($reader, 'GET', '/auth/me/menu/booking.'.$booking->getKey())->assertOk()->json('data');

            return (array) collect($page['data'] ?? $page)->firstWhere('key', $key);
        };
        $profile = '/members/'.$host->getKey();
        $this->assertStringNotContainsString($profile.'"', json_encode($this->api($guest, 'GET', '/offers/'.$offer->getKey())->assertOk()->json(), JSON_UNESCAPED_SLASHES));
        foreach ([$upcoming, $past] as $booking) {
            $this->assertSame(['paul.etoa', null], [$block($guest, $booking, 'group-host')['description'], $block($guest, $booking, 'group-host')['link'] ?? null]);
        }
        $this->assertSame([$profile.'?booking='.$today->getKey(), 'sheet'], [$block($guest, $today, 'group-host')['link'], $block($guest, $today, 'group-host')['opens_in']]);
        $this->assertNull($block($otherHost, $asGuest, 'group-contact')['link'] ?? null);
        foreach ([[$guest, $upcoming], [$guest, $today], [$otherHost, $asGuest]] as [$reader, $booking]) {
            $thread = $this->api($reader, 'GET', '/conversations/'.$booking->conversations()->first()->uuid)->assertOk()->json();
            $this->assertStringNotContainsString($profile, json_encode($thread, JSON_UNESCAPED_SLASHES));
        }

        // Réactivé : le client du séjour en cours l'apprend ; les annulées ne reviennent pas.
        app(SuspensionService::class)->reactivate($host->fresh());
        $this->assertSame($profile.'?booking='.$upcoming->getKey(), $block($guest, $upcoming, 'group-host')['link']);
        $this->assertStringContainsString($profile.'"', json_encode($this->api($guest, 'GET', '/offers/'.$offer->getKey())->assertOk()->json(), JSON_UNESCAPED_SLASHES));
        $this->assertStringStartsWith("paul.etoa est de nouveau joignable dans l'app.", $last($today));
        $this->assertSame(BookingStatusEnum::CANCELLED, $status($upcoming));
        Notification::assertSentToTimes($guest, MemberNotice::class, 4);
    }

    public function test_a_visit_planned_today_is_kept_and_not_called_a_stay(): void
    {
        Notification::fake();
        app()->setLocale('fr');
        $told = fn (User $member): string => (string) MemberMeasure::query()->where('user_id', $member->getKey())->sole()->conversationFor()->messages()->first()->body;
        $visit = "Votre visite d'aujourd'hui est maintenue : l'autre membre a votre téléphone.";
        $stay = "Un séjour déjà commencé continue : l'autre membre a votre téléphone.";

        foreach ([[1, false, $visit], [2, false, "Vos visites d'aujourd'hui sont maintenues : les autres membres ont votre téléphone."], [1, true, $stay.' '.$visit]] as [$visits, $withStay, $expected]) {
            $host = User::factory()->create(['locale' => 'fr']);
            $offer = Offer::factory()->for($host, 'user')->create(['status' => 'published']);
            Booking::factory()->for($offer)->visit()->count($visits)->create(['status' => BookingStatusEnum::ACCEPTED, 'check_in' => today()]);
            if ($withStay) {
                Booking::factory()->for($offer)->create(['status' => BookingStatusEnum::ACCEPTED, 'check_in' => today()->subDay(), 'check_out' => today()->addDay()]);
            }
            // L'écran de suppression du compte aussi.
            $notice = (string) $this->api($host, 'GET', '/forms/auth.profile.delete-account')->assertOk()->json('data.notice');
            $this->assertStringContainsString($visits === 1 ? "Votre visite d'aujourd'hui est maintenue" : "Vos 2 visites d'aujourd'hui sont maintenues", $notice);
            $this->assertSame($withStay, str_contains($notice, 'séjour en cours'));

            app(SuspensionService::class)->suspend($host, 'Motif', null);
            $this->assertStringEndsWith("\n\n".$expected, $told($host));
            $this->assertSame($visits + (int) $withStay, Booking::query()->where('offer_id', $offer->getKey())->where('status', BookingStatusEnum::ACCEPTED)->count());
        }
    }

    public function test_the_guest_is_told_not_to_pay_before_being_there(): void
    {
        $host = User::factory()->create(['locale' => 'fr']);
        $guest = User::factory()->create(['locale' => 'fr']);
        $offer = Offer::factory()->for($host, 'user')->create(['status' => 'published']);
        $upcoming = Booking::factory()->for($guest)->for($offer)->create(['status' => BookingStatusEnum::ACCEPTED, 'check_in' => today()->addDays(5), 'check_out' => today()->addDays(7)]);
        $note = fn (User $user, Booking $booking): ?string => collect($this->api($user, 'GET', '/auth/me/menu/booking.'.$booking->getKey())->assertOk()->json('data'))->firstWhere('key', 'payment')['description'] ?? null;

        // Au client d'une réservation acceptée, pas à l'annonceur ; plus une fois commencée.
        $this->assertSame("Ne versez rien avant d'être sur place.", $note($guest, $upcoming));
        $this->assertNull($note($host, $upcoming));
        $mail = (new BookingRequestAccepted($upcoming))->locale('fr');
        app()->setLocale('fr');
        $this->assertContains("Ne versez rien avant d'être sur place.", $mail->toMail($guest)->introLines);
        $this->assertStringContainsString("Ne versez rien avant d'être sur place.", $mail->toSms($guest));
        $upcoming->update(['check_in' => today()]);
        $this->assertNull($note($guest, $upcoming));
        // En note du formulaire, à l'envoi comme à la modification ; à part de la règle d'annulation.
        $form = $this->api($guest, 'GET', '/forms/offer.booking?record='.$offer->getKey())->assertOk()->json('data');
        $rule = "Ne versez rien avant d'être sur place. Tout paiement entre membres est à vos risques et n'engage pas ".config('app.name').'.';
        $this->assertSame($rule, $form['notice']);
        $pending = Booking::factory()->for($guest)->for($offer)->create(['status' => BookingStatusEnum::PENDING, 'check_in' => today()->addDays(20), 'check_out' => today()->addDays(22)]);
        $this->assertSame($rule, $this->api($guest, 'GET', '/forms/offer.booking.edit?record='.$pending->getKey())->assertOk()->json('data.notice'));
        $this->assertStringStartsWith("Vous pourrez l'annuler", $form['description']);
        // Sous le statut de l'annonce, pas de consigne de paiement (demande du 2026-12-22), elle est au message de « Publier » :
        // ce qu'elle garde (décision 2026-12-22-statut-sans-effet-sur-les-packs), puis les réservations en attente, refusées.
        $field = collect($this->api($host, 'GET', '/forms/offer.offer?record='.$offer->getKey())->assertOk()->json('data.fields'))->firstWhere('name', 'status');
        $this->assertSame(__('offer::offer.status_keeps.pack', [], 'fr').' En brouillon ou archivée : 1 réservation en attente sera refusée, et le client prévenu.', $field['help']);
    }

    public function test_closing_an_account_cancels_upcoming_bookings_and_deactivates_offers(): void
    {
        Notification::fake();
        $host = User::factory()->create(['locale' => 'fr', 'name' => 'paul.etoa']);
        $guest = User::factory()->create(['locale' => 'fr']);
        $offer = Offer::factory()->for($host, 'user')->create(['status' => 'published']);
        $upcoming = Booking::factory()->for($guest)->for($offer)->create(['status' => BookingStatusEnum::ACCEPTED, 'check_in' => now()->addDays(5), 'check_out' => now()->addDays(7)]);
        $ongoing = Booking::factory()->for($guest)->for($offer)->create(['status' => BookingStatusEnum::ACCEPTED, 'check_in' => now()->subDay(), 'check_out' => now()->addDays(2)]);

        app(AccountClosureService::class)->close($host, null);

        $this->assertSame(BookingStatusEnum::CANCELLED, $upcoming->fresh()->status);
        // Le séjour commencé continue.
        $this->assertSame(BookingStatusEnum::ACCEPTED, $ongoing->fresh()->status);
        $this->assertSame(OfferStatusEnum::DEACTIVATED, Offer::query()->withoutGlobalScopes()->find($offer->getKey())->status);
        // L'autre membre : « Annulée par l'équipe » dans le fil de la réservation, et prévenu.
        $step = $upcoming->conversations()->first()->messages()->reorder()->latest('created_at')->first();
        $this->assertSame(["Annulée par l'équipe", 'Cette réservation est annulée : le compte de paul.etoa a été fermé. Nous sommes désolés pour ce contretemps.'], [$upcoming->fresh()->conversationStepLabel($step), $step->body]);
        Notification::assertSentTo($guest, MemberNotice::class, fn (MemberNotice $notice): bool => $notice->subject === "Réservation annulée par l'équipe Stay" && str_starts_with($notice->text, "Cette réservation a été annulée par l'équipe Stay : "));
    }
}
