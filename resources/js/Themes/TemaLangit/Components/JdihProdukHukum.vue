<!--
    PERINGATAN UNTUK TIM MAGANG
    Hanya <template> dan class Tailwind yang boleh diubah.
    <script setup> DILARANG disentuh: props adalah kontrak dengan BlockRegistry
    (App\Services\PageBuilder\Blocks\JdihProdukHukumBlock).
    Teks produk hukum berasal dari luar dan selalu teks polos: tampilkan dengan {{ }}, JANGAN v-html.
-->
<script setup lang="ts">
import { ArrowUpRight, Ban, CircleCheck, Scale } from '@lucide/vue';
import { computed, useId } from 'vue';
import type {
    BlockDataMap,
    JdihProdukHukumProps,
    LegalDocumentItem,
} from '@/types/blocks';
import { formatDate } from '../Partials/format';
import SectionHeader from '../Partials/SectionHeader.vue';
import { vReveal } from '../Partials/reveal';

const props = defineProps<
    JdihProdukHukumProps & {
        data: BlockDataMap['JdihProdukHukum'];
    }
>();

const headingId = useId();
const items = computed(() => props.data?.items ?? []);

/** "Peraturan Walikota Nomor 8 Tahun 2026", dengan bagian yang kosong dilewati. */
function designation(item: LegalDocumentItem): string {
    return [
        item.jenis,
        item.nomor ? `Nomor ${item.nomor}` : null,
        item.tahun ? `Tahun ${item.tahun}` : null,
    ]
        .filter(Boolean)
        .join(' ');
}
</script>

<template>
    <section class="bg-mist py-14 sm:py-20" :aria-labelledby="headingId">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <SectionHeader
                :icon="Scale"
                :title="title ?? 'Produk Hukum Terbaru'"
                :heading-id="headingId"
                description="Peraturan terbaru dari Jaringan Dokumentasi dan Informasi Hukum (JDIH) Kota Singkawang."
            />

            <ul
                v-if="items.length"
                class="rounded-card bg-canvas ring-line divide-line divide-y ring-1 shadow-card"
            >
                <li
                    v-for="(document, index) in items"
                    v-reveal="index"
                    :key="document.id"
                    class="group hover:bg-brand-50/50 relative px-5 py-5 transition-colors first:rounded-t-[inherit] last:rounded-b-[inherit] sm:px-6"
                >
                    <div
                        class="text-ink-muted flex flex-wrap items-center gap-x-3 gap-y-2 text-sm"
                    >
                        <p class="text-brand-800 font-semibold">
                            {{ designation(document) }}
                        </p>

                        <p
                            v-if="document.status === 'berlaku'"
                            class="bg-ok-soft text-ok inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold"
                        >
                            <CircleCheck class="size-3.5" aria-hidden="true" />
                            <span class="sr-only">Status: </span>
                            Berlaku
                        </p>
                        <p
                            v-else-if="document.status === 'tidak-berlaku'"
                            class="bg-mist text-ink inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold"
                        >
                            <Ban class="size-3.5" aria-hidden="true" />
                            <span class="sr-only">Status: </span>
                            Tidak berlaku
                        </p>

                        <p v-if="document.enacted_at" class="sm:ml-auto">
                            Ditetapkan
                            <time :datetime="document.enacted_at">{{
                                formatDate(document.enacted_at)
                            }}</time>
                        </p>
                    </div>

                    <h3
                        class="text-brand-950 group-hover:text-brand-700 mt-2 text-lg leading-snug font-bold"
                    >
                        <a
                            :href="document.url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="focus-visible:after:rounded-card focus-visible:after:outline-brand-700 after:absolute after:inset-0 after:content-[''] focus-visible:shadow-none focus-visible:outline-none focus-visible:after:outline-3 focus-visible:after:outline-offset-2"
                        >
                            {{ document.title }}
                            <span class="sr-only">
                                (membuka situs JDIH di tab baru)
                            </span>
                        </a>
                    </h3>
                </li>
            </ul>

            <p
                v-else
                class="rounded-card bg-canvas text-ink-muted ring-line px-6 py-10 text-center ring-1"
            >
                Produk hukum belum dapat ditampilkan saat ini. Silakan buka
                situs JDIH untuk melihat seluruh produk hukum.
            </p>

            <p v-if="data?.index_url" class="mt-8">
                <a
                    :href="data.index_url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="text-brand-700 hover:text-brand-900 inline-flex min-h-11 items-center gap-2 rounded-full px-1 font-bold"
                >
                    Lihat semua produk hukum di JDIH
                    <ArrowUpRight class="size-4" aria-hidden="true" />
                    <span class="sr-only">
                        (membuka situs JDIH di tab baru)
                    </span>
                </a>
            </p>
        </div>
    </section>
</template>
