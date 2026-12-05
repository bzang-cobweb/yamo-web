<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * La table des comptes rattachés à un partenaire passe de `partner_user` à `partner_users` (décision
 * 2026-12-05-table-partner-users), au pluriel comme `partner_invitations`. Ses lignes, ses colonnes et ses clés restent.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('partner_user', 'partner_users');
    }

    public function down(): void
    {
        Schema::rename('partner_users', 'partner_user');
    }
};
