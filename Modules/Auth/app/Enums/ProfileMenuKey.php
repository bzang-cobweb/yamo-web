<?php

namespace Modules\Auth\Enums;

use App\Support\LegalDocuments;
use Bza\Form\Support\Form;
use Bza\Form\Support\Listing;
use Modules\Auth\Forms\DeleteAccountForm;
use Modules\Auth\Forms\EmailChangeForm;
use Modules\Auth\Forms\EmergencyContactForm;
use Modules\Auth\Forms\IdentityForm;
use Modules\Auth\Forms\LegalForm;
use Modules\Auth\Forms\NotificationSettingsForm;
use Modules\Auth\Forms\PasswordForm;
use Modules\Auth\Forms\PersonalDataForm;
use Modules\Auth\Forms\PersonalInfoForm;
use Modules\Auth\Forms\PhoneChangeForm;
use Modules\Auth\Forms\PreferencesForm;
use Modules\Auth\Forms\PreferredNameForm;
use Modules\Auth\Forms\ProfileVisibilityForm;
use Modules\Auth\Forms\ResidenceForm;
use Modules\Auth\Lists\BlockedMemberListing;
use Modules\Auth\Lists\MemberReportListing;
use Modules\Auth\Lists\UserAddressListing;
use Modules\Auth\Lists\UserPhoneListing;
use Modules\Auth\Models\MemberBlock;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\User;
use Modules\Auth\Services\IdentityDocumentService;
use Modules\Auth\Support\AuthChannels;
use Modules\Auth\Support\Masks;
use Modules\Auth\Support\PhoneNumbers;
use Modules\Auth\Support\PrivacySettings;
use Modules\Location\Models\Country;

/**
 * Les liens possibles du menu du profil : chacun ouvre soit un formulaire, que
 * l'app affiche et envoie selon sa définition (`Form::submission()`), soit une
 * liste (`Listing`), soit un sous-menu (`menu()`), sans les connaître d'avance.
 * Ajouter un lien = un cas ici, son formulaire ou sa liste et ses routes d'API, sans
 * nouvelle version de l'app (décisions 2026-11-17-formulaires-profil-generiques,
 * 2026-11-18-adresses-liste-generique et 2026-11-27-menu-profil-icones-sous-menus).
 * L'ordre du menu et de ses sous-menus est fixé par `ProfileMenuService`.
 */
enum ProfileMenuKey: string
{
    /** « Informations personnelles » : un sous-menu. */
    case PERSONAL = 'personal';
    /** Les informations elles-mêmes (prénom, nom, date de naissance, pays, région, description). */
    case DETAILS = 'details';
    /** Le pseudonyme (`users.name`), seul (décision 2026-11-28-menu-profil-ligne). */
    case PREFERRED_NAME = 'preferred-name';
    case IDENTITY = 'identity';
    case EMAIL = 'email';
    /** Le numéro principal (`users.phone`) : son formulaire, comme l'e-mail (décision 2026-11-29-numero-et-numeros-supplementaires). */
    case PHONE = 'phone';
    /** Les numéros supplémentaires (`user_phones`) : leur liste, sous le numéro principal. */
    case EXTRA_PHONES = 'extra-phones';
    case PASSWORD = 'password';
    /** L'adresse de résidence (décision 2026-11-27-adresse-de-residence). */
    case RESIDENCE = 'residence';
    /** Le contact d'urgence (décision 2026-11-27-contact-d-urgence). */
    case EMERGENCY_CONTACT = 'emergency-contact';
    /** « Confidentialité » : un sous-menu. */
    case PRIVACY = 'privacy';
    /** Dans « Confidentialité » : qui voit le profil, le lieu sous les avis, demander ses données (décision 2026-11-27-confidentialite). */
    case PROFILE_VISIBILITY = 'profile-visibility';
    case PERSONAL_DATA = 'personal-data';
    /** « Mes signalements », s'il en a fait (contrat 2026-12-20-suivi-des-signalements). */
    case REPORTS = 'reports';
    /** « Membres bloqués », s'il en a bloqué (contrat 2026-12-20-bloquer-un-membre). */
    case BLOCKED = 'blocked-members';
    case DELETE_ACCOUNT = 'delete-account';
    /** Les conditions d'utilisation et la politique de confidentialité (décision 2026-11-29-consentements). */
    case LEGAL = 'legal';
    /** Les choix de notifications (décision 2026-11-27-notifications-du-profil). */
    case NOTIFICATIONS = 'notifications';
    case PREFERENCES = 'preferences';
    case ADDRESSES = 'addresses';

    /**
     * Formulaire ouvert par le lien, ou `null` pour un lien vers une liste ou un sous-menu.
     *
     * @return class-string<Form>|null
     */
    public function formClass(): ?string
    {
        return match ($this) {
            self::DETAILS => PersonalInfoForm::class,
            self::PREFERRED_NAME => PreferredNameForm::class,
            self::IDENTITY => IdentityForm::class,
            self::EMAIL => EmailChangeForm::class,
            self::PHONE => PhoneChangeForm::class,
            self::PASSWORD => PasswordForm::class,
            self::RESIDENCE => ResidenceForm::class,
            self::EMERGENCY_CONTACT => EmergencyContactForm::class,
            self::PROFILE_VISIBILITY => ProfileVisibilityForm::class,
            self::PERSONAL_DATA => PersonalDataForm::class,
            self::DELETE_ACCOUNT => DeleteAccountForm::class,
            self::LEGAL => LegalForm::class,
            self::NOTIFICATIONS => NotificationSettingsForm::class,
            self::PREFERENCES => PreferencesForm::class,
            default => null,
        };
    }

    /**
     * Liste ouverte par le lien, ou `null`.
     *
     * @return class-string<Listing>|null
     */
    public function listingClass(): ?string
    {
        return match ($this) {
            self::ADDRESSES => UserAddressListing::class,
            // Les numéros supplémentaires (décision 2026-11-29-numero-et-numeros-supplementaires).
            self::EXTRA_PHONES => UserPhoneListing::class,
            self::REPORTS => MemberReportListing::class,
            self::BLOCKED => BlockedMemberListing::class,
            default => null,
        };
    }

    /**
     * Le sous-menu ouvert par le lien (`GET /me/menu/{menu}`), ou `null`.
     */
    public function menu(): ?string
    {
        return match ($this) {
            self::PERSONAL, self::PRIVACY => $this->value,
            default => null,
        };
    }

    /**
     * Nom du formulaire dans l'API (`auth.profile.personal`), que l'app ouvre.
     */
    public function form(): ?string
    {
        $class = $this->formClass();

        return $class === null ? null : $class::name();
    }

    /**
     * Nom de la liste dans l'API (`auth.addresses`), que l'app ouvre.
     */
    public function list(): ?string
    {
        $class = $this->listingClass();

        return $class === null ? null : $class::name();
    }

    /**
     * Un formulaire qui s'ouvre en page, poussée dans la pile, au lieu d'une modale : des réglages qu'on parcourt
     * (décision 2026-11-29-notifications-et-preferences-en-page).
     */
    public function opensAsPage(): bool
    {
        return in_array($this, [self::NOTIFICATIONS, self::PREFERENCES], true);
    }

    /**
     * La cible servie : `form` (avec `page`, ouvert en page), `list` ou `menu`.
     *
     * @return array{form: string, page?: true}|array{list: string}|array{menu: string}
     */
    public function target(): array
    {
        return match (true) {
            $this->form() !== null && $this->opensAsPage() => ['form' => $this->form(), 'page' => true],
            $this->form() !== null => ['form' => $this->form()],
            $this->menu() !== null => ['menu' => $this->menu()],
            default => ['list' => (string) $this->list()],
        };
    }

    /**
     * Le symbole devant le libellé : SF Symbols sur iOS, Material ailleurs
     * (décision 2026-11-27-menu-profil-icones-sous-menus).
     *
     * @return array{ios: string, android: string}
     */
    public function icon(): array
    {
        [$ios, $android] = match ($this) {
            self::PERSONAL => ['person.crop.circle', 'account_circle'],
            self::DETAILS => ['person.text.rectangle', 'badge'],
            self::PREFERRED_NAME => ['person.crop.square', 'face'],
            self::IDENTITY => ['checkmark.shield', 'verified_user'],
            self::EMAIL => ['envelope', 'mail'],
            self::PHONE => ['phone', 'call'],
            self::EXTRA_PHONES => ['phone.badge.plus', 'add_call'],
            self::PASSWORD => ['key', 'key'],
            self::RESIDENCE => ['house', 'home'],
            self::EMERGENCY_CONTACT => ['cross.case', 'emergency'],
            self::PRIVACY => ['lock', 'lock'],
            self::PROFILE_VISIBILITY => ['eye', 'visibility'],
            self::PERSONAL_DATA => ['square.and.arrow.down', 'download'],
            self::REPORTS => ['exclamationmark.bubble', 'report'],
            self::BLOCKED => ['hand.raised', 'block'],
            self::DELETE_ACCOUNT => ['trash', 'delete'],
            self::LEGAL => ['doc.text', 'description'],
            self::NOTIFICATIONS => ['bell', 'notifications'],
            self::PREFERENCES => ['gearshape', 'settings'],
            self::ADDRESSES => ['mappin.and.ellipse', 'location_on'],
        };

        return ['ios' => $ios, 'android' => $android];
    }

    /**
     * Proposé à ce compte : « Mes signalements » seulement s'il en a fait (contrat 2026-12-20-suivi-des-signalements),
     * « Membres bloqués » seulement s'il en a bloqué (contrat 2026-12-20-bloquer-un-membre).
     */
    public function isAvailableFor(User $user): bool
    {
        if (! $this->isAvailable()) {
            return false;
        }

        return match ($this) {
            self::REPORTS => MemberReport::query()->where('reporter_id', $user->getKey())->exists(),
            self::BLOCKED => MemberBlock::query()->where('blocker_id', $user->getKey())->exists(),
            default => true,
        };
    }

    /**
     * Le lien d'un canal désactivé (`AuthChannels`) n'est jamais proposé.
     */
    public function isAvailable(): bool
    {
        return match ($this) {
            self::EMAIL => AuthChannels::email(),
            self::PHONE, self::EXTRA_PHONES => AuthChannels::phone(),
            default => true,
        };
    }

    /**
     * Libellé montré à l'utilisateur.
     */
    public function labelFor(User $user): string
    {
        return __('auth::mobile.profile.'.match ($this) {
            self::PERSONAL => 'personalInfo',
            self::DETAILS => 'details',
            self::PREFERRED_NAME => 'preferredName',
            self::IDENTITY => 'identity',
            self::EMAIL => 'email',
            self::PHONE => 'phone',
            self::EXTRA_PHONES => 'extraPhones',
            self::PASSWORD => 'password',
            self::RESIDENCE => 'residence',
            self::EMERGENCY_CONTACT => 'emergencyContact',
            self::PRIVACY => 'privacy',
            self::PROFILE_VISIBILITY => 'profileVisibility',
            self::PERSONAL_DATA => 'personalData',
            self::REPORTS => 'reports',
            self::BLOCKED => 'blockedMembers',
            self::DELETE_ACCOUNT => 'deleteAccount',
            self::LEGAL => 'legal',
            self::NOTIFICATIONS => 'notifications',
            self::PREFERENCES => 'preferences',
            self::ADDRESSES => 'addresses',
        });
    }

    /**
     * La ligne grise sous le libellé (décision 2026-11-28-menu-profil-ligne) : la valeur actuelle, masquée s'il le
     * faut, sinon « Non renseigné » ; `null` pour un lien qui n'en a pas.
     */
    public function descriptionFor(User $user): ?string
    {
        $value = match ($this) {
            self::DETAILS => trim($user->first_name.' '.$user->last_name),
            self::PREFERRED_NAME => (string) $user->name,
            // En entier : son propre compte, connecté (décision 2026-12-12-profil-email-telephone-entiers).
            self::EMAIL => self::withState($user->email, $user->email_verified_at !== null, 'emailNotVerified'),
            self::PHONE => self::withState($user->phone === null ? null : PhoneNumbers::international($user->phone), $user->phone_verified_at !== null, 'phoneNotVerified'),
            // Un compte connecté a toujours un mot de passe (décision 2026-11-29-mot-de-passe-toujours-renseigne).
            self::PASSWORD => '••••••••',
            self::RESIDENCE => self::residence($user),
            self::EMERGENCY_CONTACT => (string) Masks::phone($user->emergencyContact()->value('phone')),
            self::IDENTITY => self::identity($user),
            // « Confidentialité » : le réglage actuel, ou ce que fait le lien (décision 2026-11-30-confidentialite-sans-icones).
            self::PROFILE_VISIBILITY => __('auth::privacy.visibility.options.'.$user->privacySettings()[PrivacySettings::VISIBILITY], ['app' => config('app.name')]),
            self::PERSONAL_DATA => __('auth::mobile.profile.privacyLines.personalData'),
            self::REPORTS => self::reports($user),
            self::BLOCKED => trans_choice('auth::block.members_count', $count = MemberBlock::query()->where('blocker_id', $user->getKey())->count(), ['count' => $count]),
            self::LEGAL => __('auth::mobile.profile.privacyLines.legal', ['version' => $user->terms_version ?? LegalDocuments::version()]),
            self::DELETE_ACCOUNT => __('auth::mobile.profile.privacyLines.deleteAccount', ['days' => (int) config('auth.account_deletion.grace_days')]),
            default => null,
        };

        if ($value === null) {
            return null;
        }

        return $value === '' ? __('auth::mobile.profile.notProvided') : $value;
    }

    /** « 1 en cours · 2 traités ». */
    private static function reports(User $user): string
    {
        $reports = MemberReport::query()->where('reporter_id', $user->getKey());
        $pending = (clone $reports)->whereNull('handled_at')->count();
        $handled = (clone $reports)->whereNotNull('handled_at')->count();

        return implode(' · ', array_filter([
            $pending > 0 ? trans_choice('auth::mobile.profile.privacyLines.reportsPending', $pending, ['count' => $pending]) : null,
            $handled > 0 ? trans_choice('auth::mobile.profile.privacyLines.reportsHandled', $handled, ['count' => $handled]) : null,
        ]));
    }

    /**
     * La valeur masquée, suivie de « · non vérifiée » s'il y a lieu ; vide sans valeur.
     */
    private static function withState(?string $value, bool $verified, string $notVerified): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        if ($verified) {
            return $value;
        }

        return $value.' · '.__('auth::mobile.profile.'.$notVerified);
    }

    /**
     * « Ville, Pays » de l'adresse de résidence (la rue n'est pas montrée) ; vide sans résidence.
     */
    private static function residence(User $user): string
    {
        $address = $user->residence()->with('address.country')->first()?->address;

        if ($address === null) {
            return '';
        }

        return implode(', ', array_filter([trim((string) $address->city), $address->country?->label()]));
    }

    /**
     * « Pays · type de pièce » de l'identification ; vide si rien n'est renseigné.
     */
    private static function identity(User $user): string
    {
        $country = $user->identity_country_id === null ? null : Country::query()->find($user->identity_country_id)?->label();
        // Une pièce envoyée, pas encore validée par l'équipe : « non vérifié » à la suite (décision
        // 2026-11-29-identite-non-verifiee-dans-le-menu).
        $pending = app(IdentityDocumentService::class)->isPending($user);

        return implode(' · ', array_filter([
            $country,
            $user->identity_document_type?->label(),
            $pending ? __('auth::mobile.profile.identityNotVerified') : null,
        ]));
    }
}
