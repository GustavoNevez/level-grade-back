<?php

namespace App\Modules\Goal\Services;

use App\Modules\Goal\Models\Goal;
use App\Modules\Goal\Models\WalletTransaction;
use App\Modules\Goal\Repositories\GoalRepository;
use App\Modules\Goal\Repositories\WalletTransactionRepository;

class GoalService
{
    public function __construct(
        private readonly GoalRepository $goalRepository,
        private readonly WalletTransactionRepository $walletTransactionRepository
    ) {}

    public function createGoal(array $data): Goal
    {
        return $this->goalRepository->create($data);
    }

    public function getActiveByAthleteId(int $athleteId)
    {
        return $this->goalRepository->getActiveByAthleteId($athleteId);
    }

    public function find(int $id): Goal
    {
        return $this->goalRepository->findOrFail($id);
    }

    public function releaseReward(int $goalId, int $releasedBy): Goal
    {
        $goal = $this->goalRepository->findOrFail($goalId);

        $this->goalRepository->update($goalId, ['status' => 'released']);

        WalletTransaction::create([
            'goal_id' => $goalId,
            'athlete_id' => $goal->athlete_id,
            'amount' => $goal->reward_value,
            'released_at' => now(),
            'released_by' => $releasedBy,
        ]);

        return $goal->fresh();
    }

    public function getWalletTransactionsByAthleteId(int $athleteId)
    {
        return $this->walletTransactionRepository->getByAthleteId($athleteId);
    }
}
