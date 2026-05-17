<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ballots', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->timestamp('submitted_at');
            $table->boolean('transmitted')->default(false);
            $table->uuid('batch_id')->nullable();
            $table->enum('dispatch_mode', ['stream', 'flashdrive'])->nullable();
            $table->timestamp('dispatch_requested_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ballots');
    }
};
