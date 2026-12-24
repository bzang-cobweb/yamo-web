<?php

namespace Modules\Offer\Filament\Resources\OfferResource\Pages;

use App\Filament\Pages\Concerns\HasRecordTitleBreadcrumbs;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Modules\Auth\Enums\MemberReportReasonEnum;
use Modules\Auth\Filament\MemberMeasureThread;
use Modules\Auth\Models\MemberMeasure;
use Modules\Auth\Models\User;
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

    /** Supprimée : quand elle sera effacée pour de bon (contrat 2026-12-23-supprimer-ou-archiver-une-annonce). */
    public function getSubheading(): ?string
    {
        /** @var Offer $offer */
        $offer = $this->getRecord();

        return $offer->purgeNotice();
    }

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
            // « Désactiver » d'elle-même, sans signalement : la règle enfreinte, le même fil que depuis un signalement (contrat
            // 2026-12-21-mesures-sans-signalement).
            Action::make('deactivate')
                ->label(__('auth::measure.admin.deactivate'))
                ->icon('heroicon-o-no-symbol')
                ->color('danger')
                ->visible(fn (Offer $record): bool => ! $record->isDeactivated() && ! $record->trashed() && (Auth::user()?->can('update', $record) ?? false))
                ->modalSubmitActionLabel(__('auth::measure.admin.deactivate'))
                ->schema([
                    Select::make('rule')
                        ->label(__('auth::measure.admin.rule'))
                        ->helperText(__('auth::measure.admin.rule_help'))
                        ->options(MemberReportReasonEnum::offerOptions())
                        ->required(),
                ])
                ->action(function (Offer $record, array $data): void {
                    $by = Auth::user();
                    $by = $by instanceof User ? $by : null;
                    DB::transaction(function () use ($record, $data, $by): void {
                        app(OfferModerationService::class)->deactivate($record, $by);
                        if ($record->user !== null && ! $record->user->trashed()) {
                            app(MemberMeasureService::class)->offerDeactivated($record->user, (int) $record->getKey(), MemberReportReasonEnum::from((string) $data['rule']), $by);
                        }
                    });
                    $this->refreshFormData(['status']);
                    Notification::make()->success()->title(__('auth::measure.admin.deactivated'))->send();
                }),
            $this->measureMessagesAction(),
            // Avec une réservation acceptée : grisé, la raison au survol (contrat 2026-12-23-supprimer-ou-archiver-une-annonce).
            OfferResource::deleteAction()->authorizationTooltip(fn (Offer $record): bool => $record->hasAcceptedBookings()),
            // Le formulaire suit son nouveau statut : enregistré ensuite, il ne la republie pas.
            OfferResource::restoreAction()->after(fn () => $this->refreshFormData(['status'])),
        ];
    }

    /**
     * « Messages » : ses fils (désactivation, avertissements qui la nomment), et la réponse de l'équipe, signée « Stay » (contrat
     * 2026-12-21-mesures-sans-signalement).
     */
    private function measureMessagesAction(): Action
    {
        return MemberMeasureThread::action(
            fn (Offer $record): Collection => MemberMeasure::query()->where('offer_id', $record->getKey())->oldest('id')->get(),
            fn (Offer $record): string => (string) ($record->user?->display_name ?? ''),
        );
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
