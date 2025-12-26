<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\ProfileController;
use App\Http\Controllers\API\OrderController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Mandatory API Endpoints as per requirements:
|
| Method    Endpoint                    Purpose
| GET       /api/profile                Returns authenticated user's USD balance + asset balances
| GET       /api/orders?symbol=BTC      Returns all open orders for orderbook (buy & sell)
| POST      /api/orders                 Creates a limit order
| POST      /api/orders/{id}/cancel     Cancels an open order and releases locked USD or assets
| POST      /api/match                  Internal matching or job-based match trigger
|
*/

// Mandatory endpoints from requirements
Route::middleware(['auth:sanctum'])->group(function () {
    // 1. GET /api/profile - Returns authenticated user's USD balance + asset balances
    Route::get('/profile', [ProfileController::class, 'index']);

    // 2. GET /api/orders?symbol=BTC - Returns all open orders for orderbook (buy & sell)
    Route::get('/orders', [OrderController::class, 'index']);

    // 3. POST /api/orders - Creates a limit order
    Route::post('/orders', [OrderController::class, 'store']);

    // 4. POST /api/orders/{id}/cancel - Cancels an open order and releases locked USD or assets
    Route::post('/orders/{id}/cancel', [OrderController::class, 'cancel']);

    // 5. POST /api/match - Internal matching or job-based match trigger
    Route::post('/match', function () {
        // This triggers the matching engine manually
        // In production, this could be called via a job or scheduled task
        try {
            // Get all open orders
            $openOrders = \App\Models\Order::where('status', 'open')->get();
            $matchedCount = 0;

            foreach ($openOrders as $order) {
                // Try to match each open order
                $orderService = app(\App\Services\OrderService::class);
                $orderService->matchOrder($order);
                $matchedCount++;
            }

            return response()->json([
                'message' => 'Matching process completed',
                'orders_processed' => $matchedCount,
                'timestamp' => now()->toDateTimeString()
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Matching failed',
                'message' => $e->getMessage()
            ], 500);
        }
    });
});

// Bonus/optional endpoints (not required but useful)
Route::middleware(['auth:sanctum'])->group(function () {
    // Get user's personal orders (open + filled + cancelled)
    Route::get('/user-orders', [OrderController::class, 'userOrders']);

    // Get user's trades history (optional bonus)
    Route::get('/trades', function (\Illuminate\Http\Request $request) {
        $user = $request->user();

        $trades = \App\Models\Trade::whereHas('buyOrder', function ($query) use ($user) {
            $query->where('user_id', $user->id);
        })
            ->orWhereHas('sellOrder', function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })
            ->with(['buyOrder', 'sellOrder'])
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($trades);
    });
});
