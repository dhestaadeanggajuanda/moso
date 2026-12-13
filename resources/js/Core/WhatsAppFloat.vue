<script setup lang="ts">
import type { SiteContext } from '@/types/site';
import WhatsAppIcon from './WhatsAppIcon.vue';

/**
 * Tombol WhatsApp mengambang di kanan bawah semua halaman situs publik. Satu
 * komponen untuk keempat tema; warnanya dari token `wa` dan `wa-ink` di
 * theme.css masing-masing. Tersembunyi bila nomor kosong atau bukan nomor
 * seluler yang valid (server menyaringnya ke `contact.whatsapp`).
 *
 * Widget aksesibilitas ada di kiri bawah, jadi keduanya tidak bertumpuk.
 */
defineProps<{
    contact: SiteContext['contact'];
}>();
</script>

<template>
    <!-- Landmark kosong secara visual; tombolnya sendiri `fixed`. Tanpa ini axe melaporkan konten di luar landmark. -->
    <aside v-if="contact.whatsapp" aria-label="Kontak WhatsApp">
        <a
            :href="contact.whatsapp.url"
            target="_blank"
            rel="noopener noreferrer"
            aria-label="Hubungi kami lewat WhatsApp (membuka tab baru)"
            class="wa-float bg-wa text-wa-ink focus-visible:outline-wa fixed right-[max(1rem,env(safe-area-inset-right))] bottom-[max(1rem,env(safe-area-inset-bottom))] z-40 grid size-14 place-items-center rounded-full shadow-lg outline-offset-4 transition-transform hover:scale-105 focus-visible:outline-4"
        >
            <WhatsAppIcon class="size-7" aria-hidden="true" />
        </a>
    </aside>
</template>

<style>
/*
 * Sengaja tanpa `scoped`: kompiler scoped Vue membuang bagian turunan setelah
 * `:global(...)`, sehingga aturan di bawah menempel ke <html>. Nama kelas dan
 * keyframes diawali `wa-` agar tidak bentrok dengan gaya tema.
 *
 * Denyut ringan hanya dua kali agar tombol terlihat, lalu berhenti (WCAG 2.2.2:
 * gerak otomatis tidak boleh terus berjalan). Mati total bila pengunjung memilih
 * "kurangi gerak" atau menyalakan "Hentikan animasi" di widget aksesibilitas.
 */
@media (prefers-reduced-motion: no-preference) {
    html:not([data-a11y-motion='off']) .wa-float::after {
        content: '';
        position: absolute;
        inset: 0;
        border-radius: 9999px;
        border: 2px solid var(--color-wa);
        pointer-events: none;
        animation: wa-denyut 2.2s ease-out 2;
    }
}

@keyframes wa-denyut {
    from {
        opacity: 0.7;
        transform: scale(1);
    }
    to {
        opacity: 0;
        transform: scale(1.6);
    }
}
</style>
