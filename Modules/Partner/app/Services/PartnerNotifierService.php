<?php

namespace Modules\Partner\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Notification;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Models\ConversationMessage;
use Modules\Conversation\Services\ConversationService;
use Modules\Conversation\Services\MessageService;
use Modules\Partner\Enums\PartnerStatusEnum;
use Modules\Partner\Models\Partner;
use Modules\Partner\Notifications\PartnerMemberDeclined;
use Modules\Partner\Notifications\PartnerMemberJoined;
use Modules\Partner\Notifications\PartnerNotification;

/**
 * Les notifications d'un partenaire, une classe par statut, dans son fil partagé par tous ses comptes (décisions
 * 2026-11-24-partenaire-notification-par-statut et 2026-11-24-notifications-fil-de-groupe). Une seule par action dans
 * l'onglet :
 * - un ajout ou une modification depuis l'app : au compte du back-office choisi sur la page Application
 *   (`Setting::partnerNotifyUser()`, décision 2026-11-24-partenaire-compte-prevenu) ;
 * - une action au back-office (statut, ajout, modification) : à l'auteur de la dernière demande depuis l'app.
 * Ses administrateurs (`is_admin`) en reçoivent aussi l'e-mail et le SMS, sans notification dans l'onglet : ils la
 * lisent dans son fil (décision 2026-11-24-partenaire-admins-email-sms). Celui qui agit ne reçoit rien.
 */
class PartnerNotifierService
{
    /**
     * Son statut a changé au back-office : l'auteur de la demande est prévenu, ses administrateurs par e-mail et SMS.
     * Pas pour le passage en validation : il vient d'une action depuis l'app, que `submitted()` annonce déjà.
     */
    public function statusChanged(Partner $partner, int|string|null $actorId): void
    {
        if ($partner->status === PartnerStatusEnum::PENDING) {
            return;
        }

        $author = $this->author($partner);
        $this->step($partner, $actorId, $partner->status->value, null, [$author]);
        $this->send($partner, $author, $actorId, fn (): PartnerNotification => PartnerNotification::for($partner, $partner->status));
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
        foreach (array_filter([Setting::partnerNotifyUser(), $actorId === null ? null : User::query()->find($actorId)]) as $reader) {
            if ($conversation !== null) {
                app(MessageService::class)->markRead($conversation, $reader);
            }
        }
    }

    /**
     * Il a été ajouté (`$created`) ou modifié au back-office par `$actorId`, sans changement de statut : l'auteur de la
     * demande est prévenu (« … modifié par l'équipe »), ses administrateurs par e-mail et SMS.
     */
    public function edited(Partner $partner, int|string|null $actorId, bool $created): void
    {
        $action = $created ? PartnerNotification::CREATED : PartnerNotification::UPDATED;
        $author = $this->author($partner);
        $this->step($partner, $actorId, 'team_'.$action, null, [$author]);
        $this->send($partner, $author, $actorId, fn (): PartnerNotification => PartnerNotification::for($partner, $partner->status, $action));
    }

    /**
     * Il a été ajouté ou modifié depuis l'app par `$actorId` et attend la validation : le compte du back-office choisi
     * sur la page Application est prévenu (sans compte choisi, personne), ses administrateurs par e-mail et SMS.
     *
     * @param  list<array{field: string, old: string, new: string}>  $changes  les champs modifiés (décision 2026-11-26-partenaire-modifications)
     */
    public function submitted(Partner $partner, int|string $actorId, bool $created, array $changes = []): void
    {
        $actor = User::query()->find($actorId);
        $actorName = (string) $actor?->full_name;
        $action = $created ? PartnerNotification::CREATED : PartnerNotification::UPDATED;

        $this->step($partner, $actorId, 'submitted_'.$action, null, [Setting::partnerNotifyUser()], $changes === [] ? null : ['changes' => $changes]);
        // La notification de son statut : en validation pour un ajout, l'actuel pour une modification (décision
        // 2026-11-24-partenaire-modification-sans-validation).
        $this->send($partner, Setting::partnerNotifyUser(), $actorId, fn (): PartnerNotification => PartnerNotification::for($partner, $partner->status, $action, $actorId, $actorName, $changes));
    }

    /**
     * Un message de `$sender` dans le fil du partenaire (décision 2026-11-27-partenaire-messages) : comme ses autres
     * notifications, une seule dans l'onglet, à un membre qui n'est pas l'auteur (l'auteur de la dernière action depuis
     * l'app s'il est membre et n'écrit pas, sinon le premier membre rattaché, administrateurs d'abord) ; les autres
     * membres n'ont ni e-mail ni SMS, ils le lisent dans le fil (décision 2026-11-27-partenaire-message-sans-relais). Sans autre membre, le message est gardé chez son auteur, déjà lu, pour rester
     * dans le fil (décision 2026-11-27-partenaire-message-seul).
     */
    public function message(Partner $partner, User $sender, string $text): void
    {
        $members = $partner->users()->whereKeyNot($sender->getKey())->orderByPivot('is_admin', 'desc')->orderBy('users.id')->get();
        $author = $this->author($partner);
        $recipient = $author !== null && $members->contains(fn (User $member): bool => (string) $member->getKey() === (string) $author->getKey())
            ? $author
            : $members->first();
        // Dans sa conversation de validation, une seule ligne ; le destinataire prévenu par e-mail ou SMS (chantier
        // 2026-12-08-conversations).
        // Au destinataire seulement, ni e-mail ni SMS aux autres membres (décision 2026-11-27-partenaire-message-sans-relais) ;
        // seul membre, rien à prévenir : son message reste dans la conversation (décision 2026-11-27-partenaire-message-seul).
        app(MessageService::class)->send($this->conversation($partner), $sender, $text, $recipient === null ? [] : [$recipient]);
    }

    /**
     * Une réponse de l'équipe depuis le back-office, dans sa conversation de validation, à tous ses membres ; signée « Stay »
     * dans le fil, comme tout compte du back-office (« pareil pour tous les autres comme validation partenaire »).
     */
    public function teamMessage(Partner $partner, User $staff, string $text): void
    {
        app(MessageService::class)->send($this->conversation($partner), $staff, $text, $partner->users()->get());
    }

    /** Sa conversation de validation, ouverte au premier besoin. */
    public function validationConversation(Partner $partner): Conversation
    {
        return $this->conversation($partner);
    }

    /**
     * `$member` a accepté une invitation (décision 2026-12-05-invitation-acceptee-administrateurs) : une notification dans
     * le fil, dans l'onglet de l'administrateur qui l'a invité (s'il l'est encore, sinon du premier administrateur), par
     * e-mail et SMS seulement pour les autres administrateurs ; jamais au nouveau membre, qui en est l'auteur.
     */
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
     * Une réponse à une invitation : l'étape dans le fil, de la part de l'invité, lue par tous les membres, non lue chez
     * celui qui l'a invité (sinon le premier administrateur) ; l'alerte à lui seul.
     *
     * @param  class-string<PartnerMemberJoined>  $notification
     */
    private function invitationAnswered(Partner $partner, User $invitee, int|string|null $inviterId, string $event, string $notification): void
    {
        $admins = $partner->users()->wherePivot('is_admin', true)->whereKeyNot($invitee->getKey())->orderBy('users.id')->get();
        $recipient = $admins->first(fn (User $admin): bool => (string) $admin->getKey() === (string) $inviterId) ?? $admins->first();
        if ($recipient === null) {
            return;
        }

        $inviter = $inviterId === null ? null : User::query()->find($inviterId);
        // L'étape, lue par tous les membres avec sa phrase ; non lue chez son destinataire.
        $this->step($partner, $invitee->getKey(), $event, null, [$recipient], ['member_id' => (int) $invitee->getKey(), 'inviter_id' => $inviterId === null ? null : (int) $inviterId]);
        // L'alerte : à celui qui l'a invité seulement (le premier administrateur s'il ne l'est plus) (décision
        // 2026-12-13-nouveau-membre-dans-le-fil).
        $recipient->notify(new $notification($partner, $invitee, $inviter));
    }

    /**
     * Un partenaire sans fil (créé ou complété au back-office) en reçoit un : la notification de son statut, dans l'onglet
     * seulement (ni e-mail ni SMS), à son premier compte, administrateurs d'abord. Toucher sa carte de « Mes partenaires »
     * ouvre alors toujours la page de ses messages, sa page de gestion (décision 2026-12-03-partenaire-fil-des-le-depart).
     * Déjà un fil, ou aucun compte : rien. `$read` : déjà lue (rattrapage des anciens, sans pastille).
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

        // Sa conversation de validation, ouverte par son statut, sans alerte (chantier 2026-12-08-conversations, décision
        // 2026-12-09-contrat-sans-notifications). En validation, c'est sa demande : son premier membre l'a faite, l'équipe la
        // reçoit (décision 2026-12-09-validation-par-le-membre) ; un statut décidé par l'équipe (accepté, refusé…) n'a pas
        // d'auteur (« Administrateur ») et va à ce membre.
        if ($partner->status === PartnerStatusEnum::PENDING) {
            $this->step($partner, $member->getKey(), $partner->status->value, null, [Setting::partnerNotifyUser()]);
        } else {
            $this->step($partner, null, $partner->status->value, null, [$member]);
        }
        if ($read) {
            foreach (array_filter([$member, Setting::partnerNotifyUser()]) as $reader) {
                app(MessageService::class)->markRead($this->conversation($partner), $reader);
            }
        }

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
     * membre qui rejoint (`member_joined`) ou un invité qui refuse (`member_declined`). Une non lue pour le destinataire d'aujourd'hui seulement.
     *
     * @param  list<User|null>  $recipients
     * @param  array<string, mixed>|null  $data
     */
    private function step(Partner $partner, int|string|null $actorId, string $event, ?string $body, array $recipients, ?array $data = null): void
    {
        $actor = $actorId === null ? null : User::query()->find($actorId);
        $recipients = array_values(array_filter($recipients, fn (?User $recipient): bool => $recipient !== null && (string) $recipient->getKey() !== (string) $actorId));
        app(MessageService::class)->record($this->conversation($partner), $actor, $event, $body, $data, $recipients);
    }

    /**
     * `$recipient` et chaque administrateur du partenaire reçoivent l'alerte par leurs canaux (décision
     * 2026-12-09-contrat-sans-notifications) ; pas celui qui agit ; un administrateur déjà destinataire ne la reçoit pas
     * deux fois.
     *
     * @param  callable(): PartnerNotification  $notification  l'alerte
     */
    private function send(Partner $partner, ?User $recipient, int|string|null $actorId, callable $notification): void
    {
        $skip = array_values(array_filter([$actorId === null ? null : (string) $actorId, $recipient === null ? null : (string) $recipient->getKey()]));
        $this->notifyRecipient($recipient, $actorId, $notification());

        $admins = $partner->users()->wherePivot('is_admin', true)->get()
            ->reject(fn (User $admin): bool => in_array((string) $admin->getKey(), $skip, true));
        if ($admins->isNotEmpty()) {
            Notification::send($admins, $notification());
        }
    }

    /** `$recipient` reçoit `$notification`, sauf s'il n'y en a pas ou s'il est celui qui agit. */
    private function notifyRecipient(?User $recipient, int|string|null $actorId, PartnerNotification $notification): void
    {
        if ($recipient === null) {
            return;
        }
        if ((string) $recipient->getKey() === (string) $actorId) {
            return;
        }

        $recipient->notify($notification);
    }

    /**
     * L'auteur de la dernière action depuis l'app, ajout ou modification (`user_id` de la dernière notification de son
     * fil qui en a un : les actions de l'équipe n'en ont pas) ; `null` sans action depuis l'app.
     */
    private function author(Partner $partner): ?User
    {
        // La dernière ligne de sa conversation de validation écrite par l'un de ses comptes (chantier 2026-12-08-conversations).
        $authorId = $partner->conversation(Conversation::TOPIC_VALIDATION)?->messages()
            ->reorder()
            ->whereIn('user_id', $partner->users()->select('users.id'))
            // Une action depuis l'app : un message ou une demande ; pas un statut ni une modification de l'équipe.
            ->where(fn ($fromApp) => $fromApp->where('type', ConversationMessage::TYPE_MESSAGE)->orWhere('event', 'like', 'submitted_%'))
            ->latest('created_at')
            ->latest('id')
            ->value('user_id');

        return $authorId === null ? null : User::query()->find($authorId);
    }
}
