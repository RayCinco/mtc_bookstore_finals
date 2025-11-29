<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ContactController extends Controller
{
    /**
     * List all contact messages (most recent first)
     */
    public function get_all_messages()
    {
        try {
            $messages = DB::table('contact_messages')
                ->orderBy('created_at', 'desc')
                ->get();

            return response()->json($messages, 200);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Create a new contact message
     */
    public function create_message(Request $request)
    {
        try {
            $data = $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|email|max:255',
                'subject' => 'required|string|max:500',
                'message' => 'required|string',
                'user_id' => 'nullable|integer|exists:users,id',
            ]);

            $id = DB::table('contact_messages')->insertGetId([
                'name' => $data['name'],
                'email' => $data['email'],
                'subject' => $data['subject'],
                'message' => $data['message'],
                'user_id' => $data['user_id'] ?? null,
                'status' => 'unread',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $message = DB::table('contact_messages')->where('id', $id)->first();

            return response()->json(['message' => 'Message created', 'data' => $message], 201);
        } catch (\Illuminate\Validation\ValidationException $ve) {
            return response()->json(['error' => $ve->errors()], 422);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Delete a contact message by id
     */
    public function delete_message(int $message_id)
    {
        try {
            $exists = DB::table('contact_messages')->where('id', $message_id)->exists();
            if (! $exists) {
                return response()->json(['error' => 'Message not found'], 404);
            }

            DB::table('contact_messages')->where('id', $message_id)->delete();

            return response()->json(['message' => 'Message deleted'], 200);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Get messages, optionally filtered by user id.
     * If $user_id is provided, return messages for that user only.
     */
    public function get_messages(int $user_id = null)
    {
        try {
            $query = DB::table('contact_messages')->orderBy('created_at', 'desc');

            if (!is_null($user_id)) {
                $query->where('user_id', $user_id);
            }

            $messages = $query->get();

            return response()->json($messages, 200);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }




    
}
