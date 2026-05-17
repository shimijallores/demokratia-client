<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TransmissionLog;
use Inertia\Inertia;
use Inertia\Response;

class LogController extends Controller
{
    public function index(): Response
    {
        $logs = TransmissionLog::latest()->paginate(20);

        return Inertia::render('Admin/Log', [
            'logs' => $logs,
        ]);
    }
}
