<?php

namespace App\Actions\Ballot;

use App\Models\Ballot;
use App\Services\BallotService;

class SubmitBallotAction
{
    public function __construct(protected BallotService $ballotService) {}

    public function handle(array $selections): Ballot
    {
        return $this->ballotService->submit($selections);
    }
}
