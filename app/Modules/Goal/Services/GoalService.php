<?php

namespace App\Modules\Goal\Services;

use App\Modules\Goal\Models\Goal;
use App\Modules\Goal\Models\WalletTransaction;
use App\Modules\Goal\Repositories\GoalRepository;
use App\Modules\Goal\Repositories\WalletTransactionRepository;
use App\Modules\Notification\Services\NotificationService;

class GoalService
{
    public function __construct(
        private readonly GoalRepository $goalRepository,
        private readonly WalletTransactionRepository $walletTransactionRepository,
        private readonly NotificationService $notificationService
    ) {}

    public function createGoal(array $data): Goal
    {
        return $this->goalRepository->create($data);
    }

    public function getActiveByAthleteId(int $athleteId)
    {
        return $this->goalRepository->getActiveByAthleteId($athleteId);
    }

    /**
     * @param  array<int, int>  $athleteIds
     */
    public function getGoalsByAthleteIds(array $athleteIds, ?string $status = null)
    {
        if (empty($athleteIds)) {
            return collect();
        }

        return $this->goalRepository->getByAthleteIds($athleteIds, $status);
    }

    public function find(int $id): Goal
    {
        return $this->goalRepository->findOrFail($id);
    }

    public function releaseReward(int $goalId, int $releasedBy): Goal
    {
        $goal = $this->goalRepository->findOrFail($goalId);

        $this->goalRepository->update($goalId, ['status' => 'released']);

        $pendingTransaction = WalletTransaction::query()
            ->where('goal_id', $goalId)
            ->where('athlete_id', $goal->athlete_id)
            ->where('status', 'pending')
            ->latest()
            ->first();

        if ($pendingTransaction) {
            $pendingTransaction->update([
                'status' => 'delivered',
                'released_at' => now(),
                'released_by' => $releasedBy,
            ]);
        } else {
            WalletTransaction::create([
                'goal_id' => $goalId,
                'athlete_id' => $goal->athlete_id,
                'amount' => $goal->reward_value,
                'status' => 'delivered',
                'released_at' => now(),
                'released_by' => $releasedBy,
            ]);
        }

        $goal->loadMissing('athlete.user', 'athlete.parents');
        $this->notificationService->notifyAthleteAndParents(
            $goal->athlete,
            'wallet_reward_delivered',
            'Recompensa liberada',
            'Recompensa da meta foi marcada como entregue.',
            'WalletTransactions',
            ['goal_id' => $goal->id, 'athlete_id' => $goal->athlete_id],
            ['status' => 'delivered']
        );

        return $goal->fresh();
    }

    public function getWalletTransactionsByAthleteId(int $athleteId)
    {
        return $this->walletTransactionRepository->getByAthleteId($athleteId);
    }

    /**
     * @param  array<int, int>  $athleteIds
     */
    public function getWalletTransactionsByAthleteIds(array $athleteIds, ?string $status = null)
    {
        if (empty($athleteIds)) {
            return collect();
        }

        return $this->walletTransactionRepository->getByAthleteIds($athleteIds, $status);
    }

    public function updateGoal(int $goalId, array $data): Goal
    {
        $this->goalRepository->update($goalId, $data);

        return $this->goalRepository->findOrFail($goalId);
    }

    public function deleteGoal(int $goalId): void
    {
        $this->goalRepository->delete($goalId);
    }
}
