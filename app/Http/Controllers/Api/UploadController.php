<?php

/*
 * UploadController — receives the files that module 8 (levels 62–65) sends from Vue.
 * Flow: Vue builds FormData → axios POSTs it as multipart/form-data → a method below stores
 * the file on the "public" disk (storage/app/public/…) → JSON with the file's URL goes back.
 * The URL only opens in the browser after `php artisan storage:link` (public/storage → storage/app/public)
 * and with APP_URL matching the address you open the lab at (http://localhost:8000).
 *
 * These routes are open to guests like levels 1–44 (it's your own PC), but every upload is
 * size-limited and throttled in routes/api.php, and the demos can delete what they uploaded.
 * In a real app, uploads belong behind login (module 6) and a policy (level 51).
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UploadImageRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

class UploadController extends Controller
{
    // POST /api/uploads (level 62, reused by 63) → store one file, answer where it went.
    // One field only, so inline validation is fine here; level 64 shows the FormRequest version.
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:5120'], // max is in kilobytes: 5120 KB = 5 MB
        ]);

        $file = $request->file('file');

        // store() saves it under a random name (two "photo.jpg" uploads never overwrite each other)
        // and returns the path relative to the disk, e.g. "uploads/AbC123.jpg".
        $path = $file->store('uploads', 'public');

        return response()->json([
            'name' => $file->getClientOriginalName(),
            'path' => $path,
            'url' => Storage::disk('public')->url($path), // APP_URL + /storage/ + path
            'size' => $file->getSize(),
            'mime' => $file->getMimeType(),
        ], 201); // 201 = "Created"
    }

    // POST /api/uploads/validated (level 64) → UploadImageRequest has already checked
    // image + title + category before this runs; bad input never reaches here (422 instead).
    public function storeValidated(UploadImageRequest $request): JsonResponse
    {
        $file = $request->file('image');
        $path = $file->store('uploads/validated', 'public');

        return response()->json([
            'title' => $request->validated('title'),
            'category' => $request->validated('category'),
            'name' => $file->getClientOriginalName(),
            'path' => $path,
            'url' => Storage::disk('public')->url($path),
            'size' => $file->getSize(),
        ], 201);
    }

    // POST /api/uploads/thumbnail (level 65) → Intervention Image makes a small copy.
    // Install: composer require intervention/image   (the GD driver is built into XAMPP's PHP)
    public function storeThumbnail(Request $request): JsonResponse
    {
        $request->validate([
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $file = $request->file('image');
        $originalPath = $file->store('uploads/images', 'public');

        // Read the uploaded image with GD, remember its real size, then shrink a copy.
        // scaleDown() keeps the shape (aspect ratio) and never makes a small image bigger.
        $image = (new ImageManager(new Driver))->read($file->getRealPath());
        $original = ['width' => $image->width(), 'height' => $image->height()];

        $image->scaleDown(width: 300);

        // save() writes to a real folder on disk, so make sure the folder exists first.
        Storage::disk('public')->makeDirectory('uploads/thumbs');
        $thumbPath = 'uploads/thumbs/'.basename($originalPath);
        $image->save(Storage::disk('public')->path($thumbPath));

        return response()->json([
            'name' => $file->getClientOriginalName(),
            'original' => [
                'path' => $originalPath,
                'url' => Storage::disk('public')->url($originalPath),
                'width' => $original['width'],
                'height' => $original['height'],
                'size' => $file->getSize(),
            ],
            'thumb' => [
                'path' => $thumbPath,
                'url' => Storage::disk('public')->url($thumbPath),
                'width' => $image->width(),
                'height' => $image->height(),
                'size' => Storage::disk('public')->size($thumbPath),
            ],
        ], 201);
    }

    // DELETE /api/uploads (levels 62–65 cleanup) → remove demo files again.
    // The browser sends back the "path" values it got from the upload answers.
    public function destroy(Request $request): Response
    {
        $validated = $request->validate([
            'paths' => ['required', 'array', 'min:1', 'max:10'],
            'paths.*' => ['string', 'max:255'],
        ]);

        foreach ($validated['paths'] as $path) {
            // Only ever delete inside uploads/: a path like "../../.env" must never work,
            // even though this is a local lab. Never trust a path that came from the browser.
            abort_unless(str_starts_with($path, 'uploads/') && ! str_contains($path, '..'), 422, 'Only demo uploads can be deleted.');

            Storage::disk('public')->delete($path); // deleting a missing file is fine, no error
        }

        return response()->noContent(); // 204 = "done, nothing to send back"
    }
}
