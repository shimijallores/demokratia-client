<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ballot extends Model
{
    use HasFactory;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'submitted_at',
        'transmitted',
        'batch_id',
        'dispatch_mode',
        'dispatch_requested_at',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'transmitted' => 'boolean',
        'dispatch_requested_at' => 'datetime',
        'dispatch_mode' => 'string',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Ballot $ballot) {
            if (empty($ballot->id)) {
                $ballot->id = (string) str()->uuid();
            }

            if (empty($ballot->submitted_at)) {
                $ballot->submitted_at = now();
            }
        });
    }

    public function selections(): HasMany
    {
        return $this->hasMany(BallotSelection::class);
    }
}
