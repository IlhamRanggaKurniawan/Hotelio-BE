<?php

namespace Database\Factories;

use App\Models\Hotel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Hotel>
 */
class HotelFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
     private array $hotelPrefixes = ['Hotel', 'Grand', 'The', 'Villa', 'Resort'];
    private array $hotelNames = ['Mawar', 'Melati', 'Nusantara', 'Sentosa', 'Indah', 'Sejahtera'];
    private array $cities = ['Jakarta', 'Bandung', 'Surabaya', 'Yogyakarta', 'Bali', 'Semarang', 'Medan'];
    private array $provinces = [
        'Jakarta' => 'DKI Jakarta',
        'Bandung' => 'Jawa Barat',
        'Surabaya' => 'Jawa Timur', 
        'Yogyakarta' => 'Daerah Istimewa Yogyakarta', 
        'Bali' => 'Bali', 
        'Semarang' => 'Jawa Tengah', 
        'Medan' => 'Sumatera Utara'
    ];

    public function definition(): array
    {
        $city = fake()->randomElement($this->cities);
        $name = fake()->randomElement($this->hotelPrefixes) . ' ' . fake()->randomElement($this->hotelNames) . ' ' . $city;

        return [
            'name' => $name,
            'description' => fake()->paragraph(3, true),
            'address' => fake()->streetAddress(),
            'city' => $city,
            'province' => $this->provinces[$city],
            'latitude' => fake()->latitude(-8.5, -6.0),
            'longitude' => fake()->longitude(106.0, 115.5),
            'status' => 'approved',
            'rating_avg' => 0
        ];
    }

    public function pending(): static {
        return $this->state(['status' => 'pending']);
    }
}
