<!--
    PERINGATAN UNTUK TIM MAGANG
    Hanya <template> dan class Tailwind yang boleh diubah.
    <script setup> DILARANG disentuh: props adalah kontrak dengan BlockRegistry
    (App\Services\PageBuilder\Blocks\AksesCepatBlock).
-->
<script setup lang="ts">
import type { LucideIcon } from '@lucide/vue';
import {
    CalendarDays,
    ClipboardList,
    FileChartColumn,
    FileText,
    MapPin,
    Megaphone,
    Newspaper,
    Phone,
} from '@lucide/vue';
import { computed, useId } from 'vue';
import type {
    AksesCepatIcon,
    AksesCepatProps,
    BlockDataMap,
} from '@/types/blocks';
import { vReveal } from '../Partials/reveal';

/**
 * Tiga warna budaya bergiliran: Tionghoa (merah), Dayak (terakota), Melayu
 * (zamrud). Sudut kartu diberi ornamen bergantian: lampion, belah ketupat
 * Talawang, dan Pucuk Rebung.
 */
const accents = [
    {
        chip: 'bg-brand-50 text-brand-700 ring-brand-100 group-hover:bg-brand-700 group-hover:text-white',
        corner: 'text-brand-700',
        hover: 'hover:ring-brand-300',
    },
    {
        chip: 'bg-terakota-50 text-terakota-700 ring-terakota-200 group-hover:bg-terakota-700 group-hover:text-white',
        corner: 'text-terakota-700',
        hover: 'hover:ring-terakota-200',
    },
    {
        chip: 'bg-zamrud-50 text-zamrud-700 ring-zamrud-100 group-hover:bg-zamrud-700 group-hover:text-white',
        corner: 'text-zamrud-700',
        hover: 'hover:ring-zamrud-300',
    },
] as const;

const props = defineProps<
    AksesCepatProps & {
        data: BlockDataMap['AksesCepat'];
    }
>();

const icons: Record<AksesCepatIcon, LucideIcon> = {
    layanan: ClipboardList,
    pengaduan: Megaphone,
    dokumen: FileText,
    laporan: FileChartColumn,
    kontak: Phone,
    berita: Newspaper,
    agenda: CalendarDays,
    lokasi: MapPin,
};

const headingId = useId();

/** Tautan ke situs lain dibuka di tab baru. */
const links = computed(() =>
    props.items.map((item) => ({
        ...item,
        component: icons[item.icon] ?? ClipboardList,
        external: /^https?:\/\//i.test(item.url),
    })),
);
</script>

<template>
    <nav
        class="bg-canvas pt-8 pb-2 sm:pt-12 sm:pb-4"
        :aria-labelledby="title ? headingId : undefined"
        :aria-label="title ? undefined : 'Akses cepat'"
    >
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <h2
                v-if="title"
                :id="headingId"
                class="text-brand-950 mb-5 text-xl font-bold tracking-tight sm:text-2xl"
            >
                {{ title }}
            </h2>
            <!--
                Ponsel: ikon di atas label agar kata panjang tetap utuh.
                Tiga tautan satu baris, ikon pindah ke samping label mulai md.
                Jumlah lain dua kolom, ikon di samping label mulai sm, dan
                empat kolom mulai lg bila ada empat tautan atau lebih.
            -->
            <ul
                class="grid gap-2 sm:gap-4"
                :class="
                    links.length === 3
                        ? 'grid-cols-3'
                        : links.length >= 4
                          ? 'grid-cols-2 lg:grid-cols-4'
                          : 'grid-cols-2'
                "
            >
                <li
                    v-for="(link, index) in links"
                    v-reveal="index"
                    :key="`${index}-${link.label}`"
                >
                    <a
                        :href="link.url"
                        :target="link.external ? '_blank' : undefined"
                        :rel="link.external ? 'noopener noreferrer' : undefined"
                        class="group rounded-card bg-paper ring-line hover:shadow-raised td-card relative flex h-full flex-col items-center gap-2 overflow-hidden px-2 py-3 text-center ring-1 shadow-card"
                        :class="[
                            accents[index % 3].hover,
                            links.length === 3
                                ? 'sm:p-4 md:min-h-20 md:flex-row md:gap-4 md:p-5 md:text-left'
                                : 'sm:min-h-20 sm:flex-row sm:gap-4 sm:p-5 sm:text-left',
                        ]"
                    >
                        <!-- Ornamen sudut: lampion, Talawang, Pucuk Rebung. -->
                        <svg
                            viewBox="0 0 100 100"
                            fill="none"
                            class="pointer-events-none absolute -right-3 -bottom-3 size-20 opacity-[0.07] transition-opacity group-hover:opacity-[0.14] sm:size-24"
                            :class="accents[index % 3].corner"
                            aria-hidden="true"
                            focusable="false"
                        >
                            <g v-if="index % 3 === 0" stroke="currentColor">
                                <rect
                                    x="25"
                                    y="20"
                                    width="50"
                                    height="55"
                                    rx="22"
                                    stroke-width="4"
                                />
                                <ellipse
                                    cx="50"
                                    cy="47"
                                    rx="14"
                                    ry="27"
                                    stroke-width="3"
                                />
                                <path d="M50 5v15M50 75v20" stroke-width="4" />
                            </g>
                            <g
                                v-else-if="index % 3 === 1"
                                stroke="currentColor"
                            >
                                <path
                                    d="M50 8 85 50 50 92 15 50Z"
                                    stroke-width="4"
                                />
                                <path
                                    d="M50 24 70 50 50 76 30 50Z"
                                    stroke-width="3"
                                />
                                <circle
                                    cx="50"
                                    cy="50"
                                    r="6"
                                    fill="currentColor"
                                />
                            </g>
                            <g v-else stroke="currentColor">
                                <path d="M50 15 85 85H15Z" stroke-width="4" />
                                <path d="M50 36 72 85H28Z" stroke-width="3" />
                                <path d="M50 15v70" stroke-width="2.5" />
                            </g>
                        </svg>

                        <span
                            class="relative grid size-10 flex-none place-items-center rounded-2xl ring-1 transition-colors duration-300 sm:size-12"
                            :class="accents[index % 3].chip"
                            aria-hidden="true"
                        >
                            <component
                                :is="link.component"
                                class="size-5 sm:size-6"
                            />
                        </span>
                        <span
                            class="text-brand-950 group-hover:text-brand-700 relative min-w-0 font-serif text-sm leading-tight font-bold wrap-anywhere sm:text-base sm:leading-snug"
                        >
                            {{ link.label }}
                            <span v-if="link.external" class="sr-only">
                                (membuka tab baru)
                            </span>
                        </span>
                    </a>
                </li>
            </ul>
        </div>
    </nav>
</template>
