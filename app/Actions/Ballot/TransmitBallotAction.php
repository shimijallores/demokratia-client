<?php

namespace App\Actions\Ballot;

use App\Services\BallotService;
use App\Services\TransmissionService;
use Illuminate\Support\Str;

class TransmitBallotAction
{
    public function __construct(
        protected BallotService $ballotService,
        protected TransmissionService $transmissionService,
    ) {}

    public function handle(?string $ballotId = null): array
    {
        $ballots = $ballotId
            ? [$this->ballotService->findById($ballotId)]
            : $this->ballotService->getPendingBallots();

        if (empty($ballots)) {
            return ['status' => 'error', 'message' => 'No ballots to transmit'];
        }

        $batchId = (string) Str::uuid();
        $log = $this->transmissionService->transmitToServer($ballots, $batchId, 'stream');

        return [
            'status' => $log->status,
            'batch_id' => $batchId,
            'log_id' => $log->id,
            'message' => $log->status === 'complete' ? 'Transmission complete' : "Transmission {$log->status}",
        ];
    }
}
