<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\Role;
use App\Models\User;
use App\Support\CustomerRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerNotificationNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_unread_notification_count_is_server_rendered_in_customer_navigation_badges(): void
    {
        [$customer, $role] = $this->createUserWithRole(CustomerRole::NAME);
        AppNotification::query()->create([
            'user_id' => $customer->getKey(),
            'type' => 'appointment.status_changed',
            'title' => 'Appointment status updated',
            'message' => 'Your appointment status changed.',
        ]);

        $html = $this->actingAs($customer)
            ->withSession(['active_role_id' => $role->getKey()])
            ->get(route('role.notifications.index', ['roleSlug' => 'customer']))
            ->assertOk()
            ->assertSee('data-initial-unread-count="1"', false)
            ->getContent();

        $this->assertSame(4, substr_count($html, 'data-customer-unread-badge'));
        $this->assertSame(4, substr_count($html, '>1</span>'));
    }

    public function test_customer_sees_desktop_and_mobile_notification_controls(): void
    {
        [$customer, $role] = $this->createUserWithRole(CustomerRole::NAME);

        $this->actingAs($customer)
            ->withSession(['active_role_id' => $role->getKey()])
            ->get(route('home'))
            ->assertOk()
            ->assertSee('data-customer-notification-ui="desktop"', false)
            ->assertSee('data-customer-notification-ui="mobile"', false)
            ->assertSee('aria-label="Open account menu for '.$customer->name.'"', false)
            ->assertSee('Favourites')
            ->assertSee('Log Out')
            ->assertSee('id="notification-detail-dialog"', false)
            ->assertSee('openNotificationDetails(notification)', false)
            ->assertSee(route('role.favorites.index', ['roleSlug' => 'customer']), false)
            ->assertSee('Customer notifications', false)
            ->assertSee(route('notifications.index'), false);
    }

    public function test_customer_notifications_render_with_dashboard_and_standalone_catalog_navigation(): void
    {
        [$customer, $role] = $this->createUserWithRole(CustomerRole::NAME);

        $this->actingAs($customer)
            ->withSession(['active_role_id' => $role->getKey()])
            ->get(route('role.dashboard', ['roleSlug' => 'customer']))
            ->assertOk()
            ->assertSee('data-customer-notification-ui="desktop"', false)
            ->assertSee('data-customer-notification-ui="mobile"', false);

        $this->get(route('role.properties.index', ['roleSlug' => 'customer']))
            ->assertOk()
            ->assertSee('data-customer-notification-ui="desktop"', false)
            ->assertSee('data-customer-notification-ui="mobile"', false);
    }

    public function test_guest_does_not_see_customer_notification_controls(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('data-customer-notification-ui', false)
            ->assertDontSee('Customer notifications');
    }

    public function test_admin_and_agent_do_not_see_customer_notification_controls(): void
    {
        foreach (['Admin', 'Agent'] as $roleName) {
            [$user, $role] = $this->createUserWithRole($roleName);

            $this->actingAs($user)
                ->withSession(['active_role_id' => $role->getKey()])
                ->get(route('home'))
                ->assertOk()
                ->assertDontSee('data-customer-notification-ui', false)
                ->assertDontSee('Customer notifications');
        }
    }

    /**
     * @return array{User, Role}
     */
    private function createUserWithRole(string $roleName): array
    {
        $role = Role::query()->firstOrCreate([
            'name' => $roleName,
            'guard_name' => 'web',
        ]);
        $user = User::factory()->create();
        $user->assignRole($role);

        return [$user, $role];
    }
}
