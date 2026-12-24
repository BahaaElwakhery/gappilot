<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreProjectRequest;
use App\Models\Organization;
use App\Models\Project;
use App\Services\Projects\WebsiteUrlValidator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ProjectController extends Controller
{
    private function organization(Request $request, string $id): Organization
    {
        return Organization::query()
            ->where('public_id', $id)
            ->whereHas('memberships', fn ($query) =>
                $query->where('user_id', $request->user()->id)
            )
            ->firstOrFail();
    }

    public function index(Request $request, string $organization): JsonResponse
    {
        $model = $this->organization($request, $organization);

        return response()->json([
            'data' => $model->projects()
                ->orderByDesc('created_at')
                ->get()
                ->map(fn ($project) => [
                    'id' => $project->public_id,
                    'name' => $project->name,
                    'website_url' => $project->website_url,
                ]),
        ]);
    }

    public function store(
        StoreProjectRequest $request,
        string $organization,
        WebsiteUrlValidator $validator
    ): JsonResponse {
        $model = $this->organization($request, $organization);

        Gate::authorize('create', [Project::class, $model]);

        $data = $request->validated();
        $url = $validator->validate($data['website_url']);

        if ($model->projects()
            ->where('canonical_host', $url['host'])
            ->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'website_url' => ['This website already exists in the organisation.'],
            ]);
        }

        $project = new Project();
        $project->name = $data['name'];
        $project->website_url = $url['url'];
        $project->canonical_host = $url['host'];
        $project->organization()->associate($model);
        $project->save();

        return response()->json([
            'data' => [
                'id' => $project->public_id,
                'name' => $project->name,
                'website_url' => $project->website_url,
            ],
        ], 201);
    }

    public function show(
        Request $request,
        string $organization,
        string $project
    ): JsonResponse {
        $model = $this->organization($request, $organization);

        $item = $model->projects()
            ->where('public_id', $project)
            ->firstOrFail();

        Gate::authorize('view', $item);

        return response()->json([
            'data' => [
                'id' => $item->public_id,
                'name' => $item->name,
                'website_url' => $item->website_url,
            ],
        ]);
    }
}
