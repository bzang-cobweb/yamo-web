<?php

namespace Modules\Offer\Http\Controllers\Api;

use Illuminate\Http\Response;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Services\ConversationService;
use Modules\Conversation\Services\MessageService;
use Modules\Offer\Http\Requests\OfferMessageRequest;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferMessage;

/**
 * Écrire à l'éditeur d'une offre, ou lui répondre (décision 2026-11-26-messages-editeur) : chaque message est une
 * notification envoyée à l'autre partie, dans le fil `offer_message:{offre}:{membre}`. La réponse est vide : l'app
 * revient à l'écran précédent.
 */
class OfferMessageController
{
    /**
     * Envoyer un message : un membre à l'éditeur (sans `member`), l'éditeur à un membre qui lui a déjà écrit au sujet
     * de cette offre (`member`). Une offre invisible répond 404 ; s'écrire à soi-même, écrire le premier en éditeur ou
     * écrire dans la discussion d'un autre, 403.
     */
    public function store(OfferMessageRequest $request, Offer $offer): Response
    {
        /** @var User $sender */
        $sender = $request->user();
        /** @var array{message: string} $data */
        $data = $request->validated();

        // Le membre de la discussion est toujours celui qui n'est pas l'éditeur.
        $member = $request->member() ?? $sender;
        $publisher = $offer->user;
        $recipient = (int) $sender->getKey() === (int) $offer->user_id ? $member : $publisher;
        abort_if($recipient === null, 404);

        // Dans la conversation de l'échange du membre sur cette offre, créé au premier message ; l'autre prévenu par e-mail ou
        // SMS (chantier 2026-12-08-conversations).
        $exchange = OfferMessage::query()->firstOrCreate(['offer_id' => $offer->getKey(), 'user_id' => $member->getKey()]);
        app(MessageService::class)->send(app(ConversationService::class)->for($exchange, Conversation::TOPIC_OFFER_MESSAGE), $sender, $data['message'], [$recipient]);

        return response()->noContent();
    }
}
