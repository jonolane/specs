<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\Spec;
use App\Models\User;
use Database\Seeders\VocabularySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminIngredientReviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(VocabularySeeder::class);
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['is_admin' => true])->save();   // is_admin is guarded; set it directly

        return $user;
    }

    /** Create a spec with one custom ingredient (resolves to an unverified vocab row). */
    private function specWithCustom(string $name): Spec
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('specs.store'), [
            'title' => 'T',
            'is_public' => '1',
            'ingredients' => [
                ['amount' => '2', 'unit' => 'oz', 'spirit_type' => $name, 'bottle' => '', 'custom' => '1'],
            ],
        ]);

        return Spec::latest('id')->first();
    }

    public function test_non_admin_cannot_reach_the_review_page(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.ingredients'))
            ->assertNotFound();
    }

    public function test_guest_cannot_reach_the_review_page(): void
    {
        $this->get(route('admin.ingredients'))->assertRedirect(route('login'));
    }

    public function test_admin_sees_the_review_page(): void
    {
        $this->specWithCustom('Gni');

        $this->actingAs($this->admin())
            ->get(route('admin.ingredients'))
            ->assertOk()
            ->assertSee('Ingredient review');
    }

    public function test_verify_endpoint_marks_a_custom_verified(): void
    {
        $this->specWithCustom('Gni');
        $row = Ingredient::where('key', 'gni')->first();
        $this->assertFalse($row->verified);

        $this->actingAs($this->admin())
            ->postJson(route('admin.ingredients.verify'), ['type' => 'ingredient', 'id' => $row->id])
            ->assertOk()->assertJson(['ok' => true]);

        $this->assertTrue(Ingredient::find($row->id)->verified);
    }

    public function test_merge_into_existing_verified_repoints_and_deletes_variant(): void
    {
        $spec = $this->specWithCustom('Gni');
        $gin = Ingredient::where('key', 'gin')->first();
        $variant = Ingredient::where('key', 'gni')->first();

        $this->actingAs($this->admin())
            ->postJson(route('admin.ingredients.merge'), ['type' => 'ingredient', 'id' => $variant->id, 'into' => 'Gin'])
            ->assertOk()->assertJson(['ok' => true]);

        $row = $spec->ingredients()->first();
        $this->assertSame($gin->id, $row->ingredient_id);
        $this->assertSame('Gin', $row->spirit_type);
        $this->assertNull(Ingredient::where('key', 'gni')->first());
    }

    public function test_merge_into_a_new_name_creates_it_verified(): void
    {
        $spec = $this->specWithCustom('Gni');
        $variant = Ingredient::where('key', 'gni')->first();

        $this->actingAs($this->admin())
            ->postJson(route('admin.ingredients.merge'), ['type' => 'ingredient', 'id' => $variant->id, 'into' => 'Brand New Spirit'])
            ->assertOk()->assertJson(['ok' => true]);

        $created = Ingredient::where('key', 'brand new spirit')->first();
        $this->assertNotNull($created);
        $this->assertTrue($created->verified);
        $this->assertSame($created->id, $spec->ingredients()->first()->ingredient_id);
        $this->assertNull(Ingredient::where('key', 'gni')->first());
    }

    public function test_reject_deletes_the_row_but_keeps_the_spec_text(): void
    {
        $spec = $this->specWithCustom('Gni');
        $variant = Ingredient::where('key', 'gni')->first();

        $this->actingAs($this->admin())
            ->postJson(route('admin.ingredients.reject'), ['type' => 'ingredient', 'id' => $variant->id])
            ->assertOk()->assertJson(['ok' => true]);

        $this->assertNull(Ingredient::where('key', 'gni')->first(), 'vocab row deleted');

        $row = $spec->ingredients()->first();
        $this->assertNull($row->ingredient_id, 'FK unlinked');
        $this->assertSame('Gni', $row->spirit_type, 'typed text preserved on the spec');
    }
}
