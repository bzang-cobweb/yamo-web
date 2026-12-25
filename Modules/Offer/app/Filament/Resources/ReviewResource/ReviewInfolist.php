<?php

namespace Modules\Offer\Filament\Resources\ReviewResource;

use Closure;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Modules\Offer\Filament\Resources\BookingResource;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\GuestReview;
use Modules\Offer\Models\OfferReview;

/** Un avis en entier, son séjour, et l'avis de l'autre sur ce séjour ; les mêmes blocs sur la fiche d'une réservation. */
abstract class ReviewInfolist
{
    public static function configure(Schema $schema): Schema
    {
        $own = fn (OfferReview|GuestReview $record): OfferReview|GuestReview => $record;
        $other = fn (OfferReview|GuestReview $record): OfferReview|GuestReview|null => $record->booking?->givenReview(owner: $record instanceof OfferReview);

        return $schema
            ->columns(1)
            ->components([
                Section::make(fn (OfferReview|GuestReview $record): string => self::heading($record instanceof GuestReview))
                    ->columns(2)
                    ->schema([
                        ...self::entries('own', $own),
                        TextEntry::make('own_booking')
                            ->label(__('offer::review.resource.booking'))
                            ->state(fn (OfferReview|GuestReview $record): ?string => $record->booking === null ? null : trim($record->booking->reference.' · '.$record->booking->offerTitle(app()->getLocale()).' · '.$record->booking->period(app()->getLocale()), ' ·'))
                            ->url(fn (OfferReview|GuestReview $record): ?string => $record->booking !== null && Auth::user()?->can('view', $record->booking) ? BookingResource::getUrl('view', ['record' => $record->booking]) : null)
                            ->columnSpanFull(),
                    ]),
                Section::make(__('offer::review.resource.other'))
                    ->columns(2)
                    ->schema(self::entries('other', $other)),
            ]);
    }

    /** Les avis d'un séjour, sur la fiche de sa réservation, chacun avec « Retirer » ou « Remettre ». */
    public static function ofBooking(bool $owner): Section
    {
        $review = fn (Booking $record): OfferReview|GuestReview|null => $record->givenReview($owner);
        $key = $owner ? 'owner' : 'guest';

        return Section::make(self::heading($owner))
            ->key($key.'Review')
            ->columns(2)
            ->visible(fn (Booking $record): bool => $review($record) !== null && (Auth::user()?->can('view', $review($record)) ?? false))
            ->headerActions([
                ReviewActions::remove($review, $key.'RemoveReview'),
                ReviewActions::restore($review, $key.'RestoreReview'),
            ])
            ->schema(self::entries($key, $review));
    }

    private static function heading(bool $owner): string
    {
        return (string) __('offer::review.resource.'.($owner ? 'of_owner' : 'of_guest'));
    }

    /**
     * @param  Closure(mixed): (OfferReview|GuestReview|null)  $review
     * @return list<TextEntry>
     */
    private static function entries(string $key, Closure $review): array
    {
        $removed = fn (mixed $record): bool => $review($record)?->isRemoved() === true;

        return [
            TextEntry::make($key.'_author')
                ->label(__('offer::review.resource.author'))
                ->state(fn (mixed $record): ?string => $review($record)?->user?->display_name)
                ->placeholder(__('offer::review.resource.none')),
            TextEntry::make($key.'_state')
                ->label(__('offer::review.resource.state'))
                ->badge()
                ->state(fn (mixed $record): ?string => $review($record) === null ? null : ReviewTable::state($review($record)))
                ->formatStateUsing(fn (string $state): string => (string) __('offer::review.resource.'.$state))
                ->color(fn (string $state): string => ReviewTable::color($state))
                ->placeholder('—'),
            TextEntry::make($key.'_rating')
                ->label(__('offer::review.resource.rating'))
                ->state(fn (mixed $record): ?string => ReviewTable::rating($review($record)?->rating) ?: null)
                ->placeholder('—'),
            TextEntry::make($key.'_created_at')
                ->label(__('offer::review.resource.created_at'))
                ->state(fn (mixed $record): mixed => $review($record)?->created_at)
                ->dateTime()
                ->placeholder('—'),
            TextEntry::make($key.'_comment')
                ->label(__('offer::review.resource.comment'))
                ->state(fn (mixed $record): ?string => $review($record)?->comment)
                ->placeholder('—')
                ->columnSpanFull(),
            TextEntry::make($key.'_removed_at')
                ->label(__('offer::review.resource.removed_at'))
                ->state(fn (mixed $record): mixed => $review($record)?->removed_at)
                ->dateTime()
                ->visible($removed),
            TextEntry::make($key.'_removed_by')
                ->label(__('offer::review.resource.removed_by'))
                ->state(fn (mixed $record): ?string => $review($record)?->remover?->getFilamentName())
                ->placeholder('—')
                ->visible($removed),
            TextEntry::make($key.'_reason')
                ->label(__('offer::review.resource.reason'))
                ->state(fn (mixed $record): ?string => $review($record)?->removal_reason?->label())
                ->visible($removed),
            TextEntry::make($key.'_note')
                ->label(__('offer::review.resource.note'))
                ->state(fn (mixed $record): ?string => $review($record)?->removal_note)
                ->placeholder('—')
                ->visible($removed),
        ];
    }
}
