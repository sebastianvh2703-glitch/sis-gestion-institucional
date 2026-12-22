<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pago_detalles', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->unsignedBigInteger('pago_id');
            $table->unsignedBigInteger('cuenta_por_cobrar_id');
            $table->decimal('monto_aplicado', 10, 2);
            $table->timestamps();

            $table->foreign('pago_id', 'fk_pd_pago')->references('id')->on('pagos_recibos')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('cuenta_por_cobrar_id', 'fk_pd_cxc')->references('id')->on('cuentas_por_cobrar')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->unique(['pago_id', 'cuenta_por_cobrar_id'], 'uk_pd_pago_cxc');
            $table->index('cuenta_por_cobrar_id', 'ix_pd_cxc');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pago_detalles');
    }
};
