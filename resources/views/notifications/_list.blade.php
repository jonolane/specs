{{-- Bell dropdown contents (loaded via AJAX by the header bell). --}}
@forelse ($items as $item)
  <a href="{{ $item['url'] }}" class="sp-notif {{ $item['unread'] ? 'unread' : '' }}">
    <x-avatar :user="$item['actor']" :size="36" />
    <span class="sp-notif-txt">
      @if ($item['type'] === 'follow')
        <b>{{ '@'.$item['actor']->username }}</b> started following you
      @elseif ($item['type'] === 'invite_joined')
        <b>{{ '@'.$item['actor']->username }}</b> joined from your invite — you're now friends
      @elseif ($item['type'] === 'spec_saved')
        <b>{{ '@'.$item['actor']->username }}</b> saved your <b>{{ $item['spec']->title }}</b>
      @elseif ($item['type'] === 'friend_posted')
        <b>{{ '@'.$item['actor']->username }}</b> posted a new spec — <b>{{ $item['spec']->title }}</b>
      @elseif ($item['type'] === 'now_friends')
        You're now friends with <b>{{ '@'.$item['actor']->username }}</b>
      @elseif ($item['type'] === 'now_following')
        You're now following <b>{{ '@'.$item['actor']->username }}</b>
      @elseif ($item['type'] === 'now_saved')
        Saved <b>{{ $item['spec']->title }}</b> to your shelf
      @else
        <b>{{ '@'.$item['actor']->username }}</b> sent you a spec — <b>{{ $item['spec']->title }}</b>
        @if ($item['note'])<span class="sp-notif-note">&ldquo;{{ $item['note'] }}&rdquo;</span>@endif
      @endif
      <span class="sp-notif-time">{{ $item['created_at']->diffForHumans() }}</span>
    </span>
    @if ($item['unread'])<span class="sp-notif-dot" aria-hidden="true"></span>@endif
  </a>
@empty
  <div class="sp-notif-empty">
    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/></svg>
    <span><b>You're all caught up</b></span>
    <small>Follows, saves, and sent specs will show up here.</small>
  </div>
@endforelse
