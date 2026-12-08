<?php

namespace Tests\Feature\Authorization;

use App\Console\Commands\GeneratePermissionTypes;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PermissionCommandsTest extends TestCase
{
    use RefreshDatabase;

    public function test_typescript_permission_type_is_up_to_date(): void
    {
        $this->assertSame(
            GeneratePermissionTypes::contents(),
            str_replace("\r\n", "\n", (string) file_get_contents(base_path(GeneratePermissionTypes::PATH))),
            'Poženi: php artisan permissions:types',
        );
    }

    public function test_prune_removes_permissions_that_are_no_longer_in_the_registry(): void
    {
        $role = Role::factory()->create();
        $role->syncPermissions(['bookings.view']);
        DB::table('role_permission')->insert(['role_id' => $role->id, 'permission' => 'old.module']);

        $this->artisan('permissions:prune')->assertSuccessful();

        $this->assertSame(['bookings.view'], $role->storedPermissions());
    }
}
