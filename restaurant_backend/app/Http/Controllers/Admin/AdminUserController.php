<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class AdminUserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::with('profile');
        
        // Search by name or email
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('email', 'like', "%{$search}%")
                  ->orWhereHas('profile', function($profileQuery) use ($search) {
                      $profileQuery->where('name', 'like', "%{$search}%");
                  });
            });
        }
        
        // Filter by role
        if ($request->has('role')) {
            $query->where('role', $request->role);
        }
        
        // Filter by verification status
        if ($request->has('verified')) {
            if ($request->verified === 'true') {
                $query->whereNotNull('email_verified_at');
            } else {
                $query->whereNull('email_verified_at');
            }
        }
        
        $users = $query->paginate($request->get('per_page', 15));
        
        return response()->json($users);
    }
    
    public function show($id)
    {
        $user = User::with('profile')->findOrFail($id);
        return response()->json($user);
    }
    
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'role' => 'required|in:user,admin',
            'auto_verify' => 'sometimes|boolean', // Optional: auto-verify email
        ]);
        
        // Create user
        $user = User::create([
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role,
            'email_verified_at' => $request->get('auto_verify', false) ? Carbon::now() : null,
        ]);
        
        // Create profile
        $user->profile()->create([
            'name' => $request->name,
        ]);
        
        return response()->json([
            'message' => 'User created successfully.',
            'user' => $user->load('profile')
        ], 201);
    }
    
    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);
        
        $request->validate([
            'role' => 'sometimes|in:user,admin',
            'email_verified_at' => 'sometimes|nullable|date',
        ]);
        
        if ($request->has('role')) {
            $user->role = $request->role;
        }
        
        if ($request->has('email_verified_at')) {
            $user->email_verified_at = $request->email_verified_at;
        }
        
        $user->save();
        
        return response()->json($user->load('profile'));
    }
    
    public function destroy($id)
    {
        $user = User::findOrFail($id);
        
        // Prevent admin from deleting themselves
        if ($user->id === auth()->id()) {
            return response()->json(['message' => 'Cannot delete your own account.'], 422);
        }
        
        $user->delete();
        
        return response()->json(['message' => 'User deleted successfully.']);
    }
}
