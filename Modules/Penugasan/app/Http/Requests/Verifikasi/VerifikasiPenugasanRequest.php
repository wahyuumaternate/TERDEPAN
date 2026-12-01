<?php

namespace Modules\Penugasan\Http\Requests\Verifikasi;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Modules\Penugasan\Enums\HasilVerifikasi;
use Modules\Penugasan\Enums\RatingEkspektasi;
use Modules\Penugasan\Http\Requests\Penugasan\Concerns\NormalisasiInputDeadline;
use Modules\Penugasan\Services\NormalisasiDeadline;

/**
 * PRD FR-4.1 s.d. FR-4.6. Diterima tanpa kualitas berarti Sesuai Ekspektasi (satu klik).
 * Catatan wajib untuk Revisi, Ditolak, atau kualitas selain Sesuai. Deadline revisi
 * mengikuti BR-2a (jam opsional, bawaan 23:59:59 WIT).
 */
class VerifikasiPenugasanRequest extends FormRequest
{
    use NormalisasiInputDeadline;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalisasiDeadline('deadline_revisi', 'jam_revisi');

        if ($this->input('hasil') === HasilVerifikasi::Diterima->value && ! $this->filled('kualitas')) {
            $this->merge(['kualitas' => RatingEkspektasi::Sesuai->value]);
        }
    }

    public function rules(): array
    {
        return [
            'hasil' => ['required', Rule::enum(HasilVerifikasi::class)],
            'kualitas' => ['nullable', 'required_if:hasil,'.HasilVerifikasi::Diterima->value, Rule::enum(RatingEkspektasi::class)],
            'catatan' => ['nullable', 'string', 'max:2000'],
            'deadline_revisi' => ['nullable', 'required_if:hasil,'.HasilVerifikasi::Revisi->value, 'date_format:'.NormalisasiDeadline::FORMAT, 'after:'.now()->format(NormalisasiDeadline::FORMAT)],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $hasil = $this->input('hasil');
            $wajibCatatan = in_array($hasil, [HasilVerifikasi::Revisi->value, HasilVerifikasi::Ditolak->value], true)
                || ($hasil === HasilVerifikasi::Diterima->value && $this->input('kualitas') !== RatingEkspektasi::Sesuai->value);

            if ($wajibCatatan && trim((string) $this->input('catatan')) === '') {
                $validator->errors()->add('catatan', match ($hasil) {
                    HasilVerifikasi::Revisi->value => 'Catatan revisi wajib diisi.',
                    HasilVerifikasi::Ditolak->value => 'Alasan tugas tidak diterima wajib diisi.',
                    default => 'Catatan wajib diisi bila kualitas bukan Sesuai Ekspektasi.',
                });
            }
        });
    }

    public function messages(): array
    {
        return [
            'hasil.required' => 'Pilih hasil verifikasi.',
            'hasil.enum' => 'Hasil verifikasi harus diterima, revisi, atau ditolak.',
            'kualitas.enum' => 'Kualitas tidak dikenal.',
            ...$this->pesanDeadline('deadline_revisi', 'Deadline revisi'),
            'deadline_revisi.required_if' => 'Deadline revisi wajib diisi.',
            'deadline_revisi.after' => 'Deadline revisi harus setelah waktu sekarang.',
        ];
    }
}
