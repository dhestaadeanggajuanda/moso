<?php

namespace App\Http\Requests\Admin;

use App\Enums\SurveyProvider;
use App\Models\Setting;
use App\Support\EmbedOrigins;
use App\Support\SpbeSurveyUrl;
use App\Support\SurveySettings;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Mengatur sumber Survei Kepuasan Masyarakat. Hanya Super Admin.
 *
 * Kedua alamat boleh tersimpan bersamaan supaya pengelola bisa berpindah penyedia tanpa
 * mengetik ulang, tetapi tiap alamat yang diisi harus sah. Alamat SPBE juga harus berada di
 * host yang sudah diizinkan admin server (CSP_FRAME_SRC) bila SPBE yang dipilih: dengan begitu
 * yang tersimpan pasti bisa dimuat peramban.
 */
class SurveySettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', Setting::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'provider' => ['required', 'string', Rule::in([SurveyProvider::NONE, ...array_column(SurveyProvider::cases(), 'value')])],
            'spbe_url' => ['nullable', 'string', 'max:500', 'required_if:provider,'.SurveyProvider::Spbe->value],
            'link_url' => ['nullable', 'string', 'max:500', 'regex:'.SurveySettings::LINK_PATTERN, 'required_if:provider,'.SurveyProvider::Link->value],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $spbe = trim((string) $this->input('spbe_url'));

            if ($spbe === '' || $validator->errors()->has('spbe_url')) {
                return;
            }

            $canonical = SpbeSurveyUrl::canonical($spbe);

            if ($canonical === null) {
                $validator->errors()->add('spbe_url', SpbeSurveyUrl::MESSAGE);
            } elseif ($this->input('provider') === SurveyProvider::Spbe->value && ! EmbedOrigins::isAllowed($canonical)) {
                $validator->errors()->add('spbe_url', 'Host '.SpbeSurveyUrl::HOST.' belum diizinkan di server ini. Minta admin server menambahkan https://'.SpbeSurveyUrl::HOST.' di CSP_FRAME_SRC, atau pilih tautan survei lain.');
            }
        }];
    }

    /**
     * Alamat SPBE yang tersimpan adalah hasil rakitan ulang, bukan masukan mentah.
     */
    public function canonicalSpbeUrl(): ?string
    {
        return SpbeSurveyUrl::canonical($this->validated('spbe_url'));
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'provider.in' => 'Pilihan penyedia survei tidak dikenal.',
            'spbe_url.required_if' => 'Isi alamat embed SPBE.',
            'link_url.required_if' => 'Isi alamat survei.',
            'link_url.regex' => SurveySettings::LINK_MESSAGE,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'provider' => 'penyedia survei',
            'spbe_url' => 'alamat embed SPBE',
            'link_url' => 'alamat survei',
        ];
    }
}
