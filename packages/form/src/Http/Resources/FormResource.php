<?php

namespace Bza\Form\Http\Resources;

use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\FormAction;
use Bza\Form\Support\FormLink;
use Bza\Form\Support\Step;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Definition of a form, as the mobile app displays it.
 *
 * @property Form $resource
 */
class FormResource extends JsonResource
{
    /**
     * @return array{name: string, title: string|null, subtitle: string|null, title_align: 'start'|'center', fields: list<array{name: string, type: string, label: string|null, placeholder: string|null, help: string|null, required: bool, default: mixed, upload: array{accept: list<string>, max_size_kb: int, max_files: int, endpoint: string, files: list<array{id: string, url: string}>}|null, options: list<array{value: string, label: string}>}>, steps: list<array{title: string|null, fields: list<string>}>, links: list<array{label: string, form: string}>, after_submit: list<array<string, mixed>>, submit: array{label: string, hidden?: true, inline?: true, method?: string, endpoint?: string, destructive?: bool, success?: array{action: 'profile'|'sign-out'|'back'|'stay'|'reload', message: string}}}
     */
    public function toArray(Request $request): array
    {
        return [
            'name' => $this->resource->key(),
            // Vide, pas de titre : rien en tête, pas même un espace (décision 2026-12-10-avis-photo-et-regle).
            'title' => $this->resource->title() === '' ? null : $this->resource->title(),
            'subtitle' => $this->resource->subtitle(),
            /** The top bar title; `null`: the title (decision 2026-11-22-formulaire-titre-navigation). */
            'navigation_title' => $this->resource->navigationTitle(),
            'navigation_subtitle' => $this->resource->navigationSubtitle(),
            /** A description under the subtitle, in grey (an offer's title); `null`: none. */
            'description' => $this->resource->description(),
            /** A note under the title, set apart (a warning); `null`: none. */
            'notice' => $this->resource->notice(),
            /** Alignment of the title, the subtitle and the step titles: `start` or `center`. */
            'title_align' => $this->resource->titleAlign(),
            /** In a panel: `true`, the height of the form; `false`, the maximum height (decision 2026-12-01-panneau-hauteur-servie). */
            'fit_content' => $this->resource->fitsContent(),
            /** The cross of the panel or the page; `false`: none (decision 2026-12-01-sans-croix-servi). */
            'closable' => $this->resource->closable(),
            /** A person at the top (`name`, `initials`, `photo`, `online`); `null`: none (decision 2026-12-05-membre-formulaire-servi). */
            'avatar' => $this->resource->avatar(),
            'review' => $this->resource->review(),
            /** The fixed button of a form that sends nothing (`label`, `link`, `opens_in`); `null`: none (decision 2027-01-01-mon-signalement-en-panneau). */
            'footer_action' => $this->resource->footerAction(),
            // A file field receives the address to send each file to (relative to the API).
            'fields' => array_map(fn (Field $field): array => $this->field($field), $this->resource->fields()),
            /** Steps (title, field names); empty for a single-part form. */
            // Une seule étape : servie sans étapes, un formulaire simple, sans « Étape 1 sur 1 » (décision
            // 2026-12-05-une-etape-sans-etapes).
            'steps' => count($this->resource->steps()) > 1 ? array_map(fn (Step $step): array => $step->toArray(), $this->resource->steps()) : [],
            /** `false`: the app shows no « Étape 2 sur 3 » above the steps (decision 2026-12-16-prendre-un-pack-depuis-une-offre). */
            'step_progress' => $this->resource->showsStepProgress(),
            /** `true`: the subtitle and the description on the first step only (decision 2026-12-16-prendre-un-pack-depuis-une-offre). */
            'intro_first_step' => $this->resource->introOnFirstStepOnly(),
            /** Links under the form, each opening another form (`label`, `form`); empty: none. */
            'links' => array_map(fn (FormLink $link): array => $link->toArray(), $this->resource->links()),
            /** Actions under the form, after the button and the links (`type` link or button, `key`, `label`, and `prefix`, `submission` with `body`, `form` with `params`, or `url`, and `spaced`); empty: none. */
            'after_submit' => array_map(fn (FormAction $action): array => $action->toArray(), $this->resource->afterSubmit()),
            /** Button label; `hidden: true` when the app shows no button (a field sends the form); `inline: true` when the button sits under the fields, not in a fixed bar; for a form the app sends without knowing it, also `method`, `endpoint` (relative to the API), `destructive` and `success`. */
            'submit' => $this->submit(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function submit(): array
    {
        $submit = ['label' => $this->resource->submitLabel()];

        if ($this->resource->hidesSubmit()) {
            $submit['hidden'] = true;
        }

        if ($this->resource->submitInline()) {
            $submit['inline'] = true;
        }

        return [...$submit, ...($this->resource->submission()?->toArray() ?? [])];
    }

    /**
     * @return array<string, mixed>
     */
    private function field(Field $field): array
    {
        $data = $field->toArray();

        if (is_array($data['upload'])) {
            $data['upload']['endpoint'] = '/v1/forms/'.rawurlencode($this->resource->key()).'/uploads/'.rawurlencode($field->name);
        }

        return $data;
    }
}
