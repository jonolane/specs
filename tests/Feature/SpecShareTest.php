<?php

namespace Tests\Feature;

use App\Models\Spec;
use App\Models\SpecIngredient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SpecShareTest extends TestCase
{
    use RefreshDatabase;

    private function spec(array $attrs = []): Spec
    {
        $user = User::factory()->create();
        $spec = Spec::create(array_merge([
            'user_id' => $user->id, 'title' => 'Vieux Carré', 'slug' => 'vc-'.uniqid(),
            'is_public' => true, 'method' => 'Stirred',
        ], $attrs));
        SpecIngredient::create(['spec_id' => $spec->id, 'amount' => 2, 'unit' => 'oz', 'spirit_type' => 'Rye', 'position' => 0]);

        return $spec->fresh('ingredients');
    }

    public function test_new_spec_gets_a_share_token(): void
    {
        $this->assertNotEmpty($this->spec()->share_token);
    }

    public function test_ensure_share_token_backfills_a_tokenless_spec(): void
    {
        $spec = $this->spec();
        $spec->forceFill(['share_token' => null])->save();

        $token = $spec->ensureShareToken();

        $this->assertNotEmpty($token);
        $this->assertSame($token, $spec->fresh()->share_token);
    }

    public function test_share_page_opens_for_a_guest_without_login(): void
    {
        $spec = $this->spec();

        $this->get(route('share.show', $spec->share_token))
            ->assertOk()
            ->assertSee('Vieux Carré');
    }

    public function test_share_page_works_for_a_private_spec_via_token(): void
    {
        $spec = $this->spec(['is_public' => false]);

        // guest can't reach the canonical page...
        $this->get(route('specs.show', $spec))->assertForbidden();
        // ...but the tokenized share link works.
        $this->get(route('share.show', $spec->share_token))->assertOk()->assertSee('Vieux Carré');
    }

    public function test_unknown_token_is_404(): void
    {
        $this->get(route('share.show', 'nope123'))->assertNotFound();
    }

    public function test_card_endpoint_returns_a_png(): void
    {
        Storage::fake(config('specs.avatar_disk'));
        $spec = $this->spec();

        $res = $this->get(route('share.card', $spec->share_token));

        $res->assertOk();
        $this->assertSame('image/png', $res->headers->get('content-type'));
        $this->assertStringStartsWith("\x89PNG", $res->getContent());
    }

    /** The card must be the actual og:image value (cache-busted URL, not merely present in the HTML). */
    public function test_pages_declare_the_card_as_og_image(): void
    {
        $spec = $this->spec();
        $card = route('share.card', $spec->fresh()->share_token);

        foreach ([route('specs.show', $spec), route('share.show', $spec->share_token)] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            preg_match('/property="og:image"\s+content="([^"]+)"/', $html, $m);
            $og = $m[1] ?? '';
            $this->assertStringStartsWith($card.'?v=', $og, "og:image should be the cache-busted card on $url");
        }
    }
}
