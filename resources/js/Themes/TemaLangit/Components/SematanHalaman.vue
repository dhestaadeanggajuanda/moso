<!--
    PERINGATAN UNTUK TIM MAGANG
    Hanya <template> dan class Tailwind yang boleh diubah.
    <script setup> DILARANG disentuh: props adalah kontrak dengan BlockRegistry
    (App\Services\PageBuilder\Blocks\SematanHalamanBlock).
    Alamat bingkai sudah divalidasi dan dibatasi CSP di server: JANGAN mengubah atribut sandbox,
    JANGAN menambah allow-top-navigation, dan JANGAN merender alamat ini dengan v-html.
-->
<script setup lang="ts">
import { AppWindow, ExternalLink } from '@lucide/vue';
import { useId } from 'vue';
import type { BlockDataMap, SematanHalamanProps } from '@/types/blocks';
import { vReveal } from '../Partials/reveal';
import SectionHeader from '../Partials/SectionHeader.vue';

defineProps<
    SematanHalamanProps & {
        data: BlockDataMap['SematanHalaman'];
    }
>();

const headingId = useId();
</script>

<template>
    <section
        v-if="url && data"
        class="bg-canvas py-14 sm:py-20"
        :aria-labelledby="show_title ? headingId : undefined"
        :aria-label="show_title ? undefined : title"
    >
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <SectionHeader
                v-if="show_title"
                :icon="AppWindow"
                :title="title"
                :heading-id="headingId"
            />

            <div
                v-reveal="0"
                class="rounded-card bg-canvas ring-line lg-card overflow-hidden ring-1 shadow-card"
            >
                <!--
                    Skrip situs asal berjalan di dalam bingkai ini, terpisah dari halaman moso.
                    allow-same-origin hanya berarti origin situs asal itu sendiri (alamat yang sama
                    dengan situs ini ditolak server), tanpa allow-top-navigation.
                -->
                <iframe
                    v-if="data.embeddable"
                    :src="url"
                    :title="title"
                    :height="height"
                    class="block w-full border-0"
                    sandbox="allow-scripts allow-same-origin allow-forms allow-popups allow-popups-to-escape-sandbox allow-downloads"
                    referrerpolicy="strict-origin-when-cross-origin"
                    loading="lazy"
                />
                <p
                    v-else
                    class="text-ink-muted p-6 text-base leading-relaxed sm:p-8"
                >
                    Isi ini tidak dapat ditampilkan di halaman ini. Silakan buka
                    langsung di situs asalnya.
                </p>
            </div>

            <p class="mt-4">
                <a
                    :href="url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="text-brand-700 hover:text-brand-900 inline-flex min-h-11 items-center gap-2 rounded-full px-1 font-bold underline-offset-4 hover:underline"
                >
                    Buka {{ data.host }} di tab baru
                    <ExternalLink class="size-4" aria-hidden="true" />
                </a>
            </p>
        </div>
    </section>
</template>
