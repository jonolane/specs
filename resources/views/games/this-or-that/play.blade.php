<x-app-layout>
    <div class="sp-content" style="display:flex;flex-direction:column;align-items:center;justify-content:center;"
         x-data='{
            entries: @json($entries),
            pool: [],
            left: null,
            right: null,
            winner: null,
            round: 0,
            totalRounds: 0,
            picked: null,
            transitioning: false,

            init() {
                this.pool = [...this.entries].sort(() => Math.random() - 0.5);
                this.totalRounds = this.pool.length - 1;
                this.left = this.pool.pop();
                this.right = this.pool.pop();
                this.round = 1;
            },

            pick(choice) {
                if (this.transitioning) return;
                this.picked = choice;
                this.transitioning = true;

                setTimeout(() => {
                    let selected = choice === "top" ? this.left : this.right;

                    if (this.pool.length === 0) {
                        this.winner = selected;
                        this.transitioning = false;
                        this.launchConfetti();
                        return;
                    }

                    let next = this.pool.pop();
                    this.round++;

                    if (Math.random() > 0.5) {
                        this.left = selected;
                        this.right = next;
                    } else {
                        this.left = next;
                        this.right = selected;
                    }

                    this.picked = null;
                    this.transitioning = false;
                }, 600);
            },

            launchConfetti() {
                if (matchMedia("(prefers-reduced-motion: reduce)").matches) return;
                const canvas = this.$refs.confetti;
                const ctx = canvas.getContext("2d");
                canvas.width = window.innerWidth;
                canvas.height = window.innerHeight;

                const particles = [];
                // Specs palette — velvet / brass / green / cream.
                const colors = ["#c33236", "#9c1c22", "#d7a94f", "#9a6f22", "#57b784", "#2f6b4d", "#fbecec"];

                for (let i = 0; i < 150; i++) {
                    particles.push({
                        x: canvas.width / 2 + (Math.random() - 0.5) * 200,
                        y: canvas.height / 2,
                        vx: (Math.random() - 0.5) * 18,
                        vy: (Math.random() - 1) * 20 - 5,
                        w: Math.random() * 10 + 4,
                        h: Math.random() * 6 + 2,
                        color: colors[Math.floor(Math.random() * colors.length)],
                        rotation: Math.random() * 360,
                        rotSpeed: (Math.random() - 0.5) * 15,
                        gravity: 0.4 + Math.random() * 0.2,
                        opacity: 1,
                    });
                }

                let frame = 0;
                const maxFrames = 180;

                const animate = () => {
                    if (frame > maxFrames) {
                        ctx.clearRect(0, 0, canvas.width, canvas.height);
                        return;
                    }
                    ctx.clearRect(0, 0, canvas.width, canvas.height);
                    particles.forEach(p => {
                        p.x += p.vx;
                        p.vy += p.gravity;
                        p.y += p.vy;
                        p.rotation += p.rotSpeed;
                        p.vx *= 0.98;
                        if (frame > maxFrames - 40) {
                            p.opacity = Math.max(0, p.opacity - 0.03);
                        }
                        ctx.save();
                        ctx.translate(p.x, p.y);
                        ctx.rotate((p.rotation * Math.PI) / 180);
                        ctx.globalAlpha = p.opacity;
                        ctx.fillStyle = p.color;
                        ctx.fillRect(-p.w / 2, -p.h / 2, p.w, p.h);
                        ctx.restore();
                    });
                    frame++;
                    requestAnimationFrame(animate);
                };
                animate();
            },

            get progress() {
                if (this.totalRounds === 0) return 0;
                return Math.round((this.round / this.totalRounds) * 100);
            }
         }'
    >
        <canvas x-ref="confetti" class="fixed inset-0 z-[9999] pointer-events-none"></canvas>

        <div class="sp-wrap">

        {{-- Game screen --}}
        <div x-show="!winner" class="sp-play-narrow">
            <div class="sp-progress-lbl" x-text="'Round ' + round + ' of ' + totalRounds"></div>
            <div class="sp-progress"><i :style="'width: ' + progress + '%'"></i></div>

            <div class="sp-panelbox" style="margin-top:22px;">
                <button class="sp-vs-opt" @click="pick('top')" :disabled="transitioning"
                        :class="{ 'picked': picked === 'top', 'dim': picked === 'bottom' }"
                        x-text="left"></button>

                <div class="sp-orx">or</div>

                <button class="sp-vs-opt" @click="pick('bottom')" :disabled="transitioning"
                        :class="{ 'picked': picked === 'bottom', 'dim': picked === 'top' }"
                        x-text="right"></button>
            </div>
        </div>

        {{-- Winner screen --}}
        <div x-show="winner" x-cloak
             x-transition:enter="transition ease-out duration-700"
             x-transition:enter-start="opacity-0 scale-90"
             x-transition:enter-end="opacity-100 scale-100"
             class="sp-play-narrow">
            <div class="sp-panelbox sp-winner">
                <p class="eyebrow">The winner is</p>
                <h1 class="name" x-text="winner"></h1>

                <div class="acts">
                    <button class="sp-btn velvet"
                            @click="pool = [...entries].sort(() => Math.random() - 0.5); left = pool.pop(); right = pool.pop(); winner = null; round = 1; picked = null;">
                        Play again
                    </button>
                    <a href="{{ route('games.this-or-that.edit', $userGame) }}" class="sp-btn sp-btn-outline">Edit</a>
                    <a href="{{ route('dashboard') }}" class="sp-btn sp-btn-outline">Bar Games</a>
                </div>
            </div>
        </div>

        </div>
    </div>
</x-app-layout>
