<!--
    PERINGATAN UNTUK TIM MAGANG
    Hanya <template> dan class Tailwind yang boleh diubah.
    <script setup> DILARANG disentuh: props adalah kontrak dengan BlockRegistry
    (App\Services\PageBuilder\Blocks\FaqBlock).
    Pertanyaan dan jawaban adalah teks polos dari pengelola: tampilkan dengan {{ }}, JANGAN v-html.
-->
<script setup lang="ts">
import { ChevronDown, CircleQuestionMark } from '@lucide/vue';
import { computed, useId } from 'vue';
import type { BlockDataMap, FaqProps } from '@/types/blocks';
import { vReveal } from '../Partials/reveal';
import SectionHeader from '../Partials/SectionHeader.vue';

const props = defineProps<
    FaqProps & {
        data: BlockDataMap['Faq'];
    }
>();

const headingId = useId();
const items = computed(() => props.items.filter((item) => item.question));
</script>

<template>
    <section
        v-if="items.length"
        class="bg-mist py-14 sm:py-20"
        :aria-labelledby="title ? headingId : undefined"
        :aria-label="title ? undefined : 'Pertanyaan yang sering diajukan'"
    >
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            <SectionHeader
                v-if="title"
                :icon="CircleQuestionMark"
                :title="title"
                :heading-id="headingId"
            />

            <!-- <details> asli: berfungsi tanpa JavaScript dan dapat dioperasikan keyboard. -->
            <div class="grid gap-3">
                <details
                    v-for="(item, index) in items"
                    v-reveal="index"
                    :key="index"
                    class="group rounded-card bg-canvas ring-line open:ring-brand-300 ring-1 shadow-card"
                >
                    <summary
                        class="rounded-card text-brand-950 hover:text-brand-700 flex min-h-14 cursor-pointer list-none items-center justify-between gap-4 px-5 py-4 text-base font-bold sm:px-6 sm:text-lg [&::-webkit-details-marker]:hidden"
                    >
                        <span class="min-w-0 wrap-anywhere">{{
                            item.question
                        }}</span>
                        <span
                            class="bg-brand-100 text-brand-800 group-open:bg-brand-700 grid size-8 flex-none place-items-center rounded-full transition-colors group-open:text-white"
                            aria-hidden="true"
                        >
                            <ChevronDown
                                class="size-5 transition-transform duration-200 group-open:rotate-180"
                            />
                        </span>
                    </summary>
                    <div class="border-line lg-rise border-t px-5 py-4 sm:px-6">
                        <p
                            class="text-ink leading-relaxed wrap-anywhere whitespace-pre-line"
                        >
                            {{ item.answer }}
                        </p>
                    </div>
                </details>
            </div>
        </div>
    </section>
</template>
