<?php

namespace App\Modules\School\Repositories;

use App\Modules\School\Models\School;
use Illuminate\Database\Eloquent\Collection;

class SchoolRepository
{
    public function __construct(
        private readonly School $model
    ) {}

    public function all(): Collection
    {
        return $this->model->newQuery()->get();
    }

    public function find(int $id): ?School
    {
        return $this->model->newQuery()->find($id);
    }

    public function findOrFail(int $id): School
    {
        return $this->model->newQuery()->findOrFail($id);
    }

    public function create(array $data): School
    {
        return $this->model->newQuery()->create($data);
    }

    public function update(int $id, array $data): bool
    {
        $school = $this->findOrFail($id);

        return $school->update($data);
    }

    public function delete(int $id): bool
    {
        $school = $this->findOrFail($id);

        return $school->delete();
    }
}
