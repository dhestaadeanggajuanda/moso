<?php

namespace App\Http\Resources;

use App\Models\Menu;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Item menu publik beserta sub-menunya (rekursif).
 *
 * @mixin Menu
 */
class MenuResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'label' => $this->label,
            'href' => $this->href,
            'open_in_new_tab' => $this->open_in_new_tab,
            // Array biasa, bukan self::collection(): koleksi resource yang disisipkan di props Inertia
            // terbungkus {"data": [...]}, sehingga tema tidak menemukan sub-menunya dan dropdown tidak tampil.
            'children' => $this->relationLoaded('children')
                ? $this->children->map(fn (Menu $child): array => (new self($child))->resolve($request))->values()->all()
                : [],
        ];
    }
}
