<?php

namespace Modules\Offer\Filament\Resources;

use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Modules\Offer\Filament\Resources\BookingResource\InfoLists\BookingInfolist;
use Modules\Offer\Filament\Resources\BookingResource\Pages\ListBookings;
use Modules\Offer\Filament\Resources\BookingResource\Pages\ViewBooking;
use Modules\Offer\Filament\Resources\BookingResource\Tables\BookingTable;
use Modules\Offer\Models\Booking;

/**
 * Les demandes de réservation et de visite, en lecture seule (décision
 * 2026-11-19-contrat-reservations) : la décision reste au propriétaire, dans l'app. L'équipe ne décide que des séjours contestés.
 */
class BookingResource extends AbstractOfferResource
{
    protected static ?string $model = Booking::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 20;

    public static function infolist(Schema $schema): Schema
    {
        return BookingInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BookingTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBookings::route('/'),
            'view' => ViewBooking::route('/{record}'),
        ];
    }

    /** Les contestations à traiter, dans le menu (contrat 2026-12-25-sejour-qui-n-a-pas-eu-lieu). */
    public static function getNavigationBadge(): ?string
    {
        $pending = Booking::query()->awaitingNoStayDecision()->count();

        return $pending === 0 ? null : (string) $pending;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): string
    {
        return (string) __('offer::booking.no_stay.admin.badge');
    }

    public static function getModelLabel(): string
    {
        return __('offer::booking.resource.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('offer::booking.resource.plural');
    }
}
