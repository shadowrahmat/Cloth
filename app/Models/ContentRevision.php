<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContentRevision extends Model
{
    public const UPDATED_AT = null;

    /** Versions kept per item; older ones are removed. */
    public const KEEP = 30;

    protected $fillable = ['key', 'data', 'label', 'user_id'];

    protected $casts = ['data' => 'array'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Store a version and drop the oldest beyond KEEP. Identical consecutive versions are skipped. */
    public static function record(string $key, array $data, ?int $userId, ?string $label = null): ?self
    {
        $last = static::where('key', $key)->latest('id')->first();
        if ($last && $last->data == $data) {
            return null;
        }

        $rev = static::create(['key' => $key, 'data' => $data, 'label' => $label, 'user_id' => $userId]);

        $keepIds = static::where('key', $key)->latest('id')->limit(self::KEEP)->pluck('id');
        static::where('key', $key)->whereNotIn('id', $keepIds)->delete();

        return $rev;
    }
}
