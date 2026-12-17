<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Alat;

class AlatApiController extends Controller
{
    // GET: Mengambil data alat
    public function index()
    {
        return response()->json([
            'status' => 'success',
            'data' => Alat::all()
        ], 200);
    }

    // POST: Menambahkan data alat
    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_alat' => 'required|string|max:255',
            'kategori' => 'required|string|max:100',
            'stok' => 'required|integer|min:0',
            'kondisi' => 'required|string'
        ]);

        $alat = Alat::create($data);

        return response()->json([
            'status' => 'success',
            'message' => 'Alat berhasil ditambahkan',
            'data' => $alat
        ], 201);
    }

    // GET: Mengambil satu alat
    public function show($id)
    {
        $alat = Alat::findOrFail($id);

        return response()->json([
            'status' => 'success',
            'data' => $alat
        ]);
    }
}