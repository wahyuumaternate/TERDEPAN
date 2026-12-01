<?php

namespace Modules\Penugasan\Http\Requests\Kinerja;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Penugasan\Models\Rhk;
use Modules\Penugasan\Models\RhkIndikator;

/**
 * Dipakai untuk menambah maupun mengubah RHK. Daftar indikator dikirim lengkap dan
 * menggantikan indikator yang lama. `teks_rhk` dikecualikan dari TrimStrings
 * (bootstrap/app.php) agar tersimpan persis seperti di e-Kinerja.
 */
class SimpanRhkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'jenis' => 'required|in:'.implode(',', Rhk::JENISES),
            'teks_rhk' => 'required|string|max:5000',
            'rhk_atasan_diintervensi' => 'nullable|string|max:5000',
            'indikator' => 'required|array|min:1',
            'indikator.*.aspek' => 'required|in:'.implode(',', RhkIndikator::ASPEKS),
            'indikator.*.teks_indikator' => 'required|string|max:2000',
            'indikator.*.target' => 'required|string|max:255',
        ];
    }

    public function messages(): array
    {
        return [
            'jenis.required' => 'Jenis RHK wajib dipilih.',
            'jenis.in' => 'Jenis RHK harus Utama atau Tambahan.',
            'teks_rhk.required' => 'Teks RHK wajib diisi.',
            'indikator.required' => 'Minimal satu indikator wajib diisi.',
            'indikator.min' => 'Minimal satu indikator wajib diisi.',
            'indikator.*.aspek.required' => 'Aspek indikator wajib dipilih.',
            'indikator.*.aspek.in' => 'Aspek indikator harus kuantitas, kualitas, atau waktu.',
            'indikator.*.teks_indikator.required' => 'Teks indikator wajib diisi.',
            'indikator.*.target.required' => 'Target indikator wajib diisi.',
        ];
    }
}
