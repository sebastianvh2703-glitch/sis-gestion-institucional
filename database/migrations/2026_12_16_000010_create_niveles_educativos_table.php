<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('niveles_educativos', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->unsignedBigInteger('sede_id');
            $table->string('codigo_modular', 15)->comment('Código modular Minedu del servicio educativo en esta sede.');
            $table->enum('nombre', ['Inicial', 'Primaria', 'Secundaria']);
            $table->enum('tipo_calificacion', ['literal', 'vigesimal', 'mixto'])
                ->comment('Inicial/Primaria suelen evaluar literal; Secundaria admite esquema mixto.');
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->foreign('sede_id', 'fk_niv_sede')->references('id')->on('sedes')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->unique(['sede_id', 'codigo_modular'], 'uk_niv_sede_codmod');
            $table->unique(['sede_id', 'nombre'], 'uk_niv_sede_nombre');
            $table->index(['sede_id', 'activo'], 'ix_niv_sede_activo');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('niveles_educativos');
    }
};
