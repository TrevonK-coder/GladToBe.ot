import './bootstrap';
import Alpine from 'alpinejs';

window.Alpine = Alpine;

// Product page "Spin it in 3D": three.js is split into its own chunk and only
// downloaded when a shopper opens the viewer.
window.gtbMount3d = (el, spec) => import('./mockup3d.js').then((m) => m.mount(el, spec));
window.gtbPrefetch3d = () => import('./mockup3d.js');

Alpine.start();
