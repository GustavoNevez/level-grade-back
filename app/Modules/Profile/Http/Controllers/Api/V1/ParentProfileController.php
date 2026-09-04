<?php

namespace App\Modules\Profile\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class ParentProfileController extends Controller
{
    public function children(): JsonResponse
    {
        $user = request()->user();
        if (! $user->hasRole('parent')) {
            abort(403);
        }

        $children = $user->children()
            ->with('user')
            ->get()
            ->map(fn ($athlete) => [
                'id' => $athlete->id,
                'name' => $athlete->user?->name,
                'email' => $athlete->user?->email,
                'xp_total' => $athlete->xp_total,
                'level' => $athlete->level,
            ])
            ->sortBy(fn (array $athlete) => mb_strtolower((string) ($athlete['name'] ?? '')))
            ->values();

        return response()->json($children);
    }
}
