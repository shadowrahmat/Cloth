<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\BlogPost;
use App\Models\ContentRevision;
use App\Models\HomepageSection;
use App\Models\Page;
use App\Support\SiteConfig;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Earlier versions of CMS content.
 * Keys: homepage, appearance, page:{id}, blog:{id}.
 * The homepage and site customize are restored into the draft (preview,
 * then publish); pages and blog posts are restored directly.
 */
class RevisionController extends Controller
{
    private const KEY_RULE = '/^(homepage|appearance|page:\d+|blog:\d+)$/';

    public function index(Request $request): JsonResponse
    {
        $key = (string) $request->query('key');
        abort_unless(preg_match(self::KEY_RULE, $key), 422, 'Unknown content');

        $revs = ContentRevision::with('user:id,name')->where('key', $key)->latest('id')->limit(ContentRevision::KEEP)
            ->get(['id', 'key', 'label', 'user_id', 'created_at']);

        return response()->json(['success' => true, 'data' => $revs]);
    }

    public function show(int $id): JsonResponse
    {
        return response()->json(['success' => true, 'data' => ContentRevision::with('user:id,name')->findOrFail($id)]);
    }

    public function restore(Request $request, int $id): JsonResponse
    {
        $rev = ContentRevision::findOrFail($id);
        $data = (array) $rev->data;
        [$kind, $modelId] = array_pad(explode(':', $rev->key, 2), 2, null);

        switch ($kind) {
            case 'homepage':
                // every section back as a draft; sections added later are left as they are
                foreach ($data as $s) {
                    if ($section = HomepageSection::find($s['id'] ?? 0)) {
                        $section->update([
                            'draft' => array_intersect_key($s, array_flip(['content', 'is_active', 'starts_at', 'ends_at'])),
                            'display_order' => $s['display_order'] ?? $section->display_order,
                        ]);
                    }
                }
                $message = 'আগের ভার্সন ড্রাফটে আনা হয়েছে — প্রিভিউ দেখে “প্রকাশ করুন” চাপুন।';
                break;

            case 'appearance':
                SiteConfig::saveDraft($data);
                $message = 'আগের ভার্সন ড্রাফটে আনা হয়েছে — প্রিভিউ দেখে “প্রকাশ করুন” চাপুন।';
                break;

            case 'page':
                Page::findOrFail($modelId)->update($data);
                $message = 'পেজ আগের ভার্সনে ফেরানো হয়েছে।';
                break;

            case 'blog':
                BlogPost::findOrFail($modelId)->update($data);
                $message = 'পোস্ট আগের ভার্সনে ফেরানো হয়েছে।';
                break;

            default:
                abort(422, 'Unknown content');
        }

        ActivityLog::create([
            'user_id' => $request->user()?->id,
            'action' => 'restore_revision',
            'model_type' => ContentRevision::class,
            'model_id' => $rev->id,
            'description' => "Restored {$rev->key} to the version from {$rev->created_at}",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json(['success' => true, 'message' => $message]);
    }
}
