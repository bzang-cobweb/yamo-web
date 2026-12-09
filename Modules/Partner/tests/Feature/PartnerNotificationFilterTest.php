<?php

namespace Modules\Partner\Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Location\Models\Country;
use Modules\Partner\Enums\PartnerStatusEnum;
use Modules\Partner\Models\Partner;
use Modules\Partner\Services\PartnerNotifierService;
use Tests\TestCase;

/**
 * Les notifications des partenaires dans « Notifications » : le type « Partenaire », le filtre
 * « Statut » commun, la pastille,
 * la recherche par nom (décisions 2026-11-24-partenaires-notifications-filtre et
 * 2026-11-24-notifications-types-reservation-partenaire).
 */
class PartnerNotificationFilterTest extends TestCase
{
    use RefreshDatabase;

    private function member(): User
    {
        $user = User::factory()->create(['locale' => 'fr']);
        $user->assignRole(Role::findOrCreate(RoleEnum::MEMBER->value, 'web'));

        return $user;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function items(User $user, string $query = ''): array
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($user->createToken('iPhone')->plainTextToken)->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])
            ->getJson('/api/v1/notifications'.$query)->assertOk()->json('data.items');
    }

    public function test_partner_notifications_are_found_by_type_status_and_name(): void
    {
        $cameroon = Country::factory()->create(['code' => 'CM']);
        $member = $this->member();
        $other = $this->member();
        // Les demandes vont au compte du back-office ; le membre les lit dans le fil de ses partenaires (décision
        // 2026-11-24-notifications-fil-de-groupe).
        Setting::current()->update(['partner_notify_user_id' => User::factory()->create()->getKey()]);
        $wouri = Partner::factory()->for($cameroon)->create(['name' => ['fr' => 'Déménageurs du Wouri'], 'status' => PartnerStatusEnum::PENDING]);
        $akwa = Partner::factory()->for($cameroon)->create(['name' => ['fr' => 'Meubles Akwa'], 'status' => PartnerStatusEnum::PENDING]);
        foreach ([$wouri, $akwa] as $partner) {
            $partner->users()->attach([$member->getKey() => ['is_admin' => true], $other->getKey() => ['is_admin' => false]]);
        }
        $partnerNotifierService = app(PartnerNotifierService::class);
        // Wouri ajouté par l'autre compte, puis accepté ; Akwa modifié par le membre. Une minute entre les étapes : elles se
        // suivent dans l'ordre.
        $partnerNotifierService->submitted($wouri, $other->getKey(), true);
        $this->travel(1)->minutes();
        $wouri->update(['status' => PartnerStatusEnum::PUBLISHED]);
        $this->travel(1)->minutes();
        $partnerNotifierService->submitted($akwa, $member->getKey(), false);
        $member->notifications()->create(['id' => (string) str()->uuid(), 'type' => 'Test', 'data' => ['title' => 'Autre', 'body' => 'Texte']]);

        // Le type « Partenaire » : une carte par partenaire, sa dernière étape (décision 2026-11-24-notifications-fil-de-groupe), sans
        // l'autre notification.
        // Chaque carte : « Partenaire », suivi de la pastille de son statut (décision 2026-12-05-carte-partenaire-titre-statut).
        $this->assertSame(['Partenaire', 'Partenaire'], array_column($this->items($member, '?filter[type]=partner'), 'title'));
        $this->assertEqualsCanonicalizing(['Validé', 'En validation'], array_column(array_column($this->items($member, '?filter[type]=partner'), 'tag'), 'label'));

        // Par statut, celui de la dernière étape de la carte, avec sa pastille : Wouri, accepté depuis, n'est plus en
        // validation.
        $pending = $this->items($member, '?filter[type]=partner&filter[status]=partner_pending');
        $this->assertSame(['En validation'], array_column(array_column($pending, 'tag'), 'label'));
        $this->assertSame(['En validation'], array_values(array_unique(array_column(array_column($pending, 'tag'), 'label'))));
        $published = $this->items($member, '?filter[type]=partner&filter[status]=partner_published');
        $this->assertSame(['Validé'], array_column(array_column($published, 'tag'), 'label'));
        // Le statut d'un partenaire publié se lit « Validé » (décision 2026-12-05-deux-pastilles).
        $this->assertSame('Validé', $published[0]['tag']['label']);

        // Le filtre « Statut » commun, avec le groupe.
        $this->assertSame(['Validé'], array_column(array_column($this->items($member, '?filter[type]=partner&filter[status]=partner_published'), 'tag'), 'label'));
        $this->assertSame(['En validation'], array_column(array_column($this->items($member, '?filter[type]=partner&filter[status]=partner_pending'), 'tag'), 'label'));
        // Plusieurs statuts à la fois, en puces (décision 2026-11-26-filtres-statut-location-en-puces).
        $this->assertEqualsCanonicalizing(['Validé', 'En validation'], array_column(array_column($this->items($member, '?filter[type]=partner&filter[status][]=partner_pending&filter[status][]=partner_published'), 'tag'), 'label'));

        // Par le nom du partenaire.
        $this->assertEqualsCanonicalizing(['En validation'], array_column(array_column($this->items($member, '?search=Akwa'), 'tag'), 'label'));

        // « Concerne » : « Partenaire » seulement ; sous lui, le type « Validation », ses statuts dans « Statut » (décision
        // 2026-12-06-filtre-offre-ou-partenaire).
        $filters = collect($this->withToken($member->createToken('iPhone')->plainTextToken)->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])
            ->getJson('/api/v1/notifications')->json('data.filters'))->keyBy('name');
        $this->assertSame(['partner' => 'Partenaire'], array_column($filters['subject']['options'], 'label', 'value'));
        $this->assertSame([['value' => 'partner', 'label' => 'Validation', 'parent' => 'partner']], array_map(fn (array $option): array => array_intersect_key($option, array_flip(['value', 'label', 'parent'])), $filters['type']['options']));
        $this->assertSame(['subject', ['partner']], [$filters['type']['depends_on'], $filters['type']['visible_when']['values']]);
        $statuses = collect($filters['status']['options'])->where('parent', 'partner');
        $this->assertSame(['En validation', 'Validé', 'Refusé'], $statuses->pluck('label')->all());
        $this->assertArrayNotHasKey('partner_status', $filters->all());
    }
}
