<?php

namespace Modules\Conversation\Support;

use Closure;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;

/**
 * D'un fil de notifications à sa conversation (chantier 2026-12-08-conversations) : chaque module dit, pour ses préfixes
 * (`booking:`, `offer_message:`…), quel sujet (sa classe, son identifiant) et quelle sorte de conversation il désigne,
 * sans charger le sujet. Sert aux cartes de l'onglet « Notifications », qui ouvrent la conversation, et à la reprise des
 * fils.
 */
final class ConversationThreads
{
    /** @var array<string, Closure(string): (array{0: class-string, 1: int, 2: string}|null)> par préfixe */
    private array $resolvers = [];

    /** @var array<string, string|null> les liens déjà trouvés pendant la requête, par fil et lecteur */
    private array $links = [];

    /** @param  Closure(string): (array{0: class-string, 1: int, 2: string}|null)  $resolver  la suite du fil → [classe du sujet, id, sorte] */
    public function register(string $prefix, Closure $resolver): void
    {
        $this->resolvers[$prefix] = $resolver;
    }

    /** @return array{0: class-string, 1: int, 2: string}|null la classe et l'id du sujet, et la sorte de conversation */
    public function subjectOf(string $thread): ?array
    {
        foreach ($this->resolvers as $prefix => $resolver) {
            if (str_starts_with($thread, $prefix)) {
                return $resolver(substr($thread, strlen($prefix)));
            }
        }

        return null;
    }

    /** Le lien de la conversation du fil, si elle existe et que `$reader` y participe. */
    public function link(string $thread, User $reader): ?string
    {
        $key = $thread.'|'.$reader->getKey();
        if (array_key_exists($key, $this->links)) {
            return $this->links[$key];
        }
        $found = $this->subjectOf($thread);
        $uuid = $found === null ? null : Conversation::query()
            ->where('topic', $found[2])
            ->where('subject_type', $found[0])
            ->where('subject_id', $found[1])
            ->whereHas('participants', fn ($participants) => $participants->whereKey($reader->getKey()))
            ->value('uuid');

        return $this->links[$key] = $uuid === null ? null : '/conversations/'.$uuid;
    }
}
