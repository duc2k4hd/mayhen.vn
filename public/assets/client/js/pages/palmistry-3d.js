/**
 * Parametric 3D Hand Sculpture Renderer — Mây Hẹn The Art of Palmistry
 * Lazy-loaded Pure Vanilla ES Module (zero external CDN, zero runtime bloat).
 * Adjusts palm proportion from canonical geometry data, projects verified 2D creases onto 3D palm surface,
 * supports 360° orbit, zoom, reset, Ivory / Jade / Natural art sculpture shaders, and Feature ID sync.
 */

const MATERIALS = {
    ivory: {
        base: [242, 234, 220],
        shade: [198, 184, 162],
        rim: [255, 251, 242],
        stroke: 'rgba(138, 114, 86, 0.34)',
        lineOverride: null,
    },
    jade: {
        base: [46, 108, 86],
        shade: [24, 64, 50],
        rim: [124, 184, 158],
        stroke: 'rgba(207, 168, 96, 0.42)',
        lineOverride: '#E7C77C',
    },
    natural: {
        base: [228, 198, 174],
        shade: [176, 138, 112],
        rim: [248, 228, 210],
        stroke: 'rgba(126, 86, 62, 0.32)',
        lineOverride: null,
    },
};

export class PalmistryHand3DRenderer {
    constructor(options) {
        this.canvas = options.canvas;
        this.ctx = this.canvas ? this.canvas.getContext('2d') : null;
        this.onSelectFeature = typeof options.onSelectFeature === 'function' ? options.onSelectFeature : () => {};

        this.yaw = 0.08;
        this.pitch = -0.06;
        this.zoom = 1.0;
        this.materialKey = 'ivory';
        this.selectedFeatureId = null;
        this.meshConfig = null;
        this.isDragging = false;
        this.lastX = 0;
        this.lastY = 0;
        this.hitSegments = [];
        this.reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        this.destroyed = false;

        this.bindEvents();
    }

    bindEvents() {
        if (!this.canvas) return;

        this.canvas.addEventListener('pointerdown', (e) => {
            this.isDragging = true;
            this.lastX = e.clientX;
            this.lastY = e.clientY;
            this.downX = e.clientX;
            this.downY = e.clientY;
            this.canvas.setPointerCapture(e.pointerId);
        });

        this.canvas.addEventListener('pointermove', (e) => {
            if (!this.isDragging) return;
            const dx = e.clientX - this.lastX;
            const dy = e.clientY - this.lastY;
            this.lastX = e.clientX;
            this.lastY = e.clientY;
            this.yaw += dx * 0.011;
            this.pitch = Math.max(-0.85, Math.min(0.85, this.pitch + dy * 0.011));
            this.renderFrame();
        });

        const end = (e) => {
            if (!this.isDragging) return;
            this.isDragging = false;
            const dist = Math.hypot((e.clientX || 0) - (this.downX || 0), (e.clientY || 0) - (this.downY || 0));
            if (dist < 6) {
                this.pickFeatureAt(e);
            }
        };

        this.canvas.addEventListener('pointerup', end);
        this.canvas.addEventListener('pointercancel', end);

        this.canvas.addEventListener(
            'wheel',
            (e) => {
                e.preventDefault();
                const delta = e.deltaY < 0 ? 0.12 : -0.12;
                this.zoom = Math.max(0.72, Math.min(1.85, this.zoom + delta));
                this.renderFrame();
            },
            { passive: false }
        );

        window.addEventListener('resize', () => this.resize());
    }

    loadConfig(meshConfig) {
        this.meshConfig = meshConfig || {};
        this.materialKey = this.meshConfig.default_material || 'ivory';
        this.resetCamera();
        this.resize();
    }

    setMaterial(key) {
        if (MATERIALS[key]) {
            this.materialKey = key;
            this.renderFrame();
        }
    }

    resetCamera() {
        this.yaw = 0.06;
        this.pitch = -0.05;
        this.zoom = 1.0;
        this.renderFrame();
    }

    focusPalmFace() {
        this.yaw = 0;
        this.pitch = 0;
        this.zoom = 1.15;
        this.renderFrame();
    }

    selectFeature(featureId) {
        this.selectedFeatureId = featureId;
        if (!this.reducedMotion && featureId) {
            this.yaw = 0.04;
            this.pitch = -0.04;
        }
        this.renderFrame();
    }

    resize() {
        if (!this.canvas || !this.ctx || this.destroyed) return;
        const rect = this.canvas.getBoundingClientRect();
        if (rect.width < 10 || rect.height < 10) return;
        const dpr = Math.min(window.devicePixelRatio || 1, 2);
        this.canvas.width = Math.round(rect.width * dpr);
        this.canvas.height = Math.round(rect.height * dpr);
        this.ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        this.width = rect.width;
        this.height = rect.height;
        this.renderFrame();
    }

    project3D(x, y, z) {
        const cosY = Math.cos(this.yaw);
        const sinY = Math.sin(this.yaw);
        const cosP = Math.cos(this.pitch);
        const sinP = Math.sin(this.pitch);

        // Rotate around Y (yaw)
        const x1 = x * cosY - z * sinY;
        const z1 = x * sinY + z * cosY;

        // Rotate around X (pitch)
        const y2 = y * cosP - z1 * sinP;
        const z2 = y * sinP + z1 * cosP;

        const fov = 560;
        const cameraDist = 4.2 / this.zoom;
        const persp = fov / (cameraDist - z2);

        return {
            sx: (this.width || 360) * 0.5 + x1 * persp,
            sy: (this.height || 450) * 0.56 - y2 * persp,
            z: z2,
            scale: persp / 140,
        };
    }

    buildMeshVolumes() {
        const wScale = Number(this.meshConfig?.palm_width_scale || 1.0);
        const mirror = this.meshConfig?.handedness === 'LEFT' ? -1 : 1;

        // Articulated parametric palm + 5 finger capsules (x, y, z, rx, ry, rz)
        const capsules = [];

        // Palm body (layered sculpted grid spheres forming ergonomic palm curvature + thenar mount)
        for (let row = 0; row < 5; row += 1) {
            for (let col = 0; col < 4; col += 1) {
                const u = (col / 3) - 0.5;
                const v = (row / 4) - 0.5;
                const archZ = -0.08 * (u * u * 3.2) + (v < -0.1 && u * mirror < 0 ? 0.08 : 0);
                capsules.push({
                    x: u * 0.88 * wScale,
                    y: v * 0.96 - 0.08,
                    z: archZ,
                    r: 0.23 * wScale,
                });
            }
        }

        // Wrist base
        capsules.push({ x: -0.22 * wScale, y: -0.74, z: -0.02, r: 0.24 });
        capsules.push({ x: 0.0, y: -0.78, z: -0.02, r: 0.26 });
        capsules.push({ x: 0.22 * wScale, y: -0.74, z: -0.02, r: 0.24 });

        // 4 fingers (Index, Middle, Ring, Pinky)
        const fingers = [
            { bx: -0.37 * mirror * wScale, by: 0.42, len: 0.82, spread: -0.09 * mirror, r: 0.11 },
            { bx: -0.12 * mirror * wScale, by: 0.47, len: 0.94, spread: -0.02 * mirror, r: 0.115 },
            { bx: 0.13 * mirror * wScale, by: 0.44, len: 0.86, spread: 0.05 * mirror, r: 0.11 },
            { bx: 0.36 * mirror * wScale, by: 0.36, len: 0.68, spread: 0.12 * mirror, r: 0.095 },
        ];

        fingers.forEach((f) => {
            for (let s = 0; s <= 5; s += 1) {
                const t = s / 5;
                capsules.push({
                    x: f.bx + t * f.spread,
                    y: f.by + t * f.len,
                    z: -0.04 * t * t,
                    r: f.r * (1 - 0.24 * t),
                });
            }
        });

        // Thumb angled outward on palm side
        for (let s = 0; s <= 4; s += 1) {
            const t = s / 4;
            capsules.push({
                x: (-0.48 - t * 0.42) * mirror * wScale,
                y: -0.26 + t * 0.46,
                z: 0.06 + t * 0.04,
                r: 0.145 * (1 - 0.26 * t),
            });
        }

        return capsules;
    }

    renderFrame() {
        if (!this.ctx || !this.width || !this.height) return;
        const ctx = this.ctx;
        const mat = MATERIALS[this.materialKey] || MATERIALS.ivory;

        ctx.clearRect(0, 0, this.width, this.height);

        // Soft museum pedestal shadow
        ctx.save();
        const shadowGrad = ctx.createRadialGradient(
            this.width * 0.5,
            this.height * 0.88,
            10,
            this.width * 0.5,
            this.height * 0.88,
            this.width * 0.32
        );
        shadowGrad.addColorStop(0, 'rgba(41, 37, 36, 0.2)');
        shadowGrad.addColorStop(1, 'rgba(41, 37, 36, 0)');
        ctx.fillStyle = shadowGrad;
        ctx.beginPath();
        ctx.ellipse(this.width * 0.5, this.height * 0.88, this.width * 0.32, 20, 0, 0, Math.PI * 2);
        ctx.fill();
        ctx.restore();

        // Depth-sort 3D sculptural spheres
        const volumes = this.buildMeshVolumes().map((v) => ({
            ...v,
            p: this.project3D(v.x, v.y, v.z),
        }));
        volumes.sort((a, b) => a.p.z - b.p.z);

        volumes.forEach((node) => {
            const rad = Math.max(4, node.r * 135 * node.p.scale);
            const grad = ctx.createRadialGradient(
                node.p.sx - rad * 0.28,
                node.p.sy - rad * 0.32,
                rad * 0.1,
                node.p.sx,
                node.p.sy,
                rad
            );
            grad.addColorStop(0, `rgb(${mat.rim[0]}, ${mat.rim[1]}, ${mat.rim[2]})`);
            grad.addColorStop(0.58, `rgb(${mat.base[0]}, ${mat.base[1]}, ${mat.base[2]})`);
            grad.addColorStop(1, `rgb(${mat.shade[0]}, ${mat.shade[1]}, ${mat.shade[2]})`);

            ctx.fillStyle = grad;
            ctx.beginPath();
            ctx.arc(node.p.sx, node.p.sy, rad, 0, Math.PI * 2);
            ctx.fill();
        });

        // Project verified palm creases ONLY onto front palm surface (never drawn on the back of the hand!)
        this.hitSegments = [];
        const palmNormalZ = Math.cos(this.yaw) * Math.cos(this.pitch);
        if (palmNormalZ > 0.18 && Array.isArray(this.meshConfig?.projected_lines)) {
            const wScale = Number(this.meshConfig?.palm_width_scale || 1.0);

            this.meshConfig.projected_lines.forEach((line) => {
                if (!Array.isArray(line.uv_points) || line.uv_points.length < 2) return;

                const screenPts = line.uv_points.map((uv) => {
                    const lx = (Number(uv.u) - 0.5) * 0.92 * wScale;
                    const ly = (0.5 - Number(uv.v)) * 0.94 - 0.08;
                    const lz = 0.22 - 0.07 * (lx * lx * 2.4);
                    return this.project3D(lx, ly, lz);
                });

                const isSelected = this.selectedFeatureId === line.feature_id;
                const isDimmed = Boolean(this.selectedFeatureId && !isSelected);
                const strokeColor = mat.lineOverride || line.color || '#1E4D3B';

                ctx.save();
                ctx.globalAlpha = isDimmed ? 0.28 : 0.95;
                ctx.strokeStyle = strokeColor;
                ctx.lineWidth = isSelected ? 4.5 : 2.8;
                ctx.lineCap = 'round';
                ctx.lineJoin = 'round';

                ctx.beginPath();
                ctx.moveTo(screenPts[0].sx, screenPts[0].sy);
                for (let i = 1; i < screenPts.length; i += 1) {
                    ctx.lineTo(screenPts[i].sx, screenPts[i].sy);
                }
                ctx.stroke();

                // Anchor marker
                const anchor = screenPts[0];
                ctx.fillStyle = strokeColor;
                ctx.beginPath();
                ctx.arc(anchor.sx, anchor.sy, isSelected ? 6 : 4, 0, Math.PI * 2);
                ctx.fill();
                ctx.restore();

                this.hitSegments.push({ feature_id: line.feature_id, section_key: line.section_key, pts: screenPts });
            });
        }
    }

    pickFeatureAt(e) {
        const rect = this.canvas.getBoundingClientRect();
        const px = e.clientX - rect.left;
        const py = e.clientY - rect.top;

        let best = null;
        let bestDist = 18;

        this.hitSegments.forEach((seg) => {
            seg.pts.forEach((pt) => {
                const d = Math.hypot(pt.sx - px, pt.sy - py);
                if (d < bestDist) {
                    bestDist = d;
                    best = seg;
                }
            });
        });

        if (best) {
            this.selectFeature(best.feature_id);
            this.onSelectFeature(best);
        }
    }

    destroy() {
        this.destroyed = true;
    }
}
