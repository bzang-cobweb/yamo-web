<?php

namespace Modules\Auth\Lists;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Listing;
use Bza\Form\Support\ListItem;
use Bza\Form\Support\Submission;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Auth\Forms\UserPhoneForm;
use Modules\Auth\Models\User;
use Modules\Auth\Models\UserPhone;
use Modules\Auth\Support\Masks;
use Modules\Location\Models\Country;

/**
 * « Numéros supplémentaires », ouverte depuis « Informations personnelles », sous « Numéro de téléphone » (décision
 * 2026-11-29-numero-et-numeros-supplementaires) : les numéros de `user_phones` seulement, chacun « Rendre principal »,
 * « Vérifier » s'il ne l'est pas, et « Supprimer ». Le numéro principal (`users.phone`) a son propre formulaire. Les
 * numéros sont masqués (décision 2026-11-27-email-telephone-masques).
 */
class UserPhoneListing extends Listing
{
    public static function name(): string
    {
        return 'auth.phones';
    }

    public function title(): string
    {
        return __('auth::phones.title');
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
     * « Ajouter un numéro », dans la barre du bas : le seul moyen d'ajouter (décision 2026-11-29-bouton-numero-principal).
     *
     * @return array{label: string, form: string|null, link: string|null}
     */
    public function footer(): array
    {
        return ['label' => __('auth::phones.list.create'), 'form' => UserPhoneForm::name(), 'link' => null];
    }

    public function item(Model $record): ListItem
    {
        /** @var UserPhone $record */
        return $this->extra($record);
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
