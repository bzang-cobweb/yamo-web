<?php

namespace Modules\Partner\Lists;

use App\Support\MediaUrl;
use Bza\Form\Support\Listing;
use Bza\Form\Support\ListItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Partner\Forms\PartnerForm;
use Modules\Partner\Models\Partner;
use Modules\Partner\Models\PartnerInvitation;
use Modules\Partner\Services\PartnerService;
use Modules\Partner\Support\PartnerSpaceMenu;
use Modules\Partner\Support\ReceivedInvitationsMenu;

/**
 * « Mes partenaires » (décision 2026-11-24-partenaires-par-les-membres) : ceux qu'administre le compte, dans le
 * pays courant ; pour chacun, son logo, son nom, son statut (« En validation », « En attente de paiement », « Refusé »,
 * et, publié, « Affiché » ou « Pas affiché ») sur la première ligne de la carte ; la carte ouvre sa page ; le menu ⋮ : « Modifier », et
 * « Retirer » pour un administrateur (`is_admin`) (décision 2026-11-24-mes-partenaires-cartes). En tête,
 * « 3 partenaires » ; en bas, « Ajouter un partenaire ».
 */
class MyPartnerListing extends Listing
{
    public static function name(): string
    {
        return 'partner.mine';
    }

    public function title(): string
    {
        return __('partner::partner.member.mine');
    }

    /**
     * @return Builder<Partner>
     */
    public function query(): Builder
    {
        return Partner::query()->administeredBy($this->user?->getAuthIdentifier())
            // Le pays : la devise d'un abonnement ; son abonnement en attente de paiement (décision 2026-12-03-abonnements).
            ->with(['media', 'country', 'pendingSubscriptions', 'users' => fn ($users) => $users->whereKey($this->user?->getAuthIdentifier())])
            ->latest('id');
    }

    public function searchPlaceholder(): string
    {
        // « Rechercher… », le même partout (décision 2026-11-22-recherche-placeholder-unique).
        return __('form::mobile.form.search');
    }

    protected function search(Builder $query, string $term): void
    {
        PartnerService::search($query, $term);
    }

    /** « 3 partenaires », en tête des cartes (décision 2026-11-24-mes-partenaires-cartes). */
    public function headingFor(array $filters, ?string $search = null): array
    {
        $count = $this->countFor($search, $filters);

        return ['title' => trans_choice('partner::partner.member.count', $count, ['count' => $count]), 'subtitle' => null];
    }

    /** Modifier et Retirer dans un menu ⋮ ; toucher la carte ouvre la page du partenaire. */
    public function actionsMenu(): bool
    {
        return true;
    }

    public function emptyText(): string
    {
        return __('partner::partner.member.empty');
    }

    /**
     * « Ajouter » dans le menu ⋮ de la barre du haut, plus en bouton en bas (décision
     * 2026-12-03-mes-partenaires-ajouter-en-menu), comme « Mes offres » : le formulaire d'ajout en page entière. Pas
     * proposé à qui ne peut pas créer. « Tarifs » n'y est plus : il est dans « Espace partenaire » du profil (décision
     * 2026-12-14-tarifs-partenaires-espace-partenaire).
     */
    public function headerActionsFor(array $filters): array
    {
        // Plus dans le menu ⋮ : le « + » de la barre (décision 2026-12-19-mes-packs-icone-plus).
        return [];
    }

    /**
     * « + » dans la barre du haut, comme « Mes packs » (« faire pareil pour mes partenaires », décision
     * 2026-12-19-mes-packs-icone-plus) : le formulaire d'ajout en page (décision 2026-12-19-routes-forms-et-pages). Pas
     * proposé à qui ne peut pas créer.
     */
    public function barActionFor(array $filters): ?array
    {
        if ($this->user === null || ! $this->user->can('create', Partner::class)) {
            return null;
        }

        return [
            'key' => 'add',
            'label' => (string) __('partner::partner.member.add'),
            'icon' => ['ios' => 'plus', 'android' => 'add'],
            'form' => ['form' => PartnerForm::name(), 'record' => ''],
            'opens_in' => 'page',
        ];
    }

    /**
     * Sous la recherche, le lien « Invitations reçues » (décision 2026-12-13-invitations-recues), qui ouvre la liste des invitations en attente
     * (`ReceivedInvitationsMenu`) ; aucun sans invitation ouverte (décisions 2026-12-05-invitations-en-attente-liste et
     * 2026-12-05-lien-sous-la-recherche).
     */
    public function topLinkFor(array $filters): ?array
    {
        $count = $this->user instanceof User ? PartnerInvitation::pendingCount($this->user) : 0;

        // Comme « Filtres » : une boîte de réception (pas une enveloppe : on est aussi invité par téléphone, décision
        // 2026-12-13-icone-invitations), « Invitations reçues », le nombre en pastille (décision
        // 2026-12-05-lien-invitations-icone-badge).
        return $count === 0 ? null : [
            'label' => (string) __('partner::partner.invitation.received'),
            // Leur liste, avec sa recherche (décision 2026-12-14-invitations-recues-liste).
            'link' => ReceivedInvitationsListing::link(),
            'icon' => ['ios' => 'tray.and.arrow.down', 'android' => 'move_to_inbox'],
            'count' => $count,
        ];
    }

    public function item(Model $record): ListItem
    {
        /** @var Partner $record */
        // Le statut (décision 2026-11-24-partenaires-statuts) ; publié, s'il est affiché maintenant ou pas (campagne).
        // En ligne, avec sa fin d'affichage : « En ligne jusqu'au 23 févr. 2027 » (décision 2026-12-03-statut-en-ligne-jusqu-au).
        // Deux pastilles : sa validation, et validé, son affichage (décision 2026-12-05-deux-pastilles).
        // Validé, plus de « Validé » : son affichage seul (décision 2026-12-14-mes-partenaires-sans-valide).
        // Ses pastilles, la même règle que sa page (`Partner::stateTags()`) : expiré avec un paiement en attente, celle-ci
        // seule (décision 2026-12-17-expire-masque-si-paiement-en-attente).
        $tags = $record->stateTags();
        ['label' => $status, 'tone' => $tone] = $tags[0];
        $locale = app()->getLocale();

        // Comme la page « Partenaires » : le logo à gauche, le statut au-dessus du nom, puis une ligne (slogan, sinon
        // description) ; la carte ouvre la page du partenaire, « Modifier » et « Retirer » sont dans le menu (décisions
        // 2026-11-24-mes-partenaires-cartes et 2026-11-24-mes-partenaires-comme-partenaires).
        // Sous le nom, plus de slogan (décision 2026-12-14-mes-partenaires-sans-slogan).
        $item = ListItem::make($record->getKey(), (string) $record->getTranslation('name', $locale), null)
            ->image(MediaUrl::onRequestHost($record->logoUrl('list')))
            ->imageSide()
            ->tag($status, $tone)
            // Ses pastilles (son affichage, « Paiement en attente ») seules sur la première ligne de la carte, sur toute sa
            // largeur, au-dessus du logo et du nom (décision 2026-12-17-mes-partenaires-pastilles-premiere-ligne, à la place de
            // « sous le nom », décision 2026-12-17-mes-partenaires-statut-sous-le-nom).
            ->subtitleLines(1)
            // Toucher la carte ouvre sa page, présentée comme le profil : ses pastilles, puis « Informations », « Validation »,
            // « Abonnement » (décision 2026-12-05-page-partenaire, à la place des messages).
            // Plus de « Voir » dans le menu : « Page publique » est sur la page du partenaire (décision
            // 2026-12-05-page-partenaire-page-publique).
            ->link(PartnerSpaceMenu::link($record));
        // Un abonnement qui attend son paiement : « Paiement en attente » à côté, comme sur sa page (décision
        // 2026-12-17-mes-partenaires-paiement-en-attente).
        if (isset($tags[1])) {
            $item->secondTag($tags[1]['label'], $tags[1]['tone']);
        }
        // Plus de « Modifier » sur la carte : « Informations » de la page du partenaire (décision
        // 2026-12-05-carte-partenaire-sans-modifier-abonnement).

        // Plus de « Messages » dans le menu : toucher la carte les ouvre (décision 2026-12-03-mes-partenaires-carte-vers-messages).
        // Ses messages non lus par ce compte, en pastille en bas de la carte, comme les notifications non lues de « Mes
        // offres » (décision 2026-12-03-mes-partenaires-non-lus).
        $unread = $this->user instanceof User ? $record->conversationUnreadFor(Conversation::TOPIC_VALIDATION, $this->user) : 0;
        // Ses vues, un œil et le nombre, comme « Mes offres » (décision 2026-12-03-mes-partenaires-vues-expiration).
        $views = (int) $record->views_count;
        $item->views($views, trans_choice('partner::partner.member.views', $views, ['count' => $views]), besideRating: true);
        // Ses clics, une main et le nombre, après les vues (décision 2026-12-03-mes-partenaires-clics).
        $clicks = (int) $record->clicks_count;
        $item->clicks($clicks, trans_choice('partner::partner.member.clicks', $clicks, ['count' => $clicks]), besideRating: true);
        // Le nombre en pastille verte, en haut à droite de la carte, plus « 1 message non lu » en bas (décision
        // 2026-12-16-mes-partenaires-non-lus-pastille-chiffre).
        $item->unreadCount($unread);
        // Plus de « Membres » ni de « Statistiques » sur la carte : ses membres sont dans le menu de ses messages, ses vues
        // et ses clics dans leur encadré (décision 2026-12-03-mes-partenaires-carte-sans-membres-statistiques).

        // Plus de « Prolonger » ni d'« Abonnement » sur la carte : « Prolonger » est le bouton du bas de la page du partenaire,
        // « Abonnement » un de ses liens (décisions 2026-12-05-carte-partenaire-sans-modifier-abonnement et
        // 2026-12-05-page-partenaire-prolonger) ; la carte n'a plus de menu.

        // Plus de « Supprimer » sur la carte : il est en bas de la page du partenaire (décisions
        // 2026-12-05-page-partenaire-supprimer et 2026-12-05-carte-partenaire-sans-supprimer).
        return $item;
    }
}
