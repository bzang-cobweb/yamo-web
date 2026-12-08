<?php

namespace Modules\Conversation\Providers;

use Illuminate\Support\Facades\Gate;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Policies\ConversationPolicy;
use Nwidart\Modules\Support\ModuleServiceProvider;

/** Les conversations, séparées des notifications (chantier 2026-12-08-conversations). */
class ConversationServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        Gate::policy(Conversation::class, ConversationPolicy::class);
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
    // protected array $commands = [];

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
