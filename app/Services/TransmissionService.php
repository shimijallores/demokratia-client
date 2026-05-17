<?php

namespace App\Services;

use App\Models\Ballot;
use App\Models\Candidate;
use App\Models\TransmissionLog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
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

        Log::info('Transmission started', [
            'batch_id' => $batchId,
            'server_url' => $serverUrl,
            'precinct_id' => $precinctId,
            'api_key_preview' => substr($apiKey, 0, 8).'...',
            'aes_key_preview' => substr($aesKey, 0, 8).'...',
            'ballot_count' => count($ballots),
        ]);

        if (! $aesKey || ! $serverUrl || ! $precinctId || ! $apiKey) {
            Log::error('Transmission failed: incomplete configuration', [
                'has_aes_key' => ! empty($aesKey),
                'has_server_url' => ! empty($serverUrl),
                'has_precinct_id' => ! empty($precinctId),
                'has_api_key' => ! empty($apiKey),
            ]);

            $log = TransmissionLog::create([
                'batch_id' => $batchId,
                'mode' => $mode,
                'status' => 'failed',
                'error_message' => 'Server configuration incomplete. Check settings.',
                'trigger_source' => 'admin',
            ]);

            return $log;
        }

        try {
            $this->syncCandidates($serverUrl, $apiKey, $precinctId);
            Log::info('Candidate sync successful');
        } catch (\Exception $e) {
            Log::warning('Candidate sync failed (non-critical)', ['error' => $e->getMessage()]);
        }

        $encrypted = $this->encryptionService->encrypt($ballots, $aesKey);
        $checksum = $this->encryptionService->computeChecksum(json_encode($ballots));
        $chunks = $this->encryptionService->chunkPayload($encrypted);
        $totalChunks = count($chunks);

        Log::info('Payload encrypted', [
            'checksum' => $checksum,
            'total_chunks' => $totalChunks,
            'encrypted_length' => strlen($encrypted),
        ]);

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
            Log::info('Calling upload/init', ['url' => "{$serverUrl}/api/v1/upload/init"]);
            $sessionId = $this->initUpload($serverUrl, $apiKey, $precinctId, $batchId, count($ballots), $totalChunks, $checksum);
            Log::info('Upload init successful', ['session_id' => $sessionId]);

            $confirmedChunks = [];
            foreach ($chunks as $index => $chunk) {
                Log::info('Uploading chunk', ['chunk_index' => $index, 'total_chunks' => $totalChunks]);
                $this->uploadChunk($serverUrl, $apiKey, $precinctId, $sessionId, $index, $totalChunks, $chunk);
                $confirmedChunks[] = $index;

                $log->update([
                    'chunks_confirmed' => count($confirmedChunks),
                ]);
            }

            Log::info('Calling upload/finalize');
            $this->finalizeUpload($serverUrl, $apiKey, $precinctId, $sessionId, $checksum);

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

            Log::info('Transmission complete', ['batch_id' => $batchId]);

            return $log;
        } catch (\Exception $e) {
            Log::error('Transmission failed', [
                'batch_id' => $batchId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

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

        Log::info('Upload init response', [
            'status' => $response->status(),
            'body' => $response->body(),
            'headers_sent' => ['Authorization' => 'Bearer '.substr($apiKey, 0, 8).'...', 'X-Precinct-ID' => $precinctId],
        ]);

        if ($response->failed()) {
            throw new \RuntimeException("Upload init failed: {$response->body()}");
        }

        return $response->json('session_id');
    }

    protected function uploadChunk(string $serverUrl, string $apiKey, string $precinctId, string $sessionId, int $index, int $totalChunks, string $data): void
    {
        $response = Http::withHeaders([
            'Authorization' => "Bearer {$apiKey}",
            'X-Precinct-ID' => $precinctId,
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

    protected function finalizeUpload(string $serverUrl, string $apiKey, string $precinctId, string $sessionId, string $checksum): void
    {
        $response = Http::withHeaders([
            'Authorization' => "Bearer {$apiKey}",
            'X-Precinct-ID' => $precinctId,
            'Accept' => 'application/json',
        ])->post("{$serverUrl}/api/v1/upload/finalize", [
            'session_id' => $sessionId,
            'checksum' => $checksum,
        ]);

        if ($response->failed()) {
            throw new \RuntimeException("Finalize failed: {$response->body()}");
        }
    }

    protected function syncCandidates(string $serverUrl, string $apiKey, string $precinctId): void
    {
        $candidates = Candidate::all(['id', 'name', 'position', 'party', 'ballot_number', 'photo_url']);

        Log::info('Syncing candidates', ['count' => $candidates->count()]);

        $response = Http::withHeaders([
            'Authorization' => "Bearer {$apiKey}",
            'X-Precinct-ID' => $precinctId,
            'Accept' => 'application/json',
        ])->post("{$serverUrl}/api/v1/candidates/sync", [
            'candidates' => $candidates,
        ]);

        Log::info('Candidate sync response', [
            'status' => $response->status(),
            'body' => $response->body(),
        ]);

        if ($response->failed()) {
            throw new \RuntimeException("Candidate sync failed: {$response->body()}");
        }
    }

    public function initTransmission(array $ballots, string $batchId, string $mode = 'stream'): array
    {
        $aesKey = $this->settingsService->getAesKey();
        $serverUrl = rtrim($this->settingsService->getServerUrl(), '/');
        $precinctId = $this->settingsService->getPrecinctId();
        $apiKey = $this->settingsService->getApiKey();

        if (! $aesKey || ! $serverUrl || ! $precinctId || ! $apiKey) {
            throw new \RuntimeException('Server configuration incomplete. Check settings.');
        }

        try {
            $this->syncCandidates($serverUrl, $apiKey, $precinctId);
        } catch (\Exception $e) {
            Log::warning('Candidate sync failed (non-critical)', ['error' => $e->getMessage()]);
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

        $sessionId = $this->initUpload($serverUrl, $apiKey, $precinctId, $batchId, count($ballots), $totalChunks, $checksum);

        return [
            'log' => $log,
            'session_id' => $sessionId,
            'chunks' => $chunks,
            'checksum' => $checksum,
            'server_url' => $serverUrl,
            'api_key' => $apiKey,
            'precinct_id' => $precinctId,
            'ballot_ids' => collect($ballots)->map(fn ($b) => is_array($b) ? ($b['ballot_id'] ?? $b['id'] ?? null) : ($b->id ?? null))->filter()->toArray(),
        ];
    }

    public function uploadTransmissionChunk(string $serverUrl, string $apiKey, string $precinctId, string $sessionId, int $chunkIndex, int $totalChunks, string $chunk, string $batchId): void
    {
        $this->uploadChunk($serverUrl, $apiKey, $precinctId, $sessionId, $chunkIndex, $totalChunks, $chunk);

        $log = TransmissionLog::where('batch_id', $batchId)->first();
        if ($log) {
            $log->increment('chunks_confirmed');
        }
    }

    public function finalizeTransmission(string $serverUrl, string $apiKey, string $precinctId, string $sessionId, string $checksum, string $batchId, array $ballotIds, string $mode = 'stream'): void
    {
        $this->finalizeUpload($serverUrl, $apiKey, $precinctId, $sessionId, $checksum);

        $log = TransmissionLog::where('batch_id', $batchId)->first();
        if ($log) {
            $log->update([
                'status' => 'complete',
                'completed_at' => now(),
            ]);
        }

        Ballot::whereIn('id', $ballotIds)->update([
            'transmitted' => true,
            'batch_id' => $batchId,
            'dispatch_mode' => $mode,
        ]);
    }

    public function failTransmission(string $batchId, string $errorMessage): void
    {
        $log = TransmissionLog::where('batch_id', $batchId)->first();
        if ($log) {
            $log->update([
                'status' => 'failed',
                'error_message' => $errorMessage,
                'completed_at' => now(),
            ]);
        }
    }
}
