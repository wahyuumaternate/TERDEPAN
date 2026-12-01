{{-- FR-2.10: lampiran referensi — berkas/folder Terminal Data atau link eksternal. --}}
@if ($penugasan->lampiran->isNotEmpty() || $izin['kelolaLampiran'])
    <div class="card shadow-sm border-0 mb-3" id="lampiranReferensi">
        <div class="card-header bg-white">
            <h6 class="card-title my-0 pt-2 pb-0"><i class="bi bi-paperclip me-2 text-primary"></i>Lampiran Referensi</h6>
        </div>
        <div class="card-body pt-2">
            @forelse ($penugasan->lampiran as $lampiran)
                <div class="d-flex align-items-center gap-2 py-2 {{ $loop->last ? '' : 'border-bottom' }}">
                    <i class="bi {{ match ($lampiran->jenis) { 'berkas' => 'bi-file-earmark-text', 'folder' => 'bi-folder2', default => 'bi-link-45deg' } }} fs-5 text-primary"></i>
                    <a href="{{ route('penugasan.lampiran.unduh', [$penugasan->id, $lampiran->id]) }}" class="flex-grow-1 text-truncate"
                        @if ($lampiran->jenis === 'link') target="_blank" rel="noopener noreferrer" @endif>{{ $lampiran->judul }}</a>
                    <small class="text-muted text-nowrap">{{ ucfirst($lampiran->jenis) }}</small>
                    @if ($izin['kelolaLampiran'])
                        <button type="button" class="btn btn-sm btn-outline-danger" title="Hapus lampiran"
                            onclick="hapusLampiran('{{ $lampiran->id }}')"><i class="bi bi-trash"></i></button>
                    @endif
                </div>
            @empty
                <p class="text-muted small mb-2">Belum ada lampiran.</p>
            @endforelse

            @if ($izin['kelolaLampiran'])
                <div class="border-top pt-3 mt-2">
                    <ul class="nav nav-pills nav-sm mb-2 small" role="tablist">
                        <li class="nav-item"><button type="button" class="nav-link py-1 active" data-bs-toggle="pill" data-bs-target="#lampiranLink">Link</button></li>
                        <li class="nav-item"><button type="button" class="nav-link py-1" data-bs-toggle="pill" data-bs-target="#lampiranBerkas">Berkas Terminal Data</button></li>
                    </ul>
                    <div class="tab-content">
                        <div class="tab-pane fade show active" id="lampiranLink">
                            <div class="row g-2">
                                <div class="col-md-4"><input type="text" class="form-control form-control-sm" id="lampiranJudul" placeholder="Judul" maxlength="255"></div>
                                <div class="col"><input type="url" class="form-control form-control-sm" id="lampiranUrl" placeholder="https://..."></div>
                                <div class="col-auto"><button type="button" class="btn btn-sm btn-primary" onclick="tambahLampiran({ jenis: 'link', judul: document.getElementById('lampiranJudul').value, url: document.getElementById('lampiranUrl').value })">Tambah</button></div>
                            </div>
                        </div>
                        <div class="tab-pane fade" id="lampiranBerkas">
                            <input type="search" class="form-control form-control-sm mb-2" id="cariBerkasTd" placeholder="Cari nama berkas di Terminal Data...">
                            <div id="hasilCariBerkasTd" class="list-group list-group-flush small"></div>
                        </div>
                    </div>
                </div>
                @push('scripts')
                    <script>
                        function tambahLampiran(payload) {
                            postJson(@json(route('penugasan.lampiran.store', $penugasan->id)), payload)
                                .then(data => data.success ? reloadWithMessage(data.message) : showError(data.message));
                        }

                        function hapusLampiran(id) {
                            fetch(@json(url('/penugasan/'.$penugasan->id.'/lampiran')) + '/' + id, {
                                    method: 'DELETE',
                                    headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
                                })
                                .then(r => r.json())
                                .then(data => data.success ? reloadWithMessage(data.message) : showError(data.message));
                        }

                        let jedaCariBerkas;
                        document.getElementById('cariBerkasTd')?.addEventListener('input', function() {
                            clearTimeout(jedaCariBerkas);
                            const kata = this.value.trim();
                            const hasil = document.getElementById('hasilCariBerkasTd');
                            if (kata.length < 2) {
                                hasil.innerHTML = '';
                                return;
                            }
                            jedaCariBerkas = setTimeout(async () => {
                                const res = await fetch(@json(route('terminaldata.filesData.search')) + '?per_page=8&q=' + encodeURIComponent(kata), { headers: { 'Accept': 'application/json' } });
                                const daftar = res.ok ? (await res.json()).data.data : [];
                                const escape = t => { const d = document.createElement('div'); d.textContent = t ?? ''; return d.innerHTML; };
                                hasil.innerHTML = daftar.length === 0
                                    ? '<div class="text-muted px-2">Tidak ditemukan.</div>'
                                    : daftar.map(f => `<button type="button" class="list-group-item list-group-item-action d-flex justify-content-between" data-id="${f.id}">
                                        <span class="text-truncate">${escape(f.original_name)}</span><small class="text-muted ms-2">${escape(f.folder?.name ?? '')}</small></button>`).join('');
                                hasil.querySelectorAll('button').forEach(b => b.addEventListener('click', () => tambahLampiran({ jenis: 'berkas', td_file_id: b.dataset.id })));
                            }, 300);
                        });
                    </script>
                @endpush
            @endif
        </div>
    </div>
@endif
