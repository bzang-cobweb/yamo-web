<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Les lectures d'une conversation au back-office depuis un signalement : qui, quand, laquelle (contrat
 * 2026-12-20-conversations-signalees).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_report_conversation_reads', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('member_report_id')->constrained('member_reports')->cascadeOnDelete();
            $table->foreignId('conversation_id')->constrained('conversations')->cascadeOnDelete();
            $table->foreignId('reader_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('read_at');
            $table->index(['member_report_id', 'read_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_report_conversation_reads');
    }
};
