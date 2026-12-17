<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Alat LabBorrow</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">

<div class="container mt-5">

    <h2>LabBorrow - Data Alat Laboratorium</h2>
    <p>Sistem Peminjaman Alat Laboratorium</p>

    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="card p-4 mb-4">

        <h5>Tambah Alat</h5>

        <form action="{{ route('alat.store') }}" method="POST">

            @csrf

            <input type="text"
                   name="nama_alat"
                   class="form-control mb-3"
                   placeholder="Nama alat"
                   required>

            <input type="text"
                   name="kategori"
                   class="form-control mb-3"
                   placeholder="Kategori"
                   required>

            <input type="number"
                   name="stok"
                   class="form-control mb-3"
                   placeholder="Jumlah stok"
                   min="0"
                   required>

            <select name="kondisi" class="form-select mb-3">
                <option value="Baik">Baik</option>
                <option value="Rusak">Rusak</option>
            </select>

            <button class="btn btn-primary">
                Simpan Alat
            </button>

        </form>

    </div>

    <div class="card p-4">

        <h5>Daftar Inventaris</h5>

        <table class="table table-bordered table-striped mt-3">

            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Alat</th>
                    <th>Kategori</th>
                    <th>Stok</th>
                    <th>Kondisi</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>

                @forelse($alat as $item)

                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $item->nama_alat }}</td>
                        <td>{{ $item->kategori }}</td>
                        <td>{{ $item->stok }}</td>
                        <td>{{ $item->kondisi }}</td>

                        <td>
                            <form action="{{ route('alat.destroy', $item->id) }}"
                                  method="POST"
                                  onsubmit="return confirm('Hapus alat ini?')">

                                @csrf
                                @method('DELETE')

                                <button class="btn btn-danger btn-sm">
                                    Hapus
                                </button>

                            </form>
                        </td>
                    </tr>

                @empty

                    <tr>
                        <td colspan="6" class="text-center">
                            Belum ada data alat.
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

        <a href="{{ route('peminjaman.create') }}"
           class="btn btn-success">
            Pinjam Alat
        </a>

        <a href="{{ route('peminjaman.index') }}"
           class="btn btn-outline-primary mt-2">
            Riwayat Peminjaman
        </a>

    </div>

</div>

</body>
</html>