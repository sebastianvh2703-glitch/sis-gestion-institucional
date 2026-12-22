<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movimientos_matricula', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->unsignedBigInteger('matricula_id');
            $table->unsignedBigInteger('seccion_origen_id')->nullable();
            $table->unsignedBigInteger('seccion_destino_id')->nullable();
            $table->enum('tipo_movimiento', ['cambio_seccion', 'cambio_sede', 'retiro', 'traslado_externo']);
            $table->text('motivo');
            $table->date('fecha_efectiva');
            $table->unsignedBigInteger('usuario_id');
            $table->timestamps();

            $table->foreign('matricula_id', 'fk_mov_mat')->references('id')->on('matriculas')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('seccion_origen_id', 'fk_mov_sec_ori')->references('id')->on('secciones')
                ->cascadeOnUpdate()->nullOnDelete();
            $table->foreign('seccion_destino_id', 'fk_mov_sec_des')->references('id')->on('secciones')
                ->cascadeOnUpdate()->nullOnDelete();
            $table->foreign('usuario_id', 'fk_mov_user')->references('id')->on('users')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->index(['matricula_id', 'fecha_efectiva'], 'ix_mov_mat_fecha');
            $table->index(['tipo_movimiento', 'fecha_efectiva'], 'ix_mov_tipo_fecha');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movimientos_matricula');
    }
};
