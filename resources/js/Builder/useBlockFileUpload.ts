import { useHttp } from '@inertiajs/vue3';
import { reactive } from 'vue';
import PageBuilderController from '@/actions/App/Http/Controllers/Admin/PageBuilderController';

export type BlockFileInfo = { name: string; size: number };

/** Batas yang sama dengan server (SecureDocumentService::MAX_KILOBYTES): memeriksa dulu menghemat unggahan sia-sia. */
export const MAX_PDF_BYTES = 20 * 1024 * 1024;

/**
 * Nama dan ukuran PDF menurut uuid. Diisi dari server (berkas yang sudah dipakai blok halaman ini)
 * dan dari unggahan di sesi ini, jadi tetap tampil saat inspector dibuka ulang sebelum disimpan.
 * Milik modul, bukan inspector: inspector dibuat ulang setiap blok dipilih.
 */
const known = reactive<Record<string, BlockFileInfo>>({});

export function rememberBlockFiles(files: Record<string, BlockFileInfo>): void {
    Object.assign(known, files);
}

/**
 * Unggah PDF blok Page Builder ke bucket privat lewat SecureDocumentService di server. Hasilnya
 * uuid yang disimpan di props blok; path penyimpanan tidak pernah diterima peramban.
 */
export function useBlockFileUpload(pageId: () => number) {
    const http = useHttp<
        { file: File | null },
        { id: string; name: string; size: number }
    >({ file: null });

    function upload(file: File, onUploaded: (id: string) => void): void {
        http.file = file;
        http.post(PageBuilderController.uploadFile.url(pageId()), {
            onSuccess: (response) => {
                known[response.id] = {
                    name: response.name,
                    size: response.size,
                };
                onUploaded(response.id);
            },
            onFinish: () => http.reset(),
        }).catch(() => {
            // Galat validasi dan jaringan sudah ditampilkan lewat http.errors.
        });
    }

    return { http, upload, known };
}
