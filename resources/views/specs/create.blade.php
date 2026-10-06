<x-app-layout>
  @php
    $editing = isset($spec);
    $from = $from ?? null;                       // "Start from this" source (fork)
    $prefillTitle = $prefillTitle ?? null;       // "Add your <drink>" name prefill
    $prefillDrink = $prefillDrink ?? null;
    $src = $editing ? $spec : $from;             // prefill source (edit or fork)

    // Seed the ingredient rows: prefer old() after a validation error, then the
    // source spec (edit or fork), else start with a single empty row.
    $seed = old('ingredients');
    if ($seed === null) {
      $seed = $src
        ? $src->ingredients->map(fn ($i) => [
            'amount'      => $i->amount,
            'unit'        => $i->unit,
            'spirit_type' => $i->spirit_type,
            'bottle'      => $i->bottle,
            'custom'      => $i->is_custom,
          ])->values()->all()
        : [];
    }

    // Drink-grouping state for the inline helper under Name.
    $suggest = config('specs.suggest_drink_link');
    $srcDrink = $editing ? $spec->drink : ($from->drink ?? $prefillDrink);
    $initialDrink = null;
    if (old('drink_id')) {
      $d = \App\Models\Drink::find(old('drink_id'));
      if ($d) $initialDrink = ['id' => $d->id, 'name' => $d->name, 'specs_count' => $d->specs_count];
    } elseif ($srcDrink) {
      $initialDrink = ['id' => $srcDrink->id, 'name' => $srcDrink->name, 'specs_count' => $srcDrink->specs_count];
    }
  @endphp

  <div class="sp-wrap sp-page sp-specform" style="max-width:720px; padding-top:2rem; padding-bottom:6rem;">
    <h1 class="sp-h1 sp-display" style="font-size:2rem; margin:0 0 .35rem;">{{ $editing ? 'Edit Spec' : 'New Spec' }}</h1>
    @if ($from)
      <p class="sp-muted" style="margin:0 0 1rem; font-size:14px;">Starting from <span style="color:var(--sp-velvet);font-weight:600;">{{ '@'.($from->user->username ?? 'someone') }}</span>’s version — tweak anything and save it as your own.</p>
    @endif

    @if ($errors->any())
      <div style="color:var(--sp-velvet); margin-bottom:1rem; font-size:14px;">
        <ul style="margin:0; padding-left:1.1rem;">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
      </div>
    @endif

    <form method="POST" action="{{ $editing ? route('specs.update', $spec) : route('specs.store') }}">
      @csrf
      @if ($editing) @method('PUT') @endif

      <div class="sp-panelbox">

        <div class="sp-fld">
          <label class="sp-label" for="name">Name</label>
          <input id="name" name="title" class="sp-input" placeholder="e.g. Old Fashioned"
                 value="{{ old('title', $src->title ?? ($prefillTitle ?? '')) }}" required style="margin-top:7px;" autocomplete="off">
          <input type="hidden" name="drink_id" id="drink_id" value="{{ old('drink_id', $srcDrink->id ?? '') }}">
          @if ($suggest)
            <div class="sp-group" id="dgroup" data-match-url="{{ route('drinks.match') }}"></div>
          @endif
        </div>

        <div class="{{ config('specs.show_category') ? 'sp-two ' : '' }}sp-fld">
          <div>
            <label class="sp-label">Glass</label>
            <div class="sp-fw has-chev" data-combo="glass" style="margin-top:7px;">
              <input class="sp-input" id="glass" name="glass" placeholder="Select a glass…" autocomplete="off" readonly style="cursor:pointer;"
                     value="{{ old('glass', $src->glass ?? '') }}">
              <span class="sp-chev"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="m6 9 6 6 6-6"/></svg></span>
              <div class="sp-cmenu"></div>
            </div>
          </div>
          @if (config('specs.show_category'))
          <div>
            <label class="sp-label">Category <span class="sp-lab-hint">· type or pick</span></label>
            <div class="sp-fw has-chev" data-combo="category" style="margin-top:7px;">
              <input class="sp-input" id="category" name="category" placeholder="Choose a category…" autocomplete="off"
                     value="{{ old('category', $src->category ?? '') }}">
              <span class="sp-chev"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="m6 9 6 6 6-6"/></svg></span>
              <div class="sp-cmenu"></div>
            </div>
          </div>
          @endif
        </div>

        <div class="sp-fld">
          <label class="sp-label">Ingredients</label>
          <p class="sp-ing-note">Set an amount, name the <b>ingredient</b> (spirit, bitters, syrup, juice…), and optionally a specific brand or bottle.</p>
          <div id="ings"></div>
          <button class="sp-addbtn" type="button" id="addIng">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M12 5v14M5 12h14"/></svg> Add ingredient
          </button>
        </div>

        <div class="sp-two sp-two-mg sp-fld">
          <div>
            <label class="sp-label">Method</label>
            <div class="sp-qchips" data-chips="method"></div>
            <div class="sp-fw" data-combo="method">
              <input class="sp-input" id="method" name="method" placeholder="Stirred, shaken…" autocomplete="off"
                     value="{{ old('method', $src->method ?? '') }}">
              <div class="sp-cmenu"></div>
            </div>
          </div>
          <div>
            <label class="sp-label">Garnish</label>
            <div class="sp-qchips" data-chips="garnish"></div>
            <div class="sp-fw" data-combo="garnish">
              <input class="sp-input" id="garnish" name="garnish" placeholder="Orange twist…" autocomplete="off"
                     value="{{ old('garnish', $src->garnish ?? '') }}">
              <div class="sp-cmenu"></div>
            </div>
          </div>
        </div>

        <div class="sp-fld">
          <label class="sp-label" for="notes">Notes</label>
          <textarea id="notes" name="notes" class="sp-input" rows="2" placeholder="Anything worth remembering…" style="margin-top:7px;">{{ old('notes', $src->notes ?? '') }}</textarea>
        </div>

        <label class="sp-switch">
          <input type="checkbox" id="pub" name="is_public" value="1" {{ old('is_public', $editing ? $spec->is_public : true) ? 'checked' : '' }}>
          <span class="sp-track"><span class="sp-knob"></span></span>
          <span class="sp-switch-text"><b>Public</b><span>Share this spec to the community library</span></span>
        </label>

        <div class="sp-actions" style="display:flex; justify-content:flex-end; gap:10px; margin-top:22px;">
          <a href="{{ $editing ? route('specs.show', $spec) : route('home') }}" class="sp-btn sp-btn-outline">Cancel</a>
          <button type="submit" class="sp-btn velvet">{{ $editing ? 'Save changes' : 'Save spec' }}</button>
        </div>

      </div>
    </form>
  </div>

  {{-- amount scrubber popover (fixed-position; positioned by JS) --}}
  <div class="sp-scrub" id="scrub">
    <div class="sp-scrub-val" id="scrubVal">2<small>oz</small></div>
    <div class="sp-units" id="scrubUnits"></div>
    <div class="sp-ruler" id="ruler"><div class="sp-needle"></div><div class="sp-strip" id="strip"></div></div>
    <div class="sp-scrub-done"><button class="sp-btn velvet" type="button" id="scrubDone" style="padding:8px 16px;">Done</button></div>
  </div>

  <script>window.__specSeed = @json($seed);</script>
  <script>
  (function(){
    /* ---------- suggestion lists (mock what a spirits API would return) ---------- */
    const CATEGORIES = ['Agave','Aperitivo','Bourbon','Brandy','Classics','Coffee','Gin','Rum','Sours','Tiki','Zero-proof'];
    const GLASSES = ['Collins','Coupe','Flute','Highball','Martini','Nick & Nora','Rocks','Wine'];
    const SPIRITS = ['Bourbon','Rye Whiskey','Scotch','Irish Whiskey','Gin','London Dry Gin','Vodka','Blanco Tequila','Reposado Tequila','Mezcal','White Rum','Aged Rum','Cognac','Sweet Vermouth','Dry Vermouth','Campari','Aperol','Maraschino Liqueur','Triple Sec','Orange Curaçao','Green Chartreuse','Angostura Bitters','Orange Bitters','Peychaud’s Bitters','Simple Syrup','Demerara Syrup','Lime Juice','Lemon Juice','Egg White','Soda Water'];
    const BOTTLES = {
      'Bourbon':['Buffalo Trace','Eagle Rare','Woodford Reserve','Maker’s Mark','Four Roses','Wild Turkey 101'],
      'Rye Whiskey':['Rittenhouse','Sazerac Rye','Michter’s Rye','Old Overholt','WhistlePig 10'],
      'Gin':['Tanqueray','Beefeater','Hendrick’s','Plymouth','Sipsmith'],
      'London Dry Gin':['Tanqueray','Beefeater','Fords'],
      'Sweet Vermouth':['Carpano Antica','Cocchi di Torino','Dolin Rouge','Punt e Mes'],
      'Dry Vermouth':['Dolin Dry','Noilly Prat','Martini Extra Dry'],
      'Campari':['Campari'],'Aperol':['Aperol'],
      'Blanco Tequila':['Ocho Blanco','Fortaleza Blanco','Espolòn Blanco'],
      'Mezcal':['Del Maguey Vida','Banhez','Montelobos'],
      'Aged Rum':['Appleton 12','El Dorado 12','Plantation OFTD'],
      'Cognac':['Pierre Ferrand 1840','H by Hine','Rémy Martin VSOP'],
    };
    const METHODS = ['Stirred','Shaken','Dry shake','Built in glass','Muddled','Rolled','Blended','Swizzled','Thrown'];
    const GARNISHES = ['Orange twist','Lemon twist','Expressed orange peel','Flamed orange peel','Luxardo cherry','Brandied cherry','Olive','Lime wheel','Lemon wheel','Mint sprig','Grapefruit peel','None'];

    const UNITS = {
      oz:  {label:'oz',       short:'oz',   min:0,   max:4, step:0.25, px:150},
      dash:{label:'dash',     short:'dash', min:1,   max:8, step:1,    px:46},
      bsp: {label:'barspoon', short:'bsp',  min:0.5, max:4, step:0.5,  px:92},
      tsp: {label:'tsp',      short:'tsp',  min:0.25,max:4, step:0.25, px:150},
      part:{label:'part',     short:'part', min:0.5, max:6, step:0.5,  px:82},
    };
    const fmtNum = v => { v = Math.round(v*100)/100; return (v % 1 === 0) ? String(v) : String(v).replace(/0+$/,''); };

    const $ = s => document.querySelector(s);
    const el = (t,c) => { const e = document.createElement(t); if(c) e.className = c; return e; };

    /* ---------- generic combobox / autocomplete ---------- */
    function attachCombo(fw, {getOptions, allowCustom=true, showAllOnFocus=false, onChange}){
      const input = fw.querySelector('.sp-input');
      const menu = fw.querySelector('.sp-cmenu');
      function render(){
        const val = input.value.trim();
        const opts = getOptions();
        let list = showAllOnFocus && val==='' ? opts : opts.filter(o => o.toLowerCase().includes(val.toLowerCase()));
        menu.innerHTML = '';
        list.slice(0,40).forEach(o => {
          const d = el('div','sp-copt'); d.textContent = o;
          d.addEventListener('mousedown', e => { e.preventDefault(); input.value = o; close(); onChange && onChange(o,false); });
          menu.appendChild(d);
        });
        const exact = opts.some(o => o.toLowerCase() === val.toLowerCase());
        if(allowCustom && val !== '' && !exact){
          const d = el('div','sp-copt custom'); d.innerHTML = 'Add “'+val+'” <span class="tagq">custom</span>';
          d.addEventListener('mousedown', e => { e.preventDefault(); close(); onChange && onChange(val,true); });
          menu.appendChild(d);
        }
        menu.classList.toggle('open', menu.children.length>0);
      }
      function close(){ menu.classList.remove('open'); }
      input.addEventListener('focus', render);
      input.addEventListener('input', () => { render(); onChange && onChange(input.value, true); });
      input.addEventListener('click', render);
      fw._close = close;
      return { input };
    }
    document.addEventListener('mousedown', e => {
      document.querySelectorAll('.sp-fw').forEach(fw => { if(!fw.contains(e.target) && fw._close) fw._close(); });
    });

    var catFw = $('[data-combo="category"]');
    if(catFw) attachCombo(catFw, {getOptions:()=>CATEGORIES, allowCustom:true, showAllOnFocus:true});
    attachCombo($('[data-combo="glass"]'),    {getOptions:()=>GLASSES,    allowCustom:false, showAllOnFocus:true});

    /* ---------- ingredients ---------- */
    const ings = $('#ings');
    let seq = 0;
    function makeIngredient(data){
      data = Object.assign({amt:2, unit:'oz', spirit:'', bottle:'', spiritCustom:false}, data||{});
      if(!UNITS[data.unit]) data.unit = 'oz';
      if(typeof data.amt !== 'number' || isNaN(data.amt)) data.amt = 2;
      const idx = seq++;
      const row = el('div','sp-ing'); row._data = data;

      const amt = el('button','sp-amt'); amt.type='button';
      amt.innerHTML = '<span class="num"></span><span class="u"></span><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="m6 9 6 6 6-6"/></svg>';
      amt.addEventListener('click', () => openScrub(row, amt));
      const hAmt = el('input'); hAmt.type='hidden'; hAmt.name='ingredients['+idx+'][amount]';
      const hUnit = el('input'); hUnit.type='hidden'; hUnit.name='ingredients['+idx+'][unit]';
      const hCustom = el('input'); hCustom.type='hidden'; hCustom.name='ingredients['+idx+'][custom]'; hCustom.value = data.spiritCustom ? '1' : '0';

      const main = el('div','sp-ing-main');
      const sfw = el('div','sp-fw'); sfw.innerHTML = '<input class="sp-input" name="ingredients['+idx+'][spirit_type]" placeholder="Ingredient — e.g. Bourbon, Angostura" autocomplete="off"><div class="sp-cmenu"></div>';
      const bfw = el('div','sp-fw'); bfw.innerHTML = '<input class="sp-input" name="ingredients['+idx+'][bottle]" placeholder="Brand / bottle (optional)" autocomplete="off"><div class="sp-cmenu"></div>';
      main.appendChild(sfw); main.appendChild(bfw);

      const rm = el('button','sp-rm'); rm.type='button'; rm.setAttribute('aria-label','Remove ingredient');
      rm.innerHTML = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg>';
      rm.addEventListener('click', () => { row.remove(); });

      row.appendChild(amt); row.appendChild(hAmt); row.appendChild(hUnit); row.appendChild(hCustom);
      row.appendChild(main); row.appendChild(rm);
      row._amt = amt; row._hAmt = hAmt; row._hUnit = hUnit; row._hCustom = hCustom;

      attachCombo(sfw, {getOptions:()=>SPIRITS, allowCustom:true, showAllOnFocus:true, onChange:(v,custom)=>{
        data.spirit = v;
        data.spiritCustom = custom && !SPIRITS.some(s=>s.toLowerCase()===v.toLowerCase());
        hCustom.value = data.spiritCustom ? '1' : '0';
        sfw.querySelector('.sp-input').value = v;
      }});
      attachCombo(bfw, {getOptions:()=> (BOTTLES[data.spirit] || Object.values(BOTTLES).flat()), allowCustom:true, showAllOnFocus:true, onChange:(v)=>{
        data.bottle = v; bfw.querySelector('.sp-input').value = v;
      }});

      sfw.querySelector('.sp-input').value = data.spirit;
      bfw.querySelector('.sp-input').value = data.bottle;
      paintAmt(row);
      ings.appendChild(row);
      return row;
    }
    function paintAmt(row){
      const u = UNITS[row._data.unit];
      row._amt.querySelector('.num').textContent = fmtNum(row._data.amt);
      row._amt.querySelector('.u').textContent = ' ' + u.short + (row._data.unit==='dash' && row._data.amt!=1 ? 'es' : '');
      row._hAmt.value = row._data.amt;
      row._hUnit.value = row._data.unit;
    }
    $('#addIng').addEventListener('click', () => makeIngredient({amt:1, unit:'oz'}));

    /* ---------- amount scrubber ---------- */
    const scrub = $('#scrub'), strip = $('#strip'), ruler = $('#ruler'), scrubVal = $('#scrubVal'), scrubUnits = $('#scrubUnits');
    let curRow=null, curUnit='oz', curVal=2, CENTER=130;
    function buildUnits(){
      scrubUnits.innerHTML='';
      Object.keys(UNITS).forEach(k=>{
        const b=el('button','sp-unit'+(k===curUnit?' sel':'')); b.type='button'; b.textContent=UNITS[k].label;
        b.addEventListener('click',()=>{ curUnit=k; const c=UNITS[k]; curVal=Math.min(Math.max(curVal,c.min),c.max); curVal=snap(curVal,c); buildUnits(); buildRuler(); });
        scrubUnits.appendChild(b);
      });
    }
    function snap(v,c){ return Math.round((v-c.min)/c.step)*c.step + c.min; }
    function buildRuler(){
      const c = UNITS[curUnit];
      strip.innerHTML='';
      const range = c.max - c.min;
      strip.style.width = (CENTER*2 + range*c.px) + 'px';
      for(let v=c.min; v<=c.max+1e-9; v=Math.round((v+c.step)*1000)/1000){
        const t=el('div','sp-tick'); const x = CENTER + (v-c.min)*c.px; t.style.left=x+'px';
        const major = Math.abs(v-Math.round(v))<1e-9;
        const half = !major && Math.abs((v*2)-Math.round(v*2))<1e-9;
        if(major){ t.classList.add('major'); const l=el('span','sp-tlab'); l.textContent=fmtNum(v); t.appendChild(l); }
        else if(half){ t.classList.add('mid'); }
        strip.appendChild(t);
      }
      setVal(curVal,true);
    }
    function setVal(v,snapIt){
      const c = UNITS[curUnit];
      v = Math.min(Math.max(v,c.min),c.max);
      if(snapIt) v = snap(v,c);
      curVal = v;
      strip.style.transform = 'translateX(' + (-((v-c.min)*c.px)) + 'px)';
      scrubVal.innerHTML = fmtNum(v) + '<small>' + c.label + '</small>';
      if(curRow){ curRow._data.amt=v; curRow._data.unit=curUnit; paintAmt(curRow); }
    }
    let dragging=false, startX=0, startTx=0;
    function txNow(){ const m=/translateX\((-?[\d.]+)px\)/.exec(strip.style.transform); return m?parseFloat(m[1]):0; }
    ruler.addEventListener('pointerdown', e=>{ dragging=true; startX=e.clientX; startTx=txNow(); ruler.setPointerCapture(e.pointerId); });
    ruler.addEventListener('pointermove', e=>{
      if(!dragging) return;
      const c=UNITS[curUnit]; let tx=startTx+(e.clientX-startX);
      tx=Math.min(0, Math.max(-((c.max-c.min)*c.px), tx));
      strip.style.transform='translateX('+tx+'px)';
      const v = c.min - tx/c.px; setValDisplayOnly(v);
    });
    function setValDisplayOnly(v){ const c=UNITS[curUnit]; v=Math.min(Math.max(v,c.min),c.max); const sv=snap(v,c); scrubVal.innerHTML=fmtNum(sv)+'<small>'+c.label+'</small>'; curVal=v; if(curRow){curRow._data.amt=sv;curRow._data.unit=curUnit;paintAmt(curRow);} }
    ruler.addEventListener('pointerup', ()=>{ dragging=false; setVal(curVal,true); });
    ruler.addEventListener('pointercancel', ()=>{ dragging=false; setVal(curVal,true); });

    function openScrub(row, anchor){
      curRow=row; curUnit=row._data.unit; curVal=row._data.amt;
      buildUnits(); buildRuler();
      scrub.classList.add('open');
      const r = anchor.getBoundingClientRect();
      let top = r.bottom + 8, left = r.left;
      const sw = scrub.offsetWidth, sh = scrub.offsetHeight;
      if(left + sw > window.innerWidth - 12) left = window.innerWidth - sw - 12;
      if(top + sh > window.innerHeight - 12) top = r.top - sh - 8;
      scrub.style.left = Math.max(12,left)+'px'; scrub.style.top = Math.max(12,top)+'px';
    }
    function closeScrub(){ scrub.classList.remove('open'); curRow=null; }
    $('#scrubDone').addEventListener('click', closeScrub);
    document.addEventListener('mousedown', e=>{ if(scrub.classList.contains('open') && !scrub.contains(e.target) && !e.target.closest('.sp-amt')) closeScrub(); });

    /* ---------- method / garnish quick chips ---------- */
    function buildChips(key, list, inputId){
      const box = document.querySelector('[data-chips="'+key+'"]'); const input = document.getElementById(inputId);
      list.slice(0,6).forEach(v=>{
        const c=el('button','sp-qchip'); c.type='button'; c.textContent=v;
        c.addEventListener('click',()=>{ input.value = (input.value===v?'':v); syncChips(key,inputId); });
        box.appendChild(c);
      });
    }
    function syncChips(key,inputId){ const input=document.getElementById(inputId);
      document.querySelectorAll('[data-chips="'+key+'"] .sp-qchip').forEach(c=>c.classList.toggle('sel', c.textContent===input.value)); }
    buildChips('method', METHODS, 'method'); buildChips('garnish', GARNISHES, 'garnish');
    attachCombo($('[data-combo="method"]'),  {getOptions:()=>METHODS,   allowCustom:true, showAllOnFocus:true, onChange:()=>syncChips('method','method')});
    attachCombo($('[data-combo="garnish"]'), {getOptions:()=>GARNISHES, allowCustom:true, showAllOnFocus:true, onChange:()=>syncChips('garnish','garnish')});

    /* ---------- seed rows ---------- */
    const seed = Array.isArray(window.__specSeed) ? window.__specSeed : [];
    if(seed.length){
      seed.forEach(r => makeIngredient({
        amt: (r.amount !== null && r.amount !== undefined && r.amount !== '') ? Number(r.amount) : 2,
        unit: r.unit || 'oz',
        spirit: r.spirit_type || '',
        bottle: r.bottle || '',
        spiritCustom: r.custom === true || r.custom === 1 || r.custom === '1',
      }));
    } else {
      makeIngredient({amt:2, unit:'oz'});
    }
    syncChips('method','method'); syncChips('garnish','garnish');
  })();
  </script>

  @if ($suggest)
  <script>window.__drinkInitial = @json($initialDrink);</script>
  <script>
  // Drink grouping — inline helper under Name. Exact names auto-group (no question);
  // fuzzy matches ask; no match starts a new drink. Keeps #drink_id in sync.
  (function(){
    var box = document.getElementById('dgroup'); if(!box) return;
    var name = document.getElementById('name');
    var hidden = document.getElementById('drink_id');
    var url = box.getAttribute('data-match-url');

    // userChoice: the user's explicit decision (set by buttons); cleared when the name changes.
    var userChoice = window.__drinkInitial ? {type:'link', drink:window.__drinkInitial} : null;
    var comboOpen = false, comboResults = [];
    var suggestion = {kind:'none', drink:null};
    var lastSig = undefined, timer = null, reqId = 0;

    var LINK='<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 13a5 5 0 0 0 7 0l3-3a5 5 0 0 0-7-7l-1 1"/><path d="M14 11a5 5 0 0 0-7 0l-3 3a5 5 0 0 0 7 7l1-1"/></svg>';
    function el(t,c){ var e=document.createElement(t); if(c) e.className=c; return e; }
    function esc(s){ return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/"/g,'&quot;'); }

    // Resolve the desired display from current state — pure, no DOM.
    function resolved(){
      if(name.value.trim() === '') return {mode:'empty'};
      if(comboOpen) return {mode:'combo'};
      if(userChoice) return userChoice.type === 'link' ? {mode:'linked', drink:userChoice.drink} : {mode:'new'};
      if(suggestion.kind === 'exact' && suggestion.drink) return {mode:'linked', drink:suggestion.drink};
      if(suggestion.kind === 'fuzzy' && suggestion.drink) return {mode:'suggest', drink:suggestion.drink};
      return {mode:'new'};
    }
    function sig(r){ return r.mode + (r.drink ? ':'+r.drink.id : ''); }

    // Rebuild the bar ONLY when the resolved state changes — so it never flickers
    // on keystrokes that don't change the outcome (and only once when it does).
    function render(force){
      var r = resolved();
      hidden.value = r.mode === 'linked' ? r.drink.id : '';
      var s = sig(r);
      if(!force && s === lastSig) return;
      lastSig = s;
      box.innerHTML = '';
      if(r.mode === 'empty') return;
      if(r.mode === 'combo') return renderCombo();
      if(r.mode === 'linked') return renderLinked(r.drink);
      if(r.mode === 'suggest') return renderSuggest(r.drink);
      return renderNew();
    }
    function renderSuggest(d){
      var bar = el('div','sp-gbar');
      bar.innerHTML = '<span class="lead"><span class="dot"></span>Looks like <span class="name">'+esc(d.name)+'</span> <span class="count">'+d.specs_count+' spec'+(d.specs_count==1?'':'s')+'</span></span>'+
        '<span class="spacer"></span><span class="acts"><button type="button" class="sp-gmini velvet" id="dyes">✓ Yes, group it</button>'+
        '<button type="button" class="sp-gmini linkbtn" id="dno">No, keep separate</button></span>';
      box.appendChild(bar);
      bar.querySelector('#dyes').onclick=function(){ userChoice={type:'link', drink:d}; render(); };
      bar.querySelector('#dno').onclick=function(){ userChoice={type:'reject'}; render(); };
    }
    function renderLinked(d){
      var bar = el('div','sp-gbar linked');
      bar.innerHTML = '<span class="lead"><span class="ico">'+LINK+'</span>Grouped with <span class="name">'+esc(d.name)+'</span> <span class="count">'+d.specs_count+' spec'+(d.specs_count==1?'':'s')+'</span></span>'+
        '<span class="spacer"></span><span class="acts">'+
          '<button type="button" class="sp-gmini ghost" id="dchange">Change</button>'+
          '<button type="button" class="sp-gmini ghost sp-gx" id="dunlink" aria-label="Remove link" title="Remove link"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M18 6 6 18M6 6l12 12"/></svg></button>'+
        '</span>';
      box.appendChild(bar);
      bar.querySelector('#dchange').onclick=function(){ openCombo(); };
      bar.querySelector('#dunlink').onclick=function(){ userChoice={type:'reject'}; render(); };
    }
    function renderNew(){
      var bar = el('div','sp-gbar isnew');
      bar.innerHTML = '<span class="lead"><span class="spark">✦</span> New drink — this will start its own group</span>'+
        '<span class="spacer"></span><span class="acts"><button type="button" class="sp-gmini ghost" id="dpick">Link to existing…</button></span>';
      box.appendChild(bar);
      bar.querySelector('#dpick').onclick=function(){ openCombo(); };
    }
    function openCombo(){ comboOpen=true; comboResults=[]; render(); var ci=document.getElementById('dcombo'); if(ci){ ci.focus(); fetchCombo(''); } }
    function renderCombo(){
      var bar = el('div','sp-gbar');
      bar.innerHTML = '<span class="lead" style="flex:none;">Link to</span>'+
        '<span class="sp-fw" style="flex:1 1 200px;min-width:180px;"><input class="sp-input" id="dcombo" placeholder="Search drinks…" autocomplete="off" style="padding:9px 11px;font-size:14px;"><div class="sp-cmenu" id="dcombomenu"></div></span>'+
        '<button type="button" class="sp-gmini linkbtn" id="dcancel">Cancel</button>';
      box.appendChild(bar);
      var ci=bar.querySelector('#dcombo'); var t=null;
      ci.addEventListener('input', function(){ clearTimeout(t); t=setTimeout(function(){ fetchCombo(ci.value.trim()); }, 180); });
      bar.querySelector('#dcancel').onclick=function(){ comboOpen=false; render(); };
      paintCombo();
    }
    function fetchCombo(q){
      fetch(url+'?q='+encodeURIComponent(q||name.value.trim()),{headers:{Accept:'application/json'}})
        .then(function(r){return r.json();}).then(function(d){ comboResults=d.results||[]; paintCombo(); }).catch(function(){});
    }
    function paintCombo(){
      var menu=document.getElementById('dcombomenu'); if(!menu) return;
      menu.innerHTML='';
      comboResults.forEach(function(d){
        var o=el('div','sp-copt'); o.innerHTML='<span>'+esc(d.name)+'</span><span class="tagq">'+d.specs_count+' spec'+(d.specs_count==1?'':'s')+'</span>';
        o.addEventListener('mousedown', function(e){ e.preventDefault(); userChoice={type:'link', drink:{id:d.id,name:d.name,specs_count:d.specs_count}}; comboOpen=false; render(); });
        menu.appendChild(o);
      });
      var keep=el('div','sp-copt custom'); keep.textContent='✦ Keep “'+(name.value.trim()||'this')+'” as its own drink';
      keep.addEventListener('mousedown', function(e){ e.preventDefault(); userChoice={type:'reject'}; comboOpen=false; render(); });
      menu.appendChild(keep);
      menu.classList.add('open');
    }
    function fetchMatch(){
      var v=name.value.trim(); if(v===''){ render(); return; }
      var my=++reqId;
      fetch(url+'?q='+encodeURIComponent(v),{headers:{Accept:'application/json'}})
        .then(function(r){return r.json();})
        .then(function(d){ if(my!==reqId) return; suggestion=d.suggestion||{kind:'none',drink:null}; render(); })
        .catch(function(){});
    }
    // Typing a new name voids any prior explicit choice and schedules a fresh match.
    // We DON'T re-render synchronously here — the bar only repaints when fetchMatch
    // resolves and the outcome actually changes, so it never double-flickers.
    name.addEventListener('input', function(){
      userChoice=null; comboOpen=false;
      clearTimeout(timer);
      if(name.value.trim() === ''){ suggestion={kind:'none',drink:null}; render(); return; }
      timer=setTimeout(fetchMatch,200);
    });

    render(true);  // initial paint (shows linked state for edit/fork)
  })();
  </script>
  @endif
</x-app-layout>
