<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    /** ----------------------------------------------------------------
     *  GET ALL ORDERS
     *  ----------------------------------------------------------------
     */
    public function get_all_orders()
    {
        try {
            $orders = DB::table('orders')->get();
            return response()->json($orders, 200);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    /** ----------------------------------------------------------------
     *  GET ORDERS (ALL OR BY USER)
     *  ----------------------------------------------------------------
     */
    public function get_orders(int $user_id = null)
    {
        try {
            $orders = DB::table('orders')
                ->when($user_id, fn ($q) => $q->where('user_id', $user_id))
                ->get();

            return response()->json($orders, 200);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    /** ----------------------------------------------------------------
     *  GET SINGLE ORDER + ITEMS
     *  ----------------------------------------------------------------
     */
    public function get_order(int $order_id)
    {
        try {
            $order = DB::table('orders')->where('id', $order_id)->first();
            if (!$order) return response()->json(['error' => 'Order not found'], 404);

            $items = DB::table('order_items')->where('order_id', $order_id)->get();

            return response()->json([
                'order' => $order,
                'items' => $items
            ], 200);

        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    /** ----------------------------------------------------------------
     *  CREATE ORDER
     *  ----------------------------------------------------------------
     */
    public function create_order(Request $request)
    {
        try {
            DB::beginTransaction();

            $orderData = $request->input('order');
            if (!$orderData || !isset($orderData['user_id'])) {
                return response()->json(['error' => 'User ID and order data are required'], 400);
            }

            $userId = $orderData['user_id'];

            // GET CART ITEMS
            $cartItems = DB::table('cart_items')
                ->join('carts', 'cart_items.cart_id', '=', 'carts.id')
                ->join('products', 'cart_items.product_id', '=', 'products.id')
                ->where('carts.user_id', $userId)
                ->select('cart_items.*','products.name','products.image','products.category','products.price')
                ->get();

            if ($cartItems->isEmpty()) {
                DB::rollBack();
                return response()->json(['error' => 'Cart is empty'], 400);
            }

            // CALCULATE TOTAL
            $totalAmount = $cartItems->sum(fn($i)=>$i->quantity*$i->price);

            // INSERT ORDER
            $orderId = DB::table('orders')->insertGetId([
                'user_id' => $userId,
                'order_number' => 'ORD-' . strtoupper(uniqid()),
                'full_name' => $orderData['full_name'],
                'student_id' => $orderData['student_id'],
                'email' => $orderData['email'],
                'phone' => $orderData['phone'],
                'pickup_date' => $orderData['pickup_date'],
                'pickup_time' => $orderData['pickup_time'],
                'special_instructions' => $orderData['special_instructions'] ?? null,
                'total_amount' => $totalAmount,
                'status' => $orderData['status'] ?? 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // INSERT ORDER ITEMS AND UPDATE STOCK
            foreach ($cartItems as $item) {
                // Get current product data
                $product = DB::table('products')->where('id', $item->product_id)->first();
                
                if (!$product) {
                    DB::rollBack();
                    return response()->json(['error' => "Product {$item->name} not found"], 400);
                }

                $isReservation = false;
                $availableStock = 0;

                // Check if product uses size-based inventory
                if ($item->selected_size) {
                    // Parse sizes JSON
                    $sizes = json_decode($product->sizes, true) ?? [];
                    
                    if (isset($sizes[$item->selected_size])) {
                        $availableStock = (int) $sizes[$item->selected_size];
                        
                        // Check if stock is sufficient
                        if ($item->quantity > $availableStock) {
                            $isReservation = true;
                        } else {
                            // Deduct stock from specific size
                            $sizes[$item->selected_size] = max(0, $availableStock - $item->quantity);
                            
                            // Update product sizes JSON
                            DB::table('products')
                                ->where('id', $item->product_id)
                                ->update([
                                    'sizes' => json_encode($sizes),
                                    'updated_at' => now()
                                ]);
                        }
                    } else {
                        // Size not found in product
                        $isReservation = true;
                    }
                } else {
                    // Global quantity
                    $availableStock = (int) $product->quantity;
                    
                    // Check if stock is sufficient
                    if ($item->quantity > $availableStock) {
                        $isReservation = true;
                    } else {
                        // Deduct from global quantity
                        $newQuantity = max(0, $availableStock - $item->quantity);
                        
                        DB::table('products')
                            ->where('id', $item->product_id)
                            ->update([
                                'quantity' => $newQuantity,
                                'updated_at' => now()
                            ]);
                    }
                }

                // Insert order item
                DB::table('order_items')->insert([
                    'order_id' => $orderId,
                    'product_id' => $item->product_id,
                    'name' => $item->name,
                    'image' => $item->image,
                    'quantity' => $item->quantity,
                    'selected_size' => $item->selected_size,
                    'category' => $item->category,
                    'subtotal' => $item->quantity*$item->price,
                    'is_reservation' => $isReservation,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            }

            // CLEAR CART
            DB::table('cart_items')
                ->whereIn('cart_id', fn($q)=> $q->select('id')->from('carts')->where('user_id',$userId))
                ->delete();

            // FETCH ORDER + ITEMS FOR HISTORY
            $order = DB::table('orders')->where('id',$orderId)->first();
            $items = DB::table('order_items')->where('order_id',$orderId)->get();

            // INSERT HISTORY
            DB::table('order_history')->insert([
                'order_id' => $orderId,
                'action' => 'created_order',
                'old_data' => null,
                'new_data' => json_encode([
                    'order' => $order,
                    'items' => $items
                ]),
                'note' => 'Order created',
                'created_at' => now()
            ]);

            DB::commit();

            return response()->json([
                'message' => 'Order created successfully',
                'order' => $order,
                'items' => $items
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    /** ----------------------------------------------------------------
     *  UPDATE ORDER
     *  ----------------------------------------------------------------
     */
    public function update_order_details(Request $request, int $order_id)
    {
        try {
            $order = DB::table('orders')->find($order_id);
            if (!$order) return response()->json(['error'=>'Order not found'],404);

            $updateData = [];
            $changed = [];
            foreach(['status','pickup_date','pickup_time'] as $f){
                if($request->has($f)){
                    $updateData[$f] = $request->input($f);
                    $changed[] = $f;
                }
            }
            if(!$updateData) return response()->json(['error'=>'No fields to update'],400);

            // FETCH OLD ITEMS
            $oldItems = DB::table('order_items')->where('order_id',$order_id)->get();
            $oldData = [
                'order' => (array) $order,
                'items' => $oldItems
            ];

            // UPDATE ORDER
            DB::table('orders')->where('id',$order_id)->update($updateData);

            // FETCH NEW ITEMS
            $newOrder = DB::table('orders')->find($order_id);
            $newItems = DB::table('order_items')->where('order_id',$order_id)->get();
            $newData = [
                'order' => (array) $newOrder,
                'items' => $newItems
            ];

            // INSERT HISTORY
            DB::table('order_history')->insert([
                'order_id' => $order_id,
                'action' => 'updated_order',
                'old_data' => json_encode($oldData),
                'new_data' => json_encode($newData),
                'note' => 'Updated fields: '.implode(', ',$changed),
                'created_at' => now()
            ]);

            return response()->json([
                'message' => 'Order updated successfully',
                'order' => $newOrder
            ], 200);

        } catch (\Exception $e) {
            return response()->json(['error'=>$e->getMessage()],400);
        }
    }

    /** ----------------------------------------------------------------
     *  DELETE ORDER
     *  ----------------------------------------------------------------
     */
    public function delete_order(int $order_id)
    {
        try {
            DB::beginTransaction();

            $order = DB::table('orders')->find($order_id);
            if(!$order) {
                DB::rollBack();
                return response()->json(['error'=>'Order not found'],404);
            }

            $items = DB::table('order_items')->where('order_id',$order_id)->get();

            // INSERT HISTORY (capture order + items before deletion)
            DB::table('order_history')->insert([
                'order_id' => $order_id,
                'action' => 'deleted_order',
                'old_data' => json_encode([
                    'order' => $order,
                    'items' => $items
                ]),
                'new_data' => null,
                'note' => 'Order deleted',
                'created_at' => now()
            ]);

            // Delete order items first to satisfy foreign key constraint
            DB::table('order_items')->where('order_id', $order_id)->delete();

            // Now delete the order
            DB::table('orders')->where('id',$order_id)->delete();

            DB::commit();

            return response()->json(['message'=>'Order deleted successfully'],200);

        } catch (\Exception $e) {
            return response()->json(['error'=>$e->getMessage()],400);
        }
    }

    
    public function get_order_histories(){
        $orderHistories = DB::table('order_history')->get();
        return response()->json($orderHistories);
    }
}