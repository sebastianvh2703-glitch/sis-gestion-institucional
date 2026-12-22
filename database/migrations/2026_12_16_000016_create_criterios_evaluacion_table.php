<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('criterios_evaluacion', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->unsignedBigInteger('malla_curricular_id');
            $table->unsignedBigInteger('competencia_id');
            $table->unsignedBigInteger('periodo_id');
            $table->enum('tipo_matriz', ['academico', 'conducta', 'tutoria', 'padres'])->default('academico');
            $table->string('nombre', 255);
            $table->decimal('peso_porcentual', 5, 2)
                ->comment('Peso del criterio dentro de la competencia y período, en porcentaje.');
            $table->unsignedTinyInteger('orden');
            $table->timestamps();

            $table->foreign('malla_curricular_id', 'fk_crit_malla')->references('id')->on('malla_curricular')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('competencia_id', 'fk_crit_comp')->references('id')->on('competencias')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('periodo_id', 'fk_crit_periodo')->references('id')->on('periodos_evaluacion')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->unique(['malla_curricular_id', 'competencia_id', 'periodo_id', 'tipo_matriz', 'orden'], 'uk_crit_mal_comp_per_ord');
            $table->index(['periodo_id', 'malla_curricular_id'], 'ix_crit_per_malla');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('criterios_evaluacion');
    }
};
