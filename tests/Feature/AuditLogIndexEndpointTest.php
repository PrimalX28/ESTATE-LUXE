<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\CustomerRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AuditLogIndexEndpointTest extends TestCase
{
    use RefreshDatabase;

    private Permission $viewAuditLogsPermission;

    protected function setUp(): void
    {
        parent::setUp();

        $this->viewAuditLogsPermission = Permission::query()->firstOrCreate([
            'name' => 'view audit logs',
            'guard_name' => 'web',
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function test_admin_with_permission_can_access_audit_log_index(): void
    {
        $adminRole = $this->role('Admin');
        $adminRole->givePermissionTo($this->viewAuditLogsPermission);

        $admin = User::factory()->create();
        $admin->assignRole($adminRole);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get($this->roleRoute('role.audit-logs.index', 'admin'))
            ->assertOk();
    }

    public function test_super_admin_with_permission_can_access_audit_log_index(): void
    {
        $adminRole = $this->role('Admin');
        $superAdminRole = $this->role('super-admin');
        $adminRole->givePermissionTo($this->viewAuditLogsPermission);
        $superAdminRole->givePermissionTo($this->viewAuditLogsPermission);

        $superAdmin = User::factory()->create();
        $superAdmin->assignRole($adminRole, $superAdminRole);

        $this->actingAs($superAdmin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get($this->roleRoute('role.audit-logs.index', 'admin'))
            ->assertOk();
    }

    public function test_agent_and_customer_without_permission_receive_forbidden(): void
    {
        $agentRole = $this->role('Agent');
        $agent = User::factory()->create();
        $agent->assignRole($agentRole);

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->get($this->roleRoute('role.audit-logs.index', 'agent'))
            ->assertForbidden();

        $customerRole = $this->role(CustomerRole::NAME);
        $customer = User::factory()->create();
        $customer->assignRole($customerRole);

        $this->actingAs($customer)
            ->withSession(['active_role_id' => $customerRole->id])
            ->get($this->roleRoute('role.audit-logs.index', 'customer'))
            ->assertForbidden();
    }

    public function test_unauthenticated_user_cannot_access_audit_log_index(): void
    {
        $this->get($this->roleRoute('role.audit-logs.index', 'admin'))
            ->assertRedirect(route('login'));
    }

    public function test_audit_log_index_paginates_results(): void
    {
        [$admin, $adminRole] = $this->admin();

        for ($index = 0; $index < 16; $index++) {
            $this->auditLog('property.created', $admin);
        }

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->getJson($this->roleRoute('role.audit-logs.index', 'admin'))
            ->assertOk()
            ->assertJsonPath('total', 16)
            ->assertJsonCount(15, 'data')
            ->assertJsonPath('per_page', 15)
            ->assertJsonPath('current_page', 1);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->getJson($this->roleRoute('role.audit-logs.index', 'admin', ['page' => 2]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('current_page', 2);
    }

    public function test_action_actor_auditable_type_and_date_filters_work(): void
    {
        [$admin, $adminRole] = $this->admin();
        $otherActor = User::factory()->create();

        $this->auditLog('property.created', $admin, \App\Models\Property::class, '2026-12-10 10:00:00');
        $this->auditLog('property.updated', $admin, \App\Models\Property::class, '2026-12-20 10:00:00');
        $this->auditLog('inquiry.created', $otherActor, \App\Models\Inquiry::class, '2026-12-15 10:00:00');

        $baseUrl = $this->roleRoute('role.audit-logs.index', 'admin');

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->getJson($baseUrl.'?action=property.created')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.action', 'property.created');

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->getJson($baseUrl.'?actor='.$admin->id)
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->getJson($baseUrl.'?auditable_type='.urlencode(\App\Models\Inquiry::class))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.auditable_type', \App\Models\Inquiry::class);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->getJson($baseUrl.'?date_from=2026-12-12&date_to=2026-12-20')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_invalid_filter_values_are_rejected_safely(): void
    {
        [$admin, $adminRole] = $this->admin();
        $baseUrl = $this->roleRoute('role.audit-logs.index', 'admin');

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->getJson($baseUrl.'?auditable_type=App%5CModels%5CNotAllowed')
            ->assertUnprocessable();

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->getJson($baseUrl.'?actor=999999')
            ->assertUnprocessable();

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->getJson($baseUrl.'?date_from=2026-12-20&date_to=2026-12-10')
            ->assertUnprocessable();

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->getJson($baseUrl.'?per_page=999')
            ->assertUnprocessable();
    }

    public function test_actor_relationship_is_returned_correctly(): void
    {
        [$admin, $adminRole] = $this->admin();
        $this->auditLog('property.created', $admin);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->getJson($this->roleRoute('role.audit-logs.index', 'admin'))
            ->assertOk()
            ->assertJsonPath('data.0.user.id', $admin->id)
            ->assertJsonPath('data.0.user.name', $admin->name)
            ->assertJsonPath('data.0.user_id', $admin->id);
    }

    private function role(string $name): Role
    {
        return Role::query()->firstOrCreate([
            'name' => $name,
            'guard_name' => 'web',
        ]);
    }

    private function admin(): array
    {
        $adminRole = $this->role('Admin');
        $adminRole->givePermissionTo($this->viewAuditLogsPermission);

        $admin = User::factory()->create();
        $admin->assignRole($adminRole);

        return [$admin, $adminRole];
    }

    private function auditLog(
        string $action,
        User $actor,
        string $auditableType = \App\Models\Property::class,
        string $createdAt = '2026-12-15 10:00:00'
    ): AuditLog {
        $auditLog = new AuditLog();
        $auditLog->forceFill([
            'user_id' => $actor->id,
            'action' => $action,
            'auditable_type' => $auditableType,
            'auditable_id' => 1,
            'old_values' => null,
            'new_values' => ['title' => 'Audit target'],
            'ip_address' => '127.0.0.1',
            'user_agent' => 'AuditLogIndexEndpointTest',
            'created_at' => $createdAt,
        ]);
        $auditLog->save();

        return $auditLog;
    }
}
