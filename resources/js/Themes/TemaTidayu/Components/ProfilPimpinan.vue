<!--
    PERINGATAN UNTUK TIM MAGANG
    Hanya <template> dan class Tailwind yang boleh diubah.
    <script setup> DILARANG disentuh: props adalah kontrak dengan BlockRegistry
    (App\Services\PageBuilder\Blocks\ProfilPimpinanBlock).
    Nama, jabatan, sambutan, visi, dan misi adalah teks polos dari pengelola: tampilkan dengan {{ }}, JANGAN v-html.
-->
<script setup lang="ts">
import { Quote, UserRound } from '@lucide/vue';
import { computed, useId } from 'vue';
import type { BlockDataMap, ProfilPimpinanProps } from '@/types/blocks';
import Ornamen from '../Partials/Ornamen.vue';
import { vReveal } from '../Partials/reveal';

const props = defineProps<
    ProfilPimpinanProps & {
        data: BlockDataMap['ProfilPimpinan'];
    }
>();

const headingId = useId();
const nameId = useId();

/** Sambutan dipecah per baris kosong menjadi paragraf. */
const greetingParagraphs = computed(() =>
    (props.greeting ?? '')
        .split(/\n{2,}/)
        .map((paragraph) => paragraph.trim())
        .filter(Boolean),
);
const missions = computed(() => props.missions.filter(Boolean));
</script>

<template>
    <!-- Bidang gelap ulin dengan tepi Pucuk Rebung emas, seperti sorotan editorial. -->
    <section
        class="bg-malam text-canvas relative isolate overflow-hidden"
        :aria-labelledby="title ? headingId : nameId"
    >
        <Ornamen variant="rebung" class="text-gold-600/70" />
        <svg
            viewBox="0 0 200 200"
            fill="none"
            class="text-gold-400 pointer-events-none absolute -right-10 -bottom-10 -z-10 size-80 opacity-[0.05]"
            aria-hidden="true"
            focusable="false"
        >
            <path
                d="M20 100C20 60 70 60 70 95 70 70 120 70 120 100 120 65 175 65 175 105 175 140 130 145 100 135 70 150 20 135 20 100Z"
                stroke="currentColor"
                stroke-width="4"
            />
            <path
                d="M40 120C55 105 85 105 100 120 115 105 145 105 160 120"
                stroke="currentColor"
                stroke-width="3"
                stroke-linecap="round"
            />
        </svg>

        <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 sm:py-20 lg:px-8">
            <h2
                v-if="title"
                :id="headingId"
                class="text-canvas mb-8 text-2xl leading-tight font-bold tracking-tight sm:text-3xl"
            >
                {{ title }}
            </h2>

            <div
                class="grid gap-8 lg:grid-cols-[18rem_minmax(0,1fr)] lg:gap-12"
                v-reveal="0"
            >
                <div class="mx-auto w-full max-w-xs lg:mx-0">
                    <img
                        v-if="data?.photo_url"
                        :src="data.photo_url"
                        :alt="photo_alt ?? `Foto ${name}`"
                        loading="lazy"
                        decoding="async"
                        class="rounded-card ring-gold-600/50 shadow-glow aspect-[3/4] w-full object-cover ring-1"
                    />
                    <div
                        v-else
                        class="rounded-card ring-gold-600/50 bg-malam-2 text-gold-400 grid aspect-[3/4] w-full place-items-center ring-1"
                        aria-hidden="true"
                    >
                        <UserRound class="size-20" />
                    </div>
                </div>

                <div class="min-w-0">
                    <component
                        :is="title ? 'h3' : 'h2'"
                        :id="nameId"
                        class="text-canvas text-2xl leading-tight font-bold tracking-tight wrap-anywhere sm:text-3xl"
                    >
                        {{ name }}
                    </component>
                    <p
                        class="text-gold-300 mt-1 text-lg font-semibold wrap-anywhere"
                    >
                        {{ position }}
                    </p>

                    <div
                        v-if="greetingParagraphs.length"
                        class="mt-6 grid gap-4"
                    >
                        <p
                            v-for="(paragraph, index) in greetingParagraphs"
                            :key="index"
                            class="text-canvas leading-relaxed wrap-anywhere"
                        >
                            {{ paragraph }}
                        </p>
                    </div>

                    <figure
                        v-if="vision"
                        class="border-gold-600 mt-8 border-l-2 pl-5 sm:pl-6"
                    >
                        <figcaption
                            class="text-gold-300 flex items-center gap-2 text-sm font-bold tracking-widest uppercase"
                        >
                            <Quote
                                class="size-5 flex-none"
                                aria-hidden="true"
                            />
                            Visi
                        </figcaption>
                        <blockquote
                            class="text-canvas mt-3 font-serif text-xl leading-snug wrap-anywhere italic sm:text-2xl"
                        >
                            {{ vision }}
                        </blockquote>
                    </figure>

                    <div v-if="missions.length" class="mt-8">
                        <h4
                            class="text-gold-300 text-sm font-bold tracking-widest uppercase"
                        >
                            Misi
                        </h4>
                        <ol class="mt-3 grid gap-3">
                            <li
                                v-for="(mission, index) in missions"
                                :key="index"
                                class="flex gap-3"
                            >
                                <span
                                    class="bg-gold-400 text-brand-950 mt-0.5 grid size-7 flex-none place-items-center rounded-lg text-sm font-bold"
                                    aria-hidden="true"
                                >
                                    {{ index + 1 }}
                                </span>
                                <span
                                    class="text-canvas min-w-0 leading-relaxed wrap-anywhere"
                                >
                                    <span class="sr-only"
                                        >Misi {{ index + 1 }}:
                                    </span>
                                    {{ mission }}
                                </span>
                            </li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <Ornamen variant="rebung" flip class="text-gold-600/70" />
    </section>
</template>
