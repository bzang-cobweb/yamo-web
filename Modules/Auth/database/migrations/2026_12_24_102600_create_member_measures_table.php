<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Les mesures prises sur un membre, chacune avec son fil (contrat 2026-12-21-mesures-d-un-signalement) : avertissement,
 * annonce désactivée, compte suspendu, compte fermé ; le signalement, l'annonce et le motif quand il y en a un ; quand
 * elle a pris fin (annonce réactivée, compte réactivé ou restauré). Additive.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_measures', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('kind', 30);
            $table->foreignId('report_id')->nullable()->constrained('member_reports')->nullOnDelete();
            $table->foreignId('offer_id')->nullable()->constrained('offers')->nullOnDelete();
            $table->string('reason', 30)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_measures');
    }
};
