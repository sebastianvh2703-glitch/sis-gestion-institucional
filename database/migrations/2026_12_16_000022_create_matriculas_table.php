<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('matriculas', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->string('codigo_matricula', 30)->comment('Código interno único de la matrícula.');
            $table->unsignedBigInteger('anio_escolar_id');
            $table->unsignedBigInteger('estudiante_id');
            $table->unsignedBigInteger('seccion_id');
            $table->date('fecha_matricula');
            $table->enum('tipo_matricula', ['regular', 'traslado_ingreso', 'reincorporacion'])->default('regular');
            $table->enum('condicion', ['promovido', 'repitente', 'ingreso_nuevo'])->default('ingreso_nuevo');
            $table->enum('estado', ['pre_matriculado', 'matriculado', 'trasladado_salida', 'retirado'])->default('matriculado')
                ->comment('Los estados matriculado y pre_matriculado reservan una vacante.');
            $table->text('observaciones')->nullable();
            $table->unsignedBigInteger('usuario_registro_id');
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('anio_escolar_id', 'fk_mat_anio')->references('id')->on('anios_escolares')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('estudiante_id', 'fk_mat_est')->references('id')->on('estudiantes')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('seccion_id', 'fk_mat_sec')->references('id')->on('secciones')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('usuario_registro_id', 'fk_mat_user')->references('id')->on('users')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->unique('codigo_matricula', 'uk_mat_codigo');
            $table->unique(['anio_escolar_id', 'estudiante_id'], 'uk_matricula_anio_est');
            $table->index(['seccion_id', 'estado'], 'ix_mat_sec_estado');
            $table->index(['anio_escolar_id', 'estado'], 'ix_mat_anio_estado');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('matriculas');
    }
};
