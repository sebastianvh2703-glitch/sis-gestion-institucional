<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conceptos_cobro', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->unsignedBigInteger('institucion_id');
            $table->string('codigo_interno', 40);
            $table->string('nombre', 180);
            $table->enum('tipo', ['matricula', 'pension', 'materiales', 'tramite', 'otro']);
            $table->decimal('monto_base', 10, 2);
            $table->boolean('afecto_mora')->default(true);
            $table->decimal('mora_diaria', 10, 2)->default(0.00);
            $table->string('codigo_producto_sunat', 30)->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->foreign('institucion_id', 'fk_conc_inst')->references('id')->on('instituciones')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->unique(['institucion_id', 'codigo_interno'], 'uk_conc_inst_codigo');
            $table->index(['institucion_id', 'activo', 'tipo'], 'ix_conc_inst_activo_tipo');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conceptos_cobro');
    }
};
