<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\Spec;
use App\Models\User;
use Database\Seeders\VocabularySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class VocabModerationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(VocabularySeeder::class);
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

    public function test_verify_marks_a_custom_as_verified(): void
    {
        $this->specWithCustom('Gni');
        $this->assertFalse((bool) Ingredient::where('key', 'gni')->first()->verified);

        Artisan::call('vocab:verify', ['name' => 'gni']);

        $this->assertTrue((bool) Ingredient::where('key', 'gni')->first()->verified);
    }

    public function test_merge_repoints_specs_and_deletes_the_variant(): void
    {
        $spec = $this->specWithCustom('Gni');          // typo, becomes unverified "Gni"
        $gin = Ingredient::where('key', 'gin')->first(); // canonical, seeded

        Artisan::call('vocab:merge', ['from' => 'Gni', 'into' => 'Gin']);

        $row = $spec->ingredients()->first();
        $this->assertSame($gin->id, $row->ingredient_id, 'spec repointed to canonical');
        $this->assertSame('Gin', $row->spirit_type, 'stored string rewritten to canonical');
        $this->assertNull(Ingredient::where('key', 'gni')->first(), 'variant deleted');
    }

    public function test_merge_into_a_nonexistent_target_fails_and_changes_nothing(): void
    {
        $this->specWithCustom('Gni');

        $code = Artisan::call('vocab:merge', ['from' => 'Gni', 'into' => 'Nonexistent Thing']);

        $this->assertSame(1, $code, 'returns failure');
        $this->assertNotNull(Ingredient::where('key', 'gni')->first(), 'variant untouched');
    }
}
