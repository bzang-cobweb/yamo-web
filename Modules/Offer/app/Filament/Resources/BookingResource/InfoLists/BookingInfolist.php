<?php

namespace Modules\Offer\Filament\Resources\BookingResource\InfoLists;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Enums\BookingTypeEnum;
use Modules\Offer\Filament\Resources\ReviewResource\ReviewInfolist;
use Modules\Offer\Models\Booking;

/**
 * Une demande : qui, quoi, quand, le message, puis la réponse.
 */
abstract class BookingInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('offer::booking.resource.singular'))
                    ->columns(2)
                    ->schema([
                        TextEntry::make('offer')
                            ->label(__('offer::booking.resource.offer'))
                            ->state(fn (Booking $record): string => $record->offerTitle(app()->getLocale())),
                        TextEntry::make('user')
                            ->label(__('offer::booking.resource.guest'))
                            ->state(fn (Booking $record): string => $record->user->getFilamentName()),
                        TextEntry::make('type')
                            ->label(__('offer::booking.resource.type'))
                            ->formatStateUsing(fn (BookingTypeEnum $state): string => $state->label()),
                        TextEntry::make('status')
                            ->label(__('offer::booking.resource.status'))
                            ->badge()
                            ->formatStateUsing(fn (BookingStatusEnum $state): string => $state->label())
                            ->color(fn (BookingStatusEnum $state): string => $state->color()),
                        TextEntry::make('check_in')->label(__('offer::booking.resource.check_in'))->date(),
                        TextEntry::make('check_out')->label(__('offer::booking.resource.check_out'))->date()->placeholder('—'),
                        TextEntry::make('guests')->label(__('offer::booking.resource.guests'))->placeholder('—'),
                        TextEntry::make('total')
                            ->label(__('offer::booking.resource.total'))
                            ->state(fn (Booking $record): ?string => $record->formattedTotal(app()->getLocale()))
                            ->placeholder('—'),
                        // L'adresse visible du demandeur, choisie par le propriétaire dans l'app (décision 2026-11-21-afficher-adresse).
                        IconEntry::make('show_address')->label(__('offer::booking.resource.show_address'))->boolean(),
                        TextEntry::make('message')->label(__('offer::booking.resource.message'))->placeholder('—')->columnSpanFull(),
                        TextEntry::make('created_at')->label(__('offer::booking.resource.created_at'))->dateTime(),
                        TextEntry::make('answered_at')->label(__('offer::booking.resource.answered_at'))->dateTime()->placeholder('—'),
                        TextEntry::make('acceptance_message')->label(__('offer::booking.resource.acceptance_message'))->placeholder('—'),
                        TextEntry::make('refusal_message')->label(__('offer::booking.resource.refusal_message'))->placeholder('—'),
                        TextEntry::make('cancelled_at')->label(__('offer::booking.resource.cancelled_at'))->dateTime()->placeholder('—'),
                        // Qui a annulé, et si c'était tardif (contrat 2026-12-25-annulation-tardive) ; inconnu avant.
                        TextEntry::make('cancellation_reason')
                            ->label(__('offer::booking.resource.cancellation'))
                            ->state(fn (Booking $record): ?string => $record->cancellation_reason === null ? null : implode(' · ', array_filter([
                                $record->cancellation_reason->label($record->type),
                                $record->cancelled_late ? (string) __('offer::booking.cancellation.late') : null,
                            ])))
                            ->placeholder('—'),
                        TextEntry::make('cancel_message')->label(__('offer::booking.resource.cancel_message'))->placeholder('—'),
                    ]),
                // Contesté par l'autre membre (contrat 2026-12-25-sejour-qui-n-a-pas-eu-lieu).
                Section::make(fn (Booking $record): string => $record->noStayText('admin.section'))
                    ->columns(2)
                    ->visible(fn (Booking $record): bool => $record->contested_at !== null)
                    ->schema([
                        TextEntry::make('contested_at')->label(__('offer::booking.no_stay.admin.contested_at'))->dateTime(),
                        TextEntry::make('contested_by')
                            ->label(__('offer::booking.no_stay.admin.contested_by'))
                            ->state(fn (Booking $record): string => (string) ($record->cancellation_reason?->byHost() ? $record->user : $record->host)?->getFilamentName()),
                        TextEntry::make('contest_message')->label(__('offer::booking.no_stay.admin.message'))->columnSpanFull(),
                        TextEntry::make('no_stay_decision')
                            ->label(__('offer::booking.no_stay.admin.decision'))
                            ->badge()
                            ->state(fn (Booking $record): string => $record->noStayText($record->no_stay_decision === null ? 'admin.pending' : 'decisions.'.$record->no_stay_decision->value))
                            ->color(fn (Booking $record): string => $record->no_stay_decision === null ? 'warning' : 'gray'),
                        TextEntry::make('no_stay_decided_at')->label(__('offer::booking.no_stay.admin.decided_at'))->dateTime()->placeholder('—'),
                        TextEntry::make('no_stay_decided_by')
                            ->label(__('offer::booking.no_stay.admin.decided_by'))
                            ->state(fn (Booking $record): ?string => $record->noStayDecider?->getFilamentName())
                            ->placeholder('—'),
                        TextEntry::make('no_stay_note')->label(__('offer::booking.no_stay.admin.note'))->placeholder('—'),
                    ]),
                // Ses deux avis (contrat 2026-12-25-moderation-et-delai-des-avis).
                ReviewInfolist::ofBooking(owner: false),
                ReviewInfolist::ofBooking(owner: true),
            ]);
    }
}
