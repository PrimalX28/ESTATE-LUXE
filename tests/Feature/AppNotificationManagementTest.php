<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\User;
use App\Services\AppNotificationService;
use App\Support\CustomerRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppNotificationManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_customer_can_list_their_notifications(): void
    {
        $customer = $this->createCustomerUser();
        $notification = $this->createNotification($customer, [
            'title' => 'Your inquiry was updated',
        ]);

        $this->actingAs($customer)
            ->getJson(route('notifications.index'))
            ->assertOk()
            ->assertJsonStructure([
                'data' => [[
                    'id',
                    'title',
                    'message',
                    'read_at',
                    'created_at',
                ]],
                'unread_count',
            ])
            ->assertJsonPath('data.0.id', $notification->id)
            ->assertJsonPath('data.0.title', 'Your inquiry was updated')
            ->assertJsonPath('data.0.message', 'An inquiry has been updated.')
            ->assertJsonPath('data.0.read_at', null)
            ->assertJsonPath('unread_count', 1);
    }

    public function test_customer_cannot_list_another_users_notifications(): void
    {
        $customer = $this->createCustomerUser();
        $otherUser = User::factory()->create();
        $ownNotification = $this->createNotification($customer, ['title' => 'Visible']);
        $this->createNotification($otherUser, ['title' => 'Private to another user']);

        $this->actingAs($customer)
            ->getJson(route('notifications.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $ownNotification->id)
            ->assertDontSee('Private to another user');
    }

    public function test_customer_can_mark_their_own_notification_as_read(): void
    {
        $customer = $this->createCustomerUser();
        $notification = $this->createNotification($customer);

        $this->actingAs($customer)
            ->postJson(route('notifications.read', $notification->id))
            ->assertOk()
            ->assertJsonPath('notification.id', $notification->id)
            ->assertJsonPath('unread_count', 0);

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_customer_cannot_mark_another_users_notification_as_read(): void
    {
        $customer = $this->createCustomerUser();
        $otherUser = User::factory()->create();
        $notification = $this->createNotification($otherUser);

        $this->actingAs($customer)
            ->postJson(route('notifications.read', $notification->id))
            ->assertNotFound();

        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_customer_mark_all_action_only_updates_their_notifications(): void
    {
        $customer = $this->createCustomerUser();
        $otherUser = User::factory()->create();
        $unreadOne = $this->createNotification($customer);
        $unreadTwo = $this->createNotification($customer);
        $alreadyRead = $this->createNotification($customer, ['read_at' => now()]);
        $otherUnread = $this->createNotification($otherUser);

        $this->actingAs($customer)
            ->postJson(route('notifications.read-all'))
            ->assertOk()
            ->assertJsonPath('updated', 2)
            ->assertJsonPath('unread_count', 0);

        $this->assertNotNull($unreadOne->fresh()->read_at);
        $this->assertNotNull($unreadTwo->fresh()->read_at);
        $this->assertNotNull($alreadyRead->fresh()->read_at);
        $this->assertNull($otherUnread->fresh()->read_at);
    }

    public function test_unread_count_includes_only_the_authenticated_users_unread_notifications(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $this->createNotification($user);
        $this->createNotification($user, ['read_at' => now()]);
        $this->createNotification($otherUser);

        $this->actingAs($user)
            ->getJson(route('notifications.index'))
            ->assertOk()
            ->assertJsonPath('unread_count', 1);
    }

    public function test_service_creates_a_notification_for_its_recipient_not_a_supplied_user_id(): void
    {
        $recipient = User::factory()->create();
        $otherUser = User::factory()->create();

        $notification = app(AppNotificationService::class)->createForRecipient($recipient, [
            'user_id' => $otherUser->getKey(),
            'type' => 'inquiry.updated',
            'title' => 'Inquiry updated',
            'message' => 'An inquiry has been updated.',
            'data' => ['inquiry_id' => 42],
        ]);

        $this->assertSame($recipient->getKey(), $notification->user_id);
        $this->assertSame(['inquiry_id' => 42], $notification->data);
    }

    public function test_guest_cannot_access_notification_routes(): void
    {
        $this->get(route('notifications.index'))->assertRedirect(route('login'));
        $this->post(route('notifications.read', 1))->assertRedirect(route('login'));
        $this->post(route('notifications.read-all'))->assertRedirect(route('login'));
    }

    public function test_authenticated_inactive_user_cannot_access_notification_routes(): void
    {
        $customer = $this->createCustomerUser();
        $unreadOne = $this->createNotification($customer);
        $unreadTwo = $this->createNotification($customer);

        $this->actingAs($customer);
        $customer->forceFill(['is_active' => false])->save();

        $this->getJson(route('notifications.index'))
            ->assertForbidden()
            ->assertJsonPath('success', false);

        $this->actingAs($customer)
            ->postJson(route('notifications.read-all'))
            ->assertForbidden()
            ->assertJsonPath('success', false);

        $this->actingAs($customer)
            ->postJson(route('notifications.read', $unreadOne->id))
            ->assertForbidden()
            ->assertJsonPath('success', false);

        $this->assertNull($unreadOne->fresh()->read_at);
        $this->assertNull($unreadTwo->fresh()->read_at);
        $this->assertDatabaseCount('notifications', 2);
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

    private function createCustomerUser(): User
    {
        $customer = User::factory()->create();
        CustomerRole::assignTo($customer);
        $this->withSession(['active_role_id' => CustomerRole::ensureExists()->getKey()]);

        return $customer;
    }
}
