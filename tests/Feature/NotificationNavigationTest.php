<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Support\CustomerRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sidebar_links_to_the_admin_notification_center(): void
    {
        [$admin, $role] = $this->createUserWithRole('Admin');
        $centerUrl = route('role.notifications.index', ['roleSlug' => 'admin']);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $role->getKey()])
            ->get(route('role.profile', ['roleSlug' => 'admin']))
            ->assertOk()
            ->assertSee('aria-label="Admin sidebar navigation"', false)
            ->assertSee('Notifications')
            ->assertSee('href="'.$centerUrl.'"', false);
    }

    public function test_agent_sidebar_links_to_the_agent_notification_center(): void
    {
        [$agent, $role] = $this->createUserWithRole('Agent');
        $centerUrl = route('role.notifications.index', ['roleSlug' => 'agent']);

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $role->getKey()])
            ->get(route('role.profile', ['roleSlug' => 'agent']))
            ->assertOk()
            ->assertSee('aria-label="Agent sidebar"', false)
            ->assertSee('Notifications')
            ->assertSee('href="'.$centerUrl.'"', false);
    }

    public function test_admin_and_agent_bell_dropdowns_link_to_their_notification_centers(): void
    {
        foreach (['Admin', 'Agent'] as $roleName) {
            [$user, $role] = $this->createUserWithRole($roleName);
            $roleSlug = strtolower($roleName);
            $centerUrl = route('role.notifications.index', ['roleSlug' => $roleSlug]);

            $this->actingAs($user)
                ->withSession(['active_role_id' => $role->getKey()])
                ->get(route('role.profile', ['roleSlug' => $roleSlug]))
                ->assertOk()
                ->assertSee('View all notifications')
                ->assertSee('id="notification-detail-dialog"', false)
                ->assertSee('openNotificationDetails(notification)', false)
                ->assertSee('href="'.$centerUrl.'"', false);
        }
    }

    public function test_customer_account_navigation_and_bell_dropdowns_link_to_the_customer_notification_center(): void
    {
        [$customer, $role] = $this->createUserWithRole(CustomerRole::NAME);
        $centerUrl = route('role.notifications.index', ['roleSlug' => 'customer']);

        $response = $this->actingAs($customer)
            ->withSession(['active_role_id' => $role->getKey()])
            ->get(route('home'))
            ->assertOk()
            ->assertSee('data-customer-notification-ui="desktop"', false)
            ->assertSee('data-customer-notification-ui="mobile"', false)
            ->assertSee('aria-label="Customer account navigation"', false)
            ->assertSee('View all notifications')
            ->assertSee('href="'.$centerUrl.'"', false);

        // Desktop account menu, mobile account drawer, and both bell dropdowns.
        $this->assertGreaterThanOrEqual(4, substr_count($response->getContent(), 'href="'.$centerUrl.'"'));
    }

    public function test_customer_dashboard_notification_panel_links_to_the_notification_center(): void
    {
        [$customer, $role] = $this->createUserWithRole(CustomerRole::NAME);
        $centerUrl = route('role.notifications.index', ['roleSlug' => 'customer']);

        $this->actingAs($customer)
            ->withSession(['active_role_id' => $role->getKey()])
            ->get(route('role.dashboard', ['roleSlug' => 'customer']))
            ->assertOk()
            ->assertSee('elx-link', false)
            ->assertSee('href="'.$centerUrl.'"', false);
    }

    /**
     * @return array{User, Role}
     */
    private function createUserWithRole(string $roleName): array
    {
        $role = $roleName === CustomerRole::NAME
            ? CustomerRole::ensureExists()
            : Role::query()->firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);

        $user = User::factory()->create();
        $user->assignRole($role);

        return [$user, $role];
    }
}
