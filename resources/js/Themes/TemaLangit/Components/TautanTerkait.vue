<!--
    PERINGATAN UNTUK TIM MAGANG
    Hanya <template> dan class Tailwind yang boleh diubah.
    <script setup> DILARANG disentuh: props adalah kontrak dengan BlockRegistry
    (App\Services\PageBuilder\Blocks\TautanTerkaitBlock).
    Nama, keterangan, dan alamat tautan berasal dari pengelola: tampilkan dengan {{ }}, JANGAN v-html.
-->
<script setup lang="ts">
import {
    ArrowUpRight,
    ClipboardList,
    Database,
    FileText,
    Globe,
    MessageSquareWarning,
    Newspaper,
    Phone,
    Scale,
    Link2,
} from '@lucide/vue';
import type { LucideIcon } from '@lucide/vue';
import { useId } from 'vue';
import type {
    BlockDataMap,
    TautanTerkaitIcon,
    TautanTerkaitProps,
} from '@/types/blocks';
import { vReveal } from '../Partials/reveal';
import SectionHeader from '../Partials/SectionHeader.vue';

defineProps<
    TautanTerkaitProps & {
        data: BlockDataMap['TautanTerkait'];
    }
>();

const headingId = useId();

const icons: Record<TautanTerkaitIcon, LucideIcon> = {
    situs: Globe,
    pengaduan: MessageSquareWarning,
    hukum: Scale,
    data: Database,
    dokumen: FileText,
    layanan: ClipboardList,
    kontak: Phone,
    berita: Newspaper,
};

/** Tautan ke situs lain dibuka di tab baru. */
function isExternal(url: string): boolean {
    return /^https?:\/\//i.test(url);
}
</script>

<template>
    <section
        v-if="items.length"
        class="bg-canvas py-14 sm:py-20"
        :aria-labelledby="title ? headingId : undefined"
        :aria-label="title ? undefined : 'Tautan terkait'"
    >
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <SectionHeader
                v-if="title"
                :icon="Link2"
                :title="title"
                :heading-id="headingId"
            />

            <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <li
                    v-for="(item, index) in items"
                    :key="index"
                    v-reveal="index"
                >
                    <a
                        :href="item.url"
                        :target="isExternal(item.url) ? '_blank' : undefined"
                        :rel="
                            isExternal(item.url)
                                ? 'noopener noreferrer'
                                : undefined
                        "
                        class="group rounded-card bg-canvas ring-line hover:ring-brand-300 lg-card flex h-full min-h-20 items-start gap-4 p-5 ring-1 shadow-card transition-shadow hover:shadow-lg"
                    >
                        <span
                            class="bg-brand-50 text-brand-700 grid size-12 flex-none place-items-center rounded-2xl"
                            aria-hidden="true"
                        >
                            <component :is="icons[item.icon]" class="size-6" />
                        </span>
                        <span class="min-w-0 flex-1">
                            <span
                                class="text-brand-950 group-hover:text-brand-700 block text-lg leading-snug font-bold wrap-anywhere"
                            >
                                {{ item.label }}
                                <span
                                    v-if="isExternal(item.url)"
                                    class="sr-only"
                                >
                                    (membuka tab baru)
                                </span>
                            </span>
                            <span
                                v-if="item.description"
                                class="text-ink-muted mt-1 block text-sm leading-relaxed wrap-anywhere"
                            >
                                {{ item.description }}
                            </span>
                        </span>
                        <ArrowUpRight
                            class="text-brand-600 ease-out-expo mt-1 size-5 flex-none transition-transform duration-300 group-hover:translate-x-0.5 group-hover:-translate-y-0.5"
                            aria-hidden="true"
                        />
                    </a>
                </li>
            </ul>
        </div>
    </section>
</template>
