<?php

namespace App\Modules\Notification\Services;

use App\Models\User;
use App\Modules\Athlete\Models\Athlete;
use App\Modules\Notification\Models\Notification;
use Illuminate\Support\Collection;

class NotificationService
{
    public function __construct(
        private readonly PushNotificationService $pushNotificationService
    ) {}

    /**
     * @param  Collection<int, User>|array<int, User|int>  $recipients
     */
    public function notifyUsers(Collection|array $recipients, string $type, string $title, string $body, string $screen, array $params = [], array $context = []): void
    {
        $recipientUsers = collect($recipients)
            ->map(function (User|int $recipient): ?User {
                if ($recipient instanceof User) {
                    return $recipient;
                }

                return User::query()->find($recipient);
            })
            ->filter()
            ->unique(fn (User $recipient) => $recipient->id)
            ->values();

        foreach ($recipientUsers as $recipient) {
            $notification = Notification::create([
                'user_id' => $recipient->id,
                'type' => $type,
                'title' => $title,
                'body' => $body,
                'data_json' => [
                    'deeplink' => [
                        'screen' => $screen,
                        'params' => $params,
                    ],
                    'context' => $context,
                ],
            ]);

            $this->pushNotificationService->sendToUser($recipient, $notification);
        }
    }

    /**
     * @param  array<int, string>  $roles
     */
    public function notifySchoolRoles(int $schoolId, array $roles, string $type, string $title, string $body, string $screen, array $params = [], array $context = [], ?int $excludeUserId = null): void
    {
        $users = User::query()
            ->role($roles, 'web')
            ->where('school_id', $schoolId)
            ->when($excludeUserId, fn ($query) => $query->where('id', '!=', $excludeUserId))
            ->get();

        $this->notifyUsers($users, $type, $title, $body, $screen, $params, $context);
    }

    public function notifyAthleteAndParents(Athlete $athlete, string $type, string $title, string $body, string $screen, array $params = [], array $context = []): void
    {
        $athlete->loadMissing('user', 'parents');

        $recipients = collect([$athlete->user])
            ->merge($athlete->parents)
            ->filter();

        $this->notifyUsers($recipients, $type, $title, $body, $screen, $params, $context);
    }
}
