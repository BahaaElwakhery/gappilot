<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreOrganizationRequest;
use App\Models\Organization;
use App\Services\Organizations\CreateOrganization;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class OrganizationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $organizations = Organization::query()
            ->whereHas('memberships', function ($query) use ($request) {
                $query->where('user_id', $request->user()->id);
            })
            ->orderBy('name')
            ->get(['id', 'public_id', 'name', 'slug', 'owner_id']);

        return response()->json([
            'data' => $organizations->map(fn ($organization) => [
                'id' => $organization->public_id,
                'name' => $organization->name,
                'slug' => $organization->slug,
                'is_owner' => $organization->owner_id === $request->user()->id,
            ]),
        ]);
    }

    public function store(
        StoreOrganizationRequest $request,
        CreateOrganization $organizations
    ): JsonResponse {
        $organization = $organizations->handle(
            $request->user(),
            $request->validated('name')
        );

        return response()->json([
            'data' => [
                'id' => $organization->public_id,
                'name' => $organization->name,
                'slug' => $organization->slug,
            ],
        ], 201);
    }

    public function show(
        Request $request,
        string $organization
    ): JsonResponse {
        $model = Organization::query()
            ->where('public_id', $organization)
            ->whereHas('memberships', fn ($query) =>
                $query->where('user_id', $request->user()->id)
            )
            ->firstOrFail();

        Gate::authorize('view', $model);

        return response()->json([
            'data' => [
                'id' => $model->public_id,
                'name' => $model->name,
                'slug' => $model->slug,
                'is_owner' => $model->owner_id === $request->user()->id,
            ],
        ]);
    }
}
