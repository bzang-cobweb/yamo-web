<?php

namespace Modules\Subscription\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Modules\Conversation\Events\ConversationSerializing;
use Modules\Subscription\Listeners\AddPackToSubscriptionConversation;
use Modules\Subscription\Listeners\AddSubscriptionToConversation;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event handler mappings for the application.
     *
     * @var array<string, array<int, string>>
     */
    protected $listen = [
        // L'encadré d'un abonnement et son texte dans « Info » (décisions 2026-12-04-encadre-abonnement et
        // 2026-12-04-info-texte-abonnement).
        ConversationSerializing::class => [AddPackToSubscriptionConversation::class, AddSubscriptionToConversation::class],
    ];

    /**
     * Indicates if events should be discovered.
     *
     * @var bool
     */
    protected static $shouldDiscoverEvents = false;

    /**
     * Configure the proper event listeners for email verification.
     */
    protected function configureEmailVerification(): void {}
}
