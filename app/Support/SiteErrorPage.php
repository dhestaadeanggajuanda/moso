<?php

namespace App\Support;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Halaman galat (403, 404, 429, 500, 503) situs publik yang dirender oleh tema
 * terpilih, bukan halaman polos bawaan Laravel.
 *
 * Hanya untuk permintaan halaman situs publik: panel admin, login, pengaturan,
 * dan permintaan JSON tetap memakai penanganan bawaan. Bila tema tidak bisa
 * dirender (mis. database mati saat galat 500), kembali ke respons bawaan.
 */
final class SiteErrorPage
{
    /**
     * Judul dan penjelasan per kode status, untuk pengunjung (bukan teknis).
     *
     * @var array<int, array{title: string, message: string}>
     */
    private const COPY = [
        403 => [
            'title' => 'Akses ditolak',
            'message' => 'Anda tidak memiliki izin untuk membuka halaman ini.',
        ],
        404 => [
            'title' => 'Halaman tidak ditemukan',
            'message' => 'Alamat yang Anda buka tidak ada, sudah dipindahkan, atau belum diterbitkan. Periksa penulisan alamat, atau kembali ke beranda.',
        ],
        429 => [
            'title' => 'Terlalu banyak permintaan',
            'message' => 'Permintaan Anda terlalu sering. Tunggu beberapa saat, lalu coba lagi.',
        ],
        500 => [
            'title' => 'Terjadi gangguan di server',
            'message' => 'Maaf, ada kendala di pihak kami dan sedang kami tangani. Muat ulang halaman ini beberapa saat lagi.',
        ],
        503 => [
            'title' => 'Situs sedang dalam pemeliharaan',
            'message' => 'Kami sedang melakukan pemeliharaan. Silakan kembali beberapa saat lagi.',
        ],
    ];

    /**
     * Segmen pertama path yang bukan halaman situs publik (admin, autentikasi, berkas).
     *
     * @var list<string>
     */
    private const NON_SITE_SEGMENTS = [
        'admin', 'api', 'auth', 'build', 'confirm-password', 'dashboard', 'email', 'forgot-password',
        'login', 'logout', 'register', 'reset-password', 'settings', 'storage', 'two-factor-challenge',
        'up', 'user',
    ];

    public function __construct(
        private readonly ThemeResolver $themes,
        private readonly SiteContext $site,
    ) {}

    /**
     * Respons bertema untuk galat ini, atau null bila penanganan bawaan yang dipakai.
     */
    public function respond(Request $request, Response $response): ?Response
    {
        $status = $response->getStatusCode();

        if (! $this->applies($request, $status)) {
            return null;
        }

        try {
            $theme = $this->themes->resolve();

            $themed = Inertia::render('site/Error', [
                'status' => $status,
                'title' => self::COPY[$status]['title'],
                'message' => self::COPY[$status]['message'],
                'theme' => $theme,
                'site' => $this->site->toArray($request),
            ])->withViewData(['theme' => $theme])->toResponse($request);
        } catch (Throwable $e) {
            report($e);

            return null;
        }

        $themed->setStatusCode($status);

        if ($response->headers->has('Retry-After')) {
            $themed->headers->set('Retry-After', (string) $response->headers->get('Retry-After'));
        }

        return $themed;
    }

    private function applies(Request $request, int $status): bool
    {
        if (! isset(self::COPY[$status])) {
            return false;
        }

        // Mode debug menampilkan halaman galat Laravel (jejak tumpukan) untuk galat server.
        if ($status >= 500 && config('app.debug')) {
            return false;
        }

        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return false;
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return false;
        }

        return ! in_array(strtolower((string) $request->segment(1)), self::NON_SITE_SEGMENTS, true);
    }
}
