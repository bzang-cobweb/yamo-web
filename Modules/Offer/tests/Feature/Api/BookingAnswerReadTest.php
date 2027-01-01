<?php

namespace Modules\Offer\Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Notifications\BookingRequestAccepted;
use Modules\Offer\Services\BookingService;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** L'annonceur répond à ce qu'il a lu : une demande modifiée entre-temps se relit d'abord (décision 2027-01-01-repondre-a-ce-qu-on-a-lu). */
class BookingAnswerReadTest extends TestCase
{
    use RefreshDatabase;

    private User $host;

    private User $guest;

    private Booking $booking;

    protected function setUp(): void
    {
        parent::setUp();
        config(['offer.domain' => 'rental']);
        Country::factory()->create(['code' => 'CM', 'currency' => 'XAF']);
        $this->seed(OfferDatabaseSeeder::class);
        Notification::fake();
        [$this->host, $this->guest] = [$this->member(), $this->member()];
        $offer = Offer::factory()->for($this->host, 'user')->create(['status' => 'published', 'price' => '45000', 'details' => ['property_type' => 'studio', 'rental_type' => 'furnished']]);
        $this->booking = Booking::factory()->for($offer)->for($this->guest)->status(BookingStatusEnum::PENDING)
            ->create(['check_in' => today()->addDays(10), 'check_out' => today()->addDays(12), 'guests' => 1, 'message' => 'Bonjour.'])->refresh();
    }

    private function member(): User
    {
        $user = User::factory()->create(['locale' => 'fr', 'email_verified_at' => now(), 'identified_at' => now()]);
        $user->assignRole(Role::findOrCreate(RoleEnum::MEMBER->value, 'web'));

        return $user;
    }

    private function asUser(User $user): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($user->createToken('iPhone')->plainTextToken)->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM']);
    }

    /** Le panneau tel que l'annonceur l'a ouvert, envoyé comme l'app : ses valeurs servies, et un message. */
    private function open(string $form): array
    {
        $fields = $this->asUser($this->host)->getJson('/api/v1/forms/'.$form.'?record='.$this->booking->getKey())->assertOk()->json('data.fields');

        return [...array_filter(array_column($fields, 'default', 'name')), ...($form === 'offer.booking.refuse' ? ['refusal_message' => 'Complet.'] : [])];
    }

    private function send(array $data): TestResponse
    {
        return $this->asUser($this->host)->postJson("/api/v1/bookings/{$this->booking->getKey()}/answer", $data);
    }

    private function change(array $data): void
    {
        app(BookingService::class)->update($this->booking->fresh(), ['check_in' => today()->addDays(10)->toDateString(), 'check_out' => today()->addDays(12)->toDateString(), 'guests' => 1, 'message' => 'Bonjour.', ...$data]);
    }

    /** @return array<string, array{0: string, 1: array<string, mixed>}> */
    public static function changes(): array
    {
        $cases = [];
        foreach (['offer.booking.accept', 'offer.booking.refuse'] as $form) {
            $cases[$form.', dates'] = [$form, ['days' => [20, 30]]];
            $cases[$form.', voyageurs'] = [$form, ['guests' => 2]];
            $cases[$form.', message'] = [$form, ['message' => 'Avec mes trois chiens.']];
        }

        return $cases;
    }

    #[DataProvider('changes')]
    public function test_a_request_changed_since_the_panel_opened_is_not_answered(string $form, array $change): void
    {
        $seen = $this->open($form);
        if (isset($change['days'])) {
            $change = ['check_in' => today()->addDays($change['days'][0])->toDateString(), 'check_out' => today()->addDays($change['days'][1])->toDateString()];
        }
        $this->change($change);

        $this->send($seen)->assertUnprocessable()->assertJsonValidationErrors([($form === 'offer.booking.accept' ? 'acceptance_message' : 'refusal_message') => 'Le client vient de modifier sa demande. Fermez ce panneau et relisez-la avant de répondre.']);
        $this->assertSame(BookingStatusEnum::PENDING, $this->booking->fresh()->status);
        Notification::assertNotSentTo($this->guest, BookingRequestAccepted::class);

        // Rouvert, il répond à la nouvelle demande.
        $this->send($this->open($form))->assertNoContent();
        $this->assertNotSame(BookingStatusEnum::PENDING, $this->booking->fresh()->status);
    }

    public function test_an_unchanged_request_is_answered(): void
    {
        $seen = $this->open('offer.booking.accept');
        // Enregistrée sans rien changer : c'est la même.
        $this->change([]);
        $this->send($seen)->assertNoContent();
        $this->assertSame(BookingStatusEnum::ACCEPTED, $this->booking->fresh()->status);
    }

    /** L'erreur est sous un champ visible : sur `answer`, caché, rien ne s'affiche ; sans champ, elle est sous la barre du bouton. */
    public function test_an_impossible_answer_is_told_under_a_visible_field(): void
    {
        $seen = $this->open('offer.booking.accept');
        $this->booking->offer->blockedDates()->create(['date' => today()->addDays(10)->toDateString()]);
        $errors = $this->send($seen)->assertUnprocessable()->json('errors');
        $this->assertSame(['acceptance_message'], array_keys($errors));
    }
}
