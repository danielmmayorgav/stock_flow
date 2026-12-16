<?php

namespace App\Http\Controllers\Api;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Orders\OrderService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function __construct(private OrderService $orders)
    {
    }

    public function index(Request $request)
    {
        return Order::with('items')
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->latest('id')
            ->paginate(30);
    }

    public function show(Order $order)
    {
        return $order->load('items', 'sale');
    }

    public function updateStatus(Request $request, Order $order)
    {
        $data = $request->validate(['status' => ['required', Rule::in(OrderStatus::manual())]]);

        return $this->orders->changeStatus($order, $data['status']);
    }

    /** Pedido entregado → se registra como venta y descuenta inventario. */
    public function deliver(Request $request, Order $order)
    {
        $data = $request->validate([
            'payment_method' => ['required', PaymentMethod::rule()],
            'date' => 'nullable|date',
        ]);

        return $this->orders->deliver($order, $data['payment_method'], $data['date'] ?? null, $request->user()->id);
    }
}
