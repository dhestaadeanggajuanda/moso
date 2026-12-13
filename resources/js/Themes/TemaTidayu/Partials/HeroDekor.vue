<script setup lang="ts">
/**
 * Hiasan latar hero: Awan Larat tipis di sudut dan, di Mode Malam Festival,
 * bintang-bintang kecil. Murni dekoratif (aria-hidden), berada di belakang
 * teks, dan diam saat gerak dikurangi atau dihentikan.
 */
</script>

<template>
    <div
        class="pointer-events-none absolute inset-0 -z-10 overflow-hidden"
        aria-hidden="true"
    >
        <svg
            viewBox="0 0 200 200"
            class="td-bob text-brand-700 malam:text-gold-400 malam:opacity-[0.08] absolute -top-12 -left-12 size-72 opacity-[0.05] sm:size-80"
            fill="none"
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
        <svg
            viewBox="0 0 200 200"
            class="td-drift-slow text-zamrud-700 malam:text-gold-400 malam:opacity-[0.07] absolute -right-16 -bottom-16 hidden size-64 rotate-180 opacity-[0.05] sm:block"
            fill="none"
            focusable="false"
        >
            <path
                d="M20 100C20 60 70 60 70 95 70 70 120 70 120 100 120 65 175 65 175 105 175 140 130 145 100 135 70 150 20 135 20 100Z"
                stroke="currentColor"
                stroke-width="4"
            />
        </svg>

        <!-- Bintang malam: hanya tampil di Mode Malam Festival. -->
        <svg
            viewBox="0 0 400 200"
            preserveAspectRatio="xMidYMid slice"
            class="td-surface fill-gold-300 malam:opacity-60 absolute inset-0 size-full opacity-0"
            focusable="false"
        >
            <circle cx="40" cy="30" r="1.4" />
            <circle cx="96" cy="74" r="1" />
            <circle cx="150" cy="22" r="1.6" class="td-pulse" />
            <circle cx="210" cy="60" r="1" />
            <circle cx="262" cy="26" r="1.4" />
            <circle cx="318" cy="84" r="1.8" class="td-pulse" />
            <circle cx="372" cy="36" r="1" />
            <circle cx="64" cy="128" r="1.2" />
            <circle cx="190" cy="150" r="1" />
            <circle cx="340" cy="150" r="1.4" />
            <circle cx="120" cy="178" r="1" class="td-pulse" />
            <circle cx="388" cy="118" r="1.2" />
        </svg>
    </div>
</template>
