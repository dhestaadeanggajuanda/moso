<script setup lang="ts">
/**
 * Ilustrasi vektor pengganti foto untuk kartu tanpa gambar. Satu dari enam
 * karya (vihara, rumah Melayu, perisai Talawang, hidangan, lampion, mangkuk)
 * dipilih dari `seed`, sehingga kartu yang sama selalu mendapat karya yang
 * sama. Tanpa gambar eksternal; murni hiasan.
 */
import { computed } from 'vue';
import Ornamen from './Ornamen.vue';

const props = defineProps<{
    /** Teks apa pun yang stabil per kartu (id atau judul). */
    seed: string;
}>();

const ARTWORKS = 6;

const index = computed(() => {
    let sum = 0;

    for (const char of props.seed) {
        sum = (sum * 31 + char.charCodeAt(0)) % 9973;
    }

    return sum % ARTWORKS;
});

const backgrounds = [
    'from-brand-900 via-brand-700 to-gold-700',
    'from-zamrud-900 via-zamrud-700 to-zamrud-800',
    'from-malam via-terakota-700 to-gold-700',
    'from-gold-700 via-brand-900 to-malam',
    'from-brand-900 via-brand-700 to-gold-600',
    'from-zamrud-900 via-zamrud-700 to-malam',
];
</script>

<template>
    <div
        class="relative grid size-full place-items-center overflow-hidden bg-linear-to-br"
        :class="backgrounds[index]"
        aria-hidden="true"
    >
        <svg
            viewBox="0 0 240 130"
            class="h-[72%] w-auto max-w-[80%] transition-transform duration-500 ease-out group-hover:scale-105"
            fill="none"
            focusable="false"
        >
            <!-- Vihara beratap pagoda -->
            <g v-if="index === 0">
                <path
                    d="M35 55Q120 22 205 55L188 64Q120 38 52 64Z"
                    class="fill-gold-400"
                />
                <path
                    d="M55 72Q120 46 185 72L172 79Q120 58 68 79Z"
                    class="fill-gold-600"
                />
                <rect
                    x="76"
                    y="79"
                    width="88"
                    height="36"
                    rx="4"
                    class="fill-brand-900 stroke-gold-400"
                    stroke-width="1.5"
                />
                <circle cx="120" cy="97" r="10" class="fill-gold-400" />
                <circle
                    cx="92"
                    cy="68"
                    r="6"
                    class="fill-brand-500 stroke-gold-400"
                />
                <circle
                    cx="148"
                    cy="68"
                    r="6"
                    class="fill-brand-500 stroke-gold-400"
                />
            </g>
            <!-- Rumah Melayu dengan atap Pucuk Rebung -->
            <g v-else-if="index === 1">
                <path
                    d="M120 18 190 62H50Z"
                    class="fill-zamrud-800 stroke-gold-400"
                    stroke-width="2"
                />
                <path
                    d="M120 32 168 62H72Z"
                    class="stroke-zamrud-300"
                    stroke-width="1.5"
                />
                <rect
                    x="65"
                    y="62"
                    width="110"
                    height="42"
                    class="fill-zamrud-900 stroke-gold-400"
                    stroke-width="1.5"
                />
                <path d="M105 104 120 76 135 104Z" class="fill-gold-400" />
                <path
                    d="M82 104v14M158 104v14"
                    class="stroke-gold-400"
                    stroke-width="3"
                />
            </g>
            <!-- Perisai Talawang -->
            <g v-else-if="index === 2">
                <path
                    d="M120 14 156 65 120 116 84 65Z"
                    class="fill-malam-2 stroke-gold-400"
                    stroke-width="2.2"
                />
                <path
                    d="M120 30 142 65 120 100 98 65Z"
                    class="stroke-gold-500"
                    stroke-width="1.8"
                />
                <path d="M84 52 48 34 62 62Z" class="fill-gold-600/70" />
                <path d="M156 52 192 34 178 62Z" class="fill-gold-600/70" />
                <circle cx="120" cy="65" r="7" class="fill-gold-400" />
            </g>
            <!-- Hidangan kukus -->
            <g v-else-if="index === 3">
                <ellipse
                    cx="120"
                    cy="88"
                    rx="68"
                    ry="18"
                    class="fill-gold-600/35 stroke-gold-400"
                    stroke-width="1.8"
                />
                <path
                    d="M82 82C82 62 114 62 114 82Z"
                    class="fill-canvas stroke-gold-600"
                    stroke-width="1.5"
                />
                <path
                    d="M124 82C124 62 156 62 156 82Z"
                    class="fill-canvas stroke-gold-600"
                    stroke-width="1.5"
                />
                <path
                    d="M104 48C100 38 108 32 104 22M134 48C130 38 138 32 134 22"
                    class="stroke-gold-400"
                    stroke-width="2"
                    stroke-linecap="round"
                />
            </g>
            <!-- Lampion festival -->
            <g v-else-if="index === 4">
                <rect
                    x="92"
                    y="26"
                    width="56"
                    height="54"
                    rx="26"
                    class="fill-brand-500 stroke-gold-400"
                    stroke-width="2.2"
                />
                <ellipse
                    cx="120"
                    cy="53"
                    rx="16"
                    ry="27"
                    class="stroke-gold-400"
                    stroke-width="1.5"
                />
                <path
                    d="M120 10v16M120 80v28"
                    class="stroke-gold-400"
                    stroke-width="2.2"
                />
                <circle
                    cx="58"
                    cy="48"
                    r="14"
                    class="fill-brand-700 stroke-gold-400"
                    stroke-width="1.5"
                />
                <circle
                    cx="182"
                    cy="48"
                    r="14"
                    class="fill-brand-700 stroke-gold-400"
                    stroke-width="1.5"
                />
            </g>
            <!-- Mangkuk bubur dan garis pantai -->
            <g v-else>
                <path
                    d="M72 58H168C168 88 146 102 120 102 94 102 72 88 72 58Z"
                    class="fill-zamrud-900 stroke-gold-400"
                    stroke-width="2"
                />
                <ellipse
                    cx="120"
                    cy="58"
                    rx="48"
                    ry="10"
                    class="fill-zamrud-500 stroke-gold-400"
                    stroke-width="1.5"
                />
                <circle cx="110" cy="57" r="4" class="fill-gold-400" />
                <circle cx="130" cy="59" r="3.5" class="fill-canvas" />
                <path
                    d="M30 112Q75 104 120 112T210 112"
                    class="stroke-zamrud-400"
                    stroke-width="2"
                    stroke-linecap="round"
                />
            </g>
        </svg>

        <Ornamen
            variant="rebung"
            class="text-gold-400/40 absolute inset-x-0 bottom-0 h-3"
        />
    </div>
</template>
