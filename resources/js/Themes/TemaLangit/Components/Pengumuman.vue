<!--
    PERINGATAN UNTUK TIM MAGANG
    Hanya <template> dan class Tailwind yang boleh diubah.
    <script setup> DILARANG disentuh: props adalah kontrak dengan BlockRegistry
    (App\Services\PageBuilder\Blocks\PengumumanBlock).
    Judul dan isi pengumuman adalah teks polos dari pengelola: tampilkan dengan {{ }}, JANGAN v-html.
-->
<script setup lang="ts">
import { ArrowRight, Info, TriangleAlert } from '@lucide/vue';
import { computed, useId } from 'vue';
import type { BlockDataMap, PengumumanProps } from '@/types/blocks';
import { vReveal } from '../Partials/reveal';

const props = defineProps<
    PengumumanProps & {
        data: BlockDataMap['Pengumuman'];
    }
>();

const headingId = useId();
const important = computed(() => props.level === 'penting');

/** Tautan ke situs lain dibuka di tab baru. */
const external = computed(() => /^https?:\/\//i.test(props.link_url ?? ''));
</script>

<template>
    <!-- Server menandai blok kedaluwarsa dengan active=false: tidak ada yang dirender. -->
    <section
        v-if="data?.active !== false"
        class="bg-canvas py-6 sm:py-8"
        :aria-labelledby="headingId"
    >
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div
                class="rounded-card flex flex-col gap-4 p-5 ring-1 shadow-card sm:flex-row sm:items-center sm:gap-6 sm:p-6"
                :class="
                    important
                        ? 'bg-gold-200 ring-gold-400'
                        : 'bg-brand-50 ring-brand-200'
                "
                v-reveal
            >
                <span
                    class="grid size-12 flex-none place-items-center rounded-2xl"
                    :class="
                        important
                            ? 'bg-gold-400 text-brand-950'
                            : 'bg-brand-100 text-brand-800'
                    "
                    aria-hidden="true"
                >
                    <TriangleAlert v-if="important" class="size-6" />
                    <Info v-else class="size-6" />
                </span>

                <div class="min-w-0 flex-1">
                    <p
                        class="text-brand-900 text-xs font-bold tracking-wider uppercase"
                    >
                        {{ important ? 'Penting' : 'Informasi' }}
                    </p>
                    <h2
                        :id="headingId"
                        class="text-brand-950 mt-1 text-lg leading-snug font-bold sm:text-xl"
                    >
                        {{ title }}
                    </h2>
                    <p
                        class="text-ink mt-1.5 leading-relaxed whitespace-pre-line"
                    >
                        {{ body }}
                    </p>
                </div>

                <a
                    v-if="link_url && link_label"
                    :href="link_url"
                    :target="external ? '_blank' : undefined"
                    :rel="external ? 'noopener noreferrer' : undefined"
                    class="group bg-brand-800 hover:bg-brand-900 inline-flex h-11 flex-none items-center justify-center gap-2 self-start rounded-full px-5 font-bold text-white transition-colors sm:self-center"
                >
                    {{ link_label }}
                    <ArrowRight
                        class="ease-out-expo size-4 transition-transform duration-300 group-hover:translate-x-1"
                        aria-hidden="true"
                    />
                    <span v-if="external" class="sr-only">
                        (membuka tab baru)
                    </span>
                </a>
            </div>
        </div>
    </section>
</template>
