<!--
    PERINGATAN UNTUK TIM MAGANG
    Hanya <template> dan class Tailwind yang boleh diubah.
    <script setup> DILARANG disentuh: props adalah kontrak dengan
    App\Http\Controllers\Site\SurveyResultController@index.
-->
<script setup lang="ts">
import { ChevronDown, Download } from '@lucide/vue';
import { computed, useId } from 'vue';
import type { SiteContext, SurveyResultGroup } from '@/types/site';
import PageHero from '../Partials/PageHero.vue';
import { vReveal } from '../Partials/reveal';
import { formatDate, formatFileSize, formatIkm } from '../Partials/format';

const props = defineProps<{
    groups: SurveyResultGroup[];
    total: number;
    filters: { year: number | null };
    yearOptions: number[];
    site: SiteContext;
}>();

const yearId = useId();
const isFiltered = computed(() => props.filters.year !== null);
</script>

<template>
    <div>
        <PageHero
            :home-url="site.links.home"
            title="Hasil Survei Kepuasan Masyarakat"
            :description="`Indeks Kepuasan Masyarakat (IKM) atas layanan ${site.name}: nilai, ringkasan temuan, dan laporan lengkap per periode.`"
            :trail="[
                { label: 'Survei', href: site.links.survey },
                { label: 'Hasil' },
            ]"
        />

        <section class="bg-mist py-10 sm:py-14" aria-labelledby="hasil-survei">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <form
                    v-if="yearOptions.length"
                    :action="site.links.survey_results"
                    method="get"
                    class="rounded-card bg-canvas ring-line grid gap-4 p-4 ring-1 shadow-card sm:grid-cols-[minmax(0,20rem)_auto] sm:items-end sm:p-5"
                    aria-label="Saring hasil survei"
                >
                    <div class="grid gap-1.5">
                        <label
                            :for="yearId"
                            class="text-brand-950 text-sm font-semibold"
                        >
                            Tahun
                        </label>
                        <div class="relative">
                            <select
                                :id="yearId"
                                name="tahun"
                                class="bg-canvas text-ink border-line hover:border-brand-300 h-12 w-full appearance-none rounded-full border pr-11 pl-4 text-base"
                            >
                                <option
                                    value=""
                                    :selected="filters.year === null"
                                >
                                    Semua tahun
                                </option>
                                <option
                                    v-for="year in yearOptions"
                                    :key="year"
                                    :value="year"
                                    :selected="filters.year === year"
                                >
                                    {{ year }}
                                </option>
                            </select>
                            <ChevronDown
                                class="text-brand-600 pointer-events-none absolute top-1/2 right-4 size-5 -translate-y-1/2"
                                aria-hidden="true"
                            />
                        </div>
                    </div>

                    <button
                        type="submit"
                        class="bg-brand-700 hover:bg-brand-800 h-12 rounded-full px-7 font-bold text-white transition-colors"
                    >
                        Tampilkan
                    </button>
                </form>

                <div
                    class="mt-8 mb-2 flex flex-col gap-2 sm:flex-row sm:items-baseline sm:justify-between"
                >
                    <h2
                        id="hasil-survei"
                        class="text-brand-950 text-lg font-bold"
                    >
                        {{ total }} laporan
                        <template v-if="isFiltered">sesuai pilihan</template>
                        <template v-else>diterbitkan</template>
                    </h2>
                    <a
                        v-if="isFiltered"
                        :href="site.links.survey_results"
                        class="text-brand-700 inline-flex min-h-11 items-center font-semibold hover:underline"
                    >
                        Tampilkan semua tahun
                    </a>
                </div>

                <template v-if="groups.length">
                    <section
                        v-for="group in groups"
                        :key="group.year"
                        class="mt-6"
                        :aria-labelledby="`hasil-survei-${group.year}`"
                    >
                        <h3
                            :id="`hasil-survei-${group.year}`"
                            class="text-brand-950 mb-4 text-2xl font-extrabold tracking-tight tabular-nums sm:text-3xl"
                        >
                            Tahun {{ group.year }}
                        </h3>

                        <div class="grid gap-5">
                            <article
                                v-for="result in group.results"
                                :key="result.id"
                                v-reveal
                                class="rounded-card bg-canvas ring-line overflow-hidden ring-1 shadow-card"
                            >
                                <div
                                    class="grid gap-6 p-5 sm:p-7 lg:grid-cols-[minmax(0,1fr)_auto]"
                                >
                                    <div class="min-w-0">
                                        <p
                                            class="text-ink-muted text-sm font-semibold"
                                        >
                                            {{ result.period.label }}
                                            <template
                                                v-if="result.published_on"
                                            >
                                                · diterbitkan
                                                {{
                                                    formatDate(
                                                        result.published_on,
                                                    )
                                                }}
                                            </template>
                                        </p>
                                        <h4
                                            class="text-brand-950 mt-1 text-xl leading-snug font-bold sm:text-2xl"
                                        >
                                            {{ result.title }}
                                        </h4>

                                        <ul
                                            v-if="result.highlights.length"
                                            class="text-ink mt-4 grid list-disc gap-2 pl-5 leading-relaxed"
                                        >
                                            <li
                                                v-for="(
                                                    line, index
                                                ) in result.highlights"
                                                :key="index"
                                            >
                                                {{ line }}
                                            </li>
                                        </ul>

                                        <p v-if="result.pdf" class="mt-5">
                                            <a
                                                :href="result.pdf.download_url"
                                                class="bg-brand-700 hover:bg-brand-800 inline-flex min-h-11 items-center gap-2 rounded-full px-5 font-bold text-white"
                                            >
                                                <Download
                                                    class="size-4"
                                                    aria-hidden="true"
                                                />
                                                Unduh laporan lengkap
                                                <span class="sr-only">
                                                    {{ result.title }}
                                                    (PDF<template
                                                        v-if="
                                                            formatFileSize(
                                                                result.pdf.size,
                                                            )
                                                        "
                                                        >,
                                                        {{
                                                            formatFileSize(
                                                                result.pdf.size,
                                                            )
                                                        }}</template
                                                    >)
                                                </span>
                                            </a>
                                        </p>
                                    </div>

                                    <dl
                                        v-if="result.ikm !== null"
                                        class="bg-mist rounded-card grid content-start gap-3 p-5 text-center lg:min-w-48"
                                    >
                                        <div>
                                            <dt
                                                class="text-ink-muted text-sm font-semibold"
                                            >
                                                Nilai IKM
                                            </dt>
                                            <dd
                                                class="text-brand-950 text-4xl font-extrabold tabular-nums"
                                            >
                                                {{ formatIkm(result.ikm) }}
                                            </dd>
                                        </div>
                                        <div v-if="result.quality">
                                            <dt
                                                class="text-ink-muted text-sm font-semibold"
                                            >
                                                Mutu pelayanan
                                            </dt>
                                            <dd
                                                class="text-brand-950 mt-1 inline-flex items-center gap-2 font-bold"
                                            >
                                                <span
                                                    class="bg-brand-700 inline-flex size-8 items-center justify-center rounded-full text-white"
                                                    >{{
                                                        result.quality.letter
                                                    }}</span
                                                >
                                                {{ result.quality.label }}
                                            </dd>
                                        </div>
                                    </dl>
                                </div>

                                <figure
                                    v-if="result.image"
                                    class="border-line border-t"
                                >
                                    <img
                                        :src="result.image.url"
                                        :alt="result.image.alt"
                                        loading="lazy"
                                        decoding="async"
                                        class="block h-auto w-full"
                                    />
                                </figure>
                            </article>
                        </div>
                    </section>
                </template>

                <div
                    v-else
                    class="rounded-card bg-canvas ring-line mt-4 px-6 py-12 text-center ring-1"
                >
                    <p class="text-brand-950 text-lg font-bold">
                        <template v-if="isFiltered">
                            Tidak ada hasil survei untuk tahun ini.
                        </template>
                        <template v-else>
                            Belum ada hasil survei yang diterbitkan.
                        </template>
                    </p>
                    <p
                        class="text-ink-muted mx-auto mt-2 max-w-md leading-relaxed"
                    >
                        Hasil Survei Kepuasan Masyarakat diterbitkan setelah
                        setiap periode survei selesai diolah.
                    </p>
                    <p class="mt-5">
                        <a
                            :href="site.links.survey"
                            class="bg-canvas text-brand-700 ring-line hover:ring-brand-300 inline-flex h-11 items-center gap-2 rounded-full px-5 font-bold ring-1"
                        >
                            Ke halaman survei
                        </a>
                    </p>
                </div>
            </div>
        </section>
    </div>
</template>
