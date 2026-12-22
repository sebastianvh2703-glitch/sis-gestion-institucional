<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cajas_chicas', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->unsignedBigInteger('sede_id');
            $table->unsignedBigInteger('usuario_cajero_id');
            $table->dateTime('fecha_apertura');
            $table->dateTime('fecha_cierre')->nullable();
            $table->decimal('monto_inicial', 10, 2);
            $table->decimal('monto_sistema_cierre', 10, 2)->nullable();
            $table->decimal('monto_fisico_declarado', 10, 2)->nullable();
            $table->enum('estado', ['abierta', 'cerrada'])->default('abierta');
            $table->text('observaciones')->nullable();
            $table->timestamps();

            $table->foreign('sede_id', 'fk_caja_sede')->references('id')->on('sedes')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('usuario_cajero_id', 'fk_caja_user')->references('id')->on('users')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->index(['sede_id', 'usuario_cajero_id', 'estado'], 'ix_caja_sede_user_estado');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cajas_chicas');
    }
};
