{{-- Global "Send a spec" modal. Opens on the `send-spec` window event ({id, title}) dispatched by any
     .js-send-spec button. Recipients come from the server in bounded sets (never the whole follow graph):
     a ranked "Suggested" bootstrap on open, and a debounced ?q= search that drops into a floating list so
     typing never resizes the modal. Selected people pin to the top of Suggested so they stay deselectable. --}}
<div
  x-data="{
    open:false, specId:null, specTitle:'', note:'', sending:false,
    recipientsUrl: '{{ route('users.recipients') }}',
    sendBase: '{{ url('/specs') }}',
    token: document.querySelector('meta[name=csrf-token]')?.content,

    suggested:[], loadingSug:false, suggestedLoaded:false,
    q:'', results:[], searching:false, dropOpen:false, searchTimer:null,
    selectedIds:[], selectedMap:{},

    openFor(d){
      this.specId = d.id; this.specTitle = d.title || 'this spec';
      this.note=''; this.selectedIds=[]; this.selectedMap={}; this.q=''; this.results=[]; this.dropOpen=false;
      this.open=true;
      this.loadSuggested();
    },
    loadSuggested(){
      this.loadingSug=true;
      fetch(this.recipientsUrl, {headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}, credentials:'same-origin'})
        .then(r=>r.json()).then(d=>{ this.suggested = d.recipients||[]; this.suggestedLoaded=true; this.loadingSug=false; })
        .catch(()=>{ this.loadingSug=false; });
    },
    onSearch(){
      clearTimeout(this.searchTimer);
      var term = this.q.trim();
      if(!term){ this.results=[]; this.searching=false; this.dropOpen=false; return; }
      this.dropOpen=true; this.searching=true;
      this.searchTimer = setTimeout(()=>{
        fetch(this.recipientsUrl + '?q=' + encodeURIComponent(term), {headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}, credentials:'same-origin'})
          .then(r=>r.json()).then(d=>{ if(this.q.trim()!==term) return; this.results = d.recipients||[]; this.searching=false; })
          .catch(()=>{ this.searching=false; });
      }, 220);
    },
    pick(p){
      var i = this.selectedIds.indexOf(p.id);
      if(i>-1){ this.selectedIds.splice(i,1); }
      else { this.selectedIds.push(p.id); this.selectedMap[p.id] = p; }
    },
    /* picking from the search dropdown: select, then close the dropdown + clear the query */
    pickFromSearch(p){ this.pick(p); this.q=''; this.results=[]; this.dropOpen=false; },
    isSel(id){ return this.selectedIds.includes(id); },

    /* The Suggested list keeps its natural order (selecting one just checks it in place, never moves it).
       Only people added from the search dropdown who AREN'T already suggested get pinned on top (newest
       first), and the list stays capped at its row count — a pinned pick pushes the lowest one off. */
    suggestedView(){
      var self = this;
      var extra = this.selectedIds
        .filter(id => !self.suggested.some(p => p.id === id))
        .map(id => self.selectedMap[id]).filter(Boolean)
        .reverse();
      var cap = Math.max(this.suggested.length, extra.length);
      return extra.concat(this.suggested).slice(0, cap);
    },

    send(){ if(!this.selectedIds.length || this.sending) return; this.sending=true;
      fetch(this.sendBase + '/' + this.specId + '/send', {
        method:'POST', credentials:'same-origin',
        headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest','X-CSRF-TOKEN':this.token,'Content-Type':'application/json'},
        body: JSON.stringify({recipients:this.selectedIds, note:this.note})
      }).then(r=>{ if(!r.ok) throw new Error('send failed: '+r.status); return r.json(); }).then(d=>{
        this.sending=false; this.open=false;
        window.dispatchEvent(new CustomEvent('toast', {detail:{message:'Spec sent', key:'sent-'+Date.now()}}));
      }).catch(err=>{ this.sending=false; console.error('Send spec failed', err);
        window.dispatchEvent(new CustomEvent('toast', {detail:{message:'Couldn’t send — please try again.', key:'senderr-'+Date.now()}}));
      }); },
    sendLabel(){
      if(this.sending) return 'Sending…';
      if(!this.selectedIds.length) return 'Send';
      var self = this;
      var names = this.selectedIds.map(id => { var p = self.selectedMap[id]; return p ? '@'+p.username : ''; }).filter(Boolean);
      return 'Send to ' + (names.length<=2 ? names.join(', ') : names.length+' people');
    }
  }"
  x-on:send-spec.window="openFor($event.detail)"
  x-init="$watch('open', value => {
    document.documentElement.classList.toggle('sp-scroll-lock', value);
    document.body.classList.toggle('sp-scroll-lock', value);
  })"
  x-cloak
  class="sp-modal-overlay" :class="{ 'is-open': open }" @keydown.escape.window="open=false">
  <div class="sp-modal-backdrop" @click="open=false"
       x-show="open"
       x-transition:enter="ease-out duration-300"
       x-transition:enter-start="opacity-0"
       x-transition:enter-end="opacity-100"
       x-transition:leave="ease-in duration-200"
       x-transition:leave-start="opacity-100"
       x-transition:leave-end="opacity-0"></div>
  <div class="sp-modal-card" @click.stop
       x-show="open"
       x-transition:enter="ease-out duration-300"
       x-transition:enter-start="opacity-0 translate-y-4 sm:scale-95"
       x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
       x-transition:leave="ease-in duration-200"
       x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
       x-transition:leave-end="opacity-0 translate-y-4 sm:scale-95">
    <div class="sp-modal-head">
      <h3>Send a spec</h3>
      <button type="button" class="sp-finish-x" @click="open=false" aria-label="Close">✕</button>
    </div>

    <div class="sp-sendspec">
      <span class="sp-sendspec-ic">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M5 3h14l-6 8v7"/><path d="M8 21h8"/></svg>
      </span>
      <span class="sp-sendspec-name" x-text="specTitle"></span>
    </div>

    {{-- Search (floating dropdown) — find anyone you follow without resizing the modal. --}}
    <div class="sp-recip-searchwrap" @click.outside="dropOpen=false">
      <div class="sp-recip-search">
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
        <input type="text" x-model="q" @input="onSearch()" @focus="if(q.trim()) dropOpen=true" autocomplete="off" placeholder="Search people you follow…">
      </div>
      <div class="sp-recip-dropdown" x-show="dropOpen && q.trim() !== ''" x-cloak>
        <template x-if="searching"><div class="sp-muted" style="padding:10px 6px;">Searching…</div></template>
        <template x-if="!searching && results.length === 0">
          <div class="sp-muted" style="padding:10px 6px;">No one you follow matches “<span x-text="q"></span>”.</div>
        </template>
        <template x-for="r in results" :key="'s'+r.id">
          <button type="button" class="sp-recip" :class="{ 'sel': isSel(r.id) }" @click="pickFromSearch(r)">
            <span class="sp-avatar" style="width:34px;height:34px;font-size:14px;">
              <template x-if="r.avatar"><img :src="r.avatar" :alt="r.name"></template>
              <template x-if="!r.avatar"><span x-text="r.initial"></span></template>
            </span>
            <span class="sp-recip-meta">
              <span class="sp-recip-name" x-text="r.name"></span>
              <span class="sp-recip-handle" x-text="'@'+r.username"></span>
            </span>
            <span class="sp-recip-check" aria-hidden="true"></span>
          </button>
        </template>
      </div>
    </div>

    <div class="sp-sendlabel">Suggested</div>
    <div class="sp-recip-wrap">
      <template x-if="loadingSug"><div class="sp-muted" style="padding:12px 2px;">Loading…</div></template>
      <template x-if="suggestedLoaded && suggested.length === 0">
        <div class="sp-muted" style="padding:12px 2px;">Follow people to send them specs.</div>
      </template>
      <template x-for="r in suggestedView()" :key="r.id">
        <button type="button" class="sp-recip" :class="{ 'sel': isSel(r.id) }" @click="pick(r)">
          <span class="sp-avatar" style="width:34px;height:34px;font-size:14px;">
            <template x-if="r.avatar"><img :src="r.avatar" :alt="r.name"></template>
            <template x-if="!r.avatar"><span x-text="r.initial"></span></template>
          </span>
          <span class="sp-recip-meta">
            <span class="sp-recip-name" x-text="r.name"></span>
            <span class="sp-recip-handle" x-text="'@'+r.username"></span>
          </span>
          <span class="sp-recip-check" aria-hidden="true"></span>
        </button>
      </template>
    </div>

    <textarea class="sp-sendnote" x-model="note" rows="2" maxlength="255" placeholder="Add a note (optional)…"></textarea>

    <button type="button" class="sp-btn velvet sp-btn-block" :disabled="!selectedIds.length || sending" @click="send()">
      <span class="sp-sendbtn-label" x-text="sendLabel()"></span>
    </button>
  </div>
</div>
