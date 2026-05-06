<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Hotel extends Model
{
    use HasFactory;

    protected $fillable = [
        'owner_id', 'name', 'description', 'address', 'city', 'province', 'latitude', 'longitude', 'status', 'rating_avg', 'rejection_reason'
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'rating_avg' => 'float'
    ];

    public function owner() {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function rooms() {
        return $this->hasMany(Room::class);
    }

    public function images() {
        return $this->hasMany(HotelImage::class);
    }

    public function primaryImage() {
        return $this->hasOne(HotelImage::class)->where('is_primary', true);
    }

    public function reviews () {
        return $this->hasMany(Review::class);
    }
}
