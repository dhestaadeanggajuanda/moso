<!--
    PERINGATAN UNTUK TIM MAGANG
    Hanya <template> dan class Tailwind yang boleh diubah.
    <script setup> DILARANG disentuh: props adalah kontrak dengan BlockRegistry
    (App\Services\PageBuilder\Blocks\BerkasTunggalBlock).
    Judul, keterangan, dan nama berkas berasal dari pengelola: tampilkan dengan {{ }}, JANGAN v-html.
    Alamat unduh PDF (data.file.url) sudah berupa rute aplikasi: JANGAN diganti dengan alamat penyimpanan.
-->
<script setup lang="ts">
import { ExternalLink, FileImage, FileText } from '@lucide/vue';
import { useId } from 'vue';
import type { BerkasTunggalProps, BlockDataMap } from '@/types/blocks';
import { vReveal } from '../Partials/reveal';
import SectionHeader from '../Partials/SectionHeader.vue';
import { formatFileSize } from '../Partials/format';

defineProps<
    BerkasTunggalProps & {
        data: BlockDataMap['BerkasTunggal'];
    }
>();

const headingId = useId();
</script>

<template>
    <section
        v-if="data && (data.image || data.file)"
        class="bg-canvas py-14 sm:py-20"
        :aria-labelledby="data.file || title ? headingId : undefined"
        :aria-label="data.file || title ? undefined : 'Gambar'"
    >
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
            <template v-if="data.image">
                <SectionHeader
                    v-if="title"
                    :icon="FileImage"
                    :title="title"
                    :heading-id="headingId"
                />

                <figure v-reveal>
                    <img
                        :src="data.image.url"
                        :alt="image_alt ?? ''"
                        :width="data.image.width ?? undefined"
                        :height="data.image.height ?? undefined"
                        loading="lazy"
                        decoding="async"
                        class="rounded-card ring-line h-auto w-full ring-1 shadow-card"
                    />
                    <figcaption
                        v-if="description"
                        class="text-ink-muted mt-3 text-sm leading-relaxed wrap-anywhere"
                    >
                        {{ description }}
                    </figcaption>
                </figure>
            </template>

            <div
                v-else-if="data.file"
                v-reveal
                class="rounded-card bg-canvas ring-line lg-card flex flex-col gap-5 p-6 ring-1 shadow-card sm:flex-row sm:items-center sm:gap-6 sm:p-8"
            >
                <span
                    class="bg-brand-50 text-brand-700 grid size-14 flex-none place-items-center rounded-2xl"
                    aria-hidden="true"
                >
                    <FileText class="size-7" />
                </span>
                <div class="min-w-0 flex-1">
                    <h2
                        :id="headingId"
                        class="text-brand-950 text-xl leading-snug font-bold wrap-anywhere"
                    >
                        {{ title ?? data.file.name }}
                    </h2>
                    <p
                        v-if="description"
                        class="text-ink mt-1.5 leading-relaxed wrap-anywhere"
                    >
                        {{ description }}
                    </p>
                    <p class="text-ink-muted mt-2 text-sm">
                        PDF
                        <template v-if="formatFileSize(data.file.size)">
                            · {{ formatFileSize(data.file.size) }}
                        </template>
                    </p>
                </div>
                <a
                    :href="data.file.url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="bg-brand-800 hover:bg-brand-900 inline-flex h-11 flex-none items-center justify-center gap-2 self-start rounded-full px-5 font-bold text-white transition-colors sm:self-center"
                >
                    Buka PDF
                    <ExternalLink class="size-4" aria-hidden="true" />
                    <span class="sr-only">
                        {{ title ?? data.file.name }} (membuka tab baru)
                    </span>
                </a>
            </div>
        </div>
    </section>
</template>
