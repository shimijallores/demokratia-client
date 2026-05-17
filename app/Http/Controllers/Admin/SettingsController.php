<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SettingsService;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function __construct(
        protected SettingsService $settingsService,
    ) {}

    public function index(): Response
    {
        $settings = $this->settingsService->all();

        return Inertia::render('Admin/Settings', [
            'settings' => $settings,
        ]);
    }
}
