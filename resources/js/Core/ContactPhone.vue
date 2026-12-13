<script setup lang="ts">
import { Phone } from '@lucide/vue';
import { computed } from 'vue';
import type { SiteContext } from '@/types/site';
import { contactPhone } from './contact';
import WhatsAppIcon from './WhatsAppIcon.vue';

/**
 * Tautan kontak telepon situs, dipakai bersama semua tema (header, footer, PPID,
 * layanan). Gaya tautan datang dari pemanggil lewat `class`, supaya tiap tema tetap
 * memakai tokennya sendiri. Nomor WhatsApp dibuka di tab baru dan diumumkan
 * begitu kepada pembaca layar.
 */
const props = withDefaults(
    defineProps<{
        contact: SiteContext['contact'];
        /** Class ikon, mis. "size-4". */
        iconClass?: string;
        /** Tulis kata "WhatsApp" di depan nomor (untuk tombol ajakan). */
        named?: boolean;
    }>(),
    { iconClass: 'size-4', named: false },
);

const link = computed(() => contactPhone(props.contact));
</script>

<template>
    <a
        v-if="link"
        :href="link.href"
        :target="link.whatsapp ? '_blank' : undefined"
        :rel="link.whatsapp ? 'noopener noreferrer' : undefined"
    >
        <component
            :is="link.whatsapp ? WhatsAppIcon : Phone"
            :class="iconClass"
            aria-hidden="true"
        />
        <span class="tabular-nums">
            <template v-if="named && link.whatsapp">WhatsApp </template>
            {{ link.label }}
        </span>
        <span v-if="link.whatsapp" class="sr-only">
            (WhatsApp, membuka tab baru)
        </span>
    </a>
</template>
