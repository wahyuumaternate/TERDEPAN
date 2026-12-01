@extends('layouts.main')

@section('main')
    <div class="pagetitle">
        <h1>Bukti Dukung</h1>
        <nav>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="{{ route('penugasan.show', $tugas->id) }}">{{ Str::limit($tugas->nama_tugas, 40) }}</a>
                </li>
                <li class="breadcrumb-item active">Bukti Dukung</li>
            </ol>
        </nav>
    </div>

    <section class="section">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-cloud-upload me-2"></i>{{ $tugas->nama_tugas }}</h5>
                    </div>
                    <div class="card-body p-4">
                        @if ($tugas->buktiDukung->isNotEmpty())
                            <div class="card bg-body-tertiary mb-4">
                                <div class="card-header bg-transparent">
                                    <h6 class="mb-0"><i class="bi bi-paperclip me-2"></i>Bukti Dukung Terlampir
                                        ({{ $tugas->buktiDukung->count() }})</h6>
                                </div>
                                <div class="card-body">
                                    <div class="list-group list-group-flush">
                                        @foreach ($tugas->buktiDukung as $bukti)
                                            <div class="list-group-item bg-transparent border-0 px-0 d-flex justify-content-between align-items-center gap-2">
                                                <span class="text-truncate">
                                                    <i class="bi {{ $bukti->isLink() ? 'bi-link-45deg text-primary' : 'bi-file-earmark-text text-danger' }} me-2"></i>{{ $bukti->labelTampil() }}
                                                    @if ($bukti->is_internal)
                                                        <span class="badge bg-secondary-subtle text-secondary-emphasis ms-1">Internal</span>
                                                    @endif
                                                </span>
                                                <div class="d-flex gap-1 flex-shrink-0">
                                                    @if ($bukti->isLink())
                                                        <a href="{{ $bukti->url }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary" title="Buka link"><i class="bi bi-box-arrow-up-right"></i></a>
                                                    @elseif ($bukti->file)
                                                        <button type="button" class="btn btn-sm btn-outline-primary" title="Preview"
                                                            onclick="bukaPreviewEviden({{ Js::from($bukti->file->original_name) }}, {{ Js::from(route('terminaldata.filesData.serve', $bukti->file->id)) }}, {{ Js::from(route('terminaldata.filesData.download', $bukti->file->id)) }}, {{ $bukti->file->isImage() ? 'true' : 'false' }}, {{ $bukti->file->isPdf() ? 'true' : 'false' }})">
                                                            <i class="bi bi-eye"></i>
                                                        </button>
                                                        <a href="{{ route('terminaldata.filesData.download', $bukti->file->id) }}" class="btn btn-sm btn-outline-secondary" title="Download"><i class="bi bi-download"></i></a>
                                                    @endif
                                                    <button type="button" class="btn btn-sm btn-outline-danger" title="Hapus"
                                                        onclick="hapusBukti({{ Js::from($bukti->id) }}, {{ Js::from($bukti->labelTampil()) }})">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @endif

                        <ul class="nav nav-tabs mb-3" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabBerkas" type="button" role="tab"><i class="bi bi-cloud-upload me-1"></i>Unggah berkas</button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabLink" type="button" role="tab"><i class="bi bi-link-45deg me-1"></i>Tambah link</button>
                            </li>
                        </ul>
                        <div class="tab-content">
                        <div class="tab-pane fade show active" id="tabBerkas" role="tabpanel">
                        <form id="uploadForm">
                            <div class="alert alert-light border small mb-3">
                                <i class="bi bi-info-circle me-1"></i>File akan otomatis tersimpan rapi di folder
                                Eviden Kinerja Anda sendiri, dikelompokkan per tahun &amp; bulan.
                            </div>

                            <div class="mb-3">
                                <label class="form-label">File Bukti <span class="text-danger">*</span></label>
                                <input type="file" class="form-control" id="fileInput" required
                                    accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.gif,.bmp,.svg,.webp">
                                <small class="text-muted">Maks. 100MB — PDF, Word, Excel, PowerPoint, atau gambar</small>
                            </div>

                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" id="internalBerkas">
                                <label class="form-check-label small" for="internalBerkas">Internal — tidak ditampilkan di link bukti dukung yang dibagikan</label>
                            </div>

                            <div class="d-flex justify-content-between">
                                <a href="{{ route('penugasan.show', $tugas->id) }}" class="btn btn-outline-secondary">
                                    <i class="bi bi-arrow-left me-1"></i>Kembali
                                </a>
                                <button type="submit" class="btn btn-primary" id="btnUpload">
                                    <i class="bi bi-cloud-upload me-1"></i>Upload
                                </button>
                            </div>
                        </form>
                        </div>
                        <div class="tab-pane fade" id="tabLink" role="tabpanel">
                            <form id="linkForm">
                                <div class="alert alert-light border small mb-3">
                                    <i class="bi bi-info-circle me-1"></i>Gunakan link untuk bukti yang sudah tersimpan di tempat lain, misalnya Google Drive. Pastikan link dapat dibuka atasan.
                                </div>
                                <div class="mb-3">
                                    <label class="form-label" for="judulLink">Judul <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="judulLink" maxlength="255" required placeholder="Mis. Foto kegiatan rapat koordinasi">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label" for="urlLink">Alamat link <span class="text-danger">*</span></label>
                                    <input type="url" class="form-control" id="urlLink" maxlength="2048" required placeholder="https://...">
                                </div>
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" id="internalLink">
                                    <label class="form-check-label small" for="internalLink">Internal — tidak ditampilkan di link bukti dukung yang dibagikan</label>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <a href="{{ route('penugasan.show', $tugas->id) }}" class="btn btn-outline-secondary">
                                        <i class="bi bi-arrow-left me-1"></i>Kembali
                                    </a>
                                    <button type="submit" class="btn btn-primary" id="btnLink"><i class="bi bi-link-45deg me-1"></i>Tambah Link</button>
                                </div>
                            </form>
                        </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Modal Preview Dokumen Eviden -->
    <div class="modal fade" id="previewEvidenModal" tabindex="-1" aria-labelledby="previewEvidenModalLabel">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title text-truncate" id="previewEvidenModalLabel">Preview Dokumen</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body text-center" id="previewEvidenBody" style="min-height: 300px;"></div>
                <div class="modal-footer">
                    <a href="#" id="previewEvidenDownload" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-download me-1"></i>Download
                    </a>
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

        function bukaPreviewEviden(nama, urlServe, urlDownload, isImage, isPdf) {
            document.getElementById('previewEvidenModalLabel').textContent = nama;
            document.getElementById('previewEvidenDownload').href = urlDownload;
            const body = document.getElementById('previewEvidenBody');

            if (isImage) {
                body.innerHTML = `<img src="${urlServe}" class="img-fluid rounded" alt="${nama}">`;
            } else if (isPdf) {
                body.innerHTML = `<iframe src="${urlServe}" style="width:100%;height:75vh;border:0"></iframe>`;
            } else {
                body.innerHTML = `
                    <div class="py-5">
                        <i class="bi bi-file-earmark-text fs-1 text-muted d-block mb-2"></i>
                        <p class="text-muted mb-0">Preview tidak tersedia untuk tipe file ini.<br>Silakan download untuk membukanya.</p>
                    </div>`;
            }

            new bootstrap.Modal(document.getElementById('previewEvidenModal')).show();
        }

        function hapusBukti(fileId, nama) {
            Swal.fire({
                title: 'Hapus Bukti Dukung?',
                text: `"${nama}" akan dihapus permanen.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, Hapus',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch(`{{ url('/penugasan') }}/{{ $tugas->id }}/upload-bukti/${fileId}`, {
                            method: 'DELETE',
                            headers: {
                                'X-CSRF-TOKEN': csrfToken,
                                'Accept': 'application/json'
                            }
                        })
                        .then(r => r.json())
                        .then(data => {
                            if (data.success) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Berhasil!',
                                    text: data.message,
                                    timer: 1500,
                                    showConfirmButton: false
                                }).then(() => window.location.reload());
                            } else {
                                Swal.fire('Gagal', data.message || 'Terjadi kesalahan', 'error');
                            }
                        })
                        .catch(() => {
                            Swal.fire('Gagal', 'Terjadi kesalahan saat menghapus', 'error');
                        });
                }
            });
        }

        document.getElementById('uploadForm').addEventListener('submit', function(e) {
            e.preventDefault();

            const file = document.getElementById('fileInput').files[0];

            if (!file) {
                Swal.fire('Perhatian', 'File wajib dipilih', 'warning');
                return;
            }

            const formData = new FormData();
            formData.append('file', file);
            formData.append('is_internal', document.getElementById('internalBerkas').checked ? '1' : '0');

            const btn = document.getElementById('btnUpload');
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Mengupload...';

            fetch("{{ route('penugasan.upload-bukti', $tugas->id) }}", {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: formData
                })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil!',
                            text: data.message,
                            timer: 1500,
                            showConfirmButton: false
                        }).then(() => window.location.reload());
                    } else {
                        Swal.fire('Gagal', data.message || 'Terjadi kesalahan', 'error');
                        btn.disabled = false;
                        btn.innerHTML = '<i class="bi bi-cloud-upload me-1"></i>Upload';
                    }
                })
                .catch(() => {
                    Swal.fire('Gagal', 'Terjadi kesalahan saat mengupload', 'error');
                    btn.disabled = false;
                    btn.innerHTML = '<i class="bi bi-cloud-upload me-1"></i>Upload';
                });
        });

        document.getElementById('linkForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const btn = document.getElementById('btnLink');
            btn.disabled = true;

            fetch("{{ route('penugasan.bukti-link', $tugas->id) }}", {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        judul: document.getElementById('judulLink').value,
                        url: document.getElementById('urlLink').value,
                        is_internal: document.getElementById('internalLink').checked,
                    })
                })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({ icon: 'success', title: 'Berhasil!', text: data.message, timer: 1500, showConfirmButton: false })
                            .then(() => window.location.reload());
                    } else {
                        Swal.fire('Gagal', data.message || 'Terjadi kesalahan', 'error');
                        btn.disabled = false;
                    }
                })
                .catch(() => {
                    Swal.fire('Gagal', 'Terjadi kesalahan saat menyimpan link', 'error');
                    btn.disabled = false;
                });
        });
    </script>
@endpush
