// Reels: muted looping product videos that load only when near the screen and play only while
// in view. Used by the full-screen phone feed (/watch), its desktop grid and the shop's reel strip.
//
// Markup: <video data-reel-src="..." poster="..." muted loop playsinline preload="none">.
// watchReels(root, { onActive }) returns a stop() function.

const calm = () =>
    window.matchMedia?.('(prefers-reduced-motion: reduce)').matches || navigator.connection?.saveData === true;

export function watchReels(root, { onActive, threshold = 0.6, scroller = null } = {}) {
    const videos = [...root.querySelectorAll('video[data-reel-src]')];
    const autoplay = !calm();

    const load = (video) => {
        if (!video.src) {
            video.src = video.dataset.reelSrc;
            video.preload = 'auto';
        }
    };

    // Start fetching a little before a video scrolls in (one screen ahead).
    const near = new IntersectionObserver(
        (entries) => entries.forEach((e) => e.isIntersecting && load(e.target)),
        { root: scroller, rootMargin: '100% 100%' },
    );

    const seen = new IntersectionObserver(
        (entries) => {
            entries.forEach((e) => {
                const video = e.target;
                if (e.isIntersecting) {
                    load(video);
                    if (autoplay && !video.dataset.reelPaused) video.play().catch(() => {});
                    onActive?.(videos.indexOf(video), video);
                } else {
                    video.pause();
                }
            });
        },
        { root: scroller, threshold },
    );

    videos.forEach((v) => {
        v.muted = true;
        near.observe(v);
        seen.observe(v);
    });

    return () => {
        near.disconnect();
        seen.disconnect();
        videos.forEach((v) => v.pause());
    };
}

// Tap to pause / resume one reel; remembers a manual pause until the next tap.
export function toggleReel(video) {
    if (!video) return false;
    if (video.paused) {
        delete video.dataset.reelPaused;
        if (!video.src) video.src = video.dataset.reelSrc;
        video.play().catch(() => {});
        return true;
    }
    video.dataset.reelPaused = '1';
    video.pause();
    return false;
}

export async function addReelToBag({ url, token, slug, name, option, size }) {
    const response = await fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': token ?? '',
        },
        body: JSON.stringify({
            slug,
            quantity: 1,
            selected_variations: option ? { [option.title]: size } : {},
        }),
    });
    if (!response.ok) throw new Error(`Add to bag failed (${response.status})`);
    const data = await response.json();
    if (data?.success) {
        window.dispatchEvent(new CustomEvent('cart-updated', { detail: { count: data.count } }));
        window.dispatchEvent(new CustomEvent('cart-toast', { detail: { message: `${name}${size ? ` (${size})` : ''} is in your bag` } }));
    }
    return data;
}
