<?php

namespace Modules\Partner\Support;

use App\Support\MediaUrl;
use Bza\Form\Support\AppScreen;
use Bza\Form\Support\ShortCount;
use Illuminate\Support\Facades\Gate;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Partner\Forms\PartnerDeleteForm;
use Modules\Partner\Forms\PartnerForm;
use Modules\Partner\Lists\PartnerMembersListing;
use Modules\Partner\Models\Partner;
use Modules\Partner\Models\PartnerInvitation;
use Modules\Partner\Services\PartnerStatistics;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Forms\PackCancelExtensionForm;
use Modules\Subscription\Forms\PackDeleteForm;
use Modules\Subscription\Forms\PackPaymentForm;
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
        return AppScreen::page(self::name($partner));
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
        if (! ctype_digit((string) $key) || ! in_array($page, [null, 'info', 'history', 'stats', 'subscription', 'featured'], true)) {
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
            'subscription' => $this->subscription($user, $partner),
            'featured' => $this->featuredPage($user, $partner),
            default => $this->page($user, $partner),
        };
    }

    /** @return array<string, mixed> */
    private function page(User $user, Partner $partner): array
    {
        $locale = app()->getLocale();
        $name = (string) $partner->getTranslation('name', $locale);
        $links = [];
        // « Informations » : modifier son partenaire, pour un administrateur (décision 2026-11-27-partenaire-modifier-admin) ;
        // les lire, pour un simple membre (contrat 2026-12-23-ce-que-peut-un-membre-d-un-partenaire).
        $links[] = $this->entry('information', __('partner::partner.space.information'), ['ios' => 'info.circle', 'android' => 'info'], __('partner::partner.space.information_description'), ['menu' => self::name($partner).'.info']);
        // « Membres » : la liste de ses comptes, avec « Administrateur » et « Retirer membre » pour un administrateur
        // (décision 2026-12-05-page-partenaire-membres-historique-statistiques) ; ses invitations en attente y sont, sous la
        // recherche (décision 2026-12-17-membres-invitations-sous-la-recherche).
        $members = $partner->users()->count();
        // Pour un administrateur, ses invitations ouvertes après le nombre : « 3 membres · 1 en attente » (décision
        // 2026-12-17-membres-ligne-en-attente).
        $pending = Gate::forUser($user)->allows('manageMembers', $partner) ? PartnerInvitation::query()->open()->where('partner_id', $partner->getKey())->count() : 0;
        $line = implode(' · ', array_filter([
            trans_choice('partner::partner.member.members_count', $members, ['count' => $members]),
            $pending === 0 ? null : __('partner::partner.invitation.pending_short', ['count' => $pending]),
        ]));
        $links[] = $this->entry('members', __('partner::partner.member.members'), ['ios' => 'person.2', 'android' => 'group'], $line, ['list' => PartnerMembersListing::name(), 'filter' => PartnerMembersListing::filterFor($partner)]);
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
        // pour dire jusqu'à quand (décision 2026-12-05-page-partenaire-abonnement-toujours).
        // Pour tous ses comptes, sa page « Abonnement » : son détail et son statut, ou, sans abonnement encore, de quoi en
        // choisir un pour un administrateur (décisions 2026-12-17-page-abonnement-partenaire et
        // 2026-12-17-abonnement-partenaire-toujours-en-page).
        if ($this->showsSubscription($partner)) {
            // Sa deuxième ligne dit ses pastilles d'abonnement : « Expire dans 3 jours · Paiement en attente », « Paiement en
            // attente » seul s'il a expiré (décision 2026-12-17-expire-masque-si-paiement-en-attente) ; pas encore validé,
            // son affichage (« Pas affiché »).
            $line = $partner->isPublishedForDisplay() ? implode(' · ', array_column($partner->stateTags(), 'label')) : $partner->displayTag()['label'];
            $links[] = $this->entry('subscription', __('subscription::subscription.history.menu'), ['ios' => 'creditcard', 'android' => 'credit_card'], $line, ['menu' => self::name($partner).'.subscription']);
        }

        // « En vedette », sa mise en avant, après « Abonnement » (contrat 2026-12-20-partenaire-en-vedette).
        $featured = $this->featuredEntry($user, $partner);
        if ($featured !== null) {
            $links[] = $featured;
        }

        $logo = $partner->logoUrl('list');

        // « Historique » : sa dernière modification, comme dans le menu ⋮ de son fil ; « Statistiques » : ses vues et ses
        // clics (décision 2026-12-05-page-partenaire-membres-historique-statistiques) ; tous deux en panneau (décisions
        // 2026-12-07-statistiques-en-panneau et 2026-12-09-historique-en-panneau).
        $links[] = $this->entry('history', __('partner::partner.notify.changes.menu'), ['ios' => 'clock.arrow.circlepath', 'android' => 'history'], PartnerChangeLines::for($partner) === [] ? __('partner::partner.notify.changes.none') : $this->changedAt($partner), ['menu' => self::name($partner).'.history', 'opens_in' => 'sheet']);
        $views = (int) $partner->views_count;
        $clicks = (int) $partner->clicks_count;
        $links[] = $this->entry('statistics', __('partner::mobile.partners.statistics'), ['ios' => 'chart.bar', 'android' => 'bar_chart'], trans_choice('partner::partner.member.views', $views, ['count' => ShortCount::format($views)]).' · '.trans_choice('partner::partner.member.clicks', $clicks, ['count' => ShortCount::format($clicks)]), ['menu' => self::name($partner).'.stats', 'opens_in' => 'sheet']);
        // « Supprimer », pour un administrateur : un lien rouge sous les autres, son formulaire dans un panneau, comme pour une
        // offre ou un pack, plus dans le menu ⋮ (décision 2026-12-16-supprimer-partenaire-dans-le-contenu).
        if (Gate::forUser($user)->allows('delete', $partner)) {
            $links[] = ['key' => 'remove', 'label' => __('partner::partner.member.remove'), 'icon' => null, 'description' => null, 'form' => PartnerDeleteForm::name(), 'record' => (string) $partner->getKey(), 'opens_in' => 'sheet', 'destructive' => true];
        }

        return [
            // Dans la barre, « Partenaire » ; son nom est dans l'en-tête, sous le logo (décision 2026-12-14-page-partenaire-titre).
            'title' => (string) __('partner::partner.singular'),
            'header' => [
                'image' => MediaUrl::onRequestHost($partner->logoUrl('list')),
                // Sans logo, pas de cadre ni d'icône : son nom suffit (« page partenaire enlever le cadre logo si pas de logo »,
                // décision 2026-12-20-page-partenaire-sans-cadre-logo ; avant, sa place vide, décision 2026-12-05-page-partenaire-logo).
                'image_placeholder' => false,
                // Dans un carré aux coins arrondis, entier (décision 2026-12-14-page-partenaire-logo-carre).
                'image_shape' => 'square',
                'title' => $name,
                // Le slogan seul, sur une seule ligne ; sans slogan, rien (décisions 2026-12-05-page-partenaire-ligne et
                // 2026-12-05-page-partenaire-slogan-seul).
                'subtitle' => $partner->slogan($locale),
                'subtitle_lines' => 1,
                // Comme sa carte de « Mes partenaires » : pas encore validé, sa validation seule (« En validation »,
                // « Refusé ») ; validé, plus de « Validé » mais son affichage, puis « Paiement en attente » quand un abonnement
                // attend son paiement (décision 2026-12-17-page-partenaire-pastilles-comme-la-carte).
                'tags' => $this->tags($partner),
            ],
            'data' => $links,
            // En bas, « Prolonger », quand il est proposé (un administrateur, validé, dans ses derniers jours, fini ou sans
            // dates, sans abonnement en attente, une formule proposée) : l'écran des formules (décision
            // 2026-12-05-page-partenaire-prolonger).
            'footer' => ($extend = ExtendAction::record($partner, Gate::forUser($user)->allows('extend', $partner))) !== null
                // « Prolonger l'abonnement » : ce qui est prolongé, dit sur le bouton (décision 2026-12-05-page-partenaire-prolonger-texte) ;
                // jamais affiché encore (sans dates), « Choisir un abonnement » (décision 2026-12-05-choisir-un-abonnement).
                // Aucun abonnement encore : « Choisir un abonnement » aussi (décision 2026-12-05-page-offre-abonnement-fil).
                ? ['label' => $partner->expires_at === null || $partner->hasNoSubscriptionYet() ? __('partner::partner.space.choose') : __('partner::partner.space.extend'), ...self::plansSheet($extend)]
                : null,
            // Le menu ⋮ de la barre du haut (décision 2026-12-05-page-partenaire-menu) : « Voir », sa page comme
            // la voient les visiteurs, pour tous ses comptes ; « Supprimer » est un lien du contenu.
            'menu' => [
                ['key' => 'public', 'label' => __('partner::partner.space.public'), 'link' => '/partners/'.$partner->getKey()],
            ],
        ];
    }

    /**
     * « Informations » : une étape du formulaire par lien, sa valeur actuelle en deuxième ligne ; chacun ouvre le
     * formulaire du partenaire sur cette étape seule. Pour un simple membre, toutes les valeurs, à lire.
     *
     * @return array<string, mixed>
     */
    private function information(User $user, Partner $partner): array
    {
        if (Gate::forUser($user)->denies('update', $partner)) {
            return $this->readInformation($partner);
        }
        $locale = app()->getLocale();
        $text = fn (string $field): string => (string) $partner->getTranslation($field, $locale);
        $values = [
            // Le logo : « Non renseigné » s'il manque ; sinon rien, il se voit en haut de la page.
            'logo' => [$partner->logoUrl() === null ? __('partner::partner.space.no_logo') : ''],
            'presentation' => [$text('name'), $text('slogan')],
            // L'e-mail ; sans e-mail, le lien ; sans l'un ni l'autre, le téléphone (décision 2026-12-05-contact-ligne).
            'contact' => [collect([(string) $partner->contact_email, $text('website'), (string) $partner->contact_phone])->first(fn (string $value): bool => trim($value) !== '', '')],
        ];
        $links = [];
        foreach (PartnerForm::FORM_STEPS as $step) {
            $line = implode(' · ', array_filter($values[$step], fn (string $value): bool => trim($value) !== ''));
            // Sans icône, comme la page « Informations » d'une annonce (« page informations partenaire tous liens n'ont pas
            // d'icône », décision 2026-12-20-informations-partenaire-sans-icone).
            $links[] = $this->entry($step, PartnerForm::stepLabel($step), null, $line !== '' ? $line : null, [
                'form' => PartnerForm::name(),
                'record' => PartnerForm::stepRecord($partner, $step),
            ]);
        }

        // Sous le titre, le nom du partenaire, comme « Membres » (décision 2026-12-17-membres-nom-du-partenaire).
        return ['title' => __('partner::partner.space.information'), 'subtitle' => (string) $partner->getTranslation('name', $locale), 'data' => $links];
    }

    /**
     * « Informations » à lire : son logo en tête, puis une ligne par information, « Non renseigné » si elle manque ; aucune
     * ne s'ouvre (contrat 2026-12-23-ce-que-peut-un-membre-d-un-partenaire).
     *
     * @return array<string, mixed>
     */
    private function readInformation(Partner $partner): array
    {
        $locale = app()->getLocale();
        $rows = [];
        foreach (array_merge(PartnerForm::STEP_FIELDS['presentation'], PartnerForm::STEP_FIELDS['contact']) as $field) {
            $value = trim((string) ($partner->isTranslatableAttribute($field) ? $partner->getTranslation($field, $locale) : $partner->getAttribute($field)));
            $rows[] = $this->row($field, (string) __('partner::partner.fields.'.$field), $value === '' ? (string) __('partner::partner.space.no_logo') : $value);
        }
        $logo = $partner->logoUrl('list');
        if ($logo === null) {
            $rows[] = $this->row('logo', (string) __('partner::partner.fields.logo'), (string) __('partner::partner.space.no_logo'));
        }

        return [
            'title' => __('partner::partner.space.information'),
            'subtitle' => (string) $partner->getTranslation('name', $locale),
            ...($logo === null ? [] : ['header' => ['image' => MediaUrl::onRequestHost($logo), 'image_placeholder' => false, 'image_shape' => 'square']]),
            'data' => $rows,
        ];
    }

    /**
     * Ses pastilles, comme sa carte de « Mes partenaires », sur sa page et sa page « Abonnement » : pas encore validé, sa
     * validation seule ; validé, son affichage ; puis « Paiement en attente » quand un abonnement attend son paiement.
     *
     * @return list<array{label: string, tone: string}>
     */
    private function tags(Partner $partner): array
    {
        return $partner->stateTags();
    }

    /**
     * Quand il a déjà un abonnement ou qu'il est validé, pour tous ses comptes : `space` les a déjà vérifiés ; chaque action
     * de la page garde son droit (contrat 2026-12-23-ce-que-peut-un-membre-d-un-partenaire).
     */
    private function showsSubscription(Partner $partner): bool
    {
        return $partner->isPublishedForDisplay() || $partner->subscriptions()->exists();
    }

    /**
     * « Abonnement » (décision 2026-12-17-page-abonnement-partenaire) : son abonnement en attente de paiement, sinon son
     * dernier validé, sinon son dernier ; sa pastille de statut ; sa formule et son prix, sa période (validé), sa
     * référence, comment payer (en attente) ou le motif (refusé) ; « Messages », son fil ; en bas, « Prolonger
     * l'abonnement » quand c'est possible.
     *
     * @return array<string, mixed>|null
     */
    private function subscription(User $user, Partner $partner): ?array
    {
        if (! $this->showsSubscription($partner)) {
            return null;
        }
        $locale = app()->getLocale();
        $extend = ExtendAction::record($partner, Gate::forUser($user)->allows('extend', $partner));
        if ($partner->hasNoSubscriptionYet()) {
            return $this->noSubscription($partner, $extend);
        }
        $shown = $partner->pendingSubscription()
            ?? $partner->subscriptions()->where('status', SubscriptionStatusEnum::VALIDATED)->latest('processed_at')->latest('id')->first()
            ?? $partner->subscriptions()->latest('id')->first();
        $date = fn ($day): string => $day->copy()->locale($locale)->isoFormat('ll');
        $pack = $partner->subscriptionPack;
        $thread = $pack?->conversationLinkFor(Conversation::TOPIC_SUBSCRIPTION, $user);
        $unread = $pack === null ? 0 : $pack->conversationUnreadFor(Conversation::TOPIC_SUBSCRIPTION, $user);

        $rows = array_values(array_filter([
            $shown->status === SubscriptionStatusEnum::VALIDATED && $pack?->starts_at !== null && $pack->expires_at !== null
                ? $this->row('period', __('subscription::subscription.plans.period'), (string) __('subscription::subscription.history.period', ['from' => $date($pack->starts_at), 'to' => $date($pack->expires_at)], $locale), null, ['ios' => 'calendar', 'android' => 'event'])
                : null,
            // « Paiement », comme sur la page d'un pack, la même icône de billets (décision
            // 2026-12-17-paiement-abonnement-comme-pack) :
            // sa formule, « 3 mois · 5 000 FCFA », et son panneau (sa référence, son statut, comment payer) ; gratuit,
            // « 6 mois · Gratuit » sans lien.
            // Plus de ligne « Abonnement » : sa formule est dans ce panneau.
            $pack === null ? null : $this->entry('payment', __('subscription::subscription.info.menu'), ['ios' => 'banknote', 'android' => 'payments'], implode(' · ', [
                trans_choice('subscription::subscription.months', $shown->months, ['count' => $shown->months], $locale),
                $shown->amount > 0 ? $shown->formattedAmount($locale) : (string) __('subscription::subscription.free', [], $locale),
            ]), $shown->amount > 0 ? ['form' => PackPaymentForm::name(), 'record' => (string) $pack->getKey(), 'opens_in' => 'sheet'] : ['info' => true]),
            $shown->status === SubscriptionStatusEnum::REFUSED && trim((string) $shown->refusal_reason) !== ''
                ? $this->row('reason', __('subscription::subscription.fields.refusal_reason'), (string) $shown->refusal_reason, null, ['ios' => 'exclamationmark.circle', 'android' => 'error'])
                : null,
            // « Messages » : son fil d'abonnement, ses non-lus en deuxième ligne.
            $thread === null ? null : $this->entry('messages', __('subscription::subscription.pack.thread'), ['ios' => 'bubble.left.and.bubble.right', 'android' => 'forum'], $unread === 0 ? null : trans_choice('offer::booking.profile.unread_count', $unread, ['count' => $unread]), ['link' => $thread]),
            // « Supprimer », en lien rouge, quand il ne court pas (décision 2026-12-18-supprimer-abonnement-partout).
            $pack === null ? null : PackCancelExtensionForm::link($pack, $user),
            $pack === null ? null : PackDeleteForm::link($pack, $user),
        ]));

        return [
            'title' => (string) __('subscription::subscription.form.choose_title'),
            'subtitle' => (string) $partner->getTranslation('name', $locale),
            // Sa pastille de statut : « Paiement en attente », « Validé », « Refusé ».
            // Les pastilles de sa page (son affichage, « Paiement en attente ») ; un abonnement refusé, « Refusé » en plus
            // (décision 2026-12-17-page-abonnement-pastilles-du-partenaire).
            'header' => ['tags' => [...$this->tags($partner), ...($shown->status === SubscriptionStatusEnum::REFUSED ? [['label' => $shown->status->label(), 'tone' => $shown->status->tone()]] : [])]],
            'data' => $rows,
            'footer' => $extend === null ? null : ['label' => __('partner::partner.space.extend'), ...self::plansSheet($extend)],
        ];
    }

    /**
     * « Abonnement » sans abonnement encore : son affichage en pastille, « Aucun abonnement » et à quoi il sert ; en bas,
     * « Choisir un abonnement » quand c'est possible (décision 2026-12-17-abonnement-partenaire-toujours-en-page).
     *
     * @return array<string, mixed>
     */
    private function noSubscription(Partner $partner, ?string $extend): array
    {
        return [
            'title' => (string) __('subscription::subscription.form.choose_title'),
            'subtitle' => (string) $partner->getTranslation('name', app()->getLocale()),
            'header' => ['tags' => $this->tags($partner)],
            'data' => [$this->row('none', __('partner::partner.space.no_subscription'), (string) __('subscription::subscription.form.partner_intro'), null, ['ios' => 'creditcard', 'android' => 'credit_card'])],
            'footer' => $extend === null ? null : ['label' => __('partner::partner.space.choose'), ...self::plansSheet($extend)],
        ];
    }

    /**
     * Les formules d'un partenaire, dans un panneau par-dessus sa page ou sa page « Abonnement » (décision
     * 2026-12-17-formules-partenaire-en-panneau).
     *
     * @return array{form: string, record: string, opens_in: string}
     */
    private static function plansSheet(string $record): array
    {
        return ['form' => SubscriptionExtendForm::name(), 'record' => $record, 'opens_in' => 'sheet'];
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

        // Son nom sous le titre, le panneau à la hauteur de ses lignes (décision 2026-12-18-partenaire-nom-sous-la-barre).
        return ['title' => __('partner::partner.notify.changes.menu'), 'subtitle' => self::panelSubtitle($partner), 'fit_content' => true, 'data' => array_values($rows)];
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

        // Comme « Historique » : son nom sous le titre, à la hauteur de ses lignes.
        return ['title' => __('partner::mobile.partners.statistics'), 'subtitle' => self::panelSubtitle($partner), 'fit_content' => true, 'data' => [
            // Le total, puis les 30 derniers jours (décision 2026-12-20-statistiques-partenaires-par-jour).
            $this->row('views', __('partner::mobile.partners.views'), $this->recent($partner, 'views', $views), null, ['ios' => 'eye', 'android' => 'visibility']),
            $this->row('clicks', __('partner::mobile.partners.clicks'), $this->recent($partner, 'clicks', $clicks), null, ['ios' => 'hand.tap', 'android' => 'touch_app']),
            // Le carrousel de l'accueil, sur 30 jours (décision 2026-12-20-statistiques-carrousel-partenaires).
            $this->homeRow($partner),
        ]];
    }

    /** « 63 au total · 20 sur 30 jours » : pas de 7 jours (« je ne veux pas la statistique sur 7 jours »). */
    private function recent(Partner $partner, string $column, int $total): string
    {
        $stats = app(PartnerStatistics::class);
        $locale = app()->getLocale();

        return (string) __('partner::mobile.partners.recent', [
            'total' => ShortCount::format($total, $locale),
            'month' => ShortCount::format($stats->last($partner, $column, 30), $locale),
        ]);
    }

    /**
     * « Carrousel de l'accueil sur 30 jours » : « 12 apparitions · 5 vues · 3 clics » (décision
     * 2026-12-20-statistiques-carrousel-partenaires).
     *
     * @return array<string, mixed>
     */
    private function homeRow(Partner $partner): array
    {
        $stats = app(PartnerStatistics::class);
        $drawn = $stats->last($partner, 'home_appearances', 30);
        $views = $stats->last($partner, 'home_views', 30);
        $clicks = $stats->last($partner, 'home_clicks', 30);
        // « 12 apparitions · 5 vues · 1 clic » : tiré dans le carrousel, vu à l'écran, ouvert (décision
        // 2026-12-20-apparitions-et-vues).
        $value = trans_choice('partner::mobile.partners.drawn', $drawn, ['count' => ShortCount::format($drawn)]).' · '.trans_choice('partner::mobile.partners.seen', $views, ['count' => ShortCount::format($views)]).' · '.trans_choice('partner::mobile.partners.openings', $clicks, ['count' => ShortCount::format($clicks)]);

        return $this->row('home_stats', __('partner::mobile.partners.home_stats'), $value, null, ['ios' => 'rectangle.stack', 'android' => 'view_carousel']);
    }

    /**
     * « En vedette » sur sa page ; sans abonnement encore, pour qui peut en prendre un seulement (contrat 2026-12-20-partenaire-en-vedette) : sans abonnement encore, ses
     * formules directement dans un panneau, « Mettre en vedette » en deuxième ligne, s'il est affiché et qu'une formule
     * lui est proposée ; avec un abonnement, sa page, « En vedette jusqu'au … » ou sa période, « Paiement en attente ».
     *
     * @return array<string, mixed>|null
     */
    private function featuredEntry(User $user, Partner $partner): ?array
    {
        if (! $this->showsSubscription($partner)) {
            return null;
        }
        $locale = app()->getLocale();
        $pack = $partner->featuredPack;
        $extend = ExtendAction::record($partner, Gate::forUser($user)->allows('promote', $partner), Partner::FEATURED);
        if ($pack === null && $extend === null) {
            return null;
        }
        // Avec un abonnement, ses pastilles, comme le lien « Abonnement » : « Expire le 14 janv. 2027 », « Expire dans 3
        // jours », « Expiré le … », « Paiement en attente » (« 2ème ligne lien en vedette si date expire le xxxx »,
        // décision 2026-12-20-mise-en-avant-ligne-expire).
        $line = $pack === null
            ? (string) __('subscription::subscription.promotion.'.Partner::FEATURED.'.buy')
            : implode(' · ', array_column($pack->stateTags($locale), 'label'));
        $target = $pack === null && $extend !== null ? self::plansSheet($extend) : ['menu' => self::name($partner).'.featured'];

        return $this->entry('featured', (string) __('subscription::subscription.promotion.'.Partner::FEATURED.'.label'), ['ios' => 'star.circle', 'android' => 'workspace_premium'], $line, $target);
    }

    /**
     * Sa page « En vedette », comme celle de la mise en avant d'une annonce (contrat 2026-12-20-partenaire-en-vedette) :
     * sans abonnement, à quoi il sert et « Mettre en vedette » en bas ; avec, sa période, son paiement, un refus, ses
     * messages, ses statistiques du carrousel de l'accueil sur 30 jours, « Supprimer » quand il ne court pas, et
     * « Prolonger l'abonnement » en bas.
     *
     * @return array<string, mixed>|null
     */
    private function featuredPage(User $user, Partner $partner): ?array
    {
        if (! $this->showsSubscription($partner)) {
            return null;
        }
        $locale = app()->getLocale();
        $pack = $partner->featuredPack;
        $extend = ExtendAction::record($partner, Gate::forUser($user)->allows('promote', $partner), Partner::FEATURED);
        $base = ['title' => (string) __('subscription::subscription.promotion.'.Partner::FEATURED.'.label'), 'subtitle' => (string) $partner->getTranslation('name', $locale)];
        if ($pack === null) {
            return [
                ...$base,
                'header' => ['tags' => []],
                'data' => [['key' => 'none', 'label' => (string) __('subscription::subscription.promotion.none'), 'description' => (string) __('subscription::subscription.promotion.'.Partner::FEATURED.'.details'), 'info' => true]],
                'footer' => $extend === null ? null : ['label' => __('subscription::subscription.promotion.'.Partner::FEATURED.'.buy'), ...self::plansSheet($extend)],
            ];
        }
        $shown = $pack->pendingSubscription()
            ?? $pack->subscriptions()->where('status', SubscriptionStatusEnum::VALIDATED)->latest('processed_at')->latest('id')->first()
            ?? $pack->subscriptions()->latest('id')->first();
        $date = fn ($day): string => $day->copy()->locale($locale)->isoFormat('ll');
        $thread = $pack->conversationLinkFor(Conversation::TOPIC_SUBSCRIPTION, $user);
        $unread = $pack->conversationUnreadFor(Conversation::TOPIC_SUBSCRIPTION, $user);
        $refused = $shown?->status === SubscriptionStatusEnum::REFUSED;
        $rows = array_values(array_filter([
            $shown?->status === SubscriptionStatusEnum::VALIDATED && $pack->starts_at !== null && $pack->expires_at !== null
                ? $this->row('period', __('subscription::subscription.plans.period'), (string) __('subscription::subscription.history.period', ['from' => $date($pack->starts_at), 'to' => $date($pack->expires_at)], $locale), null, ['ios' => 'calendar', 'android' => 'event'])
                : null,
            $shown === null ? null : $this->entry('payment', __('subscription::subscription.info.menu'), ['ios' => 'banknote', 'android' => 'payments'], $pack->infoLine($shown, $locale), $shown->amount > 0 ? ['form' => PackPaymentForm::name(), 'record' => (string) $pack->getKey(), 'opens_in' => 'sheet'] : ['info' => true]),
            $refused && trim((string) $shown->refusal_reason) !== ''
                ? $this->row('reason', __('subscription::subscription.fields.refusal_reason'), (string) $shown->refusal_reason, null, ['ios' => 'exclamationmark.circle', 'android' => 'error'])
                : null,
            $thread === null ? null : $this->entry('messages', __('subscription::subscription.pack.thread'), ['ios' => 'bubble.left.and.bubble.right', 'android' => 'forum'], $unread === 0 ? null : trans_choice('offer::booking.profile.unread_count', $unread, ['count' => $unread]), ['link' => $thread]),
            // Ses apparitions et ouvertures dans le carrousel de l'accueil, sur 30 jours (décision
            // 2026-12-20-statistiques-carrousel-partenaires).
            $this->homeRow($partner),
            PackCancelExtensionForm::link($pack, $user),
            PackDeleteForm::link($pack, $user),
        ]));

        return [
            ...$base,
            'header' => ['tags' => [...$pack->stateTags($locale), ...($refused ? [['label' => $shown->status->label(), 'tone' => $shown->status->tone()]] : [])]],
            'data' => $rows,
            'footer' => $extend === null ? null : ['label' => __('subscription::subscription.promotion.extend'), ...self::plansSheet($extend)],
        ];
    }

    /** Son nom, sous le titre d'un panneau ; sans nom, rien. */
    private static function panelSubtitle(Partner $partner): ?string
    {
        $name = trim((string) $partner->getTranslation('name', app()->getLocale()));

        return $name === '' ? null : $name;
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
    private function entry(string $key, string $label, ?array $icon, ?string $description, array $target): array
    {
        return ['key' => $key, 'label' => $label, 'icon' => $icon, 'description' => $description, ...$target];
    }
}
