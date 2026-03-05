<?php

namespace App\Modules\Announcement\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Modules\Announcement\Http\Requests\CreateAnnouncementRequest;
use App\Modules\Announcement\Repositories\AnnouncementRepository;
use Illuminate\Http\JsonResponse;

class AnnouncementController extends Controller
{
    public function __construct(
        private readonly AnnouncementRepository $announcementRepository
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
        ]);

        $announcement = $this->announcementRepository->create($data);

        return response()->json($announcement, 201);
    }
}
