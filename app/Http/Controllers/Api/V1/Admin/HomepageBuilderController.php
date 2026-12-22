<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\HomepageSection;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HomepageBuilderController extends Controller
{
    public function index(): JsonResponse
    {
        $sections = HomepageSection::orderBy('display_order')->get();

        return response()->json([
            'success' => true,
            'data' => $sections,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => 'required|string',
            'title' => 'required|string|max:255',
            'subtitle' => 'nullable|string',
            'content' => 'nullable|array',
            'display_order' => 'nullable|integer',
            'is_active' => 'nullable|boolean',
        ]);

        if (!isset($validated['display_order'])) {
            $maxOrder = HomepageSection::max('display_order') ?? 0;
            $validated['display_order'] = $maxOrder + 1;
        }

        $section = HomepageSection::create($validated);

        ActivityLog::create([
            'user_id' => $request->user()?->id,
            'action' => 'create_homepage_section',
            'model_type' => HomepageSection::class,
            'model_id' => $section->id,
            'description' => "Added section '{$section->title}' ({$section->type})",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Homepage section added',
            'data' => $section,
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $section = HomepageSection::find($id);
        if (!$section) {
            return response()->json(['success' => false, 'message' => 'Section not found'], 404);
        }

        $validated = $request->validate([
            'title' => 'nullable|string|max:255',
            'subtitle' => 'nullable|string',
            'content' => 'nullable|array',
            'display_order' => 'nullable|integer',
            'is_active' => 'nullable|boolean',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date|after:starts_at',
            'draft' => 'nullable|boolean',
        ], ['ends_at.after' => 'শেষের সময় শুরুর সময়ের পরে হতে হবে।']);

        foreach (['starts_at', 'ends_at'] as $f) {
            if (array_key_exists($f, $validated)) {
                $validated[$f] = \App\Support\Schedule::parse($validated[$f])?->toIso8601String();
            }
        }

        if ($request->boolean('draft')) {
            // keep it unpublished: the live site is unchanged until "প্রকাশ করুন"
            $draft = array_intersect_key($validated, array_flip(['content', 'is_active', 'starts_at', 'ends_at']));
            $section->update(['draft' => array_merge((array) $section->draft, $draft)]);
        } else {
            unset($validated['draft']);
            $section->update($validated);
        }

        ActivityLog::create([
            'user_id' => $request->user()?->id,
            'action' => 'update_homepage_section',
            'model_type' => HomepageSection::class,
            'model_id' => $section->id,
            'description' => "Updated section '{$section->title}'",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Homepage section updated',
            'data' => $section,
        ]);
    }

    /** Make every draft live and keep a version of the result. */
    public function publish(Request $request): JsonResponse
    {
        if (! \App\Models\ContentRevision::where('key', 'homepage')->exists()) {
            \App\Models\ContentRevision::record('homepage', self::snapshotAll(), null, 'শুরুর অবস্থা');
        }

        $changed = HomepageSection::whereNotNull('draft')->get();
        foreach ($changed as $section) {
            $section->withDraftApplied();
            $section->draft = null;
            $section->save();
        }

        \App\Models\ContentRevision::record('homepage', self::snapshotAll(), $request->user()?->id, 'প্রকাশ: ' . $changed->count() . 'টি সেকশন');

        ActivityLog::create([
            'user_id' => $request->user()?->id,
            'action' => 'publish_homepage',
            'model_type' => HomepageSection::class,
            'description' => "Published homepage changes ({$changed->count()} sections)",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json(['success' => true, 'published' => $changed->count(), 'data' => HomepageSection::orderBy('display_order')->get()]);
    }

    /** Throw away every unpublished draft. */
    public function discard(): JsonResponse
    {
        $n = HomepageSection::whereNotNull('draft')->update(['draft' => null]);

        return response()->json(['success' => true, 'discarded' => $n, 'data' => HomepageSection::orderBy('display_order')->get()]);
    }

    /** Short-lived token for the preview frame (shows drafts on the real storefront). */
    public function previewToken(Request $request): JsonResponse
    {
        return response()->json(['success' => true, 'token' => \App\Support\Preview::issue((int) $request->user()->id)]);
    }

    public static function snapshotAll(): array
    {
        return HomepageSection::orderBy('display_order')->get()->map->snapshot()->values()->all();
    }

    public function reorder(Request $request): JsonResponse
    {
        $request->validate([
            'order' => 'required|array', // array of { id, display_order }
        ]);

        foreach ($request->order as $item) {
            HomepageSection::where('id', $item['id'])->update(['display_order' => $item['display_order']]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Homepage layout reordered successfully',
            'data' => HomepageSection::orderBy('display_order')->get(),
        ]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $section = HomepageSection::find($id);
        if (!$section) {
            return response()->json(['success' => false, 'message' => 'Section not found'], 404);
        }

        $section->delete();

        return response()->json([
            'success' => true,
            'message' => 'Section deleted',
        ]);
    }
}
