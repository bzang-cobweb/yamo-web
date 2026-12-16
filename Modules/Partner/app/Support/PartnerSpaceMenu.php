<?php

namespace Modules\Partner\Support;

use App\Support\MediaUrl;
use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Submission;
use Illuminate\Support\Facades\Gate;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Partner\Forms\PartnerForm;
use Modules\Partner\Lists\PartnerInvitationsListing;
use Modules\Partner\Lists\PartnerMembersListing;
use Modules\Partner\Models\Partner;
use Modules\Partner\Models\PartnerInvitation;
use Modules\Subscription\Forms\SubscriptionExtendForm;
use Modules\Subscription\Support\ExtendAction;

/**
 * La page d'un partenaire pour ses comptes rattachés (`partner_users`), ouverte par sa carte de « Mes partenaires »
 * (décision 2026-12-05-page-partenaire) : présentée comme le profil, son logo, son nom et son slogan, puis ses liens « Informations », « Validation », « Abonnement ». Servie comme un sous-menu
 * du profil : `partner.12`, et sa page « Informations » `partner.12.info`, une étape du formulaire par lien.
 */
final class PartnerSpaceMenu
{
    public const PREFIX = 'partner';

    /** Le nom du sous-menu de la page du partenaire `$partner`. */
    public static function name(Partner|int|string $partner): string
    {
        return self::PREFIX.'.'.($partner instanceof Partner ? $partner->getKey() : $partner);
    }

    /** Le chemin de l'app qui l'ouvre. */
    public static function link(Partner $partner): string
    {
        return '/profile/menu/'.self::name($partner);
    }

    /**
     * `12` : la page ; `12.info` : « Informations ». Un compte non rattaché, ou un autre pays : `null` (404), comme un
     * partenaire qui n'existe pas.
     *
     * @return array<string, mixed>|null
     */
    public function resolve(User $user, string $rest): ?array
    {
        [$key, $page] = array_pad(explode('.', $rest, 2), 2, null);
        if (! ctype_digit((string) $key) || ! in_array($page, [null, 'info', 'history', 'stats'], true)) {
            return null;
        }
        $partner = Partner::query()->find((int) $key);
        if ($partner === null || Gate::forUser($user)->denies('space', $partner)) {
            return null;
        }

        return match ($page) {
            'info' => $this->information($user, $partner),
            'history' => $this->history($partner),
            'stats' => $this->statistics($partner),
            default => $this->page($user, $partner),
        };
    }

    /** @return array<string, mixed> */
    private function page(User $user, Partner $partner): array
    {
        $locale = app()->getLocale();
        $name = (string) $partner->getTranslation('name', $locale);
        $links = [];
        // « Informations » : modifier son partenaire, pour un administrateur (décision 2026-11-27-partenaire-modifier-admin).
        if (Gate::forUser($user)->allows('update', $partner)) {
            $links[] = $this->entry('information', __('partner::partner.space.information'), ['ios' => 'info.circle', 'android' => 'info'], __('partner::partner.space.information_description'), ['menu' => self::name($partner).'.info']);
        }
        // « Membres » : la liste de ses comptes, avec « Administrateur » et « Retirer membre » pour un administrateur
        // (décision 2026-12-05-page-partenaire-membres-historique-statistiques).
        $members = $partner->users()->count();
        $links[] = $this->entry('members', __('partner::partner.member.members'), ['ios' => 'person.2', 'android' => 'group'], trans_choice('partner::partner.member.members_count', $members, ['count' => $members]), ['list' => PartnerMembersListing::name(), 'filter' => PartnerMembersListing::filterFor($partner)]);
        // « Invitations en attente », toujours là pour un administrateur, leur nombre en deuxième ligne ; il ouvre leur liste,
        // où l'on invite aussi (décision 2026-12-14-bloc-invitations).
        if (Gate::forUser($user)->allows('manageMembers', $partner)) {
            $pending = PartnerInvitation::query()->open()->where('partner_id', $partner->getKey())->count();
            $links[] = $this->entry('invitations', __('partner::partner.invitation.pending'), ['ios' => 'timer', 'android' => 'timer'], $pending === 0 ? __('partner::partner.invitation.none_short') : trans_choice('partner::partner.invitation.pending_heading', $pending, ['count' => $pending]), ['list' => PartnerInvitationsListing::name(), 'filter' => PartnerInvitationsListing::filterFor($partner)]);
        }
        // « Validation » : la dernière notification de son fil (décision 2026-12-03-mes-partenaires-carte-vers-messages).
        // Sa conversation de validation (chantier 2026-12-08-conversations).
        $last = $partner->conversationLinkFor(Conversation::TOPIC_VALIDATION, $user);
        if ($last !== null) {
            $unread = $partner->conversationUnreadFor(Conversation::TOPIC_VALIDATION, $user);
            // « Validation », comme « Abonnement » : le fil nommé d'après ce qu'il suit, son statut en deuxième ligne, puis
            // ses non-lus (décision 2026-12-05-lien-validation).
            $line = implode(' · ', array_filter([$partner->statusTag()['label'], $unread > 0 ? trans_choice('partner::partner.member.unread', $unread, ['count' => $unread]) : null]));
            $links[] = $this->entry('validation', __('partner::partner.space.validation'), ['ios' => 'checkmark.seal', 'android' => 'verified'], $line, ['link' => $last]);
        }
        // « Abonnement », une fois validé, son affichage en deuxième ligne (« Affiché, expire dans 3 jours »), toujours là
        // pour dire jusqu'à quand (décision 2026-12-05-page-partenaire-abonnement-toujours) : pour qui le gère, son fil
        // d'abonnement, sinon les formules, sinon la page « Abonnement » ; pour les autres comptes, une ligne à lire.
        // Le même lien que la page d'une offre (`ExtendAction::pageTarget`, décision 2026-12-05-page-offre).
        // Quand il peut en choisir un : « Choisir un abonnement » en panneau, avant son fil (« lien abonnement ouvre un panel
        // avec comme titre choisir abonnement », décision 2026-12-16-partenaire-choisir-un-abonnement).
        $allowed = Gate::forUser($user)->allows('extend', $partner);
        $extend = $partner->isPublishedForDisplay() ? ExtendAction::record($partner, $allowed) : null;
        $subscription = $extend !== null
            ? ['form' => SubscriptionExtendForm::name(), 'record' => $extend, 'opens_in' => 'sheet']
            : ExtendAction::pageTarget($partner, $user, $allowed);
        if ($subscription !== null) {
            $links[] = $this->entry('subscription', __('subscription::subscription.history.menu'), ['ios' => 'creditcard', 'android' => 'credit_card'], $partner->displayTag()['label'], $subscription);
        }

        $logo = $partner->logoUrl('list');

        // « Historique » : sa dernière modification, comme dans le menu ⋮ de son fil ; « Statistiques » : ses vues et ses
        // clics (décision 2026-12-05-page-partenaire-membres-historique-statistiques) ; tous deux en panneau (décisions
        // 2026-12-07-statistiques-en-panneau et 2026-12-09-historique-en-panneau).
        $links[] = $this->entry('history', __('partner::partner.notify.changes.menu'), ['ios' => 'clock.arrow.circlepath', 'android' => 'history'], PartnerChangeLines::for($partner) === [] ? __('partner::partner.notify.changes.none') : $this->changedAt($partner), ['menu' => self::name($partner).'.history', 'opens_in' => 'sheet']);
        $views = (int) $partner->views_count;
        $clicks = (int) $partner->clicks_count;
        $links[] = $this->entry('statistics', __('partner::mobile.partners.statistics'), ['ios' => 'chart.bar', 'android' => 'bar_chart'], trans_choice('partner::partner.member.views', $views, ['count' => $views]).' · '.trans_choice('partner::partner.member.clicks', $clicks, ['count' => $clicks]), ['menu' => self::name($partner).'.stats', 'opens_in' => 'sheet']);

        return [
            // Dans la barre, « Partenaire » ; son nom est dans l'en-tête, sous le logo (décision 2026-12-14-page-partenaire-titre).
            'title' => (string) __('partner::partner.singular'),
            'header' => [
                'image' => MediaUrl::onRequestHost($partner->logoUrl('list')),
                // Sans logo, sa place avec l'icône d'image manquante, comme sa carte (décision 2026-12-05-page-partenaire-logo).
                'image_placeholder' => true,
                // Dans un carré aux coins arrondis, entier (décision 2026-12-14-page-partenaire-logo-carre).
                'image_shape' => 'square',
                'title' => $name,
                // Le slogan seul, sur une seule ligne ; sans slogan, rien (décisions 2026-12-05-page-partenaire-ligne et
                // 2026-12-05-page-partenaire-slogan-seul).
                'subtitle' => $partner->slogan($locale),
                'subtitle_lines' => 1,
                // Plus de pastilles : la validation et l'affichage sont sur « Validation » et « Abonnement » (décision
                // 2026-12-05-page-partenaire-sans-pastilles).
            ],
            'data' => $links,
            // En bas, « Prolonger », quand il est proposé (un administrateur, validé, dans ses derniers jours, fini ou sans
            // dates, sans abonnement en attente, une formule proposée) : l'écran des formules (décision
            // 2026-12-05-page-partenaire-prolonger).
            'footer' => ($extend = ExtendAction::record($partner, Gate::forUser($user)->allows('extend', $partner))) !== null
                // « Prolonger l'abonnement » : ce qui est prolongé, dit sur le bouton (décision 2026-12-05-page-partenaire-prolonger-texte) ;
                // jamais affiché encore (sans dates), « Choisir un abonnement » (décision 2026-12-05-choisir-un-abonnement).
                // Aucun abonnement encore : « Choisir un abonnement » aussi (décision 2026-12-05-page-offre-abonnement-fil).
                ? ['label' => $partner->expires_at === null || $partner->hasNoSubscriptionYet() ? __('partner::partner.space.choose') : __('partner::partner.space.extend'), 'form' => SubscriptionExtendForm::name(), 'record' => $extend]
                : null,
            // Le menu ⋮ de la barre du haut (décision 2026-12-05-page-partenaire-menu) : « Voir la page publique », sa page comme
            // la voient les visiteurs, pour tous ses comptes ; « Supprimer », pour un administrateur, en rouge, après
            // confirmation, en corbeille pour tous, puis retour à « Mes partenaires » (décision 2026-12-03-partenaire-supprimer).
            'menu' => array_values(array_filter([
                ['key' => 'public', 'label' => __('partner::partner.space.public'), 'link' => '/partners/'.$partner->getKey()],
                Gate::forUser($user)->allows('delete', $partner) ? [
                    'key' => 'remove',
                    'label' => __('partner::partner.member.remove'),
                    'confirm' => __('partner::partner.member.remove_confirm'),
                    ...Submission::toRoute('api.v1.partners.destroy', SuccessAction::BACK, __('partner::partner.member.removed'), destructive: true, parameters: ['partner' => $partner->getKey()])->toArray(),
                ] : null,
            ])),
        ];
    }

    /**
     * « Informations » : une étape du formulaire par lien, sa valeur actuelle en deuxième ligne ; chacun ouvre le
     * formulaire du partenaire sur cette étape seule.
     *
     * @return array<string, mixed>|null
     */
    private function information(User $user, Partner $partner): ?array
    {
        if (Gate::forUser($user)->denies('update', $partner)) {
            return null;
        }
        $locale = app()->getLocale();
        $text = fn (string $field): string => (string) $partner->getTranslation($field, $locale);
        $values = [
            // Le logo : « Aucun logo » s'il manque ; sinon rien, il se voit en haut de la page.
            'logo' => [$partner->logoUrl() === null ? __('partner::partner.space.no_logo') : ''],
            'presentation' => [$text('name'), $text('slogan')],
            // L'e-mail ; sans e-mail, le lien ; sans l'un ni l'autre, le téléphone (décision 2026-12-05-contact-ligne).
            'contact' => [collect([(string) $partner->contact_email, $text('website'), (string) $partner->contact_phone])->first(fn (string $value): bool => trim($value) !== '', '')],
        ];
        $icons = ['logo' => ['ios' => 'photo', 'android' => 'image'], 'presentation' => ['ios' => 'person.text.rectangle', 'android' => 'badge'], 'contact' => ['ios' => 'phone', 'android' => 'call']];

        $links = [];
        foreach (PartnerForm::FORM_STEPS as $step) {
            $line = implode(' · ', array_filter($values[$step], fn (string $value): bool => trim($value) !== ''));
            $links[] = $this->entry($step, PartnerForm::stepLabel($step), $icons[$step], $line !== '' ? $line : null, [
                'form' => PartnerForm::name(),
                'record' => PartnerForm::stepRecord($partner, $step),
            ]);
        }

        return ['title' => __('partner::partner.space.information'), 'data' => $links];
    }

    /** « Le 26 nov. 2026 16:31 », la date de sa dernière modification, sous « Historique ». */
    private function changedAt(Partner $partner): ?string
    {
        $at = collect(PartnerChangeLines::for($partner))->firstWhere('key', 'changed_at');

        return $at === null ? null : (string) $at['value'];
    }

    /**
     * « Historique » : sa dernière modification, une ligne par information (quand, par qui, chaque champ avant et après),
     * comme le panneau du menu ⋮ de son fil ; « Modifié par » ouvre la page du compte. Aucune : une seule ligne le dit.
     *
     * @return array<string, mixed>
     */
    private function history(Partner $partner): array
    {
        $lines = PartnerChangeLines::for($partner);
        $rows = $lines === []
            ? [$this->row('none', __('partner::partner.notify.changes.none'), null)]
            : array_map(fn (array $line): array => $this->row($line['key'], $line['label'], $line['value'], $line['link'] ?? null), $lines);

        return ['title' => __('partner::partner.notify.changes.menu'), 'data' => array_values($rows)];
    }

    /**
     * « Statistiques » : ses vues et ses clics, une ligne chacun.
     *
     * @return array<string, mixed>
     */
    private function statistics(Partner $partner): array
    {
        $views = (int) $partner->views_count;
        $clicks = (int) $partner->clicks_count;

        return ['title' => __('partner::mobile.partners.statistics'), 'data' => [
            $this->row('views', __('partner::mobile.partners.views'), (string) $views, null, ['ios' => 'eye', 'android' => 'visibility']),
            $this->row('clicks', __('partner::mobile.partners.clicks'), (string) $clicks, null, ['ios' => 'hand.tap', 'android' => 'touch_app']),
        ]];
    }

    /**
     * Une ligne qui montre sans ouvrir : son libellé, sa valeur en deuxième ligne ; avec `$link`, elle ouvre cet écran.
     *
     * @param  array{ios: string, android: string}|null  $icon
     * @return array<string, mixed>
     */
    private function row(string $key, string $label, ?string $value, ?string $link = null, ?array $icon = null): array
    {
        // `info` : une ligne que l'app montre sans l'ouvrir (décision 2026-12-05-page-partenaire-membres-historique-statistiques).
        return ['key' => $key, 'label' => $label, 'icon' => $icon, 'description' => $value, ...($link === null ? ['info' => true] : ['link' => $link])];
    }

    /**
     * Un lien, comme ceux du profil : sa clé, son libellé, son icône, sa ligne grise, et ce qu'il ouvre (`menu`,
     * `link`, ou `form` avec `record` et `params`).
     *
     * @param  array{ios: string, android: string}  $icon
     * @param  array<string, mixed>  $target
     * @return array<string, mixed>
     */
    private function entry(string $key, string $label, array $icon, ?string $description, array $target): array
    {
        return ['key' => $key, 'label' => $label, 'icon' => $icon, 'description' => $description, ...$target];
    }
}
