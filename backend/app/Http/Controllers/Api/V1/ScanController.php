<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreScanRequest;
use App\Models\Organization;
use App\Models\Scan;
use App\Services\Projects\WebsiteUrlValidator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ScanController extends Controller
{
    private function project(Request $request, string $organization, string $project)
    {
        $model = Organization::query()
            ->where('public_id', $organization)
            ->whereHas('memberships', fn ($query) =>
                $query->where('user_id', $request->user()->id)
            )
            ->firstOrFail();

        return $model->projects()
            ->where('public_id', $project)
            ->firstOrFail();
    }

    public function index(
        Request $request,
        string $organization,
        string $project
    ): JsonResponse {
        $item = $this->project($request, $organization, $project);

        return response()->json([
            'data' => $item->scans()
                ->orderByDesc('created_at')
                ->get()
                ->map(fn ($scan) => [
                    'id' => $scan->public_id,
                    'status' => $scan->status,
                    'requested_url' => $scan->requested_url,
                ]),
        ]);
    }

    public function store(
        StoreScanRequest $request,
        string $organization,
        string $project,
        WebsiteUrlValidator $validator
    ): JsonResponse {
        $item = $this->project($request, $organization, $project);

        Gate::authorize('create', [Scan::class, $item]);

        $url = $validator->validate(
            $request->validated('requested_url') ?? $item->website_url
        );

        if ($url['host'] !== $item->canonical_host) {
            return response()->json([
                'message' => 'Scan URL must belong to the project website.',
            ], 422);
        }

        $scan = new Scan();
        $scan->requested_url = $url['url'];
        $scan->organization()->associate($item->organization);
        $scan->project()->associate($item);
        $scan->requestedBy()->associate($request->user());
        $scan->status = Scan::QUEUED;
        $scan->save();

        return response()->json([
            'data' => [
                'id' => $scan->public_id,
                'status' => $scan->status,
            ],
        ], 201);
    }
}
