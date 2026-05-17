<?php

namespace App\Http\Controllers\Api;

use App\Actions\Ballot\ExportBallotAction;
use App\Actions\Ballot\TransmitBallotAction;
use App\Http\Controllers\Controller;
use App\Services\BallotService;
use App\Services\TransmissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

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

    public function init(Request $request, BallotService $ballotService, TransmissionService $transmissionService): JsonResponse
    {
        $ballots = $ballotService->getPendingBallots();

        if (empty($ballots)) {
            return response()->json(['message' => 'No ballots to transmit'], 400);
        }

        $batchId = (string) Str::uuid();

        try {
            $data = $transmissionService->initTransmission($ballots, $batchId, 'stream');

            Cache::put("transmission_{$batchId}", [
                'session_id' => $data['session_id'],
                'chunks' => $data['chunks'],
                'checksum' => $data['checksum'],
                'server_url' => $data['server_url'],
                'api_key' => $data['api_key'],
                'precinct_id' => $data['precinct_id'],
                'ballot_ids' => $data['ballot_ids'],
            ], now()->addHour());

            return response()->json([
                'batch_id' => $batchId,
                'log_id' => $data['log']->id,
                'total_chunks' => count($data['chunks']),
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function chunk(Request $request, TransmissionService $transmissionService): JsonResponse
    {
        $validated = $request->validate([
            'batch_id' => 'required|string',
            'chunk_index' => 'required|integer',
        ]);

        $batchId = $validated['batch_id'];
        $chunkIndex = $validated['chunk_index'];

        $sessionData = Cache::get("transmission_{$batchId}");

        if (! $sessionData) {
            return response()->json(['message' => 'Transmission session not found or expired'], 400);
        }

        $chunks = $sessionData['chunks'];
        if (! isset($chunks[$chunkIndex])) {
            return response()->json(['message' => 'Invalid chunk index'], 400);
        }

        try {
            $transmissionService->uploadTransmissionChunk(
                $sessionData['server_url'],
                $sessionData['api_key'],
                $sessionData['precinct_id'],
                $sessionData['session_id'],
                $chunkIndex,
                count($chunks),
                $chunks[$chunkIndex],
                $batchId
            );

            return response()->json(['status' => 'success', 'chunk_index' => $chunkIndex]);
        } catch (\Exception $e) {
            $transmissionService->failTransmission($batchId, $e->getMessage());

            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function finalize(Request $request, TransmissionService $transmissionService): JsonResponse
    {
        $validated = $request->validate([
            'batch_id' => 'required|string',
        ]);

        $batchId = $validated['batch_id'];
        $sessionData = Cache::get("transmission_{$batchId}");

        if (! $sessionData) {
            return response()->json(['message' => 'Transmission session not found or expired'], 400);
        }

        try {
            $transmissionService->finalizeTransmission(
                $sessionData['server_url'],
                $sessionData['api_key'],
                $sessionData['precinct_id'],
                $sessionData['session_id'],
                $sessionData['checksum'],
                $batchId,
                $sessionData['ballot_ids']
            );

            Cache::forget("transmission_{$batchId}");

            return response()->json(['status' => 'complete', 'batch_id' => $batchId]);
        } catch (\Exception $e) {
            $transmissionService->failTransmission($batchId, $e->getMessage());

            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
