<?php

namespace App\Modules\Notification\Services;

use App\Models\User;
use App\Modules\Notification\Models\Notification;
use App\Modules\Notification\Models\NotificationDevice;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PushNotificationService
{
    public static function contract(): array
    {
        return [
            'provider' => 'fcm',
            'notification' => [
                'title' => 'string',
                'body' => 'string',
            ],
            'data' => [
                'notification_id' => 'string',
                'type' => 'string',
                'deeplink_screen' => 'string',
                'deeplink_params' => 'json-string',
                'context' => 'json-string',
            ],
        ];
    }

    public function sendToUser(User $user, Notification $notification): void
    {
        $serverKey = trim((string) config('services.fcm.server_key', ''));
        if ($serverKey === '') {
            return;
        }

        $tokens = NotificationDevice::query()
            ->where('user_id', $user->id)
            ->pluck('fcm_token')
            ->filter()
            ->values()
            ->all();

        if (empty($tokens) && filled($user->fcm_token)) {
            $tokens = [$user->fcm_token];
        }

        $tokens = array_values(array_unique(array_filter(array_map(
            static fn ($value) => trim((string) $value),
            $tokens
        ))));

        if ($tokens === []) {
            return;
        }

        $response = Http::withHeaders([
            'Authorization' => 'key='.$serverKey,
            'Content-Type' => 'application/json',
        ])->timeout(10)->post('https://fcm.googleapis.com/fcm/send', [
            'registration_ids' => $tokens,
            ...$this->buildPayload($notification),
        ]);

        if ($response->failed()) {
            Log::warning('Failed to dispatch FCM notification.', [
                'notification_id' => $notification->id,
                'user_id' => $user->id,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
        }
    }

    public function buildPayload(Notification $notification): array
    {
        $deeplink = data_get($notification->data_json, 'deeplink', []);
        $context = data_get($notification->data_json, 'context', []);

        return [
            'notification' => [
                'title' => $notification->title,
                'body' => $notification->body,
            ],
            'data' => [
                'notification_id' => (string) $notification->id,
                'type' => (string) $notification->type,
                'deeplink_screen' => (string) data_get($deeplink, 'screen', ''),
                'deeplink_params' => json_encode(data_get($deeplink, 'params', []), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}',
                'context' => json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}',
            ],
        ];
    }
}
