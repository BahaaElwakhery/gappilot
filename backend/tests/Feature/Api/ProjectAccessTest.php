<?php

namespace Tests\Feature\Api;

use App\Models\OrganizationMembership;
use App\Models\User;
use App\Services\Organizations\CreateOrganization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectAccessTest extends TestCase
{
    use RefreshDatabase;

    private function organization(User $owner)
    {
        return app(CreateOrganization::class)->handle($owner, 'Example Organisation');
    }

    public function test_owner_can_create_project(): void
    {
        $owner = User::factory()->create();
        $organization = $this->organization($owner);

        $this->withSession(['gappilot_session_version' => 1])
            ->actingAs($owner)
            ->postJson('/api/v1/organizations/'.$organization->public_id.'/projects', [
                'name' => 'Example Website',
                'website_url' => 'https://example.com',
            ])
            ->assertCreated();

        $this->assertDatabaseHas('projects', [
            'organization_id' => $organization->id,
            'canonical_host' => 'example.com',
        ]);
    }

    public function test_member_cannot_create_project(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $organization = $this->organization($owner);

        $membership = new OrganizationMembership();
        $membership->organization()->associate($organization);
        $membership->user()->associate($member);
        $membership->role = 'member';
        $membership->save();

        $this->withSession(['gappilot_session_version' => 1])
            ->actingAs($member)
            ->postJson('/api/v1/organizations/'.$organization->public_id.'/projects', [
                'name' => 'Example Website',
                'website_url' => 'https://example.com',
            ])
            ->assertForbidden();
    }

    public function test_duplicate_hostname_is_rejected(): void
    {
        $owner = User::factory()->create();
        $organization = $this->organization($owner);

        $endpoint = '/api/v1/organizations/'.$organization->public_id.'/projects';

        $this->withSession(['gappilot_session_version' => 1])
            ->actingAs($owner)
            ->postJson($endpoint, [
                'name' => 'First',
                'website_url' => 'https://example.com',
            ])->assertCreated();

        $this->postJson($endpoint, [
            'name' => 'Second',
            'website_url' => 'https://example.com/another-page',
        ])->assertUnprocessable();
    }

    public function test_outsider_cannot_access_projects(): void
    {
        $owner = User::factory()->create();
        $outsider = User::factory()->create();
        $organization = $this->organization($owner);

        $this->withSession(['gappilot_session_version' => 1])
            ->actingAs($outsider)
            ->getJson('/api/v1/organizations/'.$organization->public_id.'/projects')
            ->assertNotFound();
    }

    public function test_rejects_localhost_private_ip_and_unsupported_schemes(): void
    {
        $owner = User::factory()->create();
        $organization = $this->organization($owner);
        $endpoint = '/api/v1/organizations/'.$organization->public_id.'/projects';

        foreach ([
            'http://localhost',
            'http://127.0.0.1',
            'http://192.168.1.1',
            'file:///etc/passwd',
            'ftp://example.com',
            'https://user:pass@example.com',
        ] as $url) {
            $this->withSession(['gappilot_session_version' => 1])
            ->actingAs($owner)
                ->postJson($endpoint, [
                    'name' => 'Invalid Website',
                    'website_url' => $url,
                ])
                ->assertUnprocessable();
        }

        $this->assertDatabaseCount('projects', 0);
    }
}
