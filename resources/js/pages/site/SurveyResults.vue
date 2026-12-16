<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { themeComponent } from '@/Core/themes';
import type { SiteContext, SurveyResultGroup } from '@/types/site';

const props = defineProps<{
    groups: SurveyResultGroup[];
    total: number;
    filters: { year: number | null };
    yearOptions: number[];
    theme: string;
    site: SiteContext;
}>();

const inertiaPage = usePage();

const layout = computed(
    () => themeComponent(props.theme, 'Layouts', 'SiteLayout') ?? 'div',
);
const view = computed(() =>
    themeComponent(props.theme, 'Views', 'SurveyResults'),
);
const title = computed(() =>
    props.filters.year
        ? `Hasil Survei Kepuasan Masyarakat ${props.filters.year}`
        : 'Hasil Survei Kepuasan Masyarakat',
);
const description = computed(
    () =>
        `Indeks Kepuasan Masyarakat (IKM) atas layanan ${props.site.name}: nilai, ringkasan temuan, dan laporan lengkap per periode.`,
);
</script>

<template>
    <Head :title="title">
        <meta name="description" :content="description" />
        <meta property="og:title" :content="title" />
        <meta property="og:description" :content="description" />
        <meta property="og:type" content="website" />
        <meta property="og:site_name" :content="site.name" />
        <meta v-if="filters.year" name="robots" content="noindex" />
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
            :groups="groups"
            :total="total"
            :filters="filters"
            :year-options="yearOptions"
            :site="site"
        />
        <!-- Cadangan bila tema tidak menyediakan Views/SurveyResults.vue. -->
        <section v-else class="mx-auto max-w-3xl px-4 py-8">
            <h1 class="text-2xl font-bold">{{ title }}</h1>
            <template v-for="group in groups" :key="group.year">
                <h2 class="mt-6 text-xl font-bold">Tahun {{ group.year }}</h2>
                <ul class="mt-2 list-disc pl-5">
                    <li v-for="result in group.results" :key="result.id">
                        {{ result.title }}
                        <template v-if="result.ikm !== null"
                            >: IKM {{ result.ikm }}</template
                        >
                        <template v-if="result.pdf">
                            (<a
                                :href="result.pdf.download_url"
                                class="underline"
                                >unduh PDF</a
                            >)</template
                        >
                    </li>
                </ul>
            </template>
        </section>
    </component>
</template>
