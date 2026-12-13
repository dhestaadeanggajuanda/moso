<script setup lang="ts">
/**
 * Dialog detail yang aksesibel di atas <dialog> bawaan peramban: fokus
 * terkurung di dalam, latar belakang inert, Esc menutup, klik di luar panel
 * menutup, dan fokus kembali ke pemicu. Tanpa pustaka tambahan.
 */
import { X } from '@lucide/vue';
import { nextTick, ref, watch } from 'vue';

const props = defineProps<{
    open: boolean;
    /** id elemen judul di dalam slot, dibaca pembaca layar. */
    labelledby: string;
}>();

const emit = defineEmits<{ close: [] }>();

const dialog = ref<HTMLDialogElement | null>(null);

watch(
    () => props.open,
    async (open) => {
        await nextTick();
        const element = dialog.value;

        if (!element) {
            return;
        }

        if (open && !element.open) {
            element.showModal();
        } else if (!open && element.open) {
            element.close();
        }
    },
);

/** Klik pada area transparan di luar panel (target = <dialog> sendiri). */
function onClick(event: MouseEvent): void {
    if (event.target === dialog.value) {
        emit('close');
    }
}
</script>

<template>
    <!-- Esc memicu event `close` bawaan; induk tinggal menyetel open = false. -->
    <dialog
        ref="dialog"
        :aria-labelledby="labelledby"
        class="td-dialog m-0 size-full max-h-none max-w-none place-items-center bg-transparent p-4 text-left open:grid sm:p-6"
        @close="emit('close')"
        @click="onClick"
    >
        <div
            class="rounded-card bg-paper text-ink ring-line shadow-raised relative max-h-full w-full max-w-3xl overflow-y-auto overscroll-contain ring-1"
        >
            <button
                type="button"
                class="bg-paper/90 text-ink hover:bg-paper border-line absolute top-3 right-3 z-10 inline-grid size-11 cursor-pointer place-items-center rounded-full border shadow-sm transition-colors"
                @click="emit('close')"
            >
                <X class="size-5" aria-hidden="true" />
                <span class="sr-only">Tutup</span>
            </button>
            <slot />
        </div>
    </dialog>
</template>
