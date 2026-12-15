// Interactive 3D garment mockups for the product page.
//
// The garment is built in code: a tee or crew silhouette is triangulated and "inflated"
// into a soft ghost-mannequin shape, and the house prints are drawn onto a canvas texture
// with the site's own fonts. No 3D files to host, no paid generation. Loaded only when a
// shopper taps "Spin it in 3D" (dynamic import from app.js), so the shop pages stay light.
import {
    ACESFilmicToneMapping,
    BufferAttribute,
    BufferGeometry,
    CanvasTexture,
    CatmullRomCurve3,
    Color,
    DirectionalLight,
    Group,
    LinearSRGBColorSpace,
    Mesh,
    MeshBasicMaterial,
    MeshPhysicalMaterial,
    PerspectiveCamera,
    PlaneGeometry,
    PMREMGenerator,
    RepeatWrapping,
    Scene,
    Shape,
    SRGBColorSpace,
    TubeGeometry,
    Vector2,
    Vector3,
    WebGLRenderer,
} from 'three';
import { OrbitControls } from 'three/examples/jsm/controls/OrbitControls.js';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';
import Delaunator from 'delaunator';

// Texture space covers garment coordinates x, y in [-SPAN, SPAN].
const SPAN = 0.78;
const TEX = 2048;

// ---------- silhouette ----------

function outline(garment) {
    const s = new Shape();
    // Right half first (clockwise from the front neck dip), then mirrored.
    const right = [];
    const L = (x, y) => right.push(['L', x, y]);
    const Q = (cx, cy, x, y) => right.push(['Q', cx, cy, x, y]);

    Q(0.12, 0.5, 0.165, 0.6); // front neckline up to the neck edge
    L(0.43, 0.545); // shoulder seam

    if (garment === 'crew') {
        Q(0.5, 0.52, 0.53, 0.42); // shoulder cap
        L(0.68, -0.4); // long sleeve, outer edge
        Q(0.68, -0.44, 0.64, -0.46);
        L(0.56, -0.47); // cuff
        Q(0.53, -0.47, 0.53, -0.43);
        L(0.46, 0.24); // inner sleeve up to the armpit
        L(0.45, 0.2);
        L(0.45, -0.6); // side seam
        Q(0.45, -0.66, 0.4, -0.665); // rib hem corner
    } else {
        Q(0.52, 0.52, 0.6, 0.43); // shoulder cap
        L(0.73, 0.27); // short sleeve, outer edge
        Q(0.745, 0.245, 0.72, 0.225);
        L(0.6, 0.13); // sleeve opening
        Q(0.575, 0.115, 0.555, 0.14);
        L(0.465, 0.255); // under the sleeve to the armpit
        Q(0.44, 0.22, 0.445, 0.15);
        L(0.46, -0.6); // side seam, a touch of flare
        Q(0.465, -0.655, 0.42, -0.66);
    }
    L(0, -0.672); // hem centre

    // Build the closed shape: right half, then the left half mirrored back up.
    s.moveTo(0, 0.5);
    for (const seg of right) {
        if (seg[0] === 'L') s.lineTo(seg[1], seg[2]);
        else s.quadraticCurveTo(seg[1], seg[2], seg[3], seg[4]);
    }
    const back = [];
    let start = [0, 0.5];
    for (const seg of right) {
        const end = seg[0] === 'L' ? [seg[1], seg[2]] : [seg[3], seg[4]];
        back.push({ seg, from: start, to: end });
        start = end;
    }
    for (let i = back.length - 1; i >= 0; i--) {
        const { seg, from } = back[i];
        if (seg[0] === 'L') s.lineTo(-from[0], from[1]);
        else s.quadraticCurveTo(-seg[1], seg[2], -from[0], from[1]);
    }

    const pts = s.getSpacedPoints(520);
    pts.pop();
    return pts;
}

function insidePolygon(p, poly) {
    let inside = false;
    for (let i = 0, j = poly.length - 1; i < poly.length; j = i++) {
        const a = poly[i];
        const b = poly[j];
        if ((a.y > p.y) !== (b.y > p.y) && p.x < ((b.x - a.x) * (p.y - a.y)) / (b.y - a.y) + a.x) inside = !inside;
    }
    return inside;
}

function distanceToEdge(x, y, poly) {
    let best = Infinity;
    for (let i = 0, j = poly.length - 1; i < poly.length; j = i++) {
        const ax = poly[j].x;
        const ay = poly[j].y;
        const dx = poly[i].x - ax;
        const dy = poly[i].y - ay;
        const t = Math.max(0, Math.min(1, ((x - ax) * dx + (y - ay) * dy) / (dx * dx + dy * dy)));
        const ex = ax + t * dx - x;
        const ey = ay + t * dy - y;
        const d = ex * ex + ey * ey;
        if (d < best) best = d;
    }
    return Math.sqrt(best);
}

// Cheap smooth value noise for soft drape wrinkles.
function wrinkle(x, y) {
    return (
        Math.sin(x * 9.1 + y * 3.7) * 0.5 +
        Math.sin(x * 4.3 - y * 11.2 + 1.3) * 0.35 +
        Math.sin((x + y) * 17.0 + 0.7) * 0.15
    );
}

function garmentGeometry(garment) {
    const poly = outline(garment);
    const step = 0.016;
    const pts = poly.map((p) => [p.x, p.y]);

    for (let y = -0.7; y <= 0.62; y += step) {
        for (let x = -0.76; x <= 0.76; x += step) {
            const jx = x + (((Math.round(y / step) % 2) + 2) % 2) * step * 0.5;
            const p = new Vector2(jx, y);
            if (insidePolygon(p, poly) && distanceToEdge(jx, y, poly) > step * 0.55) pts.push([jx, y]);
        }
    }

    const del = Delaunator.from(pts);
    const tris = [];
    for (let i = 0; i < del.triangles.length; i += 3) {
        const a = pts[del.triangles[i]];
        const b = pts[del.triangles[i + 1]];
        const c = pts[del.triangles[i + 2]];
        const cx = (a[0] + b[0] + c[0]) / 3;
        const cy = (a[1] + b[1] + c[1]) / 3;
        if (insidePolygon(new Vector2(cx, cy), poly)) tris.push(del.triangles[i], del.triangles[i + 1], del.triangles[i + 2]);
    }

    // Depth profile: a rounded seam at the edge, a fuller torso, flatter sleeves.
    const n = pts.length;
    const depth = new Float32Array(n);
    const reach = 0.16;
    for (let i = 0; i < n; i++) {
        const [x, y] = pts[i];
        const d = i < poly.length ? 0 : distanceToEdge(x, y, poly);
        const t = Math.min(d / reach, 1);
        const round = Math.sqrt(1 - (1 - t) * (1 - t));
        const torso = Math.max(0, 1 - (x / 0.47) ** 2) * (y < 0.42 ? 1 : Math.max(0, 1 - (y - 0.42) / 0.2)) * (y > -0.45 ? 1 : 0.75 + 0.25 * Math.max(0, 1 - (-0.45 - y) / 0.22));
        const chest = Math.exp(-(((y - 0.18) / 0.32) ** 2)) * 0.025;
        const fold = wrinkle(x, y) * 0.011 * t + Math.max(0, 0.5 - Math.abs(y + 0.62) * 6) * Math.sin(x * 40) * 0.004;
        depth[i] = round * (0.05 + torso * (0.115 + chest)) + fold;
    }

    const pos = new Float32Array(n * 2 * 3);
    const uv = new Float32Array(n * 2 * 2);
    for (let i = 0; i < n; i++) {
        const [x, y] = pts[i];
        const k = n + i;
        pos.set([x, y, depth[i]], i * 3);
        pos.set([x, y, -depth[i] * 0.92], k * 3);
        const v = (y + SPAN) / (2 * SPAN);
        uv.set([(x + SPAN) / (2 * SPAN), v], i * 2);
        uv.set([(-x + SPAN) / (2 * SPAN), v], k * 2); // back reads correctly from behind
    }

    const index = [];
    for (let i = 0; i < tris.length; i += 3) {
        // Delaunator winds clockwise in y-up space; flip for the front face.
        index.push(tris[i], tris[i + 2], tris[i + 1]);
    }
    const frontCount = index.length;
    for (let i = 0; i < tris.length; i += 3) index.push(n + tris[i], n + tris[i + 1], n + tris[i + 2]);

    const geo = new BufferGeometry();
    geo.setAttribute('position', new BufferAttribute(pos, 3));
    geo.setAttribute('uv', new BufferAttribute(uv, 2));
    geo.setIndex(index);
    geo.addGroup(0, frontCount, 0);
    geo.addGroup(frontCount, index.length - frontCount, 1);
    geo.computeVertexNormals();
    return { geo, poly };
}

function collarCurve(garment) {
    // Follows the neckline: front dip up to the neck edges, around the back.
    const pts = [];
    for (let i = 0; i <= 24; i++) {
        const t = i / 24;
        const x = -0.165 + 0.33 * t;
        const yFront = 0.5 + 0.1 * Math.pow(Math.abs(x) / 0.165, 1.8);
        pts.push(new Vector3(x, yFront, 0.012));
    }
    for (let i = 23; i >= 1; i--) {
        const t = i / 24;
        const x = -0.165 + 0.33 * t;
        const yBack = 0.585 + 0.015 * Math.pow(Math.abs(x) / 0.165, 2);
        pts.push(new Vector3(x, yBack, -0.03));
    }
    return new CatmullRomCurve3(pts, true, 'centripetal');
}

// ---------- textures ----------

const toPx = (x, y) => [((x + SPAN) / (2 * SPAN)) * TEX, ((SPAN - y) / (2 * SPAN)) * TEX];
const unit = (u) => (u / (2 * SPAN)) * TEX;

function shade(hex, amount) {
    const c = new Color(hex);
    const hsl = {};
    c.getHSL(hsl);
    c.setHSL(hsl.h, hsl.s, Math.max(0, Math.min(1, hsl.l + amount)));
    return `#${c.getHexString()}`;
}

function distress(ctx, x, y, w, h, seed = 7) {
    ctx.save();
    ctx.globalCompositeOperation = 'destination-out';
    let s = seed;
    const rand = () => ((s = (s * 16807) % 2147483647) / 2147483647);
    for (let i = 0; i < 2600; i++) {
        const r = rand() * 3.2 + 0.4;
        ctx.globalAlpha = 0.25 + rand() * 0.6;
        ctx.beginPath();
        ctx.arc(x + rand() * w, y + rand() * h, r, 0, Math.PI * 2);
        ctx.fill();
    }
    ctx.restore();
}

function fitText(ctx, text, font, width) {
    ctx.font = `200px ${font}`;
    const w = ctx.measureText(text).width;
    return (200 * width) / w;
}

function drawStack(ctx, p, center) {
    const [cx, top] = toPx(center[0], center[1]);
    const width = unit(0.36);
    const lines = ['GLAD', 'TO BE', 'FREE'];
    let y = top;
    const grad = ctx.createLinearGradient(0, top, 0, top + unit(0.5));
    grad.addColorStop(0, p.ink2 || p.ink);
    grad.addColorStop(1, p.ink);
    ctx.fillStyle = grad;
    ctx.textAlign = 'center';
    ctx.textBaseline = 'top';
    for (const line of lines) {
        const size = fitText(ctx, line, 'Anton', width);
        ctx.font = `${size}px Anton`;
        ctx.fillText(line, cx, y);
        y += size * 1.12;
    }
    distress(ctx, cx - width / 2, top, width, y - top, 11);
}

function drawFist(ctx, cx, cy, s, color) {
    ctx.save();
    ctx.fillStyle = color;
    ctx.translate(cx, cy);
    const r = (x, y, w, h, rad) => {
        ctx.beginPath();
        ctx.roundRect(x * s, y * s, w * s, h * s, rad * s);
        ctx.fill();
    };
    for (let i = 0; i < 4; i++) r(-0.5 + i * 0.25, -0.62, 0.24, 0.4, 0.1); // knuckles
    r(-0.5, -0.4, 1, 0.55, 0.12); // fist
    r(-0.62, -0.32, 0.3, 0.22, 0.1); // thumb
    r(-0.32, 0.1, 0.64, 0.75, 0.06); // forearm
    ctx.restore();
}

function drawFree(ctx, p, center) {
    const [cx, top] = toPx(center[0], center[1]);
    ctx.textAlign = 'center';
    ctx.textBaseline = 'top';
    ctx.fillStyle = p.ink;
    const small = fitText(ctx, 'GLAD TO BE', 'Anton', unit(0.2));
    ctx.font = `${small}px Anton`;
    ctx.fillText('GLAD TO BE', cx, top);

    const width = unit(0.36);
    const big = fitText(ctx, 'FREE', 'Anton', width);
    ctx.font = `${big}px Anton`;
    const y = top + small * 1.3;
    ctx.lineJoin = 'round';
    ctx.lineWidth = big * 0.07;
    ctx.strokeStyle = shade(p.ink, -0.25);
    ctx.strokeText('FREE', cx, y + big * 0.03);
    ctx.fillText('FREE', cx, y);
    drawFist(ctx, cx, y + big * 1.32, unit(0.07), p.ink);
    distress(ctx, cx - width / 2, top, width, big * 1.9, 5);
}

function loadImage(src) {
    return new Promise((resolve, reject) => {
        const img = new Image();
        img.crossOrigin = 'anonymous';
        img.onload = () => resolve(img);
        img.onerror = reject;
        img.src = src;
    });
}

async function drawMonogram(ctx, p, side) {
    const img = await loadImage(p.src);
    const large = p.size === 'large';
    const w = unit(large ? 0.46 : 0.1);
    const h = (w * img.height) / img.width;
    const [x, y] = large ? toPx(-0.23, 0.42) : toPx(side === 'front' ? 0.12 : -0.05, side === 'front' ? 0.4 : 0.52);
    const off = document.createElement('canvas');
    off.width = Math.ceil(w);
    off.height = Math.ceil(h);
    const o = off.getContext('2d');
    o.drawImage(img, 0, 0, w, h);
    o.globalCompositeOperation = 'source-in';
    o.fillStyle = p.ink;
    o.fillRect(0, 0, w, h);
    o.clearRect(w * 0.9, 0, w * 0.1, h * 0.12); // the (c) mark is for print files, not the garment
    ctx.drawImage(off, x, y);
}

function drawScript(ctx, p) {
    ctx.fillStyle = p.ink;
    ctx.textBaseline = 'alphabetic';
    ctx.textAlign = 'left';
    const size = unit(0.2);
    ctx.font = `${size}px "Pirata One"`;
    ctx.shadowColor = 'rgba(0,0,0,0.18)';
    ctx.shadowOffsetY = 3;
    let [x, y] = toPx(-0.21, 0.2);
    ctx.fillText('Glad', x, y);
    ctx.font = `${size * 0.8}px "Pirata One"`;
    [x, y] = toPx(-0.06, 0.06);
    ctx.fillText('To', x, y);
    ctx.font = `${size * 0.9}px "Pirata One"`;
    [x, y] = toPx(0.04, -0.09);
    ctx.fillText('Be', x, y);
    ctx.shadowColor = 'transparent';
}

async function drawImagePrint(ctx, p) {
    const img = await loadImage(p.image);
    const w = unit(0.36);
    const h = (w * img.height) / img.width;
    const [x, y] = toPx(-0.18, 0.4);
    ctx.drawImage(img, x, y, w, h);
}

async function drawPrint(ctx, p, side) {
    if (!p) return;
    if (p.image) return drawImagePrint(ctx, p);
    if (p.design === 'stack') return drawStack(ctx, p, [0, 0.42]);
    if (p.design === 'free') return drawFree(ctx, p, [0, 0.4]);
    if (p.design === 'monogram') return drawMonogram(ctx, p, side);
    if (p.design === 'script') return drawScript(ctx, p);
}

function drawGarmentDetails(ctx, spec, poly, side) {
    const base = spec.color;
    const light = new Color(base).getHSL({}).l;
    const line = shade(base, light > 0.5 ? -0.12 : 0.08);

    ctx.fillStyle = base;
    ctx.fillRect(0, 0, TEX, TEX);

    // Stitch lines: hem, sleeve openings / cuffs.
    ctx.strokeStyle = line;
    ctx.lineWidth = 3;
    ctx.setLineDash([10, 7]);
    const hemY = spec.garment === 'crew' ? -0.6 : -0.635;
    let [x0, y0] = toPx(-0.47, hemY);
    let [x1, y1] = toPx(0.47, hemY);
    ctx.beginPath();
    ctx.moveTo(x0, y0);
    ctx.lineTo(x1, y0);
    ctx.stroke();
    ctx.setLineDash([]);

    if (spec.garment === 'crew') {
        // Rib hem and cuffs.
        ctx.strokeStyle = shade(base, -0.06);
        ctx.lineWidth = 2;
        for (let x = -0.47; x <= 0.47; x += 0.008) {
            [x0, y0] = toPx(x, hemY);
            [, y1] = toPx(x, -0.68);
            ctx.beginPath();
            ctx.moveTo(x0, y0);
            ctx.lineTo(x0, y1);
            ctx.stroke();
        }
        for (const sx of [-1, 1]) {
            for (let t = 0; t <= 1; t += 0.06) {
                const cx = sx * (0.535 + t * 0.15);
                [x0, y0] = toPx(cx, -0.39 - t * 0.01);
                [x1, y1] = toPx(cx + sx * -0.01, -0.48);
                ctx.beginPath();
                ctx.moveTo(x0, y0);
                ctx.lineTo(x1, y1);
                ctx.stroke();
            }
        }
    } else {
        ctx.setLineDash([10, 7]);
        for (const sx of [-1, 1]) {
            [x0, y0] = toPx(sx * 0.585, 0.165);
            [x1, y1] = toPx(sx * 0.715, 0.26);
            ctx.beginPath();
            ctx.moveTo(x0, y0);
            ctx.lineTo(x1, y1);
            ctx.stroke();
        }
        ctx.setLineDash([]);
    }

    // Soft ambient occlusion toward the edges so the folds read on a flat print.
    ctx.save();
    ctx.beginPath();
    poly.forEach((p, i) => {
        const [x, y] = toPx(p.x, p.y);
        if (i) ctx.lineTo(x, y);
        else ctx.moveTo(x, y);
    });
    ctx.closePath();
    ctx.lineWidth = unit(0.05);
    ctx.strokeStyle = `rgba(0,0,0,${light > 0.5 ? 0.09 : 0.18})`;
    ctx.filter = 'blur(18px)';
    ctx.stroke();
    ctx.restore();

    if (side === 'back') {
        // Woven neck label.
        const [lx, ly] = toPx(-0.035, 0.575);
        ctx.fillStyle = light > 0.5 ? '#1b1a1d' : '#efe9e1';
        ctx.fillRect(lx, ly, unit(0.07), unit(0.03));
    }
}

async function garmentTexture(spec, poly, side) {
    const canvas = document.createElement('canvas');
    canvas.width = TEX;
    canvas.height = TEX;
    const ctx = canvas.getContext('2d');
    drawGarmentDetails(ctx, spec, poly, side);
    await drawPrint(ctx, spec[side], side);

    // Ink sits on the cotton: a whisper of weave over everything.
    ctx.save();
    ctx.globalAlpha = 0.05;
    ctx.fillStyle = '#000';
    for (let y = 0; y < TEX; y += 4) ctx.fillRect(0, y, TEX, 1);
    ctx.restore();

    const tex = new CanvasTexture(canvas);
    tex.colorSpace = SRGBColorSpace;
    tex.anisotropy = 8;
    return tex;
}

function weaveNormalMap() {
    const size = 256;
    const canvas = document.createElement('canvas');
    canvas.width = size;
    canvas.height = size;
    const ctx = canvas.getContext('2d');
    const img = ctx.createImageData(size, size);
    for (let y = 0; y < size; y++) {
        for (let x = 0; x < size; x++) {
            const nx = Math.sin((x / size) * Math.PI * 64) * 0.5 + (Math.random() - 0.5) * 0.25;
            const ny = Math.sin((y / size) * Math.PI * 64 + (x % 8 < 4 ? 0 : Math.PI)) * 0.5 + (Math.random() - 0.5) * 0.25;
            const i = (y * size + x) * 4;
            img.data[i] = 128 + nx * 40;
            img.data[i + 1] = 128 + ny * 40;
            img.data[i + 2] = 255;
            img.data[i + 3] = 255;
        }
    }
    ctx.putImageData(img, 0, 0);
    const tex = new CanvasTexture(canvas);
    tex.colorSpace = LinearSRGBColorSpace;
    tex.wrapS = RepeatWrapping;
    tex.wrapT = RepeatWrapping;
    tex.repeat.set(10, 10);
    return tex;
}

function contactShadow() {
    const canvas = document.createElement('canvas');
    canvas.width = 256;
    canvas.height = 256;
    const ctx = canvas.getContext('2d');
    const g = ctx.createRadialGradient(128, 128, 0, 128, 128, 128);
    g.addColorStop(0, 'rgba(0,0,0,0.55)');
    g.addColorStop(1, 'rgba(0,0,0,0)');
    ctx.fillStyle = g;
    ctx.fillRect(0, 0, 256, 256);
    const mesh = new Mesh(
        new PlaneGeometry(1.5, 0.45),
        new MeshBasicMaterial({ map: new CanvasTexture(canvas), transparent: true, depthWrite: false }),
    );
    mesh.rotation.x = -Math.PI / 2;
    mesh.position.y = -0.86;
    return mesh;
}

// ---------- viewer ----------

export async function mount(container, spec) {
    await Promise.all([
        document.fonts?.load('200px Anton'),
        document.fonts?.load('200px "Pirata One"'),
    ]).catch(() => {});

    const renderer = new WebGLRenderer({ antialias: true, alpha: true, powerPreference: 'high-performance' });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
    renderer.outputColorSpace = SRGBColorSpace;
    renderer.toneMapping = ACESFilmicToneMapping;
    renderer.toneMappingExposure = 0.95;
    renderer.domElement.className = 'h-full w-full';
    renderer.domElement.style.touchAction = 'none';
    container.appendChild(renderer.domElement);

    const scene = new Scene();
    const pmrem = new PMREMGenerator(renderer);
    const envScene = new RoomEnvironment();
    scene.environment = pmrem.fromScene(envScene, 0.04).texture;
    scene.environmentIntensity = 0.6;

    const key = new DirectionalLight('#fff4ea', 2.1);
    key.position.set(1.6, 2.2, 2.4);
    scene.add(key);
    const rim = new DirectionalLight('#f3a6cc', 1.5); // the house pink, as a rim light
    rim.position.set(-2.2, 1.2, -2.4);
    scene.add(rim);

    const { geo, poly } = garmentGeometry(spec.garment);
    const weave = weaveNormalMap();
    const fabric = (map) =>
        new MeshPhysicalMaterial({
            map,
            roughness: 0.93,
            metalness: 0,
            normalMap: weave,
            normalScale: new Vector2(0.35, 0.35),
            sheen: 0.35,
            sheenRoughness: 0.8,
            sheenColor: new Color(shade(spec.color, 0.12)),
        });
    const [frontTex, backTex] = await Promise.all([
        garmentTexture(spec, poly, 'front'),
        garmentTexture(spec, poly, 'back'),
    ]);
    const materials = [fabric(frontTex), fabric(backTex)];

    const garment = new Group();
    garment.add(new Mesh(geo, materials));
    const collar = new Mesh(
        new TubeGeometry(collarCurve(spec.garment), 160, 0.017, 12, true),
        new MeshPhysicalMaterial({ color: shade(spec.color, -0.04), roughness: 0.9, normalMap: weave, normalScale: new Vector2(0.3, 0.3) }),
    );
    garment.add(collar);
    garment.position.y = 0.08;
    scene.add(garment);
    scene.add(contactShadow());

    const camera = new PerspectiveCamera(30, 1, 0.1, 50);
    // Open at a three-quarter angle so it reads as 3D before anyone touches it.
    camera.position.set(Math.sin(0.5) * 3.1, 0.25, Math.cos(0.5) * 3.1);
    const controls = new OrbitControls(camera, renderer.domElement);
    controls.target.set(0, 0.02, 0);
    controls.enableDamping = true;
    controls.dampingFactor = 0.08;
    controls.enablePan = false;
    controls.minDistance = 1.5;
    controls.maxDistance = 4.6;
    controls.minPolarAngle = Math.PI * 0.28;
    controls.maxPolarAngle = Math.PI * 0.68;
    controls.autoRotate = true;
    controls.autoRotateSpeed = 1.6;
    controls.addEventListener('start', () => {
        controls.autoRotate = false;
        tween = null;
    });

    let tween = null;
    const view = (side) => {
        controls.autoRotate = false;
        const offset = camera.position.clone().sub(controls.target);
        const from = Math.atan2(offset.x, offset.z);
        const to = side === 'back' ? Math.PI : 0;
        const delta = ((to - from + Math.PI * 3) % (Math.PI * 2)) - Math.PI;
        tween = { from, delta, t: 0 };
    };
    const spin = (on) => {
        tween = null;
        controls.autoRotate = on ?? !controls.autoRotate;
        return controls.autoRotate;
    };

    const resize = () => {
        const { clientWidth: w, clientHeight: h } = container;
        if (!w || !h) return;
        renderer.setSize(w, h, false);
        camera.aspect = w / h;
        camera.fov = 30;
        camera.updateProjectionMatrix();
        // Back the camera off until the whole garment (about 1.6 x 1.6 units) fits, so a
        // tall phone screen shows both sleeves instead of cropping them.
        const half = Math.tan((camera.fov * Math.PI) / 360);
        const fit = (0.86 / Math.min(half, half * camera.aspect)) * 1.02;
        const offset = camera.position.clone().sub(controls.target);
        camera.position.copy(controls.target).add(offset.setLength(Math.min(controls.maxDistance, Math.max(controls.minDistance, fit))));
        controls.maxDistance = Math.max(4.6, fit * 1.4);
    };
    const ro = new ResizeObserver(resize);
    ro.observe(container);
    resize();

    let visible = true;
    const io = new IntersectionObserver(([entry]) => {
        visible = entry.isIntersecting;
    });
    io.observe(container);

    let raf = 0;
    const loop = () => {
        raf = requestAnimationFrame(loop);
        if (!visible || document.hidden) return;
        if (tween) {
            tween.t = Math.min(1, tween.t + 0.035);
            const e = 1 - Math.pow(1 - tween.t, 3);
            const a = tween.from + tween.delta * e;
            const offset = camera.position.clone().sub(controls.target);
            const flat = Math.hypot(offset.x, offset.z);
            camera.position.set(controls.target.x + Math.sin(a) * flat, camera.position.y, controls.target.z + Math.cos(a) * flat);
            if (tween.t >= 1) tween = null;
        }
        controls.update();
        renderer.render(scene, camera);
    };
    loop();

    return {
        view,
        spin,
        dispose() {
            cancelAnimationFrame(raf);
            ro.disconnect();
            io.disconnect();
            controls.dispose();
            geo.dispose();
            materials.forEach((m) => {
                m.map?.dispose();
                m.dispose();
            });
            weave.dispose();
            pmrem.dispose();
            renderer.dispose();
            renderer.domElement.remove();
        },
    };
}
