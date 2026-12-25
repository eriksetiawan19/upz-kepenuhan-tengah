<?php

namespace Tests\Feature;

use App\Helpers\ConstantsHelper;
use App\Helpers\SecurityHelper;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRbac();
    }

    public function test_menu_only_contains_permitted_items(): void
    {
        $this->actingAs($this->makeUser('Operator'))->get('/u/dashboard')
            ->assertOk()
            ->assertSee('"page":"dashboard"', false)
            ->assertSee('"page":"activity_log"', false)
            ->assertDontSee('"page":"user"', false)
            ->assertDontSee('"page":"role"', false);

        $this->actingAs($this->makeUser('Admin UPZ'))->get('/u/dashboard')
            ->assertSee('"page":"user"', false)
            ->assertSee('"page":"role"', false);
    }

    public function test_pages_without_permission_return_403(): void
    {
        $this->actingAs($this->makeUser('Operator'));

        $this->get('/u/user')->assertForbidden();
        $this->get('/u/role')->assertForbidden();
        $this->ajax()->post('/datatable/user-management/user')->assertForbidden();
        $this->ajax()->post('/u/role', ['name' => 'X'])->assertForbidden()->assertJsonPath('status', 'error');
    }

    public function test_admin_pages_render(): void
    {
        $this->actingAs($this->makeUser('Admin UPZ'));

        $this->get('/u/user')->assertOk();
        $this->get('/u/role')->assertOk();
        $this->get('/u/activity-log')->assertOk();
        $this->get('/u/profile')->assertOk();
    }

    public function test_role_crud(): void
    {
        $this->actingAs($this->makeUser('Admin UPZ'));

        $this->ajax()->post('/u/role', ['name' => 'Supervisor'])->assertOk()->assertJsonPath('status', 'success');
        $role = Role::where('name', 'Supervisor')->firstOrFail();
        $id = SecurityHelper::encode($role->id);

        $this->ajax()->post('/u/role', ['name' => 'Supervisor'])->assertStatus(422)->assertJsonValidationErrors('name');

        $this->ajax()->get("/u/role/$id")->assertOk()->assertJsonPath('data.name', 'Supervisor');
        $this->ajax()->put("/u/role/$id", ['name' => 'Kepala Divisi'])->assertOk();
        $this->assertDatabaseHas('roles', ['id' => $role->id, 'name' => 'Kepala Divisi']);

        $this->ajax()->delete("/u/role/$id")->assertOk();
        $this->assertDatabaseMissing('roles', ['id' => $role->id]);

        $this->assertSame(3, ActivityLog::whereIn('action', ['INSERT', 'UPDATE', 'DELETE'])->count());
    }

    public function test_role_in_use_cannot_be_deleted(): void
    {
        $this->actingAs($this->makeUser('Admin UPZ'));
        $this->makeUser('Operator');
        $id = SecurityHelper::encode(Role::findByName('Operator')->id);

        $this->ajax()->delete("/u/role/$id")->assertStatus(409)->assertJsonPath('status', 'error');
    }

    public function test_root_role_is_hidden_and_locked_for_non_root(): void
    {
        $this->actingAs($this->makeUser('Admin UPZ'));
        $rootId = SecurityHelper::encode(Role::findByName(ConstantsHelper::ROLE_ROOT)->id);

        $this->ajax()->put("/u/role/$rootId", ['name' => 'Hacked'])->assertNotFound();

        $json = $this->ajax()->post('/datatable/user-management/role', $this->dPayload(['draw' => 1, 'start' => 0, 'length' => 10]))->assertOk()->json();
        $this->assertNotContains(ConstantsHelper::ROLE_ROOT, array_column($json['data'], 'name'));
    }

    public function test_root_role_cannot_be_changed_even_by_root(): void
    {
        $this->actingAs($this->root());
        $rootId = SecurityHelper::encode(Role::findByName(ConstantsHelper::ROLE_ROOT)->id);

        $this->ajax()->delete("/u/role/$rootId")->assertForbidden();
        $this->get("/u/role/$rootId/permission")->assertForbidden();
    }

    public function test_store_permission_applies_immediately(): void
    {
        $this->actingAs($this->makeUser('Admin UPZ'));
        $operator = $this->makeUser('Operator');
        $id = SecurityHelper::encode(Role::findByName('Operator')->id);

        $this->get("/u/role/$id/permission")->assertOk()->assertSee('user.view');

        $this->ajax()->put("/u/role/$id/permission", ['permissions' => ['user.view', 'activity_log.view']])->assertOk();
        $this->assertTrue($operator->fresh()->can('user.view'));

        $this->ajax()->put("/u/role/$id/permission", ['permissions' => ['tidak.ada']])->assertStatus(422);

        // Tanpa permission sama sekali → semua hak akses dicabut.
        $this->ajax()->put("/u/role/$id/permission", [])->assertOk();
        $this->assertCount(0, Role::findByName('Operator')->permissions);
    }

    public function test_user_crud_and_reset_password(): void
    {
        $this->actingAs($this->makeUser('Admin UPZ'));
        $roleId = SecurityHelper::encode(Role::findByName('Operator')->id);

        $this->ajax()->post('/u/user', ['name' => 'Sarah', 'username' => 'sarah', 'roles' => [$roleId], 'password' => 'short'])
            ->assertStatus(422)->assertJsonValidationErrors('password');

        $this->ajax()->post('/u/user', [
            'name' => 'Sarah Lee', 'username' => 'sarah', 'email' => 'sarah@company.test',
            'roles' => [$roleId], 'password' => 'secret123', 'is_active' => 1,
        ])->assertOk();

        $user = User::where('username', 'sarah')->firstOrFail();
        $this->assertTrue($user->hasRole('Operator'));
        $id = SecurityHelper::encode($user->id);

        $this->ajax()->get("/u/user/$id")->assertOk()->assertJsonPath('data.username', 'sarah');

        $adminRoleId = SecurityHelper::encode(Role::findByName('Admin UPZ')->id);
        $this->ajax()->put("/u/user/$id", ['name' => 'Sarah L', 'username' => 'sarah', 'roles' => [$roleId, $adminRoleId]])->assertOk();
        $user->refresh();
        $this->assertTrue($user->hasAllRoles(['Operator', 'Admin UPZ']));
        $this->ajax()->get("/u/user/$id")->assertJsonCount(2, 'data.roles');
        $this->assertFalse($user->is_active); // switch tidak dicentang → nonaktif

        $this->ajax()->put("/u/user/$id/reset-password", ['password' => 'newpass123', 'password_confirmation' => 'different'])->assertStatus(422);
        $this->ajax()->put("/u/user/$id/reset-password", ['password' => 'newpass123', 'password_confirmation' => 'newpass123'])->assertOk();

        $this->ajax()->delete("/u/user/$id")->assertOk();
        $this->assertSoftDeleted('users', ['id' => $user->id]);

        $log = ActivityLog::where('description', 'like', 'Reset password%')->firstOrFail();
        $this->assertStringNotContainsString('newpass123', json_encode($log->data));
    }

    public function test_user_cannot_delete_or_deactivate_self(): void
    {
        $admin = $this->makeUser('Admin UPZ');
        $this->actingAs($admin);
        $id = SecurityHelper::encode($admin->id);

        $this->ajax()->delete("/u/user/$id")->assertStatus(409);
        $this->ajax()->put("/u/user/$id", [
            'name' => $admin->name, 'username' => $admin->username,
            'roles' => [SecurityHelper::encode(Role::findByName('Admin UPZ')->id)], 'is_active' => 0,
        ])->assertStatus(409);
    }

    public function test_non_root_cannot_assign_root_role_or_see_root_users(): void
    {
        $root = $this->root();
        $this->actingAs($this->makeUser('Admin UPZ'));
        $rootRoleId = SecurityHelper::encode(Role::findByName(ConstantsHelper::ROLE_ROOT)->id);

        $this->ajax()->post('/u/user', [
            'name' => 'X', 'username' => 'xxxx', 'roles' => [$rootRoleId], 'password' => 'secret123',
        ])->assertForbidden();

        $this->ajax()->get('/u/user/' . SecurityHelper::encode($root->id))->assertNotFound();
    }

    public function test_datatable_and_select2_accept_d_payload(): void
    {
        $this->actingAs($this->makeUser('Admin UPZ'));
        $this->makeUser('Operator', ['name' => 'Unique Bob']);

        $json = $this->ajax()->post('/datatable/user-management/user', $this->dPayload([
            'draw' => 1, 'start' => 0, 'length' => 10,
            'columns' => [['data' => 'name', 'name' => 'users.name', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '', 'regex' => 'false']]],
            'search' => ['value' => 'Unique', 'regex' => 'false'],
        ]))->assertOk()->json();

        $this->assertSame(1, $json['recordsFiltered']);
        $this->assertSame('Unique Bob', $json['data'][0]['name']);
        $this->assertArrayNotHasKey('roles', $json['data'][0]);
        // Badge role di tabel memakai roles_list.map() → harus array JSON, bukan string.
        $this->assertSame(['Operator'], $json['data'][0]['roles_list']);
        $this->assertNotEquals((string) User::where('name', 'Unique Bob')->value('id'), $json['data'][0]['id']);

        $select2 = $this->ajax()->get('/select2/role?' . http_build_query($this->dPayload(['term' => 'Oper', 'page' => 1])))->assertOk()->json();
        $this->assertSame(['Operator'], array_column($select2['data']['data'], 'text'));
    }

    public function test_activity_log_scope(): void
    {
        $operator = $this->makeUser('Operator');
        $admin = $this->makeUser('Admin UPZ');
        ActivityLog::create(['user_id' => $operator->id, 'action' => 'LOGIN', 'description' => 'Login operator']);
        ActivityLog::create(['user_id' => $admin->id, 'action' => 'LOGIN', 'description' => 'Login admin']);
        $payload = $this->dPayload(['draw' => 1, 'start' => 0, 'length' => 10]);

        $own = $this->actingAs($operator)->ajax()->post('/datatable/user-management/activity-log', $payload)->json();
        $this->assertSame(['Login operator'], array_column($own['data'], 'description'));

        $all = $this->actingAs($admin)->ajax()->post('/datatable/user-management/activity-log', $payload)->json();
        $this->assertSame(2, $all['recordsTotal']);

        // ID numerik tidak boleh ikut keluar.
        $this->assertArrayNotHasKey('user_id', $all['data'][0]);
        $this->assertArrayNotHasKey('user', $all['data'][0]);
    }

    public function test_profile_update_and_password_change(): void
    {
        $user = $this->makeUser('Operator', ['password' => 'secret123']);
        $this->actingAs($user);

        $this->ajax()->put('/u/profile', ['name' => 'New Name', 'email' => 'new@company.test'])->assertOk();
        $this->assertSame('New Name', $user->fresh()->name);

        $this->ajax()->put('/u/profile/password', ['current_password' => 'wrong', 'password' => 'newpass123', 'password_confirmation' => 'newpass123'])
            ->assertStatus(422)->assertJsonValidationErrors('current_password');
        $this->ajax()->put('/u/profile/password', ['current_password' => 'secret123', 'password' => 'newpass123', 'password_confirmation' => 'newpass123'])
            ->assertOk();
    }
}
