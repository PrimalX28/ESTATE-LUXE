<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\Role;
use App\Models\User;
use App\Support\CustomerRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationCenterTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_the_admin_notification_center(): void
    {
        [$user, $role] = $this->createUserWithRole('Admin');
        $notification = $this->createNotification($user, ['title' => 'Admin account update']);

        $this->actingAs($user)
            ->withSession(['active_role_id' => $role->getKey()])
            ->get(route('role.notifications.index', ['roleSlug' => 'admin']))
            ->assertOk()
            ->assertSee('Notifications')
            ->assertSee($notification->title)
            ->assertSee($notification->message)
            ->assertSee($notification->type);
    }

    public function test_agent_can_access_the_agent_notification_center(): void
    {
        [$user, $role] = $this->createUserWithRole('Agent');
        $notification = $this->createNotification($user, ['title' => 'Agent assignment update']);

        $this->actingAs($user)
            ->withSession(['active_role_id' => $role->getKey()])
            ->get(route('role.notifications.index', ['roleSlug' => 'agent']))
            ->assertOk()
            ->assertSee($notification->title);
    }

    public function test_customer_can_access_the_customer_notification_center(): void
    {
        [$user, $role] = $this->createUserWithRole(CustomerRole::NAME);
        $notification = $this->createNotification($user, ['title' => 'Customer inquiry update']);

        $this->actingAs($user)
            ->withSession(['active_role_id' => $role->getKey()])
            ->get(route('role.notifications.index', ['roleSlug' => 'customer']))
            ->assertOk()
            ->assertSee($notification->title);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        foreach (['admin', 'agent', 'customer'] as $roleSlug) {
            $this->get(route('role.notifications.index', ['roleSlug' => $roleSlug]))
                ->assertRedirect(route('login'));
        }
    }

    public function test_wrong_role_access_is_forbidden(): void
    {
        [$admin, $adminRole] = $this->createUserWithRole('Admin');
        [$agent, $agentRole] = $this->createUserWithRole('Agent');
        [$customer, $customerRole] = $this->createUserWithRole(CustomerRole::NAME);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->getKey()])
            ->get(route('role.notifications.index', ['roleSlug' => 'agent']))
            ->assertForbidden();

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->getKey()])
            ->get(route('role.notifications.index', ['roleSlug' => 'customer']))
            ->assertForbidden();

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->getKey()])
            ->get(route('role.notifications.index', ['roleSlug' => 'admin']))
            ->assertForbidden();

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->getKey()])
            ->get(route('role.notifications.index', ['roleSlug' => 'customer']))
            ->assertForbidden();

        $this->actingAs($customer)
            ->withSession(['active_role_id' => $customerRole->getKey()])
            ->get(route('role.notifications.index', ['roleSlug' => 'admin']))
            ->assertForbidden();

        $this->actingAs($customer)
            ->withSession(['active_role_id' => $customerRole->getKey()])
            ->get(route('role.notifications.index', ['roleSlug' => 'agent']))
            ->assertForbidden();
    }

    public function test_active_role_mismatch_is_forbidden(): void
    {
        [$user, $adminRole] = $this->createUserWithRole('Admin');
        $agentRole = Role::query()->firstOrCreate([
            'name' => 'Agent',
            'guard_name' => 'web',
        ]);
        $user->assignRole($agentRole);

        $this->actingAs($user)
            ->withSession(['active_role_id' => $agentRole->getKey()])
            ->get(route('role.notifications.index', ['roleSlug' => 'admin']))
            ->assertForbidden();

        $this->actingAs($user)
            ->withSession(['active_role_id' => $adminRole->getKey()])
            ->get(route('role.notifications.index', ['roleSlug' => 'agent']))
            ->assertForbidden();

        $this->actingAs($user)
            ->withSession(['active_role_id' => $agentRole->getKey()])
            ->get(route('role.notifications.index', ['roleSlug' => 'agent']))
            ->assertOk();
    }

    public function test_each_user_sees_only_their_own_notifications(): void
    {
        [$customer, $role] = $this->createUserWithRole(CustomerRole::NAME);
        $otherUser = User::factory()->create();

        $this->createNotification($customer, ['title' => 'Visible to owner']);
        $this->createNotification($otherUser, ['title' => 'Private to another user']);

        $this->actingAs($customer)
            ->withSession(['active_role_id' => $role->getKey()])
            ->get(route('role.notifications.index', ['roleSlug' => 'customer']))
            ->assertOk()
            ->assertSee('Visible to owner')
            ->assertDontSee('Private to another user');
    }

    public function test_all_unread_and_read_filters_work(): void
    {
        [$customer, $role] = $this->createUserWithRole(CustomerRole::NAME);

        $this->createNotification($customer, ['title' => 'Unread notice']);
        $this->createNotification($customer, ['title' => 'Read notice', 'read_at' => now()]);

        $base = ['roleSlug' => 'customer'];

        $this->actingAs($customer)
            ->withSession(['active_role_id' => $role->getKey()])
            ->get(route('role.notifications.index', $base))
            ->assertOk()
            ->assertSee('Unread notice')
            ->assertSee('Read notice');

        $this->actingAs($customer)
            ->withSession(['active_role_id' => $role->getKey()])
            ->get(route('role.notifications.index', $base + ['state' => 'unread']))
            ->assertOk()
            ->assertSee('Unread notice')
            ->assertDontSee('Read notice');

        $this->actingAs($customer)
            ->withSession(['active_role_id' => $role->getKey()])
            ->get(route('role.notifications.index', $base + ['state' => 'read']))
            ->assertOk()
            ->assertSee('Read notice')
            ->assertDontSee('Unread notice');
    }

    public function test_invalid_filter_state_is_rejected(): void
    {
        [$customer, $role] = $this->createUserWithRole(CustomerRole::NAME);
        $centerUrl = route('role.notifications.index', ['roleSlug' => 'customer']);

        $this->actingAs($customer)
            ->withSession(['active_role_id' => $role->getKey()])
            ->from($centerUrl)
            ->get(route('role.notifications.index', ['roleSlug' => 'customer', 'state' => 'archived']))
            ->assertRedirect($centerUrl)
            ->assertSessionHasErrors('state');
    }

    public function test_pagination_works_and_preserves_the_filter(): void
    {
        [$customer, $role] = $this->createUserWithRole(CustomerRole::NAME);

        for ($index = 1; $index <= 16; $index++) {
            $this->createNotification($customer, [
                'title' => sprintf('Notification %02d', $index),
            ]);
        }

        $firstPageUrl = route('role.notifications.index', [
            'roleSlug' => 'customer',
            'state' => 'unread',
        ]);
        $secondPageUrl = route('role.notifications.index', [
            'roleSlug' => 'customer',
            'state' => 'unread',
            'page' => 2,
        ]);

        $this->actingAs($customer)
            ->withSession(['active_role_id' => $role->getKey()])
            ->get($firstPageUrl)
            ->assertOk()
            ->assertSee('Notification 16')
            ->assertDontSee('Notification 01')
            ->assertSee($secondPageUrl);

        $this->actingAs($customer)
            ->withSession(['active_role_id' => $role->getKey()])
            ->get($secondPageUrl)
            ->assertOk()
            ->assertSee('Notification 01')
            ->assertDontSee('Notification 16');
    }

    public function test_mark_one_read_only_changes_the_authenticated_users_notification(): void
    {
        [$customer, $role] = $this->createUserWithRole(CustomerRole::NAME);
        $otherUser = User::factory()->create();

        $ownNotification = $this->createNotification($customer, ['title' => 'Own notification']);
        $otherNotification = $this->createNotification($otherUser, ['title' => 'Other notification']);

        $this->actingAs($customer)
            ->withSession(['active_role_id' => $role->getKey()])
            ->post(route('role.notifications.read', [
                'roleSlug' => 'customer',
                'notification' => $ownNotification->getKey(),
                'state' => 'unread',
            ]))
            ->assertRedirect(route('role.notifications.index', [
                'roleSlug' => 'customer',
                'state' => 'unread',
            ]));

        $this->assertNotNull($ownNotification->fresh()->read_at);
        $this->assertNull($otherNotification->fresh()->read_at);

        $this->actingAs($customer)
            ->withSession(['active_role_id' => $role->getKey()])
            ->post(route('role.notifications.read', [
                'roleSlug' => 'customer',
                'notification' => $otherNotification->getKey(),
            ]))
            ->assertNotFound();

        $this->assertNull($otherNotification->fresh()->read_at);
    }

    public function test_mark_all_read_only_changes_the_authenticated_users_notifications(): void
    {
        [$customer, $role] = $this->createUserWithRole(CustomerRole::NAME);
        $otherUser = User::factory()->create();

        $first = $this->createNotification($customer);
        $second = $this->createNotification($customer);
        $otherNotification = $this->createNotification($otherUser);

        $this->actingAs($customer)
            ->withSession(['active_role_id' => $role->getKey()])
            ->post(route('role.notifications.read-all', ['roleSlug' => 'customer']))
            ->assertRedirect(route('role.notifications.index', [
                'roleSlug' => 'customer',
                'state' => 'all',
            ]));

        $this->assertNotNull($first->fresh()->read_at);
        $this->assertNotNull($second->fresh()->read_at);
        $this->assertNull($otherNotification->fresh()->read_at);
    }

    public function test_inactive_accounts_cannot_access_the_page_or_perform_actions(): void
    {
        [$customer, $role] = $this->createUserWithRole(CustomerRole::NAME);
        $notification = $this->createNotification($customer);

        $customer->forceFill(['is_active' => false])->save();

        $this->actingAs($customer)
            ->withSession(['active_role_id' => $role->getKey()])
            ->get(route('role.notifications.index', ['roleSlug' => 'customer']))
            ->assertRedirect(route('login'));

        $this->actingAs($customer)
            ->withSession(['active_role_id' => $role->getKey()])
            ->post(route('role.notifications.read', [
                'roleSlug' => 'customer',
                'notification' => $notification->getKey(),
            ]))
            ->assertRedirect(route('login'));

        $this->actingAs($customer)
            ->withSession(['active_role_id' => $role->getKey()])
            ->post(route('role.notifications.read-all', ['roleSlug' => 'customer']))
            ->assertRedirect(route('login'));

        $this->assertNull($notification->fresh()->read_at);
    }

    /**
     * @return array{User, Role}
     */
    private function createUserWithRole(string $roleName, array $attributes = []): array
    {
        $role = $roleName === CustomerRole::NAME
            ? CustomerRole::ensureExists()
            : Role::query()->firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);

        $user = User::factory()->create($attributes);
        $user->assignRole($role);

        return [$user, $role];
    }

    private function createNotification(User $user, array $attributes = []): AppNotification
    {
        return AppNotification::query()->create(array_merge([
            'type' => 'inquiry.updated',
            'title' => 'Inquiry updated',
            'message' => 'An inquiry has been updated.',
            'data' => null,
            'read_at' => null,
        ], $attributes, [
            'user_id' => $user->getKey(),
        ]));
    }
}
