<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calificaciones_detalle', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->unsignedBigInteger('matricula_id');
            $table->unsignedBigInteger('criterio_evaluacion_id');
            $table->string('valor_literal', 5)->nullable();
            $table->decimal('valor_numerico', 5, 2)->nullable();
            $table->text('comentario_docente')->nullable();
            $table->enum('origen', ['manual', 'excel_paste', 'google_classroom', 'recuperacion'])->default('manual');
            $table->boolean('es_extemporanea')->default(false)
                ->comment('Marca notas registradas después del cierre autorizado por el año escolar.');
            $table->unsignedBigInteger('docente_registro_id');
            $table->timestamps();

            $table->foreign('matricula_id', 'fk_cald_mat')->references('id')->on('matriculas')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('criterio_evaluacion_id', 'fk_cald_crit')->references('id')->on('criterios_evaluacion')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('docente_registro_id', 'fk_cald_user')->references('id')->on('users')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->unique(['matricula_id', 'criterio_evaluacion_id'], 'uk_cal_mat_crit');
            $table->index(['criterio_evaluacion_id', 'updated_at'], 'ix_cald_crit_updated');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calificaciones_detalle');
    }
};
