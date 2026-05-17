<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TransmissionLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'batch_id',
        'mode',
        'started_at',
        'completed_at',
        'status',
        'error_message',
        'chunks_total',
        'chunks_confirmed',
        'trigger_source',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'mode' => 'string',
        'status' => 'string',
        'chunks_total' => 'integer',
        'chunks_confirmed' => 'integer',
        'trigger_source' => 'string',
    ];
}
