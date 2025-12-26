<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    protected $orderService;

    public function __construct(OrderService $orderService)
    {
        $this->orderService = $orderService;
//        $this->middleware('auth:sanctum');
    }

    public function index(Request $request)
    {
        $symbol = $request->query('symbol', 'BTC');

        $orders = Order::where('symbol', $symbol)
            ->where('status', 'open')
            ->orderBy('price', $request->query('side') === 'sell' ? 'asc' : 'desc')
            ->get()
            ->groupBy('side');

        return response()->json([
            'bids' => $orders->get('buy', collect())->values(),
            'asks' => $orders->get('sell', collect())->values(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'symbol' => 'required|string|in:BTC,ETH',
            'side' => 'required|string|in:buy,sell',
            'price' => 'required|numeric|min:0.00000001',
            'amount' => 'required|numeric|min:0.00000001',
        ]);

        try {
            $order = $this->orderService->createOrder($validated);
            return response()->json($order, 201);
        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function cancel($id, Request $request)
    {
        $order = Order::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        try {
            $this->orderService->cancelOrder($order);
            return response()->json(['message' => 'Order cancelled successfully']);
        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function userOrders(Request $request)
    {
        $orders = Order::where('user_id',auth()->id)
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json($orders);
    }
}
