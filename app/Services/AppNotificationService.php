<?php

namespace App\Services;

use App\Contracts\AppNotificationInterface;
use App\Models\AppNotification;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Validator;

class AppNotificationService
{
    public function __construct(
        private readonly AppNotificationInterface $appNotificationRepository
    ) {}

    public function listForUser(User $user, int $perPage = 15, ?string $state = null): LengthAwarePaginator
    {
        return $this->appNotificationRepository->paginateForUser(
            (int) $user->getKey(),
            $perPage,
            $state
        );
    }

    public function unreadCountForUser(User $user): int
    {
        return $this->appNotificationRepository->unreadCountForUser(
            (int) $user->getKey()
        );
    }

    public function markAsRead(User $user, int $notificationId): AppNotification
    {
        $notification = $this->appNotificationRepository->markAsRead(
            $notificationId,
            (int) $user->getKey()
        );

        abort_if($notification === null, 404);

        return $notification;
    }

    public function markAllAsRead(User $user): int
    {
        return $this->appNotificationRepository->markAllAsRead(
            (int) $user->getKey()
        );
    }

    public function createForRecipient(
        User $recipient,
        array $attributes
    ): AppNotification {
        $validated = Validator::make(
            array_merge($attributes, ['user_id' => $recipient->getKey()]),
            [
                'user_id' => ['required', 'integer', 'exists:users,id'],
                'type' => ['required', 'string', 'max:100'],
                'title' => ['required', 'string', 'max:255'],
                'message' => ['required', 'string'],
                'data' => ['nullable', 'array'],
            ]
        )->validate();

        unset($validated['user_id']);

        return $this->appNotificationRepository->createForUser(
            (int) $recipient->getKey(),
            $validated
        );
    }
}
