<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { themeComponent } from '@/Core/themes';
import type { SiteContext } from '@/types/site';

/**
 * Halaman galat situs publik (403, 404, 429, 500, 503). Dikirim oleh
 * App\Support\SiteErrorPage; tampilannya milik tema (Views/ErrorPage).
 */
const props = defineProps<{
    status: number;
    title: string;
    message: string;
    theme: string;
    site: SiteContext;
}>();

const inertiaPage = usePage();

const layout = computed(
    () => themeComponent(props.theme, 'Layouts', 'SiteLayout') ?? 'div',
);
const view = computed(() => themeComponent(props.theme, 'Views', 'ErrorPage'));
</script>

<template>
    <Head :title="title">
        <meta name="robots" content="noindex" />
    </Head>

    <component
        :is="layout"
        :site="site"
        :page-title="title"
        :current-path="inertiaPage.url"
    >
        <component
            :is="view"
            v-if="view"
            :status="status"
            :title="title"
            :message="message"
            :site="site"
        />
        <!-- Cadangan bila tema tidak menyediakan Views/ErrorPage.vue. -->
        <section v-else class="mx-auto max-w-3xl px-4 py-16 text-center">
            <p class="text-sm font-semibold">Kesalahan {{ status }}</p>
            <h1 class="mt-2 text-3xl font-bold">{{ title }}</h1>
            <p class="mt-4">{{ message }}</p>
            <p class="mt-6">
                <a :href="site.links.home" class="underline">
                    Kembali ke beranda
                </a>
            </p>
        </section>
    </component>
</template>
