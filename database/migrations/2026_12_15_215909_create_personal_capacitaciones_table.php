<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('personal_capacitaciones', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->foreignId('personal_id')->constrained('personal_institucional')
                ->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('titulo', 180);
            $table->string('institucion_emisora', 180)->nullable();
            $table->unsignedSmallInteger('horas_lectivas')->nullable();
            $table->date('fecha_obtencion')->nullable();
            $table->string('archivo_certificado_path')->nullable();
            $table->timestamps();

            $table->index(['personal_id', 'fecha_obtencion'], 'ix_cap_per_fecha');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personal_capacitaciones');
    }
};
