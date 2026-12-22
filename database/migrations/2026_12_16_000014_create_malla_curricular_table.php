<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('malla_curricular', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->unsignedBigInteger('anio_escolar_id');
            $table->unsignedBigInteger('grado_id');
            $table->unsignedBigInteger('area_id');
            $table->unsignedTinyInteger('horas_semanales');
            $table->decimal('peso_area', 5, 2)->default(100.00)
                ->comment('Peso del área para cálculos internos; no sustituye la evaluación por competencias.');
            $table->boolean('se_promedia')->default(true);
            $table->timestamps();

            $table->foreign('anio_escolar_id', 'fk_mal_anio')->references('id')->on('anios_escolares')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('grado_id', 'fk_mal_grado')->references('id')->on('grados')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('area_id', 'fk_mal_area')->references('id')->on('areas_curriculares')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->unique(['anio_escolar_id', 'grado_id', 'area_id'], 'uk_mal_anio_gr_are');
            $table->index(['anio_escolar_id', 'grado_id'], 'ix_mal_anio_grado');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('malla_curricular');
    }
};
