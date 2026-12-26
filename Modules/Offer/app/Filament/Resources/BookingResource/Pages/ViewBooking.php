<?php

namespace Modules\Offer\Filament\Resources\BookingResource\Pages;

use App\Filament\Pages\Concerns\HasRecordTitleBreadcrumbs;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Modules\Auth\Models\User;
use Modules\Offer\Enums\NoStayDecisionEnum;
use Modules\Offer\Filament\Resources\BookingResource;
use Modules\Offer\Models\Booking;
use Modules\Offer\Services\BookingService;

class ViewBooking extends ViewRecord
{
    use HasRecordTitleBreadcrumbs;

    protected static string $resource = BookingResource::class;

    /** « Rétablir » et « Confirmer », sur un séjour contesté (contrat 2026-12-25-sejour-qui-n-a-pas-eu-lieu). */
    protected function getHeaderActions(): array
    {
        return [
            $this->decideAction('restore', NoStayDecisionEnum::RESTORED, 'success'),
            $this->decideAction('confirm', NoStayDecisionEnum::CONFIRMED, 'danger'),
        ];
    }

    private function decideAction(string $name, NoStayDecisionEnum $decision, string $color): Action
    {
        return Action::make($name)
            ->label(__('offer::booking.no_stay.admin.'.$name))
            ->color($color)
            ->visible(fn (Booking $record): bool => $record->awaitsNoStayDecision())
            ->authorize(fn (Booking $record): bool => Auth::user()?->can('decideNoStay', $record) ?? false)
            ->modalDescription(fn (Booking $record): string => $record->noStayText('admin.'.$name.'_help'))
            ->modalSubmitActionLabel(__('offer::booking.no_stay.admin.'.$name))
            ->schema([
                Textarea::make('note')
                    ->label(__('offer::booking.no_stay.admin.note'))
                    ->helperText(__('offer::booking.no_stay.admin.note_help'))
                    ->maxLength(Booking::MESSAGE_MAX_LENGTH),
            ])
            ->action(function (Booking $record, array $data) use ($decision): void {
                $by = Auth::user();
                try {
                    app(BookingService::class)->decideNoStay($record, $decision, $by instanceof User ? $by : null, $data['note'] ?? null);
                } catch (ValidationException $refused) {
                    // Des nuits relouées, ou déjà décidée par un collègue : la page relue dit où elle en est.
                    $record->refresh();
                    Notification::make()->danger()->title($refused->getMessage())->send();

                    return;
                }
                Notification::make()->success()->title(__('offer::booking.no_stay.admin.done'))->send();
                // La pastille du menu compte ce qui reste à décider.
                $this->dispatch('refresh-sidebar');
            });
    }
}
