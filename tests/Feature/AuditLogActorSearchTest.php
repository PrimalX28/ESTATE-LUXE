<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\Property;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AuditLogActorSearchTest extends TestCase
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

    public function test_actor_search_matches_name_and_email(): void
    {
        [$admin, $adminRole] = $this->admin();
        User::factory()->create(['name' => 'Alice Example', 'email' => 'alice@example.test']);
        User::factory()->create(['name' => 'Email Match', 'email' => 'actor-find@example.test']);

        $response = $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->getJson($this->roleRoute('role.audit-logs.actors', 'admin').'?q=alice');

        $response->assertOk();
        $this->assertContains('Alice Example', collect($response->json())->pluck('name')->all());

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->getJson($this->roleRoute('role.audit-logs.actors', 'admin').'?q=actor-find')
            ->assertOk()
            ->assertJsonFragment(['name' => 'Email Match', 'email' => 'actor-find@example.test']);
    }

    public function test_actor_search_is_limited_to_twenty_and_prefers_audit_actors(): void
    {
        [$admin, $adminRole] = $this->admin();

        $auditActor = User::factory()->create(['name' => 'Actor Audit Preferred', 'email' => 'actor.audit@example.test']);
        $this->auditLog($auditActor);

        for ($index = 1; $index <= 25; $index++) {
            User::factory()->create([
                'name' => sprintf('Actor Match %02d', $index),
                'email' => sprintf('actor.match.%02d@example.test', $index),
            ]);
        }

        $response = $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->getJson($this->roleRoute('role.audit-logs.actors', 'admin').'?q=actor');

        $response->assertOk()->assertJsonCount(20);
        $this->assertSame($auditActor->id, $response->json('0.id'));
    }

    public function test_actor_search_requires_audit_log_permission(): void
    {
        $agentRole = $this->role('Agent');
        $agent = User::factory()->create();
        $agent->assignRole($agentRole);

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->getJson($this->roleRoute('role.audit-logs.actors', 'agent').'?q=a')
            ->assertForbidden();
    }

    public function test_actor_search_guest_is_redirected_to_login(): void
    {
        $this->get($this->roleRoute('role.audit-logs.actors', 'admin').'?q=a')
            ->assertRedirect(route('login'));
    }

    public function test_selected_actor_filters_html_audit_logs(): void
    {
        [$admin, $adminRole] = $this->admin();
        $included = User::factory()->create(['name' => 'Included Actor']);
        $excluded = User::factory()->create(['name' => 'Excluded Actor']);
        $this->auditLog($included, 'included.actor.action');
        $this->auditLog($excluded, 'excluded.actor.action');

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get($this->roleRoute('role.audit-logs.index', 'admin').'?actor='.$included->id)
            ->assertOk()
            ->assertSee('included.actor.action')
            ->assertDontSee('excluded.actor.action')
            ->assertSee('Included Actor');
    }

    public function test_pagination_preserves_selected_actor_and_unavailable_actor_is_graceful(): void
    {
        [$admin, $adminRole] = $this->admin();
        $actor = User::factory()->create(['name' => 'Paginated Actor']);

        for ($index = 0; $index < 16; $index++) {
            $this->auditLog($actor, 'paginated.actor.action');
        }

        $baseUrl = $this->roleRoute('role.audit-logs.index', 'admin');
        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get($baseUrl.'?actor='.$actor->id)
            ->assertOk()
            ->assertSee('name="actor"', false)
            ->assertSee('value="'.$actor->id.'"', false)
            ->assertSee('actor='.$actor->id.'&amp;page=2', false);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get($baseUrl.'?actor=999999')
            ->assertOk()
            ->assertSee('Unavailable actor #999999');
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

    private function auditLog(User $actor, string $action = 'actor.search.audit'): AuditLog
    {
        $auditLog = new AuditLog();
        $auditLog->forceFill([
            'user_id' => $actor->id,
            'action' => $action,
            'auditable_type' => Property::class,
            'auditable_id' => 1,
            'old_values' => null,
            'new_values' => null,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'AuditLogActorSearchTest',
            'created_at' => '2026-12-15 10:00:00',
        ]);
        $auditLog->save();

        return $auditLog;
    }
}
