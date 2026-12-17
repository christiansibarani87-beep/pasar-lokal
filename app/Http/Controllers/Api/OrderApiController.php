<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ExternalServiceException;
use App\Exceptions\OrderException;
use App\Http\Controllers\Controller;
use App\Http\Requests\CancelOrderRequest;
use App\Http\Requests\ResiRequest;
use App\Http\Requests\UpdateOrderStatusRequest;
use App\Http\Responses\ApiResponse;
use App\Models\Order;
use App\Services\OrderService;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class OrderApiController extends Controller
{
    public function __construct(private OrderService $orders)
    {
    }

    /** Pesanan milik pengguna (pembeli: pesanannya; penjual: pesanan produknya). */
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Order::with(['product', 'variant'])->latest();

        $user->role === 'seller'
            ? $query->whereHas('product', fn ($q) => $q->where('seller_id', $user->id))
            : $query->where('buyer_id', $user->id);

        if (in_array($request->query('status'), Order::STATUSES, true)) {
            $query->where('status', $request->query('status'));
        }

        return ApiResponse::paginated($query->paginate(min(max((int) $request->query('per_page', 15), 1), 50)), fn (Order $o) => $this->transform($o));
    }

    public function show(Order $order)
    {
        Gate::authorize('view', $order);

        return ApiResponse::success($this->transform($order->load(['product', 'variant'])));
    }

    public function cancel(CancelOrderRequest $request, Order $order)
    {
        Gate::authorize('cancel', $order);

        return $this->run(fn () => $this->orders->cancel($order, $request->user(), $request->validated('alasan_batal')), 'Pesanan dibatalkan.');
    }

    public function status(UpdateOrderStatusRequest $request, Order $order)
    {
        Gate::authorize('updateStatus', $order);

        if ($request->validated('status') === 'Dibatalkan') {
            return $this->run(fn () => $this->orders->cancel($order, $request->user(), $request->validated('alasan_batal')), 'Pesanan dibatalkan.');
        }

        return $this->run(fn () => $this->orders->advance($order, $request->user(), $request->validated('status'), $request->validated('resi')), 'Status diperbarui.');
    }

    public function resi(ResiRequest $request, Order $order)
    {
        Gate::authorize('updateStatus', $order);

        return $this->run(fn () => $this->orders->updateResi($order, $request->user(), $request->validated('resi')), 'Nomor resi disimpan.');
    }

    public function pay(Order $order, PaymentService $payments)
    {
        Gate::authorize('pay', $order);

        try {
            $result = $payments->initiate($order);
        } catch (OrderException $e) {
            return ApiResponse::error($e->getMessage(), 409);
        } catch (ExternalServiceException $e) {
            return ApiResponse::error($e->getMessage(), $e->httpStatus);
        }

        return ApiResponse::success($result, 'Tautan pembayaran siap.');
    }

    private function run(callable $action, string $message)
    {
        try {
            $order = $action();
        } catch (OrderException $e) {
            return ApiResponse::error($e->getMessage(), 409); // pelanggaran aturan status/stok
        }

        return ApiResponse::success($this->transform($order->load(['product', 'variant'])), $message);
    }

    private function transform(Order $o): array
    {
        return [
            'id' => $o->id,
            'status' => $o->status,
            'status_label' => $o->status_label,
            'produk' => ['id' => $o->product_id, 'nama' => $o->product?->nama_produk],
            'varian' => $o->varian,
            'jumlah' => (int) $o->jumlah,
            'total_harga' => (float) $o->total_harga,
            'ongkir' => (float) $o->ongkir,
            'grand_total' => $o->grand_total,
            'pembayaran' => ['status' => $o->payment_status, 'label' => $o->payment_label, 'metode' => $o->payment_method, 'dibayar_pada' => $o->paid_at?->toIso8601String()],
            'pengiriman' => ['kurir' => $o->kurir_label, 'estimasi' => $o->estimasi, 'resi' => $o->resi, 'status' => $o->shipping_status, 'jarak_km' => $o->jarak_km !== null ? (float) $o->jarak_km : null],
            'pembatalan' => $o->status === 'Dibatalkan' ? ['oleh' => $o->dibatalkan_oleh, 'alasan' => $o->alasan_batal, 'pada' => $o->dibatalkan_pada?->toIso8601String()] : null,
            'linimasa' => [
                'dibuat' => $o->created_at?->toIso8601String(), 'diproses' => $o->diproses_pada?->toIso8601String(),
                'dikirim' => $o->dikirim_pada?->toIso8601String(), 'selesai' => $o->selesai_pada?->toIso8601String(),
            ],
        ];
    }
}
