{{--
    Tahapan SKP (Catat RHK → Pemeriksaan → Sesuai e-Kinerja) dan langkah berikutnya
    sesuai siapa yang melihat. Parameter: $skp, $milikSendiri, $bisaPeriksa.
--}}
@php
    $tahap = $skp->tahap();
    $urutanTahap = ['belum_ada_rhk' => 1, 'menunggu' => 2, 'diperbarui' => 2, 'dikembalikan' => 1, 'sesuai' => 3];
    $posisi = $urutanTahap[$tahap];
    $langkah = [
        1 => ['judul' => 'Salin RHK', 'ket' => 'dari e-Kinerja BKN'],
        2 => ['judul' => 'Pemeriksaan', 'ket' => 'oleh '.$skp->pejabatPenilai->nama],
        3 => ['judul' => 'Sesuai e-Kinerja', 'ket' => 'siap dikaitkan ke tugas'],
    ];

    if ($milikSendiri) {
        $pesan = match ($tahap) {
            'belum_ada_rhk' => ['info', 'bi-1-circle', 'Tambahkan RHK beserta indikatornya, salin persis dari SKP Anda di e-Kinerja BKN.'],
            'menunggu', 'diperbarui' => ['primary', 'bi-hourglass-split', 'SKP sedang menunggu pemeriksaan '.$skp->pejabatPenilai->nama.'. Anda tetap bisa mengisi rencana aksi.'],
            'dikembalikan' => ['warning', 'bi-exclamation-circle', 'Perbaiki SKP sesuai catatan pemeriksa. Setelah diubah, SKP otomatis menunggu pemeriksaan ulang.'],
            default => ['success', 'bi-check-circle', 'SKP sudah sesuai. Isi rencana aksi setiap bulan paling lambat tanggal '.config('penugasan.kinerja.batas_isi_rencana_aksi').' agar tugas bisa dikaitkan ke RHK.'],
        };
    } elseif ($bisaPeriksa) {
        $pesan = match ($tahap) {
            'belum_ada_rhk' => ['secondary', 'bi-hourglass', 'Pegawai belum menyalin RHK. Belum ada yang perlu diperiksa.'],
            'menunggu', 'diperbarui' => ['primary', 'bi-clipboard-check', 'Cocokkan RHK dan indikator dengan e-Kinerja BKN, lalu simpan hasil pemeriksaan di panel ini.'],
            'dikembalikan' => ['warning', 'bi-arrow-return-left', 'SKP sudah dikembalikan ke pegawai dan belum diperbaiki.'],
            default => ['success', 'bi-check-circle', 'SKP sudah Anda tandai sesuai e-Kinerja.'],
        };
    } else {
        $pesan = null;
    }
@endphp

<ol class="list-unstyled mb-0 tahapan-skp">
    @foreach ($langkah as $nomor => $item)
        @php
            $selesai = $nomor < $posisi || ($nomor === 3 && $tahap === 'sesuai');
            $aktif = $nomor === $posisi && ! $selesai;
            $perluPerbaikan = $nomor === 1 && $tahap === 'dikembalikan';
        @endphp
        <li class="d-flex gap-2 {{ $loop->last ? '' : 'pb-3' }}">
            <span class="tahapan-skp__tanda rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0
                {{ $selesai ? 'bg-success text-white' : ($perluPerbaikan ? 'bg-warning text-dark' : ($aktif ? 'bg-primary text-white' : 'bg-body-secondary text-body-secondary')) }}">
                @if ($selesai)
                    <i class="bi bi-check-lg"></i>
                @elseif ($perluPerbaikan)
                    <i class="bi bi-exclamation-lg"></i>
                @else
                    {{ $nomor }}
                @endif
            </span>
            <div class="small">
                <div class="fw-semibold {{ $aktif || $perluPerbaikan ? '' : 'text-body-secondary' }}">{{ $item['judul'] }}</div>
                <div class="text-body-secondary">{{ $item['ket'] }}</div>
            </div>
        </li>
    @endforeach
</ol>

@if ($pesan)
    <div class="alert alert-{{ $pesan[0] }} small d-flex gap-2 mt-3 mb-0">
        <i class="bi {{ $pesan[1] }}"></i>
        <div>{{ $pesan[2] }}</div>
    </div>
@endif

@if ($tahap === 'dikembalikan' && $skp->catatan_pemeriksa)
    <div class="border border-warning-subtle rounded p-2 mt-2 small">
        <div class="fw-semibold mb-1"><i class="bi bi-chat-left-text me-1"></i>Catatan {{ $skp->pemeriksa?->nama ?? 'pemeriksa' }}</div>
        <div style="white-space: pre-wrap;">{{ $skp->catatan_pemeriksa }}</div>
    </div>
@endif
