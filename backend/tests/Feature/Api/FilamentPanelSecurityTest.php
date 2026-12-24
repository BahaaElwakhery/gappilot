<?php

namespace Tests\Feature\Api;

use App\Models\PlatformAdministrator;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FilamentPanelSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_login_route_is_registered(): void
    {
        $this->assertTrue(
            \Illuminate\Support\Facades\Route::has(
                'filament.admin.auth.login'
            )
        );
    }

    public function test_anonymous_user_is_redirected_to_admin_login(): void
    {
        $this->get('/admin/platform-users')
            ->assertRedirect('/admin/login');
    }

    public function test_ordinary_user_cannot_access_admin_panel(): void
    {
        $user = User::factory()->create();

        $this->assertFalse(
            $user->canAccessPanel(
                Filament::getPanel('admin')
            )
        );
    }

    public function test_platform_administrator_can_access_admin_panel(): void
    {
        $user = User::factory()->create();

        PlatformAdministrator::query()->create([
            'user_id' => $user->id,
        ]);

        $this->assertTrue(
            $user->canAccessPanel(
                Filament::getPanel('admin')
            )
        );
    }

    public function test_revoked_administrator_cannot_access_panel(): void
    {
        $user = User::factory()->create();

        PlatformAdministrator::query()->create([
            'user_id' => $user->id,
            'revoked_at' => now(),
        ]);

        $this->assertFalse(
            $user->canAccessPanel(
                Filament::getPanel('admin')
            )
        );
    }

    public function test_panel_does_not_expose_registration_route(): void
    {
        $this->assertFalse(
            \Illuminate\Support\Facades\Route::has(
                'filament.admin.auth.register'
            )
        );
    }
    public function test_authenticated_customer_is_denied_admin_http_access(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/admin/platform-users')
            ->assertForbidden();
    }

    public function test_authenticated_platform_admin_can_access_admin_http_page(): void
    {
        $user = User::factory()->create();

        PlatformAdministrator::query()->create([
            'user_id' => $user->id,
        ]);

        $this->actingAs($user)
            ->get('/admin/platform-users')
            ->assertOk();
    }

    public function test_revoked_admin_is_denied_admin_http_access(): void
    {
        $user = User::factory()->create();

        PlatformAdministrator::query()->create([
            'user_id' => $user->id,
            'revoked_at' => now(),
        ]);

        $this->actingAs($user)
            ->get('/admin/platform-users')
            ->assertForbidden();
    }

}
