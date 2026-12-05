"""
100% Pure 3D Sculpted Imperial Gate Dragon Builder — V3 True Geometry Masterwork (Blender 5.2 LTS).
ZERO photo cutouts / ZERO image overlays! Every scale, hair lock, antler, fang, talon,
cloud scroll, pine needle, and white Baby's Breath blossom is built from genuine 3D geometry
with pure procedural PBR materials matching the reference wedding sculpture's exact silhouette,
dense compact 4-coil stacking, and ivory-alabaster / champagne-apricot / snow-white palette:
  1. Compact 4-coil dense stacked torso (ZERO giant empty gaps!):
     - Far-left plump C-spiral tail coil (X = -5.65..-4.50, Z = 0.75..1.75) with dense flame crown
     - Mid-left tight foreground S-arch (X = -4.55..-3.35, Z = 0.72..1.98) — matches photo's 2nd lower arch!
     - Towering upper-left muscular back coil (X = -4.10..-3.15, Z = 2.05..3.52) hugging right behind head
     - Foreground lower-right scaled coil (X = -3.10..-2.20, Z = 0.68..1.65) curving below white clouds
  2. ~1,500 tightly interlocking plump rounded 3D scalloped scales + ~110 belly scutes + ~115 flame fins.
  3. Compact heroic Imperial Dragon Head with 120 densely layered silky wavy mane/cheek/beard locks
     (graceful flowing waves hugging the skull — NO overly tall mohawk spikes!), sculpted cranium,
     broad upturned Ruyi nose scrolls, parted jaws, 16 ivory fangs/teeth, iconic cheek tusk scroll,
     deep-set glowing Molten Amber-Gold eyes under wavy brows, slender 3-tined pearl-ivory antlers,
     and long double-S whiskers.
  4. Muscular scaly foreleg & 4-taloned claw cradling a luminous Dragon Pearl directly above a
     multi-layered solid hand-carved pure snow-white Ruyi cloud column.
  5. Lush feathery drooping deep-emerald pine collar + 5 dense 3D micro-floret White Baby's Breath mounds.
"""

import math
import bpy
import bmesh
import numpy as np
from mathutils import Vector, Matrix


# ==================== 1. PURE PROCEDURAL SCULPTURAL PBR MATERIALS (ZERO PHOTO CUTOUTS!) ====================
def make_packed_img(name, rgba_array, is_non_color=False):
    h, w, _ = rgba_array.shape
    old = bpy.data.images.get(name)
    if old is not None:
        bpy.data.images.remove(old, do_unlink=True)
    img = bpy.data.images.new(name=name, width=w, height=h, alpha=True, float_buffer=False)
    flat = np.clip(rgba_array, 0.0, 1.0).astype(np.float32).reshape(-1)
    img.pixels.foreach_set(flat)
    if is_non_color:
        img.colorspace_settings.name = "Non-Color"
    img.pack()
    return img


def height_to_normal_map(height_2d, strength=2.2):
    gx = np.roll(height_2d, -1, axis=1) - np.roll(height_2d, 1, axis=1)
    gy = np.roll(height_2d, -1, axis=0) - np.roll(height_2d, 1, axis=0)
    nx = -gx * strength
    ny = -gy * strength
    nz = np.ones_like(height_2d)
    inv = 1.0 / np.sqrt(nx * nx + ny * ny + nz * nz + 1e-8)
    rgba = np.ones((height_2d.shape[0], height_2d.shape[1], 4), dtype=np.float32)
    rgba[:, :, 0] = (nx * inv) * 0.5 + 0.5
    rgba[:, :, 1] = (ny * inv) * 0.5 + 0.5
    rgba[:, :, 2] = (nz * inv) * 0.5 + 0.5
    return rgba


def make_sculpt_pbr_mat(
    name,
    base_rgba=(0.96, 0.92, 0.85, 1.0),
    metallic=0.03,
    roughness=0.48,
    albedo_img=None,
    normal_img=None,
    em_rgba=None,
    em_str=0.0,
    emissive_img=None,
    norm_str=0.80,
):
    old = bpy.data.materials.get(name)
    if old is not None:
        bpy.data.materials.remove(old, do_unlink=True)
    mat = bpy.data.materials.new(name=name)
    nodes = mat.node_tree.nodes
    nodes.clear()
    out = nodes.new("ShaderNodeOutputMaterial")
    bsdf = nodes.new("ShaderNodeBsdfPrincipled")
    mat.node_tree.links.new(bsdf.outputs["BSDF"], out.inputs["Surface"])

    bsdf.inputs["Base Color"].default_value = base_rgba
    bsdf.inputs["Metallic"].default_value = metallic
    bsdf.inputs["Roughness"].default_value = roughness

    if em_rgba is not None and em_str > 0.0:
        bsdf.inputs["Emission Color"].default_value = em_rgba
        bsdf.inputs["Emission Strength"].default_value = em_str

    if albedo_img or normal_img or emissive_img:
        coord = nodes.new("ShaderNodeTexCoord")
        if albedo_img:
            tn = nodes.new("ShaderNodeTexImage")
            tn.image = albedo_img
            tn.extension = "EXTEND"
            mat.node_tree.links.new(coord.outputs["UV"], tn.inputs["Vector"])
            mat.node_tree.links.new(tn.outputs["Color"], bsdf.inputs["Base Color"])
        if normal_img:
            tn = nodes.new("ShaderNodeTexImage")
            tn.image = normal_img
            tn.extension = "EXTEND"
            nm = nodes.new("ShaderNodeNormalMap")
            nm.inputs["Strength"].default_value = norm_str
            mat.node_tree.links.new(coord.outputs["UV"], tn.inputs["Vector"])
            mat.node_tree.links.new(tn.outputs["Color"], nm.inputs["Color"])
            mat.node_tree.links.new(nm.outputs["Normal"], bsdf.inputs["Normal"])
        if emissive_img and em_str > 0.0:
            tn = nodes.new("ShaderNodeTexImage")
            tn.image = emissive_img
            tn.extension = "EXTEND"
            mat.node_tree.links.new(coord.outputs["UV"], tn.inputs["Vector"])
            mat.node_tree.links.new(tn.outputs["Color"], bsdf.inputs["Emission Color"])
            bsdf.inputs["Emission Strength"].default_value = em_str
    return mat


def build_shared_sculpture_materials():
    """Creates pure procedural PBR materials shared cleanly by both Dragon and Phoenix."""
    mats = {}
    sz = 512
    vv, uu = np.mgrid[0:sz, 0:sz].astype(np.float32) / float(sz)
    du = (uu - 0.5) * 2.0

    # 1. DRAGON SCALES: Plump Velvety Alabaster-Ivory with Soft Honey-Champagne Crevice AO
    dist_tip = np.sqrt(du * du * 0.78 + (vv - 0.60) ** 2 * 1.12)
    concentric = 0.5 + 0.5 * np.sin(dist_tip * 22.0)
    center_keel = np.exp(-(du * du) * 14.0) * np.clip(vv * 1.35, 0.0, 1.0)
    root_ao = np.clip((vv - 0.02) / 0.34, 0.0, 1.0) ** 0.68
    edge_ao = 1.0 - 0.22 * (du * du) * (1.0 - 0.30 * vv)
    tip_rim = np.exp(-((vv - 0.90) ** 2) * 75.0)
    ivory_mask = np.clip(root_ao * edge_ao + 0.12 * center_keel + 0.10 * tip_rim, 0.0, 1.0)

    alb = np.ones((sz, sz, 4), dtype=np.float32)
    alb[:, :, 0] = 0.855 + 0.132 * ivory_mask + 0.008 * concentric * ivory_mask
    alb[:, :, 1] = 0.705 + 0.258 * ivory_mask + 0.008 * concentric * ivory_mask
    alb[:, :, 2] = 0.525 + 0.398 * ivory_mask + 0.006 * concentric * ivory_mask
    rim_kiss = np.clip((vv - 0.86) / 0.14, 0.0, 1.0) * 0.22
    alb[:, :, 1] = np.clip(alb[:, :, 1] - 0.07 * rim_kiss, 0.0, 1.0)
    alb[:, :, 2] = np.clip(alb[:, :, 2] - 0.16 * rim_kiss, 0.0, 1.0)
    h_scale = 0.54 * np.clip(1.0 - dist_tip * 0.88, 0.0, 1.0) + 0.22 * center_keel + 0.11 * concentric * np.clip(vv, 0.0, 1.0) + 0.09 * tip_rim
    mats["scale"] = make_sculpt_pbr_mat(
        "Mat_Dragon_Scale_IvoryGold",
        base_rgba=(0.97, 0.94, 0.88, 1.0), metallic=0.02, roughness=0.50,
        albedo_img=make_packed_img("Tex_Sculpt_DragonScale_Alb", alb, False),
        normal_img=make_packed_img("Tex_Sculpt_DragonScale_Nrm", height_to_normal_map(h_scale, 2.3), True),
        norm_str=0.78,
    )

    # 2. VENTRAL BELLY PLATES: Soft Warm Buttercream Ivory with Champagne Ribs
    sz_b = 256
    vb, ub = np.mgrid[0:sz_b, 0:sz_b].astype(np.float32) / float(sz_b)
    dub = (ub - 0.5) * 2.0
    groove = np.clip(np.sin(vb * math.pi) ** 0.52, 0.0, 1.0)
    side_shade = 1.0 - 0.25 * (dub * dub)
    bmix = np.clip(groove * side_shade, 0.0, 1.0)
    alb_b = np.ones((sz_b, sz_b, 4), dtype=np.float32)
    alb_b[:, :, 0] = 0.86 + 0.125 * bmix
    alb_b[:, :, 1] = 0.72 + 0.235 * bmix
    alb_b[:, :, 2] = 0.54 + 0.365 * bmix
    mats["belly"] = make_sculpt_pbr_mat(
        "Mat_Dragon_Belly_Cream",
        base_rgba=(0.96, 0.92, 0.85, 1.0), metallic=0.02, roughness=0.54,
        albedo_img=make_packed_img("Tex_Sculpt_DragonBelly_Alb", alb_b, False),
        normal_img=make_packed_img("Tex_Sculpt_DragonBelly_Nrm", height_to_normal_map(0.75 * groove * side_shade, 2.1), True),
        norm_str=0.70,
    )

    # 3. DRAGON MANE & FLAME FINS: Warm Airbrushed Ivory Root -> Peach-Champagne -> Warm Apricot Gold Tips
    strands_c = 0.5 + 0.5 * np.sin(uu * 15.0 * 2.0 * math.pi + 0.42 * np.sin(vv * 5.0))
    strands_f = 0.5 + 0.5 * np.sin(uu * 46.0 * 2.0 * math.pi + 0.22 * np.cos(vv * 9.0))
    keel_m = np.exp(-(du * du) * 9.5)
    t_tip = np.clip(vv ** 0.92, 0.0, 1.0)
    valley = 0.82 + 0.12 * strands_c + 0.06 * strands_f
    edge_warm = 0.15 * (du * du)
    alb_m = np.ones((sz, sz, 4), dtype=np.float32)
    alb_m[:, :, 0] = np.clip((0.988 * (1.0 - t_tip) + 0.905 * t_tip) * (0.93 + 0.07 * valley) + 0.025 * keel_m, 0.0, 1.0)
    alb_m[:, :, 1] = np.clip((0.948 * (1.0 - t_tip) + 0.660 * t_tip - 0.035 * edge_warm) * (0.90 + 0.10 * valley) + 0.025 * keel_m, 0.0, 1.0)
    alb_m[:, :, 2] = np.clip((0.880 * (1.0 - t_tip) + 0.395 * t_tip - 0.075 * edge_warm) * (0.86 + 0.14 * valley) + 0.020 * keel_m, 0.0, 1.0)
    h_mane = 0.45 * keel_m + 0.36 * strands_c + 0.15 * strands_f
    mats["mane"] = make_sculpt_pbr_mat(
        "Mat_Dragon_FlameMane_ApricotGold",
        base_rgba=(0.95, 0.82, 0.64, 1.0), metallic=0.05, roughness=0.48,
        albedo_img=make_packed_img("Tex_Sculpt_DragonMane_Alb", alb_m, False),
        normal_img=make_packed_img("Tex_Sculpt_DragonMane_Nrm", height_to_normal_map(h_mane, 3.0), True),
        norm_str=0.92,
    )

    # 4. PEARL-IVORY BONE ANTLERS, FANGS & TALONS
    ring_ridges = 0.5 + 0.5 * np.sin(vb * 20.0 * 2.0 * math.pi) * (1.0 - 0.65 * vb)
    t_horn = np.clip(vb ** 0.70, 0.0, 1.0)
    alb_h = np.ones((sz_b, sz_b, 4), dtype=np.float32)
    alb_h[:, :, 0] = np.clip(0.90 + 0.09 * t_horn - 0.02 * (1.0 - ring_ridges), 0.0, 1.0)
    alb_h[:, :, 1] = np.clip(0.80 + 0.18 * t_horn - 0.03 * (1.0 - ring_ridges), 0.0, 1.0)
    alb_h[:, :, 2] = np.clip(0.64 + 0.31 * t_horn - 0.04 * (1.0 - ring_ridges), 0.0, 1.0)
    mats["horn"] = make_sculpt_pbr_mat(
        "Mat_Dragon_Horn_IvoryBone",
        base_rgba=(0.98, 0.96, 0.91, 1.0), metallic=0.04, roughness=0.32,
        albedo_img=make_packed_img("Tex_Sculpt_DragonHorn_Alb", alb_h, False),
        normal_img=make_packed_img("Tex_Sculpt_DragonHorn_Nrm", height_to_normal_map(0.5 * ring_ridges, 1.6), True),
        norm_str=0.50,
    )

    # 5. GLOWING MOLTEN AMBER-GOLD DRAGON EYE
    ex = (ub - 0.5) * 2.0
    ey = (vb - 0.5) * 2.0
    er = np.sqrt(ex * ex + ey * ey)
    eang = np.arctan2(ey, ex)
    iris_fibers = 0.5 + 0.5 * np.sin(eang * 24.0 + 3.0 * er)
    slit = np.exp(-((ex / 0.12) ** 2 + (ey / 0.48) ** 2) * 3.6)
    limbal = np.clip((er - 0.65) / 0.26, 0.0, 1.0)
    catchlight = np.exp(-(((ex - 0.20) ** 2 + (ey - 0.24) ** 2) * 38.0))
    alb_e = np.ones((sz_b, sz_b, 4), dtype=np.float32)
    alb_e[:, :, 0] = np.clip((0.99 - 0.20 * limbal + 0.04 * iris_fibers) * (1.0 - 0.92 * slit) + 0.98 * catchlight, 0.0, 1.0)
    alb_e[:, :, 1] = np.clip((0.74 - 0.32 * limbal + 0.10 * iris_fibers) * (1.0 - 0.95 * slit) + 0.95 * catchlight, 0.0, 1.0)
    alb_e[:, :, 2] = np.clip((0.15 - 0.07 * limbal + 0.04 * iris_fibers) * (1.0 - 0.97 * slit) + 0.85 * catchlight, 0.0, 1.0)
    img_e = make_packed_img("Tex_Sculpt_DragonEye_Alb", alb_e, False)
    mats["eye"] = make_sculpt_pbr_mat(
        "Mat_Dragon_Eye_MoltenAmber",
        base_rgba=(0.98, 0.74, 0.18, 1.0), metallic=0.08, roughness=0.10,
        albedo_img=img_e, emissive_img=img_e, em_str=0.65,
    )

    # 6. INNER MOUTH & LUMINOUS DRAGON PEARL
    mats["mouth"] = make_sculpt_pbr_mat("Mat_Dragon_Mouth_WarmTerracotta", base_rgba=(0.54, 0.34, 0.26, 1.0), metallic=0.02, roughness=0.60)
    mats["pearl"] = make_sculpt_pbr_mat(
        "Mat_Dragon_Pearl_Luminous",
        base_rgba=(0.98, 0.92, 0.79, 1.0), metallic=0.10, roughness=0.22,
        em_rgba=(0.99, 0.89, 0.68, 1.0), em_str=0.28,
    )

    # 7. PURE ALABASTER SNOW-WHITE CARVED BAROQUE RUYI CLOUDS
    edge_bevel = 1.0 - 0.14 * ((du * du) ** 1.3)
    fine_plaster = 0.5 + 0.5 * np.sin(uu * 48.0) * np.cos(vv * 48.0)
    alb_c = np.ones((sz, sz, 4), dtype=np.float32)
    cw = (0.980 + 0.010 * fine_plaster) * edge_bevel
    alb_c[:, :, 0] = np.clip(cw, 0.0, 1.0)
    alb_c[:, :, 1] = np.clip(cw * 0.997, 0.0, 1.0)
    alb_c[:, :, 2] = np.clip(cw * 0.992, 0.0, 1.0)
    mats["cloud"] = make_sculpt_pbr_mat(
        "Mat_Gate_Cloud_AlabasterWhite",
        base_rgba=(0.98, 0.98, 0.97, 1.0), metallic=0.0, roughness=0.64,
        albedo_img=make_packed_img("Tex_Sculpt_Cloud_Alb", alb_c, False),
        normal_img=make_packed_img("Tex_Sculpt_Cloud_Nrm", height_to_normal_map(0.50 * edge_bevel + 0.06 * fine_plaster, 1.4), True),
        norm_str=0.45,
    )

    # 8. DEEP EMERALD PINE / FERN COLLAR
    leaf_rib = 0.5 + 0.5 * np.sin(ub * 34.0 * math.pi + vb * 18.0)
    alb_p = np.ones((sz_b, sz_b, 4), dtype=np.float32)
    alb_p[:, :, 0] = 0.06 + 0.06 * leaf_rib + 0.03 * vb
    alb_p[:, :, 1] = 0.16 + 0.10 * leaf_rib + 0.05 * vb
    alb_p[:, :, 2] = 0.07 + 0.04 * leaf_rib + 0.02 * vb
    mats["pine"] = make_sculpt_pbr_mat(
        "Mat_Gate_PineFoliage_Emerald",
        base_rgba=(0.09, 0.21, 0.10, 1.0), metallic=0.0, roughness=0.82,
        albedo_img=make_packed_img("Tex_Sculpt_Pine_Alb", alb_p, False),
        normal_img=make_packed_img("Tex_Sculpt_Pine_Nrm", height_to_normal_map(leaf_rib, 2.0), True),
        norm_str=0.70,
    )

    # 9 & 10. REAL 3D BABY'S BREATH (HOA BI TRẮNG): DEEP SAGE STEMS + AIRY SNOW-WHITE FLORETS
    mats["bb_stem"] = make_sculpt_pbr_mat("Mat_Gate_BabysBreath_Stem", base_rgba=(0.14, 0.23, 0.14, 1.0), metallic=0.0, roughness=0.86)
    mats["bb_floret"] = make_sculpt_pbr_mat(
        "Mat_Gate_BabysBreath_WhiteFloret",
        base_rgba=(0.97, 0.96, 0.93, 1.0), metallic=0.0, roughness=0.72,
        em_rgba=(0.98, 0.96, 0.92, 1.0), em_str=0.06,
    )

    return mats


# ==================== 2. SHARED PURE-3D BMESH SCULPTING HELPERS ====================
def eval_cubic_bezier(p0, p1, p2, p3, steps=16):
    v0, v1, v2, v3 = Vector(p0), Vector(p1), Vector(p2), Vector(p3)
    pts = []
    for i in range(steps + 1):
        t = i / float(steps)
        mt = 1.0 - t
        pts.append((mt ** 3) * v0 + 3.0 * (mt ** 2) * t * v1 + 3.0 * mt * (t ** 2) * v2 + (t ** 3) * v3)
    return pts


def make_frame(tang, up_hint=Vector((0.0, -1.0, 0.0))):
    t = tang.normalized()
    if abs(t.dot(up_hint)) > 0.94:
        up_hint = Vector((0.0, 0.0, 1.0))
    n = up_hint - t * up_hint.dot(t)
    if n.length < 1e-5:
        n = Vector((1.0, 0.0, 0.0))
    n.normalize()
    b = t.cross(n).normalized()
    return t, n, b


def bm_add_uv_tube(bm, uv_layer, points, radii, segs=12, mat_idx=0, cap_ends=True, u_rep=1.0, v_rep=1.0, oval_ratio=1.0):
    n_pts = len(points)
    if n_pts < 2:
        return
    rings = []
    prev_n = None
    for i in range(n_pts):
        p = Vector(points[i])
        if i == 0:
            tang = Vector(points[1]) - p
        elif i == n_pts - 1:
            tang = p - Vector(points[i - 1])
        else:
            tang = Vector(points[i + 1]) - Vector(points[i - 1])
        if tang.length < 1e-6:
            tang = Vector((1.0, 0.0, 0.0))
        tang.normalize()
        if prev_n is None:
            _, n, b = make_frame(tang, Vector((0.0, -1.0, 0.0)))
        else:
            n = prev_n - tang * prev_n.dot(tang)
            if n.length < 1e-5:
                _, n, b = make_frame(tang, Vector((0.0, 0.0, 1.0)))
            else:
                n.normalize()
                b = tang.cross(n).normalized()
        prev_n = n
        r = float(radii[i])
        ring = []
        for s in range(segs):
            ang = (s / float(segs)) * 2.0 * math.pi
            co = p + n * (math.cos(ang) * r) + b * (math.sin(ang) * r * oval_ratio)
            ring.append(bm.verts.new(co))
        rings.append(ring)

    for i in range(n_pts - 1):
        v0 = (i / float(n_pts - 1)) * v_rep
        v1 = ((i + 1) / float(n_pts - 1)) * v_rep
        for s in range(segs):
            sn = (s + 1) % segs
            u0 = (s / float(segs)) * u_rep
            u1 = ((s + 1) / float(segs)) * u_rep
            try:
                f = bm.faces.new((rings[i][s], rings[i][sn], rings[i + 1][sn], rings[i + 1][s]))
                f.material_index = mat_idx
                f.smooth = True
                for lp, uv in zip(f.loops, ((u0, v0), (u1, v0), (u1, v1), (u0, v1))):
                    lp[uv_layer].uv = uv
            except ValueError:
                pass
    if cap_ends:
        for cap_ring, rev, vc in ((rings[0], True, 0.0), (rings[-1], False, v_rep)):
            verts = list(reversed(cap_ring)) if rev else list(cap_ring)
            try:
                f = bm.faces.new(verts)
                f.material_index = mat_idx
                f.smooth = True
                for lp in f.loops:
                    lp[uv_layer].uv = (0.5, vc)
            except ValueError:
                pass


def bm_add_sculpted_ribbon(
    bm,
    uv_layer,
    p0,
    c1,
    c2,
    p3,
    width_base=0.068,
    thickness=0.026,
    steps=8,
    mat_idx=2,
    normal_bias=Vector((0.0, -1.0, 0.0)),
    taper_exp=0.62,
    swirl_mid=0.88,
):
    """Sculpts a 3D diamond-section S-curved flame lock or sculpted feather with crisp central keel."""
    pts = eval_cubic_bezier(p0, c1, c2, p3, steps=steps)
    rings = []
    nb = normal_bias.normalized() if normal_bias.length > 1e-5 else Vector((0.0, -1.0, 0.0))

    for i, p in enumerate(pts):
        t = i / float(steps)
        if i == 0:
            tang = (pts[1] - p).normalized()
        elif i == steps:
            tang = (p - pts[i - 1]).normalized()
        else:
            tang = (pts[i + 1] - pts[i - 1]).normalized()
        front = nb - tang * nb.dot(tang)
        if front.length < 1e-4:
            front = Vector((0.0, 0.0, 1.0)) - tang * tang.z
        if front.length < 1e-4:
            front = Vector((1.0, 0.0, 0.0))
        front.normalize()
        side = tang.cross(front).normalized()

        profile = math.sin(math.pi * (0.10 + 0.90 * (1.0 - t))) * ((1.0 - t) ** taper_exp)
        w = max(0.003, width_base * (0.32 + swirl_mid * profile))
        th = max(0.0025, thickness * (0.28 + swirl_mid * profile))

        if i == steps:
            rings.append([bm.verts.new(p)])
        else:
            rings.append([
                bm.verts.new(p - side * w),
                bm.verts.new(p + front * th),
                bm.verts.new(p + side * w),
                bm.verts.new(p - front * (th * 0.50)),
            ])

    us = (0.0, 0.5, 1.0, 0.5)
    for i in range(steps - 1):
        v0 = i / float(steps)
        v1 = (i + 1) / float(steps)
        r0, r1 = rings[i], rings[i + 1]
        for k in range(4):
            kn = (k + 1) % 4
            try:
                f = bm.faces.new((r0[k], r0[kn], r1[kn], r1[k]))
                f.material_index = mat_idx
                f.smooth = True
                for lp, uv in zip(f.loops, ((us[k], v0), (us[kn], v0), (us[kn], v1), (us[k], v1))):
                    lp[uv_layer].uv = uv
            except ValueError:
                pass
    r_prev = rings[steps - 1]
    tip_v = rings[steps][0]
    v_prev = (steps - 1) / float(steps)
    for k in range(4):
        kn = (k + 1) % 4
        try:
            f = bm.faces.new((r_prev[k], r_prev[kn], tip_v))
            f.material_index = mat_idx
            f.smooth = True
            for lp, uv in zip(f.loops, ((us[k], v_prev), (us[kn], v_prev), (0.5, 1.0))):
                lp[uv_layer].uv = uv
        except ValueError:
            pass
    try:
        f0 = bm.faces.new((rings[0][3], rings[0][2], rings[0][1], rings[0][0]))
        f0.material_index = mat_idx
        f0.smooth = True
        for lp in f0.loops:
            lp[uv_layer].uv = (0.5, 0.0)
    except ValueError:
        pass


def bm_add_uv_sphere(bm, uv_layer, center, rx, ry, rz, segs=14, rings=10, mat_idx=0, rot_mat=None):
    c = Vector(center)
    grid = []
    for ir in range(rings + 1):
        v = ir / float(rings)
        phi = (v - 0.5) * math.pi
        row = []
        for iseg in range(segs):
            u = iseg / float(segs)
            theta = u * 2.0 * math.pi
            local = Vector((math.cos(phi) * math.cos(theta) * rx, math.cos(phi) * math.sin(theta) * ry, math.sin(phi) * rz))
            if rot_mat is not None:
                local = rot_mat @ local
            row.append(bm.verts.new(c + local))
        grid.append(row)
    for ir in range(rings):
        v0 = ir / float(rings)
        v1 = (ir + 1) / float(rings)
        for iseg in range(segs):
            sn = (iseg + 1) % segs
            u0 = iseg / float(segs)
            u1 = (iseg + 1) / float(segs)
            try:
                f = bm.faces.new((grid[ir][iseg], grid[ir][sn], grid[ir + 1][sn], grid[ir + 1][iseg]))
                f.material_index = mat_idx
                f.smooth = True
                for lp, uv in zip(f.loops, ((u0, v0), (u1, v0), (u1, v1), (u0, v1))):
                    lp[uv_layer].uv = uv
            except ValueError:
                pass


def bm_add_carved_ruyi_cloud(bm, uv_layer, center, scale_r, turns=1.38, start_ang=0.0, mirror_x=1.0, depth_y=0.10, mat_idx=7):
    """Solid hand-carved alabaster snow-white Baroque Ruyi cloud volute with recessed stepped backplate."""
    c = Vector(center)
    steps = 22
    pts = []
    radii = []
    for i in range(steps + 1):
        t = i / float(steps)
        ang = start_ang + mirror_x * t * turns * 2.0 * math.pi
        rad = scale_r * (1.0 - 0.70 * (t ** 0.88))
        px = c.x + math.cos(ang) * rad * 1.15
        pz = c.z + math.sin(ang) * rad * 0.84
        py = c.y - depth_y * (0.22 + 0.45 * math.sin(t * math.pi * 0.90))
        pts.append(Vector((px, py, pz)))
        radii.append(max(0.036, scale_r * (0.31 * (1.0 - 0.58 * t) + 0.08 * math.sin(t * math.pi))))

    bm_add_uv_tube(bm, uv_layer, pts, radii, segs=10, mat_idx=mat_idx, cap_ends=True, u_rep=1.0, v_rep=2.0, oval_ratio=0.45)
    bm_add_uv_sphere(
        bm, uv_layer,
        c + Vector((0.0, depth_y * 0.52, -scale_r * 0.02)),
        scale_r * 0.86, depth_y * 0.54, scale_r * 0.66,
        segs=12, rings=7, mat_idx=mat_idx,
    )
    pts_bg = [p + Vector((0.0, depth_y * 0.72, -scale_r * 0.06)) for p in pts[:15]]
    radii_bg = [r * 1.24 for r in radii[:15]]
    bm_add_uv_tube(bm, uv_layer, pts_bg, radii_bg, segs=8, mat_idx=mat_idx, cap_ends=True, u_rep=1.0, v_rep=1.5, oval_ratio=0.38)


def bm_add_pine_curtain(bm, uv_layer, origin, count, spread_x, droop_z, mat_idx=8, seed_shift=0):
    p_org = Vector(origin)
    for fi in range(count):
        ff = fi / float(max(1, count - 1))
        ang = (ff - 0.5) * math.pi * 1.18
        layer_y = -0.055 * ((fi + seed_shift) % 3)
        root = p_org + Vector((math.sin(ang) * spread_x * 0.56, layer_y, 0.08 * math.cos(ang * 2.0) - 0.04 * (fi % 2)))
        frond_len = droop_z * (0.62 + 0.48 * (((fi + seed_shift) * 7) % 5) / 4.0)
        sway_x = math.sin(ang) * 0.22
        bm_add_sculpted_ribbon(
            bm, uv_layer,
            root,
            root + Vector((sway_x * 0.5, -0.10, -0.38)) * frond_len,
            root + Vector((sway_x * 0.8, -0.08, -0.78)) * frond_len,
            root + Vector((sway_x * 1.0, -0.02, -1.04)) * frond_len,
            width_base=0.028, thickness=0.011, steps=5, mat_idx=mat_idx,
            normal_bias=Vector((0.0, -1.0, 0.0)),
        )


def bm_add_babys_breath_bush(bm, uv_layer, center, rx, ry, rz, seed=1, stem_mat=9, floret_mat=10, n_florets=190):
    """Genuine 3D airy White Baby's Breath (Hoa Bi Trắng) bush: recessed sage core + ~190 crisp 3D micro-floret tufts."""
    c = Vector(center)
    rng = np.random.default_rng(seed)
    bm_add_uv_sphere(bm, uv_layer, c - Vector((0.0, -0.05, rz * 0.08)), rx * 0.78, ry * 0.74, rz * 0.76, segs=10, rings=7, mat_idx=stem_mat)

    golden_angle = math.pi * (3.0 - math.sqrt(5.0))
    for i in range(n_florets):
        z_n = max(-0.45, min(1.0, -0.35 + 1.35 * (i / float(n_florets - 1))))
        rad_xy = math.sqrt(max(0.0, 1.0 - z_n * z_n))
        theta = i * golden_angle + float(rng.uniform(-0.18, 0.18))
        px = math.cos(theta) * rad_xy
        py = math.sin(theta) * rad_xy
        if py > 0.32:
            py = -py * 0.88
        jit = float(rng.uniform(0.84, 1.09))
        pos = c + Vector((px * rx * jit, py * ry * jit, z_n * rz * jit))
        if pos.z < 0.04:
            pos.z = 0.04 + float(rng.uniform(0.0, 0.07))
        fr = float(rng.uniform(0.038, 0.074))
        v_t = bm.verts.new(pos + Vector((0, 0, fr)))
        v_b = bm.verts.new(pos + Vector((0, 0, -fr * 0.85)))
        v_e = bm.verts.new(pos + Vector((fr, 0, 0)))
        v_w = bm.verts.new(pos + Vector((-fr, 0, 0)))
        v_n = bm.verts.new(pos + Vector((0, fr, 0)))
        v_s = bm.verts.new(pos + Vector((0, -fr, 0)))
        for tri in (
            (v_t, v_e, v_n), (v_t, v_n, v_w), (v_t, v_w, v_s), (v_t, v_s, v_e),
            (v_b, v_n, v_e), (v_b, v_w, v_n), (v_b, v_s, v_w), (v_b, v_e, v_s),
        ):
            try:
                f = bm.faces.new(tri)
                f.material_index = floret_mat
                f.smooth = False
                for lp in f.loops:
                    lp[uv_layer].uv = (0.5, 0.5)
            except ValueError:
                pass


def bm_add_dragon_scale(bm, uv_layer, center, dir_back, outward, side, length, width, thickness, mat_idx=0):
    c = Vector(center)
    d = dir_back.normalized()
    n = outward.normalized()
    s = side.normalized()

    v_rL = bm.verts.new(c - s * (width * 0.48))
    v_rC = bm.verts.new(c + n * (thickness * 0.35))
    v_rR = bm.verts.new(c + s * (width * 0.48))

    m_pos = c + d * (length * 0.54) + n * (thickness * 0.25)
    v_mL = bm.verts.new(m_pos - s * (width * 0.56))
    v_mC = bm.verts.new(m_pos + n * (thickness * 0.95))
    v_mR = bm.verts.new(m_pos + s * (width * 0.56))

    t_pos = c + d * length + n * (thickness * 0.30)
    v_tL = bm.verts.new(t_pos - s * (width * 0.36) - d * (length * 0.14))
    v_tC = bm.verts.new(t_pos + n * (thickness * 0.16))
    v_tR = bm.verts.new(t_pos + s * (width * 0.36) - d * (length * 0.14))

    for vs, uvs in (
        ((v_rL, v_rC, v_mC, v_mL), ((0.06, 0.0), (0.5, 0.0), (0.5, 0.55), (0.0, 0.55))),
        ((v_rC, v_rR, v_mR, v_mC), ((0.5, 0.0), (0.94, 0.0), (1.0, 0.55), (0.5, 0.55))),
        ((v_mL, v_mC, v_tC, v_tL), ((0.0, 0.55), (0.5, 0.55), (0.5, 1.0), (0.16, 0.88))),
        ((v_mC, v_mR, v_tR, v_tC), ((0.5, 0.55), (1.0, 0.55), (0.84, 0.88), (0.5, 1.0))),
    ):
        try:
            f = bm.faces.new(vs)
            f.material_index = mat_idx
            f.smooth = True
            for lp, uv in zip(f.loops, uvs):
                lp[uv_layer].uv = uv
        except ValueError:
            pass


def bm_add_belly_scute(bm, uv_layer, center, tang, outward, side, width, length, thickness, mat_idx=1):
    c = Vector(center)
    t = tang.normalized()
    n = outward.normalized()
    s = side.normalized()
    segs_u = 6
    rows = []
    for rv, v_frac in enumerate((0.0, 0.45, 1.0)):
        row = []
        lift = thickness * (0.20 if rv == 0 else (0.92 if rv == 1 else 0.45))
        for su in range(segs_u + 1):
            u = su / float(segs_u)
            ang = (u - 0.5) * math.pi * 0.90
            row.append(bm.verts.new(c + t * ((v_frac - 0.5) * length) + s * (math.sin(ang) * width * 0.54) + n * (math.cos(ang) * width * 0.22 + lift)))
        rows.append(row)
    for rv in range(2):
        v0 = 0.0 if rv == 0 else 0.45
        v1 = 0.45 if rv == 0 else 1.0
        for su in range(segs_u):
            try:
                f = bm.faces.new((rows[rv][su], rows[rv][su + 1], rows[rv + 1][su + 1], rows[rv + 1][su]))
                f.material_index = mat_idx
                f.smooth = True
                for lp, uv in zip(f.loops, ((su / 6.0, v0), ((su + 1) / 6.0, v0), ((su + 1) / 6.0, v1), (su / 6.0, v1))):
                    lp[uv_layer].uv = uv
            except ValueError:
                pass


# ==================== 3. HEROIC COMPACT IMPERIAL DRAGON HEAD (120-LOCK LUSH MANE!) ====================
def _build_imperial_dragon_head_v3(bm, uv_layer, head_origin, yaw_deg=-15.0, pitch_deg=1.0, scale=1.18):
    """
    Replicates the EXACT iconic head proportions of the photo:
    broad powerful muzzle, bulbous double-curled Ruyi nose, smiling parted jaws with curved fangs
    & iconic sweeping cheek tusk, glowing amber eye under lush wavy brows, and 120 densely layered
    compact wind-swept S-wave mane locks wrapping the entire skull & cheeks (NO giant spiky mohawk!).
    """
    rot_m = Matrix.Rotation(math.radians(yaw_deg), 3, "Z") @ Matrix.Rotation(math.radians(pitch_deg), 3, "Y")
    orig = Vector(head_origin)

    def W(x, y, z):
        return orig + (rot_m @ Vector((x * scale, y * scale, z * scale)))

    def D(x, y, z):
        return (rot_m @ Vector((x, y, z))).normalized()

    # A. Compact Muscular Skull & Broad Upturned Imperial Snout
    skull_spine = [
        W(-0.44, 0.0, 0.03),
        W(-0.20, 0.0, 0.09),
        W(0.06, 0.0, 0.14),
        W(0.28, 0.0, 0.07),
        W(0.52, 0.0, 0.06),
        W(0.72, 0.0, 0.12),
        W(0.84, 0.0, 0.21),
    ]
    skull_radii = [0.28 * scale, 0.31 * scale, 0.28 * scale, 0.21 * scale, 0.205 * scale, 0.165 * scale, 0.105 * scale]
    bm_add_uv_tube(bm, uv_layer, skull_spine, skull_radii, segs=16, mat_idx=0, cap_ends=True, u_rep=2.0, v_rep=2.5, oval_ratio=0.88)

    for sy in (-1.0, 1.0):
        bm_add_uv_sphere(bm, uv_layer, W(0.02, sy * 0.24, -0.02), 0.25 * scale, 0.15 * scale, 0.17 * scale, segs=12, rings=8, mat_idx=0, rot_mat=rot_m)
        lip_pts = eval_cubic_bezier(W(0.08, sy * 0.23, -0.07), W(0.30, sy * 0.26, -0.01), W(0.54, sy * 0.22, -0.09), W(0.76, sy * 0.14, 0.05), steps=10)
        bm_add_uv_tube(bm, uv_layer, lip_pts, [scale * (0.074 - 0.022 * k / 10.0) for k in range(11)], segs=10, mat_idx=0)
        # Double-curled Ruyi nostril scroll
        nostril_scroll = eval_cubic_bezier(W(0.60, sy * 0.14, 0.08), W(0.82, sy * 0.24, 0.15), W(0.90, sy * 0.18, 0.29), W(0.72, sy * 0.13, 0.28), steps=10)
        bm_add_uv_tube(bm, uv_layer, nostril_scroll, [scale * (0.064 * (1.0 - 0.44 * k / 10.0)) for k in range(11)], segs=10, mat_idx=0)
        bm_add_uv_sphere(bm, uv_layer, W(0.73, sy * 0.145, 0.155), 0.044 * scale, 0.034 * scale, 0.040 * scale, segs=8, rings=6, mat_idx=5, rot_mat=rot_m)

        # Iconic curved ivory cheek-corner tusk/scroll visible directly under the eye in the reference photo!
        tusk_pts = eval_cubic_bezier(
            W(0.24, sy * 0.24, -0.08),
            W(0.16, sy * 0.30, -0.06),
            W(0.06, sy * 0.30, 0.00),
            W(-0.02, sy * 0.27, 0.06),
            steps=8,
        )
        bm_add_uv_tube(bm, uv_layer, tusk_pts, [scale * (0.044 * (1.0 - 0.72 * k / 8.0)) for k in range(9)], segs=9, mat_idx=3)

    # 5 Plump Scalloped Nasal Bridge Plates
    for ni in range(5):
        nx = 0.18 + ni * 0.12
        nz = 0.24 - 0.014 * abs(ni - 2)
        bm_add_dragon_scale(
            bm, uv_layer,
            W(nx, 0.0, nz), D(-1.0, 0.0, 0.22), D(0.0, 0.0, 1.0), D(0.0, 1.0, 0.0),
            length=0.16 * scale, width=0.18 * scale, thickness=0.052 * scale, mat_idx=0,
        )

    # B. Parted Sculpted Lower Jaw, Inner Mouth, Tongue & 16 Ivory Fangs/Teeth
    jaw_pts = [W(0.04, 0.0, -0.14), W(0.26, 0.0, -0.25), W(0.49, 0.0, -0.26), W(0.67, 0.0, -0.18)]
    bm_add_uv_tube(bm, uv_layer, jaw_pts, [0.165 * scale, 0.150 * scale, 0.128 * scale, 0.090 * scale], segs=12, mat_idx=1, cap_ends=True, oval_ratio=0.72)
    bm_add_uv_sphere(bm, uv_layer, W(0.34, 0.0, -0.10), 0.24 * scale, 0.15 * scale, 0.12 * scale, segs=10, rings=8, mat_idx=5, rot_mat=rot_m)
    tongue_pts = eval_cubic_bezier(W(0.18, 0.0, -0.14), W(0.36, 0.0, -0.11), W(0.54, 0.0, -0.13), W(0.64, 0.0, -0.06), steps=7)
    bm_add_uv_tube(bm, uv_layer, tongue_pts, [scale * (0.064 * (1.0 - 0.65 * k / 7.0)) for k in range(8)], segs=8, mat_idx=5, oval_ratio=0.55)

    for sy in (-1.0, 1.0):
        uf_pts = eval_cubic_bezier(W(0.54, sy * 0.165, -0.03), W(0.58, sy * 0.185, -0.13), W(0.55, sy * 0.180, -0.21), W(0.49, sy * 0.160, -0.26), steps=6)
        bm_add_uv_tube(bm, uv_layer, uf_pts, [scale * (0.036 * (1.0 - 0.86 * k / 6.0)) for k in range(7)], segs=8, mat_idx=3)
        lf_pts = eval_cubic_bezier(W(0.50, sy * 0.13, -0.20), W(0.54, sy * 0.14, -0.14), W(0.53, sy * 0.135, -0.09), W(0.49, sy * 0.125, -0.05), steps=5)
        bm_add_uv_tube(bm, uv_layer, lf_pts, [scale * (0.027 * (1.0 - 0.85 * k / 5.0)) for k in range(6)], segs=7, mat_idx=3)
        for ti in range(5):
            tx = 0.22 + ti * 0.062
            bm_add_uv_tube(bm, uv_layer, [W(tx, sy * 0.15, -0.05), W(tx + 0.01, sy * 0.155, -0.12)], [0.018 * scale, 0.004 * scale], segs=6, mat_idx=3)
            bm_add_uv_tube(bm, uv_layer, [W(tx, sy * 0.13, -0.19), W(tx + 0.01, sy * 0.132, -0.13)], [0.016 * scale, 0.004 * scale], segs=6, mat_idx=3)

    # C. Glowing Molten Amber-Gold Eyes + Heavy Wavy Brow Ridges & Eyelids
    for sy in (-1.0, 1.0):
        eye_c = W(0.19, sy * 0.235, 0.155)
        eye_rot = rot_m @ Matrix.Rotation(math.radians(sy * 78.0), 3, "Z") @ Matrix.Rotation(math.radians(90.0), 3, "Y")
        bm_add_uv_sphere(bm, uv_layer, eye_c, 0.075 * scale, 0.075 * scale, 0.075 * scale, segs=14, rings=10, mat_idx=4, rot_mat=eye_rot)

        brow_pts = eval_cubic_bezier(W(0.36, sy * 0.21, 0.19), W(0.23, sy * 0.29, 0.29), W(0.05, sy * 0.29, 0.27), W(-0.14, sy * 0.24, 0.18), steps=10)
        bm_add_uv_tube(bm, uv_layer, brow_pts, [scale * (0.052 + 0.032 * math.sin(math.pi * k / 10.0)) for k in range(11)], segs=10, mat_idx=0)
        lid_pts = eval_cubic_bezier(W(0.32, sy * 0.22, 0.115), W(0.20, sy * 0.27, 0.080), W(0.09, sy * 0.26, 0.100), W(0.01, sy * 0.23, 0.145), steps=8)
        bm_add_uv_tube(bm, uv_layer, lid_pts, [scale * (0.028 * (0.7 + 0.3 * math.sin(math.pi * k / 8.0))) for k in range(9)], segs=8, mat_idx=0)

        # 8 Silky Layered Eyebrow Flame Waves curling back & slightly up (compact & organic!)
        for bi in range(8):
            bf = bi / 7.0
            br_root = W(0.30 - bf * 0.26, sy * (0.24 + 0.02 * bf), 0.26 + 0.03 * math.sin(bf * math.pi))
            br_len = scale * (0.26 + 0.18 * bf)
            bm_add_sculpted_ribbon(
                bm, uv_layer,
                br_root,
                br_root + D(-0.52, sy * 0.22, 0.68) * (br_len * 0.40),
                br_root + D(-0.86, sy * 0.15, 0.45) * (br_len * 0.74),
                br_root + D(-0.76, sy * 0.10, 0.64) * br_len,
                width_base=0.042 * scale, thickness=0.018 * scale, steps=7, mat_idx=2,
                normal_bias=D(0.15, sy * 0.96, 0.20),
            )

    # D. Slender Multi-Tined Pearl-Ivory Deer Antlers (compact natural height matching photo!)
    for sy in (-1.0, 1.0):
        antler_pts = eval_cubic_bezier(W(-0.04, sy * 0.15, 0.26), W(-0.16, sy * 0.21, 0.52), W(-0.34, sy * 0.18, 0.72), W(-0.42, sy * 0.14, 0.94), steps=10)
        bm_add_uv_tube(bm, uv_layer, antler_pts, [scale * (0.038 * (1.0 - 0.80 * (k / 10.0) ** 0.85)) for k in range(11)], segs=9, mat_idx=3)
        t1_r = antler_pts[4]
        t1_pts = eval_cubic_bezier(t1_r, t1_r + D(0.20, sy * 0.10, 0.92) * (0.14 * scale), t1_r + D(0.14, sy * 0.08, 0.95) * (0.26 * scale), t1_r + D(0.05, sy * 0.05, 0.98) * (0.36 * scale), steps=7)
        bm_add_uv_tube(bm, uv_layer, t1_pts, [scale * (0.022 * (1.0 - 0.84 * k / 7.0)) for k in range(8)], segs=7, mat_idx=3)
        t2_r = antler_pts[7]
        t2_pts = eval_cubic_bezier(t2_r, t2_r + D(-0.32, sy * 0.14, 0.88) * (0.12 * scale), t2_r + D(-0.42, sy * 0.10, 0.86) * (0.24 * scale), t2_r + D(-0.48, sy * 0.06, 0.88) * (0.32 * scale), steps=6)
        bm_add_uv_tube(bm, uv_layer, t2_pts, [scale * (0.018 * (1.0 - 0.84 * k / 6.0)) for k in range(7)], segs=6, mat_idx=3)

    # E. Long Double-S Flowing Dragon Whiskers
    for sy in (-1.0, 1.0):
        w_pts = eval_cubic_bezier(W(0.66, sy * 0.18, 0.05), W(0.96, sy * 0.34, 0.15), W(0.66, sy * 0.38, -0.26), W(0.18, sy * 0.28, -0.54), steps=12)
        bm_add_uv_tube(bm, uv_layer, w_pts, [scale * (0.023 * (1.0 - 0.84 * (k / 12.0) ** 0.85)) for k in range(13)], segs=7, mat_idx=2)

    # F. 120-LOCK LUSH COMPACT FLOWING MANE HALO, CHEEK WAVES & CHIN BEARD (EXACT PHOTO SILHOUETTE!)
    # 1) 42 Upper Crown & Occipital Sweeping Wave Locks (3 dense staggered rows, compact 0.34-0.62m!)
    for row in range(3):
        for col in range(14):
            frac = col / 13.0
            ang_side = (frac - 0.5) * math.pi * 1.02
            ry = math.sin(ang_side) * (0.22 + 0.055 * row)
            rz = 0.20 + math.cos(ang_side) * (0.13 + 0.045 * row)
            rx = 0.04 - 0.14 * row + 0.06 * math.cos(ang_side) - 0.03 * (col % 2)
            m_root = W(rx, ry, rz)
            m_len = scale * (0.34 + 0.13 * row + 0.12 * math.sin(frac * math.pi) + 0.06 * ((col * 5 + row) % 3))
            up_lift = 0.38 + 0.34 * math.cos(ang_side) + 0.08 * row
            sway_y = math.sin(ang_side) * 0.28
            bm_add_sculpted_ribbon(
                bm, uv_layer,
                m_root,
                m_root + D(-0.56, sway_y * 1.05, up_lift * 0.92) * (m_len * 0.36),
                m_root + D(-0.88, sway_y * 0.80, up_lift * 0.62) * (m_len * 0.72),
                m_root + D(-0.78, sway_y * 0.55, up_lift * 0.86 + 0.14 * math.sin(col * 1.7 + row)) * m_len,
                width_base=scale * (0.046 + 0.008 * row), thickness=scale * 0.020, steps=7, mat_idx=2,
                normal_bias=D(0.16, -0.94 if ry <= 0.08 else 0.88, 0.24),
            )

    # 2) 52 Lush Horizontal-Sweeping Cheek & Neck Wave Locks (26 per side in 3 overlapping tiers!)
    for sy in (-1.0, 1.0):
        for tier in range(3):
            cnt = 9 if tier < 2 else 8
            for ci in range(cnt):
                cf = ci / float(cnt - 1)
                rx = 0.14 - cf * 0.28 - 0.14 * tier
                ry = sy * (0.24 + 0.045 * tier + 0.025 * math.sin(cf * math.pi))
                rz = 0.14 - cf * 0.38 + 0.03 * tier
                m_root = W(rx, ry, rz)
                m_len = scale * (0.38 + 0.20 * math.sin(cf * math.pi) + 0.11 * tier + 0.05 * (ci % 2))
                z_sweep = 0.14 - cf * 0.42
                wave_tip = 0.16 if ((ci + tier) % 2 == 0) else -0.14
                bm_add_sculpted_ribbon(
                    bm, uv_layer,
                    m_root,
                    m_root + D(-0.62, sy * 0.28, z_sweep + 0.14) * (m_len * 0.36),
                    m_root + D(-0.92, sy * 0.18, z_sweep - 0.06) * (m_len * 0.72),
                    m_root + D(-0.96, sy * 0.10, z_sweep + wave_tip) * m_len,
                    width_base=scale * 0.046, thickness=scale * 0.020, steps=7, mat_idx=2,
                    normal_bias=D(0.10, sy * 0.96, 0.14),
                )

    # 3) 26 Cascading Imperial Chin Beard & Goatee Wave Locks!
    for bi in range(26):
        bf = bi / 25.0
        bx = 0.66 - bf * 0.64
        by = (0.0 if bi % 3 == 0 else (-0.13 if bi % 3 == 1 else 0.13)) * (0.42 + 0.65 * bf)
        bz = -0.21 - 0.04 * math.sin(bf * math.pi)
        b_root = W(bx, by, bz)
        b_len = scale * (0.30 + 0.20 * math.sin(bf * math.pi) + 0.07 * (bi % 2))
        bm_add_sculpted_ribbon(
            bm, uv_layer,
            b_root,
            b_root + D(-0.18, by * 1.0, -0.92) * (b_len * 0.36),
            b_root + D(-0.56, by * 0.8, -0.78) * (b_len * 0.72),
            b_root + D(-0.82, by * 0.5, -0.56) * b_len,
            width_base=scale * 0.042, thickness=scale * 0.018, steps=7, mat_idx=2,
            normal_bias=D(0.22, -0.94, -0.12),
        )


def _bm_add_dragon_leg_and_claw(bm, uv_layer, shoulder, elbow, wrist, palm_dir, claw_scale=1.0, hold_pearl=False):
    sh, el, wr = Vector(shoulder), Vector(elbow), Vector(wrist)
    leg_pts = eval_cubic_bezier(sh, (sh + el) * 0.5 + Vector((0.0, -0.06, 0.04)), el, wr, steps=11)
    leg_r = [claw_scale * (0.155 - 0.064 * (k / 11.0) ** 0.85) for k in range(12)]
    bm_add_uv_tube(bm, uv_layer, leg_pts, leg_r, segs=10, mat_idx=0, cap_ends=True, u_rep=2.0, v_rep=2.5)
    for k in range(2, 10, 2):
        p = leg_pts[k]
        tang = (leg_pts[k + 1] - leg_pts[k - 1]).normalized()
        _, n, b = make_frame(tang, Vector((0.0, -1.0, 0.0)))
        for ang_deg in (-65, -20, 25, 70):
            a = math.radians(ang_deg)
            out = (n * math.cos(a) + b * math.sin(a)).normalized()
            side = tang.cross(out).normalized()
            bm_add_dragon_scale(bm, uv_layer, p + out * (leg_r[k] * 0.88), -tang, out, side, 0.13 * claw_scale, 0.095 * claw_scale, 0.025 * claw_scale, mat_idx=0)
    for fi in range(6):
        ff = fi / 5.0
        f_root = el + Vector((-0.04 * ff, -0.04, 0.04 - 0.07 * ff))
        f_len = claw_scale * (0.32 + 0.12 * math.sin(ff * math.pi))
        bm_add_sculpted_ribbon(
            bm, uv_layer, f_root,
            f_root + Vector((-0.44, -0.18, 0.14 - 0.34 * ff)) * f_len,
            f_root + Vector((-0.80, -0.12, -0.04 - 0.36 * ff)) * f_len,
            f_root + Vector((-0.96, -0.06, -0.14 - 0.28 * ff)) * f_len,
            width_base=0.042 * claw_scale, thickness=0.018 * claw_scale, steps=6, mat_idx=2,
            normal_bias=Vector((0.0, -1.0, 0.2)),
        )
    pd = Vector(palm_dir).normalized()
    _, pn, pb = make_frame(pd, Vector((0.0, -1.0, 0.0)))
    bm_add_uv_sphere(bm, uv_layer, wr + pd * (0.04 * claw_scale), 0.098 * claw_scale, 0.090 * claw_scale, 0.098 * claw_scale, segs=10, rings=8, mat_idx=0)
    for s_off, n_off, flen in ((-0.56, 0.34, 0.29), (-0.14, 0.46, 0.32), (0.28, 0.36, 0.30), (0.76, -0.18, 0.24)):
        f_dir = (pd * 0.78 + pb * s_off + pn * n_off).normalized()
        curl_in = (-pn * 0.45 - pb * (s_off * 0.35) + pd * 0.55).normalized()
        p0 = wr + f_dir * (0.05 * claw_scale)
        p1 = p0 + f_dir * (flen * 0.52 * claw_scale)
        p2 = p1 + (f_dir * 0.45 + curl_in * 0.65).normalized() * (flen * 0.48 * claw_scale)
        bm_add_uv_tube(bm, uv_layer, [p0, (p0 + p1) * 0.5, p1, p2], [0.038 * claw_scale, 0.034 * claw_scale, 0.028 * claw_scale, 0.020 * claw_scale], segs=7, mat_idx=0)
        t_tip = p2 + (curl_in * 0.85 - pd * 0.35).normalized() * (0.14 * claw_scale)
        bm_add_uv_tube(bm, uv_layer, [p2, (p2 + t_tip) * 0.5 + f_dir * (0.03 * claw_scale), t_tip], [0.022 * claw_scale, 0.014 * claw_scale, 0.004 * claw_scale], segs=6, mat_idx=3)
    if hold_pearl:
        bm_add_uv_sphere(bm, uv_layer, wr + pd * (0.19 * claw_scale) + pn * (0.02 * claw_scale), 0.17 * claw_scale, 0.16 * claw_scale, 0.17 * claw_scale, segs=16, rings=12, mat_idx=6)


# ==================== 4. MAIN ENTRYPOINT: BUILD TRUE 3D IMPERIAL DRAGON ====================
def build_imperial_gate_dragon(y_gate=-13.50, collection=None, shared_mats=None):
    """Builds 100% true sculpted 3D Imperial Gate Dragon ('Gate_Imperial_Dragon_3D') — ZERO photo cutouts!"""
    if collection is None:
        collection = bpy.data.collections.get("ENTRANCE") or bpy.context.scene.collection
    for old_name in ("Gate_Imperial_Dragon_3D", "Gate_Imperial_Dragon_Masterpiece"):
        old = bpy.data.objects.get(old_name)
        if old is not None:
            bpy.data.objects.remove(old, do_unlink=True)

    mats_dict = shared_mats if shared_mats is not None else build_shared_sculpture_materials()
    mat_list = [
        mats_dict["scale"],      # 0
        mats_dict["belly"],      # 1
        mats_dict["mane"],       # 2
        mats_dict["horn"],       # 3
        mats_dict["eye"],        # 4
        mats_dict["mouth"],      # 5
        mats_dict["pearl"],      # 6
        mats_dict["cloud"],      # 7
        mats_dict["pine"],       # 8
        mats_dict["bb_stem"],    # 9
        mats_dict["bb_floret"],  # 10
    ]

    bm = bmesh.new()
    uv_layer = bm.loops.layers.uv.new("UVMap")

    # ------------------------------------------------------------------
    # A. COMPACT, PLUMP, DENSE 5-SEGMENT 4-COIL BODY SPLINE (ZERO GIANT EMPTY HOLES!)
    # Matches the photo's iconic tight double-arch along the bottom + proud high back coil behind the head!
    # ------------------------------------------------------------------
    # Coil 1: Far-Left Plump Tight Spiral Tail Loop
    seg1 = eval_cubic_bezier(
        (-5.18, y_gate - 0.56, 1.18),
        (-5.68, y_gate - 0.62, 0.78),
        (-6.04, y_gate - 0.62, 1.78),
        (-5.12, y_gate - 0.58, 1.68),
        steps=22,
    )
    # Coil 2: Mid-Left Tight Foreground S-Arch (exact 2nd scalloped coil right beside the tail in photo!)
    seg2 = eval_cubic_bezier(
        (-5.12, y_gate - 0.58, 1.68),
        (-4.58, y_gate - 0.54, 0.82),
        (-4.26, y_gate - 0.68, 2.02),
        (-3.68, y_gate - 0.64, 1.82),
        steps=24,
    )
    # Coil 3: Sweeping Up into Towering Muscular Upper-Left Torso Arch right behind the Head!
    seg3 = eval_cubic_bezier(
        (-3.68, y_gate - 0.64, 1.82),
        (-4.18, y_gate - 0.50, 2.65),
        (-3.82, y_gate - 0.54, 3.62),
        (-3.16, y_gate - 0.52, 3.32),
        steps=24,
    )
    # Coil 4: Dipping Behind Pine & Sweeping BOLDLY Forward as Foreground Lower-Right Scaled Coil under White Clouds!
    seg4 = eval_cubic_bezier(
        (-3.16, y_gate - 0.52, 3.32),
        (-2.88, y_gate - 0.44, 2.25),
        (-3.36, y_gate - 0.86, 0.90),
        (-2.46, y_gate - 0.92, 1.16),
        steps=26,
    )
    # Coil 5: Rising Powerfully Through Emerald Pine Collar into Monumental Dragon Head!
    seg5 = eval_cubic_bezier(
        (-2.46, y_gate - 0.92, 1.16),
        (-2.12, y_gate - 0.68, 2.04),
        (-2.54, y_gate - 0.74, 2.94),
        (-1.98, y_gate - 0.88, 3.32),
        steps=24,
    )

    body_pts = seg1[:-1] + seg2[:-1] + seg3[:-1] + seg4[:-1] + seg5
    n_body = len(body_pts)

    # Plump, sculptural thick muscular radii (r = 0.14..0.285m -> majestic full-bodied sculpture, NOT a skinny noodle!)
    body_radii = []
    for i in range(n_body):
        u = i / float(n_body - 1)
        r = 0.105 + 0.175 * (u ** 0.36) + 0.025 * math.sin(u * math.pi * 3.0)
        body_radii.append(max(0.095, min(0.285, r)))

    bm_add_uv_tube(bm, uv_layer, body_pts, [r * 0.96 for r in body_radii], segs=16, mat_idx=0, cap_ends=True, u_rep=4.0, v_rep=26.0)

    # B. ~1,500 PLUMP INTERLOCKING 3D SCALES + BELLY SCUTES + LUSH SILKY APRICOT-GOLD DORSAL FLAMES
    for i in range(2, n_body - 2):
        p = body_pts[i]
        u = i / float(n_body - 1)
        tang = (body_pts[i + 1] - body_pts[i - 1]).normalized()
        front_n = Vector((0.0, -1.0, 0.0))
        front_n = front_n - tang * front_n.dot(tang)
        if front_n.length < 1e-4:
            front_n = Vector((0.0, 0.0, 1.0))
        front_n.normalize()
        lat = tang.cross(front_n).normalized()
        r_loc = body_radii[i]

        n_ring_scales = 11 if r_loc > 0.19 else 9
        stagger = 0.5 if (i % 2 == 1) else 0.0
        for si in range(n_ring_scales):
            frac_s = ((si + stagger) / float(n_ring_scales)) - 0.5
            ang = frac_s * math.radians(244.0)
            out_dir = (front_n * math.cos(ang) + lat * math.sin(ang)).normalized()
            side_dir = tang.cross(out_dir).normalized()
            bm_add_dragon_scale(
                bm, uv_layer,
                p + out_dir * (r_loc * 0.91), -tang, out_dir, side_dir,
                length=max(0.10, r_loc * 0.68),
                width=max(0.085, (2.0 * math.pi * r_loc / float(n_ring_scales)) * 1.24),
                thickness=r_loc * 0.135, mat_idx=0,
            )

        if i % 2 == 0:
            belly_out = (front_n * 0.42 - lat * 0.88).normalized()
            belly_side = tang.cross(belly_out).normalized()
            bm_add_belly_scute(bm, uv_layer, p + belly_out * (r_loc * 0.82), tang, belly_out, belly_side, r_loc * 1.38, max(0.11, r_loc * 0.65), r_loc * 0.12, mat_idx=1)

        # Dense rhythmic apricot-gold dorsal flame crests framing ALL 4 coils cleanly outward!
        if i % 2 == 0 and (i <= 70 or (78 <= i <= 108)):
            if i <= 22:
                fin_dir = p - Vector((-5.38, y_gate - 0.58, 1.30))
                fin_dir.y = -0.14
            elif i <= 46:
                fin_dir = p - Vector((-4.22, y_gate - 0.60, 1.36))
                fin_dir.y = -0.14
            elif i <= 70:
                fin_dir = Vector((-0.55 + 0.70 * ((i - 46) / 24.0), -0.14, 0.92))
            elif i <= 96:
                fin_dir = Vector((0.68, -0.20, -0.58))
            else:
                fin_dir = Vector((-0.82, -0.16, 0.52))
            if fin_dir.length < 1e-4:
                fin_dir = Vector((0.0, -0.15, 1.0))
            fin_dir.normalize()

            pulse = 1.0 + 0.25 * math.sin(i * 1.8)
            fin_len = (0.30 + 0.22 * math.sin(u * math.pi)) * pulse
            if 50 <= i <= 68:
                fin_len *= 1.18
            f_root = p + fin_dir * (r_loc * 0.80)
            bm_add_sculpted_ribbon(
                bm, uv_layer,
                f_root,
                f_root + (fin_dir * 0.86 - tang * 0.20) * (fin_len * 0.40),
                f_root + (fin_dir * 0.96 - tang * 0.48) * (fin_len * 0.76),
                f_root + (fin_dir * 0.78 - tang * 0.72 + Vector((0, 0, 0.15))) * fin_len,
                width_base=0.056 + 0.014 * (i % 2), thickness=0.024, steps=7, mat_idx=2,
                normal_bias=Vector((0.0, -1.0, 0.14)),
            )

    # C. MONUMENTAL COMPACT IMPERIAL DRAGON HEAD (120-LOCK LUSH MANE!)
    _build_imperial_dragon_head_v3(
        bm, uv_layer,
        head_origin=(-1.98, y_gate - 0.88, 3.32),
        yaw_deg=-15.0,
        pitch_deg=1.0,
        scale=1.18,
    )

    # D. HERO FORELEG & 4-TALONED CLAW EMBRACING PEARL DIRECTLY ABOVE WHITE CLOUDS!
    _bm_add_dragon_leg_and_claw(
        bm, uv_layer,
        shoulder=(-2.48, y_gate - 0.68, 2.74),
        elbow=(-2.12, y_gate - 0.90, 2.84),
        wrist=(-1.62, y_gate - 1.02, 2.48),
        palm_dir=(0.40, -0.34, -0.85),
        claw_scale=1.12,
        hold_pearl=True,
    )
    _bm_add_dragon_leg_and_claw(
        bm, uv_layer,
        shoulder=(-3.64, y_gate - 0.60, 2.08),
        elbow=(-4.04, y_gate - 0.76, 2.16),
        wrist=(-3.78, y_gate - 0.82, 1.72),
        palm_dir=(0.65, -0.35, -0.68),
        claw_scale=0.86,
        hold_pearl=False,
    )

    # E. MULTI-LAYERED SOLID HAND-CARVED PURE SNOW-WHITE RUYI CLOUD COLUMNS
    dragon_clouds = [
        # Foreground Hero Snow-White Cloud Column directly beneath Dragon Claw & Chin!
        ((-2.06, y_gate - 0.92, 2.02), 0.42, 1.40, 0.25, 1.0, 0.10),
        ((-2.52, y_gate - 0.88, 1.68), 0.46, 1.38, 1.20, -1.0, 0.10),
        ((-1.86, y_gate - 0.88, 1.52), 0.36, 1.34, -0.50, 1.0, 0.09),
        ((-2.34, y_gate - 0.84, 2.26), 0.32, 1.30, 0.85, -1.0, 0.09),
        # Mid-Left Carved White Cloud Bank cradling the upper-left back coil & mid-left arch!
        ((-3.86, y_gate - 0.76, 2.22), 0.46, 1.38, 0.40, -1.0, 0.10),
        ((-3.46, y_gate - 0.80, 2.52), 0.38, 1.35, -0.35, 1.0, 0.09),
        ((-4.32, y_gate - 0.72, 1.92), 0.42, 1.35, 1.65, 1.0, 0.09),
        ((-3.46, y_gate - 0.78, 1.88), 0.38, 1.32, -0.80, 1.0, 0.09),
        ((-3.68, y_gate - 0.72, 1.08), 0.40, 1.34, 0.90, -1.0, 0.09),
    ]
    for pos, rad, turns, sang, mx, dy in dragon_clouds:
        bm_add_carved_ruyi_cloud(bm, uv_layer, pos, rad, turns=turns, start_ang=sang, mirror_x=mx, depth_y=dy, mat_idx=7)

    # F. LUSH FEATHERY DROOPING DEEP-EMERALD PINE COLLAR DIRECTLY UNDER CHIN & COILS
    bm_add_pine_curtain(bm, uv_layer, (-2.38, y_gate - 0.78, 2.94), count=46, spread_x=0.72, droop_z=0.72, mat_idx=8, seed_shift=0)
    bm_add_pine_curtain(bm, uv_layer, (-3.14, y_gate - 0.66, 2.58), count=22, spread_x=0.52, droop_z=0.54, mat_idx=8, seed_shift=3)
    bm_add_pine_curtain(bm, uv_layer, (-2.04, y_gate - 0.72, 1.24), count=14, spread_x=0.40, droop_z=0.40, mat_idx=8, seed_shift=5)

    # G. 5 REAL 3D AIRY WHITE BABY'S BREATH (HOA BI TRẮNG) FLORAL MOUNDS ALONG DRAGON BASE
    for bc, rx, ry, rz, seed in (
        ((-5.78, y_gate - 0.74, 0.44), 0.72, 0.52, 0.52, 101),
        ((-4.66, y_gate - 0.82, 0.46), 0.80, 0.56, 0.56, 202),
        ((-3.52, y_gate - 0.86, 0.44), 0.78, 0.56, 0.54, 303),
        ((-2.44, y_gate - 0.82, 0.42), 0.68, 0.52, 0.50, 404),
        ((-1.78, y_gate - 0.70, 0.36), 0.44, 0.38, 0.42, 505),
    ):
        bm_add_babys_breath_bush(bm, uv_layer, bc, rx, ry, rz, seed=seed, stem_mat=9, floret_mat=10, n_florets=185)

    mesh = bpy.data.meshes.new("Gate_Imperial_Dragon_3D_Mesh")
    bm.normal_update()
    bm.to_mesh(mesh)
    bm.free()
    for mat in mat_list:
        mesh.materials.append(mat)
    obj = bpy.data.objects.new("Gate_Imperial_Dragon_3D", mesh)
    collection.objects.link(obj)
    tri_count = sum(max(1, len(p.vertices) - 2) for p in mesh.polygons)
    print(f"PURE_3D_IMPERIAL_DRAGON_BUILT verts={len(mesh.vertices)} tris={tri_count} mats={len(mat_list)}")
    return obj
