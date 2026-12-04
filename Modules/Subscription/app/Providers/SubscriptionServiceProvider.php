<?php

namespace Modules\Subscription\Providers;

use Bza\Form\Support\FormRegistry;
use Bza\Form\Support\ListingRegistry;
use Illuminate\Support\Facades\Gate;
use Modules\Auth\Support\ProfileMenuLinks;
use Modules\Notification\Support\NotificationFilters;
use Modules\Notification\Support\NotificationThreads;
use Modules\Subscription\Forms\SubscriptionExtendForm;
use Modules\Subscription\Forms\SubscriptionMessageForm;
use Modules\Subscription\Lists\OfferPricingListing;
use Modules\Subscription\Lists\PartnerPricingListing;
use Modules\Subscription\Lists\SubscriptionHistoryListing;
use Modules\Subscription\Lists\SubscriptionPricingListing;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Models\UserSubscription;
use Modules\Subscription\Notifications\SubscriptionNotificationFilter;
use Modules\Subscription\Policies\SubscriptionPolicy;
use Modules\Subscription\Policies\UserSubscriptionPolicy;
use Modules\Subscription\Support\SubscribableTypes;
use Modules\Subscription\Support\SubscriptionThreads;
use Nwidart\Modules\Support\ModuleServiceProvider;

/**
 * Les abonnements (décisions 2026-12-03-abonnements et 2026-12-04-formules-abonnement) : des formules par type, pays et
 * durée ; « Prolonger » une offre ou un partenaire en prend une, payée hors de l'app et validée au back-office.
 */
class SubscriptionServiceProvider extends ModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'Subscription';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'subscription';

    /**
     * Provider classes to register.
     *
     * @var string[]
     */
    protected array $providers = [
        EventServiceProvider::class,
        RouteServiceProvider::class,
    ];

    public function register(): void
    {
        parent::register();

        // Les types qui se prolongent, déclarés par leurs modules.
        $this->app->singleton(SubscribableTypes::class);
    }

    public function boot(): void
    {
        parent::boot();

        Gate::policy(Subscription::class, SubscriptionPolicy::class);
        Gate::policy(UserSubscription::class, UserSubscriptionPolicy::class);
        // « Prolonger » : choisir une formule.
        $this->app->make(FormRegistry::class)->register(SubscriptionExtendForm::class);
        // « Écrire » à l'équipe au sujet d'un abonnement (décision 2026-12-04-messages-abonnement).
        $this->app->make(FormRegistry::class)->register(SubscriptionMessageForm::class);
        // « Tarifs » : les abonnements proposés, par type, dans « Mon espace » (décision 2026-12-04-page-tarifs).
        $this->app->make(ListingRegistry::class)->register(OfferPricingListing::class);
        $this->app->make(ListingRegistry::class)->register(PartnerPricingListing::class);
        // La page de l'abonnement d'une offre ou d'un partenaire (décision 2026-12-04-page-abonnement).
        $this->app->make(ListingRegistry::class)->register(SubscriptionHistoryListing::class);
        // « Abonnement » dans le filtre « Type » des notifications (décision 2026-12-04-filtre-type-abonnement).
        $this->app->make(NotificationFilters::class)->register(SubscriptionNotificationFilter::class);
        // Ses fils, lus par tous ceux qui gèrent (décision 2026-12-04-fil-abonnement-partenaire-a-part).
        $this->app->make(NotificationThreads::class)->registerGroup(SubscriptionThreads::class);
        $links = $this->app->make(ProfileMenuLinks::class);
        $links->addGroup('subscription', fn (): string => __('subscription::subscription.pricing.group'), 50);
        $links->addList('pricing', fn (): string => __('subscription::subscription.pricing.title'), fn (): string => SubscriptionPricingListing::first(), group: 'subscription', icon: ['ios' => 'tag', 'android' => 'sell']);
    }
}
