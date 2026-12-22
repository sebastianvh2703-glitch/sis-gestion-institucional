<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pagos_recibos', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->unsignedBigInteger('sede_id');
            $table->unsignedBigInteger('caja_id')->nullable();
            $table->unsignedBigInteger('apoderado_pagador_id')->nullable();
            $table->string('numero_operacion_interna', 50)->comment('Identificador interno único, no es el número de comprobante SUNAT.');
            $table->dateTime('fecha_pago');
            $table->enum('metodo_pago', ['efectivo', 'transferencia', 'recaudacion_bancaria', 'tarjeta_pos', 'billetera_digital_qr']);
            $table->enum('banco_origen', ['BCP', 'BBVA', 'INTERBANK', 'SCOTIABANK', 'BANBIF', 'OTRO'])->nullable();
            $table->string('numero_operacion_bancaria', 100)->nullable();
            $table->decimal('monto_pagado', 10, 2);
            $table->enum('estado', ['procesado', 'anulado'])->default('procesado');
            $table->unsignedBigInteger('usuario_registro_id');
            $table->timestamps();

            $table->foreign('sede_id', 'fk_pago_sede')->references('id')->on('sedes')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('caja_id', 'fk_pago_caja')->references('id')->on('cajas_chicas')
                ->cascadeOnUpdate()->nullOnDelete();
            $table->foreign('apoderado_pagador_id', 'fk_pago_apod')->references('id')->on('apoderados')
                ->cascadeOnUpdate()->nullOnDelete();
            $table->foreign('usuario_registro_id', 'fk_pago_user')->references('id')->on('users')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->unique('numero_operacion_interna', 'uk_pago_operacion');
            $table->index(['sede_id', 'fecha_pago', 'estado'], 'ix_pago_sede_fecha_estado');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagos_recibos');
    }
};
