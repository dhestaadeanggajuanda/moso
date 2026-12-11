import MediaController from '@/actions/App/Http/Controllers/Admin/MediaController';
import type { MediaItem, MediaUsageEntry } from '@/types/media';
import type { Paginated } from '@/types/admin';

async function getJson<T>(url: string, signal?: AbortSignal): Promise<T> {
    const response = await fetch(url, {
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'same-origin',
        signal,
    });

    if (!response.ok) {
        throw new Error(`HTTP ${response.status}`);
    }

    return (await response.json()) as T;
}

export function fetchMedia(
    params: { q?: string; folder?: string; page?: number },
    signal?: AbortSignal,
): Promise<Paginated<MediaItem>> {
    const query: Record<string, string | number> = {};

    if (params.q) {
        query.q = params.q;
    }

    if (params.folder) {
        query.folder = params.folder;
    }

    if (params.page && params.page > 1) {
        query.page = params.page;
    }

    return getJson(MediaController.picker.url({ query }), signal);
}

/** Tempat gambar dipakai (artikel, agenda, halaman, pengaturan). */
export async function fetchMediaUsage(
    id: number,
    signal?: AbortSignal,
): Promise<MediaUsageEntry[]> {
    const detail = await getJson<{ usage: MediaUsageEntry[] }>(
        MediaController.show.url(id),
        signal,
    );

    return detail.usage;
}
