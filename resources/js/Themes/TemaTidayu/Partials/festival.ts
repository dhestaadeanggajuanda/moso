import { ref } from 'vue';

/**
 * Mode Malam Festival: hero berganti ke suasana malam lampion. Pilihan
 * disimpan di peramban dan dipasang sebagai `html[data-festival]`, yang dibaca
 * varian CSS `malam:` di theme.css. Halaman tetap utuh tanpa JavaScript (siang).
 */
const KEY = 'moso:tema-tidayu:malam';

const night = ref(false);
let restored = false;

function apply(): void {
    document.documentElement.dataset.festival = night.value ? 'malam' : 'siang';
}

/** Dipanggil sekali setelah hidrasi: baca pilihan tersimpan. */
export function restoreFestivalMode(): void {
    if (restored) {
        return;
    }

    restored = true;

    try {
        night.value = window.localStorage.getItem(KEY) === '1';
    } catch {
        // Penyimpanan diblokir: tetap siang.
    }

    apply();
}

export function toggleFestivalMode(): void {
    night.value = !night.value;
    apply();

    try {
        window.localStorage.setItem(KEY, night.value ? '1' : '0');
    } catch {
        // Pilihan berlaku untuk halaman ini saja.
    }
}

export const festivalNight = night;
