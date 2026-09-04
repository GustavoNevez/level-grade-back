<?php

namespace App\Modules\Academic\Repositories;

use App\Modules\Academic\Models\ReportCard;
use Illuminate\Database\Eloquent\Collection;

class ReportCardRepository
{
    public function __construct(
        private readonly ReportCard $model
    ) {}

    public function getByAthleteId(int $athleteId): Collection
    {
        return $this->model->newQuery()
            ->where('athlete_id', $athleteId)
            ->orderByDesc('year')
            ->orderByDesc('period')
            ->get();
    }

    public function create(array $data): ReportCard
    {
        return $this->model->newQuery()->create($data);
    }

    public function update(int $id, array $data): ReportCard
    {
        $reportCard = $this->findOrFail($id);
        $reportCard->update($data);

        return $reportCard->fresh();
    }

    public function delete(int $id): void
    {
        $this->findOrFail($id)->delete();
    }

    public function find(int $id): ?ReportCard
    {
        return $this->model->newQuery()->find($id);
    }

    public function findOrFail(int $id): ReportCard
    {
        return $this->model->newQuery()->findOrFail($id);
    }

    public function getLatestByAthleteId(int $athleteId): ?ReportCard
    {
        return $this->model->newQuery()
            ->where('athlete_id', $athleteId)
            ->orderByDesc('year')
            ->orderByDesc('created_at')
            ->first();
    }
}
