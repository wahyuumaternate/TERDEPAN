<!doctype html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Bukti Dukung · {{ $link->pegawai->nama }}</title>
    <link href="{{ asset('assets/vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.css') }}" rel="stylesheet">
</head>
<body class="bg-body-tertiary">
    <main class="container py-4" style="max-width: 860px">
        <div class="mb-4">
            <div class="small text-body-secondary">Bukti dukung kinerja · {{ \Carbon\Carbon::create($link->tahun, $link->bulan, 1)->locale('id')->translatedFormat('F Y') }}</div>
            <h1 class="h4 mb-1">{{ $link->pegawai->nama }}</h1>
            <div class="text-body-secondary">{{ $link->pegawai->profile?->jabatan?->nama }}</div>
        </div>

        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <div class="small text-body-secondary">{{ $link->rhk ? 'Rencana Hasil Kerja' : 'Bagian' }}</div>
                <div class="fw-semibold">{{ $link->rhk?->teks_rhk ?? 'Tugas Lain-lain / kegiatan' }}</div>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <ul class="list-group list-group-flush">
                @forelse ($bukti as $item)
                    <li class="list-group-item d-flex justify-content-between align-items-start gap-3">
                        <div class="text-break">
                            @if ($item->isLink())
                                <i class="bi bi-link-45deg me-1"></i>
                                <a href="{{ $item->url }}" target="_blank" rel="noopener nofollow">{{ $item->judul ?: $item->url }}</a>
                            @else
                                <i class="bi bi-file-earmark me-1"></i>{{ $item->file?->original_name }}
                            @endif
                            <div class="small text-body-secondary">Tugas: {{ $item->penugasan?->nama_tugas }}</div>
                        </div>
                        @if (! $item->isLink() && $urlUnduh->has($item->id))
                            <a class="btn btn-sm btn-outline-primary flex-shrink-0" href="{{ $urlUnduh->get($item->id) }}"><i class="bi bi-download me-1"></i>Unduh</a>
                        @endif
                    </li>
                @empty
                    <li class="list-group-item text-body-secondary">Belum ada bukti dukung.</li>
                @endforelse
            </ul>
        </div>

        <p class="small text-body-secondary mt-3 mb-0">Halaman baca-saja dari aplikasi TERDEPAN. Tautan unduhan berlaku 30 menit; muat ulang halaman bila kedaluwarsa.</p>
    </main>
</body>
</html>
