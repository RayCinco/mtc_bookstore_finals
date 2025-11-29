<?php

use App\Http\Controllers\ProductController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ImageController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;

//ALL USERS
Route::post('/signup', [UserController::class, 'signup']);

Route::post('/login', [UserController::class, 'login']);

Route::get('/users', [UserController::class, 'get_users']);

Route::get('/users/{user_id}', [UserController::class, 'get_user']);

Route::patch('/update_user_role/{user_id}', [UserController::class, 'update_user_role']);

Route::post('/update-avatar', [UserController::class, 'update_avatar']);

Route::get('/user_staffs', [UserController::class, 'get_user_staffs']);

Route::post('/staff_login', [UserController::class, 'staff_login']);

Route::delete('/delete_user/{user_id}', [UserController::class, 'delete_user']);

// ALL PRODUCTS 
Route::get('/products', [ProductController::class, 'get_products']);

Route::get('/products/{product_id}', [ProductController::class, 'get_product']);

Route::post('/create_update_product/{product_id?}', [ProductController::class, 'create_update_product']);

Route::delete('/delete_product/{product_id}', [ProductController::class, 'delete_product']);

// ALL CARTS
Route::get('/cart_items/{user_id?}', [CartController::class, 'get_cart_items']);

Route::post('/create_update_cart_item/{cart_item_id?}', [CartController::class, 'create_update_cart_item']);

Route::delete('/delete_cart_item/{cart_item_id}', [CartController::class, 'delete_cart_item']);


// ALL ORDERS
Route::get('/orders/{user_id?}', [OrderController::class, 'get_orders']);

Route::get('/order/{order_id}', [OrderController::class, 'get_order']);

Route::get('/all_orders', [OrderController::class, 'get_all_orders']);

Route::post('/create_order', [OrderController::class, 'create_order']);

Route::patch('/update_order_details/{order_id}', [OrderController::class, 'update_order_details']);

Route::delete('/delete_order/{order_id}', [OrderController::class, 'delete_order']);


// IMAGE UPLOAD
Route::post('/upload_image', [ImageController::class, 'upload']);

Route::post('/delete_image', [ImageController::class, 'delete']);

Route::get('/image_url', [ImageController::class, 'getUrl']);


// ALL MESSAGES
Route::get('/all_messages', [ContactController::class, 'get_all_messages']);

Route::post('/create_message', [ContactController::class, 'create_message']);

Route::delete('/delete_message/{message_id}', [ContactController::class, 'delete_message']);

Route::get('/messages/{user_id}', [ContactController::class, 'get_messages']);


// ALL PRODUCT HISTORIES
Route::get('/product_histories', [ProductController::class, 'get_product_histories']);


// ALL ORDER HISTORIES
Route::get('/order_histories', [OrderController::class, 'get_order_histories']);


// DASHBOARD
Route::get('/dashboard_data', [DashboardController::class, 'dashboardData']);


Route::get('/customers', [UserController::class, 'get_customers']);

