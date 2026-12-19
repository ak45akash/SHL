<?php

namespace App\Models;

use App\Support\Media;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'category_id', 'name', 'slug', 'sku', 'jewellery_type', 'summary', 'description', 'staff_notes',
    'metal_id', 'purity_option_id', 'gross_weight', 'net_weight', 'size', 'dimensions',
    'price_mode', 'manual_price', 'price_set_by', 'price_set_at',
    'making_type', 'making_value', 'wastage_type', 'wastage_value', 'additional_charges', 'cached_price',
    'stock_status', 'track_inventory', 'quantity', 'reserved_quantity',
    'is_active', 'is_featured', 'is_new', 'delivery_note', 'customization_schema', 'meta_title', 'meta_description',
])]
class Product extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'gross_weight' => 'decimal:3',
            'net_weight' => 'decimal:3',
            'manual_price' => 'decimal:2',
            'making_value' => 'decimal:4',
            'wastage_value' => 'decimal:4',
            'additional_charges' => 'decimal:2',
            'cached_price' => 'decimal:2',
            'track_inventory' => 'boolean',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'is_new' => 'boolean',
            'customization_schema' => 'array',
            'price_set_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function metal(): BelongsTo
    {
        return $this->belongsTo(Metal::class);
    }

    public function purity(): BelongsTo
    {
        return $this->belongsTo(PurityOption::class, 'purity_option_id');
    }

    public function collections(): BelongsToMany
    {
        return $this->belongsToMany(Collection::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function media(): HasMany
    {
        return $this->hasMany(ProductMedia::class)->orderBy('sort');
    }

    public function cadFiles(): HasMany
    {
        return $this->hasMany(ProductCadFile::class);
    }

    public function diamondSpecs(): HasMany
    {
        return $this->hasMany(DiamondSpec::class);
    }

    public function gemstoneSpecs(): HasMany
    {
        return $this->hasMany(GemstoneSpec::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function coverUrl(): ?string
    {
        $image = $this->media->where('type', 'image')->sortBy([
            fn ($media) => $media->is_cover ? 0 : 1,
            fn ($media) => $media->sort,
        ])->first();

        return Media::url($image?->path);
    }
}
