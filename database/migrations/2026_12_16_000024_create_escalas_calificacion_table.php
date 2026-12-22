<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('escalas_calificacion', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->unsignedBigInteger('institucion_id');
            $table->unsignedBigInteger('nivel_id')->nullable();
            $table->string('codigo', 10)->comment('Código literal MINEDU o marca vigesimal visible en libreta.');
            $table->string('etiqueta', 100);
            $table->decimal('valor_numerico_min', 5, 2);
            $table->decimal('valor_numerico_max', 5, 2);
            $table->decimal('valor_equivalente', 5, 2)->comment('Conversión numérica interna para consolidar aprendizajes.');
            $table->boolean('es_aprobatorio')->default(true);
            $table->string('color_hex', 7)->default('#64748B');
            $table->timestamps();

            $table->foreign('institucion_id', 'fk_esc_inst')->references('id')->on('instituciones')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('nivel_id', 'fk_esc_niv')->references('id')->on('niveles_educativos')
                ->cascadeOnUpdate()->nullOnDelete();
            $table->unique(['institucion_id', 'nivel_id', 'codigo'], 'uk_esc_inst_niv_cod');
            $table->index(['institucion_id', 'nivel_id'], 'ix_esc_inst_nivel');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('escalas_calificacion');
    }
};
