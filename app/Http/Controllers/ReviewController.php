<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Hotel;
use App\Models\Review;
use DB;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function findByHotelId($hotelId) {
        Hotel::findOrFail($hotelId);

        $reviews = Review::with('user:id,name')
                        ->where('hotel_id', $hotelId)
                        ->orderBy('created_at', 'desc')
                        ->paginate(10);

        return response()->json($reviews);
    } 

    public function create(Request $request, $hotelId) {
        Hotel::where('status', 'approved')->findOrFail($hotelId);

        $request->validate([
            'booking_id' => 'required|integer|exists:bookings,id',
            'rating' => 'required|integer|between:1,5',
            'comment' => 'required|string|max:1000'
        ]);

        $booking = Booking::findOrFail($request->booking_id);

        if($booking->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Bukan booking milikmu'], 403);
        }

        if ($booking->status !== 'completed') {
            return response()->json([
                'message' => 'Hanya booking yang sudah selesai yang bida direview'
            ], 422);
        }

        $alreadyReviewed = Review::where('booking_id', $booking->id)->exists();

        if ( $alreadyReviewed) {
            return response()->json([
                'message' => 'Booking ini sudah pernah direview'
            ]);
        }

        $review = DB::transaction(function () use ($request, $booking, $hotelId) {
            $review = Review::create([
                'booking_id' => $booking->id,
                'hotel_id' => $hotelId,
                'user_id' => $request->user()->id,
                'rating' => $request->rating,
                'comment' => $request->comment
            ]);

            $avgRating = Review::where('hotel_id', $hotelId)->avg('rating');

            Hotel::where('id', $hotelId)->update([
                'rating_avg' => round($avgRating, 2)
            ]);

            return $review;
        });

        return response()->json([
            'message' => 'Review berhasil ditambahkan',
            'review' => $review
        ],201);
    }

    public function update(Request $request, $id) {
        $review = Review::findOrFail($id);

        if($review->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Bukan review milikmu'], 403);
        }

        $request->validate([
            'rating' => 'sometimes|integer|between:1,5',
            'comment' => 'sometimes|nullable|string|max:1000'
        ]);

        $review->fill($request->only(['rating', 'comment']));
        $review->save();

        $avgRating = Review::where('hotel_id', $review->hotel_id)->avg('rating');
        Hotel::where('id', $review->hotel_id)->update([
            'rating_avg' => round($avgRating, 2)
        ]);

        return response()->json([
            'message' => 'Review berhasil diupdate',
            'review' => $review
        ]);
    }

    public function delete(Request $request, $id) {
        $review = Review::findOrFail($id);
        $user = $request->user();

        if ($user->role !== 'admin' && $review->user_id !== $user->id) {
            return response()->json(['message' => 'Akses ditolak', 403]);
        }

        $hotelId = $review->hotel_id;
        $review->delete();

        $avgRating = Review::where('hotel_id', $hotelId)->avg('rating');
        Hotel::where('id', $hotelId)->update([
            'rating_avg' => $avgRating ? round($avgRating, 2) : 0
        ]);

        return response()->json(['message' => 'Review berhasil dihapus']);
    }
}
