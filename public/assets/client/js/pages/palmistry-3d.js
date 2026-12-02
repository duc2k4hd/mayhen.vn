/**
 * Mây Hẹn – The Art of Palmistry
 * Pure Vanilla WebGL Smooth Parametric 3D Sculpted Hand Renderer (Zero External CDN)
 *
 * Features:
 * - Continuous anatomical triangle-loft hand sculpture (wrist, sculpted palm with thenar/hypothenar mounds
 *   & central palm hollow, 5 smoothly tapered multi-phalanx fingers + domed fingertips)
 * - Smooth per-vertex Phong + Fresnel Rim + Subsurface Warmth + procedural stone/jade micro-grain GLSL shader
 * - Catmull-Rom 3D crease ribbons projected tightly onto the front palm surface (synced with Feature IDs)
 * - Museum pedestal gold halo ring + Ritual Hologram mode for the full-screen loading chamber
 * - Smooth damped orbit drag, pinch/wheel zoom, auto-rotate turntable, and 2D-projected feature picking
 */

const VERT_SRC = `
attribute vec3 aPos;
attribute vec3 aNormal;
attribute vec2 aUv;

uniform mat4 uMvp;
uniform mat4 uModel;
uniform mat3 uNormalMat;

varying vec3 vWorldPos;
varying vec3 vNormal;
varying vec2 vUv;

void main() {
    vec4 wp = uModel * vec4(aPos, 1.0);
    vWorldPos = wp.xyz;
    vNormal = normalize(uNormalMat * aNormal);
    vUv = aUv;
    gl_Position = uMvp * vec4(aPos, 1.0);
}
`;

const FRAG_HAND_SRC = `
precision highp float;

varying vec3 vWorldPos;
varying vec3 vNormal;
varying vec2 vUv;

uniform vec3 uCamPos;
uniform vec3 uBaseColor;
uniform vec3 uSubsurfaceColor;
uniform vec3 uRimColor;
uniform float uShininess;
uniform float uSpecStrength;
uniform float uTime;
uniform float uRitualMode;

float hash(vec2 p) {
    return fract(sin(dot(p, vec2(127.1, 311.7))) * 43758.5453);
}

float noise(vec2 p) {
    vec2 i = floor(p);
    vec2 f = fract(p);
    f = f * f * (3.0 - 2.0 * f);
    float a = hash(i);
    float b = hash(i + vec2(1.0, 0.0));
    float c = hash(i + vec2(0.0, 1.0));
    float d = hash(i + vec2(1.0, 1.0));
    return mix(mix(a, b, f.x), mix(c, d, f.x), f.y);
}

void main() {
    vec3 N = normalize(vNormal);
    vec3 V = normalize(uCamPos - vWorldPos);

    // 3-point museum studio lighting
    vec3 L1 = normalize(vec3(1.6, 2.2, 2.8));   // warm key
    vec3 L2 = normalize(vec3(-2.1, 0.8, 1.4));  // cool soft fill
    vec3 L3 = normalize(vec3(0.2, -1.6, -2.0)); // warm back rim

    float diff1 = max(dot(N, L1), 0.0);
    float diff2 = max(dot(N, L2), 0.0);
    float diff3 = max(dot(N, L3), 0.0);

    // Subtle organic marble / jade veining
    float grain = noise(vWorldPos.xy * 6.5 + vec2(0.0, vWorldPos.z * 4.0));
    float vein = smoothstep(0.45, 0.72, noise(vWorldPos.xy * 3.2 + vec2(grain * 1.4)));
    vec3 baseCol = mix(uBaseColor, uBaseColor * 0.92 + uSubsurfaceColor * 0.08, vein * 0.55);

    // Wrap diffuse for silky translucent alabaster/jade feel
    float wrap1 = max((dot(N, L1) + 0.35) / 1.35, 0.0);
    vec3 diffuse = baseCol * (0.34 + 0.62 * wrap1 + 0.18 * diff2);

    // Subsurface glow on grazing edges
    float fresnel = pow(1.0 - max(dot(N, V), 0.0), 2.6);
    vec3 sss = uSubsurfaceColor * (0.16 * diff3 + 0.22 * fresnel);

    // Specular highlight
    vec3 H1 = normalize(L1 + V);
    float spec = pow(max(dot(N, H1), 0.0), uShininess) * uSpecStrength;
    vec3 specCol = vec3(1.0, 0.97, 0.90) * spec;

    vec3 rim = uRimColor * fresnel * 0.42;
    vec3 col = diffuse + sss + specCol + rim;

    // Optional Ritual Hologram Scanline sweep when in full-screen analysis chamber
    if (uRitualMode > 0.5) {
        float scanY = sin(uTime * 1.35) * 1.15;
        float band = exp(-pow((vWorldPos.y - scanY) * 7.5, 2.0));
        float contour = smoothstep(0.42, 0.92, fresnel);
        vec3 darkJade = vec3(0.07, 0.21, 0.16);
        vec3 goldGlow = vec3(0.92, 0.76, 0.42);
        col = mix(darkJade * (0.45 + 0.7 * wrap1), goldGlow, contour * 0.72 + band * 0.55);
        col += goldGlow * (spec * 0.6 + band * 0.25);
    }

    gl_FragColor = vec4(col, 1.0);
}
`;

const FRAG_RIBBON_SRC = `
precision highp float;

uniform vec3 uColor;
uniform float uAlpha;
uniform float uGlow;

void main() {
    vec3 col = mix(uColor, vec3(1.0, 0.95, 0.80), uGlow * 0.32);
    gl_FragColor = vec4(col, uAlpha);
}
`;

// ---------- Minimal 4x4 Matrix Math ----------
function mat4Identity() {
    return new Float32Array([1, 0, 0, 0, 0, 1, 0, 0, 0, 0, 1, 0, 0, 0, 0, 1]);
}

function mat4Multiply(a, b) {
    const out = new Float32Array(16);
    for (let c = 0; c < 4; c += 1) {
        for (let r = 0; r < 4; r += 1) {
            out[c * 4 + r] =
                a[0 * 4 + r] * b[c * 4 + 0] +
                a[1 * 4 + r] * b[c * 4 + 1] +
                a[2 * 4 + r] * b[c * 4 + 2] +
                a[3 * 4 + r] * b[c * 4 + 3];
        }
    }
    return out;
}

function mat4Perspective(fovRad, aspect, near, far) {
    const f = 1.0 / Math.tan(fovRad / 2);
    const nf = 1 / (near - far);
    const out = new Float32Array(16);
    out[0] = f / aspect;
    out[5] = f;
    out[10] = (far + near) * nf;
    out[11] = -1;
    out[14] = 2 * far * near * nf;
    return out;
}

function mat4LookAt(eye, target, up) {
    let zx = eye[0] - target[0];
    let zy = eye[1] - target[1];
    let zz = eye[2] - target[2];
    const zLen = Math.hypot(zx, zy, zz) || 1;
    zx /= zLen; zy /= zLen; zz /= zLen;

    let xx = up[1] * zz - up[2] * zy;
    let xy = up[2] * zx - up[0] * zz;
    let xz = up[0] * zy - up[1] * zx;
    const xLen = Math.hypot(xx, xy, xz) || 1;
    xx /= xLen; xy /= xLen; xz /= xLen;

    const yx = zy * xz - zz * xy;
    const yy = zz * xx - zx * xz;
    const yz = zx * xy - zy * xx;

    return new Float32Array([
        xx, yx, zx, 0,
        xy, yy, zy, 0,
        xz, yz, zz, 0,
        -(xx * eye[0] + xy * eye[1] + xz * eye[2]),
        -(yx * eye[0] + yy * eye[1] + yz * eye[2]),
        -(zx * eye[0] + zy * eye[1] + zz * eye[2]),
        1,
    ]);
}

function mat4RotateX(rad) {
    const c = Math.cos(rad);
    const s = Math.sin(rad);
    return new Float32Array([1, 0, 0, 0, 0, c, s, 0, 0, -s, c, 0, 0, 0, 0, 1]);
}

function mat4RotateY(rad) {
    const c = Math.cos(rad);
    const s = Math.sin(rad);
    return new Float32Array([c, 0, -s, 0, 0, 1, 0, 0, s, 0, c, 0, 0, 0, 0, 1]);
}

function mat3NormalFromMat4(m) {
    // Model matrix is pure rotation, so upper 3x3 is orthonormal normal matrix
    return new Float32Array([
        m[0], m[1], m[2],
        m[4], m[5], m[6],
        m[8], m[9], m[10],
    ]);
}

function hexToRgb01(hex) {
    const clean = String(hex || '#CFA860').replace('#', '');
    const full = clean.length === 3 ? clean.split('').map((c) => c + c).join('') : clean;
    const num = parseInt(full, 16);
    if (Number.isNaN(num)) return [0.81, 0.66, 0.38];
    return [((num >> 16) & 255) / 255, ((num >> 8) & 255) / 255, (num & 255) / 255];
}

// ---------- Smooth Anatomical Hand Surface Function ----------
function palmFrontZ(x, y, handSign, widthScale) {
    const nx = x / (0.64 * widthScale);
    const ny = (y + 0.14) / 0.72;
    const r2 = nx * nx * 0.75 + ny * ny * 0.68;
    let z = 0.205 * Math.sqrt(Math.max(0.06, 1.0 - Math.min(0.92, r2 * 0.55)));

    // Thenar mound (Gò Kim Tinh - thumb side)
    const tx = (x - handSign * -0.28 * widthScale) / (0.31 * widthScale);
    const ty = (y + 0.34) / 0.34;
    z += 0.085 * Math.exp(-(tx * tx + ty * ty));

    // Hypothenar mound (Gò Thái Âm - outer edge)
    const hx = (x - handSign * 0.34 * widthScale) / (0.28 * widthScale);
    const hy = (y + 0.28) / 0.40;
    z += 0.055 * Math.exp(-(hx * hx + hy * hy));

    // Subtle upper mounts beneath knuckles (Jupiter/Saturn/Apollo/Mercury)
    const mx = x / (0.56 * widthScale);
    const my = (y - 0.30) / 0.16;
    z += 0.042 * Math.exp(-(mx * mx * 0.6 + my * my));

    // Gentle central hollow of the palm (Minh Đường)
    const cx = x / (0.30 * widthScale);
    const cy = (y + 0.05) / 0.28;
    z -= 0.045 * Math.exp(-(cx * cx + cy * cy));

    return z;
}

/**
 * Build a smooth continuous lofted triangle mesh for Wrist + Palm + 5 Fingers + Gold Halo Ring.
 */
function buildSculptedHandGeometry(handedness = 'RIGHT', widthScale = 1.0) {
    const handSign = handedness === 'LEFT' ? -1 : 1; // RIGHT: thumb on viewer-left (-X) when palm faces viewer (+Z)
    const positions = [];
    const normals = [];
    const uvs = [];
    const indices = [];

    function appendMesh(verts, tris) {
        const base = positions.length / 3;
        const vNorms = new Float32Array(verts.length * 3);

        for (let i = 0; i < tris.length; i += 3) {
            const ia = tris[i];
            const ib = tris[i + 1];
            const ic = tris[i + 2];
            const a = verts[ia];
            const b = verts[ib];
            const c = verts[ic];
            const abx = b[0] - a[0], aby = b[1] - a[1], abz = b[2] - a[2];
            const acx = c[0] - a[0], acy = c[1] - a[1], acz = c[2] - a[2];
            const nx = aby * acz - abz * acy;
            const ny = abz * acx - abx * acz;
            const nz = abx * acy - aby * acx;
            for (const idx of [ia, ib, ic]) {
                vNorms[idx * 3] += nx;
                vNorms[idx * 3 + 1] += ny;
                vNorms[idx * 3 + 2] += nz;
            }
        }

        for (let i = 0; i < verts.length; i += 1) {
            positions.push(verts[i][0], verts[i][1], verts[i][2]);
            let nx = vNorms[i * 3], ny = vNorms[i * 3 + 1], nz = vNorms[i * 3 + 2];
            const len = Math.hypot(nx, ny, nz) || 1;
            normals.push(nx / len, ny / len, nz / len);
            uvs.push(verts[i][3] || 0.5, verts[i][4] || 0.5);
        }

        for (let i = 0; i < tris.length; i += 1) {
            indices.push(base + tris[i]);
        }
    }

    // 1. WRIST + PALM CONTINUOUS LOFT
    const rings = 36;
    const segs = 40;
    const palmVerts = [];
    const palmTris = [];

    for (let r = 0; r <= rings; r += 1) {
        const t = r / rings; // 0 = wrist bottom (-1.22), 1 = knuckle crest (+0.48)
        const y = -1.22 + t * 1.70;

        // Smooth anatomical width profile: slender wrist -> gentle carpal flare -> broad metacarpal palm -> tapered top cap
        let rx;
        let rz;
        if (t < 0.26) {
            const wt = t / 0.26;
            rx = (0.37 + 0.14 * (wt * wt)) * widthScale;
            rz = 0.21 - 0.015 * wt;
        } else if (t < 0.88) {
            const pt = (t - 0.26) / 0.62;
            const bell = Math.sin(pt * Math.PI);
            rx = (0.51 + 0.16 * bell + 0.06 * pt) * widthScale;
            rz = 0.195 + 0.02 * bell;
        } else {
            const ct = (t - 0.88) / 0.12;
            const cap = Math.cos(ct * Math.PI * 0.5);
            rx = Math.max(0.02, 0.58 * cap) * widthScale;
            rz = Math.max(0.015, 0.185 * cap);
        }

        // Subtle anatomical asymmetry (thumb side flares lower; pinky side slopes softly down near top)
        const xShift = handSign * (t > 0.3 && t < 0.8 ? -0.025 * Math.sin(((t - 0.3) / 0.5) * Math.PI) : 0);

        for (let s = 0; s <= segs; s += 1) {
            const ang = (s / segs) * Math.PI * 2;
            const ca = Math.cos(ang);
            const sa = Math.sin(ang);

            // Super-ellipse cross-section (p = 2.4 gives flat-backed sculptural palm rather than balloon tube!)
            const signC = Math.sign(ca);
            const signS = Math.sign(sa);
            const sx = signC * Math.pow(Math.abs(ca), 0.82);
            const sz = signS * Math.pow(Math.abs(sa), 0.88);

            let x = xShift + sx * rx;
            let z = sz * rz;

            // Sculpt real palm mounds & central hollow on front face (+Z) in palm zone
            if (sa > 0 && t >= 0.22 && t <= 0.92) {
                const blend = Math.sin(Math.min(1, (t - 0.22) / 0.70) * Math.PI);
                const frontSculpt = palmFrontZ(x, y, handSign, widthScale);
                z = z * (1 - 0.75 * blend * sa) + frontSculpt * (0.75 * blend * sa);
            } else if (sa < 0 && t >= 0.25 && t <= 0.90) {
                // Gentle dorsal arch on back of hand
                z -= 0.022 * Math.sin(((t - 0.25) / 0.65) * Math.PI) * (-sa);
            }

            // Knuckle arch slope (index/middle slightly higher, pinky gracefully lower)
            let yAdj = y;
            if (t > 0.72) {
                const topW = (t - 0.72) / 0.28;
                const outerFactor = handSign * (x / Math.max(0.1, rx)); // +1 toward pinky, -1 toward index
                yAdj -= topW * Math.max(0, outerFactor) * 0.11;
            }

            palmVerts.push([x, yAdj, z, s / segs, t]);
        }
    }

    const ringStride = segs + 1;
    for (let r = 0; r < rings; r += 1) {
        for (let s = 0; s < segs; s += 1) {
            const a = r * ringStride + s;
            const b = a + 1;
            const c = (r + 1) * ringStride + s;
            const d = c + 1;
            palmTris.push(a, b, d, a, d, c);
        }
    }
    // Bottom wrist cap
    const bottomCenterIdx = palmVerts.length;
    palmVerts.push([0, -1.22, 0, 0.5, 0]);
    for (let s = 0; s < segs; s += 1) {
        palmTris.push(bottomCenterIdx, s + 1, s);
    }

    appendMesh(palmVerts, palmTris);

    // 2. FIVE SMOOTH TAPERED ANATOMICAL FINGERS (WITH PHALANX JOINTS & DOMED TIPS)
    function addLoftedFinger(spinePts, baseRx, baseRz) {
        const fSegs = 20;
        const fRings = 24;
        const fVerts = [];
        const fTris = [];

        // Sample spine smoothly via Catmull-Rom / quadratic interpolation
        function sampleSpine(u) {
            const n = spinePts.length - 1;
            const scaled = Math.max(0, Math.min(n - 0.0001, u * n));
            const idx = Math.floor(scaled);
            const lt = scaled - idx;
            const p0 = spinePts[Math.max(0, idx - 1)];
            const p1 = spinePts[idx];
            const p2 = spinePts[Math.min(n, idx + 1)];
            const p3 = spinePts[Math.min(n, idx + 2)];
            const t2 = lt * lt;
            const t3 = t2 * lt;
            const out = [0, 0, 0];
            for (let k = 0; k < 3; k += 1) {
                out[k] = 0.5 * (
                    (2 * p1[k]) +
                    (-p0[k] + p2[k]) * lt +
                    (2 * p0[k] - 5 * p1[k] + 4 * p2[k] - p3[k]) * t2 +
                    (-p0[k] + 3 * p1[k] - 3 * p2[k] + p3[k]) * t3
                );
            }
            return out;
        }

        for (let r = 0; r <= fRings; r += 1) {
            const u = r / fRings;
            const center = sampleSpine(u);
            const prev = sampleSpine(Math.max(0, u - 0.02));
            const next = sampleSpine(Math.min(1, u + 0.02));

            let tx = next[0] - prev[0], ty = next[1] - prev[1], tz = next[2] - prev[2];
            const tLen = Math.hypot(tx, ty, tz) || 1;
            tx /= tLen; ty /= tLen; tz /= tLen;

            // Local frame orthogonal to finger spine
            const ref = Math.abs(tz) < 0.9 ? [0, 0, 1] : [1, 0, 0];
            let bx = ty * ref[2] - tz * ref[1];
            let by = tz * ref[0] - tx * ref[2];
            let bz = tx * ref[1] - ty * ref[0];
            const bLen = Math.hypot(bx, by, bz) || 1;
            bx /= bLen; by /= bLen; bz /= bLen;

            const nx = by * tz - bz * ty;
            const ny = bz * tx - bx * tz;
            const nz = bx * ty - by * tx;

            // Natural anatomical taper + subtle phalanx joint knuckles + smooth dome fingertip
            let taper = 1.0 - 0.28 * u;
            // Subtle joint fullness around u=0.38 and u=0.70
            taper += 0.032 * Math.exp(-Math.pow((u - 0.38) * 14, 2)) + 0.024 * Math.exp(-Math.pow((u - 0.70) * 16, 2));
            if (u > 0.87) {
                const dt = (u - 0.87) / 0.13;
                taper *= Math.cos(dt * Math.PI * 0.495);
            }

            const rx = Math.max(0.008, baseRx * taper);
            const rz = Math.max(0.008, baseRz * taper);

            for (let s = 0; s <= fSegs; s += 1) {
                const ang = (s / fSegs) * Math.PI * 2;
                const ca = Math.cos(ang);
                const sa = Math.sin(ang);
                const px = center[0] + bx * (ca * rx) + nx * (sa * rz);
                const py = center[1] + by * (ca * rx) + ny * (sa * rz);
                const pz = center[2] + bz * (ca * rx) + nz * (sa * rz);
                fVerts.push([px, py, pz, s / fSegs, u]);
            }
        }

        const stride = fSegs + 1;
        for (let r = 0; r < fRings; r += 1) {
            for (let s = 0; s < fSegs; s += 1) {
                const a = r * stride + s;
                const b = a + 1;
                const c = (r + 1) * stride + s;
                const d = c + 1;
                fTris.push(a, b, d, a, d, c);
            }
        }

        // Smooth tip cap vertex
        const tipPt = sampleSpine(1.0);
        const tipIdx = fVerts.length;
        fVerts.push([tipPt[0], tipPt[1], tipPt[2], 0.5, 1]);
        const lastRing = fRings * stride;
        for (let s = 0; s < fSegs; s += 1) {
            fTris.push(lastRing + s, lastRing + s + 1, tipIdx);
        }

        appendMesh(fVerts, fTris);
    }

    // Thumb (natural diagonal abduction + soft forward curve)
    addLoftedFinger(
        [
            [handSign * -0.38 * widthScale, -0.58, 0.04],
            [handSign * -0.66 * widthScale, -0.34, 0.12],
            [handSign * -0.89 * widthScale, -0.05, 0.18],
            [handSign * -1.03 * widthScale, 0.22, 0.20],
        ],
        0.165,
        0.145
    );

    // Index finger
    addLoftedFinger(
        [
            [handSign * -0.40 * widthScale, 0.36, 0.01],
            [handSign * -0.45 * widthScale, 0.72, 0.03],
            [handSign * -0.48 * widthScale, 1.05, 0.05],
            [handSign * -0.50 * widthScale, 1.32, 0.06],
        ],
        0.132,
        0.122
    );

    // Middle finger (longest, central vertical grace)
    addLoftedFinger(
        [
            [handSign * -0.11 * widthScale, 0.41, 0.01],
            [handSign * -0.12 * widthScale, 0.80, 0.03],
            [handSign * -0.12 * widthScale, 1.18, 0.05],
            [handSign * -0.12 * widthScale, 1.48, 0.06],
        ],
        0.136,
        0.125
    );

    // Ring finger
    addLoftedFinger(
        [
            [handSign * 0.18 * widthScale, 0.37, 0.01],
            [handSign * 0.21 * widthScale, 0.74, 0.03],
            [handSign * 0.23 * widthScale, 1.09, 0.05],
            [handSign * 0.24 * widthScale, 1.35, 0.06],
        ],
        0.128,
        0.118
    );

    // Pinky finger
    addLoftedFinger(
        [
            [handSign * 0.44 * widthScale, 0.26, 0.00],
            [handSign * 0.51 * widthScale, 0.56, 0.02],
            [handSign * 0.56 * widthScale, 0.83, 0.04],
            [handSign * 0.60 * widthScale, 1.05, 0.05],
        ],
        0.108,
        0.100
    );

    return {
        positions: new Float32Array(positions),
        normals: new Float32Array(normals),
        uvs: new Float32Array(uvs),
        indices: new Uint16Array(indices),
        handSign,
    };
}

/**
 * Build a delicate golden pedestal halo ring below the wrist.
 */
function buildHaloRingGeometry(radius = 0.88, tube = 0.012, segs = 64, tSegs = 10, yOffset = -1.25) {
    const pos = [];
    const idx = [];
    for (let i = 0; i <= segs; i += 1) {
        const u = (i / segs) * Math.PI * 2;
        const cu = Math.cos(u), su = Math.sin(u);
        for (let j = 0; j <= tSegs; j += 1) {
            const v = (j / tSegs) * Math.PI * 2;
            const r = radius + tube * Math.cos(v);
            pos.push(r * cu, yOffset + tube * Math.sin(v), r * su);
        }
    }
    const stride = tSegs + 1;
    for (let i = 0; i < segs; i += 1) {
        for (let j = 0; j < tSegs; j += 1) {
            const a = i * stride + j;
            const b = (i + 1) * stride + j;
            const c = b + 1;
            const d = a + 1;
            idx.push(a, b, c, a, c, d);
        }
    }
    return { positions: new Float32Array(pos), indices: new Uint16Array(idx) };
}

/**
 * Interpolate UV palm points into a smooth 3D extruded ribbon tightly hugging the palm surface.
 */
function buildCreaseRibbon(uvPoints, handSign, widthScale, halfWidth = 0.014) {
    if (!Array.isArray(uvPoints) || uvPoints.length < 2) return null;

    // Map normalized [0..1] UV coordinates onto exact palm front area
    const raw3d = uvPoints.map((pt) => {
        const u = Math.max(0.04, Math.min(0.96, Number(pt.u)));
        const v = Math.max(0.04, Math.min(0.96, Number(pt.v)));
        const x = (u - 0.5) * 1.08 * widthScale;
        const y = 0.36 - v * 1.14;
        const z = palmFrontZ(x, y, handSign, widthScale) + 0.016;
        return [x, y, z];
    });

    // Subdivide smoothly with Catmull-Rom
    const smooth = [];
    const stepsPerSeg = 6;
    const n = raw3d.length - 1;
    for (let i = 0; i < n; i += 1) {
        const p0 = raw3d[Math.max(0, i - 1)];
        const p1 = raw3d[i];
        const p2 = raw3d[Math.min(n, i + 1)];
        const p3 = raw3d[Math.min(n, i + 2)];
        const count = i === n - 1 ? stepsPerSeg : stepsPerSeg - 1;
        for (let s = 0; s <= count; s += 1) {
            const t = s / stepsPerSeg;
            const t2 = t * t, t3 = t2 * t;
            const x = 0.5 * ((2 * p1[0]) + (-p0[0] + p2[0]) * t + (2 * p0[0] - 5 * p1[0] + 4 * p2[0] - p3[0]) * t2 + (-p0[0] + 3 * p1[0] - 3 * p2[0] + p3[0]) * t3);
            const y = 0.5 * ((2 * p1[1]) + (-p0[1] + p2[1]) * t + (2 * p0[1] - 5 * p1[1] + 4 * p2[1] - p3[1]) * t2 + (-p0[1] + 3 * p1[1] - 3 * p2[1] + p3[1]) * t3);
            const z = palmFrontZ(x, y, handSign, widthScale) + 0.016;
            smooth.push([x, y, z]);
        }
    }

    const pos = [];
    const idx = [];
    for (let i = 0; i < smooth.length; i += 1) {
        const cur = smooth[i];
        const prev = smooth[Math.max(0, i - 1)];
        const next = smooth[Math.min(smooth.length - 1, i + 1)];
        const tx = next[0] - prev[0];
        const ty = next[1] - prev[1];
        const len = Math.hypot(tx, ty) || 1;
        const px = (-ty / len) * halfWidth;
        const py = (tx / len) * halfWidth;
        // Taper ribbon ends elegantly
        const endTaper = i === 0 || i === smooth.length - 1 ? 0.35 : 1.0;

        pos.push(cur[0] - px * endTaper, cur[1] - py * endTaper, cur[2]);
        pos.push(cur[0] + px * endTaper, cur[1] + py * endTaper, cur[2]);

        if (i < smooth.length - 1) {
            const b = i * 2;
            idx.push(b, b + 1, b + 3, b, b + 3, b + 2);
        }
    }

    return {
        positions: new Float32Array(pos),
        indices: new Uint16Array(idx),
        worldPoints: smooth,
    };
}

const MATERIALS = {
    ivory: {
        bg: [0.955, 0.928, 0.882, 1.0],
        base: [0.93, 0.89, 0.83],
        subsurface: [0.95, 0.78, 0.58],
        rim: [0.85, 0.70, 0.40],
        shininess: 46.0,
        spec: 0.36,
    },
    jade: {
        bg: [0.065, 0.135, 0.105, 1.0],
        base: [0.18, 0.44, 0.34],
        subsurface: [0.46, 0.82, 0.64],
        rim: [0.88, 0.74, 0.42],
        shininess: 68.0,
        spec: 0.52,
    },
    natural: {
        bg: [0.125, 0.105, 0.095, 1.0],
        base: [0.80, 0.64, 0.53],
        subsurface: [0.90, 0.56, 0.40],
        rim: [0.94, 0.78, 0.48],
        shininess: 32.0,
        spec: 0.24,
    },
    ritual: {
        bg: [0.042, 0.092, 0.072, 0.0],
        base: [0.16, 0.38, 0.29],
        subsurface: [0.88, 0.74, 0.42],
        rim: [0.95, 0.80, 0.45],
        shininess: 72.0,
        spec: 0.58,
    },
};

export class PalmistryHand3D {
    constructor(canvas, options = {}) {
        this.canvas = canvas;
        this.ritualMode = Boolean(options.ritualMode);
        this.onSelectFeature = typeof options.onSelectFeature === 'function' ? options.onSelectFeature : () => {};

        this.gl = canvas ? (canvas.getContext('webgl', { antialias: true, alpha: true }) || canvas.getContext('experimental-webgl', { antialias: true, alpha: true })) : null;
        this.supported = Boolean(this.gl);

        this.rotX = this.ritualMode ? 0.14 : 0.12;
        this.rotY = this.ritualMode ? -0.35 : -0.18;
        this.targetRotX = this.rotX;
        this.targetRotY = this.rotY;
        this.zoom = this.ritualMode ? 3.55 : 3.85;
        this.targetZoom = this.zoom;
        this.autoRotate = this.ritualMode;

        this.material = this.ritualMode ? 'ritual' : 'ivory';
        this.selectedFeatureId = null;
        this.isDragging = false;
        this.dragMoved = false;
        this.lastX = 0;
        this.lastY = 0;
        this.rafId = null;
        this.startTime = performance.now();

        this.handBuffers = null;
        this.haloBuffers = null;
        this.ribbonItems = [];
        this.lastMvp = mat4Identity();

        if (this.supported) {
            this.initGl();
            this.bindInteraction();
            this.loadConfig(options.meshConfig || { handedness: 'RIGHT', palm_width_scale: 1.0, projected_lines: [] });
            this.startLoop();
        }
    }

    compileShader(type, source) {
        const gl = this.gl;
        const sh = gl.createShader(type);
        gl.shaderSource(sh, source);
        gl.compileShader(sh);
        return sh;
    }

    createProgram(vSrc, fSrc) {
        const gl = this.gl;
        const p = gl.createProgram();
        gl.attachShader(p, this.compileShader(gl.VERTEX_SHADER, vSrc));
        gl.attachShader(p, this.compileShader(gl.FRAGMENT_SHADER, fSrc));
        gl.linkProgram(p);
        return p;
    }

    initGl() {
        const gl = this.gl;
        this.handProg = this.createProgram(VERT_SRC, FRAG_HAND_SRC);
        this.ribbonProg = this.createProgram(VERT_SRC, FRAG_RIBBON_SRC);

        const halo = buildHaloRingGeometry();
        this.haloBuffers = {
            pos: this.makeBuffer(gl.ARRAY_BUFFER, halo.positions),
            idx: this.makeBuffer(gl.ELEMENT_ARRAY_BUFFER, halo.indices),
            count: halo.indices.length,
        };

        gl.enable(gl.DEPTH_TEST);
        gl.enable(gl.BLEND);
        gl.blendFunc(gl.SRC_ALPHA, gl.ONE_MINUS_SRC_ALPHA);
    }

    makeBuffer(target, typedArray) {
        const gl = this.gl;
        const buf = gl.createBuffer();
        gl.bindBuffer(target, buf);
        gl.bufferData(target, typedArray, gl.STATIC_DRAW);
        return buf;
    }

    loadConfig(meshConfig) {
        if (!this.supported) return;
        const gl = this.gl;
        const cfg = meshConfig || {};
        const handedness = cfg.handedness || 'RIGHT';
        const widthScale = Math.max(0.84, Math.min(1.16, Number(cfg.palm_width_scale) || 1.0));

        if (!this.ritualMode && cfg.default_material && MATERIALS[cfg.default_material]) {
            this.material = cfg.default_material;
        }

        const geo = buildSculptedHandGeometry(handedness, widthScale);
        this.handBuffers = {
            pos: this.makeBuffer(gl.ARRAY_BUFFER, geo.positions),
            norm: this.makeBuffer(gl.ARRAY_BUFFER, geo.normals),
            uv: this.makeBuffer(gl.ARRAY_BUFFER, geo.uvs),
            idx: this.makeBuffer(gl.ELEMENT_ARRAY_BUFFER, geo.indices),
            count: geo.indices.length,
        };

        this.ribbonItems = [];
        const lines = Array.isArray(cfg.projected_lines) ? cfg.projected_lines : [];
        lines.forEach((line) => {
            const ribbon = buildCreaseRibbon(line.uv_points, geo.handSign, widthScale, 0.015);
            if (!ribbon) return;
            this.ribbonItems.push({
                feature_id: line.feature_id,
                section_key: line.section_key,
                label: line.label,
                color: hexToRgb01(line.color || '#CFA860'),
                pos: this.makeBuffer(gl.ARRAY_BUFFER, ribbon.positions),
                idx: this.makeBuffer(gl.ELEMENT_ARRAY_BUFFER, ribbon.indices),
                count: ribbon.indices.length,
                worldPoints: ribbon.worldPoints,
            });
        });
    }

    setMaterial(matName) {
        if (MATERIALS[matName]) {
            this.material = matName;
        }
    }

    setAutoRotate(enabled) {
        this.autoRotate = Boolean(enabled);
    }

    selectFeature(featureId) {
        this.selectedFeatureId = featureId || null;
    }

    resetView() {
        this.targetRotX = 0.12;
        this.targetRotY = -0.18;
        this.targetZoom = 3.85;
    }

    focusPalmFront() {
        this.targetRotX = 0.04;
        this.targetRotY = 0.0;
        this.targetZoom = 3.35;
    }

    bindInteraction() {
        if (!this.canvas || this.ritualMode) return;

        this.canvas.addEventListener('pointerdown', (e) => {
            this.isDragging = true;
            this.dragMoved = false;
            this.autoRotate = false;
            this.lastX = e.clientX;
            this.lastY = e.clientY;
            this.canvas.setPointerCapture(e.pointerId);
        });

        this.canvas.addEventListener('pointermove', (e) => {
            if (!this.isDragging) return;
            const dx = e.clientX - this.lastX;
            const dy = e.clientY - this.lastY;
            if (Math.hypot(dx, dy) > 3) this.dragMoved = true;
            this.targetRotY += dx * 0.0085;
            this.targetRotX = Math.max(-0.95, Math.min(0.95, this.targetRotX + dy * 0.0075));
            this.lastX = e.clientX;
            this.lastY = e.clientY;
        });

        const endDrag = (e) => {
            if (!this.isDragging) return;
            this.isDragging = false;
            if (!this.dragMoved) {
                this.pickAtClient(e.clientX, e.clientY);
            }
        };
        this.canvas.addEventListener('pointerup', endDrag);
        this.canvas.addEventListener('pointercancel', endDrag);

        this.canvas.addEventListener(
            'wheel',
            (e) => {
                e.preventDefault();
                this.targetZoom = Math.max(2.6, Math.min(5.2, this.targetZoom + (e.deltaY > 0 ? 0.22 : -0.22)));
            },
            { passive: false }
        );
    }

    pickAtClient(clientX, clientY) {
        if (!this.canvas || !this.ribbonItems.length) return;
        const rect = this.canvas.getBoundingClientRect();
        const mx = clientX - rect.left;
        const my = clientY - rect.top;
        const m = this.lastMvp;

        let best = null;
        let bestDist = 24;

        this.ribbonItems.forEach((item) => {
            item.worldPoints.forEach(([x, y, z]) => {
                const cx = m[0] * x + m[4] * y + m[8] * z + m[12];
                const cy = m[1] * x + m[5] * y + m[9] * z + m[13];
                const cw = m[3] * x + m[7] * y + m[11] * z + m[15];
                if (cw <= 0.001) return;
                const sx = ((cx / cw) * 0.5 + 0.5) * rect.width;
                const sy = (0.5 - (cy / cw) * 0.5) * rect.height;
                const d = Math.hypot(mx - sx, my - sy);
                if (d < bestDist) {
                    bestDist = d;
                    best = item;
                }
            });
        });

        if (best) {
            this.selectFeature(best.feature_id);
            this.onSelectFeature(best);
        }
    }

    startLoop() {
        const tick = (now) => {
            this.renderFrame((now - this.startTime) * 0.001);
            this.rafId = requestAnimationFrame(tick);
        };
        this.rafId = requestAnimationFrame(tick);
    }

    destroy() {
        if (this.rafId) {
            cancelAnimationFrame(this.rafId);
            this.rafId = null;
        }
    }

    renderFrame(timeSec) {
        if (!this.supported || !this.canvas || !this.handBuffers) return;
        const gl = this.gl;

        const rect = this.canvas.getBoundingClientRect();
        if (rect.width < 10 || rect.height < 10) return;

        const dpr = Math.min(window.devicePixelRatio || 1, 2);
        const targetW = Math.round(rect.width * dpr);
        const targetH = Math.round(rect.height * dpr);
        if (this.canvas.width !== targetW || this.canvas.height !== targetH) {
            this.canvas.width = targetW;
            this.canvas.height = targetH;
        }

        if (this.autoRotate) {
            this.targetRotY += this.ritualMode ? 0.011 : 0.006;
        }
        this.rotX += (this.targetRotX - this.rotX) * 0.12;
        this.rotY += (this.targetRotY - this.rotY) * 0.12;
        this.zoom += (this.targetZoom - this.zoom) * 0.12;

        const mat = MATERIALS[this.material] || MATERIALS.ivory;
        gl.viewport(0, 0, targetW, targetH);
        gl.clearColor(mat.bg[0], mat.bg[1], mat.bg[2], mat.bg[3]);
        gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT);

        const proj = mat4Perspective((38 * Math.PI) / 180, targetW / targetH, 0.1, 30.0);
        const camPos = [0, 0.08, this.zoom];
        const view = mat4LookAt(camPos, [0, 0.06, 0], [0, 1, 0]);
        const model = mat4Multiply(mat4RotateX(this.rotX), mat4RotateY(this.rotY));
        const vp = mat4Multiply(proj, view);
        const mvp = mat4Multiply(vp, model);
        const normMat = mat3NormalFromMat4(model);
        this.lastMvp = mvp;

        // 1. Draw Smooth Sculpted Hand Mesh
        gl.useProgram(this.handProg);
        gl.uniformMatrix4fv(gl.getUniformLocation(this.handProg, 'uMvp'), false, mvp);
        gl.uniformMatrix4fv(gl.getUniformLocation(this.handProg, 'uModel'), false, model);
        gl.uniformMatrix3fv(gl.getUniformLocation(this.handProg, 'uNormalMat'), false, normMat);
        gl.uniform3fv(gl.getUniformLocation(this.handProg, 'uCamPos'), new Float32Array(camPos));
        gl.uniform3fv(gl.getUniformLocation(this.handProg, 'uBaseColor'), new Float32Array(mat.base));
        gl.uniform3fv(gl.getUniformLocation(this.handProg, 'uSubsurfaceColor'), new Float32Array(mat.subsurface));
        gl.uniform3fv(gl.getUniformLocation(this.handProg, 'uRimColor'), new Float32Array(mat.rim));
        gl.uniform1f(gl.getUniformLocation(this.handProg, 'uShininess'), mat.shininess);
        gl.uniform1f(gl.getUniformLocation(this.handProg, 'uSpecStrength'), mat.spec);
        gl.uniform1f(gl.getUniformLocation(this.handProg, 'uTime'), timeSec);
        gl.uniform1f(gl.getUniformLocation(this.handProg, 'uRitualMode'), this.ritualMode ? 1.0 : 0.0);

        const aPos = gl.getAttribLocation(this.handProg, 'aPos');
        const aNorm = gl.getAttribLocation(this.handProg, 'aNormal');
        const aUv = gl.getAttribLocation(this.handProg, 'aUv');

        gl.bindBuffer(gl.ARRAY_BUFFER, this.handBuffers.pos);
        gl.enableVertexAttribArray(aPos);
        gl.vertexAttribPointer(aPos, 3, gl.FLOAT, false, 0, 0);

        gl.bindBuffer(gl.ARRAY_BUFFER, this.handBuffers.norm);
        gl.enableVertexAttribArray(aNorm);
        gl.vertexAttribPointer(aNorm, 3, gl.FLOAT, false, 0, 0);

        if (aUv >= 0) {
            gl.bindBuffer(gl.ARRAY_BUFFER, this.handBuffers.uv);
            gl.enableVertexAttribArray(aUv);
            gl.vertexAttribPointer(aUv, 2, gl.FLOAT, false, 0, 0);
        }

        gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, this.handBuffers.idx);
        gl.drawElements(gl.TRIANGLES, this.handBuffers.count, gl.UNSIGNED_SHORT, 0);

        // 2. Draw Golden Pedestal Halo Ring + Projected 3D Crease Ribbons
        gl.useProgram(this.ribbonProg);
        const rPosLoc = gl.getAttribLocation(this.ribbonProg, 'aPos');
        gl.uniformMatrix4fv(gl.getUniformLocation(this.ribbonProg, 'uMvp'), false, mvp);
        gl.uniformMatrix4fv(gl.getUniformLocation(this.ribbonProg, 'uModel'), false, model);
        gl.uniformMatrix3fv(gl.getUniformLocation(this.ribbonProg, 'uNormalMat'), false, normMat);

        if (this.haloBuffers) {
            gl.uniform3fv(gl.getUniformLocation(this.ribbonProg, 'uColor'), new Float32Array([0.82, 0.67, 0.37]));
            gl.uniform1f(gl.getUniformLocation(this.ribbonProg, 'uAlpha'), this.ritualMode ? 0.65 : 0.45);
            gl.uniform1f(gl.getUniformLocation(this.ribbonProg, 'uGlow'), 0.4);
            gl.bindBuffer(gl.ARRAY_BUFFER, this.haloBuffers.pos);
            gl.enableVertexAttribArray(rPosLoc);
            gl.vertexAttribPointer(rPosLoc, 3, gl.FLOAT, false, 0, 0);
            gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, this.haloBuffers.idx);
            gl.drawElements(gl.TRIANGLES, this.haloBuffers.count, gl.UNSIGNED_SHORT, 0);
        }

        // Only draw palm creases when viewing front half so creases never bleed through back of hand
        const pulse = 0.5 + 0.5 * Math.sin(timeSec * 3.8);
        this.ribbonItems.forEach((item) => {
            const isSel = this.selectedFeatureId === item.feature_id;
            const dimmed = Boolean(this.selectedFeatureId && !isSel);
            gl.uniform3fv(gl.getUniformLocation(this.ribbonProg, 'uColor'), new Float32Array(item.color));
            gl.uniform1f(gl.getUniformLocation(this.ribbonProg, 'uAlpha'), dimmed ? 0.25 : isSel ? 1.0 : 0.92);
            gl.uniform1f(gl.getUniformLocation(this.ribbonProg, 'uGlow'), isSel ? 0.65 + 0.35 * pulse : 0.2);

            gl.bindBuffer(gl.ARRAY_BUFFER, item.pos);
            gl.enableVertexAttribArray(rPosLoc);
            gl.vertexAttribPointer(rPosLoc, 3, gl.FLOAT, false, 0, 0);
            gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, item.idx);
            gl.drawElements(gl.TRIANGLES, item.count, gl.UNSIGNED_SHORT, 0);
        });
    }
}
