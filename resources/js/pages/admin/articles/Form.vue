<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { TriangleAlert } from '@lucide/vue';
import { computed, nextTick, ref, watch } from 'vue';
import ArticleController from '@/actions/App/Http/Controllers/Admin/ArticleController';
import AiDraftDialog from '@/Admin/AiDraft/AiDraftDialog.vue';
import RichTextEditor from '@/Admin/Editor/RichTextEditor.vue';
import ActionButtons from '@/Admin/Workflow/ActionButtons.vue';
import ConfirmDelete from '@/components/admin/ConfirmDelete.vue';
import MediaPicker from '@/components/admin/MediaPicker.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import InputError from '@/components/InputError.vue';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { altFromFileName } from '@/lib/altText';
import { formatDateTime } from '@/lib/format';
import type {
    AiDraftApplication,
    AiDraftOptions,
    CategoryOption,
    StatusValue,
    WorkflowAction,
} from '@/types/admin';
import type { MediaItem } from '@/types/media';

type ArticleForm = {
    id: number;
    title: string;
    slug: string;
    excerpt: string | null;
    body: string;
    image_url: string | null;
    image_alt: string | null;
    status: StatusValue;
    category_ids: number[];
    updated_at: string | null;
    can: { delete: boolean };
    actions: WorkflowAction[];
    /** Catatan revisi terakhir (teks polos), hanya saat status perlu revisi. */
    revision_note: {
        body: string;
        user: string;
        created_at: string | null;
    } | null;
    /** Format datetime-local (zona waktu aplikasi), null bila belum pernah terbit. */
    published_at: string | null;
};

const props = defineProps<{
    article: ArticleForm | null;
    categories: CategoryOption[];
    ai: AiDraftOptions;
    /** Nilai awal dari server; tanggal terbit = sekarang (zona waktu aplikasi). */
    defaults: { published_at: string };
    publishing: {
        mode: 'simple' | 'review';
        /** Dihitung ArticlePolicy di server; frontend hanya menampilkan. */
        can_publish: boolean;
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Artikel', href: ArticleController.index() }],
    },
});

const isEdit = computed(() => props.article !== null);
const formAction = computed(() =>
    props.article
        ? ArticleController.update.form(props.article.id)
        : ArticleController.store.form(),
);
const removeImage = ref(false);

// Sebagian besar input memakai default-value (tidak terkontrol). Setelah simpan, Inertia
// memakai ulang komponen ini, jadi form dipasang ulang agar menampilkan nilai versi server
// (body tersanitasi, slug yang dibuat otomatis).
const formKey = computed(() =>
    props.article ? `${props.article.id}-${props.article.updated_at}` : 'new',
);

// Isian yang bisa diisi asisten AI memakai v-model, tetapi tetap ber-`name`
// sehingga <Form> membaca nilainya seperti input biasa.
const title = ref('');
const excerpt = ref('');
const body = ref('');
const imageAlt = ref('');
const selectedCategoryIds = ref<number[]>([]);
const imageFile = ref<File | null>(null);
// Gambar utama yang dipilih dari pustaka media (menggantikan unggahan berkas).
const libraryImage = ref<MediaItem | null>(null);
const pickerOpen = ref(false);
const imageInput = ref<HTMLInputElement | null>(null);
const aiDraftId = ref<string | null>(null);
const publishedAt = ref('');
// Teks alternatif yang terisi otomatis dari nama berkas; diganti lagi bila penulis memilih berkas lain.
let autoImageAlt = '';
// Tombol Terbitkan mengisi input tersembunyi "publish" sebelum form terkirim.
const publishIntent = ref(false);
const isPublished = computed(() => props.article?.status.value === 'published');
const canPublishNow = computed(
    () => props.publishing.can_publish && !isPublished.value,
);
const headerDescription = computed(() =>
    props.publishing.mode === 'simple'
        ? 'Tulis artikel lalu klik Terbitkan, atau simpan sebagai draf dulu. Tulisan Kontributor diterbitkan oleh Editor.'
        : 'Artikel baru tersimpan sebagai draf. Simpan perubahan dulu, lalu ajukan untuk direview Editor sebelum diterbitkan Approver.',
);

watch(
    formKey,
    () => {
        title.value = props.article?.title ?? '';
        excerpt.value = props.article?.excerpt ?? '';
        body.value = props.article?.body ?? '';
        imageAlt.value = props.article?.image_alt ?? '';
        selectedCategoryIds.value = [...(props.article?.category_ids ?? [])];
        imageFile.value = null;
        libraryImage.value = null;
        aiDraftId.value = null;
        publishedAt.value =
            props.article?.published_at ?? props.defaults.published_at;
        autoImageAlt = '';
        publishIntent.value = false;
    },
    { immediate: true },
);

/** Penanda data belum pasti dari draf AI; server menolak pengajuan selama masih ada. */
const hasUnconfirmedPlaceholder = computed(() =>
    /\[perlu dikonfirmasi:/i.test(body.value),
);

/**
 * Kirim form dengan publish=1. Input tersembunyi baru berubah setelah Vue
 * memperbarui DOM, jadi tunggu nextTick sebelum mengirim, lalu kembalikan ke 0
 * agar tombol Simpan (atau Enter) berikutnya tidak ikut menerbitkan.
 */
async function submitAndPublish(event: MouseEvent): Promise<void> {
    const form = (event.currentTarget as HTMLButtonElement).form;
    const untouchedDate =
        !isPublished.value && publishedAt.value === props.defaults.published_at;

    publishIntent.value = true;

    // Tanggal yang tidak diubah penulis adalah jam saat halaman dibuka, bisa berjam-jam lalu:
    // kosongkan agar server memakai waktu saat tombol ditekan.
    if (untouchedDate) {
        publishedAt.value = '';
    }

    await nextTick();
    form?.requestSubmit();
    publishIntent.value = false;

    if (untouchedDate) {
        publishedAt.value = props.defaults.published_at;
    }
}

function onImageChange(event: Event): void {
    const file = (event.target as HTMLInputElement).files?.[0] ?? null;
    imageFile.value = file;

    // Berkas baru didahulukan server; lepas pilihan pustaka agar tampilan tidak menyesatkan.
    if (file) {
        libraryImage.value = null;
    }

    // Isi teks alternatif dari nama berkas, tetapi jangan menimpa ketikan penulis.
    if (
        file &&
        (imageAlt.value.trim() === '' || imageAlt.value === autoImageAlt)
    ) {
        autoImageAlt = altFromFileName(file.name);
        imageAlt.value = autoImageAlt;
    }
}

function pickLibraryImage(item: MediaItem): void {
    if (item.id === null) {
        return;
    }

    libraryImage.value = item;
    removeImage.value = false;
    imageFile.value = null;

    if (imageInput.value) {
        imageInput.value.value = '';
    }

    // Teks alternatif dari pustaka; bila belum ada, dari nama gambar. Ketikan penulis tidak ditimpa.
    if (imageAlt.value.trim() === '' || imageAlt.value === autoImageAlt) {
        autoImageAlt = item.alt ?? altFromFileName(item.name ?? '');
        imageAlt.value = autoImageAlt;
    }
}

function applyAiDraft(application: AiDraftApplication): void {
    body.value = application.body;

    if (application.excerpt !== undefined) {
        excerpt.value = application.excerpt;
    }

    if (application.imageAlt !== undefined) {
        imageAlt.value = application.imageAlt;
    }

    if (application.title !== undefined) {
        title.value = application.title;
    }

    if (application.categoryIds.length > 0) {
        selectedCategoryIds.value = [...application.categoryIds];
    }

    aiDraftId.value = application.draftId;
}
</script>

<template>
    <Head :title="isEdit ? 'Ubah artikel' : 'Tulis artikel'" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader
            :title="isEdit ? 'Ubah artikel' : 'Tulis artikel'"
            :description="headerDescription"
        >
            <template #actions>
                <StatusBadge v-if="article" :status="article.status" />
                <Button v-if="article" variant="outline" size="sm" as-child>
                    <Link :href="ArticleController.show(article.id)">
                        Riwayat dan tinjauan
                    </Link>
                </Button>
            </template>
        </PageHeader>

        <Alert v-if="article?.revision_note" variant="destructive">
            <AlertTitle>
                Catatan revisi dari {{ article.revision_note.user }}
                <span class="font-normal text-muted-foreground">
                    · {{ formatDateTime(article.revision_note.created_at) }}
                </span>
            </AlertTitle>
            <AlertDescription class="whitespace-pre-line text-foreground">
                {{ article.revision_note.body }}
            </AlertDescription>
        </Alert>

        <ActionButtons
            v-if="article && article.actions.length"
            :article-id="article.id"
            :article-title="article.title"
            :actions="article.actions"
        />

        <Form
            :key="formKey"
            v-bind="formAction"
            class="grid gap-6 lg:grid-cols-[1fr_20rem]"
            v-slot="{ errors, processing, progress }"
        >
            <div class="grid content-start gap-5">
                <!-- Draf AI yang dipakai; ditautkan ke artikel hanya bila milik pengguna yang sama (dicek server). -->
                <input
                    type="hidden"
                    name="ai_draft_id"
                    :value="aiDraftId ?? ''"
                />

                <div class="grid gap-1.5">
                    <Label for="title">Judul</Label>
                    <Input
                        id="title"
                        v-model="title"
                        name="title"
                        required
                        maxlength="255"
                        :aria-invalid="!!errors.title"
                    />
                    <InputError :message="errors.title" />
                </div>

                <div class="grid gap-1.5">
                    <Label for="excerpt">Ringkasan (opsional)</Label>
                    <Textarea
                        id="excerpt"
                        v-model="excerpt"
                        name="excerpt"
                        rows="2"
                        maxlength="500"
                        aria-describedby="excerpt-help"
                        :aria-invalid="!!errors.excerpt"
                    />
                    <p id="excerpt-help" class="text-xs text-muted-foreground">
                        Satu atau dua kalimat inti. Tampil di kartu daftar
                        berita, sebagai paragraf pembuka artikel, dan sebagai
                        deskripsi di hasil pencarian Google. Dikosongkan pun
                        tidak apa-apa: diambil otomatis dari awal isi artikel.
                        <span class="tabular-nums"
                            >{{ excerpt.length }}/500</span
                        >
                    </p>
                    <InputError :message="errors.excerpt" />
                </div>

                <div class="grid gap-1.5">
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <Label id="body-label" for="body-editor">
                            Isi artikel
                        </Label>
                        <AiDraftDialog
                            v-if="ai.enabled"
                            :article-id="article?.id ?? null"
                            :title="title"
                            :description="excerpt"
                            :image-file="imageFile"
                            :existing-image-url="
                                article?.image_url && !removeImage
                                    ? article.image_url
                                    : null
                            "
                            :kinds="ai.kinds"
                            :current="{
                                body,
                                excerpt,
                                imageAlt,
                                hasCategories: selectedCategoryIds.length > 0,
                            }"
                            @apply="applyAiDraft"
                        />
                    </div>
                    <Alert v-if="hasUnconfirmedPlaceholder">
                        <TriangleAlert aria-hidden="true" />
                        <AlertTitle
                            >Masih ada bagian "Perlu dikonfirmasi"</AlertTitle
                        >
                        <AlertDescription>
                            Lengkapi data yang ditandai, lalu hapus penandanya.
                            Artikel belum bisa diajukan atau diterbitkan selama
                            penanda itu masih ada.
                        </AlertDescription>
                    </Alert>
                    <input type="hidden" name="body" :value="body" />
                    <RichTextEditor
                        v-model="body"
                        input-id="body-editor"
                        label-id="body-label"
                        describedby="body-help"
                        :invalid="!!errors.body"
                    />
                    <p id="body-help" class="text-xs text-muted-foreground">
                        Seperti WordPress: tebalkan, beri judul bagian, buat
                        daftar, sisipkan tautan, dan tambahkan gambar dengan
                        tombol di atas. Tab HTML tersedia untuk kontrol penuh;
                        script dan atribut berbahaya dibuang otomatis saat
                        disimpan.
                    </p>
                    <InputError :message="errors.body" />
                </div>
            </div>

            <aside class="grid content-start gap-5">
                <div class="grid gap-1.5">
                    <Label for="slug">Slug (opsional)</Label>
                    <Input
                        id="slug"
                        name="slug"
                        :default-value="article?.slug"
                        placeholder="dibuat otomatis dari judul"
                        :aria-invalid="!!errors.slug"
                    />
                    <InputError :message="errors.slug" />
                </div>

                <fieldset class="grid gap-2">
                    <legend class="mb-1 text-sm font-medium">Kategori</legend>
                    <p
                        v-if="categories.length === 0"
                        class="text-sm text-muted-foreground"
                    >
                        Belum ada kategori.
                    </p>
                    <label
                        v-for="category in categories"
                        :key="category.id"
                        class="flex min-h-6 items-center gap-2 text-sm"
                    >
                        <input
                            v-model="selectedCategoryIds"
                            type="checkbox"
                            name="category_ids[]"
                            :value="category.id"
                            class="size-4 rounded border-input accent-primary"
                        />
                        {{ category.name }}
                    </label>
                    <InputError :message="errors.category_ids" />
                </fieldset>

                <div class="grid gap-1.5">
                    <Label for="image">Gambar utama</Label>
                    <img
                        v-if="libraryImage"
                        :src="libraryImage.url"
                        alt=""
                        class="aspect-video w-full rounded-md border object-cover"
                    />
                    <img
                        v-else-if="article?.image_url && !removeImage"
                        :src="article.image_url"
                        :alt="article.image_alt ?? ''"
                        class="aspect-video w-full rounded-md border object-cover"
                    />
                    <input
                        v-if="libraryImage"
                        type="hidden"
                        name="media_id"
                        :value="libraryImage.id ?? ''"
                    />
                    <p
                        v-if="libraryImage"
                        class="text-xs text-muted-foreground"
                    >
                        Dari pustaka media:
                        {{ libraryImage.name ?? 'gambar tanpa nama' }}.
                        Tersimpan saat artikel disimpan.
                        <button
                            type="button"
                            class="underline underline-offset-2"
                            @click="libraryImage = null"
                        >
                            Batalkan pilihan
                        </button>
                    </p>
                    <input
                        id="image"
                        ref="imageInput"
                        name="image"
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        aria-describedby="image-help"
                        @change="onImageChange"
                        class="text-sm file:mr-3 file:rounded-md file:border file:bg-transparent file:px-3 file:py-1.5 file:text-sm"
                    />
                    <p id="image-help" class="text-xs text-muted-foreground">
                        JPG, PNG, atau WebP, maks. 5 MB. Gambar dikonversi ke
                        WebP dan metadata lokasinya dihapus.
                    </p>
                    <progress
                        v-if="progress"
                        :value="progress.percentage"
                        max="100"
                        class="w-full"
                    >
                        {{ progress.percentage }}%
                    </progress>
                    <InputError :message="errors.image" />
                    <InputError :message="errors.media_id" />
                    <div>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            @click="pickerOpen = true"
                        >
                            Pilih gambar utama dari pustaka
                        </Button>
                    </div>
                    <label
                        v-if="article?.image_url && !libraryImage"
                        class="flex items-center gap-2 text-sm"
                    >
                        <input
                            v-model="removeImage"
                            type="checkbox"
                            name="remove_image"
                            value="1"
                            class="size-4 accent-primary"
                        />
                        Hapus gambar
                    </label>
                </div>

                <div class="grid gap-1.5">
                    <Label for="image_alt">Teks alternatif gambar</Label>
                    <Input
                        id="image_alt"
                        v-model="imageAlt"
                        name="image_alt"
                        aria-describedby="image-alt-help"
                        :aria-invalid="!!errors.image_alt"
                    />
                    <p
                        id="image-alt-help"
                        class="text-xs text-muted-foreground"
                    >
                        Wajib bila ada gambar. Terisi otomatis dari nama berkas;
                        ganti dengan kalimat yang menjelaskan isi gambar untuk
                        pembaca layar.
                    </p>
                    <InputError :message="errors.image_alt" />
                </div>

                <div v-if="publishing.can_publish" class="grid gap-1.5">
                    <Label for="published_at">Tanggal terbit</Label>
                    <Input
                        id="published_at"
                        v-model="publishedAt"
                        name="published_at"
                        type="datetime-local"
                        aria-describedby="published-at-help"
                        :aria-invalid="!!errors.published_at"
                    />
                    <p
                        id="published-at-help"
                        class="text-xs text-muted-foreground"
                    >
                        Terisi dengan waktu sekarang. Boleh diubah ke tanggal
                        lampau untuk kegiatan yang baru diberitakan; tanggal
                        mendatang berarti dijadwalkan.
                    </p>
                    <InputError :message="errors.published_at" />
                </div>

                <input
                    type="hidden"
                    name="publish"
                    :value="publishIntent ? '1' : '0'"
                />
                <InputError :message="errors.publish" />

                <div class="flex flex-wrap items-center gap-2 border-t pt-4">
                    <Button
                        v-if="canPublishNow"
                        type="button"
                        :disabled="processing"
                        @click="submitAndPublish"
                    >
                        Terbitkan
                    </Button>
                    <Button
                        type="submit"
                        :variant="canPublishNow ? 'outline' : 'default'"
                        :disabled="processing"
                    >
                        {{ isPublished ? 'Simpan perubahan' : 'Simpan draf' }}
                    </Button>
                    <Button variant="ghost" as-child>
                        <Link :href="ArticleController.index()">Kembali</Link>
                    </Button>
                    <ConfirmDelete
                        v-if="article?.can.delete"
                        :action="ArticleController.destroy(article.id)"
                        :item-name="article.title"
                    />
                </div>
            </aside>
        </Form>

        <MediaPicker
            v-model:open="pickerOpen"
            folder="articles"
            @select="pickLibraryImage"
        />
    </div>
</template>
