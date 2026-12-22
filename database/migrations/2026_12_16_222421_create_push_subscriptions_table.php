<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('push_subscriptions', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->foreignId('institucion_id')->nullable()->constrained('instituciones')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('endpoint');
            $table->char('endpoint_hash', 64);
            $table->text('public_key');
            $table->text('auth_token');
            $table->string('content_encoding', 30)->default('aes128gcm');
            $table->enum('dispositivo_tipo', ['desktop', 'android', 'ios', 'desconocido'])->default('desconocido');
            $table->string('user_agent', 255)->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamp('ultimo_envio_at')->nullable();
            $table->timestamps();

            $table->unique('endpoint_hash', 'uk_push_endpoint_hash');
            $table->index(['user_id', 'activo'], 'ix_push_usr_activo');
            $table->index(['institucion_id', 'user_id'], 'ix_push_inst_usr');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('push_subscriptions');
    }
};
