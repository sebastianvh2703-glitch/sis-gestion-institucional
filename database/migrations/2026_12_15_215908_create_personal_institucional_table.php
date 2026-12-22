<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('personal_institucional', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->foreignId('user_id')->constrained('users')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('sede_id')->constrained('sedes')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->string('codigo_empleado', 30);
            $table->string('cargo', 100);
            $table->string('especialidad_pedagogica', 150)->nullable();
            $table->enum('tipo_contrato', ['planilla', 'locacion', 'parcial']);
            $table->date('fecha_ingreso');
            $table->date('fecha_cese')->nullable();
            $table->string('numero_colegiatura', 30)->nullable();
            $table->json('ficha_medica_json')->nullable()
                ->comment('Datos médicos y de emergencia de acceso restringido.');
            $table->enum('estado_laboral', ['activo', 'licencia', 'cesado'])->default('activo');
            $table->timestamps();
            $table->softDeletes();

            $table->unique('user_id', 'uk_per_user');
            $table->index(['sede_id', 'estado_laboral'], 'ix_per_sede_estado');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personal_institucional');
    }
};
