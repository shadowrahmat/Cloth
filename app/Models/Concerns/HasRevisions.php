<?php

namespace App\Models\Concerns;

use App\Models\ContentRevision;

/**
 * Keeps a version of the content fields every time the model is saved, so an
 * earlier version can be restored from the admin. The model defines
 * REVISION_PREFIX (e.g. 'page') and REVISION_FIELDS.
 */
trait HasRevisions
{
    public static function bootHasRevisions(): void
    {
        // before the first change to an older record, keep how it looked
        static::updating(function ($model) {
            if (! ContentRevision::where('key', $model->revisionKey())->exists()) {
                $original = [];
                foreach (static::REVISION_FIELDS as $f) {
                    $original[$f] = $model->getRawOriginal($f);
                }
                ContentRevision::record($model->revisionKey(), self::decodeRevisionValues($original, $model), null, 'শুরুর অবস্থা');
            }
        });

        static::saved(function ($model) {
            if ($model->wasRecentlyCreated || $model->wasChanged(static::REVISION_FIELDS)) {
                // re-read so database defaults (e.g. template) are part of the version
                $source = $model->wasRecentlyCreated ? ($model->fresh() ?? $model) : $model;
                ContentRevision::record($model->revisionKey(), $source->revisionData(), auth()->id(), $model->wasRecentlyCreated ? 'তৈরি' : 'সেভ');
            }
        });

        static::deleted(function ($model) {
            ContentRevision::where('key', $model->revisionKey())->delete();
        });
    }

    public function revisionKey(): string
    {
        return static::REVISION_PREFIX . ':' . $this->getKey();
    }

    public function revisionData(): array
    {
        $data = [];
        foreach (static::REVISION_FIELDS as $f) {
            $v = $this->getAttribute($f);
            $data[$f] = $v instanceof \DateTimeInterface ? $v->format(DATE_ATOM) : $v;
        }

        return $data;
    }

    /** Raw originals come from the database as strings; JSON columns are decoded to match revisionData(). */
    private static function decodeRevisionValues(array $raw, $model): array
    {
        foreach ($raw as $f => $v) {
            if (is_string($v) && in_array($model->getCasts()[$f] ?? null, ['array', 'json'], true)) {
                $raw[$f] = json_decode($v, true);
            }
        }

        return $raw;
    }
}
