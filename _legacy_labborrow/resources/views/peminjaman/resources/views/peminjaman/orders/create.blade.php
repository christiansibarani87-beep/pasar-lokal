<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pemesanan Produk</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">

<div class="container mt-5">

    <div class="card p-4">

        <h3>Form Pemesanan</h3>

        <div class="alert alert-info">
            Produk: {{ $product->nama_produk }}<br>
            Harga: Rp {{ number_format($product->harga, 0, ',', '.') }}<br>
            Stok: {{ $product->stok }}
        </div>

        @if($errors->any())
            <div class="alert alert-danger">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('orders.store', $product->id) }}"
              method="POST">

            @csrf

            <label>Nama Pembeli</label>
            <input type="text" name="nama_pembeli"
                   class="form-control mb-3" required>

            <label>Nomor HP</label>
            <input type="text" name="nomor_hp"
                   class="form-control mb-3" required>

            <label>Jumlah</label>
            <input type="number" name="jumlah"
                   class="form-control mb-3"
                   min="1" max="{{ $product->stok }}" required>

            <label>Alamat Pengiriman</label>
            <textarea name="alamat"
                      class="form-control mb-3" required></textarea>

            <button class="btn btn-success">
                Buat Pesanan
            </button>

            <a href="{{ route('products.show', $product->id) }}"
               class="btn btn-secondary">
                Kembali
            </a>

        </form>

    </div>

</div>

</body>
</html>