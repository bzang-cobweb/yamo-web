<?php

namespace Modules\Partner\Providers;

use Bza\Form\Support\ContainsSearch;
use Bza\Form\Support\FormRegistry;
use Bza\Form\Support\ListingRegistry;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Gate;
use Modules\Auth\Contracts\EmptiesAccount;
use Modules\Auth\Models\User;
use Modules\Auth\Support\ProfileMenuLinks;
use Modules\Auth\Support\ProfileSubMenus;
use Modules\Conversation\Lists\ConversationListing;
use Modules\Conversation\Models\Conversation;
use Modules\Location\Support\CurrentCountry;
use Modules\Partner\Console\DemoPartnersCommand;
use Modules\Partner\Console\PurgeExpiredInvitationsCommand;
use Modules\Partner\Console\ResetPartnersCommand;
use Modules\Partner\Console\StartPartnerThreadsCommand;
use Modules\Partner\Enums\PartnerStatusEnum;
use Modules\Partner\Forms\PartnerDeleteForm;
use Modules\Partner\Forms\PartnerForm;
use Modules\Partner\Forms\PartnerInvitationAnswerForm;
use Modules\Partner\Forms\PartnerInvitationCancelForm;
use Modules\Partner\Forms\PartnerInvitationDeclineForm;
use Modules\Partner\Forms\PartnerInvitationForm;
use Modules\Partner\Forms\PartnerInviteForm;
use Modules\Partner\Forms\PartnerLeaveForm;
use Modules\Partner\Forms\PartnerMemberCardForm;
use Modules\Partner\Forms\PartnerMemberForm;
use Modules\Partner\Forms\PartnerMessageForm;
use Modules\Partner\Lists\MyPartnerListing;
use Modules\Partner\Lists\PartnerInvitationsListing;
use Modules\Partner\Lists\PartnerListing;
use Modules\Partner\Lists\PartnerMembersListing;
use Modules\Partner\Lists\ReceivedInvitationsListing;
use Modules\Partner\Models\Partner;
use Modules\Partner\Models\PartnerInvitation;
use Modules\Partner\Policies\PartnerPolicy;
use Modules\Partner\Services\PartnerAccountEmptier;
use Modules\Partner\Services\PartnerInvitationService;
use Modules\Partner\Support\PartnerSpaceMenu;
use Modules\Partner\Support\ReceivedInvitationsMenu;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Lists\PartnerPricingListing;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Models\UserSubscription;
use Modules\Subscription\Support\SubscribableTypes;
use Nwidart\Modules\Support\ModuleServiceProvider;

class PartnerServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        // Ce que ce module efface d'un compte qu'on vide (contrat 2026-12-22-compte-vide-au-lieu-d-efface).
        $this->app->tag(PartnerAccountEmptier::class, EmptiesAccount::TAG);

        Gate::policy(Partner::class, PartnerPolicy::class);

        // La recherche de « Messages » trouve le nom du partenaire (décision 2026-12-09-recherche-messages).
        // Son fil d'abonnement est celui de son pack (décision 2026-12-16-pack-partenaire).
        ConversationListing::searchUsing('partners', fn ($query, string $term) => $query->orWhere(fn ($partner) => $partner
            ->where('conversations.subject_type', Conversation::typeOf(Partner::class))
            ->whereIn('conversations.subject_id', Partner::query()->select('partners.id')->where(fn ($name) => ContainsSearch::orWhere($name, ['partners.name'], $term))))
            ->orWhere(fn ($pack) => $pack->where('conversations.subject_type', Conversation::typeOf(SubscriptionPack::class))
                ->whereIn('conversations.subject_id', Partner::query()->select('partners.subscription_pack_id')->whereNotNull('partners.subscription_pack_id')->where(fn ($name) => ContainsSearch::orWhere($name, ['partners.name'], $term)))));

        // « Concerne : Partenaires » dans « Messages », et ses sujets (décision 2026-12-09-filtre-messages-offres-partenaires).
        $topic = fn (string $topic) => fn ($query) => $query->where('conversations.topic', $topic)->where('conversations.subject_type', Conversation::typeOf(Partner::class));
        // Ses abonnements : le fil de son pack (décision 2026-12-16-pack-partenaire).
        // Et celui de sa mise en avant (contrat 2026-12-20-partenaire-en-vedette).
        $packs = fn () => SubscriptionPack::query()->select('id')->whereIn('type', ['partner', Partner::FEATURED]);
        ConversationListing::about(
            'partners',
            fn (): string => (string) __('conversation::list.abouts.partners'),
            fn ($query) => $query->where(fn ($about) => $about->where('conversations.subject_type', Conversation::typeOf(Partner::class))
                ->orWhere(fn ($pack) => $pack->where('conversations.subject_type', Conversation::typeOf(SubscriptionPack::class))->whereIn('conversations.subject_id', $packs()))),
            [
                'partner_subscription' => [
                    'label' => fn (): string => (string) __('conversation::list.topics.partner_subscription'),
                    'apply' => fn ($query) => $query->where('conversations.topic', Conversation::TOPIC_SUBSCRIPTION)->where('conversations.subject_type', Conversation::typeOf(SubscriptionPack::class))->whereIn('conversations.subject_id', $packs()),
                    // Le statut de son dernier abonnement (décision 2026-12-09-filtre-messages-statuts).
                    'status' => [
                        'options' => fn (): array => SubscriptionStatusEnum::options(),
                        'apply' => fn ($query, array $statuses) => $query->whereIn('conversations.subject_id', UserSubscription::packsWhoseLatestIs($statuses)),
                    ],
                ],
                Conversation::TOPIC_VALIDATION => [
                    'label' => fn (): string => (string) __('conversation::list.topics.validation'),
                    'apply' => $topic(Conversation::TOPIC_VALIDATION),
                    // Le statut de sa validation.
                    'status' => [
                        'options' => fn (): array => PartnerStatusEnum::options(),
                        'apply' => fn ($query, array $statuses) => $query->whereIn('conversations.subject_id', Partner::query()->select('partners.id')->whereIn('status', $statuses)),
                    ],
                ],
            ],
        );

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
        $this->app->make(FormRegistry::class)->register(PartnerDeleteForm::class);
        $this->app->make(FormRegistry::class)->register(PartnerLeaveForm::class);
        $this->app->make(FormRegistry::class)->register(PartnerInvitationCancelForm::class);
        $this->app->make(FormRegistry::class)->register(PartnerMessageForm::class);
        // Un membre, en formulaire servi dans un panneau (décision 2026-12-05-membre-formulaire-servi).
        $this->app->make(FormRegistry::class)->register(PartnerMemberForm::class);
        // Le même, depuis le fil, sans actions (décision 2026-12-14-fil-partenaire-panneau-membre).
        $this->app->make(FormRegistry::class)->register(PartnerMemberCardForm::class);
        $this->app->make(FormRegistry::class)->register(PartnerInviteForm::class);
        $this->app->make(FormRegistry::class)->register(PartnerInvitationAnswerForm::class);
        $this->app->make(FormRegistry::class)->register(PartnerInvitationDeclineForm::class);
        $this->app->make(FormRegistry::class)->register(PartnerInvitationForm::class);
        // Un partenaire se prolonge par un abonnement (décision 2026-12-04-formules-abonnement).
        $this->app->make(SubscribableTypes::class)->register('partner', Partner::class, 'api.v1.partners.extend', 'partner');
        // Sa mise en avant, « En vedette », dans son pack sur sa colonne, après le type `partner` qui reste le sien (contrat
        // 2026-12-20-partenaire-en-vedette).
        $this->app->make(SubscribableTypes::class)->register(Partner::FEATURED, Partner::class, 'api.v1.partners.promote', 'partner', column: 'featured_pack_id');
        // Son type court dans les conversations (décision 2026-12-16-types-des-conversations).
        Conversation::subjectType('partner', Partner::class);
        $this->app->make(ListingRegistry::class)->register(MyPartnerListing::class);
        // Les membres d'un partenaire, depuis sa page (décision 2026-12-05-page-partenaire-membres-historique-statistiques).
        $this->app->make(ListingRegistry::class)->register(PartnerMembersListing::class);
        $this->app->make(ListingRegistry::class)->register(PartnerInvitationsListing::class);
        $this->app->make(ListingRegistry::class)->register(ReceivedInvitationsListing::class);
        $links = $this->app->make(ProfileMenuLinks::class);
        $links->addGroup('partner', fn (): string => __('partner::partner.member.group'), 40);
        // La page d'un partenaire, un sous-menu du profil (décision 2026-12-05-page-partenaire).
        // Ses invitations en attente, ouvertes par le bouton du bas de « Mes partenaires » (décision 2026-12-05-invitations-en-attente-liste).
        $this->app->make(ProfileSubMenus::class)->add(ReceivedInvitationsMenu::PREFIX, fn (User $user, string $rest): ?array => app(ReceivedInvitationsMenu::class)->resolve($user, $rest));
        $this->app->make(ProfileSubMenus::class)->add(PartnerSpaceMenu::PREFIX, fn (User $user, string $rest): ?array => app(PartnerSpaceMenu::class)->resolve($user, $rest));
        // Ses invitations ouvertes, en ligne grise sous « Mes partenaires » (décision 2026-12-05-invitations-en-attente-mes-partenaires).
        $links->addList('partners', fn (): string => __('partner::partner.member.mine'), fn (): string => MyPartnerListing::name(), group: 'partner', icon: ['ios' => 'person.3', 'android' => 'groups'], description: fn (User $user): ?string => PartnerInvitation::pendingLabel($user));
        // « Abonnements » des partenaires (avant « Tarifs »), sous « Mes partenaires » dans « Espace partenaire », plutôt que
        // dans son menu ⋮ (décisions 2026-12-14-tarifs-partenaires-espace-partenaire et 2026-12-17-tarifs-partenaires-abonnements).
        $links->addList('partner_pricing', fn (): string => __('subscription::subscription.pricing.partner_menu'), fn (): string => PartnerPricingListing::name(), group: 'partner', icon: ['ios' => 'creditcard', 'android' => 'credit_card'], description: fn (User $user): ?string => PartnerPricingListing::summary(CurrentCountry::get(), app()->getLocale()));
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
    protected array $commands = [StartPartnerThreadsCommand::class, ResetPartnersCommand::class, DemoPartnersCommand::class, PurgeExpiredInvitationsCommand::class];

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
