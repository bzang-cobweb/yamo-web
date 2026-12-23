<?php

namespace Modules\Partner\Tests\Feature;

use App\Models\Setting;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Auth\Tests\Feature\Filament\AuthFilamentTestCase;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Models\ConversationMessage;
use Modules\Conversation\Notifications\MessageReceived;
use Modules\Location\Models\Country;
use Modules\Partner\Models\Partner;

/**
 * Écrire aux autres membres d'un partenaire, dans son fil (décision 2026-11-27-partenaire-messages) : tous
 * les autres membres en sont avertis (décision 2026-12-23-tout-lecteur-du-fil-averti) ; le message se lit dans le fil ; « Écrire » à la
 * place de « Mes partenaires » sur la page.
 */
class PartnerMessageTest extends AuthFilamentTestCase
{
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

    /**
     * @param  array<string, mixed>  $data
     */
    private function api(User $user, string $method, string $uri, array $data = []): TestResponse
    {
        Filament::setServingStatus(false);
        $this->app['auth']->forgetGuards();

        return $this->withToken($user->createToken('iPhone')->plainTextToken)->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])->json($method, '/api/v1'.$uri, $data);
    }

    /**
     * @param  array<int, User>  $admins
     * @param  array<int, User>  $members
     */
    private function partner(array $admins, array $members = []): Partner
    {
        $partner = Partner::factory()->create(['country_id' => $this->cameroon->getKey(), 'name' => ['fr' => 'Peinture Akwa']]);
        foreach ($admins as $admin) {
            $partner->users()->attach($admin, ['is_admin' => true]);
        }
        foreach ($members as $member) {
            $partner->users()->attach($member, ['is_admin' => false]);
        }

        return $partner;
    }

    public function test_every_member_but_the_author_receives_it_and_reads_it_in_the_thread(): void
    {
        $author = $this->member();
        $other = $this->member();
        $third = $this->member();
        $partner = $this->partner([$author, $other], [$third]);

        // Le formulaire : le nom du partenaire en titre, le message sans libellé affiché.
        $form = $this->api($author, 'GET', '/forms/partner.message?record='.$partner->getKey())->assertOk()->json('data');
        // Dans un panneau, à la hauteur du formulaire (demande du 2026-12-01).
        $this->assertTrue($form['fit_content']);
        $this->assertSame(['Peinture Akwa', ['message'], true], [$form['title'], array_column($form['fields'], 'name'), $form['fields'][0]['label_hidden']]);
        $this->assertSame('/v1/partners/'.$partner->getKey().'/messages', $form['submit']['endpoint']);

        $this->api($author, 'POST', '/partners/'.$partner->getKey().'/messages', ['message' => '  On repeint jeudi ?  '])->assertNoContent();

        // Dans sa conversation de validation, une seule ligne, de l'auteur ; non lue chez
        // tous les autres membres.
        $conversation = $partner->conversation(Conversation::TOPIC_VALIDATION);
        $sent = $conversation->messages()->sole();
        $this->assertSame([(int) $author->getKey(), 'On repeint jeudi ?'], [(int) $sent->user_id, $sent->body]);
        $this->assertSame([1, 1], [$partner->conversationUnreadFor(Conversation::TOPIC_VALIDATION, $other), $partner->conversationUnreadFor(Conversation::TOPIC_VALIDATION, $third)]);

        // Un autre membre le lit dans la conversation : « Partenaire message », le texte ; « Écrire ».
        $page = $this->api($third, 'GET', '/conversations/'.$conversation->uuid)->assertOk()->json('data');
        $this->assertSame(['Écrire', '/forms/partner.message?record='.$partner->getKey()], [$page['link_label'], $page['link']]);
        $this->assertSame(['Partenaire message', 'On repeint jeudi ?'], [$page['history'][0]['label'], $page['history'][0]['message']]);
        // Le menu ⋮ : « Voir le partenaire » seul, sa page de gestion (décision 2026-12-18-fil-voir-le-partenaire) ; plus
        // de lignes (décision 2026-12-05-fil-partenaire-menu-info).
        $this->assertNull($page['lines']);
        $this->assertSame([['partner_page', 'Voir le partenaire', '/pages/partner.'.$partner->getKey()]], array_map(fn (array $entry): array => [$entry['key'], $entry['label'], $entry['link']], $page['menu']));
    }

    public function test_every_other_member_and_the_team_are_notified_but_not_a_suspended_one(): void
    {
        // Décision 2026-12-23-tout-lecteur-du-fil-averti.
        Notification::fake();
        $author = $this->member();
        $other = $this->member();
        $third = $this->member();
        $suspended = $this->member();
        $suspended->forceFill(['suspended_at' => now()])->save();
        $team = $this->member();
        Setting::current()->update(['partner_notify_user_id' => $team->getKey()]);
        $partner = $this->partner([$author, $other], [$third, $suspended]);

        $this->api($author, 'POST', '/partners/'.$partner->getKey().'/messages', ['message' => 'Bonjour'])->assertNoContent();

        Notification::assertSentTo([$other, $third, $team], MessageReceived::class);
        // Suspendu : dans son fil seulement, à lire à son retour.
        Notification::assertNotSentTo([$author, $suspended], MessageReceived::class);
        Notification::assertCount(3);
        $this->assertSame([1, 1], [$partner->conversationUnreadFor(Conversation::TOPIC_VALIDATION, $suspended), $partner->conversationUnreadFor(Conversation::TOPIC_VALIDATION, $team)]);
    }

    public function test_a_lone_member_may_write_the_message_stays_with_them_already_read(): void
    {
        // Décision 2026-11-27-partenaire-message-seul.
        $alone = $this->member();
        $partner = $this->partner([$alone]);

        $this->api($alone, 'POST', '/partners/'.$partner->getKey().'/messages', ['message' => 'Note pour plus tard'])->assertNoContent();
        // Gardé dans la conversation, sans non lue pour personne (chantier 2026-12-08-conversations).
        $conversation = $partner->conversation(Conversation::TOPIC_VALIDATION);
        $this->assertSame('Note pour plus tard', $conversation->messages()->sole()->body);
        $this->assertSame(0, $partner->conversationUnreadFor(Conversation::TOPIC_VALIDATION, $alone));
        // Un membre ajouté plus tard le lit dans la conversation.
        $later = $this->member();
        $partner->users()->attach($later, ['is_admin' => false]);
        $this->assertSame('Note pour plus tard', $this->api($later, 'GET', '/conversations/'.$conversation->uuid)->assertOk()->json('data.history.0.message'));
    }

    public function test_only_an_attached_account_may_write_and_a_message_is_required(): void
    {
        $member = $this->member();
        $partner = $this->partner([$member]);

        // Un étranger : 404.
        $this->api($this->member(), 'POST', '/partners/'.$partner->getKey().'/messages', ['message' => 'Bonjour'])->assertNotFound();
        // Sans message : 422.
        $this->api($member, 'POST', '/partners/'.$partner->getKey().'/messages', ['message' => ''])->assertUnprocessable();
        // Aucune ligne écrite.
        $this->assertSame(0, ConversationMessage::query()->count());
    }
}
