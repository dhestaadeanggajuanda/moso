<?php

namespace App\Http\Requests\Admin;

use App\Models\Page;
use App\Services\Storage\SecureDocumentService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Unggahan PDF untuk blok Gambar atau PDF di Page Builder. Hanya pengguna yang boleh mengubah
 * halaman tersebut yang boleh mengunggah. Aturannya sama dengan PDF PPID (jenis, tanda %PDF-, 20 MB).
 */
class UploadBuilderFileRequest extends FormRequest
{
    public function authorize(): bool
    {
        $page = $this->route('page');

        return $page instanceof Page && ($this->user()?->can('update', $page) ?? false);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'file' => ['bail', 'required', ...SecureDocumentService::pdfRules()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'Pilih berkas PDF yang akan diunggah.',
            'file.file' => 'Unggahan harus berupa berkas.',
            'file.mimes' => 'Berkas harus berupa dokumen PDF.',
            'file.mimetypes' => 'Berkas harus berupa dokumen PDF.',
            'file.max' => 'Ukuran PDF maksimal 20 MB.',
            'file.uploaded' => 'Berkas gagal diunggah. Periksa ukuran berkas (maksimal 20 MB) lalu coba lagi.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['file' => 'berkas PDF'];
    }
}
