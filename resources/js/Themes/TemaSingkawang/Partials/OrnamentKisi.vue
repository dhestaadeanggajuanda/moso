<script setup lang="ts">
/**
 * Pola kisi (lattice) tipis untuk latar hero dan footer. Warna garis
 * mengikuti `currentColor`; atur transparansi dari luar (mis. `text-white/10`).
 */
defineProps<{ id?: string }>();
</script>

<template>
    <svg
        class="size-full"
        aria-hidden="true"
        focusable="false"
        xmlns="http://www.w3.org/2000/svg"
    >
        <defs>
            <pattern
                :id="id ?? 'sk-kisi'"
                width="44"
                height="44"
                patternUnits="userSpaceOnUse"
            >
                <path
                    d="M22 0 44 22 22 44 0 22Z M22 11 33 22 22 33 11 22Z"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1"
                />
            </pattern>
        </defs>
        <rect width="100%" height="100%" :fill="`url(#${id ?? 'sk-kisi'})`" />
    </svg>
</template>
