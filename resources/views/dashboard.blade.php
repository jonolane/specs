<x-app-layout>
    <div class="sp-content">
        <div class="sp-wrap">
            <div style="display:flex; align-items:flex-end; justify-content:space-between; gap:16px; flex-wrap:wrap; margin-bottom:24px;">
                <div>
                    <h1 class="sp-ptitle">Bar Games</h1>
                    <p class="sp-psub" style="margin-bottom:0;">Pass-and-play games for the bar — build a bracket or a this-or-that and settle it over a round.</p>
                </div>
                <a href="{{ route('games.create') }}" class="sp-btn velvet">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M12 5v14M5 12h14"/></svg>
                    New Game
                </a>
            </div>

            @if ($games->isEmpty())
                <div class="sp-panelbox sp-empty">
                    <h2>No games yet</h2>
                    <p>Tap <strong>New Game</strong> above to build your first one. = )</p>
                </div>
            @else
                <div class="sp-cards">
                    @foreach ($games as $game)
                        <div class="sp-gcard">
                            <span class="sp-gtag">{{ $game->game->name }}</span>
                            <h3>{{ $game->title }}</h3>
                            <p class="sp-gmeta">
                                @if ($game->game->slug === 'this-or-that')
                                    {{ $game->entries->count() }} entries · {{ max($game->entries->count() - 1, 0) }} rounds
                                @elseif ($game->game->slug === 'brackets')
                                    {{ $game->entries->count() }} entries
                                @else
                                    {{ $game->entries->count() }} entries
                                @endif
                            </p>

                            <div class="sp-gacts">
                                @if(Route::has('games.' . $game->game->slug . '.play'))
                                    <a href="{{ route('games.' . $game->game->slug . '.play', $game) }}"
                                       class="sp-playbtn velvet" title="Play" aria-label="Play">
                                        <svg width="15" height="15" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                    </a>
                                @endif

                                <a href="{{ route('games.' . $game->game->slug . '.edit', $game) }}"
                                   class="sp-icobtn" title="Edit" aria-label="Edit">
                                    <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                </a>

                                <button type="button" class="sp-icobtn is-del" title="Delete" aria-label="Delete"
                                    x-data
                                    x-on:click="$dispatch('open-modal', 'confirm-game-deletion-{{ $game->id }}')">
                                    <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <x-modal name="confirm-game-deletion-{{ $game->id }}" focusable>
                            <div class="p-6" style="background:var(--sp-surface); color:var(--sp-text);">
                                <h2 class="sp-ph2">{{ __('Delete this game?') }}</h2>
                                <p class="sp-hint">
                                    {{ __('Are you sure you want to delete "' . $game->title . '"? This action cannot be undone.') }}
                                </p>

                                <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:18px;">
                                    <button type="button" class="sp-btn sp-btn-outline" x-on:click="$dispatch('close')">
                                        {{ __('Cancel') }}
                                    </button>
                                    <form method="POST" action="{{ route('games.destroy', $game) }}" class="m-0" data-turbo="false">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="sp-btn sp-btn-danger">{{ __('Delete') }}</button>
                                    </form>
                                </div>
                            </div>
                        </x-modal>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
