<?php

namespace Modules\Conversation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Modules\Auth\Models\User;
use Modules\Conversation\Http\Resources\ConversationPage;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Services\MessageService;

/** La page d'une conversation, ouverte dans l'app par `/conversations/{uuid}` (chantier 2026-12-08-conversations). */
class ConversationController
{
    /** Ses non lues, toutes conversations confondues : la pastille de l'onglet « Messages ». */
    public function unreadCount(Request $request): JsonResponse
    {
        $total = (int) DB::table('conversation_participants')->where('user_id', (int) $request->user()?->getAuthIdentifier())->sum('unread_count');

        return response()->json(['data' => ['unread' => $total]]);
    }

    /** La servir à un participant ; l'ouvrir la lit. */
    public function show(Request $request, Conversation $conversation, MessageService $messageService): JsonResponse
    {
        /** @var User $reader */
        $reader = $request->user();
        Gate::forUser($reader)->authorize('view', $conversation);
        $messageService->markRead($conversation, $reader);

        return response()->json(['data' => (new ConversationPage)->for($conversation->refresh(), $reader)]);
    }

    /** Les messages d'avant un autre, une page ; sans la lire. */
    public function history(Request $request, Conversation $conversation): JsonResponse
    {
        /** @var User $reader */
        $reader = $request->user();
        Gate::forUser($reader)->authorize('view', $conversation);
        $page = (new ConversationPage)->for($conversation, $reader, max(1, (int) $request->integer('before')));

        return response()->json(['data' => ['history' => $page['history'], 'history_more' => $page['history_more']]]);
    }
}
