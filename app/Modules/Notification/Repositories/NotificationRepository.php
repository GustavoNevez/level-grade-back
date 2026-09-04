<?php

namespace App\Modules\Notification\Repositories;

use App\Modules\Notification\Models\Notification;
use Illuminate\Database\Eloquent\Collection;

class NotificationRepository
{
    public function __construct(
        private readonly Notification $model
    ) {}

    public function getByUserId(int $userId): Collection
    {
        return $this->model->newQuery()
            ->where('user_id', $userId)
            ->latest()
            ->get();
    }

    public function getUnreadCountByUserId(int $userId): int
    {
        return $this->model->newQuery()
            ->where('user_id', $userId)
            ->whereNull('read_at')
            ->count();
    }

    public function markAsRead(int $notificationId): bool
    {
        $notification = $this->model->newQuery()->findOrFail($notificationId);

        return $notification->update(['read_at' => now()]);
    }

    public function find(int $id): ?Notification
    {
        return $this->model->newQuery()->find($id);
    }
}
