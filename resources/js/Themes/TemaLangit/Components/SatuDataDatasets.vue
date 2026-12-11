<!--
    PERINGATAN UNTUK TIM MAGANG
    Hanya <template> dan class Tailwind yang boleh diubah.
    <script setup> DILARANG disentuh: props adalah kontrak dengan BlockRegistry
    (App\Services\PageBuilder\Blocks\SatuDataDatasetsBlock).
    Teks dataset berasal dari luar dan selalu teks polos: tampilkan dengan {{ }}, JANGAN v-html.
-->
<script setup lang="ts">
import { ArrowUpRight, Database, FileSpreadsheet } from '@lucide/vue';
import { computed, useId } from 'vue';
import type { BlockDataMap, SatuDataDatasetsProps } from '@/types/blocks';
import { formatDate } from '../Partials/format';
import SectionHeader from '../Partials/SectionHeader.vue';
import { vReveal } from '../Partials/reveal';

const props = defineProps<
    SatuDataDatasetsProps & {
        data: BlockDataMap['SatuDataDatasets'];
    }
>();

const headingId = useId();
const items = computed(() => props.data?.items ?? []);

/** Class ditulis utuh agar terdeteksi Tailwind. */
const columnClass = computed(
    () =>
        ({
            2: 'lg:grid-cols-2',
            3: 'lg:grid-cols-3',
        })[props.columns] ?? 'lg:grid-cols-3',
);
</script>

<template>
    <section class="bg-canvas py-14 sm:py-20" :aria-labelledby="headingId">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <SectionHeader
                :icon="Database"
                :title="title ?? 'Data Terbuka'"
                :heading-id="headingId"
                description="Dataset terbaru dari portal Satu Data Kota Singkawang, terbuka untuk diunduh dan dimanfaatkan."
            />

            <ul
                v-if="items.length"
                class="grid gap-4 sm:grid-cols-2 lg:gap-5"
                :class="columnClass"
            >
                <li
                    v-for="(dataset, index) in items"
                    v-reveal="index"
                    :key="dataset.id"
                >
                    <article
                        class="group rounded-card bg-canvas ring-line ease-out-expo hover:shadow-raised hover:ring-brand-300 relative flex h-full flex-col p-5 ring-1 shadow-card transition duration-300 sm:p-6"
                    >
                        <p
                            class="text-ink-muted mb-3 flex items-center gap-2 text-sm font-semibold"
                        >
                            <Database
                                class="text-brand-600 size-4 flex-none"
                                aria-hidden="true"
                            />
                            <span class="sr-only">Organisasi: </span>
                            {{ dataset.organization_title }}
                        </p>

                        <h3
                            class="text-brand-950 group-hover:text-brand-700 text-lg leading-snug font-bold"
                        >
                            <a
                                :href="dataset.url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="focus-visible:after:rounded-card focus-visible:after:outline-brand-700 after:absolute after:inset-0 after:content-[''] focus-visible:shadow-none focus-visible:outline-none focus-visible:after:outline-3 focus-visible:after:outline-offset-2"
                            >
                                {{ dataset.title }}
                                <span class="sr-only">
                                    (membuka situs Satu Data di tab baru)
                                </span>
                            </a>
                        </h3>

                        <p
                            v-if="dataset.description"
                            class="text-ink-muted mt-2 line-clamp-3 text-[0.95rem] leading-relaxed"
                        >
                            {{ dataset.description }}
                        </p>

                        <div
                            class="mt-auto flex flex-wrap items-center gap-2 pt-5 text-sm"
                        >
                            <p
                                v-if="dataset.formats.length"
                                class="flex flex-wrap items-center gap-1.5"
                            >
                                <span class="sr-only">Format berkas: </span>
                                <span
                                    v-for="format in dataset.formats"
                                    :key="format"
                                    class="bg-brand-50 text-brand-800 inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-bold"
                                >
                                    <FileSpreadsheet
                                        class="size-3.5"
                                        aria-hidden="true"
                                    />
                                    {{ format }}
                                </span>
                            </p>
                            <p
                                v-if="dataset.updated_at"
                                class="text-ink-muted ml-auto"
                            >
                                Diperbarui
                                <time :datetime="dataset.updated_at">{{
                                    formatDate(dataset.updated_at)
                                }}</time>
                            </p>
                        </div>
                    </article>
                </li>
            </ul>

            <p
                v-else
                class="rounded-card bg-mist text-ink-muted px-6 py-10 text-center"
            >
                Dataset belum dapat ditampilkan saat ini. Silakan buka portal
                Satu Data untuk melihat seluruh dataset.
            </p>

            <p v-if="data?.index_url" class="mt-8">
                <a
                    :href="data.index_url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="text-brand-700 hover:text-brand-900 inline-flex min-h-11 items-center gap-2 rounded-full px-1 font-bold"
                >
                    Lihat semua dataset di Satu Data
                    <ArrowUpRight class="size-4" aria-hidden="true" />
                    <span class="sr-only">
                        (membuka situs Satu Data di tab baru)
                    </span>
                </a>
            </p>
        </div>
    </section>
</template>
