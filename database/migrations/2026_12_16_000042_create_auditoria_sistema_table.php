<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auditoria_sistema', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->unsignedBigInteger('institucion_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('accion', 100);
            $table->string('tabla_afectada', 80);
            $table->unsignedBigInteger('registro_id');
            $table->json('valores_anteriores_json')->nullable();
            $table->json('valores_nuevos_json')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('institucion_id', 'fk_aud_inst')->references('id')->on('instituciones')
                ->cascadeOnUpdate()->nullOnDelete();
            $table->foreign('user_id', 'fk_aud_user')->references('id')->on('users')
                ->cascadeOnUpdate()->nullOnDelete();
            $table->index(['institucion_id', 'created_at'], 'ix_aud_inst_fecha');
            $table->index(['accion', 'created_at'], 'ix_aud_accion_fecha');
            $table->index(['tabla_afectada', 'registro_id'], 'ix_aud_tabla_registro');
            $table->index(['user_id', 'created_at'], 'ix_aud_user_fecha');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auditoria_sistema');
    }
};
