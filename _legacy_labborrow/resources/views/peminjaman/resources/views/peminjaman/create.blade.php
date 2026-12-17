<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Form Peminjaman</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">

<div class="container mt-5">

    <div class="card p-4">

        <h3>Form Peminjaman Alat</h3>

        @if($errors->any())
            <div class="alert alert-danger">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('peminjaman.store') }}" method="POST">

            @csrf

            <label>Nama Peminjam</label>
            <input type="text"
                   name="nama_peminjam"
                   class="form-control mb-3"
                   required>

            <label>NIM</label>
            <input type="text"
                   name="nim"
                   class="form-control mb-3"
                   required>

            <label>Tanggal Pinjam</label>
            <input type="date"
                   name="tanggal_pinjam"
                   class="form-control mb-3"
                   value="{{ date('Y-m-d') }}"
                   required>

            <label>Tanggal Kembali</label>
            <input type="date"
                   name="tanggal_kembali"
                   class="form-control mb-3">

            <label>Pilih Alat</label>
            <select name="alat_id" class="form-select mb-3" required>

                <option value="">Pilih alat</option>

                @foreach($alat as $item)
                    <option value="{{ $item->id }}">
                        {{ $item->nama_alat }}
                        (Stok: {{ $item->stok }})
                    </option>
                @endforeach

            </select>

            <label>Jumlah</label>
            <input type="number"
                   name="jumlah"
                   class="form-control mb-3"
                   min="1"
                   required>

            <button class="btn btn-success">
                Ajukan Peminjaman
            </button>

            <a href="{{ route('alat.index') }}"
               class="btn btn-secondary">
                Kembali
            </a>

        </form>

    </div>

</div>

</body>
</html>