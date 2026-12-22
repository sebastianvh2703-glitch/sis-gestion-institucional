<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calificaciones_finales_area', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->unsignedBigInteger('matricula_id');
            $table->unsignedBigInteger('malla_curricular_id');
            $table->string('calificacion_anual_literal', 5)->nullable();
            $table->decimal('calificacion_anual_numerica', 5, 2)->nullable();
            $table->boolean('requiere_recuperacion')->default(false);
            $table->string('nota_recuperacion_literal', 5)->nullable();
            $table->decimal('nota_recuperacion_numerica', 5, 2)->nullable();
            $table->string('calificacion_final_acta', 5);
            $table->enum('estado_final', ['aprobado', 'desaprobado', 'postergado'])->default('postergado');
            $table->timestamps();

            $table->foreign('matricula_id', 'fk_calf_mat')->references('id')->on('matriculas')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('malla_curricular_id', 'fk_calf_malla')->references('id')->on('malla_curricular')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->unique(['matricula_id', 'malla_curricular_id'], 'uk_calf_mat_malla');
            $table->index(['estado_final', 'requiere_recuperacion'], 'ix_calf_estado_recup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calificaciones_finales_area');
    }
};
