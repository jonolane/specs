{{-- Page-transition feedback:
     • Thin top progress bar on every real navigation (link click / non-AJAX form submit).
     • Martini splash ONLY on a cold open (first load of a browsing session).
     Placed as the first child of <body>. --}}

{{-- top progress bar (shown during navigations) --}}
<div id="sp-topbar" aria-hidden="true"></div>

{{-- cold-open splash (first load of the session only) --}}
<div id="sp-splash" class="sp-splash" aria-hidden="true">
  <svg class="sp-splash-martini" width="128" height="140" viewBox="0 0 140 160" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <path class="liquid" d="M37 46 L103 46 L70 82 Z"/>
    <ellipse class="rim" cx="70" cy="38" rx="42" ry="8"/>
    <path class="glass" d="M28 38 L70 84 L112 38"/>
    <path class="glass" d="M70 84 L70 128"/>
    <ellipse class="glass" cx="70" cy="130" rx="22" ry="6"/>
    <path class="pick" d="M58 52 L102 20"/>
    <circle class="olive" cx="102" cy="20" r="8"/>
    <circle class="pimento" cx="102" cy="20" r="3"/>
    <circle class="shine" cx="99" cy="17" r="1.7"/>
  </svg>
</div>

<script>
(function(){
  /* ---- cold-open splash: only the first load of this browsing session ---- */
  try {
    if(!sessionStorage.getItem('sp_opened')){
      sessionStorage.setItem('sp_opened', '1');
      document.documentElement.classList.add('sp-cold');     // CSS reveals #sp-splash immediately
      var shownAt = Date.now();
      var hideSplash = function(){
        var s = document.getElementById('sp-splash');
        if(!s) return;
        s.classList.add('sp-splash-hide');
        setTimeout(function(){ s.style.display = 'none'; }, 480);
      };
      window.addEventListener('load', function(){
        setTimeout(hideSplash, Math.max(0, 850 - (Date.now() - shownAt)));   // brief minimum so it isn't a flash
      });
      setTimeout(hideSplash, 4000);   // safety net
    }
  } catch(e){ /* sessionStorage blocked → just skip the splash */ }

  /* ---- top progress bar: on real navigations ---- */
  var bar = document.getElementById('sp-topbar');
  var trickle = null, active = false;

  function start(){
    if(active || !bar) return; active = true;
    bar.style.transition = 'none'; bar.style.width = '0'; bar.style.opacity = '1';
    void bar.offsetWidth;
    bar.style.transition = 'width .25s ease, opacity .3s ease';
    var w = 8; bar.style.width = w + '%';
    trickle = setInterval(function(){ w += Math.max(0.4, (92 - w) * 0.1); if(w > 92) w = 92; bar.style.width = w + '%'; }, 240);
  }
  function reset(){ clearInterval(trickle); active = false; if(bar){ bar.style.opacity = '0'; bar.style.width = '0'; } }

  document.addEventListener('click', function(e){
    var a = e.target.closest ? e.target.closest('a[href]') : null;
    if(!a) return;
    var href = a.getAttribute('href') || '';
    if(href.startsWith('#') || href.startsWith('javascript')) return;        // same-page / js links
    if(a.target === '_blank' || a.hasAttribute('download') || a.hasAttribute('x-on:click')) return;
    start();
  });
  document.querySelectorAll('form').forEach(function(f){
    if(f.classList.contains('js-save-form')) return;   // AJAX forms don't navigate → no bar
    f.addEventListener('submit', start);
  });

  // reset on arrival (incl. bfcache back/forward restore)
  window.addEventListener('pageshow', reset);
})();
</script>
