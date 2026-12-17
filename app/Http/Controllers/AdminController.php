<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderComplaint;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Panel admin: kurasi produk, verifikasi penjual, dan penanganan komplain. */
class AdminController extends Controller
{
    public function index()
    {
        $stats = [
            'penjual' => User::where('role', 'seller')->count(),
            'penjual_belum_verifikasi' => User::where('role', 'seller')->whereNull('verified_at')->count(),
            'pembeli' => User::where('role', 'buyer')->count(),
            'produk' => Product::where('is_active', true)->count(),
            'unggulan' => Product::where('is_featured', true)->count(),
            'pesanan' => Order::count(),
            'pesanan_selesai' => Order::where('status', 'Selesai')->count(),
            'omzet' => (float) Order::where('status', 'Selesai')->sum('total_harga'),
            'komplain_terbuka' => OrderComplaint::whereIn('status', ['Diajukan', 'Diproses'])->count(),
        ];
        $komplain = OrderComplaint::with(['order.product', 'user'])->whereIn('status', ['Diajukan', 'Diproses'])->latest()->limit(5)->get();

        return view('admin.dashboard', compact('stats', 'komplain'));
    }

    public function sellers(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $sellers = User::where('role', 'seller')
            ->withCount(['products' => fn ($p) => $p->where('is_active', true)])
            ->when($q !== '', fn ($b) => $b->where(fn ($w) => $w->where('name', 'like', "%$q%")->orWhere('nama_toko', 'like', "%$q%")->orWhere('email', 'like', "%$q%")))
            ->when($request->query('status') === 'verified', fn ($b) => $b->whereNotNull('verified_at'))
            ->when($request->query('status') === 'unverified', fn ($b) => $b->whereNull('verified_at'))
            ->latest()->paginate(15)->withQueryString();

        return view('admin.sellers', compact('sellers', 'q'));
    }

    public function toggleVerify(User $user): RedirectResponse
    {
        abort_unless($user->role === 'seller', 404);
        $user->forceFill(['verified_at' => $user->verified_at ? null : now()])->save();

        return back()->with('success', $user->verified_at
            ? ($user->nama_tampil.' kini bertanda Terverifikasi.')
            : ('Verifikasi '.$user->nama_tampil.' dicabut.'));
    }

    public function products(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $products = Product::with('seller')
            ->when($q !== '', fn ($b) => $b->where(fn ($w) => $w->where('nama_produk', 'like', "%$q%")->orWhere('asal_daerah', 'like', "%$q%")->orWhere('nama_penjual', 'like', "%$q%")))
            ->when($request->query('status') === 'featured', fn ($b) => $b->where('is_featured', true))
            ->when($request->query('status') === 'inactive', fn ($b) => $b->where('is_active', false))
            ->latest()->paginate(15)->withQueryString();

        return view('admin.products', compact('products', 'q'));
    }

    public function toggleFeatured(Product $product): RedirectResponse
    {
        if (!$product->is_featured && !$product->is_active) {
            return back()->with('error', 'Produk nonaktif tidak bisa dijadikan pilihan kurasi.');
        }
        $product->forceFill(['is_featured' => !$product->is_featured])->save();

        return back()->with('success', $product->is_featured ? 'Produk masuk Pilihan Kurasi.' : 'Produk dikeluarkan dari Pilihan Kurasi.');
    }

    public function toggleActive(Product $product): RedirectResponse
    {
        $product->forceFill(['is_active' => !$product->is_active] + ($product->is_active ? ['is_featured' => false] : []))->save();

        return back()->with('success', $product->is_active ? 'Produk ditayangkan kembali.' : 'Produk diturunkan dari marketplace.');
    }

    public function complaints(Request $request)
    {
        $status = $request->query('status');
        $complaints = OrderComplaint::with(['order.product.seller', 'user', 'handler'])
            ->when(in_array($status, OrderComplaint::STATUSES, true), fn ($b) => $b->where('status', $status))
            ->orderByRaw("case status when 'Diajukan' then 0 when 'Diproses' then 1 else 2 end")
            ->latest()->paginate(15)->withQueryString();

        return view('admin.complaints', compact('complaints', 'status'));
    }

    public function resolveComplaint(Request $request, OrderComplaint $complaint): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(OrderComplaint::STATUSES)],
            'catatan_admin' => ['nullable', 'string', 'max:2000'],
        ]);
        if (in_array($data['status'], ['Disetujui', 'Ditolak'], true) && blank($data['catatan_admin'] ?? null)) {
            return back()->withErrors(['catatan_admin' => 'Isi catatan keputusan agar pembeli dan penjual tahu alasannya.'])->withInput();
        }

        $complaint->forceFill([
            'status' => $data['status'],
            'catatan_admin' => $data['catatan_admin'] ?? null,
            'handled_by' => $request->user()->id,
            'resolved_at' => in_array($data['status'], ['Disetujui', 'Ditolak'], true) ? now() : null,
        ])->save();

        if ($complaint->wasChanged(['status', 'catatan_admin'])) {
            app(OrderNotifier::class)->complaintResolved($complaint);
        }

        return back()->with('success', 'Komplain #'.$complaint->id.' diperbarui menjadi '.$data['status'].'.');
    }
}
