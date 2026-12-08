<?php

namespace Modules\Conversation\Providers;

use Bza\Form\Support\ListingRegistry;
use Illuminate\Support\Facades\Gate;
use Modules\Auth\Models\User;
use Modules\Conversation\Console\RecountConversationsCommand;
use Modules\Conversation\Lists\ConversationListing;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Policies\ConversationPolicy;
use Modules\Conversation\Support\ConversationThreads;
use Modules\Notification\Support\NotificationThreads;
use Nwidart\Modules\Support\ModuleServiceProvider;

/** Les conversations, séparées des notifications (chantier 2026-12-08-conversations). */
class ConversationServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        parent::register();

        // Avant le démarrage des modules, qui y inscrivent leurs fils.
        $this->app->singleton(ConversationThreads::class);
    }

    public function boot(): void
    {
        parent::boot();

        Gate::policy(Conversation::class, ConversationPolicy::class);
        // Une carte de l'onglet « Notifications » ouvre la conversation de son fil.
        $this->app->make(NotificationThreads::class)->conversationLinksUsing(fn (string $thread, User $reader): ?string => $this->app->make(ConversationThreads::class)->link($thread, $reader));
        // L'onglet « Messages » (décision 2026-12-08-onglets-messages-notifications).
        $this->app->make(ListingRegistry::class)->register(ConversationListing::class);
    }

    /**
     * The name of the module.
     */
    protected string $name = 'Conversation';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'conversation';

    /**
     * Command classes to register.
     *
     * @var string[]
     */
    protected array $commands = [RecountConversationsCommand::class];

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
