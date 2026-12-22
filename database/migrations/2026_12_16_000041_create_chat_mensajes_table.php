<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_mensajes', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->unsignedBigInteger('conversacion_id');
            $table->unsignedBigInteger('remitente_id');
            $table->enum('tipo_mensaje', ['texto', 'imagen', 'audio', 'documento'])->default('texto');
            $table->text('contenido')->nullable();
            $table->string('archivo_path', 255)->nullable();
            $table->boolean('flag_auditoria_alerta')->default(false);
            $table->string('motivo_alerta', 255)->nullable();
            $table->boolean('leido')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('conversacion_id', 'fk_chatm_conversacion')->references('id')->on('chat_conversaciones')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreign('remitente_id', 'fk_chatm_remitente')->references('id')->on('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->index(['conversacion_id', 'created_at'], 'ix_chatm_conv_fecha');
            $table->index(['conversacion_id', 'flag_auditoria_alerta', 'created_at'], 'ix_chatm_auditoria');
            $table->index(['remitente_id', 'created_at'], 'ix_chatm_remitente_fecha');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_mensajes');
    }
};
