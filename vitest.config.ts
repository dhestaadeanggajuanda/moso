import { fileURLToPath } from 'node:url';
import { defineConfig } from 'vitest/config';

/**
 * Tes unit sisi klien aplikasi (logika murni dan composable di resources/js).
 * Paket widget aksesibilitas punya konfigurasi sendiri (packages/a11y-widget).
 * Sengaja terpisah dari vite.config.ts agar tes tidak memuat plugin Laravel/tema.
 */
export default defineConfig({
    resolve: {
        alias: {
            '@': fileURLToPath(new URL('./resources/js', import.meta.url)),
        },
    },
    test: {
        environment: 'node',
        include: ['resources/js/**/*.test.ts'],
        restoreMocks: true,
    },
});
