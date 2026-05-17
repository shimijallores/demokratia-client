<?php

namespace App\Services;

use App\Models\Ballot;
use App\Models\TransmissionLog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class TransmissionService
{
    public function __construct(
        protected EncryptionService $encryptionService,
        protected SettingsService $settingsService,
    ) {}

    public function transmitToServer(array $ballots, string $batchId, string $mode = 'stream'): TransmissionLog
    {
        $aesKey = $this->settingsService->getAesKey();
        $serverUrl = rtrim($this->settingsService->getServerUrl(), '/');
        $precinctId = $this->settingsService->getPrecinctId();
        $apiKey = $this->settingsService->getApiKey();

        if (! $aesKey || ! $serverUrl || ! $precinctId || ! $apiKey) {
            $log = TransmissionLog::create([
                'batch_id' => $batchId,
                'mode' => $mode,
                'status' => 'failed',
                'error_message' => 'Server configuration incomplete. Check settings.',
                'trigger_source' => 'admin',
            ]);

            return $log;
        }

        $encrypted = $this->encryptionService->encrypt($ballots, $aesKey);
        $checksum = $this->encryptionService->computeChecksum(json_encode($ballots));
        $chunks = $this->encryptionService->chunkPayload($encrypted);
        $totalChunks = count($chunks);

        $log = TransmissionLog::create([
            'batch_id' => $batchId,
            'mode' => $mode,
            'status' => 'in_progress',
            'started_at' => now(),
            'chunks_total' => $totalChunks,
            'chunks_confirmed' => 0,
            'trigger_source' => 'admin',
        ]);

        try {
            $sessionId = $this->initUpload($serverUrl, $apiKey, $precinctId, $batchId, count($ballots), $totalChunks, $checksum);

            $confirmedChunks = [];
            foreach ($chunks as $index => $chunk) {
                $this->uploadChunk($serverUrl, $apiKey, $sessionId, $index, $totalChunks, $chunk);
                $confirmedChunks[] = $index;

                $log->update([
                    'chunks_confirmed' => count($confirmedChunks),
                ]);
            }

            $this->finalizeUpload($serverUrl, $apiKey, $sessionId, $checksum);

            $log->update([
                'status' => 'complete',
                'completed_at' => now(),
                'chunks_confirmed' => $totalChunks,
            ]);

            Ballot::where('transmitted', false)
                ->whereNull('batch_id')
                ->orWhere('batch_id', $batchId)
                ->update([
                    'transmitted' => true,
                    'batch_id' => $batchId,
                    'dispatch_mode' => $mode,
                ]);

            return $log;
        } catch (\Exception $e) {
            $log->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'completed_at' => now(),
            ]);

            return $log;
        }
    }

    public function exportToFlashDrive(array $ballots, string $batchId): string
    {
        $aesKey = $this->settingsService->getAesKey();
        $precinctId = $this->settingsService->getPrecinctId();

        $encrypted = $this->encryptionService->encrypt($ballots, $aesKey);
        $binary = base64_decode($encrypted);

        $filename = "{$precinctId}__{$batchId}__".now()->format('YmdHis').'.acm';
        Storage::disk('local')->put("exports/{$filename}", $binary);

        TransmissionLog::create([
            'batch_id' => $batchId,
            'mode' => 'flashdrive',
            'status' => 'complete',
            'started_at' => now(),
            'completed_at' => now(),
            'trigger_source' => 'admin',
        ]);

        Ballot::where('transmitted', false)->update([
            'transmitted' => true,
            'batch_id' => $batchId,
            'dispatch_mode' => 'flashdrive',
        ]);

        return $filename;
    }

    public function downloadFlashDriveFile(string $filename): ?string
    {
        $path = "exports/{$filename}";

        if (! Storage::disk('local')->exists($path)) {
            return null;
        }

        return Storage::disk('local')->path($path);
    }

    protected function initUpload(string $serverUrl, string $apiKey, string $precinctId, string $batchId, int $ballotCount, int $totalChunks, string $checksum): string
    {
        $response = Http::withHeaders([
            'Authorization' => "Bearer {$apiKey}",
            'X-Precinct-ID' => $precinctId,
            'Accept' => 'application/json',
        ])->post("{$serverUrl}/api/v1/upload/init", [
            'precinct_id' => $precinctId,
            'batch_id' => $batchId,
            'ballot_count' => $ballotCount,
            'total_chunks' => $totalChunks,
            'checksum' => $checksum,
        ]);

        if ($response->failed()) {
            throw new \RuntimeException("Upload init failed: {$response->body()}");
        }

        return $response->json('session_id');
    }

    protected function uploadChunk(string $serverUrl, string $apiKey, string $sessionId, int $index, int $totalChunks, string $data): void
    {
        $response = Http::withHeaders([
            'Authorization' => "Bearer {$apiKey}",
            'Accept' => 'application/json',
        ])->post("{$serverUrl}/api/v1/upload/chunk", [
            'session_id' => $sessionId,
            'chunk_index' => $index,
            'total_chunks' => $totalChunks,
            'data' => base64_encode($data),
        ]);

        if ($response->failed()) {
            throw new \RuntimeException("Chunk {$index} upload failed: {$response->body()}");
        }
    }

    protected function finalizeUpload(string $serverUrl, string $apiKey, string $sessionId, string $checksum): void
    {
        $response = Http::withHeaders([
            'Authorization' => "Bearer {$apiKey}",
            'Accept' => 'application/json',
        ])->post("{$serverUrl}/api/v1/upload/finalize", [
            'session_id' => $sessionId,
            'checksum' => $checksum,
        ]);

        if ($response->failed()) {
            throw new \RuntimeException("Finalize failed: {$response->body()}");
        }
    }
}
