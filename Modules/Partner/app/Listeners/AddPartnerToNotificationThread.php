<?php

namespace Modules\Partner\Listeners;

use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Models\ConversationMessage;
use Modules\Notification\Events\NotificationThreadSerializing;
use Modules\Notification\Support\ActorData;
use Modules\Notification\Support\StatusBox;
use Modules\Partner\Enums\PartnerStatusEnum;
use Modules\Partner\Forms\PartnerInvitationAnswerForm;
use Modules\Partner\Forms\PartnerInvitationDeclineForm;
use Modules\Partner\Models\Partner;
use Modules\Partner\Models\PartnerInvitation;
use Modules\Partner\Notifications\PartnerInvitationReceived;
use Modules\Partner\Notifications\PartnerMessageReceived;
use Modules\Partner\Notifications\PartnerNotificationFilter;

/**
 * Sur la page d'une notification du fil d'un partenaire (`partner:group:5`), l'en-tête du partenaire (décisions
 * 2026-11-26-booking-summary et 2026-11-26-entete-partenaire) : son nom, en lien vers sa page (décision 2026-11-26-entete-partenaire-sans-slogan). Un
 * partenaire introuvable : aucun en-tête, le texte de la notification à la place. Sous l'en-tête, ses dernières
 * modifications (décision 2026-11-26-partenaire-dernieres-modifications).
 */
final class AddPartnerToNotificationThread
{
    public function handle(NotificationThreadSerializing $event): void
    {
        $prefix = PartnerNotificationFilter::partnerThreadPrefix();
        if (! str_starts_with($event->thread, $prefix)) {
            return;
        }

        $id = Str::after($event->thread, $prefix);
        $partner = ctype_digit($id) ? Partner::query()->find((int) $id) : null;
        if (! $partner instanceof Partner) {
            return;
        }

        $this->teamAsAdministrator($event);

        $locale = app()->getLocale();
        $name = (string) $partner->getTranslation('name', $locale);
        if ($name === '') {
            return;
        }

        // « Écrire » à la place de « Mes partenaires », pour un membre qui peut écrire aux autres (décision
        // 2026-11-27-partenaire-messages) : le formulaire de message, dans un panneau de l'app.
        $reader = request()->user();
        if ($reader instanceof User && Gate::forUser($reader)->allows('message', $partner)) {
            $event->data['link'] = PartnerMessageReceived::writeLink((int) $partner->getKey());
            $event->data['link_label'] = (string) __('partner::partner.message.write');
        }

        // Le menu ⋮ : « Info » seul, la fiche du partenaire dans un panneau (décision 2026-11-27-info-partenaire-en-panneau) ;
        // « Membres » et « Historique » sont sur la page du partenaire (décision 2026-12-05-fil-partenaire-menu-info).
        $event->data['menu'] = array_values(array_map(
            fn (array $entry): array => [...$entry, 'key' => 'partner', 'record' => (string) $partner->getKey()],
            array_filter($event->data['menu'] ?? [], fn (array $entry): bool => $entry['key'] === 'info'),
        ));

        // Pour ses comptes, la page de ses messages est sa page de gestion (décision 2026-12-03-partenaire-page-de-gestion) :
        // son statut sous le titre. Pas de « Modifier » : il est sur la carte de « Mes partenaires » (décision
        // 2026-12-03-messages-sans-modifier).
        $account = $reader instanceof User && $partner->isAdministeredBy($reader->getKey());

        // Son nom seul, sans slogan (décision 2026-11-26-entete-partenaire-sans-slogan).
        // Pour ses comptes, son statut sous le titre de la barre du haut, à la place de l'encadré (décision
        // 2026-12-03-statut-sous-le-titre) : « En ligne jusqu'au 23 févr. 2027 », « En ligne, expire dans 5 jours ».
        $event->data['heading'] = [
            'title' => $name,
            'subtitle' => null,
            'link' => '/partners/'.$partner->getKey(),
        ];
        // Sous le titre de la barre, le type suivi de « Validation » (« Partenaire · Validation »), comme « Abonnement ·
        // 12 mois » dans le fil d'abonnement (décision 2026-12-05-fil-partenaire-sous-titre).
        $event->data['type_label'] = trim(((string) ($event->data['type_label'] ?? __('partner::partner.notify.filter_type'))).' · '.__('partner::partner.space.validation'));
        // L'invitation à le rejoindre (décision 2026-12-05-invitations-partenaire), lue par l'invité seul : « Partenaire ·
        // Invitation », son statut en tête, et tant qu'elle attend, « Accepter » et « Refuser » en bas ; ni « Écrire », ni
        // « Info » pour qui n'est pas encore membre.
        if ($event->notification->getAttribute('type') === PartnerInvitationReceived::class) {
            $this->invitation($event, $reader, $account);

            return;
        }

        // Pour ses comptes, le statut de sa validation (décision 2026-12-05-fil-partenaire-statut-validation), en tête,
        // comme celui d'une demande ou d'un abonnement (décision 2026-12-05-statut-notification-partout).
        if ($account) {
            $event->data['boxes'] = StatusBox::prepend($partner->statusTag(), $event->data['boxes'] ?? []);
        }
    }

    /** La page d'une invitation à rejoindre le partenaire, pour son destinataire. */
    private function invitation(NotificationThreadSerializing $event, mixed $reader, bool $member): void
    {
        $event->data['type_label'] = trim(((string) __('partner::partner.notify.filter_type')).' · '.__('partner::partner.invitation.title'));
        // « Info » pour voir le partenaire avant de répondre (décision 2026-12-05-invitation-texte-court-info), s'il peut voir
        // sa fiche (publié, ou déjà membre) ; sinon aucun menu.
        $partner = Partner::query()->find(((array) $event->notification->data)['partner_id'] ?? 0);
        if (! $member && ! ($partner instanceof Partner && Gate::forUser($reader instanceof User ? $reader : null)->allows('view', $partner))) {
            $event->data['menu'] = [];
        }
        $invitation = PartnerInvitation::query()->find(((array) $event->notification->data)['invitation_id'] ?? 0);
        if (! $invitation instanceof PartnerInvitation) {
            return;
        }
        $event->data['boxes'] = StatusBox::prepend($invitation->statusTag(), $event->data['boxes'] ?? []);
        if ($reader instanceof User && $invitation->user_id === $reader->getKey() && $invitation->isOpen()) {
            $event->data['link'] = '/profile/'.PartnerInvitationAnswerForm::name().'?record='.$invitation->getKey();
            $event->data['link_label'] = (string) __('partner::partner.invitation.accept');
            $event->data['secondary_link'] = '/profile/'.PartnerInvitationDeclineForm::name().'?record='.$invitation->getKey();
            $event->data['secondary_link_label'] = (string) __('partner::partner.invitation.decline');
        }
    }

    /**
     * Les étapes de l'équipe (« Partenaire accepté », « Partenaire refusé », un ajout ou une modification au back-office)
     * n'ont pas d'auteur enregistré : « Administrateur » en tête de leur bulle (décision 2026-12-05-fil-equipe-administrateur).
     */
    private function teamAsAdministrator(NotificationThreadSerializing $event): void
    {
        $history = $event->data['history'] ?? [];
        $authorless = array_values(array_filter(array_map(fn (array $step): ?string => $step['actor'] === null ? $step['id'] : null, $history)));
        if ($authorless === []) {
            return;
        }
        // Dans une conversation, l'id d'une étape est celui de sa ligne de `conversation_messages` : une étape sans auteur
        // de la conversation de validation vient de l'équipe (chantier 2026-12-08-conversations) ; sinon, l'ancienne
        // notification de statut.
        $team = [
            ...ConversationMessage::query()->whereKey(array_filter($authorless, 'ctype_digit'))->whereIn('event', [...array_map(fn (PartnerStatusEnum $status): string => $status->value, PartnerStatusEnum::cases()), 'team_created', 'team_updated'])->whereNull('user_id')
                ->whereHas('conversation', fn ($conversation) => $conversation->where('topic', Conversation::TOPIC_VALIDATION))
                ->pluck('id')->map(fn (int $id): string => (string) $id)->all(),
            ...DatabaseNotification::query()->whereKey(array_filter($authorless, fn (string $id): bool => ! ctype_digit($id)))->whereIn('type', PartnerStatusEnum::notifications())->whereNull('user_id')->pluck('id')->all(),
        ];
        if ($team === []) {
            return;
        }

        $event->data['history'] = array_map(
            fn (array $step): array => in_array($step['id'], $team, true) ? [...$step, 'actor' => ActorData::administrator()] : $step,
            $history,
        );
    }
}
