<!--
    PERINGATAN UNTUK TIM MAGANG
    Hanya <template> dan class Tailwind yang boleh diubah.
    <script setup> DILARANG disentuh: props adalah kontrak dengan BlockRegistry
    (App\Services\PageBuilder\Blocks\AngkaKunciBlock).
    Nilai, label, dan catatan adalah teks dari pengelola: tampilkan dengan {{ }}, JANGAN v-html.
-->
<script setup lang="ts">
import {
    ChartColumn,
    ClipboardList,
    Clock,
    FileText,
    MapPin,
    ThumbsUp,
    Users,
    Wallet,
} from '@lucide/vue';
import type { LucideIcon } from '@lucide/vue';
import { useId } from 'vue';
import type {
    AngkaKunciIcon,
    AngkaKunciProps,
    BlockDataMap,
} from '@/types/blocks';
import { vReveal } from '../Partials/reveal';
import SectionHeader from '../Partials/SectionHeader.vue';

defineProps<
    AngkaKunciProps & {
        data: BlockDataMap['AngkaKunci'];
    }
>();

const headingId = useId();

const icons: Record<AngkaKunciIcon, LucideIcon> = {
    data: ChartColumn,
    pengguna: Users,
    layanan: ClipboardList,
    dokumen: FileText,
    anggaran: Wallet,
    wilayah: MapPin,
    waktu: Clock,
    kepuasan: ThumbsUp,
};
</script>

<template>
    <section
        v-if="items.length"
        class="bg-mist py-14 sm:py-20"
        :aria-labelledby="title ? headingId : undefined"
        :aria-label="title ? undefined : 'Angka kunci'"
    >
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <SectionHeader
                v-if="title"
                :icon="ChartColumn"
                :title="title"
                :heading-id="headingId"
                :description="note"
            />

            <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <li
                    v-for="(item, index) in items"
                    v-reveal="index"
                    :key="index"
                    class="rounded-card bg-paper ring-line flex items-start gap-4 p-5 ring-1 shadow-card sm:p-6"
                >
                    <span
                        class="grid size-12 flex-none place-items-center rounded-2xl"
                        :class="
                            [
                                'bg-brand-50 text-brand-700',
                                'bg-gold-100 text-gold-700',
                                'bg-zamrud-50 text-zamrud-700',
                            ][index % 3]
                        "
                        aria-hidden="true"
                    >
                        <component :is="icons[item.icon]" class="size-6" />
                    </span>
                    <div class="min-w-0">
                        <p
                            class="font-serif text-3xl leading-none font-bold tracking-tight wrap-anywhere sm:text-4xl"
                            :class="
                                [
                                    'text-brand-700',
                                    'text-gold-700',
                                    'text-zamrud-700',
                                ][index % 3]
                            "
                        >
                            {{ item.value }}
                        </p>
                        <p class="text-ink mt-2 font-bold wrap-anywhere">
                            {{ item.label }}
                        </p>
                        <p
                            v-if="item.description"
                            class="text-ink-muted mt-1 text-sm leading-relaxed wrap-anywhere"
                        >
                            {{ item.description }}
                        </p>
                    </div>
                </li>
            </ul>

            <p v-if="!title && note" class="text-ink-muted mt-4 text-sm">
                {{ note }}
            </p>
        </div>
    </section>
</template>
