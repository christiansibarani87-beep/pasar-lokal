<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Riwayat Pesanan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">

<div class="container mt-5">

    <h3>Riwayat Pesanan PasarLokal</h3>

    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    <table class="table table-bordered bg-white mt-4">

        <thead>
            <tr>
                <th>No</th>
                <th>Pembeli</th>
                <th>Produk</th>
                <th>Jumlah</th>
                <th>Total Harga</th>
                <th>Status</th>
            </tr>
        </thead>

        <tbody>

            @forelse($orders as $order)

                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $order->nama_pembeli }}</td>
                    <td>{{ $order->product->nama_produk }}</td>
                    <td>{{ $order->jumlah }}</td>
                    <td>
                        Rp {{ number_format($order->total_harga, 0, ',', '.') }}
                    </td>
                    <td>{{ $order->status }}</td>
                </tr>

            @empty

                <tr>
                    <td colspan="6" class="text-center">
                        Belum ada pesanan.
                    </td>
                </tr>

            @endforelse

        </tbody>

    </table>

    <a href="{{ route('products.index') }}"
       class="btn btn-success">
        Kembali ke Marketplace
    </a>

</div>

</body>
</html>