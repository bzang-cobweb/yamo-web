<?php

namespace Modules\Subscription\Filament\Resources\SubscriptionPackResource\InfoLists;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Modules\Subscription\Filament\Resources\SubscriptionPackResource;
use Modules\Subscription\Filament\Resources\SubscriptionPackResource\Tables\SubscriptionPackTable;
use Modules\Subscription\Filament\Resources\UserSubscriptionResource\InfoLists\UserSubscriptionInfolist;
use Modules\Subscription\Models\SubscriptionPack;

/**
 * La fiche d'un pack (contrat 2026-12-22-page-packs-back-office) : ce qu'il est, son détenteur, son état et ce qu'il
 * contient ; ses abonnements suivent, dans leur table.
 */
abstract class SubscriptionPackInfolist
{
    public static function configure(Schema $schema): Schema
    {
        $locale = app()->getLocale();

        return $schema
            ->columns(1)
            ->components([
                Section::make(__('subscription::subscription.pack.page_title'))
                    ->columns(2)
                    ->schema([
                        TextEntry::make('name')
                            ->label(__('subscription::subscription.fields.name'))
                            ->state(fn (SubscriptionPack $record): string => $record->displayLabel($locale))
                            ->weight('bold'),
                        TextEntry::make('state')
                            ->label(__('subscription::subscription.pack.admin.state'))
                            ->badge()
                            ->state(fn (SubscriptionPack $record): array => array_keys(SubscriptionPackTable::states($record, $locale)))
                            ->color(fn (string $state, SubscriptionPack $record): string => SubscriptionPackTable::states($record, $locale)[$state] ?? 'gray'),
                        TextEntry::make('type')
                            ->label(__('subscription::subscription.fields.type'))
                            ->state(fn (SubscriptionPack $record): string => SubscriptionPackTable::typeName($record->type)),
                        TextEntry::make('member')
                            ->label(__('subscription::subscription.fields.member'))
                            ->state(fn (SubscriptionPack $record): ?string => $record->user?->getFilamentName())
                            ->url(fn (SubscriptionPack $record): ?string => UserSubscriptionInfolist::userUrl($record->user))
                            ->color('primary')
                            // Celui d'un partenaire est à lui (décision 2026-12-22-abonnement-au-partenaire).
                            ->hidden(fn (SubscriptionPack $record): bool => $record->isOwned())
                            ->placeholder('—'),
                        TextEntry::make('country')
                            ->label(__('subscription::subscription.plans.country'))
                            ->state(fn (SubscriptionPack $record): ?string => $record->country?->label())
                            ->placeholder('—'),
                        // Sa formule actuelle : son dernier achat validé, son prix par mois.
                        TextEntry::make('plan')
                            ->label(__('subscription::subscription.pack.admin.plan'))
                            ->state(fn (SubscriptionPack $record): ?string => ($purchase = $record->currentPurchase()) === null ? null : $record->subscriptionKindLine($purchase, $locale).' · '.$record->priceLabel($locale))
                            ->placeholder('—'),
                        TextEntry::make('period')
                            ->label(__('subscription::subscription.plans.period'))
                            ->state(fn (SubscriptionPack $record): ?string => $record->starts_at === null || $record->expires_at === null ? null : __('subscription::subscription.plans.period_between', [
                                'from' => $record->starts_at->copy()->locale($locale)->isoFormat('ll'),
                                'until' => $record->expires_at->copy()->locale($locale)->isoFormat('ll'),
                            ]))
                            ->placeholder('—'),
                        TextEntry::make('places')
                            ->label(__('subscription::subscription.pack.admin.places'))
                            ->state(fn (SubscriptionPack $record): ?string => SubscriptionPackTable::placesLabel($record, $locale))
                            ->visible(fn (SubscriptionPack $record): bool => SubscriptionPackTable::placesLabel($record, $locale) !== null),
                        // Son partenaire, vers sa fiche ; ses annonces ont leur onglet, pour qui peut les voir.
                        TextEntry::make('contents')
                            ->label(__('subscription::subscription.pack.admin.contents'))
                            ->state(fn (SubscriptionPack $record): ?string => implode('<br>', UserSubscriptionInfolist::memberLinks($record, $locale)) ?: null)
                            ->html()
                            ->hidden(fn (SubscriptionPack $record): bool => SubscriptionPackResource::hasContentsTab($record))
                            ->placeholder('—')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
