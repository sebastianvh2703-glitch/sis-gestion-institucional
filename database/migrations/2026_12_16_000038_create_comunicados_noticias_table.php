<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comunicados_noticias', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->unsignedBigInteger('institucion_id');
            $table->unsignedBigInteger('sede_id')->nullable();
            $table->unsignedBigInteger('nivel_id')->nullable();
            $table->unsignedBigInteger('grado_id')->nullable();
            $table->unsignedBigInteger('seccion_id')->nullable();
            $table->unsignedBigInteger('autor_id');
            $table->string('titulo', 180);
            $table->longText('contenido_html');
            $table->string('imagen_portada_path', 255)->nullable();
            $table->json('archivos_adjuntos_json')->nullable();
            $table->boolean('permite_comentarios')->default(false);
            $table->boolean('fijado')->default(false);
            $table->dateTime('fecha_publicacion');
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('institucion_id', 'fk_comn_inst')->references('id')->on('instituciones')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('sede_id', 'fk_comn_sede')->references('id')->on('sedes')->cascadeOnUpdate()->nullOnDelete();
            $table->foreign('nivel_id', 'fk_comn_nivel')->references('id')->on('niveles_educativos')->cascadeOnUpdate()->nullOnDelete();
            $table->foreign('grado_id', 'fk_comn_grado')->references('id')->on('grados')->cascadeOnUpdate()->nullOnDelete();
            $table->foreign('seccion_id', 'fk_comn_seccion')->references('id')->on('secciones')->cascadeOnUpdate()->nullOnDelete();
            $table->foreign('autor_id', 'fk_comn_autor')->references('id')->on('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->index(['institucion_id', 'fijado', 'fecha_publicacion'], 'ix_comn_inst_fijado_fecha');
            $table->index(['sede_id', 'nivel_id', 'grado_id', 'seccion_id'], 'ix_comn_segmento');
            $table->index(['autor_id', 'fecha_publicacion'], 'ix_comn_autor_fecha');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comunicados_noticias');
    }
};
