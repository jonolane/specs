{{-- Page-transition feedback:
     • Navigations get Turbo's built-in progress bar (.turbo-progress-bar, styled in app.css).
     • Martini splash shows ONLY on a cold open (first load of a browsing session).
     Placed as the first child of <body>. --}}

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
  /* Cold-open splash: only the first load of this browsing session.
     <html> persists across Turbo visits, so we must REMOVE the `sp-cold` class after
     hiding — otherwise every subsequent visit (which swaps in a fresh #sp-splash) would
     re-show it. The sessionStorage flag keeps it to once per browsing session. */
  try {
    if(!sessionStorage.getItem('sp_opened')){
      sessionStorage.setItem('sp_opened', '1');
      document.documentElement.classList.add('sp-cold');     // CSS reveals #sp-splash immediately
      var shownAt = Date.now();
      var hideSplash = function(){
        var s = document.getElementById('sp-splash');
        if(s){
          s.classList.add('sp-splash-hide');
          setTimeout(function(){ if(s) s.style.display = 'none'; }, 480);
        }
        document.documentElement.classList.remove('sp-cold');   // don't let it re-show on later Turbo visits
      };
      window.addEventListener('load', function(){
        setTimeout(hideSplash, Math.max(0, 850 - (Date.now() - shownAt)));   // brief minimum so it isn't a flash
      }, { once: true });
      setTimeout(hideSplash, 4000);   // safety net
    }
  } catch(e){ /* sessionStorage blocked → just skip the splash */ }
})();
</script>
