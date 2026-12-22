<?php

namespace App\Models\Concerns;

use App\Support\ContentBlocks;

/**
 * For models with `content` (plain text) and `blocks` (JSON) columns.
 *
 * Writing blocks always sanitizes them and refreshes `content`; reading blocks
 * falls back to converting the old text, so every page has blocks to show.
 */
trait HasContentBlocks
{
    public function getBlocksAttribute($value): array
    {
        $blocks = is_array($value) ? $value : json_decode((string) $value, true);
        if (is_array($blocks) && $blocks !== []) {
            return $blocks;
        }

        return ContentBlocks::fromText($this->attributes['content'] ?? '');
    }

    public function setBlocksAttribute($value): void
    {
        $blocks = ContentBlocks::sanitize(is_array($value) ? $value : (json_decode((string) $value, true) ?: []));
        $this->attributes['blocks'] = json_encode($blocks, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $this->attributes['content'] = ContentBlocks::toText($blocks);
    }
}
