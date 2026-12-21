<?php

namespace Modules\Offer\Filament\Resources\OfferResource\Pages;

use App\Filament\Pages\Concerns\HasRecordTitleBreadcrumbs;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Modules\Auth\Services\MemberMeasureService;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Filament\Resources\OfferResource;
use Modules\Offer\Models\Offer;
use Modules\Offer\Services\OfferModerationService;
use Modules\Offer\Services\OfferService;

class EditOffer extends EditRecord
{
    use HasRecordTitleBreadcrumbs;

    protected static string $resource = OfferResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // « Réactiver » une annonce désactivée par l'équipe : de nouveau publiée, son annonceur prévenu dans le fil de
            // la mesure (contrat 2026-12-21-mesures-d-un-signalement).
            Action::make('reactivate')
                ->label(__('auth::measure.reactivate'))
                ->icon('heroicon-o-arrow-uturn-left')
                ->color('success')
                ->visible(fn (Offer $record): bool => $record->isDeactivated() && (Auth::user()?->can('update', $record) ?? false))
                ->requiresConfirmation()
                ->action(function (Offer $record): void {
                    DB::transaction(function () use ($record): void {
                        app(OfferModerationService::class)->reactivate($record);
                        app(MemberMeasureService::class)->offerReactivated((int) $record->getKey());
                    });
                    $this->refreshFormData(['status']);
                    Notification::make()->success()->title(__('auth::measure.reactivated'))->send();
                }),
            DeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $domain = app(DomainRegistry::class)->require();
        $data['details'] = app(OfferService::class)->typedDetails($domain, (array) ($data['details'] ?? []));

        return $data;
    }
}
