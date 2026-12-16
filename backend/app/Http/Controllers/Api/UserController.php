<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    private function canManage(Request $request, User $target): bool
    {
        $actor = $request->user();
        return $actor && ($actor->role === 'admin' || (int) $actor->id === (int) $target->id);
    }

    /**
     * Logout user
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logged out successfully',
        ]);
    }

    // ─── CRUD ──────────────────────────────────────────────────────────────

    public function index()
    {
        $users = User::orderByDesc('id')->get();
        return response()->json($users);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email',
            'password' => ['required', Password::min(8)->mixedCase()->numbers()->symbols()],
            'phone'    => 'nullable|string|max:30',
            'role'     => 'nullable|string|in:customer,admin,shop_owner,shop_staff',
        ]);

        $validated['password'] = Hash::make($validated['password']);
        $user = User::create($validated);

        return response()->json($user, 201);
    }

    public function show(User $user)
    {
        return response()->json($user);
    }

    public function update(Request $request, User $user)
    {
        if (!$this->canManage($request, $user)) {
            return response()->json(['message' => 'Unauthorized to update this user.'], 403);
        }

        $isAdmin = $request->user()->role === 'admin';

        $data = $request->validate([
            'name'        => 'sometimes|required|string|max:255',
            'phone'       => 'nullable|string|max:30',
            'job_title'   => 'nullable|string|max:255',
            'bio'         => 'nullable|string|max:1000',
            'password'    => 'nullable|string|min:8',
            'role'        => $isAdmin ? 'sometimes|nullable|string|in:customer,admin,shop_owner,shop_staff' : 'sometimes|nullable|string|max:50',
            'is_verified' => 'sometimes|boolean',
            'is_blocked'  => 'sometimes|boolean',
        ]);

        // Only admins may change roles or verification; users cannot promote themselves.
        if (!$isAdmin) {
            unset($data['role'], $data['is_verified'], $data['is_blocked']);
        } elseif (!empty($data['is_blocked']) && (int) $request->user()->id === (int) $user->id) {
            return response()->json(['message' => 'You cannot block your own account.'], 422);
        } elseif (array_key_exists('role', $data) && $data['role'] === null) {
            unset($data['role']);
        }

        if (isset($data['password']) && $data['password'] !== '') {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $user->update($data);

        // A blocked user is signed out of every device immediately.
        if (!empty($data['is_blocked'])) {
            $user->tokens()->delete();
        }

        return response()->json($user->fresh());
    }

    public function destroy(User $user)
    {
        if ($user->img_url) {
            $storagePath = preg_replace('/^storage\//', '', $user->img_url);
            if ($storagePath) {
                Storage::disk('public')->delete($storagePath);
            }
        }

        $user->delete();
        return response()->json(['message' => 'User deleted successfully']);
    }

    public function uploadAvatar(Request $request, User $user)
    {
        if (!$this->canManage($request, $user)) {
            return response()->json(['message' => 'Unauthorized to change this avatar.'], 403);
        }

        $validated = $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
        ]);

        if ($user->img_url) {
            $oldPath = preg_replace('/^storage\//', '', $user->img_url);
            if ($oldPath) {
                Storage::disk('public')->delete($oldPath);
            }
        }

        $storedPath = $validated['avatar']->store('avatars', 'public');
        $user->update([
            'img_url' => $storedPath,
        ]);

        return response()->json([
            'message' => 'Avatar uploaded successfully',
            'user' => $user->fresh(),
        ]);
    }

    public function removeAvatar(Request $request, User $user)
    {
        if (!$this->canManage($request, $user)) {
            return response()->json(['message' => 'Unauthorized to change this avatar.'], 403);
        }

        if ($user->img_url) {
            $oldPath = preg_replace('/^storage\//', '', $user->img_url);
            if ($oldPath) {
                Storage::disk('public')->delete($oldPath);
            }
        }

        if ($user->profile_picture) {
            Storage::disk('public')->delete($user->profile_picture);
        }

        $user->update(['img_url' => null, 'profile_picture' => null]);

        return response()->json([
            'message' => 'Avatar removed successfully',
            'user' => $user->fresh(),
        ]);
    }

    // ─── Settings: Update Profile ───────────────────────────────────────────

    public function updateProfile(Request $request, $id = null)
    {
        // Use authenticated user if no ID provided, otherwise verify ownership
        $authenticatedUser = $request->user();
        
        // If ID is provided, ensure it matches the authenticated user
        if ($id && $id != $authenticatedUser->id) {
            return response()->json(['message' => 'Unauthorized to update this profile'], 403);
        }
        
        $user = $authenticatedUser;

        // Use the authenticated user's ID for validation
        $userId = $authenticatedUser->id;
        
        $validationRules = [
            'name'            => 'sometimes|required|string|max:255',
            'email'           => 'sometimes|required|email|unique:users,email,' . $userId,
            'phone'           => 'nullable|string|max:30',
            'job_title'       => 'nullable|string|max:255',
            'bio'             => 'nullable|string|max:1000',
            'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
        ];

        $validated = $request->validate($validationRules);

        // Handle file upload - store in profile_picture column
        
        if ($request->hasFile('profile_picture')) {
            try {
                // Validate the file manually to get better error messages
                $file = $request->file('profile_picture');
                
                if (!$file->isValid()) {
                    throw new \Exception('Uploaded file is not valid');
                }
                
                // Remove old file from storage
                if ($user->profile_picture) {
                    Storage::disk('public')->delete($user->profile_picture);
                }
                $path = $file->store('profile_pictures', 'public');
                $validated['profile_picture'] = $path;
            } catch (\Exception $e) {
                \Log::error('Profile picture upload error: ' . $e->getMessage());
                throw new \Exception('Failed to upload profile picture: ' . $e->getMessage());
            }
        }

        $user->update($validated);

        $updatedUser = $user->fresh();
        
        return response()->json([
            'message' => 'Profile updated successfully',
            'user'    => [
                'id' => $updatedUser->id,
                'name' => $updatedUser->name,
                'email' => $updatedUser->email,
                'phone' => $updatedUser->phone,
                'role' => $updatedUser->role,
                'job_title' => $updatedUser->job_title,
                'bio' => $updatedUser->bio,
                'is_verified' => $updatedUser->is_verified,
                'profile_picture' => $updatedUser->profile_picture,
                'avatar_url' => $updatedUser->avatar_url,
                'last_login' => User::hasLastLoginColumn() ? $updatedUser->last_login : null,
                'created_at' => $updatedUser->created_at,
                'updated_at' => $updatedUser->updated_at,
            ],
        ]);
    }

    // ─── Settings: Change Password ──────────────────────────────────────────

    public function changePassword(Request $request, $id = null)
    {
        // Use authenticated user if no ID provided, otherwise verify ownership
        $authenticatedUser = $request->user();
        
        // If ID is provided, ensure it matches the authenticated user
        if ($id && $id != $authenticatedUser->id) {
            return response()->json(['message' => 'Unauthorized to change this password'], 403);
        }
        
        $user = $authenticatedUser;

        $request->validate([
            'current_password'          => 'required|string',
            'new_password'              => [
                'required',
                'confirmed',
                Password::min(8)
                    ->mixedCase()   // uppercase + lowercase
                    ->numbers()     // at least one digit
                    ->symbols(),    // at least one special character
            ],
        ]);

        // Verify the current password
        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'message' => 'Current password is incorrect',
            ], 422);
        }

        // Prevent reusing the same password
        if (Hash::check($request->new_password, $user->password)) {
            return response()->json([
                'message' => 'New password must be different from the current password',
            ], 422);
        }

        $user->update([
            'password' => Hash::make($request->new_password),
        ]);

        return response()->json([
            'message' => 'Password changed successfully',
        ]);
    }
}
