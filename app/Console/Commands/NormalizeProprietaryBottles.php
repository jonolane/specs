<?php

namespace App\Console\Commands;

use App\Models\SpecIngredient;
use Illuminate\Console\Command;

class NormalizeProprietaryBottles extends Command
{
    protected $signature = 'specs:normalize-bottles {--dry-run : Show what would change without saving}';

    protected $description = 'Move single-maker products (Campari, Bénédictine…) out of the Bottle field '
        .'and into the Ingredient field, matching the current form behavior.';

    public function handle(): int
    {
        // Same source of truth the form uses, lowercased for matching.
        $proprietary = collect(config('specs.proprietary_ingredients', []))
            ->map(fn ($n) => mb_strtolower(trim($n)))
            ->all();

        $dry = (bool) $this->option('dry-run');
        $moved = 0;
        $skipped = 0;

        SpecIngredient::query()
            ->whereNotNull('bottle')
            ->where('bottle', '!=', '')
            ->chunkById(200, function ($rows) use ($proprietary, $dry, &$moved, &$skipped) {
                foreach ($rows as $ing) {
                    if (! in_array(mb_strtolower(trim($ing->bottle)), $proprietary, true)) {
                        continue;
                    }

                    $spirit = trim((string) $ing->spirit_type);

                    // Safe to promote when the ingredient slot is empty, or already holds the same thing.
                    if ($spirit === '' || mb_strtolower($spirit) === mb_strtolower(trim($ing->bottle))) {
                        $this->line(sprintf(
                            '  spec #%d: bottle "%s" → ingredient%s',
                            $ing->spec_id, $ing->bottle, $spirit === '' ? '' : ' (dedup)'
                        ));
                        if (! $dry) {
                            $ing->spirit_type = $ing->bottle;
                            $ing->bottle = null;
                            $ing->save();
                        }
                        $moved++;
                    } else {
                        $this->warn(sprintf(
                            '  spec #%d: has ingredient "%s" AND bottle "%s" — left as-is (review manually)',
                            $ing->spec_id, $spirit, $ing->bottle
                        ));
                        $skipped++;
                    }
                }
            });

        $this->newLine();
        $this->info(($dry ? '[dry run] would move ' : 'Moved ').$moved.' proprietary bottle(s) into the ingredient field.');
        if ($skipped) {
            $this->warn($skipped.' row(s) skipped (ingredient + bottle both set) — listed above.');
        }

        return self::SUCCESS;
    }
}
