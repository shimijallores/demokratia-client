<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Candidate;
use App\Services\BallotService;
use App\Services\CandidateService;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(BallotService $ballotService, CandidateService $candidateService): Response
    {
        $stats = $ballotService->getStats();
        $candidateCount = Candidate::count();

        return Inertia::render('Admin/Dashboard', [
            'stats' => $stats,
            'candidateCount' => $candidateCount,
        ]);
    }
}
