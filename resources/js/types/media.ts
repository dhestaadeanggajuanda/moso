/**
 * Satu gambar di pustaka media (bentuk JSON MediaController).
 */
/** Folder tujuan unggahan; sama dengan Media::FOLDERS di server. */
export type MediaFolder = 'media' | 'articles' | 'agendas' | 'page-builder';

export type MediaItem = {
    /** null hanya bila berkas terunggah tetapi gagal dicatat; alamatnya tetap bisa dipakai. */
    id: number | null;
    /** Path di bucket publik, yang disimpan blok Page Builder. */
    path: string;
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
