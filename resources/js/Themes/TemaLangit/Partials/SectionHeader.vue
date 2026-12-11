<!--
    PERINGATAN UNTUK TIM MAGANG
    Hanya <template> dan class Tailwind yang boleh diubah.
    <script setup> DILARANG disentuh: props dan logikanya adalah kontrak tema.
-->
<script setup lang="ts">
import type { LucideIcon } from '@lucide/vue';
import { ArrowRight } from '@lucide/vue';

defineProps<{
    /** Ikon bagian (hiasan): tampil dalam chip kuning di kiri judul. */
    icon?: LucideIcon;
    title: string;
    headingId: string;
    description?: string | null;
    actionLabel?: string | null;
    actionHref?: string | null;
}>();
</script>

<template>
    <div
        class="mb-8 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between sm:gap-6"
    >
        <div class="flex max-w-2xl items-start gap-4">
            <span
                v-if="icon"
                class="bg-gold-300 text-brand-950 grid size-12 flex-none place-items-center rounded-2xl shadow-card"
                aria-hidden="true"
            >
                <component :is="icon" class="size-6" />
            </span>
            <div>
                <h2
                    :id="headingId"
                    class="text-brand-950 text-2xl leading-tight font-extrabold tracking-tight sm:text-3xl"
                >
                    {{ title }}
                </h2>
                <p
                    v-if="description"
                    class="text-ink-muted mt-2 text-base leading-relaxed"
                >
                    {{ description }}
                </p>
            </div>
        </div>
        <a
            v-if="actionLabel && actionHref"
            :href="actionHref"
            class="group text-brand-800 bg-brand-100 hover:bg-brand-200 inline-flex min-h-11 flex-none items-center gap-2 self-start rounded-full px-5 font-bold transition-colors sm:self-auto"
        >
            {{ actionLabel }}
            <ArrowRight
                class="ease-out-expo size-4 transition-transform duration-300 group-hover:translate-x-1"
                aria-hidden="true"
            />
        </a>
    </div>
</template>
