{{-- STUB VIEW — functional, theme-aware. Final design to be ported from an artifact. --}}
<x-app-layout>
    @php
        $editing = isset($spec);
        $existing = $editing ? $spec->ingredients : collect();
        $rowCount = max($existing->count() + 4, 6);

        // Fixed glassware set (maps to the shapes in <x-glass-icon>). Keep any
        // pre-existing free-text value selectable when editing an older spec.
        $glassOptions = ['Coupe', 'Martini', 'Nick & Nora', 'Rocks', 'Highball', 'Collins', 'Wine', 'Flute'];
        $currentGlass = old('glass', $editing ? $spec->glass : '');
        if ($currentGlass && ! in_array($currentGlass, $glassOptions, true)) {
            array_unshift($glassOptions, $currentGlass);
        }
    @endphp

    <div class="sp-wrap sp-page" style="max-width:640px; padding-top:2rem; padding-bottom:3rem;">
        <h1 class="sp-h1" style="font-size:1.75rem; margin-bottom:1rem;">{{ $editing ? 'Edit Spec' : 'New Spec' }}</h1>

        @if ($errors->any())
            <div style="color:var(--sp-velvet); margin-bottom:1rem;">
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <form method="POST" action="{{ $editing ? route('specs.update', $spec) : route('specs.store') }}">
            @csrf
            @if ($editing) @method('PUT') @endif

            <div class="sp-panelbox" style="display:flex; flex-direction:column; gap:1rem;">
                <label style="display:flex; flex-direction:column; gap:.4rem;">
                    <span class="sp-label">Name</span>
                    <input class="sp-input" type="text" name="title" value="{{ old('title', $editing ? $spec->title : '') }}" required>
                </label>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:1rem;">
                    <label style="display:flex; flex-direction:column; gap:.4rem;">
                        <span class="sp-label">Category</span>
                        <input class="sp-input" type="text" name="category" list="cat-list" value="{{ old('category', $editing ? $spec->category : '') }}">
                        <datalist id="cat-list"><option>Whiskey</option><option>Agave</option><option>Sour</option><option>Zero-proof</option><option>Classics</option><option>Rum</option><option>Gin</option><option>Coffee</option></datalist>
                    </label>
                    <label style="display:flex; flex-direction:column; gap:.4rem;">
                        <span class="sp-label">Glass</span>
                        <select class="sp-input" name="glass">
                            <option value="">Select a glass…</option>
                            @foreach ($glassOptions as $g)
                                <option value="{{ $g }}" @selected($currentGlass === $g)>{{ $g }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>

                <div>
                    <span class="sp-label">Ingredients</span>
                    <div style="display:flex; flex-direction:column; gap:.5rem; margin-top:.5rem;">
                        @for ($i = 0; $i < $rowCount; $i++)
                            @php $ing = $existing->get($i); @endphp
                            <div style="display:flex; gap:.5rem;">
                                <input class="sp-input" style="width:100px;" type="text" name="ingredients[{{ $i }}][measure]" placeholder="2 oz" value="{{ old("ingredients.$i.measure", $ing->measure ?? '') }}">
                                <input class="sp-input" type="text" name="ingredients[{{ $i }}][name]" placeholder="Bourbon" value="{{ old("ingredients.$i.name", $ing->name ?? '') }}">
                            </div>
                        @endfor
                    </div>
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:1rem;">
                    <label style="display:flex; flex-direction:column; gap:.4rem;">
                        <span class="sp-label">Method</span>
                        <input class="sp-input" type="text" name="method" value="{{ old('method', $editing ? $spec->method : '') }}">
                    </label>
                    <label style="display:flex; flex-direction:column; gap:.4rem;">
                        <span class="sp-label">Garnish</span>
                        <input class="sp-input" type="text" name="garnish" value="{{ old('garnish', $editing ? $spec->garnish : '') }}">
                    </label>
                </div>

                <label style="display:flex; flex-direction:column; gap:.4rem;">
                    <span class="sp-label">Notes</span>
                    <textarea class="sp-input" name="notes" rows="2">{{ old('notes', $editing ? $spec->notes : '') }}</textarea>
                </label>

                <label class="sp-switch">
                    <input type="checkbox" name="is_public" value="1" {{ old('is_public', $editing ? $spec->is_public : true) ? 'checked' : '' }}>
                    <span class="sp-track"><span class="sp-knob"></span></span>
                    <span class="sp-switch-text">
                        <b>Public</b>
                        <span>Share this spec to the community library</span>
                    </span>
                </label>

                <div style="display:flex; justify-content:flex-end; gap:.75rem;">
                    <a href="{{ route('home') }}" class="sp-btn" style="border-color:var(--sp-border); color:var(--sp-text-2);">Cancel</a>
                    <button type="submit" class="sp-btn velvet">{{ $editing ? 'Save changes' : 'Save spec' }}</button>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
