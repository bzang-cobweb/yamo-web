<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * « Les propriétaires » et « Les propriétaires et mes contacts » ne sont plus des choix de « Qui peut voir mon profil »
 * (décision 2026-12-07-visibilite-du-profil) : ces comptes passent à « Seulement mes échanges », le plus proche et le
 * plus protecteur.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->whereNotNull('privacy_settings')->orderBy('id')->select(['id', 'privacy_settings'])
            ->chunkById(500, function ($users): void {
                foreach ($users as $user) {
                    $settings = json_decode((string) $user->privacy_settings, true);
                    if (! is_array($settings) || ! in_array($settings['profile_visibility'] ?? null, ['owners', 'owners_and_connections'], true)) {
                        continue;
                    }

                    $settings['profile_visibility'] = 'connections';
                    DB::table('users')->where('id', $user->id)->update(['privacy_settings' => json_encode($settings)]);
                }
            });
    }

    /** Sans retour : l'ancien choix de chaque compte n'est pas gardé. */
    public function down(): void {}
};
