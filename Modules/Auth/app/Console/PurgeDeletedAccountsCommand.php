<?php

namespace Modules\Auth\Console;

use Illuminate\Console\Command;
use Modules\Auth\Services\AccountEmptyingService;

/**
 * Vide de leurs données personnelles les comptes supprimés depuis plus que le délai réglé
 * (`AUTH_ACCOUNT_DELETION_GRACE_DAYS`), sauf séjour en cours ; aucun compte n'est effacé. Planifiée chaque jour, elle peut
 * être relancée sans risque.
 */
class PurgeDeletedAccountsCommand extends Command
{
    protected $signature = 'auth:purge-deleted-accounts';

    protected $description = 'Vide les comptes supprimés depuis plus que le délai de restauration';

    public function handle(AccountEmptyingService $accountEmptyingService): int
    {
        $this->info(__('auth::form.delete_account.emptied', ['count' => $accountEmptyingService->emptyExpired()]));

        return self::SUCCESS;
    }
}
