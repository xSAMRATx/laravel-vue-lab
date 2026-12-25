<?php

/*
 * DealMediaController — level 66: spatie/laravel-medialibrary, files attached to a model.
 * Install: composer require spatie/laravel-medialibrary
 *          php artisan vendor:publish --provider="Spatie\MediaLibrary\MediaLibraryServiceProvider" --tag="medialibrary-migrations" --tag="medialibrary-config"
 *          php artisan migrate   (creates the "media" table)   +   php artisan storage:link
 *
 * Flow: Vue POSTs FormData → $deal->addMedia(...) copies the file to the public disk AND writes
 * a row in the media table (model_type = Deal, model_id, collection_name = "photos") → the
 * "thumb" conversion from Deal::registerMediaConversions() is made → JSON back to Vue.
 * Compare with levels 62–65: there YOU remember paths and delete files by hand; here the
 * package remembers, and $media->delete() removes the row, the file and its thumbnails.
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Deal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class DealMediaController extends Controller
{
    // GET /api/deals/{deal}/media → the deal plus its "photos" collection, newest last.
    public function index(Deal $deal): JsonResponse
    {
        abort_if($deal->user_id !== null, 404); // lab deals only, same rule as DealController

        return response()->json([
            'deal' => ['id' => $deal->id, 'title' => $deal->title],
            'media' => $deal->getMedia('photos')->map(fn (Media $media) => $this->present($media))->values(),
        ]);
    }

    // POST /api/deals/{deal}/media → attach one image to this deal.
    public function store(Request $request, Deal $deal): JsonResponse
    {
        abort_if($deal->user_id !== null, 404);

        $request->validate([
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'], // 5 MB
        ]);

        // A small guard so clicking around can't fill your disk: max 12 photos per deal in the lab.
        abort_if($deal->getMedia('photos')->count() >= 12, 422, 'This deal already has 12 photos. Delete one first.');

        // One line does disk + database + thumbnail. toMediaCollection() names the group,
        // so one model can have separate "photos", "documents", "avatar"… collections.
        $media = $deal->addMedia($request->file('image'))->toMediaCollection('photos');

        return response()->json($this->present($media), 201);
    }

    // DELETE /api/deals/{deal}/media/{media} → row + original file + thumbnails all go.
    public function destroy(Deal $deal, int $media): Response
    {
        abort_if($deal->user_id !== null, 404);

        // Look the media up THROUGH the deal, so a photo of another deal can't be deleted here.
        $found = $deal->getMedia('photos')->firstWhere('id', $media);
        abort_if($found === null, 404);

        $found->delete();

        return response()->noContent();
    }

    // The JSON shape Vue needs: the original URL and the "thumb" conversion URL.
    private function present(Media $media): array
    {
        return [
            'id' => $media->id,
            'name' => $media->name,
            'file_name' => $media->file_name,
            'size' => $media->size,
            'url' => $media->getUrl(),
            'thumb_url' => $media->getUrl('thumb'),
        ];
    }
}
