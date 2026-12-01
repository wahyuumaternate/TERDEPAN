<?php

namespace Modules\Penugasan\Http\Requests\Penugasan;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Penugasan\Http\Requests\Penugasan\Concerns\AturanLampiran;

class StoreLampiranRequest extends FormRequest
{
    use AturanLampiran;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return $this->aturanLampiran();
    }

    public function messages(): array
    {
        return $this->pesanLampiran();
    }
}
