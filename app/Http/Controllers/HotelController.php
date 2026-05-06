<?php

namespace App\Http\Controllers;

use App\Models\Hotel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class HotelController extends Controller
{
    public function search(Request $request)
    {
        $query = Hotel::with(['primaryImage', 'rooms'])->where('status', 'approved');

        $query->whereHas('rooms', function ($q) {
            $q->where('available_rooms', '>', 0)->where('is_active', true);
        });

        if ($request->filled('city')) {
            $query->where('city', 'ilike', '%'.$request->city.'%');
        }

        if ($request->filled('search')) {
            $query->where('name', 'ilike', '%'.$request->search.'%');
        }

        if ($request->filled('min_price')) {
            $query->whereHas('rooms', function ($q) use ($request) {
                $q->where('price_per_night', '>=', $request->min_price);
            });
        }

        if ($request->filled('max_price')) {
            $query->whereHas('rooms', function ($q) use ($request) {
                $q->where('price_per_night', '<=', $request->max_price);
            });
        }

        if ($request->filled('capacity')) {
            $query->whereHas('rooms', function ($q) use ($request) {
                $q->where('capacity', '>=', $request->capacity)->where('available_rooms', '>', 0)->where('is_active', true);
            });
        }

        $sortBy = $request->input('sort_by', 'created_at');
        $sortOrder = $request->input('sort_order', 'desc');

        $allowedSorts = ['rating_avg', 'created_at', 'name'];
        if (in_array($sortBy, $allowedSorts)) {
            $query->orderBy($sortBy, $sortOrder);
        }

        $hotels = $query->paginate($request->input('per_page', 10));

        return response()->json($hotels);
    }

    public function findById($id)
    {
        $hotel = Hotel::with([
            'images',
            'owner:id,name',
            'rooms.images',
            'reviews.user:id,name',
        ])->where('status', 'approved')
            ->where('id', $id)
            ->firstOrFail();

        return response()->json($hotel);
    }

    public function create(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'address' => 'required|string',
            'city' => 'required|string|max:100',
            'province' => 'required|string|max:100',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ]);

        $hotel = Hotel::create([
            'owner_id' => $request->user()->id,
            'name' => $request->name,
            'description' => $request->description,
            'address' => $request->address,
            'city' => $request->city,
            'province' => $request->province,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'rating_avg' => 0,
            'status' => 'pending',
        ]);

        return response()->json([
            'message' => 'Hotel berhasil di buat, menunggu persetujuan admin',
            'hotel' => $hotel,
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $hotel = Hotel::findOrFail($id);
        $user = $request->user();

        if ($user->role === 'owner' && $hotel->owner_id !== $user->id) {
            return response()->json(['message' => 'Kamu bukan pemilik hotel ini']);
        }

        $request->validate([
            'name' => 'sometimes|string|max:255',
            'description' => 'sometimes|nullable|string',
            'address' => 'sometimes|string',
            'city' => 'sometimes|string|max:100',
            'province' => 'sometimes|string|max:100',
            'latitude' => 'sometimes|numeric|between:-90,90',
            'longitude' => 'sometimes|numeric|between:-180,180',
        ]);

        $hotel->fill($request->only([
            'name', 'description', 'address', 'city', 'province', 'latitude', 'longitude',
        ]));

        $hotel->save();

        return response()->json([
            'message' => 'Hotel berhasil diupdate',
            'hotel' => $hotel,
        ]);
    }

    public function delete(Request $request, $id)
    {
        $hotel = Hotel::findOrFail($id);
        $user = $request->user();

        if ($user->role === 'owner' && $hotel->owner_id !== $user->id) {
            return response()->json(['message' => 'Kamu bukan pemilik hotel ini']);
        }

        $hotel->delete();

        return response()->json(['message' => 'Hotel berhasil dihapus']);
    }

    public function myHotels(Request $request)
    {
        $hotels = Hotel::with(['primaryImage', 'rooms'])
            ->where('owner_id', $request->user()->id)
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return response()->json($hotels);
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:approved,rejected',
            'reason' => 'required_if:status,rejected|nullable|string',
        ]);

        $hotel = Hotel::findOrFail($id);
        $hotel->status = $request->status;

        if($request->status === "rejected") {
            $hotel->rejection_reason = $request->reason;
        }

        $hotel->save();

        return response()->json([
            'message' => 'Status hotel berhasil diupdate',
            'hotel' => $hotel,
        ]);
    }

    public function uploadImage(Request $request, $id) {
        $hotel = Hotel::findOrFail($id);
        $user = $request->user();

        if ($hotel->owner_id !== $user->id) {
            return response()->json(['message'=> 'Bukan hotel milikmu'], 403);
        }

        $request->validate([
            'image' => 'required|image|mimes:jpg,jpeg,png,webp|max:4096',
            'is_primary' => 'required|boolean'
        ]);

        $file = $request->file('image');

        $path = $file->store('hotels', 'public');

        if($request->is_primary) {
            $hotel->images()->update(['is_primary' => false]);
        }

        $image = $hotel->images()->create([
            'image_url' => $path,
            'is_primary' => $request->is_primary
        ]);

        return response()->json([
            'message' => 'foto berhasil diupload',
            'image_url' => asset('storage/' . $image->image_url)
        ]);
    }

    public function deleteImage(Request $request, $id, $imageId) {
        $hotel = Hotel::findOrFail($id);

        if($hotel->owner_id !== $request->user()->id) {
            return response()->json(['message' => 'Bukan hotel milikmu'], 403);
        }

        $image = $hotel->images()->where('id', $imageId)->firstOrFail();

        Storage::disk('public')->delete($image->image_url);

        $wasPrimary = $image->is_primary;
        $image->delete();

        if($wasPrimary) {
            $hotel->images()->first()?->update(['is_primary' => true]);
        }

        return response()->json(['message' => 'Foto berhasil dihapus']);
    }
}
