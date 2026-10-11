{{-- 8-bit pixel hearth fire (Doom-fire algorithm). Reusable design primitive from the Specs artifact. --}}
<div class="specs-hearth" aria-hidden="true">
  <div class="specs-hearth-mantel"></div>
  <div class="specs-hearth-box">
    <span class="specs-fglow"></span>
    <canvas class="specs-fire" width="62" height="46"></canvas>
  </div>
  <div class="specs-hearth-label">the hearth · always lit</div>
</div>

@once
<style>
  .specs-hearth { display:inline-flex; flex-direction:column; align-items:center; width:248px; }
  .specs-hearth-mantel { width:100%; height:13px; border-radius:3px 3px 0 0; background:linear-gradient(#ecc16a,#d7a94f); }
  .specs-hearth-box { width:100%; height:150px; background:radial-gradient(70% 60% at 50% 100%, #3a1405 0%, #12070a 55%, #08060a 100%); border:3px solid #d7a94f; border-top:0; position:relative; overflow:hidden; display:flex; align-items:flex-end; justify-content:center; box-shadow:inset 0 0 30px rgba(0,0,0,.85); }
  .specs-fglow { position:absolute; left:50%; bottom:-8px; transform:translateX(-50%); width:82%; height:82%; background:radial-gradient(ellipse at 50% 100%, rgba(255,155,55,.55), rgba(255,95,25,.20) 44%, transparent 72%); filter:blur(6px); z-index:0; pointer-events:none; animation:specs-fflick 2.6s ease-in-out infinite; }
  @keyframes specs-fflick { 0%,100%{opacity:.66;} 40%{opacity:1;} 68%{opacity:.8;} 84%{opacity:.92;} }
  .specs-fire { image-rendering:pixelated; width:206px; height:150px; position:relative; z-index:1; }
  .specs-hearth-label { margin-top:8px; font-size:10px; letter-spacing:.22em; text-transform:uppercase; color:#706f6c; font-family:ui-monospace,Menlo,monospace; }
  @media (prefers-reduced-motion:reduce){ .specs-fglow{ animation:none; } }
  @media (max-width:960px){ .specs-hearth{ display:none; } }
</style>
<script>
(function(){
  function startFire(canvas){
    const ctx = canvas.getContext('2d');
    const W = canvas.width, H = canvas.height;
    const palette = [[0,0,0],[31,7,7],[47,15,7],[71,15,7],[87,23,7],[103,31,7],[119,31,7],[143,39,7],[159,47,7],[175,63,7],[191,71,7],[199,71,7],[223,79,7],[223,87,7],[223,87,7],[215,95,7],[215,95,7],[215,103,15],[207,111,15],[207,119,15],[207,127,15],[207,135,23],[199,135,23],[199,143,23],[199,151,31],[191,159,31],[191,159,31],[191,167,39],[191,167,39],[191,175,47],[183,175,47],[183,183,47],[183,183,55],[207,207,111],[223,223,159],[239,239,199],[255,255,239]];
    const MAX = palette.length - 1, size = W*H, px = new Uint8Array(size);
    const logTop = H - 6, srcY = logTop - 1, marginL = 16, marginR = W - 16;
    function seed(){
      for (let x=0; x<W; x++){
        const i = srcY*W + x;
        if (x < marginL || x > marginR){ px[i] = 0; continue; }
        const t = (x - marginL) / (marginR - marginL);
        const wave = Math.pow(Math.sin(t * Math.PI), 1.4);
        px[i] = (Math.random() < (0.30 + 0.55*wave)) ? MAX - (Math.random()*3|0) : (Math.random() < 0.25 ? (10 + (Math.random()*8|0)) : 0);
      }
    }
    function spread(){
      for (let x=0; x<W; x++){
        for (let y=1; y<=srcY; y++){
          const src = y*W + x, val = px[src];
          if (val === 0){ if (src-W>=0) px[src-W] = 0; continue; }
          const rnd = (Math.random()*3)|0;
          const target = src - (rnd & 1) + (rnd>>1) - W;
          if (target >= 0){ let nv = val - (rnd & 1) - (Math.random() < 0.55 ? 1 : 0); px[target] = nv < 0 ? 0 : nv; }
        }
      }
    }
    function drawLogs(){
      ctx.fillStyle = '#3a2716'; ctx.fillRect(14, logTop+2, 30, 4);
      ctx.fillStyle = '#573a20'; ctx.fillRect(14, logTop+2, 4, 4);
      ctx.fillStyle = '#7a5330'; ctx.fillRect(15, logTop+3, 1, 2);
      ctx.fillStyle = '#43301c'; ctx.fillRect(20, logTop, 30, 4);
      ctx.fillStyle = '#6b4a2a'; ctx.fillRect(46, logTop, 4, 4);
      ctx.fillStyle = '#8a6438'; ctx.fillRect(47, logTop+1, 1, 2);
      ctx.fillStyle = 'rgba(0,0,0,.4)'; ctx.fillRect(14, logTop+5, 30, 1); ctx.fillRect(20, logTop+3, 30, 1);
      ctx.fillStyle = '#ff7a2a'; ctx.fillRect(27, logTop, 1, 1); ctx.fillRect(38, logTop, 1, 1);
      ctx.fillStyle = '#ffd06b'; ctx.fillRect(32, logTop, 1, 1);
    }
    const img = ctx.createImageData(W, H);
    function render(){
      const d = img.data;
      for (let i=0; i<size; i++){ const v = px[i], c = palette[v], o = i*4; d[o]=c[0]; d[o+1]=c[1]; d[o+2]=c[2]; d[o+3]= v===0 ? 0 : 255; }
      ctx.putImageData(img,0,0); drawLogs();
    }
    if (matchMedia('(prefers-reduced-motion: reduce)').matches){ for (let i=0;i<60;i++){ seed(); spread(); } render(); return function(){}; }
    let last=0, rafId=0, stopped=false;
    function loop(t){ if(stopped) return; if (t-last > 66){ seed(); spread(); render(); last=t; } rafId=requestAnimationFrame(loop); }
    rafId=requestAnimationFrame(loop);
    return function(){ stopped=true; cancelAnimationFrame(rafId); };   // stop so the loop doesn't run on a detached canvas
  }
  // turbo:load fires on the initial load AND after each Turbo visit (DOMContentLoaded does
  // not). Registered a single time (this body script re-runs per visit); each run's animation
  // loops are cancelled on turbo:before-cache so they don't leak after navigating away.
  if (window.__specsHearthBound) return;
  window.__specsHearthBound = true;
  document.addEventListener('turbo:load', function(){
    var stops = [];
    document.querySelectorAll('.specs-fire').forEach(function(c){ stops.push(startFire(c)); });
    if(stops.length){
      document.addEventListener('turbo:before-cache', function(){ stops.forEach(function(s){ s && s(); }); }, { once: true });
    }
  });
})();
</script>
@endonce
