<?php

namespace Modules\Conversation\Lists;

use App\Support\MediaUrl;
use Bza\Form\Support\ContainsSearch;
use Bza\Form\Support\Field;
use Bza\Form\Support\Listing;
use Bza\Form\Support\ListItem;
use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Modules\Auth\Models\User;
use Modules\Conversation\Contracts\Conversable;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Models\ConversationMessage;
use Modules\Notification\Support\ActorData;

/**
 * L'onglet « Messages » (chantier 2026-12-08-conversations, décision 2026-12-08-onglets-messages-notifications) : une
 * carte par conversation du lecteur, la plus active en tête ; l'autre partie ou le sujet, sa dernière ligne, ses non
 * lues ; elle ouvre `/conversations/{uuid}`. Filtres : « Concerne » (offres, partenaires), puis ses sujets (décision
 * 2026-12-09-filtre-messages-offres-partenaires), déclarés par les modules (`about()`).
 */
class ConversationListing extends Listing
{
    public const TOPIC = 'topic';

    public const ABOUT = 'about';

    public const READ = 'read';

    /**
     * Ce que les conversations concernent (« Offres », « Partenaires ») et leurs sujets, déclarés par les modules.
     *
     * @var array<string, array{label: Closure(): string, apply: Closure(Builder<Conversation>): void, topics: array<string, array{label: Closure(): string, apply: Closure(Builder<Conversation>): void, status?: array{options: Closure(): array<string, string>, apply: Closure(Builder<Conversation>, list<string>): void}}>}>
     */
    private static array $abouts = [];

    /** @var array<string, Closure(Builder<Conversation>, string): void> ce que les modules ajoutent à la recherche, par module (le titre d'une offre, le nom d'un partenaire) */
    private static array $searches = [];

    /** @var array<string, Closure(Builder<Conversation>, string): void> les filtres cachés des modules (`offer` : ses demandes et messages) */
    private static array $hidden = [];

    /** @var array<string, string> le « Concerne » que fixe un filtre caché (`offer` : « offers ») */
    private static array $hiddenAbouts = [];

    /**
     * Un filtre caché, posé par un lien (« Messages » de la page d'une offre) : son module dit quelles conversations il garde
     * et, avec `$about`, le « Concerne » qu'il fixe : caché aussi, ses sujets restent proposés (décision
     * 2026-12-12-messages-d-une-offre-liste-messages).
     *
     * @param  Closure(Builder<Conversation>, string): void  $apply
     */
    public static function filterUsing(string $name, Closure $apply, ?string $about = null): void
    {
        self::$hidden[$name] = $apply;
        if ($about !== null) {
            self::$hiddenAbouts[$name] = $about;
        }
    }

    /**
     * Le « Concerne » fixé par un filtre caché posé, sinon `null`.
     *
     * @param  array<array-key, mixed>  $filters
     */
    private static function fixedAbout(array $filters): ?string
    {
        foreach (self::$hiddenAbouts as $name => $about) {
            if (isset($filters[$name]) && is_scalar($filters[$name]) && (string) $filters[$name] !== '' && isset(self::$abouts[$about])) {
                return $about;
            }
        }

        return null;
    }

    /**
     * Le « Concerne » d'une liste à elle (« Messages » de « Mes offres » : « offers ») : fixé et caché, ses sujets
     * proposés ; `null` : choisi.
     */
    protected function ownAbout(): ?string
    {
        return null;
    }

    /**
     * Le « Concerne » fixé : celui de la liste, sinon celui d'un filtre caché posé ; `null` sinon.
     *
     * @param  array<array-key, mixed>  $filters
     */
    private function lockedAbout(array $filters): ?string
    {
        $own = $this->ownAbout();

        return $own !== null && isset(self::$abouts[$own]) ? $own : self::fixedAbout($filters);
    }

    /** Un « Concerne » fixé (la liste, ou un filtre caché) : « Concerne » caché, ses sujets et leurs statuts visibles. */
    public function filtersFor(array $filters): array
    {
        $fields = $this->filters();
        if ($this->lockedAbout($filters) === null) {
            return $fields;
        }

        return array_map(fn (Field $field): Field => $field->name === self::ABOUT ? Field::hidden(self::ABOUT) : $field, $fields);
    }

    /**
     * « Concerne » : `$key` (« offers »), son libellé, les conversations qu'il garde, et ses sujets, chacun avec son
     * libellé, les conversations qu'il garde (décision 2026-12-09-filtre-messages-offres-partenaires) et, s'il en a un,
     * son filtre de statut : ses options et les conversations qu'il garde (décision 2026-12-09-filtre-messages-statuts).
     *
     * @param  Closure(): string  $label
     * @param  Closure(Builder<Conversation>): void  $apply
     * @param  array<string, array{label: Closure(): string, apply: Closure(Builder<Conversation>): void, status?: array{options: Closure(): array<string, string>, apply: Closure(Builder<Conversation>, list<string>): void}}>  $topics
     */
    public static function about(string $key, Closure $label, Closure $apply, array $topics): void
    {
        self::$abouts[$key] = ['label' => $label, 'apply' => $apply, 'topics' => $topics];
    }

    /**
     * La recherche de « Messages » trouve aussi ce que dit le sujet d'une conversation : son module ajoute une condition
     * « ou », une par clé : reprise au redémarrage, elle remplace la précédente (décision 2026-12-09-recherche-messages).
     *
     * @param  Closure(Builder<Conversation>, string): void  $search
     */
    public static function searchUsing(string $key, Closure $search): void
    {
        self::$searches[$key] = $search;
    }

    /**
     * Un « Concerne » d'un seul sujet (« Signalements »).
     *
     * @param  array{topics: array<string, mixed>}  $about
     */
    private static function singleTopic(array $about): bool
    {
        return count($about['topics']) === 1;
    }

    /** Le nom du filtre de statut d'un sujet : `status_booking`. */
    public static function statusField(string $topic): string
    {
        return 'status_'.$topic;
    }

    public static function name(): string
    {
        return 'conversations';
    }

    public function canBeViewedBy(?Authenticatable $user): bool
    {
        return $user instanceof User;
    }

    public function searchPlaceholder(): ?string
    {
        // « Rechercher… », le même partout (décision 2026-11-22-recherche-placeholder-unique).
        return (string) __('form::mobile.form.search');
    }

    /**
     * L'autre partie (prénom, nom, pseudonyme), le texte d'un message ou d'une étape, et ce que les modules ajoutent (le
     * titre d'une offre, le nom d'un partenaire), décision 2026-12-09-recherche-messages.
     */
    protected function search(Builder $query, string $term): void
    {
        $reader = (int) $this->user?->getAuthIdentifier();
        $query->orWhereHas('participants', fn (Builder $others) => $others->where('users.id', '!=', $reader)
            ->where(fn (Builder $names) => ContainsSearch::orWhere($names, ['users.first_name', 'users.last_name', 'users.name'], $term)));
        $query->orWhereHas('messages', fn (Builder $lines) => $lines->reorder()
            ->where(fn (Builder $body) => ContainsSearch::orWhere($body, ['conversation_messages.body'], $term)));
        foreach (self::$searches as $search) {
            $search($query, $term);
        }
    }

    public function title(): string
    {
        return (string) __('conversation::list.title');
    }

    public function emptyText(): string
    {
        return (string) __('conversation::list.empty');
    }

    /** @return list<Field> */
    public function filters(): array
    {
        // Une liste qui fixe son « Concerne » (« Messages » de « Mes offres ») : caché, et ses sujets seuls, toujours
        // visibles, sans dépendre d'une valeur de « Concerne » que l'app devrait garder (« s'assurer que les filtres ne sont
        // pas partagés alors qu'ils ne devraient pas »).
        $own = $this->ownAbout();
        $abouts = $own !== null && isset(self::$abouts[$own]) ? [$own => self::$abouts[$own]] : self::$abouts;
        $locked = count($abouts) === 1 && $own !== null;
        // Un « Concerne » d'un seul sujet (« Signalements ») n'a pas de puces de sujet : son statut suit « Concerne ».
        $topic = Field::chips(self::TOPIC)
            ->label((string) __('conversation::list.topic'))
            ->options(collect($abouts)->reject(fn (array $about): bool => self::singleTopic($about))->flatMap(fn (array $about, string $key): array => array_map(
                fn (array $topic): array => ['label' => ($topic['label'])(), 'parent' => $key],
                $about['topics'],
            ))->all());
        if (! $locked) {
            $topic->dependsOn(self::ABOUT)->visibleWhen(self::ABOUT, array_keys(array_filter($abouts, fn (array $about): bool => ! self::singleTopic($about))));
        }

        return [
            // En premier, lues ou non, pour le lecteur : Tous (par défaut), Non lus, Lus (décision 2026-12-09-filtre-messages-lus).
            Field::segmented(self::READ)
                ->label((string) __('conversation::list.read'))
                ->options(['any' => (string) __('conversation::list.reads.any'), 'unread' => (string) __('conversation::list.reads.unread'), 'read' => (string) __('conversation::list.reads.read')])
                ->default('any'),
            // En puces qui défilent, une seule choisie à la fois (décision 2026-12-12-radios-en-puces) ; fixé : caché.
            $locked
                ? Field::hidden(self::ABOUT)
                : Field::radio(self::ABOUT)
                    ->label((string) __('conversation::list.about'))
                    ->options(array_map(fn (array $about): string => ($about['label'])(), $abouts))
                    ->inChips(),
            // Ses sujets, ceux de « Concerne » choisi : demandes, messages sur une offre, abonnement d'une offre ; abonnement
            // d'un partenaire, validation.
            $topic,
            // Le statut d'un sujet, quand il est le seul coché : celui de la demande, de l'abonnement, de la validation
            // (décision 2026-12-09-filtre-messages-statuts).
            ...collect($abouts)->flatMap(fn (array $about, string $aboutKey): array => collect($about['topics'])
                ->filter(fn (array $topic): bool => isset($topic['status']))
                ->map(function (array $topic, string $topicKey) use ($about, $aboutKey, $locked): Field {
                    $field = Field::chips(self::statusField($topicKey))
                        ->label((string) __('conversation::list.status'))
                        ->options(($topic['status']['options'])());
                    if (self::singleTopic($about) && ! $locked) {
                        return $field->visibleWhen(self::ABOUT, $aboutKey);
                    }
                    $field->visibleWhen(self::TOPIC, $topicKey);

                    return $locked ? $field : $field->alsoVisibleWhen(self::ABOUT, $aboutKey);
                })
                ->values()->all())->all(),
            ...array_map(fn (string $name): Field => Field::hidden($name), array_keys(self::$hidden)),
        ];
    }

    /**
     * Ses conversations, avec ses non lues ; seulement celles qui ont une ligne.
     *
     * @return Builder<Conversation>
     */
    public function query(): Builder
    {
        return Conversation::query()
            ->join('conversation_participants as reader', fn ($join) => $join->on('reader.conversation_id', '=', 'conversations.id')
                ->where('reader.user_id', (int) $this->user?->getAuthIdentifier()))
            ->select(['conversations.*', 'reader.unread_count as reader_unread'])
            ->whereNotNull('conversations.last_message_at')
            ->orderByDesc('conversations.last_message_at')
            ->orderByDesc('conversations.id');
    }

    protected function applyFilters(Builder $query, array $filters): void
    {
        // Non lues : celles qui ont une non lue pour le lecteur ; lues : aucune.
        $read = (string) ($filters[self::READ] ?? 'any');
        if ($read === 'unread') {
            $query->where('reader.unread_count', '>', 0);
        }
        if ($read === 'read') {
            $query->where('reader.unread_count', 0);
        }
        // Fixé par un filtre caché (l'offre), sinon choisi.
        $about = self::$abouts[$this->lockedAbout($filters) ?? (string) ($filters[self::ABOUT] ?? '')] ?? null;
        if ($about !== null) {
            ($about['apply'])($query);
        }
        // Ses sujets cochés, l'un ou l'autre ; seulement ceux de « Concerne » choisi (un sujet resté coché d'un autre choix,
        // caché dans l'app, ne filtre pas).
        $topics = [];
        $chosen = array_values(array_filter(array_map('strval', (array) ($filters[self::TOPIC] ?? [])), fn (string $key): bool => $about !== null && isset($about['topics'][$key])));
        // Un « Concerne » d'un seul sujet : ce sujet, son statut compris.
        if ($chosen === [] && $about !== null && self::singleTopic($about)) {
            $chosen = array_keys($about['topics']);
        }
        foreach ($chosen as $key) {
            $topic = $about['topics'][$key];
            // Son statut, seulement s'il est le seul sujet coché (sinon le filtre est caché dans l'app).
            $statuses = count($chosen) === 1 && isset($topic['status'])
                ? array_values(array_filter(array_map('strval', (array) ($filters[self::statusField($key)] ?? [])), fn (string $status): bool => $status !== ''))
                : [];
            $topics[] = $statuses === [] ? $topic['apply'] : function (Builder $query) use ($topic, $statuses): void {
                ($topic['apply'])($query);
                ($topic['status']['apply'])($query, $statuses);
            };
        }
        if ($topics !== []) {
            $query->where(function (Builder $any) use ($topics): void {
                foreach ($topics as $apply) {
                    $any->orWhere(fn (Builder $one) => $apply($one));
                }
            });
        }
        foreach (self::$hidden as $name => $apply) {
            if (isset($filters[$name]) && is_scalar($filters[$name]) && (string) $filters[$name] !== '') {
                $apply($query, (string) $filters[$name]);
            }
        }
    }

    /**
     * Sous les filtres, le nombre de messages non lus des conversations de la liste, filtres et recherche compris (« 3
     * messages non lus ») ; aucun : rien (décision 2026-12-09-messages-non-lus-filtres).
     *
     * @return array{title: string|null, subtitle: string|null}|null
     */
    public function headingFor(array $filters, ?string $search = null): ?array
    {
        $unread = (int) $this->filteredFor($search, $filters)->sum('reader.unread_count');

        return $unread === 0 ? null : ['title' => trans_choice('conversation::list.unread_heading', $unread, ['count' => $unread]), 'subtitle' => null];
    }

    public function item(Model $record): ListItem
    {
        /** @var Conversation $record */
        $reader = $this->user instanceof User ? $this->user : null;
        $subject = $record->subject;
        $card = $subject instanceof Conversable && $reader !== null ? $subject->conversationCard($record->topic, $reader) : null;
        $context = $card['context'] ?? null;
        /** @var ConversationMessage|null $last */
        $last = $record->messages()->reorder()->latest('created_at')->latest('id')->first();
        // Sa dernière ligne, pour toute carte : le texte envoyé (le message, ou le mot joint à une étape), absent s'il n'y en a
        // pas (décision 2026-12-09-carte-derniere-ligne-message) ; en entier, ses retours à la ligne en espaces, l'app le coupe
        // à la largeur de la carte (décision 2026-12-09-carte-message-entier).
        $text = $last === null ? null : ($subject instanceof Conversable ? $subject->conversationStepText($last, $reader) : $last->body);
        $quote = blank($text) ? null : Str::squish((string) $text);
        // Toujours une dernière ligne : une étape sans texte, l'administrateur compris (le rappel « C'est demain »), y met
        // son nom, comme dans le fil (décision 2026-12-13-carte-toujours-derniere-ligne).
        $stepName = $last !== null && $last->isEvent() && $subject instanceof Conversable ? $subject->conversationStepLabel($last) : null;

        // En tête, l'auteur du dernier message, le lecteur compris : sa photo (selon sa confidentialité), sinon ses initiales,
        // son nom et, dessous, la date ; une étape sans auteur (l'équipe, le système) est « Administrateur » ; dessous, ce
        // dont parle la conversation (décision 2026-12-09-cartes-messages-expediteur).
        $author = $last?->user_id === null ? null : User::withTrashed()->find($last->user_id);
        // Pas d'initiales, groupe compris : une icône d'utilisateur (décisions 2026-12-09-icone-utilisateur et
        // 2026-12-14-fil-partenaire-icone).
        // Dans un groupe, « Prénom Nom » (décision 2026-12-14-fil-partenaire-prenom-nom).
        $actor = $author instanceof User ? ActorData::forNotification($author, $reader, initials: false, fullName: (bool) $record->is_group) : ActorData::administrator();

        // Une conversation de groupe (celles d'un partenaire), quel que soit son nombre de participants : la photo et le nom
        // du sujet, la date dessous ; puis « l'auteur : l'étape » (« Administrateur : Partenaire accepté »), ou l'auteur seul
        // pour un message ; dessous, le texte envoyé (décisions 2026-12-09-conversation-groupe, 2026-12-09-carte-groupe-auteur).
        if ($card !== null && $card['name'] !== '' && $record->is_group) {
            $step = $stepName;
            // Sa ligne, si le sujet en sert une (un abonnement, décision 2026-12-10-carte-abonnement-comme-fil), à la place
            // de « l'auteur : l'étape ».
            $line = is_string($card['line'] ?? null) ? $card['line'] : null;
            $item = ListItem::make($record->uuid, $card['name'], $line ?? ($step === null ? (string) $actor['name'] : (string) __('conversation::list.author_quote', ['name' => $actor['name'], 'message' => $step])))
                ->avatar(MediaUrl::onRequestHost($card['photo']), ActorData::nameInitials($card['name']), inline: true)
                // L'étape déjà dite dans « l'auteur : l'étape » ne se répète pas dessous.
                ->quote($quote ?? ($line === null ? null : $stepName));
        } else {
            $item = ListItem::make($record->uuid, (string) $actor['name'], $context)
                ->avatar($actor['photo'], $actor['initials'], inline: true)
                ->quote($quote ?? $stepName);
        }

        return $item
            ->date($record->last_message_at?->toIso8601String())
            ->unreadCount((int) $record->getAttribute('reader_unread'))
            ->link($record->appLink());
    }
}
