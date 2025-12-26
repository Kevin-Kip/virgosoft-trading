<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Asset;
use App\Models\User;
use App\Models\Trade;
use App\Events\OrderMatched;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OrderService
{
    private const COMMISSION_RATE = 0.015; // 1.5%

    public function createOrder(array $data): Order
    {
        return DB::transaction(function () use ($data) {
            $user = auth()->user();

            if ($data['side'] === 'buy') {
                return $this->createBuyOrder($user, $data);
            } else {
                return $this->createSellOrder($user, $data);
            }
        });
    }

    private function createBuyOrder(User $user, array $data): Order
    {
        $totalCost = $data['price'] * $data['amount'];

        // Check if user has enough balance
        if ($user->balance < $totalCost) {
            throw new \Exception('Insufficient balance');
        }

        // Lock the funds
        $user->decrement('balance', $totalCost);

        // Create order
        $order = Order::create([
            'user_id' => $user->id,
            'symbol' => $data['symbol'],
            'side' => 'buy',
            'price' => $data['price'],
            'amount' => $data['amount'],
            'status' => 'open'
        ]);

        // Try to match immediately
        $this->matchOrder($order);

        return $order;
    }

    private function createSellOrder(User $user, array $data): Order
    {
        // Get or create asset
        $asset = Asset::firstOrCreate(
            ['user_id' => $user->id, 'symbol' => $data['symbol']],
            ['amount' => 0, 'locked_amount' => 0]
        );

        // Check if user has enough available asset
        $available = $asset->amount - $asset->locked_amount;
        if ($available < $data['amount']) {
            throw new \Exception('Insufficient asset balance');
        }

        // Lock the asset
        $asset->increment('locked_amount', $data['amount']);

        // Create order
        $order = Order::create([
            'user_id' => $user->id,
            'symbol' => $data['symbol'],
            'side' => 'sell',
            'price' => $data['price'],
            'amount' => $data['amount'],
            'status' => 'open'
        ]);

        // Try to match immediately
        $this->matchOrder($order);

        return $order;
    }

    public function matchOrder(Order $order): void
    {
        DB::transaction(function () use ($order) {
            if ($order->isBuy()) {
                $this->matchBuyOrder($order);
            } else {
                $this->matchSellOrder($order);
            }
        });
    }

    private function matchBuyOrder(Order $buyOrder): void
    {
        // Find matching sell order (price <= buy price)
        $sellOrder = Order::where('symbol', $buyOrder->symbol)
            ->where('side', 'sell')
            ->where('status', 'open')
            ->where('price', '<=', $buyOrder->price)
            ->orderBy('price', 'asc')
            ->orderBy('created_at', 'asc')
            ->lockForUpdate()
            ->first();

        if ($sellOrder && $sellOrder->remaining_amount >= $buyOrder->remaining_amount) {
            $this->executeMatch($buyOrder, $sellOrder);
        }
    }

    private function matchSellOrder(Order $sellOrder): void
    {
        // Find matching buy order (price >= sell price)
        $buyOrder = Order::where('symbol', $sellOrder->symbol)
            ->where('side', 'buy')
            ->where('status', 'open')
            ->where('price', '>=', $sellOrder->price)
            ->orderBy('price', 'desc')
            ->orderBy('created_at', 'asc')
            ->lockForUpdate()
            ->first();

        if ($buyOrder && $buyOrder->remaining_amount >= $sellOrder->remaining_amount) {
            $this->executeMatch($buyOrder, $sellOrder);
        }
    }

    private function executeMatch(Order $buyOrder, Order $sellOrder): void
    {
        $matchAmount = min($buyOrder->remaining_amount, $sellOrder->remaining_amount);
        $tradePrice = $sellOrder->price; // Use seller's price

        // Calculate commissions
        $tradeValue = $matchAmount * $tradePrice;
        $commission = $tradeValue * self::COMMISSION_RATE;

        // Split commission (50% buyer in USD, 50% seller in asset)
        $buyerFee = $commission * 0.5;
        $sellerFee = $commission * 0.5;

        // Update orders
        $buyOrder->increment('filled_amount', $matchAmount);
        $sellOrder->increment('filled_amount', $matchAmount);

        // Add commission to orders
        $buyOrder->increment('fee', $buyerFee);
        $sellOrder->increment('fee', $sellerFee);

        // Check if orders are filled
        if ($buyOrder->remaining_amount <= 0) {
            $buyOrder->status = 'filled';
            $buyOrder->save();
        }

        if ($sellOrder->remaining_amount <= 0) {
            $sellOrder->status = 'filled';
            $sellOrder->save();
        }

        // Transfer funds and assets
        $this->transferFunds($buyOrder->user, $sellOrder->user, $matchAmount, $tradePrice, $buyerFee, $sellerFee, $sellOrder->symbol);

        // Create trade record
        $trade = Trade::create([
            'buy_order_id' => $buyOrder->id,
            'sell_order_id' => $sellOrder->id,
            'symbol' => $buyOrder->symbol,
            'price' => $tradePrice,
            'amount' => $matchAmount,
            'buyer_fee' => $buyerFee,
            'seller_fee' => $sellerFee,
        ]);

        // Broadcast event
        event(new OrderMatched($buyOrder, $sellOrder, $trade));
    }

    private function transferFunds(User $buyer, User $seller, float $amount, float $price, float $buyerFee, float $sellerFee, string $symbol): void
    {
        $tradeValue = $amount * $price;

        // Update buyer's balance (release unused funds and apply fee)
        $lockedAmount = $amount * $price;
        $buyer->increment('balance', $lockedAmount - $tradeValue - $buyerFee);

        // Update seller's balance and asset
        $seller->increment('balance', $tradeValue);

        // Transfer asset from seller to buyer
        $sellerAsset = Asset::where('user_id', $seller->id)
            ->where('symbol', $symbol)
            ->lockForUpdate()
            ->first();

        $buyerAsset = Asset::firstOrCreate(
            ['user_id' => $buyer->id, 'symbol' => $symbol],
            ['amount' => 0, 'locked_amount' => 0]
        );

        // Release seller's locked asset and transfer to buyer
        $sellerAsset->decrement('locked_amount', $amount);
        $sellerAsset->decrement('amount', $amount); // Remove from seller

        // Add to buyer
        $buyerAsset->increment('amount', $amount - ($sellerFee / $price)); // Deduct seller's fee in asset
    }

    public function cancelOrder(Order $order): void
    {
        DB::transaction(function () use ($order) {
            if (!$order->isOpen()) {
                throw new \Exception('Order cannot be cancelled');
            }

            $order->status = 'cancelled';
            $order->save();

            // Release locked funds/assets
            if ($order->isBuy()) {
                $refundAmount = $order->remaining_amount * $order->price;
                $order->user->increment('balance', $refundAmount);
            } else {
                $asset = Asset::where('user_id', $order->user_id)
                    ->where('symbol', $order->symbol)
                    ->lockForUpdate()
                    ->first();

                if ($asset) {
                    $asset->decrement('locked_amount', $order->remaining_amount);
                }
            }
        });
    }
}
