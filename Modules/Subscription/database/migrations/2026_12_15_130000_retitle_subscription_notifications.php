<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Modules\Subscription\Notifications\SubscriptionMessageReceived;
use Modules\Subscription\Notifications\SubscriptionNotification;

/**
 * Le titre enregistré des notifications d'abonnement dit ce que l'abonnement fait afficher, « Abonnement · Partenaire »,
 * « Abonnement · Offre », dans la langue de leur destinataire, d'après leur fil (décision 2026-12-06-carte-abonnement-type).
 * Le retour arrière remet « Abonnement ».
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->retitle(fn (?string $thread, string $locale): string => SubscriptionNotification::cardTitle($thread, $locale));
    }

    public function down(): void
    {
        $this->retitle(fn (?string $thread, string $locale): string => (string) __('subscription::subscription.label', [], $locale));
    }

    /** @param  Closure(string|null, string): string  $title */
    private function retitle(Closure $title): void
    {
        DB::table('notifications')
            ->leftJoin('users', 'users.id', '=', 'notifications.notifiable_id')
            ->whereIn('notifications.type', [SubscriptionNotification::class, SubscriptionMessageReceived::class])
            ->select('notifications.id', 'notifications.thread', 'notifications.data', 'users.locale')
            ->orderBy('notifications.id')
            ->chunk(200, function ($rows) use ($title): void {
                foreach ($rows as $row) {
                    $data = json_decode((string) $row->data, true);
                    if (! is_array($data)) {
                        continue;
                    }
                    $locale = is_string($row->locale) && $row->locale !== '' ? $row->locale : (string) config('app.locale');
                    $data['title'] = $title(is_string($row->thread) ? $row->thread : null, $locale);
                    DB::table('notifications')->where('id', $row->id)->update(['data' => json_encode($data, JSON_UNESCAPED_UNICODE)]);
                }
            });
    }
};
