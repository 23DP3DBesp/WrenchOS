<?php

namespace App\Observers;

use App\Models\Order;
use App\Models\OrderActivity;
use Illuminate\Support\Facades\Auth;

class OrderObserver
{
    public function created(Order $order): void
    {
        $this->record($order, 'Order created');
    }

    public function updated(Order $order): void
    {
        if ($order->wasChanged('status')) {
            $this->record($order, 'Status changed');
        } elseif ($order->wasChanged(['car', 'plate', 'customer', 'description', 'customer_request', 'price', 'vehicle_id', 'mileage', 'pricing_mode'])) {
            $this->record($order, 'Order updated');
        }
    }

    public function deleting(Order $order): void
    {
        $this->record($order, 'Order deleted');
    }

    private function record(Order $order, string $event): void
    {
        OrderActivity::create([
            'order_id' => $order->id, 'order_number' => $order->id, 'user_id' => Auth::id(),
            'actor' => Auth::user()?->name ?? 'System', 'event' => $event, 'car' => $order->car, 'plate' => $order->plate,
            'from_status' => $event === 'Status changed' ? $order->getOriginal('status') : null,
            'to_status' => $order->status,
        ]);
    }
}
