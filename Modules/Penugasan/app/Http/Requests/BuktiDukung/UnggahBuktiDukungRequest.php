<?php

namespace Modules\Penugasan\Http\Requests\BuktiDukung;

use Illuminate\Foundation\Http\FormRequest;

/**
 * FR-3.1: unggah berkas bukti dukung (dokumen atau foto), maks. 100MB.
 * Nama field tetap `file` mengikuti form web yang sudah ada.
 */
class UnggahBuktiDukungRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'max:102400', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png,gif,bmp,svg,webp'],
            'is_internal' => 'sometimes|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'Pilih berkas bukti dukung.',
            'file.mimes' => 'File harus berupa dokumen (PDF, Word, Excel, PowerPoint) atau gambar (JPG, PNG, GIF, dll)',
            'file.max' => 'Ukuran file maksimal 100MB',
        ];
    }
}
