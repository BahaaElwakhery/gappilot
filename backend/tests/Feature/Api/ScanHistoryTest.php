<?php

namespace Tests\Feature\Api;

use App\Models\Scan;
use App\Models\User;
use App\Services\Organizations\CreateOrganization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScanHistoryTest extends TestCase
{
    use RefreshDatabase;

    private function createScan(
        User $owner,
        string $organizationName,
        string $hostname
    ): array {
        $organization = app(CreateOrganization::class)
            ->handle($owner, $organizationName);

        $project = $organization->projects()->create([
            'name' => $organizationName.' Website',
            'website_url' => 'https://'.$hostname.'/',
            'canonical_host' => $hostname,
        ]);

        $scan = new Scan();
        $scan->requested_url = $project->website_url;
        $scan->organization()->associate($organization);
        $scan->project()->associate($project);
        $scan->requestedBy()->associate($owner);
        $scan->status = Scan::QUEUED;
        $scan->save();

        return [$organization, $project, $scan];
    }

    public function test_scan_history_is_scoped_to_organization(): void
    {
        $owner = User::factory()->create();

        [$first] = $this->createScan(
            $owner,
            'First Organisation',
            'first-example.com'
        );

        $this->createScan(
            $owner,
            'Second Organisation',
            'second-example.com'
        );

        $this->withSession(['gappilot_session_version' => 1])
            ->actingAs($owner)
            ->getJson('/api/v1/organizations/'.$first->public_id.'/scans')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath(
                'data.0.requested_url',
                'https://first-example.com/'
            );
    }

    public function test_outsider_cannot_read_scan_history(): void
    {
        $owner = User::factory()->create();
        $outsider = User::factory()->create();

        [$organization] = $this->createScan(
            $owner,
            'Private Organisation',
            'private-example.com'
        );

        $this->withSession(['gappilot_session_version' => 1])
            ->actingAs($outsider)
            ->getJson('/api/v1/organizations/'.$organization->public_id.'/scans')
            ->assertNotFound();
    }

    public function test_scan_history_is_paginated(): void
    {
        $owner = User::factory()->create();

        [$organization, $project] = $this->createScan(
            $owner,
            'Pagination Organisation',
            'pagination-example.com'
        );

        for ($i = 0; $i < 30; $i++) {
            $scan = new Scan();
            $scan->requested_url = $project->website_url;
            $scan->organization()->associate($organization);
            $scan->project()->associate($project);
            $scan->requestedBy()->associate($owner);
            $scan->status = Scan::QUEUED;
            $scan->save();
        }

        $url = '/api/v1/organizations/'.$organization->public_id.'/scans';

        $this->withSession(['gappilot_session_version' => 1])
            ->actingAs($owner)
            ->getJson($url)
            ->assertOk()
            ->assertJsonCount(25, 'data')
            ->assertJsonPath('meta.total', 31)
            ->assertJsonPath('meta.last_page', 2);

        $this->getJson($url.'?page=2')
            ->assertOk()
            ->assertJsonCount(6, 'data')
            ->assertJsonPath('meta.current_page', 2);
    }

    public function test_scan_summary_counts_all_pages(): void
    {
        $owner = User::factory()->create();

        [$organization, $project] = $this->createScan(
            $owner,
            'Summary Organisation',
            'summary-example.com'
        );

        for ($i = 0; $i < 30; $i++) {
            $scan = new Scan();
            $scan->requested_url = $project->website_url;
            $scan->organization()->associate($organization);
            $scan->project()->associate($project);
            $scan->requestedBy()->associate($owner);
            $scan->status = Scan::QUEUED;
            $scan->save();
        }

        $this->withSession(['gappilot_session_version' => 1])
            ->actingAs($owner)
            ->getJson(
                '/api/v1/organizations/'.$organization->public_id.'/scans'
            )
            ->assertOk()
            ->assertJsonCount(25, 'data')
            ->assertJsonPath('summary.total', 31)
            ->assertJsonPath('summary.queued', 31)
            ->assertJsonPath('summary.completed', 0);
    }

    public function test_anonymous_user_cannot_read_scan_history(): void
    {
        $this->getJson(
            '/api/v1/organizations/00000000-0000-4000-8000-000000000000/scans'
        )->assertUnauthorized();
    }
}
