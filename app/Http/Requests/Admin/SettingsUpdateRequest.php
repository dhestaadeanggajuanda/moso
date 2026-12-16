<?php

namespace App\Http\Requests\Admin;

use App\Enums\ArticleWorkflowMode;
use App\Enums\SiteLogo;
use App\Enums\SurveyProvider;
use App\Models\Setting;
use App\Support\Settings;
use App\Support\ThemeResolver;
use App\Support\WhatsAppNumber;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SettingsUpdateRequest extends FormRequest
{
    /** Key lama dipertahankan demi kompatibilitas data; isinya kini nomor WhatsApp. */
    public const WHATSAPP_KEY = 'contact.phone';

    public const WHATSAPP_MESSAGE = 'Nomor WhatsApp tidak valid. Isi nomor seluler Indonesia, mis. 0812-3456-7890 atau +62 812 3456 7890.';

    public function authorize(): bool
    {
        return $this->user()?->can('update', Setting::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * Nilai terenkripsi yang dikirim kosong berarti "tidak diubah".
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'settings' => ['required', 'array', 'max:200'],
            'settings.*.key' => [
                'required', 'string', 'max:100', 'regex:/^[a-z0-9_]+(\.[a-z0-9_]+)*$/', 'distinct',
                // Path logo hanya boleh berasal dari unggahan (SiteLogoController).
                Rule::notIn([...SiteLogo::settingKeys(), ...SurveyProvider::settingKeys(), ArticleWorkflowMode::SETTING_KEY, ThemeResolver::SETTING_KEY]),
            ],
            'settings.*.value' => ['nullable', 'string', 'max:5000'],
            'settings.*.is_encrypted' => ['boolean'],
        ];
    }

    /**
     * Nomor WhatsApp (key `contact.phone`) wajib nomor seluler Indonesia yang
     * valid saat diubah atau dikosongkan. Nilai lama yang tidak diubah (mis. telepon
     * rumah dari sebelum perubahan ini) tidak menghalangi penyimpanan pengaturan lain.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $current = (string) app(Settings::class)->get(self::WHATSAPP_KEY);

            foreach ((array) $this->input('settings') as $index => $item) {
                if (! is_array($item) || ($item['key'] ?? null) !== self::WHATSAPP_KEY) {
                    continue;
                }

                $value = trim((string) ($item['value'] ?? ''));

                if ($value !== '' && $value !== trim($current) && ! WhatsAppNumber::isValid($value)) {
                    $validator->errors()->add("settings.{$index}.value", self::WHATSAPP_MESSAGE);
                }
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'settings.*.key.regex' => 'Key hanya boleh huruf kecil, angka, garis bawah, dipisah titik (mis. contact.phone).',
            'settings.*.key.not_in' => 'Logo, alur penerbitan, tema, dan survei diatur di bagiannya masing-masing, bukan sebagai teks.',
        ];
    }
}
