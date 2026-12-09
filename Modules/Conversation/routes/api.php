<?php

use Illuminate\Support\Facades\Route;
use Modules\Conversation\Http\Controllers\ConversationController;

// Les conversations (chantier 2026-12-08-conversations) : la page d'une conversation, par son uuid.
Route::middleware(['auth:sanctum'])->prefix('v1/conversations')->name('v1.conversations.')->group(function (): void {
    // Le compte lui-même : pas de modèle à garder (décision 2026-12-08-onglets-messages-notifications).
    Route::get('unread-count', [ConversationController::class, 'unreadCount'])->name('unread-count');
    Route::get('{conversation:uuid}', [ConversationController::class, 'show'])->can('view', 'conversation')->name('show');
    // Les messages précédents, par pages (décision 2026-12-09-conversation-par-pages-et-mes-offres).
    Route::get('{conversation:uuid}/history', [ConversationController::class, 'history'])->can('view', 'conversation')->name('history');
});
