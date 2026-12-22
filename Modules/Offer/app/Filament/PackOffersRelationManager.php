<?php

namespace Modules\Offer\Filament;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Modules\Offer\Filament\Resources\OfferResource;
use Modules\Offer\Filament\Resources\OfferResource\Tables\OfferTable;
use Modules\Offer\Models\Offer;
use Modules\Subscription\Models\SubscriptionPack;

/**
 * Les annonces d'un pack, sur sa fiche du back-office (« mettre la relation manager pour les annonces », contrat
 * 2026-12-22-page-packs-back-office) : la table des annonces, sans ce que dit déjà le pack ; une ligne ouvre l'annonce.
 * Elles y entrent et en sortent dans l'app. Le pack d'un partenaire n'en a pas : pas d'onglet.
 */
class PackOffersRelationManager extends RelationManager
{
    protected static string $relationship = 'members';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord instanceof SubscriptionPack
            && $ownerRecord->members()->getRelated() instanceof Offer
            && (Auth::user()?->can('viewAny', Offer::class) ?? false);
    }

    public function table(Table $table): Table
    {
        return OfferTable::configure($table, withPack: false)
            ->recordTitle(fn (Offer $record): string => (string) $record->getTranslation('title', app()->getLocale()))
            ->recordUrl(fn (Offer $record): ?string => OfferResource::canEdit($record) ? OfferResource::getUrl('edit', ['record' => $record]) : null);
    }

    /** « Annonces (3) ». */
    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        /** @var SubscriptionPack $ownerRecord */
        return __('subscription::subscription.pack.offers_link').' ('.$ownerRecord->usedPlaces().')';
    }

    public static function getModelLabel(): string
    {
        return OfferResource::getModelLabel();
    }

    public static function getPluralModelLabel(): string
    {
        return OfferResource::getPluralModelLabel();
    }
}
