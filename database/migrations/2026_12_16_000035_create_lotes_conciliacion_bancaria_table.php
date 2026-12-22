<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lotes_conciliacion_bancaria', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->unsignedBigInteger('sede_id');
            $table->string('banco', 30);
            $table->string('nombre_archivo', 255);
            $table->dateTime('fecha_proceso');
            $table->unsignedInteger('total_registros');
            $table->unsignedInteger('registros_conciliados');
            $table->unsignedInteger('registros_observados');
            $table->decimal('monto_total_conciliado', 12, 2);
            $table->unsignedBigInteger('usuario_id');
            $table->timestamps();

            $table->foreign('sede_id', 'fk_lcb_sede')->references('id')->on('sedes')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('usuario_id', 'fk_lcb_user')->references('id')->on('users')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->index(['sede_id', 'fecha_proceso'], 'ix_lcb_sede_fecha');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lotes_conciliacion_bancaria');
    }
};
