<?php

namespace Modules\Auth\Forms;

use App\Models\Setting;
use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\Submission;
use Collator;
use Illuminate\Support\Facades\App;
use Modules\Auth\Models\User;
use Modules\Auth\Rules\MinimumAge;
use Modules\Location\Models\Country;
use Modules\Location\Models\Region;
use Modules\Location\Support\CurrentCountry;

/**
 * Informations personnelles, depuis le profil de l'app mobile
 * (`PATCH /api/v1/auth/me/personal-info`) : prénom, nom, date de naissance, pays et région du pays, description
 * (facultatifs). Le pseudonyme a son formulaire, `auth.profile.preferred-name` (décision 2026-11-28-profil-pages) ;
 * envoyé quand même par une ancienne version de l'app, il est ignoré.
 */
class PersonalInfoForm extends Form
{
    /** Date de naissance la plus ancienne acceptée (aussi par le back-office). */
    public const BIRTH_DATE_MIN = '1900-01-01';

    /**
     * La date de naissance, ici comme à l'inscription. Facultative, sauf si un âge
     * minimum est réglé (décision 2026-11-19-age-minimum) : alors obligatoire, et elle
     * doit donner au moins cet âge, rappelé sous le champ.
     */
    public static function birthDateField(): Field
    {
        $minimumAge = Setting::minimumAge();
        $rules = ['after_or_equal:'.self::BIRTH_DATE_MIN, 'before_or_equal:today'];

        if ($minimumAge !== null) {
            $rules[] = new MinimumAge($minimumAge);
        }

        // `required` à faux, la règle devient `nullable`. Le calendrier s'arrête à aujourd'hui,
        // ou à la dernière date qui donne l'âge minimum (décision 2026-11-19-bornes-des-dates).
        return Field::date('birth_date')
            ->label(__('auth::user.birth_date'))
            ->dateRange(self::BIRTH_DATE_MIN, today()->subYears($minimumAge ?? 0)->toDateString())
            ->help($minimumAge === null ? null : __('auth::form.birth_date.help', ['age' => $minimumAge]))
            ->required($minimumAge !== null)
            ->rules($rules);
    }

    public static function name(): string
    {
        return 'auth.profile.personal';
    }

    public function fields(): array
    {
        $user = $this->user instanceof User ? $this->user : null;

        return [
            Field::text('first_name')
                ->label(__('auth::user.first_name'))
                ->default($user?->first_name)
                ->required()
                ->rules(['max:255']),
            Field::text('last_name')
                ->label(__('auth::user.last_name'))
                ->default($user?->last_name)
                ->required()
                ->rules(['max:255']),
            self::birthDateField()->default($user?->birth_date?->format('Y-m-d')),
            // Tous les pays, même inactifs, avec la recherche : le pays du membre ne dépend pas des pays ouverts (décision
            // 2026-11-30-pays-du-compte-tous-les-pays).
            Field::select('country_id')
                ->label(__('auth::user.country'))
                ->options(self::countryOptions())
                ->searchable()
                ->default($user?->country_id === null ? null : (string) $user->country_id),
            // Région : seulement celles du pays choisi (liste dépendante).
            Field::select('region_id')
                // Le nom des régions du pays du compte, sinon du pays courant (décision 2026-11-25-region-label-partout) :
                // l'app ne change pas le libellé quand le pays choisi change.
                // Sans charger la relation du compte : l'enregistrement qui suit la changerait.
                ->label(Country::query()->find($user?->country_id)?->regionLabel() ?? CurrentCountry::get()?->regionLabel() ?? __('auth::user.region'))
                ->dependsOn('country_id')
                ->options(self::regionOptions(allCountries: true))
                ->default($user?->region_id === null ? null : (string) $user->region_id),
            Field::textarea('description')
                ->label(__('auth::user.description'))
                ->default($user?->description),
        ];
    }

    /**
     * Tous les pays, même inactifs, dans la langue de la requête : l'app et le back-office (décision
     * 2026-11-30-pays-du-compte-tous-les-pays).
     *
     * @return array<string, string>
     */
    public static function countryOptions(): array
    {
        return Country::allOptions();
    }

    /**
     * Régions actives des pays actifs (de tous les pays avec `$allCountries`), chacune avec son pays pour parent, par
     * ordre alphabétique : l'ordre du back-office (`position`) ne s'applique pas ici (décision
     * 2026-11-17-regions-alphabetiques-menu-en-code).
     *
     * @return array<string, array{label: string, parent: string}>
     */
    public static function regionOptions(bool $allCountries = false): array
    {
        // Tri selon la langue : « Bâle » avant « Berne ».
        $collator = new Collator(App::getLocale());

        return Region::query()->active()
            ->when(! $allCountries, fn ($query) => $query->whereHas('country', fn ($country) => $country->active()))
            ->get()
            ->sort(fn (Region $a, Region $b): int => (int) $collator->compare((string) $a->name, (string) $b->name))
            ->mapWithKeys(fn (Region $region): array => [
                (string) $region->getKey() => ['label' => (string) $region->name, 'parent' => (string) $region->country_id],
            ])
            ->all();
    }

    public function title(): string
    {
        return __('auth::form.personal.title');
    }

    /**
     * L'app envoie le formulaire à `api.v1.auth.me.personal-info.update`
     * (décision 2026-11-17-formulaires-profil-generiques).
     */
    public function submission(): Submission
    {
        return Submission::toRoute('api.v1.auth.me.personal-info.update', SuccessAction::BACK, __('auth::mobile.profile.saved'));
    }

    public function submitLabel(): string
    {
        return __('auth::form.save');
    }
}
