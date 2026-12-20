<?php

namespace Modules\Auth\Tests\Feature\Filament;

use Livewire\Livewire;
use Modules\Auth\Enums\MemberReportReasonEnum;
use Modules\Auth\Enums\PermissionEnum;
use Modules\Auth\Filament\Resources\MemberReportResource;
use Modules\Auth\Filament\Resources\MemberReportResource\Pages\ReadReportedConversation;
use Modules\Auth\Filament\Resources\MemberReportResource\Pages\ViewMemberReport;
use Modules\Auth\Filament\Resources\MemberReportResource\RelationManagers\ConversationsRelationManager;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Models\ConversationMessage;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferQuestion;

/**
 * Lire au back-office les conversations entre un membre signalé et l'auteur du signalement (contrat
 * 2026-12-20-conversations-signalees) : depuis le signalement, avec une permission à part, en lecture seule, chaque
 * lecture enregistrée.
 */
class ReportedConversationTest extends AuthFilamentTestCase
{
    /** @return array{0: MemberReport, 1: Conversation, 2: Conversation} le signalement, leur conversation, une autre du membre signalé */
    private function scene(): array
    {
        // Une demande de séjour : l'auteur du signalement est le client, le membre signalé l'annonceur.
        $booking = Booking::factory()->create();
        $reporter = $booking->user;
        $reported = $booking->offer->user;
        $between = Conversation::factory()->create(['subject_type' => Conversation::typeOf(Booking::class), 'subject_id' => $booking->getKey(), 'last_message_at' => now()]);
        $between->participants()->attach([$reporter->getKey() => ['role' => 'member', 'unread_count' => 1], $reported->getKey() => ['role' => 'owner', 'unread_count' => 0]]);
        ConversationMessage::factory()->for($between)->create(['user_id' => $reported->getKey(), 'body' => 'Payez-moi hors de l\'app.']);
        ConversationMessage::factory()->for($between)->create(['user_id' => $reporter->getKey(), 'body' => 'Non merci.']);
        // Une conversation du membre signalé avec quelqu'un d'autre : elle ne se lit pas depuis ce signalement.
        $other = Booking::factory()->create();
        $elsewhere = Conversation::factory()->create(['subject_type' => Conversation::typeOf(Booking::class), 'subject_id' => $other->getKey()]);
        $elsewhere->participants()->attach([$other->user_id => ['role' => 'member'], $reported->getKey() => ['role' => 'owner']]);
        ConversationMessage::factory()->for($elsewhere)->create(['user_id' => $other->user_id, 'body' => 'Message privé d\'un autre membre.']);

        $report = MemberReport::query()->create(['reporter_id' => $reporter->getKey(), 'reported_id' => $reported->getKey(), 'reason' => MemberReportReasonEnum::FRAUD, 'message' => 'Paiement hors de l\'app.']);

        return [$report, $between, $elsewhere];
    }

    public function test_without_the_permission_the_conversations_are_neither_listed_nor_readable(): void
    {
        [$report, $between] = $this->scene();
        $this->actingAsUserWith(PermissionEnum::VIEW_USERS, PermissionEnum::UPDATE_USERS);

        Livewire::test(ViewMemberReport::class, ['record' => $report->getKey()])->assertOk();
        $this->get(MemberReportResource::getUrl('conversation', ['record' => $report, 'conversation' => $between->uuid]))->assertForbidden();
        $this->assertSame(0, $report->conversationReads()->count());
        $this->assertFalse(ConversationsRelationManager::canViewForRecord($report, ViewMemberReport::class));
    }

    public function test_with_the_permission_their_conversation_is_read_only_and_each_reading_is_recorded(): void
    {
        [$report, $between, $elsewhere] = $this->scene();
        $reader = $this->actingAsUserWith(PermissionEnum::VIEW_USERS, PermissionEnum::VIEW_REPORTED_CONVERSATIONS);
        $url = MemberReportResource::getUrl('conversation', ['record' => $report, 'conversation' => $between->uuid]);

        // L'onglet « Conversations » du signalement : leur conversation seulement, la ligne vers sa page de lecture.
        $this->assertEquals([$between->getKey()], $report->conversationsBetween()->modelKeys());
        $tab = fn () => Livewire::test(ConversationsRelationManager::class, ['ownerRecord' => $report, 'pageClass' => ViewMemberReport::class]);
        $tab()->assertOk()->assertCanSeeTableRecords([$between])->assertCanNotSeeTableRecords([$elsewhere])->assertSee($url);

        // La page : les messages, sans rien pour écrire.
        $this->get($url)->assertOk()->assertSee('Payez-moi hors de l&#039;app.', false)->assertSee('Non merci.')->assertDontSee('Message privé');
        // La lecture enregistrée, visible sur le signalement.
        $read = $report->conversationReads()->sole();
        $this->assertSame([$between->getKey(), $reader->getKey()], [$read->conversation_id, $read->reader_id]);
        // Dans l'onglet : qui l'a lue, quand, combien de fois.
        $tab()->assertSee($reader->display_name)->assertSee('(1)');

        // Rien ne change pour les membres : ni lu, ni message.
        $this->assertSame(1, (int) $between->participants()->whereKey($report->reporter_id)->sole()->pivot->unread_count);
        $this->assertSame(2, $between->messages()->count());

        // Une conversation qui n'est pas entre eux : introuvable, même en changeant l'adresse.
        $this->get(MemberReportResource::getUrl('conversation', ['record' => $report, 'conversation' => $elsewhere->uuid]))->assertNotFound();
        $this->assertSame(1, $report->conversationReads()->count());
    }

    public function test_their_direct_exchanges_show_first_and_threads_with_the_team_behind_a_filter(): void
    {
        [$report, $between] = $this->scene();
        $this->actingAsUserWith(PermissionEnum::VIEW_USERS, PermissionEnum::VIEW_REPORTED_CONVERSATIONS);
        // Une question sur une annonce du membre signalé, posée par l'auteur du signalement : un échange direct.
        $offer = Offer::factory()->create(['user_id' => $report->reported_id]);
        $question = OfferQuestion::query()->create(['offer_id' => $offer->getKey(), 'user_id' => $report->reporter_id]);
        $asked = Conversation::factory()->create(['subject_type' => Conversation::typeOf(OfferQuestion::class), 'subject_id' => $question->getKey(), 'topic' => 'question']);
        $asked->participants()->attach([$report->reporter_id => ['role' => 'member'], $report->reported_id => ['role' => 'owner']]);
        // Un fil avec l'équipe Stay où les deux membres sont présents (partenaire qu'ils administrent ensemble).
        $withTeam = Conversation::factory()->create(['subject_type' => Conversation::typeOf(Booking::class), 'subject_id' => $between->subject_id, 'topic' => 'validation']);
        $withTeam->participants()->attach([User::factory()->create()->getKey() => ['role' => 'team'], $report->reporter_id => ['role' => 'admin'], $report->reported_id => ['role' => 'admin']]);

        $tab = Livewire::test(ConversationsRelationManager::class, ['ownerRecord' => $report, 'pageClass' => ViewMemberReport::class]);
        // Par défaut : entre eux seulement, questions comprises.
        $tab->assertCanSeeTableRecords([$between, $asked])->assertCanNotSeeTableRecords([$withTeam]);
        $tab->filterTable('with', 'team')->assertCanSeeTableRecords([$withTeam])->assertCanNotSeeTableRecords([$between, $asked]);
        $tab->filterTable('with', null)->assertCanSeeTableRecords([$between, $asked, $withTeam]);
        // Un fil avec l'équipe reste lisible depuis le signalement.
        $this->get(MemberReportResource::getUrl('conversation', ['record' => $report, 'conversation' => $withTeam->uuid]))->assertOk();
    }

    public function test_no_conversation_between_them_says_so(): void
    {
        $this->actingAsUserWith(PermissionEnum::VIEW_USERS, PermissionEnum::VIEW_REPORTED_CONVERSATIONS);
        $report = MemberReport::query()->create(['reporter_id' => User::factory()->create()->getKey(), 'reported_id' => User::factory()->create()->getKey(), 'reason' => MemberReportReasonEnum::BEHAVIOR]);

        Livewire::test(ConversationsRelationManager::class, ['ownerRecord' => $report, 'pageClass' => ViewMemberReport::class])->assertSee('Aucune conversation entre eux.');
    }

    public function test_the_super_admin_reads_them_without_the_permission(): void
    {
        [$report, $between] = $this->scene();
        $this->actingAsSuperAdmin();

        $this->get(MemberReportResource::getUrl('conversation', ['record' => $report, 'conversation' => $between->uuid]))->assertOk()->assertSee('Non merci.');
        $this->assertTrue(ReadReportedConversation::canAccess(['record' => $report]));
    }
}
