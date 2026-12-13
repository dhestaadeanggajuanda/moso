<script setup lang="ts">
import { ArrowDown, ArrowUp, Trash2 } from '@lucide/vue';
import { nextTick, ref } from 'vue';
import { Button } from '@/components/ui/button';
import type { MoveOffset } from '@/Builder/listOps';

/**
 * Tombol Naik / Turun / Hapus untuk satu item daftar di inspector (dipakai semua
 * inspector yang punya daftar). Nama aksesibel menyebut jenis, posisi, dan jumlah
 * ("Naikkan tautan 2 dari 5"); teks yang terlihat singkat agar muat di layar sempit.
 * Tinggi 40 px, nonaktif di ujung daftar.
 */
const props = defineProps<{
    /** Sebutan satu item, huruf kecil: "tautan". */
    noun: string;
    /** Posisi item, mulai dari 0. */
    index: number;
    count: number;
    canRemove: boolean;
}>();

const emit = defineEmits<{
    move: [offset: MoveOffset];
    remove: [];
}>();

const root = ref<HTMLElement | null>(null);

function button(action: 'up' | 'down'): HTMLButtonElement | null {
    return (
        root.value?.querySelector<HTMLButtonElement>(
            `[data-action="${action}"]`,
        ) ?? null
    );
}

/**
 * Setelah dipindah, DOM item bisa terpasang ulang dan fokus lepas. Kembalikan fokus
 * ke tombol yang sama; bila kini nonaktif (item sampai di ujung), ke tombol arah
 * sebaliknya supaya pengguna keyboard bisa terus menggeser.
 */
async function onMove(offset: MoveOffset): Promise<void> {
    const same = offset === -1 ? 'up' : 'down';
    const other = offset === -1 ? 'down' : 'up';

    emit('move', offset);
    await nextTick();

    const target = [button(same), button(other)].find(
        (candidate) => candidate && !candidate.disabled,
    );

    target?.focus();
}
</script>

<template>
    <div ref="root" class="flex flex-wrap gap-2">
        <Button
            type="button"
            variant="outline"
            class="h-10 min-w-10 gap-1.5"
            data-action="up"
            :disabled="props.index === 0"
            :aria-label="`Naikkan ${noun} ${index + 1} dari ${count}`"
            @click="onMove(-1)"
        >
            <ArrowUp aria-hidden="true" />
            Naik
        </Button>
        <Button
            type="button"
            variant="outline"
            class="h-10 min-w-10 gap-1.5"
            data-action="down"
            :disabled="props.index === count - 1"
            :aria-label="`Turunkan ${noun} ${index + 1} dari ${count}`"
            @click="onMove(1)"
        >
            <ArrowDown aria-hidden="true" />
            Turun
        </Button>
        <Button
            type="button"
            variant="outline"
            class="h-10 min-w-10 gap-1.5 text-red-700 dark:text-red-400"
            data-action="remove"
            :disabled="!canRemove"
            :aria-label="`Hapus ${noun} ${index + 1}`"
            @click="emit('remove')"
        >
            <Trash2 aria-hidden="true" />
            Hapus
        </Button>
    </div>
</template>
