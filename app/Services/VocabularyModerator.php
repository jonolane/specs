<?php

namespace App\Services;

use App\Models\Bottle;
use App\Models\Ingredient;
use App\Models\SpecIngredient;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * The single source of truth for vocabulary moderation (verify / merge / reject), shared by the CLI
 * commands (vocab:verify, vocab:merge) and the admin ingredient-review UI so both do exactly the same
 * thing to the database.
 *
 * The spec_ingredients FKs are nullOnDelete and the stored spirit_type/bottle strings are a display
 * cache, so deleting a vocabulary row never removes an ingredient from anyone's recipe — the text stays.
 */
class VocabularyModerator
{
    /** Mark a vocabulary row verified so it begins appearing as a suggestion. */
    public static function verify(Model $row): void
    {
        if (! $row->verified) {
            $row->verified = true;
            $row->save();
        }
    }

    /**
     * Merge $source into the entry named $intoName: repoint every spec row that used the source at the
     * target, rewrite the stored display strings to the target's name, move child bottles over (for
     * ingredient merges), then delete the source.
     *
     * When the target name doesn't exist yet: if $createTarget is true it's created (verified, inheriting
     * the source's kind/parent); otherwise the merge is refused. An existing target is verified in passing.
     *
     * @return array{0: ?Model, 1: int}  [target, specRowsRepointed]. target is null when the merge was
     *                                    refused (same entry, or missing target with $createTarget false).
     */
    public static function merge(Model $source, string $intoName, bool $isBottle, bool $createTarget = false): array
    {
        $modelClass = $isBottle ? Bottle::class : Ingredient::class;
        $fk = $isBottle ? 'bottle_id' : 'ingredient_id';
        $strCol = $isBottle ? 'bottle' : 'spirit_type';

        $intoName = preg_replace('/\s+/', ' ', trim($intoName));
        $intoKey = $modelClass::keyFor($intoName);

        if ($intoKey === '' || $intoKey === $source->key) {
            return [null, 0];
        }

        $target = $modelClass::where('key', $intoKey)->first();

        if (! $target) {
            if (! $createTarget) {
                return [null, 0];
            }

            $attrs = ['name' => $intoName, 'key' => $intoKey, 'verified' => true];
            if ($isBottle) {
                $attrs['ingredient_id'] = $source->ingredient_id;
            } else {
                $attrs['kind'] = $source->kind;
                $attrs['is_proprietary'] = $source->is_proprietary;
            }
            $target = $modelClass::create($attrs);
        } else {
            self::verify($target);
        }

        $specCount = SpecIngredient::where($fk, $source->id)->count();

        DB::transaction(function () use ($fk, $strCol, $isBottle, $source, $target) {
            SpecIngredient::where($fk, $source->id)->update([$fk => $target->id, $strCol => $target->name]);

            if (! $isBottle) {
                Bottle::where('ingredient_id', $source->id)->update(['ingredient_id' => $target->id]);
            }

            $source->delete();
        });

        return [$target, $specCount];
    }

    /**
     * Reject a pending entry: unlink it from every spec that used it (keeping the typed text), orphan any
     * child bottles (ingredient case), then delete the vocabulary row so it's never suggested again.
     *
     * @return int  how many spec rows referenced it (now unlinked free text).
     */
    public static function reject(Model $row, bool $isBottle): int
    {
        $fk = $isBottle ? 'bottle_id' : 'ingredient_id';
        $count = SpecIngredient::where($fk, $row->id)->count();

        DB::transaction(function () use ($fk, $isBottle, $row) {
            SpecIngredient::where($fk, $row->id)->update([$fk => null]);

            if (! $isBottle) {
                Bottle::where('ingredient_id', $row->id)->update(['ingredient_id' => null]);
            }

            $row->delete();
        });

        return $count;
    }
}
