<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SidebarShellTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sidebar_uses_the_shared_shell_and_keeps_its_menu_destinations(): void
    {
        [$admin, $role] = $this->createUser('Admin', [
            'manage users',
            'manage settings',
        ]);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $role->getKey()])
            ->get($this->roleUrl('role.profile', 'admin'))
            ->assertOk()
            ->assertSee('id="sidebar-backdrop"', false)
            ->assertSee('id="sidebar"', false)
            ->assertSee('id="close-sidebar"', false)
            ->assertSee('aria-label="Admin sidebar navigation"', false)
            ->assertSee('aria-label="Admin Sidebar Navigation"', false)
            ->assertSee('x-show="sidebarOpen"', false)
            ->assertSee('@click="sidebarOpen = false"', false)
            ->assertDontSee('Agency Portal')
            ->assertDontSee('>14</span>', false)
            ->assertSee('aria-label="Dashboard"', false)
            ->assertSee('aria-label="Notifications"', false)
            ->assertSee('aria-label="Properties"', false)
            ->assertSee('aria-label="Owners"', false)
            ->assertSee('aria-label="Users"', false)
            ->assertSee('aria-label="Inquiries"', false)
            ->assertSee('aria-label="Appointments"', false)
            ->assertSee('aria-label="Settings"', false)
            ->assertSee('focus-visible:ring-2 focus-visible:ring-[#C6A15B]', false)
            ->assertSee('href="'.$this->roleUrl('role.dashboard', 'admin').'"', false)
            ->assertSee('href="'.$this->roleUrl('role.property-management', 'admin').'"', false)
            ->assertSee('href="'.$this->roleUrl('role.owners.index', 'admin').'"', false)
            ->assertSee('href="'.$this->roleUrl('role.user-management', 'admin').'"', false)
            ->assertSee('href="'.$this->roleUrl('role.inquiries.index', 'admin').'"', false)
            ->assertSee('href="'.$this->roleUrl('role.appointments.index', 'admin').'"', false)
            ->assertSee('href="'.$this->roleUrl('role.settings.edit', 'admin').'"', false)
            ->assertSee('href="'.$this->roleUrl('role.notifications.index', 'admin').'"', false)
            ->assertSeeInOrder([
                '>Overview</p>',
                '>Dashboard</span>',
                '>Properties</p>',
                '>Properties</span>',
                '>Owners</span>',
                '>Clients</p>',
                '>Inquiries</span>',
                '>Appointments</span>',
                '>System</p>',
                '>Users</span>',
                '>Settings</span>',
                '>Notifications</span>',
            ], false);
    }

    public function test_admin_inquiry_sidebar_keeps_its_label_icon_and_active_state(): void
    {
        [$admin, $role] = $this->createUser('Admin');
        $this->createUser('Agent');
        $inquiriesUrl = $this->roleUrl('role.inquiries.index', 'admin');

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $role->getKey()])
            ->get($inquiriesUrl)
            ->assertOk()
            ->assertSee('href="'.$inquiriesUrl.'"', false)
            ->assertSee('aria-label="Inquiries"', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('<svg class="w-4 h-4 shrink-0 text-[#C6A15B]"', false)
            ->assertSee('>Inquiries</span>', false)
            ->assertDontSee('#sidebar a[aria-current="page"] > span:last-child', false);
    }

    public function test_admin_sidebar_hides_permission_gated_links_without_permissions(): void
    {
        [$admin, $role] = $this->createUser('Admin');

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $role->getKey()])
            ->get($this->roleUrl('role.profile', 'admin'))
            ->assertOk()
            ->assertSee('aria-label="Admin Sidebar Navigation"', false)
            ->assertSee('href="'.$this->roleUrl('role.property-management', 'admin').'"', false)
            ->assertSee('href="'.$this->roleUrl('role.inquiries.index', 'admin').'"', false)
            ->assertDontSee('href="'.$this->roleUrl('role.user-management', 'admin').'"', false)
            ->assertDontSee('href="'.$this->roleUrl('role.contracts.index', 'admin').'"', false)
            ->assertDontSee('href="'.$this->roleUrl('role.settings.edit', 'admin').'"', false);
    }

    public function test_admin_sidebar_marks_the_notification_center_as_the_active_link(): void
    {
        [$admin, $role] = $this->createUser('Admin');
        $centerUrl = $this->roleUrl('role.notifications.index', 'admin');

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $role->getKey()])
            ->get($centerUrl)
            ->assertOk()
            ->assertSee('href="'.$centerUrl.'"', false)
            ->assertSeeInOrder([
                'href="'.$centerUrl.'"',
                'bg-[#1E293B] text-white font-medium border-l-2 border-[#C6A15B]',
                'aria-current="page"',
            ], false);
    }

    public function test_agent_sidebar_uses_the_shared_shell_and_keeps_its_menu_destinations(): void
    {
        [$agent, $role] = $this->createUser('Agent');
        $dashboardUrl = $this->roleUrl('role.dashboard', 'agent');
        $inquiriesUrl = $this->roleUrl('role.inquiries.index', 'agent');
        $appointmentsUrl = $this->roleUrl('role.agent-appointments.index', 'agent');
        $rescheduleAppointmentsUrl = route('role.agent-appointments.index', [
            'roleSlug' => 'agent',
            'reschedule_requests' => 1,
        ]);
        $propertiesUrl = $this->roleUrl('role.property-management', 'agent');
        $ownersUrl = $this->roleUrl('role.owners.index', 'agent');
        $notificationsUrl = $this->roleUrl('role.notifications.index', 'agent');

        $response = $this->actingAs($agent)
            ->withSession(['active_role_id' => $role->getKey()])
            ->get($this->roleUrl('role.profile', 'agent'));

        $response
            ->assertOk()
            ->assertSee('id="agent-sidebar"', false)
            ->assertSee('aria-label="Agent navigation"', false)
            ->assertSee('aria-label="Agent sidebar"', false)
            ->assertSee('aria-label="Close Agent navigation"', false)
            ->assertSee('x-show="sidebarOpen"', false)
            ->assertSee('@click="sidebarOpen = false"', false)
            ->assertSee('Agent Suite')
            ->assertSee($agent->name)
            ->assertSee($agent->email)
            ->assertSee('action="'.route('logout').'"', false)
            ->assertSee('href="'.$dashboardUrl.'"', false)
            ->assertSee('href="'.$propertiesUrl.'"', false)
            ->assertDontSee('href="'.route('properties.create').'"', false)
            ->assertSee('href="'.$inquiriesUrl.'"', false)
            ->assertSee('href="'.$appointmentsUrl.'"', false)
            ->assertSee('href="'.$rescheduleAppointmentsUrl.'"', false)
            ->assertSee('href="'.$ownersUrl.'"', false)
            ->assertSee('href="'.$notificationsUrl.'"', false)
            ->assertSeeInOrder([
                '>Workspace</p>',
                '>Dashboard</span>',
                '>Clients</p>',
                '>Inquiries</span>',
                '>Appointments</span>',
                '>Reschedule Requests</span>',
                '>Properties</p>',
                '>Properties</span>',
                '>Owners</span>',
                '>Account</p>',
                '>Notifications</span>',
            ], false)
            ->assertSeeInOrder([
                'href="'.$dashboardUrl.'"',
                'href="'.$inquiriesUrl.'"',
                'href="'.$appointmentsUrl.'"',
                'href="'.$rescheduleAppointmentsUrl.'"',
                'href="'.$propertiesUrl.'"',
                'href="'.$ownersUrl.'"',
                'href="'.$notificationsUrl.'"',
            ], false)
            ->assertSee('href="'.$this->roleUrl('role.profile', 'agent').'"', false)
            ->assertDontSee('href="'.$this->roleUrl('role.user-management', 'agent').'"', false)
            ->assertDontSee('href="'.$this->roleUrl('role.settings.edit', 'agent').'"', false);

        $html = $response->getContent();
        $sidebarMatches = preg_match('/<aside\b[^>]*id="agent-sidebar"[^>]*>.*?<\/aside>/s', $html, $sidebar);
        $this->assertSame(1, $sidebarMatches);
        $sidebarHtml = $sidebar[0] ?? '';
        $this->assertStringNotContainsString($agent->name, $sidebarHtml);
        $this->assertStringNotContainsString($agent->email, $sidebarHtml);
        $this->assertSame(1, substr_count($html, 'href="'.$this->roleUrl('role.profile', 'agent').'"'));
        $this->assertSame(1, substr_count($html, 'action="'.route('logout').'"'));
    }

    public function test_agent_sidebar_marks_reschedule_appointments_as_the_active_link(): void
    {
        [$agent, $role] = $this->createUser('Agent');
        $rescheduleAppointmentsUrl = route('role.agent-appointments.index', [
            'roleSlug' => 'agent',
            'reschedule_requests' => 1,
        ]);

        $response = $this->actingAs($agent)
            ->withSession(['active_role_id' => $role->getKey()])
            ->get($rescheduleAppointmentsUrl)
            ->assertOk()
            ->assertSee('href="'.$rescheduleAppointmentsUrl.'"', false)
            ->assertSee('data-testid="agent-reschedule-request-count"', false)
            ->assertSee('aria-label="0 pending reschedule requests"', false)
            ->assertSeeInOrder([
                'href="'.$rescheduleAppointmentsUrl.'"',
                'border border-[#C6A15B]/30 bg-[#1E293B] text-white',
                'aria-current="page"',
            ], false);

        $this->assertSame(1, substr_count($response->getContent(), 'aria-current="page"'));
    }

    public function test_agent_sidebar_marks_the_notification_center_as_the_active_link(): void
    {
        [$agent, $role] = $this->createUser('Agent');
        $centerUrl = $this->roleUrl('role.notifications.index', 'agent');

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $role->getKey()])
            ->get($centerUrl)
            ->assertOk()
            ->assertSee('href="'.$centerUrl.'"', false)
            ->assertSeeInOrder([
                'href="'.$centerUrl.'"',
                'border border-[#C6A15B]/30 bg-[#1E293B] text-white',
                'aria-current="page"',
            ], false);
    }

    public function test_agent_sidebar_marks_my_deals_as_the_active_link(): void
    {
        [$agent, $role] = $this->createUser('Agent');
        $dealsUrl = $this->roleUrl('role.agent-deals.index', 'agent');

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $role->getKey()])
            ->get($dealsUrl)
            ->assertOk()
            ->assertSee('href="'.$dealsUrl.'"', false)
            ->assertSeeInOrder([
                'href="'.$dealsUrl.'"',
                'border border-[#C6A15B]/30 bg-[#1E293B] text-white',
                'aria-current="page"',
            ], false);
    }

    public function test_agent_sidebar_role_switcher_only_renders_when_multiple_roles_are_available(): void
    {
        $agentRole = Role::create(['name' => 'Agent', 'guard_name' => 'web']);
        $adminRole = Role::create(['name' => 'Admin', 'guard_name' => 'web']);

        $multiRoleAgent = User::factory()->create();
        $multiRoleAgent->assignRole([$adminRole, $agentRole]);

        $this->actingAs($multiRoleAgent)
            ->withSession(['active_role_id' => $agentRole->getKey()])
            ->get($this->roleUrl('role.profile', 'agent'))
            ->assertOk()
            ->assertSee('id="agent-active-role-switcher"', false)
            ->assertSee('value="'.$agentRole->getKey().'"', false)
            ->assertSee('value="'.$adminRole->getKey().'"', false);

        $singleRoleAgent = User::factory()->create();
        $singleRoleAgent->assignRole($agentRole);

        $this->actingAs($singleRoleAgent)
            ->withSession(['active_role_id' => $agentRole->getKey()])
            ->get($this->roleUrl('role.profile', 'agent'))
            ->assertOk()
            ->assertDontSee('id="agent-active-role-switcher"', false);
    }

    /**
     * @return array{User, Role}
     */
    private function createUser(string $roleName, array $permissions = []): array
    {
        $role = Role::firstOrCreate([
            'name' => $roleName,
            'guard_name' => 'web',
        ]);

        foreach ($permissions as $permissionName) {
            $permission = Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]);
            $role->givePermissionTo($permission);
        }

        $user = User::factory()->create();
        $user->assignRole($role);

        return [$user, $role];
    }

    private function roleUrl(string $routeName, string $roleSlug): string
    {
        return route($routeName, ['roleSlug' => $roleSlug]);
    }
}
