<!--
    PERINGATAN UNTUK TIM MAGANG
    Hanya <template> dan class Tailwind yang boleh diubah.
    <script setup> DILARANG disentuh: props adalah kontrak dengan BlockRegistry
    (App\Services\PageBuilder\Blocks\GaleriFotoBlock).
    Teks alternatif dan keterangan foto berasal dari pengelola: tampilkan dengan {{ }}, JANGAN v-html.
-->
<script setup lang="ts">
import { Camera, Expand } from '@lucide/vue';
import { computed, ref, useId } from 'vue';
import type { BlockDataMap, GaleriFotoProps } from '@/types/blocks';
import DetailDialog from '../Partials/DetailDialog.vue';
import { vReveal } from '../Partials/reveal';
import SectionHeader from '../Partials/SectionHeader.vue';

const props = defineProps<
    GaleriFotoProps & {
        data: BlockDataMap['GaleriFoto'];
    }
>();

const headingId = useId();
const dialogTitleId = useId();
/** Indeks foto yang dibuka di dialog; null = tertutup. */
const opened = ref<number | null>(null);

/** Foto yang URL-nya gagal dirakit server (path tidak valid) dilewati. */
const photos = computed(() =>
    props.items.flatMap((item, index) => {
        const url = props.data?.images[index] ?? null;

        return url ? [{ ...item, url }] : [];
    }),
);

// Kelas ditulis utuh supaya terbaca oleh Tailwind.
const columnClass = computed(
    () =>
        ({
            2: 'lg:grid-cols-2',
            3: 'lg:grid-cols-3',
            4: 'lg:grid-cols-4',
        })[props.columns],
);
</script>

<template>
    <section
        v-if="photos.length"
        class="bg-canvas py-14 sm:py-20"
        :aria-labelledby="title ? headingId : undefined"
        :aria-label="title ? undefined : 'Galeri foto'"
    >
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <SectionHeader
                v-if="title"
                :icon="Camera"
                :title="title"
                :heading-id="headingId"
            />

            <ul
                class="grid grid-cols-1 gap-4 sm:grid-cols-2 sm:gap-6"
                :class="columnClass"
            >
                <li
                    v-for="(photo, index) in photos"
                    v-reveal="index"
                    :key="photo.url"
                >
                    <figure
                        class="rounded-card bg-paper ring-line td-card hover:shadow-raised flex h-full flex-col overflow-hidden ring-1 shadow-card"
                    >
                        <!-- Foto dibuka lebih besar di dialog (Esc atau klik di luar untuk menutup). -->
                        <button
                            type="button"
                            class="group/foto relative block w-full flex-none cursor-zoom-in overflow-hidden"
                            @click="opened = index"
                        >
                            <img
                                :src="photo.url"
                                :alt="photo.image_alt ?? ''"
                                loading="lazy"
                                decoding="async"
                                class="ease-out-expo aspect-[4/3] w-full object-cover transition-transform duration-700 group-hover/foto:scale-[1.04]"
                            />
                            <span
                                class="bg-paper/90 text-ink absolute right-3 bottom-3 inline-grid size-9 place-items-center rounded-full opacity-0 shadow-sm transition-opacity group-hover/foto:opacity-100 group-focus-visible/foto:opacity-100"
                                aria-hidden="true"
                            >
                                <Expand class="size-4" />
                            </span>
                            <span class="sr-only">
                                Perbesar foto{{
                                    photo.caption ? `: ${photo.caption}` : ''
                                }}
                            </span>
                        </button>
                        <figcaption
                            v-if="photo.caption"
                            class="text-ink-muted px-4 py-3 text-sm leading-snug"
                        >
                            {{ photo.caption }}
                        </figcaption>
                    </figure>
                </li>
            </ul>
        </div>

        <DetailDialog
            :open="opened !== null"
            :labelledby="dialogTitleId"
            @close="opened = null"
        >
            <template v-if="opened !== null && photos[opened]">
                <img
                    :src="photos[opened].url"
                    :alt="photos[opened].image_alt ?? ''"
                    class="bg-mist max-h-[70dvh] w-full object-contain"
                />
                <div class="p-5 sm:p-6">
                    <h3
                        :id="dialogTitleId"
                        class="text-brand-950 text-xl font-bold sm:text-2xl"
                    >
                        {{
                            photos[opened].caption ??
                            photos[opened].image_alt ??
                            'Foto'
                        }}
                    </h3>
                    <p class="text-ink-muted mt-1 text-sm">
                        Foto {{ opened + 1 }} dari {{ photos.length }}
                    </p>
                </div>
            </template>
        </DetailDialog>
    </section>
</template>
