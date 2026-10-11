<x-app-layout>
    @php
        $initialCount = old('count', isset($userGame)
            ? ($userGame->settings['count'] ?? $userGame->entries->count())
            : 6);

        $initialEntries = old('entries', isset($userGame)
            ? $userGame->entries->pluck('label')->values()->toArray()
            : []);

        $initialTitle = old('title', $userGame->title ?? '');
    @endphp

    <div class="sp-content">
        <div class="sp-wrap" style="max-width:600px;"
            x-cloak
            x-data='{
                count: {{ (int) $initialCount }},
                entries: (() => {
                    let arr = @json($initialEntries);
                    while (arr.length < {{ (int) $initialCount }}) { arr.push(""); }
                    return arr.slice(0, {{ (int) $initialCount }});
                })(),
                increase() { if (this.count < 50) { this.count += 2; this.entries.push("", ""); } },
                decrease() { if (this.count > 6) { this.count -= 2; this.entries.splice(-2, 2); } }
            }'
        >
            <h1 class="sp-ptitle">{{ isset($userGame) ? 'Edit This or That' : 'Create This or That' }}</h1>
            <p class="sp-psub">Add your contenders — knock them out two at a time until one is left standing.</p>

            <form method="POST" data-turbo="false"
                  action="{{ isset($userGame) ? route('games.this-or-that.update', $userGame) : route('games.this-or-that.store') }}">
                @csrf
                @if(isset($userGame)) @method('PUT') @endif

                <div class="sp-panelbox">
                    <label class="sp-fld" for="title"><span>Title</span>
                        <input id="title" class="sp-input" type="text" name="title" value="{{ $initialTitle }}" required>
                    </label>
                    @error('title')<p class="sp-hint" style="color:var(--sp-velvet);margin:-8px 0 12px;">{{ $message }}</p>@enderror

                    <div class="sp-fld"><span>Number of entries</span>
                        <div class="sp-stepper">
                            <button type="button" class="sp-stepbtn" @click="decrease()" aria-label="Fewer entries">&minus;</button>
                            <div class="sp-stepcount" x-text="count"></div>
                            <button type="button" class="sp-stepbtn" @click="increase()" aria-label="More entries">+</button>
                        </div>
                        <div class="sp-stephint">6&ndash;50 entries, added two at a time</div>
                        <input type="hidden" name="count" :value="count">
                    </div>
                    @error('count')<p class="sp-hint" style="color:var(--sp-velvet);margin:-8px 0 12px;">{{ $message }}</p>@enderror

                    <div class="sp-fld" style="margin-bottom:20px;"><span>Entries</span>
                        <div class="sp-entries">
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
