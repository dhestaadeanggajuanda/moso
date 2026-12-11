<!--
    PERINGATAN UNTUK TIM MAGANG
    Hanya <template> dan class Tailwind yang boleh diubah.
    <script setup> DILARANG disentuh: props adalah kontrak dengan BlockRegistry
    (App\Services\PageBuilder\Blocks\GaleriFotoBlock).
    Teks alternatif dan keterangan foto berasal dari pengelola: tampilkan dengan {{ }}, JANGAN v-html.
-->
<script setup lang="ts">
import { Camera } from '@lucide/vue';
import { computed, useId } from 'vue';
import type { BlockDataMap, GaleriFotoProps } from '@/types/blocks';
import { vReveal } from '../Partials/reveal';
import SectionHeader from '../Partials/SectionHeader.vue';

const props = defineProps<
    GaleriFotoProps & {
        data: BlockDataMap['GaleriFoto'];
    }
>();

const headingId = useId();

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
                        class="rounded-card bg-canvas ring-line lg-card flex h-full flex-col overflow-hidden ring-1 shadow-card"
                    >
                        <img
                            :src="photo.url"
                            :alt="photo.image_alt ?? ''"
                            loading="lazy"
                            decoding="async"
                            class="aspect-[4/3] w-full flex-none object-cover"
                        />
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
    </section>
</template>
