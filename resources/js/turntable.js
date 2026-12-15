// Photo-real "Spin it in 3D" for products that have a turning video (a full 360° turn,
// start = front, halfway = back). Drag scrubs the video, so it feels like turning the
// garment by hand while the real fabric sways; wheel or pinch zooms. Same API as
// mockup3d.js mount(): { view(side), spin(on?), dispose() }.
export async function mount(container, spec) {
    // Load the whole clip (about 0.5 MB) into memory first: scrubbing is then instant and
    // works even where the server can't answer byte-range requests.
    const response = await fetch(spec.video);
    if (!response.ok) throw new Error(`video ${response.status}`);
    const blobUrl = URL.createObjectURL(await response.blob());

    const video = document.createElement('video');
    video.src = blobUrl;
    if (spec.poster) video.poster = spec.poster;
    video.muted = true;
    video.loop = true;
    video.playsInline = true;
    video.preload = 'auto';
    video.setAttribute('playsinline', '');
    video.className = 'h-full w-full select-none object-contain';
    video.style.touchAction = 'none';
    video.style.transformOrigin = '50% 50%';
    // Fade the studio backdrop's edges into the page so the video has no hard box.
    video.style.maskImage = 'radial-gradient(closest-side, #000 72%, transparent 100%)';
    video.style.webkitMaskImage = video.style.maskImage;
    video.draggable = false;
    container.appendChild(video);

    await new Promise((resolve, reject) => {
        if (video.readyState >= 1) return resolve();
        video.addEventListener('loadedmetadata', resolve, { once: true });
        video.addEventListener('error', () => reject(new Error('video failed to load')), { once: true });
    });

    const duration = () => video.duration || 1;
    const wrap = (t) => ((t % duration()) + duration()) % duration();
    let spinning = true;
    video.play().catch(() => {});

    // Drag to turn: one full width of drag = one full turn.
    const pointers = new Map();
    let startX = 0;
    let startTime = 0;
    let pinchStart = 0;
    let zoomStart = 1;
    let zoom = 1;
    const setZoom = (z) => {
        zoom = Math.min(2.6, Math.max(1, z));
        video.style.transform = `scale(${zoom})`;
    };

    const onDown = (e) => {
        video.setPointerCapture(e.pointerId);
        pointers.set(e.pointerId, e);
        spinning = false;
        video.pause();
        if (pointers.size === 1) {
            startX = e.clientX;
            startTime = video.currentTime;
        } else if (pointers.size === 2) {
            const [a, b] = [...pointers.values()];
            pinchStart = Math.hypot(a.clientX - b.clientX, a.clientY - b.clientY);
            zoomStart = zoom;
        }
    };
    const onMove = (e) => {
        if (!pointers.has(e.pointerId)) return;
        pointers.set(e.pointerId, e);
        if (pointers.size === 2) {
            const [a, b] = [...pointers.values()];
            setZoom(zoomStart * (Math.hypot(a.clientX - b.clientX, a.clientY - b.clientY) / (pinchStart || 1)));
            return;
        }
        const dx = e.clientX - startX;
        video.currentTime = wrap(startTime - (dx / container.clientWidth) * duration());
    };
    const onUp = (e) => {
        pointers.delete(e.pointerId);
        if (pointers.size === 1) {
            const [p] = [...pointers.values()];
            startX = p.clientX;
            startTime = video.currentTime;
        }
    };
    const onWheel = (e) => {
        e.preventDefault();
        setZoom(zoom * (e.deltaY < 0 ? 1.1 : 0.9));
    };
    video.addEventListener('pointerdown', onDown);
    video.addEventListener('pointermove', onMove);
    video.addEventListener('pointerup', onUp);
    video.addEventListener('pointercancel', onUp);
    video.addEventListener('wheel', onWheel, { passive: false });

    return {
        view(side) {
            spinning = false;
            video.pause();
            // Clips that open on the printed back (spec.start === 'back') hold the front half a turn in.
            const half = (side === 'back') !== (spec.start === 'back');
            video.currentTime = half ? duration() / 2 : 0;
        },
        spin(on) {
            spinning = on ?? !spinning;
            if (spinning) video.play().catch(() => {});
            else video.pause();
            return spinning;
        },
        dispose() {
            video.pause();
            video.removeAttribute('src');
            video.load();
            video.remove();
            URL.revokeObjectURL(blobUrl);
        },
    };
}
