<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Ballot\ExportBallotAction;
use App\Actions\Ballot\TransmitBallotAction;
use App\Http\Controllers\Controller;
use App\Models\TransmissionLog;
use App\Services\BallotService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TransmissionController extends Controller
{
    public function index(BallotService $ballotService): Response
    {
        $stats = $ballotService->getStats();
        $recentLogs = TransmissionLog::latest()->take(10)->get();

        return Inertia::render('Admin/Transmission', [
            'stats' => $stats,
            'recentLogs' => $recentLogs,
        ]);
    }

    public function transmit(Request $request, TransmitBallotAction $action): RedirectResponse
    {
        $result = $action->handle();

        return back()->with($result['status'] === 'complete' ? 'success' : 'error', $result['message']);
    }

    public function export(Request $request, ExportBallotAction $action): RedirectResponse
    {
        $result = $action->handle();

        if ($result['status'] === 'success') {
            return back()->with('success', "Exported to {$result['filename']}");
        }

        return back()->with('error', $result['message']);
    }
}
