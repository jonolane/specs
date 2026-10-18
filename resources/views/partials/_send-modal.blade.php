{{-- Global "Send a spec" modal. Opens on the `send-spec` window event ({id, title}) dispatched by
     any .js-send-spec button; lazy-loads the recipient list (people you follow) on first open. --}}
<div
  x-data="{
    open:false, specId:null, specTitle:'', note:'',
    loaded:false, loading:false, sending:false,
    recipients:[], selected:[],
    recipientsUrl: '{{ route('users.recipients') }}',
    sendBase: '{{ url('/specs') }}',
    token: document.querySelector('meta[name=csrf-token]')?.content,
    openFor(d){ this.specId = d.id; this.specTitle = d.title || 'this spec'; this.note=''; this.selected=[]; this.open=true; if(!this.loaded) this.load(); },
    load(){ this.loading=true;
      fetch(this.recipientsUrl, {headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}, credentials:'same-origin'})
        .then(r=>r.json()).then(d=>{ this.recipients = d.recipients||[]; this.loaded=true; this.loading=false; })
        .catch(()=>{ this.loading=false; }); },
    toggle(id){ const i=this.selected.indexOf(id); i>-1 ? this.selected.splice(i,1) : this.selected.push(id); },
    send(){ if(!this.selected.length || this.sending) return; this.sending=true;
      fetch(this.sendBase + '/' + this.specId + '/send', {
        method:'POST', credentials:'same-origin',
        headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest','X-CSRF-TOKEN':this.token,'Content-Type':'application/json'},
        body: JSON.stringify({recipients:this.selected, note:this.note})
      }).then(r=>r.json()).then(d=>{ this.sending=false; this.open=false;
        window.dispatchEvent(new CustomEvent('toast', {detail:{message:'Sent to '+(d.sent||0)+' '+((d.sent===1)?'person':'people')+'.', key:'sent-'+Date.now()}}));
      }).catch(()=>{ this.sending=false; }); },
    sendLabel(){
      if(this.sending) return 'Sending…';
      if(!this.selected.length) return 'Send';
      var names = this.recipients.filter(r => this.selected.includes(r.id)).map(r => '@'+r.username);
      return 'Send to ' + names.join(', ');
    }
  }"
  x-on:send-spec.window="openFor($event.detail)"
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

    <div class="sp-sendlabel">To — people you follow</div>
    <div class="sp-recip-wrap">
      <template x-if="loading"><div class="sp-muted" style="padding:12px 2px;">Loading…</div></template>
      <template x-if="loaded && recipients.length === 0">
        <div class="sp-muted" style="padding:12px 2px;">Follow people to send them specs.</div>
      </template>
      <template x-for="r in recipients" :key="r.id">
        <button type="button" class="sp-recip" :class="{ 'sel': selected.includes(r.id) }" @click="toggle(r.id)">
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

    <button type="button" class="sp-btn velvet sp-btn-block" :disabled="!selected.length || sending" @click="send()">
      <span class="sp-sendbtn-label" x-text="sendLabel()"></span>
    </button>
  </div>
</div>
