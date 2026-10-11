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
  /* The cold-open class lives on <html>, which Turbo keeps across visits — so it must
     never survive a navigation or be written into a cached snapshot. Strip it the moment
     any visit starts (and before caching). Registered once; combined with the sessionStorage
     flag below, the splash can show on the very first paint of a session and never again. */
  if(!window.__spColdBound){
    window.__spColdBound = true;
    var dropCold = function(){ document.documentElement.classList.remove('sp-cold'); };
    document.addEventListener('turbo:visit', dropCold);
    document.addEventListener('turbo:before-cache', dropCold);
  }

  /* Show the cold-open only on the first page view of this browsing session.
     Primary guard is a WINDOW flag: under Turbo the window persists across SPA navigations,
     so this reliably fires exactly once — and it doesn't depend on sessionStorage, which in
     some privacy configs is a no-op stub (setItem silently does nothing, getItem returns
     null), which would otherwise re-trigger the splash on every navigation. sessionStorage
     is kept only as a bonus so a manual full reload won't replay it when storage does work. */
  var alreadyOpened = window.__spSplashShown === true;
  if(!alreadyOpened){ try { alreadyOpened = !!sessionStorage.getItem('sp_opened'); } catch(e){} }

  if(!alreadyOpened){
    window.__spSplashShown = true;
    try { sessionStorage.setItem('sp_opened', '1'); } catch(e){}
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
})();
</script>
