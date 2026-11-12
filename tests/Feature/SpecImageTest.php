<?php

namespace Tests\Feature;

use App\Models\Drink;
use App\Models\Spec;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SpecImageTest extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        return User::create([
            'name' => 'U', 'email' => 'u'.uniqid().'@t.local',
            'password' => bcrypt('password123'), 'username' => 'u'.substr(uniqid(), -6),
        ]);
    }

    public function test_uploading_a_photo_sets_and_hosts_the_spec_image(): void
    {
        $disk = config('specs.avatar_disk', 'public');
        Storage::fake($disk);

        $this->actingAs($this->user())->post(route('specs.store'), [
            'title'       => 'Old Fashioned',
            'is_public'   => 1,
            'ingredients' => [['amount' => 2, 'unit' => 'oz', 'spirit_type' => 'bourbon']],
            'image'       => UploadedFile::fake()->image('drink.jpg', 800, 600),
        ])->assertRedirect();

        $spec = Spec::firstWhere('title', 'Old Fashioned');
        $this->assertNotNull($spec->image_path);
        Storage::disk($disk)->assertExists($spec->image_path);
    }

    public function test_a_spec_never_borrows_another_image_for_itself(): void
    {
        // Even when its drink has a curated image, a photo-less spec shows nothing of its own.
        $drink = Drink::create(['name' => 'Negroni', 'slug' => 'negroni', 'match_key' => 'negroni', 'image_path' => 'drink-images/9.jpg']);
        $spec  = Spec::create(['user_id' => $this->user()->id, 'drink_id' => $drink->id, 'title' => 'Negroni', 'slug' => 'n-'.uniqid(), 'is_public' => true]);

        $this->assertNull($spec->imageUrl());
    }

    public function test_drink_card_uses_the_top_saved_version_that_has_a_photo(): void
    {
        $drink = Drink::create(['name' => 'Daiquiri', 'slug' => 'daiquiri', 'match_key' => 'daiquiri']);
        $u = $this->user();
        // most-saved has NO photo; a less-saved one HAS a photo → the card should use the photo'd one.
        Spec::create(['user_id' => $u->id, 'drink_id' => $drink->id, 'title' => 'Daiquiri', 'slug' => 'd1-'.uniqid(), 'is_public' => true, 'saves_count' => 50]);
        Spec::create(['user_id' => $u->id, 'drink_id' => $drink->id, 'title' => 'Daiquiri', 'slug' => 'd2-'.uniqid(), 'is_public' => true, 'saves_count' => 5, 'image_path' => 'spec-images/5/x.jpg']);

        $this->assertStringContainsString('spec-images/5/x.jpg', (string) $drink->displayImageUrl());

        // the spec photo is the source of truth, so it wins even over a drink-level image
        $drink->update(['image_path' => 'drink-images/daiquiri.jpg']);
        $this->assertStringContainsString('spec-images/5/x.jpg', (string) $drink->fresh()->displayImageUrl());
    }

    public function test_drink_image_is_only_a_fallback_when_no_version_has_a_photo(): void
    {
        $drink = Drink::create(['name' => 'Sidecar', 'slug' => 'sidecar', 'match_key' => 'sidecar', 'image_path' => 'drink-images/sidecar.jpg']);
        // a version exists but has NO photo → the drink-level image fills in for the Library card
        Spec::create(['user_id' => $this->user()->id, 'drink_id' => $drink->id, 'title' => 'Sidecar', 'slug' => 's-'.uniqid(), 'is_public' => true, 'saves_count' => 9]);

        $this->assertStringContainsString('drink-images/sidecar.jpg', (string) $drink->displayImageUrl());
    }

    public function test_share_card_renders_split_layout_when_a_photo_is_present(): void
    {
        $disk = config('specs.avatar_disk', 'public');
        Storage::fake($disk);

        // a real small JPEG on the disk for the generator to read
        $im = imagecreatetruecolor(600, 400);
        ob_start();
        imagejpeg($im);
        $bytes = ob_get_clean();
        imagedestroy($im);
        Storage::disk($disk)->put('spec-images/x.jpg', $bytes);

        $user = $this->user();
        $spec = Spec::create(['user_id' => $user->id, 'title' => 'Negroni', 'slug' => 'n-'.uniqid(), 'is_public' => true, 'method' => 'Stirred', 'image_path' => 'spec-images/x.jpg']);
        $spec->ingredients()->create(['amount' => 1, 'unit' => 'oz', 'spirit_type' => 'Gin', 'position' => 0]);

        $png = (new \App\Services\SpecShareImage())->render($spec->load('user', 'ingredients', 'drink'));
        $info = getimagesizefromstring($png);

        $this->assertSame(1200, $info[0]);
        $this->assertSame(630, $info[1]);
        $this->assertSame(IMAGETYPE_PNG, $info[2]);
    }

    public function test_inline_photo_upload_endpoint_stores_and_authorizes(): void
    {
        $disk = config('specs.avatar_disk', 'public');
        Storage::fake($disk);
        $owner = $this->user();
        $spec = Spec::create(['user_id' => $owner->id, 'title' => 'Sour', 'slug' => 's-'.uniqid(), 'is_public' => true]);

        // owner → uploads inline, gets a JSON url, file is hosted
        $this->actingAs($owner)->post(route('specs.photo', $spec), ['image' => UploadedFile::fake()->image('p.jpg', 600, 400)])
            ->assertOk()->assertJsonStructure(['image']);
        $this->assertNotNull($spec->fresh()->image_path);
        Storage::disk($disk)->assertExists($spec->fresh()->image_path);

        // a non-owner → 403
        $this->actingAs($this->user())->post(route('specs.photo', $spec), ['image' => UploadedFile::fake()->image('x.jpg', 600, 400)])
            ->assertForbidden();
    }

    public function test_remove_image_clears_it(): void
    {
        $disk = config('specs.avatar_disk', 'public');
        Storage::fake($disk);
        $user = $this->user();

        $spec = Spec::create(['user_id' => $user->id, 'title' => 'Daiquiri', 'slug' => 'd-'.uniqid(), 'is_public' => true, 'image_path' => 'spec-images/1/x.jpg']);
        Storage::disk($disk)->put('spec-images/1/x.jpg', 'bytes');

        $this->actingAs($user)->put(route('specs.update', $spec), [
            'title'        => 'Daiquiri',
            'is_public'    => 1,
            'ingredients'  => [['amount' => 2, 'unit' => 'oz', 'spirit_type' => 'rum']],
            'remove_image' => 1,
        ])->assertRedirect();

        $this->assertNull($spec->fresh()->image_path);
        Storage::disk($disk)->assertMissing('spec-images/1/x.jpg');
    }
}
