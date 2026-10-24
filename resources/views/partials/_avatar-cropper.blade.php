{{-- Shared avatar cropper modal. Opened by window.openAvatarCropper(file, onApply) from the profile
     form and the finish-profile card. Drag to reposition, slider to zoom; exports a square image. --}}
<div class="sp-cropper" id="avatar-cropper" aria-hidden="true">
  <div class="sp-cropper-box">
    <h3 class="sp-cropper-title">Position your photo</h3>
    <div class="sp-cropper-stage" id="cropper-stage">
      <img id="cropper-img" alt="" draggable="false">
    </div>
    <label class="sp-cropper-zoomwrap">
      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3M11 8v6M8 11h6"/></svg>
      <input type="range" id="cropper-zoom" min="0" max="1" step="0.001" value="0" class="sp-cropper-zoom" aria-label="Zoom">
    </label>
    <div class="sp-cropper-actions">
      <button type="button" class="sp-btn sp-btn-outline sp-btn-sm" id="cropper-cancel">Cancel</button>
      <button type="button" class="sp-btn velvet sp-btn-sm" id="cropper-apply">Apply</button>
    </div>
  </div>
</div>
