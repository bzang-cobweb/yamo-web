<?php

namespace Modules\Auth\Filament;

use Closure;
use Filament\Forms\Components\Radio;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Component;
use Modules\Auth\Services\MemberMeasureService;

/**
 * Ce que deviennent les réservations d'une annonce que l'équipe désactive, depuis sa fiche ou un signalement (contrat
 * 2026-12-25-reservations-d-une-annonce-desactivee) : les garder, ou annuler celles qui n'ont pas commencé.
 */
final class OfferBookingsChoice
{
    public const FIELD = 'bookings';

    private const KEEP = 'keep';

    private const CANCEL = 'cancel';

    /**
     * Le choix, avec leur nombre ; que des réservations commencées : une phrase, sans choix ; aucune : rien.
     *
     * @param  Closure  $offerId  l'annonce, `null` quand la mesure choisie ne la désactive pas
     * @return list<Component>
     */
    public static function components(Closure $offerId): array
    {
        return [
            Radio::make(self::FIELD)
                ->label(__('auth::measure.admin.bookings'))
                ->options([
                    self::KEEP => __('auth::measure.admin.bookings_keep'),
                    self::CANCEL => __('auth::measure.admin.bookings_cancel'),
                ])
                ->descriptions([self::CANCEL => __('auth::measure.admin.bookings_cancel_help')])
                ->belowLabel(fn (Radio $component): string => MemberMeasureService::offerBookingsText($component->evaluate($offerId)))
                ->default(self::KEEP)
                ->required()
                ->visible(fn (Radio $component): bool => MemberMeasureService::hasCancellableBookings($component->evaluate($offerId))),
            TextEntry::make('bookings_started')
                ->label(__('auth::measure.admin.bookings'))
                ->state(fn (TextEntry $component): string => MemberMeasureService::offerBookingsText($component->evaluate($offerId)))
                ->visible(fn (TextEntry $component): bool => ! MemberMeasureService::hasCancellableBookings($component->evaluate($offerId))
                    && MemberMeasureService::offerBookingsText($component->evaluate($offerId)) !== ''),
        ];
    }

    /** @param  array<string, mixed>  $data */
    public static function cancels(array $data): bool
    {
        return ($data[self::FIELD] ?? null) === self::CANCEL;
    }
}
