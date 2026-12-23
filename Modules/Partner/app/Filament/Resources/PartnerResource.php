<?php

namespace Modules\Partner\Filament\Resources;

use App\Filament\AbstractResource;
use App\Filament\TeamMessages;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Models\ConversationMessage;
use Modules\Notification\Support\ActorData;
use Modules\Partner\Enums\PartnerStatusEnum;
use Modules\Partner\Filament\Resources\PartnerResource\Pages\CreatePartner;
use Modules\Partner\Filament\Resources\PartnerResource\Pages\EditPartner;
use Modules\Partner\Filament\Resources\PartnerResource\Pages\ListPartners;
use Modules\Partner\Filament\Resources\PartnerResource\RelationManagers\UsersRelationManager;
use Modules\Partner\Filament\Resources\PartnerResource\Schemas\PartnerForm;
use Modules\Partner\Filament\Resources\PartnerResource\Tables\PartnerTable;
use Modules\Partner\Forms\PartnerMessageForm;
use Modules\Partner\Models\Partner;
use Modules\Partner\Services\PartnerNotifierService;
use Modules\Partner\Services\PartnerService;

/**
 * Les partenaires de l'accueil de l'app (décision 2026-11-23-module-partenaires) : ceux qui paient pour un
 * espace, leur campagne et leurs compteurs.
 */
class PartnerResource extends AbstractResource
{
    protected static ?string $model = Partner::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static ?int $navigationSort = 30;

    protected static ?string $recordTitleAttribute = 'name';

    /**
     * « Messages » : le fil de sa validation et la réponse de l'équipe, dans un panneau à droite (`TeamMessages`), pour qui
     * peut le modifier (« pareil pour tous les autres comme validation partenaire »).
     */
    public static function messagesAction(): Action
    {
        $thread = fn (Partner $record): Conversation => app(PartnerNotifierService::class)->validationConversation($record);
        $action = Action::make('messages')
            ->label(fn (Partner $record): string => TeamMessages::label((string) __('partner::partner.team_messages.list'), self::unread($thread($record))))
            ->icon('heroicon-o-chat-bubble-left-right')
            ->color(fn (Partner $record): string => self::unread($thread($record)) > 0 ? 'warning' : 'gray')
            ->visible(fn (Partner $record): bool => (bool) auth()->user()?->can('update', $record))
            ->modalHeading(fn (Partner $record): string => __('partner::partner.team_messages.list').' · '.$record->getTranslation('name', app()->getLocale()))
            ->modalSubmitActionLabel(__('partner::partner.team_messages.reply'))
            ->action(function (Partner $record, array $data): void {
                $staff = auth()->user();
                if (! $staff instanceof User) {
                    return;
                }
                app(PartnerNotifierService::class)->teamMessage($record, $staff, (string) $data['reply']);
                Notification::make()->success()->title(__('partner::partner.team_messages.replied'))->send();
            });

        return TeamMessages::configure(
            $action,
            fn (Partner $record): string => self::history($record, $thread($record)),
            fn (Partner $record): array => [$thread($record)],
            (string) __('partner::partner.team_messages.reply_field'),
            (string) __('partner::partner.team_messages.reply_help'),
            PartnerMessageForm::MAX_LENGTH,
        );
    }

    /** Les messages de ses membres que l'équipe n'a pas lus, depuis sa dernière intervention (un message, une étape sans auteur). */
    private static function unread(Conversation $conversation): int
    {
        return TeamMessages::unread(
            $conversation->messages()->with('user')->get(),
            fn (ConversationMessage $line): bool => ! $line->user instanceof User || ActorData::isBackOffice($line->user),
            fn (ConversationMessage $line): bool => ! $line->isEvent(),
            TeamMessages::readAt($conversation),
        );
    }

    /** Le fil, en HTML échappé : « 20 déc. 2026 10:30 · Awa Ngono — Partenaire modifié », puis le texte ; l'équipe : « Stay ». */
    private static function history(Partner $partner, Conversation $conversation): string
    {
        $lines = $conversation->messages()->with('user')->get();
        if ($lines->isEmpty()) {
            return e((string) __('partner::partner.team_messages.none'));
        }

        // « Awa Ngono (Membre) » : l'équipe sait si celui qui écrit décide pour le partenaire.
        $roles = $lines->pluck('user')->filter()->unique('id')->mapWithKeys(fn (User $user): array => [$user->getKey() => $partner->subscriptionRoleLabel($user)]);

        return $lines->map(function (ConversationMessage $line) use ($partner, $roles): string {
            $user = $line->user;
            $role = $roles[$line->user_id] ?? null;
            $author = ! $user instanceof User || ActorData::isBackOffice($user)
                ? (string) config('app.name')
                : ($user->full_name ?: $user->display_name).($role === null ? '' : ' ('.$role.')');
            $when = $line->created_at?->copy()->locale(app()->getLocale())->isoFormat('lll') ?? '';
            $text = $partner->conversationStepText($line);

            return '<p><strong>'.e(trim($when.' · '.$author, ' ·')).'</strong> — '.e($partner->conversationStepLabel($line))
                .($text === null || $text === '' ? '' : '<br>'.nl2br(e($text))).'</p>';
        })->implode('');
    }

    /**
     * « Valider » : un partenaire en validation passe en « Publié », pour qui peut le modifier ; ses comptes reçoivent
     * « Partenaire accepté » (décision 2026-11-24-partenaires-validation-back-office). Sur la liste et la page du partenaire.
     */
    public static function validateAction(): Action
    {
        return Action::make('validate')
            ->label(__('partner::partner.validate.label'))
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->visible(fn (Partner $record): bool => $record->status === PartnerStatusEnum::PENDING && (auth()->user()?->can('update', $record) ?? false))
            ->requiresConfirmation()
            ->modalHeading(__('partner::partner.validate.heading'))
            ->modalDescription(__('partner::partner.validate.description'))
            ->action(function (Partner $record): void {
                app(PartnerService::class)->accept($record);
                Notification::make()->title(__('partner::partner.validate.done'))->success()->send();
            });
    }

    public static function form(Schema $schema): Schema
    {
        return PartnerForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PartnerTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            // Les comptes rattachés (décision 2026-11-24-partenaires-par-les-membres).
            UsersRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPartners::route('/'),
            'create' => CreatePartner::route('/create'),
            'edit' => EditPartner::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return __('partner::partner.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('partner::partner.plural');
    }

    /**
     * Les partenaires supprimés (corbeille) restent visibles, filtrables et restaurables (décision
     * 2026-12-03-partenaire-corbeille).
     *
     * @return Builder<Partner>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
