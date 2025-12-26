<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OrderMatched
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $buyOrder;
    public $sellOrder;
    public $trade;
    public $userIds;

    /**
     * Create a new event instance.
     */
    public function __construct(Order $buyOrder, Order $sellOrder, Trade $trade)
    {
        $this->buyOrder = $buyOrder->load('user');
        $this->sellOrder = $sellOrder->load('user');
        $this->trade = $trade;
        $this->userIds = [$buyOrder->user_id, $sellOrder->user_id];
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn()
    {
        return [
            new PrivateChannel('user.' . $this->buyOrder->user_id),
            new PrivateChannel('user.' . $this->sellOrder->user_id),
        ];
    }

    public function broadcastAs()
    {
        return 'order.matched';
    }

    public function broadcastWith()
    {
        return [
            'buy_order' => $this->buyOrder,
            'sell_order' => $this->sellOrder,
            'trade' => $this->trade,
        ];
    }
}
