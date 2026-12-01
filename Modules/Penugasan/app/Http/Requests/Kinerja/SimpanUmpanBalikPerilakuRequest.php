<?php

namespace Modules\Penugasan\Http\Requests\Kinerja;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Modules\Penugasan\Enums\AspekBerakhlak;
use Modules\Penugasan\Enums\RatingEkspektasi;
use Modules\Penugasan\Models\UmpanBalikPerilaku;

/**
 * Isi lengkap formulir umpan balik perilaku. `tahun`/`bulan` diambil dari rute.
 * Rating boleh kosong agar formulir bisa disimpan bertahap; penetapan penilaian (E6)
 * mewajibkannya. Bila rating bukan Sesuai, minimal satu aspek wajib diisi (FR-5.3).
 */
class SimpanUmpanBalikPerilakuRequest extends FormRequest
{
    /**
     * Otorisasi di sini (bukan di controller) agar bukan-penilai mendapat 403 sebelum validasi.
     */
    public function authorize(): bool
    {
        $pegawai = $this->route('pegawai');

        return $pegawai instanceof User && $this->user()->can('kelola', [
            UmpanBalikPerilaku::class, $pegawai, (int) $this->route('tahun'), (int) $this->route('bulan'),
        ]);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'tahun' => $this->route('tahun'),
            'bulan' => $this->route('bulan'),
        ]);
    }

    public function rules(): array
    {
        return [
            'tahun' => 'required|integer|between:2000,2100',
            'bulan' => 'required|integer|between:1,12',
            'rating_perilaku' => ['nullable', Rule::enum(RatingEkspektasi::class)],
            'aspek' => 'nullable|array:'.implode(',', AspekBerakhlak::values()),
            'aspek.*' => 'nullable|string|max:2000',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $periode = (int) $this->input('tahun') * 12 + (int) $this->input('bulan');

            if ($periode > now()->year * 12 + now()->month) {
                $validator->errors()->add('bulan', 'Umpan balik perilaku tidak dapat diisi untuk bulan yang akan datang.');
            }

            $rating = $this->input('rating_perilaku');
            $adaIsian = collect($this->input('aspek', []))->contains(fn ($teks): bool => trim((string) $teks) !== '');

            if ($rating !== null && $rating !== RatingEkspektasi::Sesuai->value && ! $adaIsian) {
                $validator->errors()->add('aspek', 'Isi umpan balik minimal satu aspek bila rating perilaku bukan Sesuai Ekspektasi.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'rating_perilaku.enum' => 'Rating perilaku tidak dikenal.',
            'aspek.array' => 'Aspek perilaku tidak dikenal.',
            'aspek.*.max' => 'Umpan balik per aspek maksimal 2000 karakter.',
        ];
    }

    /**
     * @return array{rating_perilaku: ?string, aspek: array<string, ?string>}
     */
    public function dataUmpanBalik(): array
    {
        return [
            'rating_perilaku' => $this->validated('rating_perilaku'),
            'aspek' => $this->validated('aspek') ?? [],
        ];
    }
}
