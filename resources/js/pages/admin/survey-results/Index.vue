<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { ref } from 'vue';
import SurveyResultController from '@/actions/App/Http/Controllers/Admin/SurveyResultController';
import ConfirmDelete from '@/components/admin/ConfirmDelete.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import Pagination from '@/components/admin/Pagination.vue';
import PublishedBadge from '@/components/admin/PublishedBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Paginated, StatusValue } from '@/types/admin';

type ResultRow = {
    id: number;
    year: number;
    title: string;
    period: StatusValue;
    ikm: number | null;
    /** Mutu pelayanan (A sampai D) yang dihitung server dari nilai IKM. */
    quality: string | null;
    has_file: boolean;
    has_image: boolean;
    is_published: boolean;
};

const props = defineProps<{
    results: Paginated<ResultRow>;
    filters: { year?: string };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Hasil survei', href: SurveyResultController.index() },
        ],
    },
});

const year = ref(props.filters.year ?? '');

function applyFilters(): void {
    router.visit(
        SurveyResultController.index({
            query: { year: year.value || undefined },
        }),
        { preserveState: true, preserveScroll: true },
    );
}

function formatIkm(value: number): string {
    return value.toLocaleString('id-ID', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
}
</script>

<template>
    <Head title="Hasil survei" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader
            title="Hasil survei"
            description="Hasil Survei Kepuasan Masyarakat per periode: nilai IKM, ringkasan, infografis, dan laporan PDF. Tampil di halaman /survei/hasil."
        >
            <template #actions>
                <Button as-child>
                    <Link :href="SurveyResultController.create()">
                        <Plus class="size-4" aria-hidden="true" />
                        Tambah hasil survei
                    </Link>
                </Button>
            </template>
        </PageHeader>

        <form
            role="search"
            class="flex flex-wrap items-end gap-3"
            @submit.prevent="applyFilters"
        >
            <div class="grid gap-1.5">
                <Label for="year">Tahun</Label>
                <Input
                    id="year"
                    v-model="year"
                    type="number"
                    inputmode="numeric"
                    min="2000"
                    max="2100"
                    placeholder="Semua tahun"
                    class="w-36"
                />
            </div>
            <Button type="submit" variant="secondary">Terapkan</Button>
        </form>

        <div
            v-if="results.data.length === 0"
            class="rounded-lg border border-dashed p-8 text-center text-sm text-muted-foreground"
        >
            Belum ada hasil survei.
        </div>

        <template v-else>
            <ul class="divide-y rounded-lg border">
                <li
                    v-for="result in results.data"
                    :key="result.id"
                    class="flex flex-col gap-2 p-4 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div class="min-w-0 space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="font-medium">{{ result.title }}</p>
                            <PublishedBadge :published="result.is_published" />
                        </div>
                        <p class="text-sm text-muted-foreground">
                            {{ result.year }} · {{ result.period.label }} ·
                            <template v-if="result.ikm !== null"
                                >IKM {{ formatIkm(result.ikm) }}
                                <template v-if="result.quality"
                                    >(mutu {{ result.quality }})</template
                                ></template
                            >
                            <template v-else>IKM belum diisi</template>
                            <template v-if="result.has_image">
                                · infografis</template
                            >
                            <template v-if="result.has_file"> · PDF</template>
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-1">
                        <Button
                            v-if="result.has_file"
                            variant="ghost"
                            size="sm"
                            as-child
                        >
                            <a
                                :href="
                                    SurveyResultController.file.url(result.id)
                                "
                                target="_blank"
                                rel="noopener"
                                >Lihat PDF
                                <span class="sr-only">{{
                                    result.title
                                }}</span></a
                            >
                        </Button>
                        <Button variant="ghost" size="sm" as-child>
                            <Link :href="SurveyResultController.edit(result.id)"
                                >Ubah
                                <span class="sr-only">{{
                                    result.title
                                }}</span></Link
                            >
                        </Button>
                        <ConfirmDelete
                            :action="SurveyResultController.destroy(result.id)"
                            :item-name="result.title"
                        />
                    </div>
                </li>
            </ul>

            <Pagination :paginator="results" />
        </template>
    </div>
</template>
