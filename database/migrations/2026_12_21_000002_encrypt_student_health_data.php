<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('estudiantes', function (Blueprint $table): void {
            $table->longText('ficha_medica_json')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Encrypted payloads may exceed the original JSON representation. Keep the safe text column on rollback.
    }
};
