<?php

namespace App\Modules\Admin\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ParentInvitationHistory;
use App\Models\User;
use App\Modules\Admin\Http\Requests\ListAdminUsersRequest;
use App\Modules\Admin\Http\Requests\SendAdminInviteRequest;
use App\Modules\Admin\Http\Requests\UpdateAdminUserRequest;
use App\Modules\Athlete\Models\Athlete;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class AdminUserController extends Controller
{
    private const MANAGED_ROLES = [
        'admin',
        'coach',
        'parent',
        'athlete',
    ];

    public function index(ListAdminUsersRequest $request): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $schoolId = $this->resolveSchoolScope($actor, $request->integer('school_id') ?: null, false);

        $query = User::query()
            ->with('roles')
            ->orderBy('name');

        if ($schoolId !== null) {
            $query->where('school_id', $schoolId);
        }

        $role = $request->validated('role');
        if (is_string($role) && $role !== '') {
            $query->where(function ($builder) use ($role): void {
                $builder->where('role', $role)
                    ->orWhereHas('roles', fn ($roles) => $roles->where('name', $role));
            });
        }

        $search = trim((string) $request->validated('q', ''));
        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%');
            });
        }

        if ($request->has('active')) {
            $query->where('active', $request->boolean('active'));
        }

        if ($role === 'parent') {
            $query->with([
                'children.user',
                'parentInvitationHistory' => fn ($history) => $history
                    ->with('athlete.user')
                    ->orderByDesc('occurred_at'),
            ]);
        }

        $perPage = min(max((int) $request->input('per_page', 50), 1), 100);
        $users = $query->limit($perPage)->get();

        return response()->json(
            $users
                ->map(fn (User $user): array => $this->serializeUser($user))
                ->values()
                ->all()
        );
    }

    public function update(UpdateAdminUserRequest $request, User $user): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->ensureManageable($actor, $user);

        $active = $request->boolean('active');

        if ($actor->id === $user->id && ! $active) {
            throw ValidationException::withMessages([
                'active' => ['You cannot deactivate your own account.'],
            ]);
        }

        if ($active && $this->hasPendingInvite($user)) {
            throw ValidationException::withMessages([
                'active' => ['Pending invites must be accepted through the invite flow.'],
            ]);
        }

        $user->forceFill([
            'active' => $active,
        ])->save();

        if ($this->resolveCanonicalRole($user) === 'parent' && $user->children()->exists()) {
            $status = $active ? 'accepted' : 'revoked';
            $source = $active ? 'admin_parent_access_reactivated' : 'admin_parent_access_revoked';

            foreach ($user->children()->pluck('athletes.id') as $athleteId) {
                ParentInvitationHistory::create([
                    'parent_id' => $user->id,
                    'athlete_id' => (int) $athleteId,
                    'actor_id' => $actor->id,
                    'status' => $status,
                    'source' => $source,
                    'occurred_at' => now(),
                    'metadata' => [
                        'account_active' => $active,
                    ],
                ]);
            }
        }

        if (! $active) {
            $user->tokens()->delete();
        }

        return response()->json($this->serializeUser($user->refresh()));
    }

    public function invite(SendAdminInviteRequest $request): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $schoolId = $this->resolveSchoolScope($actor, $request->integer('school_id') ?: null, true);
        $role = $request->string('role')->toString();
        $email = Str::lower($request->string('email')->trim()->toString());

        if (! in_array($role, ['admin', 'coach'], true)) {
            throw ValidationException::withMessages([
                'role' => ['This invite flow currently supports only admin and coach roles.'],
            ]);
        }

        /** @var User|null $user */
        $user = User::query()->where('email', $email)->first();

        if ($user && $user->active) {
            $this->ensureManageable($actor, $user);

            if ($user->school_id !== $schoolId || $this->resolveCanonicalRole($user) !== $role) {
                throw ValidationException::withMessages([
                    'email' => ['An active account with this email already exists with a different scope or role.'],
                ]);
            }

            return response()->json([
                'message' => 'User already active for this school.',
                'data' => [
                    'user' => $this->serializeUser($user),
                ],
            ]);
        }

        if ($user && $user->school_id && $user->school_id !== $schoolId) {
            throw ValidationException::withMessages([
                'email' => ['This email is already linked to a different school.'],
            ]);
        }

        $inviteToken = Str::upper(Str::random(32));
        $inviteExpiresAt = now()->addDays(7);
        $isNewUser = ! $user;

        $user ??= new User;
        $user->forceFill([
            'name' => $user->name ?: Str::title(Str::before($email, '@')),
            'email' => $email,
            'password' => $user->password ?: Hash::make(Str::random(40)),
            'school_id' => $schoolId,
            'role' => $role,
            'active' => false,
            'invite_token' => $inviteToken,
            'invite_expires_at' => $inviteExpiresAt,
        ])->save();

        $user->syncRoles([
            Role::findByName($role, 'web'),
        ]);
        $user->tokens()->delete();

        return response()->json([
            'message' => 'Invite created successfully.',
            'data' => [
                'user' => $this->serializeUser($user->refresh()),
                'invite_token' => $inviteToken,
                'invite_expires_at' => $inviteExpiresAt->toISOString(),
                'accept_endpoint' => '/api/v1/auth/accept-user-invite',
            ],
        ], $isNewUser ? 201 : 200);
    }

    private function resolveSchoolScope(User $actor, ?int $requestedSchoolId, bool $required): ?int
    {
        if (! $actor->hasRole(['admin', 'super_admin'])) {
            abort(403);
        }

        if ($actor->hasRole('super_admin')) {
            if ($required && ! $requestedSchoolId) {
                throw ValidationException::withMessages([
                    'school_id' => ['school_id is required for super admin operations.'],
                ]);
            }

            return $requestedSchoolId;
        }

        if (! $actor->school_id) {
            throw ValidationException::withMessages([
                'school_id' => ['Authenticated admin must be associated with a school.'],
            ]);
        }

        return $actor->school_id;
    }

    private function ensureManageable(User $actor, User $target): void
    {
        if (! $actor->hasRole(['admin', 'super_admin'])) {
            abort(403);
        }

        if ($actor->hasRole('super_admin')) {
            return;
        }

        if ($target->school_id !== $actor->school_id || $this->resolveCanonicalRole($target) === 'super_admin') {
            abort(403);
        }
    }

    private function serializeUser(User $user): array
    {
        $status = $user->active ? 'active' : ($this->hasPendingInvite($user) ? 'invited' : 'inactive');

        if ($this->resolveCanonicalRole($user) === 'parent') {
            return $this->serializeParent($user, $status);
        }

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $this->resolveCanonicalRole($user),
            'school_id' => $user->school_id,
            'active' => $user->active,
            'status' => $status,
            'invite_expires_at' => $user->invite_expires_at?->toISOString(),
        ];
    }

    private function serializeParent(User $user, string $status): array
    {
        $user->loadMissing([
            'children.user',
            'parentInvitationHistory' => fn ($history) => $history
                ->with('athlete.user')
                ->orderByDesc('occurred_at'),
        ]);

        $history = $this->normalizedParentHistory($user);
        /** @var Collection<int, Collection<int, ParentInvitationHistory|object>> $historyByAthlete */
        $historyByAthlete = $history
            ->filter(fn ($item) => filled($item->athlete_id ?? null))
            ->groupBy(fn ($item) => (int) $item->athlete_id);

        $children = $user->children
            ->map(function (Athlete $athlete) use ($historyByAthlete, $user): array {
                $athleteHistory = $historyByAthlete->get($athlete->id, collect());
                $latestEvent = $athleteHistory->first();
                $acceptedEvent = $athleteHistory->firstWhere('status', 'accepted');
                $linkStatus = $this->resolveParentLinkStatus($user, $latestEvent);

                return [
                    'id' => $athlete->id,
                    'name' => $athlete->user?->name,
                    'email' => $athlete->user?->email,
                    'link_status' => $linkStatus,
                    'linked_at' => $athlete->pivot?->created_at?->toISOString(),
                    'accepted_at' => ($acceptedEvent?->occurred_at ?? $athlete->pivot?->created_at)?->toISOString(),
                ];
            })
            ->values();

        $acceptedAt = $children
            ->pluck('accepted_at')
            ->filter()
            ->sort()
            ->first();

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $this->resolveCanonicalRole($user),
            'school_id' => $user->school_id,
            'active' => $user->active,
            'status' => $status,
            'invite_expires_at' => $user->invite_expires_at?->toISOString(),
            'registered_at' => $user->created_at?->toISOString(),
            'accepted_at' => $acceptedAt,
            'link_status' => $this->resolveOverallParentLinkStatus($user, $children, $history),
            'children' => $children->all(),
            'invite_history' => $history
                ->take(10)
                ->map(function ($item): array {
                    return [
                        'status' => $item->status,
                        'source' => $item->source,
                        'occurred_at' => $item->occurred_at?->toISOString(),
                        'athlete_id' => $item->athlete_id,
                        'athlete_name' => $item->athlete?->user?->name,
                        'athlete_email' => $item->athlete?->user?->email,
                    ];
                })
                ->values()
                ->all(),
        ];
    }

    private function normalizedParentHistory(User $user): Collection
    {
        $history = $user->parentInvitationHistory instanceof Collection
            ? $user->parentInvitationHistory
            : collect();

        if ($history->isNotEmpty()) {
            return $history->sortByDesc(fn ($item) => $item->occurred_at ?? $item->created_at)->values();
        }

        $fallbackStatus = $user->active ? 'accepted' : 'inactive';
        $fallbackSource = $user->active ? 'legacy_parent_link' : 'legacy_parent_inactive';

        if ($user->children->isNotEmpty()) {
            return $user->children
                ->map(function (Athlete $athlete) use ($fallbackStatus, $fallbackSource) {
                    return (object) [
                        'status' => $fallbackStatus,
                        'source' => $fallbackSource,
                        'occurred_at' => $athlete->pivot?->created_at,
                        'athlete_id' => $athlete->id,
                        'athlete' => $athlete,
                    ];
                })
                ->sortByDesc('occurred_at')
                ->values();
        }

        if ($this->hasPendingInvite($user)) {
            return collect([
                (object) [
                    'status' => 'pending',
                    'source' => 'admin_user_invite',
                    'occurred_at' => $user->created_at,
                    'athlete_id' => null,
                    'athlete' => null,
                ],
            ]);
        }

        return collect();
    }

    private function resolveParentLinkStatus(User $user, mixed $latestEvent): string
    {
        $eventStatus = is_object($latestEvent) ? ($latestEvent->status ?? null) : null;

        if (in_array($eventStatus, ['pending', 'accepted', 'revoked', 'inactive'], true)) {
            return $eventStatus;
        }

        return $user->active ? 'accepted' : 'inactive';
    }

    private function resolveOverallParentLinkStatus(User $user, Collection $children, Collection $history): string
    {
        if ($children->isEmpty() && $this->hasPendingInvite($user)) {
            return 'pending';
        }

        $statuses = $children->pluck('link_status')->filter()->values();

        if ($statuses->contains('accepted')) {
            return 'accepted';
        }

        if ($statuses->contains('revoked')) {
            return 'revoked';
        }

        if ($statuses->contains('inactive')) {
            return 'inactive';
        }

        $latestHistoryStatus = $history->first()->status ?? null;
        if (in_array($latestHistoryStatus, ['pending', 'accepted', 'revoked', 'inactive'], true)) {
            return $latestHistoryStatus;
        }

        return $user->active ? 'accepted' : 'inactive';
    }

    private function hasPendingInvite(User $user): bool
    {
        return ! $user->active
            && filled($user->invite_token)
            && $user->invite_expires_at?->isFuture();
    }

    private function resolveCanonicalRole(User $user): string
    {
        foreach (self::MANAGED_ROLES as $canonicalRole) {
            if ($user->hasRole($canonicalRole)) {
                return $canonicalRole;
            }
        }

        return is_string($user->role) && $user->role !== ''
            ? $user->role
            : 'unknown';
    }
}
