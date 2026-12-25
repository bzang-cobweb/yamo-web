<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Un séjour déclaré « n'a pas eu lieu » : la contestation de l'autre membre et la décision de l'équipe (contrat
 * 2026-12-25-sejour-qui-n-a-pas-eu-lieu). La déclaration elle-même est une annulation : sa raison, sa date, son message.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->timestamp('contested_at')->nullable()->after('cancelled_late');
            $table->text('contest_message')->nullable()->after('contested_at');
            $table->string('no_stay_decision', 16)->nullable()->after('contest_message');
            $table->text('no_stay_note')->nullable()->after('no_stay_decision');
            $table->timestamp('no_stay_decided_at')->nullable()->after('no_stay_note');
            $table->foreignId('no_stay_decided_by')->nullable()->after('no_stay_decided_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('no_stay_decided_by');
            $table->dropColumn(['contested_at', 'contest_message', 'no_stay_decision', 'no_stay_note', 'no_stay_decided_at']);
        });
    }
};
