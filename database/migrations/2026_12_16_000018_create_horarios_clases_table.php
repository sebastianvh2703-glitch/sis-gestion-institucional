<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('horarios_clases', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->unsignedBigInteger('asignacion_docente_id');
            $table->unsignedTinyInteger('dia_semana')->comment('ISO-8601: lunes=1 hasta domingo=7.');
            $table->time('hora_inicio');
            $table->time('hora_fin');
            $table->string('aula', 80)->nullable();
            $table->string('meet_link', 500)->nullable();
            $table->timestamps();

            $table->foreign('asignacion_docente_id', 'fk_hor_asig')->references('id')->on('asignaciones_docentes')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->unique(['asignacion_docente_id', 'dia_semana', 'hora_inicio'], 'uk_hor_asig_dia_ini');
            $table->index(['dia_semana', 'hora_inicio', 'hora_fin'], 'ix_hor_dia_horas');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('horarios_clases');
    }
};
