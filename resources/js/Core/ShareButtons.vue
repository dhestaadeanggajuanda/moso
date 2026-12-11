<script setup lang="ts">
import { Check, Link2, MessageCircle, Send, Share2 } from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

/**
 * Tombol bagikan artikel ke media sosial. Tautan jaringan berupa <a> biasa, jadi bekerja tanpa
 * JavaScript dan saat SSR; "Salin tautan" dan "Bagikan" (menu bagikan bawaan ponsel) baru muncul
 * setelah hidrasi. Dipakai bersama semua tema: gayanya memakai token umum (ink, mist, line, brand).
 */
const props = withDefaults(
    defineProps<{
        url: string;
        title: string;
        /** Nama kelompok untuk pembaca layar. */
        label?: string;
    }>(),
    { label: 'Bagikan berita ini' },
);

const networks = computed(() => {
    const url = encodeURIComponent(props.url);
    const title = encodeURIComponent(props.title);

    return [
        {
            key: 'whatsapp',
            name: 'WhatsApp',
            href: `https://wa.me/?text=${encodeURIComponent(`${props.title} ${props.url}`)}`,
        },
        {
            key: 'facebook',
            name: 'Facebook',
            href: `https://www.facebook.com/sharer/sharer.php?u=${url}`,
        },
        {
            key: 'x',
            name: 'X',
            href: `https://x.com/intent/post?text=${title}&url=${url}`,
        },
        {
            key: 'telegram',
            name: 'Telegram',
            href: `https://t.me/share/url?url=${url}&text=${title}`,
        },
    ];
});

const canNativeShare = ref(false);
const copied = ref(false);
let timer: ReturnType<typeof setTimeout> | undefined;

onMounted(() => {
    canNativeShare.value =
        typeof navigator !== 'undefined' &&
        typeof navigator.share === 'function';
});

onBeforeUnmount(() => clearTimeout(timer));

async function copyLink(): Promise<void> {
    try {
        await navigator.clipboard.writeText(props.url);
    } catch {
        // Cadangan untuk halaman tanpa izin clipboard (mis. http biasa).
        const field = document.createElement('textarea');
        field.value = props.url;
        field.setAttribute('readonly', '');
        field.style.position = 'fixed';
        field.style.opacity = '0';
        document.body.appendChild(field);
        field.select();
        document.execCommand('copy');
        field.remove();
    }

    copied.value = true;
    clearTimeout(timer);
    timer = setTimeout(() => (copied.value = false), 2500);
}

async function nativeShare(): Promise<void> {
    try {
        await navigator.share({ title: props.title, url: props.url });
    } catch {
        // Pengguna menutup menu bagikan: bukan galat.
    }
}

const button =
    'text-brand-800 bg-mist ring-line hover:bg-brand-50 hover:text-brand-900 inline-flex size-10 items-center justify-center gap-2 rounded-full text-sm font-semibold ring-1 transition-colors sm:w-auto sm:px-3.5';
</script>

<template>
    <div
        role="group"
        :aria-label="label"
        class="flex flex-wrap items-center gap-2"
    >
        <span
            class="text-ink-muted mr-1 text-sm font-semibold"
            aria-hidden="true"
            >Bagikan:</span
        >

        <button
            v-if="canNativeShare"
            type="button"
            :class="button"
            title="Bagikan"
            @click="nativeShare"
        >
            <Share2 class="size-4 shrink-0" aria-hidden="true" />
            <span class="sr-only sm:not-sr-only">Bagikan</span>
        </button>

        <a
            v-for="network in networks"
            :key="network.key"
            :href="network.href"
            target="_blank"
            rel="noopener noreferrer"
            :class="button"
            :title="`Bagikan ke ${network.name}`"
        >
            <MessageCircle
                v-if="network.key === 'whatsapp'"
                class="size-4 shrink-0"
                aria-hidden="true"
            />
            <svg
                v-else-if="network.key === 'facebook'"
                class="size-4 shrink-0"
                viewBox="0 0 24 24"
                fill="currentColor"
                aria-hidden="true"
            >
                <path
                    d="M14.2 8.2V6.7c0-.7.2-1.2 1.2-1.2H17V2.1h-2.5c-3 0-4.4 1.9-4.4 4.5v1.6H7.6v3.6h2.5V22h4.1v-10.2h2.8l.5-3.6z"
                />
            </svg>
            <svg
                v-else-if="network.key === 'x'"
                class="size-4 shrink-0"
                viewBox="0 0 24 24"
                fill="none"
                aria-hidden="true"
            >
                <path d="M3 3h5.2L21 21h-5.2z" fill="currentColor" />
                <path
                    d="M20 4 4 20"
                    stroke="currentColor"
                    stroke-width="1.8"
                    stroke-linecap="round"
                />
            </svg>
            <Send v-else class="size-4 shrink-0" aria-hidden="true" />
            <span class="sr-only sm:not-sr-only">{{ network.name }}</span>
            <span class="sr-only"> (membuka tab baru)</span>
        </a>

        <button
            type="button"
            :class="button"
            title="Salin tautan"
            @click="copyLink"
        >
            <Check v-if="copied" class="size-4 shrink-0" aria-hidden="true" />
            <Link2 v-else class="size-4 shrink-0" aria-hidden="true" />
            <span class="sr-only sm:not-sr-only">{{
                copied ? 'Tersalin' : 'Salin tautan'
            }}</span>
        </button>

        <span role="status" class="sr-only">{{
            copied ? 'Tautan artikel disalin' : ''
        }}</span>
    </div>
</template>
