<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bottle;
use App\Models\Ingredient;
use App\Models\SpecIngredient;
use App\Services\VocabularyModerator;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Admin-only review queue for unverified custom ingredients/bottles. Reads the same "pending by usage"
 * data the vocab:pending command shows, and its actions delegate to VocabularyModerator so the web UI
 * and the CLI stay in lockstep. Gated by the `admin` middleware (see routes/web.php).
 */
class IngredientReviewController extends Controller
{
    public function index()
    {
        return view('admin.ingredients', [
            'ingredients' => $this->pending(false),
            'bottles' => $this->pending(true),
            // Verified names power the "Merge into…" autocomplete (scoped to each kind).
            'verifiedIngredients' => Ingredient::where('verified', true)->orderBy('name')->pluck('name')->all(),
            'verifiedBottles' => Bottle::where('verified', true)->orderBy('name')->pluck('name')->all(),
        ]);
    }

    public function verify(Request $request)
    {
        [$row] = $this->resolve($request);

        VocabularyModerator::verify($row);

        return response()->json(['ok' => true]);
    }

    public function merge(Request $request)
    {
        [$row, $isBottle] = $this->resolve($request);

        $into = $request->validate(['into' => 'required|string|max:120'])['into'];

        [$target, $repointed] = VocabularyModerator::merge($row, $into, $isBottle, createTarget: true);

        if (! $target) {
            return response()->json(['ok' => false, 'error' => 'That merge target isn’t valid.'], 422);
        }

        return response()->json(['ok' => true, 'target' => $target->name, 'repointed' => $repointed]);
    }

    public function reject(Request $request)
    {
        [$row, $isBottle] = $this->resolve($request);

        $unlinked = VocabularyModerator::reject($row, $isBottle);

        return response()->json(['ok' => true, 'unlinked' => $unlinked]);
    }

    /** Validate {type, id} and load the vocabulary row. @return array{0: \Illuminate\Database\Eloquent\Model, 1: bool} */
    private function resolve(Request $request): array
    {
        $data = $request->validate([
            'type' => 'required|in:ingredient,bottle',
            'id' => 'required|integer',
        ]);

        $isBottle = $data['type'] === 'bottle';
        $model = $isBottle ? Bottle::class : Ingredient::class;

        return [$model::findOrFail($data['id']), $isBottle];
    }

    /** Unverified entries of one kind, enriched with usage stats, who added them, and a typo suggestion. */
    private function pending(bool $isBottle): Collection
    {
        $fk = $isBottle ? 'bottle_id' : 'ingredient_id';
        $model = $isBottle ? Bottle::class : Ingredient::class;

        $rows = $model::where('verified', false)->with('creator')->get();

        if ($rows->isEmpty()) {
            return collect();
        }

        $ids = $rows->pluck('id');

        $specs = SpecIngredient::selectRaw("$fk as id, count(*) as c")
            ->whereIn($fk, $ids)->groupBy($fk)->pluck('c', 'id');

        $people = SpecIngredient::join('specs', 'specs.id', '=', 'spec_ingredients.spec_id')
            ->whereIn("spec_ingredients.$fk", $ids)
            ->selectRaw("spec_ingredients.$fk as id, count(distinct specs.user_id) as c")
            ->groupBy("spec_ingredients.$fk")->pluck('c', 'id');

        $titles = SpecIngredient::join('specs', 'specs.id', '=', 'spec_ingredients.spec_id')
            ->whereIn("spec_ingredients.$fk", $ids)
            ->get(["spec_ingredients.$fk as id", 'specs.title'])
            ->groupBy('id')
            ->map(fn ($g) => $g->pluck('title')->filter()->unique()->take(4)->values()->all());

        $verified = $model::where('verified', true)->pluck('name')->all();

        return $rows->map(fn ($m) => [
            'id' => $m->id,
            'type' => $isBottle ? 'bottle' : 'ingredient',
            'name' => $m->name,
            'kind' => $isBottle ? 'bottle' : ($m->kind ?: 'ingredient'),
            'specs' => (int) ($specs[$m->id] ?? 0),
            'people' => (int) ($people[$m->id] ?? 0),
            'by' => $m->creator?->username,
            'appears' => $titles[$m->id] ?? [],
            'match' => $this->closestVerified($m->name, $verified),
        ])->sortByDesc('specs')->values();
    }

    /** The nearest verified name by edit distance, but only when it's close enough to be a likely typo. */
    private function closestVerified(string $name, array $verified): ?string
    {
        $needle = mb_strtolower($name);
        $best = null;
        $bestDistance = PHP_INT_MAX;

        foreach ($verified as $candidate) {
            $distance = levenshtein($needle, mb_strtolower($candidate));
            if ($distance > 0 && $distance < $bestDistance) {
                $bestDistance = $distance;
                $best = $candidate;
            }
        }

        $threshold = max(2, (int) floor(mb_strlen($needle) * 0.25));

        return ($best !== null && $bestDistance <= $threshold) ? $best : null;
    }
}
