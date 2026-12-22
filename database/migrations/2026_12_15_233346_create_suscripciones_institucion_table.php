<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suscripciones_institucion', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->foreignId('institucion_id')->constrained('instituciones')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('plan_id')->constrained('planes_suscripcion')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->enum('ciclo', ['trial', 'mensual', 'anual']);
            $table->date('fecha_inicio');
            $table->date('fecha_fin')->nullable();
            $table->enum('estado', ['trial', 'activa', 'por_vencer', 'suspendida'])->default('trial');
            $table->json('limites_override_json')->nullable()
                ->comment('Límites puntuales acordados para esta institución; prevalecen sobre el plan.');
            $table->timestamps();

            $table->index(['institucion_id', 'estado'], 'ix_sub_inst_estado');
            $table->index(['plan_id', 'estado'], 'ix_sub_plan_estado');
            $table->index(['estado', 'fecha_fin'], 'ix_sub_estado_fin');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('suscripciones_institucion');
    }
};
