<?php

namespace App\Models\Concerns;

use DateTimeInterface;
use Illuminate\Support\Carbon;

/**
 * Menjaga semua tanggal model dalam zona waktu aplikasi (WIT), baik saat
 * disimpan maupun saat diserialisasi ke JSON (PRD NFR-10, NFR-11).
 *
 * - Simpan: bawaan Laravel memformat tanggal apa adanya tanpa konversi zona,
 *   sehingga "05:00 UTC" tersimpan sebagai "05:00" lalu terbaca "05:00 WIT".
 *   Di sini tanggal dikonversi ke WIT lebih dulu.
 * - Serialisasi: bawaan Laravel menghasilkan UTC berakhiran "Z"; di sini
 *   menjadi WIT beserta offset, mis. "2026-12-10T14:00:00+09:00".
 */
trait SerializesDatesWithOffset
{
    /**
     * @param  mixed  $value
     */
    public function fromDateTime($value): mixed
    {
        if (empty($value)) {
            return $value;
        }

        return $this->asDateTime($value)
            ->setTimezone(config('app.timezone'))
            ->format($this->getDateFormat());
    }

    protected function serializeDate(DateTimeInterface $date): string
    {
        return Carbon::instance($date)
            ->setTimezone(config('app.timezone'))
            ->toIso8601String();
    }
}
