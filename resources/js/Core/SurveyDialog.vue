<script setup lang="ts">
import { X } from '@lucide/vue';
import { onBeforeUnmount, ref, useId } from 'vue';

/**
 * Jendela (modal) berisi formulir survei dari penyedia luar. Dipakai bersama semua tema:
 * gayanya hanya memakai token umum (canvas, ink, line, brand, mist), sedangkan tombol
 * pembukanya digambar tema masing-masing dan memanggil `open()`.
 *
 * Memakai <dialog> bawaan peramban lewat showModal(): fokus terkunci di dalam jendela, Esc
 * menutup, dan fokus kembali ke tombol pembuka. Bingkai baru dibuat saat jendela pertama
 * kali dibuka (halaman tidak memuat situs luar bagi yang tidak membuka survei), lalu
 * dipertahankan agar jawaban yang sudah diisi tidak hilang bila jendela tertutup tak sengaja.
 *
 * Alamat sudah dirakit dan dibatasi CSP di server: jangan mengubah atribut sandbox, dan
 * jangan menambah allow-top-navigation atau allow-popups.
 */
const props = defineProps<{
    /** Alamat formulir (https), sudah divalidasi server. */
    src: string;
    /** Nama jendela dan bingkai untuk pembaca layar. */
    title: string;
}>();

const dialog = ref<HTMLDialogElement | null>(null);
const requested = ref(false);
const ready = ref(false);
const titleId = useId();
let previousOverflow: string | null = null;

function open(): void {
    const element = dialog.value;

    if (!element || element.open) {
        return;
    }

    requested.value = true;
    previousOverflow = document.documentElement.style.overflow;
    document.documentElement.style.overflow = 'hidden';
    element.showModal();
}

function close(): void {
    dialog.value?.close();
}

function release(): void {
    if (previousOverflow !== null) {
        document.documentElement.style.overflow = previousOverflow;
        previousOverflow = null;
    }
}

/** Klik di luar kotak (pada latar redup) menutup jendela. */
function onBackdropClick(event: MouseEvent): void {
    if (event.target === dialog.value) {
        close();
    }
}

onBeforeUnmount(release);

defineExpose({ open });
</script>

<template>
    <dialog
        ref="dialog"
        :aria-labelledby="titleId"
        class="bg-canvas text-ink rounded-card backdrop:bg-ink/60 m-auto h-[min(100dvh-1rem,46rem)] w-[min(100vw-1rem,52rem)] max-w-none flex-col overflow-hidden p-0 shadow-card open:flex"
        @close="release"
        @click="onBackdropClick"
    >
        <div
            class="border-line flex shrink-0 items-center justify-between gap-3 border-b py-1 pr-1 pl-4"
        >
            <h2 :id="titleId" class="text-base font-bold">{{ props.title }}</h2>
            <button
                type="button"
                class="text-ink hover:bg-mist focus-visible:outline-brand-700 inline-flex size-11 shrink-0 items-center justify-center rounded-full focus-visible:outline-2 focus-visible:outline-offset-2"
                aria-label="Tutup survei"
                @click="close"
            >
                <X class="size-5" aria-hidden="true" />
            </button>
        </div>

        <div class="relative min-h-0 flex-1">
            <p
                v-if="requested && !ready"
                role="status"
                class="text-ink-muted absolute inset-0 grid place-items-center p-6 text-center"
            >
                Memuat formulir survei…
            </p>
            <iframe
                v-if="requested"
                :src="props.src"
                :title="props.title"
                class="absolute inset-0 size-full border-0"
                sandbox="allow-scripts allow-same-origin allow-forms"
                referrerpolicy="origin"
                allow=""
                @load="ready = true"
            />
        </div>
    </dialog>
</template>
