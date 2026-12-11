<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { useBlockImageUpload } from '@/Builder/useBlockImageUpload';
import MediaPicker from '@/components/admin/MediaPicker.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { altFromFileName } from '@/lib/altText';
import type { MediaItem } from '@/types/media';

/**
 * Satu foto blok: pratinjau, unggah, pilih dari Pustaka Media, dan teks
 * alternatif. Dipakai blok yang memiliki foto (Galeri Foto, Profil Pimpinan);
 * pemanggil menyimpan `path` dan `alt` di props blok.
 */
const props = withDefaults(
    defineProps<{
        pageId: number;
        imageBaseUrl: string;
        /** Id unik di halaman, untuk label dan pesan bantuan. */
        idPrefix: string;
        label?: string;
        /** Pesan galat untuk foto dan teks alternatif (dari validasi server). */
        pathError?: string;
        altError?: string;
        altLabel?: string;
        altPlaceholder?: string;
    }>(),
    {
        label: 'Foto',
        altLabel: 'Teks alternatif foto',
        altPlaceholder: 'Jelaskan isi foto singkat',
        pathError: undefined,
        altError: undefined,
    },
);

const path = defineModel<string | null>('path', { required: true });
const alt = defineModel<string | null>('alt', { required: true });

const { http: upload, upload: uploadImage } = useBlockImageUpload(
    () => props.pageId,
);

const previewUrl = computed(() =>
    path.value ? `${props.imageBaseUrl}/${path.value}` : null,
);

function onFileChange(event: Event): void {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];

    if (!file) {
        return;
    }

    uploadImage(file, (uploaded) => {
        path.value = uploaded;
    });
    input.value = '';
}

// Pustaka hanya ditawarkan kepada yang boleh membukanya (izin media.upload).
const canUseLibrary = computed(() => !!usePage().props.auth.can.media);
const pickerOpen = ref(false);

function pickFromLibrary(item: MediaItem): void {
    path.value = item.path;

    // Teks alternatif dari pustaka; ketikan yang sudah ada tidak ditimpa.
    if (!alt.value?.trim()) {
        alt.value = item.alt ?? (altFromFileName(item.name ?? '') || null);
    }
}
</script>

<template>
    <div class="grid gap-2">
        <span class="text-sm font-medium">{{ label }}</span>
        <img
            v-if="previewUrl"
            :src="previewUrl"
            :alt="alt ?? `Pratinjau ${label.toLowerCase()}`"
            class="aspect-video w-full rounded-md border object-cover"
        />
        <label
            class="inline-flex w-fit cursor-pointer items-center rounded-md border px-3 py-1.5 text-sm font-medium focus-within:ring-2 focus-within:ring-ring hover:bg-accent"
        >
            {{
                upload.processing
                    ? `Mengunggah… ${upload.progress?.percentage ?? 0}%`
                    : previewUrl
                      ? 'Ganti foto'
                      : 'Unggah foto'
            }}
            <input
                type="file"
                accept="image/jpeg,image/png,image/webp"
                class="sr-only"
                :disabled="upload.processing"
                @change="onFileChange"
            />
        </label>
        <Button
            v-if="canUseLibrary"
            type="button"
            variant="outline"
            size="sm"
            class="w-fit"
            @click="pickerOpen = true"
        >
            Pilih dari pustaka
        </Button>
        <InputError :message="upload.errors.image ?? pathError" />

        <div class="grid gap-1.5">
            <Label :for="`${idPrefix}-alt`">{{ altLabel }}</Label>
            <Input
                :id="`${idPrefix}-alt`"
                v-model="alt"
                maxlength="160"
                :placeholder="altPlaceholder"
                :aria-invalid="!!altError"
            />
            <InputError :message="altError" />
        </div>

        <MediaPicker
            v-if="canUseLibrary"
            v-model:open="pickerOpen"
            folder="page-builder"
            @select="pickFromLibrary"
        />
    </div>
</template>
