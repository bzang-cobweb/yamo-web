<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Auth\Enums\PermissionEnum;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Spatie\Translatable\HasTranslations;

/**
 * Réglages de l'application, édités dans le back-office (page Application) et
 * servis par `GET /api/v1/app` : description traduite ; « Appliquer le paiement »
 * plus de réglage du paiement (décisions 2026-12-03-sans-paiement-partenaires et 2026-12-03-periode-a-la-publication) :
 * plus de période posée à la publication (décision 2026-12-05-sans-abonnement-gratuit : `offer_display_days` et
 * `partner_display_days` restent en base, plus lues) ; combien de jours avant la fin « Prolonger » apparaît (`offer_extend_days`,
 * `partner_extend_days`, décision 2026-12-04-delai-prolonger-par-type), non servi ; les instructions de paiement des abonnements, par pays (`country_payment_instructions`,
 * décision 2026-12-03-abonnements ; les prix sont ceux des formules, décision 2026-12-04-formules-abonnement), non
 * servies ;
 * âge minimum (`minimum_age`, décision 2026-11-19-age-minimum) ; nombres d'offres par ville et de partenaires
 * sur l'accueil (décision 2026-11-23-accueil-nombres-reglables) ; le compte du back-office prévenu des demandes de
 * partenaire (`partner_notify_user_id`, décision 2026-11-24-partenaire-compte-prevenu), non servi ; ce compte et celui des
 * abonnements se choisissent par pays (`country_partner_notify_users`, `country_subscription_notify_users`, décision 2026-12-23-comptes-prevenus-par-pays) ; le nombre maximal de
 * listes de favoris d'un membre (`max_wishlists`, décision 2026-12-01-limite-listes-reglage). Une seule ligne, obtenue
 * par `Setting::current()`. Le logo n'est pas un réglage : ses fichiers sont
 * livrés avec le code (`public/images/logo`, et dans l'app mobile).
 */
#[Fillable(['description', 'offer_extend_days', 'offer_purge_months', 'partner_extend_days', 'pack_ending_days', 'country_payment_instructions', 'subscription_notify_user_id', 'country_subscription_notify_users', 'partner_notify_user_id', 'country_partner_notify_users', 'partner_invitation_days', 'minimum_age', 'default_role_id', 'max_wishlists', 'review_edit_days', 'cancel_notice_hours', 'answer_reminder_hours', 'home_offers_per_city', 'home_partners', 'home_featured'])]
class Setting extends Model
{
    use HasTranslations;

    /** @var list<string> */
    public array $translatable = ['description'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'offer_extend_days' => 'integer',
            'offer_purge_months' => 'integer',
            'country_payment_instructions' => 'array',
            'subscription_notify_user_id' => 'integer',
            'country_subscription_notify_users' => 'array',
            'country_partner_notify_users' => 'array',
            'partner_extend_days' => 'integer',
            'pack_ending_days' => 'integer',
            'partner_invitation_days' => 'integer',
            'minimum_age' => 'integer',
            'default_role_id' => 'integer',
            'max_wishlists' => 'integer',
            'review_edit_days' => 'integer',
            'cancel_notice_hours' => 'integer',
            'answer_reminder_hours' => 'integer',
            'home_offers_per_city' => 'integer',
            'home_partners' => 'integer',
            'home_featured' => 'integer',
        ];
    }

    /**
     * Les instructions de paiement dans la langue `$locale`, envoyées avec la référence d'un abonnement : celles du pays
     * `$countryId` (décision 2026-12-04-instructions-par-pays) ; plus d'instructions par défaut (décision
     * 2026-12-04-sans-instructions-par-defaut) : un pays sans ligne, ou une langue vide, n'en a pas (`null`).
     */
    public static function paymentInstructions(string $locale, ?int $countryId = null): ?string
    {
        $setting = self::query()->oldest('id')->first();
        if ($setting === null || $countryId === null) {
            return null;
        }
        foreach ((array) $setting->country_payment_instructions as $entry) {
            if (is_array($entry) && (int) ($entry['country_id'] ?? 0) === $countryId) {
                $text = trim((string) (($entry['text'] ?? [])[$locale] ?? ''));

                return $text === '' ? null : $text;
            }
        }

        return null;
    }

    /** « Prolonger » et le compte à rebours, sans réglage : 7 jours avant la fin (décision 2026-12-04-delai-prolonger-par-type). */
    public const EXTEND_DAYS_DEFAULT = 7;

    /** Combien de jours avant la fin d'affichage d'une offre « Prolonger » apparaît. */
    public static function offerExtendDays(): int
    {
        return max(0, (int) (self::query()->oldest('id')->value('offer_extend_days') ?? self::EXTEND_DAYS_DEFAULT));
    }

    /** Sans réglage, une annonce supprimée est effacée après 12 mois (contrat 2026-12-23-supprimer-ou-archiver-une-annonce). */
    public const OFFER_PURGE_MONTHS_DEFAULT = 12;

    /** Après combien de mois une annonce supprimée est effacée pour de bon ; jamais moins d'un mois. */
    public static function offerPurgeMonths(): int
    {
        return max(1, (int) (self::query()->oldest('id')->value('offer_purge_months') ?? self::OFFER_PURGE_MONTHS_DEFAULT));
    }

    /** Combien de jours avant la fin d'affichage d'un partenaire « Prolonger » apparaît. */
    public static function partnerExtendDays(): int
    {
        return max(0, (int) (self::query()->oldest('id')->value('partner_extend_days') ?? self::EXTEND_DAYS_DEFAULT));
    }

    /** « Bientôt terminé », sans réglage : 3 jours avant la fin (contrat 2026-12-22-rappels-de-fin-de-pack). */
    public const PACK_ENDING_DAYS_DEFAULT = 3;

    /** Combien de jours avant la fin d'un pack « Bientôt terminé » part. */
    public static function packEndingDays(): int
    {
        return max(0, (int) (self::query()->oldest('id')->value('pack_ending_days') ?? self::PACK_ENDING_DAYS_DEFAULT));
    }

    /**
     * Le compte du back-office qui reçoit les messages des propriétaires au sujet de leurs abonnements : celui du pays
     * `$countryId`, sinon celui par défaut, ou `null` (décisions 2026-12-04-compte-des-abonnements et
     * 2026-12-23-comptes-prevenus-par-pays).
     */
    public static function subscriptionNotifyUser(?int $countryId = null): ?User
    {
        return self::notifyUser('country_subscription_notify_users', 'subscription_notify_user_id', $countryId);
    }

    /**
     * Le compte du back-office prévenu d'un ajout ou d'une modification de partenaire depuis l'app : celui du pays
     * `$countryId`, sinon celui par défaut, ou `null` (décisions 2026-11-24-partenaire-compte-prevenu et
     * 2026-12-23-comptes-prevenus-par-pays).
     */
    public static function partnerNotifyUser(?int $countryId = null): ?User
    {
        return self::notifyUser('country_partner_notify_users', 'partner_notify_user_id', $countryId);
    }

    /** Le compte du pays dans la liste `$byCountry` ; sans ligne, ou son compte supprimé, celui de `$default`. */
    private static function notifyUser(string $byCountry, string $default, ?int $countryId): ?User
    {
        $setting = self::query()->oldest('id')->first();
        if ($setting === null) {
            return null;
        }
        $row = $countryId === null ? null : collect((array) $setting->getAttribute($byCountry))
            ->first(fn (mixed $entry): bool => is_array($entry) && (int) ($entry['country_id'] ?? 0) === $countryId);
        $chosen = $row === null ? null : User::query()->find($row['user_id'] ?? null);
        if ($chosen !== null) {
            return $chosen;
        }

        return User::query()->find($setting->getAttribute($default));
    }

    /** Sans réglage, une invitation à rejoindre un partenaire reste valable 14 jours (décision 2026-12-06-invitation-partenaire-duree-reglage). */
    public const PARTNER_INVITATION_DAYS_DEFAULT = 14;

    /** Combien de jours une invitation à rejoindre un partenaire reste valable, réglé dans le back-office ; au moins 1. */
    public static function partnerInvitationDays(): int
    {
        return max(1, (int) (self::query()->oldest('id')->value('partner_invitation_days') ?? self::PARTNER_INVITATION_DAYS_DEFAULT));
    }

    /**
     * L'âge minimum pour s'inscrire, ou `null` s'il n'y en a pas. Renseigné, la date
     * de naissance devient obligatoire et doit donner au moins cet âge.
     */
    public static function minimumAge(): ?int
    {
        $age = self::query()->oldest('id')->value('minimum_age');

        return $age === null ? null : (int) $age;
    }

    /**
     * Le rôle donné aux nouveaux comptes inscrits depuis l'app : celui réglé, sinon « membre » (décision
     * 2026-11-29-role-par-defaut). Un rôle qui ouvre le back-office ou le super administrateur n'est jamais donné :
     * « membre » à la place, même si le réglage a été posé autrement que par la page.
     */
    public static function defaultRole(): Role
    {
        $id = self::query()->oldest('id')->value('default_role_id');
        $role = $id === null ? null : self::assignableRoles()->whereKey($id)->first();

        return $role ?? Role::findOrCreate(RoleEnum::MEMBER->value, 'web');
    }

    /**
     * Les rôles qu'on peut donner d'office à l'inscription : ni le super administrateur, ni un rôle qui ouvre le
     * back-office (`admin.access`), qu'un inconnu obtiendrait en créant un compte.
     *
     * @return Builder<Role>
     */
    public static function assignableRoles(): Builder
    {
        return Role::query()
            ->where('name', '!=', RoleEnum::SUPER_ADMIN->value)
            ->whereDoesntHave('permissions', fn (Builder $query): Builder => $query->where('name', PermissionEnum::ACCESS_ADMIN->value));
    }

    /** Sans réglage, 10 listes de favoris nommées au plus par membre (décision 2026-12-01-limite-listes-reglage). */
    public const MAX_WISHLISTS_DEFAULT = 10;

    /**
     * Le nombre maximal de listes de favoris nommées d'un membre (« Récemment consultés » ne compte pas), réglé dans le
     * back-office (décision 2026-12-01-limite-listes-reglage).
     */
    public static function maxWishlists(): int
    {
        return (int) (self::query()->oldest('id')->value('max_wishlists') ?? self::MAX_WISHLISTS_DEFAULT);
    }

    /** Sans réglage, un avis reste modifiable 14 jours après sa publication (décision 2026-12-02-avis-modifiable-14-jours). */
    public const REVIEW_EDIT_DAYS_DEFAULT = 14;

    /** Le nombre de jours pendant lesquels un avis reste modifiable après sa publication, réglé dans le back-office. */
    public static function reviewEditDays(): int
    {
        return (int) (self::query()->oldest('id')->value('review_edit_days') ?? self::REVIEW_EDIT_DAYS_DEFAULT);
    }

    /** Sans réglage, une demande acceptée s'annule jusqu'à 48 heures avant l'arrivée (décision 2026-12-02-annulation-48-heures). */
    public const CANCEL_NOTICE_HOURS_DEFAULT = 48;

    /** Le délai, en heures avant l'arrivée, en deçà duquel une demande acceptée ne s'annule plus ; 0 : jusqu'à la veille. */
    public static function cancelNoticeHours(): int
    {
        return (int) (self::query()->oldest('id')->value('cancel_notice_hours') ?? self::CANCEL_NOTICE_HOURS_DEFAULT);
    }

    /** Sans réglage, l'annonceur est rappelé 72 heures après une demande sans réponse (décision 2026-12-23-rappel-sans-reponse-72-heures). */
    public const ANSWER_REMINDER_HOURS_DEFAULT = 72;

    /** Combien d'heures après la demande part le rappel à l'annonceur qui n'a pas répondu. */
    public static function answerReminderHours(): int
    {
        return (int) (self::query()->oldest('id')->value('answer_reminder_hours') ?? self::ANSWER_REMINDER_HOURS_DEFAULT);
    }

    /** Sans réglage, 10 offres par ville et 10 partenaires sur l'accueil. */
    public const HOME_DEFAULT_COUNT = 10;

    /**
     * Combien d'offres par ville dans les carrousels de l'accueil (décision 2026-11-23-accueil-nombres-reglables).
     */
    public static function homeOffersPerCity(): int
    {
        return (int) (self::query()->oldest('id')->value('home_offers_per_city') ?? self::HOME_DEFAULT_COUNT);
    }

    /**
     * Combien de partenaires, tirés au hasard, dans le carrousel de l'accueil (décision
     * 2026-11-23-accueil-nombres-reglables).
     */
    public static function homePartners(): int
    {
        return (int) (self::query()->oldest('id')->value('home_partners') ?? self::HOME_DEFAULT_COUNT);
    }

    /** Le bloc « À la une » de l'accueil : 2 offres sans réglage, 4 au plus (décision 2026-11-25-bloc-a-la-une). */
    public const HOME_FEATURED_DEFAULT = 2;

    public const HOME_FEATURED_MIN = 2;

    public const HOME_FEATURED_MAX = 4;

    /**
     * Combien d'offres dans le bloc « À la une » de l'accueil (décision 2026-11-25-bloc-a-la-une).
     */
    public static function homeFeatured(): int
    {
        $count = (int) (self::query()->oldest('id')->value('home_featured') ?? self::HOME_FEATURED_DEFAULT);

        return min(max($count, self::HOME_FEATURED_MIN), self::HOME_FEATURED_MAX);
    }

    /**
     * La ligne des réglages, créée vide au premier besoin.
     */
    public static function current(): self
    {
        $setting = self::query()->oldest('id')->firstOrCreate();
        // Une lecture, pas une création : une réponse d'API reste un 200.
        $setting->wasRecentlyCreated = false;

        return $setting;
    }

    /**
     * Description dans la langue courante (repli sur la langue par défaut), ou
     * `null` si aucune n'est saisie.
     */
    public function localizedDescription(): ?string
    {
        $description = (string) $this->getTranslation('description', app()->getLocale());

        return $description === '' ? null : $description;
    }
}
