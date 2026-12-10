<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    protected $fillable = [
        'player_id',
        'box_number',
        'quantity',
        'start_date',
        'booking_date',
        'is_recurring',
        'last_applied_date',
    ];

    protected $casts = [
        'is_recurring' => 'boolean',
    ];

    public function player()
    {
        return $this->belongsTo(Player::class);
    }
}