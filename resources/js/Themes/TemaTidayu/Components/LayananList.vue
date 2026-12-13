<!--
    PERINGATAN UNTUK TIM MAGANG
    Hanya <template> dan class Tailwind yang boleh diubah.
    <script setup> DILARANG disentuh: props adalah kontrak dengan BlockRegistry
    (App\Services\PageBuilder\Blocks\LayananListBlock).
-->
<script setup lang="ts">
import { ClipboardList, Search } from '@lucide/vue';
import { computed, ref, useId } from 'vue';
import type { BlockDataMap, LayananListProps } from '@/types/blocks';
import SectionHeader from '../Partials/SectionHeader.vue';
import ServiceCard from '../Partials/ServiceCard.vue';
import { vReveal } from '../Partials/reveal';

const props = defineProps<
    LayananListProps & {
        data: BlockDataMap['LayananList'];
    }
>();

const headingId = useId();
const searchId = useId();
const items = computed(() => props.data?.items ?? []);
const hasMore = computed(() => (props.data?.total ?? 0) > items.value.length);

/** Saring layanan yang tampil menurut biaya, tanpa memuat ulang halaman. */
type CostFilter = 'semua' | 'gratis' | 'berbayar';

const filter = ref<CostFilter>('semua');
const freeCount = computed(
    () => items.value.filter((service) => service.is_free).length,
);
const paidCount = computed(() => items.value.length - freeCount.value);
/** Chip hanya berguna bila ada layanan gratis dan berbayar sekaligus. */
const canFilter = computed(() => freeCount.value > 0 && paidCount.value > 0);
const visible = computed(() =>
    !canFilter.value || filter.value === 'semua'
        ? items.value
        : items.value.filter((service) =>
              filter.value === 'gratis' ? service.is_free : !service.is_free,
          ),
);
const filters = computed<{ key: CostFilter; label: string; count: number }[]>(
    () => [
        { key: 'semua', label: 'Semua', count: items.value.length },
        { key: 'gratis', label: 'Gratis', count: freeCount.value },
        { key: 'berbayar', label: 'Berbayar', count: paidCount.value },
    ],
);
</script>

<template>
    <section
        class="bg-canvas pt-10 pb-14 sm:py-20"
        :aria-labelledby="headingId"
    >
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <SectionHeader
                :icon="ClipboardList"
                :title="title ?? 'Layanan Publik'"
                :heading-id="headingId"
                description="Persyaratan, jangka waktu, dan biaya setiap layanan, supaya Anda siap sebelum datang ke kantor."
                :action-label="
                    hasMore ? `Lihat semua ${data?.total} layanan` : null
                "
                :action-href="data?.index_url"
            />

            <form
                v-if="show_search && data?.index_url"
                :action="data.index_url"
                method="get"
                role="search"
                aria-label="Cari di daftar layanan"
                class="mb-8 flex max-w-2xl flex-col gap-2 sm:flex-row"
            >
                <label :for="searchId" class="sr-only">Cari layanan</label>
                <div class="relative flex-1">
                    <Search
                        class="text-ink-muted pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2"
                        aria-hidden="true"
                    />
                    <input
                        :id="searchId"
                        type="search"
                        name="q"
                        maxlength="100"
                        autocomplete="off"
                        placeholder="Ketik nama layanan"
                        class="border-line bg-paper text-ink placeholder:text-ink-muted hover:border-brand-300 h-12 w-full rounded-xl border pr-4 pl-12 text-base"
                    />
                </div>
                <button
                    type="submit"
                    class="bg-brand-700 hover:bg-brand-800 h-12 flex-none rounded-xl px-7 font-bold text-white transition-colors"
                >
                    Cari
                </button>
            </form>

            <div
                v-if="canFilter"
                role="group"
                aria-label="Saring layanan menurut biaya"
                class="mb-6 flex flex-wrap gap-2"
            >
                <button
                    v-for="option in filters"
                    :key="option.key"
                    type="button"
                    :aria-pressed="filter === option.key"
                    class="bg-paper text-ink border-line hover:border-ink aria-pressed:bg-brand-950 aria-pressed:border-brand-950 aria-pressed:text-canvas inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-xl border px-4 text-[0.95rem] font-semibold transition-colors duration-200"
                    @click="filter = option.key"
                >
                    {{ option.label }}
                    <span class="tabular-nums opacity-80">
                        <span class="sr-only">, </span>{{ option.count }}
                    </span>
                </button>
            </div>
            <p v-if="canFilter" class="sr-only" aria-live="polite">
                Menampilkan {{ visible.length }} layanan
            </p>

            <ul
                v-if="items.length"
                class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 lg:gap-5"
            >
                <li
                    v-for="(service, index) in visible"
                    v-reveal="index"
                    :key="service.id"
                >
                    <ServiceCard :service="service" />
                </li>
            </ul>

            <p
                v-else
                class="rounded-card bg-mist text-ink-muted px-6 py-10 text-center"
            >
                Daftar layanan sedang disiapkan. Untuk sementara, silakan
                hubungi kami melalui kontak di bagian bawah halaman.
            </p>
        </div>
    </section>
</template>
