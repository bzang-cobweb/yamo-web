<?php

namespace Modules\Conversation\Http\Resources;

use Bza\Form\Support\AppScreen;
use Bza\Form\Support\DisplayTime;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Modules\Auth\Models\User;
use Modules\Conversation\Contracts\Conversable;
use Modules\Conversation\Events\ConversationSerializing;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Models\ConversationMessage;
use Modules\Notification\Support\ActorData;

/**
 * La page d'une conversation, de la même forme que la page d'une notification d'un fil, que l'app sait déjà montrer
 * (chantier 2026-12-08-conversations) : ses étapes et ses messages dans l'ordre (`history`), puis ce que le module de son
 * sujet y ajoute (`ConversationSerializing`).
 */
final class ConversationPage
{
    /** Messages et étapes par page (décision 2026-12-09-conversation-par-pages-et-mes-offres). */
    public const PAGE = 50;

    /** @var array<int, User|null> */
    private array $users = [];

    /**
     * `$before` : l'id d'un message ; la page des précédents (`GET …/history?before=`).
     *
     * @return array<string, mixed>
     */
    public function for(Conversation $conversation, User $reader, ?int $before = null): array
    {
        [$rows, $more] = $this->page($conversation, $before);
        $participants = $conversation->participants()->get();
        foreach ([...$rows->pluck('user_id')->all(), ...$participants->modelKeys()] as $id) {
            $this->users[(int) $id] ??= null;
        }
        User::withTrashed()->whereKey(array_keys($this->users))->get()->each(function (User $user): void {
            $this->users[(int) $user->getKey()] = $user;
        });
        $others = $participants->reject(fn (User $user): bool => $user->is($reader));
        $last = $rows->last();

        $data = [
            'id' => (string) $conversation->uuid,
            'title' => '',
            'tag' => null,
            'body' => '',
            // L'autre partie, pour l'en-tête de la barre ; plusieurs : la première.
            'actor' => ($other = $others->first()) === null ? null : ActorData::forNotification($other, $reader, initials: false, fullName: (bool) $conversation->is_group),
            'summary' => null,
            'message' => null,
            'link' => null,
            'links' => [],
            'text_links' => [],
            'link_label' => null,
            // Un groupe, quel que soit son nombre de participants (décision 2026-12-09-conversation-groupe).
            'group' => (bool) $conversation->is_group,
            'read' => true,
            'created_at' => $conversation->created_at?->toIso8601String(),
            'date' => DisplayTime::relative($last?->created_at ?? $conversation->created_at),
            'stamp' => DisplayTime::stamp($last?->created_at ?? $conversation->created_at, full: true),
            'history' => $this->history($conversation, $rows, $others, $reader),
            // Des messages plus anciens : un bouton en tête de la conversation les charge.
            'history_more' => $more ? [
                'label' => (string) __('conversation::message.older'),
                'link' => '/v1/conversations/'.$conversation->uuid.'/history?before='.$rows->first()->getKey(),
            ] : null,
            'heading' => null,
            'lines' => null,
            'lines_title' => null,
            'info_text' => false,
            'info_lines' => null,
            'menu' => [],
            'boxes' => [],
            'type_label' => null,
        ];

        // Le module de son sujet remplit l'en-tête, les lignes, « Info » et « Écrire » (décision
        // 2026-12-09-contrat-sans-notifications : plus d'ancienne clé de fil ni de notification non enregistrée).
        $subject = $conversation->subject;
        $context = $subject instanceof Conversable ? $subject->conversationPage($conversation->topic, $reader) : [];
        $data['title'] = (string) ($context['title'] ?? '');
        $data['link'] = $context['link'] ?? null;
        $data['link_label'] = $context['link_label'] ?? null;
        if ($subject instanceof Conversable) {
            $data['menu'] = [['key' => 'info', 'label' => (string) __('notification::notification.menu.info'), 'link' => null, 'record' => null, 'empty' => null]];
        }

        $event = new ConversationSerializing($conversation, $reader, $data, $context);
        event($event);
        $data = $event->data;
        // On n'écrit plus dans une conversation close (une demande refusée, annulée, expirée, terminée).
        if ($subject instanceof Conversable && ! $subject->acceptsMessages($conversation->topic)) {
            $data['link'] = null;
            $data['link_label'] = null;
        }

        return self::withOpenings($data);
    }

    /**
     * Chaque lien du fil dit comment il s'ouvre (contrat 2026-12-19-ouverture-servie-partout), sauf s'il le dit déjà :
     * comme avant, un formulaire ou un profil dans un panneau du fil, le reste en page ; pas un `tel:` ni un `mailto:`.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function withOpenings(array $data): array
    {
        $opening = fn (mixed $link): ?string => is_string($link) && str_starts_with($link, '/') ? AppScreen::opensIn($link, in_array(AppScreen::kind($link), ['form', 'member'], true) ? AppScreen::SHEET : AppScreen::PAGE) : null;
        // Sur `$target`, la façon d'ouvrir son lien `$link`, s'il en a une et ne la dit pas déjà.
        $say = function (array $target, string $link, string $key) use ($opening): array {
            if (! isset($target[$key]) && ($opensIn = $opening($target[$link] ?? null)) !== null) {
                $target[$key] = $opensIn;
            }

            return $target;
        };
        $data = $say($data, 'link', 'link_opens_in');
        $data = $say($data, 'secondary_link', 'secondary_link_opens_in');
        if (is_array($data['heading'] ?? null)) {
            $data['heading'] = $say($data['heading'], 'link', 'opens_in');
        }
        foreach (['menu', 'lines', 'info_lines', 'links', 'text_links'] as $key) {
            if (is_array($data[$key] ?? null)) {
                $data[$key] = array_map(fn (mixed $entry): mixed => is_array($entry) ? $say($entry, 'link', 'opens_in') : $entry, $data[$key]);
            }
        }
        // L'auteur de chaque message ou étape : son profil, ou sa carte de membre d'un partenaire.
        if (is_array($data['history'] ?? null)) {
            $data['history'] = array_map(fn (mixed $step): mixed => is_array($step) && is_array($step['actor'] ?? null) ? [...$step, 'actor' => $say($step['actor'], 'link', 'opens_in')] : $step, $data['history']);
        }
        if (is_array($data['booking']['lines'] ?? null)) {
            $data['booking']['lines'] = array_map(fn (mixed $line): mixed => is_array($line) ? $say($line, 'link', 'opens_in') : $line, $data['booking']['lines']);
        }

        return $data;
    }

    /**
     * Une page de messages par l'index (`conversation_id`, `created_at`, `id`) : les `PAGE` derniers, ou ceux d'avant
     * `$before`, dans l'ordre ; et s'il en reste avant.
     *
     * @return array{0: Collection<int, ConversationMessage>, 1: bool}
     */
    private function page(Conversation $conversation, ?int $before): array
    {
        $query = ConversationMessage::query()->where('conversation_id', $conversation->getKey());
        if ($before !== null) {
            $cursor = ConversationMessage::query()->where('conversation_id', $conversation->getKey())->whereKey($before)->first(['id', 'created_at']);
            if ($cursor === null) {
                return [new Collection, false];
            }
            $query->where(fn ($older) => $older
                ->where('created_at', '<', $cursor->created_at)
                ->orWhere(fn ($same) => $same->where('created_at', $cursor->created_at)->where('id', '<', $cursor->getKey())));
        }
        $rows = $query->orderByDesc('created_at')->orderByDesc('id')->limit(self::PAGE + 1)->get();
        $more = $rows->count() > self::PAGE;

        return [$rows->take(self::PAGE)->reverse()->values(), $more];
    }

    /**
     * @param  Collection<int, ConversationMessage>  $rows
     * @param  Collection<int, User>  $others
     * @return list<array<string, mixed>>
     */
    private function history(Conversation $conversation, Collection $rows, Collection $others, User $reader): array
    {
        $subject = $conversation->subject;
        $readUntil = $others->map(fn (User $user): ?Carbon => $user->pivot?->last_read_at === null ? null : Carbon::parse($user->pivot->last_read_at))->filter()->max();

        // Où mène chaque auteur, servi par le sujet (un membre d'un partenaire : son panneau, décision
        // 2026-12-14-fil-partenaire-panneau-membre), une fois par auteur.
        $links = [];

        return $rows->map(function (ConversationMessage $row) use ($conversation, $subject, $reader, $others, $readUntil, &$links): array {
            $actor = $row->user_id === null ? null : ($this->users[(int) $row->user_id] ?? null);
            $mine = $row->user_id !== null && (int) $row->user_id === (int) $reader->getKey();

            return [
                'id' => (string) $row->getKey(),
                'label' => $subject instanceof Conversable ? $subject->conversationStepLabel($row) : (string) $row->event,
                // Une étape sans auteur : « Administrateur », comme sur les cartes de « Messages » (décision 2026-12-09-fil-entete-auteur).
                // Pas d'initiales, groupe compris : une icône d'utilisateur (décisions 2026-12-09-icone-utilisateur et
                // 2026-12-14-fil-partenaire-icone) ; dans un groupe, « Prénom Nom » (décision 2026-12-14-fil-partenaire-prenom-nom).
                'actor' => $actor === null ? ActorData::administrator() : $this->actor($conversation, $subject, $actor, $reader, $links),
                // Son message, ou la phrase d'une étape qui n'en a pas (décision 2026-12-13-nouveau-membre-dans-le-fil).
                'message' => $subject instanceof Conversable ? $subject->conversationStepText($row, $reader) : $row->body,
                'created_at' => $row->created_at?->toIso8601String(),
                'stamp' => DisplayTime::stamp($row->created_at),
                'edited' => false,
                // Ses propres lignes : lues si un autre l'a ouverte depuis ; remises s'il s'est connecté depuis ; envoyées.
                'delivery' => $mine ? $this->delivery($row, $others, $readUntil) : null,
            ];
        })->values()->all();
    }

    /**
     * L'auteur d'une ligne ; son lien, celui que sert le sujet s'il en sert un.
     *
     * @param  array<int, string|null>  $links
     * @return array<string, mixed>
     */
    private function actor(Conversation $conversation, mixed $subject, User $actor, User $reader, array &$links): array
    {
        $data = ActorData::forNotification($actor, $reader, initials: false, fullName: (bool) $conversation->is_group);
        if (! $subject instanceof Conversable || ActorData::isBackOffice($actor)) {
            return $data;
        }
        $key = (int) $actor->getKey();
        if (! array_key_exists($key, $links)) {
            $links[$key] = $subject->conversationActorLink((string) $conversation->topic, $actor, $reader);
        }

        return $links[$key] === null ? $data : ['link' => $links[$key]] + $data;
    }

    /** @param  Collection<int, User>  $others */
    private function delivery(ConversationMessage $row, Collection $others, mixed $readUntil): string
    {
        if ($readUntil !== null && $row->created_at !== null && $row->created_at->lte($readUntil)) {
            return 'read';
        }
        $seen = $others->map(fn (User $user): mixed => $user->last_seen_at)->filter()->max();

        return $seen !== null && $row->created_at !== null && $seen->gt($row->created_at) ? 'delivered' : 'sent';
    }
}
