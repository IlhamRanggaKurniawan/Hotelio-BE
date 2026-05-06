<?php

namespace App\Http\Controllers;

use App\Models\Hotel;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Log;

class RoomController extends Controller
{
    private function getHotel($hotelId, bool $ownerCheck = false, $user = null) : Hotel {
        $hotel = Hotel::findOrFail($hotelId);

        if($ownerCheck && $hotel->owner_id !== $user->id) {
            abort(403, 'Kamu bukan pemilik hotel ini');
        }

        return $hotel;
    }

    public function findAllbyHotelId($hotelId) {
        $hotel = Hotel::where('status', 'approved')->findOrFail($hotelId);

        $rooms = Room::with('images')
                    ->where('hotel_id', $hotelId)
                    ->where('is_active', true)
                    ->get();

        return response()->json([
            'hotel' => $hotel->only(['id', 'name', 'city']),

            'rooms' => $rooms,
        ]);
    }

    public function findById($hotelId, $roomdId) {
        Hotel::where('status', 'approved')->findOrFail($hotelId);

        $room = Room::with('images')
                    ->where('hotel_id', $hotelId)
                    ->where('id', $roomdId)
                    ->firstOrFail();

        return response()->json($room);
    }

    public function create(Request $request, $hotelId) {
        $hotel = $this->getHotel($hotelId, ownerCheck: true, user: $request->user());

        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'price_per_night' => 'required|numeric|min:0',
            'capacity' => 'required|integer|min:1',
            'total_rooms' => 'required|integer|min:1',
            'facilities' => 'nullable|array',
            'facilities.*' => 'string'
        ]);

        Log::info( $request->facilities);

        $room = Room::create([
            'hotel_id' => $hotel->id,
            'name' => $request->name,
            'description' => $request->description,
            'price_per_night' => $request->price_per_night,
            'capacity' => $request->capacity,
            'total_rooms' => $request->total_rooms,
            'available_rooms' => $request->total_rooms,
            'facilities' => $request->facilities ?? [],
            'is_active' => true,
        ]);

        return response()->json([
            'message' => 'Kamar berhasil ditambahlan',
            'room' => $room,
        ], 201);
    }

    public function update(Request $request, $hotelId, $roomId){ 
        $this->getHotel($hotelId, ownerCheck:true, user:$request->user());

        $room = Room::where('hotel_id', $hotelId)->where('id', $roomId)->firstOrFail();

        $request->validate([
            'name' => 'sometimes|string|max:255',
            'description' => 'sometimes|nullable|string',
            'price_per_night' => 'sometimes|numeric|min:0',
            'capacity' => 'sometimes|integer|min:1',
            'total_rooms' => 'sometimes|integer|min:1',
            'facilities' => 'sometimes|nullable|array',
            'facilites.*' => 'string',
            'is_active' => 'sometimes|boolean'
        ]);

        if($request->filled('total_rooms')) {
            $booked = $room->total_rooms - $room->available_rooms;
            $newAvailable = $request->total_rooms - $booked;

            $room->total_rooms = $request->total_rooms;
            $room->available_rooms = max(0, $newAvailable); 
        }

        $room->fill($request->only([
            'name', 'description', 'price_per_night', 'capacity', 'facilities', 'is_active'
        ]));

        $room->save();

        return response()->json([
            'message' => 'Kamar berhasil diupdate',
            'room' => $room
        ]);
    }

    public function delete(Request $request, $hotelId, $roomId) {
        $this->getHotel($hotelId, ownerCheck:true, user:$request->user());

        $room = Room::where('hotel_id', $hotelId)->where('id', $roomId)->firstOrFail();

        $activeBookings = $room->bookings()
                                ->whereIn('status', ['pending', 'confirmed'])
                                ->count();

        if ($activeBookings >0) {
            return response()->json([
                'message' => 'Kamar tidak bisa dihapus karena masih ada booking aktif',
                'active_bookings' => $activeBookings
            ], 422);
        }

        $room->delete();

        return response()->json(['message' => 'Kamar berhasil dihapus']);
    }

     public function uploadImage(Request $request, $hotelId, $roomId) {
        $hotel = Hotel::findOrFail($hotelId);
        $user = $request->user();

        if ($hotel->owner_id !== $user->id) {
            return response()->json(['message'=> 'Bukan hotel milikmu'], 403);
        }

        $room = Room::where('hotel_id', $hotelId)->where('id', $roomId)->firstOrFail();

        $request->validate([
            'image' => 'required|image|mimes:jpg,jpeg,png,webp|max:4096',
            'is_primary' => 'required|boolean'
        ]);

        $file = $request->file('image');

        $path = $file->store('rooms', 'public');

        if($request->is_primary) {
            $room->images()->update(['is_primary' => false]);
        }

        $image = $room->images()->create([
            'image_url' => $path,
            'is_primary' => $request->is_primary
        ]);

        return response()->json([
            'message' => 'foto berhasil diupload',
            'image_url' => asset('storage/' . $image->image_url)
        ]);
    }

    public function deleteImage(Request $request, $hotelId, $roomId, $imageId) {
        $hotel = Hotel::findOrFail($hotelId);

        if($hotel->owner_id !== $request->user()->id) {
            return response()->json(['message' => 'Bukan hotel milikmu'], 403);
        }

        $room = Room::where('hotel_id', $hotelId)->where('id', $roomId)->firstOrFail();
        $image = $room->images()->where('id', $imageId)->firstOrFail();

        Storage::disk('public')->delete($image->image_url);

        $wasPrimary = $image->is_primary;
        $image->delete();

        if($wasPrimary) {
            $room->images()->first()?->update(['is_primary' => true]);
        }

        return response()->json(['message' => 'Foto berhasil dihapus']);
    }
}
