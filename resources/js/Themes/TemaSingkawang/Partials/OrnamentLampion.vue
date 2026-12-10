<script setup lang="ts">
/**
 * Lampion gantung (Cap Go Meh) sebagai hiasan hero. Murni dekoratif:
 * disembunyikan dari pembaca layar dan tidak menerima fokus. Berayun pelan
 * lewat class `sk-sway` yang otomatis mati saat gerak dimatikan.
 */
defineProps<{ swing?: boolean }>();
</script>

<template>
    <svg
        viewBox="0 0 64 150"
        class="text-lampion-600"
        :class="{ 'sk-sway': swing }"
        aria-hidden="true"
        focusable="false"
    >
        <line
            x1="32"
            y1="0"
            x2="32"
            y2="24"
            stroke="var(--color-emas-400)"
            stroke-width="2"
        />
        <rect
            x="22"
            y="22"
            width="20"
            height="8"
            rx="2"
            fill="var(--color-emas-400)"
        />
        <ellipse cx="32" cy="62" rx="27" ry="34" fill="currentColor" />
        <ellipse
            cx="32"
            cy="62"
            rx="14"
            ry="34"
            fill="none"
            stroke="var(--color-emas-300)"
            stroke-opacity="0.55"
            stroke-width="1.5"
        />
        <line
            x1="32"
            y1="28"
            x2="32"
            y2="96"
            stroke="var(--color-emas-300)"
            stroke-opacity="0.55"
            stroke-width="1.5"
        />
        <rect
            x="20"
            y="94"
            width="24"
            height="8"
            rx="2"
            fill="var(--color-emas-400)"
        />
        <g
            stroke="var(--color-emas-400)"
            stroke-width="2"
            stroke-linecap="round"
        >
            <line x1="26" y1="102" x2="25" y2="134" />
            <line x1="32" y1="102" x2="32" y2="140" />
            <line x1="38" y1="102" x2="39" y2="134" />
        </g>
    </svg>
</template>
