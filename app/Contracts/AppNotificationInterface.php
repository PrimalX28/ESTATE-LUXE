<?php

namespace App\Contracts;

use App\Models\AppNotification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface AppNotificationInterface
{
    public function paginateForUser(int $userId, int $perPage, ?string $state = null): LengthAwarePaginator;

    public function unreadCountForUser(int $userId): int;

    public function findForUser(int $notificationId, int $userId): ?AppNotification;

    public function markAsRead(int $notificationId, int $userId): ?AppNotification;

    public function markAllAsRead(int $userId): int;

    public function createForUser(int $userId, array $attributes): AppNotification;
}
