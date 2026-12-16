<?php

namespace App\Http\Requests\Admin;

use App\Enums\SurveyPeriod;
use App\Models\SurveyResult;
use App\Services\Storage\SecureDocumentService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SurveyResultRequest extends FormRequest
{
    public function authorize(): bool
    {
        $result = $this->result();

        return $result
            ? $this->user()?->can('update', $result) ?? false
            : $this->user()?->can('create', SurveyResult::class) ?? false;
    }

    /**
     * Ringkasan diketik satu butir per baris; di sini diubah menjadi daftar supaya tiap butir
     * divalidasi sendiri.
     */
    protected function prepareForValidation(): void
    {
        $highlights = $this->input('highlights');

        if (is_string($highlights)) {
            $lines = preg_split('/\R/u', $highlights) ?: [];

            $this->merge(['highlights' => array_values(array_filter(
                array_map(trim(...), $lines),
                fn (string $line): bool => $line !== '',
            ))]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'year' => ['required', 'integer', 'between:2000,'.((int) now()->format('Y') + 1)],
            'period' => ['required', Rule::enum(SurveyPeriod::class)],
            'title' => ['required', 'string', 'max:255'],
            'published_on' => ['nullable', 'date'],
            'ikm' => ['nullable', 'numeric', 'between:0,100', 'decimal:0,2'],
            'highlights' => ['nullable', 'array', 'max:'.SurveyResult::MAX_HIGHLIGHTS],
            'highlights.*' => ['string', 'max:'.SurveyResult::MAX_HIGHLIGHT_LENGTH],
            // Infografis dipilih dari pustaka media (yang juga menerima unggahan baru).
            'media_id' => ['nullable', 'integer', Rule::exists('media', 'id')],
            'remove_image' => ['boolean'],
            'image_alt' => ['nullable', 'string', 'max:255'],
            'file' => ['nullable', ...SecureDocumentService::pdfRules()],
            'remove_file' => ['boolean'],
            'is_published' => ['boolean'],
        ];
    }

    /**
     * Teks alternatif wajib bila ada gambar, dan hasil yang diterbitkan harus punya isi.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $hasImage = $this->filled('media_id') || ($this->result()?->image_path !== null && ! $this->boolean('remove_image'));
            $hasFile = $this->hasFile('file') || ($this->result()?->file_path_s3 !== null && ! $this->boolean('remove_file'));

            if ($hasImage && blank($this->input('image_alt'))) {
                $validator->errors()->add('image_alt', 'Isi teks alternatif gambar agar infografis dapat dibaca pengguna pembaca layar.');
            }

            if ($this->boolean('is_published') && ! ($this->filled('ikm') || $this->filled('highlights') || $hasImage || $hasFile)) {
                $validator->errors()->add('is_published', 'Isi minimal satu dari nilai IKM, ringkasan, infografis, atau berkas PDF sebelum menerbitkan.');
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'highlights.max' => 'Ringkasan maksimal '.SurveyResult::MAX_HIGHLIGHTS.' butir.',
            'highlights.*.max' => 'Tiap butir ringkasan maksimal '.SurveyResult::MAX_HIGHLIGHT_LENGTH.' karakter.',
            'ikm.between' => 'Nilai IKM harus antara 0 dan 100.',
            'ikm.decimal' => 'Nilai IKM maksimal dua angka di belakang koma.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'year' => 'tahun',
            'period' => 'periode',
            'title' => 'judul',
            'published_on' => 'tanggal terbit',
            'ikm' => 'nilai IKM',
            'highlights' => 'ringkasan',
            'media_id' => 'gambar dari pustaka',
            'image_alt' => 'teks alternatif gambar',
            'file' => 'berkas PDF',
        ];
    }

    private function result(): ?SurveyResult
    {
        $result = $this->route('surveyResult');

        return $result instanceof SurveyResult ? $result : null;
    }
}
