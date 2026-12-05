<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Modules\Partner\Enums\PartnerStatusEnum;
use Modules\Partner\Notifications\PartnerNotification;

/**
 * Le titre enregistré des notifications d'un statut de partenaire devient « Partenaire », dans la langue de leur
 * destinataire (décision 2026-12-05-carte-partenaire-titre-statut) : leur carte le montre suivi de la pastille du
 * statut. Le retour arrière recalcule l'ancien titre (« Partenaire modifié ») à partir du statut et de l'action.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->retitle(fn (PartnerStatusEnum $status, ?string $action): string => PartnerNotification::cardTitle());
    }

    public function down(): void
    {
        $this->retitle(fn (PartnerStatusEnum $status, ?string $action): string => PartnerNotification::title($status, $action));
    }

    /** @param  Closure(PartnerStatusEnum, string|null): string  $title */
    private function retitle(Closure $title): void
    {
        $previous = app()->getLocale();
        DB::table('notifications')
            ->leftJoin('users', 'users.id', '=', 'notifications.notifiable_id')
            ->whereIn('notifications.type', PartnerStatusEnum::notifications())
            ->select('notifications.id', 'notifications.type', 'notifications.data', 'users.locale')
            ->orderBy('notifications.id')
            ->chunk(200, function ($rows) use ($title): void {
                foreach ($rows as $row) {
                    $status = PartnerStatusEnum::fromNotification($row->type);
                    $data = json_decode((string) $row->data, true);
                    if ($status === null || ! is_array($data)) {
                        continue;
                    }
                    app()->setLocale(is_string($row->locale) && $row->locale !== '' ? $row->locale : config('app.locale'));
                    $action = $data['action'] ?? null;
                    $data['title'] = $title($status, is_string($action) ? $action : null);
                    DB::table('notifications')->where('id', $row->id)->update(['data' => json_encode($data, JSON_UNESCAPED_UNICODE)]);
                }
            });
        app()->setLocale($previous);
    }
};
