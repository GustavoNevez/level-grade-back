<?php

namespace App\Modules\School\Services;

use App\Modules\School\Models\School;
use App\Modules\School\Repositories\SchoolRepository;

class SchoolService
{
    public function __construct(
        private readonly SchoolRepository $schoolRepository
    ) {}

    public function createSchool(array $data): School
    {
        return $this->schoolRepository->create($data);
    }

    public function updateSchool(int $id, array $data): School
    {
        $this->schoolRepository->update($id, $data);

        return $this->schoolRepository->findOrFail($id);
    }

    public function deleteSchool(int $id): bool
    {
        return $this->schoolRepository->delete($id);
    }
}
