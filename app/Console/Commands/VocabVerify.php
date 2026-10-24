<?php

namespace App\Console\Commands;

use App\Models\Bottle;
use App\Models\Ingredient;
use App\Services\VocabularyModerator;
use Illuminate\Console\Command;

/**
 * Marks a custom ingredient (or bottle) as verified, so it starts appearing in the form's suggestions.
 */
class VocabVerify extends Command
{
    protected $signature = 'vocab:verify {name : The exact ingredient/bottle name} {--bottle : Verify a bottle instead of an ingredient}';

    protected $description = 'Verify a custom ingredient or bottle so it becomes a suggestion.';

    public function handle(): int
    {
        $isBottle = (bool) $this->option('bottle');
        $model = $isBottle ? Bottle::class : Ingredient::class;
        $type = $isBottle ? 'bottle' : 'ingredient';

        $row = $model::where('key', $model::keyFor($this->argument('name')))->first();

        if (! $row) {
            $this->error("No {$type} found matching \"{$this->argument('name')}\".");

            return self::FAILURE;
        }

        if ($row->verified) {
            $this->line("Already verified: {$row->name}");

            return self::SUCCESS;
        }

        VocabularyModerator::verify($row);

        $this->info("Verified {$type}: {$row->name} — it will now be suggested.");

        return self::SUCCESS;
    }
}
