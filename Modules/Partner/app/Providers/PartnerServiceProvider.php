<?php

namespace Modules\Partner\Providers;

use Bza\Form\Support\FormRegistry;
use Bza\Form\Support\ListingRegistry;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Gate;
use Modules\Auth\Models\User;
use Modules\Auth\Support\ProfileMenuLinks;
use Modules\Auth\Support\ProfileSubMenus;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Support\ConversationThreads;
use Modules\Notification\Support\NotificationFilters;
use Modules\Notification\Support\NotificationThreads;
use Modules\Partner\Console\ResetPartnersCommand;
use Modules\Partner\Console\StartPartnerThreadsCommand;
use Modules\Partner\Forms\PartnerForm;
use Modules\Partner\Forms\PartnerInvitationAnswerForm;
use Modules\Partner\Forms\PartnerInvitationDeclineForm;
use Modules\Partner\Forms\PartnerInvitationForm;
use Modules\Partner\Forms\PartnerInviteForm;
use Modules\Partner\Forms\PartnerMemberForm;
use Modules\Partner\Forms\PartnerMessageForm;
use Modules\Partner\Lists\MyPartnerListing;
use Modules\Partner\Lists\PartnerInvitationsListing;
use Modules\Partner\Lists\PartnerListing;
use Modules\Partner\Lists\PartnerMembersListing;
use Modules\Partner\Models\Partner;
use Modules\Partner\Models\PartnerInvitation;
use Modules\Partner\Notifications\PartnerInvitationReceived;
use Modules\Partner\Notifications\PartnerNotificationFilter;
use Modules\Partner\Policies\PartnerPolicy;
use Modules\Partner\Services\PartnerInvitationService;
use Modules\Partner\Support\PartnerSpaceMenu;
use Modules\Partner\Support\ReceivedInvitationsMenu;
use Modules\Subscription\Support\SubscribableTypes;
use Nwidart\Modules\Support\ModuleServiceProvider;

class PartnerServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        Gate::policy(Partner::class, PartnerPolicy::class);

        // Ses notifications dans « Notifications » : le type « Partenaire », par statut (décision
        // 2026-11-24-partenaires-notifications-filtre).
        $this->app->make(NotificationFilters::class)->register(PartnerNotificationFilter::class);
        // Son fil, lu par tous ses comptes (décision 2026-11-24-notifications-fil-de-groupe).
        $this->app->make(NotificationThreads::class)->registerGroup(Partner::class);
        // Ses fils et leurs conversations (chantier 2026-12-08-conversations) : `partner:group:7`, `subscription:partner:7`.
        $threads = $this->app->make(ConversationThreads::class);
        $threads->register(PartnerNotificationFilter::partnerThreadPrefix(), fn (string $id): ?array => ctype_digit($id) ? [Partner::class, (int) $id, Conversation::TOPIC_VALIDATION] : null);
        $threads->register('subscription:partner:', fn (string $id): ?array => ctype_digit($id) ? [Partner::class, (int) $id, Conversation::TOPIC_SUBSCRIPTION] : null);
        // L'invitation à rejoindre un partenaire : lue par son seul destinataire (décision 2026-12-05-invitations-partenaire).
        $this->app->make(NotificationThreads::class)->registerRecipientOnly(PartnerInvitationReceived::class);

        // Les partenaires d'un compte, déclarés ici pour que le module Auth ignore les partenaires (décision
        // 2026-11-24-partenaires-par-les-membres) ; le back-office s'en sert pour rattacher des comptes.
        // Un contact vérifié (inscription, connexion, vérification, changement d'e-mail ou de téléphone) rattache les
        // invitations qui l'attendaient (décision 2026-12-05-invitations-partenaire) ; le module Auth n'en sait rien.
        User::saved(function (User $user): void {
            if ($user->wasRecentlyCreated || $user->wasChanged(['email', 'phone', 'email_verified_at', 'phone_verified_at'])) {
                app(PartnerInvitationService::class)->claimFor($user);
            }
        });

        User::resolveRelationUsing('partners', fn (User $user): BelongsToMany => $user->belongsToMany(Partner::class, Partner::MEMBERS_TABLE)->withPivot('is_admin')->withTimestamps());

        // La page « Partenaires » de l'app, une liste comme les autres (décision 2026-11-23-partenaires-liste-detail).
        $this->app->make(ListingRegistry::class)->register(PartnerListing::class);

        // « Mes partenaires » : un membre propose et gère ses partenaires (décision 2026-11-24-partenaires-par-les-membres).
        $this->app->make(FormRegistry::class)->register(PartnerForm::class);
        $this->app->make(FormRegistry::class)->register(PartnerMessageForm::class);
        // Un membre, en formulaire servi dans un panneau (décision 2026-12-05-membre-formulaire-servi).
        $this->app->make(FormRegistry::class)->register(PartnerMemberForm::class);
        $this->app->make(FormRegistry::class)->register(PartnerInviteForm::class);
        $this->app->make(FormRegistry::class)->register(PartnerInvitationAnswerForm::class);
        $this->app->make(FormRegistry::class)->register(PartnerInvitationDeclineForm::class);
        $this->app->make(FormRegistry::class)->register(PartnerInvitationForm::class);
        // Un partenaire se prolonge par un abonnement (décision 2026-12-04-formules-abonnement).
        $this->app->make(SubscribableTypes::class)->register('partner', Partner::class, 'api.v1.partners.extend', 'partner');
        $this->app->make(ListingRegistry::class)->register(MyPartnerListing::class);
        // Les membres d'un partenaire, depuis sa page (décision 2026-12-05-page-partenaire-membres-historique-statistiques).
        $this->app->make(ListingRegistry::class)->register(PartnerMembersListing::class);
        $this->app->make(ListingRegistry::class)->register(PartnerInvitationsListing::class);
        $links = $this->app->make(ProfileMenuLinks::class);
        $links->addGroup('partner', fn (): string => __('partner::partner.member.group'), 40);
        // La page d'un partenaire, un sous-menu du profil (décision 2026-12-05-page-partenaire).
        // Ses invitations en attente, ouvertes par le bouton du bas de « Mes partenaires » (décision 2026-12-05-invitations-en-attente-liste).
        $this->app->make(ProfileSubMenus::class)->add(ReceivedInvitationsMenu::PREFIX, fn (User $user, string $rest): ?array => app(ReceivedInvitationsMenu::class)->resolve($user, $rest));
        $this->app->make(ProfileSubMenus::class)->add(PartnerSpaceMenu::PREFIX, fn (User $user, string $rest): ?array => app(PartnerSpaceMenu::class)->resolve($user, $rest));
        // Ses invitations ouvertes, en ligne grise sous « Mes partenaires » (décision 2026-12-05-invitations-en-attente-mes-partenaires).
        $links->addList('partners', fn (): string => __('partner::partner.member.mine'), fn (): string => MyPartnerListing::name(), group: 'partner', icon: ['ios' => 'person.3', 'android' => 'groups'], description: fn (User $user): ?string => PartnerInvitation::pendingLabel($user));
    }

    /**
     * The name of the module.
     */
    protected string $name = 'Partner';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'partner';

    /**
     * Command classes to register.
     *
     * @var string[]
     */
    /** @var list<class-string> */
    protected array $commands = [StartPartnerThreadsCommand::class, ResetPartnersCommand::class];

    /**
     * Provider classes to register.
     *
     * @var string[]
     */
    protected array $providers = [
        EventServiceProvider::class,
        RouteServiceProvider::class,
    ];
}
