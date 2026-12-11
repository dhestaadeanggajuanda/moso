<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    CalendarDays,
    ChartColumn,
    ClipboardList,
    ExternalLink,
    FilePen,
    Images,
    Newspaper,
    Plus,
    ShieldAlert,
} from '@lucide/vue';
import type { Component } from 'vue';
import { computed } from 'vue';
import AgendaController from '@/actions/App/Http/Controllers/Admin/AgendaController';
import ArticleController from '@/actions/App/Http/Controllers/Admin/ArticleController';
import MediaController from '@/actions/App/Http/Controllers/Admin/MediaController';
import ServiceController from '@/actions/App/Http/Controllers/Admin/ServiceController';
import PageHeader from '@/components/admin/PageHeader.vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { formatDate, formatDateTime } from '@/lib/format';
import { dashboard, home } from '@/routes';
import { edit as editSecurity } from '@/routes/security';
import type { StatusValue } from '@/types/admin';

type ArticleSummary = {
    mine_only: boolean;
    queue: { submitted: number | null; ready_to_publish: number | null };
    statuses: (StatusValue & { count: number })[];
    recent: {
        id: number;
        title: string;
        status: StatusValue;
        updated_at: string | null;
        url: string;
    }[];
};

const props = defineProps<{
    articles: ArticleSummary | null;
    agendas: {
        total: number;
        upcoming: {
            id: number;
            title: string;
            start_at: string;
            location: string | null;
        }[];
    } | null;
    services: { total: number; published: number } | null;
    media: { total: number; without_alt: number } | null;
    shortcuts: { article: boolean; agenda: boolean; media: boolean };
    twoFactorRequired: boolean;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
    },
});

const page = usePage();
const userName = computed(() => page.props.auth.user?.name ?? '');

type Tile = {
    key: string;
    label: string;
    value: number;
    hint?: string;
    href: string;
    icon: Component;
    /** Angka yang menuntut tindakan diberi tekanan visual. */
    attention?: boolean;
};

const statusCount = (value: string): number =>
    props.articles?.statuses.find((status) => status.value === value)?.count ??
    0;

const articleLink = (status: string): string =>
    ArticleController.index({ query: { status } }).url;

const tiles = computed<Tile[]>(() => {
    const list: Tile[] = [];
    const articles = props.articles;

    if (articles) {
        const { submitted, ready_to_publish: ready } = articles.queue;

        if (submitted !== null) {
            list.push({
                key: 'submitted',
                label: 'Menunggu review',
                value: submitted,
                hint: 'Artikel yang diajukan penulis',
                href: articleLink('submitted'),
                icon: ClipboardList,
                attention: submitted > 0,
            });
        }

        if (ready !== null) {
            list.push({
                key: 'ready',
                label: 'Siap terbit',
                value: ready,
                hint: 'Sudah disetujui Editor',
                href: articleLink('ready_to_publish'),
                icon: ClipboardList,
                attention: ready > 0,
            });
        }

        const revisions = statusCount('revision_required');

        if (submitted === null || revisions > 0) {
            list.push({
                key: 'revision',
                label: 'Perlu revisi',
                value: revisions,
                hint: articles.mine_only
                    ? 'Artikel Anda yang dikembalikan'
                    : 'Dikembalikan ke penulis',
                href: articleLink('revision_required'),
                icon: FilePen,
                attention: revisions > 0,
            });
        }

        list.push({
            key: 'published',
            label: 'Artikel terbit',
            value: statusCount('published'),
            hint: articles.mine_only ? 'Milik Anda' : undefined,
            href: articleLink('published'),
            icon: Newspaper,
        });
    }

    if (props.services) {
        list.push({
            key: 'services',
            label: 'Layanan',
            value: props.services.total,
            hint: `${props.services.published} tampil di situs`,
            href: ServiceController.index().url,
            icon: ChartColumn,
        });
    }

    if (props.agendas) {
        list.push({
            key: 'agendas',
            label: 'Agenda mendatang',
            value: props.agendas.total,
            href: AgendaController.index().url,
            icon: CalendarDays,
        });
    }

    if (props.media) {
        list.push({
            key: 'media',
            label: 'Gambar di pustaka',
            value: props.media.total,
            hint:
                props.media.without_alt > 0
                    ? `${props.media.without_alt} belum punya teks alternatif`
                    : 'Semua punya teks alternatif',
            href: MediaController.index().url,
            icon: Images,
        });
    }

    return list;
});

const hasShortcuts = computed(
    () =>
        props.shortcuts.article ||
        props.shortcuts.agenda ||
        props.shortcuts.media,
);
</script>

<template>
    <Head title="Dashboard" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader
            title="Dashboard"
            :description="`Selamat datang, ${userName}. Ini ringkasan pekerjaan Anda.`"
        >
            <template #actions>
                <Button v-if="shortcuts.article" as-child>
                    <Link :href="ArticleController.create()">
                        <Plus class="size-4" aria-hidden="true" />
                        Tulis artikel
                    </Link>
                </Button>
                <Button v-if="shortcuts.agenda" variant="outline" as-child>
                    <Link :href="AgendaController.create()">
                        <CalendarDays class="size-4" aria-hidden="true" />
                        Tambah agenda
                    </Link>
                </Button>
                <Button v-if="shortcuts.media" variant="outline" as-child>
                    <Link :href="MediaController.index()">
                        <Images class="size-4" aria-hidden="true" />
                        Unggah gambar
                    </Link>
                </Button>
                <Button variant="ghost" as-child>
                    <!-- Muat ulang penuh: situs publik memakai layout dan CSS yang berbeda. -->
                    <a :href="home().url">
                        <ExternalLink class="size-4" aria-hidden="true" />
                        Lihat situs
                    </a>
                </Button>
            </template>
        </PageHeader>

        <Alert
            v-if="twoFactorRequired"
            class="border-amber-500/50 bg-amber-50 text-amber-950 dark:bg-amber-950/30 dark:text-amber-100"
        >
            <ShieldAlert class="size-4" aria-hidden="true" />
            <AlertTitle>Aktifkan verifikasi dua langkah (2FA)</AlertTitle>
            <AlertDescription>
                Peran Anda wajib memakai 2FA sebelum bisa mengelola konten.
                <Link
                    :href="editSecurity()"
                    class="font-medium underline underline-offset-2"
                    >Buka pengaturan Keamanan</Link
                >
                dan ikuti langkahnya.
            </AlertDescription>
        </Alert>

        <section v-if="tiles.length" aria-labelledby="ringkasan-title">
            <h2 id="ringkasan-title" class="sr-only">Ringkasan</h2>
            <ul class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <li v-for="tile in tiles" :key="tile.key">
                    <Link
                        :href="tile.href"
                        :class="[
                            'flex h-full items-start gap-3 rounded-xl border bg-card p-4 transition-colors outline-none hover:bg-accent focus-visible:ring-[3px] focus-visible:ring-ring/50',
                            tile.attention &&
                                'border-amber-500/60 bg-amber-50/60 dark:bg-amber-950/20',
                        ]"
                    >
                        <span
                            class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-muted"
                            aria-hidden="true"
                        >
                            <component :is="tile.icon" class="size-5" />
                        </span>
                        <span class="grid min-w-0 gap-0.5">
                            <span class="text-sm text-muted-foreground">{{
                                tile.label
                            }}</span>
                            <span class="text-2xl font-semibold tabular-nums">{{
                                tile.value
                            }}</span>
                            <span
                                v-if="tile.hint"
                                class="text-xs text-muted-foreground"
                                >{{ tile.hint }}</span
                            >
                        </span>
                    </Link>
                </li>
            </ul>
        </section>

        <div
            v-if="articles || agendas"
            class="grid gap-6"
            :class="articles && agendas ? 'lg:grid-cols-[3fr_2fr]' : ''"
        >
            <section
                v-if="articles"
                aria-labelledby="artikel-title"
                class="grid content-start gap-3 rounded-xl border p-4"
            >
                <div class="flex items-center justify-between gap-2">
                    <h2 id="artikel-title" class="font-semibold">
                        {{
                            articles.mine_only
                                ? 'Artikel saya'
                                : 'Artikel terbaru'
                        }}
                    </h2>
                    <Button variant="ghost" size="sm" as-child>
                        <Link :href="ArticleController.index()"
                            >Lihat semua</Link
                        >
                    </Button>
                </div>

                <ul
                    class="flex flex-wrap gap-2 text-xs"
                    aria-label="Jumlah artikel per status"
                >
                    <li v-for="status in articles.statuses" :key="status.value">
                        <Link
                            :href="articleLink(status.value)"
                            class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 hover:bg-accent"
                        >
                            {{ status.label }}
                            <span class="font-semibold tabular-nums">{{
                                status.count
                            }}</span>
                        </Link>
                    </li>
                </ul>

                <p
                    v-if="articles.recent.length === 0"
                    class="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground"
                >
                    Belum ada artikel.
                </p>
                <ul v-else class="divide-y">
                    <li
                        v-for="article in articles.recent"
                        :key="article.id"
                        class="flex flex-col gap-1 py-3 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="min-w-0">
                            <Link
                                :href="article.url"
                                class="font-medium hover:underline"
                                >{{ article.title }}</Link
                            >
                            <p class="text-xs text-muted-foreground">
                                Diubah {{ formatDateTime(article.updated_at) }}
                            </p>
                        </div>
                        <StatusBadge :status="article.status" />
                    </li>
                </ul>
            </section>

            <section
                v-if="agendas"
                aria-labelledby="agenda-title"
                class="grid content-start gap-3 rounded-xl border p-4"
            >
                <div class="flex items-center justify-between gap-2">
                    <h2 id="agenda-title" class="font-semibold">
                        Agenda terdekat
                    </h2>
                    <Button variant="ghost" size="sm" as-child>
                        <Link :href="AgendaController.index()">Kelola</Link>
                    </Button>
                </div>
                <p
                    v-if="agendas.upcoming.length === 0"
                    class="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground"
                >
                    Belum ada agenda yang akan datang.
                </p>
                <ul v-else class="divide-y">
                    <li
                        v-for="agenda in agendas.upcoming"
                        :key="agenda.id"
                        class="py-3"
                    >
                        <Link
                            :href="AgendaController.edit(agenda.id)"
                            class="font-medium hover:underline"
                            >{{ agenda.title }}</Link
                        >
                        <p class="text-xs text-muted-foreground">
                            {{ formatDate(agenda.start_at) }}
                            <template v-if="agenda.location">
                                · {{ agenda.location }}</template
                            >
                        </p>
                    </li>
                </ul>
            </section>
        </div>

        <p
            v-if="!tiles.length && !hasShortcuts && !articles && !agendas"
            class="rounded-lg border border-dashed p-8 text-center text-sm text-muted-foreground"
        >
            Akun Anda belum diberi hak akses ke menu mana pun. Hubungi Super
            Admin untuk mengatur peran Anda.
        </p>
    </div>
</template>
