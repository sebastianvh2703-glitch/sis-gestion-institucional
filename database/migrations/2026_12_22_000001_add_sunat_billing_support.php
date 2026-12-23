<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $siteColumns = [
            'serie_boleta' => 'B001',
            'serie_factura' => 'F001',
            'serie_nota_credito_boleta' => 'BC01',
            'serie_nota_credito_factura' => 'FC01',
        ];
        foreach ($siteColumns as $column => $default) {
            if (! Schema::hasColumn('sedes', $column)) {
                Schema::table('sedes', fn (Blueprint $table) => $table->string($column, 4)->default($default));
            }
        }
        if (! Schema::hasColumn('conceptos_cobro', 'tipo_afectacion_igv')) {
            Schema::table('conceptos_cobro', fn (Blueprint $table) => $table->string('tipo_afectacion_igv', 2)->default('20'));
        }

        Schema::table('comprobantes_electronicos', function (Blueprint $table): void {
            $table->string('estado_sunat', 40)->default('pendiente_envio')->change();
        });
        $voucherColumns = [
            'op_gravada' => fn (Blueprint $table) => $table->decimal('op_gravada', 10, 2)->default(0.00),
            'op_exonerada' => fn (Blueprint $table) => $table->decimal('op_exonerada', 10, 2)->default(0.00),
            'comprobante_referencia_id' => fn (Blueprint $table) => $table->unsignedBigInteger('comprobante_referencia_id')->nullable(),
            'motivo_nota_credito_codigo' => fn (Blueprint $table) => $table->string('motivo_nota_credito_codigo', 2)->nullable(),
            'motivo_nota_credito_descripcion' => fn (Blueprint $table) => $table->string('motivo_nota_credito_descripcion', 255)->nullable(),
            'sunat_codigo_respuesta' => fn (Blueprint $table) => $table->string('sunat_codigo_respuesta', 20)->nullable(),
            'sunat_mensaje_respuesta' => fn (Blueprint $table) => $table->text('sunat_mensaje_respuesta')->nullable(),
            'sunat_enviado_at' => fn (Blueprint $table) => $table->dateTime('sunat_enviado_at')->nullable(),
            'payload_sunat_json' => fn (Blueprint $table) => $table->json('payload_sunat_json')->nullable(),
        ];
        foreach ($voucherColumns as $column => $definition) {
            if (! Schema::hasColumn('comprobantes_electronicos', $column)) {
                Schema::table('comprobantes_electronicos', $definition);
            }
        }

        if (! Schema::hasIndex('comprobantes_electronicos', 'ix_cpe_pago_tipo')) {
            Schema::table('comprobantes_electronicos', fn (Blueprint $table) =>
                $table->index(['pago_id', 'tipo_comprobante'], 'ix_cpe_pago_tipo'));
        }
        if (Schema::hasIndex('comprobantes_electronicos', 'uk_cpe_pago', 'unique')) {
            Schema::table('comprobantes_electronicos', fn (Blueprint $table) =>
                $table->dropUnique('uk_cpe_pago'));
        }
        if (! Schema::hasIndex('comprobantes_electronicos', 'ix_cpe_referencia_tipo')) {
            Schema::table('comprobantes_electronicos', fn (Blueprint $table) =>
                $table->index(['comprobante_referencia_id', 'tipo_comprobante'], 'ix_cpe_referencia_tipo'));
        }
        if (! collect(Schema::getForeignKeys('comprobantes_electronicos'))->contains('name', 'fk_cpe_referencia')) {
            Schema::table('comprobantes_electronicos', fn (Blueprint $table) =>
                $table->foreign('comprobante_referencia_id', 'fk_cpe_referencia')
                    ->references('id')->on('comprobantes_electronicos')
                    ->cascadeOnUpdate()->nullOnDelete());
        }

        DB::table('comprobantes_electronicos')
            ->where('estado_sunat', 'anulado_comunicacion_baja')
            ->update(['estado_sunat' => 'anulado']);
        DB::table('comprobantes_electronicos')
            ->where('igv', '0.00')
            ->where('op_gravada', '0.00')
            ->where('op_exonerada', '0.00')
            ->update(['op_exonerada' => DB::raw('subtotal')]);
    }

    public function down(): void
    {
        $duplicatePayment = DB::table('comprobantes_electronicos')
            ->select('pago_id')->groupBy('pago_id')->havingRaw('COUNT(*) > 1')->exists();
        if ($duplicatePayment) {
            throw new RuntimeException(
                'No se puede revertir SUNAT: existen pagos con más de un comprobante emitido.',
            );
        }

        DB::table('comprobantes_electronicos')
            ->where('estado_sunat', 'anulado')
            ->update(['estado_sunat' => 'anulado_comunicacion_baja']);

        Schema::table('comprobantes_electronicos', function (Blueprint $table): void {
            $table->dropForeign('fk_cpe_referencia');
            $table->unique('pago_id', 'uk_cpe_pago');
            $table->dropIndex('ix_cpe_pago_tipo');
            $table->dropIndex('ix_cpe_referencia_tipo');
            $table->dropColumn([
                'op_gravada',
                'op_exonerada',
                'comprobante_referencia_id',
                'motivo_nota_credito_codigo',
                'motivo_nota_credito_descripcion',
                'sunat_codigo_respuesta',
                'sunat_mensaje_respuesta',
                'sunat_enviado_at',
                'payload_sunat_json',
            ]);
            $table->string('estado_sunat', 40)->default('pendiente_envio')->change();
        });

        if (Schema::hasColumn('conceptos_cobro', 'tipo_afectacion_igv')) {
            Schema::table('conceptos_cobro', fn (Blueprint $table) => $table->dropColumn('tipo_afectacion_igv'));
        }

        $siteColumns = ['serie_boleta', 'serie_factura', 'serie_nota_credito_boleta', 'serie_nota_credito_factura'];
        if (Schema::hasColumns('sedes', $siteColumns)) {
            Schema::table('sedes', fn (Blueprint $table) => $table->dropColumn($siteColumns));
        }
    }
};
