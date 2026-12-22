<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\HasContentBlocks;
use App\Models\Concerns\HasRevisions;
use Illuminate\Support\Str;

class Page extends Model
{
    use HasFactory, HasContentBlocks, HasRevisions;

    public const REVISION_PREFIX = 'page';
    public const REVISION_FIELDS = ['title', 'slug', 'content', 'blocks', 'template', 'is_active', 'seo_title', 'seo_description'];

    protected $fillable = [
        'title',
        'slug',
        'content',
        'blocks',
        'template',
        'is_active',
        'seo_title',
        'seo_description',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function ($page) {
            if (empty($page->slug)) {
                $page->slug = Str::slug($page->title);
            }
        });
    }
}
