<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ImagePlus } from '@lucide/vue';
import { computed, reactive, ref, watch } from 'vue';
import MediaController from '@/actions/App/Http/Controllers/Admin/MediaController';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import Pagination from '@/components/admin/Pagination.vue';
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
import { NativeSelect } from '@/components/ui/native-select';
import { useMediaUpload } from '@/composables/useMediaUpload';
import { formatBytes, formatDate, formatDateTime } from '@/lib/format';
import { fetchMediaUsage } from '@/lib/mediaApi';
import type { Option, Paginated } from '@/types/admin';
import type { MediaItem, MediaUsageEntry } from '@/types/media';

const props = defineProps<{
    media: Paginated<MediaItem>;
    filters: { q: string; folder: string };
    folders: Option[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Media', href: MediaController.index() }],
    },
});

/* ---------- Cari dan saring ---------- */
const filter = reactive({ q: props.filters.q, folder: props.filters.folder });

function applyFilters(): void {
    router.visit(
        MediaController.index({
            query: {
                ...(filter.q.trim() ? { q: filter.q.trim() } : {}),
                ...(filter.folder ? { folder: filter.folder } : {}),
            },
        }),
        { preserveScroll: true, preserveState: true },
    );
}

/* ---------- Unggah ---------- */
const fileInput = ref<HTMLInputElement | null>(null);
const { upload, error: uploadError } = useMediaUpload('media');
const uploading = ref(false);
const progressText = ref('');
const failures = ref<string[]>([]);

async function onFiles(event: Event): Promise<void> {
    const input = event.target as HTMLInputElement;
    const files = Array.from(input.files ?? []);

    input.value = '';

    if (files.length === 0) {
        return;
    }

    uploading.value = true;
    failures.value = [];

    for (const [index, file] of files.entries()) {
        progressText.value = `Mengunggah ${index + 1} dari ${files.length}: ${file.name}`;

        if (!(await upload(file))) {
            failures.value.push(`${file.name}: ${uploadError.value}`);
        }
    }

    uploading.value = false;
    progressText.value =
        failures.value.length === files.length
            ? ''
            : `${files.length - failures.value.length} gambar terunggah.`;

    // Gambar baru tampil paling atas: kembali ke halaman pertama tanpa saringan.
    filter.q = '';
    filter.folder = '';
    router.visit(MediaController.index(), {
        only: ['media', 'folders', 'filters'],
        preserveScroll: true,
        preserveState: true,
    });
}

/* ---------- Rincian ---------- */
const selected = ref<MediaItem | null>(null);
const detailOpen = computed({
    get: () => selected.value !== null,
    set: (value) => {
        if (!value) {
            selected.value = null;
        }
    },
});
const form = reactive({ name: '', alt: '' });
const usage = ref<MediaUsageEntry[] | null>(null);
const usageError = ref(false);
const saving = ref(false);
const confirmingDelete = ref(false);
const deleteError = ref('');
let usageRequest: AbortController | null = null;

async function openDetail(item: MediaItem): Promise<void> {
    selected.value = item;
    form.name = item.name ?? '';
    form.alt = item.alt ?? '';
    usage.value = null;
    usageError.value = false;
    confirmingDelete.value = false;
    deleteError.value = '';

    usageRequest?.abort();
    usageRequest = new AbortController();

    if (item.id === null) {
        return;
    }

    try {
        usage.value = await fetchMediaUsage(item.id, usageRequest.signal);
    } catch (error) {
        if ((error as Error).name !== 'AbortError') {
            usageError.value = true;
        }
    }
}

// Setelah simpan atau unggah, daftar dimuat ulang: rincian yang terbuka mengikuti data terbaru.
watch(
    () => props.media.data,
    (rows) => {
        if (selected.value) {
            selected.value =
                rows.find((row) => row.id === selected.value?.id) ??
                selected.value;
        }
    },
);

function save(): void {
    if (!selected.value?.id) {
        return;
    }

    router.put(
        MediaController.update.url(selected.value.id),
        { name: form.name, alt: form.alt },
        {
            preserveScroll: true,
            preserveState: true,
            onStart: () => (saving.value = true),
            onFinish: () => (saving.value = false),
        },
    );
}

function destroy(): void {
    if (!selected.value?.id) {
        return;
    }

    router.delete(MediaController.destroy.url(selected.value.id), {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            selected.value = null;
        },
        onError: (errors) => {
            deleteError.value =
                errors.media ?? 'Gambar tidak dapat dihapus. Coba lagi.';
            confirmingDelete.value = false;
        },
    });
}

function label(item: MediaItem): string {
    return item.name ?? `Gambar ${formatDate(item.created_at)}`;
}

const dimensions = (item: MediaItem) =>
    item.width && item.height ? `${item.width} × ${item.height} px` : null;
</script>

<template>
    <Head title="Media" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader
            title="Pustaka media"
            description="Gambar yang pernah diunggah. Pilih ulang di artikel tanpa mengunggah lagi, dan beri teks alternatif agar terbaca pembaca layar."
        >
            <template #actions>
                <input
                    ref="fileInput"
                    type="file"
                    multiple
                    class="sr-only"
                    tabindex="-1"
                    accept="image/jpeg,image/png,image/webp"
                    aria-label="Pilih berkas gambar untuk diunggah"
                    @change="onFiles"
                />
                <Button :disabled="uploading" @click="fileInput?.click()">
                    <ImagePlus class="size-4" aria-hidden="true" />
                    {{ uploading ? 'Mengunggah…' : 'Unggah gambar' }}
                </Button>
            </template>
        </PageHeader>

        <p role="status" class="text-sm text-muted-foreground">
            {{ progressText }}
        </p>
        <ul
            v-if="failures.length"
            role="alert"
            class="list-disc space-y-1 rounded-md border border-destructive/40 bg-destructive/5 p-3 pl-7 text-sm text-destructive"
        >
            <li v-for="failure in failures" :key="failure">{{ failure }}</li>
        </ul>

        <form
            role="search"
            class="grid gap-3 sm:grid-cols-[1fr_14rem_auto] sm:items-end"
            @submit.prevent="applyFilters"
        >
            <div class="grid gap-1.5">
                <Label for="media-q">Cari gambar</Label>
                <Input
                    id="media-q"
                    v-model="filter.q"
                    type="search"
                    placeholder="Nama atau teks alternatif"
                />
            </div>
            <div class="grid gap-1.5">
                <Label for="media-folder">Jenis</Label>
                <NativeSelect id="media-folder" v-model="filter.folder">
                    <option value="">Semua jenis</option>
                    <option
                        v-for="folder in folders"
                        :key="folder.value"
                        :value="folder.value"
                    >
                        {{ folder.label }}
                    </option>
                </NativeSelect>
            </div>
            <Button type="submit" variant="secondary">Terapkan</Button>
        </form>

        <div
            v-if="media.data.length === 0"
            class="rounded-lg border border-dashed p-8 text-center text-sm text-muted-foreground"
        >
            {{
                filters.q || filters.folder
                    ? 'Tidak ada gambar yang cocok.'
                    : 'Belum ada gambar. Unggah gambar pertama, atau unggah lewat artikel dan agenda; hasilnya muncul di sini.'
            }}
        </div>

        <template v-else>
            <ul
                class="grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-6"
            >
                <li v-for="item in media.data" :key="item.id ?? item.url">
                    <button
                        type="button"
                        class="group grid w-full gap-1.5 rounded-md text-left outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                        @click="openDetail(item)"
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
                        <span class="truncate text-sm">{{ label(item) }}</span>
                        <span
                            v-if="!item.alt"
                            class="text-xs text-amber-700 dark:text-amber-400"
                            >Belum ada teks alternatif</span
                        >
                    </button>
                </li>
            </ul>

            <Pagination :paginator="media" />
        </template>

        <Dialog v-model:open="detailOpen">
            <DialogContent
                v-if="selected"
                class="max-h-[90vh] overflow-y-auto sm:max-w-3xl"
            >
                <DialogHeader>
                    <DialogTitle>{{ label(selected) }}</DialogTitle>
                    <DialogDescription>
                        {{ selected.folder_label }} ·
                        {{ formatDateTime(selected.created_at) }}
                        <template v-if="selected.uploader">
                            · oleh {{ selected.uploader }}</template
                        >
                    </DialogDescription>
                </DialogHeader>

                <div class="grid gap-5 md:grid-cols-[1fr_1fr]">
                    <div class="space-y-2">
                        <img
                            :src="selected.url"
                            :alt="selected.alt ?? ''"
                            class="max-h-80 w-full rounded-md border bg-muted object-contain"
                        />
                        <p class="text-xs text-muted-foreground">
                            <template v-if="dimensions(selected)">
                                {{ dimensions(selected) }} ·
                            </template>
                            <template v-if="selected.size">{{
                                formatBytes(selected.size)
                            }}</template>
                        </p>
                    </div>

                    <form
                        class="grid content-start gap-4"
                        @submit.prevent="save"
                    >
                        <div class="grid gap-1.5">
                            <Label for="media-name">Nama</Label>
                            <Input
                                id="media-name"
                                v-model="form.name"
                                :readonly="!selected.can.update"
                                maxlength="120"
                            />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="media-alt">Teks alternatif</Label>
                            <Input
                                id="media-alt"
                                v-model="form.alt"
                                :readonly="!selected.can.update"
                                maxlength="255"
                                aria-describedby="media-alt-help"
                            />
                            <p
                                id="media-alt-help"
                                class="text-xs text-muted-foreground"
                            >
                                Kalimat singkat yang menjelaskan isi gambar
                                untuk pembaca layar. Terisi otomatis saat gambar
                                dipakai di artikel.
                            </p>
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="media-url">Alamat gambar</Label>
                            <Input
                                id="media-url"
                                :model-value="selected.url"
                                readonly
                                @focus="
                                    ($event.target as HTMLInputElement).select()
                                "
                            />
                        </div>
                        <Button
                            v-if="selected.can.update"
                            type="submit"
                            :disabled="saving || selected.id === null"
                            class="justify-self-start"
                        >
                            {{ saving ? 'Menyimpan…' : 'Simpan perubahan' }}
                        </Button>
                    </form>
                </div>

                <section aria-labelledby="media-usage-title" class="space-y-2">
                    <h3 id="media-usage-title" class="text-sm font-medium">
                        Dipakai di
                    </h3>
                    <p v-if="usageError" class="text-sm text-muted-foreground">
                        Pemakaian gambar tidak dapat dimuat.
                    </p>
                    <p
                        v-else-if="usage === null"
                        class="text-sm text-muted-foreground"
                    >
                        Memeriksa…
                    </p>
                    <p
                        v-else-if="usage.length === 0"
                        class="text-sm text-muted-foreground"
                    >
                        Belum dipakai di mana pun.
                    </p>
                    <ul v-else class="space-y-1 text-sm">
                        <li v-for="(use, index) in usage" :key="index">
                            <span class="mr-1 text-muted-foreground"
                                >{{ use.type }}:</span
                            >
                            <a
                                v-if="use.url"
                                :href="use.url"
                                class="underline underline-offset-2"
                                >{{ use.label }}</a
                            >
                            <template v-else> {{ use.label }}</template>
                        </li>
                    </ul>
                </section>

                <div v-if="selected.can.delete" class="space-y-2 border-t pt-4">
                    <InputError :message="deleteError" />
                    <p
                        v-if="usage && usage.length > 0"
                        class="text-sm text-muted-foreground"
                    >
                        Gambar yang masih dipakai tidak bisa dihapus. Ganti atau
                        lepas gambarnya di tempat pemakaian dulu.
                    </p>
                    <div v-else-if="!confirmingDelete">
                        <Button
                            variant="ghost"
                            class="text-destructive"
                            :disabled="usage === null"
                            @click="confirmingDelete = true"
                        >
                            Hapus gambar
                        </Button>
                    </div>
                    <div
                        v-else
                        class="flex flex-wrap items-center gap-2"
                        role="group"
                        aria-label="Konfirmasi hapus"
                    >
                        <p class="text-sm">
                            Hapus gambar ini dari penyimpanan? Tidak bisa
                            dibatalkan.
                        </p>
                        <Button
                            variant="destructive"
                            size="sm"
                            @click="destroy"
                        >
                            Ya, hapus
                        </Button>
                        <Button
                            variant="secondary"
                            size="sm"
                            @click="confirmingDelete = false"
                        >
                            Batal
                        </Button>
                    </div>
                </div>
            </DialogContent>
        </Dialog>
    </div>
</template>
