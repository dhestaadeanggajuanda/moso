<?php

namespace App\Services\Jdih;

/**
 * Produk hukum JDIH ternormalisasi. Semua teks sudah berupa teks polos dan
 * url dirakit server dari ID numerik yang sudah divalidasi.
 */
final readonly class LegalDocumentItem
{
    public function __construct(
        public string $id,
        public string $title,
        public ?string $jenis,
        public ?string $nomor,
        public ?int $tahun,
        public ?string $status,
        /** Tanggal penetapan (Y-m-d), tanpa jam. */
        public ?string $enactedAt,
        public string $url,
    ) {}

    /**
     * @param  array{id: string, title: string, jenis: ?string, nomor: ?string, tahun: ?int, status: ?string, enacted_at: ?string, url: string}  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            title: $data['title'],
            jenis: $data['jenis'],
            nomor: $data['nomor'],
            tahun: $data['tahun'],
            status: $data['status'],
            enactedAt: $data['enacted_at'],
            url: $data['url'],
        );
    }

    /**
     * @return array{id: string, title: string, jenis: ?string, nomor: ?string, tahun: ?int, status: ?string, enacted_at: ?string, url: string}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'jenis' => $this->jenis,
            'nomor' => $this->nomor,
            'tahun' => $this->tahun,
            'status' => $this->status,
            'enacted_at' => $this->enactedAt,
            'url' => $this->url,
        ];
    }
}
