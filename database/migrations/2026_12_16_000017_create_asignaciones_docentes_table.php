<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asignaciones_docentes', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->unsignedBigInteger('seccion_id');
            $table->unsignedBigInteger('malla_curricular_id');
            $table->unsignedBigInteger('docente_id');
            $table->boolean('es_titular')->default(true);
            $table->date('fecha_inicio');
            $table->date('fecha_fin')->nullable();
            $table->timestamps();

            $table->foreign('seccion_id', 'fk_asig_sec')->references('id')->on('secciones')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('malla_curricular_id', 'fk_asig_malla')->references('id')->on('malla_curricular')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('docente_id', 'fk_asig_doc')->references('id')->on('personal_institucional')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->unique(['seccion_id', 'malla_curricular_id', 'docente_id'], 'uk_asig_sec_mal_doc');
            $table->index(['docente_id', 'fecha_inicio', 'fecha_fin'], 'ix_asig_doc_vigencia');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asignaciones_docentes');
    }
};
