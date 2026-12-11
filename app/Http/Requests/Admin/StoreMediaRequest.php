<?php

namespace App\Http\Requests\Admin;

use App\Models\Media;
use App\Services\Storage\SecureUploadService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Satu gambar untuk pustaka media (dari halaman Media, editor artikel, atau jendela pemilih).
 */
class StoreMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Media::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'image' => ['required', ...SecureUploadService::imageRules()],
            'folder' => ['nullable', 'string', Rule::in(Media::FOLDERS)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['image' => 'gambar'];
    }
}
