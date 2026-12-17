<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderComplaint;
use App\Services\OrderNotifier;
use App\Services\ProductService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Pembeli mengajukan komplain/retur; admin yang memutuskan (lihat AdminController). */
class ComplaintController extends Controller
{
    public function create(Order $order)
    {
        Gate::authorize('complain', $order);
        if (!$order->canBeComplainedByBuyer()) {
            return redirect()->route('orders.index')->with('error', 'Komplain untuk pesanan ini tidak dapat diajukan (belum dikirim, lewat '.OrderComplaint::WINDOW_DAYS.' hari setelah selesai, atau masih ada komplain yang berjalan).');
        }

        return view('complaints.create', ['order' => $order->load('product')]);
    }

    public function store(Request $request, Order $order)
    {
        Gate::authorize('complain', $order);
        if (!$order->canBeComplainedByBuyer()) {
            return redirect()->route('orders.index')->with('error', 'Komplain untuk pesanan ini tidak dapat diajukan.');
        }

        $data = $request->validate([
            'jenis' => ['required', Rule::in(array_keys(OrderComplaint::JENIS))],
            'deskripsi' => ['required', 'string', 'min:20', 'max:2000'],
            'foto' => ['nullable', 'array', 'max:'.OrderComplaint::MAX_PHOTOS],
            'foto.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $paths = collect($request->file('foto', []))->map(fn ($f) => app(ProductService::class)->storeOptimized($f, 'komplain'))->values()->all();
        $complaint = OrderComplaint::create([
            'jenis' => $data['jenis'], 'deskripsi' => $data['deskripsi'], 'foto' => $paths ?: null,
            'order_id' => $order->id, 'user_id' => $request->user()->id, 'status' => 'Diajukan',
        ]);
        app(OrderNotifier::class)->complaintFiled($complaint);

        return redirect()->route('orders.index')->with('success', 'Komplain #'.$complaint->id.' terkirim. Tim PasarLokal akan meninjau dan memberi keputusan.');
    }
}
