<?php

namespace Modules\Partner\Lists;

use App\Support\MediaUrl;
use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Listing;
use Bza\Form\Support\ListItem;
use Bza\Form\Support\Submission;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Auth\Models\User;
use Modules\Notification\Support\NotificationThreads;
use Modules\Partner\Forms\PartnerForm;
use Modules\Partner\Models\Partner;
use Modules\Partner\Notifications\PartnerNotificationFilter;
use Modules\Partner\Services\PartnerService;
use Modules\Partner\Support\PartnerSpaceMenu;
use Modules\Subscription\Lists\PartnerPricingListing;
use Modules\Subscription\Support\ExtendAction;

/**
 * « Mes partenaires » (décision 2026-11-24-partenaires-par-les-membres) : ceux qu'administre le compte, dans le
 * pays courant ; pour chacun, son logo, son nom, son statut (« En validation », « En attente de paiement », « Refusé »,
 * et, publié, « Affiché » ou « Pas affiché ») sur le logo ; la carte ouvre sa page ; le menu ⋮ : « Modifier », et
 * « Retirer » pour un administrateur (`is_admin`) (décision 2026-11-24-mes-partenaires-cartes). En tête,
 * « 3 partenaires » ; en bas, « Ajouter un partenaire ».
 */
class MyPartnerListing extends Listing
{
    /**
     * La dernière notification que le compte voit dans le fil de chaque partenaire, par fil (`partner:group:5`) ;
     * chargée une fois pour la page (décision 2026-11-27-mes-partenaires-historique).
     *
     * @var array<string, string>|null
     */
    private ?array $histories = null;

    /** @var array<string, int>|null les non lus de ce compte, par fil, lus une fois par requête */
    private ?array $unread = null;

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
     * proposé à qui ne peut pas créer.
     */
    public function headerActionsFor(array $filters): array
    {
        // « Tarifs » : la page des abonnements dans un panneau (décision 2026-12-04-tarifs-en-panneau), sur l'onglet des partenaires (décision 2026-12-04-menu-abonnements).
        $pricing = $this->headerAction(__('subscription::subscription.pricing.menu'), list: PartnerPricingListing::name());
        if ($this->user === null || ! $this->user->can('create', Partner::class)) {
            return [$pricing];
        }

        return [$this->headerAction(__('partner::partner.member.add_menu'), link: '/profile/'.PartnerForm::name()), $pricing];
    }

    public function item(Model $record): ListItem
    {
        /** @var Partner $record */
        // Le statut (décision 2026-11-24-partenaires-statuts) ; publié, s'il est affiché maintenant ou pas (campagne).
        // En ligne, avec sa fin d'affichage : « En ligne jusqu'au 23 févr. 2027 » (décision 2026-12-03-statut-en-ligne-jusqu-au).
        // Deux pastilles : sa validation, et validé, son affichage (décision 2026-12-05-deux-pastilles).
        ['label' => $status, 'tone' => $tone] = $record->statusTag();
        $locale = app()->getLocale();
        // Le dernier message de son fil (décision 2026-11-27-mes-partenaires-historique) ; aucun fil, `null`.
        $history = $this->histories()[PartnerNotificationFilter::partnerThreadPrefix().$record->getKey()] ?? null;

        // Comme la page « Partenaires » : le logo à gauche, le statut au-dessus du nom, puis une ligne (slogan, sinon
        // description) ; la carte ouvre la page du partenaire, « Modifier » et « Retirer » sont dans le menu (décisions
        // 2026-11-24-mes-partenaires-cartes et 2026-11-24-mes-partenaires-comme-partenaires).
        // Sous le nom, le slogan seul ; sans slogan, rien (décision 2026-12-05-mes-partenaires-slogan-seul).
        $item = ListItem::make($record->getKey(), (string) $record->getTranslation('name', $locale), $record->slogan($locale))
            ->image(MediaUrl::onRequestHost($record->logoUrl('list')))
            ->imageSide()
            ->tag($status, $tone)
            ->subtitleLines(1)
            // Toucher la carte ouvre sa page, présentée comme le profil : ses pastilles, puis « Informations », « Validation »,
            // « Abonnement » (décision 2026-12-05-page-partenaire, à la place des messages).
            ->link(PartnerSpaceMenu::link($record))
            // « Voir », en tête du menu : sa page.
            ->action(__('actions.view'), link: '/partners/'.$record->getKey());
        if ($record->isPublishedForDisplay()) {
            $item->secondTag(...$record->displayTag());
        }
        // « Modifier » : pour un administrateur seulement (décision 2026-11-27-partenaire-modifier-admin).
        $admin = (bool) $record->users->firstWhere('id', $this->user?->getAuthIdentifier())?->pivot?->is_admin;
        if ($admin) {
            $item->edit(PartnerForm::name());
        }

        // Plus de « Messages » dans le menu : toucher la carte les ouvre (décision 2026-12-03-mes-partenaires-carte-vers-messages).
        // Ses messages non lus par ce compte, en pastille en bas de la carte, comme les notifications non lues de « Mes
        // offres » (décision 2026-12-03-mes-partenaires-non-lus).
        $unread = $this->unread()[PartnerNotificationFilter::partnerThreadPrefix().$record->getKey()] ?? 0;
        // Ses vues, un œil et le nombre, comme « Mes offres » (décision 2026-12-03-mes-partenaires-vues-expiration).
        $views = (int) $record->views_count;
        $item->views($views, trans_choice('partner::partner.member.views', $views, ['count' => $views]), besideRating: true);
        // Ses clics, une main et le nombre, après les vues (décision 2026-12-03-mes-partenaires-clics).
        $clicks = (int) $record->clicks_count;
        $item->clicks($clicks, trans_choice('partner::partner.member.clicks', $clicks, ['count' => $clicks]), besideRating: true);
        if ($unread > 0 && $history !== null) {
            $item->counter(trans_choice('partner::partner.member.unread', $unread, ['count' => $unread]), 'notifications', link: '/notifications/'.$history);
        }
        // Plus de « Membres » ni de « Statistiques » sur la carte : ses membres sont dans le menu de ses messages, ses vues
        // et ses clics dans leur encadré (décision 2026-12-03-mes-partenaires-carte-sans-membres-statistiques).

        // « Prolonger », par un administrateur, dans ses derniers jours, fini ou sans dates ; un abonnement en attente de
        // paiement, un compteur vers sa notification (décision 2026-12-03-abonnements).
        ExtendAction::apply($item, $record, $this->user instanceof User ? $this->user : null, (bool) $this->user?->can('extend', $record));

        // « Supprimer » : pour un administrateur seulement ; met le partenaire en corbeille pour tous, et le dit (décisions
        // 2026-12-03-partenaire-supprimer et 2026-12-03-partenaire-corbeille).
        if (! $admin) {
            return $item;
        }

        return $item->delete(
            __('partner::partner.member.remove'),
            __('partner::partner.member.remove_confirm'),
            Submission::toRoute('api.v1.partners.destroy', SuccessAction::BACK, __('partner::partner.member.removed'), destructive: true, parameters: ['partner' => $record->getKey()]),
        );
    }

    /**
     * La dernière notification visible par le compte de chaque fil de partenaire, par fil.
     *
     * @return array<string, string>
     */
    private function histories(): array
    {
        if ($this->histories !== null) {
            return $this->histories;
        }
        if (! $this->user instanceof User) {
            return $this->histories = [];
        }

        $this->histories = [];
        $notifications = app(NotificationThreads::class)->visibleTo($this->user)
            ->where('thread', 'like', PartnerNotificationFilter::partnerThreadPrefix().'%')
            ->latest()
            ->get(['id', 'thread']);
        foreach ($notifications as $notification) {
            $this->histories[(string) $notification->getAttribute('thread')] ??= (string) $notification->getKey();
        }

        return $this->histories;
    }

    /**
     * Les notifications non lues de ce compte, par fil de partenaire : un fil n'est non lu que pour qui en a reçu une
     * notification qu'il n'a pas lue (décision 2026-11-24-filtre-non-lues-lecteur).
     *
     * @return array<string, int>
     */
    private function unread(): array
    {
        if ($this->unread !== null) {
            return $this->unread;
        }
        if (! $this->user instanceof User) {
            return $this->unread = [];
        }

        return $this->unread = $this->user->unreadNotifications()
            ->where('thread', 'like', PartnerNotificationFilter::partnerThreadPrefix().'%')
            ->toBase()
            ->selectRaw('thread, count(*) as total')
            ->groupBy('thread')
            ->pluck('total', 'thread')
            ->map(fn ($total): int => (int) $total)
            ->all();
    }
}
