import './bootstrap';
import Alpine from 'alpinejs';

window.Alpine = Alpine;

// Confirm dialog: attach x-confirm="'Pesan?'" on any <form>.
Alpine.directive('confirm', (el, { expression }, { evaluate }) => {
    el.addEventListener('submit', (event) => {
        if (el.dataset.confirmed === '1') {
            delete el.dataset.confirmed;
            return;
        }
        event.preventDefault();
        const message = evaluate(expression) || 'Lanjutkan tindakan ini?';
        window.dispatchEvent(new CustomEvent('confirm-dialog', {
            detail: {
                message,
                onConfirm: () => {
                    el.dataset.confirmed = '1';
                    if (typeof el.requestSubmit === 'function') {
                        el.requestSubmit(event.submitter || undefined);
                    } else {
                        el.submit();
                    }
                },
            },
        }));
    });
});

// Copy to clipboard helper: x-copy="text"
Alpine.directive('copy', (el, { expression }, { evaluate }) => {
    el.addEventListener('click', async () => {
        const text = String(evaluate(expression) ?? '');
        try {
            await navigator.clipboard.writeText(text);
            window.dispatchEvent(new CustomEvent('toast', { detail: { message: 'Disalin ke clipboard.', type: 'success' } }));
        } catch {
            window.dispatchEvent(new CustomEvent('toast', { detail: { message: 'Gagal menyalin.', type: 'error' } }));
        }
    });
});

Alpine.data('confirmDialog', () => ({
    open: false,
    message: '',
    onConfirm: null,
    confirm() {
        const callback = this.onConfirm;
        this.open = false;
        this.onConfirm = null;
        if (typeof callback === 'function') callback();
    },
}));

Alpine.data('toastStack', () => ({
    toasts: [],
    push(detail) {
        const id = Date.now() + Math.random();
        const type = detail?.type || 'info';
        this.toasts.push({ id, message: detail?.message || '', type });
        const delay = type === 'error' ? 7000 : 4200;
        setTimeout(() => this.remove(id), delay);
    },
    remove(id) {
        this.toasts = this.toasts.filter((t) => t.id !== id);
    },
}));

Alpine.data('orderForm', (initial = []) => ({
    shoes: initial.length ? initial : [{ shoe_type: '', brand: '', material: '', color: '', size: '' }],
    addShoe() {
        if (this.shoes.length < 10) {
            this.shoes.push({ shoe_type: '', brand: '', material: '', color: '', size: '' });
        }
    },
    removeShoe(index) {
        if (this.shoes.length > 1) this.shoes.splice(index, 1);
    },
}));

Alpine.data('timer', (initialSeconds = 0, running = false) => ({
    seconds: initialSeconds,
    running,
    init() {
        if (this.running) {
            setInterval(() => { this.seconds++; }, 1000);
        }
    },
    format() {
        const s = Math.max(0, this.seconds);
        const h = Math.floor(s / 3600);
        const m = Math.floor((s % 3600) / 60);
        const sec = s % 60;
        return `${String(h).padStart(2, '0')}:${String(m).padStart(2, '0')}:${String(sec).padStart(2, '0')}`;
    },
}));

Alpine.data('sopEditor', (initialSteps = []) => ({
    steps: initialSteps.map((s) => ({ ...s })),
    addStep() {
        if (this.steps.length < 50) {
            this.steps.push({ id: null, title: '', description: '', is_required: true });
        }
    },
    removeStep(index) {
        this.steps.splice(index, 1);
    },
}));

Alpine.data('heroShowcase', () => ({
    tiltX: 0,
    tiltY: 0,
    spotX: 50,
    spotY: 50,
    move(event) {
        if (event.pointerType === 'touch' || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }
        const rect = this.$el.getBoundingClientRect();
        const px = Math.max(0, Math.min(1, (event.clientX - rect.left) / rect.width));
        const py = Math.max(0, Math.min(1, (event.clientY - rect.top) / rect.height));
        this.spotX = px * 100;
        this.spotY = py * 100;
        this.tiltX = (0.5 - py) * 4;
        this.tiltY = (px - 0.5) * 5;
    },
    reset() {
        this.tiltX = 0;
        this.tiltY = 0;
        this.spotX = 50;
        this.spotY = 50;
    },
    get frameStyle() {
        return `transform: perspective(1200px) rotateX(${this.tiltX}deg) rotateY(${this.tiltY}deg);`;
    },
    get spotlightStyle() {
        return `background: radial-gradient(360px circle at ${this.spotX}% ${this.spotY}%, rgba(230, 218, 199, 0.24), transparent 48%);`;
    },
}));

Alpine.data('serviceFilter', (counts = {}) => ({
    filter: 'all',
    counts,
    get visibleCount() {
        if (this.filter === 'all') {
            return Object.values(this.counts).reduce((total, count) => total + Number(count), 0);
        }
        return Number(this.counts[this.filter] ?? 0);
    },
    matches(category) {
        return this.filter === 'all' || this.filter === category;
    },
}));

Alpine.data('processExplorer', (steps = []) => ({
    steps,
    active: 0,
    next() {
        this.active = (this.active + 1) % this.steps.length;
    },
    prev() {
        this.active = (this.active - 1 + this.steps.length) % this.steps.length;
    },
    get progress() {
        return this.steps.length ? ((this.active + 1) / this.steps.length) * 100 : 0;
    },
}));

Alpine.data('tiltFrame', (strength = 4) => ({
    rx: 0,
    ry: 0,
    move(event) {
        if (event.pointerType === 'touch' || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }
        const rect = this.$el.getBoundingClientRect();
        const px = Math.max(0, Math.min(1, (event.clientX - rect.left) / rect.width));
        const py = Math.max(0, Math.min(1, (event.clientY - rect.top) / rect.height));
        this.rx = (0.5 - py) * strength;
        this.ry = (px - 0.5) * (strength + 1);
    },
    reset() {
        this.rx = 0;
        this.ry = 0;
    },
    get style() {
        return `transform: perspective(1200px) rotateX(${this.rx}deg) rotateY(${this.ry}deg);`;
    },
}));

Alpine.start();

// Keep auto-hiding server flash alerts readable, but dismiss them when clicked.
document.querySelectorAll('[data-dismiss]').forEach((el) => {
    el.addEventListener('click', () => el.remove());
});

// Reveal public sections gently as they enter the viewport.
const revealItems = document.querySelectorAll('[data-reveal]');
const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

if (revealItems.length > 0 && 'IntersectionObserver' in window && !prefersReducedMotion) {
    document.documentElement.classList.add('motion-ready');
    const revealObserver = new IntersectionObserver(
        (entries, observer) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        },
        { threshold: 0.1, rootMargin: '0px 0px -36px 0px' },
    );
    revealItems.forEach((el) => revealObserver.observe(el));
} else {
    revealItems.forEach((el) => el.classList.add('is-visible'));
}

// Slim progress indicator for the public editorial pages.
const scrollProgress = document.getElementById('scroll-progress');
if (scrollProgress) {
    let ticking = false;
    const updateProgress = () => {
        const scrollable = document.documentElement.scrollHeight - window.innerHeight;
        const ratio = scrollable > 0 ? Math.min(1, Math.max(0, window.scrollY / scrollable)) : 0;
        scrollProgress.style.transform = `scaleX(${ratio})`;
        ticking = false;
    };
    const requestUpdate = () => {
        if (!ticking) {
            ticking = true;
            window.requestAnimationFrame(updateProgress);
        }
    };
    updateProgress();
    window.addEventListener('scroll', requestUpdate, { passive: true });
    window.addEventListener('resize', requestUpdate);
}
