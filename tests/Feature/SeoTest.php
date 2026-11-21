<?php

namespace Tests\Feature;

use App\Models\Spec;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        return User::create([
            'name' => 'Mara', 'email' => 'm'.uniqid().'@t.local',
            'password' => bcrypt('password123'), 'username' => 'u'.substr(uniqid(), -6),
        ]);
    }

    public function test_spec_page_emits_recipe_structured_data(): void
    {
        $spec = Spec::create(['user_id' => $this->user()->id, 'title' => 'Paper Plane', 'slug' => 'pp-'.uniqid(), 'is_public' => true, 'method' => 'Shaken']);
        $spec->ingredients()->create(['amount' => 0.75, 'unit' => 'oz', 'spirit_type' => 'Bourbon', 'position' => 0]);

        $res = $this->get(route('specs.show', $spec));
        $res->assertOk();
        $res->assertSee('application/ld+json', false);
        $res->assertSee('"@type":"Recipe"', false);
        $res->assertSee('"name":"Paper Plane"', false);
        $res->assertSee('Bourbon', false);
    }

    public function test_sitemap_lists_public_specs_but_not_private(): void
    {
        $u = $this->user();
        $pub  = Spec::create(['user_id' => $u->id, 'title' => 'Public One', 'slug' => 'pub-'.uniqid(), 'is_public' => true]);
        $priv = Spec::create(['user_id' => $u->id, 'title' => 'Secret One', 'slug' => 'prv-'.uniqid(), 'is_public' => false]);

        $res = $this->get('/sitemap.xml');
        $res->assertOk();
        $this->assertStringContainsString('xml', strtolower($res->headers->get('Content-Type')));
        $res->assertSee(route('specs.show', $pub), false);
        $res->assertDontSee(route('specs.show', $priv), false);
        $res->assertSee('<urlset', false);
    }

    public function test_robots_txt_points_at_the_sitemap(): void
    {
        $res = $this->get('/robots.txt');
        $res->assertOk();
        $this->assertStringContainsString('text/plain', strtolower($res->headers->get('Content-Type')));
        $res->assertSee('Sitemap: '.route('sitemap'), false);
    }
}
