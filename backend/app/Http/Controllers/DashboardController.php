<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;   // for DB::table()
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function dashboardData()
    {
        $year = Carbon::now()->year;

        /* -----------------------------------------------------------
         * 1. SUMMARY CARDS (Total Orders, Revenue, Products, Low Stock)
         * ---------------------------------------------------------*/
        // Total orders from orders table
        $totalOrders = DB::table('orders')->count();

        // Total revenue from completed orders in order_history
        $completedOrderHistories = DB::table('order_history')
            ->where('action', 'updated_order')
            ->get();

        $totalRevenue = 0;
        $monthlyRevenueData = [];
        $completedOrderIds = [];

        foreach ($completedOrderHistories as $history) {
            $oldData = json_decode($history->old_data, true);
            $newData = json_decode($history->new_data, true);
            
            // Check if status changed to 'completed'
            $oldStatus = $oldData['order']['status'] ?? null;
            $newStatus = $newData['order']['status'] ?? null;
            
            if ($newStatus === 'completed' && $oldStatus !== 'completed') {
                $amount = (float) ($newData['order']['total_amount'] ?? 0);
                $totalRevenue += $amount;
                $completedOrderIds[] = $history->order_id;
                
                // Track monthly revenue by created_at date of history
                $date = Carbon::parse($history->created_at);
                if ($date->year == $year) {
                    $month = $date->month;
                    if (!isset($monthlyRevenueData[$month])) {
                        $monthlyRevenueData[$month] = 0;
                    }
                    $monthlyRevenueData[$month] += $amount;
                }
            }
        }

        $totalProducts = DB::table('products')->count();
        $lowStockCount = DB::table('products')->where('quantity', '<', 5)->count();


        /* -----------------------------------------------------------
         * 2. MONTHLY REVENUE (Jan - Dec, fills missing months with 0)
         * ---------------------------------------------------------*/
        $monthlyRevenue = [];
        for ($i = 1; $i <= 12; $i++) {
            $monthlyRevenue[] = [
                'month' => $i,
                'month_name' => Carbon::create()->month($i)->format('M'),
                'total' => (float) ($monthlyRevenueData[$i] ?? 0)
            ];
        }


        /* -----------------------------------------------------------
         * 3. ORDER STATUS BREAKDOWN (Pie Chart)
         * ---------------------------------------------------------*/
        $orderStatus = DB::table('orders')
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->get();


        /* -----------------------------------------------------------
         * 4. TOP SELLING PRODUCTS (from completed orders in order_history)
         * ---------------------------------------------------------*/
        $productSales = [];
        
        // Get all completed order histories
        foreach ($completedOrderHistories as $history) {
            $oldData = json_decode($history->old_data, true);
            $newData = json_decode($history->new_data, true);
            
            $oldStatus = $oldData['order']['status'] ?? null;
            $newStatus = $newData['order']['status'] ?? null;
            
            // Only count items when order was completed
            if ($newStatus === 'completed' && $oldStatus !== 'completed') {
                $items = $newData['items'] ?? [];
                
                foreach ($items as $item) {
                    $productId = $item['product_id'];
                    $quantity = (int) ($item['quantity'] ?? 0);
                    
                    if (!isset($productSales[$productId])) {
                        $productSales[$productId] = [
                            'product_id' => $productId,
                            'name' => $item['name'] ?? 'Unknown',
                            'category' => $item['category'] ?? 'N/A',
                            'total_sold' => 0
                        ];
                    }
                    $productSales[$productId]['total_sold'] += $quantity;
                }
            }
        }
        
        // Sort by total_sold and get top 10
        usort($productSales, function($a, $b) {
            return $b['total_sold'] - $a['total_sold'];
        });
        $topProducts = array_slice($productSales, 0, 10);


        /* -----------------------------------------------------------
         * 5. LOW STOCK / RESTOCK ALERT (quantity < 5)
         * ---------------------------------------------------------*/
        $lowStockProducts = DB::table('products')
            ->select('id', 'name', 'quantity', 'category')
            ->where('quantity', '<', 5)
            ->orderBy('quantity', 'asc')
            ->get();


        /* -----------------------------------------------------------
         * 6. MOST RESTOCKED PRODUCTS (action = 'restock_product')
         * ---------------------------------------------------------*/
        $mostRestocked = DB::table('product_history')
            ->select('product_id', DB::raw('COUNT(*) as restock_count'))
            ->where('action', 'restock_product')
            ->groupBy('product_id')
            ->orderByDesc('restock_count')
            ->limit(10)
            ->get()
            ->map(function ($row) {
                $product = DB::table('products')
                    ->select('name', 'category', 'quantity')
                    ->where('id', $row->product_id)
                    ->first();
                return [
                    'product_id' => $row->product_id,
                    'name' => $product->name ?? 'Unknown',
                    'category' => $product->category ?? 'N/A',
                    'current_quantity' => $product->quantity ?? 0,
                    'restock_count' => $row->restock_count,
                ];
            });


        /* -----------------------------------------------------------
         * 7. PRODUCT ACTIVITY SUMMARY (action counts)
         * ---------------------------------------------------------*/
        $productActivitySummary = DB::table('product_history')
            ->select('action', DB::raw('COUNT(*) as count'))
            ->groupBy('action')
            ->get();


        /* -----------------------------------------------------------
         * 8. ORDER ACTIVITY SUMMARY (action counts)
         * ---------------------------------------------------------*/
        $orderActivitySummary = DB::table('order_history')
            ->select('action', DB::raw('COUNT(*) as count'))
            ->groupBy('action')
            ->get();


        /* -----------------------------------------------------------
         * 9. RECENT ORDERS (last 10)
         * ---------------------------------------------------------*/
        $recentOrders = DB::table('orders')
            ->select('id', 'order_number', 'full_name', 'status', 'total_amount', 'created_at')
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();


        /* -----------------------------------------------------------
         * FINAL RESPONSE — COMPREHENSIVE DASHBOARD DATA
         * ---------------------------------------------------------*/
        return response()->json([
            'summary' => [
                'total_orders' => $totalOrders,
                'total_revenue' => (float) $totalRevenue,
                'total_products' => $totalProducts,
                'low_stock_count' => $lowStockCount,
            ],
            'monthly_revenue' => $monthlyRevenue,
            'order_status' => $orderStatus,
            'top_products' => $topProducts,
            'low_stock_products' => $lowStockProducts,
            'most_restocked_products' => $mostRestocked,
            'product_activity_summary' => $productActivitySummary,
            'order_activity_summary' => $orderActivitySummary,
            'recent_orders' => $recentOrders,
        ]);
    }
}
