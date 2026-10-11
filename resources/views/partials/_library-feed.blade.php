{{-- Scalable Library feed: chips fetch a SERVER-filtered, paginated page (so the
     DB does the filtering at any size); infinite scroll appends the next page of
     that same filtered set. Keeps the slide-in animation, no full reload. --}}
<script>
(function(){
  var feed = document.querySelector('.sp-feed');
  if(!feed) return;
  var chipsBox = document.getElementById('sp-filter-chips');
  var chips = chipsBox ? Array.prototype.slice.call(chipsBox.querySelectorAll('.sp-chip')) : [];
  var sentinel = document.getElementById('sp-infinite');
  var btn = document.getElementById('sp-loadmore');
  var empty = document.getElementById('sp-filter-empty');

  var base = @json(route('specs.index'));
  var mode = chipsBox ? (chipsBox.getAttribute('data-mode') || 'tag') : 'tag';
  var param = mode === 'cat' ? 'category' : 'tag';
  var nextUrl = sentinel ? (sentinel.getAttribute('data-next') || '') : '';
  var loading = false;

  function buildUrl(val, page){
    var u = new URL(base, window.location.origin);
    if(val && val !== 'All') u.searchParams.set(param, val);
    if(page && page > 1) u.searchParams.set('page', page);
    return u.toString();
  }
  function fetchPage(url){
    return fetch(url, { headers: { 'X-Requested-With':'XMLHttpRequest' }, credentials:'same-origin' })
      .then(function(r){ return r.text(); })
      .then(function(html){
        var doc = new DOMParser().parseFromString(html, 'text/html');
        var s = doc.getElementById('sp-infinite');
        return {
          cards: Array.prototype.slice.call(doc.querySelectorAll('.sp-feed .sp-card')),
          next: s ? (s.getAttribute('data-next') || '') : '',
        };
      });
  }
  function appendCards(cards){
    cards.forEach(function(c, i){
      var n = document.importNode(c, true);
      feed.appendChild(n);
      n.style.animationDelay = Math.min(i, 8) * 45 + 'ms';
      n.classList.add('sp-enter');
    });
  }
  function syncMore(){ if(btn) btn.style.display = nextUrl ? '' : 'none'; }

  // Load the next page only while the sentinel sits near the viewport — fills the
  // screen, then waits for scroll. Robust to short pages (no "stuck" state) and
  // consistent whether you arrived fresh or just changed the filter.
  function maybeFill(){
    if(loading || !nextUrl || !sentinel) return;
    var r = sentinel.getBoundingClientRect();
    if(r.top <= window.innerHeight + 500) loadMore();
  }

  // chip click → load a fresh server-filtered page 1 (replaces the grid)
  function filterTo(val){
    if(loading) return; loading = true;
    fetchPage(buildUrl(val, 1)).then(function(res){
      feed.querySelectorAll('.sp-card').forEach(function(c){ c.remove(); });
      appendCards(res.cards);
      nextUrl = res.next; syncMore();
      if(empty) empty.style.display = res.cards.length ? 'none' : '';
      loading = false;
      try { history.pushState({}, '', buildUrl(val, 1)); } catch(e){}
      maybeFill();
    }).catch(function(){ loading = false; });
  }
  // append the next page of the current filter
  function loadMore(){
    if(loading || !nextUrl) return; loading = true;
    if(btn) btn.textContent = 'Loading…';
    fetchPage(nextUrl).then(function(res){
      appendCards(res.cards);
      nextUrl = res.next; syncMore();
      if(btn) btn.textContent = 'Load more';
      loading = false;
      maybeFill();   // keep filling while still in view, then stop
    }).catch(function(){ loading = false; if(btn) btn.textContent = 'Load more'; });
  }

  chips.forEach(function(chip){
    chip.addEventListener('click', function(){
      chips.forEach(function(c){ c.classList.remove('active','velvet'); });
      chip.classList.add('active','velvet');
      filterTo(chip.getAttribute('data-val'));
    });
  });
  if(sentinel && 'IntersectionObserver' in window){
    new IntersectionObserver(function(entries){
      entries.forEach(function(e){ if(e.isIntersecting) maybeFill(); });
    }, { rootMargin: '500px' }).observe(sentinel);
  }
  window.addEventListener('scroll', maybeFill, { passive: true });  // backup for the observer
  if(btn) btn.addEventListener('click', function(e){ e.preventDefault(); loadMore(); });
  window.addEventListener('popstate', function(){ location.reload(); });  // keep filter honest on back/forward

  syncMore();
  maybeFill();   // fill the first screen on load
})();
</script>
