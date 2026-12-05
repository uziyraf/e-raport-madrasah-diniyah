<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ImportStudentRequest extends FormRequest
{
    protected $errorBag = 'import';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'import_file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'import_file.required' => 'File CSV wajib diunggah.',
            'import_file.file' => 'File import tidak valid.',
            'import_file.mimes' => 'File harus berformat CSV.',
            'import_file.max' => 'Ukuran file maksimal 2MB.',
        ];
    }
}
