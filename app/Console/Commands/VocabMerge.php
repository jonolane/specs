<?php

namespace App\Console\Commands;

use App\Models\Bottle;
use App\Models\Ingredient;
use App\Models\SpecIngredient;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Merges a variant/typo into a canonical entry: repoints every spec that used the variant at the
 * canonical one, rewrites the stored strings to the canonical name, moves any child bottles over
 * (for ingredient merges), then deletes the variant. Idempotent-ish and --dry-run-able.
 */
class VocabMerge extends Command
{
    protected $signature = 'vocab:merge {from : The variant/typo to remove} {into : The canonical entry to keep}'
        .' {--bottle : Merge bottles instead of ingredients} {--dry-run : Report without changing anything}';

    protected $description = 'Merge a variant ingredient/bottle into a canonical one and fix the specs that used it.';

    public function handle(): int
    {
        $isBottle = (bool) $this->option('bottle');
        $dry = (bool) $this->option('dry-run');
        $model = $isBottle ? Bottle::class : Ingredient::class;
        $fk = $isBottle ? 'bottle_id' : 'ingredient_id';
        $strCol = $isBottle ? 'bottle' : 'spirit_type';
        $type = $isBottle ? 'bottle' : 'ingredient';

        $fromKey = $model::keyFor($this->argument('from'));
        $intoKey = $model::keyFor($this->argument('into'));

        if ($fromKey === $intoKey) {
            $this->error('"from" and "into" are the same entry.');

            return self::FAILURE;
        }

        $source = $model::where('key', $fromKey)->first();
        $target = $model::where('key', $intoKey)->first();

        if (! $source) {
            $this->error("No {$type} found matching \"{$this->argument('from')}\".");

            return self::FAILURE;
        }
        if (! $target) {
            $this->error("Target {$type} \"{$this->argument('into')}\" doesn't exist yet — verify/create it first.");

            return self::FAILURE;
        }

        $specCount = SpecIngredient::where($fk, $source->id)->count();
        $childBottles = $isBottle ? 0 : Bottle::where('ingredient_id', $source->id)->count();

        $this->line(sprintf(
            '%sMerging %s "%s" → "%s": %d spec row(s)%s will be repointed, then "%s" deleted.',
            $dry ? '[dry run] ' : '', $type, $source->name, $target->name, $specCount,
            $isBottle ? '' : ", {$childBottles} bottle(s)", $source->name
        ));

        if ($dry) {
            return self::SUCCESS;
        }

        DB::transaction(function () use ($fk, $strCol, $isBottle, $source, $target) {
            SpecIngredient::where($fk, $source->id)->update([$fk => $target->id, $strCol => $target->name]);

            if (! $isBottle) {
                Bottle::where('ingredient_id', $source->id)->update(['ingredient_id' => $target->id]);
            }

            $source->delete();
        });

        $this->info("Done. \"{$source->name}\" merged into \"{$target->name}\".");

        return self::SUCCESS;
    }
}
