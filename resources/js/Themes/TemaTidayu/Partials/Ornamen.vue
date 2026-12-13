<script setup lang="ts">
/**
 * Pembatas ornamen. `manik` = manik-manik Dayak, `rebung` = Pucuk Rebung
 * songket Melayu. Warna lewat `class` (text-*); murni hiasan.
 */
defineProps<{
    variant: 'manik' | 'rebung';
    /** Balik vertikal, untuk tepi bawah bidang gelap. */
    flip?: boolean;
}>();
</script>

<template>
    <span
        :class="[
            variant === 'manik' ? 'td-manik' : 'td-rebung',
            flip && '-scale-y-100',
        ]"
        aria-hidden="true"
    />
</template>
