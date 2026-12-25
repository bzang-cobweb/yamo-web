<?php

namespace Modules\Offer\Filament\Resources;

use Closure;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Modules\Auth\Models\User;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Enums\OfferStatusEnum;
use Modules\Offer\Filament\Resources\OfferResource\Pages\CreateOffer;
use Modules\Offer\Filament\Resources\OfferResource\Pages\EditOffer;
use Modules\Offer\Filament\Resources\OfferResource\Pages\ListOffers;
use Modules\Offer\Filament\Resources\OfferResource\RelationManagers\BookingsRelationManager;
use Modules\Offer\Filament\Resources\OfferResource\RelationManagers\ReviewsRelationManager;
use Modules\Offer\Filament\Resources\OfferResource\Schemas\OfferForm;
use Modules\Offer\Filament\Resources\OfferResource\Tables\OfferTable;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Services\OfferModerationService;
use Throwable;

/**
 * Toutes les offres, avec les attributs du domaine actif et les photos.
 * Libellés : ceux du domaine (« Logement », « Logements »).
 */
class OfferResource extends AbstractOfferResource
{
    protected static ?string $model = Offer::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return OfferForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OfferTable::configure($table);
    }

    public static function getActions(): array
    {
        return [EditAction::make(), self::deleteAction(), self::restoreAction()];
    }

    public static function getBulkActions(): array
    {
        return [BulkActionGroup::make([self::deleteBulkAction()]), self::restoreBulkAction()];
    }

    /**
     * « Supprimer » dit, avant de confirmer, les réservations en attente refusées et la mise en avant perdue, comme dans
     * l'app ; l'annonceur est prévenu (contrat 2026-12-24-annonce-supprimee-ou-restauree-par-l-equipe).
     */
    public static function deleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->modalDescription(fn (Offer $record): string => self::confirmation(
                $record->pendingRefusalNotice(),
                $record->promotionLossNotice(),
                self::tellsOwner($record) ? __('offer::offer.team.owner_told') : null,
            ))
            ->using(fn (Offer $record): bool => app(OfferModerationService::class)->remove($record, self::teamMember()));
    }

    /** Par lot : seules comptent les annonces qui seront vraiment supprimées, pas celles que la policy garde. */
    public static function deleteBulkAction(): DeleteBulkAction
    {
        return DeleteBulkAction::make()
            ->authorizeIndividualRecords('delete')
            ->modalHeading(__('offer::offer.team.delete_many_title'))
            ->modalDescription(function (DeleteBulkAction $action): string {
                $offers = $action->getSelectedRecords()->filter(fn (Offer $offer): bool => ! $offer->trashed() && Gate::allows('delete', $offer));
                $promoted = $offers->filter(fn (Offer $offer): bool => $offer->heldPromotion() !== null)->count();

                return self::confirmation(
                    Offer::pendingRefusalText(Booking::query()->awaitingAnswer()->whereIn('offer_id', $offers->modelKeys())->count()),
                    $promoted === 0 ? null : trans_choice('offer::offer.team.promotions_lost', $promoted, ['count' => $promoted]),
                    self::ownersTold($offers),
                );
            })
            ->using(fn (DeleteBulkAction $action, Collection $records) => self::eachRecord($action, $records, fn (Offer $offer): bool => app(OfferModerationService::class)->remove($offer, self::teamMember())));
    }

    /** « Restaurer » : une annonce publiée revient en brouillon, l'annonceur est prévenu (même contrat). */
    public static function restoreAction(): RestoreAction
    {
        return RestoreAction::make()
            ->modalDescription(fn (Offer $record): string => self::confirmation(
                in_array($record->status, [OfferStatusEnum::PUBLISHED, OfferStatusEnum::DRAFT], true)
                    ? __('offer::offer.team.restored_draft')
                    : __('offer::offer.team.restored_status', ['status' => $record->status->label()]),
                self::tellsOwner($record) ? __('offer::offer.team.owner_told') : null,
            ))
            ->using(fn (Offer $record): bool => app(OfferModerationService::class)->restore($record, self::teamMember()));
    }

    public static function restoreBulkAction(): RestoreBulkAction
    {
        return RestoreBulkAction::make()
            ->modalHeading(__('offer::offer.team.restore_many_title'))
            ->modalDescription(fn (RestoreBulkAction $action): string => self::confirmation(
                __('offer::offer.team.restored_many'),
                self::ownersTold($action->getSelectedRecords()->filter(fn (Offer $offer): bool => $offer->trashed())),
            ))
            ->using(fn (RestoreBulkAction $action, Collection $records) => self::eachRecord($action, $records, fn (Offer $offer): bool => app(OfferModerationService::class)->restore($offer, self::teamMember())));
    }

    /**
     * Une par une : celle qui échoue est comptée comme telle, sans arrêter les autres.
     *
     * @param  Collection<int, Offer>  $records
     * @param  Closure(Offer): bool  $do
     */
    private static function eachRecord(BulkAction $action, Collection $records, Closure $do): void
    {
        $records->each(function (Offer $offer) use ($action, $do): void {
            try {
                $do($offer) || $action->reportBulkProcessingFailure();
            } catch (Throwable $exception) {
                $action->reportBulkProcessingFailure();
                report($exception);
            }
        });
    }

    private static function confirmation(?string ...$notices): string
    {
        return implode(' ', array_filter([...$notices, __('filament-actions::modal.confirmation')]));
    }

    /** @param  Collection<int, Offer>  $offers */
    private static function ownersTold(Collection $offers): ?string
    {
        $told = $offers->filter(fn (Offer $offer): bool => self::tellsOwner($offer))->unique('user_id')->count();

        return match ($told) {
            0 => null,
            1 => __('offer::offer.team.owner_told'),
            default => __('offer::offer.team.owners_told'),
        };
    }

    private static function tellsOwner(Offer $offer): bool
    {
        return OfferModerationService::tellsOwner($offer, self::teamMember());
    }

    private static function teamMember(): ?User
    {
        $by = Auth::user();

        return $by instanceof User ? $by : null;
    }

    /**
     * Les offres retirées (suppression douce) restent visibles, filtrables et restaurables.
     *
     * @return Builder<Offer>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    /**
     * Les avis de l'offre, en onglet de sa fiche (décision 2026-11-19-acces-avis-backoffice).
     */
    public static function getRelations(): array
    {
        return [
            // Les demandes, puis les avis (décision 2026-11-23-demandes-dans-l-offre).
            BookingsRelationManager::class,
            ReviewsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOffers::route('/'),
            'create' => CreateOffer::route('/create'),
            'edit' => EditOffer::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return app(DomainRegistry::class)->active()?->label() ?? __('offer::offer.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return app(DomainRegistry::class)->active()?->pluralLabel() ?? __('offer::offer.plural');
    }
}
