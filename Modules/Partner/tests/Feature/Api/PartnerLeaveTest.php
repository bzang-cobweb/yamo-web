<?php

namespace Modules\Partner\Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Location\Models\Country;
use Modules\Partner\Enums\PartnerStatusEnum;
use Modules\Partner\Models\Partner;
use Tests\TestCase;

/**
 * « Quitter » le partenaire, depuis sa page : pour tout compte rattaché, jamais le dernier administrateur ; le pack passe
 * à un autre administrateur (décision 2026-12-17-quitter-le-partenaire).
 */
class PartnerLeaveTest extends TestCase
{
    use RefreshDatabase;

    private Country $cameroon;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cameroon = Country::factory()->create(['code' => 'CM']);
    }

    private function member(): User
    {
        $user = User::factory()->create(['locale' => 'fr']);
        $user->assignRole(Role::findOrCreate(RoleEnum::MEMBER->value, 'web'));

        return $user;
    }

    private function asUser(User $user): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($user->createToken('iPhone')->plainTextToken)->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM']);
    }

    /** @return array{Partner, User, User} le partenaire, son administrateur (qui détient son pack) et un simple membre */
    private function partner(): array
    {
        $admin = $this->member();
        $helper = $this->member();
        $partner = Partner::factory()->for($this->cameroon)->create(['status' => PartnerStatusEnum::PUBLISHED, 'name' => ['fr' => 'Chez Awa']]);
        $partner->users()->attach($admin->getKey(), ['is_admin' => true]);
        $partner->users()->attach($helper->getKey(), ['is_admin' => false]);
        // Sa période d'affichage, portée par son pack : détenu par son administrateur.
        $partner->forceFill(['starts_at' => today()->subMonth(), 'expires_at' => today()->addMonths(3)])->save();
        $partner->subscriptionPack->forceFill(['user_id' => $admin->getKey()])->save();

        return [$partner->refresh(), $admin, $helper];
    }

    public function test_every_attached_account_finds_leave_in_the_members_menu_and_a_member_leaves(): void
    {
        [$partner, $admin, $helper] = $this->partner();
        $menu = '/api/v1/auth/me/menu/partner.'.$partner->getKey();

        // Plus sur la page du partenaire : au menu ⋮ de « Membres », « Quitter le partenaire » en rouge, en panneau, pour
        // l'administrateur (après « Inviter un membre ») comme pour le simple membre.
        $this->assertNull(collect($this->asUser($helper)->getJson($menu)->assertOk()->json('data'))->firstWhere('key', 'leave'));
        $actions = fn (User $user): array => array_map(fn (array $action): array => [$action['label'], $action['style'], $action['form']], $this->asUser($user)->getJson('/api/v1/lists/partner.members?filter[partner]='.$partner->getKey())->assertOk()->json('data.header_actions'));
        $leave = ['Quitter le partenaire', 'destructive', ['form' => 'partner.leave', 'record' => (string) $partner->getKey()]];
        $this->assertSame([$leave], $actions($helper));
        $this->assertSame(['Inviter un membre', $leave], [$actions($admin)[0][0], $actions($admin)[1]]);
        // Son formulaire : son nom sous la barre (décision 2026-12-18-partenaire-nom-sous-la-barre), ce qui change,
        // « Quitter » en rouge.
        $form = $this->asUser($helper)->getJson('/api/v1/forms/partner.leave?record='.$partner->getKey())->assertOk()->json('data');
        $this->assertNull($form['title'] ?? null);
        $this->assertSame(['Quitter le partenaire', 'Chez Awa', 'Quitter', 'DELETE', true, 'profile'], [$form['navigation_title'], $form['navigation_subtitle'], $form['submit']['label'], $form['submit']['method'], $form['submit']['destructive'], $form['submit']['success']['action']]);
        $this->assertStringStartsWith('Vous ne verrez plus sa page', $form['description']);

        $this->asUser($helper)->deleteJson('/api/v1/partners/'.$partner->getKey().'/membership')->assertNoContent();
        $this->assertFalse($partner->isAdministeredBy($helper->getKey()));
        // Parti : sa page lui est fermée ; un second départ, 404.
        $this->asUser($helper)->getJson($menu)->assertNotFound();
        $this->asUser($helper)->deleteJson('/api/v1/partners/'.$partner->getKey().'/membership')->assertNotFound();
    }

    public function test_the_last_admin_cannot_leave_and_another_admin_takes_the_pack(): void
    {
        [$partner, $admin, $helper] = $this->partner();

        // Seul administrateur : refusé, et son formulaire dit pourquoi, sans bouton.
        $this->asUser($admin)->deleteJson('/api/v1/partners/'.$partner->getKey().'/membership')->assertUnprocessable()->assertJsonValidationErrors('member');
        $this->assertTrue($partner->isAdministeredBy($admin->getKey()));
        $form = $this->asUser($admin)->getJson('/api/v1/forms/partner.leave?record='.$partner->getKey())->assertOk()->json('data');
        $this->assertStringStartsWith('Vous êtes son dernier administrateur', $form['description']);
        $this->assertTrue($form['submit']['hidden'] ?? false);

        // Un autre administrateur : il part, et l'autre reprend son pack.
        $partner->users()->updateExistingPivot($helper->getKey(), ['is_admin' => true]);
        $this->asUser($admin)->deleteJson('/api/v1/partners/'.$partner->getKey().'/membership')->assertNoContent();
        $this->assertFalse($partner->isAdministeredBy($admin->getKey()));
        $this->assertSame($helper->getKey(), (int) $partner->subscriptionPack()->value('user_id'));
    }

    public function test_a_stranger_cannot_leave(): void
    {
        [$partner] = $this->partner();

        $this->asUser($this->member())->deleteJson('/api/v1/partners/'.$partner->getKey().'/membership')->assertNotFound();
    }
}
