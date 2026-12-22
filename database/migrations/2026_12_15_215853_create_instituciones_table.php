<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('instituciones', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->string('ruc', 11)->comment('RUC de 11 dígitos registrado ante SUNAT.');
            $table->string('razon_social', 180);
            $table->string('nombre_comercial', 150)->nullable();
            $table->string('codigo_modular_general', 15)->nullable()
                ->comment('Código modular Minedu de la institución; se conserva como texto para mantener ceros iniciales.');
            $table->string('logo_path')->nullable();
            $table->string('direccion_fiscal', 255)->nullable();
            $table->string('telefono', 30)->nullable();
            $table->string('email_contacto', 150)->nullable();
            $table->json('configuracion_json')->nullable()
                ->comment('Configuración institucional extensible: moneda, zona horaria y políticas de redondeo.');
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->unique('ruc', 'uk_inst_ruc');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('instituciones');
    }
};
