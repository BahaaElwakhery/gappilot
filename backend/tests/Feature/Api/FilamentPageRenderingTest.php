<?php

namespace Tests\Feature\Api;

use App\Models\PlatformAdministrator;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FilamentPageRenderingTest extends TestCase
{
    use RefreshDatabase;

    private function administrator(): User
    {
        $user = User::factory()->create();

        PlatformAdministrator::query()->create([
            'user_id' => $user->id,
        ]);

        return $user;
    }

    public function test_dashboard_renders_for_platform_admin(): void
    {
        $this->actingAs($this->administrator())
            ->get('/admin/platform-dashboard')
            ->assertOk();
    }

    public function test_users_page_renders_for_platform_admin(): void
    {
        $this->actingAs($this->administrator())
            ->get('/admin/platform-users')
            ->assertOk();
    }

    public function test_organizations_page_renders_for_platform_admin(): void
    {
        $this->actingAs($this->administrator())
            ->get('/admin/platform-organizations')
            ->assertOk();
    }

    public function test_audit_page_renders_for_platform_admin(): void
    {
        $this->actingAs($this->administrator())
            ->get('/admin/platform-audit-logs')
            ->assertOk();
    }

    public function test_email_settings_page_renders_for_platform_admin(): void
    {
        $this->actingAs($this->administrator())
            ->get('/admin/email-settings')
            ->assertOk();
    }

    public function test_customer_cannot_render_email_settings(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/admin/email-settings')
            ->assertForbidden();
    }

    public function test_customer_cannot_render_audit_page(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/admin/platform-audit-logs')
            ->assertForbidden();
    }
}
