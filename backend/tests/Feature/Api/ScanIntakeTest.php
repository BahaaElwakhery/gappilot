<?php

namespace Tests\Feature\Api;

use App\Models\OrganizationMembership;
use App\Models\User;
use App\Services\Organizations\CreateOrganization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ScanIntakeTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_can_request_scan_without_outbound_http(): void
    {
        Http::preventStrayRequests();

        $owner = User::factory()->create();
        $member = User::factory()->create();

        $organization = app(CreateOrganization::class)
            ->handle($owner, 'Example Organisation');

        $membership = new OrganizationMembership();
        $membership->organization()->associate($organization);
        $membership->user()->associate($member);
        $membership->role = 'member';
        $membership->save();

        $project = $organization->projects()->create([
            'name' => 'Example',
            'website_url' => 'https://example.com/',
            'canonical_host' => 'example.com',
        ]);

        $endpoint = '/api/v1/organizations/'.$organization->public_id
            .'/projects/'.$project->public_id.'/scans';

        $this->withSession(['gappilot_session_version' => 1])
            ->actingAs($member)
            ->postJson($endpoint)
            ->assertCreated()
            ->assertJsonPath('data.status', 'queued');

        Http::assertNothingSent();

        $this->assertDatabaseHas('scans', [
            'organization_id' => $organization->id,
            'project_id' => $project->id,
            'requested_by' => $member->id,
            'status' => 'queued',
        ]);
    }

    public function test_scan_cannot_target_another_hostname(): void
    {
        $owner = User::factory()->create();

        $organization = app(CreateOrganization::class)
            ->handle($owner, 'Example Organisation');

        $project = $organization->projects()->create([
            'name' => 'Example',
            'website_url' => 'https://example.com/',
            'canonical_host' => 'example.com',
        ]);

        $endpoint = '/api/v1/organizations/'.$organization->public_id
            .'/projects/'.$project->public_id.'/scans';

        $this->withSession(['gappilot_session_version' => 1])
            ->actingAs($owner)
            ->postJson($endpoint, [
                'requested_url' => 'https://another-example.com',
            ])
            ->assertUnprocessable();

        $this->assertDatabaseCount('scans', 0);
    }
}
