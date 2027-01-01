<?php

namespace Bza\Form\Support;

use Bza\Form\Enums\FieldType;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Arr;

/**
 * A form described by the server: the mobile app displays its fields, and the
 * FormRequest of the action receiving it validates with `rules()` — a single source.
 *
 * Each form is declared in the module that owns it and added to the
 * registry (`FormRegistry::register()`).
 */
abstract class Form
{
    public function __construct(protected ?Authenticatable $user = null) {}

    /**
     * Public name of the form, used in the URL (`/api/v1/forms/{name}`).
     */
    abstract public static function name(): string;

    /**
     * The name, from an instance (serialization, OpenAPI contract).
     */
    final public function key(): string
    {
        return static::name();
    }

    /**
     * The fields, in display order. Labels translated into the language
     * of the request.
     *
     * @return list<Field>
     */
    abstract public function fields(): array;

    /**
     * Label of the submit button.
     */
    abstract public function submitLabel(): string;

    /**
     * Does the app hide the submit button? Then the form is sent by one of its fields (a 6-digit
     * code sends itself, decision 2026-11-28-formulaire-sans-bouton). The label is still served.
     */
    public function hidesSubmit(): bool
    {
        return false;
    }

    /**
     * Is the submit button placed in the content, under the fields, rather than in a fixed bar at the
     * bottom of the screen (decision 2026-11-28-bouton-dans-le-contenu)?
     */
    public function submitInline(): bool
    {
        return false;
    }

    /**
     * Submission described to the app (API endpoint, method, follow-up on success); none by
     * default: the app already knows how to submit the form (login, registration…).
     */
    public function submission(): ?Submission
    {
        return null;
    }

    /**
     * The form bound to the record `$key` (`?record=12`): prefilled, and
     * submitted to update it. By default, `record` is ignored. A form that
     * takes it into account responds 404 for a record the account cannot
     * update (decision 2026-11-18-adresses-liste-generique).
     */
    public function forRecord(string $key): static
    {
        return $this;
    }

    /**
     * Title displayed above the form, translated; none by default.
     */
    public function title(): ?string
    {
        return null;
    }

    /**
     * Alignment of the form title and the step titles in the app (decision
     * 2026-11-19-alignement-titre-formulaire): `start` (left, the default) or
     * `center`. The subtitle follows the title.
     *
     * @return 'start'|'center'
     */
    public function titleAlign(): string
    {
        return 'start';
    }

    /**
     * Opened in a panel, the panel takes the height of the form (a message, a few fields), up to its maximum height;
     * `false` (the default): its maximum height (decision 2026-12-01-panneau-hauteur-servie).
     */
    public function fitsContent(): bool
    {
        return false;
    }

    /**
     * The cross that closes the panel or the page showing the form; `false`: no cross (the panel still closes by
     * tapping beside it, a page by its back arrow), decision 2026-12-01-sans-croix-servi. `true` by default.
     */
    public function closable(): bool
    {
        return true;
    }

    /**
     * The title of the top bar, translated; `null`: the title (decision 2026-11-22-formulaire-titre-navigation). With it, the title is shown in
     * bold at the top of the content, the subtitle below.
     */
    public function navigationTitle(): ?string
    {
        return null;
    }

    /**
     * A grey line under the title of a panel's top bar, translated; `null`: none (the expiry date of an invitation,
     * decision 2026-12-13-panneau-sous-titre).
     */
    public function navigationSubtitle(): ?string
    {
        return null;
    }

    /**
     * Subtitle displayed below the title, translated; none by default.
     */
    public function subtitle(): ?string
    {
        return null;
    }

    /**
     * A description below the subtitle, in grey, translated (the title of an offer, decision
     * 2026-11-22-formulaire-description); none by default.
     */
    public function description(): ?string
    {
        return null;
    }

    /**
     * A note below the title and subtitle, set apart, translated: a warning (decision
     * 2026-11-22-formulaire-note); none by default.
     */
    public function notice(): ?string
    {
        return null;
    }

    /**
     * A review to read, under the header (decision 2026-12-10-avis-lecture-carte): the stars and the rating, the date,
     * then the full text in italics, like a review card; `null` by default: none.
     *
     * `reply`: an answer to it, set back below (contract 2026-12-29-repondre-publiquement-a-un-avis); absent or `null`: none.
     * `action`, to the right of the review or of its reply: an icon (`ListItem::icon()`, decision 2027-01-01-drapeau-par-texte);
     * `answer`: the fixed button of the panel, the same shape without an icon; absent or `null`: none.
     *
     * @return array{rating: float, date: string|null, text: string|null, action?: array<string, mixed>|null, reply?: array{title: string, text: string, date?: string|null, action?: array<string, mixed>|null}|null, answer?: array<string, mixed>|null}|null
     */
    public function review(): ?array
    {
        return null;
    }

    /**
     * A person at the top of the form, like the profile: their photo, round, or their initials; a green ring when
     * online; their name under it (decision 2026-12-05-membre-formulaire-servi), then an optional `subtitle` line
     * (« Membre depuis décembre 2026 », decision 2026-12-05-avatar-sous-titre). `null` by default: none.
     *
     * `shape`: `rounded` (a photo in a rounded rectangle, decision 2026-12-10-avis-photo-et-regle) or `square` (a logo,
     * whole, in a rounded square, decision 2026-12-13-invitation-recue-formulaire); round by default.
     *
     * @return array{name: string, initials: string, photo: string|null, online: bool, subtitle?: string|null, shape?: string}|null
     */
    public function avatar(): ?array
    {
        return null;
    }

    /**
     * The fixed button of a form that sends nothing, in place of its submit button (« Ouvrir la discussion »): a served
     * action (`ListItem::icon()`, without an icon), decision 2027-01-01-mon-signalement-en-panneau; `null` by default: none.
     *
     * @return array<string, mixed>|null
     */
    public function footerAction(): ?array
    {
        return null;
    }

    /**
     * Links shown under the form, each opening another form (decision 2026-11-27-formulaire-liens); none by default.
     *
     * @return list<FormLink>
     */
    public function links(): array
    {
        return [];
    }

    /**
     * Actions shown under the form, after the submit button and the links, in this order (decision
     * 2026-11-28-actions-sous-formulaire): "Send a new code", "Forgot password?"; none by default.
     *
     * @return list<FormAction>
     */
    public function afterSubmit(): array
    {
        return [];
    }

    /**
     * Is the form offered? When unavailable, it responds like an unknown
     * form (404). Available by default.
     */
    public static function isAvailable(): bool
    {
        return true;
    }

    /**
     * Who may request the form definition. By default: a logged-in
     * account. A public form (login) returns `true` for a guest.
     */
    public function canBeViewedBy(?Authenticatable $user): bool
    {
        return $user !== null;
    }

    /**
     * With steps, the subtitle and the description on the first step only; `false` (the default): on every step (decision
     * 2026-12-16-prendre-un-pack-depuis-une-offre).
     */
    public function introOnFirstStepOnly(): bool
    {
        return false;
    }

    /**
     * With steps, « Étape 2 sur 3 » above each one; `false`: none (decision 2026-12-16-prendre-un-pack-depuis-une-offre).
     */
    public function showsStepProgress(): bool
    {
        return true;
    }

    /**
     * Steps of the form, in order. None by default: the form is displayed
     * in one piece. Each field belongs to exactly one step.
     *
     * @return list<Step>
     */
    public function steps(): array
    {
        return [];
    }

    /**
     * Rules for the fields of step `$number` only (starting at 1), or `null` if
     * the step does not exist. Rules linking two fields of the same step
     * (confirmation, "one or the other") apply.
     *
     * @return array<string, list<mixed>>|null
     */
    public function stepRules(int $number): ?array
    {
        $step = $this->steps()[$number - 1] ?? null;

        if ($step === null) {
            return null;
        }

        $fields = array_filter($this->fields(), fn (Field $field): bool => in_array($field->name, $step->fields, true));

        return Arr::collapse(array_map(fn (Field $field): array => $field->validationRules(), array_values($fields)));
    }

    /**
     * What to read at the top of the next step, once step `$number` is valid (a total worked out from its dates); `null`,
     * the default: nothing (contract 2026-12-28-total-avant-envoi).
     *
     * @param  array<string, mixed>  $values  the validated values of the step
     */
    public function stepSummary(int $number, array $values): ?StepSummary
    {
        return null;
    }

    /**
     * Validation rules for all fields.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return Arr::collapse(array_map(fn (Field $field): array => $field->validationRules(), $this->fields()));
    }

    /**
     * Field labels, for validation messages.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return collect($this->fields())
            ->filter(fn (Field $field): bool => $field->getLabel() !== null)
            ->flatMap(fn (Field $field): array => $field->type === FieldType::PHONE
                ? [$field->name => $field->getLabel(), $field->name.'_country' => $field->getLabel()]
                : [$field->name => $field->getLabel()])
            ->all();
    }
}
