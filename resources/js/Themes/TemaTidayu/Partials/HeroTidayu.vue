<script setup lang="ts">
/**
 * Komposisi hero Tidayu, SVG inline tanpa gambar eksternal: Lampion dan Awan
 * Larat (Tionghoa), perisai Talawang (Dayak), dan Pucuk Rebung songket
 * (Melayu). Di Mode Malam Festival, kartu bercahaya emas. Hiasan murni:
 * ilustrasinya aria-hidden, maknanya ada di daftar keterangan.
 */
</script>

<template>
    <figure
        class="td-surface rounded-card bg-paper ring-line malam:bg-malam-2 malam:ring-gold-600/50 malam:shadow-glow relative overflow-hidden p-5 ring-1 shadow-card sm:p-7"
    >
        <figcaption
            class="text-ink-muted malam:text-canvas mb-4 flex items-center justify-between gap-3 text-xs font-semibold"
        >
            <span class="flex items-center gap-1.5 tracking-widest uppercase">
                <span
                    class="bg-gold-600 size-2 rounded-full"
                    aria-hidden="true"
                />
                Simbol Tidayu
            </span>
            <span
                class="border-line bg-canvas text-ink malam:border-gold-600/50 malam:bg-malam malam:text-gold-300 rounded-full border px-2.5 py-0.5 text-[0.75rem]"
            >
                Warisan hidup
            </span>
        </figcaption>

        <div
            class="from-malam via-malam-2 to-malam relative overflow-hidden rounded-2xl bg-linear-to-b p-4 sm:p-6"
        >
            <!-- Aura emas: samar di siang hari, menyala di Mode Malam Festival. -->
            <div
                class="td-surface malam:opacity-60 pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_50%_42%,var(--color-gold-600),transparent_62%)] opacity-30"
                aria-hidden="true"
            />
            <svg
                viewBox="0 0 420 380"
                class="relative h-auto w-full"
                fill="none"
                aria-hidden="true"
                focusable="false"
            >
                <circle
                    cx="210"
                    cy="165"
                    r="126"
                    class="stroke-gold-600/40"
                    stroke-dasharray="4 6"
                />
                <circle cx="210" cy="165" r="105" class="stroke-canvas/15" />

                <!-- Awan Larat (Tionghoa) -->
                <g
                    class="stroke-gold-400/60"
                    stroke-width="1.8"
                    stroke-linecap="round"
                >
                    <path
                        d="M35 120C35 104 60 104 60 118 60 108 82 108 82 120 82 132 42 134 35 120Z"
                    />
                    <path
                        d="M335 105C335 89 360 89 360 103 360 93 382 93 382 105 382 117 342 119 335 105Z"
                    />
                </g>

                <!-- Lapisan belakang: perisai Talawang (Dayak) -->
                <g transform="translate(210 175)">
                    <path
                        d="M0-122 68-72V62L0 112-68 62V-72Z"
                        class="fill-malam-2 stroke-gold-600"
                        stroke-width="2.2"
                    />
                    <path
                        d="M0-106 55-63V53L0 96-55 53V-63Z"
                        class="stroke-terakota-200/60"
                        stroke-width="1.5"
                    />
                    <path
                        d="M-55-30-96-58-82-15-55-5"
                        class="fill-terakota-700/50 stroke-gold-600"
                        stroke-width="2"
                    />
                    <path
                        d="M55-30 96-58 82-15 55-5"
                        class="fill-terakota-700/50 stroke-gold-600"
                        stroke-width="2"
                    />
                    <path
                        d="M0-82 14-66 0-50-14-66Z"
                        class="fill-gold-600/80"
                    />
                    <path
                        d="M0 42 14 58 0 74-14 58Z"
                        class="fill-gold-600/80"
                    />
                </g>

                <!-- Lapisan tengah: lampion dan atap pagoda (Tionghoa) -->
                <g class="td-pulse" transform="translate(210 162)">
                    <path
                        d="M0-115v59"
                        class="stroke-gold-400"
                        stroke-width="2.5"
                    />
                    <path
                        d="M-46-46Q0-66 46-46L34-38Q0-50-34-38Z"
                        class="fill-gold-600"
                    />
                    <rect
                        x="-36"
                        y="-38"
                        width="72"
                        height="68"
                        rx="32"
                        class="fill-brand-600 stroke-gold-400"
                        stroke-width="2"
                    />
                    <ellipse
                        cx="0"
                        cy="-4"
                        rx="22"
                        ry="34"
                        class="stroke-gold-400/65"
                        stroke-width="1.4"
                    />
                    <ellipse
                        cx="0"
                        cy="-4"
                        rx="10"
                        ry="34"
                        class="stroke-gold-400/65"
                        stroke-width="1.4"
                    />
                    <rect
                        x="-13"
                        y="-17"
                        width="26"
                        height="26"
                        rx="4"
                        transform="rotate(45 0 -4)"
                        class="fill-gold-400"
                    />
                    <circle cx="0" cy="-4" r="5" class="fill-brand-700" />
                    <rect
                        x="-20"
                        y="30"
                        width="40"
                        height="7"
                        rx="2"
                        class="fill-gold-600"
                    />
                    <path
                        d="M-10 37-12 62M10 37 12 62"
                        class="stroke-brand-500"
                        stroke-width="2"
                        stroke-linecap="round"
                    />
                    <path
                        d="M0 37v31"
                        class="stroke-gold-400"
                        stroke-width="2.2"
                        stroke-linecap="round"
                    />
                </g>

                <!-- Lapisan dasar: Pucuk Rebung songket (Melayu) -->
                <g transform="translate(0 292)">
                    <rect
                        y="38"
                        width="420"
                        height="50"
                        class="fill-zamrud-900/70"
                    />
                    <g class="stroke-gold-400" stroke-width="1.3">
                        <path d="M10 42 45 6 80 42Z" class="fill-zamrud-700" />
                        <path
                            d="M80 42 115 6 150 42Z"
                            class="fill-zamrud-600"
                        />
                        <path
                            d="M150 42 210-8 270 42Z"
                            class="fill-zamrud-700"
                            stroke-width="1.8"
                        />
                        <path
                            d="M270 42 305 6 340 42Z"
                            class="fill-zamrud-600"
                        />
                        <path
                            d="M340 42 375 6 410 42Z"
                            class="fill-zamrud-700"
                        />
                    </g>
                    <path
                        d="M180 42 210 12 240 42"
                        class="stroke-gold-400"
                        stroke-width="1.2"
                    />
                    <circle cx="210" cy="28" r="3.5" class="fill-gold-400" />
                </g>
            </svg>
        </div>

        <ul class="mt-4 flex flex-wrap items-center gap-2 text-sm font-medium">
            <li
                class="bg-brand-50 text-brand-700 inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1"
            >
                <span
                    class="bg-brand-700 size-2 rounded-full"
                    aria-hidden="true"
                />
                Lampion Tionghoa
            </li>
            <li
                class="bg-terakota-50 text-terakota-700 inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1"
            >
                <span
                    class="bg-terakota-700 size-2 rounded-full"
                    aria-hidden="true"
                />
                Perisai Talawang
            </li>
            <li
                class="bg-zamrud-50 text-zamrud-700 inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1"
            >
                <span
                    class="bg-zamrud-700 size-2 rounded-full"
                    aria-hidden="true"
                />
                Pucuk Rebung
            </li>
        </ul>
    </figure>
</template>
