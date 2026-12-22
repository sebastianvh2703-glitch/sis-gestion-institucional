<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_conversaciones', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->unsignedBigInteger('anio_escolar_id');
            $table->enum('tipo', ['docente_apoderado', 'coordinacion_apoderado', 'administracion_apoderado', 'interno_personal']);
            $table->unsignedBigInteger('seccion_id')->nullable();
            $table->unsignedBigInteger('malla_curricular_id')->nullable();
            $table->unsignedBigInteger('estudiante_referencia_id')->nullable();
            $table->enum('estado', ['activa', 'archivada', 'bloqueada_por_direccion'])->default('activa');
            $table->dateTime('ultimo_mensaje_at')->nullable();
            $table->timestamps();

            $table->foreign('anio_escolar_id', 'fk_chatc_anio')->references('id')->on('anios_escolares')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('seccion_id', 'fk_chatc_seccion')->references('id')->on('secciones')->cascadeOnUpdate()->nullOnDelete();
            $table->foreign('malla_curricular_id', 'fk_chatc_malla')->references('id')->on('malla_curricular')->cascadeOnUpdate()->nullOnDelete();
            $table->foreign('estudiante_referencia_id', 'fk_chatc_estudiante')->references('id')->on('estudiantes')->cascadeOnUpdate()->nullOnDelete();
            $table->index(['anio_escolar_id', 'estado', 'ultimo_mensaje_at'], 'ix_chatc_anio_estado_fecha');
            $table->index(['seccion_id', 'tipo', 'estado'], 'ix_chatc_seccion_tipo_estado');
            $table->index(['estudiante_referencia_id', 'estado'], 'ix_chatc_estudiante_estado');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_conversaciones');
    }
};
