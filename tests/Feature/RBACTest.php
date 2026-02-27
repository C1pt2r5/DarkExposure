<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Team;
use App\Models\Role;
use App\Models\Permission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RBACTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Team $team;

    protected function setUp(): void
    {
        parent::setUp();

        $this->team = Team::factory()->create();
        $this->user = User::factory()->create(['team_id' => $this->team->id]);
    }

    /**
     * Test user can be assigned a role
     */
    public function test_user_can_be_assigned_role()
    {
        $role = Role::create(['name' => 'Editor', 'description' => 'Editor role']);

        $this->user->assignRole($role);

        $this->assertTrue($this->user->hasRole('Editor'));
    }

    /**
     * Test user can have multiple roles
     */
    public function test_user_can_have_multiple_roles()
    {
        $role1 = Role::create(['name' => 'Editor', 'description' => 'Editor']);
        $role2 = Role::create(['name' => 'Reviewer', 'description' => 'Reviewer']);

        $this->user->assignRole($role1);
        $this->user->assignRole($role2);

        $this->assertTrue($this->user->hasRole('Editor'));
        $this->assertTrue($this->user->hasRole('Reviewer'));
    }

    /**
     * Test user can be removed from role
     */
    public function test_user_can_be_removed_from_role()
    {
        $role = Role::create(['name' => 'Admin', 'description' => 'Admin']);

        $this->user->assignRole($role);
        $this->assertTrue($this->user->hasRole('Admin'));

        $this->user->removeRole($role);
        $this->assertFalse($this->user->hasRole('Admin'));
    }

    /**
     * Test role can have permissions
     */
    public function test_role_can_have_permissions()
    {
        $role = Role::create(['name' => 'Editor']);
        $permission = Permission::create([
            'name' => 'edit.articles',
            'description' => 'Can edit articles',
        ]);

        $role->grantPermission($permission);

        $this->assertTrue($role->hasPermission('edit.articles'));
    }

    /**
     * Test user inherits permissions from role
     */
    public function test_user_inherits_permissions_from_role()
    {
        $role = Role::create(['name' => 'Editor']);
        $permission = Permission::create([
            'name' => 'leaks.view',
            'description' => 'View leaks',
        ]);

        $role->grantPermission($permission);
        $this->user->assignRole($role);

        $this->assertTrue($this->user->hasPermission('leaks.view'));
    }

    /**
     * Test user can have direct permissions
     */
    public function test_user_can_have_direct_permissions()
    {
        $permission = Permission::create([
            'name' => 'special.action',
            'description' => 'Special action',
        ]);

        $this->user->permissions()->attach($permission);

        $this->assertTrue($this->user->hasPermission('special.action'));
    }

    /**
     * Test super admin has all permissions
     */
    public function test_super_admin_has_all_permissions()
    {
        $superAdminRole = Role::create(['name' => 'Super Admin']);
        $perm1 = Permission::create(['name' => 'perm1', 'description' => 'Permission 1']);
        $perm2 = Permission::create(['name' => 'perm2', 'description' => 'Permission 2']);

        $superAdminRole->grantPermission($perm1);
        $superAdminRole->grantPermission($perm2);

        $this->user->assignRole($superAdminRole);

        $this->assertTrue($this->user->hasPermission('perm1'));
        $this->assertTrue($this->user->hasPermission('perm2'));
    }

    /**
     * Test isAdmin method
     */
    public function test_is_admin_method()
    {
        $this->assertFalse($this->user->isAdmin());

        $adminRole = Role::create(['name' => 'Admin']);
        $this->user->assignRole($adminRole);

        $this->assertTrue($this->user->isAdmin());
    }

    /**
     * Test get all permissions
     */
    public function test_get_all_permissions()
    {
        $role = Role::create(['name' => 'Editor']);
        $perm1 = Permission::create(['name' => 'perm1', 'description' => 'Permission 1']);
        $perm2 = Permission::create(['name' => 'perm2', 'description' => 'Permission 2']);

        $role->grantPermission($perm1);
        $role->grantPermission($perm2);

        $this->user->assignRole($role);
        $this->user->permissions()->attach($perm1);

        $permissions = $this->user->getAllPermissions();
        $this->assertGreaterThanOrEqual(1, $permissions->count());
    }
}
