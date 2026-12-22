<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('estudiante_apoderado', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->unsignedBigInteger('estudiante_id');
            $table->unsignedBigInteger('apoderado_id');
            $table->enum('parentesco', ['padre', 'madre', 'tutor_legal', 'otro']);
            $table->boolean('es_responsable_economico')->default(false)
                ->comment('Indica quién asume la responsabilidad económica de la matrícula.');
            $table->boolean('es_contacto_emergencia')->default(false);
            $table->boolean('autorizado_recojo')->default(false)
                ->comment('Autorización explícita para recoger al estudiante; especialmente relevante en Inicial y Primaria.');
            $table->boolean('vive_con_estudiante')->default(false);
            $table->timestamps();

            $table->foreign('estudiante_id', 'fk_eap_est')->references('id')->on('estudiantes')
                ->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreign('apoderado_id', 'fk_eap_apo')->references('id')->on('apoderados')
                ->cascadeOnUpdate()->cascadeOnDelete();
            $table->unique(['estudiante_id', 'apoderado_id'], 'uk_eap_est_apo');
            $table->index(['apoderado_id', 'es_contacto_emergencia'], 'ix_eap_apo_emerg');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('estudiante_apoderado');
    }
};
