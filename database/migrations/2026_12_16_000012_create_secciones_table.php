<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('secciones', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->unsignedBigInteger('anio_escolar_id');
            $table->unsignedBigInteger('grado_id');
            $table->unsignedBigInteger('tutor_id')->nullable();
            $table->string('nombre', 60);
            $table->unsignedSmallInteger('aforo_maximo');
            $table->enum('turno', ['manana', 'tarde']);
            $table->string('aula_fisica', 80)->nullable();
            $table->string('google_classroom_id', 191)->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->foreign('anio_escolar_id', 'fk_sec_anio')->references('id')->on('anios_escolares')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('grado_id', 'fk_sec_grado')->references('id')->on('grados')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('tutor_id', 'fk_sec_tutor')->references('id')->on('personal_institucional')
                ->cascadeOnUpdate()->nullOnDelete();
            $table->unique(['anio_escolar_id', 'grado_id', 'nombre'], 'uk_sec_anio_gr_nom');
            $table->index(['anio_escolar_id', 'grado_id', 'activo'], 'ix_sec_anio_gr_act');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('secciones');
    }
};
