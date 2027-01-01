<?php

namespace Modules\Offer\Filament\Resources\OfferResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Offer\Filament\Resources\ReviewResource\ReviewTable;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferReview;

/**
 * Les avis d'une offre, en onglet de sa fiche (décision 2026-11-19-acces-avis-backoffice) : la même table que la page « Avis »,
 * retirés compris ; retirer ou remettre, rien d'autre.
 */
class ReviewsRelationManager extends RelationManager
{
    protected static string $relationship = 'reviews';

    public function table(Table $table): Table
    {
        return ReviewTable::configure($table, OfferReview::class, inOffer: true)
            ->modifyQueryUsing(fn (Builder $query) => $query->withRemoved()->with(['user', 'givenReply', 'booking.givenGuestReview']));
    }

    /**
     * « Avis (12) ».
     */
    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        /** @var Offer $ownerRecord */
        return __('offer::offer.reviews').' ('.$ownerRecord->reviews()->withRemoved()->count().')';
    }
}
