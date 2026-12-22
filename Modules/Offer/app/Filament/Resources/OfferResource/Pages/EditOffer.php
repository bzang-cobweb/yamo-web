<?php

namespace Modules\Offer\Filament\Resources\OfferResource\Pages;

use App\Filament\Pages\Concerns\HasRecordTitleBreadcrumbs;
use App\Filament\TeamMessages;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Modules\Auth\Enums\MemberReportReasonEnum;
use Modules\Auth\Filament\MemberMeasureThread;
use Modules\Auth\Forms\MemberReportForm;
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
                        if ($record->user !== null) {
                            app(MemberMeasureService::class)->offerDeactivated($record->user, (int) $record->getKey(), MemberReportReasonEnum::from((string) $data['rule']), $by);
                        }
                    });
                    $this->refreshFormData(['status']);
                    Notification::make()->success()->title(__('auth::measure.admin.deactivated'))->send();
                }),
            $this->measureMessagesAction(),
            DeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    /**
     * « Messages » : le fil de sa désactivation la plus récente, et la réponse de l'équipe, signée « Stay » (contrat
     * 2026-12-21-mesures-sans-signalement).
     */
    private function measureMessagesAction(): Action
    {
        $measure = fn (Offer $record): ?MemberMeasure => MemberMeasure::query()->where('offer_id', $record->getKey())->where('kind', MemberMeasure::OFFER_DEACTIVATED)->latest('id')->first();
        $action = Action::make('measureMessages')
            ->label(fn (Offer $record): string => TeamMessages::label((string) __('auth::report.thread.list'), MemberMeasureThread::pending($measure($record))))
            ->icon('heroicon-o-chat-bubble-left-right')
            ->color(fn (Offer $record): string => MemberMeasureThread::pending($measure($record)) > 0 ? 'warning' : 'gray')
            ->visible(fn (Offer $record): bool => $measure($record) !== null && (Auth::user()?->can('update', $record) ?? false))
            ->modalHeading(fn (Offer $record): string => __('auth::report.thread.list').' · '.($record->user?->display_name ?? ''))
            ->modalSubmitActionLabel(__('auth::report.thread.reply'))
            ->action(function (Offer $record, array $data) use ($measure): void {
                $by = Auth::user();
                $target = $measure($record);
                if ($target !== null) {
                    app(MemberMeasureService::class)->reply($target, $by instanceof User ? $by : null, (string) $data['reply']);
                }
                Notification::make()->success()->title(__('auth::report.thread.replied'))->send();
            });

        return TeamMessages::configure($action, fn (Offer $record): string => MemberMeasureThread::history($measure($record)), (string) __('auth::report.thread.reply_field'), (string) __('auth::measure.thread.reply_help'), MemberReportForm::MESSAGE_MAX);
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
