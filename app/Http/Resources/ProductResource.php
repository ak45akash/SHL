<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'sku' => $this->sku,
            'jewellery_type' => $this->jewellery_type,
            'summary' => $this->summary,
            'description' => $this->description,
            'metal' => $this->metal?->name,
            'purity' => $this->purity?->name,
            'gross_weight' => $this->gross_weight,
            'net_weight' => $this->net_weight,
            'size' => $this->size,
            'stock_status' => $this->stock_status,
            'price' => $this->cached_price,
            'currency' => \App\Support\Settings::get('currency_code', 'INR'),
            'category' => $this->category ? ['slug' => $this->category->slug, 'name' => $this->category->name] : null,
            'media' => $this->whenLoaded('media', fn () => $this->media->map(fn ($media) => [
                'type' => $media->type,
                'url' => $media->url(),
                'alt' => $media->alt,
            ])),
            'diamonds' => $this->whenLoaded('diamondSpecs', fn () => $this->diamondSpecs->map->only(['shape', 'carat', 'color', 'clarity', 'cut', 'count', 'certification'])),
            'gemstones' => $this->whenLoaded('gemstoneSpecs', fn () => $this->gemstoneSpecs->map->only(['stone_type', 'shape', 'carat', 'count'])),
        ];
    }
}
