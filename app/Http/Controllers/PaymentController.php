<?php

namespace App\Http\Controllers;

use App\Exceptions\ExternalServiceException;
use App\Exceptions\OrderException;
use App\Models\Order;
use App\Services\PaymentService;
use Illuminate\Support\Facades\Gate;

class PaymentController extends Controller
{
    /** Pembeli menuju halaman bayar Midtrans (Snap). */
    public function pay(Order $order, PaymentService $payments)
    {
        Gate::authorize('pay', $order);

        try {
            $result = $payments->initiate($order);
        } catch (OrderException|ExternalServiceException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->away($result['redirect_url']);
    }
}
