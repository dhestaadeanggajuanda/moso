<!--
    PERINGATAN UNTUK TIM MAGANG
    Hanya <template> dan class Tailwind yang boleh diubah.
    <script setup> DILARANG disentuh: props adalah kontrak dengan
    resources/js/pages/site/Error.vue (dikirim App\Support\SiteErrorPage).
-->
<script setup lang="ts">
import {
    ClipboardList,
    House,
    Hourglass,
    Newspaper,
    RotateCw,
    SearchX,
    ServerCrash,
    ShieldAlert,
} from '@lucide/vue';
import { computed } from 'vue';
import type { SiteContext } from '@/types/site';
import { vReveal } from '../Partials/reveal';
import PageHero from '../Partials/PageHero.vue';

const props = defineProps<{
    /** 403, 404, 429, 500, atau 503. */
    status: number;
    title: string;
    message: string;
    site: SiteContext;
}>();

const icon = computed(() => {
    switch (props.status) {
        case 404:
            return SearchX;
        case 403:
            return ShieldAlert;
        case 429:
            return Hourglass;
        default:
            return ServerCrash;
    }
});

/** Galat sementara (server atau pembatasan laju): mencoba lagi masuk akal. */
const canRetry = computed(() => props.status >= 500 || props.status === 429);

function reload(): void {
    window.location.reload();
}
</script>

<template>
    <div>
        <PageHero
            :home-url="site.links.home"
            :title="title"
            :description="message"
            :trail="[{ label: `Kesalahan ${status}` }]"
        />

        <section
            class="bg-canvas py-14 sm:py-20"
            aria-label="Pilihan setelah galat"
        >
            <div class="mx-auto max-w-3xl px-4 text-center sm:px-6">
                <span
                    v-reveal
                    class="bg-gold-300 text-brand-950 mx-auto grid size-16 place-items-center rounded-3xl shadow-card"
                >
                    <component :is="icon" class="size-8" aria-hidden="true" />
                </span>
                <p
                    aria-hidden="true"
                    class="text-brand-700 mt-4 text-7xl leading-none font-extrabold tracking-tight select-none sm:text-8xl"
                >
                    {{ status }}
                </p>
                <nav
                    aria-label="Langkah berikutnya"
                    class="mt-8 flex flex-wrap items-center justify-center gap-3"
                >
                    <button
                        v-if="canRetry"
                        type="button"
                        class="bg-brand-700 hover:bg-brand-800 inline-flex h-12 items-center justify-center gap-2 rounded-full px-6 font-bold text-white transition-colors"
                        @click="reload"
                    >
                        <RotateCw class="size-5" aria-hidden="true" />
                        Muat ulang halaman
                    </button>
                    <a
                        :href="site.links.home"
                        :class="
                            canRetry
                                ? 'text-brand-700 bg-canvas ring-line hover:ring-brand-300 inline-flex h-12 items-center justify-center gap-2 rounded-full px-6 font-bold ring-1 transition'
                                : 'bg-brand-700 hover:bg-brand-800 inline-flex h-12 items-center justify-center gap-2 rounded-full px-6 font-bold text-white transition-colors'
                        "
                    >
                        <House class="size-5" aria-hidden="true" />
                        Kembali ke beranda
                    </a>
                    <a
                        :href="site.links.news"
                        class="text-brand-700 bg-canvas ring-line hover:ring-brand-300 inline-flex h-12 items-center justify-center gap-2 rounded-full px-6 font-bold ring-1 transition"
                    >
                        <Newspaper class="size-5" aria-hidden="true" />
                        Berita
                    </a>
                    <a
                        :href="site.links.services"
                        class="text-brand-700 bg-canvas ring-line hover:ring-brand-300 inline-flex h-12 items-center justify-center gap-2 rounded-full px-6 font-bold ring-1 transition"
                    >
                        <ClipboardList class="size-5" aria-hidden="true" />
                        Layanan
                    </a>
                </nav>
            </div>
        </section>
    </div>
</template>
