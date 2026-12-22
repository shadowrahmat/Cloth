<?php

namespace App\Models;

use App\Support\Schedule;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HomepageSection extends Model
{
    use HasFactory;

    protected $fillable = [
        'type',
        'title',
        'subtitle',
        'content',
        'draft',
        'display_order',
        'is_active',
        'starts_at',
        'ends_at',
    ];

    protected $casts = [
        'content' => 'array',
        'draft' => 'array',
        'display_order' => 'integer',
        'is_active' => 'boolean',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    /** The published state, as saved in a revision. */
    public function snapshot(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'title' => $this->title,
            'content' => $this->content,
            'is_active' => (bool) $this->is_active,
            'display_order' => (int) $this->display_order,
            'starts_at' => $this->starts_at?->toIso8601String(),
            'ends_at' => $this->ends_at?->toIso8601String(),
        ];
    }

    /** Copy the unpublished draft over the live fields (in memory, for previews). */
    public function withDraftApplied(): static
    {
        foreach ((array) $this->draft as $field => $value) {
            if (in_array($field, ['content', 'is_active', 'starts_at', 'ends_at'], true)) {
                $this->setAttribute($field, $value);
            }
        }

        return $this;
    }

    public function isLive(): bool
    {
        return $this->is_active && Schedule::isLive($this->starts_at, $this->ends_at);
    }
}
