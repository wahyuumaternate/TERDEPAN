{{-- Lampiran referensi berupa link saat membuat tugas (FR-2.10). Berkas/folder Terminal Data ditambahkan dari halaman detail. --}}
<div class="mb-3">
    <label class="form-label fw-semibold"><i class="bi bi-paperclip me-1"></i>Lampiran Referensi <span class="text-muted small fw-normal">(opsional)</span></label>
    <div id="lampiran{{ $akhiran }}"></div>
    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="tambahLampiranLink('{{ $akhiran }}')">
        <i class="bi bi-link-45deg me-1"></i>Tambah link
    </button>
    <div class="form-text">Berkas atau folder Terminal Data dapat dilampirkan dari halaman detail setelah tugas dibuat.</div>
</div>
