<?php

namespace Modules\Penugasan\Services;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Modules\Penugasan\Models\Penugasan;
use Modules\Penugasan\Models\PenugasanEviden;
use Modules\TerminalData\Models\TdFile;
use Modules\TerminalData\Services\FileManagerService;

/**
 * Bukti dukung penugasan (PRD E3): berkas ke folder Eviden Kinerja pegawai atau link berjudul.
 * Pada grup kolektif bukti berlaku untuk seluruh anggota tanpa menggandakan TdFile (FR-3.5):
 * satu TdFile ditautkan ke setiap penugasan anggota, link dicatat satu baris per anggota.
 */
class BuktiDukungService
{
    public function __construct(
        private readonly EvidenFolderResolver $evidenFolderResolver,
        private readonly FileManagerService $fileManager,
    ) {}

    public function unggahBerkas(Penugasan $penugasan, UploadedFile $berkas, User $actor, bool $internal = false): PenugasanEviden
    {
        $this->pastikanBolehMengelola($penugasan, $actor, 'upload');

        // Folder ditentukan otomatis (Eviden Kinerja > Pegawai > Tahun > Bulan), bukan dipilih
        // manual, sehingga tidak perlu lewat TdFilePolicy::upload() yang mengecek bidang folder.
        $folder = $this->evidenFolderResolver->resolveForPegawai($actor);
        $namaAsli = $berkas->getClientOriginalName();
        $tersimpan = $this->fileManager->store($berkas, 'terminal-data/eviden-kinerja/'.$folder->id);

        $bukti = DB::transaction(function () use ($penugasan, $actor, $internal, $folder, $namaAsli, $tersimpan): PenugasanEviden {
            $file = TdFile::create([
                'folder_id' => $folder->id,
                'bidang_id' => $folder->bidang_id,
                'sub_bidang_id' => $folder->sub_bidang_id,
                'name' => pathinfo($namaAsli, PATHINFO_FILENAME),
                'original_name' => $namaAsli,
                'storage_path' => $tersimpan['path'],
                'disk' => $tersimpan['disk'],
                'extension' => $tersimpan['extension'],
                'mime_type' => $tersimpan['mime_type'],
                'size' => $tersimpan['size'],
                'hash' => $tersimpan['hash'],
                'version' => 1,
                'is_latest_version' => true,
                'created_by' => $actor->id,
            ]);

            return $this->catatUntukGrup($penugasan, [
                'jenis' => PenugasanEviden::JENIS_BERKAS,
                'td_file_id' => $file->id,
                'is_internal' => $internal,
                'created_by' => $actor->id,
            ]);
        });

        $folder->updateStats();

        return $bukti;
    }

    public function tambahLink(Penugasan $penugasan, string $url, string $judul, User $actor, bool $internal = false): PenugasanEviden
    {
        $this->pastikanBolehMengelola($penugasan, $actor, 'menambahkan link');

        return DB::transaction(fn (): PenugasanEviden => $this->catatUntukGrup($penugasan, [
            'jenis' => PenugasanEviden::JENIS_LINK,
            'url' => $url,
            'judul' => $judul,
            'is_internal' => $internal,
            'created_by' => $actor->id,
        ]));
    }

    /**
     * Bukti dukung milik satu tugas dihapus dari seluruh anggota grup kolektif sekaligus;
     * untuk berkas, baris TdFile-nya ikut dihapus.
     */
    public function hapus(Penugasan $penugasan, PenugasanEviden $bukti, User $actor): void
    {
        $this->pastikanBolehMengelola($penugasan, $actor, 'menghapus');

        DB::transaction(function () use ($penugasan, $bukti): void {
            if ($bukti->isLink()) {
                PenugasanEviden::query()
                    ->whereIn('penugasan_id', $this->penugasanTerkait($penugasan)->pluck('id'))
                    ->where('jenis', PenugasanEviden::JENIS_LINK)
                    ->where('url', $bukti->url)
                    ->where('judul', $bukti->judul)
                    ->delete();

                return;
            }

            $file = $bukti->file;
            PenugasanEviden::query()->where('td_file_id', $bukti->td_file_id)->delete();
            $file?->delete();
        });
    }

    /**
     * Cari bukti dukung milik tugas: id baris bukti dukung, atau id TdFile (rute lama).
     */
    public function temukan(Penugasan $penugasan, string $id): ?PenugasanEviden
    {
        return $penugasan->buktiDukung()->where('id', $id)->first()
            ?? $penugasan->buktiDukung()->where('td_file_id', $id)->first();
    }

    public function jumlahBukti(Penugasan $penugasan): int
    {
        return $penugasan->buktiDukung()->count();
    }

    private function pastikanBolehMengelola(Penugasan $penugasan, User $actor, string $aksi): void
    {
        Gate::forUser($actor)->authorize('uploadEviden', $penugasan);

        if ($penugasan->mode_grup === Penugasan::MODE_GRUP_KOLEKTIF && ! $penugasan->is_koordinator) {
            throw new AuthorizationException("Hanya koordinator grup yang bisa {$aksi} bukti dukung untuk tugas ini");
        }
    }

    /**
     * @param  array<string, mixed>  $atribut
     */
    private function catatUntukGrup(Penugasan $penugasan, array $atribut): PenugasanEviden
    {
        $milikActor = null;

        foreach ($this->penugasanTerkait($penugasan) as $tugas) {
            $bukti = PenugasanEviden::create($atribut + ['penugasan_id' => $tugas->id]);
            $milikActor ??= $tugas->is($penugasan) ? $bukti : null;
        }

        return $milikActor;
    }

    /**
     * Penugasan yang berbagi bukti dukung: semua anggota pada grup kolektif, selain itu tugas itu sendiri.
     *
     * @return Collection<int, Penugasan>
     */
    private function penugasanTerkait(Penugasan $penugasan): Collection
    {
        if ($penugasan->mode_grup !== Penugasan::MODE_GRUP_KOLEKTIF || $penugasan->grup_id === null) {
            return collect([$penugasan]);
        }

        return Penugasan::query()->where('grup_id', $penugasan->grup_id)->get()
            ->sortByDesc(fn (Penugasan $tugas): bool => $tugas->is($penugasan))
            ->values();
    }
}
