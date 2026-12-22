<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comprobantes_electronicos', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->unsignedBigInteger('pago_id');
            $table->enum('tipo_comprobante', ['boleta', 'factura', 'nota_credito']);
            $table->string('serie', 4)->comment('Serie de comprobante; el correlativo se asigna por institución bajo bloqueo transaccional.');
            $table->unsignedBigInteger('correlativo');
            $table->string('cliente_tipo_doc', 3);
            $table->string('cliente_num_doc', 20);
            $table->string('cliente_nombre_razon', 180);
            $table->string('cliente_direccion', 255)->nullable();
            $table->decimal('subtotal', 10, 2);
            $table->decimal('igv', 10, 2)->default(0.00)->comment('Educación exonerada: se emite con IGV 0.00.');
            $table->decimal('total', 10, 2);
            $table->enum('estado_sunat', ['pendiente_envio', 'aceptado', 'rechazado', 'anulado_comunicacion_baja'])->default('pendiente_envio');
            $table->string('hash_cpe', 255)->nullable();
            $table->string('xml_path', 255)->nullable();
            $table->string('cdr_path', 255)->nullable();
            $table->string('pdf_ticket_path', 255)->nullable();
            $table->text('mensaje_respuesta_sunat')->nullable();
            $table->timestamps();

            $table->foreign('pago_id', 'fk_cpe_pago')->references('id')->on('pagos_recibos')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->unique('pago_id', 'uk_cpe_pago');
            $table->index(['estado_sunat', 'created_at'], 'ix_cpe_estado_fecha');
            $table->index(['serie', 'correlativo'], 'ix_cpe_serie_corr');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comprobantes_electronicos');
    }
};
