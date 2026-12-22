<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calificaciones_competencia_periodo', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->unsignedBigInteger('matricula_id');
            $table->unsignedBigInteger('competencia_id');
            $table->unsignedBigInteger('periodo_id');
            $table->string('nivel_logro_literal', 5)->nullable();
            $table->decimal('promedio_numerico', 5, 2)->nullable();
            $table->text('conclusion_descriptiva')->nullable()->comment('Conclusión pedagógica descriptiva obligatoria para el reporte EBR.');
            $table->boolean('bloqueado')->default(false);
            $table->timestamps();

            $table->foreign('matricula_id', 'fk_calcp_mat')->references('id')->on('matriculas')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('competencia_id', 'fk_calcp_comp')->references('id')->on('competencias')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('periodo_id', 'fk_calcp_periodo')->references('id')->on('periodos_evaluacion')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->unique(['matricula_id', 'competencia_id', 'periodo_id'], 'uk_calcp_mat_comp_per');
            $table->index(['periodo_id', 'competencia_id'], 'ix_calcp_per_comp');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calificaciones_competencia_periodo');
    }
};
