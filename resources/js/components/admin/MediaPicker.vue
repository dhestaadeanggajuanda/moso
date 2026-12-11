<script setup lang="ts">
import { ImagePlus, Search } from '@lucide/vue';
import { onBeforeUnmount, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useMediaUpload } from '@/composables/useMediaUpload';
import { formatDate } from '@/lib/format';
import { fetchMedia } from '@/lib/mediaApi';
import type { Paginated } from '@/types/admin';
import type { MediaFolder, MediaItem } from '@/types/media';

/**
 * Jendela pemilih gambar dari pustaka media, dengan unggah langsung. Memilih (atau mengunggah)
 * memancarkan `select` lalu menutup jendela; pemanggil yang memutuskan cara memakainya.
 */
const props = withDefaults(
    defineProps<{
        /** Folder tujuan unggahan dari jendela ini. */
        folder?: MediaFolder;
    }>(),
    { folder: 'media' },
);

const open = defineModel<boolean>('open', { default: false });
const emit = defineEmits<{ select: [item: MediaItem] }>();

const query = ref('');
const page = ref(1);
const result = ref<Paginated<MediaItem> | null>(null);
const loading = ref(false);
const loadError = ref('');
const fileInput = ref<HTMLInputElement | null>(null);
const { upload, processing, error: uploadError } = useMediaUpload(props.folder);

let controller: AbortController | null = null;
let timer: ReturnType<typeof setTimeout> | undefined;

async function load(): Promise<void> {
    controller?.abort();
    controller = new AbortController();
    loading.value = true;
    loadError.value = '';

    try {
        result.value = await fetchMedia(
            { q: query.value.trim(), page: page.value },
            controller.signal,
        );
    } catch (error) {
        if ((error as Error).name !== 'AbortError') {
            loadError.value =
                'Daftar gambar tidak dapat dimuat. Muat ulang halaman lalu coba lagi.';
        }
    } finally {
        loading.value = false;
    }
}

watch(open, (isOpen) => {
    if (isOpen) {
        uploadError.value = '';
        page.value = 1;
        void load();
    } else {
        controller?.abort();
    }
});

watch(query, () => {
    clearTimeout(timer);
    timer = setTimeout(() => {
        page.value = 1;
        void load();
    }, 300);
});

onBeforeUnmount(() => {
    clearTimeout(timer);
    controller?.abort();
});

function go(target: number): void {
    page.value = target;
    void load();
}

function choose(item: MediaItem): void {
    emit('select', item);
    open.value = false;
}

async function onFile(event: Event): Promise<void> {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];

    input.value = '';

    if (!file) {
        return;
    }

    const item = await upload(file);

    // Mengunggah dari jendela ini berarti ingin memakainya: langsung dipilih.
    if (item) {
        choose(item);
    }
}

function label(item: MediaItem): string {
    return item.name ?? `Gambar ${formatDate(item.created_at)}`;
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent
            class="max-h-[90vh] overflow-y-auto sm:max-w-4xl"
            aria-describedby="media-picker-description"
        >
            <DialogHeader>
                <DialogTitle>Pustaka media</DialogTitle>
                <DialogDescription id="media-picker-description">
                    Pilih gambar yang sudah pernah diunggah, atau unggah gambar
                    baru.
                </DialogDescription>
            </DialogHeader>

            <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                <div class="grid flex-1 gap-1.5">
                    <Label for="media-picker-search">Cari gambar</Label>
                    <div class="relative">
                        <Search
                            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                            aria-hidden="true"
                        />
                        <Input
                            id="media-picker-search"
                            v-model="query"
                            type="search"
                            class="pl-9"
                            placeholder="Nama atau teks alternatif"
                        />
                    </div>
                </div>
                <div>
                    <input
                        ref="fileInput"
                        type="file"
                        class="sr-only"
                        tabindex="-1"
                        accept="image/jpeg,image/png,image/webp"
                        aria-label="Pilih berkas gambar untuk diunggah"
                        @change="onFile"
                    />
                    <Button
                        type="button"
                        variant="secondary"
                        :disabled="processing"
                        @click="fileInput?.click()"
                    >
                        <ImagePlus class="size-4" aria-hidden="true" />
                        {{ processing ? 'Mengunggah…' : 'Unggah gambar baru' }}
                    </Button>
                </div>
            </div>

            <InputError :message="uploadError" />
            <p v-if="loadError" role="alert" class="text-sm text-destructive">
                {{ loadError }}
            </p>

            <p
                v-if="loading && !result"
                class="py-8 text-center text-sm text-muted-foreground"
            >
                Memuat gambar…
            </p>

            <p
                v-else-if="result && result.data.length === 0"
                class="rounded-lg border border-dashed p-8 text-center text-sm text-muted-foreground"
            >
                {{
                    query.trim()
                        ? 'Tidak ada gambar yang cocok dengan pencarian.'
                        : 'Pustaka masih kosong. Unggah gambar pertama.'
                }}
            </p>

            <ul
                v-else-if="result"
                class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4"
                :aria-busy="loading"
            >
                <li v-for="item in result.data" :key="item.id ?? item.url">
                    <button
                        type="button"
                        class="group grid w-full gap-1.5 rounded-md text-left outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                        @click="choose(item)"
                    >
                        <span
                            class="block aspect-square overflow-hidden rounded-md border bg-muted"
                        >
                            <img
                                :src="item.url"
                                alt=""
                                loading="lazy"
                                class="size-full object-cover transition-transform group-hover:scale-105"
                            />
                        </span>
                        <span class="truncate text-xs">{{ label(item) }}</span>
                    </button>
                </li>
            </ul>

            <nav
                v-if="result && result.last_page > 1"
                aria-label="Halaman pustaka"
                class="flex items-center justify-between gap-3"
            >
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    :disabled="loading || page <= 1"
                    @click="go(page - 1)"
                >
                    Sebelumnya
                </Button>
                <p class="text-sm text-muted-foreground">
                    Halaman {{ result.current_page }} dari
                    {{ result.last_page }}
                </p>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    :disabled="loading || page >= result.last_page"
                    @click="go(page + 1)"
                >
                    Berikutnya
                </Button>
            </nav>
        </DialogContent>
    </Dialog>
</template>
