<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Inquiry;
use App\Models\Permission;
use App\Models\Property;
use App\Models\Role;
use App\Models\User;
use App\Support\CustomerRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AuditLogHtmlFeatureTest extends TestCase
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

    public function test_admin_with_permission_can_open_rendered_audit_log_page(): void
    {
        [$admin, $adminRole] = $this->admin();

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get($this->roleRoute('role.audit-logs.index', 'admin'))
            ->assertOk()
            ->assertSee('Audit Logs')
            ->assertViewIs('admin.audit_logs.index');
    }

    public function test_super_admin_can_access_in_supported_active_role_context(): void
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
            ->assertOk()
            ->assertSee('Audit Logs')
            ->assertViewIs('admin.audit_logs.index');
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

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get($this->roleRoute('role.audit-logs.index', 'admin'))
            ->assertRedirect(route('login'));
    }

    public function test_action_actor_auditable_type_and_date_filters_are_applied_to_html(): void
    {
        [$admin, $adminRole] = $this->admin();
        $otherActor = User::factory()->create(['name' => 'HTML Filter Other Actor']);

        $this->auditLog('html.action.included', $admin, Property::class, '2026-12-10 10:00:00');
        $this->auditLog('html.action.excluded', $admin, Property::class, '2026-12-20 10:00:00');
        $this->auditLog('html.inquiry.record', $otherActor, Inquiry::class, '2026-12-15 10:00:00');

        $baseUrl = $this->roleRoute('role.audit-logs.index', 'admin');

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get($baseUrl.'?action=html.action.included')
            ->assertOk()
            ->assertSee('html.action.included')
            ->assertDontSee('html.action.excluded');

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get($baseUrl.'?actor='.$otherActor->id)
            ->assertOk()
            ->assertSee('html.inquiry.record')
            ->assertDontSee('html.action.included');

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get($baseUrl.'?auditable_type='.urlencode(Inquiry::class))
            ->assertOk()
            ->assertSee('html.inquiry.record')
            ->assertDontSee('html.action.included');

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get($baseUrl.'?date_from=2026-12-12&date_to=2026-12-20')
            ->assertOk()
            ->assertSee('html.action.excluded')
            ->assertSee('html.inquiry.record')
            ->assertDontSee('html.action.included');
    }

    public function test_pagination_preserves_active_filters(): void
    {
        [$admin, $adminRole] = $this->admin();

        for ($index = 0; $index < 16; $index++) {
            $this->auditLog('html.pagination.unique', $admin);
        }
        $this->auditLog('html.pagination.other', $admin);

        $baseUrl = $this->roleRoute('role.audit-logs.index', 'admin');
        $filteredUrl = $baseUrl.'?action=html.pagination.unique';

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get($filteredUrl)
            ->assertOk()
            ->assertSee('Showing')
            ->assertSee('16')
            ->assertSee('action=html.pagination.unique', false)
            ->assertSee('page=2', false);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get($filteredUrl.'&page=2')
            ->assertOk()
            ->assertSee('action=html.pagination.unique', false)
            ->assertSee('html.pagination.unique');
    }

    public function test_rendered_page_does_not_expose_old_values_new_values_or_user_agent(): void
    {
        [$admin, $adminRole] = $this->admin();

        $auditLog = new AuditLog();
        $auditLog->forceFill([
            'user_id' => $admin->id,
            'action' => 'html.sensitive.check',
            'auditable_type' => Property::class,
            'auditable_id' => 987,
            'old_values' => ['secret' => 'OLD-VALUE-SENTINEL'],
            'new_values' => ['secret' => 'NEW-VALUE-SENTINEL'],
            'ip_address' => '127.0.0.1',
            'user_agent' => 'USER-AGENT-SENTINEL',
            'created_at' => '2026-12-15 10:00:00',
        ]);
        $auditLog->save();

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get($this->roleRoute('role.audit-logs.index', 'admin'))
            ->assertOk()
            ->assertDontSee('OLD-VALUE-SENTINEL')
            ->assertDontSee('NEW-VALUE-SENTINEL')
            ->assertDontSee('USER-AGENT-SENTINEL');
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
        string $auditableType = Property::class,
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
            'user_agent' => 'AuditLogHtmlFeatureTest',
            'created_at' => $createdAt,
        ]);
        $auditLog->save();

        return $auditLog;
    }
}
