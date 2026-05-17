<?php

namespace App\Actions\Ballot;

use App\Services\BallotService;
use App\Services\TransmissionService;
use Illuminate\Support\Str;

class ExportBallotAction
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
            return ['status' => 'error', 'message' => 'No ballots to export'];
        }

        $batchId = (string) Str::uuid();
        $filename = $this->transmissionService->exportToFlashDrive($ballots, $batchId);

        return [
            'status' => 'success',
            'batch_id' => $batchId,
            'filename' => $filename,
        ];
    }
}
