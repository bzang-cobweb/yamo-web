<?php

namespace Modules\Partner\Listeners;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Modules\Auth\Models\User;
use Modules\Notification\Events\NotificationThreadSerializing;
use Modules\Notification\Support\StatusBox;
use Modules\Partner\Models\Partner;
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
        // Pour ses comptes, le statut de sa validation (décision 2026-12-05-fil-partenaire-statut-validation), en tête,
        // comme celui d'une demande ou d'un abonnement (décision 2026-12-05-statut-notification-partout).
        if ($account) {
            $event->data['boxes'] = StatusBox::prepend($partner->statusTag(), $event->data['boxes'] ?? []);
        }
    }
}
