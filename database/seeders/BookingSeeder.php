<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\Review;
use App\Models\Room;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class BookingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $customers = User::where('role', 'customer')->get();
        $rooms = Room::with('hotel')->get();

        foreach ($customers as $customer) {
            $bookingCount = fake()->numberBetween(2, 4);

            foreach (range(1, $bookingCount) as $i) {
                $room = $rooms->random();

                $checkIn = fake()->dateTimeBetween('-3 months', '+1 month');
                $checkOut = Carbon::instance($checkIn)->addDays(fake()->numberBetween(1, 7));
                $totalNights = Carbon::instance($checkIn)->diffInDays($checkOut);

                // total_price
                $booking = Booking::factory()->create([
                    'total_price' => $totalNights * $room->price_per_night,
                    'user_id' => $customer->id,
                    'room_id' => $room->id,
                    'check_in' => $checkIn,
                    'check_out' => $checkOut,
                    'total_nights' => $totalNights,
                ]);

                if(in_array($booking->status, ['confirmed', 'completed'])) {
                    Payment::create([
                        'booking_id' => $booking->id,
                        'amount' => $totalNights * $room->price_per_night,
                        'method' => fake()->randomElement([
                            'transfer', 'virtual_account', 'ewallet'
                        ])
                    ]);
                }

                 if ($booking->status === 'completed' && fake()->boolean(70)) {

                    $review = Review::factory()->create([
                        'booking_id' => $booking->id,
                        'hotel_id' => $room->hotel->id,
                        'user_id' => $customer->id,
                    ]);

                    $avgRating = Review::where('hotel_id', $room->hotel->id)->avg('rating');
                    $room->hotel->update(['rating_avg' => round($avgRating, 2)]);
                }
            }
        }
    }
}
