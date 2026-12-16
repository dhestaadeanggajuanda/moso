<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MediaCenterMode;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SavePageBlocksRequest;
use App\Http\Requests\Admin\UploadBuilderFileRequest;
use App\Http\Requests\Admin\UploadBuilderImageRequest;
use App\Models\BlockFile;
use App\Models\Category;
use App\Models\Page;
use App\Services\Jdih\JdihApiService;
use App\Services\PageBuilder\BlockRegistry;
use App\Services\PageBuilder\Blocks\HeroBannerBlock;
use App\Services\SatuData\SatuDataApiService;
use App\Services\Storage\SecureDocumentService;
use App\Services\Storage\SecureUploadService;
use App\Support\EmbedOrigins;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Editor drag-and-drop untuk isi halaman (pages.content_blocks).
 */
class PageBuilderController extends Controller
{
    public function edit(Page $page, BlockRegistry $registry, SatuDataApiService $satuData, JdihApiService $jdih): Response
    {
        Gate::authorize('update', $page);

        return Inertia::render('admin/pages/Builder', [
            'page' => [
                'id' => $page->id,
                'title' => $page->title,
                'slug' => $page->slug,
                'status' => ['value' => $page->status->value, 'label' => $page->status->label()],
                'updated_at' => $page->updated_at?->toIso8601String(),
            ],
            'blocks' => $registry->normalizeBlocks($page->content_blocks),
            'catalog' => $registry->catalog(),
            'categories' => Category::query()->orderBy('name')->get(['name', 'slug'])
                ->map(fn (Category $category) => ['value' => $category->slug, 'label' => $category->name]),
            'mediaCenterModes' => MediaCenterMode::options(),
            // Pilihan dropdown blok Satu Data dan JDIH; kosong bila sumbernya tidak terjangkau (editor memakai isian teks).
            'satudataOrganizations' => array_map(
                fn (array $organization) => ['value' => $organization['name'], 'label' => $organization['title']],
                $satuData->organizations(),
            ),
            'jdihJenisOptions' => array_map(
                fn (array $jenis) => ['value' => $jenis['kode'], 'label' => "{$jenis['nama']} ({$jenis['jumlah']})"],
                $jdih->jenisOptions(),
            ),
            // Situs yang boleh disematkan di blok Sematan Halaman (CSP_FRAME_SRC); kosong = belum ada yang didaftarkan.
            'embedSites' => EmbedOrigins::labels(),
            // Nama dan ukuran PDF yang dipakai blok Gambar atau PDF (uuid => info), untuk ditampilkan di inspector.
            'blockFiles' => $this->blockFiles($registry->normalizeBlocks($page->content_blocks)),
            // Untuk pratinjau foto blok di editor (path + base URL disk s3).
            'imageBaseUrl' => rtrim(Storage::disk('s3')->url(''), '/'),
        ]);
    }

    public function update(SavePageBlocksRequest $request, Page $page, BlockRegistry $registry): RedirectResponse
    {
        $page->content_blocks = $registry->normalizeBlocks($request->validated('blocks'));
        $page->updated_by = $request->user()?->id;
        $page->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Susunan halaman disimpan.']);

        return to_route('admin.pages.builder', $page);
    }

    /**
     * Unggah foto blok. Path hasilnya disimpan di props blok saat susunan disimpan.
     */
    public function uploadImage(UploadBuilderImageRequest $request, Page $page, SecureUploadService $uploads): JsonResponse
    {
        $path = $uploads->storeImage($request->file('image'), HeroBannerBlock::IMAGE_DIRECTORY);

        return response()->json([
            'path' => $path,
            'url' => Storage::disk('s3')->url($path),
        ], 201);
    }

    /**
     * Unggah PDF blok ke bucket privat. Yang dikembalikan hanya uuid, nama, dan ukuran: path
     * penyimpanan tidak pernah dikirim ke peramban.
     */
    public function uploadFile(UploadBuilderFileRequest $request, Page $page, SecureDocumentService $documents): JsonResponse
    {
        $upload = $request->file('file');
        $stored = $documents->storePdf($upload, BlockFile::DIRECTORY);

        $file = new BlockFile([
            'uuid' => (string) Str::uuid(),
            'name' => $this->displayName($upload->getClientOriginalName()),
            'uploaded_by' => $request->user()?->id,
        ]);
        $file->path = $stored['path'];
        $file->size = $stored['size'];
        $file->save();

        return response()->json(['id' => $file->uuid, 'name' => $file->name, 'size' => $file->size], 201);
    }

    /**
     * @param  list<array<string, mixed>>  $blocks
     * @return array<string, array{name: string, size: int}>
     */
    private function blockFiles(array $blocks): array
    {
        $ids = collect($blocks)
            ->where('type', 'BerkasTunggal')
            ->map(fn (array $block): mixed => $block['props']['file_id'] ?? null)
            ->filter(fn (mixed $id): bool => is_string($id) && $id !== '')
            ->values();

        return BlockFile::query()->whereIn('uuid', $ids)->get(['uuid', 'name', 'size'])
            ->mapWithKeys(fn (BlockFile $file): array => [$file->uuid => ['name' => $file->name, 'size' => $file->size]])
            ->all();
    }

    /**
     * Nama tampilan dari nama berkas pengguna: tanpa ekstensi, karakter kontrol, dan <>, lalu dipotong.
     */
    private function displayName(string $original): string
    {
        $name = pathinfo(str_replace('\\', '/', $original), PATHINFO_FILENAME);
        // Tanda kurung sudut dibuang juga (pertahanan berlapis bila suatu tema kelak memakai v-html).
        $name = trim((string) preg_replace('/[\p{Cc}\p{Cf}]+/u', ' ', str_replace(['<', '>'], '', $name)));

        return Str::limit($name !== '' ? $name : 'Berkas PDF', 150, '');
    }
}
