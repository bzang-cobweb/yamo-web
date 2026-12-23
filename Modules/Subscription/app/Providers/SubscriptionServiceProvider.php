<?php

namespace Modules\Subscription\Providers;

use Bza\Form\Support\FormRegistry;
use Bza\Form\Support\ListingRegistry;
use Illuminate\Support\Facades\Gate;
use Modules\Auth\Contracts\EmptiesAccount;
use Modules\Auth\Contracts\SuspendedTime;
use Modules\Conversation\Models\Conversation;
use Modules\Subscription\Console\RemindPacksCommand;
use Modules\Subscription\Forms\PackAddForm;
use Modules\Subscription\Forms\PackBuyForm;
use Modules\Subscription\Forms\PackCancelExtensionForm;
use Modules\Subscription\Forms\PackChooseForm;
use Modules\Subscription\Forms\PackDeleteForm;
use Modules\Subscription\Forms\PackPaymentForm;
use Modules\Subscription\Forms\PackRenameForm;
use Modules\Subscription\Forms\PackTakeForm;
use Modules\Subscription\Forms\SubscriptionConfirmationForm;
use Modules\Subscription\Forms\SubscriptionExtendForm;
use Modules\Subscription\Forms\SubscriptionMessageForm;
use Modules\Subscription\Lists\OfferPricingListing;
use Modules\Subscription\Lists\PartnerPricingListing;
use Modules\Subscription\Lists\SubscriptionHistoryListing;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Models\UserSubscription;
use Modules\Subscription\Policies\SubscriptionPackPolicy;
use Modules\Subscription\Policies\SubscriptionPolicy;
use Modules\Subscription\Policies\UserSubscriptionPolicy;
use Modules\Subscription\Services\SubscriptionAccountEmptier;
use Modules\Subscription\Services\SuspendedPackTime;
use Modules\Subscription\Support\SubscribableTypes;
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

    /** @var string[] */
    protected array $commands = [RemindPacksCommand::class];

    public function register(): void
    {
        parent::register();

        // Les types qui se prolongent, déclarés par leurs modules.
        $this->app->singleton(SubscribableTypes::class);
        // Les packs d'un compte suspendu, en pause, reprennent à sa réactivation (contrat 2026-12-22-suspension-et-packs).
        $this->app->bind(SuspendedTime::class, SuspendedPackTime::class);
    }

    public function boot(): void
    {
        parent::boot();

        // Ce que ce module efface d'un compte qu'on vide (contrat 2026-12-22-compte-vide-au-lieu-d-efface).
        $this->app->tag(SubscriptionAccountEmptier::class, EmptiesAccount::TAG);

        Gate::policy(Subscription::class, SubscriptionPolicy::class);
        Gate::policy(UserSubscription::class, UserSubscriptionPolicy::class);
        // « Prolonger » : choisir une formule.
        $this->app->make(FormRegistry::class)->register(SubscriptionExtendForm::class);
        $this->app->make(FormRegistry::class)->register(SubscriptionConfirmationForm::class);
        // « Écrire » à l'équipe au sujet d'un abonnement (décision 2026-12-04-messages-abonnement).
        $this->app->make(FormRegistry::class)->register(SubscriptionMessageForm::class);
        // « Tarifs » : les abonnements proposés, par type, dans « Mon espace » (décision 2026-12-04-page-tarifs).
        $this->app->make(ListingRegistry::class)->register(OfferPricingListing::class);
        $this->app->make(ListingRegistry::class)->register(PartnerPricingListing::class);
        // La page de l'abonnement d'une offre ou d'un partenaire (décision 2026-12-04-page-abonnement).
        $this->app->make(ListingRegistry::class)->register(SubscriptionHistoryListing::class);
        // Ajouter des offres à un pack (décision 2026-12-14-mes-packs) ; seul son détenteur le gère.
        $this->app->make(FormRegistry::class)->register(PackAddForm::class);
        // « Prendre ce pack », depuis « Tarifs » (contrat 2026-12-14-acheter-un-pack).
        $this->app->make(FormRegistry::class)->register(PackBuyForm::class);
        // « Prendre un pack » depuis la page d'une offre (décision 2026-12-16-prendre-un-pack-depuis-une-offre).
        $this->app->make(FormRegistry::class)->register(PackTakeForm::class);
        // « Les packs » depuis « Mes packs » (décision 2026-12-16-les-packs-en-panneau).
        $this->app->make(FormRegistry::class)->register(PackChooseForm::class);
        // « Renommer le pack » (décision 2026-12-15-nom-du-pack).
        $this->app->make(FormRegistry::class)->register(PackRenameForm::class);
        $this->app->make(FormRegistry::class)->register(PackPaymentForm::class);
        $this->app->make(FormRegistry::class)->register(PackDeleteForm::class);
        $this->app->make(FormRegistry::class)->register(PackCancelExtensionForm::class);
        Gate::policy(SubscriptionPack::class, SubscriptionPackPolicy::class);
        // Le pack s'abonne, se prolonge depuis sa page ; il n'a pas ses formules (contrat 2026-12-14-acheter-un-pack).
        $this->app->make(SubscribableTypes::class)->register(SubscriptionPack::TYPE, SubscriptionPack::class, 'api.v1.subscription-packs.extend', 'pack', plans: false);
        // Son type court dans les conversations (décision 2026-12-16-types-des-conversations).
        Conversation::subjectType(SubscriptionPack::TYPE, SubscriptionPack::class);
        // Plus de « Tarifs » dans « Mon espace » : ceux de « Mes offres » et « Mes partenaires » suffisent (décision
        // 2026-12-05-tarifs-hors-mon-espace).
    }
}
