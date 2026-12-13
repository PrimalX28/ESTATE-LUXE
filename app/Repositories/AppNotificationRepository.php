<?php

namespace App\Repositories;

use App\Contracts\AppNotificationInterface;
use App\Models\AppNotification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class AppNotificationRepository implements AppNotificationInterface
{
    public function paginateForUser(int $userId, int $perPage, ?string $state = null): LengthAwarePaginator
    {
        return AppNotification::query()
            ->where('user_id', $userId)
            ->when($state === 'unread', fn ($query) => $query->whereNull('read_at'))
            ->when($state === 'read', fn ($query) => $query->whereNotNull('read_at'))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function unreadCountForUser(int $userId): int
    {
        return AppNotification::query()
            ->where('user_id', $userId)
            ->whereNull('read_at')
            ->count();
    }

    public function findForUser(int $notificationId, int $userId): ?AppNotification
    {
        return AppNotification::query()
            ->where('user_id', $userId)
            ->whereKey($notificationId)
            ->first();
    }

    public function markAsRead(int $notificationId, int $userId): ?AppNotification
    {
        AppNotification::query()
            ->where('user_id', $userId)
            ->whereKey($notificationId)
            ->whereNull('read_at')
            ->update([
                'read_at' => now(),
                'updated_at' => now(),
            ]);

        return $this->findForUser($notificationId, $userId);
    }

    public function markAllAsRead(int $userId): int
    {
        return AppNotification::query()
            ->where('user_id', $userId)
            ->whereNull('read_at')
            ->update([
                'read_at' => now(),
                'updated_at' => now(),
            ]);
    }

    public function createForUser(int $userId, array $attributes): AppNotification
    {
        return AppNotification::query()->create(array_merge(
            $attributes,
            ['user_id' => $userId]
        ));
    }
}
