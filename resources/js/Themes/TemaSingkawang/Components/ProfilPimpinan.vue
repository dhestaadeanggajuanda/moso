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
    <section
        class="bg-mist py-14 sm:py-20"
        :aria-labelledby="title ? headingId : nameId"
    >
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <h2
                v-if="title"
                :id="headingId"
                class="text-brand-950 mb-8 text-2xl leading-tight font-extrabold tracking-tight sm:text-3xl"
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
                        class="rounded-card ring-line aspect-[3/4] w-full object-cover ring-1 shadow-card"
                    />
                    <div
                        v-else
                        class="rounded-card ring-line bg-brand-100 text-brand-800 grid aspect-[3/4] w-full place-items-center ring-1"
                        aria-hidden="true"
                    >
                        <UserRound class="size-20" />
                    </div>
                </div>

                <div class="min-w-0">
                    <component
                        :is="title ? 'h3' : 'h2'"
                        :id="nameId"
                        class="text-brand-950 text-2xl leading-tight font-extrabold tracking-tight wrap-anywhere sm:text-3xl"
                    >
                        {{ name }}
                    </component>
                    <p
                        class="text-brand-700 mt-1 text-lg font-bold wrap-anywhere"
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
                            class="text-ink leading-relaxed wrap-anywhere"
                        >
                            {{ paragraph }}
                        </p>
                    </div>

                    <div
                        v-if="vision"
                        class="rounded-card bg-canvas ring-line mt-8 flex gap-4 p-5 ring-1 shadow-card"
                    >
                        <Quote
                            class="text-brand-600 mt-1 size-6 flex-none"
                            aria-hidden="true"
                        />
                        <div class="min-w-0">
                            <h4 class="text-brand-950 text-lg font-bold">
                                Visi
                            </h4>
                            <p
                                class="text-ink mt-1 leading-relaxed wrap-anywhere"
                            >
                                {{ vision }}
                            </p>
                        </div>
                    </div>

                    <div v-if="missions.length" class="mt-8">
                        <h4 class="text-brand-950 text-lg font-bold">Misi</h4>
                        <ol class="mt-3 grid gap-3">
                            <li
                                v-for="(mission, index) in missions"
                                :key="index"
                                class="flex gap-3"
                            >
                                <span
                                    class="bg-brand-800 mt-0.5 grid size-7 flex-none place-items-center rounded-full text-sm font-bold text-white"
                                    aria-hidden="true"
                                >
                                    {{ index + 1 }}
                                </span>
                                <span
                                    class="text-ink min-w-0 leading-relaxed wrap-anywhere"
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
    </section>
</template>
