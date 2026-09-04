<?php

namespace App\Modules\Goal\Repositories;

use App\Modules\Goal\Models\WalletTransaction;
use Illuminate\Database\Eloquent\Collection;

class WalletTransactionRepository
{
    public function __construct(
        private readonly WalletTransaction $model
    ) {}

    public function getByAthleteId(int $athleteId): Collection
    {
        return $this->model->newQuery()
            ->where('athlete_id', $athleteId)
            ->with(['goal', 'releasedBy'])
            ->latest()
            ->get();
    }

    /**
     * @param  array<int, int>  $athleteIds
     */
    public function getByAthleteIds(array $athleteIds, ?string $status = null): Collection
    {
        return $this->model->newQuery()
            ->whereIn('athlete_id', $athleteIds)
            ->when($status, fn ($query) => $query->where('status', $status))
            ->with(['goal', 'releasedBy'])
            ->latest()
            ->get();
    }
}
