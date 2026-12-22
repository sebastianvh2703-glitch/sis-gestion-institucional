<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asistencias', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->unsignedBigInteger('matricula_id');
            $table->date('fecha');
            $table->unsignedBigInteger('asignacion_docente_id')->nullable()
                ->comment('Vacío para control general de ingreso; asignación para asistencia por curso.');
            $table->enum('estado', ['presente', 'tardanza_injustificada', 'tardanza_justificada', 'falta_injustificada', 'falta_justificada']);
            $table->time('hora_registro')->nullable();
            $table->enum('origen', ['docente_web', 'porteria_qr', 'google_meet'])->default('docente_web');
            $table->string('observacion', 255)->nullable();
            $table->unsignedBigInteger('usuario_registro_id');
            $table->timestamps();

            $table->foreign('matricula_id', 'fk_asis_mat')->references('id')->on('matriculas')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('asignacion_docente_id', 'fk_asis_asig')->references('id')->on('asignaciones_docentes')
                ->cascadeOnUpdate()->nullOnDelete();
            $table->foreign('usuario_registro_id', 'fk_asis_user')->references('id')->on('users')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->index(['fecha', 'matricula_id', 'asignacion_docente_id'], 'ix_asist_fecha_mat_asig');
            $table->index(['matricula_id', 'fecha', 'estado'], 'ix_asis_mat_fecha_estado');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asistencias');
    }
};
