<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('apoderados', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->unsignedBigInteger('institucion_id');
            $table->unsignedBigInteger('user_id')->comment('Cuenta del padre, madre o apoderado para el portal familiar.');
            $table->enum('tipo_documento', ['DNI', 'CE', 'PASAPORTE']);
            $table->string('numero_documento', 20);
            $table->string('nombres', 120);
            $table->string('apellido_paterno', 80);
            $table->string('apellido_materno', 80)->nullable();
            $table->string('parentesco_principal', 30);
            $table->string('ocupacion', 120)->nullable();
            $table->string('centro_trabajo', 150)->nullable();
            $table->string('telefono_principal', 30);
            $table->string('telefono_emergencia', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('direccion', 255)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('institucion_id', 'fk_apo_inst')->references('id')->on('instituciones')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('user_id', 'fk_apo_user')->references('id')->on('users')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->unique('user_id', 'uk_apo_user');
            $table->unique('numero_documento', 'uk_apo_doc');
            $table->index(['institucion_id', 'apellido_paterno', 'apellido_materno'], 'ix_apo_inst_apellidos');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('apoderados');
    }
};
