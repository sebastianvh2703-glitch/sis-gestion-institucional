<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('comprobantes_electronicos', function (Blueprint $table): void {
            // Keeps the tenant-filtered receipt feed in chronological index order.
            $table->index(['created_at', 'pago_id'], 'ix_cpe_fecha_pago');
        });

        Schema::table('auditoria_sistema', function (Blueprint $table): void {
            // Supports the global SuperAdmin audit feed ordered by timestamp and id.
            $table->index(['created_at', 'id'], 'ix_aud_global_fecha');
        });
    }

    public function down(): void
    {
        Schema::table('auditoria_sistema', function (Blueprint $table): void {
            $table->dropIndex('ix_aud_global_fecha');
        });

        Schema::table('comprobantes_electronicos', function (Blueprint $table): void {
            $table->dropIndex('ix_cpe_fecha_pago');
        });
    }
};
