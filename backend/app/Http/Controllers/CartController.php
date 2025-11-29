<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;


class CartController extends Controller
{
    public function get_cart_items(int $user_id = null)
    {
        try {
            if ($user_id) {
                // Get cart items for a specific user
                $cart = DB::table('carts')->where('user_id', $user_id)->first();
                if (!$cart) {
                    return response()->json(['cart_id' => null, 'cart_items' => []], 200);
                }
                $cartItems = DB::table('cart_items')
                    ->where('cart_id', $cart->id)
                    ->get();
                return response()->json([
                    'cart_id' => $cart->id,
                    'cart_items' => $cartItems
                ], 200);
            } else {
                // Get all cart items
                $cartItems = DB::table('cart_items')->get();
                return response()->json(['cart_items' => $cartItems], 200);
            }
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function create_update_cart_item(Request $request, $cart_item_id = null)
    {
        try {
            $data = $request->all();
            
            if ($cart_item_id) {
                // Update existing cart item
                $cartItem = DB::table('cart_items')->where('id', $cart_item_id)->first();
                if (!$cartItem) {
                    return response()->json(['error' => 'Cart item not found'], 404);
                }
                DB::table('cart_items')->where('id', $cart_item_id)->update($data);
                $updated = DB::table('cart_items')->where('id', $cart_item_id)->first();
                return response()->json(['message' => 'Cart item updated', 'cart_item' => $updated], 200);
            } else {
                    // Check if cart item with same cart_id and product_id exists
                    $existing = DB::table('cart_items')
                        ->where('cart_id', $data['cart_id'])
                        ->where('product_id', $data['product_id'])
                        ->where('selected_size', $data['selected_size'])
                        ->first();
                    if ($existing) {
                        // Add quantity to existing cart item
                        $newQuantity = $existing->quantity + $data['quantity'];
                        DB::table('cart_items')->where('id', $existing->id)->update(['quantity' => $newQuantity]);
                        $updated = DB::table('cart_items')->where('id', $existing->id)->first();
                        return response()->json(['message' => 'Cart item quantity updated', 'cart_item' => $updated], 200);
                    } else {
                        // Create new cart item
                        $newId = DB::table('cart_items')->insertGetId($data);
                        $created = DB::table('cart_items')->where('id', $newId)->first();
                        return response()->json(['message' => 'Cart item created', 'cart_item' => $created], 200);
                    }
            }
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function delete_cart_item(int $cart_item_id)
    {
        try {
            $deleted = DB::table('cart_items')->where('id', $cart_item_id)->delete();
            if ($deleted) {
                return response()->json(['message' => 'Cart item deleted'], 200);
            } else {
                return response()->json(['error' => 'Cart item not found'], 404);
            }
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }
}