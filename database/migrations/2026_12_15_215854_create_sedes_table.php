<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sedes', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->foreignId('institucion_id')->constrained('instituciones')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->string('codigo_local', 10)->nullable()
                ->comment('Código de local Minedu; se almacena como texto para preservar ceros iniciales.');
            $table->string('nombre', 150);
            $table->string('direccion', 255)->nullable();
            $table->string('ubigeo', 6)->nullable()->comment('Código UBIGEO de seis dígitos.');
            $table->string('telefono', 30)->nullable();
            $table->boolean('es_principal')->default(false);
            $table->boolean('activo')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['institucion_id', 'codigo_local'], 'uk_sed_inst_local');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sedes');
    }
};
