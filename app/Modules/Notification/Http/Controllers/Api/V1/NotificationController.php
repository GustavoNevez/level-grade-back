<?php

namespace App\Modules\Notification\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Modules\Notification\Models\Notification;
use App\Modules\Notification\Repositories\NotificationRepository;
use Illuminate\Http\JsonResponse;

class NotificationController extends Controller
{
    public function __construct(
        private readonly NotificationRepository $notificationRepository
    ) {}

    public function index(): JsonResponse
    {
        $notifications = $this->notificationRepository->getByUserId(request()->user()->id);

        return response()->json($notifications);
    }

    public function markAsRead(Notification $notification): JsonResponse
    {
        $this->authorize('update', $notification);

        $this->notificationRepository->markAsRead($notification->id);

        return response()->json($notification->fresh());
    }
}
