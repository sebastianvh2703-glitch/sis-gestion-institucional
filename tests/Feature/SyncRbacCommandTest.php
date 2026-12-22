<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Permission;
use Illuminate\Support\Facades\DB;

final class SyncRbacCommandTest extends DemoFeatureTestCase
{
    public function test_dry_run_is_read_only_and_additive_sync_repairs_missing_catalog_permissions(): void
    {
        $directorRole = $this->role('promotor_director');
        $teacherRole = $this->role('docente');
        $chatPermission = Permission::query()->where('name', 'social.chat.participar')->firstOrFail();
        $existingPermission = Permission::query()->where('name', 'institucional.configuracion.ver')->firstOrFail();
        $customPermission = Permission::query()->create([
            'name' => 'custom.director.aprobado',
            'guard_name' => 'web',
        ]);

        $directorRole->permissions()->attach($customPermission->id);
        $directorRole->permissions()->detach($chatPermission->id);
        $teacherRole->permissions()->detach($chatPermission->id);
        $chatPermission->delete();

        $this->artisan('aulacore:sync-rbac', [
            '--institution' => (string) $this->institution->id,
            '--dry-run' => true,
        ])
            ->expectsOutputToContain('DRY RUN — sin cambios en la base de datos.')
            ->expectsOutputToContain('social.chat.participar')
            ->assertExitCode(0);

        $this->assertDatabaseMissing('permissions', ['name' => 'social.chat.participar', 'guard_name' => 'web']);
        $this->assertDatabaseMissing('role_has_permissions', [
            'role_id' => $directorRole->id,
            'permission_id' => $chatPermission->id,
        ]);

        $this->artisan('aulacore:sync-rbac', [
            '--institution' => (string) $this->institution->id,
        ])->assertExitCode(0);

        $recreatedPermission = Permission::query()->where('name', 'social.chat.participar')->firstOrFail();
        $this->assertTrue($directorRole->fresh()->permissions()->whereKey($recreatedPermission->id)->exists());
        $this->assertTrue($teacherRole->fresh()->permissions()->whereKey($recreatedPermission->id)->exists());
        $this->assertTrue($directorRole->fresh()->permissions()->whereKey($existingPermission->id)->exists());
        $this->assertTrue($directorRole->fresh()->permissions()->whereKey($customPermission->id)->exists());
        $this->assertSame(1, DB::table('role_has_permissions')
            ->where('role_id', $directorRole->id)
            ->where('permission_id', $recreatedPermission->id)
            ->count());
    }
}
