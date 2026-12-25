/**
 * MÂY HẸN — VIRTUAL WEDDING WORLD 3D (V2 PHOTOREALISTIC CITY-CENTER EDITION)
 * Pure Vanilla WebGL2 glTF 2.0 PBR Engine (Zero External Dependencies, Zero CDN)
 *
 * Features:
 *   - True Linear-Space Cook-Torrance GGX PBR BRDF + Screen-Space Tangent Normal Mapping
 *   - Procedural 360° Atmospheric City Sky Dome + Analytical City/Chandelier IBL Reflections
 *   - Real-Time Directional PCF Soft Shadow Mapping (2048x2048)
 *   - Dual-Pass Opaque + Alpha-Blend Rendering (Soft Gobo Light, Volumetric Beams)
 *   - Krzysztof Narkowicz ACES Filmic Tone Mapping + Horizon Atmospheric Fog
 *   - Dynamic 5-Timeframe City Night Lights & Wedding Business Timeline Phase Switching
 *   - Exact 2D Spatial Collision Engine (Perimeter Fence, Gate Archway, 16 Tables, Desks, Stairs)
 *   - Live Interactive Minimap Renderer with Player FOV Cone & Contextual Zone Detection
 */

import { curlFingers, drawCeremonyProps, exchangeRings, holdBottle, holdHands, isBlinking, mouthOpening, position, reachHands, closedEyeTexture } from './mayhen-wedding-actions.js?v=20261225';
import { activity, gaze, waiterRoutine } from './mayhen-npc-behaviour.js?v=20261224';
import { OcclusionCuller } from './mayhen-occlusion.js?v=20261225';
import { LoadQueue } from './mayhen-load-queue.js?v=20261225b';
import { BatchDrawer, fetchDetailLevels, levelWithin, mergeIndices, visibleError } from './mayhen-detail-levels.js?v=20261225c';
import { AdaptiveResolution } from './mayhen-adaptive-resolution.js?v=20261225c';
import { InstancedMesh } from './mayhen-instances.js?v=20261225c';
import { TextureStream } from './mayhen-texture-stream.js?v=20261225b';

// ==================== 1. PROCEDURAL 360° ATMOSPHERIC SKY DOME SHADER ====================
const SKY_VERT_SRC = `#version 300 es
precision highp float;
const vec2 POS[3] = vec2[3](vec2(-1.0, -1.0), vec2(3.0, -1.0), vec2(-1.0, 3.0));
out vec2 v_ndc;
void main() {
    v_ndc = POS[gl_VertexID];
    gl_Position = vec4(v_ndc, 0.9999, 1.0);
}
`;

const SKY_FRAG_SRC = `#version 300 es
precision highp float;
in vec2 v_ndc;
uniform mat4 u_invViewProj;
uniform vec3 u_cameraPos;
uniform vec3 u_skyZenith;
uniform vec3 u_skyHorizon;
uniform vec3 u_skyGlow;
uniform vec3 u_sunDir;
uniform vec3 u_sunColor;
uniform float u_starFactor;
layout(location = 0) out vec4 outColor;
layout(location = 1) out vec4 outBright;

float hash21(vec2 p) {
    p = fract(p * vec2(123.34, 456.21));
    p += dot(p, p + 45.32);
    return fract(p.x * p.y);
}

void main() {
    vec4 farPt = u_invViewProj * vec4(v_ndc, 1.0, 1.0);
    vec3 dir = normalize(farPt.xyz / farPt.w - u_cameraPos);
    float h = clamp(dir.y, -0.15, 1.0);
    float t = pow(clamp(h, 0.0, 1.0), 0.52);

    vec3 col = mix(u_skyHorizon, u_skyZenith, t);
    // Warm urban horizon glow band right above the city skyline
    float horizonBand = exp(-abs(dir.y - 0.03) * 9.5);
    col += u_skyGlow * horizonBand * 0.58;

    // Sun / Moon disc & soft atmospheric scattering halo
    vec3 sDir = normalize(u_sunDir);
    float sunCos = max(dot(dir, sDir), 0.0);
    col += u_sunColor * (pow(sunCos, 16.0) * 0.28 + pow(sunCos, 240.0) * 1.45);

    // Subtle crisp night sky stars when dark
    if (u_starFactor > 0.02 && dir.y > 0.06) {
        vec2 starUv = floor(vec2(atan(dir.z, dir.x), asin(clamp(dir.y, -1.0, 1.0))) * 140.0);
        float rnd = hash21(starUv);
        if (rnd > 0.9945) {
            float bright = (rnd - 0.9945) / 0.0055;
            col += vec3(0.95, 0.94, 1.0) * bright * u_starFactor * smoothstep(0.06, 0.28, dir.y) * 1.3;
        }
    }

    vec3 skyExcess = max(col - vec3(1.25), vec3(0.0));
    outBright = vec4(skyExcess / (skyExcess + vec3(1.5)), 1.0);

    // ACES Filmic + sRGB gamma
    vec3 a = col * (2.51 * col + 0.03);
    vec3 b = col * (2.43 * col + 0.59) + 0.14;
    col = clamp(a / b, 0.0, 1.0);
    col = pow(col, vec3(1.0 / 2.2));
    outColor = vec4(col, 1.0);
}
`;

// ==================== 1B. REAL-TIME 3D ROSE PETALS, GOLDEN BOKEH & COLD SPARKS SHADER ====================
const PARTICLE_VERT_SRC = `#version 300 es
precision highp float;
layout(location = 0) in vec4 a_base; // xyz = anchor/region pos, w = phase
layout(location = 1) in vec4 a_meta; // x = kind (0=petal, 1=bokeh, 2=spark), y = speed, z = size, w = seed

uniform mat4 u_viewProj;
uniform float u_time;
uniform float u_sparkActive;
uniform float u_fireworkActive;
uniform float u_celebrateBoost;
uniform float u_viewportH;

out float v_kind;
out float v_alpha;
out float v_phase;
out float v_seed;

void main() {
    float kind = a_meta.x;
    float spd = a_meta.y;
    float seed = a_meta.w;
    vec3 p = a_base.xyz;
    float alpha = 1.0;

    if (kind < 0.5) {
        // Floating Crimson Rose Petals drifting gracefully across Plaza, Foyer & Grand Ballroom
        float cycle = fract(a_base.w + u_time * (0.055 + 0.045 * u_celebrateBoost) * spd);
        p.y = mix(4.95, 0.22, cycle);
        p.x += sin(u_time * 0.85 + seed * 6.283) * 0.55;
        p.z += cos(u_time * 0.72 + seed * 9.42) * 0.45;
        alpha = smoothstep(0.0, 0.12, cycle) * smoothstep(1.0, 0.85, cycle) * (0.90 + 0.10 * u_celebrateBoost);
    } else if (kind < 1.5) {
        // Shimmering Golden Stardust Bokeh rising softly near Chandeliers & Stage
        float cycle = fract(a_base.w + u_time * 0.042 * spd);
        p.y = mix(0.35, 4.75, cycle);
        p.x += cos(u_time * 0.60 + seed * 8.0) * 0.28;
        float twinkle = 0.55 + 0.45 * sin(u_time * 3.8 + seed * 19.0);
        alpha = smoothstep(0.0, 0.15, cycle) * smoothstep(1.0, 0.82, cycle) * twinkle;
    } else if (kind < 2.5) {
        // 4 Pro Stage Cold Spark Fountains erupting along parabolic ballistic arcs!
        float cycle = fract(a_base.w + u_time * 0.95 * spd);
        float ang = seed * 6.283185;
        float spread = (0.12 + 0.24 * fract(seed * 7.31)) * cycle;
        float vy = (2.35 + 0.95 * fract(seed * 3.71)) * (1.0 + 0.35 * u_celebrateBoost);
        float yOff = max(0.0, vy * cycle - 1.65 * cycle * cycle);
        p.x += cos(ang) * spread;
        p.z += sin(ang) * spread;
        p.y += yOff;
        alpha = max(u_sparkActive, u_celebrateBoost) * smoothstep(0.0, 0.06, cycle) * smoothstep(1.0, 0.55, cycle);
    } else {
        // 6 Staggered 3D Skyline Celebration Fireworks bursting high above the City Skyscrapers!
        float cycle = fract(a_base.w + u_time * 0.26 * spd);
        float theta = seed * 6.283185;
        float phi = acos(clamp(2.0 * fract(seed * 13.73) - 1.0, -1.0, 1.0));
        vec3 dir = vec3(sin(phi) * cos(theta), cos(phi), sin(phi) * sin(theta));
        float burstR = (8.5 + 6.5 * fract(seed * 5.19)) * pow(cycle, 0.52);
        p += dir * burstR;
        p.y -= 5.8 * cycle * cycle;
        float sparkle = 0.65 + 0.35 * sin(u_time * 16.0 + seed * 40.0);
        alpha = max(u_fireworkActive, u_celebrateBoost) * smoothstep(0.0, 0.07, cycle) * smoothstep(1.0, 0.28, cycle) * sparkle;
    }

    vec4 clip = u_viewProj * vec4(p, 1.0);
    gl_Position = clip;
    float dist = max(1.2, clip.w);
    gl_PointSize = clamp((a_meta.z * u_viewportH) / dist, 2.0, 26.0) * (alpha > 0.01 ? 1.0 : 0.0);
    v_kind = kind;
    v_alpha = alpha;
    v_phase = u_time * 2.5 + seed * 12.0;
    v_seed = seed;
}
`;

const PARTICLE_FRAG_SRC = `#version 300 es
precision highp float;
in float v_kind;
in float v_alpha;
in float v_phase;
in float v_seed;
uniform float u_djMode;

layout(location = 0) out vec4 outColor;
layout(location = 1) out vec4 outBright;

void main() {
    if (v_alpha <= 0.01) discard;
    vec2 uv = gl_PointCoord * 2.0 - 1.0;

    if (v_kind < 0.5) {
        // Spinning cupped rose petal silhouette
        float c = cos(v_phase), s = sin(v_phase);
        vec2 ruv = vec2(uv.x * c - uv.y * s, uv.x * s + uv.y * c);
        float ell = (ruv.x * ruv.x) * 1.1 + (ruv.y * ruv.y) * 2.4;
        if (ell > 1.0) discard;
        float edge = smoothstep(1.0, 0.45, ell);
        vec3 col = mix(vec3(0.76, 0.06, 0.14), vec3(0.98, 0.45, 0.52), 0.35 + 0.35 * ruv.y);
        outColor = vec4(col, edge * v_alpha);
        outBright = vec4(0.0, 0.0, 0.0, edge * v_alpha);
    } else if (v_kind < 1.5) {
        // Soft circular glowing golden bokeh dust (transforms into vibrant club neon sparkles during DJ mode!)
        float d = dot(uv, uv);
        if (d > 1.0) discard;
        float glow = pow(1.0 - d, 2.0);
        vec3 warmCol = vec3(1.0, 0.88, 0.54);
        vec3 djPal = (v_seed < 0.25) ? vec3(0.05, 0.94, 1.0)
            : ((v_seed < 0.50) ? vec3(1.0, 0.14, 0.68)
            : ((v_seed < 0.75) ? vec3(0.66, 0.28, 1.0) : vec3(1.0, 0.82, 0.22)));
        vec3 col = mix(warmCol, djPal, u_djMode);
        float boost = mix(0.85, 1.05, u_djMode);
        outColor = vec4(col, glow * v_alpha * boost);
        outBright = vec4(col * mix(0.92, 1.45, u_djMode), glow * v_alpha * 0.95);
    } else if (v_kind < 2.5) {
        // Intense shimmering white-gold Cold Spark droplet
        float d = dot(uv, uv);
        if (d > 1.0) discard;
        float core = pow(1.0 - d, 1.5);
        vec3 col = mix(vec3(1.0, 0.72, 0.22), vec3(1.0, 0.98, 0.86), core);
        outColor = vec4(col, core * v_alpha);
        outBright = vec4(col * 1.35, core * v_alpha);
    } else {
        // Vibrant 3D Skyline Celebration Fireworks (Champagne Gold / Royal Ruby / Rose Pink)
        float d = dot(uv, uv);
        if (d > 1.0) discard;
        float core = pow(1.0 - d, 1.6);
        vec3 pal = (v_seed < 0.36) ? vec3(1.0, 0.84, 0.34) : ((v_seed < 0.70) ? vec3(1.0, 0.38, 0.52) : vec3(0.98, 0.78, 0.96));
        vec3 col = mix(pal, vec3(1.0, 0.99, 0.94), core * 0.65);
        outColor = vec4(col, core * v_alpha);
        outBright = vec4(col * 1.55, core * v_alpha);
    }
}
`;

// ==================== 1B-2. VIP NIGHTCLUB / SKY-BAR DJ VOLUMETRIC BEAMS, LASERS, NEON TUBES & DISCO BALL SHADER ====================
const DJ_CLUB_VERT_SRC = `#version 300 es
precision highp float;
layout(location = 0) in vec3 a_position;
layout(location = 1) in vec3 a_normal;
layout(location = 2) in vec2 a_uv;

uniform mat4 u_viewProj;
uniform mat4 u_model;

out vec3 v_worldPos;
out vec3 v_worldNormal;
out vec2 v_uv;

void main() {
    vec4 wp = u_model * vec4(a_position, 1.0);
    v_worldPos = wp.xyz;
    v_worldNormal = normalize(mat3(u_model) * a_normal);
    v_uv = a_uv;
    gl_Position = u_viewProj * wp;
}
`;

const DJ_CLUB_FRAG_SRC = `#version 300 es
precision highp float;
in vec3 v_worldPos;
in vec3 v_worldNormal;
in vec2 v_uv;

uniform vec3 u_cameraPos;
uniform vec3 u_color;
uniform vec3 u_color2;
uniform float u_opacity;
uniform float u_time;
uniform float u_phase;
uniform int u_style; // 0=Volumetric Searchlight Cone, 1=Concert Laser Ray, 2=Neon LED Wall/Ring Tube, 3=Crystal Disco Ball

layout(location = 0) out vec4 outColor;
layout(location = 1) out vec4 outBright;

void main() {
    vec3 N = normalize(v_worldNormal);
    vec3 V = normalize(u_cameraPos - v_worldPos);
    float ndv = abs(dot(N, V));

    if (u_style == 0) {
        // Soft atmospheric moving-head club searchlight beam cone (silky Fresnel edges, zero hard triangle seams!)
        float edgeFade = pow(clamp(ndv, 0.0, 1.0), 1.55);
        float nearFade = smoothstep(0.0, 0.08, v_uv.y);
        float farFade = pow(clamp(1.0 - v_uv.y, 0.0, 1.0), 1.50);
        float haze = 0.80 + 0.20 * sin(v_uv.y * 13.0 - u_time * 3.4 + u_phase + v_uv.x * 6.283);
        float core = pow(clamp(ndv, 0.0, 1.0), 3.4) * (1.0 - v_uv.y * 0.65);
        vec3 col = mix(u_color, u_color2, clamp(v_uv.y * 0.75, 0.0, 1.0)) + vec3(0.45) * core;
        float a = edgeFade * nearFade * farFade * haze * u_opacity;
        if (a <= 0.004) discard;
        outColor = vec4(col, a);
        outBright = vec4(col * 1.25, a);
    } else if (u_style == 1) {
        // Razor-sharp concert laser fan beam with glowing hot center
        float edge = pow(clamp(ndv, 0.0, 1.0), 1.15);
        float fade = smoothstep(0.0, 0.04, v_uv.y) * pow(clamp(1.0 - v_uv.y, 0.0, 1.0), 0.72);
        float shimmer = 0.84 + 0.16 * sin(v_uv.y * 28.0 - u_time * 12.0 + u_phase);
        vec3 col = mix(u_color, vec3(1.0, 0.99, 1.0), pow(clamp(ndv, 0.0, 1.0), 3.0) * 0.72);
        float a = edge * fade * shimmer * u_opacity;
        if (a <= 0.005) discard;
        outColor = vec4(col, a);
        outBright = vec4(col * 1.55, a);
    } else if (u_style == 2) {
        // Glowing VIP Sky-Bar Vertical Neon LED Wall Tube & Ceiling Halo Rings (beat-reactive gradient equalizer!)
        float beat = 0.72 + 0.28 * pow(0.5 + 0.5 * sin(u_time * 12.985 + u_phase), 2.0);
        float wave = 0.5 + 0.5 * sin(v_uv.y * 6.283 - u_time * 3.2 + u_phase);
        vec3 grad = mix(u_color, u_color2, wave);
        float eqMask = 0.42 + 0.58 * smoothstep(0.0, 0.25, 1.0 - abs(v_uv.y - (0.35 + 0.45 * beat)));
        float hotCore = pow(clamp(ndv, 0.0, 1.0), 1.8);
        vec3 col = mix(grad, vec3(1.0, 0.98, 1.0), hotCore * 0.52) * beat * (0.78 + 0.35 * eqMask);
        float a = (0.35 + 0.65 * pow(clamp(ndv, 0.0, 1.0), 0.7)) * u_opacity;
        outColor = vec4(col, a);
        outBright = vec4(col * 1.45, a);
    } else {
        // Sparkling 3D Faceted Crystal Mirror Disco Ball!
        vec2 cell = floor(vec2(v_uv.x * 26.0, v_uv.y * 14.0));
        vec2 frac = fract(vec2(v_uv.x * 26.0, v_uv.y * 14.0));
        float tileBorder = smoothstep(0.06, 0.14, frac.x) * smoothstep(0.06, 0.14, 1.0 - frac.x)
                         * smoothstep(0.06, 0.14, frac.y) * smoothstep(0.06, 0.14, 1.0 - frac.y);
        float h = fract(sin(dot(cell, vec2(127.1, 311.7))) * 43758.5453);
        float glint = pow(0.5 + 0.5 * sin(u_time * 7.5 + h * 42.0 + ndv * 8.0), 6.0);
        vec3 neonTile = mix(u_color, u_color2, fract(h * 3.7 + u_time * 0.25));
        vec3 base = mix(vec3(0.18, 0.20, 0.28), neonTile * 0.95, 0.55) * tileBorder;
        vec3 col = base + vec3(1.0, 0.98, 1.0) * glint * 2.1 * tileBorder;
        outColor = vec4(clamp(col, 0.0, 1.0), u_opacity);
        outBright = vec4(col * (0.55 + glint * 1.3), u_opacity);
    }
}
`;

// ==================== 1C. SELECTIVE HDR BLOOM BLUR & CINEMATIC COMPOSITE SHADERS ====================
const BLOOM_BLUR_FRAG_SRC = `#version 300 es
precision highp float;
in vec2 v_ndc;
uniform sampler2D u_tex;
uniform vec2 u_step;
out vec4 outColor;

void main() {
    vec2 uv = v_ndc * 0.5 + 0.5;
    vec3 sum = texture(u_tex, uv).rgb * 0.227027;
    sum += texture(u_tex, uv + u_step * 1.384615).rgb * 0.316216;
    sum += texture(u_tex, uv - u_step * 1.384615).rgb * 0.316216;
    sum += texture(u_tex, uv + u_step * 3.230769).rgb * 0.070270;
    sum += texture(u_tex, uv - u_step * 3.230769).rgb * 0.070270;
    outColor = vec4(sum, 1.0);
}
`;

const BLOOM_COMP_FRAG_SRC = `#version 300 es
precision highp float;
in vec2 v_ndc;
uniform sampler2D u_sceneTex;
uniform sampler2D u_bloomTex;
uniform float u_bloomStrength;
out vec4 outColor;

void main() {
    vec2 uv = v_ndc * 0.5 + 0.5;
    vec4 scene4 = texture(u_sceneTex, uv);
    vec3 bloom = texture(u_bloomTex, uv).rgb;
    float a = scene4.a;
    // Soft photographic vignette for 5-star cinema depth (preserves transparent alpha cutout for Right LED video!)
    vec2 vigUv = v_ndc;
    float vig = clamp(1.0 - 0.14 * dot(vigUv, vigUv), 0.78, 1.0);
    vec3 col = scene4.rgb * mix(1.0, vig, a) + bloom * u_bloomStrength * mix(0.28, vig, a);
    outColor = vec4(clamp(col, 0.0, 1.0), a);
}
`;

// ==================== 2. DIRECTIONAL SHADOW DEPTH SHADER ====================
const SHADOW_VERT_SRC = `#version 300 es
precision highp float;
layout(location = 0) in vec3 a_position;
layout(location = 3) in vec4 a_joints;
layout(location = 4) in vec4 a_weights;
layout(location = 6) in vec4 a_instanceRow0;
layout(location = 7) in vec4 a_instanceRow1;
layout(location = 8) in vec4 a_instanceRow2;

uniform mat4 u_lightViewProj;
uniform mat4 u_model;
uniform int u_isSkinned; // 0: lưới thường, 1: có xương, 2: nhiều bản giống nhau
uniform mat4 u_jointMats[72];

void main() {
    vec4 wp;
    if (u_isSkinned == 1) {
        mat4 skinMat =
            a_weights.x * u_jointMats[int(a_joints.x)] +
            a_weights.y * u_jointMats[int(a_joints.y)] +
            a_weights.z * u_jointMats[int(a_joints.z)] +
            a_weights.w * u_jointMats[int(a_joints.w)];
        wp = skinMat * vec4(a_position, 1.0);
    } else if (u_isSkinned == 2) {
        vec4 local = vec4(a_position, 1.0);
        wp = vec4(dot(a_instanceRow0, local), dot(a_instanceRow1, local), dot(a_instanceRow2, local), 1.0);
    } else {
        wp = u_model * vec4(a_position, 1.0);
    }
    gl_Position = u_lightViewProj * wp;
}
`;

const SHADOW_FRAG_SRC = `#version 300 es
precision highp float;
void main() {}
`;

// ==================== 3. MAIN COOK-TORRANCE GGX PBR + NORMAL MAP + SHADOW SHADER ====================
const PBR_VERT_SRC = `#version 300 es
precision highp float;

layout(location = 0) in vec3 a_position;
layout(location = 1) in vec3 a_normal;
layout(location = 2) in vec2 a_uv;
layout(location = 3) in vec4 a_joints;
layout(location = 4) in vec4 a_weights;
layout(location = 5) in vec3 a_mouthOpen; // bằng 0 với lưới không có morph
layout(location = 6) in vec4 a_instanceRow0; // ba hàng ma trận vị trí của từng bản
layout(location = 7) in vec4 a_instanceRow1;
layout(location = 8) in vec4 a_instanceRow2;

uniform float u_mouth;
uniform mat4 u_viewProj;
uniform mat4 u_lightViewProj;
uniform mat4 u_model;
uniform mat3 u_normalMat;
uniform int u_isSkinned; // 0: lưới thường, 1: có xương, 2: nhiều bản giống nhau
uniform mat4 u_jointMats[72];

out vec3 v_worldPos;
out vec3 v_normal;
out vec2 v_uv;
out vec4 v_lightSpacePos;

// Hai bản shader dùng chung phần đỉnh phải ra đúng cùng một độ sâu.
invariant gl_Position;

void main() {
    vec4 worldPos;
    vec3 position = a_position + a_mouthOpen * u_mouth;
    if (u_isSkinned == 1) {
        mat4 skinMat =
            a_weights.x * u_jointMats[int(a_joints.x)] +
            a_weights.y * u_jointMats[int(a_joints.y)] +
            a_weights.z * u_jointMats[int(a_joints.z)] +
            a_weights.w * u_jointMats[int(a_joints.w)];
        worldPos = skinMat * vec4(position, 1.0);
        v_normal = normalize(mat3(skinMat) * a_normal);
    } else if (u_isSkinned == 2) {
        vec4 local = vec4(position, 1.0);
        worldPos = vec4(dot(a_instanceRow0, local), dot(a_instanceRow1, local), dot(a_instanceRow2, local), 1.0);
        v_normal = normalize(vec3(dot(a_instanceRow0.xyz, a_normal), dot(a_instanceRow1.xyz, a_normal), dot(a_instanceRow2.xyz, a_normal)));
    } else {
        worldPos = u_model * vec4(position, 1.0);
        v_normal = normalize(u_normalMat * a_normal);
    }
    v_worldPos = worldPos.xyz;
    v_uv = a_uv;
    v_lightSpacePos = u_lightViewProj * worldPos;
    gl_Position = u_viewProj * worldPos;
}
`;

/**
 * Hai bản từ cùng một mã nguồn, cho ra cùng màu:
 * - FULL: đủ mọi trường hợp (cắt nền, cửa sổ video, đèn DJ, thảm phản chiếu).
 * - Bản gọn cho vật đục: không có `discard` nên GPU điện thoại tự bỏ được phần bị vật khác che.
 */
const pbrFragment = (full) => `#version 300 es
${full ? '#define FULL' : ''}
precision highp float;

in vec3 v_worldPos;
in vec3 v_normal;
in vec2 v_uv;
in vec4 v_lightSpacePos;

uniform vec4 u_baseColorFactor;
uniform vec3 u_emissiveFactor;
uniform float u_metallic;
uniform float u_roughness;
uniform float u_normalScale;
uniform float u_alphaCutoff;
uniform int u_alphaMode; // 0=OPAQUE, 1=MASK, 2=BLEND

uniform int u_hasBaseTex;
uniform int u_hasEmissiveTex;
uniform int u_hasNormalTex;
uniform int u_hasMrTex;
uniform int u_hasShadowMap;
uniform int u_isMirrorFloor;
uniform int u_hasReflTex;
uniform float u_clipPlaneY;
uniform mat4 u_reflViewProj;

uniform sampler2D u_baseTex;
uniform sampler2D u_emissiveTex;
uniform sampler2D u_normalTex;
uniform sampler2D u_mrTex;
uniform sampler2D u_shadowMap;
uniform sampler2D u_reflTex;

uniform vec3 u_cameraPos;
uniform vec3 u_ambientColor;
uniform vec3 u_skyZenith;
uniform vec3 u_skyHorizon;
uniform vec3 u_fogColor;
uniform float u_fogDensity;
uniform vec3 u_sunDir;
uniform vec3 u_sunColor;
uniform float u_chandelierBoost;
uniform float u_emissiveScale;
uniform int u_punchHole;
uniform float u_djMode;
uniform float u_time;

layout(location = 0) out vec4 outColor;
layout(location = 1) out vec4 outBright;

const float PI = 3.14159265359;

// Screen-space cotangent frame for normal mapping without tangent vertex attribute
vec3 perturbNormal(vec3 N, vec3 pos, vec2 uv) {
    if (u_hasNormalTex == 0) return N;
    vec3 mapN = texture(u_normalTex, uv).xyz * 2.0 - 1.0;
    mapN.xy *= u_normalScale;
    vec3 dp1 = dFdx(pos);
    vec3 dp2 = dFdy(pos);
    vec2 duv1 = dFdx(uv);
    vec2 duv2 = dFdy(uv);
    vec3 dp2perp = cross(dp2, N);
    vec3 dp1perp = cross(N, dp1);
    vec3 T = dp2perp * duv1.x + dp1perp * duv2.x;
    vec3 B = dp2perp * duv1.y + dp1perp * duv2.y;
    float invmax = inversesqrt(max(dot(T, T), dot(B, B)) + 1e-8);
    mat3 TBN = mat3(T * invmax, B * invmax, N);
    return normalize(TBN * mapN);
}

vec3 fresnelSchlick(float cosTheta, vec3 F0) {
    float x = clamp(1.0 - cosTheta, 0.0, 1.0);
    float x2 = x * x;
    return F0 + (1.0 - F0) * (x2 * x2 * x);
}

// Các đại lượng chỉ phụ thuộc bề mặt, tính một lần rồi dùng cho mọi nguồn sáng.
struct Surface {
    vec3 N;
    vec3 V;
    vec3 F0;
    vec3 diffuse; // albedo * (1 - metallic) / PI
    float ndv;
    float a2;
    float k;
    float gv;
};

Surface makeSurface(vec3 N, vec3 V, vec3 albedo, float metallic, float rough, vec3 F0) {
    Surface s;
    s.N = N;
    s.V = V;
    s.F0 = F0;
    s.diffuse = albedo * ((1.0 - metallic) / PI);
    s.ndv = max(dot(N, V), 0.0);
    float a = rough * rough;
    s.a2 = a * a;
    float r = rough + 1.0;
    s.k = (r * r) / 8.0;
    s.gv = s.ndv / (s.ndv * (1.0 - s.k) + s.k + 1e-6);
    return s;
}

// Cook-Torrance GGX + Smith + Schlick
vec3 evalPBR(Surface s, vec3 L, vec3 radiance) {
    float ndl = max(dot(s.N, L), 0.0);
    if (ndl <= 0.0) return vec3(0.0);
    vec3 H = normalize(s.V + L);
    float ndh = max(dot(s.N, H), 0.0);
    float d = ndh * ndh * (s.a2 - 1.0) + 1.0;
    float D = s.a2 / (PI * d * d + 1e-6);
    float G = s.gv * (ndl / (ndl * (1.0 - s.k) + s.k + 1e-6));
    vec3 F = fresnelSchlick(max(dot(H, s.V), 0.0), s.F0);
    vec3 spec = F * (D * G / (4.0 * s.ndv * ndl + 1e-4));
    return ((vec3(1.0) - F) * s.diffuse + spec) * radiance * ndl;
}

const vec3 POINT_LIGHTS[10] = vec3[10](
    vec3(0.0, 4.10, 9.2),    // South Hall Chandelier
    vec3(0.0, 4.05, -0.4),   // Center Lotus Dome Chandelier
    vec3(0.0, 3.35, -6.8),   // Stage Front-3/4 Royal Couple Hero Spotlight (Rembrandt portrait angle!)
    vec3(0.0, 3.80, 16.5),   // Dragon-Phoenix Gate Front Illumination
    vec3(-5.4, 3.85, 17.5),  // Sheltered Foyer QR Reception
    vec3(5.4, 3.85, 17.5),   // Sheltered Foyer Photobooth
    vec3(0.0, 5.20, 26.5),   // Central Wedding Plaza Gate & Bridal Car Wash
    vec3(-6.2, 3.85, 3.2),   // West Banquet Wing & Cream Wall Sconce Fill
    vec3(6.2, 3.85, 3.2),    // East Banquet Wing & Cream Wall Sconce Fill
    vec3(0.0, 4.15, -9.8)    // Stage Back Wings & Marble Platform Warm Wash
);

float computeShadow(vec4 lightPos, float ndl) {
    if (u_hasShadowMap == 0) return 1.0;
    vec3 proj = lightPos.xyz / lightPos.w;
    proj = proj * 0.5 + 0.5;
    if (proj.x < 0.01 || proj.x > 0.99 || proj.y < 0.01 || proj.y > 0.99 || proj.z > 0.999) {
        return 1.0;
    }
    float bias = max(0.0014, 0.0038 * (1.0 - ndl));
    vec2 texel = vec2(1.0 / 2048.0);
    float vis = 0.0;
    for (int x = -1; x <= 1; x++) {
        for (int y = -1; y <= 1; y++) {
            float d = texture(u_shadowMap, proj.xy + vec2(x, y) * texel * 1.4).r;
            vis += (proj.z - bias <= d) ? 1.0 : 0.0;
        }
    }
    return mix(0.26, 1.0, vis / 9.0);
}

// Analytical City & Chandelier Environment Reflection IBL
vec3 sampleEnvIBL(vec3 R, float rough) {
    float up = clamp(R.y * 0.5 + 0.5, 0.0, 1.0);
    vec3 skyEnv = mix(u_skyHorizon * 0.65, u_skyZenith, pow(up, 0.65));
    // Warm golden chandelier / city lights bounce band around horizon
    float band = exp(-abs(R.y - 0.06) * mix(10.0, 2.5, rough));
    vec3 warmBounce = vec3(1.0, 0.85, 0.58) * band * (0.35 + 0.55 * u_chandelierBoost);
    // Ground bounce
    vec3 groundCol = vec3(0.08, 0.06, 0.07) * (1.0 - up);
    return mix(groundCol, skyEnv, smoothstep(0.38, 0.62, up)) + warmBounce;
}

void main() {
#ifdef FULL
    if (u_clipPlaneY > -50.0 && v_worldPos.y < u_clipPlaneY) {
        discard;
    }
    if (u_punchHole == 1) {
        // Hardware depth-tested transparent window so Right LED YouTube video renders STRICTLY BEHIND all 3D characters & props!
        outColor = vec4(0.0, 0.0, 0.0, 0.0);
        outBright = vec4(0.0, 0.0, 0.0, 0.0);
        return;
    }
#endif
    vec4 baseSample = (u_hasBaseTex == 1) ? texture(u_baseTex, v_uv) : vec4(1.0);
    // Proper sRGB -> Linear conversion for accurate rich royal crimson & realistic tones!
    vec3 texLin = pow(max(baseSample.rgb, vec3(0.0)), vec3(2.2));
    vec3 albedo = texLin * u_baseColorFactor.rgb;
    float alpha = baseSample.a * u_baseColorFactor.a;

#ifdef FULL
    if (u_alphaMode == 1 && alpha < u_alphaCutoff) {
        discard;
    }
    if (u_alphaMode == 2 && alpha < 0.01) {
        discard;
    }
#endif

    float metallic = u_metallic;
    float rough = clamp(u_roughness, 0.06, 0.98);
    if (u_hasMrTex == 1) {
        vec4 mr = texture(u_mrTex, v_uv);
        rough = clamp(rough * mr.g, 0.06, 0.98);
        metallic = clamp(metallic * mr.b, 0.0, 1.0);
    }

    vec3 N = normalize(v_normal);
    if (!gl_FrontFacing) N = -N;
    N = perturbNormal(N, v_worldPos, v_uv);
    vec3 V = normalize(u_cameraPos - v_worldPos);

    vec3 F0 = mix(vec3(0.04), albedo, metallic);

    // For the Mirror Runway, dampen point-light hot-spot oval glare and let Real-Time Planar Reflection shine!
#ifdef FULL
    float roughEff = (u_isMirrorFloor == 1) ? max(rough, 0.52) : rough;
#else
    float roughEff = rough;
#endif
    Surface surface = makeSurface(N, V, albedo, metallic, roughEff, F0);

    // Smooth indoor Grand Ballroom mask (separates luminous 5-star Cream-Gold Wedding Hall from outdoor night sky!)
    float inHall = smoothstep(14.5, 11.8, v_worldPos.z)
        * smoothstep(10.6, 9.1, abs(v_worldPos.x));
#ifdef FULL
    float djInHall = u_djMode * inHall;
#else
    const float djInHall = 0.0;
#endif
    // Keep the wedding hall luminous, warm-champagne & colorful even during DJ Party (never crush walls to black, yet let bar lights pop!)
    float houseDim = mix(1.0, 0.42, djInHall);

    // 1. Directional Sun / Moon Light with PCF Soft Shadows
    vec3 L_sun = normalize(u_sunDir);
    float ndlSun = max(dot(N, L_sun), 0.0);
    vec3 Lo = vec3(0.0);
    if (ndlSun > 0.0) {
        float shadow = computeShadow(v_lightSpacePos, ndlSun);
        Lo = evalPBR(surface, L_sun, u_sunColor * (2.10 * shadow * mix(1.0, 0.45, djInHall)));
    }

    // 2. 10 Warm Wedding Chandelier, Wall-Sconce, Dragon-Phoenix Gate, Foyer & Plaza Point Lights (glTF Y-up: X, Y=up, Z=-blenderY)
    vec3 warmCol = vec3(1.0, 0.87, 0.66);
    for (int i = 0; i < 10; i++) {
        vec3 toL = POINT_LIGHTS[i] - v_worldPos;
        float dist = length(toL);
        if (dist > 34.0) continue;
        vec3 pL = toL / max(dist, 0.001);
        float atten = 1.0 / (1.0 + 0.062 * dist + 0.0135 * dist * dist);
        float boost = (i == 3 || i == 6) ? (u_chandelierBoost * 1.40) : (u_chandelierBoost * 1.06 * houseDim);
        Lo += evalPBR(surface, pL, warmCol * (2.65 * boost * atten));
    }

    // 2B. VIP NIGHTCLUB / BAR DJ LIGHTING (124 BPM Beat-Synced Moving Spotlights, Neon Wall Wash & Mirror Disco Ball!)
    vec3 discoSparkleEmissive = vec3(0.0);
#ifdef FULL
    if (djInHall > 0.01) {
        float beatPhase = u_time * 12.985; // 124 BPM rhythmic pulse
        float beatKick = pow(0.5 + 0.5 * sin(beatPhase), 4.0);
        float slowHue = u_time * 0.55;

        // 4 Sweeping Moving-Head Club Spotlights projecting vivid colored pools across floor, avatars, tables & walls!
        vec3 spotPos[4];
        spotPos[0] = vec3(-5.0, 4.65, -9.2);
        spotPos[1] = vec3( 5.0, 4.65, -9.2);
        spotPos[2] = vec3(-5.2, 4.72,  1.2);
        spotPos[3] = vec3( 5.2, 4.72,  1.2);

        vec3 spotTarget[4];
        spotTarget[0] = vec3(sin(u_time * 1.35) * 5.2, 0.0, -3.5 + cos(u_time * 0.92) * 5.5);
        spotTarget[1] = vec3(-sin(u_time * 1.28 + 1.1) * 5.2, 0.0, -3.0 + sin(u_time * 0.88) * 5.5);
        spotTarget[2] = vec3(cos(u_time * 1.18) * 5.6, 0.0, 3.8 + sin(u_time * 1.05) * 5.2);
        spotTarget[3] = vec3(-cos(u_time * 1.24 + 0.8) * 5.6, 0.0, 4.2 - sin(u_time * 0.96) * 5.2);

        vec3 spotCol[4];
        spotCol[0] = mix(vec3(0.04, 0.88, 1.0), vec3(0.22, 0.36, 1.0), 0.5 + 0.5 * sin(slowHue));
        spotCol[1] = mix(vec3(1.0, 0.10, 0.62), vec3(1.0, 0.24, 0.38), 0.5 + 0.5 * cos(slowHue * 1.1));
        spotCol[2] = mix(vec3(0.68, 0.16, 1.0), vec3(0.18, 0.92, 0.96), 0.5 + 0.5 * sin(slowHue + 2.1));
        spotCol[3] = mix(vec3(1.0, 0.72, 0.12), vec3(0.08, 0.98, 0.68), 0.5 + 0.5 * cos(slowHue + 1.4));

        for (int s = 0; s < 4; s++) {
            vec3 toSpot = spotPos[s] - v_worldPos;
            float sDist = length(toSpot);
            if (sDist > 26.0) continue;
            vec3 Lsp = toSpot / max(sDist, 0.001);
            vec3 sDir = normalize(spotTarget[s] - spotPos[s]);
            float cosAng = dot(-Lsp, sDir);
            float cone = smoothstep(0.62, 0.955, cosAng);
            if (cone > 0.005) {
                float sAtten = 1.0 / (1.0 + 0.036 * sDist + 0.0065 * sDist * sDist);
                float spPulse = 1.0 + 0.38 * beatKick;
                Lo += evalPBR(surface, Lsp, spotCol[s] * (6.2 * cone * sAtten * spPulse * djInHall));
            }
        }

        // Pulsing Neon DJ Booth Front Wash + Strobe Accent Drop every 8 bars!
        vec3 djPos = vec3(0.0, 1.65, -9.2);
        vec3 toDj = djPos - v_worldPos;
        float dDj = length(toDj);
        if (dDj < 20.0) {
            vec3 lDj = toDj / max(dDj, 0.001);
            float djAtten = 1.0 / (1.0 + 0.06 * dDj + 0.015 * dDj * dDj);
            vec3 djCol = mix(vec3(0.05, 0.92, 1.0), vec3(1.0, 0.14, 0.74), 0.5 + 0.5 * sin(u_time * 1.8));
            float barDrop = smoothstep(0.955, 1.0, sin(u_time * 1.623)) * 0.95;
            vec3 djRad = (djCol * (4.6 + 3.2 * beatKick) + vec3(0.85, 0.95, 1.0) * (barDrop * 5.2)) * djAtten * djInHall;
            Lo += evalPBR(surface, lDj, djRad);
        }

        // Vivid Left & Right Side-Wall Neon Uplight Wash (lights up the dark marquee side walls like a real luxury bar!)
        float wallProximity = smoothstep(5.4, 9.15, abs(v_worldPos.x));
        if (wallProximity > 0.01) {
            float colIdx = floor((v_worldPos.z + 10.0) / 3.6);
            float zLocal = fract((v_worldPos.z + 10.0) / 3.6) - 0.5;
            float colFan = exp(-zLocal * zLocal * 13.5) * smoothstep(4.9, 0.5, v_worldPos.y);
            float hShift = colIdx * 1.35 + u_time * 0.95 + (v_worldPos.x > 0.0 ? 2.1 : 0.0);
            vec3 wallNeon = vec3(
                0.55 + 0.45 * sin(hShift),
                0.28 + 0.62 * sin(hShift + 2.094),
                0.65 + 0.35 * sin(hShift + 4.188)
            );
            float wallPulse = 0.75 + 0.45 * beatKick;
            Lo += wallNeon * (wallProximity * colFan * wallPulse * 0.95 * djInHall) * (albedo + vec3(0.06));
        }

        // Rotating Crystal Mirror Disco Ball Sparkle Caustics dancing across the floor, tables, stage & walls!
        vec3 fromBall = v_worldPos - vec3(0.0, 4.25, -1.6);
        float bDist = length(fromBall);
        if (bDist > 0.6 && bDist < 17.0) {
            vec3 bDir = fromBall / bDist;
            float az = atan(bDir.z, bDir.x) + u_time * 0.42;
            float el = asin(clamp(bDir.y, -1.0, 1.0));
            vec2 grid = vec2(az * 14.0, el * 14.0);
            vec2 id = floor(grid);
            vec2 f = fract(grid) - 0.5;
            float rnd = fract(sin(dot(id, vec2(127.1, 311.7))) * 43758.5453);
            vec2 jitter = (vec2(rnd, fract(rnd * 17.3)) - 0.5) * 0.42;
            float spot = smoothstep(0.105, 0.022, length(f - jitter));
            float activeDot = step(0.56, rnd);
            vec3 dotCol = (rnd < 0.70) ? vec3(0.15, 0.95, 1.0)
                : ((rnd < 0.81) ? vec3(1.0, 0.22, 0.76)
                : ((rnd < 0.91) ? vec3(0.75, 0.38, 1.0) : vec3(1.0, 0.94, 0.76)));
            float bAtten = smoothstep(17.0, 3.2, bDist) * (0.35 + 0.65 * max(dot(N, -bDir), 0.0));
            discoSparkleEmissive = dotCol * (spot * activeDot * bAtten * (0.44 + 0.32 * beatKick) * djInHall);
        }
    }
#endif

    // 3. Hemisphere Diffuse IBL + Specular Environment Reflection (Balanced Champagne-Gold Ballroom Bounce — zero overexposure!)
    float hemi = 0.5 + 0.5 * N.y;
    vec3 palaceWarmAmbient = max(u_ambientColor, vec3(0.30, 0.24, 0.18));
    vec3 baseIndoorAmbient = mix(u_ambientColor, palaceWarmAmbient, inHall);
    vec3 clubAmbientTint = mix(baseIndoorAmbient, vec3(0.24, 0.16, 0.30), djInHall * 0.52);
    // Warm ceiling bounce lifts downward-facing cream silk canopy while keeping crisp shadows on tables & chairs!
    vec3 diffuseEnv = mix(clubAmbientTint * 0.82, clubAmbientTint * 1.06, hemi);
    vec3 F_ibl = fresnelSchlick(surface.ndv, F0);
    vec3 kD_ibl = (vec3(1.0) - F_ibl) * (1.0 - metallic);
    vec3 R = reflect(-V, N);
    vec3 envSpec = mix(sampleEnvIBL(R, roughEff), vec3(0.95, 0.82, 0.62) * (0.36 + 0.22 * hemi), inHall * 0.46) * F_ibl * mix(1.05, 0.20, roughEff);
    vec3 ambient = kD_ibl * albedo * diffuseEnv + envSpec;

    vec3 color = ambient + Lo + discoSparkleEmissive;

    // 3B. Real-Time Planar Mirror Reflection on the Glossy Royal Runway (White Palace 5-Star Mirror Floor!)
#ifdef FULL
    if (u_isMirrorFloor == 1 && u_hasReflTex == 1) {
        vec4 rClip = u_reflViewProj * vec4(v_worldPos, 1.0);
        if (rClip.w > 0.01) {
            vec2 rUv = (rClip.xy / rClip.w) * 0.5 + 0.5;
            if (rUv.x > 0.005 && rUv.x < 0.995 && rUv.y > 0.005 && rUv.y < 0.995) {
                vec3 reflSrgb = texture(u_reflTex, rUv).rgb;
                vec3 reflLin = pow(max(reflSrgb, vec3(0.0)), vec3(2.2));
                float ndv = clamp(dot(N, V), 0.0, 1.0);
                float fres = clamp(0.20 + 0.44 * pow(1.0 - ndv, 2.5), 0.20, 0.62);
                // Keep deep royal ruby lacquer depth while gleaming crisp upside-down reflections of Chandeliers, Arch & Couple!
                float reflLum = clamp(dot(reflLin, vec3(0.299, 0.587, 0.114)), 0.0, 1.2);
                vec3 mirrorTint = mix(vec3(0.58, 0.14, 0.18), vec3(1.05, 0.88, 0.84), smoothstep(0.15, 0.95, reflLum));
                color = mix(color * 0.78, reflLin * mirrorTint, fres);
            }
        }
    }
#endif

    // 4. Emissive Contribution (LED Screens, City Skyscraper Windows, Street Lamps, Chandelier Flames, Starlight, Sparks)
    vec3 emSample = (u_hasEmissiveTex == 1) ? pow(max(texture(u_emissiveTex, v_uv).rgb, vec3(0.0)), vec3(2.2)) : vec3(1.0);
    vec3 emHdr = emSample * u_emissiveFactor * u_emissiveScale;
    color += emHdr;

    // 5. Atmospheric Distance Fog (Seamless outdoor City Horizon; keep interior Wedding Palace crystal-clear!)
    float camDist = length(u_cameraPos - v_worldPos);
    float fogFactor = clamp(1.0 - exp(-pow(camDist * u_fogDensity, 2.0)), 0.0, 0.88) * mix(1.0, 0.16, inHall);
    color = mix(color, u_fogColor, fogFactor);

    // 5B. Selective HDR Bloom Extraction (Crisp glow on Chandeliers, Fairy Lights, Cold Sparks & Lasers without washing out white linen!)
    vec3 bloomHdr = max(color - vec3(1.42), vec3(0.0)) + max(emHdr - vec3(1.05), vec3(0.0)) * 0.50;
    bloomHdr *= (1.0 - fogFactor * 0.65);
    vec3 bloomOut = bloomHdr / (bloomHdr + vec3(1.55));

    // 6. ACES Filmic Tone Mapping & sRGB Output Encoding
    vec3 a = color * (2.51 * color + 0.03);
    vec3 b = color * (2.43 * color + 0.59) + 0.14;
    color = clamp(a / b, 0.0, 1.0);
    color = pow(color, vec3(1.0 / 2.2));

#ifdef FULL
    float outA = (u_alphaMode == 2) ? alpha : 1.0;
#else
    const float outA = 1.0;
#endif
    outColor = vec4(color, outA);
    outBright = vec4(bloomOut * outA, outA);
}
`;
const PBR_FULL_FRAG_SRC = pbrFragment(true);
const PBR_OPAQUE_FRAG_SRC = pbrFragment(false);

// ==================== MATRIX MATH HELPERS (Column-Major Float32Array) ====================
function mat4Identity() {
    const m = new Float32Array(16);
    m[0] = 1; m[5] = 1; m[10] = 1; m[15] = 1;
    return m;
}

function mat4Multiply(out, a, b) {
    const a00 = a[0], a01 = a[1], a02 = a[2], a03 = a[3];
    const a10 = a[4], a11 = a[5], a12 = a[6], a13 = a[7];
    const a20 = a[8], a21 = a[9], a22 = a[10], a23 = a[11];
    const a30 = a[12], a31 = a[13], a32 = a[14], a33 = a[15];
    for (let i = 0; i < 4; i++) {
        const b0 = b[i * 4], b1 = b[i * 4 + 1], b2 = b[i * 4 + 2], b3 = b[i * 4 + 3];
        out[i * 4]     = b0 * a00 + b1 * a10 + b2 * a20 + b3 * a30;
        out[i * 4 + 1] = b0 * a01 + b1 * a11 + b2 * a21 + b3 * a31;
        out[i * 4 + 2] = b0 * a02 + b1 * a12 + b2 * a22 + b3 * a32;
        out[i * 4 + 3] = b0 * a03 + b1 * a13 + b2 * a23 + b3 * a33;
    }
    return out;
}

function mat4Invert(out, a) {
    const a00 = a[0], a01 = a[1], a02 = a[2], a03 = a[3];
    const a10 = a[4], a11 = a[5], a12 = a[6], a13 = a[7];
    const a20 = a[8], a21 = a[9], a22 = a[10], a23 = a[11];
    const a30 = a[12], a31 = a[13], a32 = a[14], a33 = a[15];
    const b00 = a00 * a11 - a01 * a10, b01 = a00 * a12 - a02 * a10, b02 = a00 * a13 - a03 * a10;
    const b03 = a01 * a12 - a02 * a11, b04 = a01 * a13 - a03 * a11, b05 = a02 * a13 - a03 * a12;
    const b06 = a20 * a31 - a21 * a30, b07 = a20 * a32 - a22 * a30, b08 = a20 * a33 - a23 * a30;
    const b09 = a21 * a32 - a22 * a31, b10 = a21 * a33 - a23 * a31, b11 = a22 * a33 - a23 * a32;
    let det = b00 * b11 - b01 * b10 + b02 * b09 + b03 * b08 - b04 * b07 + b05 * b06;
    if (!det) return out;
    det = 1.0 / det;
    out[0] = (a11 * b11 - a12 * b10 + a13 * b09) * det;
    out[1] = (a02 * b10 - a01 * b11 - a03 * b09) * det;
    out[2] = (a31 * b05 - a32 * b04 + a33 * b03) * det;
    out[3] = (a22 * b04 - a21 * b05 - a23 * b03) * det;
    out[4] = (a12 * b08 - a10 * b11 - a13 * b07) * det;
    out[5] = (a00 * b11 - a02 * b08 + a03 * b07) * det;
    out[6] = (a32 * b02 - a30 * b05 - a33 * b01) * det;
    out[7] = (a20 * b05 - a22 * b02 + a23 * b01) * det;
    out[8] = (a10 * b10 - a11 * b08 + a13 * b06) * det;
    out[9] = (a01 * b08 - a00 * b10 - a03 * b06) * det;
    out[10] = (a30 * b04 - a31 * b02 + a33 * b00) * det;
    out[11] = (a21 * b02 - a20 * b04 - a23 * b00) * det;
    out[12] = (a11 * b07 - a10 * b09 - a12 * b06) * det;
    out[13] = (a00 * b09 - a01 * b07 + a02 * b06) * det;
    out[14] = (a31 * b01 - a30 * b03 - a32 * b00) * det;
    out[15] = (a20 * b03 - a21 * b01 + a22 * b00) * det;
    return out;
}

function mat4FromTRS(out, t, q, s) {
    const x = q[0], y = q[1], z = q[2], w = q[3];
    const x2 = x + x, y2 = y + y, z2 = z + z;
    const xx = x * x2, xy = x * y2, xz = x * z2;
    const yy = y * y2, yz = y * z2, zz = z * z2;
    const wx = w * x2, wy = w * y2, wz = w * z2;
    const sx = s[0], sy = s[1], sz = s[2];
    out[0] = (1 - (yy + zz)) * sx; out[1] = (xy + wz) * sx; out[2] = (xz - wy) * sx; out[3] = 0;
    out[4] = (xy - wz) * sy; out[5] = (1 - (xx + zz)) * sy; out[6] = (yz + wx) * sy; out[7] = 0;
    out[8] = (xz + wy) * sz; out[9] = (yz - wx) * sz; out[10] = (1 - (xx + yy)) * sz; out[11] = 0;
    out[12] = t[0]; out[13] = t[1]; out[14] = t[2]; out[15] = 1;
    return out;
}

function quatNlerp(out, a0, a1, a2, a3, b0, b1, b2, b3, t) {
    const dot = a0 * b0 + a1 * b1 + a2 * b2 + a3 * b3;
    const s = dot < 0 ? -1 : 1;
    const u = 1 - t;
    const qx = a0 * u + b0 * s * t;
    const qy = a1 * u + b1 * s * t;
    const qz = a2 * u + b2 * s * t;
    const qw = a3 * u + b3 * s * t;
    const inv = 1 / (Math.hypot(qx, qy, qz, qw) || 1);
    out[0] = qx * inv; out[1] = qy * inv; out[2] = qz * inv; out[3] = qw * inv;
}

function quatCatmullRom(out, vals, i0, i1, i2, i3, t) {
    const o0 = i0 * 4, o1 = i1 * 4, o2 = i2 * 4, o3 = i3 * 4;
    const x1 = vals[o1], y1 = vals[o1 + 1], z1 = vals[o1 + 2], w1 = vals[o1 + 3];
    // Align all neighboring quaternions into the same hemisphere for 0 sign-flip artifacts
    const s0 = (vals[o0] * x1 + vals[o0 + 1] * y1 + vals[o0 + 2] * z1 + vals[o0 + 3] * w1) < 0 ? -1 : 1;
    const s2 = (vals[o2] * x1 + vals[o2 + 1] * y1 + vals[o2 + 2] * z1 + vals[o2 + 3] * w1) < 0 ? -1 : 1;
    const x0 = vals[o0] * s0, y0 = vals[o0 + 1] * s0, z0 = vals[o0 + 2] * s0, w0 = vals[o0 + 3] * s0;
    const x2 = vals[o2] * s2, y2 = vals[o2 + 1] * s2, z2 = vals[o2 + 2] * s2, w2 = vals[o2 + 3] * s2;
    const s3 = (vals[o3] * x2 + vals[o3 + 1] * y2 + vals[o3 + 2] * z2 + vals[o3 + 3] * w2) < 0 ? -1 : 1;
    const x3 = vals[o3] * s3, y3 = vals[o3 + 1] * s3, z3 = vals[o3 + 2] * s3, w3 = vals[o3 + 3] * s3;

    const t2 = t * t;
    const t3 = t2 * t;
    const c0 = -0.5 * t + t2 - 0.5 * t3;
    const c1 = 1.0 - 2.5 * t2 + 1.5 * t3;
    const c2 = 0.5 * t + 2.0 * t2 - 1.5 * t3;
    const c3 = -0.5 * t2 + 0.5 * t3;

    const rx = c0 * x0 + c1 * x1 + c2 * x2 + c3 * x3;
    const ry = c0 * y0 + c1 * y1 + c2 * y2 + c3 * y3;
    const rz = c0 * z0 + c1 * z1 + c2 * z2 + c3 * z3;
    const rw = c0 * w0 + c1 * w1 + c2 * w2 + c3 * w3;
    const inv = 1 / (Math.hypot(rx, ry, rz, rw) || 1);
    out[0] = rx * inv; out[1] = ry * inv; out[2] = rz * inv; out[3] = rw * inv;
}

function scalarCatmullRom(v0, v1, v2, v3, t) {
    const t2 = t * t;
    const t3 = t2 * t;
    return 0.5 * (
        (2 * v1)
        + (-v0 + v2) * t
        + (2 * v0 - 5 * v1 + 4 * v2 - v3) * t2
        + (-v0 + 3 * v1 - 3 * v2 + v3) * t3
    );
}

function quatPostAxisAngle(q, ax, ay, az, rad) {
    if (Math.abs(rad) < 1e-4) return;
    const half = rad * 0.5;
    const s = Math.sin(half), c = Math.cos(half);
    const bx = ax * s, by = ay * s, bz = az * s, bw = c;
    const a0 = q[0], a1 = q[1], a2 = q[2], a3 = q[3];
    const rx = a3 * bx + a0 * bw + a1 * bz - a2 * by;
    const ry = a3 * by - a0 * bz + a1 * bw + a2 * bx;
    const rz = a3 * bz + a0 * by - a1 * bx + a2 * bw;
    const rw = a3 * bw - a0 * bx - a1 * by - a2 * bz;
    const inv = 1 / (Math.hypot(rx, ry, rz, rw) || 1);
    q[0] = rx * inv; q[1] = ry * inv; q[2] = rz * inv; q[3] = rw * inv;
}

function wrapAngleDiff(target, current) {
    let d = target - current;
    while (d > Math.PI) d -= Math.PI * 2;
    while (d < -Math.PI) d += Math.PI * 2;
    return d;
}

function smoothstep01(x) {
    const t = Math.max(0, Math.min(1, x));
    return t * t * (3 - 2 * t);
}

// Exact 3D Forward-Kinematics measured biomechanical gait metadata (0.0% foot sliding, 0.0° seam pop)
const AVATAR_LOCO_META = {
    m_walk: { cycles: 2, stride: 1.60, speed: 1.60, phaseOffset: 0.825 },
    m_jog:  { cycles: 1, stride: 2.68, speed: 3.65, phaseOffset: 0.825 },
    m_run:  { cycles: 1, stride: 2.68, speed: 3.65, phaseOffset: 0.825 },
    f_walk: { cycles: 3, stride: 1.46, speed: 1.55, phaseOffset: 0.800 },
    f_jog:  { cycles: 1, stride: 2.52, speed: 3.65, phaseOffset: 0.817 },
    f_run:  { cycles: 1, stride: 2.52, speed: 3.65, phaseOffset: 0.817 },
};

const AVATAR_DANCE_STYLE_IDS = [
    'dance_01', 'dance_02', 'dance_03', 'dance_04', 'dance_05',
    'dance_06', 'dance_07', 'dance_08', 'dance_09', 'dance_10',
    'dance_11', 'dance_12', 'dance_13', 'dance_14', 'dance_15',
];
// Hai điệu nhào lộn trông rất kỳ với váy cưới và áo dài nên cô dâu chú rể, bố mẹ không nhảy.
const FORMAL_DANCE_IDS = AVATAR_DANCE_STYLE_IDS.filter((id) => id !== 'dance_02' && id !== 'dance_05');
const AVATAR_ONESHOT_CLIPS = new Set(['jump', 'run_jump', 'wave', 'handshake', 'bow', 'heart', 'toast', 'photo', 'hug', 'kiss', 'ring_exchange', 'cheers', 'cake_cut', 'bouquet_toss']);
const AVATAR_EMOTE_CLIPS = new Set(['wave', 'clap', 'handshake', 'dance', ...AVATAR_DANCE_STYLE_IDS, 'bow', 'heart', 'toast', 'photo', 'talk', 'hug', 'kiss', 'ring_exchange', 'cheers', 'hold_wave', 'dj_mix', 'dj_party', 'carry_tray', 'wipe_table', 'cake_cut', 'bouquet_toss', 'camera_shoot', 'mc_host']);
const AVATAR_VALID_CLIPS = new Set(['idle', 'walk', 'jog', 'run', 'jump', 'run_jump', 'sit', 'talk', 'wave', 'clap', 'handshake', 'dance', ...AVATAR_DANCE_STYLE_IDS, 'bow', 'heart', 'toast', 'photo', 'hug', 'kiss', 'ring_exchange', 'cheers', 'hold_wave', 'dj_mix', 'dj_party', 'carry_tray', 'wipe_table', 'cake_cut', 'bouquet_toss', 'camera_shoot', 'mc_host']);
const AVATAR_ARM_OVERLAY_BONES = new Set([
    'Spine2', 'Neck', 'Head',
    'LeftShoulder', 'LeftArm', 'LeftForeArm', 'LeftHand',
    'LeftHandThumb1', 'LeftHandThumb2', 'LeftHandThumb3',
    'LeftHandIndex1', 'LeftHandIndex2', 'LeftHandIndex3',
    'LeftHandMiddle1', 'LeftHandMiddle2', 'LeftHandMiddle3',
    'LeftHandRing1', 'LeftHandRing2', 'LeftHandRing3',
    'LeftHandPinky1', 'LeftHandPinky2', 'LeftHandPinky3',
    'RightShoulder', 'RightArm', 'RightForeArm', 'RightHand',
    'RightHandThumb1', 'RightHandThumb2', 'RightHandThumb3',
    'RightHandIndex1', 'RightHandIndex2', 'RightHandIndex3',
    'RightHandMiddle1', 'RightHandMiddle2', 'RightHandMiddle3',
    'RightHandRing1', 'RightHandRing2', 'RightHandRing3',
    'RightHandPinky1', 'RightHandPinky2', 'RightHandPinky3',
]);

function mat4Perspective(out, fovyRad, aspect, near, far) {
    const f = 1.0 / Math.tan(fovyRad * 0.5);
    out.fill(0);
    out[0] = f / aspect;
    out[5] = f;
    out[10] = (far + near) / (near - far);
    out[11] = -1;
    out[14] = (2 * far * near) / (near - far);
    return out;
}

function mat4Ortho(out, left, right, bottom, top, near, far) {
    out.fill(0);
    const lr = 1 / (left - right);
    const bt = 1 / (bottom - top);
    const nf = 1 / (near - far);
    out[0] = -2 * lr;
    out[5] = -2 * bt;
    out[10] = 2 * nf;
    out[12] = (left + right) * lr;
    out[13] = (top + bottom) * bt;
    out[14] = (far + near) * nf;
    out[15] = 1;
    return out;
}

function mat4LookAt(out, eye, center, up) {
    let zx = eye[0] - center[0], zy = eye[1] - center[1], zz = eye[2] - center[2];
    let len = Math.hypot(zx, zy, zz) || 1;
    zx /= len; zy /= len; zz /= len;
    let xx = up[1] * zz - up[2] * zy;
    let xy = up[2] * zx - up[0] * zz;
    let xz = up[0] * zy - up[1] * zx;
    len = Math.hypot(xx, xy, xz) || 1;
    xx /= len; xy /= len; xz /= len;
    const yx = zy * xz - zz * xy;
    const yy = zz * xx - zx * xz;
    const yz = zx * xy - zy * xx;
    out[0] = xx; out[1] = yx; out[2] = zx; out[3] = 0;
    out[4] = xy; out[5] = yy; out[6] = zy; out[7] = 0;
    out[8] = xz; out[9] = yz; out[10] = zz; out[11] = 0;
    out[12] = -(xx * eye[0] + xy * eye[1] + xz * eye[2]);
    out[13] = -(yx * eye[0] + yy * eye[1] + yz * eye[2]);
    out[14] = -(zx * eye[0] + zy * eye[1] + zz * eye[2]);
    out[15] = 1;
    return out;
}

function mat3FromMat4(out, m) {
    out[0] = m[0]; out[1] = m[1]; out[2] = m[2];
    out[3] = m[4]; out[4] = m[5]; out[5] = m[6];
    out[6] = m[8]; out[7] = m[9]; out[8] = m[10];
    return out;
}

/** Hộp bao trong thế giới của một hộp cục bộ sau khi đặt bằng ma trận `m`. */
function worldBox(bounds, m) {
    const min = [m[12], m[13], m[14]];
    const max = [m[12], m[13], m[14]];
    for (let axis = 0; axis < 3; axis++) {
        for (let col = 0; col < 3; col++) {
            const a = m[col * 4 + axis] * bounds.min[col];
            const b = m[col * 4 + axis] * bounds.max[col];
            min[axis] += Math.min(a, b);
            max[axis] += Math.max(a, b);
        }
    }
    return { min, max };
}

// ==================== MAIN WEBGL2 VIEWER ENGINE ====================
const AVATAR_ALIASES = {
    lady_gown_champagne: 'lady_tweed_cream_maxi',
    female_aodai_crimson: 'lady_silk_ivory_black_skirt',
    male_aodai_emerald: 'male_polo_black_cream',
    elder_formal_silk: 'male_shirt_white_black',
    youth_modern_pastel: 'lady_offshoulder_pink_skirt',
    role_photographer: 'role_photographer_pro',
};
const AVATAR_IDS = new Set([
    'lady_tweed_cream_maxi',
    'lady_silk_ivory_black_skirt',
    'lady_halter_ivory_maxi',
    'lady_black_peterpan_dress',
    'lady_lace_blouse_black_pants',
    'lady_offshoulder_pink_skirt',
    'lady_tweed_black_chanel',
    'lady_lace_cream_midi',
    'role_bride_royal',
    'male_polo_black_cream',
    'male_shirt_white_black',
    'male_polo_cream_indigo',
    'gentleman_vest_navy',
    'role_mc_host',
    'role_groom_royal',
    'parent_groom_father',
    'parent_bride_father',
    'parent_groom_mother',
    'parent_bride_mother',
    'role_dj_artist',
    'staff_waiter_male',
    'staff_waiter_female',
    'role_photographer_pro',
    'role_receptionist_aodai',
    'role_usher_hostess',
]);
const MIN_INSTANCES = 4;
const SHADOW_SPAN = 72; // bản đồ bóng phủ một ô vuông cạnh 72 m

/** Tệp GLB tải sẵn từ sảnh chờ, theo URL; dùng một lần rồi bỏ để trả lại bộ nhớ. */
const prefetchedGlb = new Map();

async function fetchGlbBuffer(url) {
    if (typeof DecompressionStream === 'function') {
        try {
            const resp = await fetch(url.replace(/\.glb(?=\?|$)/, '.glb.gz'));
            if (resp.ok) {
                const raw = await resp.arrayBuffer();
                const head = new Uint8Array(raw, 0, 2);
                // Một số máy chủ tự gắn Content-Encoding nên dữ liệu đã được giải nén sẵn.
                if (head[0] !== 0x1f || head[1] !== 0x8b) return raw;
                const stream = new Blob([raw]).stream().pipeThrough(new DecompressionStream('gzip'));
                return await new Response(stream).arrayBuffer();
            }
        } catch (err) {
            console.warn('[mayhen] Không dùng được bản nén, chuyển sang .glb gốc.', err);
        }
    }
    const resp = await fetch(url);
    if (!resp.ok) {
        throw new Error(`HTTP_${resp.status}`);
    }
    return resp.arrayBuffer();
}

export class MayHenVirtualVenueViewer {
    /** Tải trước mô hình sảnh khi khách còn ở phòng chờ. Gọi nhiều lần chỉ tải một lần. */
    static prefetch(url) {
        if (!url || prefetchedGlb.has(url)) return;
        const task = fetchGlbBuffer(url);
        task.catch(() => prefetchedGlb.delete(url));
        prefetchedGlb.set(url, task);
    }

    constructor(canvas, options = {}) {
        this.canvas = canvas;
        this.glbUrl = options.glbUrl || './mayhen_royal_crimson_marquee_v1.glb';
        this.colliderUrl = options.colliderUrl || './venue_colliders.json';
        this.minimapCanvas = options.minimapCanvas || null;
        this.minimapCtx = this.minimapCanvas ? this.minimapCanvas.getContext('2d') : null;
        this.onStatus = options.onStatus || (() => {});
        this.onMetrics = options.onMetrics || (() => {});
        this.onBoundaryHit = options.onBoundaryHit || (() => {});
        this.onZoneChange = options.onZoneChange || (() => {});
        this.onCameraPreset = options.onCameraPreset || (() => {});
        this.onTourChange = options.onTourChange || (() => {});
        this.onSelectHotspot = options.onSelectHotspot || (() => {});
        this.onHoverHotspot = options.onHoverHotspot || (() => {});
        this.onAudioChange = options.onAudioChange || (() => {});
        this.onRenderPeerLabels = options.onRenderPeerLabels || (() => {});
        this.onCoupleActivity = options.onCoupleActivity || (() => {});
        this.onUpdateRightLedScreen = options.onUpdateRightLedScreen || (() => {});
        this.onLocalDanceStopped = options.onLocalDanceStopped || (() => {});
        this.externalAudioActive = false;
        this.audioUrl = options.audioUrl || './media/wedding-bgm.mp3';
        this.coupleTitle = options.coupleTitle || 'LỄ TÂN HÔN — MÂY HẸN';
        this.weddingProfile = options.weddingProfile || null;
        this.dynamicMonograms = [];
        this._monogramQuadVao = null;
        this._monogramTex = null;
        this._coupleHeroImg = null;
        this.lastLiveCanvasUpdateMs = 0;
        this.sprintActive = false;
        this.doubleTapSprintActive = false;
        this.lastForwardTapMs = 0;
        this.verticalVel = 0;
        this.jumpOffsetY = 0;
        this.jumpClipKind = 'jump';
        this.walkBobPhase = 0;
        // Realistic momentum-driven 3rd-person human locomotion state
        this.playerVelX = 0;
        this.playerVelZ = 0;
        this.playerSpeed = 0;
        this.localAvatarYaw = 0;
        this.localTurnRate = 0;
        this.tpvSmoothDist = 2.85;
        this._nextAnimStateUid = 1;
        this._renderFrameId = 0;
        this.localAnimState = this._createAvatarAnimState(0);
        // Live 67-bone Haute-Couture Royal Couple NPCs + Autonomous Wedding Choreography Director!
        this.royalCoupleNpcs = [
            {
                id: 'royal_stage_bride',
                role: 'bride',
                avatarId: 'role_bride_royal',
                gender: 'f',
                animState: this._createAvatarAnimState(0.18),
                stagePos: [-0.52, 0.65, -9.45],
                stageYaw: Math.PI - 0.12,
                arrivalPos: [2.20, 0.01, 17.90],
                arrivalYaw: Math.PI + 0.24,
                x: -0.52, y: 0.65, z: -9.45, yaw: Math.PI - 0.12,
                speed: 0,
                turnRate: 0,
                activeEmote: null,
                upperBodyOverlay: null,
                holdingFlute: false,
            },
            {
                id: 'royal_stage_groom',
                role: 'groom',
                avatarId: 'role_groom_royal',
                gender: 'm',
                animState: this._createAvatarAnimState(0.64),
                stagePos: [0.52, 0.65, -9.45],
                stageYaw: Math.PI + 0.12,
                arrivalPos: [3.08, 0.01, 17.90],
                arrivalYaw: Math.PI - 0.20,
                x: 0.52, y: 0.65, z: -9.45, yaw: Math.PI + 0.12,
                speed: 0,
                turnRate: 0,
                activeEmote: null,
                upperBodyOverlay: null,
                holdingFlute: false,
            },
        ];
        // Autonomous Royal Couple AI Director (Hug, Kiss, Ring Exchange, Hand-in-Hand Aisle Walk + Wave, Table Champagne Toast, Dance, Photo, Greet Parents)
        this.coupleDirector = {
            act: 'IDLE',
            phase: 'idle',
            timer: 0,
            duration: 4.5,
            cooldown: 3.5,
            lastAct: null,
            toastCooldown: 0,
            lastAnnouncedAt: 0,
            waypoints: [],
            wpIdx: 0,
            centerX: 0,
            centerZ: -9.45,
            moveYaw: Math.PI,
            targetTableNum: null,
            targetGuestPos: null,
            parentSide: 0,
            greetSubIdx: 0,
            celebrationFired: false,
        };
        // 4 Living Vietnamese Wedding Parents (Song Thân 2 Họ — Bố Mẹ Cô Dâu & Bố Mẹ Chú Rể)
        this.weddingParentNpcs = [
            {
                id: 'parent_bride_mother',
                side: 'bride',
                parentKind: 'mother',
                avatarId: 'parent_bride_mother',
                gender: 'f',
                animState: this._createAvatarAnimState(0.11),
                stagePos: [-1.50, 0.65, -9.24],
                stageYaw: Math.PI - 0.14,
                arrivalPos: [1.42, 0.01, 18.18],
                arrivalYaw: Math.PI + 0.30,
                x: -1.50, y: 0.65, z: -9.24, yaw: Math.PI - 0.14,
                activeEmote: null,
                emoteRemain: 0,
                nextActionIn: 4.2,
                holdingFlute: false,
            },
            {
                id: 'parent_bride_father',
                side: 'bride',
                parentKind: 'father',
                avatarId: 'parent_bride_father',
                gender: 'm',
                animState: this._createAvatarAnimState(0.37),
                stagePos: [-2.18, 0.65, -9.30],
                stageYaw: Math.PI - 0.18,
                arrivalPos: [0.76, 0.01, 18.48],
                arrivalYaw: Math.PI + 0.35,
                x: -2.18, y: 0.65, z: -9.30, yaw: Math.PI - 0.18,
                activeEmote: null,
                emoteRemain: 0,
                nextActionIn: 7.5,
                holdingFlute: false,
            },
            {
                id: 'parent_groom_mother',
                side: 'groom',
                parentKind: 'mother',
                avatarId: 'parent_groom_mother',
                gender: 'f',
                animState: this._createAvatarAnimState(0.59),
                stagePos: [1.50, 0.65, -9.24],
                stageYaw: Math.PI + 0.14,
                arrivalPos: [3.86, 0.01, 18.18],
                arrivalYaw: Math.PI - 0.25,
                x: 1.50, y: 0.65, z: -9.24, yaw: Math.PI + 0.14,
                activeEmote: null,
                emoteRemain: 0,
                nextActionIn: 5.8,
                holdingFlute: false,
            },
            {
                id: 'parent_groom_father',
                side: 'groom',
                parentKind: 'father',
                avatarId: 'parent_groom_father',
                gender: 'm',
                animState: this._createAvatarAnimState(0.83),
                stagePos: [2.18, 0.65, -9.30],
                stageYaw: Math.PI + 0.18,
                arrivalPos: [4.52, 0.01, 18.48],
                arrivalYaw: Math.PI - 0.30,
                x: 2.18, y: 0.65, z: -9.30, yaw: Math.PI + 0.18,
                activeEmote: null,
                emoteRemain: 0,
                nextActionIn: 9.1,
                holdingFlute: false,
            },
        ];
        this.champagneFluteAsset = null;
        this.djBoothAsset = null;
        this.servingTrayAsset = null;
        this.dslrCameraAsset = null;
        this.wirelessMicAsset = null;
        this._pendingPhotoCapture = null;
        this._photographerFlashUntilMs = 0;
        this._shutterAudioCtx = null;
        this._propModelMat = mat4Identity();
        this._propNormalMat = new Float32Array(9);
        // 100% Authoritative Server-Clock & 72-Hour Synchronized World Simulation State
        this.serverClockOffsetMs = 0;
        this.eventOpensAtMs = Number(options.eventOpensAtMs) || (Date.now() - 3600000);
        this.worldSeed = Number(options.worldSeed) || 20261205;
        this.manualChoreoOverride = null;
        this.choreoState = {
            stage_mode: 'ceremony',
            phase: 'ceremony',
            activity_type: 'ceremony_vows',
            waiter_mode: 'standby',
            couple_location: 'stage_altar',
            couple_visible: true,
            parents_visible: true,
            dj_mode: false,
            seated_tables: [],
            active_chapter: null,
        };
        this._lastAnnouncedSlotKey = null;
        // Live 67-Bone Evening DJ Performer (appears with glowing 3D DJ Booth during evening DJ party hours!)
        this.djArtistNpc = {
            id: 'royal_stage_dj',
            avatarId: 'role_dj_artist',
            gender: 'm',
            animState: this._createAvatarAnimState(0.42),
            x: 0.0, y: 0.65, z: -10.55, yaw: Math.PI,
            visible: false,
            activeEmote: 'dj_mix',
        };
        // 4 Live 67-Bone 5-Star Banquet Waiters patrolling clean cross-aisles around all 16 tables!
        this.staffWaiterNpcs = [
            {
                id: 'staff_waiter_1',
                label: 'Phục Vụ Tiệc • Khu Sân Khấu Trái',
                avatarId: 'staff_waiter_male',
                gender: 'm',
                animState: this._createAvatarAnimState(0.15),
                phaseOffset: 0.0,
                x: -4.90, y: 0.01, z: -3.35, yaw: Math.PI,
                holdingTray: false,
                visible: true,
                stops: [
                    { x: -4.90, z: -3.35, faceX: -3.15, faceZ: -1.30, table: 14 },
                    { x: -3.15, z: -3.35, faceX: -3.15, faceZ: -1.30, table: 14 },
                    { x: -6.65, z: -3.35, faceX: -6.65, faceZ: -1.30, table: 13 },
                    { x: -4.90, z: 0.65, faceX: -3.15, faceZ: 2.60, table: 10 },
                    { x: -3.15, z: 0.65, faceX: -3.15, faceZ: 2.60, table: 10 },
                    { x: -6.65, z: 0.65, faceX: -6.65, faceZ: 2.60, table: 9 },
                    { x: -4.90, z: -3.35, faceX: -3.15, faceZ: -1.30, table: 14 },
                ],
            },
            {
                id: 'staff_waiter_2',
                label: 'Phục Vụ Tiệc • Khu Sân Khấu Phải',
                avatarId: 'staff_waiter_female',
                gender: 'f',
                animState: this._createAvatarAnimState(0.41),
                phaseOffset: 11.5,
                x: 4.90, y: 0.01, z: -3.35, yaw: Math.PI,
                holdingTray: false,
                visible: true,
                stops: [
                    { x: 4.90, z: -3.35, faceX: 3.15, faceZ: -1.30, table: 15 },
                    { x: 3.15, z: -3.35, faceX: 3.15, faceZ: -1.30, table: 15 },
                    { x: 6.65, z: -3.35, faceX: 6.65, faceZ: -1.30, table: 16 },
                    { x: 4.90, z: 0.65, faceX: 3.15, faceZ: 2.60, table: 11 },
                    { x: 3.15, z: 0.65, faceX: 3.15, faceZ: 2.60, table: 11 },
                    { x: 6.65, z: 0.65, faceX: 6.65, faceZ: 2.60, table: 12 },
                    { x: 4.90, z: -3.35, faceX: 3.15, faceZ: -1.30, table: 15 },
                ],
            },
            {
                id: 'staff_waiter_3',
                label: 'Phục Vụ Tiệc • Khu Sảnh Sau Trái',
                avatarId: 'staff_waiter_female',
                gender: 'f',
                animState: this._createAvatarAnimState(0.67),
                phaseOffset: 22.0,
                x: -4.90, y: 0.01, z: 4.55, yaw: Math.PI,
                holdingTray: false,
                visible: true,
                stops: [
                    { x: -4.90, z: 4.55, faceX: -3.15, faceZ: 6.50, table: 6 },
                    { x: -3.15, z: 4.55, faceX: -3.15, faceZ: 6.50, table: 6 },
                    { x: -6.65, z: 4.55, faceX: -6.65, faceZ: 6.50, table: 5 },
                    { x: -4.90, z: 8.45, faceX: -3.15, faceZ: 10.40, table: 2 },
                    { x: -3.15, z: 8.45, faceX: -3.15, faceZ: 10.40, table: 2 },
                    { x: -6.65, z: 8.45, faceX: -6.65, faceZ: 10.40, table: 1 },
                    { x: -4.90, z: 4.55, faceX: -3.15, faceZ: 6.50, table: 6 },
                ],
            },
            {
                id: 'staff_waiter_4',
                label: 'Phục Vụ Tiệc • Khu Sảnh Sau Phải',
                avatarId: 'staff_waiter_male',
                gender: 'm',
                animState: this._createAvatarAnimState(0.89),
                phaseOffset: 33.5,
                x: 4.90, y: 0.01, z: 4.55, yaw: Math.PI,
                holdingTray: false,
                visible: true,
                stops: [
                    { x: 4.90, z: 4.55, faceX: 3.15, faceZ: 6.50, table: 7 },
                    { x: 3.15, z: 4.55, faceX: 3.15, faceZ: 6.50, table: 7 },
                    { x: 6.65, z: 4.55, faceX: 6.65, faceZ: 6.50, table: 8 },
                    { x: 4.90, z: 8.45, faceX: 3.15, faceZ: 10.40, table: 3 },
                    { x: 3.15, z: 8.45, faceX: 3.15, faceZ: 10.40, table: 3 },
                    { x: 6.65, z: 8.45, faceX: 6.65, faceZ: 10.40, table: 4 },
                    { x: 4.90, z: 4.55, faceX: 3.15, faceZ: 6.50, table: 7 },
                ],
            },
        ];
        // 4 Living 67-Bone Venue Service NPCs (Replacing ALL remaining static GLB mannequins!)
        // 1. Pro Wedding Photographer at Foyer Photobooth with live 3D DSLR + real camera capture!
        // 2. Receptionist (Blush-Rose Silk Áo Dài) behind QR Check-in & Guestbook Desk
        // 3. Gate Usher Hostess (Champagne-Ivory Silk Áo Dài) welcoming guests at Dragon-Phoenix Gate
        // 4. Wedding Ceremony MC (Burgundy Royal Tuxedo + 3D Wireless Mic) on Stage Left
        this.venueServiceNpcs = [
            {
                id: 'royal_photographer',
                kind: 'photographer',
                displayName: '📸 Nhiếp Ảnh Gia Cưới',
                avatarId: 'role_photographer_pro',
                gender: 'm',
                animState: this._createAvatarAnimState(0.08),
                x: 5.20, y: 0.01, z: 19.75,
                yaw: Math.atan2(-(5.55 - 5.20), -(15.60 - 19.75)),
                headHeight: 1.98,
                visible: true,
                triggerDist: 5.8,
                poseZoneCenter: [5.55, 16.90],
                poseZoneRadius: 3.6,
            },
            {
                id: 'royal_receptionist',
                kind: 'receptionist',
                displayName: '💁‍♀️ Lễ Tân Quầy Check-In',
                avatarId: 'role_receptionist_aodai',
                gender: 'f',
                animState: this._createAvatarAnimState(0.24),
                x: -5.55, y: 0.01, z: 15.95,
                yaw: Math.PI,
                headHeight: 1.88,
                visible: true,
                triggerDist: 4.5,
            },
            {
                id: 'royal_usher',
                kind: 'usher',
                displayName: '🎀 Đón Khách Cổng Hỷ',
                avatarId: 'role_usher_hostess',
                gender: 'f',
                animState: this._createAvatarAnimState(0.51),
                x: -2.05, y: 0.01, z: 15.05,
                yaw: Math.PI - 0.42,
                headHeight: 1.88,
                visible: true,
                triggerDist: 4.5,
            },
            {
                id: 'royal_mc',
                kind: 'mc',
                displayName: '🎤 MC Lễ Đường',
                avatarId: 'role_mc_host',
                gender: 'm',
                animState: this._createAvatarAnimState(0.73),
                x: -4.45, y: 0.65, z: -8.90,
                yaw: Math.PI - 0.25,
                headHeight: 2.02,
                visible: true,
                triggerDist: 5.4,
            },
        ];
        this.targetBeacon = null;
        this.remotePeers = [];
        this.peerLerpMap = new Map();
        this.cameraMode = 'fpv';
        this.avatarBaseUrl = options.avatarBaseUrl || '/assets/virtual-venues/avatars';
        this.avatarAssetCache = new Map();
        this.avatarAnimCache = new Map();
        this._avatarRootMat = mat4Identity();
        this._avatarTmpMat = new Float32Array(16);
        this._poseScratchA = { map: new Map(), pool: new Map() };
        this._poseScratchB = { map: new Map(), pool: new Map() };
        this._poseScratchC = { map: new Map(), pool: new Map() };
        this._poseScratchAct = { map: new Map(), pool: new Map() };
        this._poseScratchPrev = { map: new Map(), pool: new Map() };
        this._poseScratchOverlay = { map: new Map(), pool: new Map() };
        this._quatTmp = new Float32Array(4);
        this.localAvatarMeta = {
            display_name: 'Bạn',
            avatar_id: 'lady_tweed_cream_maxi',
            outfit: '#1e293b',
            is_vip: false,
            emote: null,
        };
        this.audioDuckFactor = 1.0;
        this.choreoDuckFactor = 1.0;
        this.liveFrameImage = null;
        this.liveVideoEl = null;
        this.liveTitle = '';
        this.ledShoutout = null;

        this._listeners = new AbortController();
        this.destroyed = false;
        this.contextLost = false;
        this.onContextLost = options.onContextLost || (() => {});
        this.onContextRestored = options.onContextRestored || (() => {});

        // Điện thoại: ưu tiên mát máy và tiết kiệm pin, bộ nhớ.
        this.isHandheld = window.matchMedia('(pointer: coarse)').matches && Math.min(window.screen.width, window.screen.height) < 900;
        this.lastInputMs = 0;
        if (this.isHandheld) {
            ['pointerdown', 'pointermove', 'touchmove', 'keydown'].forEach((type) => {
                window.addEventListener(type, () => { this.lastInputMs = performance.now(); }, { passive: true, signal: this._listeners.signal });
            });
        }
        const gl = canvas.getContext('webgl2', { antialias: true, alpha: true, premultipliedAlpha: true, powerPreference: this.isHandheld ? 'default' : 'high-performance' });
        if (!gl) {
            throw new Error('WEBGL2_NOT_SUPPORTED');
        }
        this.gl = gl;
        this.djLightMix = 0.0;
        canvas.addEventListener('webglcontextlost', (e) => {
            e.preventDefault();
            this.contextLost = true;
            this.onContextLost();
        }, { signal: this._listeners.signal });
        // Mọi thứ trên GPU đã mất, nên nơi dùng phải tạo trình xem mới rồi gọi `adoptState`.
        canvas.addEventListener('webglcontextrestored', () => this.onContextRestored(), { signal: this._listeners.signal });

        // Default arrival camera on Central Wedding Plaza looking straight at Sheltered Foyer & Dragon-Phoenix Gate!
        // Respect server-allocated staggered spawn_position so concurrent guests stand side-by-side and immediately see each other.
        const initSpawn = (options.initialSpawn && typeof options.initialSpawn === 'object') ? options.initialSpawn : null;
        const spawnX = Number.isFinite(Number(initSpawn?.x)) ? Number(initSpawn.x) : 0.0;
        const spawnY = Number.isFinite(Number(initSpawn?.y)) ? Number(initSpawn.y) : 0.0;
        const spawnZ = Number.isFinite(Number(initSpawn?.z)) ? Number(initSpawn.z) : 25.4;
        const spawnYaw = Number.isFinite(Number(initSpawn?.yaw)) ? Number(initSpawn.yaw) : 0.0;
        this.camera = {
            pos: [spawnX, 1.68 + spawnY, spawnZ],
            yaw: spawnYaw,
            pitch: 0.02,
            fovDeg: 58,
            freeFlyOverview: false,
        };
        this.localAvatarYaw = spawnYaw;
        this.keys = new Set();
        this.moveInput = { forward: 0, right: 0 };
        this.qualityTier = 'medium';
        this.dprCap = 1.15;
        this.adaptive = null;
        this._frameCpuMs = 0;
        // Cạnh ô gộp lô tĩnh (mét). Nhỏ hơn thì bỏ qua được nhiều tam giác hơn nhưng thêm lệnh vẽ.
        this.batchCell = 6;
        this.cityCell = 24;
        this.occluderRadius = 9;
        this.timePreset = 'NIGHT_20H';
        this.liveStreamActive = false;
        this.cinematicTourActive = false;
        this.tourTimeSec = 0;
        this.bloomSupported = false;
        this.reflSupported = false;
        // Thảm chỉ phản chiếu bầu trời và đèn. Bật lên thì soi cả sảnh như gương, nặng thêm khoảng một lượt vẽ.
        this.reflectScene = false;
        this.celebrationUntilMs = 0;
        this.seatedMode = false;
        this.lastInvViewProj = mat4Identity();
        this.lastRenderCamPos = [spawnX, 1.68 + spawnY, spawnZ];
        this.trafficNodes = [];
        this.movingBeamNodes = [];
        this.dynamicRootIndices = [];
        this._opaqueDrawItems = [];
        this._blendDrawItems = [];
        this._shadowDrawItems = [];
        this._reflDrawItems = [];
        this._frustumPlanes = new Float32Array(24);
        this._ledBaseColor = new Float32Array([0.05, 0.05, 0.05, 1.0]);
        this._ledEmLive = new Float32Array([1.15, 1.15, 1.15]);
        this._ledEmMp4 = new Float32Array([1.10, 1.10, 1.10]);
        this._ledEmDefault = new Float32Array([1.08, 1.08, 1.08]);
        this._shadowDirty = true;
        this._lastShadowFrameId = -999;
        this._lastReflFrameId = -999;
        this._lastMinimapRenderMs = 0;
        this._minimapBgCanvas = null;
        this._minimapBgKey = '';
        this.interactiveHotspots = [];
        this.audioCtx = null;
        this.audioEl = null;
        this.audioGain = null;
        this.audioFilter = null;
        this.audioEnabled = false;

        this.nodes = [];
        this.meshes = [];
        this.skins = [];
        this.materials = [];
        this.textures = [];
        this.animations = [];
        this.ledMaterialIndices = [];
        this.ledMaterialSet = new Set();
        this.rightLedNode = null;
        this.rightLedVideoMode = 'default'; // 'default' | 'youtube' | 'mp4'
        this.rightLedVideoEl = null;
        this.rightLedVideoTex = null;
        this.rightLedFallbackTex = null;
        this.rightLedMp4TextureReady = false;
        this.rightLedMp4CorsBlocked = false;
        this.lastRightLedVideoUpdateMs = 0;
        this.colliders = null;
        this.activeZoneId = '';
        this.lastBoundaryToastAt = 0;

        this.metrics = {
            fps: 60,
            frameTimeMs: 16.6,
            drawCalls: 0,
            triangles: 0,
            vertices: 0,
            meshCount: 0,
            nodeCount: 0,
            glbSizeBytes: 0,
            loadTimeMs: 0,
            qualityTier: 'Balanced',
            timePreset: 'NIGHT_20H',
            businessPhase: 'GALA — Dạ tiệc Đêm Trung tâm Thành phố',
            liveStreamActive: false,
            zoneLabel: 'Quảng Trường Đám Cưới',
        };

        // Tải mô hình ngay, chạy song song với việc biên dịch shader bên dưới.
        MayHenVirtualVenueViewer.prefetch(this.glbUrl);
        this.loadQueue = new LoadQueue();
        this.batchDrawer = new BatchDrawer(gl);
        this.instancedMeshes = [];
        this.textureStream = new TextureStream(gl, async (blob) => {
            const bitmap = await createImageBitmap(blob, { imageOrientation: 'none' });
            return this.isHandheld ? this._shrinkBitmap(bitmap, 512) : bitmap;
        });
        // Từng món tự bỏ được khi ngoài khung hình thì gộp ô to hơn để bớt lệnh vẽ.
        if (this.batchDrawer.multiDraw) this.batchCell = 12;
        this._initShaders();
        this.occlusion = new OcclusionCuller(gl, (vs, fs) => this._compileProgram(vs, fs));
        this._initShadowMap();
        this._initPostBloomTargets();
        this._initAtmosphericParticles();
        this._initDjClubLights();
        this._initLiveStreamCanvas();
        this._bindInputs();
    }

    /** Giao shader cho trình điều khiển biên dịch mà không chờ kết quả. */
    _startProgram(vsSrc, fsSrc) {
        const gl = this.gl;
        const shaders = [[gl.VERTEX_SHADER, vsSrc], [gl.FRAGMENT_SHADER, fsSrc]].map(([type, src]) => {
            const shader = gl.createShader(type);
            gl.shaderSource(shader, src);
            gl.compileShader(shader);
            return shader;
        });
        const prog = gl.createProgram();
        shaders.forEach((shader) => gl.attachShader(prog, shader));
        gl.linkProgram(prog);
        return { prog, shaders, vsSrc, fsSrc };
    }

    _compileProgram(vsSrc, fsSrc) {
        const gl = this.gl;
        const started = this._startedPrograms || [];
        const index = started.findIndex((item) => item.vsSrc === vsSrc && item.fsSrc === fsSrc);
        const { prog, shaders } = index >= 0 ? started.splice(index, 1)[0] : this._startProgram(vsSrc, fsSrc);
        if (!gl.getProgramParameter(prog, gl.LINK_STATUS)) {
            throw new Error(shaders.map((shader) => gl.getShaderInfoLog(shader)).join('') || gl.getProgramInfoLog(prog));
        }
        shaders.forEach((shader) => gl.deleteShader(shader));
        return prog;
    }

    _initShaders() {
        const gl = this.gl;
        // Giao hết cùng lúc để trình điều khiển biên dịch song song, rồi mới lấy từng kết quả.
        this._startedPrograms = [
            [PBR_VERT_SRC, PBR_FULL_FRAG_SRC],
            [PBR_VERT_SRC, PBR_OPAQUE_FRAG_SRC],
            [SKY_VERT_SRC, SKY_FRAG_SRC],
            [SHADOW_VERT_SRC, SHADOW_FRAG_SRC],
            [PARTICLE_VERT_SRC, PARTICLE_FRAG_SRC],
            [DJ_CLUB_VERT_SRC, DJ_CLUB_FRAG_SRC],
            [SKY_VERT_SRC, BLOOM_BLUR_FRAG_SRC],
            [SKY_VERT_SRC, BLOOM_COMP_FRAG_SRC],
        ].map(([vsSrc, fsSrc]) => this._startProgram(vsSrc, fsSrc));
        this.skyProg = this._compileProgram(SKY_VERT_SRC, SKY_FRAG_SRC);
        this.skyUniforms = {
            u_invViewProj: gl.getUniformLocation(this.skyProg, 'u_invViewProj'),
            u_cameraPos: gl.getUniformLocation(this.skyProg, 'u_cameraPos'),
            u_skyZenith: gl.getUniformLocation(this.skyProg, 'u_skyZenith'),
            u_skyHorizon: gl.getUniformLocation(this.skyProg, 'u_skyHorizon'),
            u_skyGlow: gl.getUniformLocation(this.skyProg, 'u_skyGlow'),
            u_sunDir: gl.getUniformLocation(this.skyProg, 'u_sunDir'),
            u_sunColor: gl.getUniformLocation(this.skyProg, 'u_sunColor'),
            u_starFactor: gl.getUniformLocation(this.skyProg, 'u_starFactor'),
        };
        this.skyVao = gl.createVertexArray();

        this.shadowProg = this._compileProgram(SHADOW_VERT_SRC, SHADOW_FRAG_SRC);
        this.shadowUniforms = {
            u_lightViewProj: gl.getUniformLocation(this.shadowProg, 'u_lightViewProj'),
            u_model: gl.getUniformLocation(this.shadowProg, 'u_model'),
            u_isSkinned: gl.getUniformLocation(this.shadowProg, 'u_isSkinned'),
            u_jointMats: gl.getUniformLocation(this.shadowProg, 'u_jointMats[0]'),
        };

        this.particleProg = this._compileProgram(PARTICLE_VERT_SRC, PARTICLE_FRAG_SRC);
        this.particleUniforms = {
            u_viewProj: gl.getUniformLocation(this.particleProg, 'u_viewProj'),
            u_time: gl.getUniformLocation(this.particleProg, 'u_time'),
            u_sparkActive: gl.getUniformLocation(this.particleProg, 'u_sparkActive'),
            u_fireworkActive: gl.getUniformLocation(this.particleProg, 'u_fireworkActive'),
            u_celebrateBoost: gl.getUniformLocation(this.particleProg, 'u_celebrateBoost'),
            u_viewportH: gl.getUniformLocation(this.particleProg, 'u_viewportH'),
            u_djMode: gl.getUniformLocation(this.particleProg, 'u_djMode'),
        };

        this.djClubProg = this._compileProgram(DJ_CLUB_VERT_SRC, DJ_CLUB_FRAG_SRC);
        this.djClubUniforms = {
            u_viewProj: gl.getUniformLocation(this.djClubProg, 'u_viewProj'),
            u_model: gl.getUniformLocation(this.djClubProg, 'u_model'),
            u_cameraPos: gl.getUniformLocation(this.djClubProg, 'u_cameraPos'),
            u_color: gl.getUniformLocation(this.djClubProg, 'u_color'),
            u_color2: gl.getUniformLocation(this.djClubProg, 'u_color2'),
            u_opacity: gl.getUniformLocation(this.djClubProg, 'u_opacity'),
            u_time: gl.getUniformLocation(this.djClubProg, 'u_time'),
            u_phase: gl.getUniformLocation(this.djClubProg, 'u_phase'),
            u_style: gl.getUniformLocation(this.djClubProg, 'u_style'),
        };

        this.blurProg = this._compileProgram(SKY_VERT_SRC, BLOOM_BLUR_FRAG_SRC);
        this.blurUniforms = {
            u_tex: gl.getUniformLocation(this.blurProg, 'u_tex'),
            u_step: gl.getUniformLocation(this.blurProg, 'u_step'),
        };

        this.compProg = this._compileProgram(SKY_VERT_SRC, BLOOM_COMP_FRAG_SRC);
        this.compUniforms = {
            u_sceneTex: gl.getUniformLocation(this.compProg, 'u_sceneTex'),
            u_bloomTex: gl.getUniformLocation(this.compProg, 'u_bloomTex'),
            u_bloomStrength: gl.getUniformLocation(this.compProg, 'u_bloomStrength'),
        };

        const pbrUniforms = (program) => {
            const u = (name) => gl.getUniformLocation(program, name);
            return {
                u_viewProj: u('u_viewProj'),
                u_lightViewProj: u('u_lightViewProj'),
                u_model: u('u_model'),
                u_normalMat: u('u_normalMat'),
                u_isSkinned: u('u_isSkinned'),
                u_jointMats: u('u_jointMats[0]'),
                u_baseColorFactor: u('u_baseColorFactor'),
                u_emissiveFactor: u('u_emissiveFactor'),
                u_metallic: u('u_metallic'),
                u_roughness: u('u_roughness'),
                u_normalScale: u('u_normalScale'),
                u_alphaCutoff: u('u_alphaCutoff'),
                u_alphaMode: u('u_alphaMode'),
                u_hasBaseTex: u('u_hasBaseTex'),
                u_hasEmissiveTex: u('u_hasEmissiveTex'),
                u_hasNormalTex: u('u_hasNormalTex'),
                u_hasMrTex: u('u_hasMrTex'),
                u_hasShadowMap: u('u_hasShadowMap'),
                u_isMirrorFloor: u('u_isMirrorFloor'),
                u_mouth: u('u_mouth'),
                u_hasReflTex: u('u_hasReflTex'),
                u_clipPlaneY: u('u_clipPlaneY'),
                u_reflViewProj: u('u_reflViewProj'),
                u_baseTex: u('u_baseTex'),
                u_emissiveTex: u('u_emissiveTex'),
                u_normalTex: u('u_normalTex'),
                u_mrTex: u('u_mrTex'),
                u_shadowMap: u('u_shadowMap'),
                u_reflTex: u('u_reflTex'),
                u_cameraPos: u('u_cameraPos'),
                u_ambientColor: u('u_ambientColor'),
                u_skyZenith: u('u_skyZenith'),
                u_skyHorizon: u('u_skyHorizon'),
                u_fogColor: u('u_fogColor'),
                u_fogDensity: u('u_fogDensity'),
                u_sunDir: u('u_sunDir'),
                u_sunColor: u('u_sunColor'),
                u_chandelierBoost: u('u_chandelierBoost'),
                u_emissiveScale: u('u_emissiveScale'),
                u_punchHole: u('u_punchHole'),
                u_djMode: u('u_djMode'),
                u_time: u('u_time'),
            };
        };
        this.program = this._compileProgram(PBR_VERT_SRC, PBR_FULL_FRAG_SRC);
        this.uniforms = pbrUniforms(this.program);
        this.opaqueProgram = this._compileProgram(PBR_VERT_SRC, PBR_OPAQUE_FRAG_SRC);
        this.opaqueUniforms = pbrUniforms(this.opaqueProgram);
        // Pre-bind constant sampler texture units ONCE at startup (saves thousands of redundant uniform1i calls/sec)
        for (const [program, uniforms] of [[this.program, this.uniforms], [this.opaqueProgram, this.opaqueUniforms]]) {
            gl.useProgram(program);
            ['u_baseTex', 'u_emissiveTex', 'u_normalTex', 'u_mrTex', 'u_shadowMap', 'u_reflTex'].forEach((name, unit) => gl.uniform1i(uniforms[name], unit));
        }
        gl.useProgram(this.blurProg);
        gl.uniform1i(this.blurUniforms.u_tex, 0);
        gl.useProgram(this.compProg);
        gl.uniform1i(this.compUniforms.u_sceneTex, 0);
        gl.uniform1i(this.compUniforms.u_bloomTex, 1);
        gl.useProgram(null);
    }

    _initShadowMap() {
        const gl = this.gl;
        this.shadowSize = 1024;
        this.shadowTex = gl.createTexture();
        gl.bindTexture(gl.TEXTURE_2D, this.shadowTex);
        gl.texImage2D(gl.TEXTURE_2D, 0, gl.DEPTH_COMPONENT24, this.shadowSize, this.shadowSize, 0, gl.DEPTH_COMPONENT, gl.UNSIGNED_INT, null);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.NEAREST);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.NEAREST);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);

        this.shadowFbo = gl.createFramebuffer();
        gl.bindFramebuffer(gl.FRAMEBUFFER, this.shadowFbo);
        gl.framebufferTexture2D(gl.FRAMEBUFFER, gl.DEPTH_ATTACHMENT, gl.TEXTURE_2D, this.shadowTex, 0);
        gl.drawBuffers([gl.NONE]);
        gl.readBuffer(gl.NONE);
        const status = gl.checkFramebufferStatus(gl.FRAMEBUFFER);
        this.shadowSupported = (status === gl.FRAMEBUFFER_COMPLETE);
        gl.bindFramebuffer(gl.FRAMEBUFFER, null);
    }

    /**
     * Ảnh độ sâu riêng cho các lô tĩnh (sảnh, bàn ghế, hoa); mỗi lần cập nhật bóng chỉ chép lại.
     * Gọi khi shadowProg và viewport bóng đã được đặt.
     */
    _ensureStaticShadow(key) {
        if (this._staticShadowKey === key) return;
        const gl = this.gl;
        if (!this.staticShadowFbo) {
            this.staticShadowFbo = gl.createFramebuffer();
            this.staticShadowTex = gl.createRenderbuffer();
        }
        gl.bindRenderbuffer(gl.RENDERBUFFER, this.staticShadowTex);
        gl.renderbufferStorage(gl.RENDERBUFFER, gl.DEPTH_COMPONENT24, this.shadowSize, this.shadowSize);
        gl.bindFramebuffer(gl.FRAMEBUFFER, this.staticShadowFbo);
        gl.framebufferRenderbuffer(gl.FRAMEBUFFER, gl.DEPTH_ATTACHMENT, gl.RENDERBUFFER, this.staticShadowTex);
        gl.clear(gl.DEPTH_BUFFER_BIT);
        gl.uniform1i(this.shadowUniforms.u_isSkinned, 0);
        gl.uniformMatrix4fv(this.shadowUniforms.u_model, false, this._identityMat4);
        for (const it of this._shadowDrawItems) {
            if (!it.node.isBatchIdentity) continue;
            gl.bindVertexArray(it.prim.vao);
            gl.drawElements(gl.TRIANGLES, it.prim.indexCount, it.prim.indexType, 0);
        }
        gl.uniform1i(this.shadowUniforms.u_isSkinned, 2);
        for (const mesh of this.instancedMeshes) {
            mesh.selectShadowCasters();
            mesh.primitives.forEach((primitive) => mesh.draw(primitive));
        }
        // Chưa có lô nào (cảnh đang nạp) thì chưa ghi nhớ, lần sau vẽ lại.
        this._staticShadowKey = this._shadowDrawItems.length ? key : null;
    }

    _ensureShadowResolution(targetSize) {
        if (!this.shadowSupported || !this.shadowTex || this.shadowSize === targetSize) return;
        const gl = this.gl;
        this.shadowSize = targetSize;
        gl.bindTexture(gl.TEXTURE_2D, this.shadowTex);
        gl.texImage2D(gl.TEXTURE_2D, 0, gl.DEPTH_COMPONENT24, this.shadowSize, this.shadowSize, 0, gl.DEPTH_COMPONENT, gl.UNSIGNED_INT, null);
        this._shadowDirty = true;
    }

    _initPostBloomTargets() {
        const gl = this.gl;
        const makeColorTex = () => {
            const t = gl.createTexture();
            gl.bindTexture(gl.TEXTURE_2D, t);
            gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR);
            gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR);
            gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE);
            gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
            return t;
        };
        this.sceneFbo = gl.createFramebuffer();
        this.sceneColorTex = makeColorTex();
        this.sceneBrightTex = makeColorTex();
        this.sceneDepthRbo = gl.createRenderbuffer();

        this.bloomFboA = gl.createFramebuffer();
        this.bloomTexA = makeColorTex();
        this.bloomFboB = gl.createFramebuffer();
        this.bloomTexB = makeColorTex();

        // Real-Time Planar Mirror Reflection FBO (Half-Res RGBA8 + Depth)
        this.reflFbo = gl.createFramebuffer();
        this.reflTex = makeColorTex();
        this.reflDepthRbo = gl.createRenderbuffer();

        this._postW = 0;
        this._postH = 0;
        this._resizePostTargets(Math.max(300, this.canvas.width || 640), Math.max(200, this.canvas.height || 360));
    }

    _resizePostTargets(w, h) {
        if (w === this._postW && h === this._postH) return;
        const gl = this.gl;
        this._postW = w;
        this._postH = h;
        const bw = Math.max(128, Math.floor(w * 0.5));
        const bh = Math.max(128, Math.floor(h * 0.5));
        this._bloomW = bw;
        this._bloomH = bh;
        // Điện thoại không chạy hiệu ứng lóa sáng nên không cấp bộ nhớ cho các khung trung gian của nó.
        if (!this.isHandheld) this._resizeBloomTargets(w, h, bw, bh);

        gl.bindTexture(gl.TEXTURE_2D, this.reflTex);
        gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA8, bw, bh, 0, gl.RGBA, gl.UNSIGNED_BYTE, null);
        gl.bindRenderbuffer(gl.RENDERBUFFER, this.reflDepthRbo);
        gl.renderbufferStorage(gl.RENDERBUFFER, gl.DEPTH_COMPONENT24, bw, bh);
        gl.bindFramebuffer(gl.FRAMEBUFFER, this.reflFbo);
        gl.framebufferTexture2D(gl.FRAMEBUFFER, gl.COLOR_ATTACHMENT0, gl.TEXTURE_2D, this.reflTex, 0);
        gl.framebufferRenderbuffer(gl.FRAMEBUFFER, gl.DEPTH_ATTACHMENT, gl.RENDERBUFFER, this.reflDepthRbo);
        this.reflSupported = gl.checkFramebufferStatus(gl.FRAMEBUFFER) === gl.FRAMEBUFFER_COMPLETE;
        gl.bindFramebuffer(gl.FRAMEBUFFER, null);
    }

    _resizeBloomTargets(w, h, bw, bh) {
        const gl = this.gl;
        gl.bindTexture(gl.TEXTURE_2D, this.sceneColorTex);
        gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA8, w, h, 0, gl.RGBA, gl.UNSIGNED_BYTE, null);
        gl.bindTexture(gl.TEXTURE_2D, this.sceneBrightTex);
        gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA8, w, h, 0, gl.RGBA, gl.UNSIGNED_BYTE, null);
        gl.bindRenderbuffer(gl.RENDERBUFFER, this.sceneDepthRbo);
        gl.renderbufferStorage(gl.RENDERBUFFER, gl.DEPTH_COMPONENT24, w, h);

        gl.bindFramebuffer(gl.FRAMEBUFFER, this.sceneFbo);
        gl.framebufferTexture2D(gl.FRAMEBUFFER, gl.COLOR_ATTACHMENT0, gl.TEXTURE_2D, this.sceneColorTex, 0);
        gl.framebufferTexture2D(gl.FRAMEBUFFER, gl.COLOR_ATTACHMENT1, gl.TEXTURE_2D, this.sceneBrightTex, 0);
        gl.framebufferRenderbuffer(gl.FRAMEBUFFER, gl.DEPTH_ATTACHMENT, gl.RENDERBUFFER, this.sceneDepthRbo);
        gl.drawBuffers([gl.COLOR_ATTACHMENT0, gl.COLOR_ATTACHMENT1]);
        const okScene = gl.checkFramebufferStatus(gl.FRAMEBUFFER) === gl.FRAMEBUFFER_COMPLETE;

        gl.bindTexture(gl.TEXTURE_2D, this.bloomTexA);
        gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA8, bw, bh, 0, gl.RGBA, gl.UNSIGNED_BYTE, null);
        gl.bindFramebuffer(gl.FRAMEBUFFER, this.bloomFboA);
        gl.framebufferTexture2D(gl.FRAMEBUFFER, gl.COLOR_ATTACHMENT0, gl.TEXTURE_2D, this.bloomTexA, 0);
        const okA = gl.checkFramebufferStatus(gl.FRAMEBUFFER) === gl.FRAMEBUFFER_COMPLETE;

        gl.bindTexture(gl.TEXTURE_2D, this.bloomTexB);
        gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA8, bw, bh, 0, gl.RGBA, gl.UNSIGNED_BYTE, null);
        gl.bindFramebuffer(gl.FRAMEBUFFER, this.bloomFboB);
        gl.framebufferTexture2D(gl.FRAMEBUFFER, gl.COLOR_ATTACHMENT0, gl.TEXTURE_2D, this.bloomTexB, 0);
        const okB = gl.checkFramebufferStatus(gl.FRAMEBUFFER) === gl.FRAMEBUFFER_COMPLETE;
        this.bloomSupported = okScene && okA && okB;
    }

    _initAtmosphericParticles() {
        const gl = this.gl;
        const baseArr = [];
        const metaArr = [];
        let s = 20261204;
        const rnd = () => {
            s = (s * 1664525 + 1013904223) >>> 0;
            return (s & 0xffffff) / 0x1000000;
        };

        // 150 Floating Crimson Rose Petals across Wedding Plaza, Foyer & Ballroom
        for (let i = 0; i < 150; i++) {
            const px = (rnd() - 0.5) * 20.0;
            const pz = -10.5 + rnd() * 38.0;
            baseArr.push(px, 2.5, pz, rnd());
            metaArr.push(0.0, 0.7 + rnd() * 0.7, 0.065 + rnd() * 0.045, rnd());
        }
        // 130 Shimmering Golden Stardust Bokeh motes near Chandeliers & Runway
        for (let i = 0; i < 130; i++) {
            const px = (rnd() - 0.5) * 17.5;
            const pz = -11.0 + rnd() * 34.0;
            baseArr.push(px, 2.0, pz, rnd());
            metaArr.push(1.0, 0.6 + rnd() * 0.8, 0.055 + rnd() * 0.055, rnd());
        }
        // 240 Ballistic Golden Cold Spark Fountain particles anchored at the 4 Expanded Grand Stage Spark Machines!
        const sparkAnchors = [
            [-1.68, 0.70, -4.32], [1.68, 0.70, -4.32],
            [-3.25, 0.90, -6.76], [3.25, 0.90, -6.76],
        ];
        for (let i = 0; i < 240; i++) {
            const anc = sparkAnchors[i % 4];
            baseArr.push(anc[0], anc[1], anc[2], rnd());
            metaArr.push(2.0, 0.75 + rnd() * 0.55, 0.048 + rnd() * 0.036, rnd());
        }
        // 360 3D Skyline Celebration Firework Shells bursting right above the Wedding Palace & Downtown Skyline!
        const fwCenters = [
            [-24.0, 24.5, -24.0, 0.00], [2.0, 27.5, -28.0, 0.34], [26.0, 25.0, -22.0, 0.67],
            [-14.0, 22.0, -6.0, 0.18], [18.0, 23.0, -4.0, 0.52], [-4.0, 26.5, -18.0, 0.84],
        ];
        for (let i = 0; i < 360; i++) {
            const fw = fwCenters[i % 6];
            baseArr.push(fw[0], fw[1], fw[2], fw[3]);
            metaArr.push(3.0, 0.85 + (i % 6) * 0.05, 0.68 + rnd() * 0.42, rnd());
        }

        this.particleCount = baseArr.length / 4;
        this.particleVao = gl.createVertexArray();
        gl.bindVertexArray(this.particleVao);

        const bBuf = gl.createBuffer();
        gl.bindBuffer(gl.ARRAY_BUFFER, bBuf);
        gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(baseArr), gl.STATIC_DRAW);
        gl.enableVertexAttribArray(0);
        gl.vertexAttribPointer(0, 4, gl.FLOAT, false, 0, 0);

        const mBuf = gl.createBuffer();
        gl.bindBuffer(gl.ARRAY_BUFFER, mBuf);
        gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(metaArr), gl.STATIC_DRAW);
        gl.enableVertexAttribArray(1);
        gl.vertexAttribPointer(1, 4, gl.FLOAT, false, 0, 0);

        gl.bindVertexArray(null);
    }

    _buildClubMeshVao(positions, normals, uvs, indices) {
        const gl = this.gl;
        const vao = gl.createVertexArray();
        gl.bindVertexArray(vao);

        const pBuf = gl.createBuffer();
        gl.bindBuffer(gl.ARRAY_BUFFER, pBuf);
        gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(positions), gl.STATIC_DRAW);
        gl.enableVertexAttribArray(0);
        gl.vertexAttribPointer(0, 3, gl.FLOAT, false, 0, 0);

        const nBuf = gl.createBuffer();
        gl.bindBuffer(gl.ARRAY_BUFFER, nBuf);
        gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(normals), gl.STATIC_DRAW);
        gl.enableVertexAttribArray(1);
        gl.vertexAttribPointer(1, 3, gl.FLOAT, false, 0, 0);

        const uvBuf = gl.createBuffer();
        gl.bindBuffer(gl.ARRAY_BUFFER, uvBuf);
        gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(uvs), gl.STATIC_DRAW);
        gl.enableVertexAttribArray(2);
        gl.vertexAttribPointer(2, 2, gl.FLOAT, false, 0, 0);

        const iBuf = gl.createBuffer();
        gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, iBuf);
        gl.bufferData(gl.ELEMENT_ARRAY_BUFFER, new Uint16Array(indices), gl.STATIC_DRAW);

        gl.bindVertexArray(null);
        return { vao, count: indices.length };
    }

    _initDjClubLights() {
        // 1. Soft Volumetric Moving-Head Cone / Laser Cylinder along +Y (y ∈ [0, 1], r0 -> r1)
        const makeTaperedTube = (segs, r0, r1) => {
            const pos = [], norm = [], uv = [], idx = [];
            for (let i = 0; i <= segs; i++) {
                const u = i / segs;
                const a = u * Math.PI * 2;
                const ca = Math.cos(a), sa = Math.sin(a);
                pos.push(ca * r0, 0.0, sa * r0, ca * r1, 1.0, sa * r1);
                norm.push(ca, 0.0, sa, ca, 0.0, sa);
                uv.push(u, 0.0, u, 1.0);
            }
            for (let i = 0; i < segs; i++) {
                const k = i * 2;
                idx.push(k, k + 1, k + 2, k + 2, k + 1, k + 3);
            }
            return this._buildClubMeshVao(pos, norm, uv, idx);
        };

        // 2. Smooth Horizontal Neon Halo Ring (Torus in XZ plane, major R=1.0, tube r=0.024)
        const makeTorusRing = (uSegs, vSegs, R, r) => {
            const pos = [], norm = [], uv = [], idx = [];
            for (let iu = 0; iu <= uSegs; iu++) {
                const u = iu / uSegs;
                const phi = u * Math.PI * 2;
                const cp = Math.cos(phi), sp = Math.sin(phi);
                for (let iv = 0; iv <= vSegs; iv++) {
                    const v = iv / vSegs;
                    const th = v * Math.PI * 2;
                    const ct = Math.cos(th), st = Math.sin(th);
                    const rad = R + r * ct;
                    pos.push(rad * cp, r * st, rad * sp);
                    norm.push(ct * cp, st, ct * sp);
                    uv.push(v, u);
                }
            }
            const stride = vSegs + 1;
            for (let iu = 0; iu < uSegs; iu++) {
                for (let iv = 0; iv < vSegs; iv++) {
                    const a = iu * stride + iv;
                    const b = a + stride;
                    idx.push(a, b, a + 1, a + 1, b, b + 1);
                }
            }
            return this._buildClubMeshVao(pos, norm, uv, idx);
        };

        // 3. Faceted Crystal Mirror Disco Ball UV Sphere (radius 1.0)
        const makeDiscoSphere = (lonSegs, latSegs) => {
            const pos = [], norm = [], uv = [], idx = [];
            for (let iy = 0; iy <= latSegs; iy++) {
                const v = iy / latSegs;
                const phi = v * Math.PI;
                const sp = Math.sin(phi), cp = Math.cos(phi);
                for (let ix = 0; ix <= lonSegs; ix++) {
                    const u = ix / lonSegs;
                    const th = u * Math.PI * 2;
                    const nx = sp * Math.cos(th), ny = cp, nz = sp * Math.sin(th);
                    pos.push(nx, ny, nz);
                    norm.push(nx, ny, nz);
                    uv.push(u, v);
                }
            }
            const stride = lonSegs + 1;
            for (let iy = 0; iy < latSegs; iy++) {
                for (let ix = 0; ix < lonSegs; ix++) {
                    const a = iy * stride + ix;
                    const b = a + stride;
                    idx.push(a, b, a + 1, a + 1, b, b + 1);
                }
            }
            return this._buildClubMeshVao(pos, norm, uv, idx);
        };

        this.djClubMeshes = {
            cone: makeTaperedTube(18, 0.06, 1.0),
            laser: makeTaperedTube(8, 0.25, 1.0),
            tube: makeTaperedTube(12, 1.0, 1.0),
            ring: makeTorusRing(42, 8, 1.0, 0.022),
            discoBall: makeDiscoSphere(24, 14),
        };
        this._djMatTmp = new Float32Array(16);
    }

    _mat4AimBeam(out, ox, oy, oz, dx, dy, dz, len, rad) {
        const dLen = Math.hypot(dx, dy, dz) || 1;
        const ux = dx / dLen, uy = dy / dLen, uz = dz / dLen;
        let rx, ry, rz;
        if (Math.abs(uy) > 0.92) {
            // cross([1,0,0], u) = (0, -uz, uy)
            rx = 0; ry = -uz; rz = uy;
        } else {
            // cross([0,1,0], u) = (uz, 0, -ux)
            rx = uz; ry = 0; rz = -ux;
        }
        const rLen = Math.hypot(rx, ry, rz) || 1;
        rx /= rLen; ry /= rLen; rz /= rLen;
        // fwd = cross(u, right)
        const fx = uy * rz - uz * ry;
        const fy = uz * rx - ux * rz;
        const fz = ux * ry - uy * rx;

        out[0] = rx * rad;  out[1] = ry * rad;  out[2] = rz * rad;  out[3] = 0;
        out[4] = ux * len;  out[5] = uy * len;  out[6] = uz * len;  out[7] = 0;
        out[8] = fx * rad;  out[9] = fy * rad;  out[10] = fz * rad; out[11] = 0;
        out[12] = ox;       out[13] = oy;       out[14] = oz;       out[15] = 1;
        return out;
    }

    _renderDjClubLights(viewProjMat, renderCamPos, serverSec, djMix) {
        if (!this.djClubMeshes || !this.djClubProg || djMix <= 0.01) return 0;
        const gl = this.gl;
        const u = this.djClubUniforms;
        const m = this._djMatTmp;
        let draws = 0;

        const palette = [
            [0.04, 0.90, 1.00], // Electric Cyan
            [1.00, 0.12, 0.64], // Hot Bar Magenta
            [0.64, 0.18, 1.00], // Neon Ultraviolet
            [1.00, 0.76, 0.14], // Champagne Laser Gold
            [0.08, 0.98, 0.66], // Emerald Club Mint
            [0.18, 0.42, 1.00], // Royal Cyber Blue
        ];
        const samplePal = (phase) => {
            const p = ((phase % palette.length) + palette.length) % palette.length;
            const i0 = Math.floor(p);
            const i1 = (i0 + 1) % palette.length;
            const f = p - i0;
            const c0 = palette[i0], c1 = palette[i1];
            return [
                c0[0] + (c1[0] - c0[0]) * f,
                c0[1] + (c1[1] - c0[1]) * f,
                c0[2] + (c1[2] - c0[2]) * f,
            ];
        };

        const beatKick = Math.pow(0.5 + 0.5 * Math.sin(serverSec * 12.985), 3.0);
        const hueCycle = serverSec * 0.42;

        gl.useProgram(this.djClubProg);
        gl.uniformMatrix4fv(u.u_viewProj, false, viewProjMat);
        gl.uniform3fv(u.u_cameraPos, renderCamPos);
        gl.uniform1f(u.u_time, serverSec);
        gl.enable(gl.DEPTH_TEST);
        gl.disable(gl.CULL_FACE);

        // A. Spinning 3D Crystal Mirror Disco Ball suspended above the dance floor!
        {
            const ang = serverSec * 0.42;
            const ca = Math.cos(ang), sa = Math.sin(ang);
            const r = 0.36;
            m.fill(0);
            m[0] = ca * r; m[2] = -sa * r;
            m[5] = r;
            m[8] = sa * r; m[10] = ca * r;
            m[12] = 0.0; m[13] = 4.25; m[14] = -1.6; m[15] = 1.0;

            gl.depthMask(true);
            gl.enable(gl.BLEND);
            gl.blendFuncSeparate(gl.SRC_ALPHA, gl.ONE_MINUS_SRC_ALPHA, gl.ONE, gl.ONE_MINUS_SRC_ALPHA);
            gl.uniformMatrix4fv(u.u_model, false, m);
            gl.uniform3fv(u.u_color, samplePal(hueCycle));
            gl.uniform3fv(u.u_color2, samplePal(hueCycle + 2.2));
            gl.uniform1f(u.u_opacity, Math.min(1.0, djMix));
            gl.uniform1f(u.u_phase, 0.0);
            gl.uniform1i(u.u_style, 3);
            gl.bindVertexArray(this.djClubMeshes.discoBall.vao);
            gl.drawElements(gl.TRIANGLES, this.djClubMeshes.discoBall.count, gl.UNSIGNED_SHORT, 0);
            draws++;
        }

        // Switch to true additive club light compositing (shines vividly in front of BOTH 3D scene & YouTube LED screen!)
        gl.depthMask(false);
        gl.enable(gl.BLEND);
        gl.blendFuncSeparate(gl.SRC_ALPHA, gl.ONE, gl.ZERO, gl.ONE);

        // B. 12 VIP Sky-Bar Vertical Neon Wall Light Tubes cleanly aligned with the Fluted Gold Pilaster Columns!
        gl.uniform1i(u.u_style, 2);
        gl.bindVertexArray(this.djClubMeshes.tube.vao);
        const wallZs = [-6.80, -3.65, 0.80, 3.20, 6.00, 8.40];
        for (let side = 0; side < 2; side++) {
            const wx = side === 0 ? -8.94 : 8.94;
            for (let wi = 0; wi < wallZs.length; wi++) {
                const wz = wallZs[wi];
                const ph = wi * 0.95 + side * 2.4;
                const c1 = samplePal(hueCycle + wi * 0.68 + side * 1.8);
                const c2 = samplePal(hueCycle + wi * 0.68 + side * 1.8 + 1.6);
                gl.uniform3fv(u.u_color, c1);
                gl.uniform3fv(u.u_color2, c2);
                gl.uniform1f(u.u_phase, ph);

                // Inner crisp neon core tube
                this._mat4AimBeam(m, wx, 0.35, wz, 0, 1, 0, 3.85, 0.036);
                gl.uniformMatrix4fv(u.u_model, false, m);
                gl.uniform1f(u.u_opacity, 0.92 * djMix);
                gl.drawElements(gl.TRIANGLES, this.djClubMeshes.tube.count, gl.UNSIGNED_SHORT, 0);
                draws++;

                // Outer soft neon light halo column
                this._mat4AimBeam(m, wx, 0.30, wz, 0, 1, 0, 3.95, 0.14);
                gl.uniformMatrix4fv(u.u_model, false, m);
                gl.uniform1f(u.u_opacity, (0.22 + 0.12 * beatKick) * djMix);
                gl.drawElements(gl.TRIANGLES, this.djClubMeshes.tube.count, gl.UNSIGNED_SHORT, 0);
                draws++;
            }
        }

        // Front Stage Lip Horizontal Neon Accent Strips (flanking the widened 3.40m Grand Stage staircase!)
        const stageStrips = [
            { ox: -6.65, oy: 0.64, oz: -6.64, dx: 1, len: 4.92, ph: 0.4 },
            { ox: 1.73, oy: 0.64, oz: -6.64, dx: 1, len: 4.92, ph: 2.8 },
        ];
        for (const st of stageStrips) {
            this._mat4AimBeam(m, st.ox, st.oy, st.oz, st.dx, 0, 0, st.len, 0.032);
            gl.uniformMatrix4fv(u.u_model, false, m);
            gl.uniform3fv(u.u_color, samplePal(hueCycle + st.ph));
            gl.uniform3fv(u.u_color2, samplePal(hueCycle + st.ph + 1.8));
            gl.uniform1f(u.u_phase, st.ph);
            gl.uniform1f(u.u_opacity, (0.78 + 0.22 * beatKick) * djMix);
            gl.drawElements(gl.TRIANGLES, this.djClubMeshes.tube.count, gl.UNSIGNED_SHORT, 0);
            draws++;
        }

        // C. 2 Overhead Glowing Neon Ceiling Club Halo Rings!
        gl.bindVertexArray(this.djClubMeshes.ring.vao);
        const rings = [
            { x: 0.0, y: 4.54, z: -1.6, r: 2.35, ph: 0.0 },
            { x: 0.0, y: 4.62, z: 6.4, r: 2.15, ph: 2.5 },
        ];
        for (const rg of rings) {
            const ang = serverSec * 0.55 + rg.ph;
            const ca = Math.cos(ang), sa = Math.sin(ang);
            m.fill(0);
            m[0] = ca * rg.r; m[2] = -sa * rg.r;
            m[5] = rg.r;
            m[8] = sa * rg.r; m[10] = ca * rg.r;
            m[12] = rg.x; m[13] = rg.y; m[14] = rg.z; m[15] = 1.0;
            gl.uniformMatrix4fv(u.u_model, false, m);
            gl.uniform3fv(u.u_color, samplePal(hueCycle + rg.ph));
            gl.uniform3fv(u.u_color2, samplePal(hueCycle + rg.ph + 2.2));
            gl.uniform1f(u.u_phase, rg.ph);
            gl.uniform1f(u.u_opacity, (0.68 + 0.28 * beatKick) * djMix);
            gl.drawElements(gl.TRIANGLES, this.djClubMeshes.ring.count, gl.UNSIGNED_SHORT, 0);
            draws++;
        }

        // D. 8 Sweeping Volumetric Moving-Head Club Searchlight Cones (Synced 1:1 with PBR spotlight pools!)
        gl.uniform1i(u.u_style, 0);
        gl.bindVertexArray(this.djClubMeshes.cone.vao);
        const searchlights = [
            // 4 Stage Truss Moving-Heads
            { o: [-5.0, 4.68, -9.2], t: [Math.sin(serverSec * 1.35) * 5.2, 0.0, -3.5 + Math.cos(serverSec * 0.92) * 5.5], p: 0.0, rad: 1.55 },
            { o: [ 5.0, 4.68, -9.2], t: [-Math.sin(serverSec * 1.28 + 1.1) * 5.2, 0.0, -3.0 + Math.sin(serverSec * 0.88) * 5.5], p: 1.2, rad: 1.55 },
            { o: [-2.2, 4.74, -9.8], t: [Math.cos(serverSec * 1.45) * 4.5, 0.0, -1.5 + Math.sin(serverSec * 1.10) * 5.2], p: 2.3, rad: 1.35 },
            { o: [ 2.2, 4.74, -9.8], t: [-Math.cos(serverSec * 1.45) * 4.5, 0.0, -1.5 + Math.cos(serverSec * 1.05) * 5.2], p: 3.4, rad: 1.35 },
            // 4 Mid-Ballroom Truss Moving-Heads
            { o: [-5.2, 4.76,  1.2], t: [Math.cos(serverSec * 1.18) * 5.6, 0.0, 3.8 + Math.sin(serverSec * 1.05) * 5.2], p: 2.0, rad: 1.65 },
            { o: [ 5.2, 4.76,  1.2], t: [-Math.cos(serverSec * 1.24 + 0.8) * 5.6, 0.0, 4.2 - Math.sin(serverSec * 0.96) * 5.2], p: 3.5, rad: 1.65 },
            { o: [-5.4, 4.76,  7.6], t: [Math.sin(serverSec * 1.05) * 4.8, 0.0, 2.2 + Math.cos(serverSec * 0.85) * 4.2], p: 4.6, rad: 1.50 },
            { o: [ 5.4, 4.76,  7.6], t: [-Math.sin(serverSec * 1.05 + 0.9) * 4.8, 0.0, 2.2 - Math.cos(serverSec * 0.85) * 4.2], p: 0.7, rad: 1.50 },
        ];
        for (let i = 0; i < searchlights.length; i++) {
            const sl = searchlights[i];
            const dx = sl.t[0] - sl.o[0];
            const dy = sl.t[1] - sl.o[1];
            const dz = sl.t[2] - sl.o[2];
            const dist = Math.hypot(dx, dy, dz) || 1;
            this._mat4AimBeam(m, sl.o[0], sl.o[1], sl.o[2], dx, dy, dz, Math.min(dist * 1.05, 13.5), sl.rad);
            gl.uniformMatrix4fv(u.u_model, false, m);
            gl.uniform3fv(u.u_color, samplePal(hueCycle + sl.p));
            gl.uniform3fv(u.u_color2, samplePal(hueCycle + sl.p + 1.5));
            gl.uniform1f(u.u_phase, sl.p * 1.7);
            gl.uniform1f(u.u_opacity, (0.20 + 0.11 * beatKick) * djMix);
            gl.drawElements(gl.TRIANGLES, this.djClubMeshes.cone.count, gl.UNSIGNED_SHORT, 0);
            draws++;
        }

        // E. 14 Razor-Sharp Sweeping Concert Laser Fan Rays across the Ballroom Airspace!
        gl.uniform1i(u.u_style, 1);
        gl.bindVertexArray(this.djClubMeshes.laser.vao);
        // 8 Center Overhead Liquid-Sky Fan Rays shooting out from above the DJ Booth
        const fanTiltY = -0.18 + Math.sin(serverSec * 1.45) * 0.13;
        const fanSweepX = Math.sin(serverSec * 0.92) * 0.28;
        const cLaserMain = samplePal(hueCycle * 1.35);
        for (let k = 0; k < 8; k++) {
            const spread = ((k / 7) - 0.5) * 1.28 + fanSweepX;
            const dx = Math.sin(spread);
            const dy = fanTiltY - Math.abs(spread) * 0.04;
            const dz = Math.cos(spread);
            this._mat4AimBeam(m, 0.0, 4.56, -10.25, dx, dy, dz, 17.5, 0.044);
            gl.uniformMatrix4fv(u.u_model, false, m);
            gl.uniform3fv(u.u_color, cLaserMain);
            gl.uniform3fv(u.u_color2, cLaserMain);
            gl.uniform1f(u.u_phase, k * 0.85);
            gl.uniform1f(u.u_opacity, (0.56 + 0.30 * beatKick) * djMix);
            gl.drawElements(gl.TRIANGLES, this.djClubMeshes.laser.count, gl.UNSIGNED_SHORT, 0);
            draws++;
        }
        // 3 Left + 3 Right Cross-Hatch Laser Rays
        const sidePods = [
            { x: -4.5, y: 4.52, z: -9.85, baseYaw: 0.38, cOff: 1.5 },
            { x:  4.5, y: 4.52, z: -9.85, baseYaw: -0.38, cOff: 3.6 },
        ];
        for (const pod of sidePods) {
            const pCol = samplePal(hueCycle * 1.35 + pod.cOff);
            for (let j = 0; j < 3; j++) {
                const ang = pod.baseYaw + (j - 1) * 0.24 + Math.cos(serverSec * 1.65 + j * 0.9 + pod.cOff) * 0.22;
                const dy = -0.22 + Math.sin(serverSec * 1.8 + j * 1.2) * 0.09;
                this._mat4AimBeam(m, pod.x, pod.y, pod.z, Math.sin(ang), dy, Math.cos(ang), 16.5, 0.042);
                gl.uniformMatrix4fv(u.u_model, false, m);
                gl.uniform3fv(u.u_color, pCol);
                gl.uniform3fv(u.u_color2, pCol);
                gl.uniform1f(u.u_phase, j * 1.3 + pod.cOff);
                gl.uniform1f(u.u_opacity, (0.52 + 0.28 * beatKick) * djMix);
                gl.drawElements(gl.TRIANGLES, this.djClubMeshes.laser.count, gl.UNSIGNED_SHORT, 0);
                draws++;
            }
        }

        gl.depthMask(true);
        gl.disable(gl.BLEND);
        return draws;
    }

    _initLiveStreamCanvas() {
        const c = document.createElement('canvas');
        c.width = 640;
        c.height = 360;
        this.liveCanvas = c;
        this.liveCtx = c.getContext('2d');
        const gl = this.gl;
        this.liveTex = gl.createTexture();
        gl.bindTexture(gl.TEXTURE_2D, this.liveTex);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);

        // Dedicated Right LED 16:9 Cinema Backdrop & Direct MP4 Texture (Left LED stays default unless Livestream!)
        this.rightLedVideoTex = gl.createTexture();
        gl.bindTexture(gl.TEXTURE_2D, this.rightLedVideoTex);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);

        const fb = document.createElement('canvas');
        fb.width = 640;
        fb.height = 360;
        const fctx = fb.getContext('2d');
        const fg = fctx.createLinearGradient(0, 0, 640, 360);
        fg.addColorStop(0, '#14080d');
        fg.addColorStop(0.5, '#260d17');
        fg.addColorStop(1, '#12070c');
        fctx.fillStyle = fg;
        fctx.fillRect(0, 0, 640, 360);
        fctx.strokeStyle = 'rgba(228, 191, 110, 0.55)';
        fctx.lineWidth = 4;
        fctx.strokeRect(14, 14, 612, 332);
        fctx.fillStyle = 'rgba(248, 226, 174, 0.85)';
        fctx.font = '600 22px "Times New Roman", serif';
        fctx.textAlign = 'center';
        fctx.fillText('▶  VIDEO KỶ NIỆM ĐÁM CƯỚI', 320, 186);
        this.rightLedFallbackTex = gl.createTexture();
        gl.bindTexture(gl.TEXTURE_2D, this.rightLedFallbackTex);
        gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, fb);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
    }

    setRightLedVideoSource(mode, videoEl = null) {
        const nextMode = (mode === 'youtube' || mode === 'mp4') ? mode : 'default';
        this.rightLedVideoMode = nextMode;
        this.rightLedVideoEl = nextMode === 'mp4' ? videoEl : null;
        this.rightLedMp4TextureReady = false;
        this.rightLedMp4CorsBlocked = false;
        if (nextMode === 'default') {
            this.onUpdateRightLedScreen({
                visible: false,
                liveOverride: Boolean(this.liveStreamActive),
                mode: 'default',
                useDomOverlay: false,
            });
        }
    }

    _updateRightLedMp4Texture() {
        if (this.rightLedVideoMode !== 'mp4' || !this.rightLedVideoEl || this.rightLedMp4CorsBlocked) return;
        if (this.liveStreamActive) return;
        if (this.rightLedVideoEl.readyState < 2) return;
        const nowMs = performance.now();
        if (nowMs - this.lastRightLedVideoUpdateMs < 33) return;
        this.lastRightLedVideoUpdateMs = nowMs;
        try {
            const gl = this.gl;
            gl.bindTexture(gl.TEXTURE_2D, this.rightLedVideoTex);
            gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, this.rightLedVideoEl);
            this.rightLedMp4TextureReady = true;
        } catch (_) {
            // External MP4 lacks CORS headers -> seamlessly fall back to exact 3D matrix3d <video> projection!
            this.rightLedMp4CorsBlocked = true;
            this.rightLedMp4TextureReady = false;
        }
    }

    _solveQuadHomographyMatrix3d(w, h, pts) {
        // Exact 8-DOF planar projective homography mapping (0,0),(w,0),(0,h),(w,h) -> 4 viewport pixels via partial-pivot Gaussian elimination
        const src = [[0, 0], [w, 0], [0, h], [w, h]];
        const A = [];
        const b = [];
        for (let i = 0; i < 4; i++) {
            const [u, v] = src[i];
            const [x, y] = pts[i];
            A.push([u, v, 1, 0, 0, 0, -u * x, -v * x]);
            b.push(x);
            A.push([0, 0, 0, u, v, 1, -u * y, -v * y]);
            b.push(y);
        }
        const n = 8;
        for (let col = 0; col < n; col++) {
            let maxRow = col;
            let maxVal = Math.abs(A[col][col]);
            for (let r = col + 1; r < n; r++) {
                const av = Math.abs(A[r][col]);
                if (av > maxVal) { maxVal = av; maxRow = r; }
            }
            if (maxVal < 1e-9) return null;
            if (maxRow !== col) {
                const tmpR = A[col]; A[col] = A[maxRow]; A[maxRow] = tmpR;
                const tmpB = b[col]; b[col] = b[maxRow]; b[maxRow] = tmpB;
            }
            const piv = A[col][col];
            for (let r = col + 1; r < n; r++) {
                const factor = A[r][col] / piv;
                if (Math.abs(factor) < 1e-12) continue;
                for (let c = col; c < n; c++) A[r][c] -= factor * A[col][c];
                b[r] -= factor * b[col];
            }
        }
        const x = new Float64Array(n);
        for (let r = n - 1; r >= 0; r--) {
            let sum = b[r];
            for (let c = r + 1; c < n; c++) sum -= A[r][c] * x[c];
            x[r] = sum / A[r][r];
            if (!Number.isFinite(x[r])) return null;
        }
        // Column-major CSS matrix3d for 3x3 homography [[x0,x1,x2],[x3,x4,x5],[x6,x7,1]]
        const f = (v) => v.toFixed(7);
        return `matrix3d(${f(x[0])},${f(x[3])},0,${f(x[6])},${f(x[1])},${f(x[4])},0,${f(x[7])},0,0,1,0,${f(x[2])},${f(x[5])},0,1)`;
    }

    _projectRightLedScreen(viewProjMat, renderCamPos, nowMs) {
        const shoutoutLive = Boolean(this.ledShoutout && nowMs < this.ledShoutout.untilMs);
        const liveOverride = Boolean(this.liveStreamActive || shoutoutLive);
        const needsDomOverlay = (this.rightLedVideoMode === 'youtube')
            || (this.rightLedVideoMode === 'mp4' && this.rightLedMp4CorsBlocked);

        const emit = (payload) => {
            this.onUpdateRightLedScreen(payload);
            return payload;
        };

        if (this.rightLedVideoMode === 'default') {
            return emit({ visible: false, liveOverride, mode: 'default', useDomOverlay: false });
        }
        if (liveOverride) {
            // Livestream or VIP Shoutout takes priority across BOTH LED screens!
            return emit({ visible: false, liveOverride: true, mode: this.rightLedVideoMode, useDomOverlay: needsDomOverlay });
        }
        if (!this.rightLedNode) {
            this.rightLedNode = this.nodes.find((n) => n.name === 'LED_Screen_Right_16x9_Surface') || null;
        }
        if (!this.rightLedNode) {
            return emit({ visible: false, liveOverride: false, mode: this.rightLedVideoMode, useDomOverlay: needsDomOverlay });
        }

        const wm = this.rightLedNode.worldMat;
        const transformPt = (lx, ly, lz) => [
            wm[0] * lx + wm[4] * ly + wm[8] * lz + wm[12],
            wm[1] * lx + wm[5] * ly + wm[9] * lz + wm[13],
            wm[2] * lx + wm[6] * ly + wm[10] * lz + wm[14],
        ];
        const center = transformPt(0, 0, 0.056);
        // Front face normal (+Z local)
        const nLen = Math.hypot(wm[8], wm[9], wm[10]) || 1;
        const nx = wm[8] / nLen, ny = wm[9] / nLen, nz = wm[10] / nLen;
        const vx = renderCamPos[0] - center[0];
        const vy = renderCamPos[1] - center[1];
        const vz = renderCamPos[2] - center[2];
        const dist = Math.hypot(vx, vy, vz) || 1;
        const facingDot = (nx * vx + ny * vy + nz * vz) / dist;

        // With hardware WebGL alpha punch-through compositing behind canvas, the 3D gold bezel, walls & avatars clip cleanly!
        const insideBallroom = renderCamPos[2] < 13.55 && Math.abs(renderCamPos[0]) < 9.45;
        const lookingThroughOpenGate = renderCamPos[2] >= 13.55 && renderCamPos[2] < 24.5 && Math.abs(renderCamPos[0]) < 5.5;
        if (facingDot <= 0.08 || (!insideBallroom && !lookingThroughOpenGate)) {
            return emit({ visible: false, liveOverride: false, mode: this.rightLedVideoMode, useDomOverlay: needsDomOverlay, dist_m: Number(dist.toFixed(1)) });
        }

        const rectW = this._canvasClientW || this.canvas.clientWidth || 0;
        const rectH = this._canvasClientH || this.canvas.clientHeight || 0;
        if (rectW < 40 || rectH < 40) return null;
        const rect = { width: rectW, height: rectH };

        // Tuck 1.4cm behind the solid 3D gold frame bezel (hardware depth buffer clips frame & avatars with 0px gap!)
        const localCorners = [
            [-1.564,  0.884, 0.054], // TL
            [ 1.564,  0.884, 0.054], // TR
            [-1.564, -0.884, 0.054], // BL
            [ 1.564, -0.884, 0.054], // BR
        ];
        const scrPts = [];
        let minX = Infinity, maxX = -Infinity, minY = Infinity, maxY = -Infinity;
        for (const [lx, ly, lz] of localCorners) {
            const [wx, wy, wz] = transformPt(lx, ly, lz);
            const cx = viewProjMat[0] * wx + viewProjMat[4] * wy + viewProjMat[8] * wz + viewProjMat[12];
            const cy = viewProjMat[1] * wx + viewProjMat[5] * wy + viewProjMat[9] * wz + viewProjMat[13];
            const cw = viewProjMat[3] * wx + viewProjMat[7] * wy + viewProjMat[11] * wz + viewProjMat[15];
            if (cw <= 0.35) {
                return emit({ visible: false, liveOverride: false, mode: this.rightLedVideoMode, useDomOverlay: needsDomOverlay, dist_m: Number(dist.toFixed(1)) });
            }
            const sx = ((cx / cw) * 0.5 + 0.5) * rect.width;
            const sy = (0.5 - (cy / cw) * 0.5) * rect.height;
            scrPts.push([sx, sy]);
            if (sx < minX) minX = sx;
            if (sx > maxX) maxX = sx;
            if (sy < minY) minY = sy;
            if (sy > maxY) maxY = sy;
        }

        const spanW = maxX - minX;
        const spanH = maxY - minY;
        const overlapsViewport = maxX > 0 && minX < rect.width && maxY > 0 && minY < rect.height;
        if (!overlapsViewport || spanW < 28 || spanH < 18) {
            return emit({ visible: false, liveOverride: false, mode: this.rightLedVideoMode, useDomOverlay: needsDomOverlay, dist_m: Number(dist.toFixed(1)) });
        }

        const matrix3d = needsDomOverlay ? this._solveQuadHomographyMatrix3d(640, 360, scrPts) : null;
        const topCenter = {
            x: (scrPts[0][0] + scrPts[1][0]) * 0.5,
            y: Math.max(66, Math.min(scrPts[0][1], scrPts[1][1]) - 8),
        };
        const bottomCenter = {
            x: (scrPts[2][0] + scrPts[3][0]) * 0.5,
            y: Math.max(scrPts[2][1], scrPts[3][1]) + 10,
        };
        return emit({
            visible: true,
            liveOverride: false,
            mode: this.rightLedVideoMode,
            useDomOverlay: needsDomOverlay && Boolean(matrix3d),
            matrix3d,
            topCenter,
            bottomCenter,
            dist_m: Number(dist.toFixed(1)),
            spanW: Math.round(spanW),
        });
    }

    _updateLiveStreamTexture(nowSec) {
        const nowMs = performance.now();
        const shoutoutActive = Boolean(this.ledShoutout && nowMs < this.ledShoutout.untilMs);
        if (!this.liveStreamActive && !shoutoutActive) return;

        const throttleMs = (this.liveStreamActive && this.liveVideoEl && this.liveVideoEl.readyState >= 2) ? 45 : 220;
        if (nowMs - this.lastLiveCanvasUpdateMs < throttleMs) return;
        this.lastLiveCanvasUpdateMs = nowMs;

        const ctx = this.liveCtx;
        const w = 640, h = 360;

        if (this.liveStreamActive && this.liveVideoEl && this.liveVideoEl.readyState >= 2) {
            ctx.drawImage(this.liveVideoEl, 0, 0, w, h);
            this._drawLiveOverlayBadge(ctx, w, h);
        } else if (this.liveStreamActive && this.liveFrameImage) {
            ctx.drawImage(this.liveFrameImage, 0, 0, w, h);
            this._drawLiveOverlayBadge(ctx, w, h);
        } else if (shoutoutActive) {
            const grad = ctx.createLinearGradient(0, 0, w, h);
            grad.addColorStop(0, '#2c0711');
            grad.addColorStop(0.5, '#681227');
            grad.addColorStop(1, '#1e060c');
            ctx.fillStyle = grad;
            ctx.fillRect(0, 0, w, h);
            ctx.strokeStyle = '#E8C680';
            ctx.lineWidth = 4;
            ctx.strokeRect(20, 18, w - 40, h - 36);
            ctx.fillStyle = '#F5D08A';
            ctx.font = 'bold 16px "Segoe UI", system-ui, sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText('✨ VINH DANH LỜI CHÚC VIP TRÊN SÂN KHẤU ✨', w / 2, 74);
            ctx.fillStyle = '#FFFFFF';
            ctx.font = 'bold 26px "Times New Roman", serif';
            ctx.fillText(String(this.ledShoutout.senderName || 'Khách Quý').slice(0, 40), w / 2, 132);
            ctx.fillStyle = '#F9EEDB';
            ctx.font = 'italic 20px "Times New Roman", serif';
            const wish = String(this.ledShoutout.wishText || 'Chúc đôi uyên ương trăm năm hạnh phúc!').slice(0, 120);
            const mid = Math.ceil(wish.length / 2);
            const splitIdx = wish.length > 46 ? wish.indexOf(' ', Math.max(20, mid - 12)) : -1;
            if (splitIdx > 0) {
                ctx.fillText(`"${wish.slice(0, splitIdx)}`, w / 2, 200);
                ctx.fillText(`${wish.slice(splitIdx + 1)}"`, w / 2, 236);
            } else {
                ctx.fillText(`"${wish}"`, w / 2, 212);
            }
            ctx.fillStyle = '#D4AF37';
            ctx.font = '13px "Segoe UI", system-ui, sans-serif';
            ctx.fillText(this.coupleTitle, w / 2, 314);
            ctx.textAlign = 'start';
        } else {
            const grad = ctx.createLinearGradient(0, 0, w, h);
            grad.addColorStop(0, '#3D0A14');
            grad.addColorStop(0.5, '#6B1324');
            grad.addColorStop(1, '#24080E');
            ctx.fillStyle = grad;
            ctx.fillRect(0, 0, w, h);

            ctx.fillStyle = 'rgba(232, 198, 128, 0.35)';
            for (let i = 0; i < 18; i++) {
                const px = ((i * 97 + nowSec * 42) % w);
                const py = ((i * 53 + Math.sin(nowSec * 1.5 + i) * 40 + h) % h);
                ctx.beginPath();
                ctx.arc(px, py, 3 + (i % 4), 0, Math.PI * 2);
                ctx.fill();
            }
            ctx.strokeStyle = '#D4AF37';
            ctx.lineWidth = 3;
            ctx.strokeRect(26, 22, w - 52, h - 44);
            this._drawLiveOverlayBadge(ctx, w, h);

            ctx.fillStyle = '#F7EFE6';
            ctx.font = 'bold 21px "Times New Roman", serif';
            ctx.textAlign = 'center';
            ctx.fillText(this.coupleTitle, w / 2, 152);
            ctx.fillStyle = '#E8C680';
            ctx.font = '15px "Segoe UI", system-ui, sans-serif';
            ctx.fillText(this.liveTitle || 'Đang truyền hình trực tiếp sân khấu lên màn LED 16:9', w / 2, 196);
            ctx.fillStyle = '#CFC4B4';
            ctx.font = '13px monospace';
            ctx.fillText(`Timecode: ${nowSec.toFixed(1)}s  |  Mayhen Live LED 3D`, w / 2, 246);
            ctx.textAlign = 'start';
        }

        const gl = this.gl;
        gl.bindTexture(gl.TEXTURE_2D, this.liveTex);
        gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, this.liveCanvas);
    }

    _drawLiveOverlayBadge(ctx, w, h) {
        ctx.fillStyle = 'rgba(195, 22, 42, 0.92)';
        ctx.fillRect(20, 18, 114, 28);
        ctx.fillStyle = '#FFFFFF';
        ctx.font = 'bold 13px "Segoe UI", system-ui, sans-serif';
        ctx.fillText('● TRỰC TIẾP', 30, 37);
        if (this.liveTitle) {
            ctx.fillStyle = 'rgba(16, 10, 12, 0.72)';
            ctx.fillRect(0, h - 38, w, 38);
            ctx.fillStyle = '#F9E8C2';
            ctx.font = '600 14px "Segoe UI", system-ui, sans-serif';
            ctx.fillText(String(this.liveTitle).slice(0, 64), 18, h - 14);
        }
    }

    setLiveCameraFrameSource(imgOrBitmap, title = '') {
        this.liveFrameImage = imgOrBitmap || null;
        if (title) this.liveTitle = title;
        this.lastLiveCanvasUpdateMs = 0;
    }

    attachLiveVideoElement(videoEl, title = '') {
        this.liveVideoEl = videoEl || null;
        if (title) this.liveTitle = title;
        this.lastLiveCanvasUpdateMs = 0;
    }

    showLedShoutout(senderName, wishText, durationSec = 60) {
        this.ledShoutout = {
            senderName,
            wishText,
            untilMs: performance.now() + Math.max(8, Number(durationSec) || 60) * 1000,
        };
        this.lastLiveCanvasUpdateMs = 0;
    }

    triggerEffectBurst(effectType = 'fireworks_royal') {
        const extraMs = effectType === 'fireworks_royal' ? 14000 : (effectType === 'champagne_tower_toast' ? 12000 : 8000);
        this.celebrationUntilMs = Math.max(this.celebrationUntilMs, performance.now() + extraMs);
        this._playSparkleChime();
    }

    syncServerWorldClock(serverNowMs, opensAtMs = null, worldSeed = null) {
        if (Number.isFinite(serverNowMs) && serverNowMs > 1e12) {
            const targetOffset = serverNowMs - Date.now();
            if (!this._clockInitialized || Math.abs(targetOffset - this.serverClockOffsetMs) > 250) {
                this.serverClockOffsetMs = targetOffset;
                this._clockInitialized = true;
            } else {
                this.serverClockOffsetMs += (targetOffset - this.serverClockOffsetMs) * 0.25;
            }
        }
        if (Number.isFinite(opensAtMs) && opensAtMs > 1e11) {
            this.eventOpensAtMs = opensAtMs;
        }
        if (Number.isFinite(worldSeed) && worldSeed > 0) {
            this.worldSeed = Math.floor(worldSeed);
        }
    }

    getServerTimeSec() {
        return (Date.now() + this.serverClockOffsetMs) / 1000;
    }

    getWorldElapsedSec() {
        return Math.max(0, (Date.now() + this.serverClockOffsetMs - this.eventOpensAtMs) / 1000);
    }

    applyChoreographyState(choreo) {
        if (!choreo || typeof choreo !== 'object') return;
        this.syncServerWorldClock(choreo.server_now_ms, choreo.opens_at_ms, choreo.world_seed);
        if (choreo.lighting_preset) {
            this.applyTimelineLighting(choreo.lighting_preset);
        }
        if (typeof choreo.bgm_duck_factor === 'number') {
            this.choreoDuckFactor = Math.max(0.1, Math.min(1.0, choreo.bgm_duck_factor));
        }
        this.choreoState = {
            stage_mode: String(choreo.stage_mode || this.choreoState.stage_mode || 'ceremony'),
            phase: String(choreo.phase || this.choreoState.phase || 'ceremony'),
            activity_type: String(choreo.activity_type || this.choreoState.activity_type || 'ceremony_vows'),
            waiter_mode: String(choreo.waiter_mode || 'standby'),
            couple_location: String(choreo.couple_location || 'stage_altar'),
            couple_visible: choreo.couple_visible !== undefined ? Boolean(choreo.couple_visible) : true,
            parents_visible: choreo.parents_visible !== undefined ? Boolean(choreo.parents_visible) : true,
            dj_mode: Boolean(choreo.dj_mode),
            seated_tables: Array.isArray(choreo.seated_tables) ? choreo.seated_tables.map((n) => Number(n)).filter((n) => n >= 1 && n <= 16) : [],
            active_chapter: choreo.active_chapter || null,
        };
        this._applyBusinessPhaseVisibility();
        const suppressNpcMc = Boolean(choreo.npc_mc_suppressed) || this.choreoState.dj_mode || !this.choreoState.couple_visible;
        for (const n of this.nodes) {
            if (n.name && n.name.startsWith('NPC_Ceremony_MC')) {
                n.phaseHidden = suppressNpcMc || this.choreoState.stage_mode === 'foyer_welcome' || this.choreoState.stage_mode === 'farewell';
            }
        }
    }

    // ==================== DYNAMIC 3D WEDDING PERSONALIZATION (100% INVITATION SYNC) ====================

    _computeMonogramFromNames(groomName, brideName) {
        const pick = (name, fb) => {
            const cleaned = String(name || '').trim().replace(/\s+/g, ' ');
            if (!cleaned) return fb;
            const parts = cleaned.split(' ');
            const last = parts[parts.length - 1] || cleaned;
            const norm = last.normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/gi, 'D').replace(/[^A-Za-z0-9]/g, '');
            return (norm[0] || fb).toUpperCase();
        };
        return `${pick(groomName, 'M')}${pick(brideName, 'H')}`;
    }

    _formatWeddingDateParts(dateStr) {
        const raw = String(dateStr || '').trim();
        const m = raw.match(/^(\d{4})-(\d{2})-(\d{2})/);
        if (m) {
            return {
                spaced: `${m[3]} . ${m[2]} . ${m[1]}`,
                compact: `${m[3]}.${m[2]}.${m[1]}`,
            };
        }
        const m2 = raw.match(/^(\d{2})[\/.\-](\d{2})[\/.\-](\d{4})/);
        if (m2) {
            return {
                spaced: `${m2[1]} . ${m2[2]} . ${m2[3]}`,
                compact: `${m2[1]}.${m2[2]}.${m2[3]}`,
            };
        }
        return { spaced: 'NGÀY CHUNG ĐÔI', compact: 'MÂY HẸN' };
    }

    _fitCanvasFont(ctx, text, maxWidth, fontBuilder, startPx, minPx = 22) {
        let size = startPx;
        while (size > minPx) {
            ctx.font = fontBuilder(size);
            if (ctx.measureText(text).width <= maxWidth) break;
            size -= 3;
        }
        ctx.font = fontBuilder(size);
        return size;
    }

    _uploadCanvasToNamedMaterial(matName, canvas, updateEmissive = true, emissiveCap = null) {
        if (!this.materials || !this.materials.length) return;
        const gl = this.gl;
        const matched = this.materials.filter((m) => m.name === matName || m.name.startsWith(`${matName}.`));
        if (!matched.length) return;

        const tex = gl.createTexture();
        gl.bindTexture(gl.TEXTURE_2D, tex);
        gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, canvas);
        gl.generateMipmap(gl.TEXTURE_2D);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR_MIPMAP_LINEAR);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
        const anisoExt = gl.getExtension('EXT_texture_filter_anisotropic');
        if (anisoExt) {
            const maxA = Math.min(8, gl.getParameter(anisoExt.MAX_TEXTURE_MAX_ANISOTROPY_EXT));
            if (maxA > 1) gl.texParameterf(gl.TEXTURE_2D, anisoExt.TEXTURE_MAX_ANISOTROPY_EXT, maxA);
        }

        for (const m of matched) {
            m.baseTex = tex;
            if (updateEmissive) {
                m.emissiveTex = tex;
            }
            if (typeof emissiveCap === 'number' && m.emissiveFactor) {
                m.emissiveFactor[0] = Math.min(m.emissiveFactor[0], emissiveCap);
                m.emissiveFactor[1] = Math.min(m.emissiveFactor[1], emissiveCap);
                m.emissiveFactor[2] = Math.min(m.emissiveFactor[2], emissiveCap);
            }
        }
    }

    _drawDeterministicQr(ctx, x, y, size, seedStr, monogram) {
        const n = 29;
        const grid = Array.from({ length: n }, () => new Uint8Array(n));
        let seed = 2166136261 >>> 0;
        const src = String(seedStr || 'mayhen.vn');
        for (let i = 0; i < src.length; i++) {
            seed ^= src.charCodeAt(i);
            seed = Math.imul(seed, 16777619) >>> 0;
        }
        const nextRand = () => {
            seed = (Math.imul(seed, 1664525) + 1013904223) >>> 0;
            return (seed >>> 24) & 1;
        };
        for (let r = 0; r < n; r++) {
            for (let c = 0; c < n; c++) grid[r][c] = nextRand();
        }
        const clearRect = (r0, c0, h, w) => {
            for (let r = r0; r < r0 + h; r++) {
                for (let c = c0; c < c0 + w; c++) {
                    if (r >= 0 && r < n && c >= 0 && c < n) grid[r][c] = 0;
                }
            }
        };
        const drawFinder = (r0, c0) => {
            clearRect(r0 - 1, c0 - 1, 9, 9);
            for (let r = 0; r < 7; r++) {
                for (let c = 0; c < 7; c++) {
                    const border = r === 0 || r === 6 || c === 0 || c === 6;
                    const inner = r >= 2 && r <= 4 && c >= 2 && c <= 4;
                    grid[r0 + r][c0 + c] = (border || inner) ? 1 : 0;
                }
            }
        };
        drawFinder(0, 0);
        drawFinder(0, n - 7);
        drawFinder(n - 7, 0);
        for (let r = 20; r < 25; r++) {
            for (let c = 20; c < 25; c++) {
                const b = r === 20 || r === 24 || c === 20 || c === 24 || (r === 22 && c === 22);
                grid[r][c] = b ? 1 : 0;
            }
        }
        for (let i = 8; i < n - 8; i++) {
            grid[6][i] = (i + 1) % 2;
            grid[i][6] = (i + 1) % 2;
        }
        clearRect(11, 11, 7, 7);

        ctx.fillStyle = '#FFFDF9';
        ctx.fillRect(x, y, size, size);
        const cell = size / n;
        ctx.fillStyle = '#2A070D';
        for (let r = 0; r < n; r++) {
            for (let c = 0; c < n; c++) {
                if (grid[r][c]) {
                    ctx.fillRect(x + c * cell, y + r * cell, cell + 0.4, cell + 0.4);
                }
            }
        }
        const cx = x + size / 2, cy = y + size / 2;
        const bs = size * 0.2;
        ctx.fillStyle = '#6E0D1D';
        ctx.fillRect(cx - bs / 2, cy - bs / 2, bs, bs);
        ctx.strokeStyle = '#D4AF37';
        ctx.lineWidth = 4;
        ctx.strokeRect(cx - bs / 2, cy - bs / 2, bs, bs);
        ctx.fillStyle = '#FBF5EA';
        ctx.font = `700 ${Math.round(bs * 0.44)}px "Times New Roman", Georgia, serif`;
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText(monogram, cx, cy + 2);
        ctx.textBaseline = 'alphabetic';
    }

    _renderPersonalizedLedIdle(info, heroImg = null) {
        const c = document.createElement('canvas');
        c.width = 1280;
        c.height = 720;
        const ctx = c.getContext('2d');
        const w = c.width, h = c.height;

        const bg = ctx.createRadialGradient(w * 0.55, h * 0.44, 40, w * 0.5, h * 0.5, w * 0.72);
        bg.addColorStop(0, '#621020');
        bg.addColorStop(0.56, '#2D070F');
        bg.addColorStop(1, '#120307');
        ctx.fillStyle = bg;
        ctx.fillRect(0, 0, w, h);

        // Ornate double gold frame
        const gold = ctx.createLinearGradient(0, 0, w, h);
        gold.addColorStop(0, '#F6E3B0');
        gold.addColorStop(0.5, '#CFA24B');
        gold.addColorStop(1, '#F8E9C1');
        ctx.strokeStyle = gold;
        ctx.lineWidth = 5;
        ctx.strokeRect(28, 28, w - 56, h - 56);
        ctx.strokeStyle = 'rgba(232,198,128,0.42)';
        ctx.lineWidth = 2;
        ctx.strokeRect(42, 42, w - 84, h - 84);

        const hasPhoto = Boolean(heroImg && heroImg.naturalWidth > 10);
        const textCx = hasPhoto ? w * 0.66 : w * 0.5;
        const maxTextW = hasPhoto ? w * 0.54 : w * 0.82;

        if (hasPhoto) {
            const px = 84, py = 92, pw = 360, ph = 536;
            ctx.save();
            ctx.beginPath();
            ctx.rect(px, py, pw, ph);
            ctx.clip();
            const scale = Math.max(pw / heroImg.naturalWidth, ph / heroImg.naturalHeight);
            const dw = heroImg.naturalWidth * scale;
            const dh = heroImg.naturalHeight * scale;
            ctx.drawImage(heroImg, px + (pw - dw) * 0.5, py + (ph - dh) * 0.22, dw, dh);
            ctx.restore();
            ctx.strokeStyle = gold;
            ctx.lineWidth = 4;
            ctx.strokeRect(px, py, pw, ph);
        }

        ctx.textAlign = 'center';
        ctx.fillStyle = '#E7C882';
        ctx.font = '600 20px "Segoe UI", system-ui, sans-serif';
        ctx.fillText('MÂY HẸN  •  KHÔNG GIAN TIỆC CƯỚI 3D', textCx, 148);

        ctx.fillStyle = '#FFF8EC';
        this._fitCanvasFont(ctx, info.ceremonyUpper, maxTextW, (s) => `700 ${s}px "Times New Roman", Georgia, serif`, 58, 34);
        ctx.fillText(info.ceremonyUpper, textCx, 232);

        ctx.fillStyle = '#F5DA9A';
        this._fitCanvasFont(ctx, info.coupleLine, maxTextW, (s) => `italic 700 ${s}px "Times New Roman", Georgia, serif`, 66, 36);
        ctx.fillText(info.coupleLine, textCx, 326);

        const lineGrad = ctx.createLinearGradient(textCx - 210, 0, textCx + 210, 0);
        lineGrad.addColorStop(0, 'rgba(229,193,108,0)');
        lineGrad.addColorStop(0.5, '#E5C16C');
        lineGrad.addColorStop(1, 'rgba(229,193,108,0)');
        ctx.fillStyle = lineGrad;
        ctx.fillRect(textCx - 210, 366, 420, 2);

        ctx.fillStyle = '#FFF5E0';
        ctx.font = '700 38px "Times New Roman", Georgia, serif';
        ctx.fillText(info.dateSpaced, textCx, 434);

        if (info.lunarDate) {
            ctx.fillStyle = '#E8CC95';
            this._fitCanvasFont(ctx, info.lunarDate, maxTextW, (s) => `italic ${s}px "Times New Roman", Georgia, serif`, 26, 18);
            ctx.fillText(info.lunarDate, textCx, 484);
        }

        ctx.fillStyle = '#E7C882';
        this._fitCanvasFont(ctx, info.venueUpper, maxTextW, (s) => `600 ${s}px "Segoe UI", system-ui, sans-serif`, 23, 15);
        ctx.fillText(info.venueUpper, textCx, 558);

        if (info.venueAddress) {
            ctx.fillStyle = 'rgba(255,243,225,0.82)';
            this._fitCanvasFont(ctx, info.venueAddress, maxTextW, (s) => `${s}px "Segoe UI", system-ui, sans-serif`, 19, 13);
            ctx.fillText(info.venueAddress, textCx, 598);
        }

        this._uploadCanvasToNamedMaterial('Mat_LED_Screen', c, true);
    }

    _renderPersonalizedQrStandee(info, qrImg = null) {
        const c = document.createElement('canvas');
        c.width = 1024;
        c.height = 1536;
        const ctx = c.getContext('2d');
        const w = c.width, h = c.height;

        const bg = ctx.createLinearGradient(0, 0, w * 0.25, h);
        bg.addColorStop(0, '#5C0B1B');
        bg.addColorStop(0.55, '#34060F');
        bg.addColorStop(1, '#1E0409');
        ctx.fillStyle = bg;
        ctx.fillRect(0, 0, w, h);

        ctx.strokeStyle = '#D9B15E';
        ctx.lineWidth = 6;
        ctx.strokeRect(24, 24, w - 48, h - 48);
        ctx.strokeStyle = 'rgba(242,216,158,0.45)';
        ctx.lineWidth = 2;
        ctx.strokeRect(40, 40, w - 80, h - 80);

        ctx.textAlign = 'center';
        ctx.fillStyle = '#E7C882';
        ctx.font = '600 24px "Segoe UI", system-ui, sans-serif';
        ctx.fillText('MÂY HẸN  •  CỔNG ĐÓN KHÁCH', w / 2, 118);

        ctx.fillStyle = '#FFF9EE';
        ctx.font = '700 54px "Times New Roman", Georgia, serif';
        ctx.fillText('QUÉT MÃ QR CHECK-IN', w / 2, 198);

        ctx.fillStyle = '#F0D391';
        ctx.font = 'italic 32px "Times New Roman", Georgia, serif';
        ctx.fillText('& Gửi Lời Chúc Mừng Cưới Trực Tuyến', w / 2, 250);

        ctx.fillStyle = '#E5C16C';
        ctx.fillRect(w / 2 - 210, 290, 420, 2);

        const boxS = 588;
        const bx = (w - boxS) / 2, by = 334;
        ctx.fillStyle = '#FFFDF9';
        ctx.fillRect(bx, by, boxS, boxS);
        ctx.strokeStyle = '#D4AF37';
        ctx.lineWidth = 7;
        ctx.strokeRect(bx, by, boxS, boxS);

        if (qrImg && qrImg.naturalWidth > 20) {
            const pad = 28;
            const inner = boxS - pad * 2;
            const sc = Math.min(inner / qrImg.naturalWidth, inner / qrImg.naturalHeight);
            const dw = qrImg.naturalWidth * sc, dh = qrImg.naturalHeight * sc;
            ctx.drawImage(qrImg, bx + (boxS - dw) / 2, by + (boxS - dh) / 2, dw, dh);
        } else {
            this._drawDeterministicQr(ctx, bx + 34, by + 34, boxS - 68, info.invitationUrl || info.coupleLine, info.monogram);
        }

        ctx.fillStyle = '#FFF6E5';
        this._fitCanvasFont(ctx, info.coupleLine, w - 120, (s) => `italic 700 ${s}px "Times New Roman", Georgia, serif`, 56, 34);
        ctx.fillText(info.coupleLine, w / 2, 1020);

        ctx.fillStyle = '#E7C882';
        const subMeta = `${info.dateCompact}  •  ${info.venueUpper}`;
        this._fitCanvasFont(ctx, subMeta, w - 130, (s) => `600 ${s}px "Segoe UI", system-ui, sans-serif`, 25, 16);
        ctx.fillText(subMeta, w / 2, 1076);

        ctx.fillStyle = 'rgba(229,193,108,0.45)';
        ctx.fillRect(130, 1122, w - 260, 1.5);

        ctx.fillStyle = '#F9EFE0';
        ctx.font = '27px "Segoe UI", system-ui, sans-serif';
        ctx.fillText('✦  Bước 1: Quét mã để xem sơ đồ & số bàn tiệc', w / 2, 1206);
        ctx.fillText('✦  Bước 2: Ký sổ lưu bút & gửi mừng cưới VietQR', w / 2, 1266);

        if (info.venueAddress) {
            ctx.fillStyle = 'rgba(247,223,179,0.82)';
            this._fitCanvasFont(ctx, info.venueAddress, w - 140, (s) => `${s}px "Segoe UI", system-ui, sans-serif`, 24, 16);
            ctx.fillText(info.venueAddress, w / 2, 1384);
        }

        this._uploadCanvasToNamedMaterial('Mat_QR_Checkin_Standee', c, true);
    }

    _initMonogramOverlayQuad(monogramText) {
        const gl = this.gl;
        if (!this._monogramQuadVao) {
            const pos = new Float32Array([-0.5, -0.5, 0, 0.5, -0.5, 0, 0.5, 0.5, 0, -0.5, 0.5, 0]);
            const nrm = new Float32Array([0, 0, 1, 0, 0, 1, 0, 0, 1, 0, 0, 1]);
            const uv = new Float32Array([0, 1, 1, 1, 1, 0, 0, 0]);
            const idx = new Uint16Array([0, 1, 2, 0, 2, 3]);
            const vao = gl.createVertexArray();
            gl.bindVertexArray(vao);
            const bind = (loc, data, size) => {
                const b = gl.createBuffer();
                gl.bindBuffer(gl.ARRAY_BUFFER, b);
                gl.bufferData(gl.ARRAY_BUFFER, data, gl.STATIC_DRAW);
                gl.enableVertexAttribArray(loc);
                gl.vertexAttribPointer(loc, size, gl.FLOAT, false, 0, 0);
            };
            bind(0, pos, 3);
            bind(1, nrm, 3);
            bind(2, uv, 2);
            const ib = gl.createBuffer();
            gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, ib);
            gl.bufferData(gl.ELEMENT_ARRAY_BUFFER, idx, gl.STATIC_DRAW);
            gl.bindVertexArray(null);
            this._monogramQuadVao = vao;
        }

        // Paint luminous royal golden monogram medallion on transparent canvas
        const c = document.createElement('canvas');
        c.width = 512;
        c.height = 512;
        const ctx = c.getContext('2d');
        const cx = 256, cy = 256;

        // Soft glowing golden halo
        const halo = ctx.createRadialGradient(cx, cy, 40, cx, cy, 240);
        halo.addColorStop(0, 'rgba(255, 242, 200, 0.35)');
        halo.addColorStop(0.55, 'rgba(218, 175, 76, 0.16)');
        halo.addColorStop(1, 'rgba(218, 175, 76, 0.0)');
        ctx.fillStyle = halo;
        ctx.fillRect(0, 0, 512, 512);

        // Double ornamental gold circle wreath
        const gold = ctx.createLinearGradient(60, 60, 452, 452);
        gold.addColorStop(0, '#FFF5D1');
        gold.addColorStop(0.5, '#E2B85B');
        gold.addColorStop(1, '#FFF3C4');
        ctx.strokeStyle = gold;
        ctx.lineWidth = 9;
        ctx.beginPath();
        ctx.arc(cx, cy, 204, 0, Math.PI * 2);
        ctx.stroke();

        ctx.strokeStyle = 'rgba(255, 244, 212, 0.72)';
        ctx.lineWidth = 3;
        ctx.beginPath();
        ctx.arc(cx, cy, 184, 0, Math.PI * 2);
        ctx.stroke();

        // Top tiny crown diamond
        ctx.fillStyle = '#FFEAA8';
        ctx.beginPath();
        ctx.moveTo(cx, 30);
        ctx.lineTo(cx + 14, 48);
        ctx.lineTo(cx, 66);
        ctx.lineTo(cx - 14, 48);
        ctx.closePath();
        ctx.fill();

        // Crisp glowing calligraphic couple initials (handles "TH", "T&H", or "T & H" cleanly -> "T & H")
        const chars = String(monogramText || 'MH').replace(/[^A-Za-zÀ-ỹ0-9]/g, '').slice(0, 2) || 'MH';
        ctx.save();
        ctx.shadowColor = 'rgba(255, 224, 140, 0.85)';
        ctx.shadowBlur = 22;
        ctx.fillStyle = '#FFFDF5';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        if (chars.length === 2) {
            ctx.font = 'italic 700 178px "Times New Roman", Georgia, serif';
            ctx.fillText(chars[0], cx - 64, cy + 4);
            ctx.fillText(chars[1], cx + 68, cy + 12);
            ctx.fillStyle = '#F3CF7A';
            ctx.font = 'italic 700 74px "Times New Roman", Georgia, serif';
            ctx.fillText('&', cx + 2, cy + 10);
        } else {
            ctx.font = 'italic 700 185px "Times New Roman", Georgia, serif';
            ctx.fillText(chars, cx, cy + 6);
        }
        ctx.restore();

        const tex = gl.createTexture();
        gl.bindTexture(gl.TEXTURE_2D, tex);
        gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, c);
        gl.generateMipmap(gl.TEXTURE_2D);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR_MIPMAP_LINEAR);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
        this._monogramTex = tex;

        // Replace static hardcoded "NT" 3D meshes with dynamic personalized medallions at exact world positions
        this.dynamicMonograms = [];
        const targets = [
            { nodeName: 'Stage_Monogram_NT', fallbackPos: [0.0, 3.68, -11.52], fallbackRot: [0, 0, 0, 1], size: 1.24 },
            { nodeName: 'Foyer_Photobooth_NT', fallbackPos: [5.55, 2.44, 15.16], fallbackRot: [0, -0.026, 0, 1], size: 1.04 },
        ];
        for (const t of targets) {
            const node = this.nodes.find((n) => n.name === t.nodeName);
            if (node) {
                node.hidden = true;
            }
            const pos = node ? [node.worldMat[12], node.worldMat[13], node.worldMat[14]] : t.fallbackPos;
            const rot = node ? node.rotation : new Float32Array(t.fallbackRot);
            const m = mat4Identity();
            mat4FromTRS(m, pos, rot, [t.size, t.size, 1.0]);
            const nm = new Float32Array(9);
            mat3FromMat4(nm, m);
            this.dynamicMonograms.push({ worldMat: m, normalMat: nm });
        }
    }

    _renderDynamicMonograms() {
        if (!this.dynamicMonograms.length || !this._monogramQuadVao || !this._monogramTex) return 0;
        const gl = this.gl;
        gl.uniform1i(this.uniforms.u_isSkinned, 0);
        gl.uniform1i(this.uniforms.u_hasBaseTex, 1);
        gl.activeTexture(gl.TEXTURE0);
        gl.bindTexture(gl.TEXTURE_2D, this._monogramTex);
        gl.uniform1i(this.uniforms.u_baseTex, 0);
        gl.uniform1i(this.uniforms.u_hasEmissiveTex, 1);
        gl.activeTexture(gl.TEXTURE1);
        gl.bindTexture(gl.TEXTURE_2D, this._monogramTex);
        gl.uniform1i(this.uniforms.u_emissiveTex, 1);
        gl.uniform1i(this.uniforms.u_hasNormalTex, 0);
        gl.uniform1i(this.uniforms.u_hasMrTex, 0);
        gl.uniform4fv(this.uniforms.u_baseColorFactor, [1.0, 0.98, 0.92, 1.0]);
        gl.uniform3fv(this.uniforms.u_emissiveFactor, [1.15, 0.96, 0.62]);
        gl.uniform1f(this.uniforms.u_metallic, 0.1);
        gl.uniform1f(this.uniforms.u_roughness, 0.45);
        gl.uniform1i(this.uniforms.u_alphaMode, 2);
        gl.uniform1f(this.uniforms.u_emissiveScale, 1.0);
        gl.uniform1i(this.uniforms.u_isMirrorFloor, 0);
        gl.bindVertexArray(this._monogramQuadVao);

        for (const item of this.dynamicMonograms) {
            gl.uniformMatrix4fv(this.uniforms.u_model, false, item.worldMat);
            gl.uniformMatrix3fv(this.uniforms.u_normalMat, false, item.normalMat);
            gl.drawElements(gl.TRIANGLES, 6, gl.UNSIGNED_SHORT, 0);
        }
        return this.dynamicMonograms.length;
    }

    applyWeddingPersonalization(profile) {
        if (!profile || typeof profile !== 'object') return;
        this.weddingProfile = profile;
        if (!this.materials || !this.materials.length) return;

        const groomName = String(profile.groom_name || 'Chú Rể').trim();
        const brideName = String(profile.bride_name || 'Cô Dâu').trim();
        const coupleLine = `${groomName} & ${brideName}`;
        const ceremonyType = String(profile.ceremony_type || 'Lễ Thành Hôn').trim();
        const ceremonyUpper = ceremonyType.toUpperCase();
        const venueName = String(profile.venue_name || 'Cung Điện Tiệc Cưới Hoàng Gia').trim();
        const venueUpper = venueName.toUpperCase();
        const venueAddress = String(profile.venue_address || '').trim();
        const lunarDate = String(profile.wedding_lunar_date || '').trim();
        const groomParents = String(profile.groom_parents || '').trim();
        const brideParents = String(profile.bride_parents || '').trim();
        const monogram = String(profile.monogram || this._computeMonogramFromNames(groomName, brideName)).toUpperCase().slice(0, 3);
        const dateParts = this._formatWeddingDateParts(profile.wedding_date);

        this.coupleTitle = `${ceremonyUpper} — ${groomName.toUpperCase()} & ${brideName.toUpperCase()}`;

        const info = {
            groomName, brideName, coupleLine, ceremonyType, ceremonyUpper,
            venueName, venueUpper, venueAddress, lunarDate, groomParents, brideParents,
            monogram, dateSpaced: dateParts.spaced, dateCompact: dateParts.compact,
            invitationUrl: String(profile.invitation_url || window.location.href),
        };

        // 1. Front Marquee Fascia (Mat_Marquee_Front_Fascia — 2048x440)
        {
            const c = document.createElement('canvas');
            c.width = 2048; c.height = 440;
            const ctx = c.getContext('2d');
            const bg = ctx.createRadialGradient(1024, 200, 40, 1024, 220, 1100);
            bg.addColorStop(0, '#6B0F21');
            bg.addColorStop(0.65, '#3E0611');
            bg.addColorStop(1, '#220308');
            ctx.fillStyle = bg;
            ctx.fillRect(0, 0, 2048, 440);

            const gold = ctx.createLinearGradient(0, 0, 2048, 440);
            gold.addColorStop(0, '#F7E5B4');
            gold.addColorStop(0.5, '#D4A64A');
            gold.addColorStop(1, '#FAEAC0');
            ctx.strokeStyle = gold;
            ctx.lineWidth = 6;
            ctx.strokeRect(20, 20, 2008, 400);
            ctx.strokeStyle = 'rgba(244,218,154,0.52)';
            ctx.lineWidth = 2;
            ctx.strokeRect(36, 36, 1976, 368);

            // Side Lotus Crests & Circular Monograms
            for (const cx of [210, 1838]) {
                ctx.strokeStyle = 'rgba(236,198,116,0.38)';
                ctx.lineWidth = 3;
                ctx.beginPath();
                ctx.moveTo(cx - 120, 220);
                ctx.bezierCurveTo(cx - 50, 120, cx + 50, 120, cx + 120, 220);
                ctx.bezierCurveTo(cx + 50, 320, cx - 50, 320, cx - 120, 220);
                ctx.stroke();

                ctx.fillStyle = 'rgba(120,18,36,0.72)';
                ctx.beginPath();
                ctx.arc(cx, 220, 64, 0, Math.PI * 2);
                ctx.fill();
                ctx.strokeStyle = gold;
                ctx.lineWidth = 4;
                ctx.stroke();

                ctx.fillStyle = '#F8E3B0';
                ctx.font = '700 54px "Times New Roman", Georgia, serif';
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                ctx.fillText(monogram, cx, 222);
                ctx.textBaseline = 'alphabetic';
            }

            ctx.textAlign = 'center';
            ctx.fillStyle = '#EED18B';
            const topLine = `${ceremonyUpper}  •  ${venueUpper}`;
            this._fitCanvasFont(ctx, topLine, 1340, (s) => `600 ${s}px "Segoe UI", system-ui, sans-serif`, 28, 18);
            ctx.fillText(topLine, 1024, 108);

            ctx.save();
            ctx.shadowColor = 'rgba(0,0,0,0.55)';
            ctx.shadowBlur = 18;
            ctx.shadowOffsetY = 6;
            ctx.fillStyle = '#FFFDF8';
            this._fitCanvasFont(ctx, coupleLine, 1340, (s) => `italic 700 ${s}px "Times New Roman", Georgia, serif`, 112, 56);
            ctx.fillText(coupleLine, 1024, 250);
            ctx.restore();

            ctx.fillStyle = '#F5DDA2';
            ctx.font = '600 32px "Segoe UI", system-ui, sans-serif';
            ctx.fillText(info.dateSpaced, 1024, 344);

            const lgL = ctx.createLinearGradient(680, 0, 845, 0);
            lgL.addColorStop(0, 'rgba(230,195,116,0)');
            lgL.addColorStop(1, '#E6C374');
            ctx.fillStyle = lgL;
            ctx.fillRect(680, 333, 165, 2.5);
            const lgR = ctx.createLinearGradient(1203, 0, 1368, 0);
            lgR.addColorStop(0, '#E6C374');
            lgR.addColorStop(1, 'rgba(230,195,116,0)');
            ctx.fillStyle = lgR;
            ctx.fillRect(1203, 333, 165, 2.5);

            this._uploadCanvasToNamedMaterial('Mat_Marquee_Front_Fascia', c, true);
        }

        // 2. Reception & Gate Couple Crest Plaque (Mat_Gate_Monogram_Plaque — 1400x460)
        {
            const c = document.createElement('canvas');
            c.width = 1400; c.height = 460;
            const ctx = c.getContext('2d');
            const bg = ctx.createRadialGradient(700, 230, 30, 700, 230, 760);
            bg.addColorStop(0, '#640D1D');
            bg.addColorStop(0.75, '#36060F');
            bg.addColorStop(1, '#1F0308');
            ctx.fillStyle = bg;
            ctx.fillRect(0, 0, 1400, 460);

            ctx.strokeStyle = '#DFB864';
            ctx.lineWidth = 6;
            ctx.strokeRect(18, 18, 1364, 424);
            ctx.strokeStyle = 'rgba(245,222,168,0.5)';
            ctx.lineWidth = 2;
            ctx.strokeRect(30, 30, 1340, 400);

            ctx.textAlign = 'center';
            ctx.fillStyle = '#ECCE8A';
            ctx.font = '600 30px "Segoe UI", system-ui, sans-serif';
            ctx.fillText(`${ceremonyUpper}  •  ${info.dateCompact}`, 700, 122);

            ctx.fillStyle = '#FFFDF8';
            this._fitCanvasFont(ctx, coupleLine, 1220, (s) => `italic 700 ${s}px "Times New Roman", Georgia, serif`, 96, 48);
            ctx.fillText(coupleLine, 700, 266);

            ctx.fillStyle = '#E5C277';
            const bottomPlaque = venueUpper.length <= 42 ? venueUpper : 'TRÂN TRỌNG ĐÓN TIẾP QUÝ KHÁCH';
            this._fitCanvasFont(ctx, bottomPlaque, 1220, (s) => `600 ${s}px "Segoe UI", system-ui, sans-serif`, 26, 16);
            ctx.fillText(bottomPlaque, 700, 366);

            this._uploadCanvasToNamedMaterial('Mat_Gate_Monogram_Plaque', c, true);
        }

        // 3. Foyer Left Welcome Standee (Mat_Welcome_Left — 1024x1792)
        {
            const c = document.createElement('canvas');
            c.width = 1024; c.height = 1792;
            const ctx = c.getContext('2d');
            const bg = ctx.createLinearGradient(0, 0, 140, 1792);
            bg.addColorStop(0, '#B84A3E');
            bg.addColorStop(0.52, '#8C2926');
            bg.addColorStop(1, '#5C1418');
            ctx.fillStyle = bg;
            ctx.fillRect(0, 0, 1024, 1792);

            ctx.strokeStyle = 'rgba(250,235,205,0.85)';
            ctx.lineWidth = 5;
            ctx.strokeRect(34, 34, 956, 1724);
            ctx.strokeStyle = 'rgba(250,235,205,0.45)';
            ctx.lineWidth = 2;
            ctx.strokeRect(52, 52, 920, 1688);

            ctx.textAlign = 'center';
            ctx.fillStyle = '#F8E1B4';
            ctx.font = '600 30px "Segoe UI", system-ui, sans-serif';
            ctx.fillText('TRÂN TRỌNG KÍNH MỜI', 512, 270);

            ctx.fillStyle = '#FFF8EE';
            this._fitCanvasFont(ctx, ceremonyUpper, 820, (s) => `700 ${s}px "Times New Roman", Georgia, serif`, 86, 48);
            ctx.fillText(ceremonyUpper, 512, 392);

            ctx.fillStyle = '#F3D9A4';
            ctx.fillRect(352, 466, 320, 3);

            ctx.fillStyle = '#FFFDF8';
            this._fitCanvasFont(ctx, groomName, 820, (s) => `italic 700 ${s}px "Times New Roman", Georgia, serif`, 108, 56);
            ctx.fillText(groomName, 512, 650);

            ctx.fillStyle = '#F4D695';
            ctx.font = 'italic 76px "Times New Roman", Georgia, serif';
            ctx.fillText('&', 512, 770);

            ctx.fillStyle = '#FFFDF8';
            this._fitCanvasFont(ctx, brideName, 820, (s) => `italic 700 ${s}px "Times New Roman", Georgia, serif`, 108, 56);
            ctx.fillText(brideName, 512, 920);

            ctx.fillStyle = '#F3D9A4';
            ctx.fillRect(282, 1030, 460, 2.5);

            ctx.fillStyle = '#FFF5E2';
            ctx.font = '700 62px "Times New Roman", Georgia, serif';
            ctx.fillText(info.dateSpaced, 512, 1170);

            if (lunarDate) {
                ctx.fillStyle = '#F7DFB3';
                this._fitCanvasFont(ctx, lunarDate, 820, (s) => `${s}px "Segoe UI", system-ui, sans-serif`, 32, 20);
                ctx.fillText(lunarDate, 512, 1248);
            }

            ctx.fillStyle = 'rgba(255,244,225,0.92)';
            this._fitCanvasFont(ctx, venueUpper, 820, (s) => `600 ${s}px "Segoe UI", system-ui, sans-serif`, 28, 18);
            ctx.fillText(venueUpper, 512, 1412);

            if (venueAddress) {
                ctx.fillStyle = 'rgba(255,244,225,0.78)';
                this._fitCanvasFont(ctx, venueAddress, 820, (s) => `${s}px "Segoe UI", system-ui, sans-serif`, 24, 16);
                ctx.fillText(venueAddress, 512, 1474);
            }

            this._uploadCanvasToNamedMaterial('Mat_Welcome_Left', c, true);
        }

        // 4. Foyer Right Family & Song Hy Standee (Mat_Welcome_Right — 1024x2048)
        {
            const c = document.createElement('canvas');
            c.width = 1024; c.height = 2048;
            const ctx = c.getContext('2d');
            const bg = ctx.createLinearGradient(0, 0, 140, 2048);
            bg.addColorStop(0, '#BD4E41');
            bg.addColorStop(0.55, '#8E2B27');
            bg.addColorStop(1, '#5A1317');
            ctx.fillStyle = bg;
            ctx.fillRect(0, 0, 1024, 2048);

            ctx.strokeStyle = 'rgba(250,235,205,0.85)';
            ctx.lineWidth = 5;
            ctx.strokeRect(34, 34, 956, 1980);
            ctx.strokeStyle = 'rgba(250,235,205,0.45)';
            ctx.lineWidth = 2;
            ctx.strokeRect(52, 52, 920, 1944);

            ctx.textAlign = 'center';
            ctx.fillStyle = '#FFF8EE';
            ctx.font = '700 120px "Times New Roman", Georgia, serif';
            ctx.fillText('NHÀ', 512, 270);
            ctx.fillText('CÓ', 512, 410);
            ctx.fillText('HỶ', 512, 550);

            // Geometric Song Hy diamond emblem
            ctx.save();
            ctx.translate(512, 845);
            ctx.strokeStyle = '#FFF6E6';
            ctx.lineWidth = 10;
            ctx.beginPath(); ctx.moveTo(0, -230); ctx.lineTo(0, -140); ctx.stroke();
            ctx.rotate(Math.PI / 4);
            ctx.lineWidth = 12;
            ctx.strokeRect(-96, -96, 192, 192);
            ctx.strokeRect(-58, -58, 116, 116);
            ctx.beginPath();
            ctx.moveTo(-96, -32); ctx.lineTo(96, -32);
            ctx.moveTo(-96, 32); ctx.lineTo(96, 32);
            ctx.moveTo(-32, -96); ctx.lineTo(-32, 96);
            ctx.moveTo(32, -96); ctx.lineTo(32, 96);
            ctx.stroke();
            ctx.restore();

            ctx.fillStyle = '#F2D186';
            ctx.beginPath(); ctx.arc(512, 1020, 16, 0, Math.PI * 2); ctx.fill();

            // Two Families (Nhà Trai & Nhà Gái synced directly from invitation!)
            if (groomParents || brideParents) {
                ctx.fillStyle = '#F8E2B4';
                ctx.font = '700 28px "Segoe UI", system-ui, sans-serif';
                if (groomParents) {
                    ctx.fillText('NHÀ TRAI', 512, 1170);
                    ctx.fillStyle = '#FFFDF8';
                    this._fitCanvasFont(ctx, groomParents, 820, (s) => `italic ${s}px "Times New Roman", Georgia, serif`, 38, 22);
                    ctx.fillText(groomParents, 512, 1230);
                }
                if (brideParents) {
                    ctx.fillStyle = '#F8E2B4';
                    ctx.font = '700 28px "Segoe UI", system-ui, sans-serif';
                    ctx.fillText('NHÀ GÁI', 512, 1360);
                    ctx.fillStyle = '#FFFDF8';
                    this._fitCanvasFont(ctx, brideParents, 820, (s) => `italic ${s}px "Times New Roman", Georgia, serif`, 38, 22);
                    ctx.fillText(brideParents, 512, 1420);
                }
            }

            ctx.fillStyle = '#FFF5E0';
            this._fitCanvasFont(ctx, coupleLine, 820, (s) => `italic 700 ${s}px "Times New Roman", Georgia, serif`, 54, 32);
            ctx.fillText(coupleLine, 512, 1630);

            ctx.fillStyle = '#F8E2B4';
            ctx.font = '600 32px "Segoe UI", system-ui, sans-serif';
            ctx.fillText('CHÀO MỪNG QUÝ KHÁCH', 512, 1790);

            this._uploadCanvasToNamedMaterial('Mat_Welcome_Right', c, true);
        }

        // 5. QR Check-in Floor Kiosk (Mat_QR_Checkin_Standee)
        this._renderPersonalizedQrStandee(info, null);
        const qrUrl = String(profile.groom_qr_url || profile.bride_qr_url || '').trim();
        const isPlaceholderTemplateQr = qrUrl.toLowerCase().includes('/mau-thiep/') && qrUrl.toLowerCase().includes('/qr-');
        if (qrUrl && !isPlaceholderTemplateQr) {
            const qImg = new Image();
            qImg.crossOrigin = 'anonymous';
            qImg.onload = () => this._renderPersonalizedQrStandee(info, qImg);
            qImg.src = qrUrl;
        }

        // 6. Stage LED Screens Idle Slate (Mat_LED_Screen)
        this._renderPersonalizedLedIdle(info, this._coupleHeroImg);

        // 7. Banquet Table Menu (Mat_Table_Menu — 768x1152)
        {
            const c = document.createElement('canvas');
            c.width = 768; c.height = 1152;
            const ctx = c.getContext('2d');
            ctx.fillStyle = '#FBF7F0';
            ctx.fillRect(0, 0, 768, 1152);
            ctx.strokeStyle = '#C89F49';
            ctx.lineWidth = 4;
            ctx.strokeRect(22, 22, 724, 1108);
            ctx.strokeStyle = 'rgba(160,118,48,0.45)';
            ctx.lineWidth = 1.5;
            ctx.strokeRect(34, 34, 700, 1084);

            ctx.textAlign = 'center';
            ctx.fillStyle = '#7C1022';
            ctx.font = '700 34px "Times New Roman", Georgia, serif';
            ctx.fillText('THỰC ĐƠN TIỆC CƯỚI', 384, 118);

            ctx.fillStyle = '#9B6E2A';
            const sub = `${coupleLine} • ${info.dateCompact}`;
            this._fitCanvasFont(ctx, sub, 640, (s) => `italic ${s}px "Times New Roman", Georgia, serif`, 28, 18);
            ctx.fillText(sub, 384, 166);

            ctx.fillStyle = '#C89F49';
            ctx.fillRect(234, 198, 300, 2);

            const courses = [
                ['01. Khai Vị Hoàng Gia', 'Gỏi ngó sen tôm thịt • Chả giò hải sản'],
                ['02. Súp Bào Ngư Vi Cá', 'Nấm đông cô & thịt cua tươi'],
                ['03. Tôm Hùm Nướng Phô Mai', 'Dùng kèm salad dầu giấm Pháp'],
                ['04. Bò Wagyu Hầm Rượu Vang Đỏ', 'Bánh mì bơ tỏi nướng giòn'],
                ['05. Cá Tầm Hấp Xì Dầu Hồng Kông', 'Cơm chiên dương châu lá sen'],
                ['06. Tráng Miệng Chè Yến Hạt Sen', 'Rượu vang Pháp & Nước giải khát'],
            ];
            let cy = 280;
            for (const [title, desc] of courses) {
                ctx.fillStyle = '#2E1619';
                ctx.font = '700 28px "Times New Roman", Georgia, serif';
                ctx.fillText(title, 384, cy);
                ctx.fillStyle = '#6A4B4E';
                ctx.font = '22px "Times New Roman", Georgia, serif';
                ctx.fillText(desc, 384, cy + 34);
                cy += 126;
            }
            ctx.fillStyle = '#8D172B';
            ctx.font = '700 24px "Times New Roman", Georgia, serif';
            ctx.fillText('CHÚC QUÝ KHÁCH NGON MIỆNG', 384, 1084);
            this._uploadCanvasToNamedMaterial('Mat_Table_Menu', c, true);
        }

        // 8. Banquet Table VIP Number Stand (Mat_Table_Number — 512x680)
        {
            const c = document.createElement('canvas');
            c.width = 512; c.height = 680;
            const ctx = c.getContext('2d');
            const bg = ctx.createLinearGradient(0, 0, 512, 680);
            bg.addColorStop(0, '#5E0B1B');
            bg.addColorStop(1, '#2E050D');
            ctx.fillStyle = bg;
            ctx.fillRect(0, 0, 512, 680);
            ctx.strokeStyle = '#D8B058';
            ctx.lineWidth = 4;
            ctx.strokeRect(18, 18, 476, 644);

            ctx.textAlign = 'center';
            ctx.fillStyle = '#E6C57D';
            ctx.font = '600 30px "Segoe UI", system-ui, sans-serif';
            ctx.fillText('BÀN TIỆC', 256, 138);
            ctx.fillStyle = '#FFF9EE';
            ctx.font = '700 156px "Times New Roman", Georgia, serif';
            ctx.fillText('VIP', 256, 360);
            ctx.fillStyle = '#D8B058';
            ctx.fillRect(156, 430, 200, 2.5);
            ctx.fillStyle = '#F2D593';
            this._fitCanvasFont(ctx, coupleLine, 420, (s) => `italic 700 ${s}px "Times New Roman", Georgia, serif`, 34, 20);
            ctx.fillText(coupleLine, 256, 518);
            this._uploadCanvasToNamedMaterial('Mat_Table_Number', c, true);
        }

        // 9. Replace Both Hardcoded 3D "NT" Monograms on Stage & Photobooth with Real Glowing Couple Monogram
        this._initMonogramOverlayQuad(monogram);

        // 10. Swap ALL 7 3D Wedding Portrait Materials with the Couple's REAL Invitation Photos!
        const photoUrls = [];
        const addUrl = (u) => {
            const s = String(u || '').trim();
            if (!s) return;
            if (!photoUrls.includes(s)) photoUrls.push(s);
        };
        addUrl(profile.cover_photo_url);
        if (Array.isArray(profile.gallery_photos)) {
            profile.gallery_photos.forEach(addUrl);
        }
        addUrl(profile.groom_photo_url);
        addUrl(profile.bride_photo_url);

        if (photoUrls.length > 0) {
            const slotMatNames = [
                'Mat_Couple_Canvas',
                'Mat_Wedding_Photo_01',
                'Mat_Wedding_Photo_02',
                'Mat_Wedding_Photo_03',
                'Mat_Wedding_Photo_04',
                'Mat_Wedding_Photo_05',
                'Mat_Wedding_Photo_06',
            ];
            slotMatNames.forEach((matName, slotIdx) => {
                const url = photoUrls[slotIdx % photoUrls.length];
                const img = new Image();
                img.crossOrigin = 'anonymous';
                img.onload = () => {
                    const pc = document.createElement('canvas');
                    pc.width = 768;
                    pc.height = 1152;
                    const pctx = pc.getContext('2d');
                    pctx.fillStyle = '#1d1216';
                    pctx.fillRect(0, 0, pc.width, pc.height);
                    // Smart face-safe object-fit: cover (bias top 22% so couple's faces are never cut off!)
                    const sc = Math.max(pc.width / img.naturalWidth, pc.height / img.naturalHeight);
                    const dw = img.naturalWidth * sc;
                    const dh = img.naturalHeight * sc;
                    pctx.drawImage(img, (pc.width - dw) * 0.5, (pc.height - dh) * 0.22, dw, dh);
                    this._uploadCanvasToNamedMaterial(matName, pc, true, 0.24);

                    if (slotIdx === 0) {
                        this._coupleHeroImg = img;
                        this._renderPersonalizedLedIdle(info, img);
                    }
                };
                img.src = url;
            });
        }
    }

    /**
     * Ưu tiên bản .glb.gz (nhẹ hơn khoảng 2,5 lần); thiếu hoặc lỗi thì tải .glb gốc.
     */
    _fetchGlbBuffer(url) {
        const ready = prefetchedGlb.get(url);
        if (!ready) return fetchGlbBuffer(url);
        prefetchedGlb.delete(url);
        return ready.catch(() => fetchGlbBuffer(url));
    }

    async loadGLB() {
        const t0 = performance.now();
        this.onStatus('Đang tải Thành phố Trung tâm & Không gian Tiệc cưới 3D (.glb)...');
        const [buffer, colResp, detailLevels] = await Promise.all([
            this._fetchGlbBuffer(this.glbUrl),
            fetch(this.colliderUrl).catch(() => null),
            fetchDetailLevels(this.glbUrl),
        ]);
        this._detailLevels = detailLevels;
        if (colResp && colResp.ok) {
            this.colliders = await colResp.json();
        }

        this.metrics.glbSizeBytes = buffer.byteLength;

        const dv = new DataView(buffer);
        if (dv.getUint32(0, true) !== 0x46546C67) {
            throw new Error('INVALID_GLB_HEADER');
        }
        const jsonChunkLen = dv.getUint32(12, true);
        const gltf = JSON.parse(new TextDecoder('utf-8').decode(new Uint8Array(buffer, 20, jsonChunkLen)));
        const binChunkOffset = 20 + jsonChunkLen + 8;
        // Đọc thẳng trên tệp đã tải, không sao chép thêm một bản (~17 MB).
        const binBuffer = { buffer, offset: binChunkOffset };

        this.onStatus('Đang giải mã PBR Normal/Emissive, khung xương 65-bone & bản đồ va chạm...');
        await this._buildTextures(gltf, binBuffer);
        this._buildMaterials(gltf);
        this._buildMeshes(gltf, binBuffer);
        this._buildNodes(gltf);
        this._buildSkins(gltf, binBuffer);
        this._buildAnimations(gltf, binBuffer);
        this._indexStaticAndDynamicScene();
        this._applyBusinessPhaseVisibility();
        if (this.weddingProfile) {
            this.applyWeddingPersonalization(this.weddingProfile);
        }

        this.metrics.loadTimeMs = Math.round(performance.now() - t0);
        this.onStatus('Sẵn sàng — Di chuyển bằng W/A/S/D trong khuôn viên tiệc cưới (đã bật giới hạn & va chạm)');
        this.resize();
        this.startLoop();
        await this._waitForFirstView();
        this._preloadLocalAvatar();
    }

    /** Giữ màn chờ tới khi ảnh của những vật đang thấy đã về, nhiều nhất 4 giây. */
    async _waitForFirstView() {
        const deadline = performance.now() + 4000;
        const probedAt = this._renderFrameId + 20; // đủ số khung để GPU trả lời vật nào lộ ra
        const isBlocked = () => document.hidden || (this.isHandheld && window.innerHeight > window.innerWidth);
        let settled = 0;
        while (performance.now() < deadline && !isBlocked() && settled < 3) {
            await new Promise((resolve) => setTimeout(resolve, 50));
            settled = this._renderFrameId > probedAt && this.textureStream.pending === 0 ? settled + 1 : 0;
        }
    }

    /**
     * Thu nhỏ texture trên điện thoại: cạnh giảm một nửa thì bộ nhớ GPU còn một phần tư.
     */
    async _shrinkBitmap(bitmap, maxSide) {
        const scale = maxSide / Math.max(bitmap.width, bitmap.height);
        if (scale >= 1) return bitmap;
        const resized = await createImageBitmap(bitmap, {
            resizeWidth: Math.max(1, Math.round(bitmap.width * scale)),
            resizeHeight: Math.max(1, Math.round(bitmap.height * scale)),
            resizeQuality: 'high',
        });
        bitmap.close();
        return resized;
    }

    /** Địa chỉ tệp đi kèm GLB, giữ nguyên ?v= để được lưu đệm lâu dài. */
    _assetUrl(uri) {
        const base = new URL(this.glbUrl, window.location.href);
        const url = new URL(uri, base);
        url.search = base.search;
        return url.href;
    }

    async _buildTextures(gltf, binBuffer) {
        const gl = this.gl;
        const images = gltf.images || [];
        const textures = gltf.textures || [];
        const bufferViews = gltf.bufferViews || [];
        const anisoExt = gl.getExtension('EXT_texture_filter_anisotropic');
        const maxAniso = anisoExt ? Math.min(8, gl.getParameter(anisoExt.MAX_TEXTURE_MAX_ANISOTROPY_EXT)) : 0;

        const decodedImages = await Promise.all(images.map(async (imgDef) => {
            if (imgDef.bufferView !== undefined) {
                const bv = bufferViews[imgDef.bufferView];
                const slice = new Uint8Array(binBuffer.buffer, binBuffer.offset + (bv.byteOffset || 0), bv.byteLength);
                const blob = new Blob([slice], { type: imgDef.mimeType || 'image/png' });
                const bitmap = await createImageBitmap(blob, { imageOrientation: 'none' });
                return this.isHandheld ? this._shrinkBitmap(bitmap, 512) : bitmap;
            }
            return null;
        }));

        const texBySrc = new Map();
        const fallbackPixel = new Uint8Array([255, 255, 255, 255]);
        this.textures = textures.map((texDef) => {
            const srcIdx = texDef.source ?? texDef.extensions?.EXT_texture_webp?.source;
            if (srcIdx !== undefined && texBySrc.has(srcIdx)) {
                return texBySrc.get(srcIdx);
            }
            if (images[srcIdx]?.uri) {
                const tex = this.textureStream.create(this._assetUrl(images[srcIdx].uri), images[srcIdx].extras?.placeholder);
                texBySrc.set(srcIdx, tex);
                return tex;
            }
            const bmp = srcIdx !== undefined ? decodedImages[srcIdx] : null;
            const tex = gl.createTexture();
            gl.bindTexture(gl.TEXTURE_2D, tex);
            if (bmp && bmp.width > 0 && bmp.height > 0) {
                gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, bmp);
                gl.generateMipmap(gl.TEXTURE_2D);
                gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR_MIPMAP_LINEAR);
                gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR);
                gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.REPEAT);
                gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.REPEAT);
                if (anisoExt && maxAniso > 1) {
                    gl.texParameterf(gl.TEXTURE_2D, anisoExt.TEXTURE_MAX_ANISOTROPY_EXT, maxAniso);
                }
            } else {
                gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, 1, 1, 0, gl.RGBA, gl.UNSIGNED_BYTE, fallbackPixel);
                gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR);
                gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR);
            }
            if (srcIdx !== undefined) {
                texBySrc.set(srcIdx, tex);
            }
            return tex;
        });

        for (const bmp of decodedImages) {
            try { bmp?.close?.(); } catch (_) {}
        }
    }

    _buildMaterials(gltf) {
        this.materials = (gltf.materials || []).map((m, idx) => {
            const pbr = m.pbrMetallicRoughness || {};
            const baseColorFactor = pbr.baseColorFactor || [1.0, 1.0, 1.0, 1.0];
            const metallic = pbr.metallicFactor !== undefined ? pbr.metallicFactor : 0.0;
            const roughness = pbr.roughnessFactor !== undefined ? pbr.roughnessFactor : 0.65;
            const emissiveFactor = m.emissiveFactor || [0.0, 0.0, 0.0];
            const emStrength = m.extensions?.KHR_materials_emissive_strength?.emissiveStrength ?? 1.0;
            const isSparkMat = Boolean(m.name && m.name.includes('Mat_Spark_Gold_Glow'));
            const emCap = isSparkMat ? 4.2 : 2.8;
            const scaledEmissive = emissiveFactor.map((v) => v * Math.min(emStrength, emCap));

            const baseTexIdx = pbr.baseColorTexture ? pbr.baseColorTexture.index : -1;
            const emTexIdx = m.emissiveTexture ? m.emissiveTexture.index : -1;
            const normTexIdx = m.normalTexture ? m.normalTexture.index : -1;
            const mrTexIdx = pbr.metallicRoughnessTexture ? pbr.metallicRoughnessTexture.index : -1;
            const alphaModeStr = m.alphaMode || 'OPAQUE';
            const alphaMode = alphaModeStr === 'BLEND' ? 2 : (alphaModeStr === 'MASK' ? 1 : 0);

            if (m.name && m.name.includes('Mat_LED_Screen')) {
                this.ledMaterialIndices.push(idx);
                this.ledMaterialSet.add(idx);
            }
            const isCityNightMat = Boolean(m.name && (
                m.name.includes('Mat_City_Tower_Glass') ||
                m.name.includes('Mat_City_Shophouse_Facade') ||
                m.name.includes('Mat_City_Lamp_Glow') ||
                m.name.includes('Mat_City_Shopfront_Glass') ||
                m.name.includes('Mat_City_Boutique_Signs')
            ));
            const isShopfrontGlass = Boolean(m.name && m.name.includes('Mat_City_Shopfront_Glass'));
            const isPhotoMat = Boolean(m.name && m.name.includes('Mat_Couple_Photo'));
            const finalEmissive = isShopfrontGlass
                ? [Math.min(0.95, scaledEmissive[0] * 0.72), Math.min(0.76, scaledEmissive[1] * 0.68), Math.min(0.45, scaledEmissive[2] * 0.62)]
                : (isPhotoMat ? scaledEmissive.map((v) => v * 0.45) : scaledEmissive);
            const finalBase = isPhotoMat
                ? [baseColorFactor[0] * 0.80, baseColorFactor[1] * 0.80, baseColorFactor[2] * 0.80, baseColorFactor[3]]
                : baseColorFactor;

            return {
                name: m.name || `Mat_${idx}`,
                baseColorFactor: new Float32Array(finalBase),
                emissiveFactor: new Float32Array(finalEmissive),
                metallic,
                roughness,
                normalScale: m.normalTexture?.scale ?? 1.0,
                alphaCutoff: m.alphaCutoff ?? 0.5,
                alphaMode,
                isCityNightMat,
                isMirrorFloor: Boolean(m.name && m.name.includes('Mat_Red_Carpet_Royal')),
                baseTex: baseTexIdx >= 0 ? this.textures[baseTexIdx] : null,
                emissiveTex: emTexIdx >= 0 ? this.textures[emTexIdx] : null,
                normalTex: normTexIdx >= 0 ? this.textures[normTexIdx] : null,
                mrTex: mrTexIdx >= 0 ? this.textures[mrTexIdx] : null,
            };
        });

        this.defaultMaterial = {
            name: 'Default',
            baseColorFactor: new Float32Array([0.85, 0.82, 0.78, 1.0]),
            emissiveFactor: new Float32Array([0, 0, 0]),
            metallic: 0.0,
            roughness: 0.7,
            normalScale: 1.0,
            alphaCutoff: 0.5,
            alphaMode: 0,
            isCityNightMat: false,
            isMirrorFloor: false,
            baseTex: null, emissiveTex: null, normalTex: null, mrTex: null,
        };
    }

    _getAccessorData(gltf, binBuffer, accessorIdx) {
        const acc = gltf.accessors[accessorIdx];
        const bv = gltf.bufferViews[acc.bufferView];
        const byteOffset = binBuffer.offset + (bv.byteOffset || 0) + (acc.byteOffset || 0);
        const numComps = { SCALAR: 1, VEC2: 2, VEC3: 3, VEC4: 4, MAT4: 16 }[acc.type] || 1;
        const count = acc.count * numComps;
        let TypedArr = Float32Array;
        if (acc.componentType === 5123) TypedArr = Uint16Array;
        else if (acc.componentType === 5125) TypedArr = Uint32Array;
        else if (acc.componentType === 5121) TypedArr = Uint8Array;
        return { array: new TypedArr(binBuffer.buffer, byteOffset, count), count: acc.count, componentType: acc.componentType };
    }

    /**
     * Đưa một lưới lên GPU: vị trí để riêng (lượt bóng chỉ đọc phần này), pháp tuyến và UV xếp chung.
     * Pháp tuyến nén 10 bit mỗi trục, mịn hơn mức làm tròn 1/128 sẵn có trong tệp GLB.
     */
    _createStaticVao(pos, norm, uv, idx) {
        const gl = this.gl;
        const count = pos.length / 3;
        const packed = new ArrayBuffer(count * 12);
        const packedNormals = new Int32Array(packed);
        const packedUvs = new Float32Array(packed);
        for (let i = 0; i < count; i++) {
            const nx = norm ? Math.round(norm[i * 3] * 511) : 0;
            const ny = norm ? Math.round(norm[i * 3 + 1] * 511) : 511;
            const nz = norm ? Math.round(norm[i * 3 + 2] * 511) : 0;
            packedNormals[i * 3] = (nx & 1023) | ((ny & 1023) << 10) | ((nz & 1023) << 20);
            packedUvs[i * 3 + 1] = uv ? uv[i * 2] : 0;
            packedUvs[i * 3 + 2] = uv ? uv[i * 2 + 1] : 0;
        }

        const vao = gl.createVertexArray();
        gl.bindVertexArray(vao);
        gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer());
        gl.bufferData(gl.ARRAY_BUFFER, pos, gl.STATIC_DRAW);
        gl.enableVertexAttribArray(0);
        gl.vertexAttribPointer(0, 3, gl.FLOAT, false, 0, 0);
        gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer());
        gl.bufferData(gl.ARRAY_BUFFER, packed, gl.STATIC_DRAW);
        gl.enableVertexAttribArray(1);
        gl.vertexAttribPointer(1, 4, gl.INT_2_10_10_10_REV, true, 12, 0);
        gl.enableVertexAttribArray(2);
        gl.vertexAttribPointer(2, 2, gl.FLOAT, false, 12, 4);
        if (idx) {
            gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, gl.createBuffer());
            gl.bufferData(gl.ELEMENT_ARRAY_BUFFER, idx, gl.STATIC_DRAW);
        }
        gl.bindVertexArray(null);
        return vao;
    }

    /** Đưa lên GPU một lưới tĩnh không được gộp lô (chỉ làm một lần cho mỗi lưới). */
    _ensurePrimVao(prim) {
        if (!prim.vao && prim._raw) {
            const { pos, norm, uv, idx } = prim._raw;
            prim.vao = this._createStaticVao(pos, norm, uv, idx);
        }
        return prim;
    }

    _buildMeshes(gltf, binBuffer) {
        const gl = this.gl;
        let totalVerts = 0, totalTris = 0;

        this.meshes = (gltf.meshes || []).map((meshDef, meshIndex) => {
            const prims = (meshDef.primitives || []).map((prim, primIndex) => {
                const posAcc = this._getAccessorData(gltf, binBuffer, prim.attributes.POSITION);
                totalVerts += posAcc.count;
                const normAcc = prim.attributes.NORMAL !== undefined ? this._getAccessorData(gltf, binBuffer, prim.attributes.NORMAL) : null;
                const uvAcc = prim.attributes.TEXCOORD_0 !== undefined ? this._getAccessorData(gltf, binBuffer, prim.attributes.TEXCOORD_0) : null;
                const idxAcc = prim.indices !== undefined ? this._getAccessorData(gltf, binBuffer, prim.indices) : null;
                const indexCount = idxAcc ? idxAcc.count : posAcc.count;
                const indexType = idxAcc ? idxAcc.componentType : gl.UNSIGNED_SHORT;
                totalTris += Math.floor(indexCount / 3);

                // Lưới tĩnh chưa đưa lên GPU ở đây: phần lớn sẽ được gộp lô, đưa lên hai lần chỉ tốn bộ nhớ.
                let vao = null;
                const hasSkinAttrs = (prim.attributes.JOINTS_0 !== undefined && prim.attributes.WEIGHTS_0 !== undefined);
                if (hasSkinAttrs) {
                    vao = this._createStaticVao(posAcc.array, normAcc?.array, uvAcc?.array, idxAcc?.array);
                    gl.bindVertexArray(vao);
                    const jAcc = this._getAccessorData(gltf, binBuffer, prim.attributes.JOINTS_0);
                    const jBuf = gl.createBuffer();
                    gl.bindBuffer(gl.ARRAY_BUFFER, jBuf);
                    gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(jAcc.array), gl.STATIC_DRAW);
                    gl.enableVertexAttribArray(3);
                    gl.vertexAttribPointer(3, 4, gl.FLOAT, false, 0, 0);

                    const wAcc = this._getAccessorData(gltf, binBuffer, prim.attributes.WEIGHTS_0);
                    const wFloat = (wAcc.componentType === 5126) ? wAcc.array : new Float32Array(wAcc.array);
                    const wBuf = gl.createBuffer();
                    gl.bindBuffer(gl.ARRAY_BUFFER, wBuf);
                    gl.bufferData(gl.ARRAY_BUFFER, wFloat, gl.STATIC_DRAW);
                    gl.enableVertexAttribArray(4);
                    gl.vertexAttribPointer(4, 4, gl.FLOAT, false, 0, 0);
                    gl.bindVertexArray(null);
                }
                // Compute exact local bounding sphere from glTF accessor min/max for zero-overhead frustum culling!
                const accDef = gltf.accessors?.[prim.attributes.POSITION];
                let minX = Infinity, minY = Infinity, minZ = Infinity;
                let maxX = -Infinity, maxY = -Infinity, maxZ = -Infinity;
                if (accDef && Array.isArray(accDef.min) && Array.isArray(accDef.max) && accDef.min.length >= 3 && accDef.max.length >= 3) {
                    minX = accDef.min[0]; minY = accDef.min[1]; minZ = accDef.min[2];
                    maxX = accDef.max[0]; maxY = accDef.max[1]; maxZ = accDef.max[2];
                } else {
                    const arr = posAcc.array;
                    for (let vi = 0; vi < arr.length; vi += 3) {
                        const vx = arr[vi], vy = arr[vi + 1], vz = arr[vi + 2];
                        if (vx < minX) minX = vx; if (vx > maxX) maxX = vx;
                        if (vy < minY) minY = vy; if (vy > maxY) maxY = vy;
                        if (vz < minZ) minZ = vz; if (vz > maxZ) maxZ = vz;
                    }
                }
                const bcx = (minX + maxX) * 0.5;
                const bcy = (minY + maxY) * 0.5;
                const bcz = (minZ + maxZ) * 0.5;
                const br = Math.max(0.05, Math.hypot(maxX - bcx, maxY - bcy, maxZ - bcz));
                return {
                    vao, indexCount, indexType,
                    hasIndices: prim.indices !== undefined,
                    hasSkinAttrs,
                    materialIdx: prim.material !== undefined ? prim.material : -1,
                    bounds: { cx: bcx, cy: bcy, cz: bcz, r: br, min: [minX, minY, minZ], max: [maxX, maxY, maxZ] },
                    _raw: !hasSkinAttrs ? {
                        pos: posAcc.array,
                        norm: normAcc ? normAcc.array : null,
                        uv: uvAcc ? uvAcc.array : null,
                        idx: idxAcc ? idxAcc.array : null,
                        levels: this._detailLevels?.find(meshIndex, primIndex, posAcc.count, indexCount) || null,
                        vertCount: posAcc.count,
                    } : null,
                };
            });
            let mMinX = Infinity, mMinY = Infinity, mMinZ = Infinity;
            let mMaxX = -Infinity, mMaxY = -Infinity, mMaxZ = -Infinity;
            for (const p of prims) {
                const b = p.bounds;
                if (b.cx - b.r < mMinX) mMinX = b.cx - b.r;
                if (b.cy - b.r < mMinY) mMinY = b.cy - b.r;
                if (b.cz - b.r < mMinZ) mMinZ = b.cz - b.r;
                if (b.cx + b.r > mMaxX) mMaxX = b.cx + b.r;
                if (b.cy + b.r > mMaxY) mMaxY = b.cy + b.r;
                if (b.cz + b.r > mMaxZ) mMaxZ = b.cz + b.r;
            }
            const mcx = Number.isFinite(mMinX) ? (mMinX + mMaxX) * 0.5 : 0;
            const mcy = Number.isFinite(mMinY) ? (mMinY + mMaxY) * 0.5 : 0;
            const mcz = Number.isFinite(mMinZ) ? (mMinZ + mMaxZ) * 0.5 : 0;
            const mr = Number.isFinite(mMinX) ? Math.max(0.1, Math.hypot(mMaxX - mcx, mMaxY - mcy, mMaxZ - mcz)) : 10;
            const edge = (side, pick) => [0, 1, 2].map((axis) => pick(...prims.map((p) => p.bounds[side][axis])));
            return { name: meshDef.name || '', primitives: prims, bounds: { cx: mcx, cy: mcy, cz: mcz, r: mr, min: edge('min', Math.min), max: edge('max', Math.max) } };
        });

        this.metrics.vertices = totalVerts;
        this.metrics.triangles = totalTris;
        this.metrics.meshCount = this.meshes.length;
    }

    _buildNodes(gltf) {
        this.nodes = (gltf.nodes || []).map((n, idx) => ({
            index: idx,
            name: n.name || `Node_${idx}`,
            meshIdx: n.mesh !== undefined ? n.mesh : -1,
            skinIdx: n.skin !== undefined ? n.skin : -1,
            children: n.children || [],
            translation: n.translation ? new Float32Array(n.translation) : new Float32Array([0, 0, 0]),
            rotation: n.rotation ? new Float32Array(n.rotation) : new Float32Array([0, 0, 0, 1]),
            scale: n.scale ? new Float32Array(n.scale) : new Float32Array([1, 1, 1]),
            matrix: n.matrix ? new Float32Array(n.matrix) : null,
            localMat: mat4Identity(),
            worldMat: mat4Identity(),
            normalMat: new Float32Array(9),
            hidden: n.name && (n.name.startsWith('NavBounds') || n.name.startsWith('Zone_')),
            phaseHidden: false,
            castsShadow: !(n.name && (n.name.startsWith('City_Master_') || n.name.startsWith('Stage_BeamCone') || n.name.startsWith('Stage_GoboLight') || n.name.startsWith('Stage_SparkPlume'))),
        }));

        const hasParent = new Set();
        this.nodes.forEach((n) => n.children.forEach((c) => hasParent.add(c)));
        this.rootNodeIndices = this.nodes.map((_, i) => i).filter((i) => !hasParent.has(i));
        this.metrics.nodeCount = this.nodes.length;

        // Index Animated Downtown Traffic Cars & Moving-Head Stage Beams for Living V4 World!
        this.trafficNodes = [];
        this.movingBeamNodes = [];
        for (const n of this.nodes) {
            if (n.name.startsWith('City_TrafficCar_')) {
                const tag = n.name.replace('City_TrafficCar_', '');
                const axis = (tag.startsWith('S') || tag.startsWith('N')) ? 'x' : 'z';
                const dir = (tag === 'S1' || tag === 'N1' || tag === 'E1') ? 1 : -1;
                const speed = (tag === 'S1' || tag === 'E1') ? 7.2 : 5.8;
                const minV = axis === 'x' ? -56.0 : -30.0;
                const maxV = axis === 'x' ? 56.0 : 44.0;
                this.trafficNodes.push({ node: n, axis, dir, speed, minV, maxV, startVal: axis === 'x' ? n.translation[0] : n.translation[2] });
            } else if (n.name.startsWith('Stage_MovingBeam_')) {
                this.movingBeamNodes.push({ node: n, baseRot: new Float32Array(n.rotation), idx: this.movingBeamNodes.length });
            }
        }
        this._initInteractiveHotspots();
        this._updateWorldMatrices(true);
    }

    /** Vật đứng yên, đục, không phải màn hình LED thì có thể dùng chung một lưới với các bản giống nó. */
    _isInstanceable(node) {
        if (node.meshIdx < 0 || node.skinIdx >= 0 || node.hidden || node.isDynamic) return false;
        return this.meshes[node.meshIdx].primitives.every((prim) => prim._raw
            && (this.materials[prim.materialIdx] || this.defaultMaterial).alphaMode !== 2
            && !this.ledMaterialSet.has(prim.materialIdx));
    }

    _indexStaticAndDynamicScene() {
        // Identify the tiny dynamic subset of venue nodes (traffic cars, moving beams, animated nodes, skins)
        // so 99% static venue architecture NEVER recalculates worldMat/normalMat every frame!
        const dynamicSet = new Set();
        for (const anim of this.animations) {
            for (const ch of anim.channels) dynamicSet.add(ch.targetNode);
        }
        for (const t of this.trafficNodes) dynamicSet.add(t.node.index);
        for (const b of this.movingBeamNodes) dynamicSet.add(b.node.index);
        for (const n of this.nodes) {
            if (n.skinIdx >= 0) dynamicSet.add(n.index);
        }

        const markBranch = (idx, parentDyn) => {
            const node = this.nodes[idx];
            if (!node) return false;
            const selfDyn = parentDyn || dynamicSet.has(idx);
            let childDyn = false;
            for (const cIdx of node.children) {
                if (markBranch(cIdx, selfDyn)) childDyn = true;
            }
            node.isDynamic = selfDyn;
            node.hasDynamicSubtree = selfDyn || childDyn;
            return node.hasDynamicSubtree;
        };

        this.dynamicRootIndices = [];
        for (const rIdx of this.rootNodeIndices) {
            if (markBranch(rIdx, false)) this.dynamicRootIndices.push(rIdx);
        }

        // Compute world-space bounding spheres once for every static mesh node & build spatially-batched material-sorted draw queues!
        this._updateWorldMatrices(true);
        this._identityMat4 = mat4Identity();
        this._identityMat3 = new Float32Array([1, 0, 0, 0, 1, 0, 0, 0, 1]);

        const gl = this.gl;
        const opaque = [];
        const blend = [];
        const shadow = [];
        const refl = [];
        const batchBuckets = new Map();

        const isPhaseOrSpecialNode = (name) => !name
            || name.startsWith('NPC_')
            || name.startsWith('Stage_SparkPlume_')
            || name.startsWith('LED_Screen_')
            || name === 'Stage_Monogram_NT'
            || name === 'Foyer_Photobooth_NT';

        // Mỗi ô là một cụm để hỏi "có bị che không"; hộp bao ôm mọi thứ thuộc ô đó.
        const occlusionBoxes = new Map();
        const occlusionGroup = (zone, min, max) => {
            if (zone.startsWith('big:')) return null;
            const box = occlusionBoxes.get(zone) || { min: [Infinity, Infinity, Infinity], max: [-Infinity, -Infinity, -Infinity] };
            for (let axis = 0; axis < 3; axis++) {
                box.min[axis] = Math.min(box.min[axis], min[axis]);
                box.max[axis] = Math.max(box.max[axis], max[axis]);
            }
            occlusionBoxes.set(zone, box);
            return box;
        };

        const placementsByMesh = new Map(); // lưới lặp lại nhiều -> các vị trí của nó
        const repeats = new Map();
        for (const node of this.nodes) {
            if (this._isInstanceable(node) && !isPhaseOrSpecialNode(node.name)) repeats.set(node.meshIdx, (repeats.get(node.meshIdx) || 0) + 1);
        }

        for (const node of this.nodes) {
            if (node.meshIdx < 0) continue;
            const mesh = this.meshes[node.meshIdx];
            if (!mesh) continue;
            const skin = node.skinIdx >= 0 ? this.skins[node.skinIdx] : null;
            const m = node.worldMat;
            const mb = mesh.bounds;
            if (!node.isDynamic && !skin && mb) {
                const wx = m[0] * mb.cx + m[4] * mb.cy + m[8] * mb.cz + m[12];
                const wy = m[1] * mb.cx + m[5] * mb.cy + m[9] * mb.cz + m[13];
                const wz = m[2] * mb.cx + m[6] * mb.cy + m[10] * mb.cz + m[14];
                const sx = Math.hypot(m[0], m[1], m[2]);
                const sy = Math.hypot(m[4], m[5], m[6]);
                const sz = Math.hypot(m[8], m[9], m[10]);
                const wr = mb.r * Math.max(sx, sy, sz) * 1.04 + 0.15;
                node.worldSphere = [wx, wy, wz, wr];
            } else {
                node.worldSphere = null;
            }

            const skipReflNode = node.name.startsWith('Floor_')
                || node.name.startsWith('Plaza_Granite')
                || node.name.startsWith('Hall_Interior')
                || node.name.startsWith('City_Master_')
                || node.name.startsWith('City_Road_');

            // Shadow ortho box covers X ∈ [-36, +36], Z ∈ [-30, +42] -> skip distant skyline towers cleanly!
            const inShadowBox = !node.worldSphere || (
                Math.abs(node.worldSphere[0]) - node.worldSphere[3] <= 38.0
                && Math.abs(node.worldSphere[2] - 6.0) - node.worldSphere[3] <= 38.0
            );

            // Spatial zone for static batching (keeps tight bounding spheres for 6-plane frustum culling!)
            let spatialZone = 'hall_r';
            if (node.worldSphere) {
                const wx = node.worldSphere[0];
                const wz = node.worldSphere[2];
                if (wz < -18.0) spatialZone = 'city_n';
                else if (wz > 30.0) spatialZone = 'city_s';
                else if (wx < -14.0) spatialZone = 'city_w';
                else if (wx > 14.0) spatialZone = 'city_e';
                else if (wz < -4.5) spatialZone = 'stage';
                else if (wz >= 20.5) spatialZone = 'plaza';
                else if (wz >= 13.5) spatialZone = 'foyer';
                else spatialZone = wx < 0 ? 'hall_l' : 'hall_r';
                // Khu tiệc đông đồ: chia ô nhỏ để phần sau lưng và ngoài khung hình không bị vẽ.
                const cell = spatialZone.startsWith('city') ? this.cityCell : this.batchCell;
                spatialZone += `:${Math.floor(wx / cell)}:${Math.floor(wz / cell)}`;
                // Tường, sàn, mái phủ rộng là thứ che các cụm khác: gộp riêng và luôn vẽ, để không kéo giãn hộp bao của ô.
                if (node.worldSphere[3] > this.occluderRadius) spatialZone = `big:${spatialZone}`;
            }

            const nodeBatchable = !node.hidden
                && !node.isDynamic
                && !skin
                && !isPhaseOrSpecialNode(node.name);

            if (nodeBatchable && this._isInstanceable(node) && repeats.get(node.meshIdx) >= MIN_INSTANCES) {
                const box = worldBox(mesh.bounds, m);
                if (!placementsByMesh.has(mesh)) placementsByMesh.set(mesh, []);
                placementsByMesh.get(mesh).push({
                    matrix: m,
                    box,
                    group: occlusionGroup(spatialZone, box.min, box.max),
                    castsShadow: node.castsShadow && inShadowBox,
                    scale: Math.max(Math.hypot(m[0], m[1], m[2]), Math.hypot(m[4], m[5], m[6]), Math.hypot(m[8], m[9], m[10])),
                });
                continue;
            }

            for (const prim of mesh.primitives) {
                const mat = this.materials[prim.materialIdx] || this.defaultMaterial;
                const isAnyLedMat = this.ledMaterialSet.has(prim.materialIdx);

                if (nodeBatchable && mat.alphaMode !== 2 && !isAnyLedMat && prim._raw) {
                    const key = `${prim.materialIdx}|${spatialZone}|${node.castsShadow ? 1 : 0}|${inShadowBox ? 1 : 0}|${skipReflNode ? 1 : 0}`;
                    let bucket = batchBuckets.get(key);
                    if (!bucket) {
                        bucket = {
                            mat,
                            matIdx: prim.materialIdx,
                            castsShadow: node.castsShadow && inShadowBox,
                            allowRefl: !skipReflNode && !mat.isMirrorFloor,
                            zone: spatialZone,
                            entries: [],
                        };
                        batchBuckets.set(key, bucket);
                    }
                    bucket.entries.push({ node, prim });
                    continue;
                }

                if (node.hidden) continue;
                const item = {
                    node,
                    skin,
                    prim: this._ensurePrimVao(prim),
                    mat,
                    matIdx: prim.materialIdx,
                    isAnyLedMat,
                    isRightLedNode: isAnyLedMat && node.name === 'LED_Screen_Right_16x9_Surface',
                };
                if (mat.alphaMode === 2) {
                    blend.push(item);
                } else {
                    opaque.push(item);
                    if (node.castsShadow && inShadowBox) {
                        shadow.push(item);
                    }
                    if (!skipReflNode && !mat.isMirrorFloor) {
                        refl.push(item);
                    }
                }
            }
        }

        // Vật lặp lại nhiều: một lưới trên GPU, vẽ mọi bản bằng một lệnh cho mỗi chất liệu và mức chi tiết.
        const instanceNode = { hidden: false, phaseHidden: false, isInstanced: true, worldSphere: null };
        this.instancedMeshes = [...placementsByMesh].map(([mesh, placements]) => {
            const instances = new InstancedMesh(gl, placements);
            instances.primitives = mesh.primitives.map((prim) => {
                const { pos, norm, uv } = prim._raw;
                const part = instances.addPrimitive(prim._raw, this._detailLevels?.errors, (indices) => this._createStaticVao(pos, norm, uv, indices));
                const item = {
                    node: instanceNode,
                    skin: null,
                    prim: Object.assign(part, { instances }),
                    mat: this.materials[prim.materialIdx] || this.defaultMaterial,
                    matIdx: prim.materialIdx,
                    isAnyLedMat: false,
                    isRightLedNode: false,
                };
                opaque.push(item);
                refl.push(item);
                return part;
            });
            return instances;
        });

        // Bake multi-instance static opaque buckets into single world-space VAOs (slashes WebGL2 draw calls ~15x with 100% identical visuals!)
        let mergedBucketCount = 0;
        let mergedSourcePrims = 0;
        for (const bucket of batchBuckets.values()) {
            const entries = bucket.entries;
            if (entries.length === 1) {
                const { node, prim } = entries[0];
                const { min, max } = worldBox(prim.bounds, node.worldMat);
                const singleItem = {
                    node,
                    skin: null,
                    prim: this._ensurePrimVao(prim),
                    group: occlusionGroup(bucket.zone, min, max),
                    mat: bucket.mat,
                    matIdx: bucket.matIdx,
                    isAnyLedMat: false,
                    isRightLedNode: false,
                };
                opaque.push(singleItem);
                if (bucket.castsShadow) shadow.push(singleItem);
                if (bucket.allowRefl) refl.push(singleItem);
                continue;
            }

            let totalVerts = 0;
            let totalIndices = 0;
            for (let ei = 0; ei < entries.length; ei++) {
                const raw = entries[ei].prim._raw;
                totalVerts += raw.vertCount;
                totalIndices += raw.idx ? raw.idx.length : raw.vertCount;
            }
            if (totalVerts === 0 || totalIndices === 0) continue;

            const outPos = new Float32Array(totalVerts * 3);
            const outNorm = new Float32Array(totalVerts * 3);
            const outUv = new Float32Array(totalVerts * 2);
            const merged = mergeIndices(entries.map(({ node, prim }) => {
                const m = node.worldMat;
                return {
                    ...prim._raw,
                    scale: Math.max(Math.hypot(m[0], m[1], m[2]), Math.hypot(m[4], m[5], m[6]), Math.hypot(m[8], m[9], m[10])),
                    box: worldBox(prim.bounds, m),
                };
            }), this._detailLevels?.errors);

            let minX = Infinity, minY = Infinity, minZ = Infinity;
            let maxX = -Infinity, maxY = -Infinity, maxZ = -Infinity;
            let baseVert = 0;

            for (let ei = 0; ei < entries.length; ei++) {
                const { node, prim } = entries[ei];
                const raw = prim._raw;
                const m = node.worldMat;
                const nm = node.normalMat;
                const pos = raw.pos;
                const norm = raw.norm;
                const uv = raw.uv;
                const vc = raw.vertCount;

                const m0 = m[0], m1 = m[1], m2 = m[2];
                const m4 = m[4], m5 = m[5], m6 = m[6];
                const m8 = m[8], m9 = m[9], m10 = m[10];
                const m12 = m[12], m13 = m[13], m14 = m[14];
                const n0 = nm[0], n1 = nm[1], n2 = nm[2];
                const n3 = nm[3], n4 = nm[4], n5 = nm[5];
                const n6 = nm[6], n7 = nm[7], n8 = nm[8];

                for (let v = 0; v < vc; v++) {
                    const p3 = v * 3;
                    const o3 = (baseVert + v) * 3;
                    const px = pos[p3], py = pos[p3 + 1], pz = pos[p3 + 2];
                    const wx = m0 * px + m4 * py + m8 * pz + m12;
                    const wy = m1 * px + m5 * py + m9 * pz + m13;
                    const wz = m2 * px + m6 * py + m10 * pz + m14;
                    outPos[o3] = wx;
                    outPos[o3 + 1] = wy;
                    outPos[o3 + 2] = wz;
                    if (wx < minX) minX = wx; if (wx > maxX) maxX = wx;
                    if (wy < minY) minY = wy; if (wy > maxY) maxY = wy;
                    if (wz < minZ) minZ = wz; if (wz > maxZ) maxZ = wz;

                    const nx = norm ? norm[p3] : 0.0;
                    const ny = norm ? norm[p3 + 1] : 1.0;
                    const nz = norm ? norm[p3 + 2] : 0.0;
                    const tnx = n0 * nx + n3 * ny + n6 * nz;
                    const tny = n1 * nx + n4 * ny + n7 * nz;
                    const tnz = n2 * nx + n5 * ny + n8 * nz;
                    const invN = 1.0 / (Math.hypot(tnx, tny, tnz) || 1.0);
                    outNorm[o3] = tnx * invN;
                    outNorm[o3 + 1] = tny * invN;
                    outNorm[o3 + 2] = tnz * invN;

                    const o2 = (baseVert + v) * 2;
                    if (uv) {
                        const u2 = v * 2;
                        outUv[o2] = uv[u2];
                        outUv[o2 + 1] = uv[u2 + 1];
                    } else {
                        outUv[o2] = 0.0;
                        outUv[o2 + 1] = 0.0;
                    }
                }

                baseVert += vc;
            }

            const vao = this._createStaticVao(outPos, outNorm, outUv, merged.array);

            const bcx = (minX + maxX) * 0.5;
            const bcy = (minY + maxY) * 0.5;
            const bcz = (minZ + maxZ) * 0.5;
            const br = Math.max(0.1, Math.hypot(maxX - bcx, maxY - bcy, maxZ - bcz) * 1.02 + 0.15);

            const batchNode = {
                hidden: false,
                phaseHidden: false,
                isBatchIdentity: true,
                worldMat: this._identityMat4,
                normalMat: this._identityMat3,
                worldSphere: [bcx, bcy, bcz, br],
            };
            const batchPrim = {
                vao,
                indexCount: merged.count,
                indexType: merged.array instanceof Uint32Array ? gl.UNSIGNED_INT : gl.UNSIGNED_SHORT,
                levels: merged.levels,
                parts: merged.parts,
                box: { min: [minX, minY, minZ], max: [maxX, maxY, maxZ] },
                hasIndices: true,
                hasSkinAttrs: false,
                materialIdx: bucket.matIdx,
            };
            const batchItem = {
                node: batchNode,
                skin: null,
                prim: batchPrim,
                group: occlusionGroup(bucket.zone, [minX, minY, minZ], [maxX, maxY, maxZ]),
                mat: bucket.mat,
                matIdx: bucket.matIdx,
                isAnyLedMat: false,
                isRightLedNode: false,
            };
            opaque.push(batchItem);
            if (bucket.castsShadow) shadow.push(batchItem);
            if (bucket.allowRefl) refl.push(batchItem);
            mergedBucketCount++;
            mergedSourcePrims += entries.length;
        }

        this._detailLevels = null;
        // Release all temporary CPU raw attribute views immediately so the GLB ArrayBuffer can be garbage-collected!
        for (const mesh of this.meshes) {
            for (const prim of mesh.primitives) {
                prim._raw = null;
            }
        }

        // Sort opaque / reflection / shadow items by materialIdx so consecutive draws reuse bound textures & uniforms!
        const byMat = (a, b) => a.matIdx - b.matIdx;
        for (const it of opaque) it.isSimple = it.mat.alphaMode === 0 && !it.mat.isMirrorFloor && !it.isAnyLedMat;
        opaque.sort(byMat);
        refl.sort(byMat);
        shadow.sort((a, b) => (a.skin ? 1 : 0) - (b.skin ? 1 : 0));

        this._opaqueDrawItems = opaque;
        this._blendDrawItems = blend;
        this._shadowDrawItems = shadow;
        this._reflDrawItems = refl;
        this.occlusion.setGroups(occlusionBoxes);
        this.metrics.batchedDrawGroups = mergedBucketCount;
        this.metrics.batchedSourcePrims = mergedSourcePrims;
    }

    _extractFrustumPlanes(vp) {
        const p = this._frustumPlanes;
        // Gribb-Hartmann extraction (column-major mat4): Left, Right, Bottom, Top, Near, Far
        const setPlane = (off, a, b, c, d) => {
            const inv = 1.0 / (Math.hypot(a, b, c) || 1.0);
            p[off] = a * inv;
            p[off + 1] = b * inv;
            p[off + 2] = c * inv;
            p[off + 3] = d * inv;
        };
        setPlane(0,  vp[3] + vp[0], vp[7] + vp[4], vp[11] + vp[8],  vp[15] + vp[12]); // Left
        setPlane(4,  vp[3] - vp[0], vp[7] - vp[4], vp[11] - vp[8],  vp[15] - vp[12]); // Right
        setPlane(8,  vp[3] + vp[1], vp[7] + vp[5], vp[11] + vp[9],  vp[15] + vp[13]); // Bottom
        setPlane(12, vp[3] - vp[1], vp[7] - vp[5], vp[11] - vp[9],  vp[15] - vp[13]); // Top
        setPlane(16, vp[3] + vp[2], vp[7] + vp[6], vp[11] + vp[10], vp[15] + vp[14]); // Near
        setPlane(20, vp[3] - vp[2], vp[7] - vp[6], vp[11] - vp[10], vp[15] - vp[14]); // Far
    }

    _isSphereInFrustum(s) {
        if (!s) return true;
        const p = this._frustumPlanes;
        const x = s[0], y = s[1], z = s[2], r = -s[3];
        if (p[0] * x + p[1] * y + p[2] * z + p[3] < r) return false;
        if (p[4] * x + p[5] * y + p[6] * z + p[7] < r) return false;
        if (p[8] * x + p[9] * y + p[10] * z + p[11] < r) return false;
        if (p[12] * x + p[13] * y + p[14] * z + p[15] < r) return false;
        if (p[16] * x + p[17] * y + p[18] * z + p[19] < r) return false;
        if (p[20] * x + p[21] * y + p[22] * z + p[23] < r) return false;
        return true;
    }

    /** Hộp (đã nới thêm `margin` mét) có chạm vào khung hình không. */
    _isBoxInFrustum(min, max, margin) {
        const p = this._frustumPlanes;
        for (let i = 0; i < 24; i += 4) {
            // Chỉ cần thử góc nằm xa nhất về phía trong của từng mặt phẳng.
            const x = p[i] > 0 ? max[0] : min[0];
            const y = p[i + 1] > 0 ? max[1] : min[1];
            const z = p[i + 2] > 0 ? max[2] : min[2];
            if (p[i] * x + p[i + 1] * y + p[i + 2] * z + p[i + 3] < -margin) return false;
        }
        return true;
    }

    /** Cả hộp nằm gọn trong khung hình. */
    _isBoxInsideFrustum(min, max) {
        const p = this._frustumPlanes;
        for (let i = 0; i < 24; i += 4) {
            const x = p[i] > 0 ? min[0] : max[0];
            const y = p[i + 1] > 0 ? min[1] : max[1];
            const z = p[i + 2] > 0 ? min[2] : max[2];
            if (p[i] * x + p[i + 1] * y + p[i + 2] * z + p[i + 3] < 0) return false;
        }
        return true;
    }

    /** Nhân vật đứng tại (x, y, z) có thể lọt vào khung hình không. */
    _isActorInView(actor, radius = 2.2) {
        return this._isPointInFrustum(actor.x, actor.y + 0.95, actor.z, radius);
    }

    _isPointInFrustum(x, y, z, radius) {
        const p = this._frustumPlanes;
        const r = -radius;
        if (p[0] * x + p[1] * y + p[2] * z + p[3] < r) return false;
        if (p[4] * x + p[5] * y + p[6] * z + p[7] < r) return false;
        if (p[8] * x + p[9] * y + p[10] * z + p[11] < r) return false;
        if (p[12] * x + p[13] * y + p[14] * z + p[15] < r) return false;
        if (p[16] * x + p[17] * y + p[18] * z + p[19] < r) return false;
        if (p[20] * x + p[21] * y + p[22] * z + p[23] < r) return false;
        return true;
    }

    _initInteractiveHotspots() {
        // Exact 3D clickable hotspots (glTF Y-up: X, Y=height, Z=-blenderY)
        this.interactiveHotspots = [
            { id: 'qr_kiosk', type: 'qr', label: 'Quầy Lễ Tân & Kiosk Quét Mã QR Check-In', pos: [-4.6, 1.15, 17.0], r: 2.35 },
            { id: 'stage_ceremony', type: 'stage', label: 'Sân Khấu Lễ Tân Hôn — Cô Dâu & Chú Rể', pos: [0.0, 1.85, -9.45], r: 2.65 },
            { id: 'stage_cake', type: 'stage', label: 'Bánh Cưới 5 Tầng & Tháp Champagne', pos: [-5.15, 1.55, -9.55], r: 1.35 },
            { id: 'photobooth', type: 'album', label: 'Khu Chụp Ảnh Photobooth & Album Cưới HD', pos: [5.2, 1.35, 16.0], r: 2.15, photoIdx: 0 },
            // 9 Clickable Wedding Portraits (Plaza, Foyer Gallery, Hall Walls & Stage!)
            { id: 'photo_1', type: 'album', label: 'Xem Album Ảnh Cưới HD #1', pos: [-6.8, 1.4, 25.4], r: 1.25, photoIdx: 0 },
            { id: 'photo_2', type: 'album', label: 'Xem Album Ảnh Cưới HD #2', pos: [-6.8, 1.4, 22.4], r: 1.25, photoIdx: 1 },
            { id: 'photo_3', type: 'album', label: 'Xem Album Ảnh Cưới HD #3', pos: [6.8, 1.4, 25.4], r: 1.25, photoIdx: 2 },
            { id: 'photo_4', type: 'album', label: 'Xem Album Ảnh Cưới HD #4', pos: [6.8, 1.4, 22.4], r: 1.25, photoIdx: 3 },
            { id: 'photo_5', type: 'album', label: 'Xem Bộ Ảnh Gallery Sảnh Lễ Tân', pos: [-8.9, 2.4, 16.8], r: 2.1, photoIdx: 4 },
            { id: 'photo_6', type: 'album', label: 'Xem Đại Tranh Cưới Sân Khấu', pos: [-4.12, 2.55, -11.28], r: 1.4, photoIdx: 5 },
            { id: 'photo_7', type: 'album', label: 'Xem Đại Tranh Cưới Sân Khấu', pos: [4.12, 2.55, -11.28], r: 1.4, photoIdx: 6 },
        ];
        // Add all 16 clickable 5-Star Banquet Tables!
        const tXs = [-6.65, -3.15, 3.15, 6.65];
        const tZs = [10.40, 6.50, 2.60, -1.30];
        let tNum = 0;
        for (const tz of tZs) {
            for (const tx of tXs) {
                tNum++;
                this.interactiveHotspots.push({
                    id: `table_${tNum}`,
                    type: 'table',
                    tableNum: tNum,
                    label: `Bàn Tiệc VIP #${String(tNum).padStart(2, '0')} — Xem Thực Đơn & Ngồi Vào Bàn`,
                    pos: [tx, 0.92, tz],
                    r: 1.15,
                });
            }
        }
    }

    _updateLivingWorld(nowSec) {
        // 1. Drive 6 Downtown Cars continuously along all 4 City Boulevards!
        for (const tc of this.trafficNodes) {
            const span = tc.maxV - tc.minV;
            let raw = tc.startVal + tc.dir * tc.speed * nowSec - tc.minV;
            raw = ((raw % span) + span) % span;
            const val = tc.minV + raw;
            if (tc.axis === 'x') tc.node.translation[0] = val;
            else tc.node.translation[2] = val;
        }
        // 2. Smoothly sweep 4 Moving-Head Stage Concert Beams across the Starlight Ceiling (Energized neon mode during DJ Party!)
        const isDjMode = Boolean(this.choreoState?.dj_mode);
        const beamSpeed = isDjMode ? 2.45 : 0.72;
        const beamAmp = isDjMode ? 0.44 : 0.22;
        for (const mb of this.movingBeamNodes) {
            const swing = Math.sin(nowSec * beamSpeed + mb.idx * 1.45) * beamAmp;
            const half = swing * 0.5;
            const sz = Math.sin(half), cz = Math.cos(half);
            // Multiply base quaternion by small local Z-swing
            const bx = mb.baseRot[0], by = mb.baseRot[1], bz = mb.baseRot[2], bw = mb.baseRot[3];
            mb.node.rotation[0] = bx * cz - by * sz;
            mb.node.rotation[1] = by * cz + bx * sz;
            mb.node.rotation[2] = bz * cz + bw * sz;
            mb.node.rotation[3] = bw * cz - bz * sz;

            if (mb.node.meshIdx >= 0) {
                const mesh = this.meshes[mb.node.meshIdx];
                const prim = mesh?.primitives?.[0];
                const mat = prim ? this.materials[prim.materialIdx] : null;
                if (mat) {
                    if (!mat._origEmissive) mat._origEmissive = new Float32Array(mat.emissiveFactor);
                    if (isDjMode) {
                        const huePhase = nowSec * 1.65 + mb.idx * 1.57;
                        const pulse = 0.78 + 0.22 * Math.sin(nowSec * 12.566 + mb.idx);
                        mat.emissiveFactor[0] = (0.55 + 0.45 * Math.sin(huePhase)) * pulse * 1.4;
                        mat.emissiveFactor[1] = (0.35 + 0.55 * Math.sin(huePhase + 2.09)) * pulse * 1.3;
                        mat.emissiveFactor[2] = (0.60 + 0.40 * Math.sin(huePhase + 4.18)) * pulse * 1.5;
                    } else {
                        mat.emissiveFactor.set(mat._origEmissive);
                    }
                }
            }
        }
    }

    triggerCelebrationBurst() {
        this.celebrationUntilMs = performance.now() + 9000;
        this._playSparkleChime();
    }

    sitAtTable(tableNum) {
        const hs = this.interactiveHotspots.find((h) => h.type === 'table' && h.tableNum === tableNum);
        if (!hs) return;
        const [tx, , tz] = hs.pos;
        const seatX = tx + (tx < 0 ? 0.85 : -0.85);
        const seatZ = tz + 0.72;
        const dx = 0.0 - seatX;
        const dz = -9.45 - seatZ;
        this.sitAtExactSeat(seatX, 0.0, seatZ, Math.atan2(-dx, -dz));
    }

    sitAtExactSeat(x, y, z, yaw) {
        let sx = Number(x) || 0;
        const sy = Number(y) || 0;
        let sz = Number(z) || 0;
        let resolvedYaw = Number.isFinite(yaw) ? yaw : 0;

        // Guarantee seated avatar ALWAYS faces cleanly INWARD toward the banquet table center (never backward into backrest!)
        let nearestTbl = null;
        let bestDist = 2.4;
        for (const hs of (this.interactiveHotspots || [])) {
            if (hs.type !== 'table') continue;
            const d = Math.hypot(hs.pos[0] - sx, hs.pos[2] - sz);
            if (d < bestDist) {
                bestDist = d;
                nearestTbl = hs;
            }
        }
        if (nearestTbl && bestDist > 0.25) {
            const dx = nearestTbl.pos[0] - sx;
            const dz = nearestTbl.pos[2] - sz;
            resolvedYaw = Math.atan2(-dx, -dz);
            // Seat cushion center sits cleanly at r=1.08m from table center so back rests gently against chair backrest & knees clear tablecloth!
            const len = Math.hypot(dx, dz) || 1;
            const targetR = 1.07;
            sx = nearestTbl.pos[0] - (dx / len) * targetR;
            sz = nearestTbl.pos[2] - (dz / len) * targetR;
        }

        this.camera.pos = [sx, sy + 1.24, sz];
        this.camera.yaw = resolvedYaw;
        this.seatedBodyYaw = resolvedYaw;
        this.localAvatarYaw = resolvedYaw;
        this.camera.pitch = -0.06;
        this.camera.freeFlyOverview = false;
        this.seatedMode = true;
        this.playerVelX = 0;
        this.playerVelZ = 0;
        this.playerSpeed = 0;
        this.localTurnRate = 0;
        this.jumpOffsetY = 0;
        this.verticalVel = 0;
        if (this.cinematicTourActive) this.setCinematicTour(false);
        this._detectActiveZone();
    }

    standUp() {
        if (!this.seatedMode) return;
        this.seatedMode = false;
        const groundY = this._getGroundElevation(this.camera.pos[0], this.camera.pos[2]);
        this.camera.pos[1] = (this.colliders?.eyeHeight || 1.62) + groundY;
    }

    setVirtualJoystick(right, forward) {
        this.moveInput.right = Math.max(-1, Math.min(1, Number(right) || 0));
        this.moveInput.forward = Math.max(-1, Math.min(1, Number(forward) || 0));
    }

    setSprint(active) {
        this.sprintActive = Boolean(active);
        if (!this.sprintActive) this.doubleTapSprintActive = false;
    }

    jump() {
        if (this.seatedMode || this.jumpOffsetY > 0.02) return;
        this.verticalVel = 4.9;
        this.jumpClipKind = this.playerSpeed > 2.45 ? 'run_jump' : 'jump';
        const gender = this._getAvatarGender(this.localAvatarMeta?.avatar_id);
        this._ensureAvatarAnim(gender, this.jumpClipKind);
        // Trigger clean start-from-0 jump action on local avatar immediately
        this.localAnimState.prevAction = this.localAnimState.activeAction;
        this.localAnimState.prevActionTime = this.localAnimState.actionTime;
        this.localAnimState.prevActionWeight = this.localAnimState.actionWeight;
        this.localAnimState.activeAction = this.jumpClipKind;
        this.localAnimState.actionTime = 0;
        this.localAnimState.actionWeight = 0.2;
    }

    highlightTargetBeacon(x, z, label = 'Bàn của tôi') {
        this.targetBeacon = { x: Number(x) || 0, z: Number(z) || 0, label };
    }

    clearTargetBeacon() {
        this.targetBeacon = null;
    }

    setRemotePeers(peers) {
        this.remotePeers = Array.isArray(peers) ? peers : [];
        const aliveIds = new Set();
        const now = performance.now();
        for (const p of this.remotePeers) {
            if (!p || !p.participant_uuid) continue;
            aliveIds.add(p.participant_uuid);
            const cur = this.peerLerpMap.get(p.participant_uuid);
            const seed = (p.participant_uuid ? p.participant_uuid.charCodeAt(0) : 0) * 0.37;
            if (!cur) {
                this.peerLerpMap.set(p.participant_uuid, {
                    ...p,
                    rx: Number(p.x) || 0,
                    ry: Number(p.y) || 0,
                    rz: Number(p.z) || 0,
                    ryaw: Number(p.yaw) || 0,
                    tx: Number(p.x) || 0,
                    ty: Number(p.y) || 0,
                    tz: Number(p.z) || 0,
                    tyaw: Number(p.yaw) || 0,
                    vx: 0,
                    vz: 0,
                    turnRate: 0,
                    animState: this._createAvatarAnimState(seed),
                    updatedAt: now,
                });
            } else {
                Object.assign(cur, p, {
                    tx: Number(p.x) || 0,
                    ty: Number(p.y) || 0,
                    tz: Number(p.z) || 0,
                    tyaw: Number(p.yaw) || 0,
                    updatedAt: now,
                });
            }
        }
        for (const id of Array.from(this.peerLerpMap.keys())) {
            if (!aliveIds.has(id)) this.peerLerpMap.delete(id);
        }
    }

    reconcileServerPosition(authX, authY, authZ) {
        if (this.seatedMode || this.camera.freeFlyOverview) return;
        const dx = (Number(authX) || 0) - this.camera.pos[0];
        const dz = (Number(authZ) || 0) - this.camera.pos[2];
        const err = Math.hypot(dx, dz);
        if (err > 3.2) {
            this.camera.pos[0] = Number(authX) || 0;
            this.camera.pos[2] = Number(authZ) || 0;
        } else if (err > 0.45) {
            this.camera.pos[0] += dx * 0.22;
            this.camera.pos[2] += dz * 0.22;
        }
        if (Number.isFinite(authY)) {
            const eye = (this.colliders?.eyeHeight || 1.62) + Number(authY) + this.jumpOffsetY;
            if (Math.abs(eye - this.camera.pos[1]) > 0.22) {
                this.camera.pos[1] += (eye - this.camera.pos[1]) * 0.22;
            }
        }
    }

    setCameraMode(mode) {
        const next = mode === 'tpv' ? 'tpv' : 'fpv';
        if (next === 'tpv' && this.cameraMode !== 'tpv') {
            this.localAvatarYaw = this.camera.yaw;
        }
        this.cameraMode = next;
    }

    setLocalAvatarMeta(meta) {
        const prevEmote = this.localAvatarMeta?.emote || null;
        this.localAvatarMeta = Object.assign({}, this.localAvatarMeta, meta || {});
        if (this.localAvatarMeta.avatar_id) {
            const resolved = this._resolveAvatarId(this.localAvatarMeta.avatar_id);
            const g = this._getAvatarGender(resolved);
            if (this.localAvatarMeta.emote) {
                this._ensureAvatarAnim(g, this.localAvatarMeta.emote);
                if (this.localAvatarMeta.emote !== prevEmote) {
                    this.localAnimState.forceRestartAction = true;
                }
            }
        }
    }

    setLocalEmote(emote) {
        const next = emote ? String(emote).trim() : null;
        this.localAnimState.forceRestartAction = Boolean(next);
        this.setLocalAvatarMeta({ emote: next });
    }

    setAudioDuckLevel(factor) {
        this.audioDuckFactor = Math.max(0.15, Math.min(1.0, Number(factor) || 1.0));
    }

    getCameraTransform() {
        return {
            x: this.camera.pos[0],
            y: this.camera.pos[1],
            z: this.camera.pos[2],
            yaw: this.camera.yaw,
            pitch: this.camera.pitch,
        };
    }

    // ==================== 67-BONE PHOTOREALISTIC HUMAN AVATAR & MOCAP SYSTEM ====================

    _resolveAvatarId(rawId) {
        const key = String(rawId || '').trim();
        if (AVATAR_IDS.has(key)) return key;
        if (AVATAR_ALIASES[key]) return AVATAR_ALIASES[key];
        return 'lady_tweed_cream_maxi';
    }

    _getAvatarGender(rawId) {
        const id = this._resolveAvatarId(rawId);
        return (id.startsWith('lady_')
            || id === 'role_bride_royal'
            || id.endsWith('_mother')
            || id === 'staff_waiter_female'
            || id === 'role_receptionist_aodai'
            || id === 'role_usher_hostess') ? 'f' : 'm';
    }

    /**
     * Nhân vật khác chỉ được tải khi lọt vào khung hình (xem _drawSkinnedHumanAvatar). Riêng nhân vật
     * của khách thì tải sẵn, để đổi sang góc nhìn thứ ba hoặc chụp ảnh là có ngay.
     */
    _preloadLocalAvatar() {
        const id = this.localAvatarMeta?.avatar_id;
        if (!id) return;
        this._ensureAvatarAsset(id);
        ['idle', 'walk'].forEach((clip) => this._ensureAvatarAnim(this._getAvatarGender(this._resolveAvatarId(id)), clip));
    }

    _ensureDslrCameraAsset() {
        if (this.dslrCameraAsset) {
            return this.dslrCameraAsset.status === 'ready' ? this.dslrCameraAsset : null;
        }
        this.dslrCameraAsset = { status: 'loading' };
        this.loadQueue.add('pro_dslr_camera', () => this._fetchGlbBuffer(`${this.avatarBaseUrl}/props/pro_dslr_camera.glb?v=2`)
            .then((buf) => this._parseAvatarGlb(buf)))
            .then((asset) => {
                this.dslrCameraAsset = { status: 'ready', ...asset };
            })
            .catch(() => {
                this.dslrCameraAsset = { status: 'error' };
            });
        return null;
    }

    _ensureWirelessMicAsset() {
        if (this.wirelessMicAsset) {
            return this.wirelessMicAsset.status === 'ready' ? this.wirelessMicAsset : null;
        }
        this.wirelessMicAsset = { status: 'loading' };
        this.loadQueue.add('wireless_mic', () => this._fetchGlbBuffer(`${this.avatarBaseUrl}/props/wireless_mic.glb?v=1`)
            .then((buf) => this._parseAvatarGlb(buf)))
            .then((asset) => {
                this.wirelessMicAsset = { status: 'ready', ...asset };
            })
            .catch(() => {
                this.wirelessMicAsset = { status: 'error' };
            });
        return null;
    }

    _ensureDjBoothAsset() {
        if (this.djBoothAsset) {
            return this.djBoothAsset.status === 'ready' ? this.djBoothAsset : null;
        }
        this.djBoothAsset = { status: 'loading' };
        this.loadQueue.add('dj_booth', () => this._fetchGlbBuffer(`${this.avatarBaseUrl}/props/dj_booth.glb?v=1`)
            .then((buf) => this._parseAvatarGlb(buf)))
            .then((asset) => {
                this.djBoothAsset = { status: 'ready', ...asset };
            })
            .catch(() => {
                this.djBoothAsset = { status: 'error' };
            });
        return null;
    }

    _ensureServingTrayAsset() {
        if (this.servingTrayAsset) {
            return this.servingTrayAsset.status === 'ready' ? this.servingTrayAsset : null;
        }
        this.servingTrayAsset = { status: 'loading' };
        this.loadQueue.add('serving_tray', () => this._fetchGlbBuffer(`${this.avatarBaseUrl}/props/serving_tray.glb?v=1`)
            .then((buf) => this._parseAvatarGlb(buf)))
            .then((asset) => {
                this.servingTrayAsset = { status: 'ready', ...asset };
            })
            .catch(() => {
                this.servingTrayAsset = { status: 'error' };
            });
        return null;
    }

    _ensureChampagneFluteAsset() {
        if (this.champagneFluteAsset) {
            return this.champagneFluteAsset.status === 'ready' ? this.champagneFluteAsset : null;
        }
        this.champagneFluteAsset = { status: 'loading' };
        this.loadQueue.add('champagne_flute', () => this._fetchGlbBuffer(`${this.avatarBaseUrl}/props/champagne_flute.glb?v=2`)
            .then((buf) => this._parseAvatarGlb(buf)))
            .then((asset) => {
                this.champagneFluteAsset = { status: 'ready', ...asset };
            })
            .catch(() => {
                this.champagneFluteAsset = { status: 'error' };
            });
        return null;
    }

    _ensureAvatarAsset(rawId) {
        const id = this._resolveAvatarId(rawId);
        const existing = this.avatarAssetCache.get(id);
        if (existing) {
            return existing.status === 'ready' ? existing : null;
        }

        const entry = { status: 'loading', id };
        this.avatarAssetCache.set(id, entry);
        const url = `${this.avatarBaseUrl}/${id}.glb?v=9`;
        this.loadQueue.add(id, () => Promise.all([this._fetchGlbBuffer(url), fetchDetailLevels(url)])
            .then(([buf, detailLevels]) => this._parseAvatarGlb(buf, detailLevels)))
            .then((asset) => {
                this.avatarAssetCache.set(id, { status: 'ready', id, ...asset });
            })
            .catch(() => {
                this.avatarAssetCache.set(id, { status: 'error', id });
            });
        return null;
    }

    _ensureAvatarAnim(gender, clipName) {
        const g = gender === 'f' ? 'f' : 'm';
        const clip = AVATAR_VALID_CLIPS.has(clipName) ? clipName : 'idle';
        const key = `${g}_${clip}`;
        const existing = this.avatarAnimCache.get(key);
        if (existing) {
            return existing.status === 'ready' ? existing : null;
        }

        this.avatarAnimCache.set(key, { status: 'loading', key });
        this.loadQueue.add(key, () => this._fetchGlbBuffer(`${this.avatarBaseUrl}/anims/${key}.glb?v=10`)
            .then((buf) => this._parseAnimGlb(buf)))
            .then((parsed) => {
                this.avatarAnimCache.set(key, { status: 'ready', key, ...parsed });
            })
            .catch(() => {
                this.avatarAnimCache.set(key, { status: 'error', key });
            });
        return null;
    }

    async _parseAvatarGlb(buffer, detailLevels = null) {
        const gl = this.gl;
        const dv = new DataView(buffer);
        if (dv.getUint32(0, true) !== 0x46546C67) throw new Error('INVALID_AVATAR_GLB');
        const jsonLen = dv.getUint32(12, true);
        const gltf = JSON.parse(new TextDecoder('utf-8').decode(new Uint8Array(buffer, 20, jsonLen)));
        const binOff = 20 + jsonLen + 8;
        const binBuffer = { buffer, offset: binOff };

        // 1. Decode embedded WebP/PNG PBR textures
        const images = gltf.images || [];
        const bufferViews = gltf.bufferViews || [];
        const decodedImages = await Promise.all(images.map(async (imgDef) => {
            if (imgDef.bufferView === undefined) return null;
            const bv = bufferViews[imgDef.bufferView];
            const slice = new Uint8Array(binBuffer.buffer, binBuffer.offset + (bv.byteOffset || 0), bv.byteLength);
            const blob = new Blob([slice], { type: imgDef.mimeType || 'image/webp' });
            return await createImageBitmap(blob, { imageOrientation: 'none' });
        }));

        const texBySrc = new Map();
        const fallbackPixel = new Uint8Array([255, 255, 255, 255]);
        const textures = [];
        for (const texDef of gltf.textures || []) {
            const srcIdx = texDef.source ?? texDef.extensions?.EXT_texture_webp?.source;
            if (srcIdx !== undefined && texBySrc.has(srcIdx)) {
                textures.push(texBySrc.get(srcIdx));
                continue;
            }
            // Mỗi khung hình chỉ đưa một texture lên GPU để người chơi không thấy khựng khi có nhân vật mới.
            await this.loadQueue.uploadSlot();
            const bmp = srcIdx !== undefined ? decodedImages[srcIdx] : null;
            const tex = gl.createTexture();
            gl.bindTexture(gl.TEXTURE_2D, tex);
            if (bmp && bmp.width > 0 && bmp.height > 0) {
                gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, bmp);
                gl.generateMipmap(gl.TEXTURE_2D);
                gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR_MIPMAP_LINEAR);
                gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR);
                gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.REPEAT);
                gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.REPEAT);
            } else {
                gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, 1, 1, 0, gl.RGBA, gl.UNSIGNED_BYTE, fallbackPixel);
                gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR);
                gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR);
            }
            if (srcIdx !== undefined) {
                texBySrc.set(srcIdx, tex);
            }
            textures.push(tex);
        }
        await this.loadQueue.uploadSlot();

        // Ảnh mắt nhắm dùng khi chớp.
        const closedEye = closedEyeTexture(gl, gltf, decodedImages);

        for (const bmp of decodedImages) {
            try { bmp?.close?.(); } catch (_) {}
        }

        // 2. Build PBR materials
        const materials = (gltf.materials || []).map((m, idx) => {
            const pbr = m.pbrMetallicRoughness || {};
            const alphaModeStr = m.alphaMode || 'OPAQUE';
            return {
                name: m.name || `AvMat_${idx}`,
                baseColorFactor: new Float32Array(pbr.baseColorFactor || [1, 1, 1, 1]),
                emissiveFactor: new Float32Array(m.emissiveFactor || [0, 0, 0]),
                metallic: pbr.metallicFactor !== undefined ? pbr.metallicFactor : 0.0,
                roughness: pbr.roughnessFactor !== undefined ? pbr.roughnessFactor : 0.55,
                normalScale: m.normalTexture?.scale ?? 1.0,
                alphaCutoff: m.alphaCutoff ?? 0.5,
                alphaMode: alphaModeStr === 'BLEND' ? 2 : (alphaModeStr === 'MASK' ? 1 : 0),
                baseTex: pbr.baseColorTexture ? textures[pbr.baseColorTexture.index] : null,
                emissiveTex: m.emissiveTexture ? textures[m.emissiveTexture.index] : null,
                normalTex: m.normalTexture ? textures[m.normalTexture.index] : null,
                mrTex: pbr.metallicRoughnessTexture ? textures[pbr.metallicRoughnessTexture.index] : null,
            };
        });

        // 3. Build skinned WebGL2 VAOs
        const meshes = (gltf.meshes || []).map((meshDef, meshIndex) => {
            const primitives = (meshDef.primitives || []).map((prim, primIndex) => {
                const vao = gl.createVertexArray();
                gl.bindVertexArray(vao);

                const posAcc = this._getAccessorData(gltf, binBuffer, prim.attributes.POSITION);
                const posBuf = gl.createBuffer();
                gl.bindBuffer(gl.ARRAY_BUFFER, posBuf);
                gl.bufferData(gl.ARRAY_BUFFER, posAcc.array, gl.STATIC_DRAW);
                gl.enableVertexAttribArray(0);
                gl.vertexAttribPointer(0, 3, gl.FLOAT, false, 0, 0);

                if (prim.attributes.NORMAL !== undefined) {
                    const normAcc = this._getAccessorData(gltf, binBuffer, prim.attributes.NORMAL);
                    const normBuf = gl.createBuffer();
                    gl.bindBuffer(gl.ARRAY_BUFFER, normBuf);
                    gl.bufferData(gl.ARRAY_BUFFER, normAcc.array, gl.STATIC_DRAW);
                    gl.enableVertexAttribArray(1);
                    gl.vertexAttribPointer(1, 3, gl.FLOAT, false, 0, 0);
                } else {
                    gl.disableVertexAttribArray(1);
                    gl.vertexAttrib3f(1, 0, 1, 0);
                }

                if (prim.attributes.TEXCOORD_0 !== undefined) {
                    const uvAcc = this._getAccessorData(gltf, binBuffer, prim.attributes.TEXCOORD_0);
                    const uvBuf = gl.createBuffer();
                    gl.bindBuffer(gl.ARRAY_BUFFER, uvBuf);
                    gl.bufferData(gl.ARRAY_BUFFER, uvAcc.array, gl.STATIC_DRAW);
                    gl.enableVertexAttribArray(2);
                    gl.vertexAttribPointer(2, 2, gl.FLOAT, false, 0, 0);
                } else {
                    gl.disableVertexAttribArray(2);
                    gl.vertexAttrib2f(2, 0, 0);
                }

                const hasSkinAttrs = (prim.attributes.JOINTS_0 !== undefined && prim.attributes.WEIGHTS_0 !== undefined);
                if (hasSkinAttrs) {
                    const jAcc = this._getAccessorData(gltf, binBuffer, prim.attributes.JOINTS_0);
                    const jBuf = gl.createBuffer();
                    gl.bindBuffer(gl.ARRAY_BUFFER, jBuf);
                    gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(jAcc.array), gl.STATIC_DRAW);
                    gl.enableVertexAttribArray(3);
                    gl.vertexAttribPointer(3, 4, gl.FLOAT, false, 0, 0);

                    const wAcc = this._getAccessorData(gltf, binBuffer, prim.attributes.WEIGHTS_0);
                    const wFloat = (wAcc.componentType === 5126) ? wAcc.array : new Float32Array(wAcc.array);
                    const wBuf = gl.createBuffer();
                    gl.bindBuffer(gl.ARRAY_BUFFER, wBuf);
                    gl.bufferData(gl.ARRAY_BUFFER, wFloat, gl.STATIC_DRAW);
                    gl.enableVertexAttribArray(4);
                    gl.vertexAttribPointer(4, 4, gl.FLOAT, false, 0, 0);
                } else {
                    gl.disableVertexAttribArray(3);
                    gl.disableVertexAttribArray(4);
                }

                let indexCount = posAcc.count, indexType = gl.UNSIGNED_SHORT;
                let levels = null;
                if (prim.indices !== undefined) {
                    const idxAcc = this._getAccessorData(gltf, binBuffer, prim.indices);
                    const merged = mergeIndices([{
                        idx: idxAcc.array,
                        levels: detailLevels?.find(meshIndex, primIndex, posAcc.count, idxAcc.count) || null,
                        vertCount: posAcc.count,
                        scale: 1,
                    }], detailLevels?.errors);
                    gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, gl.createBuffer());
                    gl.bufferData(gl.ELEMENT_ARRAY_BUFFER, merged.array, gl.STATIC_DRAW);
                    indexCount = merged.count;
                    indexType = merged.array.BYTES_PER_ELEMENT === 4 ? gl.UNSIGNED_INT : gl.UNSIGNED_SHORT;
                    levels = merged.levels;
                }
                // Há miệng: độ dời đỉnh của morph mouthOpen (chỉ đầu và răng nhân vật có).
                const mouthIdx = meshDef.extras?.targetNames?.indexOf('mouthOpen') ?? -1;
                if (mouthIdx >= 0) {
                    const mouthAcc = this._getAccessorData(gltf, binBuffer, prim.targets[mouthIdx].POSITION);
                    gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer());
                    gl.bufferData(gl.ARRAY_BUFFER, mouthAcc.array, gl.STATIC_DRAW);
                    gl.enableVertexAttribArray(5);
                    gl.vertexAttribPointer(5, 3, gl.FLOAT, false, 0, 0);
                }

                gl.bindVertexArray(null);
                return {
                    vao, indexCount, indexType, levels,
                    hasIndices: prim.indices !== undefined,
                    hasSkinAttrs,
                    materialIdx: prim.material !== undefined ? prim.material : -1,
                };
            });
            return { name: meshDef.name || '', primitives };
        });

        // 4. Build 67-bone skeleton hierarchy & rest pose snapshots
        const nodes = (gltf.nodes || []).map((n, idx) => {
            const restT = n.translation ? new Float32Array(n.translation) : new Float32Array([0, 0, 0]);
            const restR = n.rotation ? new Float32Array(n.rotation) : new Float32Array([0, 0, 0, 1]);
            const restS = n.scale ? new Float32Array(n.scale) : new Float32Array([1, 1, 1]);
            return {
                index: idx,
                name: n.name || `Node_${idx}`,
                meshIdx: n.mesh !== undefined ? n.mesh : -1,
                skinIdx: n.skin !== undefined ? n.skin : -1,
                children: n.children || [],
                restTranslation: restT,
                restRotation: restR,
                restScale: restS,
                translation: new Float32Array(restT),
                rotation: new Float32Array(restR),
                scale: new Float32Array(restS),
                localMat: mat4Identity(),
                worldMat: mat4Identity(),
                normalMat: new Float32Array(9),
            };
        });

        const hasParent = new Set();
        nodes.forEach((n) => n.children.forEach((c) => hasParent.add(c)));
        const rootNodeIndices = nodes.map((_, i) => i).filter((i) => !hasParent.has(i));
        const nodeByName = new Map();
        for (const n of nodes) nodeByName.set(n.name, n);

        const skins = (gltf.skins || []).map((skinDef) => {
            const joints = (skinDef.joints || []).slice(0, 72);
            const ibmAcc = skinDef.inverseBindMatrices !== undefined
                ? this._getAccessorData(gltf, binBuffer, skinDef.inverseBindMatrices).array.slice()
                : null;
            return {
                joints,
                inverseBindMatrices: ibmAcc,
                jointMatrices: new Float32Array(72 * 16),
            };
        });

        return { textures, materials, meshes, nodes, rootNodeIndices, nodeByName, skins, closedEye };
    }

    _parseAnimGlb(buffer) {
        const dv = new DataView(buffer);
        if (dv.getUint32(0, true) !== 0x46546C67) throw new Error('INVALID_ANIM_GLB');
        const jsonLen = dv.getUint32(12, true);
        const gltf = JSON.parse(new TextDecoder('utf-8').decode(new Uint8Array(buffer, 20, jsonLen)));
        const binOff = 20 + jsonLen + 8;
        const binBuffer = { buffer, offset: binOff };

        const nodes = gltf.nodes || [];
        const anim = (gltf.animations || [])[0];
        const tracks = new Map();
        let duration = 0.0;

        if (anim) {
            const samplers = (anim.samplers || []).map((s) => ({
                input: this._getAccessorData(gltf, binBuffer, s.input).array,
                output: this._getAccessorData(gltf, binBuffer, s.output).array,
            }));
            for (const ch of (anim.channels || [])) {
                const targetNode = nodes[ch.target?.node];
                const boneName = targetNode?.name;
                const sampler = samplers[ch.sampler];
                if (!boneName || !sampler || !sampler.input.length) continue;
                const lastT = sampler.input[sampler.input.length - 1];
                if (lastT > duration) duration = lastT;

                let rec = tracks.get(boneName);
                if (!rec) {
                    rec = {};
                    tracks.set(boneName, rec);
                }
                if (ch.target.path === 'rotation') {
                    rec.rot = sampler;
                } else if (ch.target.path === 'translation' && boneName === 'Hips') {
                    rec.trans = sampler;
                }
            }
        }
        // Infer exact constant-velocity cyclic period so looping clips NEVER stall or snap at frame wrap!
        let dtFrame = 1 / 24;
        const hipsRot = tracks.get('Hips')?.rot;
        if (hipsRot && hipsRot.input.length > 2) {
            const d0 = hipsRot.input[1] - hipsRot.input[0];
            if (d0 > 0.005 && d0 < 0.2) dtFrame = d0;
        }
        const qDist = (v, i, j) => {
            const o1 = i * 4, o2 = j * 4;
            const d = Math.min(1, Math.abs(
                v[o1] * v[o2] + v[o1 + 1] * v[o2 + 1] + v[o1 + 2] * v[o2 + 2] + v[o1 + 3] * v[o2 + 3]
            ));
            return 2 * Math.acos(d);
        };
        let sumStep = 0, sumWrap = 0, limbCnt = 0;
        for (const bn of ['LeftUpLeg', 'RightUpLeg', 'LeftLeg', 'RightLeg', 'LeftArm', 'RightArm']) {
            const r = tracks.get(bn)?.rot;
            if (!r || r.input.length < 4) continue;
            const n = r.input.length;
            sumStep += 0.5 * (qDist(r.output, n - 2, n - 1) + qDist(r.output, 0, 1));
            sumWrap += qDist(r.output, n - 1, 0);
            limbCnt++;
        }
        const safeDur = Math.max(0.2, duration);
        const wrapRatio = (limbCnt > 0 && sumStep > 1e-4) ? (sumWrap / sumStep) : 0;
        // Inclusive endpoint (f[N-1] ≈ f[0], ratio < 0.28): drop duplicate knot at N-1 so period == dur with 0ms stall
        // Exclusive endpoint (f[N-1] is 1 partial/full frame before f[0]): extend period by exact constant-velocity wrapDt
        const dropDuplicateEnd = wrapRatio < 0.28;
        const wrapDt = dropDuplicateEnd ? 0 : dtFrame * Math.max(0.35, Math.min(1.25, wrapRatio));
        const loopPeriod = dropDuplicateEnd ? safeDur : (safeDur + wrapDt);
        return { duration: safeDur, dtFrame, wrapDt, loopPeriod, dropDuplicateEnd, tracks };
    }

    _createAvatarAnimState(phaseSeed = 0) {
        return {
            _uid: this._nextAnimStateUid++,
            _phaseSeed: phaseSeed,
            idleTime: (phaseSeed * 2.3) % 20.0,
            stridePhase: (phaseSeed * 0.41) % 6.0,
            smoothSpeed: 0,
            smoothBank: 0,
            smoothHeadYaw: 0,
            activeAction: null,
            actionTime: 0,
            actionWeight: 0,
            prevAction: null,
            prevActionTime: 0,
            prevActionWeight: 0,
            upperBodyOverlay: null,
            upperBodyTime: 0,
            upperBodyWeight: 0,
            forceRestartAction: false,
        };
    }

    _stepAvatarAnimState(st, gender, dt, speedMps, turnRate, desiredAction, lookHeadYaw = 0, desiredOverlay = null) {
        const clampedDt = Math.min(0.08, Math.max(0.0001, dt));
        st.idleTime += clampedDt;

        // Smooth physical speed & lateral banking lean
        const spdRate = speedMps > st.smoothSpeed ? 11.0 : 14.0;
        st.smoothSpeed += (speedMps - st.smoothSpeed) * (1 - Math.exp(-spdRate * clampedDt));
        if (st.smoothSpeed < 0.025 && speedMps < 0.025) st.smoothSpeed = 0;

        const targetBank = Math.max(-1, Math.min(1, turnRate * Math.min(1, st.smoothSpeed / 2.2) * 0.26));
        st.smoothBank += (targetBank - st.smoothBank) * (1 - Math.exp(-8.5 * clampedDt));

        // Frame-rate independent idle head look-at (updated ONCE per frame so Shadow & Main pass match 100%)
        const actionSuppressHead = Math.min(1, st.actionWeight * 1.4);
        const targetHead = (st.smoothSpeed < 0.25 && actionSuppressHead < 0.25)
            ? Math.max(-0.46, Math.min(0.46, lookHeadYaw))
            : 0;
        st.smoothHeadYaw += (targetHead - st.smoothHeadYaw) * (1 - Math.exp(-9.0 * clampedDt));

        // Phase-locked stride integration modulo 6.0 (= LCM(1, 2, 3)) so multi-cycle walk/run clips NEVER teleport mid-clip!
        if (st.smoothSpeed > 0.04) {
            const mWalk = AVATAR_LOCO_META[`${gender}_walk`];
            const mRun = AVATAR_LOCO_META[`${gender}_run`];
            const wRun = smoothstep01((st.smoothSpeed - mWalk.speed) / Math.max(0.3, 3.45 - mWalk.speed));
            const effStride = mWalk.stride + (mRun.stride - mWalk.stride) * wRun;
            st.stridePhase = (st.stridePhase + (st.smoothSpeed * clampedDt) / Math.max(0.8, effStride)) % 6.0;
        }

        // Smooth crossfading action state machine (Jump, Sit, Talk, and all 8 Wedding Emotes)
        const normAction = (desiredAction && AVATAR_VALID_CLIPS.has(desiredAction) && !['idle', 'walk', 'jog', 'run'].includes(desiredAction))
            ? desiredAction
            : null;

        if (normAction && (normAction !== st.activeAction || st.forceRestartAction)) {
            if (st.activeAction && st.actionWeight > 0.05) {
                st.prevAction = st.activeAction;
                st.prevActionTime = st.actionTime;
                st.prevActionWeight = st.actionWeight;
            }
            st.activeAction = normAction;
            st.actionTime = 0;
            st.actionWeight = 0.001;
            st.forceRestartAction = false;
        }

        // Advance active action & smoothly blend in/out
        if (st.activeAction) {
            const clip = this.avatarAnimCache.get(`${gender}_${st.activeAction}`);
            const clipDur = (clip && clip.status === 'ready') ? clip.duration : 2.5;
            const isJump = st.activeAction === 'jump' || st.activeAction === 'run_jump';
            const timeScale = isJump ? (clipDur / 0.78) : 1.0;
            st.actionTime += clampedDt * timeScale;

            const isOneShot = AVATAR_ONESHOT_CLIPS.has(st.activeAction);
            const stillWanted = normAction === st.activeAction;

            if (isOneShot) {
                // Nhảy phản hồi nhanh; cử chỉ (chào, cúi, bắt tay...) vào và ra từ tốn hơn.
                const fadeIn = isJump ? 0.14 : 0.4;
                const fadeOut = isJump ? 0.22 : 0.45;
                const fadeOutStart = Math.max(0.18, clipDur - fadeOut);
                if (st.actionTime >= fadeOutStart || (!stillWanted && !isJump)) {
                    st.actionWeight = Math.max(0, st.actionWeight - clampedDt / fadeOut);
                } else {
                    st.actionWeight = Math.min(1, st.actionWeight + clampedDt / fadeIn);
                }
                if (st.actionTime >= clipDur || (st.actionWeight <= 0.001 && !stillWanted)) {
                    st.activeAction = null;
                    st.actionWeight = 0;
                    st.actionTime = 0;
                }
            } else {
                // Looping gesture / sit / clap / dance / talk
                if (stillWanted) {
                    st.actionWeight = Math.min(1, st.actionWeight + clampedDt / 0.20);
                } else {
                    st.actionWeight = Math.max(0, st.actionWeight - clampedDt / 0.22);
                    if (st.actionWeight <= 0.001) {
                        st.activeAction = null;
                        st.actionWeight = 0;
                    }
                }
            }
        }

        // Decay previous overlapping action cleanly
        if (st.prevAction) {
            st.prevActionTime += clampedDt;
            st.prevActionWeight = Math.max(0, st.prevActionWeight - clampedDt / 0.18);
            if (st.prevActionWeight <= 0.001) {
                st.prevAction = null;
                st.prevActionWeight = 0;
            }
        }

        // Smooth upper-body masked overlay (e.g. hand-holding + waving while walking down the red carpet!)
        const normOverlay = (desiredOverlay && AVATAR_VALID_CLIPS.has(desiredOverlay)) ? desiredOverlay : null;
        if (normOverlay) {
            if (st.upperBodyOverlay !== normOverlay) {
                st.upperBodyOverlay = normOverlay;
                st.upperBodyTime = 0;
            }
            st.upperBodyTime += clampedDt;
            st.upperBodyWeight = Math.min(1, st.upperBodyWeight + clampedDt / 0.24);
        } else if (st.upperBodyOverlay) {
            st.upperBodyTime += clampedDt;
            st.upperBodyWeight = Math.max(0, st.upperBodyWeight - clampedDt / 0.24);
            if (st.upperBodyWeight <= 0.001) {
                st.upperBodyOverlay = null;
                st.upperBodyWeight = 0;
                st.upperBodyTime = 0;
            }
        }
    }

    _getPooledQuat(poseBuf, boneName) {
        let q = poseBuf.pool.get(boneName);
        if (!q) {
            q = new Float32Array(4);
            poseBuf.pool.set(boneName, q);
        }
        return q;
    }

    _copyPoseBuf(dstBuf, srcBuf) {
        dstBuf.map.clear();
        for (const [boneName, qSrc] of srcBuf.map.entries()) {
            const qDst = this._getPooledQuat(dstBuf, boneName);
            qDst[0] = qSrc[0]; qDst[1] = qSrc[1]; qDst[2] = qSrc[2]; qDst[3] = qSrc[3];
            dstBuf.map.set(boneName, qDst);
        }
    }

    _sampleClipPoseInto(clip, timeSec, loop, outBuf) {
        outBuf.map.clear();
        let hipsY = null;
        if (!clip || !clip.tracks) return hipsY;

        const dur = clip.duration;
        const period = loop ? (clip.loopPeriod || dur) : dur;
        const dropDup = Boolean(loop && clip.dropDuplicateEnd);
        const sampleT = loop
            ? (((timeSec % period) + period) % period)
            : Math.max(0, Math.min(dur, timeSec));

        for (const [boneName, rec] of clip.tracks.entries()) {
            if (rec.rot) {
                const times = rec.rot.input;
                const vals = rec.rot.output;
                const rawLen = times.length;
                const nEff = (dropDup && rawLen > 3) ? (rawLen - 1) : rawLen;
                const lastIdx = nEff - 1;
                let lo = 0, hi = lastIdx, a = 0;

                if (nEff <= 1) {
                    lo = hi = 0; a = 0;
                } else if (loop && sampleT >= times[lastIdx]) {
                    lo = lastIdx;
                    hi = 0;
                    a = Math.max(0, Math.min(1, (sampleT - times[lastIdx]) / Math.max(0.002, period - times[lastIdx])));
                } else {
                    while (hi - lo > 1) {
                        const mid = (lo + hi) >> 1;
                        if (times[mid] <= sampleT) lo = mid;
                        else hi = mid;
                    }
                    const t0 = times[lo], t1 = times[hi];
                    a = t1 > t0 ? Math.max(0, Math.min(1, (sampleT - t0) / (t1 - t0))) : 0;
                }

                const q = this._getPooledQuat(outBuf, boneName);
                if (nEff >= 4) {
                    const i0 = loop ? ((lo - 1 + nEff) % nEff) : Math.max(0, lo - 1);
                    const i3 = loop ? ((hi + 1) % nEff) : Math.min(lastIdx, hi + 1);
                    quatCatmullRom(q, vals, i0, lo, hi, i3, a);
                } else {
                    const o0 = lo * 4, o1 = hi * 4;
                    quatNlerp(q, vals[o0], vals[o0 + 1], vals[o0 + 2], vals[o0 + 3], vals[o1], vals[o1 + 1], vals[o1 + 2], vals[o1 + 3], a);
                }
                outBuf.map.set(boneName, q);
            }

            if (rec.trans && boneName === 'Hips') {
                const times = rec.trans.input;
                const vals = rec.trans.output;
                const rawLen = times.length;
                const nEff = (dropDup && rawLen > 3) ? (rawLen - 1) : rawLen;
                const lastIdx = nEff - 1;
                let lo = 0, hi = lastIdx, a = 0;
                if (nEff <= 1) {
                    lo = hi = 0; a = 0;
                } else if (loop && sampleT >= times[lastIdx]) {
                    lo = lastIdx;
                    hi = 0;
                    a = Math.max(0, Math.min(1, (sampleT - times[lastIdx]) / Math.max(0.002, period - times[lastIdx])));
                } else {
                    while (hi - lo > 1) {
                        const mid = (lo + hi) >> 1;
                        if (times[mid] <= sampleT) lo = mid;
                        else hi = mid;
                    }
                    const t0 = times[lo], t1 = times[hi];
                    a = t1 > t0 ? Math.max(0, Math.min(1, (sampleT - t0) / (t1 - t0))) : 0;
                }
                let ty;
                if (nEff >= 4) {
                    const i0 = loop ? ((lo - 1 + nEff) % nEff) : Math.max(0, lo - 1);
                    const i3 = loop ? ((hi + 1) % nEff) : Math.min(lastIdx, hi + 1);
                    ty = scalarCatmullRom(vals[i0 * 3 + 1], vals[lo * 3 + 1], vals[hi * 3 + 1], vals[i3 * 3 + 1], a);
                } else {
                    ty = vals[lo * 3 + 1] * (1 - a) + vals[hi * 3 + 1] * a;
                }
                if (Number.isFinite(ty) && ty > 0.35 && ty < 1.78) {
                    hipsY = ty;
                }
            }
        }
        return hipsY;
    }

    _blendPoseInto(dstBuf, srcBuf, alpha, asset, boneMask = null) {
        if (alpha <= 0.001) return;
        const w = Math.max(0, Math.min(1, alpha));
        const qTmp = this._quatTmp;
        for (const [boneName, qSrc] of srcBuf.map.entries()) {
            if (boneMask && !boneMask.has(boneName)) continue;
            const qDst = dstBuf.map.get(boneName);
            if (qDst) {
                quatNlerp(qTmp, qDst[0], qDst[1], qDst[2], qDst[3], qSrc[0], qSrc[1], qSrc[2], qSrc[3], w);
                qDst[0] = qTmp[0]; qDst[1] = qTmp[1]; qDst[2] = qTmp[2]; qDst[3] = qTmp[3];
            } else {
                const rest = asset.nodeByName.get(boneName)?.restRotation;
                const out = this._getPooledQuat(dstBuf, boneName);
                if (rest) {
                    quatNlerp(out, rest[0], rest[1], rest[2], rest[3], qSrc[0], qSrc[1], qSrc[2], qSrc[3], w);
                } else {
                    out[0] = qSrc[0]; out[1] = qSrc[1]; out[2] = qSrc[2]; out[3] = qSrc[3];
                }
                dstBuf.map.set(boneName, out);
            }
        }
    }

    _sampleSyncedLocoClip(gender, kind, stridePhase, outBuf) {
        const clip = this._ensureAvatarAnim(gender, kind);
        if (!clip) return null;
        const meta = AVATAR_LOCO_META[`${gender}_${kind}`];
        const period = clip.loopPeriod || clip.duration;
        if (!meta) return this._sampleClipPoseInto(clip, stridePhase * period, true, outBuf);
        // Continuous phase alignment (stridePhase ∈ [0, 6) = LCM(1,2,3) -> 0.000° discontinuity on all cycle counts!)
        const normInClip = (((stridePhase + meta.phaseOffset) / meta.cycles) % 1.0 + 1.0) % 1.0;
        return this._sampleClipPoseInto(clip, normInClip * period, true, outBuf);
    }

    _evaluateAvatarPoseBlended(asset, gender, st, x, y, z, yaw, throttleDistant = false) {
        // Per-actor & per-frame 67-bone skin matrix cache:
        // Shadow Pass + Mirror Reflection + Main Pass reuse exact jointMatrices even when 30 guests share the same outfit GLB!
        if (asset._lastEvalFrame === this._renderFrameId && asset._lastEvalStateUid === st._uid) {
            return;
        }
        const canReuseCache = st._cachedAsset === asset
            && st._cachedJoints
            && (
                st._cachedFrameId === this._renderFrameId
                || (throttleDistant && (this._renderFrameId - st._cachedFrameId) <= 1)
            );
        if (canReuseCache) {
            for (let s = 0; s < asset.skins.length; s++) {
                asset.skins[s].jointMatrices.set(st._cachedJoints[s]);
            }
            if (st._cachedRightHandMat) {
                const rh = asset.nodeByName.get('RightHand');
                if (rh) rh.worldMat.set(st._cachedRightHandMat);
            }
            if (st._cachedRightHandMidMat) {
                const rhm = asset.nodeByName.get('RightHandMiddle1');
                if (rhm) rhm.worldMat.set(st._cachedRightHandMidMat);
            }
            if (st._cachedLeftHandMat) {
                const lh = asset.nodeByName.get('LeftHand');
                if (lh) lh.worldMat.set(st._cachedLeftHandMat);
            }
            asset._lastEvalFrame = this._renderFrameId;
            asset._lastEvalStateUid = st._uid;
            return;
        }
        asset._lastEvalFrame = this._renderFrameId;
        asset._lastEvalStateUid = st._uid;

        // 1. Reset every bone cleanly to its rest pose
        for (const n of asset.nodes) {
            n.translation.set(n.restTranslation);
            n.rotation.set(n.restRotation);
            n.scale.set(n.restScale);
        }

        // 2. Evaluate continuous 1D Phase-Synchronized Locomotion Blend Space:
        //    0.00 m/s -> 100% pure Idle
        //    1.55-1.60 m/s -> 100% pure Walk
        //    3.45-3.85 m/s -> 100% pure Run (ZERO muddy permanent dual-clip blend at steady walk or run!)
        const idleClip = this._ensureAvatarAnim(gender, 'idle');
        const poseA = this._poseScratchA;
        const poseB = this._poseScratchB;
        const poseC = this._poseScratchC;

        let baseHipsY = this._sampleClipPoseInto(idleClip, st.idleTime, true, poseA);
        const v = st.smoothSpeed;
        const mWalk = AVATAR_LOCO_META[`${gender}_walk`];

        if (v > 0.03) {
            if (v <= mWalk.speed) {
                // Smooth Start / Stop blend: Idle <-> Walk (reaches 100% pure Walk cleanly at steady walk speed)
                // Đạt trọn dáng đi từ 0,7 m/s: pha trộn nhiều với dáng đứng làm chân bước ngắn mà thân vẫn trôi (trượt chân).
                const wWalk = smoothstep01((v - 0.03) / 0.67);
                const walkHipsY = this._sampleSyncedLocoClip(gender, 'walk', st.stridePhase, poseB);
                if (poseB.map.size > 0) {
                    this._blendPoseInto(poseA, poseB, wWalk, asset);
                    if (walkHipsY !== null && baseHipsY !== null) {
                        baseHipsY = baseHipsY * (1 - wWalk) + walkHipsY * wWalk;
                    } else if (walkHipsY !== null) {
                        baseHipsY = walkHipsY;
                    }
                }
            } else if (v < 3.45) {
                // Smooth Phase-Synchronized Walk <-> Run acceleration/deceleration ramp
                const wRun = smoothstep01((v - mWalk.speed) / Math.max(0.3, 3.45 - mWalk.speed));
                const walkY = this._sampleSyncedLocoClip(gender, 'walk', st.stridePhase, poseB);
                const runY = this._sampleSyncedLocoClip(gender, 'run', st.stridePhase, poseC);
                if (poseB.map.size > 0) {
                    this._copyPoseBuf(poseA, poseB);
                    baseHipsY = walkY ?? baseHipsY;
                }
                if (poseC.map.size > 0) {
                    this._blendPoseInto(poseA, poseC, wRun, asset);
                    if (runY !== null && baseHipsY !== null) {
                        baseHipsY = baseHipsY * (1 - wRun) + runY * wRun;
                    }
                }
            } else {
                // 100% Pure, C¹ Catmull-Rom Smoothed Optical Mocap Running (Zero phase cancellation!)
                const runY = this._sampleSyncedLocoClip(gender, 'run', st.stridePhase, poseB);
                if (poseB.map.size > 0) {
                    this._copyPoseBuf(poseA, poseB);
                    baseHipsY = runY ?? baseHipsY;
                }
            }
        }

        // 3. Layer previous fading action (for silky emote-to-emote or sit-to-walk crossfades)
        if (st.prevAction && st.prevActionWeight > 0.005) {
            const prevClip = this._ensureAvatarAnim(gender, st.prevAction);
            if (prevClip) {
                const pLoop = !AVATAR_ONESHOT_CLIPS.has(st.prevAction);
                const prevY = this._sampleClipPoseInto(prevClip, st.prevActionTime, pLoop, this._poseScratchPrev);
                const pw = smoothstep01(st.prevActionWeight);
                this._blendPoseInto(poseA, this._poseScratchPrev, pw, asset);
                if (prevY !== null && baseHipsY !== null) {
                    baseHipsY = baseHipsY * (1 - pw) + prevY * pw;
                }
            }
        }

        // 4. Layer active action (Jump, Run-Jump, Sit, Talk, Wave, Clap, Handshake, Dance, Bow, Heart, Toast, Photo)
        let usingMocapJumpHeight = false;
        if (st.activeAction && st.actionWeight > 0.005) {
            const actClip = this._ensureAvatarAnim(gender, st.activeAction);
            if (actClip) {
                const aLoop = !AVATAR_ONESHOT_CLIPS.has(st.activeAction);
                const actY = this._sampleClipPoseInto(actClip, st.actionTime, aLoop, this._poseScratchAct);
                const aw = smoothstep01(st.actionWeight);
                this._blendPoseInto(poseA, this._poseScratchAct, aw, asset);
                if (actY !== null && baseHipsY !== null) {
                    baseHipsY = baseHipsY * (1 - aw) + actY * aw;
                } else if (actY !== null) {
                    baseHipsY = actY;
                }
                if ((st.activeAction === 'jump' || st.activeAction === 'run_jump') && aw > 0.35) {
                    usingMocapJumpHeight = true;
                }
            }
        }

        // 4B. Layer upper-body masked overlay (e.g. holding hands & waving gracefully while walking!)
        if (st.upperBodyOverlay && st.upperBodyWeight > 0.005) {
            const ovClip = this._ensureAvatarAnim(gender, st.upperBodyOverlay);
            if (ovClip) {
                this._sampleClipPoseInto(ovClip, st.upperBodyTime, true, this._poseScratchOverlay);
                const ow = smoothstep01(st.upperBodyWeight);
                this._blendPoseInto(poseA, this._poseScratchOverlay, ow, asset, AVATAR_ARM_OVERLAY_BONES);
            }
        }

        // 5. Commit blended 67-bone pose onto skeleton nodes
        for (const [boneName, q] of poseA.map.entries()) {
            const node = asset.nodeByName.get(boneName);
            if (node) node.rotation.set(q);
        }
        const hipsNode = asset.nodeByName.get('Hips');
        if (hipsNode && baseHipsY !== null) {
            hipsNode.translation[1] = baseHipsY;
        }

        // 6. Subtle Procedural Biomechanical Polish Layer (Relaxed Idle Arms + Turn Banking + Living Head Look-At)
        const actionSuppress = Math.min(1, Math.max(st.actionWeight, st.upperBodyWeight || 0) * 1.4);
        const idleFactor = (1 - smoothstep01(v / 0.85)) * (1 - actionSuppress);
        if (idleFactor > 0.01) {
            // Gently relax arms inward beside dresses & tailored suits so hands never hover awkwardly wide
            const relaxRad = (gender === 'f' ? 0.115 : 0.095) * idleFactor;
            const lArm = asset.nodeByName.get('LeftArm');
            const rArm = asset.nodeByName.get('RightArm');
            if (lArm) quatPostAxisAngle(lArm.rotation, 1, 0, 0, relaxRad);
            if (rArm) quatPostAxisAngle(rArm.rotation, 1, 0, 0, relaxRad);
        }
        if (Math.abs(st.smoothBank) > 0.005 && actionSuppress < 0.8) {
            const bankAmt = st.smoothBank * (1 - actionSuppress);
            if (hipsNode) quatPostAxisAngle(hipsNode.rotation, 0, 0, 1, bankAmt * 0.11);
            const spine1 = asset.nodeByName.get('Spine1');
            if (spine1) quatPostAxisAngle(spine1.rotation, 0, 0, 1, bankAmt * 0.09);
            const spine2 = asset.nodeByName.get('Spine2');
            if (spine2) quatPostAxisAngle(spine2.rotation, 0, 0, 1, bankAmt * 0.05);
        }
        if (Math.abs(st.smoothHeadYaw) > 0.008) {
            const neck = asset.nodeByName.get('Neck');
            const head = asset.nodeByName.get('Head');
            if (neck) quatPostAxisAngle(neck.rotation, 0, 1, 0, st.smoothHeadYaw * 0.35);
            if (head) quatPostAxisAngle(head.rotation, 0, 1, 0, st.smoothHeadYaw * 0.65);
        }

        // 7. Build world-space root matrix: RPM faces +Z while yaw=0 looks -Z -> rotate by yaw + PI
        // Note: f_sit/m_sit already position Hips at exact chair height (0.57-0.59m), and mocap jump already encodes airtime arc!
        const rootY = usingMocapJumpHeight ? this._getGroundElevation(x, z) : y;
        const faceYaw = yaw + Math.PI;
        const cY = Math.cos(faceYaw), sY = Math.sin(faceYaw);
        const rm = this._avatarRootMat;
        rm[0] = cY;  rm[1] = 0; rm[2] = -sY; rm[3] = 0;
        rm[4] = 0;   rm[5] = 1; rm[6] = 0;   rm[7] = 0;
        rm[8] = sY;  rm[9] = 0; rm[10] = cY; rm[11] = 0;
        rm[12] = x;  rm[13] = rootY; rm[14] = z; rm[15] = 1;

        const visit = (nodeIdx, parentWorld) => {
            const node = asset.nodes[nodeIdx];
            if (!node) return;
            mat4FromTRS(node.localMat, node.translation, node.rotation, node.scale);
            mat4Multiply(node.worldMat, parentWorld, node.localMat);
            if (node.meshIdx >= 0) {
                mat3FromMat4(node.normalMat, node.worldMat);
            }
            for (const childIdx of node.children) visit(childIdx, node.worldMat);
        };
        curlFingers(asset, st);
        for (const rIdx of asset.rootNodeIndices) visit(rIdx, rm);
        if (st.reach) {
            reachHands(asset, st.reach, (node, parentWorld) => visit(asset.nodes.indexOf(node), parentWorld));
        }
        const ring1 = asset.nodeByName.get('LeftHandRing1');
        const ring2 = asset.nodeByName.get('LeftHandRing2');
        const thumbTip = asset.nodeByName.get('RightHandThumb3');
        st.ringFinger = ring1 && ring2 ? [position(ring1.worldMat), position(ring2.worldMat)] : null;
        st.pinch = thumbTip ? position(thumbTip.worldMat) : null;

        // 8. Compute 67-bone skin joint matrices for GPU vertex shader & snapshot into per-actor cache
        const tmp = this._avatarTmpMat;
        if (st._cachedAsset !== asset || !st._cachedJoints || st._cachedJoints.length !== asset.skins.length) {
            st._cachedAsset = asset;
            st._cachedJoints = asset.skins.map((sk) => new Float32Array(sk.jointMatrices.length));
        }
        for (let s = 0; s < asset.skins.length; s++) {
            const skin = asset.skins[s];
            for (let j = 0; j < skin.joints.length; j++) {
                const jointNode = asset.nodes[skin.joints[j]];
                if (!jointNode) continue;
                if (skin.inverseBindMatrices) {
                    const ibm = skin.inverseBindMatrices.subarray(j * 16, j * 16 + 16);
                    mat4Multiply(tmp, jointNode.worldMat, ibm);
                    skin.jointMatrices.set(tmp, j * 16);
                } else {
                    skin.jointMatrices.set(jointNode.worldMat, j * 16);
                }
            }
            st._cachedJoints[s].set(skin.jointMatrices);
        }
        const rhNode = asset.nodeByName.get('RightHand');
        if (rhNode) {
            if (!st._cachedRightHandMat) st._cachedRightHandMat = new Float32Array(16);
            st._cachedRightHandMat.set(rhNode.worldMat);
        }
        const rhmNode = asset.nodeByName.get('RightHandMiddle1');
        if (rhmNode) {
            if (!st._cachedRightHandMidMat) st._cachedRightHandMidMat = new Float32Array(16);
            st._cachedRightHandMidMat.set(rhmNode.worldMat);
        }
        const lhNode = asset.nodeByName.get('LeftHand');
        if (lhNode) {
            if (!st._cachedLeftHandMat) st._cachedLeftHandMat = new Float32Array(16);
            st._cachedLeftHandMat.set(lhNode.worldMat);
        }
        st._cachedFrameId = this._renderFrameId;
    }

    _selectDesiredAction(anim, emote) {
        if (anim === 'sit') return 'sit';
        if (anim === 'jump') return this.jumpClipKind || 'jump';
        if (emote && AVATAR_EMOTE_CLIPS.has(emote)) return emote;
        return null;
    }

    _parseParentNames(rawText, defaultFather, defaultMother) {
        const cleaned = String(rawText || '').trim();
        if (!cleaned) return { father: defaultFather, mother: defaultMother };
        const parts = cleaned
            .split(/\s*(?:&|\bvà\b|\n|,|\||\/|—|–| - )\s*/i)
            .map((s) => s.trim())
            .filter(Boolean);
        let father = defaultFather;
        let mother = defaultMother;
        for (const p of parts) {
            if (/^(?:bà|mẹ|cô)(?:\s|$)/i.test(p)) {
                mother = p;
            } else if (/^(?:ông|bố|cha|chú)(?:\s|$)/i.test(p)) {
                father = p;
            } else if (father === defaultFather) {
                father = `Ông ${p}`;
            } else if (mother === defaultMother) {
                mother = `Bà ${p}`;
            }
        }
        return { father, mother };
    }

    _notifyCoupleMoment(msg, nowMs) {
        if (!msg) return;
        const d = this.coupleDirector;
        if (nowMs - d.lastAnnouncedAt < 4500) return;
        // Only announce when guest is inside the ceremony/ballroom area or within earshot
        const bride = this.royalCoupleNpcs?.[0];
        if (bride) {
            const dist = Math.hypot(this.camera.pos[0] - bride.x, this.camera.pos[2] - bride.z);
            if (dist > 28.0) return;
        }
        d.lastAnnouncedAt = nowMs;
        try {
            this.onCoupleActivity(msg);
        } catch (_) {}
    }

    _hashUint32(n) {
        let x = (n | 0) >>> 0;
        x = Math.imul(x ^ (x >>> 16), 0x45d9f3b) >>> 0;
        x = Math.imul(x ^ (x >>> 16), 0x45d9f3b) >>> 0;
        return (x ^ (x >>> 16)) >>> 0;
    }

    _evalPolylineAtDist(pts, distMeters) {
        if (!pts || pts.length === 0) return { x: 0, z: 0, yaw: Math.PI, moving: false, totalLen: 0, progress: 1 };
        if (pts.length === 1) return { x: pts[0].x, z: pts[0].z, yaw: Math.PI, moving: false, totalLen: 0, progress: 1 };
        let totalLen = 0;
        const segLens = [];
        for (let i = 0; i < pts.length - 1; i++) {
            const len = Math.hypot(pts[i + 1].x - pts[i].x, pts[i + 1].z - pts[i].z);
            segLens.push(len);
            totalLen += len;
        }
        if (totalLen <= 1e-4) return { x: pts[0].x, z: pts[0].z, yaw: Math.PI, moving: false, totalLen: 0, progress: 1 };
        const clamped = Math.max(0, Math.min(totalLen, distMeters));
        let acc = 0;
        for (let i = 0; i < segLens.length; i++) {
            const len = segLens[i];
            if (clamped <= acc + len || i === segLens.length - 1) {
                const u = len > 1e-4 ? Math.max(0, Math.min(1, (clamped - acc) / len)) : 1;
                const a = pts[i], b = pts[i + 1];
                const dx = b.x - a.x, dz = b.z - a.z;
                const yaw = Math.hypot(dx, dz) > 1e-4 ? Math.atan2(-dx, -dz) : Math.PI;
                return {
                    x: a.x + dx * u,
                    z: a.z + dz * u,
                    yaw,
                    moving: clamped > 0.01 && clamped < totalLen - 0.01,
                    totalLen,
                    progress: clamped / totalLen,
                };
            }
            acc += len;
        }
        const last = pts[pts.length - 1];
        return { x: last.x, z: last.z, yaw: Math.PI, moving: false, totalLen, progress: 1 };
    }

    _applyDeterministicAnim(st, gender, worldSec, cfg) {
        const seed = st._phaseSeed || 0;
        st.idleTime = ((worldSec + seed * 2.3) % 20.0 + 20.0) % 20.0;
        st.smoothSpeed = Math.max(0, Number(cfg.speed || 0));
        st.smoothBank = 0;
        st.smoothHeadYaw = Math.max(-0.42, Math.min(0.42, Number(cfg.headYaw || 0)));
        if (Number.isFinite(cfg.strideMeters)) {
            st.stridePhase = (((cfg.strideMeters / 1.48) + seed * 0.41) % 6.0 + 6.0) % 6.0;
        }
        st.prevAction = null;
        st.prevActionWeight = 0;
        st.prevActionTime = 0;

        if (cfg.action && AVATAR_VALID_CLIPS.has(cfg.action)) {
            const t = Math.max(0, Number(cfg.actionTime || 0));
            const dur = Math.max(0.4, Number(cfg.actionDur || 4.0));
            const isLoop = !AVATAR_ONESHOT_CLIPS.has(cfg.action);
            // Vào và ra động tác từ tốn như người thật (0,45-0,55 giây).
            const fadeIn = Math.min(1, t / 0.45);
            const fadeOut = cfg.noFadeOut ? 1 : Math.min(1, Math.max(0, (dur - t) / 0.55));
            st.activeAction = cfg.action;
            st.actionTime = isLoop ? t : Math.min(dur, t);
            st.actionWeight = Math.max(0, Math.min(1, Number.isFinite(cfg.actionWeight) ? cfg.actionWeight : (fadeIn * fadeOut)));
        } else {
            st.activeAction = null;
            st.actionTime = 0;
            st.actionWeight = 0;
        }

        if (cfg.overlay && AVATAR_VALID_CLIPS.has(cfg.overlay)) {
            const ot = Math.max(0, Number(cfg.overlayTime || 0));
            const oDur = Math.max(0.5, Number(cfg.overlayDur || 999));
            const oFade = Math.min(1, ot / 0.22) * Math.min(1, Math.max(0, (oDur - ot) / 0.22));
            st.upperBodyOverlay = cfg.overlay;
            st.upperBodyTime = ot;
            st.upperBodyWeight = Math.max(0, Math.min(1, Number.isFinite(cfg.overlayWeight) ? cfg.overlayWeight : oFade));
        } else {
            st.upperBodyOverlay = null;
            st.upperBodyTime = 0;
            st.upperBodyWeight = 0;
        }
    }

    _buildCoupleToastPathTo(tx, tz, guestX, guestZ) {
        // Verified collision-free cross-aisles between the 4 rows of 16 tables (Z = -1.3, 2.6, 6.5, 10.4; r = 1.36)
        const crossLanes = [-3.35, 0.65, 4.55, 8.45, 11.95];
        const validLanes = crossLanes.filter((zl) => Math.abs(zl - tz) >= 1.50 && Math.abs(zl - tz) <= 2.30);
        let zLane = validLanes[0] ?? (tz + 1.95);
        if (validLanes.length > 1) {
            zLane = (Math.abs(validLanes[1] - guestZ) < Math.abs(validLanes[0] - guestZ))
                ? validLanes[1]
                : validLanes[0];
        }
        const standX = Math.abs(tx) > 4.5
            ? (tx < 0 ? tx + 0.55 : tx - 0.55)
            : (tx < 0 ? Math.max(tx - 0.15, -3.20) : Math.min(tx + 0.15, 3.20));

        const down = [
            { x: 0.0, z: -9.45 },
            { x: 0.0, z: -8.50 },
            { x: 0.0, z: -4.55 },
            { x: 0.0, z: zLane },
            { x: standX, z: zLane },
        ];
        const back = [
            { x: standX, z: zLane },
            { x: 0.0, z: zLane },
            { x: 0.0, z: -4.55 },
            { x: 0.0, z: -8.50 },
            { x: 0.0, z: -9.45 },
        ];
        return { down, back, standX, standZ: zLane };
    }

    _placePairExact(cx, cz, moveYaw, halfSep) {
        const bride = this.royalCoupleNpcs[0];
        const groom = this.royalCoupleNpcs[1];
        const fy = moveYaw + Math.PI;
        const lx = Math.cos(fy), lz = -Math.sin(fy);
        // Bride on Groom's right (-leftVec) so Bride's LeftHand meets Groom's RightHand seamlessly in BOTH directions!
        bride.x = cx - lx * halfSep;
        bride.z = cz - lz * halfSep;
        bride.y = Math.max(0.01, this._getGroundElevation(bride.x, bride.z));
        bride.yaw = moveYaw;
        groom.x = cx + lx * halfSep;
        groom.z = cz + lz * halfSep;
        groom.y = Math.max(0.01, this._getGroundElevation(groom.x, groom.z));
        groom.yaw = moveYaw;
    }

    _getStageModeProgram(stageMode) {
        const programs = {
            procession: [
                { act: 'PROCESSION_ENTRANCE', dur: 28 },
                { act: 'GREET_PARENTS', dur: 11 },
                { act: 'HUG', dur: 9 },
                { act: 'KISS', dur: 9 },
                { act: 'GREET_STAGE', dur: 9 },
            ],
            ceremony: [
                { act: 'RING_EXCHANGE', dur: 11 },
                { act: 'KISS', dur: 9 },
                { act: 'HUG', dur: 9 },
                { act: 'GREET_PARENTS', dur: 11 },
                { act: 'AISLE_WALK', dur: 30 },
                { act: 'PHOTO_POSE', dur: 9 },
                { act: 'GREET_STAGE', dur: 9 },
            ],
            cake_champagne: [
                { act: 'CAKE_CUT', dur: 15 },
                { act: 'CHAMPAGNE_TOWER', dur: 15 },
                { act: 'KISS', dur: 9 },
                { act: 'BOUQUET_TOSS', dur: 10 },
                { act: 'HUG', dur: 9 },
                { act: 'PHOTO_POSE', dur: 9 },
            ],
            banquet_toast: [
                { act: 'TABLE_TOAST', dur: 30 },
                { act: 'GREET_STAGE', dur: 8 },
                { act: 'AISLE_WALK', dur: 28 },
                { act: 'HUG', dur: 9 },
                { act: 'TABLE_TOAST', dur: 30 },
                { act: 'KISS', dur: 9 },
                { act: 'GREET_PARENTS', dur: 10 },
            ],
            first_dance: [
                { act: 'FIRST_DANCE', dur: 14 },
                { act: 'KISS', dur: 9 },
                { act: 'HUG', dur: 9 },
                { act: 'AISLE_WALK', dur: 28 },
                { act: 'TABLE_TOAST', dur: 30 },
                { act: 'PHOTO_POSE', dur: 9 },
            ],
            dj_party: [
                { act: 'DJ_PARTY', dur: 16 },
                { act: 'CHEERS_STAGE', dur: 10 },
                { act: 'KISS', dur: 9 },
                { act: 'DJ_PARTY', dur: 16 },
                { act: 'AISLE_WALK', dur: 28 },
                { act: 'HUG', dur: 9 },
            ],
            foyer_welcome: [
                { act: 'GREET_STAGE', dur: 10 },
                { act: 'PHOTO_POSE', dur: 9 },
                { act: 'HUG', dur: 9 },
                { act: 'GREET_PARENTS', dur: 11 },
                { act: 'KISS', dur: 9 },
            ],
            farewell: [
                { act: 'GREET_STAGE', dur: 10 },
                { act: 'GREET_PARENTS', dur: 11 },
                { act: 'HUG', dur: 9 },
                { act: 'KISS', dur: 9 },
            ],
        };
        return programs[stageMode] || programs.ceremony;
    }

    /**
     * QA / Preview inspection helper — overrides server choreography deterministically when explicitly requested.
     * Pass null to immediately resume 100% server-authoritative 72-hour synchronization!
     */
    triggerCoupleAct(actName, opts = {}) {
        if (!actName || actName === 'AUTO') {
            this.manualChoreoOverride = null;
            return;
        }
        this.manualChoreoOverride = {
            act: actName,
            localT: Number.isFinite(opts.localT) ? opts.localT : null,
            actionTime: Number.isFinite(opts.actionTime) ? opts.actionTime : null,
            tableNum: Number(opts.tableNum) || 14,
            snapZ: Number.isFinite(opts.snapZ) ? opts.snapZ : null,
            stageMode: opts.stageMode || null,
            djMode: opts.djMode !== undefined ? Boolean(opts.djMode) : null,
            waiterMode: opts.waiterMode || null,
            startedAtWorldSec: this.getWorldElapsedSec(),
        };
    }

    _stepRoyalCoupleNpcs(dt, nowMs) {
        if (!this.royalCoupleNpcs) return;
        const worldSec = this.getWorldElapsedSec();
        const ov = this.manualChoreoOverride;
        const mode = ov?.stageMode || this.choreoState?.stage_mode || 'ceremony';
        const isDjMode = ov?.djMode !== null && ov?.djMode !== undefined ? ov.djMode : Boolean(this.choreoState?.dj_mode);
        const coupleVisible = ov ? true : Boolean(this.choreoState?.couple_visible ?? (this.timePreset !== 'DAWN_05H'));
        const parentsVisible = ov ? true : Boolean(this.choreoState?.parents_visible ?? (this.timePreset !== 'DAWN_05H'));
        const isFoyer = (mode === 'foyer_welcome' || mode === 'farewell') && !ov?.stageMode;

        const bride = this.royalCoupleNpcs[0];
        const groom = this.royalCoupleNpcs[1];
        bride.visible = coupleVisible;
        groom.visible = coupleVisible;
        bride.holdingFlute = false;
        groom.holdingFlute = false;
        for (const npc of [bride, groom]) {
            npc.reach = null;
            npc.animState.reach = null;
        }
        this.ceremonyProps = { rings: [], bottle: null };

        let activeAct = 'IDLE';
        let activePhase = 'idle';
        let slotKey = `${mode}:idle`;

        if (coupleVisible) {
            const bHome = isFoyer ? bride.arrivalPos : (isDjMode ? [-0.55, 0.65, -8.72] : bride.stagePos);
            const gHome = isFoyer ? groom.arrivalPos : (isDjMode ? [0.55, 0.65, -8.72] : groom.stagePos);
            const bHomeYaw = isFoyer ? bride.arrivalYaw : (Math.PI - 0.12);
            const gHomeYaw = isFoyer ? groom.arrivalYaw : (Math.PI + 0.12);
            const baseX = (bHome[0] + gHome[0]) * 0.5;
            const baseZ = (bHome[2] + gHome[2]) * 0.5;

            let slotDur = 10.0;
            let localT = 0.0;
            let slotHash = this._hashUint32(this.worldSeed);

            if (ov) {
                activeAct = ov.act;
                slotDur = 30.0;
                if (ov.localT !== null) {
                    localT = ov.localT;
                } else if (ov.actionTime !== null) {
                    // Map actionTime into peak performance instant for crisp QA inspection
                    if (['HUG', 'KISS', 'RING_EXCHANGE', 'CAKE_CUT', 'CHAMPAGNE_TOWER', 'BOUQUET_TOSS'].includes(activeAct)) {
                        localT = 2.0 + ov.actionTime;
                    } else if (activeAct === 'TABLE_TOAST') {
                        localT = 13.0 + ov.actionTime;
                    } else if (activeAct === 'AISLE_WALK') {
                        localT = 10.5;
                    } else {
                        localT = ov.actionTime;
                    }
                } else {
                    localT = Math.max(0, worldSec - ov.startedAtWorldSec) % slotDur;
                }
                slotKey = `manual:${activeAct}`;
            } else {
                const program = this._getStageModeProgram(mode);
                const cycleDur = program.reduce((s, it) => s + it.dur, 0);
                const cycleIdx = Math.floor(worldSec / cycleDur);
                const inCycle = ((worldSec % cycleDur) + cycleDur) % cycleDur;
                let cursor = 0;
                let slotIdx = 0;
                for (let i = 0; i < program.length; i++) {
                    if (inCycle < cursor + program[i].dur || i === program.length - 1) {
                        slotIdx = i;
                        break;
                    }
                    cursor += program[i].dur;
                }
                const slot = program[slotIdx];
                activeAct = slot.act;
                slotDur = slot.dur;
                localT = inCycle - cursor;
                slotHash = this._hashUint32(this.worldSeed ^ (cycleIdx * 2654435761) ^ (slotIdx * 40503));
                slotKey = `${mode}:${cycleIdx}:${slotIdx}:${activeAct}`;
            }

            const prof = this.weddingProfile || {};
            const coupleNames = `${String(prof.groom_name || 'Chú Rể').trim()} & ${String(prof.bride_name || 'Cô Dâu').trim()}`;
            const announceOnce = (msg) => {
                if (this._lastAnnouncedSlotKey !== slotKey) {
                    this._lastAnnouncedSlotKey = slotKey;
                    this._notifyCoupleMoment(msg, nowMs);
                }
            };

            const bCfg = { speed: 0, action: null, actionTime: 0, actionDur: 4.0, overlay: null, overlayTime: 0, strideMeters: 0, headYaw: 0 };
            const gCfg = { speed: 0, action: null, actionTime: 0, actionDur: 4.0, overlay: null, overlayTime: 0, strideMeters: 0, headYaw: 0 };

            const lerpAngle = (a, b, u) => a + wrapAngleDiff(b, a) * u;
            const movePairLinear = (b0, g0, b1, g1, by0, gy0, by1, gy1, u, walkSpd = 0.95) => {
                const su = smoothstep01(u);
                bride.x = b0[0] + (b1[0] - b0[0]) * su;
                bride.z = b0[1] + (b1[1] - b0[1]) * su;
                bride.y = Math.max(0.01, this._getGroundElevation(bride.x, bride.z));
                bride.yaw = lerpAngle(by0, by1, su);
                groom.x = g0[0] + (g1[0] - g0[0]) * su;
                groom.z = g0[1] + (g1[1] - g0[1]) * su;
                groom.y = Math.max(0.01, this._getGroundElevation(groom.x, groom.z));
                groom.yaw = lerpAngle(gy0, gy1, su);
                const dMove = Math.hypot(b1[0] - b0[0], b1[1] - b0[1]);
                const moving = u > 0.04 && u < 0.96 && dMove > 0.14;
                if (dMove > 0.6) {
                    // Quãng đi dài thì quay mặt theo hướng đi (không lướt ngang), đầu và cuối xoay dần.
                    const facing = smoothstep01(Math.min(u, 1 - u) / 0.18);
                    bride.yaw = lerpAngle(bride.yaw, Math.atan2(-(b1[0] - b0[0]), -(b1[1] - b0[1])), facing);
                    groom.yaw = lerpAngle(groom.yaw, Math.atan2(-(g1[0] - g0[0]), -(g1[1] - g0[1])), facing);
                }
                bCfg.speed = moving ? walkSpd * Math.sin(u * Math.PI) : 0;
                gCfg.speed = bCfg.speed;
                bCfg.strideMeters = dMove * su;
                gCfg.strideMeters = dMove * su;
            };

            if (activeAct === 'HUG' || activeAct === 'KISS' || activeAct === 'RING_EXCHANGE') {
                const halfSep = activeAct === 'KISS' ? 0.18 : (activeAct === 'HUG' ? 0.21 : 0.36);
                const perfDur = activeAct === 'RING_EXCHANGE' ? 5.0 : 4.0;
                const tIn = 2.0, tOut = tIn + perfDur;
                const clip = activeAct === 'HUG' ? 'hug' : (activeAct === 'KISS' ? 'kiss' : 'ring_exchange');
                if (localT < tIn) {
                    activePhase = 'approach';
                    movePairLinear([bHome[0], bHome[2]], [gHome[0], gHome[2]], [baseX - halfSep, baseZ], [baseX + halfSep, baseZ], bHomeYaw, gHomeYaw, -Math.PI * 0.5, Math.PI * 0.5, localT / tIn, 0.85);
                } else if (localT < tOut) {
                    activePhase = 'perform';
                    bride.x = baseX - halfSep; bride.z = baseZ; bride.y = Math.max(0.01, this._getGroundElevation(bride.x, bride.z)); bride.yaw = -Math.PI * 0.5;
                    groom.x = baseX + halfSep; groom.z = baseZ; groom.y = Math.max(0.01, this._getGroundElevation(groom.x, groom.z)); groom.yaw = Math.PI * 0.5;
                    bCfg.action = clip; bCfg.actionTime = localT - tIn; bCfg.actionDur = perfDur;
                    gCfg.action = clip; gCfg.actionTime = localT - tIn; gCfg.actionDur = perfDur;
                    if (activeAct === 'HUG') announceOnce(`💕 ${coupleNames} trao nhau cái ôm hạnh phúc!`);
                    else if (activeAct === 'KISS') announceOnce(`💋 Khoảnh khắc lãng mạn — ${coupleNames} trao nhau nụ hôn ngọt ngào!`);
                    else announceOnce(`💍 Nghi thức Trao Nhẫn Cưới — ${coupleNames} gắn kết trọn đời!`);
                } else {
                    activePhase = 'return';
                    movePairLinear([baseX - halfSep, baseZ], [baseX + halfSep, baseZ], [bHome[0], bHome[2]], [gHome[0], gHome[2]], -Math.PI * 0.5, Math.PI * 0.5, bHomeYaw, gHomeYaw, Math.min(1, (localT - tOut) / Math.max(1.2, slotDur - tOut)), 0.85);
                }
            } else if (activeAct === 'AISLE_WALK') {
                const targetZ = ov?.snapZ ?? (3.8 + (slotHash % 4) * 1.1);
                const downPts = [{ x: 0.0, z: baseZ }, { x: 0.0, z: -8.45 }, { x: 0.0, z: -4.55 }, { x: 0.0, z: targetZ }];
                const upPts = [{ x: 0.0, z: targetZ }, { x: 0.0, z: -4.55 }, { x: 0.0, z: -8.45 }, { x: 0.0, z: baseZ }];
                const walkSpeed = 1.25;
                const legLen = Math.abs(targetZ - baseZ);
                const tWalkDown = legLen / walkSpeed;
                const tGreet = 4.2;
                const tTurn = 1.3;
                const tWalkUp = legLen / walkSpeed;
                announceOnce(`💕 ${coupleNames} đang dắt tay nhau bước xuống thảm đỏ lễ đường chào quan khách!`);

                if (ov?.snapZ !== null && ov?.snapZ !== undefined) {
                    activePhase = 'walk_down';
                    this._placePairExact(0.0, ov.snapZ, Math.PI, 0.275);
                    bCfg.speed = 1.18; gCfg.speed = 1.18;
                    bCfg.strideMeters = 0.52; gCfg.strideMeters = 1.26;
                    bCfg.overlay = 'hold_wave'; bCfg.overlayTime = ov.actionTime ?? 0.72; bCfg.overlayWeight = 1.0;
                    gCfg.overlay = 'hold_wave'; gCfg.overlayTime = ov.actionTime ?? 0.72; gCfg.overlayWeight = 1.0;
                } else if (localT < tWalkDown) {
                    activePhase = 'walk_down';
                    const d = localT * walkSpeed;
                    const p = this._evalPolylineAtDist(downPts, d);
                    this._placePairExact(p.x, p.z, p.yaw, 0.275);
                    bCfg.speed = walkSpeed; gCfg.speed = walkSpeed;
                    bCfg.strideMeters = d; gCfg.strideMeters = d;
                    bCfg.overlay = 'hold_wave'; bCfg.overlayTime = localT; bCfg.overlayDur = tWalkDown;
                    gCfg.overlay = 'hold_wave'; gCfg.overlayTime = localT; gCfg.overlayDur = tWalkDown;
                } else if (localT < tWalkDown + tGreet) {
                    activePhase = 'greet_mid';
                    const gt = localT - tWalkDown;
                    this._placePairExact(0.0, targetZ, Math.PI, 0.34);
                    bCfg.action = (slotHash % 2 === 0) ? 'heart' : 'wave'; bCfg.actionTime = gt; bCfg.actionDur = tGreet;
                    gCfg.action = (slotHash % 2 === 0) ? 'bow' : 'wave'; gCfg.actionTime = gt; gCfg.actionDur = tGreet;
                } else if (localT < tWalkDown + tGreet + tTurn) {
                    activePhase = 'turn_back';
                    const u = (localT - tWalkDown - tGreet) / tTurn;
                    const yaw = lerpAngle(Math.PI, 0.0, smoothstep01(u));
                    this._placePairExact(0.0, targetZ, yaw, 0.275);
                    bCfg.speed = 0.45 * Math.sin(u * Math.PI); gCfg.speed = bCfg.speed;
                    bCfg.strideMeters = u * 0.7; gCfg.strideMeters = u * 0.7;
                } else {
                    activePhase = 'walk_up';
                    const ut = localT - (tWalkDown + tGreet + tTurn);
                    const d = Math.min(legLen, ut * walkSpeed);
                    const p = this._evalPolylineAtDist(upPts, d);
                    const finishU = Math.max(0, (ut - tWalkUp) / 1.4);
                    if (ut < tWalkUp) {
                        this._placePairExact(p.x, p.z, p.yaw, 0.275);
                        bCfg.speed = walkSpeed; gCfg.speed = walkSpeed;
                        bCfg.strideMeters = d; gCfg.strideMeters = d;
                        bCfg.overlay = 'hold_wave'; bCfg.overlayTime = ut; bCfg.overlayDur = tWalkUp;
                        gCfg.overlay = 'hold_wave'; gCfg.overlayTime = ut; gCfg.overlayDur = tWalkUp;
                    } else {
                        this._placePairExact(0.0, baseZ, lerpAngle(0.0, Math.PI, smoothstep01(Math.min(1, finishU))), 0.46);
                    }
                }
            } else if (activeAct === 'PROCESSION_ENTRANCE') {
                // Lễ Rước Dâu / Tiến Vào Lễ Đường: Dắt tay nhau đi từ Cổng Rồng Phượng (Z=+12.5) lên Sân Khấu (Z=-9.45)!
                const procPts = [{ x: 0.0, z: 12.40 }, { x: 0.0, z: 4.0 }, { x: 0.0, z: -4.55 }, { x: 0.0, z: -8.45 }, { x: 0.0, z: -9.45 }];
                const totalLen = 21.85;
                const walkSpeed = 1.05;
                const tWalk = totalLen / walkSpeed;
                announceOnce(`🎺 Nghi thức Rước Dâu — ${coupleNames} dắt tay nhau tiến vào lễ đường trong tiếng pháo điện!`);
                if (localT < tWalk) {
                    activePhase = 'procession';
                    const d = localT * walkSpeed;
                    const p = this._evalPolylineAtDist(procPts, d);
                    this._placePairExact(p.x, p.z, p.yaw, 0.275);
                    bCfg.speed = walkSpeed; gCfg.speed = walkSpeed;
                    bCfg.strideMeters = d; gCfg.strideMeters = d;
                    bCfg.overlay = 'hold_wave'; bCfg.overlayTime = localT; bCfg.overlayDur = tWalk;
                    gCfg.overlay = 'hold_wave'; gCfg.overlayTime = localT; gCfg.overlayDur = tWalk;
                } else {
                    activePhase = 'perform';
                    const rt = localT - tWalk;
                    const turnU = Math.min(1, rt / 1.4);
                    this._placePairExact(0.0, -9.45, lerpAngle(0.0, Math.PI, smoothstep01(turnU)), 0.50);
                    if (rt > 1.4) {
                        bCfg.action = 'bow'; bCfg.actionTime = rt - 1.4; bCfg.actionDur = 4.2;
                        gCfg.action = 'bow'; gCfg.actionTime = rt - 1.4; gCfg.actionDur = 4.2;
                    }
                }
            } else if (activeAct === 'TABLE_TOAST') {
                // 100% Authoritative Seated Table selection (ALL clients pick the EXACT same table!)
                const authSeated = this.choreoState?.seated_tables || [];
                const fallbackTables = [14, 15, 10, 11, 6, 7, 13, 16];
                const pickNum = ov?.tableNum
                    || (authSeated.length > 0 ? authSeated[slotHash % authSeated.length] : fallbackTables[slotHash % fallbackTables.length]);
                const hs = this.interactiveHotspots.find((h) => h.type === 'table' && h.tableNum === pickNum)
                    || { tableNum: 14, pos: [-3.15, 0.92, -1.30] };
                const path = this._buildCoupleToastPathTo(hs.pos[0], hs.pos[2], hs.pos[0], hs.pos[2] + 0.8);
                const downInfo = this._evalPolylineAtDist(path.down, 999);
                const legLen = Math.max(2.0, downInfo.totalLen);
                const walkSpeed = 1.38;
                const tDown = legLen / walkSpeed;
                const tToast = 4.5;
                const lookYaw = Math.atan2(-(hs.pos[0] - path.standX), -(hs.pos[2] - path.standZ));
                announceOnce(`🥂 ${coupleNames} tới Bàn VIP #${String(hs.tableNum).padStart(2, '0')} nâng ly Champagne mời rượu chúc sức khỏe!`);

                if (ov && ov.actionTime !== null) {
                    activePhase = 'toast';
                    this._placePairExact(path.standX, path.standZ, lookYaw, 0.34);
                    bride.holdingFlute = true; groom.holdingFlute = true;
                    bCfg.action = 'cheers'; bCfg.actionTime = ov.actionTime; bCfg.actionDur = 4.0; bCfg.actionWeight = 1.0;
                    gCfg.action = 'cheers'; gCfg.actionTime = ov.actionTime; gCfg.actionDur = 4.0; gCfg.actionWeight = 1.0;
                } else if (localT < tDown) {
                    activePhase = 'walk_to_table';
                    const d = localT * walkSpeed;
                    const p = this._evalPolylineAtDist(path.down, d);
                    this._placePairExact(p.x, p.z, p.yaw, 0.275);
                    bCfg.speed = walkSpeed; gCfg.speed = walkSpeed;
                    bCfg.strideMeters = d; gCfg.strideMeters = d;
                    bCfg.overlay = 'hold_wave'; bCfg.overlayTime = localT; bCfg.overlayDur = tDown;
                    gCfg.overlay = 'hold_wave'; gCfg.overlayTime = localT; gCfg.overlayDur = tDown;
                } else if (localT < tDown + tToast) {
                    activePhase = 'toast';
                    const tt = localT - tDown;
                    this._placePairExact(path.standX, path.standZ, lookYaw, 0.34);
                    bride.holdingFlute = true; groom.holdingFlute = true;
                    bCfg.action = 'cheers'; bCfg.actionTime = tt; bCfg.actionDur = 4.0;
                    gCfg.action = 'cheers'; gCfg.actionTime = tt; gCfg.actionDur = 4.0;
                } else {
                    activePhase = 'walk_home';
                    const bt = localT - (tDown + tToast);
                    const d = Math.min(legLen, bt * walkSpeed);
                    const p = this._evalPolylineAtDist(path.back, d);
                    if (bt < tDown) {
                        this._placePairExact(p.x, p.z, p.yaw, 0.275);
                        bCfg.speed = walkSpeed; gCfg.speed = walkSpeed;
                        bCfg.strideMeters = d; gCfg.strideMeters = d;
                        bCfg.overlay = 'hold_wave'; bCfg.overlayTime = bt; bCfg.overlayDur = tDown;
                        gCfg.overlay = 'hold_wave'; gCfg.overlayTime = bt; gCfg.overlayDur = tDown;
                    } else {
                        this._placePairExact(0.0, baseZ, Math.PI, 0.50);
                    }
                }
            } else if (activeAct === 'CAKE_CUT' || activeAct === 'CHAMPAGNE_TOWER') {
                // Pedestals occupy X=[±2.86..±4.04], Z=[-9.725..-8.675] -> Stand cleanly at inner-front corner facing 3/4 toward cake/tower & guests!
                const isCake = activeAct === 'CAKE_CUT';
                const sgn = isCake ? -1 : 1;
                // Đứng ngay sau bánh (X=-5.15) hoặc tháp ly (X=+5.15), quay mặt về phía khách.
                const bPt = [sgn * 5.15 - 0.3, -10.12];
                const gPt = [sgn * 5.15 + 0.3, -10.12];
                const faceYaw = Math.PI;
                const tWalk = 4.6, tPerf = 4.6;
                announceOnce(isCake
                    ? `🎂 Nghi thức Cắt Bánh Cưới 5 Tầng — ${coupleNames} chung tay xây dựng tổ ấm!`
                    : `🍾 Nghi thức Rót Tháp Champagne & Nâng Ly Toàn Sảnh cùng Song Thân hai họ!`);
                if (localT < tWalk) {
                    activePhase = 'approach';
                    movePairLinear([bHome[0], bHome[2]], [gHome[0], gHome[2]], bPt, gPt, bHomeYaw, gHomeYaw, faceYaw, faceYaw, localT / tWalk, 1.0);
                } else if (localT < tWalk + tPerf) {
                    activePhase = 'perform';
                    const pt = localT - tWalk;
                    bride.x = bPt[0]; bride.z = bPt[1]; bride.y = 0.65; bride.yaw = faceYaw;
                    groom.x = gPt[0]; groom.z = gPt[1]; groom.y = 0.65; groom.yaw = faceYaw;
                    // Rót champagne: tay cầm chai do holdBottle() điều khiển, không dùng động tác nâng ly.
                    if (isCake) {
                        bCfg.action = 'cake_cut'; bCfg.actionTime = pt; bCfg.actionDur = 4.5;
                        gCfg.action = 'cake_cut'; gCfg.actionTime = pt; gCfg.actionDur = 4.5;
                    }
                } else {
                    activePhase = 'return';
                    movePairLinear(bPt, gPt, [bHome[0], bHome[2]], [gHome[0], gHome[2]], faceYaw, faceYaw, bHomeYaw, gHomeYaw, Math.min(1, (localT - tWalk - tPerf) / tWalk), 1.0);
                }
            } else if (activeAct === 'BOUQUET_TOSS') {
                activePhase = 'perform';
                bride.x = baseX - 0.45; bride.z = baseZ + 0.35; bride.y = Math.max(0.01, this._getGroundElevation(bride.x, bride.z)); bride.yaw = Math.PI;
                groom.x = baseX + 0.55; groom.z = baseZ + 0.15; groom.y = Math.max(0.01, this._getGroundElevation(groom.x, groom.z)); groom.yaw = Math.PI + 0.25;
                bCfg.action = 'bouquet_toss'; bCfg.actionTime = Math.max(0, localT - 1.2); bCfg.actionDur = 3.5;
                gCfg.action = 'clap'; gCfg.actionTime = localT; gCfg.actionDur = slotDur;
                announceOnce(`💐 Nghi thức Tung Hoa Cưới — Cô Dâu ${prof.bride_name || ''} gửi lời chúc hạnh phúc tới hội độc thân!`);
            } else if (activeAct === 'DJ_PARTY' || activeAct === 'FIRST_DANCE') {
                activePhase = 'perform';
                const isDj = activeAct === 'DJ_PARTY';
                bride.x = baseX - 0.56; bride.z = baseZ + (isDj ? 0.55 : 0.18); bride.y = Math.max(0.01, this._getGroundElevation(bride.x, bride.z)); bride.yaw = Math.PI - 0.18;
                groom.x = baseX + 0.56; groom.z = baseZ + (isDj ? 0.55 : 0.18); groom.y = Math.max(0.01, this._getGroundElevation(groom.x, groom.z)); groom.yaw = Math.PI + 0.18;
                if (isDj) {
                    const bClip = FORMAL_DANCE_IDS[(slotHash * 3 + 1) % FORMAL_DANCE_IDS.length];
                    const gClip = FORMAL_DANCE_IDS[(slotHash * 5 + 7) % FORMAL_DANCE_IDS.length];
                    bCfg.action = bClip; bCfg.actionTime = localT; bCfg.actionDur = slotDur; bCfg.noFadeOut = false;
                    gCfg.action = gClip; gCfg.actionTime = localT; gCfg.actionDur = slotDur; gCfg.noFadeOut = false;
                } else {
                    bCfg.action = 'dance'; bCfg.actionTime = localT; bCfg.actionDur = slotDur; bCfg.noFadeOut = false;
                    gCfg.action = 'dance'; gCfg.actionTime = localT; gCfg.actionDur = slotDur; gCfg.noFadeOut = false;
                }
                announceOnce(isDj
                    ? `🎧 ĐÊM NHẠC DJ BÙNG NỔ — ${coupleNames} cùng quan khách quẩy hết mình trên sân khấu!`
                    : `💃 Điệu Nhảy Đầu Tiên (First Dance) lãng mạn của ${coupleNames}!`);
            } else if (activeAct === 'CHEERS_STAGE') {
                activePhase = 'toast';
                bride.x = bHome[0]; bride.z = bHome[2]; bride.y = bHome[1]; bride.yaw = bHomeYaw;
                groom.x = gHome[0]; groom.z = gHome[2]; groom.y = gHome[1]; groom.yaw = gHomeYaw;
                bride.holdingFlute = true; groom.holdingFlute = true;
                bCfg.action = 'cheers'; bCfg.actionTime = (localT % 4.0); bCfg.actionDur = 4.0;
                gCfg.action = 'cheers'; gCfg.actionTime = (localT % 4.0); gCfg.actionDur = 4.0;
                announceOnce(`🥂 ${coupleNames} nâng ly Champagne chúc mừng đêm tiệc rực rỡ!`);
            } else if (activeAct === 'GREET_PARENTS') {
                activePhase = 'greet_parents';
                const pLeftYaw = isFoyer ? (Math.PI + 1.15) : (Math.PI - 1.18);
                const pRightYaw = isFoyer ? (Math.PI - 1.15) : (Math.PI + 1.18);
                const half = slotDur * 0.5;
                const yawTarget = localT < half ? pLeftYaw : pRightYaw;
                const subT = localT < half ? localT : (localT - half);
                bride.x = bHome[0]; bride.z = bHome[2]; bride.y = bHome[1]; bride.yaw = yawTarget;
                groom.x = gHome[0]; groom.z = gHome[2]; groom.y = gHome[1]; groom.yaw = yawTarget;
                bCfg.action = 'bow'; bCfg.actionTime = subT; bCfg.actionDur = 4.2;
                gCfg.action = 'bow'; gCfg.actionTime = subT; gCfg.actionDur = 4.2;
                announceOnce(`💐 ${coupleNames} cúi chào cảm ơn công ơn sinh thành của Song Thân hai họ!`);
            } else if (activeAct === 'PHOTO_POSE') {
                activePhase = 'perform';
                bride.x = baseX - 0.36; bride.z = baseZ; bride.y = bHome[1]; bride.yaw = Math.PI - 0.08;
                groom.x = baseX + 0.36; groom.z = baseZ; groom.y = gHome[1]; groom.yaw = Math.PI + 0.08;
                bCfg.action = 'heart'; bCfg.actionTime = localT % 4.0; bCfg.actionDur = 4.0;
                gCfg.action = 'photo'; gCfg.actionTime = localT % 4.0; gCfg.actionDur = 4.0;
            } else {
                // GREET_STAGE / IDLE
                activePhase = 'perform';
                bride.x = bHome[0]; bride.z = bHome[2]; bride.y = bHome[1]; bride.yaw = bHomeYaw;
                groom.x = gHome[0]; groom.z = gHome[2]; groom.y = gHome[1]; groom.yaw = gHomeYaw;
                const pairs = [['wave', 'wave'], ['heart', 'bow'], ['bow', 'wave']];
                const pair = pairs[slotHash % pairs.length];
                bCfg.action = pair[0]; bCfg.actionTime = localT % 4.6; bCfg.actionDur = 4.6;
                gCfg.action = pair[1]; gCfg.actionTime = localT % 4.6; gCfg.actionDur = 4.6;
            }

            // Tay và đạo cụ của nghi thức (tính sau khi đã chốt vị trí đứng).
            if (activeAct === 'RING_EXCHANGE' && activePhase === 'perform') {
                this.ceremonyProps.rings = exchangeRings(bride, groom, localT - 2.0);
            } else if (activeAct === 'CHAMPAGNE_TOWER' && activePhase === 'perform') {
                this.ceremonyProps.bottle = holdBottle(bride, groom, localT - 4.6);
                if (!this.ceremonyProps.bottle.visible) this.ceremonyProps.bottle = null;
            } else if (activeAct === 'AISLE_WALK' && activePhase !== 'greet_mid') {
                holdHands(bride, groom);
            }
            for (const npc of [bride, groom]) npc.animState.reach = npc.reach;

            bride.activeEmote = bCfg.action;
            groom.activeEmote = gCfg.action;
            this._applyDeterministicAnim(bride.animState, bride.gender, worldSec, bCfg);
            this._applyDeterministicAnim(groom.animState, groom.gender, worldSec, gCfg);
        }

        // Step 4 Living Parents, Evening DJ Artist + Neon Booth, and 4 Patrolling Banquet Waiters (100% deterministic!)
        this._stepWeddingParentNpcs(worldSec, activeAct, activePhase, parentsVisible, isFoyer, isDjMode);
        this._stepDjAndStaffNpcs(worldSec, isDjMode, ov?.waiterMode || this.choreoState?.waiter_mode || 'standby');
    }

    _stepWeddingParentNpcs(worldSec, coupleAct, couplePhase, visible, isFoyer, isDjMode) {
        if (!this.weddingParentNpcs) return;
        const coupleRomantic = ['HUG', 'KISS', 'RING_EXCHANGE', 'FIRST_DANCE', 'CAKE_CUT', 'BOUQUET_TOSS'].includes(coupleAct) && couplePhase === 'perform';
        const coupleGreetingParents = coupleAct === 'GREET_PARENTS';
        const coupleToasting = (coupleAct === 'TABLE_TOAST' && couplePhase === 'toast')
            || coupleAct === 'CHEERS_STAGE'
            || (coupleAct === 'CHAMPAGNE_TOWER' && couplePhase === 'perform');

        for (let i = 0; i < this.weddingParentNpcs.length; i++) {
            const parent = this.weddingParentNpcs[i];
            parent.visible = visible;
            if (!visible) continue;

            const p = isFoyer ? parent.arrivalPos : parent.stagePos;
            parent.x = p[0];
            parent.y = p[1];
            parent.z = isDjMode && !isFoyer ? (p[2] + 0.35) : p[2];
            parent.yaw = isFoyer ? parent.arrivalYaw : parent.stageYaw;
            parent.holdingFlute = false;

            const cfg = { speed: 0, action: null, actionTime: 0, actionDur: 4.0, headYaw: 0 };
            if (coupleGreetingParents) {
                cfg.action = 'bow';
                cfg.actionTime = worldSec % 4.2;
                cfg.actionDur = 4.2;
            } else if (coupleToasting) {
                cfg.action = 'cheers';
                cfg.actionTime = worldSec % 4.0;
                cfg.actionDur = 4.0;
                parent.holdingFlute = true;
            } else if (isDjMode && coupleAct === 'DJ_PARTY') {
                const pSlot = Math.floor(worldSec / 14.0);
                const pDance = FORMAL_DANCE_IDS[(pSlot * 3 + i * 4 + 2) % FORMAL_DANCE_IDS.length];
                cfg.action = (i % 2 === 0 && (pSlot % 3 === 0)) ? 'clap' : pDance;
                cfg.actionTime = (worldSec + i * 0.7) % 14.0;
                cfg.actionDur = 999;
                cfg.noFadeOut = true;
            } else if (coupleRomantic || coupleAct === 'PROCESSION_ENTRANCE') {
                cfg.action = 'clap';
                cfg.actionTime = (worldSec + i * 0.35) % 4.0;
                cfg.actionDur = 999;
                cfg.noFadeOut = true;
                // Proudly look inward toward Couple at center!
                cfg.headYaw = parent.side === 'bride' ? 0.32 : -0.32;
            } else {
                // Phụ huynh đứng tiếp khách: chủ yếu đứng, thỉnh thoảng trò chuyện, chào.
                Object.assign(cfg, activity(i + 20, worldSec, 11.0, [[null, 5, 4], ['talk', 3, 4.0], ['bow', 2, 3.6], ['wave', 1, 3.2]]));
                cfg.headYaw = gaze(i + 20, worldSec);
            }

            parent.activeEmote = cfg.action;
            this._applyDeterministicAnim(parent.animState, parent.gender, worldSec, cfg);
        }
    }

    _stepDjAndStaffNpcs(worldSec, isDjMode, waiterMode) {
        // 1. Live 67-Bone Evening DJ Performer + Glowing 3D Neon DJ Booth on Stage!
        if (this.djArtistNpc) {
            this.djArtistNpc.visible = Boolean(isDjMode);
            if (isDjMode) {
                this.djArtistNpc.x = 0.0;
                this.djArtistNpc.y = 0.65;
                this.djArtistNpc.z = -10.52;
                this.djArtistNpc.yaw = Math.PI;
                this._applyDeterministicAnim(this.djArtistNpc.animState, 'm', worldSec, {
                    speed: 0,
                    action: 'dj_mix',
                    actionTime: worldSec % 4.0,
                    actionDur: 999,
                    actionWeight: 1.0,
                    noFadeOut: true,
                });
            }
        }

        // 2. 4 Living 67-Bone 5-Star Banquet Waiters patrolling clean cross-aisles around all 16 tables!
        if (!this.staffWaiterNpcs) return;
        const isServing = waiterMode === 'serving_dishes' || waiterMode === 'serving_drinks';
        const isWelcoming = waiterMode === 'welcoming';

        for (let i = 0; i < this.staffWaiterNpcs.length; i++) {
            const w = this.staffWaiterNpcs[i];
            w.visible = true;
            w.holdingTray = false;

            if (isWelcoming) {
                // Đón khách hai bên thảm đỏ: phần lớn đứng chờ, thỉnh thoảng cúi chào hoặc mời vào.
                const spots = [
                    [-2.25, 13.8, Math.PI - 0.55],
                    [2.25, 13.8, Math.PI + 0.55],
                    [-3.60, 15.8, Math.PI - 0.40],
                    [3.60, 15.8, Math.PI + 0.40],
                ];
                const [sx, sz, syaw] = spots[i];
                w.x = sx; w.z = sz; w.y = 0.01; w.yaw = syaw;
                this._applyDeterministicAnim(w.animState, w.gender, worldSec, {
                    speed: 0,
                    headYaw: gaze(i + 40, worldSec),
                    ...activity(i + 40, worldSec, 9.0, [[null, 4, 4], ['bow', 4, 3.6], ['wave', 2, 3.2]]),
                });
                continue;
            }

            const routine = waiterRoutine(w, i, worldSec, waiterMode);
            w.x = routine.x;
            w.z = routine.z;
            w.y = 0.01;
            w.yaw = routine.yaw;
            w.holdingTray = routine.tray;
            this._applyDeterministicAnim(w.animState, w.gender, worldSec, {
                ...routine.cfg,
                overlay: isServing ? 'carry_tray' : null,
                overlayTime: 1.0 + (worldSec % 2.0),
                overlayWeight: isServing ? 1.0 : 0,
            });
        }

        // 3. 4 Living 67-Bone Venue Service NPCs (Photographer + Receptionist + Gate Usher + Ceremony MC)
        this._stepVenueServiceNpcs(worldSec, isDjMode);
    }

    _stepVenueServiceNpcs(worldSec, isDjMode) {
        if (!this.venueServiceNpcs) return;
        const isPrep = this.timePreset === 'DAWN_05H';
        const cs = this.choreoState || {};

        for (let i = 0; i < this.venueServiceNpcs.length; i++) {
            const npc = this.venueServiceNpcs[i];
            if (npc.kind === 'photographer') {
                npc.visible = true;
                // Thợ ảnh chụp một lượt rồi hạ máy nghỉ, thời điểm chụp không lặp đều.
                const shot = activity(61, worldSec, 8.5, [['camera_shoot', 7, 4.79], [null, 3, 4]]);
                this._applyDeterministicAnim(npc.animState, 'm', worldSec, {
                    speed: 0,
                    action: 'camera_shoot',
                    actionTime: shot.action ? shot.actionTime : 0,
                    actionDur: 999,
                    actionWeight: 1.0,
                    noFadeOut: true,
                    headYaw: shot.action ? 0 : gaze(61, worldSec),
                });
            } else if (npc.kind === 'receptionist') {
                npc.visible = true;
                this._applyDeterministicAnim(npc.animState, 'f', worldSec, {
                    speed: 0,
                    headYaw: gaze(62, worldSec),
                    ...activity(62, worldSec, 7.0, [[null, 4, 3], ['talk', 3, 4.0], ['bow', 2, 3.2], ['wave', 1, 3.2]]),
                });
            } else if (npc.kind === 'usher') {
                npc.visible = true;
                this._applyDeterministicAnim(npc.animState, 'f', worldSec, {
                    speed: 0,
                    headYaw: gaze(63, worldSec, 0.4),
                    ...activity(63, worldSec, 8.0, [[null, 4, 3], ['bow', 4, 3.8], ['wave', 2, 3.6], ['talk', 1, 4.0]]),
                });
            } else if (npc.kind === 'mc') {
                // Ceremony MC hosts on stage during Ceremony/Banquet/Gala (steps aside during Dawn Prep or DJ Night Takeover)
                npc.visible = !isPrep && !isDjMode && cs.couple_visible !== false;
                if (npc.visible) {
                    // MC dẫn từng đoạn, ngừng nghe và nhìn khách giữa các đoạn.
                    const speech = activity(64, worldSec, 7.0, [['mc_host', 7, 4.5], [null, 3, 3]]);
                    this._applyDeterministicAnim(npc.animState, 'm', worldSec, {
                        speed: 0,
                        action: 'mc_host',
                        actionTime: speech.action ? speech.actionTime : 0,
                        actionDur: 999,
                        actionWeight: 1.0,
                        noFadeOut: true,
                        headYaw: gaze(64, worldSec),
                    });
                }
            }
        }
    }

    _drawHeldDslrCamera(rawAvatarId, yaw, flashBoost = 1.0) {
        const prop = this._ensureDslrCameraAsset();
        if (!prop) return 0;
        const resolvedId = this._resolveAvatarId(rawAvatarId);
        const avAsset = this.avatarAssetCache.get(resolvedId);
        if (!avAsset || avAsset.status !== 'ready') return 0;
        const rHand = avAsset.nodeByName.get('RightHand');
        const lHand = avAsset.nodeByName.get('LeftHand');
        if (!rHand) return 0;
        const rm = rHand.worldMat;
        let gx = rm[12], gy = rm[13] + 0.025, gz = rm[14];
        if (lHand) {
            const lm = lHand.worldMat;
            gx = rm[12] * 0.62 + lm[12] * 0.38;
            gy = rm[13] * 0.58 + lm[13] * 0.42 + 0.026;
            gz = rm[14] * 0.62 + lm[14] * 0.38;
        }
        // Nudge slightly forward along lens aim direction so grip nests cleanly into both hands!
        const fx = -Math.sin(yaw), fz = -Math.cos(yaw);
        gx += fx * 0.025;
        gz += fz * 0.025;

        const gl = this.gl;
        const faceYaw = yaw + Math.PI;
        const scale = 1.08;
        const cY = Math.cos(faceYaw) * scale, sY = Math.sin(faceYaw) * scale;
        const m = this._propModelMat;
        m[0] = cY;  m[1] = 0;     m[2] = -sY; m[3] = 0;
        m[4] = 0;   m[5] = scale; m[6] = 0;   m[7] = 0;
        m[8] = sY;  m[9] = 0;     m[10] = cY; m[11] = 0;
        m[12] = gx; m[13] = gy;   m[14] = gz; m[15] = 1;
        mat3FromMat4(this._propNormalMat, m);

        gl.uniform1i(this.uniforms.u_isSkinned, 0);
        gl.uniformMatrix4fv(this.uniforms.u_model, false, m);
        gl.uniformMatrix3fv(this.uniforms.u_normalMat, false, this._propNormalMat);
        gl.uniform1i(this.uniforms.u_hasBaseTex, 0);
        gl.uniform1i(this.uniforms.u_hasEmissiveTex, 0);
        gl.uniform1i(this.uniforms.u_hasNormalTex, 0);
        gl.uniform1i(this.uniforms.u_hasMrTex, 0);
        gl.uniform1i(this.uniforms.u_isMirrorFloor, 0);

        let draws = 0;
        for (const node of prop.nodes) {
            if (node.meshIdx < 0) continue;
            const mesh = prop.meshes[node.meshIdx];
            if (!mesh) continue;
            for (const prim of mesh.primitives) {
                const mat = prop.materials[prim.materialIdx] || this.defaultMaterial;
                const isFlash = mat.name && mat.name.includes('SpeedlightDiffuser');
                gl.uniform1f(this.uniforms.u_emissiveScale, isFlash ? flashBoost : 1.0);
                gl.uniform4fv(this.uniforms.u_baseColorFactor, mat.baseColorFactor);
                gl.uniform3fv(this.uniforms.u_emissiveFactor, mat.emissiveFactor);
                gl.uniform1f(this.uniforms.u_metallic, mat.metallic);
                gl.uniform1f(this.uniforms.u_roughness, mat.roughness);
                gl.uniform1f(this.uniforms.u_normalScale, mat.normalScale);
                gl.uniform1f(this.uniforms.u_alphaCutoff, mat.alphaCutoff);
                gl.uniform1i(this.uniforms.u_alphaMode, mat.alphaMode);
                gl.bindVertexArray(prim.vao);
                if (prim.hasIndices) gl.drawElements(gl.TRIANGLES, prim.indexCount, prim.indexType, 0);
                else gl.drawArrays(gl.TRIANGLES, 0, prim.indexCount);
                draws++;
            }
        }
        gl.uniform1f(this.uniforms.u_emissiveScale, 1.0);
        return draws;
    }

    _drawHeldWirelessMic(rawAvatarId, yaw) {
        const prop = this._ensureWirelessMicAsset();
        if (!prop) return 0;
        const resolvedId = this._resolveAvatarId(rawAvatarId);
        const avAsset = this.avatarAssetCache.get(resolvedId);
        if (!avAsset || avAsset.status !== 'ready') return 0;
        const rHand = avAsset.nodeByName.get('RightHand');
        const rMid = avAsset.nodeByName.get('RightHandMiddle1');
        if (!rHand) return 0;
        const hm = rHand.worldMat;
        let gx = hm[12], gy = hm[13] + 0.015, gz = hm[14];
        if (rMid) {
            const km = rMid.worldMat;
            gx = hm[12] * 0.40 + km[12] * 0.60;
            gy = hm[13] * 0.40 + km[13] * 0.60 + 0.015;
            gz = hm[14] * 0.40 + km[14] * 0.60;
        }
        // Upright stage mic angled gently toward MC's chin (-0.34 rad backward tilt)
        const scale = 1.05;
        const faceYaw = yaw + Math.PI;
        const fx = Math.sin(faceYaw), fz = Math.cos(faceYaw);
        const tilt = -0.34;
        const st = Math.sin(tilt), ct = Math.cos(tilt);
        const m = this._propModelMat;
        m[0] = fz * scale;      m[1] = 0;           m[2] = -fx * scale;      m[3] = 0;
        m[4] = fx * st * scale; m[5] = ct * scale;  m[6] = fz * st * scale;  m[7] = 0;
        m[8] = fx * ct * scale; m[9] = -st * scale; m[10] = fz * ct * scale; m[11] = 0;
        m[12] = gx;             m[13] = gy;         m[14] = gz;              m[15] = 1;
        mat3FromMat4(this._propNormalMat, m);

        const gl = this.gl;
        gl.uniform1i(this.uniforms.u_isSkinned, 0);
        gl.uniformMatrix4fv(this.uniforms.u_model, false, m);
        gl.uniformMatrix3fv(this.uniforms.u_normalMat, false, this._propNormalMat);
        gl.uniform1i(this.uniforms.u_hasBaseTex, 0);
        gl.uniform1i(this.uniforms.u_hasEmissiveTex, 0);
        gl.uniform1i(this.uniforms.u_hasNormalTex, 0);
        gl.uniform1i(this.uniforms.u_hasMrTex, 0);
        gl.uniform1i(this.uniforms.u_isMirrorFloor, 0);
        gl.uniform1f(this.uniforms.u_emissiveScale, 1.0);

        let draws = 0;
        for (const node of prop.nodes) {
            if (node.meshIdx < 0) continue;
            const mesh = prop.meshes[node.meshIdx];
            if (!mesh) continue;
            for (const prim of mesh.primitives) {
                const mat = prop.materials[prim.materialIdx] || this.defaultMaterial;
                gl.uniform4fv(this.uniforms.u_baseColorFactor, mat.baseColorFactor);
                gl.uniform3fv(this.uniforms.u_emissiveFactor, mat.emissiveFactor);
                gl.uniform1f(this.uniforms.u_metallic, mat.metallic);
                gl.uniform1f(this.uniforms.u_roughness, mat.roughness);
                gl.uniform1f(this.uniforms.u_normalScale, mat.normalScale);
                gl.uniform1f(this.uniforms.u_alphaCutoff, mat.alphaCutoff);
                gl.uniform1i(this.uniforms.u_alphaMode, mat.alphaMode);
                gl.bindVertexArray(prim.vao);
                if (prim.hasIndices) gl.drawElements(gl.TRIANGLES, prim.indexCount, prim.indexType, 0);
                else gl.drawArrays(gl.TRIANGLES, 0, prim.indexCount);
                draws++;
            }
        }
        return draws;
    }

    // ==================== LIVE 3D PHOTOBOOTH STUDIO CAMERA & SHUTTER SFX ====================

    playShutterSound() {
        try {
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (!AudioCtx) return;
            if (!this._shutterAudioCtx) this._shutterAudioCtx = new AudioCtx();
            const ctx = this._shutterAudioCtx;
            if (ctx.state === 'suspended') ctx.resume().catch(() => {});
            const now = ctx.currentTime;

            // Crisp realistic dual-curtain DSLR mechanical shutter "Tách!"
            const mkClick = (offsetSec, freqHz, durSec, amp) => {
                const len = Math.max(1, Math.floor(ctx.sampleRate * durSec));
                const buf = ctx.createBuffer(1, len, ctx.sampleRate);
                const ch = buf.getChannelData(0);
                for (let i = 0; i < len; i++) {
                    const env = Math.exp(-i / (len * 0.24));
                    ch[i] = (Math.random() * 2 - 1) * env;
                }
                const src = ctx.createBufferSource();
                src.buffer = buf;
                const bp = ctx.createBiquadFilter();
                bp.type = 'bandpass';
                bp.frequency.setValueAtTime(freqHz, now + offsetSec);
                bp.Q.setValueAtTime(1.8, now + offsetSec);
                const g = ctx.createGain();
                g.gain.setValueAtTime(amp, now + offsetSec);
                src.connect(bp);
                bp.connect(g);
                g.connect(ctx.destination);
                src.start(now + offsetSec);
            };
            mkClick(0.0, 2800, 0.042, 0.52);   // Mirror slap + front curtain
            mkClick(0.052, 4200, 0.036, 0.42); // Rear curtain crisp snap
        } catch (_) {}
    }

    getPhotoboothFrameStatus() {
        // Photobooth pose region directly in front of glowing T&H backdrop & Photographer's 52° lens
        const inFrame = (x, z) => x >= 2.8 && x <= 8.2 && z >= 15.6 && z <= 18.95;
        const localInFrame = inFrame(this.camera.pos[0], this.camera.pos[2]);
        let peerCount = 0;
        for (const p of this.peerLerpMap.values()) {
            if (inFrame(p.rx, p.rz)) peerCount++;
        }
        return {
            localInFrame,
            peerCount,
            totalInFrame: (localInFrame ? 1 : 0) + peerCount,
        };
    }

    moveToPhotoboothPoseSpot() {
        // Smart multi-guest posing grid right in front of the glowing T&H backdrop facing the DSLR lens!
        const candidateSpots = [
            [5.52, 16.82],
            [4.72, 16.92],
            [6.32, 16.92],
            [3.96, 17.08],
            [7.08, 17.08],
            [5.12, 17.60],
            [5.95, 17.60],
        ];
        let chosen = candidateSpots[0];
        for (const [sx, sz] of candidateSpots) {
            let clear = true;
            for (const p of this.peerLerpMap.values()) {
                if (Math.hypot(p.rx - sx, p.rz - sz) < 0.72) {
                    clear = false;
                    break;
                }
            }
            if (clear) {
                chosen = [sx, sz];
                break;
            }
        }
        const safe = this._resolveCollisions(chosen[0], chosen[1], true);
        const groundY = this._getGroundElevation(safe.x, safe.z);
        this.seatedMode = false;
        this.camera.freeFlyOverview = false;
        this.camera.pos[0] = safe.x;
        this.camera.pos[2] = safe.z;
        this.camera.pos[1] = groundY + (this.colliders?.eyeHeight || 1.62);
        // Switch gently to TPV FIRST (before setting localAvatarYaw so setCameraMode never overwrites poseYaw!)
        if (this.cameraMode !== 'tpv') this.setCameraMode('tpv');
        // Aim avatar directly toward Photographer's DSLR lens at (5.20, 19.75)!
        const poseYaw = Math.atan2(-(5.20 - safe.x), -(19.75 - safe.z));
        this.localAvatarYaw = poseYaw;
        // Place TPV camera in the open Foyer front-angle looking cleanly at your smiling face & friends + T&H backdrop!
        this.camera.yaw = poseYaw + Math.PI - 0.24;
        this.camera.pitch = -0.05;
        this.playerVelX = 0;
        this.playerVelZ = 0;
        this.playerSpeed = 0;
        this.setLocalEmote('photo');
        this._detectActiveZone();
        return { x: safe.x, z: safe.z, yaw: poseYaw };
    }

    async capturePhotoboothPhoto(options = {}) {
        // Nhân vật có thể chưa tải xong nếu khách bấm chụp ngay khi vừa vào.
        const deadline = performance.now() + 5000;
        this._preloadLocalAvatar();
        while (this.avatarAssetCache.get(this._resolveAvatarId(this.localAvatarMeta?.avatar_id))?.status === 'loading' && performance.now() < deadline) {
            await new Promise((resolve) => setTimeout(resolve, 100));
        }
        const photoNpc = this.venueServiceNpcs?.find((n) => n.kind === 'photographer');
        const camX = photoNpc ? photoNpc.x : 5.20;
        const camZ = photoNpc ? photoNpc.z : 19.75;
        const target = [5.55, 1.28, 15.55];
        const dx = target[0] - camX;
        const dz = target[2] - camZ;
        const dLen = Math.hypot(dx, dz) || 1;
        // Position virtual DSLR front lens cleanly ahead of photographer body for generous full-body group & arch framing
        const eye = [camX + (dx / dLen) * 0.25, 1.46, camZ + (dz / dLen) * 0.25];
        const fovDeg = Number(options.fovDeg) || 55;
        this._photographerFlashUntilMs = performance.now() + 950;
        this.playShutterSound();

        return new Promise((resolve, reject) => {
            const timeout = setTimeout(() => {
                if (this._pendingPhotoCapture) {
                    this._pendingPhotoCapture = null;
                    reject(new Error('PHOTO_CAPTURE_TIMEOUT'));
                }
            }, 8000);
            this._pendingPhotoCapture = {
                eye,
                target,
                fovDeg,
                watermark: options.watermark !== false,
                showNames: options.showNames !== false,
                resolve: (result) => {
                    clearTimeout(timeout);
                    resolve(result);
                },
                reject: (err) => {
                    clearTimeout(timeout);
                    reject(err);
                },
            };
        });
    }

    _drawPhotoboothNameplates(ctx, outW, outH, viewProjMat, eye) {
        if (!viewProjMat) return;
        const projectHeadToOut = (wx, wy, wz) => {
            const cx = viewProjMat[0] * wx + viewProjMat[4] * wy + viewProjMat[8] * wz + viewProjMat[12];
            const cy = viewProjMat[1] * wx + viewProjMat[5] * wy + viewProjMat[9] * wz + viewProjMat[13];
            const cw = viewProjMat[3] * wx + viewProjMat[7] * wy + viewProjMat[11] * wz + viewProjMat[15];
            if (cw <= 0.25) return null;
            const nx = cx / cw;
            const ny = cy / cw;
            if (nx < -0.96 || nx > 0.96 || ny < -0.92 || ny > 0.96) return null;
            return {
                x: (nx * 0.5 + 0.5) * outW,
                y: (0.5 - ny * 0.5) * outH,
                depth: cw,
            };
        };

        const getAvatarHeadOffset = (avatarId) => {
            const id = String(avatarId || '').toLowerCase();
            if (id.startsWith('lady_') || id.includes('bride') || id.includes('female')) return 1.79;
            return 1.94;
        };

        const candidates = [];
        // 1. Local player posing in front of the DSLR camera
        if (!this.camera.freeFlyOverview) {
            const localName = String(this.localAvatarMeta?.display_name || '').trim();
            if (localName) {
                const lx = this.camera.pos[0];
                const lz = this.camera.pos[2];
                const groundY = this._getGroundElevation(lx, lz) + this.jumpOffsetY;
                const dEye = Math.hypot(lx - eye[0], lz - eye[2]);
                if (dEye <= 8.5) {
                    const headOff = getAvatarHeadOffset(this.localAvatarMeta?.avatar_id || 'lady_tweed_cream_maxi');
                    const scr = projectHeadToOut(lx, groundY + headOff, lz);
                    if (scr) {
                        candidates.push({
                            name: localName,
                            isVip: Boolean(this.localAvatarMeta?.is_vip),
                            x: scr.x,
                            y: scr.y,
                            depth: scr.depth,
                        });
                    }
                }
            }
        }

        // 2. Remote guests/friends standing inside the Photobooth shot
        for (const p of this.peerLerpMap.values()) {
            const peerName = String(p.display_name || '').trim();
            if (!peerName) continue;
            const dEye = Math.hypot(p.rx - eye[0], p.rz - eye[2]);
            if (dEye > 8.5) continue;
            const peerAvId = p.avatar_id || p.avatar_config?.avatar_id || 'gentleman_vest_navy';
            const scr = projectHeadToOut(p.rx, p.ry + getAvatarHeadOffset(peerAvId), p.rz);
            if (scr) {
                candidates.push({
                    name: peerName,
                    isVip: Boolean(p.is_vip),
                    x: scr.x,
                    y: scr.y,
                    depth: scr.depth,
                });
            }
        }

        // 3. Royal Bride & Groom NPCs when greeting/posing directly at the Photobooth riser
        if (this.royalCoupleNpcs) {
            const prof = this.weddingProfile || {};
            const brideLabel = `👰 Cô Dâu ${String(prof.bride_name || 'Cô Dâu').trim()}`;
            const groomLabel = `🤵 Chú Rể ${String(prof.groom_name || 'Chú Rể').trim()}`;
            for (const npc of this.royalCoupleNpcs) {
                if (npc.visible === false) continue;
                const dPb = Math.hypot(npc.x - 5.55, npc.z - 16.40);
                if (dPb > 3.6) continue;
                const scr = projectHeadToOut(npc.x, npc.y + (npc.role === 'groom' ? 2.02 : 1.94), npc.z);
                if (scr) {
                    candidates.push({
                        name: npc.role === 'bride' ? brideLabel : groomLabel,
                        isVip: true,
                        noCrownPrefix: true,
                        x: scr.x,
                        y: scr.y,
                        depth: scr.depth,
                    });
                }
            }
        }

        if (!candidates.length) return;

        // Draw farthest first so closer guests sit cleanly on top
        candidates.sort((a, b) => b.depth - a.depth);

        const fontSize = Math.max(13, Math.round(outH * 0.022));
        const padX = Math.round(fontSize * 0.82);
        const pillH = Math.round(fontSize * 1.78);
        const radius = Math.round(pillH * 0.5);
        const margin = Math.round(outW * 0.022);
        const placedBoxes = [];

        ctx.save();
        ctx.font = `600 ${fontSize}px "Segoe UI", system-ui, -apple-system, sans-serif`;
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';

        const drawRoundedPill = (rx, ry, rw, rh, rad) => {
            const r = Math.min(rad, rw * 0.5, rh * 0.5);
            ctx.beginPath();
            ctx.moveTo(rx + r, ry);
            ctx.lineTo(rx + rw - r, ry);
            ctx.arcTo(rx + rw, ry, rx + rw, ry + r, r);
            ctx.lineTo(rx + rw, ry + rh - r);
            ctx.arcTo(rx + rw, ry + rh, rx + rw - r, ry + rh, r);
            ctx.lineTo(rx + r, ry + rh);
            ctx.arcTo(rx, ry + rh, rx, ry + rh - r, r);
            ctx.lineTo(rx, ry + r);
            ctx.arcTo(rx, ry, rx + r, ry, r);
            ctx.closePath();
        };

        for (const item of candidates) {
            const label = (item.isVip && !item.noCrownPrefix && !item.name.startsWith('👑'))
                ? `👑 ${item.name}`
                : item.name;
            const textW = Math.ceil(ctx.measureText(label).width);
            const pillW = Math.min(Math.round(outW * 0.42), textW + padX * 2);

            let cx = Math.max(margin + pillW * 0.5, Math.min(outW - margin - pillW * 0.5, item.x));
            let topY = Math.max(margin, Math.min(outH - margin - pillH, item.y - pillH * 0.65));

            // Smart vertical anti-overlap stacking when 2 guests pose shoulder-to-shoulder
            for (let attempt = 0; attempt < 5; attempt++) {
                const overlaps = placedBoxes.some((b) => (
                    Math.abs(cx - b.cx) < (pillW + b.w) * 0.5 + 6
                    && topY < b.bottom + 5
                    && (topY + pillH) > b.top - 5
                ));
                if (!overlaps) break;
                topY = Math.max(margin, topY - (pillH + 6));
            }

            const leftX = Math.round(cx - pillW * 0.5);
            topY = Math.round(topY);
            placedBoxes.push({ cx, w: pillW, top: topY, bottom: topY + pillH });

            // Soft luxury shadow + dark velvet glass backdrop
            ctx.save();
            ctx.shadowColor = 'rgba(0, 0, 0, 0.52)';
            ctx.shadowBlur = Math.round(fontSize * 0.75);
            ctx.shadowOffsetY = 2;
            drawRoundedPill(leftX, topY, pillW, pillH, radius);
            ctx.fillStyle = item.isVip ? 'rgba(38, 16, 22, 0.80)' : 'rgba(18, 13, 18, 0.74)';
            ctx.fill();
            ctx.restore();

            // Crisp champagne-gold or ivory border
            drawRoundedPill(leftX, topY, pillW, pillH, radius);
            ctx.lineWidth = Math.max(1.2, outW * 0.0012);
            ctx.strokeStyle = item.isVip ? 'rgba(244, 206, 124, 0.88)' : 'rgba(255, 245, 228, 0.52)';
            ctx.stroke();

            // Crisp text centered inside pill
            ctx.fillStyle = item.isVip ? '#FDE9B6' : '#FFFDF9';
            ctx.fillText(label, cx, topY + pillH * 0.5 + 0.5, pillW - padX * 1.4);
        }

        ctx.restore();
    }

    _finalizePhotoboothCapture(req, viewProjMat = null) {
        try {
            const srcW = this.canvas.width || 1280;
            const srcH = this.canvas.height || 720;
            const maxW = 1600;
            const scale = srcW > maxW ? (maxW / srcW) : 1.0;
            const outW = Math.max(640, Math.round(srcW * scale));
            const outH = Math.max(360, Math.round(srcH * scale));

            const outCanvas = document.createElement('canvas');
            outCanvas.width = outW;
            outCanvas.height = outH;
            const ctx = outCanvas.getContext('2d');
            ctx.drawImage(this.canvas, 0, 0, outW, outH);

            if (req.showNames !== false) {
                this._drawPhotoboothNameplates(ctx, outW, outH, viewProjMat, req.eye);
            }

            if (req.watermark) {
                // Tasteful Quiet Luxury corner signature ribbon (clean, unobtrusive, keeps 95% of photo untouched!)
                const prof = this.weddingProfile || {};
                const coupleLabel = `${prof.groom_name || 'Chú Rể'} & ${prof.bride_name || 'Cô Dâu'}`.trim();
                const dateLabel = prof.wedding_date_text || this._formatWeddingDateParts(prof.wedding_date).compact || 'Mayhen Wedding 3D';
                const grad = ctx.createLinearGradient(0, outH - Math.round(outH * 0.14), 0, outH);
                grad.addColorStop(0, 'rgba(18, 12, 16, 0.0)');
                grad.addColorStop(1, 'rgba(18, 12, 16, 0.56)');
                ctx.fillStyle = grad;
                ctx.fillRect(0, outH - Math.round(outH * 0.14), outW, Math.round(outH * 0.14));

                const padX = Math.round(outW * 0.028);
                const padY = Math.round(outH * 0.032);
                const titleSz = Math.max(15, Math.round(outH * 0.028));
                const subSz = Math.max(11, Math.round(outH * 0.017));

                ctx.textBaseline = 'bottom';
                ctx.textAlign = 'left';
                ctx.font = `600 ${titleSz}px "Times New Roman", "Noto Serif", serif`;
                ctx.fillStyle = '#f8e6be';
                ctx.fillText(`✦ ${coupleLabel}`, padX, outH - padY - subSz - 4);

                ctx.font = `500 ${subSz}px system-ui, -apple-system, sans-serif`;
                ctx.fillStyle = 'rgba(248, 240, 224, 0.85)';
                ctx.fillText(`${dateLabel} • Photobooth 3D Mây Hẹn`, padX, outH - padY);

                // Subtle fine gold inner frame border
                ctx.strokeStyle = 'rgba(232, 198, 130, 0.34)';
                ctx.lineWidth = Math.max(1.5, outW * 0.0014);
                const inset = Math.round(outW * 0.012);
                ctx.strokeRect(inset, inset, outW - inset * 2, outH - inset * 2);
            }

            const dataUrl = outCanvas.toDataURL('image/png');
            const frameStatus = this.getPhotoboothFrameStatus();
            req.resolve({
                dataUrl,
                width: outW,
                height: outH,
                peopleCount: frameStatus.totalInFrame,
            });
        } catch (err) {
            req.reject(err);
        }
    }

    _drawStaticWorldProp(propAsset, x, y, z, yaw, scale = 1.0) {
        if (!propAsset || propAsset.status !== 'ready') return 0;
        const gl = this.gl;
        const faceYaw = yaw + Math.PI;
        const cY = Math.cos(faceYaw) * scale, sY = Math.sin(faceYaw) * scale;
        const m = this._propModelMat;
        m[0] = cY;  m[1] = 0;     m[2] = -sY; m[3] = 0;
        m[4] = 0;   m[5] = scale; m[6] = 0;   m[7] = 0;
        m[8] = sY;  m[9] = 0;     m[10] = cY; m[11] = 0;
        m[12] = x;  m[13] = y;    m[14] = z;  m[15] = 1;
        mat3FromMat4(this._propNormalMat, m);

        gl.uniform1i(this.uniforms.u_isSkinned, 0);
        gl.uniformMatrix4fv(this.uniforms.u_model, false, m);
        gl.uniformMatrix3fv(this.uniforms.u_normalMat, false, this._propNormalMat);
        gl.uniform1i(this.uniforms.u_hasBaseTex, 0);
        gl.uniform1i(this.uniforms.u_hasEmissiveTex, 0);
        gl.uniform1i(this.uniforms.u_hasNormalTex, 0);
        gl.uniform1i(this.uniforms.u_hasMrTex, 0);
        gl.uniform1i(this.uniforms.u_isMirrorFloor, 0);
        gl.uniform1f(this.uniforms.u_emissiveScale, 1.0);

        let draws = 0;
        for (const node of propAsset.nodes) {
            if (node.meshIdx < 0) continue;
            const mesh = propAsset.meshes[node.meshIdx];
            if (!mesh) continue;
            for (const prim of mesh.primitives) {
                const mat = propAsset.materials[prim.materialIdx] || this.defaultMaterial;
                gl.uniform4fv(this.uniforms.u_baseColorFactor, mat.baseColorFactor);
                gl.uniform3fv(this.uniforms.u_emissiveFactor, mat.emissiveFactor);
                gl.uniform1f(this.uniforms.u_metallic, mat.metallic);
                gl.uniform1f(this.uniforms.u_roughness, mat.roughness);
                gl.uniform1f(this.uniforms.u_normalScale, mat.normalScale);
                gl.uniform1f(this.uniforms.u_alphaCutoff, mat.alphaCutoff);
                gl.uniform1i(this.uniforms.u_alphaMode, mat.alphaMode);
                gl.bindVertexArray(prim.vao);
                if (prim.hasIndices) gl.drawElements(gl.TRIANGLES, prim.indexCount, prim.indexType, 0);
                else gl.drawArrays(gl.TRIANGLES, 0, prim.indexCount);
                draws++;
            }
        }
        return draws;
    }

    _drawHeldServingTray(rawAvatarId, yaw) {
        const prop = this._ensureServingTrayAsset();
        if (!prop) return 0;
        const resolvedId = this._resolveAvatarId(rawAvatarId);
        const avAsset = this.avatarAssetCache.get(resolvedId);
        if (!avAsset || avAsset.status !== 'ready') return 0;
        const rHand = avAsset.nodeByName.get('RightHand');
        const rMid = avAsset.nodeByName.get('RightHandMiddle1');
        if (!rHand) return 0;
        const hm = rHand.worldMat;
        let gx = hm[12], gy = hm[13] + 0.03, gz = hm[14];
        if (rMid) {
            const km = rMid.worldMat;
            gx = hm[12] * 0.4 + km[12] * 0.6;
            gy = Math.max(hm[13], km[13]) + 0.032;
            gz = hm[14] * 0.4 + km[14] * 0.6;
        }
        return this._drawStaticWorldProp(prop, gx, gy, gz, yaw, 1.0);
    }

    _drawHeldChampagneFlute(rawAvatarId, animState, yaw) {
        if (!animState || animState.activeAction !== 'cheers' || animState.actionWeight < 0.20) return 0;
        const prop = this._ensureChampagneFluteAsset();
        if (!prop) return 0;
        const resolvedId = this._resolveAvatarId(rawAvatarId);
        const avAsset = this.avatarAssetCache.get(resolvedId);
        if (!avAsset || avAsset.status !== 'ready') return 0;

        const rHand = avAsset.nodeByName.get('RightHand');
        const rMid = avAsset.nodeByName.get('RightHandMiddle1');
        if (!rHand) return 0;

        const hm = rHand.worldMat;
        let gx = hm[12], gy = hm[13], gz = hm[14];
        if (rMid) {
            const km = rMid.worldMat;
            gx = hm[12] * 0.35 + km[12] * 0.65;
            gy = hm[13] * 0.35 + km[13] * 0.65 + 0.012;
            gz = hm[14] * 0.35 + km[14] * 0.65;
        }

        const scale = 1.15 * smoothstep01((animState.actionWeight - 0.18) / 0.22);
        if (scale <= 0.02) return 0;

        // Upright champagne flute with joyful 8° forward toast tilt (right-handed orthogonal basis!)
        const faceYaw = yaw + Math.PI;
        const fx = Math.sin(faceYaw), fz = Math.cos(faceYaw);
        const tilt = 0.14;
        const st = Math.sin(tilt), ct = Math.cos(tilt);
        const m = this._propModelMat;
        // Col 0 (Right): (fz, 0, -fx) * scale
        m[0] = fz * scale;      m[1] = 0;           m[2] = -fx * scale;      m[3] = 0;
        // Col 1 (Up): (fx*st, ct, fz*st) * scale
        m[4] = fx * st * scale; m[5] = ct * scale;  m[6] = fz * st * scale;  m[7] = 0;
        // Col 2 (Forward): (fx*ct, -st, fz*ct) * scale
        m[8] = fx * ct * scale; m[9] = -st * scale; m[10] = fz * ct * scale; m[11] = 0;
        m[12] = gx;             m[13] = gy;         m[14] = gz;              m[15] = 1;
        mat3FromMat4(this._propNormalMat, m);

        const gl = this.gl;
        gl.uniform1i(this.uniforms.u_isSkinned, 0);
        gl.uniformMatrix4fv(this.uniforms.u_model, false, m);
        gl.uniformMatrix3fv(this.uniforms.u_normalMat, false, this._propNormalMat);
        gl.uniform1i(this.uniforms.u_hasBaseTex, 0);
        gl.uniform1i(this.uniforms.u_hasEmissiveTex, 0);
        gl.uniform1i(this.uniforms.u_hasNormalTex, 0);
        gl.uniform1i(this.uniforms.u_hasMrTex, 0);
        gl.uniform1i(this.uniforms.u_isMirrorFloor, 0);
        gl.uniform1f(this.uniforms.u_emissiveScale, 1.0);

        let draws = 0;
        const blendPrims = [];
        const drawPropPrim = (prim, mat) => {
            gl.uniform4fv(this.uniforms.u_baseColorFactor, mat.baseColorFactor);
            gl.uniform3fv(this.uniforms.u_emissiveFactor, mat.emissiveFactor);
            gl.uniform1f(this.uniforms.u_metallic, mat.metallic);
            gl.uniform1f(this.uniforms.u_roughness, mat.roughness);
            gl.uniform1f(this.uniforms.u_normalScale, mat.normalScale);
            gl.uniform1f(this.uniforms.u_alphaCutoff, mat.alphaCutoff);
            gl.uniform1i(this.uniforms.u_alphaMode, mat.alphaMode);
            gl.bindVertexArray(prim.vao);
            if (prim.hasIndices) gl.drawElements(gl.TRIANGLES, prim.indexCount, prim.indexType, 0);
            else gl.drawArrays(gl.TRIANGLES, 0, prim.indexCount);
            draws++;
        };

        for (const node of prop.nodes) {
            if (node.meshIdx < 0) continue;
            const mesh = prop.meshes[node.meshIdx];
            if (!mesh) continue;
            for (const prim of mesh.primitives) {
                const mat = prop.materials[prim.materialIdx] || this.defaultMaterial;
                if (mat.alphaMode === 2) blendPrims.push({ prim, mat });
                else drawPropPrim(prim, mat);
            }
        }
        if (blendPrims.length > 0) {
            gl.enable(gl.BLEND);
            gl.blendFunc(gl.SRC_ALPHA, gl.ONE_MINUS_SRC_ALPHA);
            gl.depthMask(false);
            for (const item of blendPrims) drawPropPrim(item.prim, item.mat);
            gl.depthMask(true);
            gl.disable(gl.BLEND);
        }
        return draws;
    }

    _stepPeerInterpolation(dt) {
        const clampedDt = Math.max(0.001, Math.min(0.1, dt));
        const k = 1 - Math.exp(-10.0 * clampedDt);
        for (const p of this.peerLerpMap.values()) {
            const prevX = p.rx, prevZ = p.rz, prevYaw = p.ryaw;
            p.rx += (p.tx - p.rx) * k;
            p.ry += (p.ty - p.ry) * k;
            p.rz += (p.tz - p.rz) * k;
            const dYaw = wrapAngleDiff(p.tyaw, p.ryaw);
            p.ryaw += dYaw * k;

            const vx = (p.rx - prevX) / clampedDt;
            const vz = (p.rz - prevZ) / clampedDt;
            const measuredSpeed = Math.hypot(vx, vz);
            // Fall back smoothly to advertised anim speed if server update interval briefly plateaus
            const hintSpeed = p.anim === 'run' ? 4.4 : (p.anim === 'jog' ? 3.2 : (p.anim === 'walk' ? 1.55 : 0));
            const effSpeed = Math.max(measuredSpeed, hintSpeed * 0.78);
            const turnRate = wrapAngleDiff(p.ryaw, prevYaw) / clampedDt;

            if (!p.animState) p.animState = this._createAvatarAnimState(0);
            const avId = p.avatar_id || p.avatar_config?.avatar_id || 'gentleman_vest_navy';
            const gender = this._getAvatarGender(avId);
            const desiredAct = p.anim === 'sit' ? 'sit' : (p.anim === 'jump' ? 'jump' : (p.emote && AVATAR_EMOTE_CLIPS.has(p.emote) ? p.emote : null));
            this._stepAvatarAnimState(p.animState, gender, clampedDt, effSpeed, turnRate, desiredAct);
        }
    }

    _drawSkinnedHumanAvatar(rawAvatarId, animState, x, y, z, yaw, throttleDistant = false) {
        const gl = this.gl;
        const resolvedId = this._resolveAvatarId(rawAvatarId);
        const gender = this._getAvatarGender(resolvedId);

        let asset = this._ensureAvatarAsset(resolvedId);
        if (!asset) {
            // Người đứng gần được tải trước người ở xa.
            if (Math.hypot(x - this.camera.pos[0], z - this.camera.pos[2]) < 12) this.loadQueue.promote(resolvedId);
            const fallbackId = gender === 'f' ? 'lady_tweed_cream_maxi' : 'male_polo_black_cream';
            const fb = this.avatarAssetCache.get(fallbackId);
            if (fb && fb.status === 'ready') asset = fb;
            else return 0;
        }
        // Chưa có động tác đứng thì khoan hiện, nếu không sẽ thấy người dang tay hình chữ T.
        if (!this._ensureAvatarAnim(gender, 'idle')) return 0;

        this._evaluateAvatarPoseBlended(asset, gender, animState, x, y, z, yaw, throttleDistant);

        // Tay dang rộng nhất khoảng 0,9 m quanh người.
        const box = { min: [x - 0.9, y, z - 0.9], max: [x + 0.9, y + 2.2, z + 0.9] };
        const allowedError = visibleError(box, this._viewEye, this._viewPixelAngle);
        let draws = 0;
        const blendPrims = [];
        const useNormalMap = this.qualityTier !== 'Lite' && this.qualityTier !== 'low';
        const blinking = isBlinking(animState._uid, performance.now() / 1000);
        // Miệng chỉ cử động khi đang trò chuyện hoặc dẫn lễ, mạnh dần theo động tác.
        const speaks = (clip) => clip === 'talk' || clip === 'mc_host';
        const speech = Math.max(
            speaks(animState.activeAction) ? animState.actionWeight : 0,
            speaks(animState.upperBodyOverlay) ? animState.upperBodyWeight : 0,
        );
        gl.uniform1f(this.uniforms.u_mouth, speech * mouthOpening(animState._uid, performance.now() / 1000));

        let sentSkin = null; // cả bộ quần áo dùng chung một bộ xương nên chỉ gửi ma trận một lần
        const drawAvPrim = (node, skin, prim, mat) => {
            if (skin && prim.hasSkinAttrs) {
                gl.uniform1i(this.uniforms.u_isSkinned, 1);
                if (sentSkin !== skin) gl.uniformMatrix4fv(this.uniforms.u_jointMats, false, skin.jointMatrices);
                sentSkin = skin;
            } else {
                gl.uniform1i(this.uniforms.u_isSkinned, 0);
                gl.uniformMatrix4fv(this.uniforms.u_model, false, node.worldMat);
                gl.uniformMatrix3fv(this.uniforms.u_normalMat, false, node.normalMat);
            }
            gl.uniform4fv(this.uniforms.u_baseColorFactor, mat.baseColorFactor);
            gl.uniform3fv(this.uniforms.u_emissiveFactor, mat.emissiveFactor);
            gl.uniform1f(this.uniforms.u_metallic, mat.metallic);
            const effRough = (mat.name && mat.name.includes('_Hair')) ? Math.max(mat.roughness, 0.78) : mat.roughness;
            gl.uniform1f(this.uniforms.u_roughness, effRough);
            gl.uniform1f(this.uniforms.u_normalScale, mat.normalScale);
            gl.uniform1f(this.uniforms.u_alphaCutoff, mat.alphaCutoff);
            gl.uniform1i(this.uniforms.u_alphaMode, mat.alphaMode);
            gl.uniform1f(this.uniforms.u_emissiveScale, 1.0);
            gl.uniform1i(this.uniforms.u_isMirrorFloor, 0);

            if (mat.baseTex) {
                gl.activeTexture(gl.TEXTURE0);
                gl.bindTexture(gl.TEXTURE_2D, mat.baseTex);
                gl.uniform1i(this.uniforms.u_hasBaseTex, 1);
            } else {
                gl.uniform1i(this.uniforms.u_hasBaseTex, 0);
            }

            if (mat.emissiveTex) {
                gl.activeTexture(gl.TEXTURE1);
                gl.bindTexture(gl.TEXTURE_2D, mat.emissiveTex);
                gl.uniform1i(this.uniforms.u_hasEmissiveTex, 1);
            } else {
                gl.uniform1i(this.uniforms.u_hasEmissiveTex, 0);
            }

            if (mat.normalTex && useNormalMap) {
                gl.activeTexture(gl.TEXTURE2);
                gl.bindTexture(gl.TEXTURE_2D, mat.normalTex);
                gl.uniform1i(this.uniforms.u_hasNormalTex, 1);
            } else {
                gl.uniform1i(this.uniforms.u_hasNormalTex, 0);
            }

            if (mat.mrTex) {
                gl.activeTexture(gl.TEXTURE3);
                gl.bindTexture(gl.TEXTURE_2D, mat.mrTex);
                gl.uniform1i(this.uniforms.u_hasMrTex, 1);
            } else {
                gl.uniform1i(this.uniforms.u_hasMrTex, 0);
            }

            // Chớp mắt: trong khoảnh khắc nhắm, nhãn cầu mang ảnh mí mắt.
            if (blinking && (node.name === 'EyeLeft' || node.name === 'EyeRight')) {
                gl.activeTexture(gl.TEXTURE0);
                gl.bindTexture(gl.TEXTURE_2D, asset.closedEye);
                gl.uniform1i(this.uniforms.u_hasBaseTex, 1);
                gl.uniform1i(this.uniforms.u_hasMrTex, 0);
                gl.uniform1i(this.uniforms.u_hasNormalTex, 0);
                // Nhãn cầu có thể tự phát sáng cho long lanh; mí mắt thì không.
                gl.uniform1i(this.uniforms.u_hasEmissiveTex, 0);
                gl.uniform3f(this.uniforms.u_emissiveFactor, 0, 0, 0);
                // Nhãn cầu lồi đón sáng nhiều hơn da quanh hốc mắt nên hạ tông cho khớp.
                gl.uniform4f(this.uniforms.u_baseColorFactor, 0.55, 0.45, 0.42, 1);
                gl.uniform1f(this.uniforms.u_metallic, 0);
                gl.uniform1f(this.uniforms.u_roughness, 0.95);
            }

            gl.bindVertexArray(prim.vao);
            if (prim.levels) {
                const level = levelWithin(prim.levels, allowedError);
                gl.drawElements(gl.TRIANGLES, level.count, prim.indexType, level.offset);
            } else gl.drawArrays(gl.TRIANGLES, 0, prim.indexCount);
            draws++;
        };

        for (const node of asset.nodes) {
            if (node.meshIdx < 0) continue;
            const mesh = asset.meshes[node.meshIdx];
            if (!mesh) continue;
            const skin = node.skinIdx >= 0 ? asset.skins[node.skinIdx] : null;
            for (const prim of mesh.primitives) {
                const mat = asset.materials[prim.materialIdx] || this.defaultMaterial;
                if (mat.alphaMode === 2) {
                    blendPrims.push({ node, skin, prim, mat });
                } else {
                    drawAvPrim(node, skin, prim, mat);
                }
            }
        }

        // Render translucent bridal tulle veil / sheer overlays seamlessly with depth read & premultiplied-safe alpha blend
        if (blendPrims.length > 0) {
            gl.enable(gl.BLEND);
            gl.blendFuncSeparate(gl.SRC_ALPHA, gl.ONE_MINUS_SRC_ALPHA, gl.ONE, gl.ONE_MINUS_SRC_ALPHA);
            gl.depthMask(false);
            for (const item of blendPrims) {
                drawAvPrim(item.node, item.skin, item.prim, item.mat);
            }
            gl.depthMask(true);
            gl.disable(gl.BLEND);
        }

        gl.uniform1i(this.uniforms.u_isSkinned, 0);
        return draws;
    }

    _renderAvatarsShadowPass(forceShowLocalAvatar = false) {
        const gl = this.gl;
        // Chi tiết nhỏ hơn một phần tư ô của bản đồ bóng thì không để lại dấu vết trên bóng.
        const allowedError = SHADOW_SPAN / this.shadowSize / 4;
        const drawShadowFor = (rawAvatarId, animState, x, y, z, yaw) => {
            // Bóng ngả xa nhất khoảng 5,5 m: đứng ngoài khung hình hơn 7 m thì bóng cũng không lọt vào.
            // Ảnh photobooth nhìn từ máy ảnh khác nên không áp dụng.
            if (!forceShowLocalAvatar && !this._isActorInView({ x, y, z }, 7)) return;
            const resolvedId = this._resolveAvatarId(rawAvatarId);
            const asset = this.avatarAssetCache.get(resolvedId);
            const gender = this._getAvatarGender(resolvedId);
            if (asset?.status !== 'ready' || this.avatarAnimCache.get(`${gender}_idle`)?.status !== 'ready') return;

            this._evaluateAvatarPoseBlended(asset, gender, animState, x, y, z, yaw);
            let sentSkin = null;
            for (const node of asset.nodes) {
                if (node.meshIdx < 0) continue;
                const mesh = asset.meshes[node.meshIdx];
                if (!mesh) continue;
                const skin = node.skinIdx >= 0 ? asset.skins[node.skinIdx] : null;
                if (skin) {
                    gl.uniform1i(this.shadowUniforms.u_isSkinned, 1);
                    if (sentSkin !== skin) gl.uniformMatrix4fv(this.shadowUniforms.u_jointMats, false, skin.jointMatrices);
                    sentSkin = skin;
                } else {
                    gl.uniform1i(this.shadowUniforms.u_isSkinned, 0);
                    gl.uniformMatrix4fv(this.shadowUniforms.u_model, false, node.worldMat);
                }
                for (const prim of mesh.primitives) {
                    const mat = asset.materials[prim.materialIdx] || this.defaultMaterial;
                    if (mat.alphaMode === 2) continue;
                    gl.bindVertexArray(prim.vao);
                    if (prim.levels) {
                        const level = levelWithin(prim.levels, allowedError);
                        gl.drawElements(gl.TRIANGLES, level.count, prim.indexType, level.offset);
                    } else gl.drawArrays(gl.TRIANGLES, 0, prim.indexCount);
                }
            }
        };

        if ((this.cameraMode === 'tpv' || forceShowLocalAvatar) && !this.camera.freeFlyOverview) {
            const groundY = this._getGroundElevation(this.camera.pos[0], this.camera.pos[2]) + this.jumpOffsetY;
            drawShadowFor(
                this.localAvatarMeta.avatar_id,
                this.localAnimState,
                this.camera.pos[0],
                groundY,
                this.camera.pos[2],
                this.localAvatarYaw
            );
        }
        // Cast real-time 67-bone shadows for the live Haute-Couture Royal Couple + Song Thân 2 Họ + DJ + 4 Waiters + 4 Venue Service NPCs!
        if (this.royalCoupleNpcs) {
            for (const npc of this.royalCoupleNpcs) {
                if (npc.visible === false) continue;
                drawShadowFor(npc.avatarId, npc.animState, npc.x, npc.y, npc.z, npc.yaw);
            }
        }
        if (this.weddingParentNpcs) {
            for (const parent of this.weddingParentNpcs) {
                if (parent.visible === false) continue;
                drawShadowFor(parent.avatarId, parent.animState, parent.x, parent.y, parent.z, parent.yaw);
            }
        }
        if (this.djArtistNpc && this.djArtistNpc.visible) {
            const dj = this.djArtistNpc;
            drawShadowFor(dj.avatarId, dj.animState, dj.x, dj.y, dj.z, dj.yaw);
        }
        if (this.staffWaiterNpcs) {
            for (const w of this.staffWaiterNpcs) {
                if (w.visible === false) continue;
                drawShadowFor(w.avatarId, w.animState, w.x, w.y, w.z, w.yaw);
            }
        }
        if (this.venueServiceNpcs) {
            for (const svc of this.venueServiceNpcs) {
                if (svc.visible === false) continue;
                drawShadowFor(svc.avatarId, svc.animState, svc.x, svc.y, svc.z, svc.yaw);
            }
        }
        const maxPeerShadows = String(this.qualityTier || 'medium').toLowerCase() === 'ultra' ? 14 : 8;
        let shadowCount = 0;
        for (const p of this.peerLerpMap.values()) {
            if (shadowCount >= maxPeerShadows) break;
            if ((p.dist_m ?? 0) > 22.0) continue;
            const avId = p.avatar_id || p.avatar_config?.avatar_id || 'gentleman_vest_navy';
            if (p.animState) {
                drawShadowFor(avId, p.animState, p.rx, p.ry, p.rz, p.ryaw);
            }
            shadowCount++;
        }
    }

    _renderRemoteAvatarsAndLabels(viewProjMat, nowSec = 0, renderOpts = null) {
        const isPhotoCapture = Boolean(renderOpts?.isPhotoCapture);
        const cwRect = this._canvasClientW || this.canvas.clientWidth || 1280;
        const chRect = this._canvasClientH || this.canvas.clientHeight || 720;
        const projected = [];
        let extraDraws = 0;
        // Khuất sau tường thì không vẽ người, nhưng bảng tên vẫn hiện như trước.
        // Nhân vật chưa tải thì chỉ tải khi GPU xác nhận chỗ người đó đứng có lộ ra trong khung hình.
        const isHidden = (actor) => {
            if (isPhotoCapture) return false;
            if (this.occlusion.hides(actor)) return true;
            const id = this._resolveAvatarId(actor.avatarId);
            return !this.avatarAssetCache.has(id) && !this.occlusion.hasSeen(id, actor);
        };

        const projectHead = (wx, wy, wz) => {
            const cx = viewProjMat[0] * wx + viewProjMat[4] * wy + viewProjMat[8] * wz + viewProjMat[12];
            const cy = viewProjMat[1] * wx + viewProjMat[5] * wy + viewProjMat[9] * wz + viewProjMat[13];
            const cw = viewProjMat[3] * wx + viewProjMat[7] * wy + viewProjMat[11] * wz + viewProjMat[15];
            if (cw <= 0.15) return null;
            const nx = cx / cw, ny = cy / cw;
            if (nx < -1.1 || nx > 1.1 || ny < -1.1 || ny > 1.1) return null;
            return { x: (nx * 0.5 + 0.5) * cwRect, y: (0.5 - ny * 0.5) * chRect };
        };

        // Render local photorealistic 67-bone human avatar in TPV OR during a Photobooth DSLR Capture Frame (even if user is in FPV!)
        if ((this.cameraMode === 'tpv' || isPhotoCapture) && !this.camera.freeFlyOverview) {
            const groundY = this._getGroundElevation(this.camera.pos[0], this.camera.pos[2]) + this.jumpOffsetY;
            extraDraws += this._drawSkinnedHumanAvatar(
                this.localAvatarMeta.avatar_id || 'lady_tweed_cream_maxi',
                this.localAnimState,
                this.camera.pos[0],
                groundY,
                this.camera.pos[2],
                this.localAvatarYaw
            );
        }

        // Track ONLY the single closest in-range interactive NPC so overhead action pills stay ultra-clean & uncluttered!
        let bestInteractEntry = null;
        let bestInteractScore = Infinity;
        const considerInteractiveNpc = (entry, effectiveDist, triggerRadius, npcKind, actions) => {
            if (effectiveDist <= triggerRadius && effectiveDist < bestInteractScore) {
                bestInteractScore = effectiveDist;
                bestInteractEntry = { entry, npcKind, actions };
            }
        };

        // 1. Live 67-bone Haute-Couture Royal Bride & Groom + 3D Champagne Flutes
        if (this.royalCoupleNpcs) {
            const prof = this.weddingProfile || {};
            const brideTitle = `👰 Cô Dâu ${String(prof.bride_name || 'Cô Dâu').trim()}`;
            const groomTitle = `🤵 Chú Rể ${String(prof.groom_name || 'Chú Rể').trim()}`;
            // Nhẫn, rượu cần vị trí tay của cả hai nên hai người luôn được vẽ hoặc bỏ qua cùng nhau.
            const coupleInView = this.royalCoupleNpcs.some((npc) => npc.visible !== false && this._isActorInView(npc, 3));
            const coupleHidden = this.royalCoupleNpcs.every(isHidden);
            for (const npc of coupleInView ? this.royalCoupleNpcs : []) {
                if (npc.visible === false) continue;
                if (!coupleHidden) {
                    extraDraws += this._drawSkinnedHumanAvatar(
                        npc.avatarId, npc.animState, npc.x, npc.y, npc.z, npc.yaw
                    );
                    if (npc.holdingFlute || npc.animState.activeAction === 'cheers') {
                        extraDraws += this._drawHeldChampagneFlute(npc.avatarId, npc.animState, npc.yaw);
                    }
                    // Vẽ sau người thứ hai để đã có vị trí ngón tay của cả hai.
                    if (npc === this.royalCoupleNpcs[1]) {
                        extraDraws += drawCeremonyProps(this);
                    }
                }
                if (!isPhotoCapture) {
                    const dist = Math.hypot(this.camera.pos[0] - npc.x, this.camera.pos[2] - npc.z);
                    if (dist < 14.5) {
                        const scr = projectHead(npc.x, npc.y + (npc.role === 'groom' ? 2.02 : 1.94), npc.z);
                        if (scr) {
                            const entry = {
                                participant_uuid: npc.id,
                                display_name: npc.role === 'bride' ? brideTitle : groomTitle,
                                is_vip: true,
                                role: 'npc',
                                npc_kind: 'couple',
                                emote: npc.activeEmote || null,
                                dist_m: Number(dist.toFixed(1)),
                                screenX: scr.x,
                                screenY: scr.y,
                            };
                            projected.push(entry);
                            considerInteractiveNpc(entry, dist, 4.6, 'couple', [
                                { id: 'couple_bless', label: '💐 Chúc Phúc', primary: true },
                                { id: 'couple_story', label: '💑 Chuyện Tình' },
                                { id: 'open_wish', label: '💌 Lưu Bút' },
                            ]);
                        }
                    }
                }
            }
        }

        // 2. 4 Living Vietnamese Wedding Parents (Song Thân 2 Họ)
        if (this.weddingParentNpcs) {
            const prof = this.weddingProfile || {};
            const brideFam = this._parseParentNames(prof.bride_parents, 'Bố Cô Dâu', 'Mẹ Cô Dâu');
            const groomFam = this._parseParentNames(prof.groom_parents, 'Bố Chú Rể', 'Mẹ Chú Rể');
            const labelMap = {
                parent_bride_father: `💐 Bố Cô Dâu${brideFam.father !== 'Bố Cô Dâu' ? ' • ' + brideFam.father : ''}`,
                parent_bride_mother: `💐 Mẹ Cô Dâu${brideFam.mother !== 'Mẹ Cô Dâu' ? ' • ' + brideFam.mother : ''}`,
                parent_groom_father: `💐 Bố Chú Rể${groomFam.father !== 'Bố Chú Rể' ? ' • ' + groomFam.father : ''}`,
                parent_groom_mother: `💐 Mẹ Chú Rể${groomFam.mother !== 'Mẹ Chú Rể' ? ' • ' + groomFam.mother : ''}`,
            };
            for (const parent of this.weddingParentNpcs) {
                if (parent.visible === false || !this._isActorInView(parent)) continue;
                if (!isHidden(parent)) {
                    extraDraws += this._drawSkinnedHumanAvatar(
                        parent.avatarId, parent.animState, parent.x, parent.y, parent.z, parent.yaw
                    );
                    if (parent.holdingFlute || parent.animState.activeAction === 'cheers') {
                        extraDraws += this._drawHeldChampagneFlute(parent.avatarId, parent.animState, parent.yaw);
                    }
                }
                if (!isPhotoCapture) {
                    const dist = Math.hypot(this.camera.pos[0] - parent.x, this.camera.pos[2] - parent.z);
                    if (dist < 12.5) {
                        const scr = projectHead(parent.x, parent.y + (parent.parentKind === 'father' ? 1.98 : 1.88), parent.z);
                        if (scr) {
                            const entry = {
                                participant_uuid: parent.id,
                                display_name: labelMap[parent.id] || 'Song Thân',
                                is_vip: true,
                                role: 'npc',
                                npc_kind: 'parent',
                                emote: parent.activeEmote || null,
                                dist_m: Number(dist.toFixed(1)),
                                screenX: scr.x,
                                screenY: scr.y,
                            };
                            projected.push(entry);
                            considerInteractiveNpc(entry, dist, 4.2, 'parent', [
                                { id: 'parent_greet', label: '🙏 Chúc Sức Khỏe', primary: true },
                                { id: 'parent_thanks', label: '📜 Lời Cảm Ơn' },
                            ]);
                        }
                    }
                }
            }
        }

        // 3. Live 67-Bone Evening DJ Performer + Glowing 3D Neon DJ Booth
        if (this.djArtistNpc && this.djArtistNpc.visible && this._isActorInView(this.djArtistNpc, 3.5)) {
            const dj = this.djArtistNpc;
            extraDraws += this._drawSkinnedHumanAvatar(dj.avatarId, dj.animState, dj.x, dj.y, dj.z, dj.yaw);
            const booth = this._ensureDjBoothAsset();
            if (booth) {
                extraDraws += this._drawStaticWorldProp(booth, 0.0, 0.65, -9.88, Math.PI, 1.0);
            }
            if (!isPhotoCapture) {
                const dist = Math.hypot(this.camera.pos[0] - dj.x, this.camera.pos[2] - dj.z);
                if (dist < 16.0) {
                    const scr = projectHead(dj.x, dj.y + 2.02, dj.z);
                    if (scr) {
                        const entry = {
                            participant_uuid: dj.id,
                            display_name: '🎧 DJ Đêm Tiệc Cưới',
                            is_vip: true,
                            role: 'npc',
                            npc_kind: 'dj',
                            emote: 'dance',
                            dist_m: Number(dist.toFixed(1)),
                            screenX: scr.x,
                            screenY: scr.y,
                        };
                        projected.push(entry);
                        considerInteractiveNpc(entry, dist, 5.6, 'dj', [
                            { id: 'dj_open_deck', label: '🎧 Đổi Nhạc / Tua', primary: true },
                            { id: 'dj_random_dance', label: '💃 Nhảy Ngẫu Nhiên' },
                            { id: 'dj_fireworks', label: '🔥 Pháo Hoa' },
                            { id: 'dj_story', label: '📜 Giới Thiệu' },
                        ]);
                    }
                }
            }
        }

        // 4. 4 Living 67-Bone 5-Star Banquet Waiters patrolling clean aisles (only project nameplate when close!)
        if (this.staffWaiterNpcs) {
            for (const w of this.staffWaiterNpcs) {
                if (w.visible === false || !this._isActorInView(w)) continue;
                if (!isHidden(w)) {
                    extraDraws += this._drawSkinnedHumanAvatar(w.avatarId, w.animState, w.x, w.y, w.z, w.yaw);
                    if (w.holdingTray) {
                        extraDraws += this._drawHeldServingTray(w.avatarId, w.yaw);
                    }
                }
                if (!isPhotoCapture) {
                    const dist = Math.hypot(this.camera.pos[0] - w.x, this.camera.pos[2] - w.z);
                    if (dist < 5.2) {
                        const scr = projectHead(w.x, w.y + (w.gender === 'm' ? 1.96 : 1.86), w.z);
                        if (scr) {
                            const entry = {
                                participant_uuid: w.id,
                                display_name: '🍽️ Phục Vụ Tiệc 5 Sao',
                                is_vip: false,
                                role: 'npc',
                                npc_kind: 'waiter',
                                emote: null,
                                dist_m: Number(dist.toFixed(1)),
                                screenX: scr.x,
                                screenY: scr.y,
                            };
                            projected.push(entry);
                            considerInteractiveNpc(entry, dist, 3.8, 'waiter', [
                                { id: 'waiter_menu', label: '🍽️ Thực Đơn Tiệc', primary: true },
                                { id: 'open_tables', label: '🪑 Chọn Ghế' },
                            ]);
                        }
                    }
                }
            }
        }

        // 5. 4 Living 67-Bone Venue Service NPCs (Photographer + Receptionist + Gate Usher + Ceremony MC)
        if (this.venueServiceNpcs) {
            const flashActive = performance.now() < this._photographerFlashUntilMs;
            for (const svc of this.venueServiceNpcs) {
                if (svc.visible === false || !this._isActorInView(svc)) continue;
                // Hide the Photographer himself ONLY on the single frame captured FROM his DSLR lens!
                if (isPhotoCapture && svc.kind === 'photographer') continue;

                if (!isHidden(svc)) {
                    extraDraws += this._drawSkinnedHumanAvatar(svc.avatarId, svc.animState, svc.x, svc.y, svc.z, svc.yaw);
                    if (svc.kind === 'photographer') {
                        extraDraws += this._drawHeldDslrCamera(svc.avatarId, svc.yaw, flashActive ? 6.5 : 1.0);
                    } else if (svc.kind === 'mc') {
                        extraDraws += this._drawHeldWirelessMic(svc.avatarId, svc.yaw);
                    }
                }

                if (!isPhotoCapture) {
                    const dist = Math.hypot(this.camera.pos[0] - svc.x, this.camera.pos[2] - svc.z);
                    let effDist = dist;
                    if (svc.kind === 'photographer' && svc.poseZoneCenter) {
                        const dPose = Math.hypot(this.camera.pos[0] - svc.poseZoneCenter[0], this.camera.pos[2] - svc.poseZoneCenter[1]);
                        if (dPose <= (svc.poseZoneRadius || 3.6)) {
                            effDist = Math.min(effDist, Math.max(0.4, dPose * 0.65));
                        }
                    }
                    if (dist < 13.5) {
                        const scr = projectHead(svc.x, svc.y + (svc.headHeight || 1.94), svc.z);
                        if (scr) {
                            const entry = {
                                participant_uuid: svc.id,
                                display_name: svc.displayName,
                                is_vip: svc.kind === 'photographer' || svc.kind === 'mc',
                                role: 'npc',
                                npc_kind: svc.kind,
                                emote: null,
                                dist_m: Number(dist.toFixed(1)),
                                screenX: scr.x,
                                screenY: scr.y,
                            };
                            projected.push(entry);

                            if (svc.kind === 'photographer') {
                                considerInteractiveNpc(entry, effDist, svc.triggerDist || 5.8, 'photographer', [
                                    { id: 'photo_snap', label: '📸 Chụp Ảnh', primary: true },
                                    { id: 'photo_pose', label: '🧍 Vào Vị Trí' },
                                    { id: 'photo_story', label: '🖼️ Album & Mẹo' },
                                ]);
                            } else if (svc.kind === 'receptionist') {
                                considerInteractiveNpc(entry, effDist, svc.triggerDist || 4.5, 'receptionist', [
                                    { id: 'open_wish', label: '💌 Ký Lưu Bút', primary: true },
                                    { id: 'open_gifts', label: '🎁 Gửi Quà 3D' },
                                    { id: 'reception_story', label: '📖 Hướng Dẫn' },
                                ]);
                            } else if (svc.kind === 'usher') {
                                considerInteractiveNpc(entry, effDist, svc.triggerDist || 4.5, 'usher', [
                                    { id: 'find_seat', label: '🪑 Dẫn Về Bàn', primary: true },
                                    { id: 'open_tables', label: '🗺️ 16 Bàn' },
                                    { id: 'open_schedule', label: '📅 Lịch 72h' },
                                ]);
                            } else if (svc.kind === 'mc') {
                                considerInteractiveNpc(entry, effDist, svc.triggerDist || 5.4, 'mc', [
                                    { id: 'open_mc', label: '🎙️ Đăng Ký MC', primary: true },
                                    { id: 'mc_story', label: '📜 Kịch Bản Lễ' },
                                    { id: 'open_schedule', label: '📅 Lịch 72h' },
                                ]);
                            }
                        }
                    }
                }
            }
        }

        // Attach proximity action pills strictly to the single closest NPC so UI is always clean & uncluttered!
        if (bestInteractEntry && !isPhotoCapture) {
            bestInteractEntry.entry.actions = bestInteractEntry.actions;
        }

        const qLowerPeer = String(this.qualityTier || 'medium').toLowerCase();
        const distThrottleThreshSq = (qLowerPeer === 'ultra' || qLowerPeer === 'high') ? 676.0 : 361.0; // 26m / 19m
        for (const p of this.peerLerpMap.values()) {
            // Skip off-screen remote peers cleanly via 6-plane frustum culling (zero bone math, zero draw calls!)
            if (!this._isPointInFrustum(p.rx, p.ry + 0.95, p.rz, 1.45)) continue;
            const avId = p.avatar_id || p.avatar_config?.avatar_id || 'gentleman_vest_navy';
            if (!p.animState) p.animState = this._createAvatarAnimState(0);
            const pdx = p.rx - this.camera.pos[0];
            const pdz = p.rz - this.camera.pos[2];
            const throttleBone = !isPhotoCapture && (pdx * pdx + pdz * pdz) > distThrottleThreshSq;
            if (!isHidden({ avatarId: avId, x: p.rx, y: p.ry, z: p.rz })) {
                extraDraws += this._drawSkinnedHumanAvatar(
                    avId, p.animState, p.rx, p.ry, p.rz, p.ryaw, throttleBone
                );
            }
            if (!isPhotoCapture) {
                const scr = projectHead(p.rx, p.ry + 1.92, p.rz);
                if (scr) {
                    projected.push({
                        participant_uuid: p.participant_uuid,
                        display_name: p.display_name,
                        is_vip: Boolean(p.is_vip),
                        role: p.role || 'guest',
                        emote: p.emote || null,
                        dist_m: p.dist_m ?? 0,
                        screenX: scr.x,
                        screenY: scr.y,
                    });
                }
            }
        }
        if (!isPhotoCapture) {
            this.onRenderPeerLabels(projected, this.getPhotoboothFrameStatus(), this.getDjStageStatus());
        }
        return extraDraws;
    }

    getDjStageStatus() {
        const isDjMode = Boolean(this.choreoState?.dj_mode);
        const px = this.camera.pos[0];
        const pz = this.camera.pos[2];
        const elev = this._getGroundElevation(px, pz);
        const onStage = pz <= -3.62 && pz >= -11.45 && Math.abs(px) <= 6.75 && elev >= 0.15;
        const nearStage = !onStage && pz <= 1.2 && Math.abs(px) <= 9.1;
        return {
            djMode: isDjMode,
            onStage,
            nearStage,
            activeDance: (this.localAvatarMeta?.emote && (this.localAvatarMeta.emote === 'dance' || this.localAvatarMeta.emote.startsWith('dance_')))
                ? this.localAvatarMeta.emote
                : null,
        };
    }

    walkOntoDjStage() {
        // Place player onto an open front dance spot on the expanded Grand Stage (X ∈ [-3.4, +3.4], Z ∈ [-7.1, -8.2])
        const spots = [
            [0.0, -7.35], [-1.35, -7.45], [1.35, -7.45],
            [-2.55, -7.55], [2.55, -7.55], [-0.75, -8.10],
            [0.75, -8.10], [-2.10, -8.15], [2.10, -8.15],
        ];
        const idx = Math.floor(Math.random() * spots.length);
        let chosen = spots[idx];
        for (let k = 0; k < spots.length; k++) {
            const cand = spots[(idx + k) % spots.length];
            let busy = false;
            for (const p of this.peerLerpMap.values()) {
                if (Math.hypot(p.rx - cand[0], p.rz - cand[1]) < 0.85) { busy = true; break; }
            }
            if (!busy) { chosen = cand; break; }
        }
        const safe = this._resolveCollisions(chosen[0], chosen[1], true);
        this.seatedMode = false;
        this.camera.freeFlyOverview = false;
        this.playerVelX = 0;
        this.playerVelZ = 0;
        this.playerSpeed = 0;
        this.camera.pos[0] = safe.x;
        this.camera.pos[2] = safe.z;
        this.camera.pos[1] = this._getGroundElevation(safe.x, safe.z) + (this.colliders?.eyeHeight || 1.62);
        this.setCameraMode('tpv');
        // Face slightly toward audience & dance floor lights!
        this.localAvatarYaw = Math.PI;
        this.camera.yaw = Math.PI;
        this.camera.pitch = -0.06;
        this._detectActiveZone();
    }

    setExternalAudioActive(active) {
        this.externalAudioActive = Boolean(active);
        if (this.externalAudioActive && this.audioEl) {
            try { this.audioEl.pause(); } catch (_) {}
        }
    }

    applyTimelineLighting(preset) {
        const map = {
            dawn: 'DAWN_05H',
            morning: 'MORNING_08H',
            noon: 'NOON_12H',
            sunset: 'SUNSET_17H',
            night: 'NIGHT_20H',
        };
        const target = map[String(preset || '').toLowerCase()] || preset;
        if (target) this.setTimePreset(target);
    }

    getPlayerState() {
        let anim = 'idle';
        if (this.seatedMode) anim = 'sit';
        else if (this.jumpOffsetY > 0.05) anim = 'jump';
        else if (this.playerSpeed > 3.15) anim = 'run';
        else if (this.playerSpeed > 2.15) anim = 'jog';
        else if (this.playerSpeed > 0.14) anim = 'walk';

        const reportYaw = this.seatedMode
            ? (Number.isFinite(this.seatedBodyYaw) ? this.seatedBodyYaw : this.localAvatarYaw)
            : (this.cameraMode === 'tpv' ? this.localAvatarYaw : this.camera.yaw);
        const reportY = this.seatedMode
            ? this._getGroundElevation(this.camera.pos[0], this.camera.pos[2])
            : Math.max(0, this.camera.pos[1] - (this.colliders?.eyeHeight || 1.62));
        return {
            x: Number(this.camera.pos[0].toFixed(2)),
            y: Number(reportY.toFixed(2)),
            z: Number(this.camera.pos[2].toFixed(2)),
            yaw: Number(reportYaw.toFixed(3)),
            zone: this.activeZoneId || 'plaza_gate',
            anim,
            speed: Number(this.playerSpeed.toFixed(2)),
        };
    }

    setAudioEnabled(enabled) {
        const next = Boolean(enabled);
        if (this.externalAudioActive) {
            this.audioEnabled = next;
            if (this.audioEl) {
                try { this.audioEl.pause(); } catch (_) {}
            }
            this.onAudioChange(this.audioEnabled);
            return;
        }
        if (next && !this.audioEl) {
            try {
                const AudioCtx = window.AudioContext || window.webkitAudioContext;
                this.audioCtx = new AudioCtx();
                this.audioEl = new Audio(this.audioUrl);
                this.audioEl.loop = true;
                this.audioEl.crossOrigin = 'anonymous';
                const src = this.audioCtx.createMediaElementSource(this.audioEl);
                this.audioFilter = this.audioCtx.createBiquadFilter();
                this.audioFilter.type = 'lowpass';
                this.audioFilter.frequency.value = 2400;
                this.audioGain = this.audioCtx.createGain();
                this.audioGain.gain.value = 0.45;
                src.connect(this.audioFilter);
                this.audioFilter.connect(this.audioGain);
                this.audioGain.connect(this.audioCtx.destination);
            } catch (_) {
                this.audioEnabled = false;
                this.onAudioChange(false);
                return;
            }
        }
        this.audioEnabled = next;
        if (this.audioCtx && this.audioEl) {
            if (next) {
                this.audioCtx.resume?.();
                this.audioEl.play?.().catch(() => {});
            } else {
                this.audioEl.pause?.();
            }
        }
        this.onAudioChange(this.audioEnabled);
    }

    _updateSpatialAudio() {
        if (!this.audioEnabled || !this.audioFilter || !this.audioGain || !this.audioCtx) return;
        // Exact Euclidean distance to expanded Grand Stage + Catwalk apron (0m on stage -> ~34.4m at farthest allowed corner)
        const px = this.camera.pos[0];
        const pz = this.camera.pos[2];
        const dMain = Math.hypot(Math.max(-6.70 - px, 0, px - 6.70), Math.max(-11.45 - pz, 0, pz - (-6.65)));
        const dCatwalk = Math.hypot(Math.max(-1.72 - px, 0, px - 1.72), Math.max(-6.65 - pz, 0, pz - (-4.24)));
        const dist = Math.min(dMain, dCatwalk);
        const norm = Math.max(0, Math.min(1, dist / 34.4));
        const distGain = 0.08 + 0.92 * Math.pow(1.0 - norm, 1.65);
        const insideHall = pz < 13.5 && Math.abs(px) < 9.5;
        const targetFreq = insideHall ? 18500 : Math.max(1400, 6200 - dist * 135);
        const targetGain = distGain
            * this.audioDuckFactor
            * this.choreoDuckFactor;
        const t = this.audioCtx.currentTime;
        this.audioFilter.frequency.setTargetAtTime(targetFreq, t, 0.12);
        this.audioGain.gain.setTargetAtTime(targetGain, t, 0.12);
    }

    _playSparkleChime() {
        if (!this.audioEnabled || !this.audioCtx) return;
        try {
            const now = this.audioCtx.currentTime;
            [523.25, 659.25, 783.99, 1046.5].forEach((freq, i) => {
                const osc = this.audioCtx.createOscillator();
                const g = this.audioCtx.createGain();
                osc.type = 'triangle';
                osc.frequency.setValueAtTime(freq, now + i * 0.07);
                g.gain.setValueAtTime(0.001, now + i * 0.07);
                g.gain.exponentialRampToValueAtTime(0.09, now + i * 0.07 + 0.03);
                g.gain.exponentialRampToValueAtTime(0.0008, now + i * 0.07 + 0.55);
                osc.connect(g);
                g.connect(this.audioCtx.destination);
                osc.start(now + i * 0.07);
                osc.stop(now + i * 0.07 + 0.58);
            });
        } catch (_) {}
    }

    _pickInteractiveObject(clientX, clientY) {
        const rect = this.canvas.getBoundingClientRect();
        if (rect.width < 10 || rect.height < 10) return null;
        const ndcX = ((clientX - rect.left) / rect.width) * 2.0 - 1.0;
        const ndcY = 1.0 - ((clientY - rect.top) / rect.height) * 2.0;

        // Unproject far ray point using cached lastInvViewProj
        const m = this.lastInvViewProj;
        const fx = m[0] * ndcX + m[4] * ndcY + m[8] * 1.0 + m[12];
        const fy = m[1] * ndcX + m[5] * ndcY + m[9] * 1.0 + m[13];
        const fz = m[2] * ndcX + m[6] * ndcY + m[10] * 1.0 + m[14];
        const fw = m[3] * ndcX + m[7] * ndcY + m[11] * 1.0 + m[15] || 1.0;

        const ox = this.lastRenderCamPos[0], oy = this.lastRenderCamPos[1], oz = this.lastRenderCamPos[2];
        let dx = fx / fw - ox, dy = fy / fw - oy, dz = fz / fw - oz;
        const dLen = Math.hypot(dx, dy, dz) || 1.0;
        dx /= dLen; dy /= dLen; dz /= dLen;

        let best = null, bestT = 36.0;
        // 1. Prioritize clickable remote player avatars in AOI (2-sphere capsule covering head + torso)
        for (const p of this.peerLerpMap.values()) {
            for (const hOff of [1.45, 0.85]) {
                const cx = p.rx - ox, cy = (p.ry + hOff) - oy, cz = p.rz - oz;
                const proj = cx * dx + cy * dy + cz * dz;
                if (proj < 0.4 || proj > bestT) continue;
                const perp2 = (cx * cx + cy * cy + cz * cz) - proj * proj;
                if (perp2 <= 0.58 * 0.58) {
                    bestT = proj;
                    best = { id: `peer_${p.participant_uuid}`, type: 'peer', label: `${p.display_name} (${p.dist_m ?? 0}m)`, peer: p };
                }
            }
        }
        for (const hs of this.interactiveHotspots) {
            const cx = hs.pos[0] - ox, cy = hs.pos[1] - oy, cz = hs.pos[2] - oz;
            const proj = cx * dx + cy * dy + cz * dz;
            if (proj < 0.4 || proj > bestT) continue;
            const perp2 = (cx * cx + cy * cy + cz * cz) - proj * proj;
            if (perp2 <= hs.r * hs.r) {
                bestT = proj;
                best = hs;
            }
        }
        return best;
    }

    _applyBusinessPhaseVisibility() {
        // Honest Wedding Business Logic:
        // DAWN_05H -> Preparation (only staff/waiters; no couple/band/seated guests)
        // MORNING_08H -> Guest Arrival (Bride & Groom greet at Foyer Photobooth!)
        // NOON_12H / SUNSET_17H / NIGHT_20H -> Ceremony & Gala (Bride & Groom on Stage + Live Band + Banquet!)
        const isPrep = this.timePreset === 'DAWN_05H';
        const isArrival = this.timePreset === 'MORNING_08H';
        const isCeremony = !isPrep && !isArrival;

        const phaseTitles = {
            DAWN_05H: 'PREPARATION — 05:00 Chuẩn bị sảnh tiệc',
            MORNING_08H: 'GUEST_ARRIVAL — 08:00 Cô Dâu Chú Rể đón khách tại Tiền Sảnh',
            NOON_12H: 'CEREMONY — 12:00 Cử hành Lễ Tân Hôn trên Sân Khấu',
            SUNSET_17H: 'BANQUET — 17:00 Tiệc Hoàng Hôn Trung tâm Thành phố',
            NIGHT_20H: 'GALA — 20:00 Dạ Tiệc Đêm Rực Rỡ Thành Phố',
        };
        this.metrics.businessPhase = phaseTitles[this.timePreset] || phaseTitles.NIGHT_20H;

        const cs = this.choreoState || {};
        const sparksOn = this.liveStreamActive
            || Boolean(cs.dj_mode)
            || cs.stage_mode === 'procession'
            || this.timePreset === 'NIGHT_20H'
            || this.timePreset === 'SUNSET_17H';
        for (const n of this.nodes) {
            // Permanently hide ALL old low-detail static baked mannequins (100% replaced by live 67-bone animated actors!)
            if (n.name.startsWith('NPC_Ceremony_Bride') || n.name.startsWith('NPC_Ceremony_Groom')
                || n.name.startsWith('NPC_Arrival_Bride') || n.name.startsWith('NPC_Arrival_Groom')
                || n.name.startsWith('NPC_Always_Waiter_L') || n.name.startsWith('NPC_Always_Waiter_R')
                || n.name.startsWith('NPC_Always_Photographer')
                || n.name.startsWith('NPC_Always_Receptionist_QR')
                || n.name.startsWith('NPC_Always_Usher_Gate')
                || n.name.startsWith('NPC_Ceremony_MC')) {
                n.phaseHidden = true;
            } else if (n.name.startsWith('NPC_Ceremony_')) {
                n.phaseHidden = !isCeremony || !cs.couple_visible || Boolean(cs.dj_mode);
            } else if (n.name.startsWith('NPC_Arrival_')) {
                n.phaseHidden = !isArrival;
            } else if (n.name.startsWith('Stage_SparkPlume_')) {
                n.phaseHidden = !sparksOn;
            } else {
                n.phaseHidden = false;
            }
        }
    }

    _buildSkins(gltf, binBuffer) {
        this.skins = (gltf.skins || []).map((skinDef) => {
            const joints = skinDef.joints || [];
            const ibmAcc = skinDef.inverseBindMatrices !== undefined
                ? this._getAccessorData(gltf, binBuffer, skinDef.inverseBindMatrices).array.slice()
                : null;
            return {
                joints: joints.slice(0, Math.min(joints.length, 72)),
                inverseBindMatrices: ibmAcc,
                jointMatrices: new Float32Array(72 * 16),
            };
        });
    }

    _updateSkins() {
        const tmpMat = new Float32Array(16);
        for (const skin of this.skins) {
            for (let j = 0; j < skin.joints.length; j++) {
                const jointNode = this.nodes[skin.joints[j]];
                if (!jointNode) continue;
                if (skin.inverseBindMatrices) {
                    const ibm = skin.inverseBindMatrices.subarray(j * 16, j * 16 + 16);
                    mat4Multiply(tmpMat, jointNode.worldMat, ibm);
                    skin.jointMatrices.set(tmpMat, j * 16);
                } else {
                    skin.jointMatrices.set(jointNode.worldMat, j * 16);
                }
            }
        }
    }

    _buildAnimations(gltf, binBuffer) {
        this.animations = (gltf.animations || []).map((anim) => {
            const samplers = (anim.samplers || []).map((s) => ({
                input: this._getAccessorData(gltf, binBuffer, s.input).array,
                output: this._getAccessorData(gltf, binBuffer, s.output).array,
            }));
            const channels = (anim.channels || []).map((ch) => ({
                sampler: samplers[ch.sampler],
                targetNode: ch.target.node,
                path: ch.target.path,
            }));
            return { name: anim.name || 'Anim', channels };
        });
    }

    _evaluateAnimations(timeSec) {
        if (!this.animations.length) return;
        for (const anim of this.animations) {
            const firstTimes = anim.channels[0]?.sampler?.input;
            const clipDur = (firstTimes && firstTimes.length) ? Math.max(0.1, firstTimes[firstTimes.length - 1]) : 3.0;
            const loopT = timeSec % clipDur;
            for (const ch of anim.channels) {
                const node = this.nodes[ch.targetNode];
                if (!node || node.hidden || node.phaseHidden || !ch.sampler) continue;
                const times = ch.sampler.input;
                const vals = ch.sampler.output;
                if (!times.length) continue;
                let idx = 0;
                while (idx < times.length - 2 && loopT > times[idx + 1]) idx++;
                const nextIdx = Math.min(idx + 1, times.length - 1);
                const t0 = times[idx], t1 = times[nextIdx];
                const alpha = t1 > t0 ? Math.max(0, Math.min(1, (loopT - t0) / (t1 - t0))) : 0;
                if (ch.path === 'rotation') {
                    const o0 = idx * 4, o1 = nextIdx * 4;
                    const dot = vals[o0] * vals[o1] + vals[o0 + 1] * vals[o1 + 1] + vals[o0 + 2] * vals[o1 + 2] + vals[o0 + 3] * vals[o1 + 3];
                    const sign = dot < 0 ? -1 : 1;
                    for (let k = 0; k < 4; k++) {
                        node.rotation[k] = vals[o0 + k] * (1 - alpha) + (vals[o1 + k] * sign) * alpha;
                    }
                    const len = Math.hypot(node.rotation[0], node.rotation[1], node.rotation[2], node.rotation[3]) || 1;
                    for (let k = 0; k < 4; k++) node.rotation[k] /= len;
                } else if (ch.path === 'translation') {
                    const o0 = idx * 3, o1 = nextIdx * 3;
                    for (let k = 0; k < 3; k++) node.translation[k] = vals[o0 + k] * (1 - alpha) + vals[o1 + k] * alpha;
                }
            }
        }
    }

    _updateWorldMatrices(forceAll = false) {
        const visit = (nodeIdx, parentWorld, ancestorMoved) => {
            const node = this.nodes[nodeIdx];
            if (!node) return;
            const mustUpdate = forceAll || ancestorMoved || node.isDynamic;
            if (mustUpdate) {
                if (node.matrix) node.localMat.set(node.matrix);
                else mat4FromTRS(node.localMat, node.translation, node.rotation, node.scale);
                if (parentWorld) mat4Multiply(node.worldMat, parentWorld, node.localMat);
                else node.worldMat.set(node.localMat);
                if (node.meshIdx >= 0) {
                    mat3FromMat4(node.normalMat, node.worldMat);
                }
            }
            for (const childIdx of node.children) {
                if (forceAll || mustUpdate || this.nodes[childIdx]?.hasDynamicSubtree) {
                    visit(childIdx, node.worldMat, mustUpdate);
                }
            }
        };
        const roots = forceAll ? this.rootNodeIndices : this.dynamicRootIndices;
        for (const rIdx of roots) visit(rIdx, null, forceAll);
    }

    setQualityTier(tier) {
        const normalized = String(tier || 'medium');
        this.qualityTier = normalized;
        this.metrics.qualityTier = normalized;
        const lower = normalized.toLowerCase();
        if (lower === 'ultra') {
            this.dprCap = Math.min(window.devicePixelRatio || 1, 2.0);
            this._ensureShadowResolution(2048);
        } else if (lower === 'high') {
            this.dprCap = Math.min(window.devicePixelRatio || 1, 1.5);
            this._ensureShadowResolution(1536);
        } else if (lower === 'medium' || lower === 'balanced') {
            this.dprCap = Math.min(window.devicePixelRatio || 1, 1.15);
            this._ensureShadowResolution(1024);
        } else {
            this.dprCap = 0.85;
        }
        this._shadowDirty = true;
        this._lastReflFrameId = -999;
        this.resize();
    }

    /** Cho phép tự hạ độ phân giải khung 3D khi GPU không kịp. Khách tự chọn mức thì giữ đúng mức đó. */
    setAdaptiveResolution(enabled) {
        this.adaptive = enabled ? new AdaptiveResolution() : null;
        this.resize();
    }

    setTimePreset(preset) {
        this.timePreset = preset;
        this.metrics.timePreset = preset;
        this._shadowDirty = true;
        this._applyBusinessPhaseVisibility();
    }

    setLiveStreamActive(active) {
        this.liveStreamActive = Boolean(active);
        this.metrics.liveStreamActive = this.liveStreamActive;
        this._applyBusinessPhaseVisibility();
    }

    setCinematicTour(active) {
        this.cinematicTourActive = Boolean(active);
        if (this.cinematicTourActive) {
            this.tourTimeSec = 0;
            this.camera.freeFlyOverview = true;
        }
        this.onTourChange(this.cinematicTourActive);
    }

    _stepCinematicTour(dt) {
        if (!this.cinematicTourActive) return;
        this.tourTimeSec += dt;
        const wps = [
            { pos: [-16.5, 18.5, 42.0], yaw: -0.38, pitch: -0.32 }, // Downtown Aerial Panorama
            { pos: [-5.2,  2.4,  34.8], yaw: -0.24, pitch: -0.02 }, // Boulevard Bridal Maybach & Royal Arch
            { pos: [0.0,   1.85, 25.0], yaw: 0.0,   pitch: 0.04  }, // Royal Plaza Front Entrance
            { pos: [-0.8,  1.72, 18.8], yaw: 0.16,  pitch: 0.03  }, // Sheltered Foyer & 24K Dragon-Phoenix Gate
            { pos: [0.0,   1.72, 9.2],  yaw: 0.0,   pitch: 0.05  }, // Grand Mirror Runway & Crystal Rain Dome
            { pos: [0.0,   1.68, -2.2], yaw: 0.0,   pitch: 0.04  }, // Ceremony Stage & Cold Spark Fountains
            { pos: [14.5,  17.5, 40.0], yaw: 0.36,  pitch: -0.32 }, // Return East City Skyline
        ];
        const segDur = 5.2;
        const totalDur = segDur * wps.length;
        const tLoop = this.tourTimeSec % totalDur;
        const idx = Math.floor(tLoop / segDur);
        const nxt = (idx + 1) % wps.length;
        const u = (tLoop - idx * segDur) / segDur;
        const s = u * u * (3.0 - 2.0 * u);
        const a = wps[idx], b = wps[nxt];
        this.camera.pos[0] = a.pos[0] + (b.pos[0] - a.pos[0]) * s;
        this.camera.pos[1] = a.pos[1] + (b.pos[1] - a.pos[1]) * s;
        this.camera.pos[2] = a.pos[2] + (b.pos[2] - a.pos[2]) * s;
        let dyaw = b.yaw - a.yaw;
        while (dyaw > Math.PI) dyaw -= Math.PI * 2;
        while (dyaw < -Math.PI) dyaw += Math.PI * 2;
        this.camera.yaw = a.yaw + dyaw * s;
        this.camera.pitch = a.pitch + (b.pitch - a.pitch) * s;
        this._detectActiveZone();
    }

    goToPresetCamera(presetId) {
        const presets = {
            city_plaza: { pos: [0.0, 1.68, 25.4], yaw: 0.0, pitch: 0.02, overview: false },
            foyer_entrance: { pos: [0.0, 1.78, 21.8], yaw: 0.0, pitch: 0.03, overview: false },
            reception_table: { pos: [-1.4, 1.64, 19.6], yaw: 0.78, pitch: -0.02, overview: false },
            photobooth_nt: { pos: [1.4, 1.64, 19.6], yaw: -0.78, pitch: -0.02, overview: false },
            central_aisle: { pos: [0.0, 1.62, 9.5], yaw: 0.0, pitch: 0.02, overview: false },
            banquet_table: { pos: [-1.15, 1.48, 8.6], yaw: 0.62, pitch: -0.14, overview: false },
            ceremony_stage: { pos: [0.0, 1.64, -2.0], yaw: 0.0, pitch: 0.03, overview: false },
            overview_city: { pos: [-20.5, 20.5, 44.5], yaw: -0.44, pitch: -0.25, overview: true },
        };
        const p = presets[presetId] || presets.foyer_entrance;
        this.camera.pos = [...p.pos];
        this.camera.yaw = p.yaw;
        this.localAvatarYaw = p.yaw;
        this.camera.pitch = p.pitch;
        this.camera.freeFlyOverview = Boolean(p.overview);
        this.seatedMode = false;
        this.playerVelX = 0;
        this.playerVelZ = 0;
        this.playerSpeed = 0;
        this.localTurnRate = 0;
        if (this.cinematicTourActive) this.setCinematicTour(false);
        this._detectActiveZone();
        this.onCameraPreset(presetId);
    }

    resize() {
        const rect = this.canvas.getBoundingClientRect();
        this._canvasClientW = rect.width;
        this._canvasClientH = rect.height;
        const density = this.dprCap * (this.adaptive?.scale ?? 1);
        const w = Math.max(300, Math.round(rect.width * density));
        const h = Math.max(200, Math.round(rect.height * density));
        if (this.canvas.width !== w || this.canvas.height !== h) {
            this.canvas.width = w;
            this.canvas.height = h;
        }
        this._resizePostTargets(this.canvas.width, this.canvas.height);
        this._lastReflFrameId = -999;
        this.gl.viewport(0, 0, this.canvas.width, this.canvas.height);
    }

    _bindInputs() {
        const { signal } = this._listeners;
        window.addEventListener('resize', () => this.resize(), { signal });
        window.addEventListener('keydown', (e) => {
            if (['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName)) return;
            if (!e.repeat && (e.code === 'KeyW' || e.code === 'ArrowUp')) {
                const nowMs = performance.now();
                if (nowMs - this.lastForwardTapMs < 320) {
                    this.doubleTapSprintActive = true;
                }
                this.lastForwardTapMs = nowMs;
            }
            this.keys.add(e.code);
        }, { signal });
        window.addEventListener('keyup', (e) => {
            this.keys.delete(e.code);
            if ((e.code === 'KeyW' || e.code === 'ArrowUp') && !this.keys.has('KeyW') && !this.keys.has('ArrowUp')) {
                this.doubleTapSprintActive = false;
            }
        }, { signal });

        let dragging = false, downX = 0, downY = 0, lastX = 0, lastY = 0;
        this.canvas.addEventListener('pointerdown', (e) => {
            if (this.cinematicTourActive) this.setCinematicTour(false);
            dragging = true;
            downX = lastX = e.clientX;
            downY = lastY = e.clientY;
            this.canvas.setPointerCapture?.(e.pointerId);
        }, { signal });
        this.canvas.addEventListener('pointermove', (e) => {
            if (!dragging) {
                const hovered = this._pickInteractiveObject(e.clientX, e.clientY);
                this.canvas.style.cursor = hovered ? 'pointer' : 'grab';
                this.onHoverHotspot(hovered);
                return;
            }
            const dx = e.clientX - lastX;
            const dy = e.clientY - lastY;
            lastX = e.clientX;
            lastY = e.clientY;
            this.camera.yaw -= dx * 0.0042;
            this.camera.pitch = Math.max(-0.72, Math.min(0.68, this.camera.pitch - dy * 0.0035));
        }, { signal });
        this.canvas.addEventListener('pointerup', (e) => {
            const moved = Math.hypot(e.clientX - downX, e.clientY - downY);
            dragging = false;
            if (moved < 6) {
                const picked = this._pickInteractiveObject(e.clientX, e.clientY);
                if (picked) this.onSelectHotspot(picked);
            }
        }, { signal });
        this.canvas.addEventListener('pointercancel', () => { dragging = false; }, { signal });
    }

    /** Dừng vòng lặp và gỡ mọi sự kiện để trình xem khác dùng lại được khung vẽ này. */
    destroy() {
        this.destroyed = true;
        this._listeners.abort();
    }

    /** Tiếp tục đúng chỗ khách đang đứng, đang ngồi, đang nghe từ trình xem cũ. */
    adoptState(previous) {
        for (const key of [
            'camera', 'cameraMode', 'localAvatarYaw', 'localAvatarMeta', 'seatedMode', 'seatedBodyYaw',
            'audioCtx', 'audioEl', 'audioGain', 'audioFilter', 'audioEnabled', 'externalAudioActive',
            'liveStreamActive', 'liveVideoEl', 'liveFrameImage', 'liveTitle',
        ]) {
            this[key] = previous[key];
        }
    }

    // ==================== EXACT 2D SPATIAL COLLISION & BOUNDARY ENFORCEMENT ====================
    _resolveCollisions(nx, nz, includeCharacters = true) {
        const col = this.colliders;
        if (!col) {
            return { x: Math.max(-13.2, Math.min(13.2, nx)), z: Math.max(-11.2, Math.min(28.0, nz)), hitLabel: null };
        }
        const r = col.playerRadius || 0.34;
        let x = nx, z = nz;
        let hitLabel = null;
        const myGroundY = this._getGroundElevation(x, z);

        // Build dynamic character & prop colliders list once per resolution pass (only when moving player, skipped for orbit camera!)
        const dynCircles = [];
        let djBox = null;
        if (includeCharacters && !this.seatedMode && !this.camera.freeFlyOverview) {
            const pushChar = (cx, cy, cz, cr, label) => {
                if (Math.abs((cy || 0) - myGroundY) > 0.55) return;
                dynCircles.push({ x: cx, z: cz, r: cr, label });
            };
            // Remote live players (prevents ever walking inside another guest!)
            if (this.peerLerpMap) {
                for (const p of this.peerLerpMap.values()) {
                    if (p.anim === 'sit') continue;
                    pushChar(p.rx, p.ry || 0, p.rz, 0.34, null);
                }
            }
            // Royal Couple (give Bride wider skirt clearance!)
            if (this.royalCoupleNpcs) {
                for (const npc of this.royalCoupleNpcs) {
                    if (npc.visible === false) continue;
                    pushChar(npc.x, npc.y, npc.z, npc.role === 'bride' ? 0.44 : 0.34, null);
                }
            }
            // 4 Wedding Parents (Song Thân 2 Họ)
            if (this.weddingParentNpcs) {
                for (const parent of this.weddingParentNpcs) {
                    if (parent.visible === false) continue;
                    pushChar(parent.x, parent.y, parent.z, 0.34, null);
                }
            }
            // Evening DJ Artist + 3D Neon DJ Booth Console
            if (this.djArtistNpc && this.djArtistNpc.visible) {
                pushChar(this.djArtistNpc.x, this.djArtistNpc.y, this.djArtistNpc.z, 0.36, null);
                if (myGroundY > 0.35) {
                    djBox = { minX: -0.92, maxX: 0.92, minZ: -10.30, maxZ: -9.46, label: 'Bàn DJ Đêm Tiệc' };
                }
            }
            // 4 Living 5-Star Banquet Waiters
            if (this.staffWaiterNpcs) {
                for (const w of this.staffWaiterNpcs) {
                    if (w.visible === false) continue;
                    pushChar(w.x, w.y, w.z, 0.32, null);
                }
            }
            // 4 Living Venue Service NPCs (Photographer, Receptionist, Usher, MC)
            if (this.venueServiceNpcs) {
                for (const svc of this.venueServiceNpcs) {
                    if (svc.visible === false) continue;
                    pushChar(svc.x, svc.y, svc.z, 0.35, null);
                }
            }
        }

        const resolveBox = (box) => {
            const closestX = Math.max(box.minX, Math.min(x, box.maxX));
            const closestZ = Math.max(box.minZ, Math.min(z, box.maxZ));
            const dx = x - closestX;
            const dz = z - closestZ;
            const d2 = dx * dx + dz * dz;
            if (d2 < r * r) {
                const dist = Math.sqrt(d2);
                if (dist > 1e-5) {
                    const push = r - dist;
                    x += (dx / dist) * push;
                    z += (dz / dist) * push;
                } else {
                    const dl = Math.abs(x - box.minX), dr = Math.abs(box.maxX - x);
                    const dt = Math.abs(z - box.minZ), db = Math.abs(box.maxZ - z);
                    const m = Math.min(dl, dr, dt, db);
                    if (m === dl) x = box.minX - r;
                    else if (m === dr) x = box.maxX + r;
                    else if (m === dt) z = box.minZ - r;
                    else z = box.maxZ + r;
                }
                if (!hitLabel && box.label) hitLabel = box.label;
            }
        };

        const resolveCircle = (cir) => {
            const dx = x - cir.x;
            const dz = z - cir.z;
            const minD = r + cir.r;
            const d2 = dx * dx + dz * dz;
            if (d2 < minD * minD) {
                const dist = Math.sqrt(d2);
                if (dist > 1e-4) {
                    const push = minD - dist;
                    x += (dx / dist) * push;
                    z += (dz / dist) * push;
                } else {
                    // Deterministic smooth side eject if two people spawn on identical coordinates
                    const ang = ((this._renderFrameId % 2) === 0) ? 0.35 : -2.75;
                    x = cir.x + Math.cos(ang) * minD;
                    z = cir.z + Math.sin(ang) * minD;
                }
                if (!hitLabel && cir.label) hitLabel = cir.label;
            }
        };

        // 2 iterations: resolve dynamic characters FIRST, then solid walls/tables so characters can NEVER push player outside walls!
        for (let iter = 0; iter < 2; iter++) {
            for (const cir of dynCircles) resolveCircle(cir);
            if (djBox) resolveBox(djBox);
            for (const box of (col.aabbs || [])) resolveBox(box);
            for (const cir of (col.circles || [])) resolveCircle(cir);

            // Hard Wedding Plaza Perimeter Fence Boundary (always clamped last!)
            const per = col.perimeter;
            if (x < per.minX) { x = per.minX; hitLabel = 'Ranh giới Hàng rào Tây khuôn viên tiệc cưới'; }
            if (x > per.maxX) { x = per.maxX; hitLabel = 'Ranh giới Hàng rào Đông khuôn viên tiệc cưới'; }
            if (z < per.minZ) { z = per.minZ; hitLabel = 'Ranh giới Phông hậu Sân khấu'; }
            if (z > per.maxZ) { z = per.maxZ; hitLabel = 'Ranh giới Cổng Quảng trường (giáp Đại lộ Thành phố)'; }
        }
        return { x, z, hitLabel };
    }

    _getGroundElevation(x, z) {
        const col = this.colliders;
        if (!col || !col.elevations) return 0.0;
        let maxH = 0.0;
        for (const el of col.elevations) {
            if (x >= el.minX && x <= el.maxX && z >= el.minZ && z <= el.maxZ) {
                if (el.height > maxH) maxH = el.height;
            }
        }
        return maxH;
    }

    _detectActiveZone() {
        const col = this.colliders;
        if (!col || !col.zones) return;
        const px = this.camera.pos[0], pz = this.camera.pos[2];
        let best = null, bestDist = Infinity;
        for (const z of col.zones) {
            const d = Math.hypot(px - z.x, pz - z.z);
            if (d <= z.r && d < bestDist) {
                bestDist = d;
                best = z;
            }
        }
        const nextId = best ? best.id : 'plaza_free';
        const nextLabel = best ? best.label : 'Khuôn viên Quảng trường Đám cưới';
        this.metrics.zoneLabel = nextLabel;
        if (nextId !== this.activeZoneId) {
            this.activeZoneId = nextId;
            this.onZoneChange({ id: nextId, label: nextLabel });
        }
    }

    _stepMovement(dt) {
        const clampedDt = Math.max(0.0005, Math.min(0.08, dt));
        let fwd = this.moveInput.forward;
        let right = this.moveInput.right;
        if (this.keys.has('KeyW') || this.keys.has('ArrowUp')) fwd += 1;
        if (this.keys.has('KeyS') || this.keys.has('ArrowDown')) fwd -= 1;
        if (this.keys.has('KeyD') || this.keys.has('ArrowRight')) right += 1;
        if (this.keys.has('KeyA') || this.keys.has('ArrowLeft')) right -= 1;

        if (this.keys.has('Space') && !this.seatedMode && this.jumpOffsetY <= 0.01) {
            this.jump();
        }

        // Update smooth physical jump arc
        if (this.jumpOffsetY > 0 || this.verticalVel > 0) {
            this.jumpOffsetY += this.verticalVel * clampedDt;
            this.verticalVel -= 14.2 * clampedDt;
            if (this.jumpOffsetY <= 0) {
                this.jumpOffsetY = 0;
                this.verticalVel = 0;
            }
        }

        const rawMag = Math.hypot(fwd, right);
        const isInputMoving = rawMag > 0.02;
        const inputMag = Math.min(1.0, rawMag);
        if (rawMag > 1) {
            fwd /= rawMag;
            right /= rawMag;
        }

        if (isInputMoving) {
            this.seatedMode = false;
            // Starting to walk or run smoothly cancels any standing emote/dance so legs & arms flow naturally
            if (this.localAvatarMeta?.emote) {
                const prevEmote = this.localAvatarMeta.emote;
                this.localAvatarMeta.emote = null;
                if (prevEmote === 'dance' || String(prevEmote).startsWith('dance_')) {
                    this.onLocalDanceStopped(prevEmote);
                }
            }
            if (this.cinematicTourActive) this.setCinematicTour(false);
            if (this.camera.freeFlyOverview) {
                this.goToPresetCamera('city_plaza');
                return;
            }
        }

        const isSprint = this.sprintActive
            || this.doubleTapSprintActive
            || this.keys.has('ShiftLeft')
            || this.keys.has('ShiftRight');

        // Exact biomechanical target velocity: natural wedding stroll (1.60 m/s) -> graceful athletic run (3.85 m/s)
        const maxSpeed = isSprint ? 3.85 : 1.60;
        const sinY = Math.sin(this.camera.yaw);
        const cosY = Math.cos(this.camera.yaw);
        const desiredVx = isInputMoving ? (-sinY * fwd + cosY * right) * (maxSpeed * inputMag) : 0;
        const desiredVz = isInputMoving ? (-cosY * fwd - sinY * right) * (maxSpeed * inputMag) : 0;

        // Grounded human acceleration & braking inertia (smooth start, walk->jog->run ramp, soft stop!)
        const accelRate = isInputMoving ? (isSprint ? 6.8 : 9.2) : 13.5;
        const blendV = 1 - Math.exp(-accelRate * clampedDt);
        this.playerVelX += (desiredVx - this.playerVelX) * blendV;
        this.playerVelZ += (desiredVz - this.playerVelZ) * blendV;
        if (!isInputMoving && Math.hypot(this.playerVelX, this.playerVelZ) < 0.03) {
            this.playerVelX = 0;
            this.playerVelZ = 0;
        }

        const stepX = this.playerVelX * clampedDt;
        const stepZ = this.playerVelZ * clampedDt;
        const prevX = this.camera.pos[0];
        const prevZ = this.camera.pos[2];

        if (Math.abs(stepX) > 1e-5 || Math.abs(stepZ) > 1e-5) {
            const resolved = this._resolveCollisions(prevX + stepX, prevZ + stepZ, true);
            this.camera.pos[0] = resolved.x;
            this.camera.pos[2] = resolved.z;

            // Measure TRUE post-collision world speed (prevents walking-in-place foot-slide against walls!)
            const actualDx = resolved.x - prevX;
            const actualDz = resolved.z - prevZ;
            this.playerSpeed = Math.hypot(actualDx, actualDz) / clampedDt;
            if (this.playerSpeed < 0.12 && isInputMoving) {
                this.playerVelX *= 0.65;
                this.playerVelZ *= 0.65;
            }

            if (resolved.hitLabel) {
                const nowMs = performance.now();
                if (nowMs - this.lastBoundaryToastAt > 1800) {
                    this.lastBoundaryToastAt = nowMs;
                    this.onBoundaryHit(resolved.hitLabel);
                }
            }
            this._detectActiveZone();
        } else {
            this.playerSpeed = 0;
            // Even when standing idle, gently separate if another guest spawns or an autonomous NPC walks right into us!
            if (!this.seatedMode && !this.camera.freeFlyOverview) {
                const sep = this._resolveCollisions(prevX, prevZ, true);
                const sdx = sep.x - prevX;
                const sdz = sep.z - prevZ;
                if (sdx * sdx + sdz * sdz > 1e-5) {
                    const smoothK = Math.min(1.0, clampedDt * 14.0);
                    this.camera.pos[0] = prevX + sdx * smoothK;
                    this.camera.pos[2] = prevZ + sdz * smoothK;
                }
            }
        }

        // True 3rd-person directional body turning (while seated, lock torso cleanly facing table so turning camera never twists body backward!)
        if (this.seatedMode) {
            if (Number.isFinite(this.seatedBodyYaw)) this.localAvatarYaw = this.seatedBodyYaw;
            this.localTurnRate = 0;
        } else if (this.cameraMode === 'tpv') {
            if (isInputMoving && Math.hypot(desiredVx, desiredVz) > 0.08) {
                const targetBodyYaw = Math.atan2(-desiredVx, -desiredVz);
                const dYaw = wrapAngleDiff(targetBodyYaw, this.localAvatarYaw);
                const turnStep = dYaw * (1 - Math.exp(-11.5 * clampedDt));
                this.localAvatarYaw += turnStep;
                this.localTurnRate = turnStep / clampedDt;
            } else {
                this.localTurnRate *= Math.exp(-10.0 * clampedDt);
            }
        } else {
            this.localAvatarYaw = this.camera.yaw;
            this.localTurnRate = 0;
        }

        // Smooth eye-height & subtle FPV-only head bob (TPV stays rock-steady so footsteps look crisp!)
        if (!this.seatedMode && !this.camera.freeFlyOverview) {
            const isFpv = this.cameraMode !== 'tpv';
            let headBob = 0;
            if (isFpv && this.playerSpeed > 0.15 && this.jumpOffsetY <= 0.02) {
                this.walkBobPhase += clampedDt * (this.playerSpeed > 2.8 ? 12.2 : 7.6);
                headBob = Math.sin(this.walkBobPhase) * (this.playerSpeed > 2.8 ? 0.028 : 0.015);
            }
            const targetEyeY = (this.colliders?.eyeHeight || 1.62)
                + this._getGroundElevation(this.camera.pos[0], this.camera.pos[2])
                + this.jumpOffsetY
                + headBob;
            this.camera.pos[1] += (targetEyeY - this.camera.pos[1]) * (1 - Math.exp(-14.0 * clampedDt));
        }

        // Smooth dynamic TPV camera distance pullback when breaking into a run
        const desiredDist = this.seatedMode ? 2.45 : (2.78 + Math.min(0.55, Math.max(0, (this.playerSpeed - 1.55) * 0.24)));
        this.tpvSmoothDist += (desiredDist - this.tpvSmoothDist) * (1 - Math.exp(-5.5 * clampedDt));

        // Step local human avatar animation state machine ONCE per frame
        const localGender = this._getAvatarGender(this.localAvatarMeta?.avatar_id);
        const localDesiredAct = this.seatedMode
            ? 'sit'
            : (this.jumpOffsetY > 0.03 ? (this.jumpClipKind || 'jump') : (this.localAvatarMeta?.emote || null));
        const localLookHead = this.cameraMode === 'tpv' ? wrapAngleDiff(this.camera.yaw, this.localAvatarYaw) : 0;
        this._stepAvatarAnimState(
            this.localAnimState,
            localGender,
            clampedDt,
            this.seatedMode ? 0 : this.playerSpeed,
            this.localTurnRate,
            localDesiredAct,
            localLookHead
        );
    }

    // ==================== LIVE 2D INTERACTIVE CITY-CENTER MINIMAP (OFFSCREEN STATIC CACHE + 12 FPS THROTTLE) ====================
    _ensureMinimapStaticBg(w, h) {
        const key = `${w}x${h}:${(this.colliders?.circles || []).length}`;
        if (this._minimapBgCanvas && this._minimapBgKey === key) return this._minimapBgCanvas;
        const bg = document.createElement('canvas');
        bg.width = w;
        bg.height = h;
        const ctx = bg.getContext('2d');
        const toMx = (x) => ((x + 24) / 48) * w;
        const toMy = (z) => ((z + 18) / 56) * h;
        const scX = w / 48;
        const scY = h / 56;

        ctx.fillStyle = '#151923';
        ctx.fillRect(0, 0, w, h);
        ctx.fillStyle = '#33363F';
        ctx.fillRect(toMx(-17.6), toMy(-18.4), 35.2 * scX, 50.8 * scY);
        ctx.fillStyle = '#2B2421';
        ctx.fillRect(toMx(-14.2), toMy(-15.0), 28.4 * scX, 44.0 * scY);
        ctx.fillStyle = '#1B2D1F';
        ctx.fillRect(toMx(-9.3), toMy(-12.0), 18.6 * scX, 25.5 * scY);
        ctx.fillStyle = '#3A1C23';
        ctx.fillRect(toMx(-9.3), toMy(13.5), 18.6 * scX, 7.0 * scY);
        ctx.fillStyle = '#8F162B';
        ctx.fillRect(toMx(-1.1), toMy(-8.5), 2.2 * scX, 37.0 * scY);
        ctx.fillStyle = '#5D1020';
        ctx.fillRect(toMx(-6.7), toMy(-11.9), 13.4 * scX, 5.25 * scY);
        ctx.fillStyle = '#FAF6F0';
        ctx.fillRect(toMx(-4.0), toMy(33.2), 4.8 * scX, 1.9 * scY);

        ctx.fillStyle = 'rgba(248, 240, 224, 0.85)';
        for (const c of (this.colliders?.circles || [])) {
            if (c.r > 1.0) {
                ctx.beginPath();
                ctx.arc(toMx(c.x), toMy(c.z), c.r * scX * 0.72, 0, Math.PI * 2);
                ctx.fill();
            }
        }

        const per = this.colliders?.perimeter || { minX: -13.3, maxX: 13.3, minZ: -11.35, maxZ: 28.15 };
        ctx.strokeStyle = '#D4AF37';
        ctx.lineWidth = 1.6;
        ctx.setLineDash([4, 3]);
        ctx.strokeRect(toMx(per.minX), toMy(per.minZ), (per.maxX - per.minX) * scX, (per.maxZ - per.minZ) * scY);
        ctx.setLineDash([]);

        ctx.strokeStyle = '#FAF0DC';
        ctx.lineWidth = 2.4;
        ctx.beginPath();
        ctx.moveTo(toMx(-9.2), toMy(13.5)); ctx.lineTo(toMx(-1.6), toMy(13.5));
        ctx.moveTo(toMx(1.6), toMy(13.5)); ctx.lineTo(toMx(9.2), toMy(13.5));
        ctx.stroke();

        this._minimapBgCanvas = bg;
        this._minimapBgKey = key;
        return bg;
    }

    _renderMinimap(nowPerf = performance.now()) {
        const ctx = this.minimapCtx;
        if (!ctx || !this.minimapCanvas || this.minimapCanvas.offsetParent === null) return;
        if (nowPerf - this._lastMinimapRenderMs < 80) return; // 12.5 FPS -> -95% Canvas2D CPU!
        this._lastMinimapRenderMs = nowPerf;
        const w = this.minimapCanvas.width;
        const h = this.minimapCanvas.height;
        const toMx = (x) => ((x + 24) / 48) * w;
        const toMy = (z) => ((z + 18) / 56) * h;

        ctx.drawImage(this._ensureMinimapStaticBg(w, h), 0, 0);

        // Target Seat Waypoint Beacon ("Tìm bàn của tôi")
        if (this.targetBeacon) {
            const bx = toMx(this.targetBeacon.x);
            const by = toMy(this.targetBeacon.z);
            const pulse = 5 + Math.sin(nowPerf * 0.006) * 2.5;
            ctx.strokeStyle = '#34D399';
            ctx.lineWidth = 2;
            ctx.beginPath();
            ctx.arc(bx, by, pulse, 0, Math.PI * 2);
            ctx.stroke();
            ctx.fillStyle = '#10B981';
            ctx.beginPath();
            ctx.arc(bx, by, 3, 0, Math.PI * 2);
            ctx.fill();
        }

        // Other online peers in this wedding instance
        for (const peer of (this.remotePeers || [])) {
            if (!peer || typeof peer.x !== 'number' || typeof peer.z !== 'number') continue;
            ctx.fillStyle = peer.is_vip ? '#F59E0B' : '#93C5FD';
            ctx.beginPath();
            ctx.arc(toMx(peer.x), toMy(peer.z), 2.8, 0, Math.PI * 2);
            ctx.fill();
        }

        // Player live marker + viewing FOV cone!
        const px = toMx(this.camera.pos[0]);
        const py = toMy(this.camera.pos[2]);
        const lookDx = -Math.sin(this.camera.yaw);
        const lookDz = -Math.cos(this.camera.yaw);
        const headAng = Math.atan2(lookDz, lookDx);

        ctx.fillStyle = 'rgba(232, 201, 122, 0.28)';
        ctx.beginPath();
        ctx.moveTo(px, py);
        ctx.arc(px, py, 20, headAng - 0.48, headAng + 0.48);
        ctx.closePath();
        ctx.fill();

        ctx.fillStyle = '#FFD768';
        ctx.strokeStyle = '#3B0812';
        ctx.lineWidth = 1.6;
        ctx.beginPath();
        ctx.arc(px, py, 4.2, 0, Math.PI * 2);
        ctx.fill();
        ctx.stroke();
    }

    _getLightingParams() {
        switch (this.timePreset) {
            case 'DAWN_05H':
                return {
                    skyZenith: [0.05, 0.09, 0.24],
                    skyHorizon: [0.34, 0.26, 0.36],
                    skyGlow: [0.85, 0.48, 0.36],
                    fogColor: [0.22, 0.20, 0.29],
                    fogDensity: 0.0052,
                    ambient: [0.22, 0.26, 0.42],
                    sunDir: [0.72, 0.22, 0.65],
                    sunColor: [0.85, 0.56, 0.44],
                    chandelierBoost: 0.85,
                    cityNightScale: 0.85,
                    starFactor: 0.45,
                };
            case 'MORNING_08H':
                return {
                    skyZenith: [0.16, 0.44, 0.86],
                    skyHorizon: [0.68, 0.80, 0.92],
                    skyGlow: [1.0, 0.86, 0.64],
                    fogColor: [0.62, 0.72, 0.84],
                    fogDensity: 0.0036,
                    ambient: [0.52, 0.58, 0.68],
                    sunDir: [0.52, 0.62, 0.58],
                    sunColor: [1.25, 1.12, 0.92],
                    chandelierBoost: 0.65,
                    cityNightScale: 0.15,
                    starFactor: 0.0,
                };
            case 'NOON_12H':
                return {
                    skyZenith: [0.14, 0.48, 0.92],
                    skyHorizon: [0.74, 0.86, 0.96],
                    skyGlow: [0.95, 0.95, 0.90],
                    fogColor: [0.68, 0.78, 0.88],
                    fogDensity: 0.0030,
                    ambient: [0.64, 0.68, 0.74],
                    sunDir: [0.22, 0.92, 0.32],
                    sunColor: [1.45, 1.40, 1.32],
                    chandelierBoost: 0.58,
                    cityNightScale: 0.08,
                    starFactor: 0.0,
                };
            case 'SUNSET_17H':
                return {
                    skyZenith: [0.14, 0.11, 0.30],
                    skyHorizon: [0.86, 0.34, 0.18],
                    skyGlow: [1.15, 0.48, 0.16],
                    fogColor: [0.46, 0.24, 0.20],
                    fogDensity: 0.0048,
                    ambient: [0.44, 0.28, 0.24],
                    sunDir: [-0.72, 0.22, 0.64],
                    sunColor: [1.35, 0.60, 0.26],
                    chandelierBoost: 1.15,
                    cityNightScale: 0.95,
                    starFactor: 0.25,
                };
            default: // NIGHT_20H (Vibrant Illuminated Downtown Gala with rich crimson contrast & 3D relief!)
                return {
                    skyZenith: [0.010, 0.018, 0.052],
                    skyHorizon: [0.045, 0.060, 0.115],
                    skyGlow: [0.38, 0.24, 0.14],
                    fogColor: [0.034, 0.042, 0.080],
                    fogDensity: 0.0042,
                    ambient: [0.125, 0.132, 0.185],
                    sunDir: [0.42, 0.68, 0.60],
                    sunColor: [0.24, 0.30, 0.46],
                    chandelierBoost: 1.04,
                    cityNightScale: 1.28,
                    starFactor: 1.0,
                };
        }
    }

    startLoop() {
        const gl = this.gl;
        const projMat = mat4Identity();
        const viewMat = mat4Identity();
        const viewProjMat = mat4Identity();
        const invViewProjMat = mat4Identity();
        const lightProjMat = mat4Identity();
        const lightViewMat = mat4Identity();
        const lightViewProjMat = mat4Identity();
        const reflViewMat = mat4Identity();
        const reflViewProjMat = mat4Identity();
        const reflInvViewProjMat = mat4Identity();

        let lastTime = performance.now();
        let frameCounter = 0;
        let fpsAccum = 0;

        const renderFrame = (now) => {
            if (this.destroyed || this.contextLost) return;
            // Save 100% GPU/battery when user switches browser tabs!
            if (document.hidden && !this._pendingPhotoCapture) {
                lastTime = now;
                requestAnimationFrame(renderFrame);
                return;
            }
            let atFullRate = true;
            if (this.isHandheld && !this._pendingPhotoCapture) {
                // Màn dọc đang bị lớp "xoay ngang" che kín nên không cần vẽ.
                if (window.innerHeight > window.innerWidth) {
                    lastTime = now;
                    requestAnimationFrame(renderFrame);
                    return;
                }
                // 60 khung/giây khi đang thao tác, 30 khi đứng ngắm để máy không nóng.
                atFullRate = now - this.lastInputMs < 1500 || this.playerSpeed > 0.05 || this.cinematicTourActive;
                if (now - lastTime < (atFullRate ? 1000 / 60 : 1000 / 30) - 3) {
                    requestAnimationFrame(renderFrame);
                    return;
                }
            }
            const dt = Math.min(0.1, (now - lastTime) / 1000);
            const frameMs = now - lastTime;
            lastTime = now;
            const cpuStart = performance.now();
            // Lúc chủ động giữ 30 khung/giây thì nhịp chậm không phải do máy yếu.
            if (!atFullRate) this.adaptive?.reset();
            else if (this.adaptive?.sample(now, frameMs, this._frameCpuMs)) this.resize();
            this._renderFrameId++;
            frameCounter++;
            fpsAccum += dt;

            if (this.cinematicTourActive) {
                this._stepCinematicTour(dt);
            } else {
                this._stepMovement(dt);
            }
            const serverSec = this.getServerTimeSec() % 86400;
            this._stepPeerInterpolation(dt);
            this._stepRoyalCoupleNpcs(dt, now);
            this._evaluateAnimations(serverSec);
            this._updateLivingWorld(serverSec);
            this._updateWorldMatrices(false);
            this._updateSkins();
            this._updateLiveStreamTexture(serverSec);
            this._updateRightLedMp4Texture();
            this._updateSpatialAudio();

            const lp = this._getLightingParams();
            const qLower = String(this.qualityTier || 'medium').toLowerCase();
            const isLowTier = qLower === 'lite' || qLower === 'low';
            const isMediumTier = qLower === 'medium' || qLower === 'balanced';
            const isUltraTier = qLower === 'ultra';
            const useShadows = this.shadowSupported && !isLowTier;
            const useBloom = this.bloomSupported && !isLowTier && !this.isHandheld;
            const useRefl = this.reflSupported && (isUltraTier || qLower === 'high') && this.camera.pos[1] < 8.5 && this.camera.pos[2] < 19.5 && this.camera.pitch < 0.42;
            const isDjActive = Boolean(this.choreoState?.dj_mode);
            const targetDjMix = isDjActive ? 1.0 : 0.0;
            if (this._renderFrameId <= 2) {
                this.djLightMix = targetDjMix;
            } else {
                this.djLightMix += (targetDjMix - this.djLightMix) * (1 - Math.exp(-3.2 * dt));
            }
            const djCelebrate = (isDjActive && (serverSec % 16.0 < 4.5)) ? 0.85 : 0.0;
            const celebrateBoost = Math.max((now < this.celebrationUntilMs) ? 1.0 : 0.0, djCelebrate);

            const captureReq = this._pendingPhotoCapture;
            if (captureReq) {
                this._pendingPhotoCapture = null;
            }
            const isPhotoCapture = Boolean(captureReq);

            // ===== PASS 1: DIRECTIONAL SHADOW DEPTH MAP (Adaptive 1024/1536/2048 + 30Hz refresh on Medium/High!) =====
            if (useShadows) {
                const shadowEveryN = isUltraTier ? 1 : 2;
                const shouldRenderShadows = isPhotoCapture || this._shadowDirty || ((this._renderFrameId - this._lastShadowFrameId) >= shadowEveryN);
                if (shouldRenderShadows) {
                    this._shadowDirty = false;
                    this._lastShadowFrameId = this._renderFrameId;
                    const sLen = Math.hypot(lp.sunDir[0], lp.sunDir[1], lp.sunDir[2]) || 1;
                    const sx = (lp.sunDir[0] / sLen) * 52.0;
                    const sy = Math.max(18.0, (lp.sunDir[1] / sLen) * 52.0);
                    const sz = (lp.sunDir[2] / sLen) * 52.0;
                    mat4Ortho(lightProjMat, -SHADOW_SPAN / 2, SHADOW_SPAN / 2, -SHADOW_SPAN / 2, SHADOW_SPAN / 2, 4.0, 125.0);
                    mat4LookAt(lightViewMat, [sx, sy, 6.0 + sz], [0.0, 1.5, 6.0], [0, 1, 0]);
                    mat4Multiply(lightViewProjMat, lightProjMat, lightViewMat);

                    gl.viewport(0, 0, this.shadowSize, this.shadowSize);
                    gl.enable(gl.DEPTH_TEST);
                    gl.depthMask(true);
                    gl.disable(gl.BLEND);
                    gl.useProgram(this.shadowProg);
                    gl.uniformMatrix4fv(this.shadowUniforms.u_lightViewProj, false, lightViewProjMat);

                    // Bóng của phần đứng yên chỉ vẽ lại khi đổi hướng nắng hoặc độ phân giải.
                    this._ensureStaticShadow(`${this.shadowSize}|${sx.toFixed(1)}|${sy.toFixed(1)}|${sz.toFixed(1)}`);
                    gl.bindFramebuffer(gl.READ_FRAMEBUFFER, this.staticShadowFbo);
                    gl.bindFramebuffer(gl.DRAW_FRAMEBUFFER, this.shadowFbo);
                    gl.blitFramebuffer(0, 0, this.shadowSize, this.shadowSize, 0, 0, this.shadowSize, this.shadowSize, gl.DEPTH_BUFFER_BIT, gl.NEAREST);
                    gl.bindFramebuffer(gl.FRAMEBUFFER, this.shadowFbo);

                    let lastShadowSkinned = -1;
                    let lastShadowIdentity = false;
                    for (let i = 0; i < this._shadowDrawItems.length; i++) {
                        const it = this._shadowDrawItems[i];
                        const node = it.node;
                        if (node.isBatchIdentity || node.hidden || node.phaseHidden) continue;
                        if (it.skin) {
                            if (lastShadowSkinned !== 1) { gl.uniform1i(this.shadowUniforms.u_isSkinned, 1); lastShadowSkinned = 1; }
                            gl.uniformMatrix4fv(this.shadowUniforms.u_jointMats, false, it.skin.jointMatrices);
                            lastShadowIdentity = false;
                        } else {
                            if (lastShadowSkinned !== 0) { gl.uniform1i(this.shadowUniforms.u_isSkinned, 0); lastShadowSkinned = 0; }
                            if (!node.isBatchIdentity || !lastShadowIdentity) {
                                gl.uniformMatrix4fv(this.shadowUniforms.u_model, false, node.worldMat);
                                lastShadowIdentity = Boolean(node.isBatchIdentity);
                            }
                        }
                        gl.bindVertexArray(it.prim.vao);
                        if (it.prim.hasIndices) gl.drawElements(gl.TRIANGLES, it.prim.indexCount, it.prim.indexType, 0);
                        else gl.drawArrays(gl.TRIANGLES, 0, it.prim.indexCount);
                    }
                    this._renderAvatarsShadowPass(isPhotoCapture);
                    gl.bindFramebuffer(gl.FRAMEBUFFER, null);
                    gl.viewport(0, 0, this.canvas.width, this.canvas.height);
                }
            }

            // ===== COMPUTE MAIN CAMERA MATRICES (OR PHOTOBOOTH DSLR LENS VIEWPOINT FOR 1 CAPTURE FRAME!) =====
            const aspect = this.canvas.width / Math.max(1, this.canvas.height);
            const activeFovDeg = isPhotoCapture ? captureReq.fovDeg : this.camera.fovDeg;
            mat4Perspective(projMat, (activeFovDeg * Math.PI) / 180, aspect, 0.14, 380.0);
            const cosP = Math.cos(this.camera.pitch), sinP = Math.sin(this.camera.pitch);
            const sinY = Math.sin(this.camera.yaw), cosY = Math.cos(this.camera.yaw);
            let renderCamPos = this.camera.pos;
            let target = [
                this.camera.pos[0] - sinY * cosP,
                this.camera.pos[1] + sinP,
                this.camera.pos[2] - cosY * cosP,
            ];
            if (isPhotoCapture) {
                renderCamPos = captureReq.eye;
                target = captureReq.target;
            } else if (this.cameraMode === 'tpv' && !this.camera.freeFlyOverview) {
                // Smooth wall-safe 3rd-Person orbit camera with pitch elevation & dynamic sprint pullback
                const pivotY = this.camera.pos[1] - (this.seatedMode ? 0.25 : 0.30);
                const orbPitch = Math.max(-0.42, Math.min(0.48, -this.camera.pitch + 0.14));
                const horizDist = this.tpvSmoothDist * Math.cos(orbPitch);
                const vertOff = this.tpvSmoothDist * Math.sin(orbPitch);
                const desiredBackX = this.camera.pos[0] + sinY * horizDist;
                const desiredBackZ = this.camera.pos[2] + cosY * horizDist;
                const safeBack = this._resolveCollisions(desiredBackX, desiredBackZ, false);
                const camY = Math.max(0.55, pivotY + vertOff);
                renderCamPos = [safeBack.x, camY, safeBack.z];
                target = [this.camera.pos[0], pivotY, this.camera.pos[2]];
            }
            mat4LookAt(viewMat, renderCamPos, target, [0, 1, 0]);
            mat4Multiply(viewProjMat, projMat, viewMat);
            mat4Invert(invViewProjMat, viewProjMat);
            if (!isPhotoCapture) {
                this.lastInvViewProj.set(invViewProjMat);
                this.lastRenderCamPos = [renderCamPos[0], renderCamPos[1], renderCamPos[2]];
            }

            // Compute Right LED projection BEFORE Pass 3 so 3D WebGL depth-tested alpha cutout & DOM matrix3d stay 0-frame synced!
            const rightLedProj = isPhotoCapture ? null : this._projectRightLedScreen(viewProjMat, renderCamPos, now);
            const punchRightLedHole = Boolean(
                rightLedProj && rightLedProj.visible && rightLedProj.useDomOverlay && !rightLedProj.liveOverride && !isPhotoCapture
            );
            const shoutoutLiveNow = Boolean(this.ledShoutout && now < this.ledShoutout.untilMs);
            const allowNormalMaps = !isLowTier;

            let drawCalls = 0;
            // Per-pass WebGL state deduplication cache (skips ~75% redundant uniform & texture bindings!)
            let glLastMatKey = '';
            let glLastBaseTex = undefined;
            let glLastEmTex = undefined;
            let glLastNormTex = undefined;
            let glLastMrTex = undefined;
            let glLastSkinned = -1;
            let glLastIdentityModel = false;
            let glLastVao = null;
            const resetGlStateCache = () => {
                glLastMatKey = '';
                glLastBaseTex = undefined;
                glLastEmTex = undefined;
                glLastNormTex = undefined;
                glLastMrTex = undefined;
                glLastSkinned = -1;
                glLastIdentityModel = false;
                glLastVao = null;
            };

            // Góc nhìn của một điểm ảnh, để biết ở khoảng cách nào thì chi tiết nhỏ không còn thấy được.
            const pixelAngle = 2 * Math.tan((activeFovDeg * Math.PI) / 360) / Math.max(1, this.canvas.height);
            this._viewEye = renderCamPos;
            this._viewPixelAngle = pixelAngle;
            const touchesView = (min, max) => this._isBoxInFrustum(min, max, 0);
            let activeUniforms = this.uniforms;
            const drawItem = (it, isReflPass = false) => {
                const { node, skin, prim, mat, isAnyLedMat, isRightLedNode } = it;
                if (!this.textureStream.needsProbe(mat)) this.textureStream.request(mat);
                if (prim.instances) {
                    if (glLastSkinned !== 2) { gl.uniform1i(activeUniforms.u_isSkinned, 2); glLastSkinned = 2; }
                } else if (skin) {
                    if (glLastSkinned !== 1) { gl.uniform1i(activeUniforms.u_isSkinned, 1); glLastSkinned = 1; }
                    gl.uniformMatrix4fv(activeUniforms.u_jointMats, false, skin.jointMatrices);
                    glLastIdentityModel = false;
                } else {
                    if (glLastSkinned !== 0) { gl.uniform1i(activeUniforms.u_isSkinned, 0); glLastSkinned = 0; }
                    if (!node.isBatchIdentity || !glLastIdentityModel) {
                        gl.uniformMatrix4fv(activeUniforms.u_model, false, node.worldMat);
                        gl.uniformMatrix3fv(activeUniforms.u_normalMat, false, node.normalMat);
                        glLastIdentityModel = Boolean(node.isBatchIdentity);
                    }
                }

                const isLiveLed = (this.liveStreamActive || shoutoutLiveNow) && isAnyLedMat;
                const useRightPunchHole = !isReflPass && !isLiveLed && isRightLedNode && punchRightLedHole;
                if (useRightPunchHole) {
                    gl.uniform1i(activeUniforms.u_punchHole, 1);
                    if (glLastVao !== prim.vao) { gl.bindVertexArray(prim.vao); glLastVao = prim.vao; }
                    if (prim.hasIndices) gl.drawElements(gl.TRIANGLES, prim.indexCount, prim.indexType, 0);
                    else gl.drawArrays(gl.TRIANGLES, 0, prim.indexCount);
                    gl.uniform1i(activeUniforms.u_punchHole, 0);
                    drawCalls++;
                    return;
                }

                const useRightMp4Tex = !isLiveLed && isRightLedNode && this.rightLedVideoMode === 'mp4' && this.rightLedMp4TextureReady && Boolean(this.rightLedVideoTex);
                const useRightYtBacking = !isLiveLed && isRightLedNode && this.rightLedVideoMode === 'youtube' && Boolean(this.rightLedFallbackTex);

                const matKey = isAnyLedMat
                    ? `led:${isLiveLed ? 1 : 0}:${useRightMp4Tex ? 1 : 0}:${useRightYtBacking ? 1 : 0}:${isReflPass ? 1 : 0}`
                    : `${it.matIdx}:${isReflPass ? 1 : 0}`;

                if (matKey !== glLastMatKey) {
                    glLastMatKey = matKey;
                    if (isAnyLedMat) {
                        gl.uniform4fv(activeUniforms.u_baseColorFactor, this._ledBaseColor);
                        gl.uniform3fv(activeUniforms.u_emissiveFactor, isLiveLed ? this._ledEmLive : (useRightMp4Tex ? this._ledEmMp4 : this._ledEmDefault));
                        gl.uniform1f(activeUniforms.u_metallic, 0.0);
                        gl.uniform1f(activeUniforms.u_roughness, 0.88);
                    } else {
                        gl.uniform4fv(activeUniforms.u_baseColorFactor, mat.baseColorFactor);
                        gl.uniform3fv(activeUniforms.u_emissiveFactor, mat.emissiveFactor);
                        gl.uniform1f(activeUniforms.u_metallic, mat.metallic);
                        gl.uniform1f(activeUniforms.u_roughness, mat.roughness);
                    }
                    gl.uniform1f(activeUniforms.u_normalScale, mat.normalScale);
                    gl.uniform1f(activeUniforms.u_alphaCutoff, mat.alphaCutoff);
                    gl.uniform1i(activeUniforms.u_alphaMode, mat.alphaMode);
                    gl.uniform1f(activeUniforms.u_emissiveScale, mat.isCityNightMat ? lp.cityNightScale : 1.0);
                    gl.uniform1i(activeUniforms.u_isMirrorFloor, (!isReflPass && mat.isMirrorFloor) ? 1 : 0);

                    const activeBase = isLiveLed
                        ? this.liveTex
                        : (useRightMp4Tex ? this.rightLedVideoTex : (useRightYtBacking ? this.rightLedFallbackTex : mat.baseTex));
                    if (activeBase !== glLastBaseTex) {
                        glLastBaseTex = activeBase;
                        if (activeBase) {
                            gl.activeTexture(gl.TEXTURE0);
                            gl.bindTexture(gl.TEXTURE_2D, activeBase);
                            gl.uniform1i(activeUniforms.u_hasBaseTex, 1);
                        } else {
                            gl.uniform1i(activeUniforms.u_hasBaseTex, 0);
                        }
                    }

                    const activeEm = isLiveLed
                        ? this.liveTex
                        : (useRightMp4Tex ? this.rightLedVideoTex : (useRightYtBacking ? this.rightLedFallbackTex : (isAnyLedMat ? (mat.emissiveTex || mat.baseTex) : mat.emissiveTex)));
                    if (activeEm !== glLastEmTex) {
                        glLastEmTex = activeEm;
                        if (activeEm) {
                            gl.activeTexture(gl.TEXTURE1);
                            gl.bindTexture(gl.TEXTURE_2D, activeEm);
                            gl.uniform1i(activeUniforms.u_hasEmissiveTex, 1);
                        } else {
                            gl.uniform1i(activeUniforms.u_hasEmissiveTex, 0);
                        }
                    }

                    const activeNorm = (mat.normalTex && allowNormalMaps && !isReflPass) ? mat.normalTex : null;
                    if (activeNorm !== glLastNormTex) {
                        glLastNormTex = activeNorm;
                        if (activeNorm) {
                            gl.activeTexture(gl.TEXTURE2);
                            gl.bindTexture(gl.TEXTURE_2D, activeNorm);
                            gl.uniform1i(activeUniforms.u_hasNormalTex, 1);
                        } else {
                            gl.uniform1i(activeUniforms.u_hasNormalTex, 0);
                        }
                    }

                    const activeMr = mat.mrTex || null;
                    if (activeMr !== glLastMrTex) {
                        glLastMrTex = activeMr;
                        if (activeMr) {
                            gl.activeTexture(gl.TEXTURE3);
                            gl.bindTexture(gl.TEXTURE_2D, activeMr);
                            gl.uniform1i(activeUniforms.u_hasMrTex, 1);
                        } else {
                            gl.uniform1i(activeUniforms.u_hasMrTex, 0);
                        }
                    }
                }

                if (prim.instances) {
                    prim.instances.draw(prim);
                    glLastVao = prim.vao;
                    drawCalls++;
                    return;
                }
                if (glLastVao !== prim.vao) {
                    gl.bindVertexArray(prim.vao);
                    glLastVao = prim.vao;
                }
                // Ảnh phản chiếu chỉ cao bằng nửa khung chính nên một điểm ảnh của nó rộng gấp đôi.
                if (prim.parts) this.batchDrawer.draw(prim, renderCamPos, isReflPass ? pixelAngle * 2 : pixelAngle, touchesView);
                else if (prim.hasIndices) gl.drawElements(gl.TRIANGLES, prim.indexCount, prim.indexType, 0);
                else gl.drawArrays(gl.TRIANGLES, 0, prim.indexCount);
                drawCalls++;
            };

            // ===== PASS 1B: REAL-TIME PLANAR MIRROR REFLECTION PASS (High: 30Hz / Ultra: 60Hz, Frustum-Culled!) =====
            if (useRefl) {
                const reflEveryN = isUltraTier ? 1 : 2;
                const shouldRenderRefl = isPhotoCapture || ((this._renderFrameId - this._lastReflFrameId) >= reflEveryN);
                const rCamPos = [renderCamPos[0], 0.036 - renderCamPos[1], renderCamPos[2]];
                const rTarget = [target[0], 0.036 - target[1], target[2]];
                mat4LookAt(reflViewMat, rCamPos, rTarget, [0, 1, 0]);
                mat4Multiply(reflViewProjMat, projMat, reflViewMat);

                if (shouldRenderRefl) {
                    this._lastReflFrameId = this._renderFrameId;
                    mat4Invert(reflInvViewProjMat, reflViewProjMat);
                    this._extractFrustumPlanes(reflViewProjMat);

                    // Đang ghi vào reflTex thì không được để nó còn gắn ở ô đọc, nếu không GPU từ chối mọi lệnh vẽ.
                    gl.activeTexture(gl.TEXTURE5);
                    gl.bindTexture(gl.TEXTURE_2D, null);
                    gl.bindFramebuffer(gl.FRAMEBUFFER, this.reflFbo);
                    gl.drawBuffers([gl.COLOR_ATTACHMENT0]);
                    gl.viewport(0, 0, this._bloomW, this._bloomH);
                    gl.depthMask(true);
                    gl.clear(gl.DEPTH_BUFFER_BIT);
                    gl.disable(gl.DEPTH_TEST);
                    gl.depthMask(false);
                    gl.useProgram(this.skyProg);
                    gl.uniformMatrix4fv(this.skyUniforms.u_invViewProj, false, reflInvViewProjMat);
                    gl.uniform3fv(this.skyUniforms.u_cameraPos, rCamPos);
                    gl.uniform3fv(this.skyUniforms.u_skyZenith, lp.skyZenith);
                    gl.uniform3fv(this.skyUniforms.u_skyHorizon, lp.skyHorizon);
                    gl.uniform3fv(this.skyUniforms.u_skyGlow, lp.skyGlow);
                    gl.uniform3fv(this.skyUniforms.u_sunDir, lp.sunDir);
                    gl.uniform3fv(this.skyUniforms.u_sunColor, lp.sunColor);
                    gl.uniform1f(this.skyUniforms.u_starFactor, lp.starFactor);
                    gl.bindVertexArray(this.skyVao);
                    gl.drawArrays(gl.TRIANGLES, 0, 3);

                    gl.enable(gl.DEPTH_TEST);
                    gl.depthMask(true);
                    gl.disable(gl.CULL_FACE);
                    gl.disable(gl.BLEND);
                    gl.useProgram(this.program);
                    gl.uniformMatrix4fv(this.uniforms.u_viewProj, false, reflViewProjMat);
                    gl.uniformMatrix4fv(this.uniforms.u_lightViewProj, false, lightViewProjMat);
                    gl.uniform3fv(this.uniforms.u_cameraPos, rCamPos);
                    gl.uniform3fv(this.uniforms.u_ambientColor, lp.ambient);
                    gl.uniform3fv(this.uniforms.u_skyZenith, lp.skyZenith);
                    gl.uniform3fv(this.uniforms.u_skyHorizon, lp.skyHorizon);
                    gl.uniform3fv(this.uniforms.u_fogColor, lp.fogColor);
                    gl.uniform1f(this.uniforms.u_fogDensity, lp.fogDensity);
                    gl.uniform3fv(this.uniforms.u_sunDir, lp.sunDir);
                    gl.uniform3fv(this.uniforms.u_sunColor, lp.sunColor);
                    gl.uniform1f(this.uniforms.u_chandelierBoost, lp.chandelierBoost);
                    gl.uniform1i(this.uniforms.u_hasShadowMap, 0);
                    gl.uniform1i(this.uniforms.u_hasReflTex, 0);
                    gl.uniform1f(this.uniforms.u_clipPlaneY, 0.04);
                    gl.uniform1i(this.uniforms.u_punchHole, 0);
                    gl.uniform1f(this.uniforms.u_djMode, this.djLightMix);
                    gl.uniform1f(this.uniforms.u_time, serverSec);

                    if (this.reflectScene) {
                        resetGlStateCache();
                        for (const mesh of this.instancedMeshes) mesh.update({ eye: renderCamPos, pixelAngle: pixelAngle * 2, touchesView, useOcclusion: false });
                        for (let i = 0; i < this._reflDrawItems.length; i++) {
                            const it = this._reflDrawItems[i];
                            if (it.node.hidden || it.node.phaseHidden) continue;
                            if (!this._isSphereInFrustum(it.node.worldSphere)) continue;
                            drawItem(it, true);
                        }
                        // Reflect the live 67-bone Royal Couple + Song Thân 2 Họ + DJ + Waiters in the glossy mirror runway!
                        if (this.royalCoupleNpcs) {
                            for (const npc of this.royalCoupleNpcs) {
                                if (npc.visible === false || !this._isPointInFrustum(npc.x, npc.y + 0.95, npc.z, 1.5)) continue;
                                this._drawSkinnedHumanAvatar(npc.avatarId, npc.animState, npc.x, npc.y, npc.z, npc.yaw);
                                if (npc.holdingFlute || npc.animState.activeAction === 'cheers') {
                                    this._drawHeldChampagneFlute(npc.avatarId, npc.animState, npc.yaw);
                                }
                            }
                        }
                        if (this.weddingParentNpcs) {
                            for (const parent of this.weddingParentNpcs) {
                                if (parent.visible === false || !this._isPointInFrustum(parent.x, parent.y + 0.95, parent.z, 1.5)) continue;
                                this._drawSkinnedHumanAvatar(parent.avatarId, parent.animState, parent.x, parent.y, parent.z, parent.yaw);
                            }
                        }
                        if (this.djArtistNpc && this.djArtistNpc.visible && this._isPointInFrustum(this.djArtistNpc.x, this.djArtistNpc.y + 0.95, this.djArtistNpc.z, 2.0)) {
                            const dj = this.djArtistNpc;
                            this._drawSkinnedHumanAvatar(dj.avatarId, dj.animState, dj.x, dj.y, dj.z, dj.yaw);
                            const booth = this._ensureDjBoothAsset();
                            if (booth) this._drawStaticWorldProp(booth, 0.0, 0.65, -9.88, Math.PI, 1.0);
                        }
                        if (this.staffWaiterNpcs) {
                            for (const w of this.staffWaiterNpcs) {
                                if (w.visible === false || !this._isPointInFrustum(w.x, w.y + 0.95, w.z, 1.5)) continue;
                                this._drawSkinnedHumanAvatar(w.avatarId, w.animState, w.x, w.y, w.z, w.yaw);
                            }
                        }
                        if (this.venueServiceNpcs) {
                            for (const svc of this.venueServiceNpcs) {
                                if (svc.visible === false || !this._isPointInFrustum(svc.x, svc.y + 0.95, svc.z, 1.5)) continue;
                                this._drawSkinnedHumanAvatar(svc.avatarId, svc.animState, svc.x, svc.y, svc.z, svc.yaw);
                            }
                        }
                    }
                    if (this.djLightMix > 0.01) {
                        this._renderDjClubLights(reflViewProjMat, rCamPos, serverSec, this.djLightMix * 0.80);
                    }
                }
            }

            // Extract main camera 6 frustum planes once for Pass 3 opaque + transparent + remote peers!
            this._extractFrustumPlanes(viewProjMat);

            // ===== PASS 2: CAMERA & PROCEDURAL 360° ATMOSPHERIC SKY DOME =====
            if (useBloom) {
                gl.bindFramebuffer(gl.FRAMEBUFFER, this.sceneFbo);
                gl.drawBuffers([gl.COLOR_ATTACHMENT0, gl.COLOR_ATTACHMENT1]);
                gl.viewport(0, 0, this.canvas.width, this.canvas.height);
            } else {
                gl.bindFramebuffer(gl.FRAMEBUFFER, null);
                gl.viewport(0, 0, this.canvas.width, this.canvas.height);
            }

            gl.depthMask(true);
            gl.clear(gl.DEPTH_BUFFER_BIT);
            gl.disable(gl.DEPTH_TEST);
            gl.depthMask(false);
            gl.disable(gl.BLEND);
            gl.useProgram(this.skyProg);
            gl.uniformMatrix4fv(this.skyUniforms.u_invViewProj, false, invViewProjMat);
            gl.uniform3fv(this.skyUniforms.u_cameraPos, renderCamPos);
            gl.uniform3fv(this.skyUniforms.u_skyZenith, lp.skyZenith);
            gl.uniform3fv(this.skyUniforms.u_skyHorizon, lp.skyHorizon);
            gl.uniform3fv(this.skyUniforms.u_skyGlow, lp.skyGlow);
            gl.uniform3fv(this.skyUniforms.u_sunDir, lp.sunDir);
            gl.uniform3fv(this.skyUniforms.u_sunColor, lp.sunColor);
            gl.uniform1f(this.skyUniforms.u_starFactor, lp.starFactor);
            gl.bindVertexArray(this.skyVao);
            gl.drawArrays(gl.TRIANGLES, 0, 3);

            // ===== PASS 3: FRUSTUM-CULLED, MATERIAL-SORTED COOK-TORRANCE GGX PBR RENDER =====
            gl.enable(gl.DEPTH_TEST);
            gl.depthMask(true);
            gl.disable(gl.CULL_FACE);
            const setFrameUniforms = (program, uniforms) => {
                gl.useProgram(program);
                gl.uniformMatrix4fv(uniforms.u_viewProj, false, viewProjMat);
                gl.uniformMatrix4fv(uniforms.u_lightViewProj, false, lightViewProjMat);
                gl.uniformMatrix4fv(uniforms.u_reflViewProj, false, reflViewProjMat);
                gl.uniform3fv(uniforms.u_cameraPos, renderCamPos);
                gl.uniform3fv(uniforms.u_ambientColor, lp.ambient);
                gl.uniform3fv(uniforms.u_skyZenith, lp.skyZenith);
                gl.uniform3fv(uniforms.u_skyHorizon, lp.skyHorizon);
                gl.uniform3fv(uniforms.u_fogColor, lp.fogColor);
                gl.uniform1f(uniforms.u_fogDensity, lp.fogDensity);
                gl.uniform3fv(uniforms.u_sunDir, lp.sunDir);
                gl.uniform3fv(uniforms.u_sunColor, lp.sunColor);
                gl.uniform1f(uniforms.u_chandelierBoost, lp.chandelierBoost);
                gl.uniform1f(uniforms.u_clipPlaneY, -100.0);
                gl.uniform1i(uniforms.u_punchHole, 0);
                gl.uniform1f(uniforms.u_djMode, this.djLightMix);
                gl.uniform1f(uniforms.u_time, serverSec);

                if (useShadows) {
                    gl.activeTexture(gl.TEXTURE4);
                    gl.bindTexture(gl.TEXTURE_2D, this.shadowTex);
                    gl.uniform1i(uniforms.u_hasShadowMap, 1);
                } else {
                    gl.uniform1i(uniforms.u_hasShadowMap, 0);
                }

                if (useRefl) {
                    gl.activeTexture(gl.TEXTURE5);
                    gl.bindTexture(gl.TEXTURE_2D, this.reflTex);
                    gl.uniform1i(uniforms.u_hasReflTex, 1);
                } else {
                    gl.uniform1i(uniforms.u_hasReflTex, 0);
                }
            };
            // Đèn DJ chỉ có trong bản đủ; ngoài giờ DJ thì vật đục dùng bản gọn.
            const useOpaqueProgram = this.djLightMix <= 0.001;
            if (useOpaqueProgram) setFrameUniforms(this.opaqueProgram, this.opaqueUniforms);

            gl.disable(gl.BLEND);
            resetGlStateCache();
            // Khung chụp ảnh nhìn từ máy ảnh khác nên vẽ đủ, không dùng kết quả che khuất của camera chính.
            const useOcclusion = !isPhotoCapture;
            if (useOcclusion) {
                this.occlusion.begin({
                    eye: renderCamPos,
                    direction: [-viewMat[2], -viewMat[6], -viewMat[10]],
                    touchesView: (min, max, margin) => this._isBoxInFrustum(min, max, margin),
                    insideView: (min, max) => this._isBoxInsideFrustum(min, max),
                });
            }
            const untextured = [];
            for (const mesh of this.instancedMeshes) mesh.update({ eye: renderCamPos, pixelAngle, touchesView, useOcclusion });
            const drawOpaque = (isSimplePass) => {
                for (const it of this._opaqueDrawItems) {
                    if ((useOpaqueProgram && it.isSimple) !== isSimplePass) continue;
                    if (it.node.hidden || it.node.phaseHidden || it.prim.instances?.visible === 0) continue;
                    if (useOcclusion && it.group && !it.group.visible) continue;
                    if (!this._isSphereInFrustum(it.node.worldSphere)) continue;
                    drawItem(it, false);
                    if (this.textureStream.needsProbe(it.mat)) untextured.push(it);
                }
            };
            if (useOpaqueProgram) {
                activeUniforms = this.opaqueUniforms;
                drawOpaque(true);
                activeUniforms = this.uniforms;
                resetGlStateCache();
            }
            setFrameUniforms(this.program, this.uniforms);
            drawOpaque(false);
            if (useOcclusion) this.textureStream.probe(untextured, (it) => drawItem(it, false));
            if (useOcclusion && this.occlusion.test(viewProjMat, renderCamPos)) {
                gl.useProgram(this.program);
            }

            // Render 3D Photorealistic 67-Bone Remote Avatars (+ Local Avatar in TPV/Photobooth) & project nameplates/actions
            drawCalls += this._renderRemoteAvatarsAndLabels(viewProjMat, now / 1000, { isPhotoCapture });

            if (this._blendDrawItems.length > 0 || this.dynamicMonograms.length > 0) {
                gl.enable(gl.BLEND);
                gl.blendFuncSeparate(gl.SRC_ALPHA, gl.ONE_MINUS_SRC_ALPHA, gl.ONE, gl.ONE_MINUS_SRC_ALPHA);
                gl.depthMask(false);
                resetGlStateCache();
                for (let i = 0; i < this._blendDrawItems.length; i++) {
                    const it = this._blendDrawItems[i];
                    if (it.node.hidden || it.node.phaseHidden) continue;
                    if (!this._isSphereInFrustum(it.node.worldSphere)) continue;
                    drawItem(it, false);
                }
                drawCalls += this._renderDynamicMonograms();
                gl.depthMask(true);
                gl.disable(gl.BLEND);
            }

            // ===== PASS 3B: REAL-TIME 3D ROSE PETALS, GOLDEN/CLUB BOKEH, COLD SPARKS & SKYLINE FIREWORKS =====
            if (this.particleVao && this.particleCount > 0) {
                const isDj = Boolean(this.choreoState?.dj_mode);
                const sparksOn = (this.liveStreamActive || isDj || this.choreoState?.stage_mode === 'procession' || this.timePreset === 'NIGHT_20H' || this.timePreset === 'SUNSET_17H') ? 1.0 : 0.0;
                const fireworksOn = (this.liveStreamActive || isDj || this.timePreset === 'NIGHT_20H') ? 1.0 : 0.0;
                gl.enable(gl.DEPTH_TEST);
                gl.depthMask(false);
                gl.enable(gl.BLEND);
                gl.blendFuncSeparate(gl.SRC_ALPHA, gl.ONE_MINUS_SRC_ALPHA, gl.ONE, gl.ONE_MINUS_SRC_ALPHA);
                gl.useProgram(this.particleProg);
                gl.uniformMatrix4fv(this.particleUniforms.u_viewProj, false, viewProjMat);
                gl.uniform1f(this.particleUniforms.u_time, serverSec);
                gl.uniform1f(this.particleUniforms.u_sparkActive, sparksOn);
                gl.uniform1f(this.particleUniforms.u_fireworkActive, fireworksOn);
                gl.uniform1f(this.particleUniforms.u_celebrateBoost, celebrateBoost);
                gl.uniform1f(this.particleUniforms.u_viewportH, this.canvas.height);
                gl.uniform1f(this.particleUniforms.u_djMode, this.djLightMix);
                gl.bindVertexArray(this.particleVao);
                gl.drawArrays(gl.POINTS, 0, this.particleCount);
                drawCalls++;
                gl.depthMask(true);
                gl.disable(gl.BLEND);
            }

            // ===== PASS 3C: VIP NIGHTCLUB / SKY-BAR DJ VOLUMETRIC BEAMS, LASERS, NEON WALL TUBES & DISCO BALL =====
            if (this.djLightMix > 0.01) {
                drawCalls += this._renderDjClubLights(viewProjMat, renderCamPos, serverSec, this.djLightMix);
            }

            // ===== PASS 4: SELECTIVE HDR GAUSSIAN BLOOM & CINEMATIC COMPOSITE (Medium: 1 wide pass, High/Ultra: 2 passes) =====
            if (useBloom) {
                gl.disable(gl.DEPTH_TEST);
                gl.depthMask(false);
                gl.disable(gl.BLEND);
                gl.useProgram(this.blurProg);
                gl.bindVertexArray(this.skyVao);
                gl.viewport(0, 0, this._bloomW, this._bloomH);

                const blurPasses = isMediumTier ? 1 : 2;
                let srcTex = this.sceneBrightTex;
                for (let bPass = 0; bPass < blurPasses; bPass++) {
                    const stepMul = isMediumTier ? 1.85 : (1.45 + bPass * 0.65);
                    gl.bindFramebuffer(gl.FRAMEBUFFER, this.bloomFboA);
                    gl.activeTexture(gl.TEXTURE0);
                    gl.bindTexture(gl.TEXTURE_2D, srcTex);
                    gl.uniform2f(this.blurUniforms.u_step, stepMul / this._bloomW, 0.0);
                    gl.drawArrays(gl.TRIANGLES, 0, 3);

                    gl.bindFramebuffer(gl.FRAMEBUFFER, this.bloomFboB);
                    gl.bindTexture(gl.TEXTURE_2D, this.bloomTexA);
                    gl.uniform2f(this.blurUniforms.u_step, 0.0, stepMul / this._bloomH);
                    gl.drawArrays(gl.TRIANGLES, 0, 3);
                    srcTex = this.bloomTexB;
                }

                // Final Composite onto Screen (preserves alpha punch-through window for Right LED YouTube video!)
                gl.bindFramebuffer(gl.FRAMEBUFFER, null);
                gl.viewport(0, 0, this.canvas.width, this.canvas.height);
                gl.useProgram(this.compProg);
                gl.activeTexture(gl.TEXTURE0);
                gl.bindTexture(gl.TEXTURE_2D, this.sceneColorTex);
                gl.activeTexture(gl.TEXTURE1);
                gl.bindTexture(gl.TEXTURE_2D, this.bloomTexB);
                const baseBloomAmp = (this.timePreset === 'NIGHT_20H' || this.timePreset === 'SUNSET_17H') ? 0.68 : 0.42;
                const bloomAmp = baseBloomAmp + 0.14 * this.djLightMix;
                gl.uniform1f(this.compUniforms.u_bloomStrength, bloomAmp);
                gl.drawArrays(gl.TRIANGLES, 0, 3);
                gl.depthMask(true);
                drawCalls += (blurPasses * 2 + 1);
            }

            // Synchronous single-frame DSLR Photobooth capture while WebGL backbuffer is fresh & bloomed!
            if (isPhotoCapture) {
                this._finalizePhotoboothCapture(captureReq, viewProjMat);
            }

            this._renderMinimap(now);
            this.metrics.drawCalls = drawCalls;

            if (fpsAccum >= 0.35) {
                this.metrics.fps = Math.min(120, Math.round(frameCounter / fpsAccum));
                this.metrics.frameTimeMs = Number((frameMs).toFixed(1));
                frameCounter = 0;
                fpsAccum = 0;
                window.__MAYHEN_3D_METRICS__ = { ...this.metrics };
                this.onMetrics(this.metrics);
            }
            this._frameCpuMs = performance.now() - cpuStart;
            requestAnimationFrame(renderFrame);
        };

        requestAnimationFrame(renderFrame);
    }
}
