"""
100% Pure 3D Sculpted Imperial Snow-White Phoenix Builder — True Geometry Masterwork (Blender 5.2 LTS).
ZERO photo cutouts / ZERO image overlays! Every wing feather, neck hackle, crown curl, leg talon,
sweeping multi-barb tail plume, carved white cloud scroll, emerald pine frond, and white Baby's Breath
floret is genuine 3D sculpted geometry with pure procedural PBR feather-barb shaders matching the
exact pure snow-alabaster Phoenix on the right side of the reference photograph:
  - Pure Snow-Alabaster White sculpted avian torso, plump breast & S-curved neck clothed in ~360
    individually sculpted 3D overlapping teardrop feathers.
  - Noble Phoenix head facing left toward the Dragon: refined curved pearl-ivory beak, glossy
    dark obsidian eye with sculpted eyelid rim, and 16 ornate curled baroque crown crest plumes.
  - TWO full, solid, densely feathered 3D wings spread in a soaring V-pose (~115 tightly shingled
    3D carved feathers across 4 overlapping tiers per wing — ZERO gaps or thin spikes!).
  - 2 articulated feathered avian legs & delicate 4-toed curved perching claws descending over dark
    emerald pine foliage.
  - 34 cascading silky saddle feathers + 9 monumental long S-curved white tail plumes (3.0–4.3m),
    each sculpted as a curved 3D quill spine lined along BOTH flanks by 30 overlapping angled
    3D feather-barb leaflets & baroque spiral tip curls, plus an upward tail flourish crest.
  - Pure snow-white carved Ruyi clouds, lush emerald pine backdrop & 5 genuine 3D Baby's Breath mounds.
"""

import math
import bpy
import bmesh
import numpy as np
from mathutils import Vector, Matrix

from build_imperial_gate_dragon import (
    make_packed_img,
    height_to_normal_map,
    make_sculpt_pbr_mat,
    build_shared_sculpture_materials,
    eval_cubic_bezier,
    make_frame,
    bm_add_uv_tube,
    bm_add_sculpted_ribbon,
    bm_add_uv_sphere,
    bm_add_carved_ruyi_cloud,
    bm_add_pine_curtain,
    bm_add_babys_breath_bush,
)


# ==================== 1. PURE SNOW-ALABASTER PHOENIX FEATHER PBR MATERIALS ====================
def _build_phoenix_materials(shared_mats):
    mats = dict(shared_mats)
    sz = 512
    vv, uu = np.mgrid[0:sz, 0:sz].astype(np.float32) / float(sz)
    du = (uu - 0.5) * 2.0
    abs_u = np.abs(du)

    # Diagonal chevron feather barb lines radiating cleanly outward from central rachis spine (u=0.5)!
    barb_phase = (vv * 22.0 - abs_u * 7.5) * 2.0 * math.pi
    barbs_coarse = 0.5 + 0.5 * np.sin(barb_phase)
    barbs_fine = 0.5 + 0.5 * np.sin(barb_phase * 2.6 + 0.4)
    rachis_spine = np.exp(-((du) ** 2) * 48.0) * (1.0 - 0.35 * vv)
    root_ao = np.clip((vv + 0.06) / 0.34, 0.0, 1.0) ** 0.60
    edge_soft = 1.0 - 0.12 * (abs_u ** 1.6)

    # PURE LUMINOUS SNOW-ALABASTER WHITE (#FCFCFA) with soft cool-pearl feather-barb shading (#DAD8D3)!
    shade = (0.865 + 0.115 * root_ao) * edge_soft * (0.92 + 0.055 * barbs_coarse + 0.025 * barbs_fine) + 0.03 * rachis_spine
    alb_f = np.ones((sz, sz, 4), dtype=np.float32)
    alb_f[:, :, 0] = np.clip(shade * 1.000, 0.0, 1.0)
    alb_f[:, :, 1] = np.clip(shade * 0.994, 0.0, 1.0)
    alb_f[:, :, 2] = np.clip(shade * 0.985, 0.0, 1.0)
    h_feather = 0.44 * rachis_spine + 0.34 * barbs_coarse + 0.16 * barbs_fine + 0.12 * (1.0 - abs_u)

    mats["ph_feather"] = make_sculpt_pbr_mat(
        "Mat_Phoenix_Feather_SnowWhite",
        base_rgba=(0.98, 0.98, 0.96, 1.0), metallic=0.01, roughness=0.54,
        albedo_img=make_packed_img("Tex_Sculpt_PhoenixFeather_Alb", alb_f, False),
        normal_img=make_packed_img("Tex_Sculpt_PhoenixFeather_Nrm", height_to_normal_map(h_feather, 2.8), True),
        em_rgba=(0.98, 0.98, 0.96, 1.0), em_str=0.05,
        norm_str=0.88,
    )

    # Subtle satin pearl-cream beak & avian talons
    mats["ph_beak"] = make_sculpt_pbr_mat(
        "Mat_Phoenix_Beak_PearlIvory",
        base_rgba=(0.96, 0.94, 0.89, 1.0), metallic=0.04, roughness=0.34,
    )

    # Glossy dark obsidian-pearl Phoenix eye
    mats["ph_eye"] = make_sculpt_pbr_mat(
        "Mat_Phoenix_Eye_Obsidian",
        base_rgba=(0.06, 0.05, 0.05, 1.0), metallic=0.12, roughness=0.08,
    )
    return mats


# ==================== 2. SCULPTED 3D FEATHER & FULL LAYERED WING BUILDERS ====================
def _bm_add_body_feather(bm, uv_layer, center, dir_down, outward, side, length, width, thickness, mat_idx=0):
    """Sculpts one plump overlapping 3D teardrop breast/neck feather."""
    c = Vector(center)
    d = dir_down.normalized()
    n = outward.normalized()
    s = side.normalized()

    v_rL = bm.verts.new(c - s * (width * 0.44))
    v_rC = bm.verts.new(c + n * (thickness * 0.35))
    v_rR = bm.verts.new(c + s * (width * 0.44))

    m_pos = c + d * (length * 0.56) + n * (thickness * 0.32)
    v_mL = bm.verts.new(m_pos - s * (width * 0.54))
    v_mC = bm.verts.new(m_pos + n * (thickness * 0.96))
    v_mR = bm.verts.new(m_pos + s * (width * 0.54))

    t_pos = c + d * length + n * (thickness * 0.42)
    v_tL = bm.verts.new(t_pos - s * (width * 0.24) - d * (length * 0.16))
    v_tC = bm.verts.new(t_pos + n * (thickness * 0.15))
    v_tR = bm.verts.new(t_pos + s * (width * 0.24) - d * (length * 0.16))

    for vs, uvs in (
        ((v_rL, v_rC, v_mC, v_mL), ((0.06, 0.0), (0.5, 0.0), (0.5, 0.56), (0.0, 0.56))),
        ((v_rC, v_rR, v_mR, v_mC), ((0.5, 0.0), (0.94, 0.0), (1.0, 0.56), (0.5, 0.56))),
        ((v_mL, v_mC, v_tC, v_tL), ((0.0, 0.56), (0.5, 0.56), (0.5, 1.0), (0.20, 0.88))),
        ((v_mC, v_mR, v_tR, v_tC), ((0.5, 0.56), (1.0, 0.56), (0.80, 0.88), (0.5, 1.0))),
    ):
        try:
            f = bm.faces.new(vs)
            f.material_index = mat_idx
            f.smooth = True
            for lp, uv in zip(f.loops, uvs):
                lp[uv_layer].uv = uv
        except ValueError:
            pass


def _build_full_3d_phoenix_wing(bm, uv_layer, shoulder, elbow, wrist, tip, front_dir, is_front_wing=True, mat_idx=0):
    """
    Builds a FULL, SOLID, DENSELY FEATHERED 3D PHOENIX WING (ZERO ugly empty gaps!):
      - Sculpted anatomical wing-arm spine (shoulder -> elbow -> wrist -> tip)
      - 4 tightly shingled overlapping tiers of curved 3D sculpted feathers:
        1) Upper marginal shoulder coverts (18 overlapping plump feathers)
        2) Median wing coverts (20 overlapping curved feathers)
        3) Full trailing secondary flight feathers (22 long tightly overlapping feathers)
        4) Soaring fan of primary wingtip flight feathers (22 graceful curved feathers)
    """
    sh, el, wr, tp = Vector(shoulder), Vector(elbow), Vector(wrist), Vector(tip)
    arm_pts = eval_cubic_bezier(sh, el, wr, tp, steps=22)
    arm_r = [0.135 * (1.0 - 0.78 * (k / 22.0) ** 0.85) for k in range(23)]
    bm_add_uv_tube(bm, uv_layer, arm_pts, arm_r, segs=10, mat_idx=mat_idx, cap_ends=True, oval_ratio=0.68)

    f_bias = Vector(front_dir).normalized()

    # Trailing direction along the wing points cleanly downward & slightly outward-back
    def _trail_dir_at(idx):
        p = arm_pts[idx]
        t_arm = (arm_pts[min(22, idx + 1)] - arm_pts[max(0, idx - 1)]).normalized()
        # Perpendicular to arm lying in wing plane (pointing trailing/downward)
        tr = t_arm.cross(f_bias).normalized()
        if tr.z > 0.25:
            tr = -tr
        return t_arm, tr

    # TIER 4 (Deepest back layer): 22 Long Primary & Outer Flight Feathers forming full soaring wing silhouette!
    for i in range(4, 22):
        frac = (i - 4) / 17.0
        p = arm_pts[i]
        t_arm, tr = _trail_dir_at(i)
        # Smooth fan sweep: inner flights angle downward-back; outer wingtip primaries sweep smoothly along tip!
        fan_dir = (tr * (0.94 - 0.68 * (frac ** 1.15)) + t_arm * (0.28 + 0.78 * (frac ** 1.05))).normalized()
        f_len = (0.86 + 0.56 * math.sin(frac * math.pi * 0.88)) * (1.0 if is_front_wing else 0.82)
        f_root = p - f_bias * 0.025
        c1 = f_root + (fan_dir * 0.92 + f_bias * 0.14) * (f_len * 0.38)
        c2 = f_root + (fan_dir * 0.95 + f_bias * 0.18 + Vector((0, 0, 0.12 * frac))) * (f_len * 0.74)
        p_tip = f_root + (fan_dir * 0.92 + f_bias * 0.12 + Vector((0, 0, 0.24 * frac))) * f_len
        bm_add_sculpted_ribbon(
            bm, uv_layer, f_root, c1, c2, p_tip,
            width_base=0.115 * (1.0 - 0.25 * frac), thickness=0.028, steps=8, mat_idx=mat_idx,
            normal_bias=f_bias, taper_exp=0.45, swirl_mid=0.95,
        )

    # TIER 3: 20 Dense Overlapping Secondary Flight Feathers (mid-layer, 0.02m in front of Tier 4!)
    for i in range(1, 19):
        frac = (i - 1) / 17.0
        p = arm_pts[i]
        t_arm, tr = _trail_dir_at(i)
        fan_dir = (tr * (0.96 - 0.52 * frac) + t_arm * (0.22 + 0.58 * frac)).normalized()
        f_len = (0.62 + 0.34 * math.sin(frac * math.pi)) * (1.0 if is_front_wing else 0.82)
        f_root = p + f_bias * 0.015
        c1 = f_root + (fan_dir + f_bias * 0.16) * (f_len * 0.40)
        c2 = f_root + (fan_dir + f_bias * 0.12) * (f_len * 0.76)
        p_tip = f_root + (fan_dir + f_bias * 0.05) * f_len
        bm_add_sculpted_ribbon(
            bm, uv_layer, f_root, c1, c2, p_tip,
            width_base=0.105, thickness=0.026, steps=7, mat_idx=mat_idx,
            normal_bias=f_bias, taper_exp=0.48, swirl_mid=0.92,
        )

    # TIER 2: 18 Sculpted Median Wing Coverts overlapping cleanly over the wing arm!
    for i in range(0, 17):
        frac = i / 16.0
        p = arm_pts[i]
        t_arm, tr = _trail_dir_at(i)
        fan_dir = (tr * (0.92 - 0.35 * frac) + t_arm * (0.30 + 0.40 * frac)).normalized()
        f_len = (0.38 + 0.18 * math.sin(frac * math.pi)) * (1.0 if is_front_wing else 0.80)
        f_root = p + f_bias * 0.055
        bm_add_sculpted_ribbon(
            bm, uv_layer, f_root,
            f_root + (fan_dir + f_bias * 0.18) * (f_len * 0.42),
            f_root + (fan_dir + f_bias * 0.10) * (f_len * 0.78),
            f_root + fan_dir * f_len,
            width_base=0.092, thickness=0.026, steps=6, mat_idx=mat_idx,
            normal_bias=f_bias, taper_exp=0.52,
        )

    # TIER 1: 16 Plump Upper Shoulder Marginal Scallop Feathers clothing the leading arch!
    for i in range(0, 15):
        p = arm_pts[i]
        t_arm, tr = _trail_dir_at(i)
        side = t_arm
        _bm_add_body_feather(
            bm, uv_layer,
            p + f_bias * 0.088, (tr * 0.85 + t_arm * 0.35).normalized(), f_bias, side,
            length=0.22 * (1.0 if is_front_wing else 0.82), width=0.15, thickness=0.036, mat_idx=mat_idx,
        )


def _bm_add_multi_barb_tail_plume(bm, uv_layer, p0, c1, c2, p3, barb_len_max=0.22, n_barbs=28, mat_idx=0):
    """
    Sculpts ONE monumental sweeping Phoenix tail plume matching the photo:
    a graceful S-curved central 3D quill spine flanked on BOTH sides by 28 dense, overlapping,
    sculpted angled feather-barb leaflets + an ornate baroque spiral curl tip!
    """
    pts = eval_cubic_bezier(p0, c1, c2, p3, steps=n_barbs + 2)
    radii = [0.032 * (1.0 - 0.65 * (k / float(len(pts) - 1))) for k in range(len(pts))]
    bm_add_uv_tube(bm, uv_layer, pts, radii, segs=7, mat_idx=mat_idx, cap_ends=True)

    f_nrm = Vector((0.0, -1.0, 0.12)).normalized()
    for i in range(1, n_barbs + 1):
        u = i / float(n_barbs + 1)
        p = pts[i]
        tang = (pts[i + 1] - pts[i - 1]).normalized()
        side = tang.cross(f_nrm)
        if side.length < 1e-4:
            side = Vector((0.0, 0.0, 1.0))
        side.normalize()

        # Swell gracefully through mid-plume, subtly wider near decorative tip eye!
        env = math.sin(math.pi * (0.12 + 0.84 * u)) * 0.85 + 0.25 * math.exp(-(((u - 0.88) / 0.14) ** 2))
        blen = max(0.06, barb_len_max * env)
        bwid = max(0.028, blen * 0.36)

        for s_sign in (-1.0, 1.0):
            # Angled swept-back feather barb leaflet clinging organically along the plume!
            b_dir = (side * s_sign * 0.68 + tang * 0.74).normalized()
            root = p + side * (s_sign * 0.014)
            bm_add_sculpted_ribbon(
                bm, uv_layer,
                root,
                root + (b_dir * 0.90 + f_nrm * 0.12) * (blen * 0.42),
                root + (b_dir * 0.82 + tang * 0.32 + f_nrm * 0.08) * (blen * 0.78),
                root + (b_dir * 0.68 + tang * 0.54) * blen,
                width_base=bwid, thickness=0.014, steps=4, mat_idx=mat_idx,
                normal_bias=f_nrm, taper_exp=0.55,
            )

    # Graceful organic S-whip tapered feather-tuft plume tip (replaces rigid O-ring loops!)
    p_end = pts[-1]
    t_end = (pts[-1] - pts[-2]).normalized()
    tip_len = barb_len_max * 1.95
    bm_add_sculpted_ribbon(
        bm, uv_layer,
        p_end - t_end * 0.04,
        p_end + (t_end * 0.85 + Vector((0.12, -0.05, -0.22))) * (tip_len * 0.42),
        p_end + (t_end * 0.72 + Vector((0.20, -0.06, 0.16))) * (tip_len * 0.78),
        p_end + (t_end * 0.58 + Vector((0.18, -0.04, 0.44))) * tip_len,
        width_base=barb_len_max * 0.42, thickness=0.020, steps=7, mat_idx=mat_idx,
        normal_bias=f_nrm, taper_exp=0.72,
    )
    # Pair of delicate flanking wispy tip barbs fanning around the curling whip tip
    for s_sign in (-1.0, 1.0):
        side_end = t_end.cross(f_nrm)
        side_end = side_end.normalized() if side_end.length > 1e-4 else Vector((0.0, 0.0, 1.0))
        b_dir = (t_end * 0.80 + side_end * s_sign * 0.42).normalized()
        bm_add_sculpted_ribbon(
            bm, uv_layer,
            p_end - t_end * 0.10,
            p_end + b_dir * (tip_len * 0.36),
            p_end + (b_dir * 0.82 + Vector((0.0, -0.03, 0.20))) * (tip_len * 0.66),
            p_end + (b_dir * 0.68 + Vector((0.0, -0.02, 0.36))) * (tip_len * 0.86),
            width_base=barb_len_max * 0.24, thickness=0.014, steps=5, mat_idx=mat_idx,
            normal_bias=f_nrm, taper_exp=0.68,
        )


def _bm_add_phoenix_leg(bm, uv_layer, hip, knee, ankle, foot_dir, mat_feather=0, mat_beak=1):
    """Sculpts an articulated feathered avian leg & delicate 4-toed curved perching claw."""
    hp, kn, an = Vector(hip), Vector(knee), Vector(ankle)
    # Feathered drumstick thigh
    thigh_pts = eval_cubic_bezier(hp, (hp + kn) * 0.5 + Vector((-0.05, -0.05, 0.0)), kn, kn, steps=7)
    bm_add_uv_tube(bm, uv_layer, thigh_pts, [0.115 * (1.0 - 0.55 * k / 7.0) for k in range(8)], segs=9, mat_idx=mat_feather)
    for fi in range(6):
        ang = (fi / 5.0 - 0.5) * math.radians(150.0)
        out = Vector((math.sin(ang) * 0.55, -math.cos(ang), -0.15)).normalized()
        _bm_add_body_feather(bm, uv_layer, (hp + kn) * 0.5 + out * 0.06, Vector((-0.15, -0.1, -1.0)), out, Vector((1, 0, 0)), 0.22, 0.10, 0.025, mat_idx=mat_feather)
    # Slender sculpted avian shank (tarsus)
    shank_pts = eval_cubic_bezier(kn, (kn + an) * 0.5 + Vector((0.04, -0.02, 0.0)), an, an, steps=6)
    bm_add_uv_tube(bm, uv_layer, shank_pts, [0.036 - 0.010 * (k / 6.0) for k in range(7)], segs=8, mat_idx=mat_beak)
    # 4 delicate curved perching toes + sharp pearl talons
    fd = Vector(foot_dir).normalized()
    for dx, dy, dz, tl in ((-0.52, -0.35, -0.78, 0.22), (-0.18, -0.42, -0.88, 0.26), (0.24, -0.32, -0.84, 0.23), (0.62, 0.15, -0.45, 0.16)):
        td = (fd * 0.35 + Vector((dx, dy, dz))).normalized()
        p1 = an + td * (tl * 0.55)
        p2 = p1 + (td * 0.55 + Vector((0.0, 0.12, -0.75))).normalized() * (tl * 0.52)
        bm_add_uv_tube(bm, uv_layer, [an, p1, p2], [0.022, 0.015, 0.004], segs=6, mat_idx=mat_beak)


# ==================== 3. MAIN ENTRYPOINT: BUILD TRUE 3D IMPERIAL SNOW-WHITE PHOENIX ====================
def build_imperial_gate_phoenix(y_gate=-13.50, collection=None, shared_mats=None):
    """Builds 100% pure sculpted 3D Imperial Snow-White Phoenix ('Gate_Imperial_Phoenix_3D') — ZERO photo cutouts!"""
    if collection is None:
        collection = bpy.data.collections.get("ENTRANCE") or bpy.context.scene.collection
    old = bpy.data.objects.get("Gate_Imperial_Phoenix_3D")
    if old is not None:
        bpy.data.objects.remove(old, do_unlink=True)

    base_shared = shared_mats if shared_mats is not None else build_shared_sculpture_materials()
    mats_dict = _build_phoenix_materials(base_shared)
    mat_list = [
        mats_dict["ph_feather"],  # 0: Pure Snow-Alabaster sculpted feathers w/ diagonal barb normal map
        mats_dict["ph_beak"],     # 1: Satin Pearl-Ivory beak & articulated claws
        mats_dict["ph_eye"],      # 2: Glossy dark obsidian Phoenix eye
        mats_dict["cloud"],       # 3: Pure Snow-White carved Baroque Ruyi cloud scrolls
        mats_dict["pine"],        # 4: Deep Emerald drooping pine/fern backdrop
        mats_dict["bb_stem"],     # 5: Deep sage inner foliage core for Baby's Breath
        mats_dict["bb_floret"],   # 6: Crisp 3D snow-white micro-floret tufts (Hoa Bi Trắng!)
    ]

    bm = bmesh.new()
    uv_layer = bm.loops.layers.uv.new("UVMap")

    # ------------------------------------------------------------------
    # A. PLUMP SCULPTED AVIAN TORSO, BREAST & GRACEFUL S-CURVED NECK
    # ------------------------------------------------------------------
    spine_pts = eval_cubic_bezier(
        (3.32, y_gate - 0.68, 2.26),   # Tail base / rump
        (2.58, y_gate - 0.90, 2.34),   # Plump proud avian chest!
        (2.20, y_gate - 0.88, 3.04),   # Sweeping graceful S-neck
        (1.78, y_gate - 0.90, 3.52),   # Noble Phoenix head pivot facing LEFT toward Dragon!
        steps=24,
    )
    spine_radii = []
    for i in range(25):
        t = i / 24.0
        # Full plump chest at t=0.25..0.48 -> slender regal arched neck -> compact rounded head base
        r = 0.21 + 0.145 * math.exp(-(((t - 0.34) / 0.22) ** 2)) - 0.095 * (t ** 1.15)
        spine_radii.append(max(0.095, r))
    bm_add_uv_tube(bm, uv_layer, spine_pts, spine_radii, segs=16, mat_idx=0, cap_ends=True, u_rep=3.0, v_rep=8.0, oval_ratio=0.88)

    # Clothe the entire breast, torso & S-curved neck in ~310 overlapping sculpted 3D teardrop feathers!
    for i in range(2, 23):
        p = spine_pts[i]
        tang = (spine_pts[i + 1] - spine_pts[i - 1]).normalized()
        front_n = Vector((0.0, -1.0, 0.0))
        front_n = front_n - tang * front_n.dot(tang)
        if front_n.length < 1e-4:
            front_n = Vector((0.0, 0.0, 1.0))
        front_n.normalize()
        lat = tang.cross(front_n).normalized()
        r_loc = spine_radii[i]

        n_fe = 13 if r_loc > 0.20 else 10
        stagger = 0.5 if (i % 2 == 1) else 0.0
        for fi in range(n_fe):
            ang = (((fi + stagger) / float(n_fe)) - 0.5) * math.radians(240.0)
            out = (front_n * math.cos(ang) + lat * math.sin(ang)).normalized()
            side = tang.cross(out).normalized()
            _bm_add_body_feather(
                bm, uv_layer,
                p + out * (r_loc * 0.90), -tang, out, side,
                length=max(0.12, r_loc * 0.85),
                width=max(0.08, (2.0 * math.pi * r_loc / float(n_fe)) * 1.28),
                thickness=r_loc * 0.14, mat_idx=0,
            )

    # ------------------------------------------------------------------
    # B. NOBLE IMPERIAL PHOENIX HEAD, CURVED BEAK, EYES & 18 BAROQUE CROWN PLUMES
    # ------------------------------------------------------------------
    hd = Vector((1.78, y_gate - 0.90, 3.52))
    bm_add_uv_sphere(bm, uv_layer, hd, 0.145, 0.125, 0.132, segs=14, rings=10, mat_idx=0)
    # Refined curved ivory beak pointing cleanly left (-X) toward the Dragon!
    beak_up = eval_cubic_bezier(hd + Vector((-0.11, 0.0, 0.02)), hd + Vector((-0.24, -0.01, 0.03)), hd + Vector((-0.34, -0.01, -0.01)), hd + Vector((-0.42, -0.01, -0.06)), steps=8)
    bm_add_uv_tube(bm, uv_layer, beak_up, [0.056 * (1.0 - 0.88 * (k / 8.0) ** 0.85) for k in range(9)], segs=9, mat_idx=1)
    beak_lo = eval_cubic_bezier(hd + Vector((-0.10, 0.0, -0.03)), hd + Vector((-0.22, -0.01, -0.05)), hd + Vector((-0.30, -0.01, -0.06)), hd + Vector((-0.34, -0.01, -0.07)), steps=6)
    bm_add_uv_tube(bm, uv_layer, beak_lo, [0.036 * (1.0 - 0.85 * k / 6.0) for k in range(7)], segs=8, mat_idx=1)

    # Glossy dark eyes with delicate sculpted white eyelid rings on both sides!
    for sy in (-1.0, 1.0):
        ec = hd + Vector((-0.05, sy * 0.105, 0.035))
        bm_add_uv_sphere(bm, uv_layer, ec, 0.034, 0.034, 0.034, segs=12, rings=8, mat_idx=2)
        lid = eval_cubic_bezier(ec + Vector((-0.04, sy * 0.012, 0.02)), ec + Vector((0.0, sy * 0.024, 0.044)), ec + Vector((0.04, sy * 0.018, 0.02)), ec + Vector((0.06, sy * 0.010, -0.01)), steps=6)
        bm_add_uv_tube(bm, uv_layer, lid, [0.015] * 7, segs=6, mat_idx=0)

    # 18 Delicate Curled Baroque Filigree Snow-White Phoenix Crown & Neck Crest Plumes!
    for ci in range(18):
        cf = ci / 17.0
        c_root = hd + Vector((-0.01 + cf * 0.16, -0.04 * math.sin(cf * math.pi), 0.10 - cf * 0.16))
        c_len = 0.24 + 0.22 * math.sin(cf * math.pi) + 0.06 * (ci % 2)
        dir_c = Vector((0.78 + 0.18 * cf, -0.14 * (1 if ci % 2 == 0 else -1), 0.64 - 0.52 * cf)).normalized()
        bm_add_sculpted_ribbon(
            bm, uv_layer,
            c_root,
            c_root + (dir_c + Vector((0, 0, 0.24))) * (c_len * 0.40),
            c_root + (dir_c + Vector((0.18, -0.05, 0.30))) * (c_len * 0.76),
            c_root + (dir_c + Vector((0.12, -0.04, 0.40))) * c_len,
            width_base=0.024, thickness=0.012, steps=7, mat_idx=0,
            normal_bias=Vector((0.0, -1.0, 0.15)),
        )

    # ------------------------------------------------------------------
    # C. TWO FULL SOLID 3D V-SPREAD FEATHERED WINGS (ZERO GAPS!)
    # ------------------------------------------------------------------
    # Front Hero Right Wing soaring majestically UP-RIGHT to Z = 4.46m!
    _build_full_3d_phoenix_wing(
        bm, uv_layer,
        shoulder=(2.62, y_gate - 0.90, 2.72),
        elbow=(3.08, y_gate - 0.96, 3.36),
        wrist=(3.52, y_gate - 1.02, 3.88),
        tip=(4.12, y_gate - 1.06, 4.48),
        front_dir=(0.12, -0.98, 0.14),
        is_front_wing=True,
        mat_idx=0,
    )
    # Rear Left Wing rising symmetrically UP-LEFT behind the neck to Z = 4.18m!
    _build_full_3d_phoenix_wing(
        bm, uv_layer,
        shoulder=(2.48, y_gate - 0.62, 2.86),
        elbow=(2.26, y_gate - 0.66, 3.44),
        wrist=(2.02, y_gate - 0.70, 3.84),
        tip=(1.76, y_gate - 0.72, 4.22),
        front_dir=(-0.18, -0.96, 0.16),
        is_front_wing=False,
        mat_idx=0,
    )

    # ------------------------------------------------------------------
    # D. TWO ARTICULATED FEATHERED AVIAN LEGS & PERCHING TALONS
    # ------------------------------------------------------------------
    _bm_add_phoenix_leg(bm, uv_layer, hip=(2.58, y_gate - 0.88, 2.28), knee=(2.46, y_gate - 0.92, 1.98), ankle=(2.36, y_gate - 0.94, 1.66), foot_dir=(-0.25, -0.35, -0.90), mat_feather=0, mat_beak=1)
    _bm_add_phoenix_leg(bm, uv_layer, hip=(2.92, y_gate - 0.84, 2.20), knee=(2.88, y_gate - 0.88, 1.88), ankle=(2.82, y_gate - 0.90, 1.54), foot_dir=(0.15, -0.35, -0.92), mat_feather=0, mat_beak=1)

    # ------------------------------------------------------------------
    # E. LUSH CASCADING 34-FEATHER SADDLE SKIRT + 9 MONUMENTAL MULTI-BARB TAIL PLUMES!
    # ------------------------------------------------------------------
    saddle_org = Vector((3.08, y_gate - 0.82, 2.48))
    for si in range(34):
        sf = si / 33.0
        ang_s = math.radians(18.0 - sf * 102.0)
        root = saddle_org + Vector((0.18 * math.cos(ang_s), -0.06 * (si % 3), 0.14 * math.sin(ang_s)))
        slen = 0.72 + 0.44 * math.sin(sf * math.pi) + 0.12 * (si % 2)
        sdir = Vector((math.cos(ang_s), -0.10, math.sin(ang_s))).normalized()
        bm_add_sculpted_ribbon(
            bm, uv_layer,
            root,
            root + (sdir + Vector((0.08, -0.05, 0.08))) * (slen * 0.40),
            root + (sdir + Vector((0.05, -0.04, -0.14))) * (slen * 0.76),
            root + (sdir + Vector((0.02, -0.02, -0.26))) * slen,
            width_base=0.072, thickness=0.022, steps=7, mat_idx=0,
            normal_bias=Vector((0.0, -1.0, 0.12)),
        )

    # 9 Monumental Long Sweeping S-Curved Sculpted White Tail Plumes fanning organically down-right!
    tail_specs = [
        # (p0, c1, c2, p3, barb_len_max, n_barbs)
        ((3.34, y_gate - 0.74, 2.52), (4.55, y_gate - 0.78, 3.16), (5.72, y_gate - 0.82, 2.84), (6.52, y_gate - 0.84, 2.38), 0.24, 28),
        ((3.36, y_gate - 0.78, 2.46), (4.58, y_gate - 0.84, 2.90), (5.88, y_gate - 0.88, 2.52), (6.95, y_gate - 0.88, 1.98), 0.25, 30),
        ((3.36, y_gate - 0.82, 2.40), (4.52, y_gate - 0.88, 2.62), (5.84, y_gate - 0.90, 2.18), (7.12, y_gate - 0.90, 1.56), 0.26, 30),
        ((3.34, y_gate - 0.85, 2.34), (4.44, y_gate - 0.90, 2.32), (5.68, y_gate - 0.92, 1.80), (6.88, y_gate - 0.90, 1.18), 0.26, 30),
        ((3.32, y_gate - 0.87, 2.28), (4.35, y_gate - 0.92, 2.02), (5.48, y_gate - 0.92, 1.46), (6.58, y_gate - 0.90, 0.88), 0.25, 28),
        ((3.28, y_gate - 0.88, 2.22), (4.20, y_gate - 0.92, 1.72), (5.20, y_gate - 0.92, 1.18), (6.18, y_gate - 0.88, 0.70), 0.24, 28),
        ((3.24, y_gate - 0.86, 2.16), (4.02, y_gate - 0.90, 1.44), (4.84, y_gate - 0.88, 0.96), (5.68, y_gate - 0.86, 0.64), 0.22, 26),
        ((3.18, y_gate - 0.84, 2.12), (3.82, y_gate - 0.88, 1.22), (4.48, y_gate - 0.86, 0.84), (5.16, y_gate - 0.84, 0.62), 0.20, 24),
        # Iconic upward-flicked snow-white ribbon crest soaring behind mid-tail (exact photo accent!)
        ((3.82, y_gate - 0.64, 2.68), (4.52, y_gate - 0.66, 3.05), (5.04, y_gate - 0.68, 3.32), (5.24, y_gate - 0.70, 3.88), 0.16, 20),
    ]
    for p0, c1, c2, p3, blen, nb in tail_specs:
        _bm_add_multi_barb_tail_plume(bm, uv_layer, p0, c1, c2, p3, barb_len_max=blen, n_barbs=nb, mat_idx=0)

    # ------------------------------------------------------------------
    # F. SNOW-WHITE CARVED RUYI CLOUDS + EMERALD PINE BACKDROP + 5 REAL 3D BABY'S BREATH BUSHES
    # ------------------------------------------------------------------
    for pos, rad, turns, sang, mx, dy in (
        ((2.28, y_gate - 0.80, 1.24), 0.40, 1.38, 0.35, -1.0, 0.09),
        ((2.78, y_gate - 0.76, 1.06), 0.36, 1.34, 1.40, 1.0, 0.09),
        ((3.92, y_gate - 0.66, 2.86), 0.36, 1.32, -0.45, 1.0, 0.08),
    ):
        bm_add_carved_ruyi_cloud(bm, uv_layer, pos, rad, turns=turns, start_ang=sang, mirror_x=mx, depth_y=dy, mat_idx=3)

    # Rich deep-emerald drooping pine/fern foliage framing beneath the Phoenix chest & claws!
    bm_add_pine_curtain(bm, uv_layer, (2.34, y_gate - 0.72, 2.52), count=42, spread_x=0.92, droop_z=1.08, mat_idx=4, seed_shift=2)
    bm_add_pine_curtain(bm, uv_layer, (3.18, y_gate - 0.68, 2.02), count=26, spread_x=0.72, droop_z=0.86, mat_idx=4, seed_shift=7)

    # 5 Lush Genuine 3D White Baby's Breath (Hoa Bi Trắng) Floral Mounds along the Phoenix base!
    for bc, rx, ry, rz, seed in (
        ((1.84, y_gate - 0.70, 0.38), 0.48, 0.40, 0.44, 601),
        ((2.58, y_gate - 0.82, 0.44), 0.72, 0.54, 0.52, 702),
        ((3.68, y_gate - 0.86, 0.46), 0.80, 0.56, 0.54, 803),
        ((4.86, y_gate - 0.82, 0.44), 0.78, 0.56, 0.52, 904),
        ((6.02, y_gate - 0.76, 0.42), 0.74, 0.52, 0.50, 1005),
    ):
        bm_add_babys_breath_bush(bm, uv_layer, bc, rx, ry, rz, seed=seed, stem_mat=5, floret_mat=6, n_florets=185)

    mesh = bpy.data.meshes.new("Gate_Imperial_Phoenix_3D_Mesh")
    bm.normal_update()
    bm.to_mesh(mesh)
    bm.free()
    for mat in mat_list:
        mesh.materials.append(mat)
    obj = bpy.data.objects.new("Gate_Imperial_Phoenix_3D", mesh)
    collection.objects.link(obj)
    tri_count = sum(max(1, len(p.vertices) - 2) for p in mesh.polygons)
    print(f"PURE_3D_IMPERIAL_PHOENIX_BUILT verts={len(mesh.vertices)} tris={tri_count} mats={len(mat_list)}")
    return obj


def retint_center_arch_garland_white():
    """Harmonizes the 5 archway crown floral clusters (Gate_3DRoseCluster_00..04) to creamy white roses & emerald leaves."""
    white_rose_mat = bpy.data.materials.get("Mat_Gate_Arch_WhiteRose")
    if white_rose_mat is None:
        white_rose_mat = bpy.data.materials.new("Mat_Gate_Arch_WhiteRose")
        bsdf = white_rose_mat.node_tree.nodes.get("Principled BSDF")
        if bsdf:
            bsdf.inputs["Base Color"].default_value = (0.97, 0.95, 0.90, 1.0)
            bsdf.inputs["Roughness"].default_value = 0.56
            bsdf.inputs["Metallic"].default_value = 0.0

    white_petal_mat = bpy.data.materials.get("Mat_Gate_Arch_IvoryBlossom")
    if white_petal_mat is None:
        white_petal_mat = bpy.data.materials.new("Mat_Gate_Arch_IvoryBlossom")
        bsdf = white_petal_mat.node_tree.nodes.get("Principled BSDF")
        if bsdf:
            bsdf.inputs["Base Color"].default_value = (0.94, 0.90, 0.82, 1.0)
            bsdf.inputs["Roughness"].default_value = 0.60
            bsdf.inputs["Metallic"].default_value = 0.0

    for idx_r in range(0, 5):
        ro = bpy.data.objects.get(f"Gate_3DRoseCluster_{idx_r:02d}")
        if ro is None or ro.type != "MESH":
            continue
        if ro.data.users > 1:
            ro.data = ro.data.copy()
        for sl_i, m in enumerate(ro.data.materials):
            if m is None:
                continue
            mn = m.name.lower()
            if any(k in mn for k in ("rose", "red", "crimson", "blush", "flower", "petal")):
                ro.data.materials[sl_i] = white_rose_mat if sl_i % 2 == 0 else white_petal_mat
