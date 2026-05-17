<?php

namespace App\Services;

use App\Models\Candidate;

class CandidateService
{
    public function listByPosition(): array
    {
        $positions = [
            'president' => ['name' => 'President', 'max_selections' => 1],
            'vice_president' => ['name' => 'Vice President', 'max_selections' => 1],
            'senator' => ['name' => 'Senator', 'max_selections' => 12],
            'party_list' => ['name' => 'Party-list', 'max_selections' => 1],
        ];

        $candidates = Candidate::all()->groupBy('position');

        return collect($positions)->map(function ($config, $key) use ($candidates) {
            return [
                'name' => $config['name'],
                'max_selections' => $config['max_selections'],
                'candidates' => ($candidates->get($key) ?? collect())->map(function ($candidate) {
                    return [
                        'id' => $candidate->id,
                        'name' => $candidate->name,
                        'party' => $candidate->party,
                        'ballot_number' => $candidate->ballot_number,
                        'photo_url' => $candidate->photo_url,
                    ];
                })->values()->toArray(),
            ];
        })->values()->toArray();
    }

    public function import(array $candidates): array
    {
        $imported = 0;
        $errors = [];

        foreach ($candidates as $index => $data) {
            $validated = $this->validateCandidate($data, $index);

            if ($validated !== null) {
                $errors[] = $validated;

                continue;
            }

            $existing = Candidate::where('ballot_number', $data['ballot_number'])
                ->where('position', $data['position'])
                ->first();

            if ($existing) {
                $errors[] = [
                    'row' => $index + 1,
                    'field' => 'ballot_number',
                    'message' => "Duplicate ballot number: {$data['ballot_number']}",
                ];

                continue;
            }

            Candidate::create([
                'name' => $data['name'],
                'position' => $data['position'],
                'party' => $data['party'] ?? null,
                'ballot_number' => $data['ballot_number'],
                'photo_url' => $data['photo_url'] ?? null,
            ]);

            $imported++;
        }

        return [
            'imported' => $imported,
            'errors' => $errors,
        ];
    }

    public function parseCsv(string $content): array
    {
        $lines = array_filter(array_map('trim', explode("\n", $content)));
        $headers = str_getcsv(array_shift($lines));
        $candidates = [];

        foreach ($lines as $index => $line) {
            $values = str_getcsv($line);
            $row = array_combine($headers, $values);

            $candidates[] = [
                'ballot_number' => trim($row['ballot_number'] ?? ''),
                'name' => trim($row['name'] ?? ''),
                'position' => $this->normalizePosition($row['position'] ?? ''),
                'party' => trim($row['party'] ?? ''),
                'photo_url' => trim($row['photo_url'] ?? ''),
            ];
        }

        return $candidates;
    }

    public function parseJson(string $content): array
    {
        $data = json_decode($content, true);

        if (! is_array($data)) {
            return [];
        }

        return collect($data)->map(function ($item) {
            return [
                'ballot_number' => trim($item['ballot_number'] ?? ''),
                'name' => trim($item['name'] ?? ''),
                'position' => $this->normalizePosition($item['position'] ?? ''),
                'party' => trim($item['party'] ?? ''),
                'photo_url' => trim($item['photo_url'] ?? ''),
            ];
        })->toArray();
    }

    private function validateCandidate(array $data, int $index): ?array
    {
        if (empty($data['ballot_number'])) {
            return ['row' => $index + 1, 'field' => 'ballot_number', 'message' => 'Ballot number is required'];
        }

        if (empty($data['name'])) {
            return ['row' => $index + 1, 'field' => 'name', 'message' => 'Name is required'];
        }

        $validPositions = ['president', 'vice_president', 'senator', 'party_list'];
        if (! in_array($data['position'], $validPositions, true)) {
            return ['row' => $index + 1, 'field' => 'position', 'message' => "Invalid position: {$data['position']}"];
        }

        return null;
    }

    private function normalizePosition(string $position): string
    {
        $mapping = [
            'president' => 'president',
            'vice president' => 'vice_president',
            'vice_president' => 'vice_president',
            'vp' => 'vice_president',
            'senator' => 'senator',
            'senators' => 'senator',
            'party-list' => 'party_list',
            'party_list' => 'party_list',
            'partylist' => 'party_list',
        ];

        return $mapping[strtolower(trim($position))] ?? strtolower(trim($position));
    }
}
