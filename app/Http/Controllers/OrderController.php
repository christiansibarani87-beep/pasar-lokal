<?php

namespace App\Http\Controllers;

use App\Exceptions\ExternalServiceException;
use App\Exceptions\OrderException;
use App\Http\Requests\CancelOrderRequest;
use App\Http\Requests\StoreOrderRequest;
use App\Models\CustomRequest;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class OrderController extends Controller
{
    public function __construct(private OrderService $orders)
    {
    }

    public function create(Request $request, int $id)
    {
        $product = Product::with(['seller', 'variants'])->where('is_active', true)->findOrFail($id);

        abort_if($product->seller_id === auth()->id(), 403, 'Penjual tidak dapat membeli produknya sendiri.');

        // Pesanan khusus: harga & jumlah mengikuti penawaran yang sudah disetujui.
        $custom = null;
        if ($request->filled('permintaan')) {
            $custom = CustomRequest::where('buyer_id', auth()->id())->where('product_id', $product->id)->find((int) $request->query('permintaan'));
            if (!$custom || !$custom->isReadyForCheckout()) {
                return redirect()->route('custom.index')->with('error', 'Penawaran pesanan khusus tidak valid atau sudah kedaluwarsa.');
            }
        }
        abort_if(!$custom && $product->stok < 1, 422, 'Stok produk habis.');

        $selectedVariant = $product->variants->firstWhere('id', (int) $request->query('varian'));

        $shippingEnabled = app(\App\Services\RajaOngkirRateService::class)->configured();

        return view('orders.create', compact('product', 'selectedVariant', 'shippingEnabled', 'custom'));
    }

    public function store(StoreOrderRequest $request, int $id)
    {
        if ($request->validated('payment_method') !== 'cod' && !app(\App\Services\PaymentService::class)->enabled()) {
            return back()->withInput()->withErrors(['payment_method' => 'Pembayaran e-wallet/transfer belum aktif. Pilih COD atau konfigurasi Midtrans terlebih dahulu.']);
        }

        try {
            $this->orders->place($request->user(), $id, $request->validated());
        } catch (OrderException $e) {
            return back()->withInput()->withErrors([$e->field => $e->getMessage()]);
        } catch (ExternalServiceException $e) {
            return back()->withInput()->withErrors(['kurir' => $e->getMessage()]);
        }

        return redirect()->route('orders.index')->with('success', 'Pesanan berhasil dibuat. Penjual akan segera mengonfirmasi.');
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        $query = Order::with(['product.seller', 'variant', 'complaints'])->latest();

        if ($user->role === 'seller') {
            $query->whereHas('product', fn ($builder) => $builder->where('seller_id', $user->id));
        } elseif ($user->role === 'buyer') {
            $query->where('buyer_id', $user->id);
        } else {
            abort(403);
        }

        $status = $request->query('status');
        $counts = (clone $query)->reorder()->select('status', DB::raw('count(*) as total'))->groupBy('status')->pluck('total', 'status');

        if (in_array($status, Order::STATUSES, true)) {
            $query->where('status', $status);
        }

        $orders = $query->paginate(15)->withQueryString();

        // Produk yang sudah diulas pembeli, untuk menyembunyikan tombol "Beri ulasan".
        $reviewed = $user->role === 'buyer'
            ? Review::where('user_id', $user->id)->pluck('product_id')->all()
            : [];

        $paymentEnabled = app(\App\Services\PaymentService::class)->enabled();

        return view('orders.index', compact('orders', 'counts', 'reviewed', 'paymentEnabled'));
    }

    /** Pembeli membatalkan pesanannya (hanya status "Menunggu"). Alasan wajib. */
    public function cancel(CancelOrderRequest $request, Order $order)
    {
        Gate::authorize('cancel', $order);

        try {
            $this->orders->cancel($order, $request->user(), $request->validated('alasan_batal'));
        } catch (OrderException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Pesanan #'.$order->id.' dibatalkan dan stok dikembalikan.');
    }
}
