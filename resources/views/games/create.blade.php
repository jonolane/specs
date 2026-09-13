<x-app-layout>
    <div class="sp-content">
        <div class="sp-wrap" style="max-width:760px;">
            <h1 class="sp-ptitle">New Game</h1>
            <p class="sp-psub">Pick a game type to build.</p>

            <div class="sp-cards" style="grid-template-columns:repeat(auto-fill,minmax(220px,1fr));">
                @foreach ($games as $game)
                    <a href="{{ route('games.' . $game->slug . '.create') }}" class="sp-gcard" style="padding:0; overflow:hidden; text-align:left;">
                        @if(file_exists(public_path('images/' . $game->slug . '-demo.gif')))
                            <img src="/images/{{ $game->slug }}-demo.gif" alt="{{ $game->name }}"
                                 style="width:100%; aspect-ratio:16/10; object-fit:cover; border-bottom:1px solid var(--sp-border); display:block;" />
                        @else
                            <div style="width:100%; aspect-ratio:16/10; display:grid; place-items:center; background:var(--sp-surface-2); border-bottom:1px solid var(--sp-border); color:var(--sp-text-3); font-size:2rem;">?</div>
                        @endif
                        <div style="padding:16px 18px;">
                            <h3 style="margin:0;">{{ $game->name }}</h3>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </div>
</x-app-layout>
