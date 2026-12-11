<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreArticleImageRequest;
use App\Services\Storage\SecureUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

/**
 * Unggah gambar untuk disisipkan ke isi artikel (editor visual).
 *
 * Gambar diproses sama seperti gambar utama: dikonversi ke WebP dan metadata dibuang.
 * Gambar yang akhirnya tidak dipakai tetap tersimpan di bucket publik (seperti pustaka
 * media WordPress). Alamat yang dikembalikan hanya akan bertahan di artikel bila lolos
 * HtmlSanitizer, yang hanya menerima gambar dari bucket publik sendiri.
 */
class ArticleImageController extends Controller
{
    public function store(StoreArticleImageRequest $request, SecureUploadService $uploads): JsonResponse
    {
        $path = $uploads->storeImage($request->file('image'), 'articles');

        return response()->json([
            'url' => Storage::disk('s3')->url($path),
        ], 201);
    }
}
