<?php

namespace App\Services\SatuData;

use Carbon\CarbonImmutable;

/**
 * Dataset Satu Data ternormalisasi. Semua teks sudah berupa teks polos dan
 * url dirakit server dari slug yang sudah divalidasi, bukan diambil dari CKAN.
 */
final readonly class DatasetItem
{
    /**
     * @param  list<string>  $formats
     */
    public function __construct(
        public string $id,
        public string $title,
        public ?string $description,
        public string $organizationTitle,
        public array $formats,
        public int $resourceCount,
        public ?CarbonImmutable $updatedAt,
        public string $url,
    ) {}

    /**
     * @param  array{id: string, title: string, description: ?string, organization_title: string, formats: list<string>, resource_count: int, updated_at: ?string, url: string}  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            title: $data['title'],
            description: $data['description'],
            organizationTitle: $data['organization_title'],
            formats: $data['formats'],
            resourceCount: $data['resource_count'],
            updatedAt: $data['updated_at'] !== null ? CarbonImmutable::parse($data['updated_at']) : null,
            url: $data['url'],
        );
    }

    /**
     * @return array{id: string, title: string, description: ?string, organization_title: string, formats: list<string>, resource_count: int, updated_at: ?string, url: string}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'organization_title' => $this->organizationTitle,
            'formats' => $this->formats,
            'resource_count' => $this->resourceCount,
            'updated_at' => $this->updatedAt?->toIso8601String(),
            'url' => $this->url,
        ];
    }
}
