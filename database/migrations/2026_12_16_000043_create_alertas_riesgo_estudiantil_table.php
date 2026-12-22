<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alertas_riesgo_estudiantil', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->unsignedBigInteger('matricula_id');
            $table->enum('tipo_riesgo', ['academico', 'asistencia', 'conductual', 'financiero_morosidad', 'integral']);
            $table->enum('nivel_severidad', ['bajo', 'medio', 'alto', 'critico']);
            $table->decimal('puntaje_riesgo', 5, 2);
            $table->json('factores_detectados_json');
            $table->enum('origen_deteccion', ['regla_sistema', 'reporte_docente', 'modelo_ia'])->default('regla_sistema');
            $table->enum('estado_atencion', ['pendiente', 'en_seguimiento', 'resuelto'])->default('pendiente');
            $table->unsignedBigInteger('responsable_atencion_id')->nullable();
            $table->timestamps();

            $table->foreign('matricula_id', 'fk_alerta_mat')->references('id')->on('matriculas')
                ->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreign('responsable_atencion_id', 'fk_alerta_user')->references('id')->on('users')
                ->cascadeOnUpdate()->nullOnDelete();
            $table->unique(['matricula_id', 'tipo_riesgo', 'origen_deteccion'], 'uk_alerta_mat_tipo_origen');
            $table->index(['estado_atencion', 'nivel_severidad'], 'ix_alerta_estado_severidad');
            $table->index(['responsable_atencion_id', 'estado_atencion'], 'ix_alerta_resp_estado');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alertas_riesgo_estudiantil');
    }
};
