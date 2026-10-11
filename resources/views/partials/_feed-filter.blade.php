{{-- Client-side feed filter with the fade-out / slide-in animation (home's capped feed).
     Expects on the page:
       #sp-filter-chips   (container, data-mode="cat"|"tag", buttons with data-val)
       .sp-feed .sp-card  (each with data-cat and/or data-tags="a|b|c")
       #sp-filter-empty   (optional "nothing matches" message)
     Re-binds on every turbo:load (element listeners die with the swapped body, so this
     also restores them after a back/forward visit). Registered once. --}}
<script>
(function(){
  if (window.__spFeedFilterBound) return;   // register the turbo:load hook once
  window.__spFeedFilterBound = true;

  document.addEventListener('turbo:load', function(){
    var chipsBox = document.getElementById('sp-filter-chips');
    var chips = chipsBox ? Array.prototype.slice.call(chipsBox.querySelectorAll('.sp-chip')) : [];
    // Only the client-side (button) chips belong to this filter; the Library uses <a> chips.
    chips = chips.filter(function(c){ return c.tagName === 'BUTTON'; });
    if(!chips.length) return;

    var empty = document.getElementById('sp-filter-empty');
    var mode = chipsBox.getAttribute('data-mode') || 'cat';
    var OUT_MS = 240;   // must match the .sp-filtered-out fade duration in app.css
    var runId = 0;
    var activeVal = 'All';

    // queried fresh each time so infinite-scroll-appended cards are included
    function allCards(){ return Array.prototype.slice.call(document.querySelectorAll('.sp-feed .sp-card')); }

    function cardMatches(card, val){
      if(val === 'All') return true;
      if(mode === 'cat') return card.getAttribute('data-cat') === val;
      var tags = (card.getAttribute('data-tags') || '').split('|');
      return tags.indexOf(val) > -1;
    }
    function setActive(chip){
      chips.forEach(function(c){ c.classList.remove('active','velvet'); });
      chip.classList.add('active','velvet');
    }
    // apply the current filter to just-appended cards (no animation) — called by infinite scroll
    window.spFeedFilterNew = function(nodes){
      if(activeVal === 'All') return;
      nodes.forEach(function(card){ if(!cardMatches(card, activeVal)) card.style.display = 'none'; });
    };
    function apply(val){
      activeVal = val;
      var my = ++runId;
      var cards = allCards();
      var matching = [];
      cards.forEach(function(card){
        if(cardMatches(card, val)) matching.push(card);
        else card.classList.add('sp-filtered-out');
      });
      setTimeout(function(){
        if(my !== runId) return;
        cards.forEach(function(card){
          if(matching.indexOf(card) === -1) card.style.display = 'none';
        });
        matching.forEach(function(card, i){
          card.classList.remove('sp-filtered-out');
          card.style.display = '';
          card.classList.remove('sp-enter');
          void card.offsetWidth;   // restart the entrance animation
          card.style.animationDelay = Math.min(i, 8) * 45 + 'ms';
          card.classList.add('sp-enter');
        });
        if(empty) empty.style.display = matching.length ? 'none' : '';
      }, OUT_MS);
    }
    chips.forEach(function(chip){
      chip.addEventListener('click', function(){ setActive(chip); apply(chip.getAttribute('data-val')); });
    });
  });
})();
</script>
