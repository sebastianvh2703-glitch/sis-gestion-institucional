<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_participantes', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->unsignedBigInteger('conversacion_id');
            $table->unsignedBigInteger('user_id');
            $table->string('rol_en_chat', 30);
            $table->boolean('puede_escribir')->default(true);
            $table->dateTime('ultimo_leido_at')->nullable();
            $table->timestamps();

            $table->foreign('conversacion_id', 'fk_chatp_conversacion')->references('id')->on('chat_conversaciones')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreign('user_id', 'fk_chatp_user')->references('id')->on('users')->cascadeOnUpdate()->cascadeOnDelete();
            $table->unique(['conversacion_id', 'user_id'], 'uk_chatp_conv_user');
            $table->index(['user_id', 'ultimo_leido_at'], 'ix_chatp_user_leido');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_participantes');
    }
};
