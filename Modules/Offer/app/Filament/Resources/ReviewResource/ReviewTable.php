<?php

namespace Modules\Offer\Filament\Resources\ReviewResource;

use Bza\Form\Support\ContainsSearch;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Modules\Location\Models\Country;
use Modules\Offer\Models\GuestReview;
use Modules\Offer\Models\OfferReview;
use Modules\Offer\Models\OfferReviewReply;

/**
 * Des avis, les plus récents d'abord : ceux des clients (`OfferReview`) ou des annonceurs (`GuestReview`) ; sur la fiche d'une
 * annonce (`$inOffer`), les siens, sans sa colonne ni le pays.
 */
abstract class ReviewTable
{
    /** @param  class-string<OfferReview|GuestReview>  $model */
    public static function configure(Table $table, string $model, bool $inOffer = false): Table
    {
        $guests = $model === GuestReview::class;

        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label(__('offer::review.resource.created_at'))
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label(__('offer::review.resource.author'))
                    ->state(fn (OfferReview|GuestReview $record): string => (string) $record->user?->display_name)
                    ->searchable(['name', 'first_name', 'last_name']),
                TextColumn::make('subject')
                    ->label(__('offer::review.resource.'.($guests ? 'subject_guest' : 'subject_offer')))
                    ->state(fn (OfferReview|GuestReview $record): string => self::subject($record))
                    ->wrap()
                    ->visible(! $inOffer)
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->whereHas('booking', fn (Builder $stay) => $guests
                        ? $stay->whereHas('user', fn (Builder $guest) => $guest->withTrashed()->where(fn (Builder $names) => ContainsSearch::orWhere($names, ['users.name', 'users.first_name', 'users.last_name'], $search)))
                        : $stay->where(fn (Builder $title) => ContainsSearch::orWhere($title, ['bookings.offer_title'], $search)))),
                TextColumn::make('rating')
                    ->label(__('offer::review.resource.rating'))
                    ->formatStateUsing(fn (float|string $state): string => self::rating($state))
                    ->sortable(),
                TextColumn::make('comment')
                    ->label(__('offer::review.resource.comment'))
                    ->limit(80)
                    // Dessous, la réponse de l'annonceur ; retirée, elle le dit.
                    ->description(fn (OfferReview|GuestReview $record): ?string => self::replyLine($record))
                    ->wrap()
                    ->searchable(),
                TextColumn::make('state')
                    ->label(__('offer::review.resource.state'))
                    ->badge()
                    ->state(fn (OfferReview|GuestReview $record): string => self::state($record))
                    ->formatStateUsing(fn (string $state): string => (string) __('offer::review.resource.'.$state))
                    ->color(fn (string $state): string => self::color($state)),
            ])
            ->filters([
                SelectFilter::make('country')
                    ->label(__('offer::review.resource.country'))
                    ->options(fn (): array => Country::options())
                    ->visible(! $inOffer)
                    ->query(fn (Builder $query, array $data): Builder => blank($data['value'] ?? null) ? $query : $query->whereHas('booking', fn (Builder $stay) => $stay->where('country_id', $data['value']))),
                SelectFilter::make('rating')
                    ->label(__('offer::review.resource.rating'))
                    // Par étoile : « ★★★ » garde les notes de 3,0 à 3,9 (décision 2026-11-27-note-au-dixieme).
                    ->options(array_combine(range(1, 5), array_map(fn (int $stars): string => str_repeat('★', $stars), range(1, 5))))
                    ->query(fn (Builder $query, array $data): Builder => blank($data['value'] ?? null) ? $query : $query->where('rating', '>=', (int) $data['value'])->where('rating', '<', (int) $data['value'] + 1)),
                SelectFilter::make('state')
                    ->label(__('offer::review.resource.state'))
                    ->options(fn (): array => collect(['pending', 'public', 'removed'])->mapWithKeys(fn (string $state): array => [$state => (string) __('offer::review.resource.'.$state)])->all())
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        'removed' => $query->whereNotNull($query->qualifyColumn('removed_at')),
                        'public' => $query->whereNull($query->qualifyColumn('removed_at'))->where(fn (Builder $public) => $public->revealed()),
                        'pending' => $query->whereNull($query->qualifyColumn('removed_at'))->whereNot(fn (Builder $public) => $public->revealed()),
                        default => $query,
                    }),
                Filter::make('period')
                    ->schema([
                        DatePicker::make('from')->label(__('offer::review.resource.from')),
                        DatePicker::make('until')->label(__('offer::review.resource.until')),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $dated, string $from) => $dated->whereDate($query->qualifyColumn('created_at'), '>=', $from))
                        ->when($data['until'] ?? null, fn (Builder $dated, string $until) => $dated->whereDate($query->qualifyColumn('created_at'), '<=', $until))),
            ])
            ->recordActions([
                ...($inOffer ? [] : [ViewAction::make()]),
                ReviewActions::remove(),
                ReviewActions::restore(),
                ...($guests ? [] : ReviewActions::ofReply(self::reply(...))),
            ]);
    }

    /** La réponse publique de l'annonceur, retirée ou non ; un avis d'annonceur n'en a pas. */
    public static function reply(OfferReview|GuestReview $review): ?OfferReviewReply
    {
        return $review instanceof OfferReview ? $review->givenReply : null;
    }

    private static function replyLine(OfferReview|GuestReview $review): ?string
    {
        $reply = self::reply($review);
        if ($reply === null) {
            return null;
        }
        $label = __('offer::review.resource.'.($reply->isRemoved() ? 'reply_was_removed' : 'reply'));

        return $label.' : '.Str::limit((string) $reply->comment, 80);
    }

    /** Ce qu'il évalue : le logement, ou le client. */
    public static function subject(OfferReview|GuestReview $review): string
    {
        return $review instanceof GuestReview
            ? (string) $review->booking?->user?->display_name
            : (string) $review->booking?->offerTitle(app()->getLocale());
    }

    /** `removed`, `public`, ou `pending` : pas encore lisible par l'autre. */
    public static function state(OfferReview|GuestReview $review): string
    {
        return match (true) {
            $review->isRemoved() => 'removed',
            $review->isRevealed() => 'public',
            default => 'pending',
        };
    }

    public static function color(string $state): string
    {
        return ['removed' => 'danger', 'public' => 'success'][$state] ?? 'gray';
    }

    public static function rating(float|string|null $rating): string
    {
        return $rating === null ? '' : Number::format((float) $rating, precision: 1, locale: app()->getLocale()).' ★';
    }
}
