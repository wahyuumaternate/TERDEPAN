<?php

namespace Modules\Penugasan\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Modules\Penugasan\Models\JejakAudit;

class CatatJejakAudit
{
    /**
     * @param  array<string, mixed>|null  $nilaiLama
     * @param  array<string, mixed>|null  $nilaiBaru
     */
    public function catat(
        Model $model,
        string $aksi,
        ?array $nilaiLama = null,
        ?array $nilaiBaru = null,
        ?string $alasan = null,
        ?User $user = null,
    ): JejakAudit {
        return JejakAudit::create([
            'auditable_type' => $model->getMorphClass(),
            'auditable_id' => $model->getKey(),
            'aksi' => $aksi,
            'nilai_lama' => $nilaiLama,
            'nilai_baru' => $nilaiBaru,
            'alasan' => $alasan,
            'user_id' => $user?->id,
        ]);
    }

    /**
     * Jalankan perubahan ($ubah harus menyimpan model) lalu catat kolom yang benar-benar
     * berubah, dalam bentuk nilai mentah database. Mengembalikan null bila tidak ada
     * kolom yang berubah.
     *
     * @param  array<int, string>  $kolom
     * @param  callable(Model): mixed  $ubah
     */
    public function rekamPerubahan(
        Model $model,
        string $aksi,
        array $kolom,
        callable $ubah,
        ?string $alasan = null,
        ?User $user = null,
    ): ?JejakAudit {
        $sebelum = Arr::only($model->getAttributes(), $kolom);

        $ubah($model);

        $berubah = array_values(array_filter($kolom, fn (string $nama): bool => $model->wasChanged($nama)));

        if ($berubah === []) {
            return null;
        }

        $sesudah = $model->getAttributes();

        return $this->catat(
            $model,
            $aksi,
            array_combine($berubah, array_map(fn (string $nama): mixed => $sebelum[$nama] ?? null, $berubah)),
            array_combine($berubah, array_map(fn (string $nama): mixed => $sesudah[$nama] ?? null, $berubah)),
            $alasan,
            $user,
        );
    }
}
