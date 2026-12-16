<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\BlockFile;
use App\Models\ESakip;
use App\Models\Page;
use App\Models\PublicDocument;
use App\Models\SurveyResult;
use App\Services\Storage\SecureDocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Unduhan publik dokumen PPID, E-SAKIP, dan PDF blok halaman. Dokumen yang belum terbit
 * dibalas 404 agar keberadaannya tidak bocor.
 */
class DocumentDownloadController extends Controller
{
    public function ppid(PublicDocument $publicDocument, SecureDocumentService $documents): RedirectResponse
    {
        abort_unless($publicDocument->is_published, 404);

        return redirect()->away(
            $documents->temporaryUrl($publicDocument->file_path, $publicDocument->slug.'.pdf'),
        );
    }

    public function sakip(ESakip $sakip, SecureDocumentService $documents): RedirectResponse
    {
        abort_unless($sakip->is_published, 404);

        return redirect()->away(
            $documents->temporaryUrl($sakip->file_path_s3, "sakip-{$sakip->year}-{$sakip->document_type->value}.pdf"),
        );
    }

    /**
     * Laporan hasil Survei Kepuasan Masyarakat: hanya yang terbit dan memiliki berkas.
     */
    public function surveyResult(SurveyResult $surveyResult, SecureDocumentService $documents): RedirectResponse
    {
        abort_unless($surveyResult->is_published && $surveyResult->file_path_s3 !== null, 404);

        return redirect()->away(
            $documents->temporaryUrl($surveyResult->file_path_s3, "hasil-survei-{$surveyResult->year}-{$surveyResult->period->value}.pdf"),
        );
    }

    /**
     * PDF dari blok halaman: hanya selama halaman terbit memuatnya. Pengelola yang boleh melihat
     * daftar halaman tetap bisa membukanya, supaya tautan di halaman draf bisa dicoba sebelum terbit.
     */
    public function blockFile(Request $request, BlockFile $blockFile, SecureDocumentService $documents): RedirectResponse
    {
        abort_unless(
            $blockFile->isOnPublishedPage() || ($request->user()?->can('viewAny', Page::class) ?? false),
            404,
        );

        return redirect()->away(
            $documents->temporaryUrl($blockFile->path, (Str::slug($blockFile->name) ?: 'berkas').'.pdf'),
        );
    }
}
