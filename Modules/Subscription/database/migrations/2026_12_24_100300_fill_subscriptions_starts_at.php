<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Une formule a toujours un début (décision 2026-12-14-formule-periode) : celles qui n'en ont pas le prennent à leur
 * création ; sans fin, elle est proposée sans limite. Le retour arrière n'efface pas ces débuts : une formule déjà
 * commencée reste proposée de la même façon.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('subscriptions')->whereNull('starts_at')->get(['id', 'created_at']) as $plan) {
            DB::table('subscriptions')->where('id', $plan->id)->update(['starts_at' => substr((string) ($plan->created_at ?? now()), 0, 10)]);
        }
    }

    public function down(): void
    {
        // Rien : un début passé ne change pas ce qui est proposé.
    }
};
