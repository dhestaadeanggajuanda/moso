<script setup lang="ts">
import { MoonStar, Sun } from '@lucide/vue';
import { onMounted } from 'vue';
import {
    festivalNight,
    restoreFestivalMode,
    toggleFestivalMode,
} from './festival';

onMounted(restoreFestivalMode);
</script>

<template>
    <button
        type="button"
        :aria-pressed="festivalNight"
        class="border-line bg-paper text-ink hover:border-gold-600 hover:text-gold-700 aria-pressed:border-gold-600 aria-pressed:bg-malam aria-pressed:text-gold-300 inline-flex h-11 w-11 cursor-pointer items-center justify-center gap-2 rounded-xl border text-sm font-semibold whitespace-nowrap shadow-sm transition-colors xl:w-auto xl:px-4"
        @click="toggleFestivalMode"
    >
        <Sun v-if="festivalNight" class="size-4 flex-none" aria-hidden="true" />
        <MoonStar
            v-else
            class="text-brand-700 size-4 flex-none"
            aria-hidden="true"
        />
        <!-- Label tampil dari lebar xl; di bawahnya hanya ikon (nama tetap terbaca pembaca layar). -->
        <span class="sr-only xl:not-sr-only">Mode Malam Festival</span>
    </button>
</template>
