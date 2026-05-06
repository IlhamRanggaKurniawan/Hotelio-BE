<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Room extends Model
{
    use HasFactory;
    protected $fillable = [
        'hotel_id', 'name', 'description', 'price_per_night', 'capacity', 'total_rooms', 'available_rooms', 'facilities', 'is_active'
    ];

    protected $casts = [    
        'facilities' => 'array',
        'is_active' => 'boolean',
        'price_per_night' => 'decimal:2'
    ];
    
    public function hotel() {
        return $this->belongsTo(Hotel::class);
    }

    public function images() {
        return $this->hasMany(RoomImage::class);
    }

    public function bookings() {
        return $this->hasMany(Booking::class);
    }
}
