<?php

namespace App\Http\Controllers\Api;

use App\Actions\Candidate\ImportCandidatesAction;
use App\Http\Controllers\Controller;
use App\Services\CandidateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CandidateImportController extends Controller
{
    public function store(Request $request, CandidateService $candidateService, ImportCandidatesAction $action): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|mimes:json,csv,txt|max:10240',
        ]);

        $file = $request->file('file');
        $content = file_get_contents($file->getRealPath());
        $extension = $file->getClientOriginalExtension();

        if ($extension === 'csv' || $extension === 'txt') {
            $candidates = $candidateService->parseCsv($content);
        } else {
            $candidates = $candidateService->parseJson($content);
        }

        if (empty($candidates)) {
            return response()->json([
                'message' => 'No valid candidates found in file',
                'errors' => [['row' => 0, 'field' => 'file', 'message' => 'File is empty or invalid format']],
            ], 422);
        }

        $result = $action->handle($candidates);

        if (! empty($result['errors'])) {
            return response()->json([
                'message' => "Imported {$result['imported']} candidates with errors",
                'imported' => $result['imported'],
                'errors' => $result['errors'],
            ], 207);
        }

        return response()->json([
            'message' => "Successfully imported {$result['imported']} candidates",
            'imported' => $result['imported'],
        ]);
    }
}
