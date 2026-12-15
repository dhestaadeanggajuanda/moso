<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import type { Component } from 'vue';
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import PageBuilderController from '@/actions/App/Http/Controllers/Admin/PageBuilderController';
import BlockCanvas from '@/Builder/BlockCanvas.vue';
import BlockPalette from '@/Builder/BlockPalette.vue';
import AgendaKegiatanInspector from '@/Builder/inspectors/AgendaKegiatanInspector.vue';
import AksesCepatInspector from '@/Builder/inspectors/AksesCepatInspector.vue';
import AngkaKunciInspector from '@/Builder/inspectors/AngkaKunciInspector.vue';
import DokumenTerbaruInspector from '@/Builder/inspectors/DokumenTerbaruInspector.vue';
import FaqInspector from '@/Builder/inspectors/FaqInspector.vue';
import GaleriFotoInspector from '@/Builder/inspectors/GaleriFotoInspector.vue';
import HeroBannerInspector from '@/Builder/inspectors/HeroBannerInspector.vue';
import HeroSliderInspector from '@/Builder/inspectors/HeroSliderInspector.vue';
import JdihProdukHukumInspector from '@/Builder/inspectors/JdihProdukHukumInspector.vue';
import LayananListInspector from '@/Builder/inspectors/LayananListInspector.vue';
import NewsGridHybridInspector from '@/Builder/inspectors/NewsGridHybridInspector.vue';
import PengumumanInspector from '@/Builder/inspectors/PengumumanInspector.vue';
import ProfilPimpinanInspector from '@/Builder/inspectors/ProfilPimpinanInspector.vue';
import RichTextInspector from '@/Builder/inspectors/RichTextInspector.vue';
import SatuDataDatasetsInspector from '@/Builder/inspectors/SatuDataDatasetsInspector.vue';
import BerkasTunggalInspector from '@/Builder/inspectors/BerkasTunggalInspector.vue';
import SematanHalamanInspector from '@/Builder/inspectors/SematanHalamanInspector.vue';
import TautanTerkaitInspector from '@/Builder/inspectors/TautanTerkaitInspector.vue';
import type { BlockFileInfo } from '@/Builder/useBlockFileUpload';
import { rememberBlockFiles } from '@/Builder/useBlockFileUpload';
import { useBuilderLayout } from '@/Builder/useBuilderLayout';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetFooter,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { useBuilderStore } from '@/stores/builder';
import type { Option } from '@/types/admin';
import type {
    AnyPageBlock,
    BlockCatalogEntry,
    BlockType,
} from '@/types/blocks';

const props = defineProps<{
    pageId: number;
    version: string | null;
    blocks: AnyPageBlock[];
    catalog: BlockCatalogEntry[];
    categories: Option[];
    mediaCenterModes: Option[];
    satudataOrganizations: Option[];
    jdihJenisOptions: Option[];
    embedSites: string[];
    blockFiles: Record<string, BlockFileInfo>;
    imageBaseUrl: string;
}>();

const store = useBuilderStore();
const page = usePage();
const saving = ref(false);

// Susunan mengikuti lebar area editor. Diukur setelah mount, jadi isi editor baru dirender
// sesudahnya: render server tidak tahu lebar layar dan akan memberi susunan yang salah.
const root = ref<HTMLElement | null>(null);
const layout = useBuilderLayout(root);
const ready = ref(false);

// Panel geser pengaturan blok (hanya dipakai di susunan satu kolom).
const inspectorOpen = ref(false);

const inspectors: Record<BlockType, Component> = {
    HeroBanner: HeroBannerInspector,
    NewsGridHybrid: NewsGridHybridInspector,
    AgendaKegiatan: AgendaKegiatanInspector,
    RichText: RichTextInspector,
    LayananList: LayananListInspector,
    AksesCepat: AksesCepatInspector,
    HeroSlider: HeroSliderInspector,
    NewsCarousel: NewsGridHybridInspector,
    SatuDataDatasets: SatuDataDatasetsInspector,
    JdihProdukHukum: JdihProdukHukumInspector,
    DokumenTerbaru: DokumenTerbaruInspector,
    Pengumuman: PengumumanInspector,
    Faq: FaqInspector,
    GaleriFoto: GaleriFotoInspector,
    ProfilPimpinan: ProfilPimpinanInspector,
    TautanTerkait: TautanTerkaitInspector,
    AngkaKunci: AngkaKunciInspector,
    SematanHalaman: SematanHalamanInspector,
    BerkasTunggal: BerkasTunggalInspector,
};

store.load(props.blocks);

// Nama dan ukuran PDF blok, supaya inspector bisa menampilkannya setelah dibuka ulang.
watch(
    () => props.blockFiles,
    (files) => rememberBlockFiles(files),
    { immediate: true },
);

// Setelah simpan, server mengembalikan versi ternormalisasi (mis. HTML tersanitasi).
watch(
    () => props.version,
    () => store.load(props.blocks),
);

const errors = computed(() => page.props.errors as Record<string, string>);

/** Pesan error props blok terpilih, dengan key nama prop. */
const selectedErrors = computed(() => {
    const prefix = `blocks.${store.selectedIndex}.props.`;

    return Object.fromEntries(
        Object.entries(errors.value)
            .filter(([key]) => key.startsWith(prefix))
            .map(([key, message]) => [key.slice(prefix.length), message]),
    );
});

const invalidIds = computed(() =>
    store.blocks
        .filter((_, index) =>
            Object.keys(errors.value).some((key) =>
                key.startsWith(`blocks.${index}.`),
            ),
        )
        .map((block) => block.id),
);

const generalError = computed(
    () =>
        errors.value.blocks ??
        Object.entries(errors.value).find(([key]) =>
            /^blocks\.\d+\.(id|type)$/.test(key),
        )?.[1],
);

/** Props yang diteruskan ke inspector, sama untuk kolom samping maupun panel geser. */
const inspectorProps = computed(() => ({
    errors: selectedErrors.value,
    categories: props.categories,
    modes: props.mediaCenterModes,
    satudataOrganizations: props.satudataOrganizations,
    jdihJenisOptions: props.jdihJenisOptions,
    embedSites: props.embedSites,
    pageId: props.pageId,
    imageBaseUrl: props.imageBaseUrl,
}));

const selectedLabel = computed(
    () =>
        props.catalog.find((entry) => entry.type === store.selected?.type)
            ?.label ?? '',
);

const sheetOpen = computed({
    get: () => inspectorOpen.value && store.selected !== null,
    set: (value: boolean) => (inspectorOpen.value = value),
});

watch(layout, () => (inspectorOpen.value = false));

/** Fokus ke panel itu sendiri, bukan isian pertama: di ponsel isian pertama memunculkan papan ketik. */
function focusPanel(event: Event): void {
    event.preventDefault();
    (event.target as HTMLElement | null)?.focus();
}

function openInspector(): void {
    inspectorOpen.value = true;
}

/** Blok baru ditambahkan di akhir daftar: tampilkan, dan di layar sempit langsung buka isinya. */
function onBlockAdded(): void {
    inspectorOpen.value = layout.value === 'one';

    void nextTick(() =>
        document
            .getElementById(`block-${store.selectedId}`)
            ?.scrollIntoView({ block: 'nearest' }),
    );
}

function save(): void {
    router.put(
        PageBuilderController.update.url(props.pageId),
        { blocks: store.blocks },
        {
            preserveScroll: true,
            preserveState: true,
            onStart: () => (saving.value = true),
            onFinish: () => (saving.value = false),
            onSuccess: () => store.markSaved(),
        },
    );
}

function warnBeforeUnload(event: BeforeUnloadEvent): void {
    if (store.dirty) {
        event.preventDefault();
    }
}

let removeNavigationGuard: (() => void) | undefined;

onMounted(() => {
    ready.value = true;
    window.addEventListener('beforeunload', warnBeforeUnload);

    removeNavigationGuard = router.on('before', (event) => {
        const visit = event.detail.visit;

        if (
            store.dirty &&
            visit.method === 'get' &&
            !window.confirm('Perubahan belum disimpan. Tinggalkan halaman ini?')
        ) {
            event.preventDefault();
        }
    });
});

onUnmounted(() => {
    window.removeEventListener('beforeunload', warnBeforeUnload);
    removeNavigationGuard?.();
});
</script>

<template>
    <div ref="root" class="grid min-w-0 grid-cols-1 gap-4">
        <template v-if="ready">
            <div
                class="sticky top-0 z-10 -mx-4 flex flex-wrap items-center justify-between gap-3 border-b bg-background/95 px-4 py-3 backdrop-blur md:-mx-6 md:px-6"
            >
                <div class="flex items-center gap-2 text-sm">
                    <Badge v-if="store.dirty" variant="secondary"
                        >Belum disimpan</Badge
                    >
                    <span v-else class="text-muted-foreground">Tersimpan</span>
                </div>
                <Button :disabled="saving || !store.dirty" @click="save">
                    {{ saving ? 'Menyimpan…' : 'Simpan susunan' }}
                </Button>
            </div>

            <p
                v-if="generalError"
                role="alert"
                class="rounded-md border border-destructive/50 bg-destructive/10 p-3 text-sm text-destructive"
            >
                {{ generalError }}
            </p>

            <!-- Pengumuman untuk pembaca layar saat blok ditambah/dipindah/dihapus. -->
            <p class="sr-only" aria-live="polite">{{ store.announcement }}</p>

            <div
                :class="[
                    'grid gap-6',
                    layout === 'three'
                        ? 'grid-cols-[16rem_minmax(0,1fr)_20rem]'
                        : layout === 'two'
                          ? 'grid-cols-[minmax(0,1fr)_20rem]'
                          : 'grid-cols-1',
                ]"
            >
                <BlockPalette
                    :catalog="catalog"
                    :compact="layout !== 'three'"
                    :class="layout === 'two' ? 'col-span-2' : ''"
                    @added="onBlockAdded"
                />

                <BlockCanvas
                    :catalog="catalog"
                    :invalid-ids="invalidIds"
                    :layout="layout"
                    @edit="openInspector"
                />

                <section
                    v-if="layout !== 'one'"
                    aria-labelledby="inspector-heading"
                    class="sticky top-20 -m-1 grid max-h-[calc(100dvh-6rem)] min-w-0 grid-cols-1 content-start gap-3 overflow-y-auto p-1"
                >
                    <h2 id="inspector-heading" class="text-sm font-semibold">
                        Pengaturan blok
                    </h2>
                    <p
                        v-if="!store.selected"
                        class="rounded-md border border-dashed p-4 text-sm text-muted-foreground"
                    >
                        Pilih blok di kanvas untuk mengubah isinya.
                    </p>
                    <component
                        :is="inspectors[store.selected.type]"
                        v-else
                        :key="store.selected.id"
                        v-bind="inspectorProps"
                    />
                </section>
            </div>

            <!-- Susunan satu kolom: pengaturan blok di panel geser, bukan di bawah daftar blok. -->
            <Sheet v-if="layout === 'one'" v-model:open="sheetOpen">
                <SheetContent
                    side="right"
                    class="w-full gap-0 sm:max-w-lg"
                    @open-auto-focus="focusPanel"
                >
                    <SheetHeader class="border-b p-4 pr-12">
                        <SheetTitle>Pengaturan blok</SheetTitle>
                        <SheetDescription>{{ selectedLabel }}</SheetDescription>
                    </SheetHeader>
                    <div
                        v-if="store.selected"
                        class="grid min-h-0 flex-1 grid-cols-1 content-start gap-3 overflow-y-auto p-4"
                    >
                        <component
                            :is="inspectors[store.selected.type]"
                            :key="store.selected.id"
                            v-bind="inspectorProps"
                        />
                    </div>
                    <SheetFooter class="border-t p-4">
                        <Button @click="sheetOpen = false">Selesai</Button>
                    </SheetFooter>
                </SheetContent>
            </Sheet>
        </template>
    </div>
</template>
