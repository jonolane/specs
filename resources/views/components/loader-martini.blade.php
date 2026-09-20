{{-- Martini "sway" page loader. Same behavior as the old ship-wheel <x-loader />
     (shows after a 300ms delay on link clicks / form submits, hidden on pageshow). --}}
<div id="page-loader-martini" style="display: none;" class="sp-ldr">
    <svg class="sp-ldr-martini" width="150" height="160" viewBox="0 0 140 160" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <path class="bowlfill" d="M28 38 L70 84 L112 38 A42 8 0 0 0 28 38 Z"/>
        <path class="liquid" d="M37 46 L103 46 L70 82 Z"/>
        <ellipse class="surface" cx="70" cy="46" rx="33" ry="6"/>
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
    (function() {
        var loader = document.getElementById('page-loader-martini');
        var timer = null;

        document.addEventListener('click', function(e) {
            var link = e.target.closest('a[href]');
            if (link && link.href && !link.href.startsWith('javascript') && !link.hasAttribute('x-on:click') && link.target !== '_blank') {
                timer = setTimeout(function() {
                    loader.style.display = 'flex';
                }, 300);
            }
        });

        document.querySelectorAll('form').forEach(function(f) {
            f.addEventListener('submit', function() {
                timer = setTimeout(function() {
                    loader.style.display = 'flex';
                }, 300);
            });
        });

        window.addEventListener('pageshow', function() {
            clearTimeout(timer);
            loader.style.display = 'none';
        });
    })();
</script>
