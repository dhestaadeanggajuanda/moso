<script setup lang="ts">
import { ChevronDown, Plus } from '@lucide/vue';
import { ref } from 'vue';
import draggable from 'vuedraggable';
import { blockIcons } from '@/Builder/blockDefinitions';
import { useBuilderStore } from '@/stores/builder';
import type { AnyPageBlock, BlockCatalogEntry } from '@/types/blocks';

/**
 * Daftar blok yang bisa ditambahkan. Di layar lebar berupa kolom kartu yang bisa diseret ke
 * kanvas. Di layar sempit (`compact`) berupa daftar yang dilipat: menyeret lewat layar sentuh
 * bentrok dengan menggulir halaman, jadi blok ditambahkan dengan satu ketukan.
 */
defineProps<{
    catalog: BlockCatalogEntry[];
    compact: boolean;
}>();

const emit = defineEmits<{ added: [] }>();

const store = useBuilderStore();

// Halaman kosong langsung menampilkan pilihan blok; selebihnya dilipat agar kanvas terlihat.
const open = ref(store.blocks.length === 0);

// Saat item palet diseret ke kanvas, yang masuk adalah blok baru (bukan entri katalog).
function cloneBlock(entry: BlockCatalogEntry): AnyPageBlock {
    return store.create(entry);
}

function add(entry: BlockCatalogEntry): void {
    store.add(entry);
    open.value = false;
    emit('added');
}
</script>

<template>
    <section
        aria-labelledby="palette-heading"
        class="grid min-w-0 grid-cols-1 gap-3"
    >
        <template v-if="compact">
            <h2 id="palette-heading" class="text-sm font-semibold">
                <button
                    type="button"
                    class="flex min-h-11 w-full items-center justify-between gap-2 rounded-md border bg-card px-3 text-left hover:bg-accent focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                    :aria-expanded="open"
                    aria-controls="palette-list"
                    @click="open = !open"
                >
                    <span class="inline-flex items-center gap-2">
                        <Plus class="size-4" aria-hidden="true" />
                        Tambah blok
                    </span>
                    <ChevronDown
                        :class="[
                            'size-4 text-muted-foreground transition-transform',
                            open ? 'rotate-180' : '',
                        ]"
                        aria-hidden="true"
                    />
                </button>
            </h2>

            <ul
                v-show="open"
                id="palette-list"
                class="grid gap-2 sm:grid-cols-2"
            >
                <li v-for="entry in catalog" :key="entry.type">
                    <button
                        type="button"
                        class="flex min-h-12 w-full items-start gap-3 rounded-md border bg-card p-3 text-left hover:bg-accent focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                        @click="add(entry)"
                    >
                        <component
                            :is="blockIcons[entry.type]"
                            class="mt-0.5 size-4 shrink-0 text-muted-foreground"
                            aria-hidden="true"
                        />
                        <span class="min-w-0 flex-1">
                            <span class="block text-sm font-medium">
                                <span class="sr-only">Tambah </span
                                >{{ entry.label }}
                            </span>
                            <span class="block text-xs text-muted-foreground">{{
                                entry.description
                            }}</span>
                        </span>
                        <Plus
                            class="mt-0.5 size-4 shrink-0"
                            aria-hidden="true"
                        />
                    </button>
                </li>
            </ul>
        </template>

        <template v-else>
            <h2 id="palette-heading" class="text-sm font-semibold">Blok</h2>
            <p class="text-xs text-muted-foreground">
                Seret ke kanvas, atau tekan tombol tambah.
            </p>
            <draggable
                :list="catalog"
                item-key="type"
                :group="{ name: 'page-blocks', pull: 'clone', put: false }"
                :clone="cloneBlock"
                :sort="false"
                tag="ul"
                class="grid gap-2"
            >
                <template #item="{ element }">
                    <li
                        class="cursor-grab rounded-md border bg-card p-3 active:cursor-grabbing"
                    >
                        <div class="flex items-start gap-2">
                            <component
                                :is="
                                    blockIcons[
                                        element.type as keyof typeof blockIcons
                                    ]
                                "
                                class="mt-0.5 size-4 shrink-0 text-muted-foreground"
                                aria-hidden="true"
                            />
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-medium">
                                    {{ element.label }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    {{ element.description }}
                                </p>
                            </div>
                        </div>
                        <button
                            type="button"
                            class="mt-2 inline-flex min-h-8 items-center gap-1 rounded-md border px-2 text-xs font-medium hover:bg-accent focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                            @click="add(element)"
                        >
                            <Plus class="size-3.5" aria-hidden="true" />
                            Tambah
                            <span class="sr-only">{{ element.label }}</span>
                        </button>
                    </li>
                </template>
            </draggable>
        </template>
    </section>
</template>
