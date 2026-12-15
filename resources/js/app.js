import './bootstrap';
import Alpine from 'alpinejs';

window.Alpine = Alpine;

// Product page "Spin it in 3D": three.js is split into its own chunk and only
// downloaded when a shopper opens the viewer.
// Products with a turning video (spec.video) get the photo-real turntable instead.
window.gtbMount3d = (el, spec) =>
    (spec?.video ? import('./turntable.js') : import('./mockup3d.js')).then((m) => m.mount(el, spec));
window.gtbPrefetch3d = (spec) => (spec?.video ? import('./turntable.js') : import('./mockup3d.js'));

Alpine.start();
