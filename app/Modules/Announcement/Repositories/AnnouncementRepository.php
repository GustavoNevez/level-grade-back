<?php

namespace App\Modules\Announcement\Repositories;

use App\Modules\Announcement\Models\Announcement;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class AnnouncementRepository
{
    public function __construct(
        private readonly Announcement $model
    ) {}

    public function getBySchoolId(int $schoolId, int $perPage = 15): LengthAwarePaginator
    {
        return $this->model->newQuery()
            ->where('school_id', $schoolId)
            ->with('author')
            ->orderByDesc('pinned')
            ->orderByDesc('published_at')
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    public function create(array $data): Announcement
    {
        return $this->model->newQuery()->create($data);
    }

    public function update(int $id, array $data): Announcement
    {
        $announcement = $this->model->newQuery()->findOrFail($id);
        $announcement->update($data);

        return $announcement->fresh();
    }
}
