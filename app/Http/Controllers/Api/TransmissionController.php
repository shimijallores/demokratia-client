<?php

namespace App\Http\Controllers\Api;

use App\Actions\Ballot\ExportBallotAction;
use App\Actions\Ballot\TransmitBallotAction;
use App\Http\Controllers\Controller;
use App\Services\TransmissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TransmissionController extends Controller
{
    public function transmit(Request $request, TransmitBallotAction $action): JsonResponse
    {
        $validated = $request->validate([
            'ballot_id' => 'nullable|uuid',
        ]);

        $result = $action->handle($validated['ballot_id'] ?? null);

        $status = $result['status'] === 'complete' ? 200 : ($result['status'] === 'error' ? 400 : 202);

        return response()->json($result, $status);
    }

    public function export(Request $request, ExportBallotAction $action): JsonResponse
    {
        $validated = $request->validate([
            'ballot_id' => 'nullable|uuid',
        ]);

        $result = $action->handle($validated['ballot_id'] ?? null);

        return response()->json($result);
    }

    public function download(Request $request, TransmissionService $transmissionService)
    {
        $validated = $request->validate([
            'filename' => 'required|string',
        ]);

        $path = $transmissionService->downloadFlashDriveFile($validated['filename']);

        if (! $path) {
            return response()->json(['error' => 'File not found'], 404);
        }

        return response()->download($path);
    }
}
