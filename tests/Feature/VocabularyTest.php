<?php

namespace Tests\Feature;

use App\Http\Controllers\SpecController;
use App\Models\Ingredient;
use App\Models\Spec;
use App\Models\User;
use Database\Seeders\VocabularySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VocabularyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(VocabularySeeder::class);
    }

    private function storeSpec(User $user, array $ingredients, string $title = 'Test Spec')
    {
        return $this->actingAs($user)->post(route('specs.store'), [
            'title' => $title,
            'is_public' => '1',
            'ingredients' => $ingredients,
        ]);
    }

    public function test_known_ingredient_snaps_to_canonical_casing_and_links_fk(): void
    {
        $user = User::factory()->create();

        $this->storeSpec($user, [
            ['amount' => '1', 'unit' => 'oz', 'spirit_type' => 'aperol', 'bottle' => '', 'custom' => '0'],
        ]);

        $row = Spec::latest('id')->first()->ingredients()->with('ingredient')->first();

        $this->assertSame('Aperol', $row->spirit_type);          // canonical casing
        $this->assertNotNull($row->ingredient_id);               // linked
        $this->assertTrue((bool) $row->ingredient->verified);    // to the seeded, verified entry
    }

    public function test_bottle_snaps_to_canonical_and_links(): void
    {
        $user = User::factory()->create();

        $this->storeSpec($user, [
            ['amount' => '2', 'unit' => 'oz', 'spirit_type' => 'GIN', 'bottle' => '  tanqueray ', 'custom' => '0'],
        ]);

        $row = Spec::latest('id')->first()->ingredients->first();

        $this->assertSame('Gin', $row->spirit_type);
        $this->assertSame('Tanqueray', $row->bottle);
        $this->assertNotNull($row->bottle_id);
    }

    public function test_custom_ingredient_is_titlecased_created_unverified_and_linked(): void
    {
        $user = User::factory()->create();

        $this->storeSpec($user, [
            ['amount' => '1', 'unit' => 'oz', 'spirit_type' => 'fancy  foam   stuff', 'bottle' => '', 'custom' => '1'],
        ]);

        $row = Spec::latest('id')->first()->ingredients()->with('ingredient')->first();

        $this->assertSame('Fancy Foam Stuff', $row->spirit_type); // title-cased + whitespace collapsed
        $this->assertNotNull($row->ingredient_id);                // remembered as a vocab row
        $this->assertFalse((bool) $row->ingredient->verified);    // but unverified
        $this->assertSame($user->id, $row->ingredient->created_by_user_id);
    }

    public function test_resaving_the_same_custom_does_not_duplicate_the_vocabulary_row(): void
    {
        $user = User::factory()->create();

        $this->storeSpec($user, [
            ['amount' => '1', 'unit' => 'oz', 'spirit_type' => 'House Cordial', 'bottle' => '', 'custom' => '1'],
        ], 'First');

        // Same ingredient, different casing/spacing, on a second spec → must reuse the one vocab row.
        $this->storeSpec($user, [
            ['amount' => '1', 'unit' => 'oz', 'spirit_type' => 'house   cordial', 'bottle' => '', 'custom' => '1'],
        ], 'Second');

        $this->assertSame(1, Ingredient::where('key', 'house cordial')->count());
    }

    public function test_vocabulary_payload_only_serves_verified_names(): void
    {
        Ingredient::create(['name' => 'Secret Custom', 'key' => 'secret custom', 'kind' => 'spirit', 'verified' => false]);

        $method = new \ReflectionMethod(SpecController::class, 'vocabularyPayload');
        $method->setAccessible(true);
        $payload = $method->invoke(app(SpecController::class));

        $names = collect($payload['byKind'])->flatten()->all();

        $this->assertContains('Gin', $names);               // seeded + verified → served
        $this->assertNotContains('Secret Custom', $names);  // unverified → withheld
    }
}
