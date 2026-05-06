<?php

namespace Database\Factories;

use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */

    private array $roomTypes = [
        'Standart Room',
        'Deluxe Room',
        'Supperior Room',
        'Suite',
        'Executive Room',
        'Family Room'
    ];

    private array $facilitiesList = [
        'Wifi', 'AC', 'TV', 'Kulkas Mini', 'Brankas', 'Bathub', 'Shower', 'Balkon', 'City View', 'Pool View', 'Parkir Gratis'
    ];

    public function definition(): array
    {
        $totalRooms = fake()->numberBetween(3, 15);
        return [
            'name' => fake()->randomElement($this->roomTypes),
            'description' => fake()->paragraph(),
            'price_per_night' => fake()->randomElement([150000, 200000, 250000, 350000, 500000, 750000, 1000000, 1500000, 2000000]),
            'capacity' => fake()->numberBetween(1,4),
            'total_rooms' => $totalRooms,
            'available_rooms' => $totalRooms,
            'facilities' => fake()->randomElements($this->facilitiesList, fake()->numberBetween(3, 8)),
            'is_active' => true,
        ];
    }
}
