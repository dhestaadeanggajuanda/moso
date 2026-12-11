<!--
    PERINGATAN UNTUK TIM MAGANG
    Hanya <template> dan class Tailwind yang boleh diubah.
    <script setup> DILARANG disentuh: props adalah kontrak dengan BlockRegistry
    (App\Services\PageBuilder\Blocks\DokumenTerbaruBlock).
    Judul dan deskripsi dokumen berasal dari pengelola: tampilkan dengan {{ }}, JANGAN v-html.
-->
<script setup lang="ts">
import { ArrowRight, FileDown } from '@lucide/vue';
import { computed, useId } from 'vue';
import type { BlockDataMap, DokumenTerbaruProps } from '@/types/blocks';
import DocumentRow from '../Partials/DocumentRow.vue';
import { vReveal } from '../Partials/reveal';
import SectionHeader from '../Partials/SectionHeader.vue';

const props = defineProps<
    DokumenTerbaruProps & {
        data: BlockDataMap['DokumenTerbaru'];
    }
>();

const headingId = useId();
const items = computed(() => props.data?.items ?? []);
const links = computed(() => props.data?.links ?? []);

const description = computed(
    () =>
        ({
            ppid: 'Dokumen terbaru dari Informasi Publik (PPID).',
            sakip: 'Dokumen kinerja terbaru dari E-SAKIP.',
            semua: 'Dokumen terbaru dari Informasi Publik (PPID) dan E-SAKIP.',
        })[props.source],
);
</script>

<template>
    <section class="bg-canvas py-14 sm:py-20" :aria-labelledby="headingId">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <SectionHeader
                :icon="FileDown"
                :title="title ?? 'Dokumen Terbaru'"
                :heading-id="headingId"
                :description="description"
            />

            <ul
                v-if="items.length"
                class="rounded-card bg-canvas ring-line divide-line divide-y overflow-hidden ring-1 shadow-card"
            >
                <li
                    v-for="(item, index) in items"
                    v-reveal="index"
                    :key="item.id"
                >
                    <DocumentRow
                        :title="item.title"
                        :description="item.description"
                        :download-url="item.download_url"
                        :file-size="item.file_size"
                        :badge="item.badge"
                        :year="item.year"
                        :published-at="item.published_at"
                    />
                </li>
            </ul>

            <p
                v-else
                class="rounded-card bg-mist text-ink-muted ring-line px-6 py-10 text-center ring-1"
            >
                Belum ada dokumen yang terbit.
            </p>

            <ul v-if="links.length" class="mt-8 flex flex-wrap gap-x-6 gap-y-2">
                <li v-for="link in links" :key="link.url">
                    <a
                        :href="link.url"
                        class="group text-brand-700 hover:text-brand-900 inline-flex min-h-11 items-center gap-2 rounded-full px-1 font-bold"
                    >
                        {{ link.label }}
                        <ArrowRight
                            class="ease-out-expo size-4 transition-transform duration-300 group-hover:translate-x-1"
                            aria-hidden="true"
                        />
                    </a>
                </li>
            </ul>
        </div>
    </section>
</template>
