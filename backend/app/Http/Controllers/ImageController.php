<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageController extends Controller
{
    /**
     * Upload an image
     */
    public function upload(Request $request)
    {
        try {
            $request->validate([
                'image' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:5120', // 5MB max
                'folder' => 'string|nullable', // optional folder name
            ]);

            $folder = $request->input('folder', 'images');
            $image = $request->file('image');
            
            // Get original filename and replace spaces with underscores
            $originalName = pathinfo($image->getClientOriginalName(), PATHINFO_FILENAME);
            $originalName = str_replace(' ', '_', $originalName);
            $extension = $image->getClientOriginalExtension();
            
            // Generate unique filename with original name: timestamp_originalname.ext
            $filename = time() . '_' . $originalName . '.' . $extension;
            
            // Store in storage/app/public/{folder}
            $path = $image->storeAs($folder, $filename, 'public');
            
            // Generate public URL
            $url = Storage::url($path);
            
            return response()->json([
                'message' => 'Image uploaded successfully',
                'path' => $path,
                'url' => $url,
                'filename' => $filename,
            ], 200);
            
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Delete an image
     */
    public function delete(Request $request)
    {
        try {
            $request->validate([
                'path' => 'required|string',
            ]);

            $path = $request->input('path');
            
            if (Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
                return response()->json(['message' => 'Image deleted successfully'], 200);
            }
            
            return response()->json(['error' => 'Image not found'], 404);
            
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Get image URL
     */
    public function getUrl(Request $request)
    {
        try {
            $request->validate([
                'path' => 'required|string',
            ]);

            $path = $request->input('path');
            
            if (Storage::disk('public')->exists($path)) {
                $url = Storage::url($path);
                return response()->json(['url' => $url], 200);
            }
            
            return response()->json(['error' => 'Image not found'], 404);
            
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }
}
