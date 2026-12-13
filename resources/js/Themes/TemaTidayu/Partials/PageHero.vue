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
import Ornamen from './Ornamen.vue';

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
        class="td-surface bg-mist border-line malam:bg-malam malam:border-gold-600/30 relative isolate overflow-hidden border-b"
    >
        <HeroDekor />
        <div
            class="mx-auto max-w-7xl px-4 pt-8 pb-16 sm:px-6 sm:pt-12 sm:pb-20 lg:px-8"
        >
            <nav
                aria-label="Remah roti"
                class="text-ink-muted malam:text-canvas text-sm"
            >
                <ol class="flex flex-wrap items-center gap-x-2 gap-y-1">
                    <li>
                        <a
                            :href="homeUrl"
                            class="text-brand-700 malam:text-gold-300 font-semibold hover:underline"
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
                                class="text-brand-700 malam:text-gold-300 font-semibold hover:underline"
                            >
                                {{ crumb.label }}
                            </a>
                            <template v-else>{{ crumb.label }}</template>
                        </li>
                    </template>
                </ol>
            </nav>
            <h1
                class="text-brand-950 malam:text-canvas td-lift mt-4 max-w-3xl text-3xl leading-tight font-bold tracking-tight sm:text-5xl"
            >
                {{ title }}
            </h1>
            <p
                v-if="description"
                class="text-ink-muted malam:text-canvas td-rise mt-4 max-w-2xl text-lg leading-relaxed"
            >
                {{ description }}
            </p>

            <slot />
        </div>
        <Ornamen
            variant="manik"
            class="text-gold-600/50 malam:text-gold-400/60 pointer-events-none absolute inset-x-0 bottom-2"
        />
    </header>
</template>
