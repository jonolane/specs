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
      <p class="sp-muted" style="margin:0 0 1rem; font-size:14px;">Starting from <x-user-link :user="$from->user" />’s version — tweak anything and save it as your own.</p>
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
            <input type="hidden" name="method" id="method-val" value="{{ old('method', $src->method ?? '') }}">
            <div class="sp-qchips" data-picker="method"></div>
            <div class="sp-fw" data-combo="method-add">
              <input class="sp-input" id="method-add" placeholder="Add a method…" autocomplete="off">
              <div class="sp-cmenu"></div>
            </div>
          </div>
          <div>
            <label class="sp-label">Garnish</label>
            <input type="hidden" name="garnish" id="garnish-val" value="{{ old('garnish', $src->garnish ?? '') }}">
            <div class="sp-qchips" data-picker="garnish"></div>
            <div class="sp-fw" data-combo="garnish-add">
              <input class="sp-input" id="garnish-add" placeholder="Add a garnish…" autocomplete="off">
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
    if (window.__specCreateBound) return;   // register the turbo:load hook once
    window.__specCreateBound = true;
    document.addEventListener('turbo:load', function(){
    if(!document.getElementById('ings')) return;   // only on the create/edit form
    const ac = new AbortController();
    document.addEventListener('turbo:before-cache', () => ac.abort(), { once: true });
    /* ---------- suggestion lists (mock what a spirits API would return) ---------- */
    const CATEGORIES = ['Agave','Aperitivo','Bourbon','Brandy','Classics','Coffee','Gin','Rum','Sours','Tiki','Zero-proof'];
    const GLASSES = ['Collins','Coupe','Flute','Highball','Martini','Nick & Nora','Rocks','Wine'];
    const SPIRITS = ['Agave Syrup','Aged Rum','Amaretto','Amaro Averna','Amaro Montenegro','Amaro Nonino','Angostura Bitters','Aperol','Bénédictine','Blanc Vermouth','Blanco Tequila','Bourbon','Cachaça','Campari','Cocchi Americano','Coffee Liqueur','Cognac','Cranberry Juice','Cynar','Demerara Syrup','Drambuie','Dry Vermouth','Egg White','Fernet-Branca','Galliano','Gin','Grapefruit Juice','Green Chartreuse','Grenadine','Honey Syrup','Irish Whiskey','Lemon Juice','Lillet Blanc','Lime Juice','Maraschino Liqueur','Mezcal','Orange Bitters','Orange Curaçao','Orange Juice','Orgeat','Peychaud’s Bitters','Pineapple Juice','Pisco','Reposado Tequila','Rye Whiskey','Scotch','Simple Syrup','Soda Water','St-Germain','Suze','Sweet Vermouth','Triple Sec','Vodka','White Rum','Yellow Chartreuse'];
    // Ingredients where the name IS the product (single-maker liqueurs/amari). When one of these is
    // the ingredient, there's no separate "brand" to choose — the bottle field gets disabled below.
    // Sourced from config('specs.proprietary_ingredients') so the form, the promote logic, and the
    // `specs:normalize-bottles` command all agree.
    const PROPRIETARY = new Set(@json(config('specs.proprietary_ingredients')).map(s => s.toLowerCase()));
    const BOTTLES = {
      'Bourbon':['Buffalo Trace','Eagle Rare','Four Roses','Maker’s Mark','Wild Turkey 101','Woodford Reserve'],
      'Rye Whiskey':['Michter’s Rye','Old Overholt','Rittenhouse','Sazerac Rye','WhistlePig 10'],
      'Gin':['Beefeater','Fords','Hendrick’s','Plymouth','Sipsmith','Tanqueray'],
      'Sweet Vermouth':['Carpano Antica','Cocchi di Torino','Dolin Rouge','Punt e Mes'],
      'Dry Vermouth':['Dolin Dry','Martini Extra Dry','Noilly Prat'],
      'Blanco Tequila':['Espolòn Blanco','Fortaleza Blanco','Ocho Blanco'],
      'Mezcal':['Banhez','Del Maguey Vida','Montelobos'],
      'Aged Rum':['Appleton 12','El Dorado 12','Plantation OFTD'],
      'White Rum':['Bacardí','Flor de Caña 4','Plantation 3 Stars','Probitas'],
      'Cognac':['H by Hine','Pierre Ferrand 1840','Rémy Martin VSOP'],
      'Reposado Tequila':['Espolòn Reposado','Fortaleza Reposado','Siete Leguas Reposado'],
      'Scotch':['Famous Grouse','Johnnie Walker Black','Laphroaig 10','Monkey Shoulder'],
      'Irish Whiskey':['Bushmills','Jameson','Powers','Redbreast 12'],
      'Vodka':['Absolut','Grey Goose','Ketel One','Smirnoff','Tito’s'],
      'Triple Sec':['Cointreau','Combier','Grand Marnier','Pierre Ferrand Dry Curaçao'],
      'Blanc Vermouth':['Cocchi Bianco','Dolin Blanc','Martini Bianco'],
      'Coffee Liqueur':['Kahlúa','Mr Black','Tia Maria'],
      'Amaretto':['Disaronno','Lazzaroni','Luxardo Amaretto'],
      'Cachaça':['Avuá','Leblon','Novo Fogo'],
      'Pisco':['Barsol','Capel','Macchu Pisco'],
    };
    // Flat, de-duped, alphabetized fallback shown in the bottle field before an ingredient is chosen.
    const ALL_BOTTLES = [...new Set(Object.values(BOTTLES).flat())].sort((a, b) => a.localeCompare(b));
    const METHODS = ['Stirred','Shaken','Dry shake','Built in glass','Muddled','Rolled','Blended','Swizzled','Thrown'];
    const GARNISHES = ['Orange twist','Lemon twist','Expressed orange peel','Flamed orange peel','Luxardo cherry','Brandied cherry','Olive','Lime wheel','Lemon wheel','Mint sprig','Grapefruit peel','None'];

    // dash-measured ingredients — mostly bitters, plus the non-bitters tail
    const DASH_INGREDIENTS = ['Angostura Bitters','Peychaud’s Bitters','Orange Bitters','Chocolate Bitters','Mole Bitters','Celery Bitters','Aromatic Bitters','Grapefruit Bitters','Cardamom Bitters','Black Walnut Bitters','Absinthe','Saline Solution','Orange Flower Water','Rosewater','Vanilla Extract','Worcestershire Sauce','Hot Sauce'];
    // barspoon/tsp-measured ingredients — syrups & small pours of liqueurs (these keep an optional brand)
    const BARSPOON_INGREDIENTS = ['Demerara Syrup','Simple Syrup','Rich Simple Syrup','Honey Syrup','Agave Syrup','Maple Syrup','Grenadine','Orgeat','Falernum','Sugar','Maraschino Liqueur','Green Chartreuse','Yellow Chartreuse','Bénédictine','Absinthe','Crème de Cacao','Crème de Violette','Grand Marnier','Allspice Dram'];
    // "top with" ingredients — the fizzy/wine pour that fills the glass (brand can matter: Fever-Tree, a specific prosecco)
    const TOP_INGREDIENTS = ['Soda Water','Club Soda','Tonic Water','Prosecco','Champagne','Sparkling Wine','Ginger Beer','Ginger Ale','Lemon-Lime Soda','Cola','Grapefruit Soda'];
    // counted ingredients — whole items, not poured
    const COUNT_INGREDIENTS = ['Egg White','Whole Egg','Egg Yolk','Sugar Cube','Mint Leaves','Mint Sprig','Lime Wedge','Lemon Wedge','Orange Slice','Cucumber Slice','Strawberry','Raspberry','Luxardo Cherry'];

    // Every known ingredient name, for tidying free text on commit.
    const ALL_ING = [...new Set([...SPIRITS, ...DASH_INGREDIENTS, ...BARSPOON_INGREDIENTS, ...TOP_INGREDIENTS, ...COUNT_INGREDIENTS])];
    // Trim + collapse runs of whitespace. "aperol   " -> "aperol".
    function cleanStr(v){ return (v || '').trim().replace(/\s+/g, ' '); }
    // Clean, then snap to the known entry's canonical spelling/casing if one matches (case-insensitive).
    // "aperol   " -> "Aperol". A genuine custom value keeps the user's (cleaned) text.
    function canon(v, list){
      const c = cleanStr(v);
      const hit = list.find(o => o.toLowerCase() === c.toLowerCase());
      return hit || c;
    }

    // Bar-friendly snap points (includes thirds): ¼ ⅓ ½ ⅔ ¾ + wholes.
    const FR_STEPS = [0, 0.25, 0.333, 0.5, 0.667, 0.75];
    function genSnaps(min, max){
      const out = [];
      for(let w=Math.floor(min); w<=max+1e-9; w++){
        FR_STEPS.forEach(f => { const v = Math.round((w+f)*1000)/1000; if(v>=min-1e-9 && v<=max+1e-9) out.push(v); });
      }
      return out.filter((v,i)=>out.indexOf(v)===i).sort((a,b)=>a-b);
    }

    const UNITS = {
      oz:   {label:'oz',        short:'oz',   min:0,   max:4,   snaps:genSnaps(0,4), px:150},
      ml:   {label:'ml',        short:'ml',   min:0,   max:120, step:5,   big:30, px:3.2},
      dash: {label:'dash',      short:'dash', min:1,   max:8,   step:1,   big:1,  px:46},
      drop: {label:'drop',      short:'drop', min:1,   max:20,  step:1,   big:5,  px:22},
      bsp:  {label:'barspoon',  short:'bsp',  min:0.5, max:4,   step:0.5, big:1,  px:92},
      tsp:  {label:'tsp',       short:'tsp',  min:0,   max:4,   snaps:genSnaps(0,4), px:120},
      part: {label:'part',      short:'part', min:0.5, max:6,   step:0.5, big:1,  px:82},
      whole:{label:'count',     short:'',     min:1,   max:12,  step:1,   big:1,  px:34},
      top:  {label:'top (fill)', short:'top', noAmount:true},
    };
    const FRACTION_UNITS = ['oz','tsp','bsp','part'];
    const fmtNum = v => { v = Math.round(v*100)/100; return (v % 1 === 0) ? String(v) : String(v).replace(/0+$/,''); };

    // Decimal → fraction glyph for display (⅓, ⅔, ¾…); falls back to decimal for odd values.
    const FRAC_GLYPH = {'0':'','0.125':'⅛','0.25':'¼','0.333':'⅓','0.375':'⅜','0.5':'½','0.625':'⅝','0.667':'⅔','0.75':'¾','0.875':'⅞'};
    function fmtFrac(v){
      v = Math.round(v*1000)/1000;
      const whole = Math.floor(v + 1e-9);
      const frac = Math.round((v - whole)*1000)/1000;
      let glyph;
      for(const k in FRAC_GLYPH){ if(Math.abs(frac - parseFloat(k)) < 0.004){ glyph = FRAC_GLYPH[k]; break; } }
      if(glyph === undefined) return fmtNum(v);
      if(glyph === '') return String(whole);
      return (whole>0 ? whole : '') + glyph;
    }

    const $ = s => document.querySelector(s);
    const el = (t,c) => { const e = document.createElement(t); if(c) e.className = c; return e; };
    const esc = s => String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/"/g,'&quot;');

    /* ---------- generic combobox / autocomplete ---------- */
    function attachCombo(fw, {getOptions, allowCustom=true, showAllOnFocus=false, onChange, onCommit}){
      const input = fw.querySelector('.sp-input');
      const menu = fw.querySelector('.sp-cmenu');
      function render(){
        const val = input.value.trim();
        const opts = getOptions();
        let list = showAllOnFocus && val==='' ? opts : opts.filter(o => o.toLowerCase().includes(val.toLowerCase()));
        menu.innerHTML = '';
        list.slice(0,40).forEach(o => {
          const d = el('div','sp-copt'); d.textContent = o;
          d.addEventListener('mousedown', e => { e.preventDefault(); input.value = o; close(); onChange && onChange(o,false); onCommit && onCommit(o); });
          menu.appendChild(d);
        });
        const exact = opts.some(o => o.toLowerCase() === val.toLowerCase());
        if(allowCustom && val !== '' && !exact){
          const d = el('div','sp-copt custom'); d.innerHTML = 'Add “'+val+'” <span class="tagq">custom</span>';
          d.addEventListener('mousedown', e => { e.preventDefault(); close(); onChange && onChange(val,true); onCommit && onCommit(val); });
          menu.appendChild(d);
        }
        menu.classList.toggle('open', menu.children.length>0);
      }
      function close(){ menu.classList.remove('open'); }
      input.addEventListener('focus', render);
      input.addEventListener('input', () => { render(); onChange && onChange(input.value, true); });
      input.addEventListener('click', render);
      input.addEventListener('blur', () => { onCommit && onCommit(input.value); });
      fw._close = close;
      return { input };
    }
    document.addEventListener('mousedown', e => {
      document.querySelectorAll('.sp-fw').forEach(fw => { if(!fw.contains(e.target) && fw._close) fw._close(); });
    }, { signal: ac.signal });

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
      row._amt = amt; row._hAmt = hAmt; row._hUnit = hUnit; row._hCustom = hCustom; row._sfw = sfw; row._bfw = bfw;

      // The ingredient field offers bitters when the unit is dash, spirits otherwise.
      const ingOptions = () => {
        const u = data.unit;
        if(u==='dash' || u==='drop') return DASH_INGREDIENTS;
        if(u==='bsp' || u==='tsp') return BARSPOON_INGREDIENTS;
        if(u==='top') return TOP_INGREDIENTS;
        if(u==='whole') return COUNT_INGREDIENTS;
        return SPIRITS;
      };
      attachCombo(sfw, {getOptions:ingOptions, allowCustom:true, showAllOnFocus:true, onChange:(v,custom)=>{
        // Live typing tracks the raw value; tidy-up happens on commit.
        data.spirit = v;
        sfw.querySelector('.sp-input').value = v;
        refreshBottleState(row);
      }, onCommit:(v)=>{
        // On commit, trim/collapse and snap to the canonical name/casing if it's a known ingredient.
        const cv = canon(v, ALL_ING);
        data.spirit = cv;
        sfw.querySelector('.sp-input').value = cv;
        data.spiritCustom = ! ALL_ING.some(s => s.toLowerCase() === cv.toLowerCase());
        hCustom.value = data.spiritCustom ? '1' : '0';
        refreshBottleState(row);
      }});
      attachCombo(bfw, {getOptions:()=> (BOTTLES[data.spirit] || ALL_BOTTLES), allowCustom:true, showAllOnFocus:true, onChange:(v)=>{
        // Live typing just tracks the value — no promotion mid-keystroke.
        data.bottle = v; bfw.querySelector('.sp-input').value = v;
      }, onCommit:(v)=>{
        // On commit: if a single-maker product was entered as the bottle and no ingredient is set
        // yet, it really belongs in the ingredient field — move it there (canonicalized) and disable
        // the bottle. Otherwise just tidy the bottle text to its canonical spelling/casing.
        if(PROPRIETARY.has(cleanStr(v).toLowerCase()) && !(data.spirit||'').trim()){
          const cs = canon(v, ALL_ING);
          data.spirit = cs;
          sfw.querySelector('.sp-input').value = cs;
          data.bottle = '';
          bfw.querySelector('.sp-input').value = '';
          refreshBottleState(row);
          return;
        }
        const cv = canon(v, ALL_BOTTLES);
        data.bottle = cv;
        bfw.querySelector('.sp-input').value = cv;
      }});

      sfw.querySelector('.sp-input').value = data.spirit;
      bfw.querySelector('.sp-input').value = data.bottle;
      paintAmt(row);
      updateRowMode(row);
      ings.appendChild(row);
      return row;
    }
    function paintAmt(row){
      const unit = row._data.unit; const u = UNITS[unit];
      const numEl = row._amt.querySelector('.num'); const uEl = row._amt.querySelector('.u');
      if(u.noAmount){ numEl.textContent='Top'; uEl.textContent=''; row._hAmt.value=''; row._hUnit.value=unit; return; }
      const amt = row._data.amt;
      numEl.textContent = FRACTION_UNITS.includes(unit) ? fmtFrac(amt) : fmtNum(amt);
      let suffix = '';
      if(amt != 1){ if(unit==='dash') suffix='es'; else if(unit==='drop') suffix='s'; }
      uEl.textContent = u.short ? (' ' + u.short + suffix) : '';
      row._hAmt.value = amt;
      row._hUnit.value = unit;
    }
    // Small-dose rows (dash/drop) collapse to a single field (no brand column to misuse).
    function updateRowMode(row){
      if(!row || !row._sfw) return;
      const u = row._data.unit;
      const small = (u === 'dash' || u === 'drop');
      row.classList.toggle('is-dash', small);
      const sIn = row._sfw.querySelector('.sp-input');
      if(small){
        sIn.placeholder = u === 'drop' ? 'Drops of — saline, tincture, bitters…' : 'Bitters — Angostura, Peychaud’s…';
        row._bfw.style.display = 'none';
        if(row._data.bottle){ row._data.bottle=''; row._bfw.querySelector('.sp-input').value=''; }
      } else {
        if(u === 'top') sIn.placeholder = 'Top with — soda, prosecco, tonic…';
        else if(u === 'whole') sIn.placeholder = 'Ingredient — e.g. Egg White, Mint leaves';
        else if(u === 'bsp' || u === 'tsp') sIn.placeholder = 'Ingredient — e.g. Demerara Syrup, Maraschino';
        else sIn.placeholder = 'Ingredient — e.g. Bourbon, Lime Juice';
        row._bfw.style.display = '';
      }
      refreshBottleState(row);
    }
    // When the ingredient is a single-maker product (Campari, Cynar, Bénédictine…), the brand IS the
    // ingredient — so clear and disable the bottle field rather than invite an inconsistent entry.
    function refreshBottleState(row){
      if(!row || !row._bfw) return;
      const u = row._data.unit;
      const small = (u === 'dash' || u === 'drop');   // already hidden by updateRowMode
      const prop = PROPRIETARY.has((row._data.spirit || '').trim().toLowerCase());
      const bIn = row._bfw.querySelector('.sp-input');
      if(prop && !small){
        if(row._data.bottle){ row._data.bottle = ''; bIn.value = ''; }
        bIn.disabled = true;
        bIn.placeholder = 'No separate brand needed';
        row._bfw.classList.add('is-disabled');
      } else {
        bIn.disabled = false;
        bIn.placeholder = 'Brand / bottle (optional)';
        row._bfw.classList.remove('is-disabled');
      }
    }
    $('#addIng').addEventListener('click', () => makeIngredient({amt:1, unit:'oz'}));

    /* ---------- amount scrubber ---------- */
    const scrub = $('#scrub'), strip = $('#strip'), ruler = $('#ruler'), scrubVal = $('#scrubVal'), scrubUnits = $('#scrubUnits');
    let curRow=null, curUnit='oz', curVal=2, CENTER=130;
    function buildUnits(){
      scrubUnits.innerHTML='';
      Object.keys(UNITS).forEach(k=>{
        const b=el('button','sp-unit'+(k===curUnit?' sel':'')); b.type='button'; b.textContent=UNITS[k].label;
        b.addEventListener('click',()=>{ curUnit=k; const c=UNITS[k]; if(!c.noAmount){ if(curVal==null||isNaN(curVal)) curVal=1; curVal=Math.min(Math.max(curVal,c.min),c.max); curVal=snap(curVal,c); } buildUnits(); buildRuler(); });
        scrubUnits.appendChild(b);
      });
    }
    function snap(v,c){
      if(c.snaps){ let best=c.snaps[0], bd=Infinity; c.snaps.forEach(s=>{ const d=Math.abs(s-v); if(d<bd){ bd=d; best=s; } }); return best; }
      return Math.round((v-c.min)/c.step)*c.step + c.min;
    }
    function buildRuler(){
      const c = UNITS[curUnit];
      if(c.noAmount){
        ruler.style.display='none';
        scrubVal.innerHTML = 'Top <small>fills the glass</small>';
        curVal = null;
        if(curRow){ curRow._data.amt=null; curRow._data.unit=curUnit; paintAmt(curRow); updateRowMode(curRow); }
        return;
      }
      ruler.style.display='';
      strip.innerHTML='';
      const range = c.max - c.min;
      strip.style.width = (CENTER*2 + range*c.px) + 'px';
      let points;
      if(c.snaps){ points = c.snaps; }
      else { points=[]; for(let v=c.min; v<=c.max+1e-9; v=Math.round((v+c.step)*1000)/1000) points.push(v); }
      const big = c.big || 1;
      points.forEach(v=>{
        const t=el('div','sp-tick'); const x = CENTER + (v-c.min)*c.px; t.style.left=x+'px';
        const whole = Math.abs(v-Math.round(v))<1e-9;
        const frac = Math.round((v-Math.floor(v))*1000)/1000;
        const half = !whole && Math.abs(frac-0.5)<1e-9;
        const labelIt = c.snaps ? whole : (Math.abs(v % big) < 1e-9);
        if(labelIt){ t.classList.add('major'); const l=el('span','sp-tlab'); l.textContent=(c.snaps?fmtFrac(v):fmtNum(v)); t.appendChild(l); }
        else if(half){ t.classList.add('mid'); }
        strip.appendChild(t);
      });
      setVal(curVal,true);
    }
    function setVal(v,snapIt){
      const c = UNITS[curUnit];
      v = Math.min(Math.max(v,c.min),c.max);
      if(snapIt) v = snap(v,c);
      curVal = v;
      strip.style.transform = 'translateX(' + (-((v-c.min)*c.px)) + 'px)';
      scrubVal.innerHTML = fmtFrac(v) + '<small>' + c.label + '</small>';
      if(curRow){ curRow._data.amt=v; curRow._data.unit=curUnit; paintAmt(curRow); updateRowMode(curRow); }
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
    function setValDisplayOnly(v){ const c=UNITS[curUnit]; v=Math.min(Math.max(v,c.min),c.max); const sv=snap(v,c); scrubVal.innerHTML=fmtFrac(sv)+'<small>'+c.label+'</small>'; curVal=v; if(curRow){curRow._data.amt=sv;curRow._data.unit=curUnit;paintAmt(curRow);updateRowMode(curRow);} }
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
    document.addEventListener('mousedown', e=>{ if(scrub.classList.contains('open') && !scrub.contains(e.target) && !e.target.closest('.sp-amt')) closeScrub(); }, { signal: ac.signal });

    /* ---------- method / garnish — multi-select token pickers ---------- */
    function attachMultiPicker(key, quickList, fullList){
      const hidden = document.getElementById(key+'-val');
      const chipsBox = document.querySelector('[data-picker="'+key+'"]');
      const fw = document.querySelector('[data-combo="'+key+'-add"]');
      const input = fw.querySelector('.sp-input');
      const menu = fw.querySelector('.sp-cmenu');
      let selected = (hidden.value || '').split(',').map(s=>s.trim()).filter(Boolean);

      const has = v => selected.some(s => s.toLowerCase() === v.toLowerCase());
      function sync(){ hidden.value = selected.join(', '); render(); }
      function add(v){ v = v.trim(); if(v && !has(v)) selected.push(v); sync(); }
      function remove(v){ selected = selected.filter(s => s.toLowerCase() !== v.toLowerCase()); sync(); }
      function toggle(v){ has(v) ? remove(v) : add(v); }

      function render(){
        chipsBox.innerHTML = '';
        const quick = quickList.slice(0,6);
        quick.forEach(v => {
          const c = el('button','sp-qchip'+(has(v)?' sel':'')); c.type='button'; c.textContent = v;
          c.addEventListener('click', () => toggle(v));
          chipsBox.appendChild(c);
        });
        // custom selections that aren't in the quick list get a removable chip
        selected.forEach(v => {
          if(quick.some(q => q.toLowerCase() === v.toLowerCase())) return;
          const c = el('button','sp-qchip sel'); c.type='button'; c.innerHTML = esc(v)+' <span style="opacity:.75">✕</span>';
          c.addEventListener('click', () => remove(v));
          chipsBox.appendChild(c);
        });
      }
      function renderMenu(){
        const val = input.value.trim();
        const opts = fullList.filter(o => !has(o));
        const list = val==='' ? opts : opts.filter(o => o.toLowerCase().includes(val.toLowerCase()));
        menu.innerHTML = '';
        list.slice(0,40).forEach(o => {
          const d = el('div','sp-copt'); d.textContent = o;
          d.addEventListener('mousedown', e => { e.preventDefault(); add(o); input.value=''; renderMenu(); });
          menu.appendChild(d);
        });
        const exact = fullList.some(o => o.toLowerCase() === val.toLowerCase());
        if(val!=='' && !exact && !has(val)){
          const d = el('div','sp-copt custom'); d.innerHTML = 'Add “'+esc(val)+'”';
          d.addEventListener('mousedown', e => { e.preventDefault(); add(val); input.value=''; renderMenu(); });
          menu.appendChild(d);
        }
        menu.classList.toggle('open', menu.children.length>0);
      }
      input.addEventListener('focus', renderMenu);
      input.addEventListener('input', renderMenu);
      input.addEventListener('click', renderMenu);
      input.addEventListener('keydown', e => {
        if(e.key==='Enter' || e.key===','){ e.preventDefault(); const v=input.value.trim(); if(v){ add(v); input.value=''; renderMenu(); } }
      });
      // commit whatever's typed when focus leaves, so "type then click away" still adds it
      input.addEventListener('blur', () => { const v=input.value.trim(); if(v){ add(v); input.value=''; } menu.classList.remove('open'); });
      fw._close = () => menu.classList.remove('open');

      render();
    }
    attachMultiPicker('method', METHODS, METHODS);
    attachMultiPicker('garnish', GARNISHES, GARNISHES);

    /* ---------- seed rows ---------- */
    ings.innerHTML = '';   // idempotent: clear before seeding (e.g. a restored snapshot)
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
    });
  })();
  </script>

  @if ($suggest)
  <script>window.__drinkInitial = @json($initialDrink);</script>
  <script>
  // Drink grouping — inline helper under Name. Exact names auto-group (no question);
  // fuzzy matches ask; no match starts a new drink. Keeps #drink_id in sync.
  (function(){
    if (window.__drinkGroupBound) return;   // register the turbo:load hook once
    window.__drinkGroupBound = true;
    document.addEventListener('turbo:load', function(){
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
    });
  })();
  </script>
  @endif
</x-app-layout>
