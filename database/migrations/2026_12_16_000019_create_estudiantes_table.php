<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('estudiantes', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->unsignedBigInteger('institucion_id');
            $table->unsignedBigInteger('user_id')->nullable()->comment('Cuenta opcional para acceso al portal del estudiante.');
            $table->string('codigo_estudiante_siagie', 20)->nullable()
                ->comment('Código SIAGIE del estudiante; se conserva como texto para mantener ceros iniciales.');
            $table->enum('tipo_documento', ['DNI', 'CE', 'PASAPORTE']);
            $table->string('numero_documento', 20)->comment('Identificador personal único del estudiante.');
            $table->string('nombres', 120);
            $table->string('apellido_paterno', 80);
            $table->string('apellido_materno', 80)->nullable();
            $table->date('fecha_nacimiento');
            $table->enum('sexo', ['M', 'F']);
            $table->string('foto_path')->nullable();
            $table->string('lengua_materna', 80)->nullable();
            $table->string('religion', 80)->nullable();
            $table->boolean('tiene_discapacidad')->default(false);
            $table->text('detalle_nee')->nullable()
                ->comment('Necesidades educativas especiales y apoyos acordados; acceso restringido.');
            $table->json('ficha_medica_json')->nullable()
                ->comment('Alergias, vacunas, seguro y grupo sanguíneo; acceso restringido.');
            $table->enum('estado_general', ['activo', 'retirado', 'trasladado', 'egresado'])->default('activo');
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('institucion_id', 'fk_est_inst')->references('id')->on('instituciones')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('user_id', 'fk_est_user')->references('id')->on('users')
                ->cascadeOnUpdate()->nullOnDelete();
            $table->unique('codigo_estudiante_siagie', 'uk_est_cod_siagie');
            $table->unique('numero_documento', 'uk_est_doc');
            $table->index(['institucion_id', 'estado_general'], 'ix_est_inst_estado');
            $table->index(['institucion_id', 'apellido_paterno', 'apellido_materno'], 'ix_est_inst_apellidos');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('estudiantes');
    }
};
