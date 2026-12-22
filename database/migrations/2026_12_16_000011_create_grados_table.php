<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grados', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->unsignedBigInteger('nivel_id');
            $table->string('codigo_siagie', 10)->comment('Código de grado para integración/formatos SIAGIE.');
            $table->string('nombre', 80);
            $table->unsignedTinyInteger('orden');
            $table->unsignedTinyInteger('edad_normativa');
            $table->timestamps();

            $table->foreign('nivel_id', 'fk_gr_niv')->references('id')->on('niveles_educativos')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->unique(['nivel_id', 'codigo_siagie'], 'uk_gr_niv_siagie');
            $table->unique(['nivel_id', 'orden'], 'uk_gr_niv_orden');
            $table->index(['nivel_id', 'orden'], 'ix_gr_niv_orden');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grados');
    }
};
