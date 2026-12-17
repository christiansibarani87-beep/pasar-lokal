<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\CustomRequest;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Pesanan khusus: pembeli meminta, penjual menawar, pembeli menyetujui lalu checkout. */
class CustomRequestController extends Controller
{
    private function fmt(float $n): string
    {
        return 'Rp '.number_format($n, 0, ',', '.');
    }

    public function create(Request $request, int $product)
    {
        $product = $this->requestableProduct($request, $product);

        return view('custom.create', compact('product'));
    }

    public function store(Request $request, int $product): RedirectResponse
    {
        $product = $this->requestableProduct($request, $product);
        $data = $request->validate([
            'deskripsi' => ['required', 'string', 'min:20', 'max:2000'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:1000'],
            'budget' => ['nullable', 'numeric', 'min:0', 'max:1000000000'],
        ]);

        $cr = CustomRequest::create($data + ['buyer_id' => $request->user()->id, 'seller_id' => $product->seller_id, 'product_id' => $product->id, 'status' => 'Diminta']);

        Conversation::between($request->user()->id, $product->seller_id)->post(
            $request->user(),
            "📌 Permintaan pesanan khusus #{$cr->id}: {$cr->jumlah} × {$product->nama_produk}".($cr->budget ? ' (budget '.$this->fmt((float) $cr->budget).')' : '')."\n".$cr->deskripsi,
            $product->id
        );

        return redirect()->route('custom.index')->with('success', 'Permintaan terkirim. Penjual akan membalas dengan penawaran harga dan waktu pengerjaan.');
    }

    public function index(Request $request)
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['buyer', 'seller'], true), 403);

        $requests = CustomRequest::with(['product', 'buyer', 'seller'])
            ->where($user->role === 'seller' ? 'seller_id' : 'buyer_id', $user->id)
            ->latest()->paginate(15);

        return view('custom.index', compact('requests'));
    }

    /** Penjual mengirim/merevisi penawaran. */
    public function quote(Request $request, CustomRequest $customRequest): RedirectResponse
    {
        abort_unless($request->user()->id === $customRequest->seller_id, 403);
        if (!in_array($customRequest->status, ['Diminta', 'Ditawar'], true) || $customRequest->order_id) {
            return back()->with('error', 'Permintaan ini tidak dapat ditawar lagi.');
        }

        $data = $request->validate([
            'harga_satuan' => ['required', 'numeric', 'min:1000', 'max:1000000000'],
            'hari_pengerjaan' => ['required', 'integer', 'min:1', 'max:180'],
            'catatan_penjual' => ['nullable', 'string', 'max:1000'],
        ]);

        $customRequest->forceFill($data + ['status' => 'Ditawar', 'expires_at' => now()->addDays(CustomRequest::QUOTE_DAYS)])->save();
        $this->say($customRequest, $request->user(), "💬 Penawaran untuk permintaan #{$customRequest->id}: ".$this->fmt((float) $customRequest->harga_satuan).' per pcs × '.$customRequest->jumlah.' = '.$this->fmt($customRequest->total).", pengerjaan {$customRequest->hari_pengerjaan} hari. Berlaku sampai ".$customRequest->expires_at->format('d M Y').'.'.(filled($customRequest->catatan_penjual) ? "\n".$customRequest->catatan_penjual : ''));

        return back()->with('success', 'Penawaran terkirim ke pembeli.');
    }

    public function reject(Request $request, CustomRequest $customRequest): RedirectResponse
    {
        abort_unless($request->user()->id === $customRequest->seller_id, 403);
        if (!in_array($customRequest->status, ['Diminta', 'Ditawar'], true)) {
            return back()->with('error', 'Permintaan ini sudah tidak dapat ditolak.');
        }
        $data = $request->validate(['catatan_penjual' => ['required', 'string', 'max:1000']]);

        $customRequest->forceFill($data + ['status' => 'Ditolak'])->save();
        $this->say($customRequest, $request->user(), "❌ Permintaan #{$customRequest->id} belum bisa kami kerjakan: ".$data['catatan_penjual']);

        return back()->with('success', 'Permintaan ditolak.');
    }

    /** Pembeli menyetujui penawaran. */
    public function accept(Request $request, CustomRequest $customRequest): RedirectResponse
    {
        abort_unless($request->user()->id === $customRequest->buyer_id, 403);
        if (!$customRequest->isQuoted()) {
            return back()->with('error', 'Penawaran sudah tidak berlaku. Minta penjual mengirim penawaran baru.');
        }

        $customRequest->forceFill(['status' => 'Disetujui'])->save();
        $this->say($customRequest, $request->user(), "✅ Penawaran permintaan #{$customRequest->id} disetujui. Saya lanjut ke checkout.");

        return redirect()->route('orders.create', ['id' => $customRequest->product_id, 'permintaan' => $customRequest->id])
            ->with('success', 'Penawaran disetujui. Lengkapi alamat pengiriman untuk menyelesaikan pesanan.');
    }

    /** Pembeli membatalkan permintaan yang belum menjadi pesanan. */
    public function cancel(Request $request, CustomRequest $customRequest): RedirectResponse
    {
        abort_unless($request->user()->id === $customRequest->buyer_id, 403);
        if (!in_array($customRequest->status, ['Diminta', 'Ditawar', 'Disetujui'], true) || $customRequest->order_id) {
            return back()->with('error', 'Permintaan ini tidak dapat dibatalkan.');
        }

        $customRequest->forceFill(['status' => 'Dibatalkan'])->save();
        $this->say($customRequest, $request->user(), "Permintaan #{$customRequest->id} dibatalkan oleh pembeli.");

        return back()->with('success', 'Permintaan dibatalkan.');
    }

    private function say(CustomRequest $cr, $sender, string $text): void
    {
        Conversation::between($cr->buyer_id, $cr->seller_id)->post($sender, $text, $cr->product_id);
    }

    private function requestableProduct(Request $request, int $id): Product
    {
        abort_unless($request->user()->role === 'buyer', 403, 'Hanya pembeli yang dapat meminta pesanan khusus.');
        $product = Product::where('is_active', true)->whereNotNull('seller_id')->findOrFail($id);
        abort_if($product->seller_id === $request->user()->id, 403);

        return $product;
    }
}
