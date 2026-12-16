<?php

namespace Bza\Form\Support;

/**
 * A step of a form: an optional title and subtitle, and the
 * fields it displays. The app validates each step through the API before moving on to
 * the next one.
 */
final class Step
{
    /** Text under the step title (e.g. what is expected in the fields). */
    private ?string $subtitle = null;

    /** The label of the button that goes to the next step; `null`: the app's own (« Suivant »). */
    private ?string $nextLabel = null;

    /** Its button in the content, under its fields, rather than in the fixed bar at the bottom. */
    private bool $inlineSubmit = false;

    /** The field that must be filled before its button shows; `null`: always shown. */
    private ?string $submitWhenFilled = null;

    /**
     * Display conditions, all to be met: a hidden step is skipped (decision 2026-12-06-vente-arbitrages-audit: no
     * « Règles » for a sale); its fields are hidden by their own conditions too.
     *
     * @var list<array{field: string, value: string, values: list<string>}>
     */
    private array $visibleWhen = [];

    /**
     * @param  list<string>  $fields  field names, in display order
     */
    private function __construct(
        public readonly ?string $title,
        public readonly array $fields,
    ) {}

    /**
     * @param  list<string>  $fields
     */
    public static function make(?string $title, array $fields): self
    {
        return new self($title, $fields);
    }

    public function subtitle(?string $subtitle): self
    {
        $this->subtitle = $subtitle;

        return $this;
    }

    /**
     * The label of its button to the next step (« Prendre ce pack ») instead of the app's « Suivant » (decision
     * 2026-12-16-prendre-un-pack-depuis-une-offre); unused on the last step, which shows the submit label.
     */
    public function nextLabel(?string $label): self
    {
        $this->nextLabel = $label;

        return $this;
    }

    /**
     * Its button in the content, under its fields, instead of the fixed bar at the bottom; the other steps keep theirs
     * (decision 2026-12-16-prendre-un-pack-depuis-une-offre).
     */
    public function inlineSubmit(bool $inline = true): self
    {
        $this->inlineSubmit = $inline;

        return $this;
    }

    /**
     * Its button only once `$field` is filled (an option chosen, a text typed); before, no button (decision
     * 2026-12-16-les-packs-en-panneau).
     */
    public function submitWhenFilled(?string $field): self
    {
        $this->submitWhenFilled = $field;

        return $this;
    }

    /**
     * Only display the step if `$field` equals `$value` (or one of its values); several calls: all must be met.
     *
     * @param  string|list<string>  $value
     */
    public function visibleWhen(string $field, string|array $value): self
    {
        $values = array_values(array_map('strval', (array) $value));
        $this->visibleWhen[] = ['field' => $field, 'value' => $values[0] ?? '', 'values' => $values];

        return $this;
    }

    /**
     * Is the step displayed with these values (by name)? All its conditions must be met.
     *
     * @param  array<string, mixed>  $values
     */
    public function isVisibleFor(array $values): bool
    {
        foreach ($this->visibleWhen as $condition) {
            if (! Field::conditionMet($condition, $values)) {
                return false;
            }
        }

        return true;
    }

    public function getSubtitle(): ?string
    {
        return $this->subtitle;
    }

    /**
     * @return array{title: string|null, subtitle: string|null, fields: list<string>, visible_when: list<array{field: string, value: string, values: list<string>}>, next_label?: string, inline_submit?: true, submit_when_filled?: string}
     */
    public function toArray(): array
    {
        return ['title' => $this->title, 'subtitle' => $this->subtitle, 'fields' => $this->fields, 'visible_when' => $this->visibleWhen, ...($this->nextLabel === null ? [] : ['next_label' => $this->nextLabel]), ...($this->inlineSubmit ? ['inline_submit' => true] : []), ...($this->submitWhenFilled === null ? [] : ['submit_when_filled' => $this->submitWhenFilled])];
    }
}
