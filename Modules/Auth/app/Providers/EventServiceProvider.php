<?php

namespace Modules\Auth\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Modules\Auth\Listeners\AddMemberMeasureToConversation;
use Modules\Auth\Listeners\AddMemberReportToConversation;
use Modules\Conversation\Events\ConversationSerializing;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event handler mappings for the application.
     *
     * @var array<string, array<int, string>>
     */
    protected $listen = [
        // La page du fil d'un signalement (contrat 2026-12-20-suivi-des-signalements).
        ConversationSerializing::class => [AddMemberReportToConversation::class, AddMemberMeasureToConversation::class],
    ];

    /**
     * Indicates if events should be discovered.
     *
     * @var bool
     */
    protected static $shouldDiscoverEvents = true;

    /**
     * Configure the proper event listeners for email verification.
     */
    protected function configureEmailVerification(): void {}
}
