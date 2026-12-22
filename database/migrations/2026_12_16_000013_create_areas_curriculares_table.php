<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('areas_curriculares', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->unsignedBigInteger('nivel_id');
            $table->string('codigo_siagie', 15)->comment('Código curricular de referencia para reportes SIAGIE.');
            $table->string('nombre', 150);
            $table->string('abreviatura', 10);
            $table->boolean('es_oficial_minedu')->default(true);
            $table->unsignedTinyInteger('orden_libreta');
            $table->timestamps();

            $table->foreign('nivel_id', 'fk_are_niv')->references('id')->on('niveles_educativos')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->unique(['nivel_id', 'codigo_siagie'], 'uk_are_niv_siagie');
            $table->unique(['nivel_id', 'nombre'], 'uk_are_niv_nombre');
            $table->index(['nivel_id', 'orden_libreta'], 'ix_are_niv_orden');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('areas_curriculares');
    }
};
