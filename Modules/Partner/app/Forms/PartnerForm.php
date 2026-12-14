<?php

namespace Modules\Partner\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\Locales;
use Bza\Form\Support\Step;
use Bza\Form\Support\Submission;
use Illuminate\Support\Facades\Gate;
use Modules\Auth\Models\User;
use Modules\Auth\Support\PhoneNumbers;
use Modules\Location\Support\CurrentCountry;
use Modules\Partner\Enums\PartnerStatusEnum;
use Modules\Partner\Models\Partner;
use Modules\Partner\Services\PartnerLogoService;

/**
 * Proposer ou modifier un partenaire depuis l'app (décision 2026-11-24-partenaires-par-les-membres) : son nom, son
 * logo, sa description, son lien et le libellé de son bouton, dans la langue du compte (à la modification, dans la
 * langue choisie) ; son contact. Le pays est le pays courant. En étapes (décision 2026-11-24-mes-partenaires-cartes). Envoyé, il attend la validation de l'équipe avant d'être publié ; modifié, aussi.
 */
class PartnerForm extends Form
{
    /** Le partenaire modifié ; `null` : un nouveau. */
    private ?Partner $partner = null;

    /** L'étape ouverte seule d'un partenaire existant (`12.contact`, décision 2026-12-05-page-partenaire) ; `null` : toutes. */
    private ?string $step = null;

    /**
     * Les étapes qui s'ouvrent seules, depuis « Informations » de la page du partenaire, et leurs champs.
     *
     * @var array<string, list<string>>
     */
    public const STEP_FIELDS = [
        'presentation' => ['name', 'slogan', 'description'],
        'contact' => ['contact_phone', 'contact_email', 'website', 'cta_label'],
        // Le logo, son étape à lui (décision 2026-12-05-etape-logo) : sous le logo de la page du partenaire, dans
        // « Informations » et dans le formulaire entier, en dernier (décision 2026-12-09-logo-derniere-etape) ; plus
        // dans « Présentation ».
        'logo' => [PartnerLogoService::FIELD],
    ];

    /**
     * Les étapes du formulaire entier, et des liens de « Informations », dans l'ordre.
     *
     * @var list<string>
     */
    public const FORM_STEPS = ['presentation', 'contact', 'logo'];

    public static function name(): string
    {
        return 'partner.partner';
    }

    /**
     * Un partenaire que le compte peut modifier (`PartnerPolicy::update` : rattaché, dans le pays courant) ; sinon
     * 404 (décision 2026-11-24-partenaires-policy-routes).
     */
    public function forRecord(string $key): static
    {
        // `12.contact` : une seule étape (décision 2026-12-05-page-partenaire) ; une étape inconnue : 404.
        [$key, $step] = array_pad(explode('.', $key, 2), 2, null);
        if ($step !== null && ! isset(self::STEP_FIELDS[$step])) {
            abort(404);
        }
        $this->step = $step;
        $partner = Partner::query()->find($key) ?? abort(404);
        Gate::forUser($this->user)->authorize('update', $partner);
        $this->partner = $partner;

        return $this;
    }

    public function fields(): array
    {
        $partner = $this->partner;
        // Dans la langue de saisie ; une langue à traduire est pré-remplie avec un texte existant, comme une offre.
        $text = fn (string $key): ?string => $partner === null ? null : (((string) $partner->getTranslation($key, $this->locale())) ?: null);

        $fields = array_values(array_filter([
            $this->contentLocaleField(),
            // 50 caractères au plus (décision 2026-11-24-partenaire-nom-slogan-50).
            Field::text('name')
                ->label(__('partner::partner.fields.name'))
                ->required()
                ->maxLength(Partner::NAME_MAX_LENGTH)
                ->default($text('name')),
            // Facultatif, dans la langue de saisie (décision 2026-11-24-partenaire-slogan).
            Field::text('slogan')
                ->label(__('partner::partner.fields.slogan'))
                ->maxLength(Partner::SLOGAN_MAX_LENGTH)
                ->default($text('slogan')),
            // Obligatoire ; le logo, lui, est facultatif (décision 2026-11-24-partenaire-description-obligatoire).
            Field::textarea('description')
                ->label(__('partner::partner.fields.description'))
                ->required()
                ->maxLength(500)
                ->default($text('description')),
            // L'indicatif du pays du partenaire, seul proposé : choisi d'office et verrouillé (décision
            // 2026-11-24-partenaire-telephone-pays).
            Field::phone('contact_phone')
                ->label(__('partner::partner.fields.contact_phone'))
                ->options($this->phoneCountry())
                ->default(['country' => array_key_first($this->phoneCountry()), 'number' => $partner?->contact_phone === null ? null : PhoneNumbers::national($partner->contact_phone)]),
            Field::email('contact_email')
                ->label(__('partner::partner.fields.contact_email'))
                ->maxLength(255)
                ->default($partner?->contact_email ?? $this->user?->email),
            Field::text('website')
                ->label(__('partner::partner.fields.website'))
                ->placeholder('https://')
                ->maxLength(2048)
                ->rules(['url:http,https'])
                ->default($text('website')),
            Field::text('cta_label')
                ->label(__('partner::partner.fields.cta_label'))
                ->help(__('partner::partner.member.cta_help'))
                ->maxLength(60)
                ->default($text('cta_label')),
            // Le logo, dernière étape (décision 2026-12-09-logo-derniere-etape) ; son libellé n'est pas affiché, le titre le
            // dit déjà, il reste lu par l'accessibilité (décision 2026-12-14-logo-sans-libelle).
            Field::upload(PartnerLogoService::FIELD)
                ->label(__('partner::partner.fields.logo'))
                ->hideLabel()
                ->accept(PartnerLogoService::acceptedMimeTypes())
                ->maxSize(PartnerLogoService::maxUploadKb())
                ->maxFiles(1)
                ->uploadRules(PartnerLogoService::uploadRules())
                ->help(__('partner::partner.fields.logo_help', ['pixels' => PartnerLogoService::minUploadSize()]))
                ->addLabel(__('partner::partner.member.add_logo'))
                ->files(app(PartnerLogoService::class)->current($partner)),
        ]));

        // Une seule étape : ses champs, et la langue de saisie (décision 2026-12-05-page-partenaire).
        $step = $this->onlyStep();
        if ($step === null) {
            return $fields;
        }

        // Le logo n'est pas traduit : sans langue de saisie (décision 2026-12-05-page-partenaire-logo).
        $kept = $step === 'logo' ? self::STEP_FIELDS[$step] : [self::CONTENT_LOCALE, ...self::STEP_FIELDS[$step]];

        return array_values(array_filter($fields, fn (Field $field): bool => in_array($field->name, $kept, true)));
    }

    /**
     * L'étape ouverte seule (l'enregistrement `12.contact`) d'un partenaire existant ; `null` : tout le formulaire.
     */
    public function onlyStep(): ?string
    {
        return $this->partner !== null ? $this->step : null;
    }

    /** L'enregistrement qui ouvre l'étape `$step` seule du partenaire `$partner`. */
    public static function stepRecord(Partner $partner, string $step): string
    {
        return $partner->getKey().'.'.$step;
    }

    /** Le libellé d'une étape (`presentation`, `contact`). */
    public static function stepLabel(string $step): string
    {
        return match ($step) {
            'presentation' => __('partner::partner.member.steps.presentation'),
            'logo' => __('partner::partner.fields.logo'),
            default => __('partner::partner.sections.contact'),
        };
    }

    /**
     * Les champs que cet envoi modifie : ceux de l'étape ouverte, sinon tous ; jamais la langue de saisie.
     *
     * @return list<string>
     */
    public function editedFields(): array
    {
        $step = $this->onlyStep();

        return $step === null ? array_merge(...array_map(fn (string $key): array => self::STEP_FIELDS[$key], self::FORM_STEPS)) : self::STEP_FIELDS[$step];
    }

    /**
     * En étapes (décision 2026-11-24-mes-partenaires-cartes) : la langue de saisie, à la modification ; le
     * partenaire (nom, slogan, description) ; le contact (téléphone, e-mail, lien et son bouton) ; le logo.
     *
     * @return list<Step>
     */
    public function steps(): array
    {
        $language = $this->hasContentLocale() ? Step::make(__('partner::partner.content_locale.step'), [self::CONTENT_LOCALE]) : null;
        // Une seule étape : la langue de saisie en tête de ses champs, plus d'étape « Langue » avant elle ; le formulaire
        // est donc servi sans étapes (décisions 2026-12-05-page-partenaire et 2026-12-06-partenaire-langue-dans-le-formulaire).
        // Le logo n'est pas traduit : sans langue.
        $step = $this->onlyStep();
        if ($step !== null) {
            $fields = $step === 'logo' || $language === null ? self::STEP_FIELDS[$step] : [self::CONTENT_LOCALE, ...self::STEP_FIELDS[$step]];

            return [Step::make(self::stepLabel($step), $fields)];
        }

        // « Présentation », le contact, puis le logo (décisions 2026-11-24-etape-presentation, 2026-12-05-etape-logo et
        // 2026-12-09-logo-derniere-etape).
        return array_values(array_filter([
            $language,
            ...array_map(fn (string $key): Step => Step::make(self::stepLabel($key), self::STEP_FIELDS[$key]), self::FORM_STEPS),
        ]));
    }

    /**
     * Le pays du téléphone : celui du partenaire, sinon le pays courant (un nouveau partenaire y est créé).
     *
     * @return array<string, array{label: string, hint: string}>
     */
    private function phoneCountry(): array
    {
        $country = $this->partner?->country ?? CurrentCountry::require();

        return [$country->code => ['label' => $country->label(), 'hint' => (string) $country->dial_code]];
    }

    /** Le champ de la langue de saisie, comme pour une offre. */
    public const CONTENT_LOCALE = 'content_locale';

    /**
     * L'étape « Langue » existe-t-elle ? À la modification, quand l'app propose plusieurs langues.
     */
    private function hasContentLocale(): bool
    {
        if ($this->partner === null) {
            return false;
        }

        return count(Locales::values()) > 1;
    }

    /**
     * « Dans quelle langue modifiez-vous ce partenaire ? » : chaque langue avec son état (traduite, à traduire) ; la
     * choisir recharge le formulaire (décision 2026-11-24-mes-partenaires-cartes).
     */
    private function contentLocaleField(): ?Field
    {
        if (! $this->hasContentLocale()) {
            return null;
        }

        $translated = array_keys(array_filter($this->partner?->getTranslations('name') ?? [], fn (mixed $name): bool => filled($name)));
        $options = [];
        foreach (Locales::options() as $code => $label) {
            $options[$code] = $label.' — '.(in_array($code, $translated, true) ? __('partner::partner.content_locale.translated') : __('partner::partner.content_locale.to_translate'));
        }

        return Field::select(self::CONTENT_LOCALE)
            ->label(__('partner::partner.content_locale.label'))
            ->help(__('partner::partner.content_locale.help'))
            ->options($options)
            ->default($this->locale())
            // Facultatif : une app plus ancienne ne l'envoie pas, et la langue du compte vaut.
            ->reloads();
    }

    public function title(): string
    {
        if ($this->partner === null) {
            return __('partner::partner.member.add');
        }
        // Une seule étape : son nom pour titre (décision 2026-12-05-page-partenaire).
        $step = $this->onlyStep();

        return $step === null ? __('partner::partner.member.edit') : self::stepLabel($step);
    }

    /** La note, le titre, le sous-titre et la description centrés, comme le formulaire d'une offre. */
    public function titleAlign(): string
    {
        return 'center';
    }

    /**
     * À la création : l'équipe valide les données, et confirme le paiement s'il est appliqué aux partenaires, avant de
     * l'afficher (décision 2026-11-24-partenaire-note-creation). À la modification, son état, selon son statut
     * (décision 2026-11-24-partenaire-attente-paiement) ; publié mais pas affiché : pas de note.
     */
    public function notice(): ?string
    {
        if ($this->partner === null) {
            return __('partner::partner.member.review_notice');
        }

        $state = match (true) {
            // Une ancienne attente de paiement se lit comme une validation (décision 2026-12-04-partenaire-pastille-sans-paiement).
            in_array($this->partner->status, [PartnerStatusEnum::PENDING, PartnerStatusEnum::AWAITING_PAYMENT], true) => 'pending',
            $this->partner->status === PartnerStatusEnum::REJECTED => 'rejected',
            $this->partner->status === PartnerStatusEnum::PUBLISHED && $this->partner->isShown() => 'shown',
            default => null,
        };
        if ($state === null) {
            return null;
        }

        // Affiché avec une date de fin : jusqu'à quand (décisions 2026-11-24-partenaire-attente-paiement et
        // 2026-12-03-periode-affichage-toujours).
        if ($state === 'shown' && $this->partner->expires_at !== null) {
            return __('partner::partner.member.edit_notice.shown_until', ['date' => $this->partner->expires_at->copy()->locale(app()->getLocale())->isoFormat('LL')]);
        }

        return __('partner::partner.member.edit_notice.'.$state);
    }

    public function submitLabel(): string
    {
        return $this->partner === null ? __('partner::partner.member.submit') : __('partner::partner.member.save');
    }

    public function submission(): ?Submission
    {
        return $this->partner === null
            ? Submission::toRoute('api.v1.partners.store', SuccessAction::BACK, __('partner::partner.member.submitted'))
            : Submission::toRoute('api.v1.partners.update', SuccessAction::BACK, __('partner::partner.member.saved'), parameters: array_filter(['partner' => $this->partner->getKey(), 'section' => $this->onlyStep()]));
    }

    /** La langue de saisie : celle choisie à la modification, sinon celle du compte. */
    public function locale(): string
    {
        $account = $this->user instanceof User ? $this->user->preferredLocale() : app()->getLocale();
        if (! $this->hasContentLocale()) {
            return $account;
        }

        $chosen = request()->input(self::CONTENT_LOCALE);
        if (! is_string($chosen) || ! in_array($chosen, Locales::values(), true)) {
            return $account;
        }

        return $chosen;
    }
}
