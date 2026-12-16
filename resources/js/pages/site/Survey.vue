<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { themeComponent } from '@/Core/themes';
import type { SiteContext, SurveyInfo } from '@/types/site';

const props = defineProps<{
    survey: SurveyInfo;
    theme: string;
    site: SiteContext;
}>();

const inertiaPage = usePage();

const layout = computed(
    () => themeComponent(props.theme, 'Layouts', 'SiteLayout') ?? 'div',
);
const view = computed(() => themeComponent(props.theme, 'Views', 'SurveyShow'));
const title = 'Survei Kepuasan Masyarakat';
const description = computed(
    () =>
        `Sampaikan penilaian Anda atas layanan ${props.site.name} lewat Survei Kepuasan Masyarakat.`,
);
</script>

<template>
    <Head :title="title">
        <meta name="description" :content="description" />
        <meta property="og:title" :content="title" />
        <meta property="og:description" :content="description" />
        <meta property="og:type" content="website" />
        <meta property="og:site_name" :content="site.name" />
        <meta v-if="survey.mode === 'closed'" name="robots" content="noindex" />
    </Head>

    <component
        :is="layout"
        :site="site"
        :page-title="title"
        :current-path="inertiaPage.url"
    >
        <component :is="view" v-if="view" :survey="survey" :site="site" />
        <!-- Cadangan bila tema tidak menyediakan Views/SurveyShow.vue. -->
        <section v-else class="mx-auto max-w-3xl px-4 py-8">
            <h1 class="text-2xl font-bold">{{ title }}</h1>
            <p v-if="survey.mode === 'link' && survey.link_url" class="mt-4">
                <a
                    :href="survey.link_url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="underline"
                    >Isi survei (tab baru)</a
                >
            </p>
            <p v-else class="mt-4">
                Survei belum dapat dibuka dari halaman ini.
            </p>
        </section>
    </component>
</template>
