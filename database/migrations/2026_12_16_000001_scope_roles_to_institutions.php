<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table): void {
            $table->foreignId('institucion_id')->nullable()->after('id')
                ->constrained('instituciones')->cascadeOnUpdate()->cascadeOnDelete();
            $table->unsignedBigInteger('scope_institucion_id')->storedAs('IFNULL(institucion_id, 0)');
            $table->dropUnique('uk_role_name_guard');
            $table->unique(['scope_institucion_id', 'name', 'guard_name'], 'uk_role_scope_name_guard');
            $table->index(['institucion_id', 'guard_name'], 'ix_role_inst_guard');
        });

        $baseRoles = DB::table('roles')->whereNull('institucion_id')->get();
        $institutionIds = DB::table('users')->whereNotNull('institucion_id')->distinct()->pluck('institucion_id');

        foreach ($institutionIds as $institutionId) {
            foreach ($baseRoles as $baseRole) {
                if ($baseRole->name === 'superadmin_saas') {
                    continue;
                }

                DB::table('roles')->insertOrIgnore([
                    'institucion_id' => $institutionId,
                    'name' => $baseRole->name,
                    'guard_name' => $baseRole->guard_name,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $tenantRoleId = DB::table('roles')->where('institucion_id', $institutionId)
                    ->where('name', $baseRole->name)->where('guard_name', $baseRole->guard_name)->value('id');

                $permissionIds = DB::table('role_has_permissions')->where('role_id', $baseRole->id)->pluck('permission_id');
                foreach ($permissionIds as $permissionId) {
                    DB::table('role_has_permissions')->insertOrIgnore([
                        'role_id' => $tenantRoleId,
                        'permission_id' => $permissionId,
                    ]);
                }

                $members = DB::table('model_has_roles as mhr')
                    ->join('users', 'users.id', '=', 'mhr.model_id')
                    ->where('mhr.role_id', $baseRole->id)
                    ->where('mhr.model_type', User::class)
                    ->where('users.institucion_id', $institutionId)
                    ->pluck('mhr.model_id');

                foreach ($members as $userId) {
                    DB::table('model_has_roles')->insertOrIgnore([
                        'role_id' => $tenantRoleId,
                        'model_type' => User::class,
                        'model_id' => $userId,
                    ]);
                    DB::table('model_has_roles')->where('role_id', $baseRole->id)
                        ->where('model_type', User::class)->where('model_id', $userId)->delete();
                }
            }
        }
    }

    public function down(): void
    {
        $tenantRoles = DB::table('roles')->whereNotNull('institucion_id')->get();

        foreach ($tenantRoles as $tenantRole) {
            $globalRoleId = DB::table('roles')->whereNull('institucion_id')
                ->where('name', $tenantRole->name)->where('guard_name', $tenantRole->guard_name)->value('id');

            if ($globalRoleId !== null) {
                $members = DB::table('model_has_roles')->where('role_id', $tenantRole->id)->get();
                foreach ($members as $member) {
                    DB::table('model_has_roles')->insertOrIgnore([
                        'role_id' => $globalRoleId,
                        'model_type' => $member->model_type,
                        'model_id' => $member->model_id,
                    ]);
                }
            }
        }

        DB::table('roles')->whereNotNull('institucion_id')->delete();

        Schema::table('roles', function (Blueprint $table): void {
            $table->dropForeign(['institucion_id']);
            $table->dropUnique('uk_role_scope_name_guard');
            $table->dropIndex('ix_role_inst_guard');
            $table->dropColumn(['scope_institucion_id', 'institucion_id']);
            $table->unique(['name', 'guard_name'], 'uk_role_name_guard');
        });
    }
};
