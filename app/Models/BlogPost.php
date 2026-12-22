<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\HasContentBlocks;
use App\Models\Concerns\HasRevisions;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BlogPost extends Model
{
    use HasFactory, HasContentBlocks, HasRevisions;

    public const REVISION_PREFIX = 'blog';
    public const REVISION_FIELDS = ['title', 'slug', 'category_id', 'featured_image', 'excerpt', 'content', 'blocks', 'status', 'published_at', 'seo_title', 'seo_description'];

    protected $guarded = [];

    protected $casts = [
        'published_at' => 'datetime',
        'views_count' => 'integer',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(BlogCategory::class, 'category_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }
}
