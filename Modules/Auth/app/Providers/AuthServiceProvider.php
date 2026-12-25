<?php

namespace Modules\Auth\Providers;

use Bza\Form\Support\FormRegistry;
use Bza\Form\Support\ListingRegistry;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Modules\Auth\Console\CreateUserCommand;
use Modules\Auth\Console\OpenMemberReportThreadsCommand;
use Modules\Auth\Console\PurgeDeletedAccountsCommand;
use Modules\Auth\Contracts\EmptiesAccount;
use Modules\Auth\Forms\CodeForm;
use Modules\Auth\Forms\DeleteAccountForm;
use Modules\Auth\Forms\EmailChangeForm;
use Modules\Auth\Forms\EmailVerifyForm;
use Modules\Auth\Forms\EmergencyContactForm;
use Modules\Auth\Forms\ForgotPasswordForm;
use Modules\Auth\Forms\IdentityForm;
use Modules\Auth\Forms\LegalForm;
use Modules\Auth\Forms\LoginForm;
use Modules\Auth\Forms\MemberBlockForm;
use Modules\Auth\Forms\MemberMeasureMessageForm;
use Modules\Auth\Forms\MemberReportForm;
use Modules\Auth\Forms\MemberReportMessageForm;
use Modules\Auth\Forms\NotificationSettingsForm;
use Modules\Auth\Forms\PasswordForm;
use Modules\Auth\Forms\PersonalDataForm;
use Modules\Auth\Forms\PersonalInfoForm;
use Modules\Auth\Forms\PhoneChangeForm;
use Modules\Auth\Forms\PhoneVerifyForm;
use Modules\Auth\Forms\PreferencesForm;
use Modules\Auth\Forms\PreferredNameForm;
use Modules\Auth\Forms\ProfileVisibilityForm;
use Modules\Auth\Forms\RegisterForm;
use Modules\Auth\Forms\RegisterStartForm;
use Modules\Auth\Forms\ResetPasswordForm;
use Modules\Auth\Forms\ResidenceForm;
use Modules\Auth\Forms\SessionNewPasswordForm;
use Modules\Auth\Forms\UserAddressForm;
use Modules\Auth\Forms\UserPhoneForm;
use Modules\Auth\Lists\BlockedMemberListing;
use Modules\Auth\Lists\MemberReportListing;
use Modules\Auth\Lists\UserAddressListing;
use Modules\Auth\Lists\UserPhoneListing;
use Modules\Auth\Models\MemberMeasure;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\Permission;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Auth\Models\UserAddress;
use Modules\Auth\Models\UserPhone;
use Modules\Auth\Policies\MemberMeasurePolicy;
use Modules\Auth\Policies\MemberReportPolicy;
use Modules\Auth\Policies\PermissionPolicy;
use Modules\Auth\Policies\RolePolicy;
use Modules\Auth\Policies\UserAddressPolicy;
use Modules\Auth\Policies\UserPhonePolicy;
use Modules\Auth\Policies\UserPolicy;
use Modules\Auth\Services\AccountDataEmptier;
use Modules\Auth\Sms\LogSmsSender;
use Modules\Auth\Sms\SmsSender;
use Modules\Auth\Support\ProfileMenuLinks;
use Modules\Auth\Support\ProfileSubMenus;
use Modules\Conversation\Lists\ConversationListing;
use Modules\Conversation\Models\Conversation;
use Nwidart\Modules\Support\ModuleServiceProvider;

class AuthServiceProvider extends ModuleServiceProvider
{
    /**
     * SMS écrits dans le journal tant qu'aucun fournisseur n'est choisi.
     *
     * @var array<class-string, class-string>
     */
    public array $bindings = [SmsSender::class => LogSmsSender::class];

    /**
     * Liens du menu du profil inscrits par les autres modules.
     *
     * @var array<class-string, class-string>
     */
    public array $singletons = [ProfileMenuLinks::class => ProfileMenuLinks::class, ProfileSubMenus::class => ProfileSubMenus::class];

    public function boot(): void
    {
        parent::boot();

        // Ce que ce module efface d'un compte qu'on vide (contrat 2026-12-22-compte-vide-au-lieu-d-efface).
        $this->app->tag(AccountDataEmptier::class, EmptiesAccount::TAG);

        Gate::policy(User::class, UserPolicy::class);
        // Les signalements de membres, dans le back-office (décision 2026-12-20-signaler-un-membre).
        Gate::policy(MemberReport::class, MemberReportPolicy::class);
        Gate::policy(MemberMeasure::class, MemberMeasurePolicy::class);
        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(Permission::class, PermissionPolicy::class);
        Gate::policy(UserAddress::class, UserAddressPolicy::class);
        Gate::policy(UserPhone::class, UserPhonePolicy::class);

        // Le groupe « Compte » du menu du profil, en tête (décision 2026-11-19-contrat-reservations-logements-profil).
        $this->app->make(ProfileMenuLinks::class)->addGroup(ProfileMenuLinks::ACCOUNT, fn (): string => __('auth::navigation.profile_groups.account'), 10);

        // Formulaires servis à l'app mobile (module Form).
        $registry = $this->app->make(FormRegistry::class);
        $registry->register(LoginForm::class);
        // « Signaler » un membre (décision 2026-12-20-signaler-un-membre).
        $registry->register(MemberReportForm::class);
        // Écrire à l'équipe dans le fil de son signalement (contrat 2026-12-20-suivi-des-signalements).
        $registry->register(MemberReportMessageForm::class);
        // Écrire à l'équipe dans le fil d'une mesure (contrat 2026-12-21-mesures-d-un-signalement).
        $registry->register(MemberMeasureMessageForm::class);
        // « Bloquer » / « Débloquer » un membre (contrat 2026-12-20-bloquer-un-membre).
        $registry->register(MemberBlockForm::class);
        $registry->register(RegisterStartForm::class);
        $registry->register(PersonalInfoForm::class);
        $registry->register(PreferredNameForm::class);
        // Les conditions d'utilisation et la politique de confidentialité (décision 2026-11-29-consentements).
        $registry->register(LegalForm::class);
        $registry->register(IdentityForm::class);
        $registry->register(PasswordForm::class);
        $registry->register(DeleteAccountForm::class);
        $registry->register(PreferencesForm::class);
        $registry->register(NotificationSettingsForm::class);
        $registry->register(RegisterForm::class);
        $registry->register(SessionNewPasswordForm::class);
        $registry->register(CodeForm::class);
        $registry->register(EmailChangeForm::class);
        $registry->register(PhoneChangeForm::class);
        $registry->register(EmailVerifyForm::class);
        $registry->register(PhoneVerifyForm::class);
        $registry->register(ProfileVisibilityForm::class);
        $registry->register(PersonalDataForm::class);
        $registry->register(ForgotPasswordForm::class);
        $registry->register(ResetPasswordForm::class);
        $registry->register(UserAddressForm::class);
        $registry->register(ResidenceForm::class);
        $registry->register(EmergencyContactForm::class);
        $registry->register(UserPhoneForm::class);

        // Listes servies à l'app : « Mes adresses » (décision 2026-11-18-useraddress-dans-auth).
        $this->app->make(ListingRegistry::class)->register(UserAddressListing::class);
        // « Mes numéros » (décision 2026-11-27-plusieurs-numeros).
        $this->app->make(ListingRegistry::class)->register(UserPhoneListing::class);
        // « Mes signalements » (contrat 2026-12-20-suivi-des-signalements).
        $this->app->make(ListingRegistry::class)->register(MemberReportListing::class);
        // « Membres bloqués » (contrat 2026-12-20-bloquer-un-membre).
        $this->app->make(ListingRegistry::class)->register(BlockedMemberListing::class);
        // Le fil d'un signalement, sous son type court (décision 2026-12-16-types-des-conversations).
        Conversation::subjectType('member_report', MemberReport::class);
        // Le fil d'une mesure prise sur un membre (contrat 2026-12-21-mesures-d-un-signalement).
        Conversation::subjectType('member_measure', MemberMeasure::class);
        // « Signalements » dans « Concerne » de « Messages », après les annonces et les partenaires, et son statut
        // (« mettre le type signalement dans concerne et ses statuts quand il est sélectionné »).
        $this->app->booted(fn () => self::reportsInMessages());
        $this->app->booted(fn () => self::measuresInMessages());

        // Connexion API : 5 essais par minute pour un même identifiant (e-mail ou
        // numéro) depuis une même adresse ; à l'étape du mot de passe, pour un même défi.
        RateLimiter::for('auth-login', fn (Request $request): Limit => Limit::perMinute(5)
            ->by(Str::lower((string) ($request->input('email') ?: $request->input('phone_country').$request->input('phone') ?: $request->input('challenge'))).'|'.$request->ip()));
        // Inscription : 5 demandes par minute depuis une même adresse.
        RateLimiter::for('auth-register', fn (Request $request): Limit => Limit::perMinute(5)->by((string) $request->ip()));
        // Codes (envoi, validation, renvoi) : 10 appels par minute depuis une même adresse.
        RateLimiter::for('auth-codes', fn (Request $request): Limit => Limit::perMinute(10)->by((string) $request->ip()));
    }

    /** « Concerne » : « Signalements », son sujet et ses statuts (« En cours », « Traité »). */
    private static function reportsInMessages(): void
    {
        $reports = fn (Builder $query) => $query->where('conversations.subject_type', Conversation::typeOf(MemberReport::class))->where('conversations.topic', MemberReport::TOPIC);
        ConversationListing::about(
            'reports',
            fn (): string => (string) __('auth::report.plural'),
            $reports,
            [
                MemberReport::TOPIC => [
                    'label' => fn (): string => (string) __('auth::report.singular'),
                    'apply' => $reports,
                    'status' => [
                        'options' => fn (): array => ['pending' => (string) __('auth::report.mine.pending'), 'handled' => (string) __('auth::report.mine.handled')],
                        'apply' => fn (Builder $query, array $statuses) => $query->whereIn('conversations.subject_id', MemberReport::query()->select('id')->where(function (Builder $status) use ($statuses): void {
                            if (in_array('pending', $statuses, true)) {
                                $status->orWhereNull('handled_at');
                            }
                            if (in_array('handled', $statuses, true)) {
                                $status->orWhereNotNull('handled_at');
                            }
                        })),
                    ],
                ],
            ],
        );
    }

    /**
     * « Concerne » : « Équipe Stay », les fils que l'équipe ouvre avec un membre, un sujet par sorte (« le filtre concerne des messages
     * doit proposer tous ces nouveaux fils », décision 2026-12-25-filtre-messages-equipe).
     */
    private static function measuresInMessages(): void
    {
        $ofKind = fn (?string $kind = null) => fn (Builder $query) => $query->where('conversations.subject_type', Conversation::typeOf(MemberMeasure::class))
            ->where('conversations.topic', MemberMeasure::TOPIC)
            ->when($kind !== null, fn (Builder $one) => $one->whereIn('conversations.subject_id', MemberMeasure::query()->select('id')->where('kind', $kind)));
        ConversationListing::about(
            'team',
            fn (): string => (string) __('auth::measure.about', ['app' => (string) config('app.name')]),
            $ofKind(),
            collect(MemberMeasure::KINDS)->mapWithKeys(fn (string $kind): array => ['measure_'.$kind => [
                'label' => fn (): string => (string) __('auth::measure.kinds.'.$kind),
                'apply' => $ofKind($kind),
            ]])->all(),
        );
    }

    /**
     * The name of the module.
     */
    protected string $name = 'Auth';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'auth';

    /**
     * Command classes to register.
     *
     * @var string[]
     */
    protected array $commands = [
        CreateUserCommand::class,
        PurgeDeletedAccountsCommand::class,
        OpenMemberReportThreadsCommand::class,
    ];

    /**
     * Provider classes to register.
     *
     * @var string[]
     */
    protected array $providers = [
        EventServiceProvider::class,
        RouteServiceProvider::class,
    ];

    /**
     * Define module schedules.
     */
    /**
     * Chaque nuit, les comptes supprimés dont le délai de restauration est passé sont vidés.
     */
    protected function configureSchedules(Schedule $schedule): void
    {
        $schedule->command(PurgeDeletedAccountsCommand::class)->daily();
    }
}
