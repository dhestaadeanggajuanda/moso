import { useElementSize } from '@vueuse/core';
import type { Ref } from 'vue';
import { computed } from 'vue';

/**
 * Susunan editor menurut lebar area editor itu sendiri (bukan lebar layar):
 * sidebar admin memakai 16rem sehingga layar 1280px hanya menyisakan ±970px.
 *
 * - `one`: satu kolom. Palet blok dilipat, pengaturan blok muncul di panel geser.
 * - `two`: kanvas dan pengaturan blok berdampingan, palet dilipat di atasnya.
 * - `three`: palet, kanvas, dan pengaturan blok berdampingan.
 */
export type BuilderLayout = 'one' | 'two' | 'three';

/** Lebar minimum area editor, dalam rem. */
const TWO_COLUMNS_MIN_REM = 48;
const THREE_COLUMNS_MIN_REM = 64;

function rootFontSize(): number {
    if (typeof document === 'undefined') {
        return 16;
    }

    return (
        parseFloat(getComputedStyle(document.documentElement).fontSize) || 16
    );
}

export function useBuilderLayout(root: Ref<HTMLElement | null>) {
    const { width } = useElementSize(root);

    return computed<BuilderLayout>(() => {
        const rem = rootFontSize();

        if (width.value >= THREE_COLUMNS_MIN_REM * rem) {
            return 'three';
        }

        return width.value >= TWO_COLUMNS_MIN_REM * rem ? 'two' : 'one';
    });
}
