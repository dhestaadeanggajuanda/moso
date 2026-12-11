<?php

namespace App\Services\Storage;

use App\Enums\SiteLogo;
use App\Models\Media;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\ImageManager;
use InvalidArgumentException;
use Throwable;

/**
 * Menyimpan gambar unggahan secara aman (OWASP A05).
 *
 * Gambar selalu di-decode lalu di-encode ulang menjadi WebP baru: metadata
 * EXIF (termasuk lokasi GPS) terbuang, dan payload polyglot yang
 * disisipkan ke berkas asli ikut hilang. Nama berkas berupa UUID, jadi nama
 * asli dari pengguna tidak pernah dipakai sebagai path.
 *
 * Validasi tipe dan ukuran tetap dilakukan di FormRequest (lihat imageRules()).
 */
class SecureUploadService
{
    public const MAX_WIDTH = 1920;

    public const QUALITY = 82;

    /** Bucket publik: hanya gambar di sini yang masuk pustaka media. */
    public const PUBLIC_DISK = 's3';

    /**
     * Folder yang tidak masuk pustaka: logo identitas situs bukan bahan isi artikel, dan berkas
     * lamanya tetap dihapus saat logo diganti.
     */
    private const UNLISTED_FOLDERS = [SiteLogo::DIRECTORY];

    private ImageManager $images;

    public function __construct()
    {
        $this->images = new ImageManager(GdDriver::class);
    }

    /**
     * Aturan validasi standar untuk unggahan gambar.
     *
     * @return list<mixed>
     */
    public static function imageRules(): array
    {
        return [
            'image',
            'mimes:jpg,jpeg,png,webp',
            'max:5120',
            'dimensions:min_width=200,min_height=200,max_width=8000,max_height=8000',
        ];
    }

    /**
     * @param  string  $directory  Folder tujuan, mis. "articles" (huruf kecil, angka, tanda hubung)
     * @param  string  $attribute  Nama field untuk pesan error validasi
     * @param  int  $maxWidth  Lebar maksimum hasil (gambar tidak pernah diperbesar)
     * @return string Path objek di disk
     */
    public function storeImage(
        UploadedFile $file,
        string $directory,
        string $disk = 's3',
        string $attribute = 'image',
        int $maxWidth = self::MAX_WIDTH,
    ): string {
        if (! preg_match('/^[a-z0-9-]+$/', $directory)) {
            throw new InvalidArgumentException("Direktori unggahan tidak valid: {$directory}");
        }

        try {
            $image = $this->images->decodePath((string) $file->getRealPath())
                ->orient()
                ->scaleDown(width: $maxWidth);
            $width = $image->width();
            $height = $image->height();
            $encoded = $image->encode(new WebpEncoder(quality: self::QUALITY, strip: true));
        } catch (Throwable $e) {
            report($e);

            throw ValidationException::withMessages([
                $attribute => 'Berkas gambar tidak dapat diproses. Unggah gambar JPG, PNG, atau WebP yang valid.',
            ]);
        }

        $path = $directory.'/'.now()->format('Y/m').'/'.Str::uuid().'.webp';

        // Server S3 yang tidak menjawab (mis. 502 dari proxy atau WAF) harus menjadi pesan di form,
        // bukan halaman 500: pengguna bisa mencoba lagi atau melapor ke administrator.
        try {
            $stored = Storage::disk($disk)->put($path, $encoded->toString(), [
                'ContentType' => 'image/webp',
                'CacheControl' => 'public, max-age=31536000, immutable',
            ]);
        } catch (Throwable $e) {
            report($e);
            $stored = false;
        }

        if ($stored === false) {
            throw ValidationException::withMessages([
                $attribute => 'Gambar tidak dapat disimpan ke penyimpanan berkas (server S3 tidak menjawab). Coba lagi sebentar lagi; bila terus berulang, hubungi administrator.',
            ]);
        }

        if ($disk === self::PUBLIC_DISK && ! in_array($directory, self::UNLISTED_FOLDERS, true)) {
            $this->addToLibrary($path, $directory, $file, strlen($encoded->toString()), $width, $height);
        }

        return $path;
    }

    /**
     * Menghapus berkas hasil unggahan, kecuali yang tercatat di pustaka media: berkas itu bisa dipakai
     * di tempat lain dan baru boleh dihapus dari halaman Media (setelah dicek pemakaiannya).
     */
    public function delete(?string $path, string $disk = 's3'): void
    {
        if (! $path) {
            return;
        }

        if ($disk === self::PUBLIC_DISK && Media::query()->where('path', $path)->exists()) {
            return;
        }

        Storage::disk($disk)->delete($path);
    }

    /**
     * Gagal mencatat tidak boleh menggagalkan unggahan yang sudah tersimpan; berkasnya tetap
     * dipakai pemanggil dan bisa diimpor belakangan lewat `php artisan media:import`.
     */
    private function addToLibrary(string $path, string $folder, UploadedFile $file, int $size, int $width, int $height): void
    {
        rescue(fn () => Media::query()->create([
            'path' => $path,
            'folder' => $folder,
            'name' => self::displayName($file->getClientOriginalName()),
            'size' => $size,
            'width' => $width,
            'height' => $height,
            'uploaded_by' => auth()->id(),
        ]));
    }

    /**
     * Nama berkas asli tanpa ekstensi dan karakter kontrol, untuk ditampilkan saja (bukan untuk path).
     */
    public static function displayName(string $fileName): ?string
    {
        $name = pathinfo($fileName, PATHINFO_FILENAME);
        $name = trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $name));

        return $name === '' ? null : Str::limit($name, 120, '');
    }
}
