<?php

namespace Database\Seeders;

use App\Models\Candidate;
use Illuminate\Database\Seeder;

class CandidateSeeder extends Seeder
{
    public function run(): void
    {
        $candidates = [
            // President
            ['name' => 'Sara Duterte-Carpio', 'position' => 'president', 'party' => 'Hugpong ng Pagbabago', 'ballot_number' => '001'],
            ['name' => 'Bong Go', 'position' => 'president', 'party' => 'PDP-Laban', 'ballot_number' => '002'],
            ['name' => 'Risa Hontiveros', 'position' => 'president', 'party' => 'Akbayan', 'ballot_number' => '003'],
            ['name' => 'Leni Robredo', 'position' => 'president', 'party' => 'Independent', 'ballot_number' => '004'],
            ['name' => 'Erwin Tulfo', 'position' => 'president', 'party' => 'Independent', 'ballot_number' => '005'],

            // Vice President
            ['name' => 'Bong Go', 'position' => 'vice_president', 'party' => 'PDP-Laban', 'ballot_number' => '006'],
            ['name' => 'Kiko Pangilinan', 'position' => 'vice_president', 'party' => 'Liberal Party', 'ballot_number' => '007'],
            ['name' => 'Bam Aquino', 'position' => 'vice_president', 'party' => 'Liberal Party', 'ballot_number' => '008'],
            ['name' => 'Sherwin Gatchalian', 'position' => 'vice_president', 'party' => 'NPC', 'ballot_number' => '009'],
            ['name' => 'Tito Sotto', 'position' => 'vice_president', 'party' => 'NPC', 'ballot_number' => '010'],

            // Senators
            ['name' => 'Robin Padilla', 'position' => 'senator', 'party' => 'Independent', 'ballot_number' => '011'],
            ['name' => 'Bato dela Rosa', 'position' => 'senator', 'party' => 'PDP-Laban', 'ballot_number' => '012'],
            ['name' => 'Imee Marcos', 'position' => 'senator', 'party' => 'NPC', 'ballot_number' => '013'],
            ['name' => 'Kiko Pangilinan', 'position' => 'senator', 'party' => 'Liberal Party', 'ballot_number' => '014'],
            ['name' => 'Bam Aquino', 'position' => 'senator', 'party' => 'Liberal Party', 'ballot_number' => '015'],
            ['name' => 'Sherwin Gatchalian', 'position' => 'senator', 'party' => 'NPC', 'ballot_number' => '016'],
            ['name' => 'Risa Hontiveros', 'position' => 'senator', 'party' => 'Akbayan', 'ballot_number' => '017'],
            ['name' => 'Panfilo Lacson', 'position' => 'senator', 'party' => 'Independent', 'ballot_number' => '018'],
            ['name' => 'Manny Pacquiao', 'position' => 'senator', 'party' => 'PROMDI', 'ballot_number' => '019'],
            ['name' => 'Sonny Angara', 'position' => 'senator', 'party' => 'Lakas-CMD', 'ballot_number' => '020'],
            ['name' => 'Win Gatchalian', 'position' => 'senator', 'party' => 'NPC', 'ballot_number' => '021'],
            ['name' => 'Raffy Tulfo', 'position' => 'senator', 'party' => 'Independent', 'ballot_number' => '022'],
            ['name' => 'Francis Tolentino', 'position' => 'senator', 'party' => 'NPC', 'ballot_number' => '023'],
            ['name' => 'Jiggy Manicad', 'position' => 'senator', 'party' => 'Independent', 'ballot_number' => '024'],
            ['name' => 'Erin Tañada', 'position' => 'senator', 'party' => 'Liberal Party', 'ballot_number' => '025'],
            ['name' => 'Leila de Lima', 'position' => 'senator', 'party' => 'Liberal Party', 'ballot_number' => '026'],

            // Party-list
            ['name' => 'Gabriela Women\'s Party', 'position' => 'party_list', 'party' => 'Gabriela', 'ballot_number' => '027'],
            ['name' => 'Bayan Muna', 'position' => 'party_list', 'party' => 'Bayan Muna', 'ballot_number' => '028'],
            ['name' => 'ACT Teachers', 'position' => 'party_list', 'party' => 'ACT', 'ballot_number' => '029'],
            ['name' => 'Kabataan Party-list', 'position' => 'party_list', 'party' => 'Kabataan', 'ballot_number' => '030'],
            ['name' => 'Ako Bicol', 'position' => 'party_list', 'party' => 'Ako Bicol', 'ballot_number' => '031'],
            ['name' => 'CIBAC', 'position' => 'party_list', 'party' => 'CIBAC', 'ballot_number' => '032'],
        ];

        foreach ($candidates as $candidate) {
            Candidate::create($candidate);
        }
    }
}
