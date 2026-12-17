<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Support\Facades\Gate;

class OrderLabelController extends Controller
{
    public function show(Order $order)
    {
        Gate::authorize('view', $order);
        abort_if(blank($order->resi), 404, 'Nomor resi belum tersedia.');

        $order->load(['product.seller', 'buyer', 'variant']);
        return view('orders.label', compact('order'));
    }
}
