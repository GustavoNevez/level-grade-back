<?php

namespace App\Modules\Announcement\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Modules\Announcement\Http\Requests\CreateAnnouncementRequest;
use App\Modules\Announcement\Http\Requests\ToggleAnnouncementPinRequest;
use App\Modules\Announcement\Http\Requests\UpdateAnnouncementRequest;
use App\Modules\Announcement\Models\Announcement;
use App\Modules\Announcement\Repositories\AnnouncementRepository;
use App\Modules\Notification\Services\NotificationService;
use Illuminate\Http\JsonResponse;

class AnnouncementController extends Controller
{
    public function __construct(
        private readonly AnnouncementRepository $announcementRepository,
        private readonly NotificationService $notificationService
    ) {}

    public function index(): JsonResponse
    {
        $user = request()->user();

        if (! $user->school_id) {
            return response()->json(['data' => [], 'current_page' => 1, 'last_page' => 1]);
        }

        $announcements = $this->announcementRepository->getBySchoolId($user->school_id);

        return response()->json($announcements);
    }

    public function store(CreateAnnouncementRequest $request): JsonResponse
    {
        $data = array_merge($request->validated(), [
            'author_id' => $request->user()->id,
            'published_at' => $request->validated('published_at') ?? now(),
        ]);

        $announcement = $this->announcementRepository->create($data);

        $this->notificationService->notifySchoolRoles(
            $announcement->school_id,
            ['admin', 'coach', 'parent', 'athlete', 'super_admin'],
            'announcement_published',
            'Novo aviso publicado',
            $announcement->title,
            'Announcements',
            ['announcement_id' => $announcement->id],
            ['pinned' => (bool) $announcement->pinned],
            $request->user()->id
        );

        return response()->json($announcement, 201);
    }

    public function update(UpdateAnnouncementRequest $request, Announcement $announcement): JsonResponse
    {
        $this->authorizeManagement($announcement);

        $updated = $this->announcementRepository->update($announcement->id, $request->validated());
        $this->notificationService->notifySchoolRoles(
            $updated->school_id,
            ['admin', 'coach', 'parent', 'athlete', 'super_admin'],
            'announcement_updated',
            'Aviso atualizado',
            $updated->title,
            'Announcements',
            ['announcement_id' => $updated->id],
            ['pinned' => (bool) $updated->pinned],
            request()->user()->id
        );

        return response()->json($updated);
    }

    public function togglePin(ToggleAnnouncementPinRequest $request, Announcement $announcement): JsonResponse
    {
        $this->authorizeManagement($announcement);

        $updated = $this->announcementRepository->update($announcement->id, [
            'pinned' => (bool) $request->validated('pinned'),
        ]);
        $this->notificationService->notifySchoolRoles(
            $updated->school_id,
            ['admin', 'coach', 'parent', 'athlete', 'super_admin'],
            'announcement_updated',
            $updated->pinned ? 'Aviso fixado' : 'Aviso desafixado',
            $updated->title,
            'Announcements',
            ['announcement_id' => $updated->id],
            ['pinned' => (bool) $updated->pinned],
            request()->user()->id
        );

        return response()->json($updated);
    }

    public function unpublish(Announcement $announcement): JsonResponse
    {
        $this->authorizeManagement($announcement);

        $updated = $this->announcementRepository->update($announcement->id, [
            'published_at' => null,
            'pinned' => false,
        ]);
        $this->notificationService->notifySchoolRoles(
            $updated->school_id,
            ['admin', 'coach', 'parent', 'athlete', 'super_admin'],
            'announcement_unpublished',
            'Aviso removido',
            $updated->title,
            'Announcements',
            ['announcement_id' => $updated->id],
            [],
            request()->user()->id
        );

        return response()->json($updated);
    }

    private function authorizeManagement(Announcement $announcement): void
    {
        $user = request()->user();
        if (! $user->hasRole(['coach', 'admin', 'super_admin']) || $user->school_id !== $announcement->school_id) {
            abort(403);
        }
    }
}
