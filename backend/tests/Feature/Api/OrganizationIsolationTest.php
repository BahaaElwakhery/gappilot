<?php

namespace Tests\Feature\Api;

use App\Models\Organization;
use App\Models\Project;
use App\Models\Scan;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganizationIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_scan_cannot_reference_another_organizations_project(): void
    {
        $owner = User::factory()->create();

        $first = Organization::forceCreate([
            'owner_id' => $owner->id,
            'name' => 'First Organisation',
            'slug' => 'first-organisation',
        ]);

        $second = Organization::forceCreate([
            'owner_id' => $owner->id,
            'name' => 'Second Organisation',
            'slug' => 'second-organisation',
        ]);

        $project = $first->projects()->create([
            'name' => 'First Website',
            'website_url' => 'https://example.com',
            'canonical_host' => 'example.com',
        ]);

        try {
            Scan::query()->forceCreate([
            'organization_id' => $second->id,
            'project_id' => $project->id,
            'requested_by' => $owner->id,
            'requested_url' => 'https://example.com',
            ]);
        } catch (QueryException $exception) {
            $this->assertSame(
                '23000',
                (string) $exception->getCode()
            );

            $this->assertContains(
                (int) ($exception->errorInfo[1] ?? 0),
                [0, 19, 1452],
                'Unexpected database foreign-key error code.'
            );

            $this->assertDatabaseMissing('scans', [
                'organization_id' => $second->id,
                'project_id' => $project->id,
            ]);

            return;
        }

        $this->fail(
            'Cross-organisation scan reference was accepted.'
        );
    }

    public function test_scan_can_reference_a_project_in_its_own_organization(): void
    {
        $owner = User::factory()->create();

        $organization = Organization::forceCreate([
            'owner_id' => $owner->id,
            'name' => 'Example Organisation',
            'slug' => 'example-organisation',
        ]);

        $project = $organization->projects()->create([
            'name' => 'Example Website',
            'website_url' => 'https://example.com',
            'canonical_host' => 'example.com',
        ]);

        $scan = Scan::query()->forceCreate([
            'organization_id' => $organization->id,
            'project_id' => $project->id,
            'requested_by' => $owner->id,
            'requested_url' => 'https://example.com',
        ]);

        $this->assertDatabaseHas('scans', [
            'id' => $scan->id,
            'organization_id' => $organization->id,
            'project_id' => $project->id,
            'status' => 'queued',
        ]);
    }
}
