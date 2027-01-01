<?php

namespace Modules\Offer\Filament\Resources;

use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Offer\Filament\Resources\ReviewResource\ReviewInfolist;
use Modules\Offer\Filament\Resources\ReviewResource\ReviewTable;
use Modules\Offer\Models\GuestReview;
use Modules\Offer\Models\OfferReview;

/**
 * La page « Avis » (contrat 2026-12-25-moderation-et-delai-des-avis) : les avis des clients et ceux des annonceurs, deux modèles
 * derrière une seule entrée du menu ; ni création ni modification, seulement les retirer ou les remettre.
 */
abstract class AbstractReviewResource extends AbstractOfferResource
{
    /** Retirés compris. */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withRemoved()
            ->with(['user', 'remover', ...(static::getModel() === OfferReview::class ? ['givenReply'] : []), 'booking' => fn ($booking) => $booking->with(['offer', 'user', 'host', 'givenOfferReview', 'givenGuestReview'])]);
    }

    public static function table(Table $table): Table
    {
        return ReviewTable::configure($table, static::getModel());
    }

    public static function infolist(Schema $schema): Schema
    {
        return ReviewInfolist::configure($schema);
    }

    /** Son titre : ce qu'il évalue. */
    public static function getRecordTitle(?Model $record): string
    {
        return $record instanceof OfferReview || $record instanceof GuestReview ? ReviewTable::subject($record) : static::getModelLabel();
    }

    public static function getModelLabel(): string
    {
        return __('offer::review.resource.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('offer::review.resource.plural');
    }
}
