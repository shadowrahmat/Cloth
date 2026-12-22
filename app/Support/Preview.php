<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Short-lived tokens that let an admin see unpublished drafts on the real
 * storefront (inside the builder's preview frame). Visitors never send one,
 * so they always see the published site.
 */
class Preview
{
    private const TTL_MINUTES = 120;

    public static function issue(int $userId): string
    {
        $token = Str::random(40);
        Cache::put("preview-token:{$token}", $userId, now()->addMinutes(self::TTL_MINUTES));

        return $token;
    }

    /** Token from the X-Preview-Token header or ?preview= (first page load). */
    public static function active(?Request $request = null): bool
    {
        $request ??= request();
        $token = (string) ($request->header('X-Preview-Token') ?: $request->query('preview', ''));

        return $token !== '' && strlen($token) === 40 && Cache::has("preview-token:{$token}");
    }
}
