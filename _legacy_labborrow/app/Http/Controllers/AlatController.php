<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Alat;
use App\Models\Peminjaman;

class PeminjamanController extends Controller
{
    // Menampilkan riwayat peminjaman
    public function index()
    {
        $peminjaman = Peminjaman::with('detail.alat')
            ->latest()
            ->get();

        return view('peminjaman.index', compact('peminjaman'));
    }

    // Menampilkan formulir peminjaman
    public function create()
    {
        $alat = Alat::where('stok', '>', 0)->get();

        return view('peminjaman.create', compact('alat'));
    }

    // Menyimpan peminjaman
    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_peminjam' => 'required|string|max:255',
            'nim' => 'required|string|max:30',
            'tanggal_pinjam' => 'required|date',
            'tanggal_kembali' => 'nullable|date|after_or_equal:tanggal_pinjam',
            'alat_id' => 'required|exists:alat,id',
            'jumlah' => 'required|integer|min:1'
        ]);

        DB::transaction(function () use ($data) {

            $alat = Alat::whereKey($data['alat_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($alat->stok < $data['jumlah']) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'jumlah' => 'Stok alat tidak mencukupi.'
                ]);
            }

            $peminjaman = Peminjaman::create([
                'nama_peminjam' => $data['nama_peminjam'],
                'nim' => $data['nim'],
                'tanggal_pinjam' => $data['tanggal_pinjam'],
                'tanggal_kembali' => $data['tanggal_kembali'] ?? null,
                'status' => 'Menunggu'
            ]);

            $peminjaman->detail()->create([
                'alat_id' => $alat->id,
                'jumlah' => $data['jumlah']
            ]);

            // Kurangi stok saat peminjaman diajukan
            $alat->decrement('stok', $data['jumlah']);
        });

        return redirect()->route('peminjaman.index')
            ->with('success', 'Peminjaman berhasil diajukan!');
    }
}