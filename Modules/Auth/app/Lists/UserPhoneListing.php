<?php

namespace Modules\Auth\Lists;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Listing;
use Bza\Form\Support\ListItem;
use Bza\Form\Support\Submission;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Auth\Forms\PhoneChangeForm;
use Modules\Auth\Forms\UserPhoneForm;
use Modules\Auth\Models\User;
use Modules\Auth\Models\UserPhone;
use Modules\Auth\Support\Masks;
use Modules\Location\Models\Country;

/**
 * « Mes numéros », ouverte depuis « Informations personnelles » (décision 2026-11-27-plusieurs-numeros) : d'abord le
 * numéro principal (`users.phone`, épinglé en tête : « Principal », « Changer » ; sans numéro principal, pas de carte
 * mais le bouton « Ajouter un numéro principal » en bas, décision 2026-11-29-bouton-numero-principal), puis les numéros supplémentaires
 * (`user_phones`), chacun « Rendre principal », « Vérifier » s'il ne l'est pas, et « Supprimer ». Les numéros sont masqués (décision
 * 2026-11-27-email-telephone-masques).
 */
class UserPhoneListing extends Listing
{
    /** L'identifiant de la carte du numéro principal, qui n'est pas une ligne de `user_phones`. */
    public const PRIMARY = 'primary';

    public static function name(): string
    {
        return 'auth.phones';
    }

    public function title(): string
    {
        return __('auth::phones.list.title');
    }

    /**
     * Les numéros supplémentaires du compte, dans l'ordre d'ajout ; aucun sans compte.
     *
     * @return HasMany<UserPhone, User>|Builder<UserPhone>
     */
    public function query(): HasMany|Builder
    {
        if (! $this->user instanceof User) {
            return UserPhone::query()->whereRaw('1 = 0')->orderBy('id');
        }

        return $this->user->phones()->with('phoneCountry');
    }

    /**
     * Le bouton de la barre du bas, seul moyen d'ajouter (plus de menu « ⋮ », décision
     * 2026-11-29-bouton-numero-principal) : sans numéro principal, « Ajouter un numéro principal » (le formulaire du
     * changement de numéro, code au nouveau numéro) ; sinon « Ajouter un numéro » (un numéro supplémentaire).
     *
     * @return array{label: string, form: string|null, link: string|null}
     */
    public function footer(): array
    {
        if ($this->hasNoPrimary()) {
            return ['label' => __('auth::phones.list.add_primary'), 'form' => PhoneChangeForm::name(), 'link' => null];
        }

        return ['label' => __('auth::phones.list.create'), 'form' => UserPhoneForm::name(), 'link' => null];
    }

    /**
     * Le compte lui-même, en tête : sa carte est celle du numéro principal ; sans numéro principal, aucune carte.
     *
     * @return Builder<User>|null
     */
    protected function pinned(): ?Builder
    {
        if (! $this->user instanceof User) {
            return null;
        }

        if ($this->hasNoPrimary()) {
            return null;
        }

        return User::query()->whereKey($this->user->getKey())->with('phoneCountry');
    }

    /**
     * Un compte sans numéro principal (`users.phone` vide).
     */
    private function hasNoPrimary(): bool
    {
        return $this->user instanceof User && blank($this->user->phone);
    }

    public function item(Model $record): ListItem
    {
        return $record instanceof User ? $this->primary($record) : $this->extra($record);
    }

    /**
     * Le numéro principal : « Changer » ouvre le formulaire existant (code au nouveau numéro) ; non vérifié,
     * « Vérifier » envoie tout de suite un code au numéro (réponse défi : l'app ouvre l'étape du code, décision
     * 2026-11-28-numeros-depuis-les-cartes).
     */
    private function primary(User $user): ListItem
    {
        $item = ListItem::make(self::PRIMARY, Masks::phone($user->phone), $this->subtitle($user->phoneCountry, $user->phone_verified_at !== null))
            ->tag(__('auth::phones.list.primary'), 'success')
            ->action(__('auth::phones.list.change'), form: PhoneChangeForm::name());

        if ($user->phone_verified_at !== null) {
            return $item;
        }

        return $item->action(__('auth::phones.list.verify'), submission: Submission::toRoute(
            'api.v1.auth.me.phone.verify',
            SuccessAction::BACK,
            __('auth::phones.list.verified'),
        ));
    }

    /**
     * Un numéro supplémentaire : « Rendre principal » (après confirmation) ; non vérifié, « Vérifier » ; « Supprimer ».
     * Vérifier et supprimer envoient tout de suite un code au numéro (réponse défi : l'app ouvre l'étape du code) ; le
     * code validé achève l'opération (décision 2026-11-28-numeros-depuis-les-cartes).
     */
    private function extra(Model $record): ListItem
    {
        /** @var UserPhone $record */
        $item = ListItem::make($record->getKey(), Masks::phone($record->phone), $this->subtitle($record->phoneCountry, $record->verified_at !== null))
            ->action(
                __('auth::phones.list.make_primary'),
                confirm: __('auth::phones.list.make_primary_confirm'),
                submission: Submission::toRoute(
                    'api.v1.auth.me.phones.primary',
                    SuccessAction::BACK,
                    __('auth::phones.list.made_primary'),
                    parameters: ['userPhone' => $record->getKey()],
                ),
            );

        if ($record->verified_at === null) {
            $item->action(__('auth::phones.list.verify'), submission: Submission::toRoute(
                'api.v1.auth.me.phones.verify',
                SuccessAction::BACK,
                __('auth::phones.list.verified'),
                parameters: ['userPhone' => $record->getKey()],
            ));
        }

        return $item->action(__('auth::phones.list.delete'), 'destructive', submission: Submission::toRoute(
            'api.v1.auth.me.phones.deletion',
            SuccessAction::BACK,
            __('auth::phones.list.removed'),
            destructive: true,
            parameters: ['userPhone' => $record->getKey()],
        ));
    }

    /**
     * Le pays de l'indicatif, puis « non vérifié » s'il y a lieu.
     */
    private function subtitle(?Country $country, bool $verified): ?string
    {
        $parts = array_filter([$country?->label(), $verified ? null : __('auth::phones.list.not_verified')]);

        return $parts === [] ? null : implode(' · ', $parts);
    }
}
