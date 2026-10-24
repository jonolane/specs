<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Mockery;
use Tests\TestCase;

class OAuthAvatarTest extends TestCase
{
    use RefreshDatabase;

    private function fakeGoogleUser(string $email, string $avatarUrl): void
    {
        $social = Mockery::mock(\Laravel\Socialite\Two\User::class);
        $social->shouldReceive('getId')->andReturn('g-123');
        $social->shouldReceive('getEmail')->andReturn($email);
        $social->shouldReceive('getName')->andReturn('Tester');
        $social->shouldReceive('getNickname')->andReturn(null);
        $social->shouldReceive('getAvatar')->andReturn($avatarUrl);

        $provider = Mockery::mock(\Laravel\Socialite\Contracts\Provider::class);
        $provider->shouldReceive('user')->andReturn($social);

        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
    }

    public function test_google_login_does_not_overwrite_a_custom_avatar(): void
    {
        $user = User::factory()->create([
            'email' => 'custom@example.com',
            'avatar' => '/storage/avatars/mine.jpg',
            'avatar_path' => 'avatars/mine.jpg',   // marks it as a user upload
        ]);

        $this->fakeGoogleUser('custom@example.com', 'https://lh3.googleusercontent.com/a/google-photo');
        $this->get(route('oauth.callback', ['provider' => 'google']));

        $this->assertSame('/storage/avatars/mine.jpg', $user->refresh()->avatar, 'custom avatar preserved');
    }

    public function test_google_login_imports_photo_when_no_custom_avatar(): void
    {
        $user = User::factory()->create([
            'email' => 'plain@example.com',
            'avatar' => null,
            'avatar_path' => null,
        ]);

        $this->fakeGoogleUser('plain@example.com', 'https://lh3.googleusercontent.com/a/google-photo');
        $this->get(route('oauth.callback', ['provider' => 'google']));

        $this->assertStringContainsString('googleusercontent', (string) $user->refresh()->avatar);
    }
}
