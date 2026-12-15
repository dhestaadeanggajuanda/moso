<script setup lang="ts">
import { FileText } from '@lucide/vue';
import { ref } from 'vue';
import {
    MAX_PDF_BYTES,
    useBlockFileUpload,
} from '@/Builder/useBlockFileUpload';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { formatBytes } from '@/lib/format';

/**
 * Satu berkas PDF blok: nama dan ukuran berkas terpilih, unggah atau ganti, dan hapus. Pemanggil
 * menyimpan uuid-nya di props blok. Berkas masuk bucket privat dan hanya bisa dibuka pengunjung
 * lewat halaman yang menerbitkannya.
 */
const props = defineProps<{
    pageId: number;
    /** Id unik di halaman, untuk pesan bantuan dan galat. */
    idPrefix: string;
    /** Pesan galat untuk berkas (dari validasi simpan di server). */
    fileError?: string;
}>();

const fileId = defineModel<string | null>('fileId', { required: true });

const {
    http: upload,
    upload: uploadFile,
    known,
} = useBlockFileUpload(() => props.pageId);

const clientError = ref<string | null>(null);

function onFileChange(event: Event): void {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    input.value = '';

    if (!file) {
        return;
    }

    clientError.value = null;

    if (file.size > MAX_PDF_BYTES) {
        clientError.value = `Ukuran berkas ${formatBytes(file.size)}, melebihi batas 20 MB.`;

        return;
    }

    uploadFile(file, (id) => {
        fileId.value = id;
    });
}
</script>

<template>
    <div class="grid gap-2">
        <span class="text-sm font-medium">Berkas PDF</span>

        <p
            v-if="fileId"
            class="flex items-start gap-2 rounded-md border p-3 text-sm"
            role="status"
        >
            <FileText
                class="mt-0.5 size-4 shrink-0 text-muted-foreground"
                aria-hidden="true"
            />
            <span class="min-w-0 break-words">
                <template v-if="known[fileId]">
                    {{ known[fileId].name }}
                    <span class="text-muted-foreground">
                        · PDF {{ formatBytes(known[fileId].size) }}
                    </span>
                </template>
                <template v-else>Berkas PDF terpilih</template>
            </span>
        </p>
        <p v-else class="text-sm text-muted-foreground">
            Belum ada berkas yang diunggah.
        </p>

        <div class="flex flex-wrap items-center gap-2">
            <label
                class="inline-flex min-h-9 w-fit cursor-pointer items-center rounded-md border px-3 py-1.5 text-sm font-medium focus-within:ring-2 focus-within:ring-ring hover:bg-accent"
            >
                {{
                    upload.processing
                        ? `Mengunggah… ${upload.progress?.percentage ?? 0}%`
                        : fileId
                          ? 'Ganti PDF'
                          : 'Unggah PDF'
                }}
                <input
                    type="file"
                    accept="application/pdf,.pdf"
                    class="sr-only"
                    :disabled="upload.processing"
                    :aria-describedby="`${idPrefix}-file-help`"
                    @change="onFileChange"
                />
            </label>
            <Button
                v-if="fileId"
                type="button"
                variant="outline"
                size="sm"
                :disabled="upload.processing"
                @click="fileId = null"
            >
                Lepas berkas
            </Button>
        </div>

        <p :id="`${idPrefix}-file-help`" class="text-xs text-muted-foreground">
            Hanya PDF, maksimal 20 MB. Berkas disimpan di penyimpanan privat dan
            hanya bisa dibuka lewat halaman ini selama halamannya terbit.
        </p>
        <InputError :message="clientError ?? upload.errors.file ?? fileError" />
    </div>
</template>
