<script setup lang="ts">
/**
 * Hiasan latar hero: matahari kuning dan awan yang melayang pelan. Murni
 * dekoratif (aria-hidden), berada di belakang teks, dan diam saat gerak
 * dikurangi atau dihentikan lewat widget aksesibilitas.
 */
</script>

<template>
    <div
        class="pointer-events-none absolute inset-0 -z-10 overflow-hidden"
        aria-hidden="true"
    >
        <span
            class="lg-bob bg-gold-300 absolute -top-12 -right-8 size-44 rounded-full sm:top-6 sm:right-[7%] sm:size-60 lg:size-72"
        />
        <span
            class="bg-gold-200 absolute -top-24 -right-20 size-72 rounded-full opacity-70 sm:top-[-2rem] sm:right-[3%] sm:size-96 lg:size-[28rem]"
        />
        <svg
            viewBox="0 0 200 80"
            class="lg-drift text-canvas absolute top-[10%] left-[48%] hidden w-44 sm:block sm:w-52"
            fill="currentColor"
        >
            <path
                d="M44 72C20 72 10 54 24 42 24 24 48 18 62 28 70 8 108 6 118 28 140 18 168 32 164 52 184 54 184 72 160 72Z"
            />
        </svg>
        <svg
            viewBox="0 0 200 80"
            class="lg-drift-slow text-canvas absolute right-[-3rem] bottom-[26%] w-36 opacity-90 sm:right-[8%] sm:bottom-[22%] sm:w-52"
            fill="currentColor"
        >
            <path
                d="M44 72C20 72 10 54 24 42 24 24 48 18 62 28 70 8 108 6 118 28 140 18 168 32 164 52 184 54 184 72 160 72Z"
            />
        </svg>
    </div>
</template>
