<?php

namespace Modules\Partner\Providers;

use Bza\Form\Support\FormRegistry;
use Bza\Form\Support\ListingRegistry;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Gate;
use Modules\Auth\Models\User;
use Modules\Auth\Support\ProfileMenuLinks;
use Modules\Auth\Support\ProfileSubMenus;
use Modules\Notification\Support\NotificationFilters;
use Modules\Notification\Support\NotificationThreads;
use Modules\Partner\Console\StartPartnerThreadsCommand;
use Modules\Partner\Forms\PartnerForm;
use Modules\Partner\Forms\PartnerMemberForm;
use Modules\Partner\Forms\PartnerMessageForm;
use Modules\Partner\Lists\MyPartnerListing;
use Modules\Partner\Lists\PartnerListing;
use Modules\Partner\Lists\PartnerMembersListing;
use Modules\Partner\Models\Partner;
use Modules\Partner\Notifications\PartnerNotificationFilter;
use Modules\Partner\Policies\PartnerPolicy;
use Modules\Partner\Support\PartnerSpaceMenu;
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

        // Les partenaires d'un compte, déclarés ici pour que le module Auth ignore les partenaires (décision
        // 2026-11-24-partenaires-par-les-membres) ; le back-office s'en sert pour rattacher des comptes.
        User::resolveRelationUsing('partners', fn (User $user): BelongsToMany => $user->belongsToMany(Partner::class)->withPivot('is_admin')->withTimestamps());

        // La page « Partenaires » de l'app, une liste comme les autres (décision 2026-11-23-partenaires-liste-detail).
        $this->app->make(ListingRegistry::class)->register(PartnerListing::class);

        // « Mes partenaires » : un membre propose et gère ses partenaires (décision 2026-11-24-partenaires-par-les-membres).
        $this->app->make(FormRegistry::class)->register(PartnerForm::class);
        $this->app->make(FormRegistry::class)->register(PartnerMessageForm::class);
        // Un membre, en formulaire servi dans un panneau (décision 2026-12-05-membre-formulaire-servi).
        $this->app->make(FormRegistry::class)->register(PartnerMemberForm::class);
        // Un partenaire se prolonge par un abonnement (décision 2026-12-04-formules-abonnement).
        $this->app->make(SubscribableTypes::class)->register('partner', Partner::class, 'api.v1.partners.extend', 'partner');
        $this->app->make(ListingRegistry::class)->register(MyPartnerListing::class);
        // Les membres d'un partenaire, depuis sa page (décision 2026-12-05-page-partenaire-membres-historique-statistiques).
        $this->app->make(ListingRegistry::class)->register(PartnerMembersListing::class);
        $links = $this->app->make(ProfileMenuLinks::class);
        $links->addGroup('partner', fn (): string => __('partner::partner.member.group'), 40);
        // La page d'un partenaire, un sous-menu du profil (décision 2026-12-05-page-partenaire).
        $this->app->make(ProfileSubMenus::class)->add(PartnerSpaceMenu::PREFIX, fn (User $user, string $rest): ?array => app(PartnerSpaceMenu::class)->resolve($user, $rest));
        $links->addList('partners', fn (): string => __('partner::partner.member.mine'), fn (): string => MyPartnerListing::name(), group: 'partner', icon: ['ios' => 'person.3', 'android' => 'groups']);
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
    protected array $commands = [StartPartnerThreadsCommand::class];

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
