<?php

namespace App\Http\Controllers;

use App\Models\Spec;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SpecController extends Controller
{
    // Public browse of the library (read-only for logged-out visitors).
    public function index(Request $request)
    {
        $category = $request->query('category');
        $q = trim((string) $request->query('q', ''));

        $query = Spec::query()
            ->where('is_public', true)
            ->when($category, fn ($qq) => $qq->where('category', $category))
            ->with(['user', 'ingredients']);

        if ($q !== '') {
            $this->applySearch($query, $q);
            $this->applyRelevance($query, $q);
        }

        $specs = $query
            ->orderByDesc('saves_count')
            ->latest()
            ->paginate(24)
            ->withQueryString();

        return view('specs.index', compact('specs', 'category', 'q'));
    }

    // Live autocomplete for the search bar — a small JSON list of matching specs.
    public function search(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        if ($q === '') {
            return response()->json([]);
        }

        $query = Spec::query()->where('is_public', true)->with('user');
        $this->applySearch($query, $q);
        $this->applyRelevance($query, $q);

        $results = $query
            ->orderByDesc('saves_count')
            ->limit(8)
            ->get()
            ->map(fn (Spec $spec) => [
                'title'    => $spec->title,
                'user'     => '@'.($spec->user->username ?? 'unknown'),
                'category' => $spec->category,
                'url'      => route('specs.show', $spec),
            ]);

        return response()->json($results);
    }

    // Match a query against title, category, base spirit, and ingredient names.
    // lower()+LIKE keeps it case-insensitive on both SQLite (local) and PostgreSQL (prod).
    protected function applySearch($query, string $q): void
    {
        $like = '%'.strtolower($q).'%';

        $query->where(function ($w) use ($like) {
            $w->whereRaw('lower(title) like ?', [$like])
                ->orWhereRaw("lower(coalesce(category, '')) like ?", [$like])
                ->orWhereRaw("lower(coalesce(base_spirit, '')) like ?", [$like])
                ->orWhereHas('ingredients', function ($iq) use ($like) {
                    $iq->whereRaw("lower(coalesce(spirit_type, '')) like ?", [$like])
                        ->orWhereRaw("lower(coalesce(bottle, '')) like ?", [$like]);
                });
        });
    }

    // Rank exact title first, then title-starts-with, then title-contains, then the rest.
    protected function applyRelevance($query, string $q): void
    {
        $lower = strtolower($q);

        $query->orderByRaw(
            'case when lower(title) = ? then 0 when lower(title) like ? then 1 when lower(title) like ? then 2 else 3 end',
            [$lower, $lower.'%', '%'.$lower.'%'],
        );
    }

    public function create()
    {
        return view('specs.create');
    }

    public function store(Request $request)
    {
        $validated = $this->validateSpec($request);
        $ingredients = $this->cleanIngredients($validated['ingredients'] ?? []);

        if (empty($ingredients)) {
            return back()->withErrors(['ingredients' => 'Add at least one ingredient.'])->withInput();
        }

        $spec = DB::transaction(function () use ($request, $validated, $ingredients) {
            $spec = Spec::create([
                'user_id'     => auth()->id(),
                'title'       => $validated['title'],
                'slug'        => $this->uniqueSlug($validated['title']),
                'category'    => $validated['category'] ?? null,
                'glass'       => $validated['glass'] ?? null,
                'base_spirit' => $this->deriveBaseSpirit($ingredients),
                'method'      => $validated['method'] ?? null,
                'garnish'     => $validated['garnish'] ?? null,
                'notes'       => $validated['notes'] ?? null,
                'is_public'   => $request->boolean('is_public'),
            ]);

            $this->syncIngredients($spec, $ingredients);

            return $spec;
        });

        return redirect()->route('specs.show', $spec);
    }

    // Public unless private, in which case only the owner may view.
    public function show(Spec $spec)
    {
        if (! $spec->is_public) {
            abort_unless(auth()->id() === $spec->user_id, 403);
        }

        $spec->load(['user', 'ingredients']);

        $isSaved = auth()->check() && auth()->user()->savedSpecs()->whereKey($spec->id)->exists();

        return view('specs.show', compact('spec', 'isSaved'));
    }

    public function edit(Spec $spec)
    {
        abort_unless($spec->user_id === auth()->id(), 403);

        $spec->load('ingredients');

        return view('specs.create', compact('spec'));
    }

    public function update(Request $request, Spec $spec)
    {
        abort_unless($spec->user_id === auth()->id(), 403);

        $validated = $this->validateSpec($request);
        $ingredients = $this->cleanIngredients($validated['ingredients'] ?? []);

        if (empty($ingredients)) {
            return back()->withErrors(['ingredients' => 'Add at least one ingredient.'])->withInput();
        }

        DB::transaction(function () use ($request, $spec, $validated, $ingredients) {
            $spec->update([
                'title'       => $validated['title'],
                'category'    => $validated['category'] ?? null,
                'glass'       => $validated['glass'] ?? null,
                'base_spirit' => $this->deriveBaseSpirit($ingredients),
                'method'      => $validated['method'] ?? null,
                'garnish'     => $validated['garnish'] ?? null,
                'notes'       => $validated['notes'] ?? null,
                'is_public'   => $request->boolean('is_public'),
            ]);

            $spec->ingredients()->delete();
            $this->syncIngredients($spec, $ingredients);
        });

        return redirect()->route('specs.show', $spec);
    }

    public function destroy(Spec $spec)
    {
        abort_unless($spec->user_id === auth()->id(), 403);

        $spec->delete();

        return redirect()->route('specs.index');
    }

    // Toggle a spec on/off the current user's shelf and keep saves_count in sync.
    public function toggleSave(Spec $spec)
    {
        abort_unless($spec->is_public || $spec->user_id === auth()->id(), 403);

        auth()->user()->savedSpecs()->toggle($spec->id);

        // saves_count is intentionally not mass-assignable, so set it directly.
        $spec->saves_count = $spec->savers()->count();
        $spec->save();

        return back();
    }

    protected function validateSpec(Request $request): array
    {
        return $request->validate([
            'title'                     => ['required', 'string', 'max:255'],
            'category'                  => ['nullable', 'string', 'max:100'],
            'glass'                     => ['nullable', 'string', 'max:100'],
            'method'                    => ['nullable', 'string', 'max:100'],
            'garnish'                   => ['nullable', 'string', 'max:255'],
            'notes'                     => ['nullable', 'string', 'max:2000'],
            'is_public'                 => ['nullable', 'boolean'],
            'ingredients'               => ['required', 'array', 'min:1'],
            'ingredients.*.amount'      => ['nullable', 'numeric', 'min:0'],
            'ingredients.*.unit'        => ['nullable', 'string', 'max:20'],
            'ingredients.*.spirit_type' => ['nullable', 'string', 'max:100'],
            'ingredients.*.bottle'      => ['nullable', 'string', 'max:150'],
            'ingredients.*.custom'      => ['nullable', 'boolean'],
        ]);
    }

    // Normalize rows and drop any that name neither a spirit type nor a bottle.
    protected function cleanIngredients(array $ingredients): array
    {
        return collect($ingredients)
            ->map(fn ($row) => [
                'amount'      => isset($row['amount']) && $row['amount'] !== '' ? (float) $row['amount'] : null,
                'unit'        => isset($row['unit']) && $row['unit'] !== '' ? trim((string) $row['unit']) : null,
                'spirit_type' => isset($row['spirit_type']) ? trim((string) $row['spirit_type']) : '',
                'bottle'      => isset($row['bottle']) && trim((string) $row['bottle']) !== '' ? trim((string) $row['bottle']) : null,
                'is_custom'   => filter_var($row['custom'] ?? false, FILTER_VALIDATE_BOOLEAN),
            ])
            ->filter(fn ($row) => $row['spirit_type'] !== '' || $row['bottle'] !== null)
            ->values()
            ->all();
    }

    // Persist cleaned ingredient rows against a spec in order.
    protected function syncIngredients(Spec $spec, array $ingredients): void
    {
        foreach ($ingredients as $i => $ingredient) {
            $spec->ingredients()->create([
                'amount'      => $ingredient['amount'],
                'unit'        => $ingredient['unit'],
                'spirit_type' => $ingredient['spirit_type'] !== '' ? $ingredient['spirit_type'] : null,
                'bottle'      => $ingredient['bottle'],
                'is_custom'   => $ingredient['is_custom'],
                'position'    => $i,
            ]);
        }
    }

    // Base spirit = the first ingredient that names a spirit type. Powers feed grouping.
    protected function deriveBaseSpirit(array $ingredients): ?string
    {
        foreach ($ingredients as $ingredient) {
            if (! empty($ingredient['spirit_type'])) {
                return $ingredient['spirit_type'];
            }
        }

        return null;
    }

    protected function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'spec';
        $slug = $base;
        $n = 1;

        while (Spec::where('slug', $slug)->exists()) {
            $slug = $base.'-'.(++$n);
        }

        return $slug;
    }
}
