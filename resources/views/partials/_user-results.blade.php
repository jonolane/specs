{{-- AJAX people-search results (rendered by DiscoverController@search). --}}
@forelse ($results as $person)
  @include('partials._user-row', ['person' => $person])
@empty
  <p class="sp-muted" style="padding:18px 2px;">No people match &ldquo;{{ $q }}&rdquo;.</p>
@endforelse
