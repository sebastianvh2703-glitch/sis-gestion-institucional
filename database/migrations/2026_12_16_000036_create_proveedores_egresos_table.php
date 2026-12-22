<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proveedores_egresos', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->unsignedBigInteger('sede_id');
            $table->unsignedBigInteger('caja_id')->nullable();
            $table->string('ruc_proveedor', 15)->nullable();
            $table->string('razon_social_proveedor', 180);
            $table->string('concepto_egreso', 255);
            $table->enum('tipo_documento_sustento', ['factura', 'boleta', 'recibo_honorarios', 'vale_interno']);
            $table->string('numero_documento', 80);
            $table->decimal('monto', 10, 2);
            $table->date('fecha_egreso');
            $table->unsignedBigInteger('usuario_registro_id');
            $table->timestamps();

            $table->foreign('sede_id', 'fk_pe_sede')->references('id')->on('sedes')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('caja_id', 'fk_pe_caja')->references('id')->on('cajas_chicas')
                ->cascadeOnUpdate()->nullOnDelete();
            $table->foreign('usuario_registro_id', 'fk_pe_user')->references('id')->on('users')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->index(['sede_id', 'fecha_egreso'], 'ix_pe_sede_fecha');
            $table->index(['caja_id', 'fecha_egreso'], 'ix_pe_caja_fecha');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proveedores_egresos');
    }
};
