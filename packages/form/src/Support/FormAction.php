<?php

namespace Bza\Form\Support;

/**
 * An action shown under a form, after its submit button and its links (decision 2026-11-28-actions-sous-formulaire):
 * a text link ("Didn't get it? Send a new code") or a secondary button. The app runs it without knowing it in
 * advance: it calls a route (`submission` and `body`), opens another form in place of the current content (`form` and
 * its `params`), or opens a web page (`url`).
 */
final class FormAction
{
    private ?string $key = null;

    private ?string $prefix = null;

    private ?Submission $submission = null;

    /** @var array<string, mixed>|null */
    private ?array $body = null;

    /** @var array{name: string, params: array<string, mixed>, opens_in: string|null}|null */
    private ?array $form = null;

    private ?string $url = null;

    private bool $spaced = false;

    private bool $centered = false;

    private ?string $confirm = null;

    private bool $destructive = false;

    /**
     * @param  'link'|'button'  $type
     */
    private function __construct(
        private readonly string $type,
        /** Text of the link or button, translated. */
        private readonly string $label,
    ) {}

    /**
     * A text link, centered under the form.
     */
    public static function link(string $label): self
    {
        return new self('link', $label);
    }

    /**
     * A secondary button, outlined.
     */
    public static function button(string $label): self
    {
        return new self('button', $label);
    }

    /**
     * Stable identifier of the action (the app makes its test identifier `form-action-<key>` from it).
     */
    public function key(string $key): self
    {
        $this->key = $key;

        return $this;
    }

    /**
     * Text shown before the link, translated ("Didn't get it?").
     */
    public function prefix(string $text): self
    {
        $this->prefix = $text;

        return $this;
    }

    /**
     * The route the app calls, and what follows a success.
     */
    public function submission(Submission $submission): self
    {
        $this->submission = $submission;

        return $this;
    }

    /**
     * The body the app sends with the submission.
     *
     * @param  array<string, mixed>  $body
     */
    public function body(array $body): self
    {
        $this->body = $body;

        return $this;
    }

    /**
     * A form the app opens in place of the current content: it calls `GET forms/{name}` with `params` in the query
     * string (`auth.session.new-password` with `['challenge' => '…', 'reset' => 1]`). With `opensIn` at `AppScreen::SHEET`,
     * in a panel over the one that shows this form; sent, both close (decision 2027-01-01-supprimer-avis-formulaire).
     *
     * @param  array<string, string|int|bool>  $params
     */
    public function form(string $name, array $params = [], ?string $opensIn = null): self
    {
        $this->form = ['name' => $name, 'params' => $params, 'opens_in' => $opensIn];

        return $this;
    }

    /**
     * A web page the app opens in its browser (the terms of use, decision 2026-11-29-consentements); a `tel:` or
     * `mailto:` address opens the call or the e-mail (decision 2026-12-05-membre-formulaire-servi).
     */
    public function url(string $url): self
    {
        $this->url = $url;

        return $this;
    }

    /**
     * Set apart from the action before it: the app leaves a wider gap above it (decision 2026-11-30-action-espacee).
     */
    public function spaced(bool $spaced = true): self
    {
        $this->spaced = $spaced;

        return $this;
    }

    /**
     * Centered under the form, even when the title of the form is on the left (decision 2027-01-01-supprimer-avis-centre).
     */
    public function centered(bool $centered = true): self
    {
        $this->centered = $centered;

        return $this;
    }

    /**
     * A question the app asks before running the action (« Retirer ce membre du groupe ? »), decision
     * 2026-12-05-membre-formulaire-servi.
     */
    public function confirm(string $question): self
    {
        $this->confirm = $question;

        return $this;
    }

    /**
     * A destructive action: the app shows it in red, and its confirmation button too.
     */
    public function destructive(bool $destructive = true): self
    {
        $this->destructive = $destructive;

        return $this;
    }

    /**
     * Only the keys that are set, besides `type`, `key` and `label`.
     *
     * @return array{type: 'link'|'button', key: string, label: string, prefix?: string, submission?: array<string, mixed>, form?: array{name: string, params: array<string, mixed>|object, opens_in?: string}, url?: string, spaced?: true, centered?: true, confirm?: string, destructive?: true}
     */
    public function toArray(): array
    {
        $data = ['type' => $this->type, 'key' => $this->key ?? '', 'label' => $this->label];

        if ($this->prefix !== null) {
            $data['prefix'] = $this->prefix;
        }

        if ($this->submission !== null) {
            $data['submission'] = [...$this->submission->toArray(), ...($this->body === null ? [] : ['body' => $this->body])];
        }

        if ($this->form !== null) {
            // An object even when empty (`{}`, not `[]`).
            $data['form'] = ['name' => $this->form['name'], 'params' => $this->form['params'] === [] ? new \stdClass : $this->form['params'], ...($this->form['opens_in'] === null ? [] : ['opens_in' => $this->form['opens_in']])];
        }

        if ($this->url !== null) {
            $data['url'] = $this->url;
        }

        if ($this->spaced) {
            $data['spaced'] = true;
        }

        if ($this->centered) {
            $data['centered'] = true;
        }

        if ($this->confirm !== null) {
            $data['confirm'] = $this->confirm;
        }

        if ($this->destructive) {
            $data['destructive'] = true;
        }

        return $data;
    }
}
