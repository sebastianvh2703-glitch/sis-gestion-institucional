<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('anios_escolares', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->foreignId('institucion_id')->constrained('instituciones')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->unsignedSmallInteger('anio')->comment('Año calendario del período escolar, por ejemplo 2026.');
            $table->string('nombre', 100);
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->enum('estado', ['planificacion', 'activo', 'cerrado'])->default('planificacion')
                ->comment('Cerrado indica que el año escolar ya no admite operaciones ordinarias.');
            $table->boolean('permitir_notas_extemporaneas')->default(false)
                ->comment('Habilita el registro tardío de notas bajo autorización y auditoría.');
            $table->timestamps();

            $table->unique(['institucion_id', 'anio'], 'uk_anio_inst_anio');
            $table->index(['institucion_id', 'estado'], 'ix_anio_inst_estado');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anios_escolares');
    }
};
