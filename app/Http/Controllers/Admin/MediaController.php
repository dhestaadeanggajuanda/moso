<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreMediaRequest;
use App\Http\Requests\Admin\UpdateMediaRequest;
use App\Models\Media;
use App\Models\User;
use App\Services\Media\MediaUsage;
use App\Services\Storage\SecureUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pustaka media: gambar publik yang pernah diunggah, supaya bisa dilihat, dipilih ulang di editor
 * artikel dan gambar utama, diberi teks alternatif, dan dihapus bila tidak dipakai.
 */
class MediaController extends Controller
{
    private const PER_PAGE = 24;

    /**
     * Nama jenis untuk folder di bucket.
     */
    private const FOLDER_LABELS = [
        'media' => 'Unggahan pustaka',
        'articles' => 'Artikel',
        'agendas' => 'Agenda',
        'page-builder' => 'Banner halaman',
    ];

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Media::class);

        /** @var User $user */
        $user = $request->user();

        return Inertia::render('admin/media/Index', [
            'media' => $this->paginate($request, $user),
            'filters' => [
                'q' => (string) $request->query('q', ''),
                'folder' => (string) $request->query('folder', ''),
            ],
            'folders' => $this->folders(),
        ]);
    }

    /**
     * Daftar untuk jendela pemilih di editor dan form artikel (JSON).
     */
    public function picker(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Media::class);

        /** @var User $user */
        $user = $request->user();

        return response()->json($this->paginate($request, $user));
    }

    public function store(StoreMediaRequest $request, SecureUploadService $uploads): JsonResponse
    {
        $path = $uploads->storeImage($request->file('image'), (string) $request->validated('folder', 'media'));

        $media = Media::query()->where('path', $path)->first();

        // Pencatatan gagal (basis data bermasalah): berkas tetap terunggah dan alamatnya bisa dipakai.
        if ($media === null) {
            return response()->json([
                'id' => null,
                'path' => $path,
                'url' => Storage::disk(SecureUploadService::PUBLIC_DISK)->url($path),
                'name' => null,
                'alt' => null,
                'folder' => (string) $request->validated('folder', 'media'),
                'folder_label' => null,
                'size' => null,
                'width' => null,
                'height' => null,
                'uploader' => null,
                'created_at' => null,
                'can' => ['update' => false, 'delete' => false],
            ], 201);
        }

        /** @var User $user */
        $user = $request->user();

        return response()->json($this->item($media->load('uploader'), $user), 201);
    }

    /**
     * Rincian satu gambar beserta tempat pemakaiannya (JSON, untuk panel rincian).
     */
    public function show(Request $request, Media $media, MediaUsage $usage): JsonResponse
    {
        Gate::authorize('viewAny', Media::class);

        /** @var User $user */
        $user = $request->user();

        return response()->json([
            ...$this->item($media->load('uploader'), $user),
            'usage' => $usage->for($media, $user),
        ]);
    }

    public function update(UpdateMediaRequest $request, Media $media): RedirectResponse
    {
        $media->forceFill([
            'name' => $this->blankToNull($request->validated('name')),
            'alt' => $this->blankToNull($request->validated('alt')),
        ])->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Gambar diperbarui.']);

        return back();
    }

    public function destroy(Request $request, Media $media, MediaUsage $usage): RedirectResponse
    {
        Gate::authorize('delete', $media);

        /** @var User $user */
        $user = $request->user();
        $used = $usage->for($media, $user);

        if ($used !== []) {
            $where = collect($used)->take(3)->map(fn (array $use) => "{$use['type']} \"{$use['label']}\"")->implode(', ');
            $more = count($used) > 3 ? ' dan '.(count($used) - 3).' lainnya' : '';

            throw ValidationException::withMessages([
                'media' => "Gambar masih dipakai di {$where}{$more}. Ganti atau lepas gambarnya di sana dulu.",
            ]);
        }

        Storage::disk(SecureUploadService::PUBLIC_DISK)->delete($media->path);
        $media->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Gambar dihapus.']);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function paginate(Request $request, User $user): array
    {
        $folder = (string) $request->query('folder', '');

        return Media::query()
            ->with('uploader:id,name')
            ->search($request->query('q'))
            ->when($folder !== '', fn ($query) => $query->where('folder', $folder))
            ->latest('created_at')
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (Media $media) => $this->item($media, $user))
            ->toArray();
    }

    /**
     * @return array<string, mixed>
     */
    private function item(Media $media, User $user): array
    {
        return [
            'id' => $media->id,
            'path' => $media->path,
            'url' => $media->url,
            'name' => $media->name,
            'alt' => $media->alt,
            'folder' => $media->folder,
            'folder_label' => self::FOLDER_LABELS[$media->folder] ?? $media->folder,
            'size' => $media->size,
            'width' => $media->width,
            'height' => $media->height,
            'uploader' => $media->uploader?->name,
            'created_at' => $media->created_at?->toIso8601String(),
            'can' => [
                'update' => $user->can('update', $media),
                'delete' => $user->can('delete', $media),
            ],
        ];
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function folders(): array
    {
        $folders = Media::query()
            ->select('folder')
            ->distinct()
            ->orderBy('folder')
            ->pluck('folder')
            ->map(fn (string $folder) => ['value' => $folder, 'label' => self::FOLDER_LABELS[$folder] ?? $folder])
            ->all();

        return array_values($folders);
    }

    private function blankToNull(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
