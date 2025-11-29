<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    public function get_products(){
        $products = DB::table('products')->get();
        return response()->json($products);
    }

    public function get_product(int $product_id){
        $product = DB::table('products')->where('id', $product_id)->first();
        return response()->json($product);
    }

    public function create_update_product(Request $request, $product_id = null)
    {
        try {
            $data = $request->all();
            if ($product_id) {
                // Update existing product
                $product = DB::table('products')->where('id', $product_id)->first();
                if (!$product) {
                    return response()->json(['error' => 'Product not found'], 404);
                }

                // Check if quantity or size actually changed (restock)
                $quantityChanged = isset($data['quantity']) && $product->quantity != $data['quantity'];
                $sizeChanged = isset($data['size']) && $product->size != $data['size'];
                $isRestock = $quantityChanged || $sizeChanged;
                $action = $isRestock ? 'restock_product' : 'update_product';

                // Log to product history
                DB::table('product_history')->insert([
                    'product_id' => $product_id,
                    'action' => $action,
                    'old_value' => json_encode($product),
                    'new_value' => json_encode($data),
                    'created_at' => now()
                ]);

                DB::table('products')->where('id', $product_id)->update($data);
                $updated = DB::table('products')->where('id', $product_id)->first();
                return response()->json(['message' => 'Product updated', 'product' => $updated], 200);
            } else {
                // Create new product
                $newId = DB::table('products')->insertGetId($data);
                $created = DB::table('products')->where('id', $newId)->first();

                // Log to product history
                DB::table('product_history')->insert([
                    'product_id' => $newId,
                    'action' => 'create_product',
                    'old_value' => null,
                    'new_value' => json_encode($created),
                    'created_at' => now()
                ]);

                return response()->json(['message' => 'Product created', 'product' => $created], 200);
            }
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function delete_product(int $product_id){
        try {
            // Get product before deletion for history
            $product = DB::table('products')->where('id', $product_id)->first();
            if (!$product) {
                return response()->json(['error' => 'Product not found'], 404);
            }

            // Log to product history
            DB::table('product_history')->insert([
                'product_id' => $product_id,
                'action' => 'delete_product',
                'old_value' => json_encode($product),
                'new_value' => null,
                'created_at' => now()
            ]);

            $deleted = DB::table('products')->where('id', $product_id)->delete();
            if($deleted){
                return response()->json(['message' => 'Product deleted'], 200);
            } else {
                return response()->json(['error' => 'Product not found'], 404);
            }
        } catch (\Exception $e) {
            // Check for foreign key constraint violation (SQLSTATE[23000])
            if (str_contains($e->getMessage(), 'SQLSTATE[23000]')) {
                return response()->json(['error' => 'Cannot delete product because it is being used.'], 400);
            }
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }


    public function get_product_histories(){
        $productHistories = DB::table('product_history')->get();
        return response()->json($productHistories);
    }
}