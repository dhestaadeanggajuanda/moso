import { useHttp } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import MediaController from '@/actions/App/Http/Controllers/Admin/MediaController';
import type { MediaFolder, MediaItem } from '@/types/media';

const failureMessage =
    'Gambar gagal diunggah. Coba lagi; bila terus berulang, hubungi administrator.';

function firstError(response: unknown): string | null {
    const data = (response as { data?: unknown } | null)?.data;
    const errors = (data as { errors?: Record<string, string[]> } | undefined)
        ?.errors;

    return (errors ? Object.values(errors)[0]?.[0] : undefined) ?? null;
}

/**
 * Unggah satu gambar ke pustaka media. `folder` menentukan folder di bucket
 * ("media" untuk halaman Media, "articles" untuk gambar di dalam artikel, dst.).
 */
export function useMediaUpload(folder: MediaFolder = 'media') {
    const http = useHttp<{ image: File | null; folder: string }, MediaItem>({
        image: null,
        folder,
    });
    const error = ref('');
    const processing = computed(() => http.processing);

    /** Mengembalikan item hasil unggahan, atau null (alasannya ada di `error`). */
    async function upload(file: File): Promise<MediaItem | null> {
        let created: MediaItem | null = null;

        error.value = '';
        http.image = file;

        try {
            await http.post(MediaController.store.url(), {
                onSuccess: (response) => {
                    created = response;
                },
                onHttpException: (response) => {
                    error.value = firstError(response) ?? failureMessage;
                },
                onNetworkError: () => {
                    error.value =
                        'Koneksi terputus. Periksa jaringan lalu coba lagi.';
                },
            });
        } catch {
            // Galat validasi ada di http.errors; galat lain sudah dicatat di atas.
        }

        http.image = null;

        if (!created && !error.value) {
            error.value =
                (http.errors.image as string | undefined) ?? failureMessage;
        }

        return created;
    }

    return { upload, processing, error };
}
