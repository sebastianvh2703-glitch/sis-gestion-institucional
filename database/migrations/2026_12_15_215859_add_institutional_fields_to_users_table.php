<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('sede_default_id')->nullable()
                ->comment('Sede inicial del usuario; el acceso a otras sedes se controla por autorización.');
            $table->enum('tipo_documento', ['DNI', 'CE', 'PASAPORTE']);
            $table->string('numero_documento', 20);
            $table->string('nombres', 100);
            $table->string('apellido_paterno', 80);
            $table->string('apellido_materno', 80)->nullable();
            $table->string('telefono_movil', 20)->nullable();
            $table->string('avatar_path')->nullable();
            $table->string('google_id', 191)->nullable();
            $table->enum('estado', ['activo', 'suspendido', 'inactivo'])->default('activo');
            $table->softDeletes();

            $table->unique('numero_documento', 'uk_usr_doc');
            $table->unique('google_id', 'uk_usr_google');
            $table->index(['sede_default_id', 'estado'], 'ix_usr_sede_estado');
            $table->foreign('sede_default_id', 'fk_usr_sede')->references('id')->on('sedes')
                ->cascadeOnUpdate()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropForeign('fk_usr_sede');
            $table->dropUnique('uk_usr_doc');
            $table->dropUnique('uk_usr_google');
            $table->dropIndex('ix_usr_sede_estado');
            $table->dropColumn([
                'sede_default_id',
                'tipo_documento',
                'numero_documento',
                'nombres',
                'apellido_paterno',
                'apellido_materno',
                'telefono_movil',
                'avatar_path',
                'google_id',
                'estado',
                'deleted_at',
            ]);
        });
    }
};
