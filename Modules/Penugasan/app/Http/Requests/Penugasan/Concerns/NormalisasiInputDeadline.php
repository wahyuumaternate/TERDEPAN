<?php

namespace Modules\Penugasan\Http\Requests\Penugasan\Concerns;

use Modules\Penugasan\Services\NormalisasiDeadline;

/**
 * BR-2a: gabungkan input tanggal (+ jam opsional) menjadi `Y-m-d H:i:s` WIT sebelum
 * divalidasi, sehingga rules cukup memakai `date_format:Y-m-d H:i:s`.
 */
trait NormalisasiInputDeadline
{
    protected function normalisasiDeadline(string $field, ?string $fieldJam = null): void
    {
        if (! $this->has($field)) {
            return;
        }

        $this->merge([
            $field => app(NormalisasiDeadline::class)->normalisasiUntukValidasi(
                $this->input($field),
                $fieldJam !== null ? $this->input($fieldJam) : null,
            ),
        ]);
    }

    /**
     * @return array<string, string>
     */
    protected function pesanDeadline(string $field, string $label = 'Deadline'): array
    {
        return [
            "{$field}.required" => "{$label} wajib diisi.",
            "{$field}.date_format" => "{$label} harus berupa tanggal (YYYY-MM-DD) dengan jam opsional (HH:MM).",
            "{$field}.after_or_equal" => "{$label} tidak boleh sebelum tanggal mulai.",
            "{$field}.after" => "{$label} harus setelah deadline saat ini.",
        ];
    }
}
