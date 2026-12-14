<?php

/*
 * Tests for module 8 (levels 62–66): /api/uploads, /api/uploads/validated,
 * /api/uploads/thumbnail and /api/deals/{deal}/media.
 * Storage::fake('public') swaps the real disk for a throwaway one, so tests never
 * leave demo files behind. UploadedFile::fake()->image() needs the GD extension.
 */

namespace Tests\Feature;

use App\Models\Deal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UploadApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_a_file_can_be_uploaded_and_deleted_again(): void
    {
        $response = $this->postJson('/api/uploads', [
            'file' => UploadedFile::fake()->create('notes.txt', 12, 'text/plain'),
        ])->assertCreated()
            ->assertJsonPath('name', 'notes.txt')
            ->assertJsonStructure(['name', 'path', 'url', 'size', 'mime']);

        $path = $response->json('path');
        $this->assertStringStartsWith('uploads/', $path);
        Storage::disk('public')->assertExists($path);

        $this->deleteJson('/api/uploads', ['paths' => [$path]])->assertNoContent();
        Storage::disk('public')->assertMissing($path);
    }

    public function test_upload_without_a_file_or_over_5_mb_is_a_422(): void
    {
        $this->postJson('/api/uploads', [])->assertUnprocessable()->assertJsonValidationErrors('file');
        $this->postJson('/api/uploads', ['file' => UploadedFile::fake()->create('big.bin', 5121)])
            ->assertUnprocessable()->assertJsonValidationErrors('file');
    }

    public function test_delete_refuses_paths_outside_uploads(): void
    {
        Storage::disk('public')->put('secret.txt', 'keep me');

        $this->deleteJson('/api/uploads', ['paths' => ['../secret.txt']])->assertUnprocessable();
        $this->deleteJson('/api/uploads', ['paths' => ['uploads/../../secret.txt']])->assertUnprocessable();
        $this->deleteJson('/api/uploads', ['paths' => ['secret.txt']])->assertUnprocessable();

        Storage::disk('public')->assertExists('secret.txt');
    }

    public function test_validated_upload_stores_the_image_with_title_and_category(): void
    {
        $response = $this->postJson('/api/uploads/validated', [
            'image' => UploadedFile::fake()->image('sunset.jpg', 800, 600),
            'title' => 'Cox\'s Bazar sunset',
            'category' => 'gallery',
        ])->assertCreated()
            ->assertJsonPath('title', 'Cox\'s Bazar sunset')
            ->assertJsonPath('category', 'gallery');

        Storage::disk('public')->assertExists($response->json('path'));
    }

    public function test_validated_upload_rejects_wrong_type_size_and_fields(): void
    {
        // A text file is not an image, whatever its name says.
        $this->postJson('/api/uploads/validated', [
            'image' => UploadedFile::fake()->create('photo.jpg', 10, 'text/plain'),
            'title' => 'Not really a photo',
            'category' => 'gallery',
        ])->assertUnprocessable()->assertJsonValidationErrors('image');

        // Over the 2 MB limit (fake size in KB, content stays tiny).
        $this->postJson('/api/uploads/validated', [
            'image' => UploadedFile::fake()->image('huge.jpg')->size(2049),
            'title' => 'Too big',
            'category' => 'banner',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['image' => 'The image may not be larger than 2 MB.']);

        $this->postJson('/api/uploads/validated', [
            'image' => UploadedFile::fake()->image('ok.png', 100, 100),
            'title' => 'ab', // shorter than min:3
            'category' => 'poster', // not in the allowed list
        ])->assertUnprocessable()->assertJsonValidationErrors(['title', 'category']);
    }

    public function test_thumbnail_is_300px_wide_and_smaller_than_the_original(): void
    {
        $response = $this->postJson('/api/uploads/thumbnail', [
            'image' => UploadedFile::fake()->image('photo.jpg', 1200, 900),
        ])->assertCreated()
            ->assertJsonPath('original.width', 1200)
            ->assertJsonPath('original.height', 900)
            ->assertJsonPath('thumb.width', 300)
            ->assertJsonPath('thumb.height', 225); // same shape, a quarter of the size

        Storage::disk('public')->assertExists($response->json('original.path'));
        Storage::disk('public')->assertExists($response->json('thumb.path'));
        $this->assertLessThan($response->json('original.size'), $response->json('thumb.size'));

        // The thumbnail on disk really is 300px wide, not just claimed in JSON.
        [$width] = getimagesize(Storage::disk('public')->path($response->json('thumb.path')));
        $this->assertSame(300, $width);
    }

    public function test_a_small_image_is_not_enlarged_for_the_thumbnail(): void
    {
        $this->postJson('/api/uploads/thumbnail', [
            'image' => UploadedFile::fake()->image('small.png', 120, 80),
        ])->assertCreated()
            ->assertJsonPath('thumb.width', 120)
            ->assertJsonPath('thumb.height', 80);
    }

    public function test_thumbnail_rejects_a_non_image(): void
    {
        $this->postJson('/api/uploads/thumbnail', [
            'image' => UploadedFile::fake()->create('notes.txt', 5, 'text/plain'),
        ])->assertUnprocessable()->assertJsonValidationErrors('image');
    }

    public function test_media_can_be_attached_listed_and_deleted(): void
    {
        $deal = Deal::factory()->create();

        $this->getJson("/api/deals/{$deal->id}/media")->assertOk()
            ->assertJsonPath('deal.title', $deal->title)
            ->assertJsonCount(0, 'media');

        $response = $this->postJson("/api/deals/{$deal->id}/media", [
            'image' => UploadedFile::fake()->image('beach.jpg', 900, 600),
        ])->assertCreated()
            ->assertJsonPath('file_name', 'beach.jpg')
            ->assertJsonStructure(['id', 'name', 'file_name', 'size', 'url', 'thumb_url']);

        $mediaId = $response->json('id');
        $this->assertDatabaseHas('media', [
            'id' => $mediaId,
            'model_type' => Deal::class,
            'model_id' => $deal->id,
            'collection_name' => 'photos',
        ]);

        // Original + thumb conversion both exist on the (faked) public disk.
        $media = $deal->fresh()->getFirstMedia('photos');
        Storage::disk('public')->assertExists($media->getPathRelativeToRoot());
        Storage::disk('public')->assertExists($media->getPathRelativeToRoot('thumb'));
        [$thumbWidth] = getimagesize(Storage::disk('public')->path($media->getPathRelativeToRoot('thumb')));
        $this->assertSame(300, $thumbWidth);

        $this->getJson("/api/deals/{$deal->id}/media")->assertOk()->assertJsonCount(1, 'media');

        $this->deleteJson("/api/deals/{$deal->id}/media/{$mediaId}")->assertNoContent();
        $this->assertDatabaseMissing('media', ['id' => $mediaId]);
        Storage::disk('public')->assertMissing($media->getPathRelativeToRoot());
        $this->getJson("/api/deals/{$deal->id}/media")->assertOk()->assertJsonCount(0, 'media');
    }

    public function test_media_rejects_a_non_image_and_hides_owned_deals(): void
    {
        $deal = Deal::factory()->create();
        $this->postJson("/api/deals/{$deal->id}/media", [
            'image' => UploadedFile::fake()->create('notes.txt', 5, 'text/plain'),
        ])->assertUnprocessable()->assertJsonValidationErrors('image');

        // A deal WITH an owner is not a lab deal: guests get 404, like DealController.
        $owned = Deal::factory()->create(['user_id' => User::factory()->create()->id]);
        $this->getJson("/api/deals/{$owned->id}/media")->assertNotFound();
        $this->postJson("/api/deals/{$owned->id}/media", [
            'image' => UploadedFile::fake()->image('beach.jpg'),
        ])->assertNotFound();
    }

    public function test_media_of_another_deal_cannot_be_deleted_through_this_deal(): void
    {
        $deal = Deal::factory()->create();
        $other = Deal::factory()->create();
        $media = $other->addMedia(UploadedFile::fake()->image('beach.jpg'))->toMediaCollection('photos');

        $this->deleteJson("/api/deals/{$deal->id}/media/{$media->id}")->assertNotFound();
        $this->assertDatabaseHas('media', ['id' => $media->id]);
    }
}
