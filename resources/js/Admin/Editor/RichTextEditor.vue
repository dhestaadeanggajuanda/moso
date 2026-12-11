<script setup lang="ts">
import { useHttp } from '@inertiajs/vue3';
import {
    Bold,
    Heading2,
    Heading3,
    ImagePlus,
    Italic,
    Link2,
    List,
    ListOrdered,
    Quote,
    Redo2,
    Underline as UnderlineIcon,
    Undo2,
    Unlink,
} from '@lucide/vue';
import { Image } from '@tiptap/extension-image';
import { Placeholder } from '@tiptap/extensions';
import { StarterKit } from '@tiptap/starter-kit';
import { EditorContent, useEditor } from '@tiptap/vue-3';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import ArticleImageController from '@/actions/App/Http/Controllers/Admin/ArticleImageController';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { altFromFileName } from '@/lib/altText';
import { cn } from '@/lib/utils';

/**
 * Editor isi artikel ala WordPress: mode Visual (tebal, miring, judul, daftar, kutipan,
 * tautan, gambar) dan mode HTML untuk yang butuh kontrol penuh. Hasilnya HTML yang
 * dikirim lewat v-model; server tetap menyaringnya dengan HtmlSanitizer.
 */
const props = defineProps<{
    modelValue: string;
    inputId: string;
    labelId: string;
    describedby?: string;
    invalid?: boolean;
}>();

const emit = defineEmits<{ 'update:modelValue': [value: string] }>();

// Elemen yang diterima sanitizer tetapi tidak dikenal editor visual: ProseMirror membuangnya saat
// memuat isi, sehingga tersimpan tanpa elemen itu. Artikel seperti ini dibuka di mode HTML.
const UNSUPPORTED =
    /<(table|figure|figcaption|video|audio|picture|details|dl)\b/i;
const hasUnsupported = computed(() => UNSUPPORTED.test(props.modelValue));

const mode = ref<'visual' | 'html'>(
    UNSUPPORTED.test(props.modelValue) ? 'html' : 'visual',
);

// Paragraf kosong di ujung (Enter terakhir) hanya menambah ruang kosong di halaman publik.
function serialize(html: string, empty: boolean): string {
    return empty ? '' : html.replace(/(?:<p><\/p>\s*)+$/, '');
}

const editor = useEditor({
    content: props.modelValue,
    extensions: [
        StarterKit.configure({
            heading: { levels: [2, 3, 4] },
            link: {
                openOnClick: false,
                autolink: true,
                defaultProtocol: 'https',
                protocols: ['mailto', 'tel'],
                HTMLAttributes: { rel: 'noopener noreferrer', target: null },
            },
        }),
        // Gambar hanya lewat unggahan (alamat bucket sendiri); base64 ditolak.
        Image.configure({ allowBase64: false }),
        Placeholder.configure({ placeholder: 'Tulis isi artikel di sini…' }),
    ],
    editorProps: {
        attributes: {
            id: props.inputId,
            role: 'textbox',
            'aria-multiline': 'true',
            'aria-labelledby': props.labelId,
            ...(props.describedby
                ? { 'aria-describedby': props.describedby }
                : {}),
            class: 'rte-content',
        },
    },
    onUpdate: ({ editor: current }) => {
        emit(
            'update:modelValue',
            serialize(current.getHTML(), current.isEmpty),
        );
    },
});

// Perubahan dari luar (draf AI, form dipasang ulang) masuk ke editor tanpa memicu update balik.
watch(
    () => props.modelValue,
    (value) => {
        const current = editor.value;

        if (!current) {
            return;
        }

        const own = serialize(current.getHTML(), current.isEmpty);

        if (value !== own) {
            current.commands.setContent(value, { emitUpdate: false });
        }
    },
);

watch(mode, (next) => {
    if (next === 'visual') {
        editor.value?.commands.setContent(props.modelValue, {
            emitUpdate: false,
        });
    }
});

onBeforeUnmount(() => editor.value?.destroy());

const active = (name: string, attrs?: Record<string, unknown>) =>
    editor.value?.isActive(name, attrs) ?? false;

/* ---------- Tautan ---------- */
const linkOpen = ref(false);
const linkUrl = ref('');
const linkError = ref('');
const hasLink = computed(() => active('link'));

function openLink(): void {
    linkUrl.value = editor.value?.getAttributes('link').href ?? '';
    linkError.value = '';
    linkOpen.value = true;
}

function applyLink(): void {
    const url = linkUrl.value.trim();

    if (url === '') {
        removeLink();

        return;
    }

    if (!/^(https?:\/\/|mailto:|tel:|\/)/i.test(url)) {
        linkError.value =
            'Alamat harus diawali https://, http://, mailto:, tel:, atau / untuk halaman di situs ini.';

        return;
    }

    editor.value
        ?.chain()
        .focus()
        .extendMarkRange('link')
        .setLink({ href: url })
        .run();
    linkOpen.value = false;
}

function removeLink(): void {
    editor.value?.chain().focus().extendMarkRange('link').unsetLink().run();
    linkOpen.value = false;
}

/* ---------- Gambar ---------- */
const fileInput = ref<HTMLInputElement | null>(null);
const upload = useHttp<{ image: File | null }, { url: string }>({
    image: null,
});
const uploadError = ref('');
const pending = ref<{ url: string; alt: string } | null>(null);
const selectedImageAlt = ref('');
const imageSelected = computed(() => active('image'));

watch(imageSelected, (selected) => {
    selectedImageAlt.value = selected
        ? (editor.value?.getAttributes('image').alt ?? '')
        : '';
});

function chooseImage(): void {
    uploadError.value = '';
    fileInput.value?.click();
}

function onFile(event: Event): void {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];

    input.value = '';

    if (!file) {
        return;
    }

    uploadError.value = '';
    upload.image = file;
    upload
        .post(ArticleImageController.store.url(), {
            onSuccess: (response) => {
                // Teks alternatif diisi dari nama berkas; pengguna diminta memeriksanya sebelum disisipkan.
                pending.value = {
                    url: response.url,
                    alt: altFromFileName(file.name),
                };
            },
            onHttpException: (response) => {
                uploadError.value = firstError(response) ?? failureMessage;
            },
            onNetworkError: () => {
                uploadError.value =
                    'Koneksi terputus. Periksa jaringan lalu coba lagi.';
            },
        })
        .catch(() => {
            // Galat validasi ada di upload.errors; galat lain sudah ditangani di atas.
        });
}

const failureMessage =
    'Gambar gagal diunggah. Coba lagi; bila terus berulang, hubungi administrator.';

function firstError(response: unknown): string | null {
    const data = (response as { data?: unknown } | null)?.data;
    const errors = (data as { errors?: Record<string, string[]> } | undefined)
        ?.errors;
    const first = errors ? Object.values(errors)[0]?.[0] : undefined;

    return first ?? null;
}

const uploadMessage = computed(
    () =>
        uploadError.value || (upload.errors.image as string | undefined) || '',
);

function insertPending(): void {
    if (!pending.value) {
        return;
    }

    // Gambar plus paragraf kosong: kursor mendarat di bawah gambar, bukan menimpanya saat mengetik.
    editor.value
        ?.chain()
        .focus()
        .insertContent([
            {
                type: 'image',
                attrs: {
                    src: pending.value.url,
                    alt: pending.value.alt.trim(),
                },
            },
            { type: 'paragraph' },
        ])
        .run();
    pending.value = null;
}

function applyImageAlt(): void {
    editor.value
        ?.chain()
        .focus()
        .updateAttributes('image', { alt: selectedImageAlt.value.trim() })
        .run();
}

function removeImage(): void {
    editor.value?.chain().focus().deleteSelection().run();
}

// Klik mouse pada tombol toolbar tidak boleh memindahkan fokus (dan memutus seleksi) dari editor.
const keepFocus = (event: MouseEvent) => event.preventDefault();

const toolbarButton = (pressed: boolean) =>
    cn(
        'inline-flex size-8 items-center justify-center rounded-md text-sm transition-colors outline-none hover:bg-accent focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:opacity-40',
        pressed && 'bg-accent text-accent-foreground',
    );
</script>

<template>
    <div
        class="rounded-md border border-input shadow-xs transition-[color,box-shadow] focus-within:border-ring focus-within:ring-[3px] focus-within:ring-ring/50"
        :class="invalid ? 'border-destructive' : ''"
    >
        <div
            class="flex flex-wrap items-center justify-between gap-2 border-b bg-muted/40 px-2 py-1.5"
        >
            <div
                v-if="mode === 'visual'"
                role="toolbar"
                aria-label="Format teks"
                class="flex flex-wrap items-center gap-0.5"
            >
                <button
                    type="button"
                    @mousedown="keepFocus"
                    :class="toolbarButton(active('bold'))"
                    :aria-pressed="active('bold')"
                    aria-label="Tebal"
                    title="Tebal (Ctrl+B)"
                    @click="editor?.chain().focus().toggleBold().run()"
                >
                    <Bold aria-hidden="true" class="size-4" />
                </button>
                <button
                    type="button"
                    @mousedown="keepFocus"
                    :class="toolbarButton(active('italic'))"
                    :aria-pressed="active('italic')"
                    aria-label="Miring"
                    title="Miring (Ctrl+I)"
                    @click="editor?.chain().focus().toggleItalic().run()"
                >
                    <Italic aria-hidden="true" class="size-4" />
                </button>
                <button
                    type="button"
                    @mousedown="keepFocus"
                    :class="toolbarButton(active('underline'))"
                    :aria-pressed="active('underline')"
                    aria-label="Garis bawah"
                    title="Garis bawah (Ctrl+U)"
                    @click="editor?.chain().focus().toggleUnderline().run()"
                >
                    <UnderlineIcon aria-hidden="true" class="size-4" />
                </button>
                <span class="mx-1 h-5 w-px bg-border" aria-hidden="true" />
                <button
                    type="button"
                    @mousedown="keepFocus"
                    :class="toolbarButton(active('heading', { level: 2 }))"
                    :aria-pressed="active('heading', { level: 2 })"
                    aria-label="Judul bagian"
                    title="Judul bagian (H2)"
                    @click="
                        editor
                            ?.chain()
                            .focus()
                            .toggleHeading({ level: 2 })
                            .run()
                    "
                >
                    <Heading2 aria-hidden="true" class="size-4" />
                </button>
                <button
                    type="button"
                    @mousedown="keepFocus"
                    :class="toolbarButton(active('heading', { level: 3 }))"
                    :aria-pressed="active('heading', { level: 3 })"
                    aria-label="Anak judul"
                    title="Anak judul (H3)"
                    @click="
                        editor
                            ?.chain()
                            .focus()
                            .toggleHeading({ level: 3 })
                            .run()
                    "
                >
                    <Heading3 aria-hidden="true" class="size-4" />
                </button>
                <span class="mx-1 h-5 w-px bg-border" aria-hidden="true" />
                <button
                    type="button"
                    @mousedown="keepFocus"
                    :class="toolbarButton(active('bulletList'))"
                    :aria-pressed="active('bulletList')"
                    aria-label="Daftar berpoin"
                    title="Daftar berpoin"
                    @click="editor?.chain().focus().toggleBulletList().run()"
                >
                    <List aria-hidden="true" class="size-4" />
                </button>
                <button
                    type="button"
                    @mousedown="keepFocus"
                    :class="toolbarButton(active('orderedList'))"
                    :aria-pressed="active('orderedList')"
                    aria-label="Daftar bernomor"
                    title="Daftar bernomor"
                    @click="editor?.chain().focus().toggleOrderedList().run()"
                >
                    <ListOrdered aria-hidden="true" class="size-4" />
                </button>
                <button
                    type="button"
                    @mousedown="keepFocus"
                    :class="toolbarButton(active('blockquote'))"
                    :aria-pressed="active('blockquote')"
                    aria-label="Kutipan"
                    title="Kutipan"
                    @click="editor?.chain().focus().toggleBlockquote().run()"
                >
                    <Quote aria-hidden="true" class="size-4" />
                </button>
                <span class="mx-1 h-5 w-px bg-border" aria-hidden="true" />
                <button
                    type="button"
                    @mousedown="keepFocus"
                    :class="toolbarButton(hasLink || linkOpen)"
                    :aria-pressed="hasLink"
                    aria-label="Tautan"
                    title="Sisipkan atau ubah tautan"
                    @click="openLink"
                >
                    <Link2 aria-hidden="true" class="size-4" />
                </button>
                <button
                    type="button"
                    @mousedown="keepFocus"
                    :class="toolbarButton(false)"
                    :disabled="!hasLink"
                    aria-label="Hapus tautan"
                    title="Hapus tautan"
                    @click="removeLink"
                >
                    <Unlink aria-hidden="true" class="size-4" />
                </button>
                <button
                    type="button"
                    @mousedown="keepFocus"
                    :class="toolbarButton(false)"
                    :disabled="upload.processing"
                    aria-label="Sisipkan gambar"
                    title="Sisipkan gambar"
                    @click="chooseImage"
                >
                    <ImagePlus aria-hidden="true" class="size-4" />
                </button>
                <span class="mx-1 h-5 w-px bg-border" aria-hidden="true" />
                <button
                    type="button"
                    @mousedown="keepFocus"
                    :class="toolbarButton(false)"
                    :disabled="!editor?.can().undo()"
                    aria-label="Urungkan"
                    title="Urungkan (Ctrl+Z)"
                    @click="editor?.chain().focus().undo().run()"
                >
                    <Undo2 aria-hidden="true" class="size-4" />
                </button>
                <button
                    type="button"
                    @mousedown="keepFocus"
                    :class="toolbarButton(false)"
                    :disabled="!editor?.can().redo()"
                    aria-label="Ulangi"
                    title="Ulangi (Ctrl+Shift+Z)"
                    @click="editor?.chain().focus().redo().run()"
                >
                    <Redo2 aria-hidden="true" class="size-4" />
                </button>
            </div>
            <p v-else class="px-1 text-xs text-muted-foreground">
                Mode HTML: ketik tag sendiri. Script dan atribut berbahaya
                dibuang saat disimpan.
            </p>

            <div class="flex items-center gap-1" role="group" aria-label="Mode">
                <button
                    type="button"
                    :class="
                        cn(
                            'rounded-md px-2.5 py-1 text-xs font-medium outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50',
                            mode === 'visual'
                                ? 'bg-primary text-primary-foreground'
                                : 'hover:bg-accent',
                        )
                    "
                    :aria-pressed="mode === 'visual'"
                    @click="mode = 'visual'"
                >
                    Visual
                </button>
                <button
                    type="button"
                    :class="
                        cn(
                            'rounded-md px-2.5 py-1 text-xs font-medium outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50',
                            mode === 'html'
                                ? 'bg-primary text-primary-foreground'
                                : 'hover:bg-accent',
                        )
                    "
                    :aria-pressed="mode === 'html'"
                    @click="mode = 'html'"
                >
                    HTML
                </button>
            </div>
        </div>

        <p
            v-if="hasUnsupported"
            class="border-b bg-amber-50 px-3 py-2 text-sm text-amber-950 dark:bg-amber-950/30 dark:text-amber-100"
            role="note"
        >
            Isi ini memuat elemen yang belum didukung mode Visual (tabel, video,
            atau sejenisnya). Ubah lewat tab HTML; bila disimpan dari mode
            Visual, elemen itu akan hilang.
        </p>

        <input
            ref="fileInput"
            type="file"
            accept="image/jpeg,image/png,image/webp"
            class="sr-only"
            tabindex="-1"
            aria-label="Pilih gambar untuk disisipkan"
            @change="onFile"
        />

        <!-- Panel kecil di bawah toolbar: tautan, gambar baru, atau gambar yang sedang dipilih. -->
        <form
            v-if="mode === 'visual' && linkOpen"
            class="grid gap-1.5 border-b bg-muted/20 p-3"
            @submit.prevent="applyLink"
        >
            <Label :for="`${inputId}-link`">Alamat tautan</Label>
            <div class="flex flex-wrap gap-2">
                <Input
                    :id="`${inputId}-link`"
                    v-model="linkUrl"
                    type="text"
                    inputmode="url"
                    placeholder="https://contoh.go.id/halaman"
                    class="min-w-0 flex-1"
                    autofocus
                />
                <Button type="submit" size="sm">Terapkan</Button>
                <Button
                    type="button"
                    size="sm"
                    variant="ghost"
                    @click="linkOpen = false"
                >
                    Batal
                </Button>
            </div>
            <InputError :message="linkError" />
        </form>

        <div
            v-if="mode === 'visual' && upload.processing"
            class="border-b bg-muted/20 px-3 py-2 text-sm text-muted-foreground"
            role="status"
        >
            Mengunggah gambar…
        </div>
        <div
            v-if="mode === 'visual' && uploadMessage"
            class="border-b bg-muted/20 px-3 py-2"
            role="alert"
        >
            <InputError :message="uploadMessage" />
        </div>

        <div
            v-if="mode === 'visual' && pending"
            class="grid gap-2 border-b bg-muted/20 p-3"
        >
            <div class="flex items-start gap-3">
                <img
                    :src="pending.url"
                    alt=""
                    class="h-16 w-24 shrink-0 rounded border object-cover"
                />
                <div class="grid min-w-0 flex-1 gap-1.5">
                    <Label :for="`${inputId}-pending-alt`">
                        Teks alternatif gambar
                    </Label>
                    <Input
                        :id="`${inputId}-pending-alt`"
                        v-model="pending.alt"
                        aria-describedby="rte-alt-help"
                        @keydown.enter.prevent="insertPending"
                    />
                    <p id="rte-alt-help" class="text-xs text-muted-foreground">
                        Diisi dari nama berkas. Ganti dengan kalimat yang
                        menjelaskan isi gambar untuk pembaca layar; kosongkan
                        bila gambar hanya hiasan.
                    </p>
                </div>
            </div>
            <div class="flex gap-2">
                <Button type="button" size="sm" @click="insertPending">
                    Sisipkan gambar
                </Button>
                <Button
                    type="button"
                    size="sm"
                    variant="ghost"
                    @click="pending = null"
                >
                    Batal
                </Button>
            </div>
        </div>

        <div
            v-if="mode === 'visual' && imageSelected && !pending"
            class="grid gap-1.5 border-b bg-muted/20 p-3"
        >
            <Label :for="`${inputId}-alt`">
                Teks alternatif gambar yang dipilih
            </Label>
            <div class="flex flex-wrap gap-2">
                <Input
                    :id="`${inputId}-alt`"
                    v-model="selectedImageAlt"
                    class="min-w-0 flex-1"
                    @keydown.enter.prevent="applyImageAlt"
                />
                <Button type="button" size="sm" @click="applyImageAlt">
                    Terapkan
                </Button>
                <Button
                    type="button"
                    size="sm"
                    variant="outline"
                    @click="removeImage"
                >
                    Hapus gambar
                </Button>
            </div>
        </div>

        <EditorContent v-show="mode === 'visual'" :editor="editor" />

        <Textarea
            v-if="mode === 'html'"
            :id="`${inputId}-html`"
            :model-value="modelValue"
            rows="18"
            class="rounded-none border-0 font-mono text-sm shadow-none focus-visible:ring-0"
            :aria-labelledby="labelId"
            :aria-invalid="invalid"
            @update:model-value="emit('update:modelValue', String($event))"
        />
    </div>
</template>

<style>
.rte-content {
    min-height: 22rem;
    max-height: 70vh;
    overflow-y: auto;
    padding: 0.75rem 1rem;
    font-size: 1rem;
    line-height: 1.7;
    outline: none;
}

.rte-content > * + * {
    margin-top: 0.75rem;
}

.rte-content h2 {
    font-size: 1.5rem;
    font-weight: 700;
    line-height: 1.3;
    margin-top: 1.25rem;
}

.rte-content h3 {
    font-size: 1.25rem;
    font-weight: 700;
    line-height: 1.3;
    margin-top: 1rem;
}

.rte-content h4 {
    font-size: 1.05rem;
    font-weight: 700;
}

.rte-content ul {
    list-style: disc;
    padding-left: 1.5rem;
}

.rte-content ol {
    list-style: decimal;
    padding-left: 1.5rem;
}

.rte-content blockquote {
    border-left: 4px solid var(--border);
    color: var(--muted-foreground);
    padding-left: 1rem;
}

.rte-content a {
    color: var(--primary);
    text-decoration: underline;
}

.rte-content img {
    display: block;
    max-width: 100%;
    height: auto;
    border-radius: 0.375rem;
}

.rte-content img.ProseMirror-selectednode {
    outline: 3px solid var(--ring);
    outline-offset: 2px;
}

.rte-content p.is-editor-empty:first-child::before {
    color: var(--muted-foreground);
    content: attr(data-placeholder);
    float: left;
    height: 0;
    pointer-events: none;
}
</style>
