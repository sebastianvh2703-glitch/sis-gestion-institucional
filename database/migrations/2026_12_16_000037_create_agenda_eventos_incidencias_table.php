<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agenda_eventos_incidencias', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->unsignedBigInteger('matricula_id');
            $table->unsignedBigInteger('autor_id');
            $table->enum('tipo', ['tarea', 'conducta_positiva', 'conducta_negativa', 'incidencia_medica', 'comunicado_aula', 'citacion']);
            $table->string('titulo', 180);
            $table->text('descripcion');
            $table->string('sticker_codigo', 50)->nullable();
            $table->date('fecha_evento');
            $table->dateTime('fecha_entrega')->nullable();
            $table->boolean('requiere_firma_padre')->default(true);
            $table->unsignedBigInteger('firmado_por_apoderado_id')->nullable();
            $table->dateTime('fecha_firma_lectura')->nullable();
            $table->timestamps();

            $table->foreign('matricula_id', 'fk_age_mat')->references('id')->on('matriculas')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('autor_id', 'fk_age_autor')->references('id')->on('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('firmado_por_apoderado_id', 'fk_age_apod')->references('id')->on('apoderados')->cascadeOnUpdate()->nullOnDelete();
            $table->index(['matricula_id', 'tipo', 'fecha_evento'], 'ix_age_mat_tipo_fecha');
            $table->index(['autor_id', 'fecha_evento'], 'ix_age_autor_fecha');
            $table->index(['requiere_firma_padre', 'fecha_firma_lectura'], 'ix_age_firma_estado');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agenda_eventos_incidencias');
    }
};
