{{-- Library feed. Filter chips swap the grid IN PLACE with the fade/slide animation
     (a server-filtered page fetched via AJAX — NOT a Turbo page navigation), and infinite
     scroll appends the next page of that same filtered set. Registered once; re-inits on
     every turbo:load (covers app visits and back/forward) and tears down on turbo:before-cache. --}}
<script>
(function(){
  if (window.__spLibFeedBound) return;   // register the turbo:load hook once (body scripts re-run per visit)
  window.__spLibFeedBound = true;

  document.addEventListener('turbo:load', function(){
    var feed = document.querySelector('.sp-feed');
    var sentinel = document.getElementById('sp-infinite');
    if(!feed || !sentinel) return;        // not the Library page

    var ac = new AbortController();
    document.addEventListener('turbo:before-cache', function(){ ac.abort(); }, { once: true });

    var pour = document.getElementById('sp-pouring');
    var chipsBox = document.getElementById('sp-filter-chips');
    var chips = chipsBox ? Array.prototype.slice.call(chipsBox.querySelectorAll('.sp-chip')) : [];
    var emptyMsg = document.getElementById('sp-filter-empty');
    var nextUrl = sentinel.getAttribute('data-next') || '';
    var loading = false;
    var OUT_MS = 240;   // matches the .sp-filtered-out fade in app.css (and the home feed filter)

    function showPour(on){ if(pour) pour.style.display = on ? '' : 'none'; }
    function appendCards(cards){
      cards.forEach(function(c, i){
        var n = document.importNode(c, true);
        feed.appendChild(n);
        n.style.animationDelay = Math.min(i, 8) * 45 + 'ms';
        n.classList.add('sp-enter');
      });
      // Appended images need the load→fade-in handler bound too, or they stay invisible (opacity:0).
      if (window.spMarkImages) window.spMarkImages(feed);
    }
    function fetchPage(url){
      return fetch(url, { headers:{ 'X-Requested-With':'XMLHttpRequest' }, credentials:'same-origin', signal: ac.signal })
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
    // Chip click → fade the current cards out, fetch the filtered page 1, slide the new
    // ones in (same feel as the home feed filter). No page navigation, no URL change.
    function filterTo(url){
      if(loading) return; loading = true;
      var cur = Array.prototype.slice.call(feed.querySelectorAll('.sp-card'));
      cur.forEach(function(c){ c.classList.add('sp-filtered-out'); });
      var t0 = Date.now();
      fetchPage(url).then(function(res){
        var wait = Math.max(0, OUT_MS - (Date.now() - t0));
        setTimeout(function(){
          cur.forEach(function(c){ c.remove(); });
          appendCards(res.cards);
          nextUrl = res.next;
          if(emptyMsg) emptyMsg.style.display = res.cards.length ? 'none' : '';
          loading = false;
          maybeFill();   // keep filling the filtered set if the screen isn't full
        }, cur.length ? wait : 0);
      }).catch(function(err){ if(err && err.name === 'AbortError') return; loading = false; });
    }
    function loadMore(){
      if(loading || !nextUrl) return; loading = true; showPour(true);
      fetchPage(nextUrl).then(function(res){
        appendCards(res.cards);
        nextUrl = res.next;
        loading = false; showPour(false);
        maybeFill();   // keep pouring if the screen still isn't full
      }).catch(function(err){ if(err && err.name === 'AbortError') return; loading = false; showPour(false); });
    }
    // Auto-load while the sentinel sits near the viewport — fills the screen, then waits for scroll.
    function maybeFill(){
      if(loading || !nextUrl) return;
      var r = sentinel.getBoundingClientRect();
      if(r.top <= window.innerHeight + 500) loadMore();
    }

    // Filter chips — intercept the click, filter in place (don't let the browser/Turbo navigate).
    chips.forEach(function(chip){
      chip.addEventListener('click', function(e){
        e.preventDefault();
        chips.forEach(function(c){ c.classList.remove('active','velvet'); });
        chip.classList.add('active','velvet');
        filterTo(chip.getAttribute('href'));
      }, { signal: ac.signal });
    });

    if('IntersectionObserver' in window){
      var obs = new IntersectionObserver(function(entries){
        entries.forEach(function(e){ if(e.isIntersecting) maybeFill(); });
      }, { rootMargin: '500px' });
      obs.observe(sentinel);
      document.addEventListener('turbo:before-cache', function(){ obs.disconnect(); }, { once: true });
    }
    window.addEventListener('scroll', maybeFill, { passive: true, signal: ac.signal });   // backup for the observer

    maybeFill();   // fill the first screen
  });
})();
</script>
