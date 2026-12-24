<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\PlatformAdminAuditLog;
use App\Services\Email\EmailProviderRegistry;
use App\Services\Email\EmailSettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EmailSettingsController extends Controller
{
    public function show(EmailSettingsService $service): JsonResponse
    {
        return response()->json([
            'settings' => $service->safeConfiguration(),
            'providers' => EmailProviderRegistry::PROVIDERS,
            'available_smtp_providers' => EmailProviderRegistry::SMTP_PROVIDERS,
            'oauth_available' => false,
        ]);
    }

    public function update(
        Request $request,
        EmailSettingsService $service
    ): JsonResponse {
        $settings = DB::transaction(function () use ($request, $service) {
            $setting = $service->save($request->all());

            PlatformAdminAuditLog::query()->create([
                'actor_user_id' => $request->user('web')->id,
                'action' => 'platform.email_settings.updated',
                'resource' => 'platform_email_settings',
                'metadata' => [
                    'provider' => $setting->provider,
                    'enabled' => false,
                ],
            ]);

            return $service->safeConfiguration();
        });

        return response()->json([
            'settings' => $settings,
            'message' => 'Settings saved. Email delivery remains disabled.',
        ]);
    }
}
