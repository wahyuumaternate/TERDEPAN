{{--
    Label "Uji coba" untuk penilaian & laporan kinerja selama SOP belum ditetapkan
    Kaban (config penugasan.kinerja.sop_berlaku = false). Tidak tampil setelah SOP berlaku.
--}}
@unless (config('penugasan.kinerja.sop_berlaku'))
    <span {{ $attributes->merge(['class' => 'badge bg-warning-subtle text-warning-emphasis border border-warning-subtle']) }}
        title="Aturan penilaian belum ditetapkan dalam SOP. Hasil ini belum dapat dipakai sebagai dasar SKP resmi.">
        <i class="bi bi-exclamation-triangle me-1"></i>Uji coba
    </span>
@endunless
