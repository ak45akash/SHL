<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'homepage_section_id', 'media_type', 'image_path', 'video_path', 'poster_path',
    'title', 'description', 'cta_label', 'cta_url', 'alt', 'sort', 'is_active',
])]
class HomepageSlide extends Model
{
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(HomepageSection::class, 'homepage_section_id');
    }
}
