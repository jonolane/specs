{{-- Ad slot near the footer. Renders the AdSense unit in prod (when configured),
     otherwise a labeled placeholder locally. Real ads only serve on the approved domain. --}}
@php
    $client = config('services.adsense.client');
    $slot   = config('services.adsense.slot');
@endphp

<section class="sp-wrap sp-adzone" style="padding-top:20px; padding-bottom:8px;">
  <div style="border:1px solid var(--sp-border); border-radius:var(--sp-radius); background:var(--sp-bg-elev); padding:12px 14px;">
    <span style="display:block; text-align:center; font-size:9px; letter-spacing:.24em; text-transform:uppercase; color:var(--sp-text-3); margin-bottom:9px;">Advertisement</span>

    @if ($client && $slot)
      <ins class="adsbygoogle" style="display:block"
           data-ad-client="{{ $client }}" data-ad-slot="{{ $slot }}"
           data-ad-format="auto" data-full-width-responsive="true"></ins>
      <script>(adsbygoogle = window.adsbygoogle || []).push({});</script>
    @else
      <div style="min-height:90px; display:grid; place-items:center; text-align:center; border:1px dashed var(--sp-border-hi); border-radius:var(--sp-radius-sm); background:var(--sp-surface-2); padding:14px; font-size:12.5px; color:var(--sp-text-3);">
        <span><strong style="color:var(--sp-text-2);">Ad slot</strong> — set <code>ADSENSE_CLIENT</code> &amp; <code>ADSENSE_SLOT</code> in production to serve live ads.</span>
      </div>
    @endif
  </div>
</section>
