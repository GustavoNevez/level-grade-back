<?php

namespace App\Modules\Auth\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ParentInvitationHistory;
use App\Models\User;
use App\Modules\Athlete\Models\Athlete;
use App\Modules\Auth\Services\GoogleTokenVerifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(
        private readonly GoogleTokenVerifier $googleTokenVerifier
    ) {}

    private const CANONICAL_ROLES = [
        'super_admin',
        'admin',
        'coach',
        'parent',
        'athlete',
    ];

    /**
     * Handle a login request to the application.
     */
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($request->only('email', 'password'))) {
            return response()->json([
                'message' => __('auth.failed'),
                'code' => 'AUTH_INVALID_CREDENTIALS',
            ], 401);
        }

        /** @var User $user */
        $user = Auth::user();

        if (! $user->active) {
            Auth::logout();

            return response()->json([
                'message' => 'Your account is inactive.',
                'code' => 'AUTH_USER_INACTIVE',
            ], 423);
        }

        return $this->respondWithToken($user);
    }

    /**
     * Get the authenticated user.
     */
    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json([
            'user' => $this->serializeUser($user),
        ]);
    }

    /**
     * Revoke the current access token (logout).
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out successfully']);
    }

    /**
     * Rotate current access token and issue a new one.
     */
    public function refresh(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->active) {
            $request->user()->currentAccessToken()?->delete();

            return response()->json([
                'message' => 'Your account is inactive.',
                'code' => 'AUTH_USER_INACTIVE',
            ], 423);
        }

        $request->user()->currentAccessToken()?->delete();

        return $this->respondWithToken($user);
    }

    /**
     * Register a new user (athlete by default).
     */
    public function register(Request $request): JsonResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        $user->assignRole('athlete');

        return $this->respondWithToken($user, 201);
    }

    /**
     * Send password reset link.
     */
    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        $status = Password::sendResetLink($request->only('email'));

        if ($status !== Password::RESET_LINK_SENT) {
            return response()->json(['message' => __('passwords.user')], 422);
        }

        return response()->json(['message' => 'Password reset link sent']);
    }

    /**
     * Parent accepts invite with 6-digit token.
     */
    public function acceptInvite(Request $request): JsonResponse
    {
        $request->validate([
            'token' => ['required', 'string', 'size:6'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $athlete = Athlete::where('invite_token', $request->token)->first();

        if (! $athlete) {
            return response()->json(['message' => 'Invalid or expired invite token'], 422);
        }

        $existingParent = User::where('email', $request->email)->first();

        if ($existingParent) {
            if (! Hash::check($request->password, $existingParent->password)) {
                throw ValidationException::withMessages([
                    'email' => ['Invalid credentials for existing parent account.'],
                ]);
            }

            if (! $existingParent->hasRole('parent')) {
                throw ValidationException::withMessages([
                    'email' => ['Only parent accounts can accept athlete invites.'],
                ]);
            }

            DB::transaction(function () use ($athlete, $existingParent): void {
                $athlete->parents()->syncWithoutDetaching([$existingParent->id]);
                $athlete->update(['invite_token' => null]);
                $this->recordParentInvitationEvent($existingParent, $athlete, 'accepted', 'parent_invite_accept_existing');
            });

            return $this->respondWithToken($existingParent);
        }

        Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ])->validate();

        $user = DB::transaction(function () use ($request, $athlete) {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'school_id' => $athlete->user?->school_id,
                'role' => 'parent',
                'active' => true,
            ]);

            $user->assignRole('parent');

            $athlete->parents()->syncWithoutDetaching([$user->id]);
            $athlete->update(['invite_token' => null]);
            $this->recordParentInvitationEvent($user, $athlete, 'accepted', 'parent_invite_accept_new');

            return $user;
        });

        return $this->respondWithToken($user, 201);
    }

    public function acceptUserInvite(Request $request): JsonResponse
    {
        $request->validate([
            'token' => ['required', 'string', 'min:16', 'max:64'],
            'name' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $inviteToken = Str::upper(trim($request->string('token')->toString()));

        /** @var User|null $user */
        $user = User::query()
            ->where('invite_token', $inviteToken)
            ->first();

        if (! $user || ! $user->invite_expires_at || $user->invite_expires_at->isPast()) {
            return response()->json(['message' => 'Invalid or expired user invite token'], 422);
        }

        if ($user->active) {
            return response()->json(['message' => 'This invite has already been accepted'], 422);
        }

        $user->forceFill([
            'name' => $request->string('name')->trim()->toString(),
            'password' => Hash::make($request->string('password')->toString()),
            'active' => true,
            'invite_token' => null,
            'invite_expires_at' => null,
        ])->save();

        if (! $user->hasRole($user->role)) {
            $user->syncRoles([$user->role]);
        }

        return $this->respondWithToken($user->refresh());
    }

    public function googleLogin(Request $request): JsonResponse
    {
        $data = $request->validate([
            'id_token' => ['required', 'string'],
        ]);

        $googleUser = $this->googleTokenVerifier->verifyIdToken($data['id_token']);

        /** @var User|null $user */
        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$googleUser['email']])
            ->first();

        if (! $user) {
            return response()->json([
                'message' => 'No active Level Grade account is linked to this Google e-mail.',
                'code' => 'AUTH_GOOGLE_USER_NOT_FOUND',
            ], 404);
        }

        if (! $user->active) {
            return response()->json([
                'message' => 'Your account is inactive.',
                'code' => 'AUTH_USER_INACTIVE',
            ], 423);
        }

        if (blank($user->name) && filled($googleUser['name'] ?? null)) {
            $user->forceFill(['name' => $googleUser['name']])->save();
        }

        return $this->respondWithToken($user->fresh());
    }

    private function respondWithToken(User $user, int $status = 200): JsonResponse
    {
        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => $this->serializeUser($user),
        ], $status);
    }

    private function serializeUser(User $user): array
    {
        $user->loadMissing('roles.permissions');

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $this->resolveCanonicalRole($user),
            'school_id' => $user->school_id,
            'active' => $user->active,
            'permissions' => $user->getAllPermissions()->pluck('name')->values()->all(),
        ];
    }

    private function resolveCanonicalRole(User $user): ?string
    {
        $spatieRoles = $user->getRoleNames();

        foreach (self::CANONICAL_ROLES as $canonicalRole) {
            if ($spatieRoles->contains($canonicalRole)) {
                return $canonicalRole;
            }
        }

        if (is_string($user->role) && in_array($user->role, self::CANONICAL_ROLES, true)) {
            return $user->role;
        }

        return $spatieRoles->first() ?? $user->role;
    }

    private function recordParentInvitationEvent(User $parent, Athlete $athlete, string $status, string $source): void
    {
        ParentInvitationHistory::create([
            'parent_id' => $parent->id,
            'athlete_id' => $athlete->id,
            'status' => $status,
            'source' => $source,
            'occurred_at' => now(),
            'metadata' => [
                'parent_email' => $parent->email,
            ],
        ]);
    }
}
