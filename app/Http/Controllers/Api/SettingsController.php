<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\SettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function __construct(
        protected SettingsService $settingsService,
    ) {}

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'server_url' => 'required|url',
            'precinct_id' => 'required|string|max:255',
            'api_key' => 'required|string|max:255',
            'aes_key' => 'required|string|max:255',
        ]);

        $this->settingsService->update($validated);

        return response()->json([
            'message' => 'Settings updated successfully',
            'configured' => $this->settingsService->isConfigured(),
        ]);
    }
}
