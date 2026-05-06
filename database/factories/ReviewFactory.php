<?php

namespace Database\Factories;

use App\Models\Review;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Review>
 */
class ReviewFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */

     private array $reviewComments = [
        'Pelayanan sangat memuaskan, kamar bersih dan nyaman.',
        'Lokasi strategis, dekat dengan pusat kota.',
        'Sarapan enak, staff ramah. Akan kembali lagi.',
        'Kamar cukup nyaman, tapi AC kurang dingin.',
        'Overall bagus, worth it untuk harganya.',
        'Pemandangan dari kamar sangat indah.',
        'Check in cepat, fasilitas lengkap.',
    ];

    public function definition(): array
    {
        return [
            'rating' => fake()->numberBetween(1, 5),
            'comment' => fake()->randomElement($this->reviewComments)
        ];
    }
}
