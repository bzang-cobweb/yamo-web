<?php

namespace Modules\Offer\Filament\Resources\ReviewResource;

use Closure;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Modules\Auth\Filament\Resources\MemberReportResource;
use Modules\Offer\Filament\Resources\BookingResource;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\GuestReview;
use Modules\Offer\Models\OfferReview;
use Modules\Offer\Models\OfferReviewReply;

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
                        ...self::replyEntries('own', $own),
                        TextEntry::make('own_booking')
                            ->label(__('offer::review.resource.booking'))
                            ->state(fn (OfferReview|GuestReview $record): ?string => $record->booking === null ? null : trim($record->booking->reference.' · '.$record->booking->offerTitle(app()->getLocale()).' · '.$record->booking->period(app()->getLocale()), ' ·'))
                            ->url(fn (OfferReview|GuestReview $record): ?string => $record->booking !== null && Auth::user()?->can('view', $record->booking) ? BookingResource::getUrl('view', ['record' => $record->booking]) : null)
                            ->columnSpanFull(),
                    ]),
                Section::make(__('offer::review.resource.other'))
                    ->columns(2)
                    ->schema([...self::entries('other', $other), ...self::replyEntries('other', $other)]),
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
                ...($owner ? [] : ReviewActions::ofReply(fn (Booking $record): ?OfferReviewReply => $review($record) === null ? null : ReviewTable::reply($review($record)))),
            ])
            ->schema([
                ...self::entries($key, $review),
                ...($owner ? [] : self::replyEntries($key, $review)),
            ]);
    }

    /**
     * La réponse de l'annonceur à l'avis d'un client, s'il y en a une ; retirée : quand, par qui, pourquoi.
     *
     * @param  Closure(mixed): (OfferReview|GuestReview|null)  $review
     * @return list<TextEntry>
     */
    private static function replyEntries(string $key, Closure $review): array
    {
        $reply = function (mixed $record) use ($review): ?OfferReviewReply {
            $of = $review($record);

            return $of === null ? null : ReviewTable::reply($of);
        };
        $removed = fn (mixed $record): bool => $reply($record)?->isRemoved() === true;

        return [
            TextEntry::make($key.'_reply')
                ->label(__('offer::review.resource.reply'))
                ->state(fn (mixed $record): ?string => $reply($record)?->comment)
                ->helperText(fn (mixed $record): ?string => $reply($record)?->created_at?->copy()->locale(app()->getLocale())->isoFormat('lll'))
                ->visible(fn (mixed $record): bool => $reply($record) !== null)
                ->columnSpanFull(),
            self::pendingReports($key.'_reply_reports', $reply),
            TextEntry::make($key.'_reply_removed_at')
                ->label(__('offer::review.resource.reply_was_removed'))
                ->state(fn (mixed $record): mixed => $reply($record)?->removed_at)
                ->dateTime()
                ->visible($removed),
            TextEntry::make($key.'_reply_removed_by')
                ->label(__('offer::review.resource.removed_by'))
                ->state(fn (mixed $record): ?string => $reply($record)?->remover?->getFilamentName())
                ->placeholder('—')
                ->visible($removed),
            TextEntry::make($key.'_reply_reason')
                ->label(__('offer::review.resource.reason'))
                ->state(fn (mixed $record): ?string => $reply($record)?->removal_reason?->label())
                ->visible($removed),
            TextEntry::make($key.'_reply_note')
                ->label(__('offer::review.resource.note'))
                ->state(fn (mixed $record): ?string => $reply($record)?->removal_note)
                ->placeholder('—')
                ->visible($removed),
        ];
    }

    /**
     * Ses signalements à traiter (contrat 2027-01-01-signaler-un-avis) : un seul, sa page ; plusieurs, la liste de ceux de son auteur.
     *
     * @param  Closure(mixed): (OfferReview|GuestReview|OfferReviewReply|null)  $text
     */
    private static function pendingReports(string $name, Closure $text): TextEntry
    {
        $pending = fn (mixed $record): Collection => $text($record)?->reports()->pending()->get() ?? new Collection;

        return TextEntry::make($name)
            ->label(__('offer::review.resource.reports'))
            ->badge()
            ->color('warning')
            ->state(fn (mixed $record): ?string => ($count = $pending($record)->count()) === 0 ? null : trans_choice('offer::review.resource.reports_count', $count, ['count' => $count]))
            ->url(function (mixed $record) use ($pending): ?string {
                $reports = $pending($record);
                $first = $reports->first();

                return match (true) {
                    $first === null => null,
                    $reports->count() === 1 => MemberReportResource::getUrl('view', ['record' => $first]),
                    default => MemberReportResource::getUrl('index', ['filters' => ['reported_id' => ['value' => (string) $first->reported_id], 'kind' => ['value' => $first->isAboutReply() ? 'reply' : 'review']]]),
                };
            })
            ->visible(fn (mixed $record): bool => MemberReportResource::canViewAny() && $pending($record)->isNotEmpty());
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
            self::pendingReports($key.'_reports', $review),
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
