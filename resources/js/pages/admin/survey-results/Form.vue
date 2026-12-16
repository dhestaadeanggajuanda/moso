<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import SurveyResultController from '@/actions/App/Http/Controllers/Admin/SurveyResultController';
import FileField from '@/components/admin/FileField.vue';
import MediaPicker from '@/components/admin/MediaPicker.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { Textarea } from '@/components/ui/textarea';
import { formatBytes } from '@/lib/format';
import type { Option } from '@/types/admin';
import type { MediaItem } from '@/types/media';

const props = defineProps<{
    result: {
        id: number;
        year: number;
        period: string;
        title: string;
        published_on: string | null;
        ikm: number | null;
        /** Ringkasan, satu butir per baris. */
        highlights: string;
        image_url: string | null;
        image_alt: string | null;
        has_file: boolean;
        file_size: number;
        is_published: boolean;
        updated_at: string | null;
    } | null;
    periods: Option[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Hasil survei', href: SurveyResultController.index() },
        ],
    },
});

const title = computed(() =>
    props.result ? 'Ubah hasil survei' : 'Tambah hasil survei',
);
const formAction = computed(() =>
    props.result
        ? SurveyResultController.update.form(props.result.id)
        : SurveyResultController.store.form(),
);
const formKey = computed(() =>
    props.result ? `${props.result.id}-${props.result.updated_at}` : 'new',
);
const currentYear = new Date().getFullYear();

// Infografis dipilih dari pustaka media; jendela pilihnya juga menerima unggahan baru.
const libraryImage = ref<MediaItem | null>(null);
const pickerOpen = ref(false);
const removeImage = ref(false);
const altText = ref(props.result?.image_alt ?? '');

const hasImage = computed(
    () =>
        libraryImage.value !== null ||
        (props.result?.image_url != null && !removeImage.value),
);

function pickLibraryImage(item: MediaItem): void {
    if (item.id === null) {
        return;
    }

    libraryImage.value = item;
    removeImage.value = false;

    // Teks alternatif dari pustaka menjadi usulan awal; pengelola bisa menyesuaikannya.
    if (altText.value.trim() === '' && item.alt) {
        altText.value = item.alt;
    }
}

/** Kesalahan butir ringkasan datang per baris (highlights.0, highlights.1, dan seterusnya). */
function highlightsError(errors: Record<string, string>): string | undefined {
    return (
        errors.highlights ??
        Object.entries(errors).find(([key]) =>
            key.startsWith('highlights.'),
        )?.[1]
    );
}
</script>

<template>
    <Head :title="title" />

    <div class="flex max-w-3xl flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader :title="title" />

        <Form
            :key="formKey"
            v-bind="formAction"
            class="grid gap-5"
            v-slot="{ errors, processing, progress }"
        >
            <div class="grid gap-5 sm:grid-cols-[9rem_1fr_11rem]">
                <div class="grid gap-1.5">
                    <Label for="year">Tahun</Label>
                    <Input
                        id="year"
                        name="year"
                        type="number"
                        inputmode="numeric"
                        min="2000"
                        max="2100"
                        required
                        :default-value="result?.year ?? currentYear"
                        :aria-invalid="!!errors.year"
                    />
                    <InputError :message="errors.year" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="period">Periode</Label>
                    <NativeSelect
                        id="period"
                        name="period"
                        required
                        :default-value="result?.period ?? 'tahunan'"
                    >
                        <option
                            v-for="period in periods"
                            :key="period.value"
                            :value="period.value"
                        >
                            {{ period.label }}
                        </option>
                    </NativeSelect>
                    <InputError :message="errors.period" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="published_on">Tanggal terbit</Label>
                    <Input
                        id="published_on"
                        name="published_on"
                        type="date"
                        :default-value="result?.published_on ?? ''"
                        :aria-invalid="!!errors.published_on"
                    />
                    <InputError :message="errors.published_on" />
                </div>
            </div>

            <div class="grid gap-1.5">
                <Label for="title">Judul</Label>
                <Input
                    id="title"
                    name="title"
                    required
                    maxlength="255"
                    placeholder="mis. Indeks Kepuasan Masyarakat Semester I Tahun 2026"
                    :default-value="result?.title"
                    :aria-invalid="!!errors.title"
                />
                <InputError :message="errors.title" />
            </div>

            <div class="grid gap-1.5">
                <Label for="ikm">Nilai IKM</Label>
                <Input
                    id="ikm"
                    name="ikm"
                    type="number"
                    inputmode="decimal"
                    min="0"
                    max="100"
                    step="0.01"
                    class="w-40"
                    :default-value="result?.ikm ?? ''"
                    aria-describedby="ikm-bantuan"
                    :aria-invalid="!!errors.ikm"
                />
                <p id="ikm-bantuan" class="text-xs text-muted-foreground">
                    Nilai IKM terkonversi (skala 0 sampai 100, maksimal dua
                    angka di belakang koma). Mutu pelayanan dihitung otomatis
                    menurut Permenpan RB No. 14 Tahun 2017: A (Sangat Baik)
                    88,31–100, B (Baik) 76,61–88,30, C (Kurang Baik)
                    65,00–76,60, D (Tidak Baik) di bawah 65,00. Kosongkan bila
                    belum ada.
                </p>
                <InputError :message="errors.ikm" />
            </div>

            <div class="grid gap-1.5">
                <Label for="highlights">Ringkasan</Label>
                <Textarea
                    id="highlights"
                    name="highlights"
                    rows="5"
                    :default-value="result?.highlights ?? ''"
                    aria-describedby="highlights-bantuan"
                    :aria-invalid="!!highlightsError(errors)"
                />
                <p
                    id="highlights-bantuan"
                    class="text-xs text-muted-foreground"
                >
                    Satu butir temuan per baris, maksimal 8 butir dan 300
                    karakter per butir. Tampil sebagai daftar poin. Opsional.
                </p>
                <InputError :message="highlightsError(errors)" />
            </div>

            <div class="grid gap-1.5">
                <Label>Infografis (opsional)</Label>
                <img
                    v-if="libraryImage"
                    :src="libraryImage.url"
                    alt=""
                    class="max-h-64 w-full max-w-sm rounded-md border object-contain"
                />
                <img
                    v-else-if="result?.image_url && !removeImage"
                    :src="result.image_url"
                    alt=""
                    class="max-h-64 w-full max-w-sm rounded-md border object-contain"
                />
                <input
                    v-if="libraryImage"
                    type="hidden"
                    name="media_id"
                    :value="libraryImage.id ?? ''"
                />
                <p v-if="libraryImage" class="text-xs text-muted-foreground">
                    Dari pustaka media:
                    {{ libraryImage.name ?? 'gambar tanpa nama' }}. Tersimpan
                    saat hasil survei disimpan.
                    <button
                        type="button"
                        class="underline underline-offset-2"
                        @click="libraryImage = null"
                    >
                        Batalkan pilihan
                    </button>
                </p>
                <InputError :message="errors.media_id" />
                <div>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        @click="pickerOpen = true"
                    >
                        {{
                            hasImage
                                ? 'Ganti gambar dari pustaka'
                                : 'Pilih gambar dari pustaka'
                        }}
                    </Button>
                </div>
                <label
                    v-if="result?.image_url && !libraryImage"
                    class="flex items-center gap-2 text-sm"
                >
                    <input
                        v-model="removeImage"
                        type="checkbox"
                        name="remove_image"
                        value="1"
                        class="size-4 accent-primary"
                    />
                    Hapus infografis
                </label>
            </div>

            <div v-show="hasImage" class="grid gap-1.5">
                <Label for="image_alt">Teks alternatif infografis</Label>
                <Input
                    id="image_alt"
                    v-model="altText"
                    name="image_alt"
                    maxlength="255"
                    placeholder='Jelaskan isi infografis, bukan sekadar "gambar"'
                    aria-describedby="image-alt-bantuan"
                    :aria-invalid="!!errors.image_alt"
                />
                <p id="image-alt-bantuan" class="text-xs text-muted-foreground">
                    Wajib bila ada gambar. Dibaca pengguna pembaca layar, mis.
                    "Grafik batang nilai IKM per unsur pelayanan".
                </p>
                <InputError :message="errors.image_alt" />
            </div>

            <FileField
                id="file"
                name="file"
                :label="
                    result?.has_file
                        ? 'Ganti laporan PDF (opsional)'
                        : 'Laporan lengkap PDF (opsional)'
                "
                accept="application/pdf"
                help="Hanya PDF, maks. 20 MB. Berkas disimpan privat dan hanya bisa diunduh publik setelah hasil survei diterbitkan."
                :error="errors.file"
                :progress="progress"
            >
                <template v-if="result?.has_file" #current>
                    <p class="text-sm">
                        Berkas saat ini: PDF
                        {{ formatBytes(result.file_size) }} ·
                        <a
                            :href="SurveyResultController.file.url(result.id)"
                            target="_blank"
                            rel="noopener"
                            class="underline underline-offset-4"
                            >lihat berkas</a
                        >
                    </p>
                </template>
            </FileField>
            <label
                v-if="result?.has_file"
                class="flex items-center gap-2 text-sm"
            >
                <input
                    type="checkbox"
                    name="remove_file"
                    value="1"
                    class="size-4 accent-primary"
                />
                Hapus laporan PDF saat ini
            </label>

            <div class="grid gap-1.5">
                <label class="flex min-h-6 items-center gap-2 text-sm">
                    <input type="hidden" name="is_published" value="0" />
                    <input
                        type="checkbox"
                        name="is_published"
                        value="1"
                        :checked="result?.is_published ?? false"
                        class="size-4 accent-primary"
                    />
                    Terbitkan (tampil di situs publik)
                </label>
                <InputError :message="errors.is_published" />
            </div>

            <div class="flex gap-2">
                <Button type="submit" :disabled="processing">Simpan</Button>
                <Button variant="ghost" as-child>
                    <Link :href="SurveyResultController.index()">Batal</Link>
                </Button>
            </div>
        </Form>

        <MediaPicker
            v-model:open="pickerOpen"
            folder="media"
            @select="pickLibraryImage"
        />
    </div>
</template>
