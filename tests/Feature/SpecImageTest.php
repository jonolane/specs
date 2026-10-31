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
        $this->assertSame($spec->imageUrl(), $spec->displayImageUrl());
    }

    public function test_spec_without_photo_falls_back_to_the_drink_image(): void
    {
        $drink = Drink::create(['name' => 'Negroni', 'slug' => 'negroni', 'match_key' => 'negroni', 'image_path' => 'drink-images/9.jpg']);
        $spec  = Spec::create(['user_id' => $this->user()->id, 'drink_id' => $drink->id, 'title' => 'Negroni', 'slug' => 'n-'.uniqid(), 'is_public' => true]);

        $this->assertNull($spec->imageUrl());
        $this->assertSame($drink->imageUrl(), $spec->displayImageUrl());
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
