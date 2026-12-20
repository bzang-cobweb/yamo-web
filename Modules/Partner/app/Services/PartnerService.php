<?php

namespace Modules\Partner\Services;

use App\Models\Setting;
use Bza\Form\Support\ContainsSearch;
use Bza\Form\Support\Locales;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Auth\Models\User;
use Modules\Auth\Support\PhoneNumbers;
use Modules\Location\Support\CurrentCountry;
use Modules\Partner\Enums\PartnerStatusEnum;
use Modules\Partner\Events\PartnerSubmitted;
use Modules\Partner\Models\Partner;

/**
 * Les partenaires de l'accueil (décision 2026-11-23-module-partenaires) : ceux qui sont visibles, tirés au
 * hasard, et leurs compteurs de vues et de clics.
 */
class PartnerService
{
    /** Les textes d'un partenaire, saisis par langue. */
    private const TEXT_FIELDS = ['name', 'slogan', 'description', 'website', 'cta_label'];

    /**
     * Des partenaires visibles tirés au hasard, autant que réglé dans « Application » (décision
     * 2026-11-23-accueil-nombres-reglables), puis rangés dans l'ordre du back-office (décision
     * 2026-11-23-partenaires-triables), les vedettes d'abord (décision 2026-11-25-vedettes-d-abord). Leurs vues se comptent quand l'app les voit (décision 2026-12-20-vues-reelles).
     *
     * @return Collection<int, Partner>
     */
    public function shown(?Authenticatable $viewer = null): Collection
    {
        // Les vedettes d'abord, tirées au hasard, puis les autres (décision 2026-11-25-vedettes-d-abord).
        $count = Setting::homePartners();
        // En vedette : son abonnement « En vedette » court (contrat 2026-12-20-partenaire-en-vedette).
        $featured = Partner::query()->visible()->featured()->with(['media', 'featuredPack'])->inRandomOrder()->limit($count)->get();
        $others = $featured->count() >= $count ? collect() : Partner::query()->visible()->whereKeyNot($featured->modelKeys())->with('media')->inRandomOrder()->limit($count - $featured->count())->get();
        // Rangés : les vedettes, la fin de leur abonnement « En vedette » la plus lointaine d'abord, puis l'ordre du back-office.
        $partners = $featured->sortBy(fn (Partner $partner): array => [-(int) $partner->featuredPack?->expires_at?->getTimestamp(), (int) $partner->position, (int) $partner->getKey()])
            ->concat($others->sortBy([['position', 'asc'], ['id', 'asc']]))
            ->values();
        // Tirés : une apparition chacun, sauf pour ses propres comptes (décision 2026-12-20-apparitions-et-vues) ; leurs
        // vues se comptent quand l'app voit leur logo (décision 2026-12-20-vues-reelles).
        PartnerStatistics::record(array_values(array_diff(array_map(fn (Partner $partner): int => (int) $partner->getKey(), $partners->all()), $this->attachedTo($viewer))), 'home_appearances');

        return $partners;
    }

    /** Le carrousel de l'accueil et la page « Partenaires », où l'app signale les partenaires vus. */
    public const SEEN_HOME = 'home';

    public const SEEN_LIST = 'list';

    /** Au plus ce nombre de partenaires par signalement. */
    public const SEEN_MAX = 50;

    /** L'adresse servie avec le carrousel ou la page, où l'app signale les partenaires vus. */
    public static function seenTarget(string $zone): array
    {
        return ['endpoint' => '/v1/partners/views', 'zone' => $zone];
    }

    /**
     * Des partenaires apparus à l'écran (décision 2026-12-20-vues-reelles) : une vue chacun, parmi les partenaires
     * visibles ; dans le carrousel de l'accueil, aussi là (décision 2026-12-20-statistiques-carrousel-partenaires).
     *
     * @param  list<int>  $ids
     */
    public function seen(array $ids, ?Authenticatable $viewer, bool $home): void
    {
        $ids = array_slice(array_values(array_unique(array_map('intval', $ids))), 0, self::SEEN_MAX);
        if ($ids === []) {
            return;
        }

        $this->countViews(Partner::query()->visible()->whereKey($ids)->get(['id']), $viewer, $home);
    }

    /**
     * Une vue de plus pour chaque partenaire affiché : dans le carrousel de l'accueil, dans la page « Partenaires »
     * (décision 2026-11-25-compteurs-partenaires). Pas pour ceux auxquels `$viewer` est rattaché (`partner_users`).
     *
     * @param  iterable<Model>  $partners
     */
    public function countViews(iterable $partners, ?Authenticatable $viewer, bool $home = false): void
    {
        $ids = [];
        foreach ($partners as $partner) {
            $ids[] = (int) $partner->getKey();
        }
        $ids = array_values(array_diff($ids, $this->attachedTo($viewer)));
        if ($ids === []) {
            return;
        }

        Partner::query()->whereKey($ids)->increment('views_count');
        // Et jour par jour, pour les 30 derniers jours (décision 2026-12-20-statistiques-partenaires-par-jour).
        PartnerStatistics::record($ids, 'views');
        if ($home) {
            PartnerStatistics::record($ids, 'home_views');
        }
    }

    /**
     * Les partenaires auxquels le compte est rattaché, qui ne comptent ni ses vues ni ses clics.
     *
     * @return list<int>
     */
    private function attachedTo(?Authenticatable $viewer): array
    {
        if ($viewer === null) {
            return [];
        }

        return DB::table(Partner::MEMBERS_TABLE)->where('user_id', $viewer->getAuthIdentifier())->pluck('partner_id')->map(fn (mixed $id): int => (int) $id)->all();
    }

    /**
     * Le nom ou la description, dans une de leurs langues, contient `$term` (la règle commune `ContainsSearch`) :
     * la recherche de la page « Partenaires » et du back-office (décision 2026-11-23-partenaires-recherche).
     *
     * @param  Builder<Partner>  $query
     */
    public static function search(Builder $query, string $term): void
    {
        ContainsSearch::orWhere($query, array_merge(...array_map(fn (string $locale): array => ["name->{$locale}", "description->{$locale}"], Locales::values())), $term);
    }

    /**
     * La page d'un partenaire visible ouverte, par n'importe quel lien : un clic de plus, sauf pour ses propres comptes
     * (décisions 2026-11-25-compteurs-partenaires et 2026-11-25-clic-a-l-ouverture). Faux s'il n'est pas visible.
     */
    public function click(Partner $partner, ?Authenticatable $viewer = null, bool $fromHome = false): bool
    {
        if (! Partner::query()->visible()->whereKey($partner->getKey())->exists()) {
            return false;
        }
        if (in_array((int) $partner->getKey(), $this->attachedTo($viewer), true)) {
            return true;
        }

        $partner->increment('clicks_count');
        PartnerStatistics::record([(int) $partner->getKey()], 'clicks');
        // Ouvert depuis le carrousel de l'accueil : une ouverture de plus là (décision
        // 2026-12-20-statistiques-carrousel-partenaires).
        if ($fromHome) {
            PartnerStatistics::record([(int) $partner->getKey()], 'home_clicks');
        }

        return true;
    }

    /**
     * Un partenaire proposé par un membre (décision 2026-11-24-partenaires-par-les-membres) : dans le pays courant,
     * ses textes dans la langue `$locale`, en validation ; le membre y est rattaché en administrateur (`is_admin`).
     *
     * @param  array{name: string, slogan?: string|null, description?: string|null, website?: string|null, cta_label?: string|null, contact_email?: string|null, contact_phone?: string|null}  $data
     */
    public function propose(User $user, array $data, string $locale): Partner
    {
        $partner = new Partner(['country_id' => CurrentCountry::require()->getKey(), 'status' => PartnerStatusEnum::PENDING]);
        $this->fill($partner, $data, $locale);
        $partner->save();
        $partner->users()->attach($user->getKey(), ['is_admin' => true]);
        // L'auteur est prévenu qu'il est en validation (décision 2026-11-24-partenaires-validation-notifications).
        PartnerSubmitted::dispatch($partner, $user->getKey(), true);

        return $partner;
    }

    /**
     * Un partenaire modifié par un de ses administrateurs : seuls les textes de `$locale` changent ; il repasse en
     * validation (décision 2026-11-24-partenaires-par-les-membres) ; ses comptes, l'auteur `$actor` compris, sont
     * prévenus (décision 2026-11-24-partenaires-validation-notifications).
     *
     * @param  array{name: string, slogan?: string|null, description?: string|null, website?: string|null, cta_label?: string|null, contact_email?: string|null, contact_phone?: string|null}  $data
     * @param  list<string>|null  $fields  les champs modifiés (une seule étape) ; `null` : tous
     */
    public function change(Partner $partner, array $data, string $locale, User $actor, ?array $fields = null): void
    {
        // Le statut ne change pas : affiché, il reste en ligne avec ses nouvelles données (décision
        // 2026-11-24-partenaire-modification-sans-validation).
        $before = $this->values($partner, $locale);
        $this->fill($partner, $data, $locale, $fields);

        // Seulement ce qui a changé, avant et après, gardé sur le partenaire (décisions 2026-11-26-partenaire-modifications
        // et 2026-11-26-partenaire-dernieres-modifications) ; rien de changé : personne n'est prévenu.
        $changes = [];
        foreach ($this->values($partner, $locale) as $field => $value) {
            if ($value !== $before[$field]) {
                $changes[] = ['field' => $field, 'old' => $before[$field], 'new' => $value];
            }
        }
        if ($changes !== []) {
            $partner->last_changes = ['changes' => $changes, 'by' => $actor->getKey(), 'at' => now()->toIso8601String()];
        }
        $partner->save();

        if ($changes !== []) {
            PartnerSubmitted::dispatch($partner, $actor->getKey(), false, $changes);
        }
    }

    /**
     * Les champs qu'un membre modifie, dans la langue `$locale` pour les textes, la description en dernier ; `''` pour un
     * champ vide.
     *
     * @return array<string, string>
     */
    private function values(Partner $partner, string $locale): array
    {
        $values = [];
        foreach (self::TEXT_FIELDS as $key) {
            $values[$key] = (string) $partner->getTranslation($key, $locale, false);
        }
        $values = [...$values, 'contact_email' => (string) $partner->contact_email, 'contact_phone' => (string) $partner->contact_phone];

        // La description, le texte le plus long, toujours en dernier (décision 2026-11-26-description-en-dernier) : ses
        // changements suivent ceux des autres champs, sur la page comme dans l'e-mail.
        $description = $values['description'];
        unset($values['description']);

        return [...$values, 'description' => $description];
    }

    /**
     * Fait ou défait un administrateur du partenaire (décision 2026-11-27-membre-administrateur), par un autre
     * administrateur : le compte doit lui être rattaché (404 sinon) et ne pas être celui qui agit (erreur de validation sur
     * `is_admin`). Le partenaire garde ainsi toujours un administrateur : en défaire un demande d'en être un autre.
     */
    public function setAdmin(Partner $partner, User $member, bool $admin, User $actor): void
    {
        abort_unless($partner->isAdministeredBy($member->getKey()), 404);

        if ($member->is($actor)) {
            throw ValidationException::withMessages(['is_admin' => __('partner::partner.member.own_admin')]);
        }

        $partner->users()->updateExistingPivot($member->getKey(), ['is_admin' => $admin]);
    }

    /**
     * Retire un compte du partenaire (décision 2026-11-27-membre-retirer), par un administrateur : le compte doit lui être
     * rattaché (404 sinon) et ne pas être celui qui agit (erreur de validation). Il ne lit plus son fil ni ne le modifie.
     */
    public function removeMember(Partner $partner, User $member, User $actor): void
    {
        abort_unless($partner->isAdministeredBy($member->getKey()), 404);

        if ($member->is($actor)) {
            throw ValidationException::withMessages(['member' => __('partner::partner.member.own_remove')]);
        }

        $partner->users()->detach($member->getKey());
    }

    /**
     * `$member` quitte le partenaire (décision 2026-12-17-quitter-le-partenaire) : il doit lui être rattaché (404 sinon) ; le
     * dernier administrateur ne part pas (erreur de validation sur `member`) : il en nomme un autre d'abord, ou supprime le
     * partenaire. S'il détenait son pack, un autre administrateur le reprend. Il ne lit plus son fil ni ne le modifie.
     */
    public function leave(Partner $partner, User $member): void
    {
        abort_unless($partner->isAdministeredBy($member->getKey()), 404);

        DB::transaction(function () use ($partner, $member): void {
            $others = $partner->users()->wherePivot('is_admin', true)->whereKeyNot($member->getKey())->lockForUpdate()->pluck('users.id');
            if ($partner->hasAdmin($member->getKey()) && $others->isEmpty()) {
                throw ValidationException::withMessages(['member' => __('partner::partner.member.leave_last_admin')]);
            }
            $pack = $partner->subscriptionPack;
            if ($pack !== null && (int) $pack->user_id === (int) $member->getKey()) {
                $pack->forceFill(['user_id' => $others->first()])->save();
            }
            $partner->users()->detach($member->getKey());
        });
    }

    /**
     * Validé au back-office : il passe en « Publié » ; le changement de statut prévient ses comptes (« Partenaire
     * accepté », décision 2026-11-24-partenaires-validation-back-office).
     */
    public function accept(Partner $partner): void
    {
        $partner->status = PartnerStatusEnum::PUBLISHED;
        $partner->save();
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<string>|null  $fields
     */
    private function fill(Partner $partner, array $data, string $locale, ?array $fields = null): void
    {
        // Une seule étape (décision 2026-12-05-page-partenaire) : les autres champs restent tels quels.
        $edits = fn (string $key): bool => $fields === null || in_array($key, $fields, true);
        foreach (self::TEXT_FIELDS as $key) {
            if (! $edits($key)) {
                continue;
            }
            $value = trim((string) ($data[$key] ?? ''));
            if ($value === '') {
                $partner->forgetTranslation($key, $locale);

                continue;
            }
            $partner->setTranslation($key, $locale, $value);
        }
        if ($edits('contact_email')) {
            $partner->contact_email = filled($data['contact_email'] ?? null) ? trim((string) $data['contact_email']) : null;
        }
        if (! $edits('contact_phone')) {
            return;
        }
        // Au format international, avec l'indicatif du pays du partenaire (décision 2026-11-24-partenaire-telephone-pays).
        $partner->contact_phone = null;
        if (filled($data['contact_phone'] ?? null)) {
            $partner->contact_phone = PhoneNumbers::toE164((string) $data['contact_phone'], (string) ($data['contact_phone_country'] ?? ''));
        }
    }
}
