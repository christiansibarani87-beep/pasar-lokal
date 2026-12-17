<?php

namespace App\Http\Controllers;

use App\Exceptions\OrderException;
use App\Http\Requests\ResiRequest;
use App\Http\Requests\UpdateOrderStatusRequest;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Support\Facades\Gate;

class OrderStatusController extends Controller
{
    public function __construct(private OrderService $orders)
    {
    }

    /** Penjual memajukan status atau menolak/membatalkan (dengan alasan). */
    public function update(UpdateOrderStatusRequest $request, Order $order)
    {
        Gate::authorize('updateStatus', $order);

        try {
            if ($request->validated('status') === 'Dibatalkan') {
                $this->orders->cancel($order, $request->user(), $request->validated('alasan_batal'));
                $message = 'Pesanan #'.$order->id.' dibatalkan dan stok dikembalikan.';
            } else {
                $this->orders->advance($order, $request->user(), $request->validated('status'), $request->validated('resi'));
                $message = 'Status pesanan #'.$order->id.' diperbarui menjadi '.$request->validated('status').'.';
            }
        } catch (OrderException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $message);
    }

    /** Penjual mengisi/mengubah nomor resi saat pesanan sudah dikirim. */
    public function resi(ResiRequest $request, Order $order)
    {
        Gate::authorize('updateStatus', $order);

        try {
            $this->orders->updateResi($order, $request->user(), $request->validated('resi'));
        } catch (OrderException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Nomor resi pesanan #'.$order->id.' disimpan.');
    }

    /** Penjual membuat nomor resi internal otomatis. */
    public function generateResi(Order $order)
    {
        Gate::authorize('updateStatus', $order);

        try {
            $order = $this->orders->generateResi($order, request()->user());
        } catch (OrderException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Resi '.$order->resi.' dibuat untuk pesanan #'.$order->id.'. Klik "Cetak resi" untuk mencetak label.');
    }
}
