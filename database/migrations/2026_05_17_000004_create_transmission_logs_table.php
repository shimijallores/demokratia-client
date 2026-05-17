<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transmission_logs', function (Blueprint $table) {
            $table->id();
            $table->uuid('batch_id');
            $table->enum('mode', ['stream', 'flashdrive']);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->enum('status', ['pending', 'in_progress', 'complete', 'failed'])->default('pending');
            $table->text('error_message')->nullable();
            $table->unsignedInteger('chunks_total')->default(0);
            $table->unsignedInteger('chunks_confirmed')->default(0);
            $table->enum('trigger_source', ['ballot_ui', 'admin'])->default('ballot_ui');
            $table->timestamps();

            $table->index('batch_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transmission_logs');
    }
};
