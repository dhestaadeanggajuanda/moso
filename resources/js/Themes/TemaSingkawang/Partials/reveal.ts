import type { Directive } from 'vue';

/**
 * Muncul bertahap saat elemen masuk layar (fade + naik 14px).
 *
 * Aturan yang membuat ini aman:
 * - Konten terlihat penuh tanpa JavaScript dan saat SSR. Keadaan awal
 *   (`data-reveal="pending"`) baru dipasang di peramban setelah hidrasi.
 * - Elemen yang sudah terlihat saat dipasang tidak disembunyikan, jadi tidak
 *   ada kedipan di bagian atas halaman.
 * - Tidak melakukan apa pun bila `prefers-reduced-motion` atau widget
 *   aksesibilitas "Hentikan animasi" aktif, atau IntersectionObserver tidak ada.
 *
 * Pemakaian: `v-reveal` atau `v-reveal="index"` (jeda 60 ms per indeks, maks 6).
 */
const observers = new WeakMap<HTMLElement, IntersectionObserver>();

function motionAllowed(): boolean {
    return (
        typeof window !== 'undefined' &&
        'IntersectionObserver' in window &&
        !window.matchMedia('(prefers-reduced-motion: reduce)').matches &&
        document.documentElement.dataset.a11yMotion !== 'off'
    );
}

export const vReveal: Directive<HTMLElement, number | undefined> = {
    mounted(element, binding) {
        if (!motionAllowed()) {
            return;
        }

        const rect = element.getBoundingClientRect();

        // Sudah terlihat (atau di atas viewport setelah dipulihkan scroll): biarkan.
        if (rect.top < window.innerHeight && rect.bottom > 0) {
            return;
        }

        const step = Math.min(Math.max(binding.value ?? 0, 0), 6);
        element.style.setProperty('--reveal-delay', `${step * 60}ms`);
        element.dataset.reveal = 'pending';

        const observer = new IntersectionObserver(
            (entries) => {
                for (const entry of entries) {
                    if (entry.isIntersecting) {
                        element.dataset.reveal = 'shown';
                        observer.disconnect();
                    }
                }
            },
            { rootMargin: '0px 0px -8% 0px', threshold: 0.05 },
        );

        observers.set(element, observer);
        observer.observe(element);
    },

    beforeUnmount(element) {
        observers.get(element)?.disconnect();
        observers.delete(element);
    },
};
