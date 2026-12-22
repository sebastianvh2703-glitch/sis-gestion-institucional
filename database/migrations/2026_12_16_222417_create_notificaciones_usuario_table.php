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
        Schema::create('notificaciones_usuario', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->foreignId('institucion_id')->nullable()->constrained('instituciones')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('modulo', 50);
            $table->string('tipo', 50);
            $table->enum('prioridad', ['baja', 'normal', 'alta', 'critica'])->default('normal');
            $table->string('titulo', 180);
            $table->text('mensaje');
            $table->string('url_accion', 500)->nullable();
            $table->json('datos_json')->nullable();
            $table->timestamp('leida_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'leida_at'], 'ix_notif_usr_leida');
            $table->index(['institucion_id', 'user_id', 'created_at'], 'ix_notif_inst_usr_fecha');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notificaciones_usuario');
    }
};
