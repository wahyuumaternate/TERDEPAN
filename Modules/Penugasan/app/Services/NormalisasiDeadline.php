<?php

namespace Modules\Penugasan\Services;

use Illuminate\Support\Carbon;
use InvalidArgumentException;

/**
 * BR-2a: deadline = tanggal + jam (WIT). Input `Y-m-d` memakai jam bawaan
 * (config penugasan.kinerja.jam_deadline_bawaan, 23:59:59), `Y-m-d H:i` berdetik 00,
 * `Y-m-d H:i:s` dipakai apa adanya. Format `Y-m-d\TH:i` dari input datetime-local juga diterima.
 */
class NormalisasiDeadline
{
    public const FORMAT = 'Y-m-d H:i:s';

    public function dariInput(string $input): Carbon
    {
        $input = trim(str_replace('T', ' ', $input));
        $zona = config('app.timezone');

        $hasil = match (true) {
            (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $input) => Carbon::createFromFormat('!Y-m-d H:i:s', $input.' '.config('penugasan.kinerja.jam_deadline_bawaan', '23:59:59'), $zona),
            (bool) preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $input) => Carbon::createFromFormat('!Y-m-d H:i', $input, $zona),
            (bool) preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $input) => Carbon::createFromFormat('!Y-m-d H:i:s', $input, $zona),
            default => false,
        };

        if (! $hasil instanceof Carbon || $hasil->format('Y-m-d') !== substr($input, 0, 10)) {
            throw new InvalidArgumentException("Format deadline tidak dikenali: {$input}");
        }

        return $hasil;
    }

    /**
     * Gabungkan input tanggal dan jam terpisah (form web) lalu normalisasi. Mengembalikan
     * string apa adanya bila tidak bisa dinormalisasi, supaya rule validasi yang melaporkan.
     */
    public function normalisasiUntukValidasi(mixed $tanggal, mixed $jam = null): mixed
    {
        if (! is_string($tanggal) || trim($tanggal) === '') {
            return $tanggal;
        }

        $input = is_string($jam) && trim($jam) !== '' ? trim($tanggal).' '.trim($jam) : $tanggal;

        try {
            return $this->dariInput($input)->format(self::FORMAT);
        } catch (InvalidArgumentException) {
            return $input;
        }
    }
}
