<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('institucion_id')->nullable()
                ->comment('Institución propietaria del usuario; null para SuperAdmin SaaS.');
            $table->boolean('es_superadmin')->default(false)
                ->comment('Acceso global SaaS reservado al equipo operador de la plataforma.');

            $table->index('institucion_id', 'ix_usr_inst');
            $table->foreign('institucion_id', 'fk_usr_inst')->references('id')->on('instituciones')
                ->cascadeOnUpdate()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropForeign('fk_usr_inst');
            $table->dropIndex('ix_usr_inst');
            $table->dropColumn(['institucion_id', 'es_superadmin']);
        });
    }
};
