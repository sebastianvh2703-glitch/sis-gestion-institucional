<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('periodos_evaluacion', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->foreignId('anio_escolar_id')->constrained('anios_escolares')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->enum('tipo_periodo', ['bimestre', 'trimestre', 'semestre']);
            $table->string('nombre', 80);
            $table->unsignedTinyInteger('numero_orden');
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->dateTime('fecha_cierre_notas')->nullable()
                ->comment('Fecha y hora efectiva de cierre de captura de notas del período.');
            $table->enum('estado', ['pendiente', 'abierto', 'cerrado'])->default('pendiente')
                ->comment('Cerrado bloquea la edición ordinaria de notas del período.');
            $table->timestamps();

            $table->unique(['anio_escolar_id', 'numero_orden'], 'uk_per_anio_orden');
            $table->index(['anio_escolar_id', 'estado'], 'ix_per_anio_estado');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('periodos_evaluacion');
    }
};
