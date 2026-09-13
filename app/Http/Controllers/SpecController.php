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

        $specs = Spec::query()
            ->where('is_public', true)
            ->when($category, fn ($q) => $q->where('category', $category))
            ->with(['user', 'ingredients'])
            ->orderByDesc('saves_count')
            ->latest()
            ->paginate(24);

        return view('specs.index', compact('specs', 'category'));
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
                'user_id'   => auth()->id(),
                'title'     => $validated['title'],
                'slug'      => $this->uniqueSlug($validated['title']),
                'category'  => $validated['category'] ?? null,
                'glass'     => $validated['glass'] ?? null,
                'method'    => $validated['method'] ?? null,
                'garnish'   => $validated['garnish'] ?? null,
                'notes'     => $validated['notes'] ?? null,
                'is_public' => $request->boolean('is_public'),
            ]);

            foreach ($ingredients as $i => $ingredient) {
                $spec->ingredients()->create([
                    'measure'  => $ingredient['measure'],
                    'name'     => $ingredient['name'],
                    'position' => $i,
                ]);
            }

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

        return view('specs.show', compact('spec'));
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
                'title'     => $validated['title'],
                'category'  => $validated['category'] ?? null,
                'glass'     => $validated['glass'] ?? null,
                'method'    => $validated['method'] ?? null,
                'garnish'   => $validated['garnish'] ?? null,
                'notes'     => $validated['notes'] ?? null,
                'is_public' => $request->boolean('is_public'),
            ]);

            $spec->ingredients()->delete();

            foreach ($ingredients as $i => $ingredient) {
                $spec->ingredients()->create([
                    'measure'  => $ingredient['measure'],
                    'name'     => $ingredient['name'],
                    'position' => $i,
                ]);
            }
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
            'title'              => ['required', 'string', 'max:255'],
            'category'           => ['nullable', 'string', 'max:100'],
            'glass'              => ['nullable', 'string', 'max:100'],
            'method'             => ['nullable', 'string', 'max:100'],
            'garnish'            => ['nullable', 'string', 'max:255'],
            'notes'              => ['nullable', 'string', 'max:2000'],
            'is_public'          => ['nullable', 'boolean'],
            'ingredients'        => ['required', 'array', 'min:1'],
            'ingredients.*.measure' => ['nullable', 'string', 'max:50'],
            'ingredients.*.name'    => ['nullable', 'string', 'max:255'],
        ]);
    }

    // Drop blank rows; keep only ingredients that actually have a name.
    protected function cleanIngredients(array $ingredients): array
    {
        return collect($ingredients)
            ->map(fn ($row) => [
                'measure' => isset($row['measure']) ? trim((string) $row['measure']) : null,
                'name'    => isset($row['name']) ? trim((string) $row['name']) : '',
            ])
            ->filter(fn ($row) => $row['name'] !== '')
            ->values()
            ->all();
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
