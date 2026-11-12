<div x-data="{ show: false, message: '', type: 'success' }" @toast.window="
    let key = 'toast-' + ($event.detail.key || $event.detail.message);
    if (sessionStorage.getItem(key)) return;
    sessionStorage.setItem(key, '1');
    message = $event.detail.message;
    type = $event.detail.type === 'error' ? 'error' : 'success';
    requestAnimationFrame(() => {
        show = true;
        setTimeout(() => show = false, type === 'error' ? 4500 : 3000);
    });
">
    <div
        x-show="show"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 translate-x-2"
        x-transition:enter-end="opacity-100 translate-x-0"
        x-transition:leave="transition ease-in duration-500"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        style="display: none;"
        class="sp-toast-live"
        :class="{ 'is-error': type === 'error' }"
        role="status"
    >
        <span class="sp-toast-bar" aria-hidden="true"></span>
        <span class="sp-toast-ico" aria-hidden="true">
            <svg x-show="type !== 'error'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
            </svg>
            <svg x-show="type === 'error'" x-cloak viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3.5 21 19.5H3z" /><path stroke-linecap="round" d="M12 10v3.5M12 16.6v.1" />
            </svg>
        </span>
        <span x-text="message"></span>
    </div>
</div>
