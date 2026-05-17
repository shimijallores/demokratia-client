<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ballot;
use App\Models\TransmissionLog;
use App\Services\BallotService;
use App\Services\SettingsService;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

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

    public function csv(SettingsService $settingsService): \Symfony\Component\HttpFoundation\Response
    {
        $ballots = Ballot::with(['selections.candidate'])
            ->where('transmitted', false)
            ->latest()
            ->get();

        if ($ballots->isEmpty()) {
            return redirect()->back()->with('error', 'No pending ballots to export');
        }

        $handle = fopen('php://temp', 'r+');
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

        rewind($handle);
        $csvContent = stream_get_contents($handle);
        fclose($handle);

        $aesKey = $settingsService->getAesKey();
        if (! $aesKey) {
            throw new \RuntimeException('AES Key not configured');
        }

        $iv = random_bytes(12);
        $ciphertext = openssl_encrypt(
            $csvContent,
            'aes-256-gcm',
            hex2bin($aesKey),
            OPENSSL_RAW_DATA,
            $iv,
            $tag
        );

        if ($ciphertext === false) {
            throw new \RuntimeException('Failed to encrypt CSV payload');
        }

        $encryptedContent = base64_encode($iv . $ciphertext . $tag);

        $batchId = (string) Str::uuid();

        Ballot::whereIn('id', $ballots->pluck('id'))->update([
            'transmitted' => true,
            'batch_id' => $batchId,
            'dispatch_mode' => 'flashdrive',
        ]);

        TransmissionLog::create([
            'batch_id' => $batchId,
            'mode' => 'flashdrive',
            'status' => 'complete',
            'started_at' => now(),
            'completed_at' => now(),
            'trigger_source' => 'admin',
        ]);

        return response($encryptedContent, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="ballots_' . now()->format('Y-m-d') . '.csv"',
        ]);
    }
}
