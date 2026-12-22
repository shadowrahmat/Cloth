<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\MediaFile;
use App\Support\MediaUsage;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

class MediaController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = MediaFile::query();

        // folder: a folder name, "_none" = not in any folder, empty = everything
        $folder = $request->input('folder');
        if ($folder === '_none') {
            $query->whereNull('folder');
        } elseif ($folder) {
            $query->where('folder', $folder);
        }

        match ($request->input('sort')) {
            'oldest' => $query->oldest(),
            'largest' => $query->orderByDesc('size'),
            'name' => $query->orderBy('name'),
            default => $query->latest(),
        };

        // Files nothing refers to any more (safe to delete to free space)
        if ($request->boolean('unused')) {
            $haystack = MediaUsage::haystack();
            $unusedIds = MediaFile::get(['id', 'file_name'])
                ->reject(fn ($m) => str_contains($haystack, $m->file_name))
                ->pluck('id');
            $query->whereIn('id', $unusedIds);
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('file_name', 'like', "%{$search}%")
                  ->orWhere('alt_text', 'like', "%{$search}%");
            });
        }

        if ($type = $request->input('type')) {
            if ($type === 'image') {
                $query->where('mime_type', 'like', 'image/%');
            } elseif ($type === 'document') {
                $query->where('mime_type', 'not like', 'image/%');
            }
        }

        $perPage = max(1, min(200, (int) $request->input('per_page', 24)));
        $files = $query->with('uploader:id,name')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $files->items(),
            'meta' => [
                'current_page' => $files->currentPage(),
                'last_page' => $files->lastPage(),
                'per_page' => $files->perPage(),
                'total' => $files->total(),
            ],
            'folders' => MediaFile::whereNotNull('folder')->selectRaw('folder, count(*) as count')->groupBy('folder')->orderBy('folder')->get(),
            'summary' => [
                'count' => MediaFile::count(),
                'size' => (int) MediaFile::sum('size'),
                'no_folder' => MediaFile::whereNull('folder')->count(),
            ],
        ]);
    }

    /**
     * Uploads land in the public /storage folder on the same origin as the admin
     * panel, so only inert file types are accepted. SVG, HTML and PHP are refused:
     * they could run script in the admin's browser or on the server.
     */
    private const ALLOWED_EXTENSIONS = 'jpg,jpeg,png,webp,gif,avif,pdf,doc,docx';

    private const MAX_KB = 20480; // 20 MB, matches the server's upload_max_filesize

    public function upload(Request $request): JsonResponse
    {
        $rule = ['file', 'max:' . self::MAX_KB, 'mimes:' . self::ALLOWED_EXTENSIONS, 'extensions:' . self::ALLOWED_EXTENSIONS];
        $messages = [
            '*.mimes' => 'শুধু ছবি (JPG, PNG, WebP, GIF, AVIF), PDF বা Word ফাইল আপলোড করা যাবে।',
            '*.extensions' => 'শুধু ছবি (JPG, PNG, WebP, GIF, AVIF), PDF বা Word ফাইল আপলোড করা যাবে।',
            '*.max' => 'ফাইল ২০ MB-এর বেশি হতে পারবে না।',
        ];

        // Check for multiple files
        $multipleFiles = $request->file('files');
        if (!$multipleFiles && is_array($request->file('file'))) {
            $multipleFiles = $request->file('file');
        }

        if ($multipleFiles && is_array($multipleFiles)) {
            $key = $request->file('files') ? 'files' : 'file';
            $request->validate([
                $key => 'required|array|max:50',
                "{$key}.*" => $rule,
            ], [
                "{$key}.*.mimes" => $messages['*.mimes'],
                "{$key}.*.extensions" => $messages['*.extensions'],
                "{$key}.*.max" => $messages['*.max'],
            ]);

            $created = [];
            foreach ($multipleFiles as $file) {
                if (!$file || !$file->isValid()) continue;

                $created[] = $this->storeFile($request, $file, pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
            }

            ActivityLog::create([
                'user_id' => $request->user()?->id,
                'action' => 'upload_media_bulk',
                'model_type' => MediaFile::class,
                'model_id' => null,
                'description' => 'Uploaded ' . count($created) . ' media files',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return response()->json([
                'success' => true,
                'message' => count($created) . ' media files uploaded successfully',
                'data' => $created,
            ], 201);
        }

        $request->validate([
            'file' => array_merge(['required'], $rule),
            'alt_text' => 'nullable|string|max:255',
        ], [
            'file.mimes' => $messages['*.mimes'],
            'file.extensions' => $messages['*.extensions'],
            'file.max' => $messages['*.max'],
        ]);

        $file = $request->file('file');
        $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $media = $this->storeFile($request, $file, $request->input('alt_text', $originalName));

        ActivityLog::create([
            'user_id' => $request->user()?->id,
            'action' => 'upload_media',
            'model_type' => MediaFile::class,
            'model_id' => $media->id,
            'description' => "Uploaded media file '{$media->file_name}'",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Media file uploaded successfully',
            'data' => $media,
        ], 201);
    }

    /** Photos wider/taller than this are scaled down on upload: phone photos are often 4000px+ and 5–10 MB. */
    private const MAX_DIMENSION = 2000;

    /** Save a validated upload under uploads/ with a safe name and an extension taken from its real content. */
    private function storeFile(Request $request, \Illuminate\Http\UploadedFile $file, string $altText): MediaFile
    {
        $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension());
        $slug = Str::slug($originalName) ?: 'file';
        $fileName = $slug . '-' . time() . '-' . Str::random(4) . '.' . $extension;

        $path = $file->storeAs('uploads', $fileName, 'public');
        $fullPath = Storage::disk('public')->path($path);
        [$width, $height] = $this->shrinkIfLarge($fullPath, $extension);

        return MediaFile::create([
            'name' => $originalName,
            'file_name' => $fileName,
            'disk' => 'public',
            'path' => $path,
            'folder' => $this->folderName($request->input('folder')),
            'mime_type' => $file->getMimeType(),
            'size' => filesize($fullPath) ?: $file->getSize(),
            'width' => $width,
            'height' => $height,
            'alt_text' => $altText,
            'uploaded_by' => $request->user()?->id,
        ]);
    }

    /** Scale big JPEG/PNG/WebP photos down in place; returns the final [width, height] (null for non-images). */
    private function shrinkIfLarge(string $fullPath, string $extension): array
    {
        if (! in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $size = @getimagesize($fullPath);
            return $size ? [$size[0], $size[1]] : [null, null];
        }

        try {
            $image = (new ImageManager(new Driver()))->decodePath($fullPath);
            if (max($image->width(), $image->height()) > self::MAX_DIMENSION) {
                $image->width() >= $image->height()
                    ? $image->scaleDown(width: self::MAX_DIMENSION)
                    : $image->scaleDown(height: self::MAX_DIMENSION);
                $encoder = match ($extension) {
                    'png' => new \Intervention\Image\Encoders\PngEncoder(),
                    'webp' => new \Intervention\Image\Encoders\WebpEncoder(quality: 82),
                    default => new \Intervention\Image\Encoders\JpegEncoder(quality: 82),
                };
                $image->encode($encoder)->save($fullPath);
            }
            return [$image->width(), $image->height()];
        } catch (\Throwable $e) {
            report($e); // keep the original file if it cannot be processed
            $size = @getimagesize($fullPath);
            return $size ? [$size[0], $size[1]] : [null, null];
        }
    }

    /** Folder names: trimmed, up to 100 characters, empty = no folder. */
    private function folderName(mixed $value): ?string
    {
        $name = trim(strip_tags((string) $value));
        return $name === '' || $name === '_none' ? null : Str::limit($name, 100, '');
    }

    /** Rename, change alt text or move to a folder. */
    public function update(Request $request, int $id): JsonResponse
    {
        $media = MediaFile::findOrFail($id);
        $data = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'alt_text' => 'nullable|string|max:255',
            'folder' => 'nullable|string|max:100',
        ]);
        if (array_key_exists('folder', $data)) {
            $data['folder'] = $this->folderName($data['folder']);
        }
        $media->update($data);

        return response()->json(['success' => true, 'message' => 'Media file updated', 'data' => $media->fresh('uploader:id,name')]);
    }

    /** Where the file is used, so nobody deletes an image a product still needs. */
    public function usage(int $id): JsonResponse
    {
        $media = MediaFile::findOrFail($id);

        return response()->json(['success' => true, 'data' => MediaUsage::find($media->file_name)]);
    }

    /** Move many files to a folder, or delete many (files still in use are skipped unless force=1). */
    public function bulk(Request $request): JsonResponse
    {
        $data = $request->validate([
            'action' => 'required|in:move,delete',
            'ids' => 'required|array|min:1|max:500',
            'ids.*' => 'integer',
            'folder' => 'nullable|string|max:100',
            'force' => 'nullable|boolean',
        ]);
        $files = MediaFile::whereIn('id', $data['ids'])->get();

        if ($data['action'] === 'move') {
            MediaFile::whereIn('id', $files->pluck('id'))->update(['folder' => $this->folderName($data['folder'] ?? null)]);
            return response()->json(['success' => true, 'moved' => $files->count()]);
        }

        $haystack = empty($data['force']) ? MediaUsage::haystack() : '';
        $deleted = 0;
        $skipped = [];
        foreach ($files as $media) {
            if ($haystack !== '' && str_contains($haystack, $media->file_name)) {
                $skipped[] = $media->name;
                continue;
            }
            $this->deleteFile($media);
            $deleted++;
        }

        ActivityLog::create([
            'user_id' => $request->user()?->id,
            'action' => 'delete_media',
            'model_type' => MediaFile::class,
            'description' => "Deleted {$deleted} media files" . ($skipped ? ' (' . count($skipped) . ' in use, kept)' : ''),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json(['success' => true, 'deleted' => $deleted, 'skipped' => $skipped]);
    }

    private function deleteFile(MediaFile $media): void
    {
        if (Storage::disk($media->disk)->exists($media->path)) {
            Storage::disk($media->disk)->delete($media->path);
        }
        $media->delete();
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $media = MediaFile::find($id);
        if (!$media) {
            return response()->json(['success' => false, 'message' => 'File not found'], 404);
        }

        // A file that is still shown somewhere is only deleted when the admin confirms (force=1).
        if (! $request->boolean('force') && ($uses = MediaUsage::find($media->file_name))) {
            return response()->json([
                'success' => false,
                'message' => 'এই ছবিটা এখনো ব্যবহার হচ্ছে। মুছলে ওই জায়গায় ছবি ভেঙে যাবে।',
                'in_use' => $uses,
            ], 409);
        }

        $this->deleteFile($media);

        ActivityLog::create([
            'user_id' => $request->user()?->id,
            'action' => 'delete_media',
            'model_type' => MediaFile::class,
            'model_id' => $id,
            'description' => "Deleted media file #{$id}",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Media file deleted',
        ]);
    }

    public function optimize(Request $request, int $id): JsonResponse
    {
        $media = MediaFile::find($id);
        if (!$media) {
            return response()->json(['success' => false, 'message' => 'Media file not found'], 404);
        }

        if (!str_starts_with($media->mime_type, 'image/')) {
            return response()->json(['success' => false, 'message' => 'File is not an image'], 422);
        }

        $fullPath = Storage::disk($media->disk)->path($media->path);
        if (!file_exists($fullPath)) {
            return response()->json(['success' => false, 'message' => 'Image file not found on disk'], 404);
        }

        try {
            $manager = new ImageManager(new Driver());
            $image = $manager->decodePath($fullPath);

            $width = (int) $request->input('width', 1200);
            if ($width > 0 && $width < $image->width()) {
                $image->scale(width: $width);
            }

            $webpName = pathinfo($media->file_name, PATHINFO_FILENAME) . '-opt.webp';
            $webpRelativePath = 'uploads/optimized/' . $webpName;
            $webpFullPath = Storage::disk($media->disk)->path($webpRelativePath);

            if (!file_exists(dirname($webpFullPath))) {
                mkdir(dirname($webpFullPath), 0755, true);
            }

            $image->encode(new \Intervention\Image\Encoders\WebpEncoder(quality: 85))->save($webpFullPath);

            return response()->json([
                'success' => true,
                'message' => 'Image optimized successfully to WebP',
                'data' => [
                    'original_url' => $media->url,
                    'optimized_url' => Storage::disk($media->disk)->url($webpRelativePath),
                    'optimized_path' => $webpRelativePath,
                    'format' => 'webp',
                ],
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Optimization failed: ' . $e->getMessage(),
            ], 500);
        }
    }
}
