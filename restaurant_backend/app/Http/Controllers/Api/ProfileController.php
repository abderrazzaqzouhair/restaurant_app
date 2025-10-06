<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProfileController extends Controller
{
    public function show()
    {
        $profile = Auth::user()->profile;
        return response()->json($profile);
    }

    public function store(Request $request)
    {
        if (Auth::user()->profile) {
            return response()->json([
                'message' => 'Profile already exists for this user.'
            ], 409);
        }

        $request->validate([
            'name' => 'required|string|max:100',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:255',
            'avatar' => 'nullable|string|max:255',
        ]);

        $profile = Auth::user()->profile()->create($request->only(['name','phone','address','avatar']));
        return response()->json($profile, 201);
    }

    public function update(Request $request)
    {
        $allowedFields = ['name','phone','address','email','password','avatar'];
        if (!$request->hasAny($allowedFields)) {
            return response()->json([
                'message' => 'No valid fields provided for update.',
                'allowed_fields' => $allowedFields,
            ], 422);
        }

        $request->validate([
            'name' => 'sometimes|string|max:100',
            'phone' => 'sometimes|string|max:20',
            'address' => 'sometimes|string|max:255',
            'avatar' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|unique:users,email,' . Auth::id(),
            'password' => 'nullable|string|min:6',
        ]);

        $user = Auth::user();

        if ($request->has('email')) $user->email = $request->email;
        if ($request->has('password')) $user->password = bcrypt($request->password);
        $user->save();

        $profile = $user->profile;
        $profile->update($request->only(['name','phone','address','avatar']));

        return response()->json($profile);
    }

    public function destroy()
    {
        $user = Auth::user();
        $user->delete();
        return response()->json(['message' => 'Profile deleted']);
    }
}

