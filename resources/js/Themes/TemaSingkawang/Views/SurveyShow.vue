<!--
    PERINGATAN UNTUK TIM MAGANG
    Hanya <template> dan class Tailwind yang boleh diubah.
    <script setup> DILARANG disentuh: props adalah kontrak dengan
    App\Http\Controllers\Site\SurveyController@show.
    Jendela formulir (SurveyDialog) memuat situs luar dalam bingkai bersandbox:
    JANGAN mengubah atribut sandbox-nya.
-->
<script setup lang="ts">
import { vReveal } from '../Partials/reveal';
import {
    ArrowRight,
    ClipboardCheck,
    ExternalLink,
    ListChecks,
    MousePointerClick,
    Send,
} from '@lucide/vue';
import { ref } from 'vue';
import SurveyDialog from '@/Core/SurveyDialog.vue';
import type { SiteContext, SurveyInfo } from '@/types/site';
import PageHero from '../Partials/PageHero.vue';

defineProps<{
    survey: SurveyInfo;
    site: SiteContext;
}>();

const dialog = ref<InstanceType<typeof SurveyDialog> | null>(null);

const steps = [
    {
        icon: MousePointerClick,
        title: 'Buka survei',
        text: 'Tekan tombol di bawah untuk membuka formulir survei.',
    },
    {
        icon: ListChecks,
        title: 'Jawab pertanyaan',
        text: 'Nilai layanan yang Anda terima sesuai pengalaman Anda.',
    },
    {
        icon: Send,
        title: 'Kirim jawaban',
        text: 'Jawaban Anda menjadi bahan untuk memperbaiki layanan.',
    },
];
</script>

<template>
    <div>
        <PageHero
            :home-url="site.links.home"
            title="Survei Kepuasan Masyarakat"
            :description="`Sampaikan penilaian Anda atas layanan ${site.name}. Masukan Anda membantu kami meningkatkan mutu pelayanan.`"
            :trail="[{ label: 'Survei' }]"
        />

        <section class="bg-mist py-10 sm:py-14" aria-labelledby="isi-survei">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div
                    v-reveal
                    class="rounded-card bg-canvas ring-line mx-auto max-w-3xl p-6 ring-1 shadow-card sm:p-8"
                >
                    <template v-if="survey.mode !== 'closed'">
                        <h2
                            id="isi-survei"
                            class="text-brand-950 text-2xl leading-tight font-extrabold tracking-tight sm:text-3xl"
                        >
                            Isi survei
                        </h2>

                        <ol class="mt-6 grid gap-5 sm:grid-cols-3">
                            <li
                                v-for="(step, index) in steps"
                                :key="step.title"
                                class="grid content-start gap-2"
                            >
                                <span
                                    class="bg-mist text-brand-700 inline-flex size-11 items-center justify-center rounded-full"
                                >
                                    <component
                                        :is="step.icon"
                                        class="size-5"
                                        aria-hidden="true"
                                    />
                                </span>
                                <h3 class="text-brand-950 font-bold">
                                    {{ index + 1 }}. {{ step.title }}
                                </h3>
                                <p
                                    class="text-ink-muted text-sm leading-relaxed"
                                >
                                    {{ step.text }}
                                </p>
                            </li>
                        </ol>

                        <div class="mt-8">
                            <button
                                v-if="survey.mode === 'embed'"
                                type="button"
                                aria-haspopup="dialog"
                                class="bg-brand-700 hover:bg-brand-800 inline-flex h-12 items-center gap-2 rounded-full px-6 font-bold text-white"
                                @click="dialog?.open()"
                            >
                                <ClipboardCheck
                                    class="size-5"
                                    aria-hidden="true"
                                />
                                Isi survei sekarang
                            </button>
                            <a
                                v-else
                                :href="survey.link_url ?? undefined"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="bg-brand-700 hover:bg-brand-800 inline-flex h-12 items-center gap-2 rounded-full px-6 font-bold text-white"
                            >
                                Isi survei di {{ survey.host }}
                                <ExternalLink
                                    class="size-4"
                                    aria-hidden="true"
                                />
                                <span class="sr-only">(membuka tab baru)</span>
                            </a>
                        </div>
                    </template>

                    <template v-else>
                        <h2
                            id="isi-survei"
                            class="text-brand-950 text-2xl leading-tight font-extrabold tracking-tight sm:text-3xl"
                        >
                            Survei belum dibuka
                        </h2>
                        <p class="text-ink-muted mt-3 leading-relaxed">
                            Survei kepuasan masyarakat belum tersedia saat ini.
                            Silakan kembali lagi nanti.
                        </p>
                        <p class="mt-6">
                            <a
                                :href="site.links.home"
                                class="bg-canvas text-brand-700 ring-line hover:ring-brand-300 inline-flex h-11 items-center gap-2 rounded-full px-5 font-bold ring-1"
                            >
                                Kembali ke beranda
                            </a>
                        </p>
                    </template>

                    <p v-if="survey.results_url" class="mt-6">
                        <a
                            :href="survey.results_url"
                            class="text-brand-700 hover:text-brand-900 inline-flex min-h-11 items-center gap-2 font-bold underline-offset-4 hover:underline"
                        >
                            Lihat hasil survei
                            <ArrowRight class="size-4" aria-hidden="true" />
                        </a>
                    </p>
                </div>
            </div>
        </section>

        <SurveyDialog
            v-if="survey.mode === 'embed' && survey.embed_url"
            ref="dialog"
            :src="survey.embed_url"
            title="Survei Kepuasan Masyarakat"
        />
    </div>
</template>
