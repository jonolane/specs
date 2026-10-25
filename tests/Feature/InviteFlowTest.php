<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InviteFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_signup_from_an_invite_makes_mutual_friends_and_notifies_the_inviter(): void
    {
        $inviter = User::factory()->create(['username' => 'inviter']);

        // Visit the invite landing as a logged-out guest (stashes who invited us).
        $this->get('/join/'.$inviter->username)->assertOk();

        // Create an account in the same session.
        $response = $this->post('/register', [
            'name' => 'New Friend',
            'email' => 'newfriend@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ]);

        // The new user lands on the home feed, not the inviter's profile.
        $response->assertRedirect(route('home', absolute: false));

        $newUser = User::where('email', 'newfriend@example.com')->first();
        $this->assertNotNull($newUser, 'account was created');

        // Mutual follow = Friends, both directions, immediately on signup.
        $this->assertTrue($inviter->fresh()->isFollowing($newUser), 'inviter follows the new user');
        $this->assertTrue($newUser->isFollowing($inviter), 'new user follows the inviter');

        // The inviter gets exactly one notification: invite_joined (not a duplicate follow notice).
        $notes = $inviter->notifications()->get();
        $this->assertCount(1, $notes);
        $this->assertSame('invite_joined', $notes->first()->data['type']);

        // The new user gets their own persistent "you're now friends" confirmation (not a toast).
        $this->assertSame('now_friends', $newUser->notifications()->first()->data['type']);
    }

    public function test_no_now_friends_toast_is_flashed_on_invite_signup(): void
    {
        $inviter = User::factory()->create(['username' => 'inviter']);
        $this->get('/join/'.$inviter->username);
        $this->post('/register', [
            'name' => 'New Friend',
            'email' => 'nf@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ]);

        $this->assertNull(session('toast'));
    }

    public function test_existing_user_opening_an_invite_then_logging_in_is_not_re_notified(): void
    {
        $inviter = User::factory()->create(['username' => 'inviter']);
        $existing = User::factory()->create(['email' => 'existing@example.com', 'password' => 'Password123']);

        // Already a member, but logged out — opens the invite link (stashes invited_by), then logs in.
        $this->get('/join/'.$inviter->username)->assertOk();
        $this->post('/login', ['email' => 'existing@example.com', 'password' => 'Password123'])->assertRedirect();

        // No "joined from your invite" notification, and no silent new friendship — they weren't new.
        $this->assertCount(0, $inviter->fresh()->notifications()->get());
        $this->assertFalse($inviter->fresh()->isFollowing($existing->fresh()));
        $this->assertNull(session('invited_by'), 'stale invite was cleared');
    }

    public function test_logged_in_visitor_is_redirected_and_no_invite_is_pending(): void
    {
        $inviter = User::factory()->create(['username' => 'inviter']);
        $viewer = User::factory()->create();

        $this->actingAs($viewer)
            ->get('/join/'.$inviter->username)
            ->assertRedirect(); // existing members skip the landing

        $this->assertNull(session('invited_by'));
    }
}
