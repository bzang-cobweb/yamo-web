<?php

namespace Modules\Subscription\Filament;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Models\UserSubscription;
use Modules\Subscription\Services\PackReminderService;

/**
 * « Rappeler » (contrat 2026-12-22-rappels-de-fin-de-pack) : l'équipe envoie elle-même le rappel d'un pack, depuis sa fiche
 * ou celle d'un abonnement en attente. Avant d'envoyer, à qui, le texte exact et la date du dernier rappel.
 */
final class RemindPackAction
{
    public static function make(): Action
    {
        return Action::make('remind')
            ->label(fn (Model $record): string => (string) __('subscription::subscription.reminder.'.(self::remindedToday($record) ? 'action_today' : 'action')))
            // Un par jour et par pack, celui du matin compris : grisé jusqu'au lendemain.
            ->disabled(fn (Model $record): bool => self::remindedToday($record))
            ->icon('heroicon-o-bell-alert')
            ->color('gray')
            ->visible(function (Model $record): bool {
                $pack = self::packOf($record);

                return $pack !== null && (bool) Auth::user()?->can('reply', $pack) && app(PackReminderService::class)->manualEvent($pack) !== null;
            })
            ->requiresConfirmation()
            ->modalHeading(__('subscription::subscription.reminder.action_heading'))
            ->modalDescription(fn (Model $record): HtmlString => self::description(self::packOf($record)))
            ->modalSubmitActionLabel(__('subscription::subscription.reminder.action_send'))
            ->action(function (Model $record): void {
                $pack = self::packOf($record);
                $sent = $pack !== null && app(PackReminderService::class)->remind($pack);
                $notice = Notification::make()->title(__('subscription::subscription.reminder.'.($sent ? 'action_sent' : 'action_nothing')));
                ($sent ? $notice->success() : $notice->warning())->send();
            });
    }

    private static function remindedToday(Model $record): bool
    {
        $pack = self::packOf($record);

        return $pack !== null && app(PackReminderService::class)->remindedToday($pack);
    }

    /** Un abonnement déjà traité n'a rien à rappeler : seulement en attente de paiement. */
    private static function packOf(Model $record): ?SubscriptionPack
    {
        return match (true) {
            $record instanceof SubscriptionPack => $record,
            $record instanceof UserSubscription && $record->isPending() => $record->pack,
            default => null,
        };
    }

    private static function description(?SubscriptionPack $pack): HtmlString
    {
        if ($pack === null) {
            return new HtmlString('');
        }
        $reminders = app(PackReminderService::class);
        $names = $reminders->recipientNames($pack);
        $last = $reminders->lastSentAt($pack)?->copy()->locale(app()->getLocale())->isoFormat('lll');

        return new HtmlString(implode('<br><br>', array_map(e(...), [
            trans_choice('subscription::subscription.reminder.action_to', count($names), ['name' => implode(', ', $names)]),
            $reminders->preview($pack),
            $last === null
                ? (string) __('subscription::subscription.reminder.action_never')
                : (string) __('subscription::subscription.reminder.action_last', ['date' => $last]),
        ])));
    }
}
