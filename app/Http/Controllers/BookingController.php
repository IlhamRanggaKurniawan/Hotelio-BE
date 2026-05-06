<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Hotel;
use App\Models\Room;
use Carbon\Carbon;
use DB;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BookingController extends Controller
{
    public function findAll(Request $request)
    {
        $user = $request->user();
        $query = Booking::with(['room.hotel', 'payment']);

        $query->where('user_id', $user->id);

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $bookings = $query->orderBy('created_at', 'desc')->paginate(10);

        return response()->json($bookings);
    }

    public function findById(Request $request, $id)
    {
        $booking = Booking::with(['room.hotel', 'payment', 'review'])->findOrFail($id);

        if ($request->user()->role !== 'admin' && $booking->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Akses ditolak'], 403);
        }

        return response()->json($booking);
    }

    public function create(Request $request)
    {
        $request->validate([
            'room_id' => 'required|integer|exists:rooms,id',
            'check_in' => 'required|date|after:today',
            'check_out' => 'required|date|after:check_in',
        ]);

        $room = Room::with('hotel')->findOrFail($request->room_id);

        if (!$room->is_active) {
            return response()->json(['message' => 'Kamar tidak tersedia'], 422);
        }

        if ($room->available_rooms <= 0) {
            return response()->json(['message' => 'Kamar sudah penuh'], 422);
        }

        if ($room->hotel->status !== 'approved') {
            return response()->json(['message' => 'Hotel tidak tersedia'], 422);
        }

        $checkIn = Carbon::parse($request->check_in);
        $checkOut = Carbon::parse($request->check_out);
        $totalNights = $checkIn->diffInDays($checkOut);

        $totalPrice = $totalNights * $room->price_per_night;

        $booking = DB::transaction(function () use ($request, $room, $totalNights, $totalPrice) {
            $booking = Booking::create([
                'user_id' => $request->user()->id,
                'room_id' => $room->id,
                'booking_code' => 'HTL-'.strtoupper(Str::random(8)),
                'check_in' => $request->check_in,
                'check_out' => $request->check_out,
                'total_nights' => $totalNights,
                'total_price' => $totalPrice,
                'status' => 'pending',
            ]);

            $room->decrement('available_rooms');

            return $booking;
        });

        \Midtrans\Config::$serverKey = config('midtrans.server_key');
        \Midtrans\Config::$isProduction = config('midtrans.is_production');
        \Midtrans\Config::$isSanitized = config('midtrans.is_sanitized');
        \Midtrans\Config::$is3ds = config('midtrans.is_3ds');

        $midtransParams = [
            'transaction_details' => [
                'order_id' => $booking->booking_code,
                'gross_amount' => (int) $totalPrice
            ],
            'customer_details' => [
                'first_name' => $request->user()->name,
                'email' => $request->user()->email,
                'phone' => $request->user()->phone,
            ],
            'item_details' => [
                [
                    'id' => $room->id,
                    'price' => (int) $room->price_per_night,
                    'quantity' => $totalNights,
                    'name' => $room->name . ' - ' . $room->hotel->name
                ]
            ],
            'expiry' => [
                'unit' => 'hour',
                'duration' => 1
            ]
        ];

        try {
            $snapToken = \Midtrans\Snap::getSnapToken($midtransParams);
        } catch (\Exception $e) {
            DB::transaction(function() use ($booking, $room) {
                $booking->status = 'cancelled';
                $booking->save();
                $room->increment('available_rooms');
            });

            return response()->json(['message' => 'Gagal menghubungi payment gateway, silakan coba lagi'], 502);
        }

        return response()->json([
            'message' => 'Booking berhasil dibuat, silakan lakukan pembayaran',
            'booking' => $booking,
            'snap_token' => $snapToken,
        ], 201);
    }

    public function cancel(Request $request, $id)
    {
        $booking = Booking::findOrFail($id);
        $user = $request->user();

        if ($user->role !== 'admin' && $booking->user_id !== $user->id) {
            return response()->json(['message' => 'Akses ditolak'], 403);
        }

        if ($booking->status !== 'pending') {
            return response()->json([
                'message' => 'Hanya booking dengan status pending yang bisa dibatalkan',
            ], 422);
        }

        DB::transaction(function () use ($booking) {
            $booking->status = 'cancelled';
            $booking->save();

            $booking->room->increment('available_rooms');
        });

        return response()->json(['message' => 'Booking berhasil dibatalkan']);
    }

    public function findAllByHotelId(Request $request, $hotelId)
    {
        $hotel = Hotel::where('id', $hotelId)->where('owner_id', $request->user()->id)->firstOrFail();

        $bookings = Booking::with(['room', 'payment', 'user:id,name,email,phone'])
            ->whereHas('room', function ($q) use ($hotelId) {
                $q->where('hotel_id', $hotelId);
            })
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return response()->json($bookings);
    }
}
