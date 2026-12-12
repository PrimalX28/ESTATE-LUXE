<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\User;
use App\Services\AppNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppNotificationManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_view_their_notifications(): void
    {
        $user = User::factory()->create();
        $notification = $this->createNotification($user, [
            'title' => 'Your inquiry was updated',
        ]);

        $this->actingAs($user)
            ->getJson(route('notifications.index'))
            ->assertOk()
            ->assertJsonPath('data.0.id', $notification->id)
            ->assertJsonPath('data.0.title', 'Your inquiry was updated')
            ->assertJsonPath('unread_count', 1);
    }

    public function test_user_sees_only_their_own_notifications(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $ownNotification = $this->createNotification($user, ['title' => 'Visible']);
        $this->createNotification($otherUser, ['title' => 'Private to another user']);

        $this->actingAs($user)
            ->getJson(route('notifications.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $ownNotification->id)
            ->assertDontSee('Private to another user');
    }

    public function test_user_can_mark_their_own_notification_as_read(): void
    {
        $user = User::factory()->create();
        $notification = $this->createNotification($user);

        $this->actingAs($user)
            ->postJson(route('notifications.read', $notification->id))
            ->assertOk()
            ->assertJsonPath('notification.id', $notification->id)
            ->assertJsonPath('unread_count', 0);

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_user_cannot_mark_another_users_notification_as_read(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $notification = $this->createNotification($otherUser);

        $this->actingAs($user)
            ->postJson(route('notifications.read', $notification->id))
            ->assertNotFound();

        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_user_can_mark_all_their_unread_notifications_as_read(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $unreadOne = $this->createNotification($user);
        $unreadTwo = $this->createNotification($user);
        $alreadyRead = $this->createNotification($user, ['read_at' => now()]);
        $otherUnread = $this->createNotification($otherUser);

        $this->actingAs($user)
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
