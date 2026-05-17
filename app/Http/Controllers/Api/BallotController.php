<?php

namespace App\Http\Controllers\Api;

use App\Actions\Ballot\SubmitBallotAction;
use App\Http\Controllers\Controller;
use App\Services\BallotService;
use App\Services\CandidateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BallotController extends Controller
{
    public function candidates(CandidateService $candidateService): JsonResponse
    {
        return response()->json([
            'positions' => $candidateService->listByPosition(),
        ]);
    }

    public function submit(Request $request, SubmitBallotAction $action): JsonResponse
    {
        $validated = $request->validate([
            'selections' => 'required|array|min:1',
            'selections.*.position' => 'required|string',
            'selections.*.candidate_id' => 'required',
        ]);

        $ballot = $action->handle($validated['selections']);

        return response()->json([
            'ballot_id' => $ballot->id,
            'submitted_at' => $ballot->submitted_at->toIso8601String(),
            'status' => 'received',
        ]);
    }

    public function status(string $id, BallotService $ballotService): JsonResponse
    {
        $ballot = $ballotService->findById($id);

        if (! $ballot) {
            return response()->json(['error' => 'Ballot not found'], 404);
        }

        return response()->json([
            'ballot_id' => $ballot->id,
            'submitted_at' => $ballot->submitted_at->toIso8601String(),
            'transmitted' => $ballot->transmitted,
            'status' => 'received',
        ]);
    }
}
