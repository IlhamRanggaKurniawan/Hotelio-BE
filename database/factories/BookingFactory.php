<?php

namespace Database\Factories;

use App\Models\Booking;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;
use Str;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */

    
    public function definition(): array
    {
        return [
            'booking_code' => 'HTL-' . strtoupper(Str::random(8)),
            'status' => fake()->randomElement(['confirmed', 'completed', 'cancelled'])
        ];
    }
}
