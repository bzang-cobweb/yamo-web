<?php

namespace Modules\Auth\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;
use Modules\Auth\Contracts\MemberModeration;
use Modules\Auth\Database\Factories\UserFactory;
use Modules\Auth\Enums\GenderEnum;
use Modules\Auth\Enums\IdentityDocumentType;
use Modules\Auth\Enums\PermissionEnum;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Notifications\Channels\SmsChannel;
use Modules\Auth\Services\AccountClosureService;
use Modules\Auth\Services\AvatarService;
use Modules\Auth\Services\IdentityDocumentService;
use Modules\Auth\Support\AuthChannels;
use Modules\Auth\Support\NotificationSettings;
use Modules\Auth\Support\PrivacySettings;
use Modules\Location\Models\Address;
use Modules\Location\Models\Country;
use Modules\Location\Models\Region;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'first_name', 'last_name', 'gender', 'birth_date', 'country_id', 'region_id', 'description', 'email', 'phone', 'phone_country_id', 'locale', 'appearance', 'password'])]
#[Hidden(['password', 'remember_token'])]
#[UseFactory(UserFactory::class)]
class User extends Authenticatable implements FilamentUser, HasAvatar, HasLocalePreference, HasMedia, HasName
{
    /** Le nom d'un membre (son pseudonyme, `name`) : 30 caractères au plus (« limiter à 30 caractère le nom d'un membre »). */
    public const NAME_MAX_LENGTH = 30;

    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, InteractsWithMedia, Notifiable, SoftDeletes;

    /**
     * Un compte supprimé, même de façon récupérable, emporte ses jetons d'API :
     * Sanctum ne les supprime pas lui-même (relation polymorphe, sans clé
     * étrangère). Sa photo, elle, ne part qu'une fois le compte vidé (`AccountEmptyingService`).
     */
    protected static function booted(): void
    {
        static::deleting(fn (User $user) => $user->tokens()->delete());
        // Restauré par l'équipe après une fermeture : il retrouve ses identifiants, et son fil le dit (contrat
        // 2026-12-21-mesures-d-un-signalement).
        static::restored(function (User $user): void {
            if ($user->isClosed()) {
                app(AccountClosureService::class)->restored($user);
            }
            // L'autre membre d'un séjour encore en cours apprend qu'il est de nouveau joignable.
            if (! $user->isSuspended() && app()->bound(MemberModeration::class)) {
                app(MemberModeration::class)->reactivateAccount($user);
            }
        });
        // Vidé, un compte ne revient plus (contrat 2026-12-22-compte-vide-au-lieu-d-efface).
        static::restoring(fn (User $user): ?bool => $user->isEmptied() ? false : null);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'gender' => GenderEnum::class,
            'birth_date' => 'date',
            'phone_verified_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'identified_at' => 'datetime',
            'identity_consented_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'identity_document_type' => IdentityDocumentType::class,
            'notification_settings' => 'array',
            'privacy_settings' => 'array',
            // Suspendu par l'équipe (contrat 2026-12-20-suspension-et-suite-des-signalements).
            'suspended_at' => 'datetime',
            // Fermé par l'équipe (contrat 2026-12-21-mesures-d-un-signalement).
            'closed_at' => 'datetime',
            // Vidé de ses données personnelles (contrat 2026-12-22-compte-vide-au-lieu-d-efface).
            'emptied_at' => 'datetime',
        ];
    }

    /** Vu dans ces dernières minutes : en ligne. */
    public const ONLINE_MINUTES = 5;

    /** @return BelongsTo<Country, $this> */
    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    /** @return BelongsTo<Region, $this> */
    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    /** Pays qui a délivré sa pièce d'identité (décision 2026-11-27-identite-pays-et-type-de-piece). @return BelongsTo<Country, $this> */
    public function identityCountry(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'identity_country_id');
    }

    /** Pays de l'indicatif du téléphone. @return BelongsTo<Country, $this> */
    public function phoneCountry(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'phone_country_id');
    }

    /**
     * Ses adresses, chacune avec son destinataire, dans l'ordre de création ;
     * l'adresse elle-même peut être partagée avec d'autres comptes (décision
     * 2026-11-18-adresse-du-compte-modele).
     *
     * @return HasMany<UserAddress, $this>
     */
    public function addresses(): HasMany
    {
        return $this->hasMany(UserAddress::class)->orderBy('id');
    }

    /**
     * Son adresse de résidence : une de ses adresses, marquée, une seule (décision 2026-11-27-adresse-de-residence).
     *
     * @return HasOne<UserAddress, $this>
     */
    public function residence(): HasOne
    {
        return $this->hasOne(UserAddress::class)->where('is_residence', true);
    }

    /**
     * L'adresse de sa résidence, avec sa région et son pays, ou `null` : là où on lit sa ville, sa région et son pays
     * (décision 2026-12-07-pays-region-de-la-residence).
     */
    public function residenceAddress(): ?Address
    {
        return $this->residence()->with(['address.region', 'address.country'])->first()?->address;
    }

    /**
     * Son contact d'urgence, un seul (décision 2026-11-27-contact-d-urgence).
     *
     * @return HasOne<EmergencyContact, $this>
     */
    public function emergencyContact(): HasOne
    {
        return $this->hasOne(EmergencyContact::class);
    }

    /**
     * Ses numéros supplémentaires, dans l'ordre d'ajout ; le principal reste `phone` (décision 2026-11-27-plusieurs-numeros).
     *
     * @return HasMany<UserPhone, $this>
     */
    public function phones(): HasMany
    {
        return $this->hasMany(UserPhone::class)->orderBy('id');
    }

    /**
     * En ligne : vu par l'API dans les `ONLINE_MINUTES` dernières minutes.
     */
    protected function isOnline(): Attribute
    {
        return Attribute::get(fn (): bool => $this->last_seen_at !== null && ! $this->trashed()
            && $this->last_seen_at->gte(now()->subMinutes(self::ONLINE_MINUTES)));
    }

    /**
     * « Prénom Nom », pour l'affichage ; vidé, son nom d'utilisateur les remplace.
     */
    protected function fullName(): Attribute
    {
        return Attribute::get(fn (): string => trim($this->first_name.' '.$this->last_name) ?: (string) $this->name);
    }

    /**
     * Le nom montré aux autres membres : le nom d'utilisateur, à défaut le prénom (décision
     * 2026-12-07-nom-affiche-membre). Les membres d'un partenaire gardent « Prénom Nom » (`full_name`).
     */
    protected function displayName(): Attribute
    {
        return Attribute::get(function (): string {
            $name = trim((string) $this->name);

            return $name !== '' ? $name : trim((string) $this->first_name);
        });
    }

    /**
     * Photo de profil : un seul fichier (une nouvelle photo remplace l'ancienne),
     * déjà optimisé en WebP par `AvatarService`. Supprimer le compte la supprime.
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(AvatarService::COLLECTION)
            ->singleFile()
            ->acceptsMimeTypes(['image/webp'])
            ->useDisk('public');

        // Les documents d'identité, privés, que l'équipe regarde au back-office (décision 2026-11-25-identification).
        $this->addMediaCollection(IdentityDocumentService::COLLECTION)
            ->acceptsMimeTypes(IdentityDocumentService::acceptedMimeTypes())
            ->useDisk(IdentityDocumentService::DISK);
    }

    /** L'équipe a vérifié ses documents et rempli sa date d'identification (décision 2026-11-25-identification). */
    public function isIdentified(): bool
    {
        return $this->identified_at !== null;
    }

    /**
     * Une conversion par endroit où la photo s'affiche (`AvatarService::conversions()`, décision
     * 2026-11-24-avatar-photos-offre-conversions) : un carré recadré au centre, produit tout de suite (aucune file
     * d'attente ne tourne).
     */
    public function registerMediaConversions(?Media $media = null): void
    {
        foreach (AvatarService::conversions() as $name => $size) {
            $this->addMediaConversion((string) $name)
                ->performOnCollections(AvatarService::COLLECTION)
                ->fit(Fit::Crop, (int) $size, (int) $size)
                ->format('webp')
                ->quality(AvatarService::quality())
                ->nonOptimized()
                ->nonQueued();
        }
    }

    /**
     * L'adresse de la photo de profil ; avec `$conversion` (`list`, `detail`), celle de sa
     * conversion, ou celle de la photo tant que la conversion n'est pas produite ; `null` sans photo.
     */
    public function avatarUrl(?string $conversion = null): ?string
    {
        $media = $this->getFirstMedia(AvatarService::COLLECTION);
        if ($media === null) {
            return null;
        }
        if ($conversion === null) {
            return $media->getUrl();
        }
        if (! $media->hasGeneratedConversion($conversion)) {
            return $media->getUrl();
        }

        return $media->getUrl($conversion);
    }

    /**
     * La photo de profil montrée aux autres membres : seulement s'il l'a permis dans « Visibilité du profil »
     * (décision 2026-11-29-identifies-et-photo-de-profil) ; `null` sinon, sans photo, ou son compte supprimé.
     */
    public function publicAvatarUrl(?string $conversion = null): ?string
    {
        return ! $this->trashed() && $this->privacySettings()[PrivacySettings::SHOW_PHOTO] ? $this->avatarUrl($conversion) : null;
    }

    public function getFilamentAvatarUrl(): ?string
    {
        return $this->avatarUrl('list');
    }

    /**
     * Initiales pour l'avatar : première lettre du prénom et du nom, sinon du
     * pseudonyme ; en majuscules et sans accent (« Élodie Ängel » → « EA »).
     */
    protected function initials(): Attribute
    {
        return Attribute::get(function (): string {
            $letters = collect([$this->first_name, $this->last_name])
                ->map(fn (?string $part): string => mb_substr(trim((string) $part), 0, 1))
                ->implode('');

            if ($letters === '') {
                $letters = mb_substr(trim((string) $this->name), 0, 1);
            }

            return Str::upper(Str::ascii($letters));
        });
    }

    public function getFilamentName(): string
    {
        return $this->full_name;
    }

    public function preferredLocale(): string
    {
        return $this->locale;
    }

    /**
     * Les canaux sur lesquels le compte reçoit les notifications (décision
     * 2026-11-19-notifications-reservations) : l'e-mail et le SMS ouverts par
     * l'application (`auth.channels`), si son adresse ou son numéro est vérifié, et
     * si le compte les a gardés pour « Activité du compte ».
     *
     * @return list<string>
     */
    public function notificationChannels(string $group = NotificationSettings::ACCOUNT_ACTIVITY): array
    {
        // Supprimé, il ne reçoit plus rien, même avant d'être vidé.
        if ($this->trashed()) {
            return [];
        }
        $available = [
            NotificationSettings::EMAIL => AuthChannels::email() && $this->email !== null && $this->email_verified_at !== null ? 'mail' : null,
            NotificationSettings::SMS => AuthChannels::phone() && $this->phone !== null && $this->phone_verified_at !== null ? SmsChannel::class : null,
        ];
        // Et seulement ceux que le compte garde pour ce groupe : l'activité de son compte, ou ses messages (décisions
        // 2026-11-27-notifications-du-profil, 2026-11-30-notifications-messages).
        $chosen = array_flip($this->notificationSettings()[$group] ?? []);

        return array_values(array_filter(array_intersect_key($available, $chosen)));
    }

    /**
     * Ses choix de notifications, complétés par les défauts (décision 2026-11-27-notifications-du-profil).
     *
     * @return array{account_activity: list<string>, messages: list<string>, reminders: list<string>, offers: bool, news: bool}
     */
    public function notificationSettings(): array
    {
        return NotificationSettings::resolve($this->notification_settings);
    }

    /** L'apparence de l'app : celle du téléphone, claire ou sombre (décision 2026-11-30-preference-apparence). */
    public const APPEARANCES = ['system', 'light', 'dark'];

    /**
     * Ses réglages de confidentialité, complétés par les défauts (décision 2026-11-27-confidentialite).
     *
     * @return array{profile_visibility: string, show_location: bool}
     */
    public function privacySettings(): array
    {
        return PrivacySettings::resolve($this->privacy_settings);
    }

    /**
     * Le numéro du canal SMS : vérifié seulement.
     */
    public function routeNotificationForSms(Notification $notification): ?string
    {
        return $this->phone_verified_at !== null ? $this->phone : null;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->isSuperAdmin() || $this->hasPermissionTo(PermissionEnum::ACCESS_ADMIN);
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(RoleEnum::SUPER_ADMIN);
    }

    /**
     * Suspendu par l'équipe (contrat 2026-12-20-suspension-et-suite-des-signalements) : plus de connexion, ses annonces
     * et sa page masquées aux autres, jusqu'à sa réactivation.
     */
    public function isSuspended(): bool
    {
        return $this->suspended_at !== null;
    }

    /**
     * Fermé par l'équipe (contrat 2026-12-21-mesures-d-un-signalement) : supprimé, il ne se récupère pas seul et ne se
     * réinscrit pas ; l'équipe peut le restaurer pendant le délai de grâce.
     */
    public function isClosed(): bool
    {
        return $this->closed_at !== null;
    }

    /** Vidé de ses données personnelles (contrat 2026-12-22-compte-vide-au-lieu-d-efface) : son nom d'utilisateur reste. */
    public function isEmptied(): bool
    {
        return $this->emptied_at !== null;
    }

    /** Sa page s'ouvre aux autres et son nom y mène : ni suspendu, ni supprimé. */
    public function hasPage(): bool
    {
        return ! $this->isSuspended() && ! $this->trashed();
    }

    /**
     * Pas suspendus.
     *
     * @param  Builder<User>  $query
     */
    public function scopeNotSuspended(Builder $query): void
    {
        $query->whereNull($query->qualifyColumn('suspended_at'));
    }

    /** @return BelongsTo<User, $this> qui l'a suspendu */
    public function suspender(): BelongsTo
    {
        return $this->belongsTo(self::class, 'suspended_by');
    }
}
