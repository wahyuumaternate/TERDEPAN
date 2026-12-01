<?php

namespace Modules\Penugasan\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Modules\Penugasan\Models\Penugasan;
use Modules\Penugasan\Models\PenugasanLampiran;
use Modules\TerminalData\Models\TdFile;
use Modules\TerminalData\Models\TdFolder;

/**
 * Lampiran referensi penugasan (FR-2.10). Pada penugasan grup, satu lampiran berlaku
 * untuk seluruh anggota sehingga dicatat di setiap baris penugasan grup.
 */
class LampiranPenugasanService
{
    /**
     * @param  array{jenis: string, judul?: string|null, url?: string|null, td_file_id?: string|null, td_folder_id?: string|null}  $data
     * @return Collection<int, PenugasanLampiran>
     */
    public function tambah(Penugasan $penugasan, array $data, User $actor): Collection
    {
        Gate::forUser($actor)->authorize('kelolaLampiran', $penugasan);

        return $this->tambahBanyak($this->penugasanSegrup($penugasan), [$data], $actor);
    }

    /**
     * @param  Collection<int, Penugasan>  $daftarPenugasan
     * @param  array<int, array<string, mixed>>  $daftarLampiran
     * @return Collection<int, PenugasanLampiran>
     */
    public function tambahBanyak(Collection $daftarPenugasan, array $daftarLampiran, User $actor): Collection
    {
        $dibuat = collect();

        foreach ($daftarLampiran as $data) {
            $atribut = $this->atribut($data);

            foreach ($daftarPenugasan as $penugasan) {
                $dibuat->push($penugasan->lampiran()->create($atribut + ['created_by' => $actor->id]));
            }
        }

        return $dibuat;
    }

    public function hapus(Penugasan $penugasan, PenugasanLampiran $lampiran, User $actor): void
    {
        Gate::forUser($actor)->authorize('kelolaLampiran', $penugasan);

        PenugasanLampiran::query()
            ->whereIn('penugasan_id', $this->penugasanSegrup($penugasan)->pluck('id'))
            ->where('jenis', $lampiran->jenis)
            ->where('judul', $lampiran->judul)
            ->where(fn ($query) => $lampiran->td_file_id === null ? $query->whereNull('td_file_id') : $query->where('td_file_id', $lampiran->td_file_id))
            ->where(fn ($query) => $lampiran->td_folder_id === null ? $query->whereNull('td_folder_id') : $query->where('td_folder_id', $lampiran->td_folder_id))
            ->where(fn ($query) => $lampiran->url === null ? $query->whereNull('url') : $query->where('url', $lampiran->url))
            ->delete();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function atribut(array $data): array
    {
        return match ($data['jenis']) {
            PenugasanLampiran::JENIS_BERKAS => [
                'jenis' => PenugasanLampiran::JENIS_BERKAS,
                'td_file_id' => $data['td_file_id'],
                'judul' => ($data['judul'] ?? null) ?: TdFile::findOrFail($data['td_file_id'])->original_name,
            ],
            PenugasanLampiran::JENIS_FOLDER => [
                'jenis' => PenugasanLampiran::JENIS_FOLDER,
                'td_folder_id' => $data['td_folder_id'],
                'judul' => ($data['judul'] ?? null) ?: TdFolder::findOrFail($data['td_folder_id'])->name,
            ],
            default => [
                'jenis' => PenugasanLampiran::JENIS_LINK,
                'url' => $data['url'],
                'judul' => $data['judul'],
            ],
        };
    }

    /**
     * @return Collection<int, Penugasan>
     */
    private function penugasanSegrup(Penugasan $penugasan): Collection
    {
        if ($penugasan->grup_id === null) {
            return collect([$penugasan]);
        }

        return Penugasan::query()->where('grup_id', $penugasan->grup_id)->get();
    }
}
