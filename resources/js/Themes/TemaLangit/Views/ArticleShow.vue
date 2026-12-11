<!--
    PERINGATAN UNTUK TIM MAGANG
    Hanya <template> dan class Tailwind yang boleh diubah.
    <script setup> DILARANG disentuh: props adalah kontrak dengan
    App\Http\Controllers\Site\ArticleController.
-->
<script setup lang="ts">
import { ArrowLeft, UserRound } from '@lucide/vue';
import ShareButtons from '@/Core/ShareButtons.vue';
import type { PublicArticle, SiteContext } from '@/types/site';
import { formatDate } from '../Partials/format';
import SourceBadge from '../Partials/SourceBadge.vue';

defineProps<{
    article: PublicArticle;
    site: SiteContext;
}>();
</script>

<template>
    <article>
        <header
            class="border-line from-brand-100 via-brand-50 to-mist border-b bg-linear-to-b"
        >
            <div class="mx-auto max-w-3xl px-4 py-5 sm:px-6 sm:py-7 lg:px-8">
                <nav aria-label="Remah roti" class="text-ink-muted text-sm">
                    <ol class="flex flex-wrap items-center gap-x-2 gap-y-1">
                        <li>
                            <a
                                :href="site.links.home"
                                class="text-brand-700 font-semibold hover:underline"
                            >
                                Beranda
                            </a>
                        </li>
                        <li aria-hidden="true">/</li>
                        <li>
                            <a
                                :href="site.links.news"
                                class="text-brand-700 font-semibold hover:underline"
                            >
                                Berita
                            </a>
                        </li>
                    </ol>
                </nav>

                <h1
                    class="text-brand-950 mt-3 text-2xl leading-tight font-extrabold tracking-tight sm:text-3xl lg:text-4xl"
                >
                    {{ article.title }}
                </h1>

                <div
                    class="text-ink-muted mt-3 flex flex-wrap items-center gap-x-3 gap-y-2 text-sm"
                >
                    <SourceBadge source="local" />
                    <time
                        v-if="article.published_at"
                        :datetime="article.published_at"
                        class="text-ink font-semibold"
                    >
                        {{ formatDate(article.published_at) }}
                    </time>
                    <span class="inline-flex items-center gap-1.5">
                        <UserRound class="size-4" aria-hidden="true" />
                        <span class="sr-only">Penulis: </span>
                        {{ article.author }}
                    </span>
                    <ul
                        v-if="article.categories.length"
                        class="flex flex-wrap gap-1.5"
                        aria-label="Kategori"
                    >
                        <li
                            v-for="category in article.categories"
                            :key="category.slug"
                            class="bg-canvas text-brand-800 ring-line rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1"
                        >
                            {{ category.name }}
                        </li>
                    </ul>
                </div>

                <p
                    v-if="article.excerpt"
                    class="text-ink-muted mt-3 text-base leading-relaxed sm:text-lg"
                >
                    {{ article.excerpt }}
                </p>

                <ShareButtons
                    :url="article.url"
                    :title="article.title"
                    class="mt-4"
                />
            </div>
        </header>

        <div class="mx-auto max-w-3xl px-4 py-5 sm:px-6 sm:py-8 lg:px-8">
            <figure v-if="article.image_url" class="mb-6">
                <img
                    :src="article.image_url"
                    :alt="article.image_alt ?? ''"
                    fetchpriority="high"
                    decoding="async"
                    class="rounded-card bg-brand-50 aspect-[16/9] w-full object-cover shadow-card"
                />
            </figure>

            <!-- Isi artikel sudah disanitasi server (HtmlSanitizer) sebelum disimpan. -->
            <div class="prose-moso" v-html="article.body" />

            <div class="border-line mt-8 grid gap-3 border-t pt-5">
                <ShareButtons
                    :url="article.url"
                    :title="article.title"
                    label="Bagikan berita ini (bawah artikel)"
                />
                <a
                    :href="site.links.news"
                    class="group text-brand-700 hover:text-brand-900 inline-flex min-h-11 items-center gap-2 font-bold"
                >
                    <ArrowLeft
                        class="ease-out-expo size-4 transition-transform duration-300 group-hover:-translate-x-1"
                        aria-hidden="true"
                    />
                    Berita lainnya
                </a>
            </div>
        </div>
    </article>
</template>
