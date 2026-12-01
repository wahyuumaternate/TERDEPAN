{{--
    Tombol Salin (PRD FR-7.2, NFR-6). JavaScript biasa: navigator.clipboard bila tersedia,
    fallback document.execCommand('copy') untuk konteks non-HTTPS. Teks disimpan polos.
--}}
@props(['teks' => '', 'label' => 'Salin'])

<button type="button" {{ $attributes->merge(['class' => 'btn btn-sm btn-outline-secondary tombol-salin']) }}
    data-salin="{{ $teks }}" @disabled(blank($teks)) title="{{ blank($teks) ? 'Tidak ada isi untuk disalin' : 'Salin ke papan klip' }}">
    <i class="bi bi-clipboard me-1"></i><span>{{ $label }}</span>
</button>

@once
    @push('scripts')
        <script>
            (function() {
                function salinFallback(teks) {
                    const area = document.createElement('textarea');
                    area.value = teks;
                    area.setAttribute('readonly', '');
                    area.style.position = 'fixed';
                    area.style.opacity = '0';
                    document.body.appendChild(area);
                    area.select();
                    const berhasil = document.execCommand('copy');
                    document.body.removeChild(area);
                    return berhasil;
                }

                async function salin(teks) {
                    if (navigator.clipboard && window.isSecureContext) {
                        try {
                            await navigator.clipboard.writeText(teks);
                            return true;
                        } catch (e) {
                            return salinFallback(teks);
                        }
                    }
                    return salinFallback(teks);
                }

                document.addEventListener('click', async function(e) {
                    const tombol = e.target.closest('.tombol-salin');
                    if (!tombol || tombol.disabled) return;

                    const label = tombol.querySelector('span');
                    const ikon = tombol.querySelector('i');
                    const asli = label.textContent;
                    const berhasil = await salin(tombol.dataset.salin);

                    label.textContent = berhasil ? 'Tersalin' : 'Gagal';
                    ikon.className = berhasil ? 'bi bi-clipboard-check me-1' : 'bi bi-exclamation-circle me-1';
                    tombol.classList.toggle('btn-success', berhasil);
                    tombol.classList.toggle('btn-outline-secondary', !berhasil);
                    setTimeout(() => {
                        label.textContent = asli;
                        ikon.className = 'bi bi-clipboard me-1';
                        tombol.classList.remove('btn-success');
                        tombol.classList.add('btn-outline-secondary');
                    }, 1800);
                });
            })();
        </script>
    @endpush
@endonce
