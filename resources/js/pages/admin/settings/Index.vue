<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { Landmark, Lock } from '@lucide/vue';
import SettingController from '@/actions/App/Http/Controllers/Admin/SettingController';
import SiteLogoController from '@/actions/App/Http/Controllers/Admin/SiteLogoController';
import ConfirmDelete from '@/components/admin/ConfirmDelete.vue';
import FileField from '@/components/admin/FileField.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type SettingRow = {
    key: string;
    value: string | null;
    is_encrypted: boolean;
    has_value: boolean;
};

type LogoSlot = {
    slot: 'pemkot' | 'dinas';
    label: string;
    /** URL publik logo; null bila belum diunggah. */
    url: string | null;
};

type WorkflowOption = {
    value: 'simple' | 'review';
    label: string;
    description: string;
};

type ThemeOption = {
    value: string;
    label: string;
    description: string;
};

defineProps<{
    settings: SettingRow[];
    /** Status isian "Nomor WhatsApp" (key contact.phone) yang tersimpan. */
    whatsapp: { configured: boolean; valid: boolean };
    logos: LogoSlot[];
    workflow: {
        mode: WorkflowOption['value'];
        options: WorkflowOption[];
    };
    theme: {
        active: string;
        options: ThemeOption[];
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Pengaturan situs', href: SettingController.index() },
        ],
    },
});

function inputId(key: string): string {
    return `setting-${key.replaceAll('.', '-')}`;
}

/**
 * Key lama `contact.phone` dipertahankan demi data yang sudah ada, tetapi
 * isiannya kini nomor WhatsApp: tombol WhatsApp di situs dan tautan kontak
 * dibuat dari nomor ini.
 */
const WHATSAPP_KEY = 'contact.phone';
</script>

<template>
    <Head title="Pengaturan situs" />

    <div class="flex max-w-3xl flex-1 flex-col gap-8 p-4 md:p-6">
        <PageHeader
            title="Pengaturan situs"
            description="Identitas, kontak, dan tema situs. Hanya Super Admin yang dapat mengubah halaman ini."
        />

        <section aria-labelledby="pengaturan-alur" class="grid gap-4">
            <div>
                <h2 id="pengaturan-alur" class="text-base font-semibold">
                    Alur penerbitan artikel
                </h2>
                <p class="text-sm text-muted-foreground">
                    Berlaku untuk semua artikel di situs ini. Artikel yang sudah
                    terbit tidak berubah saat alur diganti.
                </p>
            </div>
            <Form
                v-bind="SettingController.updateWorkflow.form()"
                class="grid gap-3"
                v-slot="{ errors, processing }"
            >
                <fieldset class="grid gap-2">
                    <legend class="sr-only">Pilih alur penerbitan</legend>
                    <label
                        v-for="option in workflow.options"
                        :key="option.value"
                        class="flex cursor-pointer gap-3 rounded-md border p-3 has-[:checked]:border-primary has-[:checked]:bg-muted/50"
                    >
                        <input
                            type="radio"
                            name="mode"
                            :value="option.value"
                            :checked="option.value === workflow.mode"
                            class="mt-1 size-4 accent-primary"
                        />
                        <span class="grid gap-0.5">
                            <span class="text-sm font-medium">{{
                                option.label
                            }}</span>
                            <span class="text-sm text-muted-foreground">{{
                                option.description
                            }}</span>
                        </span>
                    </label>
                </fieldset>
                <InputError :message="errors.mode" />
                <div>
                    <Button type="submit" :disabled="processing"
                        >Simpan alur</Button
                    >
                </div>
            </Form>
        </section>

        <section
            v-if="theme.options.length > 1"
            aria-labelledby="pengaturan-tema"
            class="grid gap-4"
        >
            <div>
                <h2 id="pengaturan-tema" class="text-base font-semibold">
                    Tema situs
                </h2>
                <p class="text-sm text-muted-foreground">
                    Tampilan situs publik: beranda, berita, layanan, PPID, dan
                    E-SAKIP. Halaman yang memilih tema sendiri di form halaman
                    tidak ikut berubah.
                </p>
            </div>
            <Form
                v-bind="SettingController.updateTheme.form()"
                class="grid gap-3"
                v-slot="{ errors, processing }"
            >
                <fieldset class="grid gap-2">
                    <legend class="sr-only">Pilih tema situs</legend>
                    <label
                        v-for="option in theme.options"
                        :key="option.value"
                        class="flex cursor-pointer gap-3 rounded-md border p-3 has-[:checked]:border-primary has-[:checked]:bg-muted/50"
                    >
                        <input
                            type="radio"
                            name="theme"
                            :value="option.value"
                            :checked="option.value === theme.active"
                            class="mt-1 size-4 accent-primary"
                        />
                        <span class="grid gap-0.5">
                            <span class="text-sm font-medium">{{
                                option.label
                            }}</span>
                            <span
                                v-if="option.description"
                                class="text-sm text-muted-foreground"
                                >{{ option.description }}</span
                            >
                        </span>
                    </label>
                </fieldset>
                <InputError :message="errors.theme" />
                <div>
                    <Button type="submit" :disabled="processing"
                        >Simpan tema</Button
                    >
                </div>
            </Form>
        </section>

        <section aria-labelledby="pengaturan-logo" class="grid gap-4">
            <div>
                <h2 id="pengaturan-logo" class="text-base font-semibold">
                    Logo
                </h2>
                <p class="text-sm text-muted-foreground">
                    Tampil di header dan footer situs publik. Logo yang kosong
                    diganti lambang netral.
                </p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div
                    v-for="logo in logos"
                    :key="logo.slot"
                    class="grid content-start gap-4 rounded-lg border p-4"
                >
                    <div
                        class="flex h-28 items-center justify-center rounded-md border bg-muted/50 p-3"
                    >
                        <img
                            v-if="logo.url"
                            :src="logo.url"
                            :alt="`${logo.label} saat ini`"
                            class="max-h-full max-w-full object-contain"
                        />
                        <p
                            v-else
                            class="flex flex-col items-center gap-1.5 text-center text-sm text-muted-foreground"
                        >
                            <Landmark class="size-6" aria-hidden="true" />
                            Belum ada logo
                        </p>
                    </div>

                    <Form
                        v-bind="SiteLogoController.update.form(logo.slot)"
                        :error-bag="`logo_${logo.slot}`"
                        :options="{ preserveScroll: true }"
                        reset-on-success
                        class="grid gap-3"
                        v-slot="{ errors, processing, progress }"
                    >
                        <FileField
                            :id="`logo-${logo.slot}`"
                            name="logo"
                            :label="logo.label"
                            accept="image/png,image/webp,image/jpeg"
                            help="PNG atau WebP transparan disarankan (JPG juga bisa), maks. 2 MB, minimal 64 px. Dikonversi ke WebP."
                            required
                            :progress="progress"
                            :error="errors.logo"
                        />
                        <div>
                            <Button
                                type="submit"
                                size="sm"
                                :disabled="processing"
                            >
                                {{ logo.url ? 'Ganti logo' : 'Unggah logo' }}
                            </Button>
                        </div>
                    </Form>

                    <!-- Di luar <Form> agar tombolnya tidak ikut mengirim unggahan. -->
                    <div v-if="logo.url" class="-mt-2">
                        <ConfirmDelete
                            :action="SiteLogoController.destroy(logo.slot)"
                            :item-name="logo.label"
                            trigger-label="Hapus logo"
                        />
                    </div>
                </div>
            </div>
        </section>

        <section aria-labelledby="pengaturan-umum" class="grid gap-4">
            <h2 id="pengaturan-umum" class="text-base font-semibold">
                Identitas dan kontak
            </h2>

            <Form
                v-bind="SettingController.update.form()"
                class="grid gap-5"
                v-slot="{ errors, processing }"
            >
                <div
                    v-for="(setting, index) in settings"
                    :key="setting.key"
                    class="grid gap-1.5"
                >
                    <input
                        type="hidden"
                        :name="`settings[${index}][key]`"
                        :value="setting.key"
                    />
                    <input
                        type="hidden"
                        :name="`settings[${index}][is_encrypted]`"
                        :value="setting.is_encrypted ? 1 : 0"
                    />
                    <Label
                        :for="inputId(setting.key)"
                        class="flex items-center gap-1.5 font-mono text-xs"
                    >
                        <Lock
                            v-if="setting.is_encrypted"
                            class="size-3.5"
                            aria-hidden="true"
                        />
                        <template v-if="setting.key === WHATSAPP_KEY">
                            Nomor WhatsApp
                            <span class="text-muted-foreground"
                                >({{ setting.key }})</span
                            >
                        </template>
                        <template v-else>{{ setting.key }}</template>
                        <span v-if="setting.is_encrypted" class="sr-only"
                            >(terenkripsi)</span
                        >
                    </Label>
                    <Input
                        :id="inputId(setting.key)"
                        :name="`settings[${index}][value]`"
                        :type="setting.is_encrypted ? 'password' : 'text'"
                        :inputmode="
                            setting.key === WHATSAPP_KEY ? 'tel' : undefined
                        "
                        autocomplete="off"
                        :default-value="setting.value ?? ''"
                        :placeholder="
                            setting.is_encrypted && setting.has_value
                                ? 'Tersimpan. Kosongkan bila tidak diubah.'
                                : setting.key === WHATSAPP_KEY
                                  ? '0812-3456-7890'
                                  : ''
                        "
                        :aria-describedby="
                            setting.key === WHATSAPP_KEY
                                ? `${inputId(setting.key)}-bantuan`
                                : undefined
                        "
                    />
                    <template v-if="setting.key === WHATSAPP_KEY">
                        <p
                            :id="`${inputId(setting.key)}-bantuan`"
                            class="text-xs text-muted-foreground"
                        >
                            Nomor seluler yang aktif di WhatsApp, mis.
                            0812-3456-7890 atau +62 812 3456 7890. Dipakai untuk
                            tombol WhatsApp di situs dan tautan kontak.
                            Kosongkan bila tidak ingin menampilkannya.
                        </p>
                        <p
                            v-if="whatsapp.configured && !whatsapp.valid"
                            role="status"
                            class="text-xs font-medium text-amber-700 dark:text-amber-400"
                        >
                            Nomor yang tersimpan sekarang bukan nomor seluler
                            (mungkin telepon rumah), jadi tombol WhatsApp tidak
                            tampil dan nomor hanya ditampilkan sebagai teks.
                            Ganti dengan nomor WhatsApp agar tombolnya muncul.
                        </p>
                    </template>
                    <InputError :message="errors[`settings.${index}.value`]" />
                </div>

                <InputError :message="errors.settings" />

                <div>
                    <Button type="submit" :disabled="processing">
                        Simpan pengaturan
                    </Button>
                </div>
            </Form>
        </section>
    </div>
</template>
