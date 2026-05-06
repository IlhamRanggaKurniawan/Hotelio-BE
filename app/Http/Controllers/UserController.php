<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function findMe(Request $request)
    {
        return response()->json($request->user());
    }

    public function updateMe(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'name' => 'sometimes|string|max:255',
            'phone' => 'sometimes|nullable|string|max:20',
            'email' => 'sometimes|email|unique:users,email,' . $user->id,
            'password' => 'sometimes|string|min:8|confirmed',
        ]);

        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }

        $user->fill($request->only(['name','email', 'phone']));
        $user->save();

        return response()->json([
            'message' => 'Profil berhasil diupdate',
            'user' => $user,
        ]);
    }

    public function findById(Request $request, $id)
    {
        $user = User::findOrFail($id);

        return response()->json($user);
    }

    public function adminUpdate(Request $request, $id) {
        $user = User::findOrFail($id);

        $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|unique:users,email,' . $user->id,
            'phone' => 'sometimes|nullable|string|max:20',
            'password' => 'sometimes|string|min:8',
            'role' => 'sometimes|in:customer,owner,admin'
        ]);

        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }

        $user->fill($request->only(['name', 'email', 'phone', 'role']));
        $user->save();

        return response()->json([
            'message' => 'User berhasil diupdate',
            'user' => $user
        ]);
    }

    public function toggleActive(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $user->is_activate = !$user->is_activate;
        $user->save();

        $status = $user->is_activate ? 'diaktifkan' : 'dinonaktifkan';

        return response()->json([
            'message' => "User berhasil {$status}",
            'user' => $user
        ]);
    }
}
