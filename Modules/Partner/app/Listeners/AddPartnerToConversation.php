<?php

namespace Modules\Partner\Listeners;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Models\ConversationMessage;
use Modules\Conversation\Events\ConversationSerializing;
use Modules\Notification\Support\ActorData;
use Modules\Notification\Support\StatusBox;
use Modules\Partner\Enums\PartnerStatusEnum;
use Modules\Partner\Forms\PartnerInvitationAnswerForm;
use Modules\Partner\Forms\PartnerInvitationDeclineForm;
use Modules\Partner\Models\Partner;
use Modules\Partner\Models\PartnerInvitation;
use Modules\Partner\Notifications\PartnerInvitationReceived;
use Modules\Partner\Support\PartnerSpaceMenu;
use Modules\Partner\Forms\PartnerMessageForm;

/**
 * Sur la page d'une notification du fil d'un partenaire (`partner:group:5`), l'en-tête du partenaire (décisions
 * 2026-11-26-booking-summary et 2026-11-26-entete-partenaire) : son nom, en lien vers sa page (décision 2026-11-26-entete-partenaire-sans-slogan). Un
 * partenaire introuvable : aucun en-tête, le texte de la notification à la place. Sous l'en-tête, ses dernières
 * modifications (décision 2026-11-26-partenaire-dernieres-modifications).
 */
final class AddPartnerToConversation
{
    public function handle(ConversationSerializing $event): void
    {
        // Sa conversation de validation (décision 2026-12-09-contrat-sans-notifications).
        $partner = $event->conversation->subject;
        if ($event->conversation->topic !== Conversation::TOPIC_VALIDATION || ! $partner instanceof Partner) {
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
        $reader = $event->reader;
        if ($reader instanceof User && Gate::forUser($reader)->allows('message', $partner)) {
            $event->data['link'] = PartnerMessageForm::link((int) $partner->getKey());
            $event->data['link_label'] = (string) __('partner::partner.message.write');
        }

        // Le menu ⋮ : « Voir le partenaire » seul, à la place de « Info » (décision 2026-12-18-fil-voir-le-partenaire) ;
        // « Membres » et « Historique » sont sur la page du partenaire (décision 2026-12-05-fil-partenaire-menu-info).
        $event->data['menu'] = [self::viewEntry($partner, $reader)];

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
        // Pour ses comptes, le statut de sa validation (décision 2026-12-05-fil-partenaire-statut-validation), en tête,
        // comme celui d'une demande ou d'un abonnement (décision 2026-12-05-statut-notification-partout).
        if ($account) {
            $event->data['boxes'] = StatusBox::prepend($partner->statusTag(), $event->data['boxes'] ?? []);
        }
    }

    /**
     * « Voir le partenaire » : sa page de gestion pour ses comptes, sinon sa page publique (décision
     * 2026-12-18-fil-voir-le-partenaire).
     *
     * @return array<string, mixed>
     */
    public static function viewEntry(Partner $partner, mixed $reader): array
    {
        $link = $reader instanceof User && Gate::forUser($reader)->allows('space', $partner) ? PartnerSpaceMenu::link($partner) : '/partners/'.$partner->getKey();

        return ['key' => 'partner_page', 'label' => (string) __('partner::partner.space.view'), 'link' => $link, 'record' => null, 'empty' => null];
    }

    /**
     * Les étapes de l'équipe (« Partenaire accepté », « Partenaire refusé », un ajout ou une modification au back-office)
     * n'ont pas d'auteur enregistré : « Administrateur » en tête de leur bulle (décision 2026-12-05-fil-equipe-administrateur).
     */
    private function teamAsAdministrator(ConversationSerializing $event): void
    {
        $history = $event->data['history'] ?? [];
        $authorless = array_values(array_filter(array_map(fn (array $step): ?string => $step['actor'] === null ? $step['id'] : null, $history)));
        if ($authorless === []) {
            return;
        }
        // L'id d'une étape est celui de sa ligne de `conversation_messages` : une étape sans auteur de la conversation de
        // validation vient de l'équipe (chantier 2026-12-08-conversations).
        $team = [
            ...ConversationMessage::query()->whereKey($authorless)->whereIn('event', [...array_map(fn (PartnerStatusEnum $status): string => $status->value, PartnerStatusEnum::cases()), 'team_created', 'team_updated'])->whereNull('user_id')
                ->whereHas('conversation', fn ($conversation) => $conversation->where('topic', Conversation::TOPIC_VALIDATION))
                ->pluck('id')->map(fn (int $id): string => (string) $id)->all(),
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
