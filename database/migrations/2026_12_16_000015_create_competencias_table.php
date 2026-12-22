<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('competencias', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->unsignedBigInteger('area_id');
            $table->string('codigo_siagie', 15)->nullable();
            $table->text('nombre');
            $table->text('descripcion')->nullable();
            $table->unsignedTinyInteger('orden');
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->foreign('area_id', 'fk_com_area')->references('id')->on('areas_curriculares')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->unique(['area_id', 'codigo_siagie'], 'uk_com_area_codigo');
            $table->index(['area_id', 'activo', 'orden'], 'ix_com_area_act_orden');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('competencias');
    }
};
