<?php

namespace Modules\Partner\Services;

use App\Models\Setting;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Services\ConversationService;
use Modules\Conversation\Services\MessageService;
use Modules\Partner\Enums\PartnerStatusEnum;
use Modules\Partner\Models\Partner;
use Modules\Partner\Notifications\PartnerMemberDeclined;
use Modules\Partner\Notifications\PartnerMemberJoined;
use Modules\Partner\Notifications\PartnerNotification;

/**
 * Ce qui s'ajoute au fil de validation d'un partenaire, message ou étape, avertit tous ceux qui le lisent (décision
 * 2026-12-23-tout-lecteur-du-fil-averti) : tous ses membres, sauf celui qui agit, non lu et par e-mail et SMS selon leurs
 * canaux ; un compte suspendu, dans son fil seulement. Ce qui vient de l'app (un message, un ajout, une modification) avertit aussi le compte du back-office de
 * son pays, choisi sur la page Application (`Setting::partnerNotifyUser()`, décision 2026-11-24-partenaire-compte-prevenu).
 */
class PartnerNotifierService
{
    /**
     * Son statut a changé au back-office : tous ses membres sont prévenus.
     * Pas pour le passage en validation : il vient d'une action depuis l'app, que `submitted()` annonce déjà.
     */
    public function statusChanged(Partner $partner, int|string|null $actorId): void
    {
        if ($partner->status === PartnerStatusEnum::PENDING) {
            return;
        }

        $readers = $this->readers($partner, $actorId);
        $this->step($partner, $actorId, $partner->status->value, null, $readers);
        $this->alert($readers, PartnerNotification::for($partner, $partner->status));
        $this->markRequestsRead($partner, $actorId);
    }

    /**
     * Traitée au back-office (validée ou refusée), la demande est lue (décision 2026-12-05-validation-demande-lue) : sa
     * conversation de validation, chez le compte prévenu des demandes (`Setting::partnerNotifyUser()`) et chez celui qui
     * l'a traitée (décision 2026-12-09-contrat-sans-notifications).
     */
    private function markRequestsRead(Partner $partner, int|string|null $actorId): void
    {
        $conversation = $partner->conversation(Conversation::TOPIC_VALIDATION);
        foreach (array_filter([Setting::partnerNotifyUser((int) $partner->country_id), $actorId === null ? null : User::query()->find($actorId)]) as $reader) {
            if ($conversation !== null) {
                app(MessageService::class)->markRead($conversation, $reader);
            }
        }
    }

    /**
     * Il a été ajouté (`$created`) ou modifié au back-office par `$actorId`, sans changement de statut : tous ses
     * membres sont prévenus (« … modifié par l'équipe »).
     */
    public function edited(Partner $partner, int|string|null $actorId, bool $created): void
    {
        $action = $created ? PartnerNotification::CREATED : PartnerNotification::UPDATED;
        $readers = $this->readers($partner, $actorId);
        $this->step($partner, $actorId, 'team_'.$action, null, $readers);
        $this->alert($readers, PartnerNotification::for($partner, $partner->status, $action));
    }

    /**
     * Il a été ajouté ou modifié depuis l'app par `$actorId` et attend la validation : le compte du back-office choisi
     * sur la page Application est prévenu (sans compte choisi, personne), et ses autres membres.
     *
     * @param  list<array{field: string, old: string, new: string}>  $changes  les champs modifiés (décision 2026-11-26-partenaire-modifications)
     */
    public function submitted(Partner $partner, int|string $actorId, bool $created, array $changes = []): void
    {
        $actor = User::query()->find($actorId);
        $actorName = (string) $actor?->full_name;
        $action = $created ? PartnerNotification::CREATED : PartnerNotification::UPDATED;

        $readers = $this->readers($partner, $actorId, team: true);
        $this->step($partner, $actorId, 'submitted_'.$action, null, $readers, $changes === [] ? null : ['changes' => $changes]);
        // La notification de son statut : en validation pour un ajout, l'actuel pour une modification (décision
        // 2026-11-24-partenaire-modification-sans-validation).
        $this->alert($readers, PartnerNotification::for($partner, $partner->status, $action, $actorId, $actorName, $changes));
    }

    /** Un message de `$sender` dans le fil du partenaire : à ses autres membres et à l'équipe. */
    public function message(Partner $partner, User $sender, string $text): void
    {
        $this->write($partner, $sender, $text, $this->readers($partner, $sender->getKey(), team: true));
    }

    /**
     * Une réponse de l'équipe depuis le back-office, dans sa conversation de validation, à tous ses membres ; signée « Stay »
     * dans le fil, comme tout compte du back-office (« pareil pour tous les autres comme validation partenaire »).
     */
    public function teamMessage(Partner $partner, User $staff, string $text): void
    {
        $this->write($partner, $staff, $text, $this->readers($partner, $staff->getKey()));
    }

    /** @param  Collection<int, User>  $readers */
    private function write(Partner $partner, User $sender, string $text, Collection $readers): void
    {
        app(MessageService::class)->send($this->conversation($partner), $sender, $text, $readers, alerted: $readers->filter(fn (User $reader): bool => $reader->hasPage()));
    }

    /**
     * Ceux qui lisent son fil, sauf celui qui agit ; `$team` : le compte de l'équipe aussi.
     *
     * @return Collection<int, User>
     */
    private function readers(Partner $partner, int|string|null $actorId, bool $team = false): Collection
    {
        return $partner->users()->get()->toBase()
            ->concat($team ? array_filter([Setting::partnerNotifyUser((int) $partner->country_id)]) : [])
            ->unique(fn (User $reader): int => (int) $reader->getKey())
            ->reject(fn (User $reader): bool => (string) $reader->getKey() === (string) $actorId)
            ->values();
    }

    /**
     * Par e-mail et SMS, sauf un compte suspendu.
     *
     * @param  Collection<int, User>  $readers
     */
    private function alert(Collection $readers, PartnerNotification|PartnerMemberJoined $notification): void
    {
        Notification::send($readers->filter(fn (User $reader): bool => $reader->hasPage()), $notification);
    }

    /** Sa conversation de validation, ouverte au premier besoin. */
    public function validationConversation(Partner $partner): Conversation
    {
        return $this->conversation($partner);
    }

    /** `$member` a accepté une invitation : tous les autres membres sont prévenus ; `$inviterId`, celui qui l'a invité, est nommé. */
    public function memberJoined(Partner $partner, User $member, int|string|null $inviterId): void
    {
        $this->invitationAnswered($partner, $member, $inviterId, 'member_joined', PartnerMemberJoined::class);
    }

    /** Un invité a refusé : signalé comme une acceptation (décision 2026-12-13-invitation-refusee-signalee). */
    public function memberDeclined(Partner $partner, User $invitee, int|string|null $inviterId): void
    {
        $this->invitationAnswered($partner, $invitee, $inviterId, 'member_declined', PartnerMemberDeclined::class);
    }

    /**
     * Une réponse à une invitation : l'étape dans le fil, de la part de l'invité, à tous les membres.
     *
     * @param  class-string<PartnerMemberJoined>  $notification
     */
    private function invitationAnswered(Partner $partner, User $invitee, int|string|null $inviterId, string $event, string $notification): void
    {
        $readers = $this->readers($partner, $invitee->getKey());
        $inviter = $inviterId === null ? null : User::query()->find($inviterId);
        $this->step($partner, $invitee->getKey(), $event, null, $readers, ['member_id' => (int) $invitee->getKey(), 'inviter_id' => $inviterId === null ? null : (int) $inviterId]);
        $this->alert($readers, new $notification($partner, $invitee, $inviter));
    }

    /**
     * Un partenaire sans fil (créé ou complété au back-office) en reçoit un : l'étape de son statut, qui avertit
     * ceux qui le lisent. Toucher sa carte de « Mes partenaires »
     * ouvre alors toujours la page de ses messages, sa page de gestion (décision 2026-12-03-partenaire-fil-des-le-depart).
     * Déjà un fil, ou aucun compte : rien. `$read` : déjà lue et sans alerte (rattrapage des anciens).
     *
     * @return bool un fil a été ouvert
     */
    public function startThread(Partner $partner, bool $read = false): bool
    {
        // Le fil, c'est sa conversation : ses alertes peuvent avoir été effacées (chantier 2026-12-08-conversations).
        if ($partner->conversation(Conversation::TOPIC_VALIDATION)?->messages()->exists()) {
            return false;
        }
        $member = $partner->users()->orderByPivot('is_admin', 'desc')->orderBy('users.id')->first();
        if (! $member instanceof User) {
            return false;
        }

        // Sa conversation de validation, ouverte par son statut (chantier 2026-12-08-conversations, décision
        // 2026-12-09-contrat-sans-notifications). En validation, c'est sa demande : son premier membre l'a faite, l'équipe la
        // reçoit (décision 2026-12-09-validation-par-le-membre) ; un statut décidé par l'équipe (accepté, refusé…) n'a pas
        // d'auteur (« Administrateur ») et va à tous ses membres.
        if ($partner->status === PartnerStatusEnum::PENDING) {
            $readers = $this->readers($partner, $member->getKey(), team: true);
            $this->step($partner, $member->getKey(), $partner->status->value, null, $readers);
            $notification = PartnerNotification::for($partner, $partner->status, PartnerNotification::CREATED, $member->getKey(), (string) $member->full_name);
        } else {
            $readers = $this->readers($partner, null);
            $this->step($partner, null, $partner->status->value, null, $readers);
            $notification = PartnerNotification::for($partner, $partner->status);
        }
        if (! $read) {
            $this->alert($readers, $notification);

            return true;
        }
        $readers->each(fn (User $reader) => app(MessageService::class)->markRead($this->conversation($partner), $reader));

        return true;
    }

    /** Sa conversation de validation, créée au besoin, ses comptes à jour. */
    private function conversation(Partner $partner): Conversation
    {
        return app(ConversationService::class)->for($partner, Conversation::TOPIC_VALIDATION);
    }

    /**
     * Une étape du partenaire, une fois, dans sa conversation de validation (chantier 2026-12-08-conversations,
     * amendement A) : son statut (`pending`, `published`, `rejected`…), une modification ou un ajout de l'équipe
     * (`team_created`, `team_updated`), depuis l'app (`submitted_created`, `submitted_updated`, ses changements), un
     * membre qui rejoint (`member_joined`) ou un invité qui refuse (`member_declined`). Non lue chez `$readers`.
     *
     * @param  Collection<int, User>  $readers
     * @param  array<string, mixed>|null  $data
     */
    private function step(Partner $partner, int|string|null $actorId, string $event, ?string $body, Collection $readers, ?array $data = null): void
    {
        $actor = $actorId === null ? null : User::query()->find($actorId);
        app(MessageService::class)->record($this->conversation($partner), $actor, $event, $body, $data, $readers);
    }
}
