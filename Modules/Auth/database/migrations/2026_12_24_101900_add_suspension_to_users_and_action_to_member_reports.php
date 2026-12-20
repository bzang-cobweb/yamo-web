<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Suspendre un compte, et la suite donnée à un signalement (contrat 2026-12-20-suspension-et-suite-des-signalements) :
 * la date, le motif et l'auteur d'une suspension ; la mesure prise et une note interne sur un signalement. Additive.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->timestamp('suspended_at')->nullable();
            $table->text('suspension_reason')->nullable();
            $table->foreignId('suspended_by')->nullable()->constrained('users')->nullOnDelete();
        });
        Schema::table('member_reports', function (Blueprint $table): void {
            $table->string('action', 30)->nullable()->after('message');
            $table->text('note')->nullable()->after('action');
        });
    }

    public function down(): void
    {
        Schema::table('member_reports', function (Blueprint $table): void {
            $table->dropColumn(['action', 'note']);
        });
        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('suspended_by');
            $table->dropColumn(['suspended_at', 'suspension_reason']);
        });
    }
};
