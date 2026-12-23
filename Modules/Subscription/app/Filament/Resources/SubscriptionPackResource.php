<?php

namespace Modules\Subscription\Filament\Resources;

use App\Filament\AbstractResource;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Modules\Subscription\Filament\Resources\SubscriptionPackResource\InfoLists\SubscriptionPackInfolist;
use Modules\Subscription\Filament\Resources\SubscriptionPackResource\Pages\ListSubscriptionPacks;
use Modules\Subscription\Filament\Resources\SubscriptionPackResource\Pages\ViewSubscriptionPack;
use Modules\Subscription\Filament\Resources\SubscriptionPackResource\RelationManagers\AddedDaysRelationManager;
use Modules\Subscription\Filament\Resources\SubscriptionPackResource\RelationManagers\SubscriptionsRelationManager;
use Modules\Subscription\Filament\Resources\SubscriptionPackResource\Tables\SubscriptionPackTable;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Support\SubscriptionMessages;

/**
 * Les packs (contrat 2026-12-22-page-packs-back-office) : ceux d'annonces, de partenaires et les mises en avant, chacun
 * une fois, avec ses abonnements successifs et sa conversation avec l'équipe. Il se consulte : il s'achète, se renomme et
 * se supprime dans l'app ; un paiement se valide sur son abonnement. Le menu compte ceux qui ont des messages non lus.
 */
class SubscriptionPackResource extends AbstractResource
{
    protected static ?string $model = SubscriptionPack::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static ?int $navigationSort = 15;

    public static function getNavigationGroup(): ?string
    {
        return __('subscription::subscription.navigation_group');
    }

    public static function getModelLabel(): string
    {
        return __('subscription::subscription.pack.page_title');
    }

    public static function getPluralModelLabel(): string
    {
        return __('subscription::subscription.pack.admin.plural');
    }

    /** Son nom, sinon « Pack 5 annonces » ; un partenaire, le sien. */
    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        return $record instanceof SubscriptionPack ? $record->displayLabel(app()->getLocale()) : parent::getRecordTitle($record);
    }

    public static function getNavigationBadge(): ?string
    {
        $count = count(SubscriptionMessages::unreadPackIds());

        return $count === 0 ? null : (string) $count;
    }

    /** « 2 packs avec des messages non lus ». */
    public static function getNavigationBadgeTooltip(): ?string
    {
        $count = count(SubscriptionMessages::unreadPackIds());

        return $count === 0 ? null : trans_choice('subscription::subscription.badge.unread', $count, ['count' => $count]);
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function infolist(Schema $schema): Schema
    {
        return SubscriptionPackInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SubscriptionPackTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [...self::$contents, SubscriptionsRelationManager::class, AddedDaysRelationManager::class];
    }

    /**
     * Les onglets de ce qu'un pack contient, déclarés par le module de ce contenu (les annonces, par `Offer`).
     *
     * @var list<class-string<RelationManager>>
     */
    private static array $contents = [];

    /** @param class-string<RelationManager> $manager */
    public static function addContents(string $manager): void
    {
        self::$contents = array_values(array_unique([...self::$contents, $manager]));
    }

    /** Ce que contient `$pack` a son onglet, pour ce compte ; sinon, sa fiche le nomme. */
    public static function hasContentsTab(SubscriptionPack $pack): bool
    {
        return collect(self::$contents)->contains(fn (string $manager): bool => $manager::canViewForRecord($pack, ViewSubscriptionPack::class));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSubscriptionPacks::route('/'),
            'view' => ViewSubscriptionPack::route('/{record}'),
        ];
    }
}
