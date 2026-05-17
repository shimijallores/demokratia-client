<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ballot;
use App\Models\TransmissionLog;
use App\Services\BallotService;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function index(BallotService $ballotService): Response
    {
        $stats = $ballotService->getStats();
        $recentLogs = TransmissionLog::latest()->take(10)->get();

        return Inertia::render('Admin/Export', [
            'stats' => $stats,
            'recentLogs' => $recentLogs,
        ]);
    }

    public function csv(): StreamedResponse
    {
        $ballots = Ballot::with(['selections.candidate'])->latest()->get();

        $response = function () use ($ballots) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Ballot ID', 'Submitted At', 'Position', 'Candidate', 'Party', 'Ballot Number']);

            foreach ($ballots as $ballot) {
                foreach ($ballot->selections as $selection) {
                    fputcsv($handle, [
                        $ballot->id,
                        $ballot->submitted_at?->toDateTimeString(),
                        $selection->position,
                        $selection->candidate?->name,
                        $selection->candidate?->party,
                        $selection->candidate?->ballot_number,
                    ]);
                }
            }

            fclose($handle);
        };

        return new StreamedResponse($response, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="ballots_'.now()->format('Y-m-d').'.csv"',
        ]);
    }
}
