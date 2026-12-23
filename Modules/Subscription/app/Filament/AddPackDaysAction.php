<?php

namespace Modules\Subscription\Filament;

use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Modules\Auth\Models\User;
use Modules\Subscription\Filament\Resources\SubscriptionPackResource;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Services\PackDaysService;

/**
 * « Ajouter des jours », sur la fiche d'un pack (contrat 2026-12-23-ajouter-des-jours-a-un-pack). Avant de confirmer : la fin
 * actuelle, la nouvelle et qui sera prévenu.
 */
final class AddPackDaysAction
{
    private const KEY = 'subscription::subscription.days.';

    public static function make(): Action
    {
        return Action::make('add_days')
            ->label(__(self::KEY.'action'))
            ->icon('heroicon-o-calendar-days')
            ->color('gray')
            ->visible(fn (SubscriptionPack $record): bool => (bool) Auth::user()?->can('addDays', $record) && app(PackDaysService::class)->accepts($record))
            ->modalHeading(__(self::KEY.'action'))
            ->modalDescription(fn (SubscriptionPack $record): string => self::whoIsTold($record))
            ->modalSubmitActionLabel(__(self::KEY.'submit'))
            ->fillForm(fn (SubscriptionPack $record): array => ['shown_end' => $record->expires_at?->toDateString()])
            ->schema([
                Hidden::make('shown_end'),
                TextInput::make('days')
                    ->label(__(self::KEY.'field'))
                    ->integer()
                    ->minValue(1)
                    ->maxValue(PackDaysService::MAX)
                    ->required()
                    ->live(debounce: 400),
                TextEntry::make('ends')
                    ->label(__(self::KEY.'ends'))
                    ->state(fn (Get $get, SubscriptionPack $record): string => self::ends($record, $get('days'))),
                Textarea::make('reason')
                    ->label(__(self::KEY.'reason'))
                    ->helperText(__(self::KEY.'reason_help'))
                    ->maxLength(1000)
                    ->required(),
            ])
            ->action(function (SubscriptionPack $record, array $data, Component $livewire): void {
                $by = Auth::user();
                $added = app(PackDaysService::class)->add($record, (int) $data['days'], (string) $data['reason'], $by instanceof User ? $by : null, Carbon::parse($data['shown_end']));
                $notice = Notification::make()->title(__(self::KEY.($added ? 'done' : 'changed')));
                ($added ? $notice->success() : $notice->warning())->send();
                // La fiche relue en entier : ses dates, et l'onglet « Jours ajoutés ».
                $livewire->redirect(SubscriptionPackResource::getUrl('view', ['record' => $record]));
            });
    }

    /** « 25 déc. 2026 → 4 janv. 2027 » ; sans nombre valable, la fin actuelle. En pause, dit que le reste suivra. */
    private static function ends(SubscriptionPack $pack, mixed $days): string
    {
        $date = fn (Carbon $end): string => $end->copy()->locale(app()->getLocale())->isoFormat('ll');
        $days = filter_var($days, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => PackDaysService::MAX]]);
        $line = $date($pack->expires_at).($days === false ? '' : ' → '.$date($pack->endAfterDays($days)));

        return $pack->isPaused() ? $line.' · '.__(self::KEY.'paused') : $line;
    }

    private static function whoIsTold(SubscriptionPack $pack): string
    {
        $readers = $pack->threadReaders();
        $reachable = $pack->reachableReaders();
        if ($readers->isEmpty()) {
            return (string) __(self::KEY.'to_nobody');
        }
        $names = fn (Collection $users): string => $users->map(fn (User $user): string => $user->getFilamentName())->implode(', ');

        return $reachable->isEmpty()
            ? trans_choice(self::KEY.'to_suspended', $readers->count(), ['name' => $names($readers)])
            : trans_choice(self::KEY.'to', $reachable->count(), ['name' => $names($reachable)]);
    }
}
