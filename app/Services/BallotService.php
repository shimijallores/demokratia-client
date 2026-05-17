<?php

namespace App\Services;

use App\Models\Ballot;
use App\Models\BallotSelection;
use Illuminate\Support\Facades\DB;

class BallotService
{
    public function submit(array $selections): Ballot
    {
        return DB::transaction(function () use ($selections) {
            $ballot = Ballot::create([
                'submitted_at' => now(),
            ]);

            foreach ($selections as $selection) {
                $candidateIds = is_array($selection['candidate_id'])
                    ? $selection['candidate_id']
                    : [$selection['candidate_id']];

                foreach ($candidateIds as $candidateId) {
                    BallotSelection::create([
                        'ballot_id' => $ballot->id,
                        'candidate_id' => $candidateId,
                        'position' => $selection['position'],
                    ]);
                }
            }

            return $ballot->load('selections.candidate');
        });
    }

    public function findById(string $id): ?Ballot
    {
        return Ballot::with('selections.candidate')->find($id);
    }

    public function getStats(): array
    {
        return [
            'total' => Ballot::count(),
            'pending' => Ballot::where('transmitted', false)->count(),
            'transmitted' => Ballot::where('transmitted', true)->count(),
        ];
    }

    public function getPendingBallots(): array
    {
        $ballots = Ballot::with('selections.candidate')
            ->where('transmitted', false)
            ->get();

        return $ballots->map(function ($ballot) {
            return [
                'ballot_id' => $ballot->id,
                'timestamp' => $ballot->submitted_at->toIso8601String(),
                'selections' => $ballot->selections->map(function ($selection) {
                    return [
                        'position' => $selection->position,
                        'candidate_id' => $selection->candidate_id,
                    ];
                })->toArray(),
            ];
        })->toArray();
    }
}
