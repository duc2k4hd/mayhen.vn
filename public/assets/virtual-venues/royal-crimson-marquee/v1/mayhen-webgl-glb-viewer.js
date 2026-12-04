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
out vec4 outColor;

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

    // ACES Filmic + sRGB gamma
    vec3 a = col * (2.51 * col + 0.03);
    vec3 b = col * (2.43 * col + 0.59) + 0.14;
    col = clamp(a / b, 0.0, 1.0);
    col = pow(col, vec3(1.0 / 2.2));
    outColor = vec4(col, 1.0);
}
`;

// ==================== 2. DIRECTIONAL SHADOW DEPTH SHADER ====================
const SHADOW_VERT_SRC = `#version 300 es
precision highp float;
layout(location = 0) in vec3 a_position;
layout(location = 3) in vec4 a_joints;
layout(location = 4) in vec4 a_weights;

uniform mat4 u_lightViewProj;
uniform mat4 u_model;
uniform int u_isSkinned;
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

uniform mat4 u_viewProj;
uniform mat4 u_lightViewProj;
uniform mat4 u_model;
uniform mat3 u_normalMat;
uniform int u_isSkinned;
uniform mat4 u_jointMats[72];

out vec3 v_worldPos;
out vec3 v_normal;
out vec2 v_uv;
out vec4 v_lightSpacePos;

void main() {
    vec4 worldPos;
    if (u_isSkinned == 1) {
        mat4 skinMat =
            a_weights.x * u_jointMats[int(a_joints.x)] +
            a_weights.y * u_jointMats[int(a_joints.y)] +
            a_weights.z * u_jointMats[int(a_joints.z)] +
            a_weights.w * u_jointMats[int(a_joints.w)];
        worldPos = skinMat * vec4(a_position, 1.0);
        v_normal = normalize(mat3(skinMat) * a_normal);
    } else {
        worldPos = u_model * vec4(a_position, 1.0);
        v_normal = normalize(u_normalMat * a_normal);
    }
    v_worldPos = worldPos.xyz;
    v_uv = a_uv;
    v_lightSpacePos = u_lightViewProj * worldPos;
    gl_Position = u_viewProj * worldPos;
}
`;

const PBR_FRAG_SRC = `#version 300 es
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

uniform sampler2D u_baseTex;
uniform sampler2D u_emissiveTex;
uniform sampler2D u_normalTex;
uniform sampler2D u_mrTex;
uniform sampler2D u_shadowMap;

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

out vec4 outColor;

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

float distributionGGX(vec3 N, vec3 H, float rough) {
    float a = rough * rough;
    float a2 = a * a;
    float ndh = max(dot(N, H), 0.0);
    float d = ndh * ndh * (a2 - 1.0) + 1.0;
    return a2 / (PI * d * d + 1e-6);
}

float geometrySchlickGGX(float ndv, float rough) {
    float r = rough + 1.0;
    float k = (r * r) / 8.0;
    return ndv / (ndv * (1.0 - k) + k + 1e-6);
}

float geometrySmith(vec3 N, vec3 V, vec3 L, float rough) {
    return geometrySchlickGGX(max(dot(N, V), 0.0), rough) * geometrySchlickGGX(max(dot(N, L), 0.0), rough);
}

vec3 fresnelSchlick(float cosTheta, vec3 F0) {
    return F0 + (1.0 - F0) * pow(clamp(1.0 - cosTheta, 0.0, 1.0), 5.0);
}

vec3 evalPBR(vec3 N, vec3 V, vec3 L, vec3 radiance, vec3 albedo, float metallic, float rough, vec3 F0) {
    float ndl = max(dot(N, L), 0.0);
    if (ndl <= 0.0) return vec3(0.0);
    vec3 H = normalize(V + L);
    float D = distributionGGX(N, H, rough);
    float G = geometrySmith(N, V, L, rough);
    vec3 F = fresnelSchlick(max(dot(H, V), 0.0), F0);
    vec3 spec = (D * G * F) / (4.0 * max(dot(N, V), 0.0) * ndl + 1e-4);
    vec3 kD = (vec3(1.0) - F) * (1.0 - metallic);
    return (kD * albedo / PI + spec) * radiance * ndl;
}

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
    vec4 baseSample = (u_hasBaseTex == 1) ? texture(u_baseTex, v_uv) : vec4(1.0);
    // Proper sRGB -> Linear conversion for accurate rich royal crimson & realistic tones!
    vec3 texLin = pow(max(baseSample.rgb, vec3(0.0)), vec3(2.2));
    vec3 albedo = texLin * u_baseColorFactor.rgb;
    float alpha = baseSample.a * u_baseColorFactor.a;

    if (u_alphaMode == 1 && alpha < u_alphaCutoff) {
        discard;
    }
    if (u_alphaMode == 2 && alpha < 0.01) {
        discard;
    }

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

    // 1. Directional Sun / Moon Light with PCF Soft Shadows
    vec3 L_sun = normalize(u_sunDir);
    float ndlSun = max(dot(N, L_sun), 0.0);
    float shadow = computeShadow(v_lightSpacePos, ndlSun);
    vec3 Lo = evalPBR(N, V, L_sun, u_sunColor * 2.15 * shadow, albedo, metallic, rough, F0);

    // 2. 8 Warm Wedding Chandelier, Dragon-Phoenix Gate, Foyer & Plaza Point Lights (glTF Y-up: X, Y=up, Z=-blenderY)
    vec3 ptPos[8];
    ptPos[0] = vec3(0.0, 4.10, 9.2);     // South Hall Chandelier
    ptPos[1] = vec3(0.0, 4.05, -0.4);    // Center Lotus Dome Chandelier
    ptPos[2] = vec3(0.0, 4.25, -8.8);    // Stage Main Warm Wash
    ptPos[3] = vec3(0.0, 3.80, 16.5);    // Dragon-Phoenix Gate Front Illumination
    ptPos[4] = vec3(-5.4, 3.85, 17.5);   // Sheltered Foyer QR Reception
    ptPos[5] = vec3(5.4, 3.85, 17.5);    // Sheltered Foyer Photobooth
    ptPos[6] = vec3(0.0, 5.20, 26.5);    // Central Wedding Plaza Gate & Bridal Car Wash
    ptPos[7] = vec3(-4.8, 4.00, 4.6);    // Banquet Wing Fill

    vec3 warmCol = vec3(1.0, 0.86, 0.64);
    for (int i = 0; i < 8; i++) {
        vec3 toL = ptPos[i] - v_worldPos;
        float dist = length(toL);
        if (dist > 34.0) continue;
        vec3 pL = toL / max(dist, 0.001);
        float atten = 1.0 / (1.0 + 0.055 * dist + 0.011 * dist * dist);
        float boost = (i == 3 || i == 6) ? (u_chandelierBoost * 1.45) : (u_chandelierBoost * 1.25);
        Lo += evalPBR(N, V, pL, warmCol * (3.4 * boost * atten), albedo, metallic, rough, F0);
    }

    // 3. Hemisphere Diffuse IBL + Specular Environment Reflection (Makes 24K Gold, Crystal & Glass Gleam!)
    float hemi = 0.5 + 0.5 * N.y;
    vec3 diffuseEnv = mix(u_ambientColor * 0.42, u_ambientColor * 1.15, hemi);
    vec3 F_ibl = fresnelSchlick(max(dot(N, V), 0.0), F0);
    vec3 kD_ibl = (vec3(1.0) - F_ibl) * (1.0 - metallic);
    vec3 R = reflect(-V, N);
    vec3 envSpec = sampleEnvIBL(R, rough) * F_ibl * mix(1.15, 0.22, rough);
    vec3 ambient = kD_ibl * albedo * diffuseEnv + envSpec;

    vec3 color = ambient + Lo;

    // 4. Emissive Contribution (LED Screens, City Skyscraper Windows, Street Lamps, Chandelier Flames, Starlight)
    vec3 emSample = (u_hasEmissiveTex == 1) ? pow(max(texture(u_emissiveTex, v_uv).rgb, vec3(0.0)), vec3(2.2)) : vec3(1.0);
    color += emSample * u_emissiveFactor * u_emissiveScale;

    // 5. Atmospheric Distance Fog (Seamless blend into Downtown City Horizon)
    float camDist = length(u_cameraPos - v_worldPos);
    float fogFactor = clamp(1.0 - exp(-pow(camDist * u_fogDensity, 2.0)), 0.0, 0.88);
    color = mix(color, u_fogColor, fogFactor);

    // 6. ACES Filmic Tone Mapping & sRGB Output Encoding
    vec3 a = color * (2.51 * color + 0.03);
    vec3 b = color * (2.43 * color + 0.59) + 0.14;
    color = clamp(a / b, 0.0, 1.0);
    color = pow(color, vec3(1.0 / 2.2));

    outColor = vec4(color, u_alphaMode == 2 ? alpha : 1.0);
}
`;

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

// ==================== MAIN WEBGL2 VIEWER ENGINE ====================
export class MayHenVirtualVenueViewer {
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

        const gl = canvas.getContext('webgl2', { antialias: true, alpha: false, powerPreference: 'high-performance' });
        if (!gl) {
            throw new Error('WEBGL2_NOT_SUPPORTED');
        }
        this.gl = gl;

        // Default arrival camera on Central Wedding Plaza looking straight at Sheltered Foyer & Dragon-Phoenix Gate!
        this.camera = {
            pos: [0.0, 1.68, 25.4],
            yaw: 0.0,
            pitch: 0.02,
            fovDeg: 58,
            freeFlyOverview: false,
        };
        this.keys = new Set();
        this.moveInput = { forward: 0, right: 0 };
        this.qualityTier = 'Balanced';
        this.dprCap = 1.25;
        this.timePreset = 'NIGHT_20H';
        this.liveStreamActive = false;

        this.nodes = [];
        this.meshes = [];
        this.skins = [];
        this.materials = [];
        this.textures = [];
        this.animations = [];
        this.ledMaterialIndices = [];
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

        this._initShaders();
        this._initShadowMap();
        this._initLiveStreamCanvas();
        this._bindInputs();
    }

    _compileProgram(vsSrc, fsSrc) {
        const gl = this.gl;
        const compile = (type, src) => {
            const s = gl.createShader(type);
            gl.shaderSource(s, src);
            gl.compileShader(s);
            if (!gl.getShaderParameter(s, gl.COMPILE_STATUS)) {
                throw new Error(gl.getShaderInfoLog(s));
            }
            return s;
        };
        const prog = gl.createProgram();
        gl.attachShader(prog, compile(gl.VERTEX_SHADER, vsSrc));
        gl.attachShader(prog, compile(gl.FRAGMENT_SHADER, fsSrc));
        gl.linkProgram(prog);
        if (!gl.getProgramParameter(prog, gl.LINK_STATUS)) {
            throw new Error(gl.getProgramInfoLog(prog));
        }
        return prog;
    }

    _initShaders() {
        const gl = this.gl;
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

        this.program = this._compileProgram(PBR_VERT_SRC, PBR_FRAG_SRC);
        const u = (name) => gl.getUniformLocation(this.program, name);
        this.uniforms = {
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
            u_baseTex: u('u_baseTex'),
            u_emissiveTex: u('u_emissiveTex'),
            u_normalTex: u('u_normalTex'),
            u_mrTex: u('u_mrTex'),
            u_shadowMap: u('u_shadowMap'),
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
        };
    }

    _initShadowMap() {
        const gl = this.gl;
        this.shadowSize = 2048;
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
    }

    _updateLiveStreamTexture(nowSec) {
        if (!this.liveStreamActive) return;
        const ctx = this.liveCtx;
        const w = 640, h = 360;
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

        ctx.fillStyle = '#C91D2E';
        ctx.fillRect(42, 36, 112, 28);
        ctx.fillStyle = '#FFFFFF';
        ctx.font = 'bold 13px "Segoe UI", system-ui, sans-serif';
        ctx.fillText('● TRỰC TIẾP', 51, 55);

        ctx.fillStyle = '#F7EFE6';
        ctx.font = 'bold 21px "Times New Roman", serif';
        ctx.textAlign = 'center';
        ctx.fillText('LỄ TÂN HÔN — CAO NHÂN & TRẦN THẢO', w / 2, 152);
        ctx.fillStyle = '#E8C680';
        ctx.font = '15px "Segoe UI", system-ui, sans-serif';
        ctx.fillText('Đang truyền hình trực tiếp sân khấu lên màn LED 16:9', w / 2, 196);
        ctx.fillStyle = '#CFC4B4';
        ctx.font = '13px monospace';
        ctx.fillText(`Timecode: ${nowSec.toFixed(1)}s  |  WebGL2 PBR VideoTexture`, w / 2, 246);
        ctx.textAlign = 'start';

        const gl = this.gl;
        gl.bindTexture(gl.TEXTURE_2D, this.liveTex);
        gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, this.liveCanvas);
    }

    async loadGLB() {
        const t0 = performance.now();
        this.onStatus('Đang tải Thành phố Trung tâm & Không gian Tiệc cưới 3D (.glb)...');
        const [glbResp, colResp] = await Promise.all([
            fetch(this.glbUrl),
            fetch(this.colliderUrl).catch(() => null),
        ]);
        if (!glbResp.ok) {
            throw new Error(`HTTP_${glbResp.status}`);
        }
        if (colResp && colResp.ok) {
            this.colliders = await colResp.json();
        }

        const buffer = await glbResp.arrayBuffer();
        this.metrics.glbSizeBytes = buffer.byteLength;

        const dv = new DataView(buffer);
        if (dv.getUint32(0, true) !== 0x46546C67) {
            throw new Error('INVALID_GLB_HEADER');
        }
        const jsonChunkLen = dv.getUint32(12, true);
        const gltf = JSON.parse(new TextDecoder('utf-8').decode(new Uint8Array(buffer, 20, jsonChunkLen)));
        const binChunkOffset = 20 + jsonChunkLen + 8;
        const binChunkLen = dv.getUint32(20 + jsonChunkLen, true);
        const binBuffer = buffer.slice(binChunkOffset, binChunkOffset + binChunkLen);

        this.onStatus('Đang giải mã PBR Normal/Emissive, khung xương 65-bone & bản đồ va chạm...');
        await this._buildTextures(gltf, binBuffer);
        this._buildMaterials(gltf);
        this._buildMeshes(gltf, binBuffer);
        this._buildNodes(gltf);
        this._buildSkins(gltf, binBuffer);
        this._buildAnimations(gltf, binBuffer);
        this._applyBusinessPhaseVisibility();

        this.metrics.loadTimeMs = Math.round(performance.now() - t0);
        this.onStatus('Sẵn sàng — Di chuyển bằng W/A/S/D trong khuôn viên tiệc cưới (đã bật giới hạn & va chạm)');
        this.resize();
        this.startLoop();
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
                const slice = new Uint8Array(binBuffer, bv.byteOffset || 0, bv.byteLength);
                const blob = new Blob([slice], { type: imgDef.mimeType || 'image/png' });
                return await createImageBitmap(blob, { imageOrientation: 'none' });
            }
            return null;
        }));

        this.textures = textures.map((texDef) => {
            const srcIdx = texDef.source ?? texDef.extensions?.EXT_texture_webp?.source;
            const bmp = srcIdx !== undefined ? decodedImages[srcIdx] : null;
            const tex = gl.createTexture();
            gl.bindTexture(gl.TEXTURE_2D, tex);
            if (bmp) {
                gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, bmp);
                gl.generateMipmap(gl.TEXTURE_2D);
                gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR_MIPMAP_LINEAR);
                gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR);
                gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.REPEAT);
                gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.REPEAT);
                if (anisoExt && maxAniso > 1) {
                    gl.texParameterf(gl.TEXTURE_2D, anisoExt.TEXTURE_MAX_ANISOTROPY_EXT, maxAniso);
                }
            }
            return tex;
        });
    }

    _buildMaterials(gltf) {
        this.materials = (gltf.materials || []).map((m, idx) => {
            const pbr = m.pbrMetallicRoughness || {};
            const baseColorFactor = pbr.baseColorFactor || [1.0, 1.0, 1.0, 1.0];
            const metallic = pbr.metallicFactor !== undefined ? pbr.metallicFactor : 0.0;
            const roughness = pbr.roughnessFactor !== undefined ? pbr.roughnessFactor : 0.65;
            const emissiveFactor = m.emissiveFactor || [0.0, 0.0, 0.0];
            const emStrength = m.extensions?.KHR_materials_emissive_strength?.emissiveStrength ?? 1.0;
            const scaledEmissive = emissiveFactor.map((v) => v * Math.min(emStrength, 2.6));

            const baseTexIdx = pbr.baseColorTexture ? pbr.baseColorTexture.index : -1;
            const emTexIdx = m.emissiveTexture ? m.emissiveTexture.index : -1;
            const normTexIdx = m.normalTexture ? m.normalTexture.index : -1;
            const mrTexIdx = pbr.metallicRoughnessTexture ? pbr.metallicRoughnessTexture.index : -1;
            const alphaModeStr = m.alphaMode || 'OPAQUE';
            const alphaMode = alphaModeStr === 'BLEND' ? 2 : (alphaModeStr === 'MASK' ? 1 : 0);

            if (m.name && m.name.includes('Mat_LED_Screen')) {
                this.ledMaterialIndices.push(idx);
            }
            const isCityNightMat = Boolean(m.name && (
                m.name.includes('Mat_City_Tower_Glass') ||
                m.name.includes('Mat_City_Shophouse_Facade') ||
                m.name.includes('Mat_City_Lamp_Glow') ||
                m.name.includes('Mat_City_Shopfront_Glass')
            ));
            const isShopfrontGlass = Boolean(m.name && m.name.includes('Mat_City_Shopfront_Glass'));
            const isPhotoMat = Boolean(m.name && m.name.includes('Mat_Couple_Photo'));
            const finalEmissive = isShopfrontGlass
                ? [Math.min(0.92, scaledEmissive[0] * 0.45), Math.min(0.68, scaledEmissive[1] * 0.42), Math.min(0.36, scaledEmissive[2] * 0.35)]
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
            baseTex: null, emissiveTex: null, normalTex: null, mrTex: null,
        };
    }

    _getAccessorData(gltf, binBuffer, accessorIdx) {
        const acc = gltf.accessors[accessorIdx];
        const bv = gltf.bufferViews[acc.bufferView];
        const byteOffset = (bv.byteOffset || 0) + (acc.byteOffset || 0);
        const numComps = { SCALAR: 1, VEC2: 2, VEC3: 3, VEC4: 4, MAT4: 16 }[acc.type] || 1;
        const count = acc.count * numComps;
        let TypedArr = Float32Array;
        if (acc.componentType === 5123) TypedArr = Uint16Array;
        else if (acc.componentType === 5125) TypedArr = Uint32Array;
        else if (acc.componentType === 5121) TypedArr = Uint8Array;
        return { array: new TypedArr(binBuffer, byteOffset, count), count: acc.count, componentType: acc.componentType };
    }

    _buildMeshes(gltf, binBuffer) {
        const gl = this.gl;
        let totalVerts = 0, totalTris = 0;

        this.meshes = (gltf.meshes || []).map((meshDef) => {
            const prims = (meshDef.primitives || []).map((prim) => {
                const vao = gl.createVertexArray();
                gl.bindVertexArray(vao);

                const posAcc = this._getAccessorData(gltf, binBuffer, prim.attributes.POSITION);
                totalVerts += posAcc.count;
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

                let indexCount = 0, indexType = gl.UNSIGNED_SHORT;
                if (prim.indices !== undefined) {
                    const idxAcc = this._getAccessorData(gltf, binBuffer, prim.indices);
                    const idxBuf = gl.createBuffer();
                    gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, idxBuf);
                    gl.bufferData(gl.ELEMENT_ARRAY_BUFFER, idxAcc.array, gl.STATIC_DRAW);
                    indexCount = idxAcc.count;
                    indexType = idxAcc.componentType;
                    totalTris += Math.floor(indexCount / 3);
                } else {
                    indexCount = posAcc.count;
                    totalTris += Math.floor(indexCount / 3);
                }

                gl.bindVertexArray(null);
                return {
                    vao, indexCount, indexType,
                    hasIndices: prim.indices !== undefined,
                    hasSkinAttrs,
                    materialIdx: prim.material !== undefined ? prim.material : -1,
                };
            });
            return { name: meshDef.name || '', primitives: prims };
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
            castsShadow: !(n.name && (n.name.startsWith('City_Master_') || n.name.startsWith('Stage_BeamCone') || n.name.startsWith('Stage_GoboLight'))),
        }));

        const hasParent = new Set();
        this.nodes.forEach((n) => n.children.forEach((c) => hasParent.add(c)));
        this.rootNodeIndices = this.nodes.map((_, i) => i).filter((i) => !hasParent.has(i));
        this.metrics.nodeCount = this.nodes.length;
        this._updateWorldMatrices();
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

        for (const n of this.nodes) {
            if (n.name.startsWith('NPC_Ceremony_')) {
                n.phaseHidden = !isCeremony;
            } else if (n.name.startsWith('NPC_Arrival_')) {
                n.phaseHidden = !isArrival;
            } else {
                n.phaseHidden = false;
            }
        }
    }

    _buildSkins(gltf, binBuffer) {
        this.skins = (gltf.skins || []).map((skinDef) => {
            const joints = skinDef.joints || [];
            const ibmAcc = skinDef.inverseBindMatrices !== undefined
                ? this._getAccessorData(gltf, binBuffer, skinDef.inverseBindMatrices).array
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
        const loopT = timeSec % 3.0;
        for (const anim of this.animations) {
            for (const ch of anim.channels) {
                const node = this.nodes[ch.targetNode];
                if (!node || !ch.sampler) continue;
                const times = ch.sampler.input;
                const vals = ch.sampler.output;
                if (!times.length) continue;
                let idx = 0;
                while (idx < times.length - 2 && loopT > times[idx + 1]) idx++;
                const t0 = times[idx], t1 = times[Math.min(idx + 1, times.length - 1)];
                const alpha = t1 > t0 ? Math.max(0, Math.min(1, (loopT - t0) / (t1 - t0))) : 0;
                if (ch.path === 'rotation') {
                    const o0 = idx * 4, o1 = Math.min(idx + 1, times.length - 1) * 4;
                    for (let k = 0; k < 4; k++) node.rotation[k] = vals[o0 + k] * (1 - alpha) + vals[o1 + k] * alpha;
                    const len = Math.hypot(node.rotation[0], node.rotation[1], node.rotation[2], node.rotation[3]) || 1;
                    for (let k = 0; k < 4; k++) node.rotation[k] /= len;
                } else if (ch.path === 'translation') {
                    const o0 = idx * 3, o1 = Math.min(idx + 1, times.length - 1) * 3;
                    for (let k = 0; k < 3; k++) node.translation[k] = vals[o0 + k] * (1 - alpha) + vals[o1 + k] * alpha;
                }
            }
        }
    }

    _updateWorldMatrices() {
        const visit = (nodeIdx, parentWorld) => {
            const node = this.nodes[nodeIdx];
            if (!node) return;
            if (node.matrix) node.localMat.set(node.matrix);
            else mat4FromTRS(node.localMat, node.translation, node.rotation, node.scale);
            if (parentWorld) mat4Multiply(node.worldMat, parentWorld, node.localMat);
            else node.worldMat.set(node.localMat);
            mat3FromMat4(node.normalMat, node.worldMat);
            for (const childIdx of node.children) visit(childIdx, node.worldMat);
        };
        for (const rIdx of this.rootNodeIndices) visit(rIdx, null);
    }

    setQualityTier(tier) {
        this.qualityTier = tier;
        this.metrics.qualityTier = tier;
        if (tier === 'High') this.dprCap = Math.min(window.devicePixelRatio || 1, 2.0);
        else if (tier === 'Lite') this.dprCap = 0.85;
        else this.dprCap = Math.min(window.devicePixelRatio || 1, 1.35);
        this.resize();
    }

    setTimePreset(preset) {
        this.timePreset = preset;
        this.metrics.timePreset = preset;
        this._applyBusinessPhaseVisibility();
    }

    setLiveStreamActive(active) {
        this.liveStreamActive = Boolean(active);
        this.metrics.liveStreamActive = this.liveStreamActive;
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
            overview_city: { pos: [-19.2, 23.5, 43.2], yaw: -0.44, pitch: -0.38, overview: true },
        };
        const p = presets[presetId] || presets.foyer_entrance;
        this.camera.pos = [...p.pos];
        this.camera.yaw = p.yaw;
        this.camera.pitch = p.pitch;
        this.camera.freeFlyOverview = Boolean(p.overview);
        this._detectActiveZone();
        this.onCameraPreset(presetId);
    }

    resize() {
        const rect = this.canvas.getBoundingClientRect();
        const w = Math.max(300, Math.round(rect.width * this.dprCap));
        const h = Math.max(200, Math.round(rect.height * this.dprCap));
        if (this.canvas.width !== w || this.canvas.height !== h) {
            this.canvas.width = w;
            this.canvas.height = h;
        }
        this.gl.viewport(0, 0, this.canvas.width, this.canvas.height);
    }

    _bindInputs() {
        window.addEventListener('resize', () => this.resize());
        window.addEventListener('keydown', (e) => {
            if (['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName)) return;
            this.keys.add(e.code);
        });
        window.addEventListener('keyup', (e) => this.keys.delete(e.code));

        let dragging = false, lastX = 0, lastY = 0;
        this.canvas.addEventListener('pointerdown', (e) => {
            dragging = true;
            lastX = e.clientX;
            lastY = e.clientY;
            this.canvas.setPointerCapture?.(e.pointerId);
        });
        this.canvas.addEventListener('pointermove', (e) => {
            if (!dragging) return;
            const dx = e.clientX - lastX;
            const dy = e.clientY - lastY;
            lastX = e.clientX;
            lastY = e.clientY;
            this.camera.yaw -= dx * 0.0042;
            this.camera.pitch = Math.max(-0.72, Math.min(0.68, this.camera.pitch - dy * 0.0035));
        });
        const stopDrag = () => { dragging = false; };
        this.canvas.addEventListener('pointerup', stopDrag);
        this.canvas.addEventListener('pointercancel', stopDrag);
    }

    // ==================== EXACT 2D SPATIAL COLLISION & BOUNDARY ENFORCEMENT ====================
    _resolveCollisions(nx, nz) {
        const col = this.colliders;
        if (!col) {
            return { x: Math.max(-13.2, Math.min(13.2, nx)), z: Math.max(-11.2, Math.min(28.0, nz)), hitLabel: null };
        }
        const r = col.playerRadius || 0.34;
        let x = nx, z = nz;
        let hitLabel = null;

        // 1. Hard Wedding Plaza Perimeter Fence Boundary (Never walk out into downtown city traffic!)
        const per = col.perimeter;
        if (x < per.minX) { x = per.minX; hitLabel = 'Ranh giới Hàng rào Tây khuôn viên tiệc cưới'; }
        if (x > per.maxX) { x = per.maxX; hitLabel = 'Ranh giới Hàng rào Đông khuôn viên tiệc cưới'; }
        if (z < per.minZ) { z = per.minZ; hitLabel = 'Ranh giới Phông hậu Sân khấu'; }
        if (z > per.maxZ) { z = per.maxZ; hitLabel = 'Ranh giới Cổng Quảng trường (giáp Đại lộ Thành phố)'; }

        // 2. Circle-vs-AABB Solid Obstacle Resolution (2 iterations for clean corner sliding)
        for (let iter = 0; iter < 2; iter++) {
            for (const box of (col.aabbs || [])) {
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
                        // Inside box fallback: push out nearest edge
                        const dl = Math.abs(x - box.minX), dr = Math.abs(box.maxX - x);
                        const dt = Math.abs(z - box.minZ), db = Math.abs(box.maxZ - z);
                        const m = Math.min(dl, dr, dt, db);
                        if (m === dl) x = box.minX - r;
                        else if (m === dr) x = box.maxX + r;
                        else if (m === dt) z = box.minZ - r;
                        else z = box.maxZ + r;
                    }
                    if (!hitLabel) hitLabel = box.label;
                }
            }
            // 3. Circle-vs-Circle Resolution (16 Banquet Tables + Chairs, Aisle Columns, Photo Easels)
            for (const cir of (col.circles || [])) {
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
                        // Dead-center fallback: eject cleanly along +X
                        x = cir.x + minD;
                    }
                    if (!hitLabel) hitLabel = cir.label;
                }
            }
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
        let fwd = this.moveInput.forward;
        let right = this.moveInput.right;
        if (this.keys.has('KeyW') || this.keys.has('ArrowUp')) fwd += 1;
        if (this.keys.has('KeyS') || this.keys.has('ArrowDown')) fwd -= 1;
        if (this.keys.has('KeyD') || this.keys.has('ArrowRight')) right += 1;
        if (this.keys.has('KeyA') || this.keys.has('ArrowLeft')) right -= 1;

        if (fwd === 0 && right === 0) return;

        // Exit aerial overview cleanly back to Plaza ground if user starts walking with WASD
        if (this.camera.freeFlyOverview) {
            this.goToPresetCamera('city_plaza');
            return;
        }

        const speed = 3.8 * dt;
        const sinY = Math.sin(this.camera.yaw);
        const cosY = Math.cos(this.camera.yaw);
        const targetX = this.camera.pos[0] + (-sinY * fwd + cosY * right) * speed;
        const targetZ = this.camera.pos[2] + (-cosY * fwd - sinY * right) * speed;

        const resolved = this._resolveCollisions(targetX, targetZ);
        this.camera.pos[0] = resolved.x;
        this.camera.pos[2] = resolved.z;

        const targetEyeY = (this.colliders?.eyeHeight || 1.62) + this._getGroundElevation(resolved.x, resolved.z);
        this.camera.pos[1] += (targetEyeY - this.camera.pos[1]) * Math.min(1.0, dt * 12.0);

        if (resolved.hitLabel) {
            const nowMs = performance.now();
            if (nowMs - this.lastBoundaryToastAt > 1800) {
                this.lastBoundaryToastAt = nowMs;
                this.onBoundaryHit(resolved.hitLabel);
            }
        }
        this._detectActiveZone();
    }

    // ==================== LIVE 2D INTERACTIVE CITY-CENTER MINIMAP ====================
    _renderMinimap() {
        const ctx = this.minimapCtx;
        if (!ctx || !this.minimapCanvas) return;
        const w = this.minimapCanvas.width;
        const h = this.minimapCanvas.height;

        // Map world region X ∈ [-24, +24], Z ∈ [-18, +38] (glTF Z = -blenderY: Stage at top Z=-11, City Blvd at bottom Z=+38)
        const toMx = (x) => ((x + 24) / 48) * w;
        const toMy = (z) => ((z + 18) / 56) * h;
        const scX = w / 48;
        const scY = h / 56;

        // City background & 4 surrounding boulevards
        ctx.fillStyle = '#151923';
        ctx.fillRect(0, 0, w, h);
        // Sidewalk belt
        ctx.fillStyle = '#33363F';
        ctx.fillRect(toMx(-17.6), toMy(-18.4), 35.2 * scX, 50.8 * scY);
        // Central Wedding Granite Plaza
        ctx.fillStyle = '#2B2421';
        ctx.fillRect(toMx(-14.2), toMy(-15.0), 28.4 * scX, 44.0 * scY);
        // Marquee Hall Interior
        ctx.fillStyle = '#1B2D1F';
        ctx.fillRect(toMx(-9.3), toMy(-12.0), 18.6 * scX, 25.5 * scY);
        // Sheltered Foyer Pavilion
        ctx.fillStyle = '#3A1C23';
        ctx.fillRect(toMx(-9.3), toMy(13.5), 18.6 * scX, 7.0 * scY);
        // Red Carpet Central Aisle
        ctx.fillStyle = '#8F162B';
        ctx.fillRect(toMx(-1.1), toMy(-8.5), 2.2 * scX, 37.0 * scY);
        // Ceremony Stage
        ctx.fillStyle = '#5D1020';
        ctx.fillRect(toMx(-5.8), toMy(-11.8), 11.6 * scX, 3.4 * scY);

        // Bridal Car outside South Gate
        ctx.fillStyle = '#FAF6F0';
        ctx.fillRect(toMx(-4.0), toMy(33.2), 4.8 * scX, 1.9 * scY);

        // 16 Round Banquet Tables
        ctx.fillStyle = 'rgba(248, 240, 224, 0.85)';
        for (const c of (this.colliders?.circles || [])) {
            if (c.r > 1.0) {
                ctx.beginPath();
                ctx.arc(toMx(c.x), toMy(c.z), c.r * scX * 0.72, 0, Math.PI * 2);
                ctx.fill();
            }
        }

        // Gold Dashed Walkable Perimeter Boundary (Shows exact movement boundary!)
        const per = this.colliders?.perimeter || { minX: -13.3, maxX: 13.3, minZ: -11.35, maxZ: 28.15 };
        ctx.strokeStyle = '#D4AF37';
        ctx.lineWidth = 1.6;
        ctx.setLineDash([4, 3]);
        ctx.strokeRect(toMx(per.minX), toMy(per.minZ), (per.maxX - per.minX) * scX, (per.maxZ - per.minZ) * scY);
        ctx.setLineDash([]);

        // Dragon-Phoenix Gate line (with portal gap)
        ctx.strokeStyle = '#FAF0DC';
        ctx.lineWidth = 2.4;
        ctx.beginPath();
        ctx.moveTo(toMx(-9.2), toMy(13.5)); ctx.lineTo(toMx(-1.6), toMy(13.5));
        ctx.moveTo(toMx(1.6), toMy(13.5)); ctx.lineTo(toMx(9.2), toMy(13.5));
        ctx.stroke();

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

        let lastTime = performance.now();
        let frameCounter = 0;
        let fpsAccum = 0;

        const renderFrame = (now) => {
            const dt = Math.min(0.1, (now - lastTime) / 1000);
            const frameMs = now - lastTime;
            lastTime = now;
            frameCounter++;
            fpsAccum += dt;

            this._stepMovement(dt);
            this._evaluateAnimations(now / 1000);
            this._updateWorldMatrices();
            this._updateSkins();
            this._updateLiveStreamTexture(now / 1000);

            const lp = this._getLightingParams();
            const useShadows = this.shadowSupported && this.qualityTier !== 'Lite';

            // ===== PASS 1: DIRECTIONAL SHADOW DEPTH MAP (2048x2048) =====
            if (useShadows) {
                const sLen = Math.hypot(lp.sunDir[0], lp.sunDir[1], lp.sunDir[2]) || 1;
                const sx = (lp.sunDir[0] / sLen) * 52.0;
                const sy = Math.max(18.0, (lp.sunDir[1] / sLen) * 52.0);
                const sz = (lp.sunDir[2] / sLen) * 52.0;
                mat4Ortho(lightProjMat, -36.0, 36.0, -36.0, 36.0, 4.0, 125.0);
                mat4LookAt(lightViewMat, [sx, sy, 6.0 + sz], [0.0, 1.5, 6.0], [0, 1, 0]);
                mat4Multiply(lightViewProjMat, lightProjMat, lightViewMat);

                gl.bindFramebuffer(gl.FRAMEBUFFER, this.shadowFbo);
                gl.viewport(0, 0, this.shadowSize, this.shadowSize);
                gl.clear(gl.DEPTH_BUFFER_BIT);
                gl.enable(gl.DEPTH_TEST);
                gl.depthMask(true);
                gl.disable(gl.BLEND);
                gl.useProgram(this.shadowProg);
                gl.uniformMatrix4fv(this.shadowUniforms.u_lightViewProj, false, lightViewProjMat);

                for (const node of this.nodes) {
                    if (node.meshIdx < 0 || node.hidden || node.phaseHidden || !node.castsShadow) continue;
                    const mesh = this.meshes[node.meshIdx];
                    if (!mesh) continue;
                    const skin = node.skinIdx >= 0 ? this.skins[node.skinIdx] : null;
                    if (skin) {
                        gl.uniform1i(this.shadowUniforms.u_isSkinned, 1);
                        gl.uniformMatrix4fv(this.shadowUniforms.u_jointMats, false, skin.jointMatrices);
                    } else {
                        gl.uniform1i(this.shadowUniforms.u_isSkinned, 0);
                        gl.uniformMatrix4fv(this.shadowUniforms.u_model, false, node.worldMat);
                    }
                    for (const prim of mesh.primitives) {
                        const mat = this.materials[prim.materialIdx] || this.defaultMaterial;
                        if (mat.alphaMode === 2) continue;
                        gl.bindVertexArray(prim.vao);
                        if (prim.hasIndices) gl.drawElements(gl.TRIANGLES, prim.indexCount, prim.indexType, 0);
                        else gl.drawArrays(gl.TRIANGLES, 0, prim.indexCount);
                    }
                }
                gl.bindFramebuffer(gl.FRAMEBUFFER, null);
                gl.viewport(0, 0, this.canvas.width, this.canvas.height);
            }

            // ===== PASS 2: CAMERA & PROCEDURAL 360° ATMOSPHERIC SKY DOME =====
            const aspect = this.canvas.width / Math.max(1, this.canvas.height);
            mat4Perspective(projMat, (this.camera.fovDeg * Math.PI) / 180, aspect, 0.14, 380.0);
            const cosP = Math.cos(this.camera.pitch), sinP = Math.sin(this.camera.pitch);
            const sinY = Math.sin(this.camera.yaw), cosY = Math.cos(this.camera.yaw);
            const target = [
                this.camera.pos[0] - sinY * cosP,
                this.camera.pos[1] + sinP,
                this.camera.pos[2] - cosY * cosP,
            ];
            mat4LookAt(viewMat, this.camera.pos, target, [0, 1, 0]);
            mat4Multiply(viewProjMat, projMat, viewMat);
            mat4Invert(invViewProjMat, viewProjMat);

            gl.clear(gl.DEPTH_BUFFER_BIT);
            gl.disable(gl.DEPTH_TEST);
            gl.depthMask(false);
            gl.useProgram(this.skyProg);
            gl.uniformMatrix4fv(this.skyUniforms.u_invViewProj, false, invViewProjMat);
            gl.uniform3fv(this.skyUniforms.u_cameraPos, this.camera.pos);
            gl.uniform3fv(this.skyUniforms.u_skyZenith, lp.skyZenith);
            gl.uniform3fv(this.skyUniforms.u_skyHorizon, lp.skyHorizon);
            gl.uniform3fv(this.skyUniforms.u_skyGlow, lp.skyGlow);
            gl.uniform3fv(this.skyUniforms.u_sunDir, lp.sunDir);
            gl.uniform3fv(this.skyUniforms.u_sunColor, lp.sunColor);
            gl.uniform1f(this.skyUniforms.u_starFactor, lp.starFactor);
            gl.bindVertexArray(this.skyVao);
            gl.drawArrays(gl.TRIANGLES, 0, 3);

            // ===== PASS 3: OPAQUE + ALPHA-BLEND COOK-TORRANCE GGX PBR RENDER =====
            gl.enable(gl.DEPTH_TEST);
            gl.depthMask(true);
            gl.disable(gl.CULL_FACE);
            gl.useProgram(this.program);
            gl.uniformMatrix4fv(this.uniforms.u_viewProj, false, viewProjMat);
            gl.uniformMatrix4fv(this.uniforms.u_lightViewProj, false, lightViewProjMat);
            gl.uniform3fv(this.uniforms.u_cameraPos, this.camera.pos);
            gl.uniform3fv(this.uniforms.u_ambientColor, lp.ambient);
            gl.uniform3fv(this.uniforms.u_skyZenith, lp.skyZenith);
            gl.uniform3fv(this.uniforms.u_skyHorizon, lp.skyHorizon);
            gl.uniform3fv(this.uniforms.u_fogColor, lp.fogColor);
            gl.uniform1f(this.uniforms.u_fogDensity, lp.fogDensity);
            gl.uniform3fv(this.uniforms.u_sunDir, lp.sunDir);
            gl.uniform3fv(this.uniforms.u_sunColor, lp.sunColor);
            gl.uniform1f(this.uniforms.u_chandelierBoost, lp.chandelierBoost);

            if (useShadows) {
                gl.activeTexture(gl.TEXTURE4);
                gl.bindTexture(gl.TEXTURE_2D, this.shadowTex);
                gl.uniform1i(this.uniforms.u_shadowMap, 4);
                gl.uniform1i(this.uniforms.u_hasShadowMap, 1);
            } else {
                gl.uniform1i(this.uniforms.u_hasShadowMap, 0);
            }

            let drawCalls = 0;
            const blendQueue = [];

            const drawPrimitive = (node, skin, prim, mat) => {
                if (skin) {
                    gl.uniform1i(this.uniforms.u_isSkinned, 1);
                    gl.uniformMatrix4fv(this.uniforms.u_jointMats, false, skin.jointMatrices);
                } else {
                    gl.uniform1i(this.uniforms.u_isSkinned, 0);
                    gl.uniformMatrix4fv(this.uniforms.u_model, false, node.worldMat);
                    gl.uniformMatrix3fv(this.uniforms.u_normalMat, false, node.normalMat);
                }
                const isAnyLedMat = this.ledMaterialIndices.includes(prim.materialIdx);
                const isLiveLed = this.liveStreamActive && isAnyLedMat;
                if (isAnyLedMat) {
                    // Matte black LED diode matrix prevents point lights from washing out screen text
                    gl.uniform4fv(this.uniforms.u_baseColorFactor, [0.05, 0.05, 0.05, 1.0]);
                    gl.uniform3fv(this.uniforms.u_emissiveFactor, isLiveLed ? [1.15, 1.15, 1.15] : [1.08, 1.08, 1.08]);
                    gl.uniform1f(this.uniforms.u_metallic, 0.0);
                    gl.uniform1f(this.uniforms.u_roughness, 0.88);
                } else {
                    gl.uniform4fv(this.uniforms.u_baseColorFactor, mat.baseColorFactor);
                    gl.uniform3fv(this.uniforms.u_emissiveFactor, mat.emissiveFactor);
                    gl.uniform1f(this.uniforms.u_metallic, mat.metallic);
                    gl.uniform1f(this.uniforms.u_roughness, mat.roughness);
                }
                gl.uniform1f(this.uniforms.u_normalScale, mat.normalScale);
                gl.uniform1f(this.uniforms.u_alphaCutoff, mat.alphaCutoff);
                gl.uniform1i(this.uniforms.u_alphaMode, mat.alphaMode);
                gl.uniform1f(this.uniforms.u_emissiveScale, mat.isCityNightMat ? lp.cityNightScale : 1.0);

                const activeBase = isLiveLed ? this.liveTex : mat.baseTex;
                if (activeBase) {
                    gl.activeTexture(gl.TEXTURE0);
                    gl.bindTexture(gl.TEXTURE_2D, activeBase);
                    gl.uniform1i(this.uniforms.u_baseTex, 0);
                    gl.uniform1i(this.uniforms.u_hasBaseTex, 1);
                } else {
                    gl.uniform1i(this.uniforms.u_hasBaseTex, 0);
                }

                const activeEm = isLiveLed ? this.liveTex : (isAnyLedMat ? (mat.emissiveTex || mat.baseTex) : mat.emissiveTex);
                if (activeEm) {
                    gl.activeTexture(gl.TEXTURE1);
                    gl.bindTexture(gl.TEXTURE_2D, activeEm);
                    gl.uniform1i(this.uniforms.u_emissiveTex, 1);
                    gl.uniform1i(this.uniforms.u_hasEmissiveTex, 1);
                } else {
                    gl.uniform1i(this.uniforms.u_hasEmissiveTex, 0);
                }

                if (mat.normalTex && this.qualityTier !== 'Lite') {
                    gl.activeTexture(gl.TEXTURE2);
                    gl.bindTexture(gl.TEXTURE_2D, mat.normalTex);
                    gl.uniform1i(this.uniforms.u_normalTex, 2);
                    gl.uniform1i(this.uniforms.u_hasNormalTex, 1);
                } else {
                    gl.uniform1i(this.uniforms.u_hasNormalTex, 0);
                }

                if (mat.mrTex) {
                    gl.activeTexture(gl.TEXTURE3);
                    gl.bindTexture(gl.TEXTURE_2D, mat.mrTex);
                    gl.uniform1i(this.uniforms.u_mrTex, 3);
                    gl.uniform1i(this.uniforms.u_hasMrTex, 1);
                } else {
                    gl.uniform1i(this.uniforms.u_hasMrTex, 0);
                }

                gl.bindVertexArray(prim.vao);
                if (prim.hasIndices) gl.drawElements(gl.TRIANGLES, prim.indexCount, prim.indexType, 0);
                else gl.drawArrays(gl.TRIANGLES, 0, prim.indexCount);
                drawCalls++;
            };

            gl.disable(gl.BLEND);
            for (const node of this.nodes) {
                if (node.meshIdx < 0 || node.hidden || node.phaseHidden) continue;
                const mesh = this.meshes[node.meshIdx];
                if (!mesh) continue;
                const skin = node.skinIdx >= 0 ? this.skins[node.skinIdx] : null;
                for (const prim of mesh.primitives) {
                    const mat = this.materials[prim.materialIdx] || this.defaultMaterial;
                    if (mat.alphaMode === 2) {
                        blendQueue.push({ node, skin, prim, mat });
                    } else {
                        drawPrimitive(node, skin, prim, mat);
                    }
                }
            }

            if (blendQueue.length > 0) {
                gl.enable(gl.BLEND);
                gl.blendFunc(gl.SRC_ALPHA, gl.ONE_MINUS_SRC_ALPHA);
                gl.depthMask(false);
                for (const item of blendQueue) {
                    drawPrimitive(item.node, item.skin, item.prim, item.mat);
                }
                gl.depthMask(true);
                gl.disable(gl.BLEND);
            }

            this._renderMinimap();
            this.metrics.drawCalls = drawCalls;

            if (fpsAccum >= 0.35) {
                this.metrics.fps = Math.min(120, Math.round(frameCounter / fpsAccum));
                this.metrics.frameTimeMs = Number((frameMs).toFixed(1));
                frameCounter = 0;
                fpsAccum = 0;
                window.__MAYHEN_3D_METRICS__ = { ...this.metrics };
                this.onMetrics(this.metrics);
            }
            requestAnimationFrame(renderFrame);
        };

        requestAnimationFrame(renderFrame);
    }
}
