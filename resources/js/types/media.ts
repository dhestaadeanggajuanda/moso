/**
 * Satu gambar di pustaka media (bentuk JSON MediaController).
 */
export type MediaItem = {
    /** null hanya bila berkas terunggah tetapi gagal dicatat; alamatnya tetap bisa dipakai. */
    id: number | null;
    url: string;
    name: string | null;
    alt: string | null;
    folder: string;
    folder_label: string | null;
    size: number | null;
    width: number | null;
    height: number | null;
    uploader: string | null;
    created_at: string | null;
    can: { update: boolean; delete: boolean };
};

export type MediaUsageEntry = {
    type: string;
    label: string;
    url: string | null;
};
