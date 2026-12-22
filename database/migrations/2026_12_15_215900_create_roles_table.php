<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->string('name', 125);
            $table->string('guard_name', 125)->default('web');
            $table->timestamps();

            $table->unique(['name', 'guard_name'], 'uk_role_name_guard');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('roles');
    }
};
