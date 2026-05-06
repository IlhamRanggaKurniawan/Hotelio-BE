<?php

namespace Database\Seeders;

use App\Models\Hotel;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Seeder;

class HotelSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $owners = User::where('role', 'owner')->get();

        foreach($owners as $owner) {
            $hotels = Hotel::factory()->count(fake()->numberBetween(2,3))->create(['owner_id' => $owner->id]);

            foreach($hotels as $hotel) {
                $rooms = Room::factory()->count(fake()->numberBetween(3, 5))->create(['hotel_id' => $hotel->id]);
            }
        }

        $randomOwner = $owners->first();

        Hotel::factory()->count(2)->pending()->create(['owner_id' => $randomOwner->id]);
    }
}
