<?php

namespace Modules\Auth\Tests\Feature\Filament;

use App\Models\Setting;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Modules\Auth\Enums\MemberReportReasonEnum;
use Modules\Auth\Enums\PermissionEnum;
use Modules\Auth\Filament\Resources\MemberReportResource\Pages\ViewMemberReport;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\User;
use Modules\Auth\Notifications\MemberReportUpdated;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Notifications\MessageReceived;

/**
 * Le suivi d'un signalement pour son auteur (contrat 2026-12-20-suivi-des-signalements) : son fil avec l'équipe, une
 * seule fois par membre, la réponse et le traitement venus du back-office, « Mes signalements ».
 */
class MemberReportThreadTest extends AuthFilamentTestCase
{
    /** L'app : hors du back-office. */
    private function api(User $user): static
    {
        Filament::setServingStatus(false);
        $this->app['auth']->forgetGuards();

        return $this->withToken($user->createToken('iPhone')->plainTextToken)->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM']);
    }

    /** Le back-office, de nouveau. */
    private function backOffice(PermissionEnum ...$permissions): void
    {
        $this->app['auth']->forgetGuards();
        Auth::shouldUse('web');
        Filament::setServingStatus();
        $this->actingAsUserWith(...$permissions);
    }

    /** @return array{0: User, 1: User, 2: User} l'auteur, le membre signalé, le compte de l'équipe */
    private function members(): array
    {
        $team = User::factory()->create(['locale' => 'fr']);
        Setting::current()->update(['partner_notify_user_id' => $team->getKey()]);

        return [User::factory()->create(['locale' => 'fr']), User::factory()->create(['locale' => 'fr']), $team];
    }

    public function test_a_report_opens_its_thread_with_the_team_only_once_per_member(): void
    {
        [$author, $reported, $team] = $this->members();
        Notification::fake();

        $this->api($author)->postJson("/api/v1/members/{$reported->getKey()}/report", ['reason' => 'fraud', 'message' => 'Paiement hors de l\'app.'])->assertNoContent();
        $report = MemberReport::query()->sole();
        $conversation = $report->conversation(MemberReport::TOPIC);
        $this->assertNotNull($conversation);
        // L'équipe, qui lit le fil, est avertie ; pas l'auteur ni le membre signalé (décision 2026-12-23-tout-lecteur-du-fil-averti).
        Notification::assertSentTo($team, MessageReceived::class);
        Notification::assertCount(1);

        // Son fil : son auteur et l'équipe, jamais le membre signalé ; le signalement en première ligne.
        $this->assertEqualsCanonicalizing([$author->getKey(), $team->getKey()], $conversation->participants()->pluck('users.id')->all());
        $page = $this->api($author)->getJson('/api/v1/conversations/'.$conversation->uuid)->assertOk()->json('data');
        $this->assertSame(['Signalement · Membre · Fraude ou arnaque', (string) $reported->display_name, "Paiement hors de l'app.", 'Écrire'], [$page['title'], $page['type_label'], $page['history'][0]['message'], $page['link_label']]);
        // Sa carte de « Messages » : le motif, le membre, la date et le statut.
        $this->assertSame("Signalement · En cours\n".$reported->display_name.' · Fraude ou arnaque', $report->conversationCard(MemberReport::TOPIC, $author)['context']);
        // Son statut en tête, comme dans les autres fils.
        $this->assertSame(['En cours', 'warning'], [$page['tag']['label'], $page['tag']['tone']]);
        $this->api($reported)->getJson('/api/v1/conversations/'.$conversation->uuid)->assertNotFound();
        // Dans ses « Messages ».
        $this->assertSame(1, $conversation->participants()->whereKey($team->getKey())->sole()->pivot->unread_count);

        // Une seule fois par membre : refusé ensuite (« Voir mon signalement » sur sa page : MemberApiTest).
        $this->api($author)->postJson("/api/v1/members/{$reported->getKey()}/report", ['reason' => 'other', 'message' => 'Encore.'])
            ->assertUnprocessable()->assertJsonValidationErrors(['reason' => 'Vous avez déjà signalé ce membre.']);
        $this->assertSame(1, MemberReport::query()->count());
        // Une page restée à « Signaler » rouvre le formulaire : il dit que c'est déjà fait, sans champ ni bouton.
        $form = $this->api($author)->getJson('/api/v1/forms/member.report?record='.$reported->getKey())->assertOk()->json('data');
        $this->assertSame([[], true, null], [$form['fields'], $form['submit']['hidden'] ?? false, $form['submit']['endpoint'] ?? null]);
        $this->assertStringStartsWith('Vous avez déjà signalé ce membre.', (string) $form['notice']);
    }

    public function test_the_author_writes_the_team_replies_and_the_handling_is_told_without_the_measure(): void
    {
        Notification::fake();
        [$author, $reported, $team] = $this->members();
        $report = MemberReport::query()->create(['reporter_id' => $author->getKey(), 'reported_id' => $reported->getKey(), 'reason' => MemberReportReasonEnum::BEHAVIOR, 'message' => 'Insultes.']);

        // L'auteur ajoute un fait ; un autre compte ne le peut pas.
        $write = $this->api($author)->getJson('/api/v1/forms/member.report.message?record='.$report->getKey())->assertOk()->json('data');
        $this->assertSame(["Écrire à l'équipe", null], [$write['title'], $write['subtitle']]);
        $this->api($reported)->getJson('/api/v1/forms/member.report.message?record='.$report->getKey())->assertNotFound();
        $this->api($reported)->postJson("/api/v1/member-reports/{$report->getKey()}/messages", ['message' => 'Faux.'])->assertNotFound();
        $this->api($author)->postJson("/api/v1/member-reports/{$report->getKey()}/messages", ['message' => 'Il recommence.'])->assertNoContent();

        // Le back-office : l'historique, la réponse signée « Stay », puis « Marquer traité ».
        $this->backOffice(PermissionEnum::VIEW_USERS, PermissionEnum::UPDATE_USERS);
        Livewire::test(ViewMemberReport::class, ['record' => $report->getKey()])
            ->assertActionExists('messages')
            // Le message de l'auteur n'est pas lu : « Membre signaleur (1) », pas le total échangé.
            ->assertActionHasLabel('messages', 'Membre signaleur (1)')
            ->callAction('messages', data: ['reply' => 'Merci, nous regardons.'])
            ->assertActionHasLabel('messages', 'Membre signaleur')
            ->callAction('handle', data: ['action' => 'warning', 'note' => 'Averti.']);

        $history = $this->api($author)->getJson('/api/v1/conversations/'.$report->conversationFor()->uuid)->assertOk()->json('data.history');
        $this->assertSame(['Il recommence.', 'Merci, nous regardons.', "L'équipe a examiné votre signalement et pris les mesures nécessaires. Merci de nous avoir aidés."], array_column(array_slice($history, 1), 'message'));
        $this->assertSame(['Stay', 'Stay'], [$history[2]['actor']['name'], $history[3]['actor']['name']]);
        $this->assertSame('Traité', $this->api($author)->getJson('/api/v1/conversations/'.$report->conversationFor()->uuid)->json('data.tag.label'));
        // La mesure prise n'est jamais dite.
        $this->assertStringNotContainsString('Avertissement', json_encode($history, JSON_UNESCAPED_UNICODE));
        Notification::assertSentToTimes($author, MemberReportUpdated::class, 2);
        Notification::assertNotSentTo($reported, MemberReportUpdated::class);

        // Un message sur un signalement traité le remet à traiter ; la mesure prise reste.
        $this->api($author)->postJson("/api/v1/member-reports/{$report->getKey()}/messages", ['message' => 'Toujours.'])->assertNoContent();
        $report->refresh();
        $this->assertNull($report->handled_at);
        $this->assertSame('warning', $report->action?->value);
    }

    public function test_opening_the_messages_in_the_back_office_marks_them_read_for_the_member(): void
    {
        Notification::fake();
        [$author, $reported, $team] = $this->members();
        $report = MemberReport::query()->create(['reporter_id' => $author->getKey(), 'reported_id' => $reported->getKey(), 'reason' => MemberReportReasonEnum::BEHAVIOR, 'message' => 'Insultes.']);
        $write = fn (string $text) => $this->api($author)->postJson("/api/v1/member-reports/{$report->getKey()}/messages", ['message' => $text])->assertNoContent();
        $deliveries = fn (): array => array_column($this->api($author)->getJson('/api/v1/conversations/'.$report->conversationFor()->uuid)->assertOk()->json('data.history'), 'delivery');
        $write('Il recommence.');
        $this->assertSame(['sent', 'sent'], $deliveries());

        // Voir la page du signalement ne suffit pas ; ouvrir « Messages », sans répondre, oui.
        $this->backOffice(PermissionEnum::VIEW_USERS, PermissionEnum::UPDATE_USERS);
        $page = Livewire::test(ViewMemberReport::class, ['record' => $report->getKey()]);
        $this->assertSame(['sent', 'sent'], $deliveries());
        $this->backOffice(PermissionEnum::VIEW_USERS, PermissionEnum::UPDATE_USERS);
        $page->mountAction('messages');
        $this->assertSame(['read', 'read'], $deliveries());
        $this->assertSame(0, $report->conversationFor()->participants()->whereKey($team->getKey())->sole()->pivot->unread_count);

        // Un message venu après n'est pas lu, jusqu'au traitement du signalement.
        $this->travel(1)->minutes();
        $write('Encore lui.');
        $this->assertSame(['read', 'read', 'sent'], $deliveries());
        $this->backOffice(PermissionEnum::VIEW_USERS, PermissionEnum::UPDATE_USERS);
        Livewire::test(ViewMemberReport::class, ['record' => $report->getKey()])->callAction('handle', data: ['action' => 'warning', 'note' => 'Averti.']);
        $this->assertSame(['read', 'read', 'read', null], $deliveries());
    }

    public function test_my_reports_appear_under_privacy_once_there_is_one(): void
    {
        [$author, $reported] = $this->members();
        $privacy = fn (): array => array_column($this->api($author)->getJson('/api/v1/auth/me/menu/privacy')->assertOk()->json('data'), 'key');
        $this->assertNotContains('reports', $privacy());

        $report = MemberReport::query()->create(['reporter_id' => $author->getKey(), 'reported_id' => $reported->getKey(), 'reason' => MemberReportReasonEnum::OTHER, 'message' => 'Bizarre.']);
        $this->assertContains('reports', $privacy());

        // Une ligne : le membre, le motif, « En cours », vers son fil (ouvert pour un signalement d'avant le suivi).
        $list = $this->api($author)->getJson('/api/v1/lists/auth.reports')->assertOk()->json('data');
        $items = $list['items'];
        // En titre, leur nombre ; la photo du membre, sinon l'icône d'utilisateur.
        $this->assertSame(['1 signalement', ''], [$list['heading']['title'] ?? null, $items[0]['initials'] ?? null]);
        $this->assertCount(1, $items);
        $conversation = Conversation::query()->where('topic', MemberReport::TOPIC)->sole();
        $this->assertSame([(string) $reported->display_name, 'En cours', '/conversations/'.$conversation->uuid], [$items[0]['title'], $items[0]['tag']['label'], $items[0]['link']]);
        $this->assertStringStartsWith('Autre · ', $items[0]['subtitle']);
        // Personne d'autre ne voit ses signalements.
        $this->assertCount(0, $this->api($reported)->getJson('/api/v1/lists/auth.reports')->assertOk()->json('data.items'));
        $this->assertSame(1, $report->conversationFor()->messages()->count());
    }

    public function test_messages_filter_on_reports_and_their_status(): void
    {
        [$author, $reported] = $this->members();
        $report = MemberReport::query()->create(['reporter_id' => $author->getKey(), 'reported_id' => $reported->getKey(), 'reason' => MemberReportReasonEnum::FRAUD, 'message' => 'Arnaque.']);
        $uuid = $report->conversationFor()->uuid;
        $cards = fn (string $query): array => array_column($this->api($author)->getJson('/api/v1/lists/conversations'.$query)->assertOk()->json('data.items'), 'id');

        // « Concerne » propose « Signalements », et son statut quand il est choisi.
        $filters = collect($this->api($author)->getJson('/api/v1/lists/conversations')->assertOk()->json('data.filters'));
        $this->assertSame('Signalements', $filters->firstWhere('name', 'about')['options'][array_search('reports', array_column($filters->firstWhere('name', 'about')['options'], 'value'), true)]['label']);
        $this->assertNotNull($filters->firstWhere('name', 'status_report'));

        $this->assertSame([$uuid], $cards('?filter[about]=reports'));
        $this->assertSame([$uuid], $cards('?filter[about]=reports&filter[status_report][]=pending'));
        $this->assertSame([], $cards('?filter[about]=reports&filter[status_report][]=handled'));
        $report->forceFill(['handled_at' => now()])->save();
        $this->assertSame([$uuid], $cards('?filter[about]=reports&filter[status_report][]=handled'));
        $this->assertSame([], $cards('?filter[about]=offers'));
    }
}
