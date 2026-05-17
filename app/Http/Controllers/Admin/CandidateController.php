<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Candidate;
use App\Services\CandidateService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CandidateController extends Controller
{
    public function index(Request $request, CandidateService $candidateService): Response
    {
        $positions = $candidateService->listByPosition();
        $totalCandidates = Candidate::count();

        return Inertia::render('Admin/Candidates', [
            'positions' => $positions,
            'totalCandidates' => $totalCandidates,
        ]);
    }
}
