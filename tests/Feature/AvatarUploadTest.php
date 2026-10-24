<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AvatarUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['specs.avatar_disk' => 'public']);
        Storage::fake('public');
    }

    public function test_user_can_upload_an_avatar(): void
    {
        $user = User::factory()->create(['avatar' => null]);

        $this->actingAs($user)
            ->post(route('profile.avatar'), ['avatar' => UploadedFile::fake()->image('me.jpg', 300, 300)])
            ->assertRedirect();

        $user->refresh();
        $this->assertNotNull($user->avatar_path, 'path stored');
        $this->assertNotNull($user->avatar, 'display url set');
        Storage::disk('public')->assertExists($user->avatar_path);
    }

    public function test_uploading_again_replaces_the_old_file(): void
    {
        $user = User::factory()->create(['avatar' => null]);

        $this->actingAs($user)->post(route('profile.avatar'), ['avatar' => UploadedFile::fake()->image('a.jpg')]);
        $first = $user->refresh()->avatar_path;

        $this->actingAs($user)->post(route('profile.avatar'), ['avatar' => UploadedFile::fake()->image('b.jpg')]);
        $second = $user->refresh()->avatar_path;

        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing($first);   // old file cleaned up
        Storage::disk('public')->assertExists($second);
    }

    public function test_remove_avatar_clears_it(): void
    {
        $user = User::factory()->create(['avatar' => null]);
        $this->actingAs($user)->post(route('profile.avatar'), ['avatar' => UploadedFile::fake()->image('me.jpg')]);
        $path = $user->refresh()->avatar_path;

        $this->actingAs($user)->delete(route('profile.avatar.remove'))->assertRedirect();

        $user->refresh();
        $this->assertNull($user->avatar);
        $this->assertNull($user->avatar_path);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_non_image_is_rejected(): void
    {
        $user = User::factory()->create(['avatar' => null]);

        $this->actingAs($user)
            ->post(route('profile.avatar'), ['avatar' => UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf')])
            ->assertSessionHasErrors('avatar');

        $this->assertNull($user->refresh()->avatar_path);
    }

    public function test_ajax_upload_returns_json(): void
    {
        $user = User::factory()->create(['avatar' => null]);

        $this->actingAs($user)
            ->postJson(route('profile.avatar'), ['avatar' => UploadedFile::fake()->image('me.jpg')])
            ->assertOk()
            ->assertJson(['ok' => true]);
    }

    // --- Saving via the profile form: avatar only changes on explicit Save ---

    public function test_saving_profile_form_without_a_file_keeps_the_existing_avatar(): void
    {
        $user = User::factory()->create(['avatar' => 'https://lh3.googleusercontent.com/a/xyz']);

        $this->actingAs($user)->patch(route('profile.update'), [
            'name' => 'Renamed',
            'username' => $user->username,
            'email' => $user->email,
        ])->assertRedirect();

        $user->refresh();
        $this->assertSame('https://lh3.googleusercontent.com/a/xyz', $user->avatar, 'avatar untouched when saving other fields');
        $this->assertSame('Renamed', $user->name);
    }

    public function test_saving_profile_form_with_a_file_sets_the_avatar(): void
    {
        $user = User::factory()->create(['avatar' => null]);

        $this->actingAs($user)->patch(route('profile.update'), [
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'avatar' => UploadedFile::fake()->image('me.jpg'),
        ])->assertRedirect();

        $user->refresh();
        $this->assertNotNull($user->avatar_path);
        Storage::disk('public')->assertExists($user->avatar_path);
    }

    public function test_remove_checkbox_on_profile_form_clears_avatar(): void
    {
        $user = User::factory()->create(['avatar' => null]);
        $this->actingAs($user)->post(route('profile.avatar'), ['avatar' => UploadedFile::fake()->image('a.jpg')]);
        $path = $user->refresh()->avatar_path;

        $this->actingAs($user)->patch(route('profile.update'), [
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'remove_avatar' => '1',
        ])->assertRedirect();

        $user->refresh();
        $this->assertNull($user->avatar);
        $this->assertNull($user->avatar_path);
        Storage::disk('public')->assertMissing($path);
    }
}
