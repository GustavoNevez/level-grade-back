<?php

namespace App\Modules\School\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Modules\School\Http\Requests\CreateSchoolRequest;
use App\Modules\School\Http\Requests\UpdateSchoolRequest;
use App\Modules\School\Models\School;
use App\Modules\School\Repositories\SchoolRepository;
use App\Modules\School\Services\SchoolService;
use Illuminate\Http\JsonResponse;

class SchoolController extends Controller
{
    public function __construct(
        private readonly SchoolService $schoolService,
        private readonly SchoolRepository $schoolRepository
    ) {}

    public function index(): JsonResponse
    {
        $this->authorize('viewAny', School::class);

        $schools = $this->schoolRepository->all();

        return response()->json($schools);
    }

    public function store(CreateSchoolRequest $request): JsonResponse
    {
        $this->authorize('create', School::class);

        $school = $this->schoolService->createSchool($request->validated());

        return response()->json($school, 201);
    }

    public function show(School $school): JsonResponse
    {
        $this->authorize('view', $school);

        return response()->json($school);
    }

    public function update(UpdateSchoolRequest $request, School $school): JsonResponse
    {
        $this->authorize('update', $school);

        $school = $this->schoolService->updateSchool($school->id, $request->validated());

        return response()->json($school);
    }

    public function destroy(School $school): JsonResponse
    {
        $this->authorize('delete', $school);

        $this->schoolService->deleteSchool($school->id);

        return response()->json(null, 204);
    }
}
