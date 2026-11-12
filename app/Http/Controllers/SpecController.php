<?php

namespace App\Http\Controllers;

use App\Models\Bottle;
use App\Models\Drink;
use App\Models\Ingredient;
use App\Models\Spec;
use App\Models\SpecSend;
use App\Models\User;
use App\Notifications\SpecPostedNotification;
use App\Notifications\SpecSavedNotification;
use App\Notifications\SpecSentNotification;
use App\Support\DrinkMatcher;
use App\Support\SpecTagger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SpecController extends Controller
{
    // Public browse of the library (read-only for logged-out visitors).
    // Grouped (one card per drink) when the flag is on; individual specs otherwise.
    public function index(Request $request)
    {
        $category = $request->query('category');
        $q = trim((string) $request->query('q', ''));
        $grouped = (bool) config('specs.grouped_library');

        if ($grouped) {
            $showCat = (bool) config('specs.show_category');
            $tag = $request->query('tag');

            $drinksQuery = Drink::query()
                ->where('specs_count', '>', 0)
                ->when($showCat && $category, fn ($qq) => $qq->where('category', $category))
                // cast(tags as text) so it works on both SQLite (tags stored as TEXT) and
                // PostgreSQL (tags is a real json column, where lower(json) errors out).
                ->when(! $showCat && $tag, fn ($qq) => $qq->whereRaw('lower(cast(tags as text)) like ?', ['%"'.strtolower($tag).'"%']))
                ->with(['topSpec.user', 'topImageSpec']);

            if ($q !== '') {
                $this->applyDrinkSearch($drinksQuery, $q);
                $lower = strtolower($q);
                $drinksQuery->orderByRaw(
                    'case when lower(name) = ? then 0 when lower(name) like ? then 1 else 2 end',
                    [$lower, $lower.'%'],
                );
            }

            // orderByDesc('id') is a STABLE tiebreaker — without it, the many specs_count=1 ties order
            // arbitrarily per page, so pages overlap and infinite-scroll appends duplicate drink cards.
            $drinks = $drinksQuery->orderByDesc('specs_count')->orderByDesc('id')->paginate(12)->withQueryString();

            // Filter chips: categories when the manual field is on, else derived tags.
            $categories = $showCat
                ? Drink::where('specs_count', '>', 0)->whereNotNull('category')->distinct()->orderBy('category')->pluck('category')
                : collect();
            $tags = $showCat
                ? collect()
                : Drink::where('specs_count', '>', 0)->get(['id', 'tags'])->flatMap(fn ($d) => $d->tags ?? [])->unique()->sort()->values();

            return view('specs.index', compact('drinks', 'category', 'q', 'grouped', 'categories', 'tags', 'showCat', 'tag'));
        }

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

        return view('specs.index', compact('specs', 'category', 'q', 'grouped'));
    }

    // Live autocomplete for the search bar. Grouped mode returns drinks (→ drink page);
    // otherwise individual specs (→ spec page).
    public function search(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        if ($q === '') {
            return response()->json([]);
        }

        if (config('specs.grouped_library')) {
            $drinks = Drink::where('specs_count', '>', 0);
            $this->applyDrinkSearch($drinks, $q);
            $lower = strtolower($q);

            $results = $drinks
                ->orderByRaw('case when lower(name) = ? then 0 when lower(name) like ? then 1 else 2 end', [$lower, $lower.'%'])
                ->orderByDesc('specs_count')
                ->limit(8)
                ->get()
                ->map(fn (Drink $d) => [
                    'title'    => $d->name,
                    'user'     => $d->specs_count.' spec'.($d->specs_count === 1 ? '' : 's'),
                    'category' => $d->category,
                    'url'      => route('drinks.show', $d),
                ]);

            return response()->json($results);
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

    // Match a query against a drink's name/category, or any of its public specs.
    protected function applyDrinkSearch($query, string $q): void
    {
        $like = '%'.strtolower($q).'%';

        $query->where(function ($w) use ($like) {
            $w->whereRaw('lower(name) like ?', [$like])
                ->orWhereRaw("lower(coalesce(category, '')) like ?", [$like])
                ->orWhereHas('publicSpecs', function ($sq) use ($like) {
                    $sq->whereRaw('lower(title) like ?', [$like])
                        ->orWhereRaw("lower(coalesce(base_spirit, '')) like ?", [$like])
                        ->orWhereHas('ingredients', function ($iq) use ($like) {
                            $iq->whereRaw("lower(coalesce(spirit_type, '')) like ?", [$like])
                                ->orWhereRaw("lower(coalesce(bottle, '')) like ?", [$like]);
                        });
                });
        });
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

    public function create(Request $request)
    {
        // "Start from this" — pre-fill the form from an existing spec the user may view.
        $from = null;
        if ($fromId = $request->query('from')) {
            $src = Spec::with(['ingredients', 'drink'])->find($fromId);
            if ($src && ($src->is_public || $src->user_id === auth()->id())) {
                $from = $src;
            }
        }

        // "Add your <drink>" — pre-fill just the name (and the drink link) for a new version.
        $prefillTitle = null;
        $prefillDrink = null;
        if (! $from && ($drinkId = $request->query('drink'))) {
            if ($prefillDrink = Drink::find($drinkId)) {
                $prefillTitle = $prefillDrink->name;
            }
        }

        $vocab = $this->vocabularyPayload();

        return view('specs.create', compact('from', 'prefillTitle', 'prefillDrink', 'vocab'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateSpec($request);
        $validated['title'] = preg_replace('/\s+/', ' ', trim($validated['title'])); // tidy for display, slug & drink name
        $ingredients = $this->resolveVocabulary($this->cleanIngredients($validated['ingredients'] ?? []));

        if (empty($ingredients)) {
            return back(303)->withErrors(['ingredients' => 'Add at least one ingredient.'])->withInput();
        }

        $drink = $this->resolveDrink($request, $validated['title'], $validated['category'] ?? null);

        $spec = DB::transaction(function () use ($request, $validated, $ingredients, $drink) {
            $spec = Spec::create([
                'user_id'     => auth()->id(),
                'drink_id'    => $drink->id,
                'title'       => $validated['title'],
                'slug'        => $this->uniqueSlug($validated['title']),
                'category'    => $validated['category'] ?? null,
                'glass'       => ($validated['glass'] ?? null) ?: 'Any Glass',
                'base_spirit' => $this->deriveBaseSpirit($ingredients),
                'method'      => $this->tidySentence($validated['method'] ?? null),
                'garnish'     => $this->tidySentence($validated['garnish'] ?? null),
                'notes'       => $validated['notes'] ?? null,
                'is_public'   => $request->boolean('is_public'),
            ]);

            $this->syncIngredients($spec, $ingredients);

            return $spec;
        });

        $this->syncSpecImage($request, $spec);

        $this->retagSpec($spec);
        $drink->recountSpecs();
        $drink->recomputeTags();

        // Tell the author's followers about a newly-posted public spec.
        if ($spec->is_public) {
            $author = auth()->user();
            foreach ($author->followers as $follower) {
                $follower->notify(new SpecPostedNotification($author, $spec));
            }
        }

        $this->warmShareCard($spec);

        return redirect()->route('specs.show', $spec, 303);
    }

    /**
     * Apply an optional photo upload (or removal) to a spec. Uploads go to the avatar disk (R2 in
     * prod) under spec-images/{id}; a removed/replaced file is deleted. Hosted files only — external
     * URLs (drink images) are never touched here. No-op when the form sent neither a file nor a remove.
     */
    private function syncSpecImage(Request $request, Spec $spec): void
    {
        $disk = config('specs.avatar_disk', 'public');

        $deleteExisting = function () use ($disk, $spec) {
            if ($spec->image_path && ! str_starts_with($spec->image_path, 'http')) {
                Storage::disk($disk)->delete($spec->image_path);
            }
        };

        if ($request->boolean('remove_image')) {
            $deleteExisting();
            $spec->image_path = null;
            $spec->save();
        } elseif ($request->hasFile('image')) {
            $this->storeSpecPhoto($spec, $request->file('image'));
        }
    }

    /** Process (EXIF-orient + downscale + re-encode JPEG) and store an uploaded photo on a spec, replacing
     *  any existing one. Shared by the form save and the inline "Add photo" endpoint. */
    private function storeSpecPhoto(Spec $spec, \Illuminate\Http\UploadedFile $file): void
    {
        $disk = config('specs.avatar_disk', 'public');
        if ($spec->image_path && ! str_starts_with($spec->image_path, 'http')) {
            Storage::disk($disk)->delete($spec->image_path);
        }
        $bytes = \App\Services\ImageProcessor::process(file_get_contents($file->getRealPath()), $file->getRealPath());
        if ($bytes !== null) {
            $path = 'spec-images/'.$spec->id.'/'.Str::random(12).'.jpg';
            Storage::disk($disk)->put($path, $bytes);
        } else {
            $path = $file->store('spec-images/'.$spec->id, $disk); // undecodable — store original
        }
        $spec->image_path = $path;
        $spec->save();
    }

    /** Inline photo upload (from the My Shelf "Add photo" affordance). Owner/admin only; returns the URL. */
    public function uploadPhoto(Request $request, Spec $spec)
    {
        abort_unless($spec->canBeManagedBy(auth()->user()), 403);
        $request->validate(
            ['image' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:8192']],
            $this->imageMessages(),
        );

        $this->storeSpecPhoto($spec, $request->file('image'));
        $this->warmShareCard($spec->fresh());

        return response()->json(['image' => $spec->fresh()->imageUrl()]);
    }

    /** Pre-generate the share card so the first text/link preview is instant (no cold-start on the scraper). */
    private function warmShareCard(Spec $spec): void
    {
        if (app()->runningUnitTests()) {
            return; // keep the suite fast + clean; the generation path is covered by SpecShareTest
        }

        try {
            \App\Services\SpecShareImage::cache($spec->fresh());
        } catch (\Throwable $e) {
            report($e); // never let card generation block a save; it'll lazily generate on first request
        }
    }

    // Public unless private, in which case only the owner may view.
    public function show(Spec $spec)
    {
        if (! $spec->is_public) {
            abort_unless(auth()->id() === $spec->user_id, 403);
        }

        $spec->load(['user', 'ingredients', 'drink']);

        $isSaved = auth()->check() && auth()->user()->savedSpecs()->whereKey($spec->id)->exists();

        // Rich link-preview card for this spec (also the image shared via text). Cache-busted so a
        // regenerated card isn't masked by a stale browser/scraper cache at the same URL.
        $ogImageUrl = $spec->shareCardUrl();

        return view('specs.show', compact('spec', 'isSaved', 'ogImageUrl'));
    }

    public function edit(Spec $spec)
    {
        abort_unless($spec->canBeManagedBy(auth()->user()), 403);

        $spec->load(['ingredients', 'drink']);

        $vocab = $this->vocabularyPayload();

        return view('specs.create', compact('spec', 'vocab'));
    }

    public function update(Request $request, Spec $spec)
    {
        abort_unless($spec->canBeManagedBy(auth()->user()), 403);

        $validated = $this->validateSpec($request);
        $validated['title'] = preg_replace('/\s+/', ' ', trim($validated['title'])); // tidy for display, slug & drink name
        $ingredients = $this->resolveVocabulary($this->cleanIngredients($validated['ingredients'] ?? []));

        if (empty($ingredients)) {
            return back(303)->withErrors(['ingredients' => 'Add at least one ingredient.'])->withInput();
        }

        $oldDrinkId = $spec->drink_id;
        $drink = $this->resolveDrink($request, $validated['title'], $validated['category'] ?? null);

        DB::transaction(function () use ($request, $spec, $validated, $ingredients, $drink) {
            $spec->update([
                'drink_id'    => $drink->id,
                'title'       => $validated['title'],
                'category'    => $validated['category'] ?? null,
                'glass'       => ($validated['glass'] ?? null) ?: 'Any Glass',
                'base_spirit' => $this->deriveBaseSpirit($ingredients),
                'method'      => $this->tidySentence($validated['method'] ?? null),
                'garnish'     => $this->tidySentence($validated['garnish'] ?? null),
                'notes'       => $validated['notes'] ?? null,
                'is_public'   => $request->boolean('is_public'),
            ]);

            $spec->ingredients()->delete();
            $this->syncIngredients($spec, $ingredients);
        });

        $this->syncSpecImage($request, $spec);

        $this->retagSpec($spec);
        $drink->recountSpecs();
        $drink->recomputeTags();
        if ($oldDrinkId && $oldDrinkId !== $drink->id) {
            if ($old = Drink::find($oldDrinkId)) {
                $old->recountSpecs();
                $old->recomputeTags();
            }
        }

        $this->warmShareCard($spec);

        return redirect()->route('specs.show', $spec, 303);
    }

    public function destroy(Spec $spec)
    {
        abort_unless($spec->canBeManagedBy(auth()->user()), 403);

        $drink = $spec->drink;
        // Remove any uploaded photo files so deleting a spec doesn't orphan them on the disk.
        Storage::disk(config('specs.avatar_disk', 'public'))->deleteDirectory('spec-images/'.$spec->id);
        $spec->delete();
        $drink?->recountSpecs();
        $drink?->recomputeTags();

        return redirect()->route('specs.index', [], 303);
    }

    // Toggle a spec on/off the current user's shelf and keep saves_count in sync.
    public function toggleSave(Request $request, Spec $spec)
    {
        abort_unless($spec->is_public || $spec->user_id === auth()->id(), 403);

        auth()->user()->savedSpecs()->toggle($spec->id);

        // saves_count is intentionally not mass-assignable, so set it directly.
        $spec->saves_count = $spec->savers()->count();
        $spec->save();

        $saved = auth()->user()->savedSpecs()->whereKey($spec->id)->exists();

        // Notify the owner on a newly-added save (skip self-saves).
        if ($saved && $spec->user_id !== auth()->id()) {
            $spec->user->notify(new SpecSavedNotification(auth()->user(), $spec));
        }

        // AJAX (card buttons) gets JSON so the page doesn't reload/jump; forms fall back to a redirect.
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['saved' => $saved, 'saves_count' => $spec->saves_count]);
        }

        return back(303);
    }

    // Send a spec to people you follow — records a SpecSend (the "Sent to you" inbox) and notifies
    // each recipient. You can forward any public spec, or your own private one.
    public function send(Request $request, Spec $spec)
    {
        abort_unless($spec->is_public || $spec->user_id === auth()->id(), 403);

        $data = $request->validate([
            'recipients'   => ['required', 'array', 'min:1'],
            'recipients.*' => ['integer'],
            'note'         => ['nullable', 'string', 'max:255'],
        ]);

        // Only allow sending to people you actually follow.
        $allowed = auth()->user()->following()
            ->whereIn('users.id', $data['recipients'])->pluck('users.id')->all();
        $note = $data['note'] ?? null;

        DB::transaction(function () use ($allowed, $spec, $note) {
            foreach ($allowed as $rid) {
                SpecSend::create([
                    'sender_id'    => auth()->id(),
                    'recipient_id' => $rid,
                    'spec_id'      => $spec->id,
                    'note'         => $note,
                ]);
            }
            foreach (User::whereIn('id', $allowed)->get() as $recipient) {
                $recipient->notify(new SpecSentNotification(auth()->user(), $spec, $note));
            }
        });

        $sent = count($allowed);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['sent' => $sent]);
        }

        return back(303)->with('toast', $sent ? 'Spec sent' : 'No one to send to.');
    }

    protected function validateSpec(Request $request): array
    {
        return $request->validate([
            'title'                     => ['required', 'string', 'max:255'],
            'drink_id'                  => ['nullable', 'integer', 'exists:drinks,id'],
            'category'                  => ['nullable', 'string', 'max:100'],
            'glass'                     => ['nullable', 'string', 'max:100'],
            'method'                    => ['nullable', 'string', 'max:255'],
            'garnish'                   => ['nullable', 'string', 'max:255'],
            'notes'                     => ['nullable', 'string', 'max:2000'],
            'is_public'                 => ['nullable', 'boolean'],
            'image'                     => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:8192'],
            'remove_image'              => ['nullable', 'boolean'],
            'ingredients'               => ['required', 'array', 'min:1'],
            'ingredients.*.amount'      => ['nullable', 'numeric', 'min:0'],
            'ingredients.*.unit'        => ['nullable', 'string', 'max:20'],
            'ingredients.*.spirit_type' => ['nullable', 'string', 'max:100'],
            'ingredients.*.bottle'      => ['nullable', 'string', 'max:150'],
            'ingredients.*.custom'      => ['nullable', 'boolean'],
        ], $this->imageMessages());
    }

    /**
     * Human, specific messages for the photo field — shared by the spec form and the inline
     * (My Shelf) upload. `uploaded` is Laravel's catch-all for a file that failed at the PHP
     * layer (almost always too big for the server's upload limit, before `max` can even run),
     * so it gets the clearest size hint. The generic fallbacks stay last.
     */
    protected function imageMessages(): array
    {
        return [
            'image.uploaded' => 'That photo couldn’t be uploaded — it may be too large. Try a photo under 8 MB.',
            'image.max'      => 'That photo is too large — keep it under 8 MB.',
            'image.mimes'    => 'That image type isn’t supported — use a JPG, PNG, or WebP.',
            'image.image'    => 'File type not supported — upload a JPG, PNG, or WebP.',
            'image.required' => 'Choose a photo to upload.',
        ];
    }

    // Normalize rows and drop any that name neither a spirit type nor a bottle.
    protected function cleanIngredients(array $ingredients): array
    {
        // Trim + collapse internal whitespace, so "aperol   " never lands as-is (safety net for the
        // client-side tidy-up). Returns '' for an empty value.
        $tidy = fn ($v) => preg_replace('/\s+/', ' ', trim((string) ($v ?? '')));

        return collect($ingredients)
            ->map(fn ($row) => [
                'amount'      => isset($row['amount']) && $row['amount'] !== '' ? (float) $row['amount'] : null,
                'unit'        => isset($row['unit']) && $row['unit'] !== '' ? trim((string) $row['unit']) : null,
                'spirit_type' => $tidy($row['spirit_type'] ?? null),
                'bottle'      => $tidy($row['bottle'] ?? null) !== '' ? $tidy($row['bottle'] ?? null) : null,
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
                'amount'        => $ingredient['amount'],
                'unit'          => $ingredient['unit'],
                'spirit_type'   => $ingredient['spirit_type'] !== '' ? $ingredient['spirit_type'] : null,
                'bottle'        => $ingredient['bottle'],
                'ingredient_id' => $ingredient['ingredient_id'] ?? null,
                'bottle_id'     => $ingredient['bottle_id'] ?? null,
                'is_custom'     => $ingredient['is_custom'],
                'position'      => $i,
            ]);
        }
    }

    // Link each cleaned row to a canonical vocabulary entry (creating unverified ones for unknowns),
    // and rewrite the stored strings to the canonical spelling/casing. This is what makes customs
    // "remembered" and keeps "aperol" / "Aperol" / "APEROL" collapsing to one record.
    protected function resolveVocabulary(array $ingredients): array
    {
        $uid = auth()->id();

        return array_map(function ($row) use ($uid) {
            $row['ingredient_id'] = null;
            $row['bottle_id'] = null;

            if (($row['spirit_type'] ?? '') !== '') {
                $ing = $this->resolveIngredient($row['spirit_type'], $uid);
                $row['spirit_type'] = $ing->name;      // canonical casing
                $row['ingredient_id'] = $ing->id;
            }

            if (($row['bottle'] ?? null) !== null) {
                $bot = $this->resolveBottle($row['bottle'], $row['ingredient_id'], $uid);
                $row['bottle'] = $bot->name;
                $row['bottle_id'] = $bot->id;
            }

            return $row;
        }, $ingredients);
    }

    protected function resolveIngredient(string $name, ?int $uid): Ingredient
    {
        return Ingredient::firstOrCreate(
            ['key' => Ingredient::keyFor($name)],
            ['name' => $this->titleCase($name), 'verified' => false, 'created_by_user_id' => $uid]
        );
    }

    protected function resolveBottle(string $name, ?int $ingredientId, ?int $uid): Bottle
    {
        $bot = Bottle::firstOrCreate(
            ['key' => Bottle::keyFor($name)],
            ['name' => $this->titleCase($name), 'ingredient_id' => $ingredientId, 'verified' => false, 'created_by_user_id' => $uid]
        );

        // Backfill the brand→ingredient link if we now know it and the bottle didn't have one.
        if ($ingredientId && ! $bot->ingredient_id) {
            $bot->ingredient_id = $ingredientId;
            $bot->save();
        }

        return $bot;
    }

    // Trim + collapse whitespace on a free-text field (method/garnish); null when empty.
    protected function tidyText(?string $v): ?string
    {
        $v = preg_replace('/\s+/', ' ', trim((string) ($v ?? '')));

        return $v === '' ? null : $v;
    }

    // tidyText + capitalize the first letter (sentence case), matching the method/garnish chips.
    protected function tidySentence(?string $v): ?string
    {
        $v = $this->tidyText($v);

        return $v === null ? null : mb_strtoupper(mb_substr($v, 0, 1)).mb_substr($v, 1);
    }

    // Title-case a custom name for a new vocabulary row. "fancy foam" -> "Fancy Foam".
    protected function titleCase(string $name): string
    {
        return mb_convert_case(preg_replace('/\s+/', ' ', trim($name)), MB_CASE_TITLE, 'UTF-8');
    }

    // Verified vocabulary shaped for the create/edit form's autocomplete.
    protected function vocabularyPayload(): array
    {
        $ingredients = Ingredient::where('verified', true)->orderBy('name')->get(['name', 'kind']);

        $byKind = [];
        foreach ($ingredients as $ing) {
            $byKind[$ing->kind ?: 'other'][] = $ing->name;
        }

        $bottles = Bottle::where('verified', true)
            ->with('ingredient:id,name')->orderBy('name')->get();

        $bottlesByIngredient = [];
        $allBottles = [];
        foreach ($bottles as $b) {
            $allBottles[$b->name] = true;
            if ($b->ingredient) {
                $bottlesByIngredient[$b->ingredient->name][] = $b->name;
            }
        }
        $allBottles = array_keys($allBottles);
        sort($allBottles);

        return ['byKind' => $byKind, 'bottlesByIngredient' => $bottlesByIngredient, 'allBottles' => $allBottles];
    }

    // Recompute and persist a spec's derived style tags.
    protected function retagSpec(Spec $spec): void
    {
        $spec->tags = app(SpecTagger::class)->forSpec($spec->fresh('ingredients'));
        $spec->save();
    }

    // Resolve the canonical drink: a confirmed/linked id if the form sent one,
    // else find-or-create by the title (exact-name grouping).
    protected function resolveDrink(Request $request, string $title, ?string $category): Drink
    {
        if ($drinkId = $request->input('drink_id')) {
            if ($drink = Drink::find($drinkId)) {
                return $drink;
            }
        }

        return app(DrinkMatcher::class)->findOrCreateByName($title, $category);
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
