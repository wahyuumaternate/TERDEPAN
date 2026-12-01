<?php

namespace Modules\Penugasan\Services;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Penugasan\Enums\KetepatanWaktu;
use Modules\Penugasan\Models\HistoriRevisi;
use Modules\Penugasan\Models\Penugasan;
use Modules\Penugasan\Models\PerpanjanganWaktu;
use Modules\Penugasan\Models\Progress;
use Modules\Penugasan\Models\RiwayatPenolakan;
use Modules\Penugasan\Notifications\PenugasanBaruNotification;
use Modules\Penugasan\Notifications\PenugasanDinilaiNotification;
use Modules\Penugasan\Notifications\PenugasanRevisiNotification;
use Modules\Penugasan\Rules\RencanaAksiMilikPenerima;

/**
 * Logic inti alur Penugasan, dipakai bersama oleh Api\PenugasanController
 * dan controller web (PenugasanController/TeamController) supaya kedua sisi
 * tidak lagi menduplikasi aturan bisnis secara manual (akar penyebab web
 * pernah drift dari API — lihat docs/plan/08 §4.2).
 */
class PenugasanActionService
{
    public function __construct(
        private readonly HitungKeterlambatan $hitungKeterlambatan,
        private readonly AtasanMandiriEligibility $atasanMandiriEligibility,
        private readonly LampiranPenugasanService $lampiranService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function aturanNilai(): array
    {
        return [
            'realisasi_persen' => 'required|numeric|min:0|max:100',
            'bobot_persen' => 'sometimes|numeric|min:0|max:100',
            'catatan_validasi' => 'nullable|string',
        ];
    }

    /**
     * Buat satu penugasan (mandiri atau ditugaskan atasan ke satu pegawai).
     *
     * @param  array<string, mixed>  $validated
     */
    public function buat(array $validated, User $pembuat): Penugasan
    {
        $isSelfInitiated = ((int) $validated['pegawai_id']) === $pembuat->id;
        $pemberiTugasId = $pembuat->id;
        $target = null;

        if ($isSelfInitiated) {
            if (empty($validated['atasan_id'])) {
                throw ValidationException::withMessages([
                    'atasan_id' => 'Pilih salah satu atasan yang berhak menyetujui tugas mandiri ini.',
                ]);
            }

            $atasan = User::findOrFail($validated['atasan_id']);

            if (! $this->atasanMandiriEligibility->bolehDipilih($pembuat, $atasan)) {
                throw ValidationException::withMessages([
                    'atasan_id' => 'Atasan yang dipilih tidak berhak menyetujui tugas mandiri Anda.',
                ]);
            }

            $pemberiTugasId = $atasan->id;
        } else {
            Gate::forUser($pembuat)->authorize('create', Penugasan::class);
            $target = User::findOrFail($validated['pegawai_id']);
            Gate::forUser($pembuat)->authorize('assignTo', [Penugasan::class, $target]);
        }

        $penerima = $target ?? $pembuat;
        $this->validasiRencanaAksi($validated['rencana_aksi_id'] ?? null, $penerima, $validated['tanggal_selesai'], $validated['jenis']);

        $penugasan = Penugasan::create([
            ...Arr::except($validated, ['atasan_id', 'jam_selesai', 'lampiran', 'prioritas', 'bobot_persen']),
            'rencana_aksi_id' => $validated['rencana_aksi_id'] ?? null,
            'pemberi_tugas_id' => $pemberiTugasId,
            'is_mandiri' => $isSelfInitiated,
            'deadline_terbaru' => $validated['tanggal_selesai'],
            'status' => Penugasan::STATUS_PENDING,
            'status_approval' => $isSelfInitiated ? Penugasan::APPROVAL_PENDING : null,
        ]);

        $this->lampiranService->tambahBanyak(collect([$penugasan]), $validated['lampiran'] ?? [], $pembuat);

        // Tugas mandiri: pembuat adalah pegawai itu sendiri, tidak perlu diberi tahu soal
        // tugas yang baru saja ia buat sendiri — cuma notify kalau benar-benar ditugaskan atasan.
        $target?->notify(new PenugasanBaruNotification($penugasan));

        return $penugasan;
    }

    /**
     * Beri satu tugas ke lebih dari satu pegawai sekaligus (kolektif/per_orang).
     *
     * @param  array<string, mixed>  $validated
     * @return Collection<int, Penugasan>
     */
    public function buatGrup(array $validated, User $pembuat): Collection
    {
        if ($validated['mode_grup'] === Penugasan::MODE_GRUP_KOLEKTIF
            && ! in_array((int) $validated['koordinator_id'], array_map('intval', $validated['pegawai_ids']), true)) {
            throw ValidationException::withMessages([
                'koordinator_id' => 'Koordinator harus salah satu dari pegawai_ids.',
            ]);
        }

        Gate::forUser($pembuat)->authorize('create', Penugasan::class);

        foreach ($validated['pegawai_ids'] as $pegawaiId) {
            Gate::forUser($pembuat)->authorize('assignTo', [Penugasan::class, User::findOrFail($pegawaiId)]);
        }

        $rencanaAksiIds = $validated['rencana_aksi_ids'] ?? [];
        foreach ($validated['pegawai_ids'] as $pegawaiId) {
            $this->validasiRencanaAksi($rencanaAksiIds[$pegawaiId] ?? null, User::findOrFail($pegawaiId), $validated['tanggal_selesai'], $validated['jenis'], "rencana_aksi_ids.{$pegawaiId}");
        }

        $grupId = (string) Str::uuid();

        $daftar = collect($validated['pegawai_ids'])->map(function ($pegawaiId) use ($validated, $pembuat, $grupId, $rencanaAksiIds) {
            $penugasan = Penugasan::create([
                'pegawai_id' => $pegawaiId,
                'pemberi_tugas_id' => $pembuat->id,
                'is_mandiri' => false,
                'grup_id' => $grupId,
                'mode_grup' => $validated['mode_grup'],
                'is_koordinator' => $validated['mode_grup'] === Penugasan::MODE_GRUP_KOLEKTIF
                    && (int) $pegawaiId === (int) $validated['koordinator_id'],
                'jenis' => $validated['jenis'],
                'rencana_aksi_id' => $rencanaAksiIds[$pegawaiId] ?? null,
                'nama_tugas' => $validated['nama_tugas'],
                'deskripsi' => $validated['deskripsi'],
                'alasan_penugasan' => $validated['alasan_penugasan'] ?? null,
                'tanggal_mulai' => $validated['tanggal_mulai'],
                'tanggal_selesai' => $validated['tanggal_selesai'],
                'deadline_terbaru' => $validated['tanggal_selesai'],
                'target_value' => $validated['target_value'] ?? null,
                'satuan' => $validated['satuan'] ?? null,
                'status' => Penugasan::STATUS_PENDING,
            ]);

            $penugasan->pegawai->notify(new PenugasanBaruNotification($penugasan));

            return $penugasan;
        })->values();

        $this->lampiranService->tambahBanyak($daftar, $validated['lampiran'] ?? [], $pembuat);

        return $daftar;
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function perbarui(Penugasan $penugasan, array $validated, User $actor): Penugasan
    {
        Gate::forUser($actor)->authorize('update', $penugasan);

        // Tugas mandiri yang Ditolak: edit berarti diajukan ulang (aturan E3)
        if ($penugasan->is_mandiri && $penugasan->status === Penugasan::STATUS_DITOLAK) {
            $validated['status'] = Penugasan::STATUS_PENDING;
            $validated['status_approval'] = Penugasan::APPROVAL_PENDING;
            $validated['alasan_reject'] = null;
        }

        $validated = Arr::except($validated, ['jam_selesai', 'prioritas', 'bobot_persen']);

        if (isset($validated['tanggal_selesai'])) {
            $validated['deadline_terbaru'] = $validated['tanggal_selesai'];
        }

        if (array_key_exists('rencana_aksi_id', $validated)) {
            $this->validasiRencanaAksi(
                $validated['rencana_aksi_id'],
                $penugasan->pegawai,
                $validated['deadline_terbaru'] ?? $penugasan->deadline_terbaru,
                $penugasan->jenis,
            );
        }

        $penugasan->update($validated);

        return $penugasan;
    }

    public function hapus(Penugasan $penugasan, User $actor): void
    {
        Gate::forUser($actor)->authorize('delete', $penugasan);
        $penugasan->delete();
    }

    /**
     * FR-2.3: tugas pokok ASN yang belum terkait rencana aksi wajib dikaitkan saat diterima.
     * Pada grup kolektif kaitan tidak disalin ke anggota (FR-2.6).
     */
    public function terima(Penugasan $penugasan, User $actor, ?string $rencanaAksiId = null): Penugasan
    {
        Gate::forUser($actor)->authorize('terima', $penugasan);
        $this->tolakJikaBukanKoordinatorGrup($penugasan, 'Hanya koordinator grup yang bisa menerima tugas ini');

        if ($penugasan->status !== Penugasan::STATUS_PENDING) {
            throw ValidationException::withMessages([
                'status' => 'Penugasan hanya bisa diterima jika berstatus pending',
            ]);
        }

        if ($rencanaAksiId !== null) {
            $this->validasiRencanaAksi($rencanaAksiId, $penugasan->pegawai, $penugasan->deadline_terbaru, $penugasan->jenis);
        } elseif ($penugasan->rencana_aksi_id === null && $penugasan->wajibRencanaAksi()) {
            throw ValidationException::withMessages([
                'rencana_aksi_id' => 'Pilih rencana aksi Anda untuk tugas pokok ini sebelum menerimanya.',
            ]);
        }

        $update = ['status' => Penugasan::STATUS_PROSES, 'diterima_at' => now()];
        $penugasan->update($update + ($rencanaAksiId !== null ? ['rencana_aksi_id' => $rencanaAksiId] : []));
        $this->cascadeKeGrup($penugasan, $update);

        return $penugasan;
    }

    /**
     * Menolak tugas TIDAK langsung menghapus record — status jadi Ditolak dengan masa
     * tenggang (Penugasan::MASA_TENGGANG_PENOLAKAN_JAM) sebelum job terjadwal
     * (PurgeTugasDitolak) benar-benar menghapusnya (soft delete). Selama masa tenggang,
     * penolakan bisa dibatalkan lewat batalkanPenolakan() — menghindari kasus "koordinator/
     * pegawai salah klik tolak" yang sebelumnya tidak bisa diurungkan sama sekali.
     */
    public function tolak(Penugasan $penugasan, User $actor, string $alasanPenolakan): void
    {
        Gate::forUser($actor)->authorize('tolak', $penugasan);
        $this->tolakJikaBukanKoordinatorGrup($penugasan, 'Hanya koordinator grup yang bisa menolak tugas ini');

        if ($penugasan->status !== Penugasan::STATUS_PENDING) {
            throw ValidationException::withMessages([
                'status' => 'Hanya penugasan berstatus pending yang bisa ditolak',
            ]);
        }

        $anggotaIds = $penugasan->mode_grup === Penugasan::MODE_GRUP_KOLEKTIF
            ? $penugasan->grupAnggota->pluck('id')->push($penugasan->id)->values()
            : collect([$penugasan->id]);

        $ditolakPada = now();
        $update = [
            'status' => Penugasan::STATUS_DITOLAK,
            'alasan_reject' => $alasanPenolakan,
            'ditolak_pada' => $ditolakPada,
        ];

        $penugasan->update($update);
        $this->cascadeKeGrup($penugasan, $update);

        RiwayatPenolakan::create([
            'grup_id' => $penugasan->grup_id,
            'penugasan_ids' => $anggotaIds->all(),
            'ditolak_oleh' => $actor->id,
            'alasan_reject' => $alasanPenolakan,
            'ditolak_pada' => $ditolakPada,
        ]);
    }

    /**
     * Membatalkan penolakan selama masih dalam masa tenggang — mengembalikan status ke
     * Pending seperti semula. Lihat Penugasan::masihBisaBatalkanPenolakan().
     */
    public function batalkanPenolakan(Penugasan $penugasan, User $actor): Penugasan
    {
        Gate::forUser($actor)->authorize('batalkanPenolakan', $penugasan);
        $this->tolakJikaBukanKoordinatorGrup($penugasan, 'Hanya koordinator grup yang bisa membatalkan penolakan tugas ini');

        $update = [
            'status' => Penugasan::STATUS_PENDING,
            'alasan_reject' => null,
            'ditolak_pada' => null,
        ];

        $penugasan->update($update);
        $this->cascadeKeGrup($penugasan, $update);

        RiwayatPenolakan::whereJsonContains('penugasan_ids', $penugasan->id)
            ->whereNull('dibatalkan_pada')
            ->whereNull('dieksekusi_pada')
            ->latest('ditolak_pada')
            ->first()
            ?->update(['dibatalkan_pada' => now()]);

        return $penugasan->fresh();
    }

    /**
     * FR-3.3: minimal satu bukti dukung (berkas atau link). FR-3.4: capaian kuantitas wajib
     * dilaporkan bila tugas punya target.
     */
    public function submit(Penugasan $penugasan, User $actor, float|string|null $capaianKuantitas = null): Penugasan
    {
        Gate::forUser($actor)->authorize('submit', $penugasan);
        $this->tolakJikaBukanKoordinatorGrup($penugasan, 'Hanya koordinator grup yang bisa mengajukan Selesai untuk tugas ini');

        if (! in_array($penugasan->status, [Penugasan::STATUS_PROSES, Penugasan::STATUS_REVISI, Penugasan::STATUS_TERLAMBAT], true)) {
            throw ValidationException::withMessages([
                'status' => 'Penugasan hanya bisa diajukan Selesai dari status proses, revisi, atau terlambat',
            ]);
        }

        if ($penugasan->buktiDukung()->count() === 0) {
            throw ValidationException::withMessages([
                'bukti' => 'Tambahkan minimal satu bukti dukung (berkas atau link) terlebih dahulu',
            ]);
        }

        if ($penugasan->target_value !== null && ($capaianKuantitas === null || $capaianKuantitas === '')) {
            throw ValidationException::withMessages([
                'capaian_kuantitas' => 'Laporkan capaian kuantitas tugas ini (target '.(float) $penugasan->target_value.' '.$penugasan->satuan.').',
            ]);
        }

        $selesaiAt = now();
        // Progress otomatis 100% saat diajukan Selesai — sebelumnya nilai ini hanya berubah lewat
        // catatan progress manual, jadi bar-nya bisa tampak < 100% padahal tugas sudah selesai.
        $update = [
            'status' => Penugasan::STATUS_SELESAI,
            'tanggal_diselesaikan' => $selesaiAt,
            'progress_persen' => 100,
            'capaian_kuantitas' => $capaianKuantitas === '' ? null : $capaianKuantitas,
            'diajukan_selesai_pertama_at' => $penugasan->diajukan_selesai_pertama_at ?? $selesaiAt,
            ...$this->ketepatanWaktuSaatSubmit($penugasan, $selesaiAt),
        ];
        $penugasan->update($update);
        $this->cascadeKeGrup($penugasan, $update);

        return $penugasan;
    }

    /**
     * Atasan mengisi realisasi tugas berstatus Selesai yang belum pernah dinilai.
     *
     * @param  array<string, mixed>  $validated
     */
    public function nilai(Penugasan $penugasan, array $validated, User $actor): Penugasan
    {
        Gate::forUser($actor)->authorize('nilai', $penugasan);

        if ($penugasan->bobot_persen === null && ! array_key_exists('bobot_persen', $validated)) {
            throw ValidationException::withMessages([
                'bobot_persen' => 'Bobot belum pernah diisi, wajib disertakan saat menilai.',
            ]);
        }

        $bobotPersen = (float) ($validated['bobot_persen'] ?? $penugasan->bobot_persen);
        $realisasiPersen = (float) $validated['realisasi_persen'];

        $deadline = $penugasan->deadline_terbaru ?? $penugasan->tanggal_selesai;
        $tanggalDiselesaikan = $penugasan->tanggal_diselesaikan ?? now();
        $persentaseTerlambat = $this->hitungKeterlambatan->persentase($deadline, $tanggalDiselesaikan);

        $nilaiAwal = round(($bobotPersen * $realisasiPersen) / 100, 2);
        $nilaiAkhir = $penugasan->hitungNilaiAkhir($nilaiAwal, $persentaseTerlambat);

        $update = [
            'bobot_persen' => $bobotPersen,
            'realisasi_persen' => $realisasiPersen,
            'nilai_awal' => $nilaiAwal,
            'persentase_terlambat' => $persentaseTerlambat,
            'nilai_akhir' => $nilaiAkhir,
            'hasil_validasi' => Penugasan::VALIDASI_DITERIMA,
            'catatan_validasi' => $validated['catatan_validasi'] ?? null,
            'validator_id' => $actor->id,
            'validated_at' => now(),
        ];

        // bobot_persen tidak lagi fillable (FR-2.1), tetapi alur nilai lama masih memakainya sampai E4.
        $penugasan->forceFill($update)->save();
        $this->cascadeKeGrup($penugasan, $update);

        $penugasan = $penugasan->fresh();
        $penugasan->pegawai->notify(new PenugasanDinilaiNotification($penugasan));

        return $penugasan;
    }

    /**
     * Atasan memberi revisi pasca-Selesai, hanya sebelum dinilai (aturan E8).
     *
     * @param  array<string, mixed>  $validated
     */
    public function revisi(Penugasan $penugasan, array $validated, User $actor): Penugasan
    {
        Gate::forUser($actor)->authorize('revisi', $penugasan);

        $revisiKe = HistoriRevisi::where('penugasan_id', $penugasan->id)->max('revisi_ke');
        $atributRevisi = [
            'revisi_ke' => ($revisiKe ?? 0) + 1,
            'tanggal_revisi' => now(),
            'catatan_revisi' => $validated['catatan_revisi'],
            'deadline_revisi' => $validated['deadline_baru'],
            'direvisi_oleh' => $actor->id,
        ];

        HistoriRevisi::create($atributRevisi + [
            'penugasan_id' => $penugasan->id,
            'pegawai_id' => $penugasan->pegawai_id,
        ]);

        $update = [
            'status' => Penugasan::STATUS_REVISI,
            'deadline_terbaru' => $validated['deadline_baru'],
            'tanggal_diselesaikan' => null,
        ];

        $penugasan->update($update);
        $this->cascadeKeGrup($penugasan, $update);

        // Catatan revisi bukan field skalar — tidak ikut cascadeKeGrup(), jadi buat baris
        // HistoriRevisi baru per anggota grup juga, supaya timeline setiap anggota menampilkan
        // catatan & deadline revisi yang sama, bukan cuma status yang berubah tanpa detailnya.
        if ($penugasan->mode_grup === Penugasan::MODE_GRUP_KOLEKTIF) {
            foreach ($penugasan->grupAnggota as $anggota) {
                HistoriRevisi::create($atributRevisi + [
                    'penugasan_id' => $anggota->id,
                    'pegawai_id' => $anggota->pegawai_id,
                ]);
                $anggota->pegawai->notify(new PenugasanRevisiNotification($anggota));
            }
        }

        $penugasan = $penugasan->fresh();
        $penugasan->pegawai->notify(new PenugasanRevisiNotification($penugasan));

        return $penugasan;
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function approveMandiri(Penugasan $penugasan, array $validated, User $actor): Penugasan
    {
        Gate::forUser($actor)->authorize('approveMandiri', $penugasan);

        if ($penugasan->status !== Penugasan::STATUS_PENDING) {
            throw ValidationException::withMessages([
                'status' => 'Tugas mandiri ini sudah diproses sebelumnya',
            ]);
        }

        $validated = Arr::except($validated, ['jam_deadline', 'prioritas', 'bobot_persen']);
        $deadline = $validated['deadline_terbaru'] ?? $penugasan->deadline_terbaru;

        if (array_key_exists('rencana_aksi_id', $validated)) {
            $this->validasiRencanaAksi($validated['rencana_aksi_id'], $penugasan->pegawai, $deadline, $penugasan->jenis);
        }

        if (($validated['rencana_aksi_id'] ?? $penugasan->rencana_aksi_id) === null && $penugasan->wajibRencanaAksi()) {
            throw ValidationException::withMessages([
                'rencana_aksi_id' => 'Tugas pokok ini belum dikaitkan ke rencana aksi pegawai. Pilih rencana aksinya sebelum menyetujui.',
            ]);
        }

        $penugasan->update([
            ...$validated,
            'status' => Penugasan::STATUS_PROSES,
            'status_approval' => Penugasan::APPROVAL_DITERIMA,
            'diterima_at' => now(),
        ]);

        return $penugasan->fresh();
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function rejectMandiri(Penugasan $penugasan, array $validated, User $actor): Penugasan
    {
        Gate::forUser($actor)->authorize('rejectMandiri', $penugasan);

        if ($penugasan->status !== Penugasan::STATUS_PENDING) {
            throw ValidationException::withMessages([
                'status' => 'Tugas mandiri ini sudah diproses sebelumnya',
            ]);
        }

        $penugasan->update([
            'status' => Penugasan::STATUS_DITOLAK,
            'status_approval' => Penugasan::APPROVAL_DITOLAK,
            'alasan_reject' => $validated['alasan_reject'],
        ]);

        return $penugasan->fresh();
    }

    /**
     * Pegawai mengajukan perpanjangan waktu (aturan E7), maks. 3x disetujui.
     *
     * @param  array<string, mixed>  $validated
     */
    public function ajukanPerpanjangan(Penugasan $penugasan, array $validated, User $actor): PerpanjanganWaktu
    {
        Gate::forUser($actor)->authorize('ajukanPerpanjangan', $penugasan);
        $this->tolakJikaBukanKoordinatorGrup($penugasan, 'Hanya koordinator grup yang bisa mengajukan perpanjangan waktu untuk tugas ini');

        $jumlahDisetujui = $penugasan->perpanjanganWaktu()->where('status', PerpanjanganWaktu::STATUS_DISETUJUI)->count();

        if ($jumlahDisetujui >= 3) {
            throw ValidationException::withMessages([
                'deadline_diminta' => 'Batas perpanjangan waktu (3x) sudah tercapai',
            ]);
        }

        return PerpanjanganWaktu::create([
            'penugasan_id' => $penugasan->id,
            'pegawai_id' => $penugasan->pegawai_id,
            'deadline_lama' => $penugasan->deadline_terbaru ?? $penugasan->tanggal_selesai,
            'deadline_diminta' => $validated['deadline_diminta'],
            'alasan_pengajuan' => $validated['alasan_pengajuan'],
            'status' => PerpanjanganWaktu::STATUS_MENUNGGU,
            'ke_berapa' => $jumlahDisetujui + 1,
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function putuskanPerpanjangan(Penugasan $penugasan, string $perpanjanganId, bool $disetujui, array $validated, User $actor): PerpanjanganWaktu
    {
        Gate::forUser($actor)->authorize('putuskanPerpanjangan', $penugasan);

        $pengajuan = $penugasan->perpanjanganWaktu()->where('id', $perpanjanganId)->firstOrFail();

        if ($pengajuan->status !== PerpanjanganWaktu::STATUS_MENUNGGU) {
            throw ValidationException::withMessages([
                'status' => 'Pengajuan perpanjangan ini sudah diputuskan sebelumnya',
            ]);
        }

        if ($disetujui) {
            $pengajuan->update([
                'status' => PerpanjanganWaktu::STATUS_DISETUJUI,
                'deadline_disetujui' => $validated['deadline_disetujui'],
                'catatan_atasan' => $validated['catatan_atasan'] ?? null,
                'disetujui_oleh_id' => $actor->id,
            ]);

            $update = ['deadline_terbaru' => $validated['deadline_disetujui']];
            $penugasan->update($update);
            $this->cascadeKeGrup($penugasan, $update);
        } else {
            $pengajuan->update([
                'status' => PerpanjanganWaktu::STATUS_DITOLAK,
                'catatan_atasan' => $validated['catatan_atasan'] ?? null,
                'disetujui_oleh_id' => $actor->id,
            ]);
        }

        return $pengajuan->fresh();
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function updateProgress(Penugasan $penugasan, array $validated, User $actor): Penugasan
    {
        if ($actor->id !== $penugasan->pegawai_id) {
            throw new AuthorizationException('Tidak memiliki izin untuk melakukan aksi ini');
        }
        $this->tolakJikaBukanKoordinatorGrup($penugasan, 'Hanya koordinator grup yang bisa mencatat progress untuk tugas ini');

        $atributProgress = [
            'tanggal' => now()->toDateString(),
            'progress_persen' => $validated['progress_persen'],
            'deskripsi_kegiatan' => $validated['deskripsi_kegiatan'],
            'kendala' => $validated['kendala'] ?? null,
        ];

        Progress::create($atributProgress + [
            'penugasan_id' => $penugasan->id,
            'pegawai_id' => $penugasan->pegawai_id,
        ]);

        $update = ['progress_persen' => $validated['progress_persen']];
        $penugasan->update($update);
        $this->cascadeKeGrup($penugasan, $update);

        // Progress bukan field skalar (ada baris histori per pencatatan), jadi tidak ikut
        // cascadeKeGrup() yang cuma mass-update kolom — buat baris Progress baru per anggota
        // grup juga, sama seperti pola sinkronisasi bukti eviden (PenugasanController::uploadBukti()).
        if ($penugasan->mode_grup === Penugasan::MODE_GRUP_KOLEKTIF) {
            foreach ($penugasan->grupAnggota as $anggota) {
                Progress::create($atributProgress + [
                    'penugasan_id' => $anggota->id,
                    'pegawai_id' => $anggota->pegawai_id,
                ]);
            }
        }

        return $penugasan->fresh();
    }

    /**
     * FR-2.6 / plan E2 §3.4: penerima mengaitkan atau memilih ulang rencana aksinya sendiri
     * (anggota grup, atau setelah deadline pindah bulan). Null melepas kaitan, kecuali
     * tugas pokok ASN yang sudah diterima.
     */
    public function kaitkanRencanaAksi(Penugasan $penugasan, ?string $rencanaAksiId, User $actor): Penugasan
    {
        Gate::forUser($actor)->authorize('kaitkanRencanaAksi', $penugasan);

        if ($rencanaAksiId === null && $penugasan->wajibRencanaAksi() && $penugasan->status !== Penugasan::STATUS_PENDING) {
            throw ValidationException::withMessages([
                'rencana_aksi_id' => 'Tugas pokok wajib tetap terkait ke salah satu rencana aksi.',
            ]);
        }

        $this->validasiRencanaAksi($rencanaAksiId, $penugasan->pegawai, $penugasan->deadline_terbaru, $penugasan->jenis);

        $penugasan->update(['rencana_aksi_id' => $rencanaAksiId]);

        return $penugasan->fresh(['rencanaAksi.rhk']);
    }

    /**
     * BR-2: dibandingkan sampai detik terhadap deadline terbaru. Sekali terlambat tetap
     * terlambat — pengajuan ulang yang tepat waktu tidak menghapus keterlambatan sebelumnya.
     *
     * @return array{ketepatan_waktu: KetepatanWaktu, menit_terlambat: int, hari_terlambat: int}
     */
    private function ketepatanWaktuSaatSubmit(Penugasan $penugasan, CarbonInterface $diajukan): array
    {
        $deadline = $penugasan->deadline_terbaru ?? $penugasan->tanggal_selesai;
        $menit = $this->hitungKeterlambatan->menitTerlambat($deadline, $diajukan);
        $hari = $this->hitungKeterlambatan->hariTerlambat($deadline, $diajukan);

        if ($penugasan->ketepatan_waktu === KetepatanWaktu::Terlambat) {
            return [
                'ketepatan_waktu' => KetepatanWaktu::Terlambat,
                'menit_terlambat' => max($menit, (int) $penugasan->menit_terlambat),
                'hari_terlambat' => max($hari, (int) $penugasan->hari_terlambat),
            ];
        }

        return [
            'ketepatan_waktu' => $menit > 0 ? KetepatanWaktu::Terlambat : KetepatanWaktu::TepatWaktu,
            'menit_terlambat' => $menit,
            'hari_terlambat' => $hari,
        ];
    }

    private function validasiRencanaAksi(?string $rencanaAksiId, ?User $penerima, CarbonInterface|string|null $deadline, string $jenis, string $field = 'rencana_aksi_id'): void
    {
        if ($rencanaAksiId === null || $rencanaAksiId === '') {
            return;
        }

        $deadline = is_string($deadline) ? Carbon::parse($deadline, config('app.timezone')) : $deadline;
        $pesan = (new RencanaAksiMilikPenerima($penerima, $deadline, $jenis))->periksa($rencanaAksiId);

        if ($pesan !== null) {
            throw ValidationException::withMessages([$field => $pesan]);
        }
    }

    /**
     * Mode Kolektif: hanya koordinator yang boleh bertindak atas nama grup (§9.1 poin 4).
     */
    private function tolakJikaBukanKoordinatorGrup(Penugasan $penugasan, string $pesan): void
    {
        if ($penugasan->mode_grup === Penugasan::MODE_GRUP_KOLEKTIF && ! $penugasan->is_koordinator) {
            throw new AuthorizationException($pesan);
        }
    }

    /**
     * Cascade perubahan status/nilai/deadline ke seluruh anggota grup pada mode Kolektif.
     *
     * @param  array<string, mixed>  $attrs
     */
    private function cascadeKeGrup(Penugasan $penugasan, array $attrs): void
    {
        if ($penugasan->mode_grup === Penugasan::MODE_GRUP_KOLEKTIF) {
            $penugasan->grupAnggota()->update($attrs);
        }
    }
}
