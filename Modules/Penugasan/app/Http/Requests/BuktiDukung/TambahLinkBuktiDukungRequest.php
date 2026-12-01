<?php

namespace Modules\Penugasan\Http\Requests\BuktiDukung;

use Illuminate\Foundation\Http\FormRequest;

/**
 * FR-3.2: bukti dukung berupa link (mis. Google Drive) dengan judul.
 */
class TambahLinkBuktiDukungRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'url' => 'required|url:http,https|max:2048',
            'judul' => 'required|string|max:255',
            'is_internal' => 'sometimes|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'url.required' => 'Alamat link wajib diisi.',
            'url.url' => 'Alamat link harus diawali http:// atau https://.',
            'judul.required' => 'Judul link wajib diisi.',
        ];
    }
}
