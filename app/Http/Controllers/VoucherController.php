<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Voucher;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class VoucherController extends Controller
{
    /** Pembeli: pratinjau potongan di halaman checkout. Server tetap memvalidasi ulang saat pesanan dibuat. */
    public function check(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer'],
            'variant_id' => ['nullable', 'integer'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:10000'],
            'kode' => ['required', 'string', 'max:40'],
            'ongkir' => ['nullable', 'numeric', 'min:0'],
        ]);

        $product = Product::with('variants')->where('is_active', true)->find($data['product_id']);
        if (!$product || !$product->seller_id) {
            return response()->json(['ok' => false, 'message' => 'Produk tidak ditemukan.'], 422);
        }
        $variant = $product->variants->firstWhere('id', (int) ($data['variant_id'] ?? 0));
        $unit = (float) ($variant?->harga ?? $product->harga);
        $goods = $unit * (int) $data['jumlah'];

        $voucher = Voucher::where('kode', Voucher::normalizeCode($data['kode']))->first();
        if (!$voucher) {
            return response()->json(['ok' => false, 'message' => 'Kode voucher tidak ditemukan.'], 422);
        }
        if ($problem = $voucher->problemFor($request->user(), $goods, (int) $product->seller_id)) {
            return response()->json(['ok' => false, 'message' => $problem], 422);
        }
        $r = $voucher->compute($goods, (float) ($data['ongkir'] ?? 0));
        if ($voucher->tipe === 'ongkir' && ($data['ongkir'] ?? null) === null) {
            return response()->json(['ok' => true, 'kode' => $voucher->kode, 'diskon' => 0, 'diskon_ongkir' => 0, 'message' => 'Voucher valid. Hitung ongkir untuk melihat potongan.']);
        }
        if ($r['diskon'] + $r['diskon_ongkir'] <= 0) {
            return response()->json(['ok' => false, 'message' => 'Voucher ini tidak memberi potongan untuk pesanan ini.'], 422);
        }

        return response()->json(['ok' => true, 'kode' => $voucher->kode, 'message' => 'Voucher '.$voucher->kode.' dipakai ('.$voucher->label.').'] + $r);
    }

    // ---------- Penjual ----------
    public function index(Request $request)
    {
        $vouchers = Voucher::where('seller_id', $request->user()->id)->latest()->get();

        return view('vouchers.index', compact('vouchers'));
    }

    public function store(Request $request)
    {
        $request->merge(['kode' => Voucher::normalizeCode((string) $request->input('kode'))]);
        $data = $request->validate([
            'kode' => ['required', 'string', 'min:4', 'max:40', Rule::unique('vouchers', 'kode')],
            'tipe' => ['required', Rule::in(array_keys(Voucher::TIPE))],
            'nilai' => ['required', 'numeric', 'min:1', 'max:1000000000'],
            'min_belanja' => ['nullable', 'numeric', 'min:0', 'max:1000000000'],
            'maks_potongan' => ['nullable', 'numeric', 'min:1', 'max:1000000000'],
            'kuota' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'mulai_at' => ['nullable', 'date'],
            'berakhir_at' => ['nullable', 'date', 'after_or_equal:mulai_at'],
        ]);
        if ($data['tipe'] === 'persen' && $data['nilai'] > 90) {
            return back()->withInput()->withErrors(['nilai' => 'Diskon persen maksimal 90%.']);
        }
        if ($data['tipe'] !== 'persen') {
            $data['maks_potongan'] = null;
        }

        Voucher::create(array_filter($data, fn ($v) => $v !== null) + ['seller_id' => $request->user()->id, 'min_belanja' => $data['min_belanja'] ?? 0, 'aktif' => true]);

        return back()->with('success', 'Voucher '.$data['kode'].' dibuat.');
    }

    public function toggle(Request $request, Voucher $voucher)
    {
        abort_unless($voucher->seller_id === $request->user()->id, 403);
        $voucher->update(['aktif' => !$voucher->aktif]);

        return back()->with('success', $voucher->aktif ? 'Voucher diaktifkan.' : 'Voucher dinonaktifkan.');
    }

    public function destroy(Request $request, Voucher $voucher)
    {
        abort_unless($voucher->seller_id === $request->user()->id, 403);
        if ($voucher->dipakai > 0) {
            return back()->with('error', 'Voucher yang sudah pernah dipakai tidak dapat dihapus. Nonaktifkan saja.');
        }
        $voucher->delete();

        return back()->with('success', 'Voucher dihapus.');
    }
}
