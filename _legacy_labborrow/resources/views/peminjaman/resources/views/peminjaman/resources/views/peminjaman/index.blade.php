<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Riwayat Peminjaman</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">

<div class="container mt-5">

    <h3>Riwayat Peminjaman</h3>

    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    <table class="table table-bordered bg-white mt-3">

        <thead>
            <tr>
                <th>No</th>
                <th>Nama</th>
                <th>NIM</th>
                <th>Alat</th>
                <th>Jumlah</th>
                <th>Tanggal Pinjam</th>
                <th>Status</th>
            </tr>
        </thead>

        <tbody>

            @forelse($peminjaman as $item)

                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $item->nama_peminjam }}</td>
                    <td>{{ $item->nim }}</td>
                    <td>
                        @foreach($item->detail as $detail)
                            {{ $detail->alat->nama_alat }}<br>
                        @endforeach
                    </td>
                    <td>
                        @foreach($item->detail as $detail)
                            {{ $detail->jumlah }}<br>
                        @endforeach
                    </td>
                    <td>{{ $item->tanggal_pinjam }}</td>
                    <td>{{ $item->status }}</td>
                </tr>

            @empty

                <tr>
                    <td colspan="7" class="text-center">
                        Belum ada peminjaman.
                    </td>
                </tr>

            @endforelse

        </tbody>

    </table>

    <a href="{{ route('alat.index') }}"
       class="btn btn-primary">
        Kembali ke Data Alat
    </a>

</div>

</body>
</html>