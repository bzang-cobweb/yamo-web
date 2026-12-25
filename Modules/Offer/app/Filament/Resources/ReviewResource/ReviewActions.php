<?php

namespace Modules\Offer\Filament\Resources\ReviewResource;

use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Modules\Auth\Enums\MemberReportReasonEnum;
use Modules\Auth\Models\User;
use Modules\Offer\Models\GuestReview;
use Modules\Offer\Models\OfferReview;
use Modules\Offer\Services\ReviewModerationService;

/**
 * « Retirer » et « Remettre » un avis, les mêmes sur la page « Avis », la fiche d'une annonce et celle d'une réservation (contrat
 * 2026-12-25-moderation-et-delai-des-avis). `$review` : l'avis, quand la fiche n'est pas la sienne.
 */
final class ReviewActions
{
    /** @param  Closure(mixed): (OfferReview|GuestReview|null)|null  $review */
    public static function remove(?Closure $review = null, string $name = 'removeReview'): Action
    {
        $review ??= fn (mixed $record): mixed => $record;

        return Action::make($name)
            ->label(__('offer::review.resource.remove'))
            ->icon(Heroicon::OutlinedEyeSlash)
            ->color('danger')
            ->visible(fn (mixed $record): bool => self::allows($review($record), removed: false))
            ->modalHeading(__('offer::review.resource.remove'))
            ->modalDescription(__('offer::review.resource.remove_help'))
            ->modalSubmitActionLabel(__('offer::review.resource.remove'))
            ->schema([
                Select::make('reason')
                    ->label(__('offer::review.resource.reason'))
                    ->helperText(__('offer::review.resource.reason_help'))
                    ->options(MemberReportReasonEnum::options())
                    ->required(),
                Textarea::make('note')
                    ->label(__('offer::review.resource.note'))
                    ->helperText(__('offer::review.resource.note_help'))
                    ->maxLength(OfferReview::COMMENT_MAX_LENGTH),
            ])
            ->action(function (mixed $record, array $data) use ($review): void {
                app(ReviewModerationService::class)->remove($review($record), MemberReportReasonEnum::from((string) $data['reason']), $data['note'] ?? null, self::by());
                Notification::make()->success()->title(__('offer::review.resource.removed_done'))->send();
            })
            ->after(fn (mixed $record) => $record->refresh());
    }

    /** @param  Closure(mixed): (OfferReview|GuestReview|null)|null  $review */
    public static function restore(?Closure $review = null, string $name = 'restoreReview'): Action
    {
        $review ??= fn (mixed $record): mixed => $record;

        return Action::make($name)
            ->label(__('offer::review.resource.restore'))
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('success')
            ->visible(fn (mixed $record): bool => self::allows($review($record), removed: true))
            ->requiresConfirmation()
            ->modalDescription(__('offer::review.resource.restore_help'))
            ->modalSubmitActionLabel(__('offer::review.resource.restore'))
            ->action(function (mixed $record) use ($review): void {
                app(ReviewModerationService::class)->restore($review($record), self::by());
                Notification::make()->success()->title(__('offer::review.resource.restored_done'))->send();
            })
            ->after(fn (mixed $record) => $record->refresh());
    }

    private static function allows(OfferReview|GuestReview|null $review, bool $removed): bool
    {
        return $review !== null && $review->isRemoved() === $removed && (Auth::user()?->can('delete', $review) ?? false);
    }

    private static function by(): ?User
    {
        $by = Auth::user();

        return $by instanceof User ? $by : null;
    }
}
