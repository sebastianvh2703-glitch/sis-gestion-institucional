<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('planes_suscripcion', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->string('slug', 40);
            $table->string('nombre', 100);
            $table->decimal('precio_mensual', 10, 2)->default(0);
            $table->decimal('precio_anual', 10, 2)->default(0);
            $table->unsignedSmallInteger('max_sedes');
            $table->unsignedInteger('max_estudiantes');
            $table->unsignedInteger('max_almacenamiento_mb');
            $table->boolean('marca_blanca')->default(false);
            $table->json('modulos_habilitados_json');
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->unique('slug', 'uk_plan_slug');
            $table->index(['activo', 'precio_mensual'], 'ix_plan_activo_precio');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('planes_suscripcion');
    }
};
