<!--
    PERINGATAN UNTUK TIM MAGANG
    Hanya <template> dan class Tailwind yang boleh diubah.
    <script setup> DILARANG disentuh: props dan logikanya adalah kontrak tema.
-->
<script setup lang="ts">
/**
 * Kepala halaman daftar (layanan, berita, PPID, E-SAKIP): bidang langit dengan
 * remah roti, judul h1, dan deskripsi. Slot bawaan untuk kolom cari.
 */
import HeroDekor from './HeroDekor.vue';
import OrnamentAwan from './OrnamentAwan.vue';

defineProps<{
    homeUrl: string;
    title: string;
    description?: string | null;
    /** Remah roti setelah "Beranda"; item terakhir adalah halaman ini. */
    trail: { label: string; href?: string | null }[];
}>();
</script>

<template>
    <header
        class="from-brand-100 to-brand-50 relative isolate overflow-hidden bg-linear-to-b"
    >
        <HeroDekor />
        <div
            class="mx-auto max-w-7xl px-4 pt-8 pb-14 sm:px-6 sm:pt-12 sm:pb-20 lg:px-8"
        >
            <nav aria-label="Remah roti" class="text-ink-muted text-sm">
                <ol class="flex flex-wrap items-center gap-x-2 gap-y-1">
                    <li>
                        <a
                            :href="homeUrl"
                            class="text-brand-700 font-semibold hover:underline"
                        >
                            Beranda
                        </a>
                    </li>
                    <template v-for="(crumb, index) in trail" :key="index">
                        <li aria-hidden="true">/</li>
                        <li
                            :aria-current="
                                index === trail.length - 1 ? 'page' : undefined
                            "
                        >
                            <a
                                v-if="crumb.href && index < trail.length - 1"
                                :href="crumb.href"
                                class="text-brand-700 font-semibold hover:underline"
                            >
                                {{ crumb.label }}
                            </a>
                            <template v-else>{{ crumb.label }}</template>
                        </li>
                    </template>
                </ol>
            </nav>
            <h1
                class="text-brand-950 lg-lift mt-4 max-w-3xl text-3xl leading-tight font-extrabold tracking-tight sm:text-5xl"
            >
                {{ title }}
            </h1>
            <p
                v-if="description"
                class="text-ink-muted lg-rise mt-4 max-w-2xl text-lg leading-relaxed"
            >
                {{ description }}
            </p>

            <slot />
        </div>
        <OrnamentAwan
            class="text-mist pointer-events-none absolute inset-x-0 bottom-0 -mb-px"
        />
    </header>
</template>
