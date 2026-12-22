<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cuentas_por_cobrar', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->unsignedBigInteger('matricula_id');
            $table->unsignedBigInteger('concepto_id');
            $table->string('descripcion_cuota', 180);
            $table->date('fecha_emision');
            $table->date('fecha_vencimiento');
            $table->decimal('monto_original', 10, 2);
            $table->decimal('descuento_beca', 10, 2)->default(0.00);
            $table->decimal('mora_acumulada', 10, 2)->default(0.00);
            $table->decimal('monto_total', 10, 2);
            $table->decimal('saldo_pendiente', 10, 2);
            $table->enum('estado', ['pendiente', 'pagado_parcial', 'pagado', 'vencido', 'anulado'])->default('pendiente');
            $table->timestamps();

            $table->foreign('matricula_id', 'fk_cxc_mat')->references('id')->on('matriculas')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('concepto_id', 'fk_cxc_conc')->references('id')->on('conceptos_cobro')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->unique(['matricula_id', 'concepto_id', 'descripcion_cuota'], 'uk_cxc_mat_conc_desc');
            $table->index(['fecha_vencimiento', 'estado', 'saldo_pendiente'], 'ix_cxc_venc_estado_saldo');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cuentas_por_cobrar');
    }
};
