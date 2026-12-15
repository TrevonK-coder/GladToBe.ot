import './bootstrap';
import Alpine from 'alpinejs';

window.Alpine = Alpine;

// Product page "Spin it in 3D": three.js is split into its own chunk and only
// downloaded when a shopper opens the viewer.
// Products with a turning video (spec.video) get the photo-real turntable instead.
window.gtbMount3d = (el, spec) =>
    (spec?.video ? import('./turntable.js') : import('./mockup3d.js')).then((m) => m.mount(el, spec));
window.gtbPrefetch3d = (spec) => (spec?.video ? import('./turntable.js') : import('./mockup3d.js'));

// Reels (shop strip + /watch feed): a tiny module, loaded on the pages that use it.
window.gtbReels = () => import('./reels.js');

// One reel in the feed: size pick, add to bag, tap to pause.
Alpine.data('reelItem', (reel) => ({
    reel,
    size: '',
    nudge: false,
    adding: false,
    added: false,
    paused: false,
    pick(size) {
        this.size = size;
        this.nudge = false;
    },
    toggle() {
        window.gtbReels().then((m) => {
            this.paused = !m.toggleReel(this.$refs.video);
        });
    },
    async add() {
        if (this.reel.needs_page) {
            window.location.href = this.reel.url;
            return;
        }
        if (this.reel.option && !this.size) {
            this.nudge = true;
            return;
        }
        this.adding = true;
        try {
            const m = await window.gtbReels();
            await m.addReelToBag({ ...window.gtbCart, slug: this.reel.slug, name: this.reel.name, option: this.reel.option, size: this.size });
            this.added = true;
            setTimeout(() => (this.added = false), 2200);
        } catch (error) {
            console.error('Add to bag failed', error);
            window.location.href = this.reel.url;
        } finally {
            this.adding = false;
        }
    },
}));

Alpine.start();
