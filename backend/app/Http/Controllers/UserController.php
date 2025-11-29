<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class UserController extends Controller
{
    public function signup(Request $request)
    {
        try {
            $data = $request->all();
            
            // Check if email already exists
            $existingUser = DB::table('users')->where('email', $data['email'])->first();
            if ($existingUser) {
                return response()->json(['error' => 'Email already exists'], 400);
            }
            
            // Hash the password
            $data['password'] = Hash::make($data['password']);
            
            // Create the user
            $userId = DB::table('users')->insertGetId($data);
            $user = DB::table('users')->where('id', $userId)->first();
            
            // Create a cart for the user
            DB::table('carts')->insert([
                'user_id' => $userId,
                'session_id' => null,
                'created_at' => now(),
                'updated_at' => now()
            ]);
            
            // Remove password from response
            unset($user->password);
            
            return response()->json(['message' => 'User created successfully', 'user' => $user], 201);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }
    
    public function login(Request $request)
    {
        try {
            $email = $request->input('email');
            $password = $request->input('password');
            
            // Find user by email
            $user = DB::table('users')->where('email', $email)->first();
            
            if (!$user || !Hash::check($password, $user->password)) {
                return response()->json(['error' => 'Invalid credentials'], 401);
            }
            
            // Remove password from response
            unset($user->password);
            
            return response()->json(['message' => 'Login successful', 'user' => $user], 200);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }


    public function staff_login(Request $request)
    {
        try {
            $email = $request->input('email');
            $password = $request->input('password');
            
            // Find user by email
            $user = DB::table('users')->where('email', $email)->first();
            
            if (!$user || !in_array($user->role, ['admin', 'staff']) || !Hash::check($password, $user->password)) {
                return response()->json(['error' => 'Invalid credentials or insufficient permissions'], 401);
            }
            
            // Remove password from response
            unset($user->password);
            
            return response()->json(['message' => 'Login successful', 'user' => $user], 200);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }
    
    public function get_users()
    {
        try {
            $users = DB::table('users')->select('id', 'name', 'email', 'student_id', 'phone', 'role', 'is_active', 'created_at')->get();
            return response()->json($users, 200);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }
    
    public function get_user(int $user_id)
    {
        try {
            $user = DB::table('users')->where('id', $user_id)->select('id', 'name', 'email', 'student_id', 'phone','avatar', 'role', 'is_active', 'created_at')->first();
            if (!$user) {
                return response()->json(['error' => 'User not found'], 404);
            }
            return response()->json($user, 200);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }


    public function update_user_role(Request $request, int $user_id)
    {
        try {
            $role = $request->input('role');
            if (!$role) {
                return response()->json(['error' => 'Role is required'], 400);
            }
            $user = DB::table('users')->where('id', $user_id)->first();
            if (!$user) {
                return response()->json(['error' => 'User not found'], 404);
            }
            DB::table('users')->where('id', $user_id)->update(['role' => $role]);
            $updated = DB::table('users')->where('id', $user_id)->first();
            unset($updated->password);
            return response()->json(['message' => 'User role updated', 'user' => $updated], 200);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function get_user_staffs()
    {
        try {
            $staffs = DB::table('users')
                ->whereIn('role', ['staff', 'admin'])
                ->select('id', 'name', 'email', 'student_id', 'phone', 'role', 'is_active', 'created_at')
                ->get();
            return response()->json($staffs, 200);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function update_avatar(Request $request)
    {
        try {
            $request->validate([
                'avatar' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:5120', // 5MB max
                'user_id' => 'required|integer',
            ]);

            $userId = $request->input('user_id');
            $user = DB::table('users')->where('id', $userId)->first();
            
            if (!$user) {
                return response()->json(['error' => 'User not found'], 404);
            }

            // Delete old avatar if exists
            if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
                Storage::disk('public')->delete($user->avatar);
            }

            // Upload new avatar to avatars folder
            $avatar = $request->file('avatar');
            $originalName = pathinfo($avatar->getClientOriginalName(), PATHINFO_FILENAME);
            $originalName = str_replace(' ', '_', $originalName);
            $extension = $avatar->getClientOriginalExtension();
            $filename = time() . '_' . $originalName . '.' . $extension;
            
            $path = $avatar->storeAs('avatars', $filename, 'public');
            
            // Update user avatar in database
            DB::table('users')->where('id', $userId)->update(['avatar' => $path]);
            
            // Get updated user
            $updatedUser = DB::table('users')->where('id', $userId)->first();
            unset($updatedUser->password);
            
            // Generate public URL
            $url = Storage::url($path);
            
            return response()->json([
                'message' => 'Avatar updated successfully',
                'avatar' => $path,
                'url' => $url,
                'user' => $updatedUser
            ], 200);
            
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }


    public function get_customers()
    {
        try {
            $customers = DB::table('users')
                ->where('role', 'customer')
                ->select('id', 'name', 'email', 'student_id', 'phone', 'role', 'is_active', 'created_at')
                ->get();
            return response()->json($customers, 200);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }


    public function delete_user(int $user_id)
    {
        try {
            DB::beginTransaction();

            $user = DB::table('users')->where('id', $user_id)->first();
            if (!$user) {
                DB::rollBack();
                return response()->json(['error' => 'User not found'], 404);
            }

            // Delete avatar if exists
            if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
                Storage::disk('public')->delete($user->avatar);
            }

            // Delete cart items for user's carts
            DB::table('cart_items')
                ->whereIn('cart_id', function ($q) use ($user_id) {
                    $q->select('id')->from('carts')->where('user_id', $user_id);
                })
                ->delete();

            // Delete carts for user
            DB::table('carts')->where('user_id', $user_id)->delete();

            // Delete order items and orders for user
            $orderIds = DB::table('orders')->where('user_id', $user_id)->pluck('id')->toArray();
            if (!empty($orderIds)) {
                DB::table('order_items')->whereIn('order_id', $orderIds)->delete();
                DB::table('orders')->whereIn('id', $orderIds)->delete();
            }

            // Finally delete the user
            DB::table('users')->where('id', $user_id)->delete();

            DB::commit();
            return response()->json(['message' => 'User and related data deleted'], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }
}
