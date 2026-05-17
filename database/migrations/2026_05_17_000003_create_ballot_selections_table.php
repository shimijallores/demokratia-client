<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ballot_selections', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('ballot_id')->constrained('ballots')->cascadeOnDelete();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->string('position');
            $table->timestamps();

            $table->index('ballot_id');
            $table->index(['candidate_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ballot_selections');
    }
};
