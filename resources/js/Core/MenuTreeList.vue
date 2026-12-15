<script setup lang="ts">
import type { MenuLink } from '@/types/site';

/**
 * Daftar menu bersarang untuk footer semua tema. Sub-menu menjadi `<ul>` di dalam
 * `<li>` induknya, supaya pembaca layar mengumumkan hubungannya. Tautan digambar
 * oleh slot `link` milik tema (kelas, SiteLink); item pengelompok tanpa tujuan
 * (href kosong) digambar slot yang sama dan tema memutuskan tampilannya.
 */
defineProps<{
    links: MenuLink[];
    nested?: boolean;
}>();

defineSlots<{
    link(props: { link: MenuLink }): unknown;
}>();
</script>

<template>
    <ul :class="nested ? 'ml-4 grid gap-1' : 'mt-4 grid gap-1'">
        <li v-for="(link, index) in links" :key="`${index}-${link.label}`">
            <slot name="link" :link="link">{{ link.label }}</slot>
            <MenuTreeList
                v-if="link.children.length"
                :links="link.children"
                nested
            >
                <template #link="{ link: child }">
                    <slot name="link" :link="child" />
                </template>
            </MenuTreeList>
        </li>
    </ul>
</template>
