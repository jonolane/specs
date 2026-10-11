<x-app-layout>
    @php
        $entryCount = 16;
        $initialEntries = old('entries', isset($userGame)
            ? $userGame->entries->pluck('label')->values()->toArray()
            : []);
        $initialTitle = old('title', $userGame->title ?? '');
    @endphp

    <div class="sp-content">
        <div class="sp-wrap" style="max-width:620px;"
            x-cloak
            x-data='{
                entries: (() => {
                    let arr = @json($initialEntries);
                    while (arr.length < {{ $entryCount }}) { arr.push(""); }
                    return arr.slice(0, {{ $entryCount }});
                })()
            }'
        >
            <h1 class="sp-ptitle">{{ isset($userGame) ? 'Edit Brackets' : 'Create Brackets' }}</h1>
            <p class="sp-psub">Sixteen entries, seeded at random into a single-elimination tournament.</p>

            <form method="POST" data-turbo="false"
                  action="{{ isset($userGame) ? route('games.brackets.update', $userGame) : route('games.brackets.store') }}">
                @csrf
                @if(isset($userGame)) @method('PUT') @endif

                <div class="sp-panelbox">
                    <label class="sp-fld" for="title"><span>Title</span>
                        <input id="title" class="sp-input" type="text" name="title" value="{{ $initialTitle }}" required>
                    </label>
                    @error('title')<p class="sp-hint" style="color:var(--sp-velvet);margin:-8px 0 12px;">{{ $message }}</p>@enderror

                    <div class="sp-fld" style="margin-bottom:20px;">
                        <span>Entries <span style="color:var(--sp-brass);">&middot; 16 required</span></span>
                        <div class="sp-entry-grid">
                            <template x-for="(entry, index) in entries" :key="index">
                                <div class="sp-entry-row">
                                    <span class="sp-entry-num" x-text="index + 1"></span>
                                    <input class="sp-input" type="text" name="entries[]"
                                           x-model="entries[index]" x-bind:placeholder="'Entry ' + (index + 1)" required>
                                </div>
                            </template>
                        </div>
                        @error('entries')<p class="sp-hint" style="color:var(--sp-velvet);margin-top:8px;">{{ $message }}</p>@enderror
                        @error('entries.*')<p class="sp-hint" style="color:var(--sp-velvet);margin-top:8px;">{{ $message }}</p>@enderror
                    </div>

                    <button type="submit" class="sp-btn velvet sp-btn-block">{{ isset($userGame) ? 'Update game' : 'Save game' }}</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
