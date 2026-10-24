<?php

namespace Tests\Feature;

use App\Models\Spec;
use App\Models\SpecSend;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SendRecipientsTest extends TestCase
{
    use RefreshDatabase;

    private function spec(User $owner): Spec
    {
        return Spec::create([
            'user_id'   => $owner->id,
            'title'     => 'T',
            'slug'      => 'spec-'.uniqid(),
            'is_public' => true,
        ]);
    }

    public function test_bootstrap_returns_only_people_you_follow(): void
    {
        $me = User::factory()->create();
        $followed = User::factory()->create(['name' => 'Alice', 'username' => 'alice']);
        $stranger = User::factory()->create(['name' => 'Bob', 'username' => 'bob']);
        $me->following()->attach($followed->id);

        $ids = collect(
            $this->actingAs($me)->getJson(route('users.recipients'))->assertOk()->json('recipients')
        )->pluck('id');

        $this->assertTrue($ids->contains($followed->id));
        $this->assertFalse($ids->contains($stranger->id));
    }

    public function test_recent_recipient_ranks_first(): void
    {
        $me = User::factory()->create();
        $a = User::factory()->create();
        $b = User::factory()->create();
        $me->following()->attach([$a->id, $b->id]);

        // Most recent send is to $b, so it should lead the bootstrap list.
        SpecSend::create(['sender_id' => $me->id, 'recipient_id' => $b->id, 'spec_id' => $this->spec($me)->id]);

        $ids = collect(
            $this->actingAs($me)->getJson(route('users.recipients'))->json('recipients')
        )->pluck('id')->all();

        $this->assertSame($b->id, $ids[0]);
    }

    public function test_search_matches_followed_by_name_or_handle_and_excludes_strangers(): void
    {
        $me = User::factory()->create();
        $alice = User::factory()->create(['name' => 'Alice Green', 'username' => 'aliceg']);
        $alison = User::factory()->create(['name' => 'Alison Stone', 'username' => 'alison']); // not followed
        $me->following()->attach($alice->id);

        $ids = collect(
            $this->actingAs($me)->getJson(route('users.recipients', ['q' => 'ali']))->assertOk()->json('recipients')
        )->pluck('id');

        $this->assertTrue($ids->contains($alice->id), 'matched a followed user');
        $this->assertFalse($ids->contains($alison->id), 'excluded a non-followed match');

        // handle search also works
        $byHandle = collect(
            $this->actingAs($me)->getJson(route('users.recipients', ['q' => 'aliceg']))->json('recipients')
        )->pluck('id');
        $this->assertTrue($byHandle->contains($alice->id));
    }

    public function test_recipient_shape_includes_initial(): void
    {
        $me = User::factory()->create();
        $followed = User::factory()->create(['name' => 'Zoe', 'username' => 'zoe']);
        $me->following()->attach($followed->id);

        $row = collect(
            $this->actingAs($me)->getJson(route('users.recipients'))->json('recipients')
        )->firstWhere('id', $followed->id);

        $this->assertSame('Z', $row['initial']);
        $this->assertArrayHasKey('username', $row);
    }
}
