<?php

namespace App\Modules\Notification\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Modules\Notification\Models\Notification;
use App\Modules\Notification\Models\NotificationDevice;
use App\Modules\Notification\Repositories\NotificationRepository;
use App\Modules\Notification\Services\PushNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function __construct(
        private readonly NotificationRepository $notificationRepository,
        private readonly PushNotificationService $pushNotificationService
    ) {}

    public function index(): JsonResponse
    {
        $notifications = $this->notificationRepository->getByUserId(request()->user()->id);

        return response()->json($notifications);
    }

    public function unreadCount(): JsonResponse
    {
        $count = $this->notificationRepository->getUnreadCountByUserId(request()->user()->id);

        return response()->json(['unread_count' => $count]);
    }

    public function markAsRead(Notification $notification): JsonResponse
    {
        $this->authorize('update', $notification);

        $this->notificationRepository->markAsRead($notification->id);

        return response()->json($notification->fresh());
    }

    public function upsertDevice(Request $request): JsonResponse
    {
        $data = $request->validate([
            'fcm_token' => ['required', 'string', 'min:16', 'max:4096'],
            'device_uuid' => ['required', 'string', 'max:191'],
            'platform' => ['nullable', 'string', 'max:32'],
            'app_version' => ['nullable', 'string', 'max:64'],
        ]);

        $user = $request->user();

        $device = NotificationDevice::query()->updateOrCreate(
            [
                'user_id' => $user->id,
                'device_uuid' => trim($data['device_uuid']),
            ],
            [
                'fcm_token' => trim($data['fcm_token']),
                'platform' => $data['platform'] ?? null,
                'app_version' => $data['app_version'] ?? null,
                'last_seen_at' => now(),
            ]
        );

        $user->forceFill(['fcm_token' => $device->fcm_token])->save();

        return response()->json([
            'device' => [
                'id' => $device->id,
                'device_uuid' => $device->device_uuid,
                'fcm_token' => $device->fcm_token,
                'platform' => $device->platform,
                'app_version' => $device->app_version,
                'last_seen_at' => optional($device->last_seen_at)->toIso8601String(),
            ],
            'push_contract' => PushNotificationService::contract(),
        ]);
    }

    public function deleteDevice(Request $request): JsonResponse
    {
        $data = $request->validate([
            'device_uuid' => ['required', 'string', 'max:191'],
        ]);

        $user = $request->user();

        NotificationDevice::query()
            ->where('user_id', $user->id)
            ->where('device_uuid', trim($data['device_uuid']))
            ->delete();

        $latestToken = NotificationDevice::query()
            ->where('user_id', $user->id)
            ->latest('last_seen_at')
            ->value('fcm_token');

        $user->forceFill(['fcm_token' => $latestToken])->save();

        return response()->json([
            'deleted' => true,
            'push_contract' => PushNotificationService::contract(),
        ]);
    }
}
