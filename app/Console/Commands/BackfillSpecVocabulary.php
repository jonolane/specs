<?php

namespace App\Console\Commands;

use App\Models\Bottle;
use App\Models\Ingredient;
use App\Models\SpecIngredient;
use Illuminate\Console\Command;

/**
 * Links existing spec_ingredient rows to the canonical vocabulary: finds (or creates) the matching
 * Ingredient/Bottle by normalized key, sets the FK, and rewrites the stored string to the canonical
 * spelling/casing. Unknown names are created as unverified vocabulary entries (remembered, not yet
 * suggested). Idempotent and --dry-run-able.
 *
 * Run `specs:normalize-bottles` FIRST so single-maker products sitting in the bottle field are moved
 * to the ingredient field before this links them.
 */
class BackfillSpecVocabulary extends Command
{
    protected $signature = 'specs:backfill-vocabulary {--dry-run : Report what would change without saving}';

    protected $description = 'Link existing spec ingredients to the canonical ingredient/bottle vocabulary.';

    public function handle(): int
    {
        $dry = (bool) $this->option('dry-run');
        $linkedIng = 0;
        $linkedBottle = 0;
        $createdIng = 0;
        $createdBottle = 0;

        SpecIngredient::with('spec:id,user_id')->chunkById(300, function ($rows) use ($dry, &$linkedIng, &$linkedBottle, &$createdIng, &$createdBottle) {
            foreach ($rows as $row) {
                $userId = $row->spec?->user_id;
                $dirty = false;

                $spirit = trim((string) $row->spirit_type);
                if ($spirit !== '') {
                    [$ing, $created] = $this->resolveIngredient($spirit, $userId, $dry);
                    $createdIng += $created ? 1 : 0;
                    if ($ing) {
                        if ($row->ingredient_id !== $ing->id) { $row->ingredient_id = $ing->id; $dirty = true; $linkedIng++; }
                        if ($row->spirit_type !== $ing->name) { $row->spirit_type = $ing->name; $dirty = true; }
                    }
                }

                $bottle = trim((string) $row->bottle);
                if ($bottle !== '') {
                    [$bot, $created] = $this->resolveBottle($bottle, $row->ingredient_id, $userId, $dry);
                    $createdBottle += $created ? 1 : 0;
                    if ($bot) {
                        if ($row->bottle_id !== $bot->id) { $row->bottle_id = $bot->id; $dirty = true; $linkedBottle++; }
                        if ($row->bottle !== $bot->name) { $row->bottle = $bot->name; $dirty = true; }
                    }
                }

                if ($dirty && ! $dry) {
                    $row->save();
                }
            }
        });

        $this->newLine();
        $this->info(($dry ? '[dry run] ' : '').sprintf(
            'Ingredients: %d linked, %d new unverified. Bottles: %d linked, %d new unverified.',
            $linkedIng, $createdIng, $linkedBottle, $createdBottle
        ));

        return self::SUCCESS;
    }

    /** @return array{0: ?Ingredient, 1: bool} [model, wasCreated] */
    private function resolveIngredient(string $name, ?int $userId, bool $dry): array
    {
        $key = Ingredient::keyFor($name);
        $ing = Ingredient::where('key', $key)->first();
        if ($ing) {
            return [$ing, false];
        }
        if ($dry) {
            $this->line("  + ingredient (new, unverified): \"{$name}\"");
            return [null, true];
        }
        return [Ingredient::create([
            'name' => preg_replace('/\s+/', ' ', trim($name)),
            'key' => $key,
            'verified' => false,
            'created_by_user_id' => $userId,
        ]), true];
    }

    /** @return array{0: ?Bottle, 1: bool} [model, wasCreated] */
    private function resolveBottle(string $name, ?int $ingredientId, ?int $userId, bool $dry): array
    {
        $key = Bottle::keyFor($name);
        $bot = Bottle::where('key', $key)->first();
        if ($bot) {
            return [$bot, false];
        }
        if ($dry) {
            $this->line("  + bottle (new, unverified): \"{$name}\"");
            return [null, true];
        }
        return [Bottle::create([
            'name' => preg_replace('/\s+/', ' ', trim($name)),
            'key' => $key,
            'ingredient_id' => $ingredientId,
            'verified' => false,
            'created_by_user_id' => $userId,
        ]), true];
    }
}
