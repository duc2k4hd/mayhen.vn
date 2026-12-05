"""
Museum-Grade Sculpted 3D Imperial Wedding Gate Dragon Builder — V2 Masterwork (Blender 5.2 LTS).
Faithfully recreates every sculptural form, micro-detail, and airbrushed color gradient
of the reference Vietnamese luxury wedding dragon photograph:
  - Velvety Alabaster-Ivory overlapping plump 3D scalloped scales with soft warm honey-champagne
    crevice shadows (110 smooth stations x 10-12 tightly interlocking brick-bond scales).
  - Silky airbrushed Pearl-Ivory -> Warm Champagne -> Peach-Apricot Gold flowing 72-lock head mane,
    eyebrow flames, cheek waves, chin beard, and sweeping dorsal flame crests.
  - Heroic sculpted Dragon Head: broad cranium, scalloped nasal bridge, double-scrolled upturned
    Ruyi nose with dark flared nostrils, undulating upper lip, parted jaw with curved ivory fangs
    & teeth, deep-set glowing Molten Amber-Gold eyes with slit pupils, multi-tined pearl-ivory
    deer antlers, dragon ears, and long double-S flowing whiskers.
  - Unobstructed muscular scaly foreleg & 4-taloned claw cradling a luminous creamy-gold Dragon Pearl
    right above the carved snow-white Baroque Ruyi cloud bank + lower gripping claw.
  - Layered flat-relief Pure Alabaster Snow-White carved Ruyi cloud scrolls (zero blobby spheres).
  - Delicate feathery drooping deep-emerald pine/fern collar under the chin + genuine 3D multi-floret
    airy White Baby's Breath (Hoa Bi Trang) floral mounds along the lower base.
"""

import math
import bpy
import bmesh
import numpy as np
from mathutils import Vector, Matrix


# ==================== 1. CUSTOM PAINTED PROCEDURAL PBR TEXTURES & MATERIALS ====================
def _make_packed_img(name, rgba_array, is_non_color=False):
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


def _height_to_normal_map(height_2d, strength=2.2):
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


def _make_dragon_pbr_mat(
    name,
    base_rgba=(0.96, 0.92, 0.85, 1.0),
    metallic=0.03,
    roughness=0.46,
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


def _build_dragon_materials():
    """Creates 11 photorealistic PBR materials calibrated directly to the reference photograph."""
    mats = {}

    # 1. VELVETY ALABASTER-IVORY SCALES WITH SOFT WARM CHAMPAGNE-HONEY CREVICES (512x512)
    sz = 512
    vv, uu = np.mgrid[0:sz, 0:sz].astype(np.float32) / float(sz)
    du = (uu - 0.5) * 2.0
    dist_tip = np.sqrt(du * du * 0.80 + (vv - 0.60) ** 2 * 1.12)
    concentric = 0.5 + 0.5 * np.sin(dist_tip * 24.0)
    center_keel = np.exp(-(du * du) * 14.0) * np.clip(vv * 1.35, 0.0, 1.0)
    # Soft warm honey-champagne crevice AO at root (v < 0.28) -> plush creamy alabaster pearl body!
    root_ao = np.clip((vv - 0.02) / 0.34, 0.0, 1.0) ** 0.68
    edge_ao = 1.0 - 0.24 * (du * du) * (1.0 - 0.30 * vv)
    tip_rim = np.exp(-((vv - 0.90) ** 2) * 75.0)
    ivory_mask = np.clip(root_ao * edge_ao + 0.12 * center_keel + 0.10 * tip_rim, 0.0, 1.0)

    # Soft warm champagne shadow (#CFA87E) -> luminous velvety alabaster ivory (#FBF6EC)
    alb = np.ones((sz, sz, 4), dtype=np.float32)
    alb[:, :, 0] = 0.835 + 0.150 * ivory_mask + 0.010 * concentric * ivory_mask
    alb[:, :, 1] = 0.675 + 0.285 * ivory_mask + 0.010 * concentric * ivory_mask
    alb[:, :, 2] = 0.495 + 0.425 * ivory_mask + 0.008 * concentric * ivory_mask
    # Delicate warm peach-apricot airbrush kiss at scale rim
    rim_kiss = np.clip((vv - 0.87) / 0.13, 0.0, 1.0) * 0.22
    alb[:, :, 1] = np.clip(alb[:, :, 1] - 0.07 * rim_kiss, 0.0, 1.0)
    alb[:, :, 2] = np.clip(alb[:, :, 2] - 0.16 * rim_kiss, 0.0, 1.0)

    h_scale = (
        0.54 * np.clip(1.0 - dist_tip * 0.88, 0.0, 1.0)
        + 0.22 * center_keel
        + 0.11 * concentric * np.clip(vv, 0.0, 1.0)
        + 0.09 * tip_rim
    )
    img_sc_alb = _make_packed_img("Tex_ImperialDragon_Scale_Alb", alb, False)
    img_sc_nrm = _make_packed_img("Tex_ImperialDragon_Scale_Nrm", _height_to_normal_map(h_scale, 2.4), True)
    mats["scale"] = _make_dragon_pbr_mat(
        "Mat_Dragon_Scale_IvoryGold",
        base_rgba=(0.97, 0.94, 0.88, 1.0),
        metallic=0.03,
        roughness=0.48,
        albedo_img=img_sc_alb,
        normal_img=img_sc_nrm,
        norm_str=0.80,
    )

    # 2. VENTRAL BELLY SCUTES (WARM CREAM-IVORY WITH SOFT APRICOT-SAND HORIZONTAL FOLDS, 256x256)
    sz_b = 256
    vb, ub = np.mgrid[0:sz_b, 0:sz_b].astype(np.float32) / float(sz_b)
    dub = (ub - 0.5) * 2.0
    groove = np.clip(np.sin(vb * math.pi) ** 0.52, 0.0, 1.0)
    side_shade = 1.0 - 0.26 * (dub * dub)
    bmix = np.clip(groove * side_shade, 0.0, 1.0)
    alb_b = np.ones((sz_b, sz_b, 4), dtype=np.float32)
    alb_b[:, :, 0] = 0.84 + 0.145 * bmix
    alb_b[:, :, 1] = 0.69 + 0.260 * bmix
    alb_b[:, :, 2] = 0.51 + 0.390 * bmix
    h_b = 0.75 * groove * side_shade
    img_b_alb = _make_packed_img("Tex_ImperialDragon_Belly_Alb", alb_b, False)
    img_b_nrm = _make_packed_img("Tex_ImperialDragon_Belly_Nrm", _height_to_normal_map(h_b, 2.2), True)
    mats["belly"] = _make_dragon_pbr_mat(
        "Mat_Dragon_Belly_Cream",
        base_rgba=(0.96, 0.92, 0.85, 1.0),
        metallic=0.02,
        roughness=0.52,
        albedo_img=img_b_alb,
        normal_img=img_b_nrm,
        norm_str=0.72,
    )

    # 3. AIRBRUSHED SILKY FLOWING MANE & DORSAL FLAME FINS (512x512)
    # EXACT PHOTO PALETTE: Creamy Ivory root (#FAF2E4) -> Warm Peach-Champagne mid (#F0C896)
    # -> Rich Warm Apricot-Caramel Gold tips (#D99757) with crisp carved silk hair grooves!
    strands_coarse = 0.5 + 0.5 * np.sin(uu * 15.0 * 2.0 * math.pi + 0.42 * np.sin(vv * 5.0))
    strands_fine = 0.5 + 0.5 * np.sin(uu * 46.0 * 2.0 * math.pi + 0.22 * np.cos(vv * 9.0))
    keel_m = np.exp(-((du) ** 2) * 9.5)
    t_tip = np.clip(vv ** 0.95, 0.0, 1.0)
    valley = 0.80 + 0.13 * strands_coarse + 0.07 * strands_fine
    edge_warm = 0.16 * (du * du)

    # Warm rich ivory -> warm peach-champagne -> warm golden apricot (ZERO muddy grey/green!)
    r_col = (0.985 * (1.0 - t_tip) + 0.895 * t_tip) * (0.92 + 0.08 * valley) + 0.03 * keel_m * (1.0 - 0.35 * t_tip)
    g_col = (0.945 * (1.0 - t_tip) + 0.640 * t_tip - 0.04 * edge_warm) * (0.89 + 0.11 * valley) + 0.03 * keel_m * (1.0 - 0.35 * t_tip)
    b_col = (0.875 * (1.0 - t_tip) + 0.375 * t_tip - 0.08 * edge_warm) * (0.85 + 0.15 * valley) + 0.025 * keel_m * (1.0 - 0.35 * t_tip)

    alb_m = np.ones((sz, sz, 4), dtype=np.float32)
    alb_m[:, :, 0] = np.clip(r_col, 0.0, 1.0)
    alb_m[:, :, 1] = np.clip(g_col, 0.0, 1.0)
    alb_m[:, :, 2] = np.clip(b_col, 0.0, 1.0)

    h_mane = 0.45 * keel_m + 0.36 * strands_coarse + 0.15 * strands_fine
    img_m_alb = _make_packed_img("Tex_ImperialDragon_Mane_Alb", alb_m, False)
    img_m_nrm = _make_packed_img("Tex_ImperialDragon_Mane_Nrm", _height_to_normal_map(h_mane, 3.2), True)
    mats["mane"] = _make_dragon_pbr_mat(
        "Mat_Dragon_FlameMane_ApricotGold",
        base_rgba=(0.95, 0.82, 0.64, 1.0),
        metallic=0.06,
        roughness=0.46,
        albedo_img=img_m_alb,
        normal_img=img_m_nrm,
        norm_str=0.95,
    )

    # 4. IMPERIAL ANTLERS, CURVED FANGS & RAZOR TALONS (PEARL IVORY BONE, 256x256)
    ring_ridges = 0.5 + 0.5 * np.sin(vb * 20.0 * 2.0 * math.pi) * (1.0 - 0.65 * vb)
    t_horn = np.clip(vb ** 0.70, 0.0, 1.0)
    alb_h = np.ones((sz_b, sz_b, 4), dtype=np.float32)
    alb_h[:, :, 0] = np.clip(0.89 + 0.10 * t_horn - 0.025 * (1.0 - ring_ridges), 0.0, 1.0)
    alb_h[:, :, 1] = np.clip(0.77 + 0.21 * t_horn - 0.032 * (1.0 - ring_ridges), 0.0, 1.0)
    alb_h[:, :, 2] = np.clip(0.60 + 0.35 * t_horn - 0.040 * (1.0 - ring_ridges), 0.0, 1.0)
    img_h_alb = _make_packed_img("Tex_ImperialDragon_Horn_Alb", alb_h, False)
    img_h_nrm = _make_packed_img("Tex_ImperialDragon_Horn_Nrm", _height_to_normal_map(0.5 * ring_ridges, 1.8), True)
    mats["horn"] = _make_dragon_pbr_mat(
        "Mat_Dragon_Horn_IvoryBone",
        base_rgba=(0.98, 0.96, 0.91, 1.0),
        metallic=0.04,
        roughness=0.30,
        albedo_img=img_h_alb,
        normal_img=img_h_nrm,
        norm_str=0.55,
    )

    # 5. GLOWING MOLTEN AMBER-GOLD DRAGON EYE (256x256, radiant golden iris + sharp vertical slit pupil!)
    ex = (ub - 0.5) * 2.0
    ey = (vb - 0.5) * 2.0
    er = np.sqrt(ex * ex + ey * ey)
    eang = np.arctan2(ey, ex)
    iris_fibers = 0.5 + 0.5 * np.sin(eang * 24.0 + 3.0 * er)
    slit = np.exp(-((ex / 0.12) ** 2 + (ey / 0.48) ** 2) * 3.6)
    limbal = np.clip((er - 0.65) / 0.26, 0.0, 1.0)
    catchlight = np.exp(-(((ex - 0.20) ** 2 + (ey - 0.24) ** 2) * 38.0))
    alb_e = np.ones((sz_b, sz_b, 4), dtype=np.float32)
    iris_r = 0.99 - 0.20 * limbal + 0.04 * iris_fibers
    iris_g = 0.74 - 0.32 * limbal + 0.10 * iris_fibers
    iris_b = 0.15 - 0.07 * limbal + 0.04 * iris_fibers
    alb_e[:, :, 0] = np.clip(iris_r * (1.0 - 0.92 * slit) + 0.98 * catchlight, 0.0, 1.0)
    alb_e[:, :, 1] = np.clip(iris_g * (1.0 - 0.95 * slit) + 0.95 * catchlight, 0.0, 1.0)
    alb_e[:, :, 2] = np.clip(iris_b * (1.0 - 0.97 * slit) + 0.85 * catchlight, 0.0, 1.0)
    img_e_alb = _make_packed_img("Tex_ImperialDragon_Eye_Alb", alb_e, False)
    mats["eye"] = _make_dragon_pbr_mat(
        "Mat_Dragon_Eye_MoltenAmber",
        base_rgba=(0.98, 0.74, 0.18, 1.0),
        metallic=0.08,
        roughness=0.10,
        albedo_img=img_e_alb,
        emissive_img=img_e_alb,
        em_str=0.65,
    )

    # 6. WARM SHADOWED INNER MOUTH & TONGUE
    mats["mouth"] = _make_dragon_pbr_mat(
        "Mat_Dragon_Mouth_WarmTerracotta",
        base_rgba=(0.54, 0.34, 0.26, 1.0),
        metallic=0.02,
        roughness=0.58,
    )

    # 7. LUMINOUS CREAM-GOLD DRAGON PEARL HELD BY CLAW
    mats["pearl"] = _make_dragon_pbr_mat(
        "Mat_Dragon_Pearl_Luminous",
        base_rgba=(0.98, 0.92, 0.79, 1.0),
        metallic=0.10,
        roughness=0.22,
        em_rgba=(0.99, 0.89, 0.68, 1.0),
        em_str=0.28,
    )

    # 8. PURE ALABASTER SNOW-WHITE CARVED BAROQUE CLOUD SCROLLS (512x512)
    # Pure crisp bright alabaster white (#FCFBFA) with soft sculptural bevel edge shadow (#DFDCD8)
    edge_bevel = 1.0 - 0.16 * ((du * du) ** 1.3)
    fine_plaster = 0.5 + 0.5 * np.sin(uu * 48.0) * np.cos(vv * 48.0)
    alb_c = np.ones((sz, sz, 4), dtype=np.float32)
    cw = (0.978 + 0.012 * fine_plaster) * edge_bevel
    alb_c[:, :, 0] = np.clip(cw, 0.0, 1.0)
    alb_c[:, :, 1] = np.clip(cw * 0.997, 0.0, 1.0)
    alb_c[:, :, 2] = np.clip(cw * 0.992, 0.0, 1.0)
    h_cloud = 0.52 * edge_bevel + 0.06 * fine_plaster
    img_c_alb = _make_packed_img("Tex_ImperialDragon_Cloud_Alb", alb_c, False)
    img_c_nrm = _make_packed_img("Tex_ImperialDragon_Cloud_Nrm", _height_to_normal_map(h_cloud, 1.4), True)
    mats["cloud"] = _make_dragon_pbr_mat(
        "Mat_Dragon_Cloud_AlabasterWhite",
        base_rgba=(0.98, 0.98, 0.97, 1.0),
        metallic=0.0,
        roughness=0.64,
        albedo_img=img_c_alb,
        normal_img=img_c_nrm,
        norm_str=0.45,
    )

    # 9. DEEP EMERALD PINE / FERN COLLAR UNDER CHIN
    leaf_rib = 0.5 + 0.5 * np.sin(ub * 34.0 * math.pi + vb * 18.0)
    alb_p = np.ones((sz_b, sz_b, 4), dtype=np.float32)
    alb_p[:, :, 0] = 0.07 + 0.06 * leaf_rib + 0.03 * vb
    alb_p[:, :, 1] = 0.17 + 0.10 * leaf_rib + 0.05 * vb
    alb_p[:, :, 2] = 0.08 + 0.04 * leaf_rib + 0.02 * vb
    img_p_alb = _make_packed_img("Tex_ImperialDragon_Pine_Alb", alb_p, False)
    img_p_nrm = _make_packed_img("Tex_ImperialDragon_Pine_Nrm", _height_to_normal_map(leaf_rib, 2.0), True)
    mats["pine"] = _make_dragon_pbr_mat(
        "Mat_Dragon_PineFoliage_Emerald",
        base_rgba=(0.10, 0.22, 0.11, 1.0),
        metallic=0.0,
        roughness=0.82,
        albedo_img=img_p_alb,
        normal_img=img_p_nrm,
        norm_str=0.70,
    )

    # 10 & 11. REAL 3D BABY'S BREATH (HOA BI TRẮNG): DEEP SAGE INNER STEMS + BRIGHT AIRY SNOW-WHITE MICRO-FLORETS!
    mats["bb_stem"] = _make_dragon_pbr_mat(
        "Mat_Dragon_BabysBreath_Stem",
        base_rgba=(0.14, 0.23, 0.14, 1.0),
        metallic=0.0,
        roughness=0.86,
    )
    mats["bb_floret"] = _make_dragon_pbr_mat(
        "Mat_Dragon_BabysBreath_WhiteFloret",
        base_rgba=(0.97, 0.96, 0.93, 1.0),
        metallic=0.0,
        roughness=0.72,
        em_rgba=(0.98, 0.96, 0.92, 1.0),
        em_str=0.06,
    )

    return mats


# ==================== 2. SCULPTURAL BMESH PRIMITIVE BUILDERS ====================
def _eval_cubic_bezier(p0, p1, p2, p3, steps=16):
    v0, v1, v2, v3 = Vector(p0), Vector(p1), Vector(p2), Vector(p3)
    pts = []
    for i in range(steps + 1):
        t = i / float(steps)
        mt = 1.0 - t
        p = (mt ** 3) * v0 + 3.0 * (mt ** 2) * t * v1 + 3.0 * mt * (t ** 2) * v2 + (t ** 3) * v3
        pts.append(p)
    return pts


def _make_frame(tang, up_hint=Vector((0.0, -1.0, 0.0))):
    t = tang.normalized()
    if abs(t.dot(up_hint)) > 0.94:
        up_hint = Vector((0.0, 0.0, 1.0))
    n = up_hint - t * up_hint.dot(t)
    if n.length < 1e-5:
        n = Vector((1.0, 0.0, 0.0))
    n.normalize()
    b = t.cross(n).normalized()
    return t, n, b


def _bm_add_uv_tube(bm, uv_layer, points, radii, segs=12, mat_idx=0, cap_ends=True, u_rep=1.0, v_rep=1.0, oval_ratio=1.0):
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
            _, n, b = _make_frame(tang, Vector((0.0, -1.0, 0.0)))
        else:
            n = prev_n - tang * prev_n.dot(tang)
            if n.length < 1e-5:
                _, n, b = _make_frame(tang, Vector((0.0, 0.0, 1.0)))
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


def _bm_add_sculpted_flame_lock(
    bm,
    uv_layer,
    p0,
    c1,
    c2,
    p3,
    width_base=0.072,
    thickness=0.028,
    steps=9,
    mat_idx=2,
    normal_bias=Vector((0.0, -1.0, 0.0)),
):
    """
    Sculpts a silky S-curved 3D diamond-section flame/mane lock with crisp central spine keel,
    beveled flanks, tapered whip curl tip, and root->tip airbrushed ivory->apricot-gold UV!
    """
    pts = _eval_cubic_bezier(p0, c1, c2, p3, steps=steps)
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

        # Silky sculpted width profile tapering smoothly to a graceful whip curl
        profile = math.sin(math.pi * (0.10 + 0.90 * (1.0 - t))) * ((1.0 - t) ** 0.62)
        w = max(0.003, width_base * (0.34 + 0.88 * profile))
        th = max(0.0025, thickness * (0.30 + 0.88 * profile))

        if i == steps:
            rings.append([bm.verts.new(p)])
        else:
            v_left = bm.verts.new(p - side * w)
            v_front = bm.verts.new(p + front * th)
            v_right = bm.verts.new(p + side * w)
            v_back = bm.verts.new(p - front * (th * 0.50))
            rings.append([v_left, v_front, v_right, v_back])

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


def _bm_add_dragon_scale(bm, uv_layer, center, dir_back, outward, side, length, width, thickness, mat_idx=0):
    """
    Sculpts ONE plump, velvety, smoothly rounded scalloped 3D overlapping dragon scale
    hugging tightly onto the muscular coil with a subtle gentle shingle lip (zero spiky corners!).
    """
    c = Vector(center)
    d = dir_back.normalized()
    n = outward.normalized()
    s = side.normalized()

    # Smooth rounded cushion profile: root -> wide plump dome -> softly rounded scalloped tip
    v_rL = bm.verts.new(c - s * (width * 0.48))
    v_rC = bm.verts.new(c + n * (thickness * 0.35))
    v_rR = bm.verts.new(c + s * (width * 0.48))

    m_pos = c + d * (length * 0.54) + n * (thickness * 0.25)
    v_mL = bm.verts.new(m_pos - s * (width * 0.56))
    v_mC = bm.verts.new(m_pos + n * (thickness * 0.95))
    v_mR = bm.verts.new(m_pos + s * (width * 0.56))

    t_pos = c + d * length + n * (thickness * 0.32)
    v_tL = bm.verts.new(t_pos - s * (width * 0.36) - d * (length * 0.14))
    v_tC = bm.verts.new(t_pos + n * (thickness * 0.18))
    v_tR = bm.verts.new(t_pos + s * (width * 0.36) - d * (length * 0.14))

    quads = [
        ((v_rL, v_rC, v_mC, v_mL), ((0.06, 0.0), (0.5, 0.0), (0.5, 0.55), (0.0, 0.55))),
        ((v_rC, v_rR, v_mR, v_mC), ((0.5, 0.0), (0.94, 0.0), (1.0, 0.55), (0.5, 0.55))),
        ((v_mL, v_mC, v_tC, v_tL), ((0.0, 0.55), (0.5, 0.55), (0.5, 1.0), (0.16, 0.88))),
        ((v_mC, v_mR, v_tR, v_tC), ((0.5, 0.55), (1.0, 0.55), (0.84, 0.88), (0.5, 1.0))),
    ]
    for vs, uvs in quads:
        try:
            f = bm.faces.new(vs)
            f.material_index = mat_idx
            f.smooth = True
            for lp, uv in zip(f.loops, uvs):
                lp[uv_layer].uv = uv
        except ValueError:
            pass


def _bm_add_belly_scute(bm, uv_layer, center, tang, outward, side, width, length, thickness, mat_idx=1):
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
            co = (
                c
                + t * ((v_frac - 0.5) * length)
                + s * (math.sin(ang) * width * 0.54)
                + n * (math.cos(ang) * width * 0.22 + lift)
            )
            row.append(bm.verts.new(co))
        rows.append(row)

    for rv in range(2):
        v0 = 0.0 if rv == 0 else 0.45
        v1 = 0.45 if rv == 0 else 1.0
        for su in range(segs_u):
            u0 = su / float(segs_u)
            u1 = (su + 1) / float(segs_u)
            try:
                f = bm.faces.new((rows[rv][su], rows[rv][su + 1], rows[rv + 1][su + 1], rows[rv + 1][su]))
                f.material_index = mat_idx
                f.smooth = True
                for lp, uv in zip(f.loops, ((u0, v0), (u1, v0), (u1, v1), (u0, v1))):
                    lp[uv_layer].uv = uv
            except ValueError:
                pass


def _bm_add_uv_sphere(bm, uv_layer, center, rx, ry, rz, segs=14, rings=10, mat_idx=0, rot_mat=None):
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


def _bm_add_carved_ruyi_cloud(bm, uv_layer, center, scale_r, turns=1.35, start_ang=0.0, mirror_x=1.0, depth_y=0.09, mat_idx=7):
    """
    Sculpts an authentic flat-faced stepped hand-carved East-Asian Ruyi Cloud Volute
    (Mây Tường Vân Bạch Ngọc) with crisp sculpted stepped ribbon ridges — ZERO round ball lumps!
    """
    c = Vector(center)
    steps = 24
    pts = []
    radii = []
    for i in range(steps + 1):
        t = i / float(steps)
        ang = start_ang + mirror_x * t * turns * 2.0 * math.pi
        rad = scale_r * (1.0 - 0.70 * (t ** 0.88))
        px = c.x + math.cos(ang) * rad * 1.15
        pz = c.z + math.sin(ang) * rad * 0.84
        # Slight forward relief rise at spiral scroll head
        py = c.y - depth_y * (0.20 + 0.42 * math.sin(t * math.pi * 0.90))
        pts.append(Vector((px, py, pz)))
        r_tube = scale_r * (0.31 * (1.0 - 0.58 * t) + 0.08 * math.sin(t * math.pi))
        radii.append(max(0.036, r_tube))

    # Flattened wide-relief ribbon cross section (oval_ratio=0.44 -> crisp hand-carved alabaster foam cloud!)
    _bm_add_uv_tube(bm, uv_layer, pts, radii, segs=12, mat_idx=mat_idx, cap_ends=True, u_rep=1.0, v_rep=2.0, oval_ratio=0.44)

    # Flattened solid carved alabaster backing plate tucked cleanly behind spiral ridges (fills hollow center!)
    _bm_add_uv_sphere(
        bm, uv_layer,
        c + Vector((0.0, depth_y * 0.52, -scale_r * 0.02)),
        scale_r * 0.86, depth_y * 0.52, scale_r * 0.66,
        segs=14, rings=8, mat_idx=mat_idx,
    )

    # Secondary recessed outer billow rim for multi-stepped carved cloud layering
    pts_bg = [p + Vector((0.0, depth_y * 0.72, -scale_r * 0.06)) for p in pts[:16]]
    radii_bg = [r * 1.24 for r in radii[:16]]
    _bm_add_uv_tube(bm, uv_layer, pts_bg, radii_bg, segs=10, mat_idx=mat_idx, cap_ends=True, u_rep=1.0, v_rep=1.5, oval_ratio=0.38)


def _bm_add_babys_breath_bush(bm, uv_layer, center, rx, ry, rz, seed=1, stem_mat=9, floret_mat=10):
    """
    Builds a REAL 3D airy White Baby's Breath (Hoa Bi Trắng) bush:
    a dark-sage foliage core encrusted with ~145 crisp miniature snow-white 3D micro-floret tufts!
    Zero smooth blotchy painted eggs!
    """
    c = Vector(center)
    rng = np.random.default_rng(seed)
    # Recessed dark-sage stem core so white micro-florets float airily over natural greenery shadows
    _bm_add_uv_sphere(bm, uv_layer, c - Vector((0.0, -0.04, rz * 0.08)), rx * 0.78, ry * 0.74, rz * 0.76, segs=10, rings=7, mat_idx=stem_mat)

    # 145 delicate snow-white 3D floret clusters distributed across the visible dome (front & top hemisphere!)
    n_florets = 145
    golden_angle = math.pi * (3.0 - math.sqrt(5.0))
    for i in range(n_florets):
        # Fibonacci dome biased slightly toward audience (-Y) and upward (+Z)
        z_n = -0.35 + 1.35 * (i / float(n_florets - 1))
        z_n = max(-0.45, min(1.0, z_n))
        rad_xy = math.sqrt(max(0.0, 1.0 - z_n * z_n))
        theta = i * golden_angle + float(rng.uniform(-0.18, 0.18))
        # Concentrate florets on visible audience-facing front 230° + top
        px = math.cos(theta) * rad_xy
        py = math.sin(theta) * rad_xy
        if py > 0.35:
            py = -py * 0.85  # Wrap hidden back florets onto front dome for ultra-lush visible density!
        jit = float(rng.uniform(0.84, 1.08))
        pos = c + Vector((px * rx * jit, py * ry * jit, z_n * rz * jit))
        if pos.z < 0.04:
            pos.z = 0.04 + float(rng.uniform(0.0, 0.08))
        fr = float(rng.uniform(0.044, 0.082))
        # Crisp 8-face octahedron/diamond micro-floret puff (only 6 verts each -> super lightweight!)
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


# ==================== 3. HERO SCULPTED IMPERIAL DRAGON HEAD (V2 MASTERWORK) ====================
def _build_imperial_dragon_head(bm, uv_layer, head_origin, yaw_deg=-15.0, pitch_deg=2.0, scale=1.18):
    """
    Builds the monumental, photorealistic sculpted Imperial Dragon Head matching the reference photo:
    - Silky 72-lock wavy flame-hair halo curving gracefully UPWARD on the crown and BACKWARD on cheeks/jaw
    - Deep-set glowing Molten Amber-Gold eyes under heavy armored scaly brow ridges
    - Prominent double-curled Ruyi nose pad, scalloped nasal bridge, parted jaws & curved ivory fangs
    - Luminous Pearl-Ivory branching deer antlers soaring above the golden-apricot flame crown!
    """
    rot_m = Matrix.Rotation(math.radians(yaw_deg), 3, "Z") @ Matrix.Rotation(math.radians(pitch_deg), 3, "Y")
    orig = Vector(head_origin)

    def W(x, y, z):
        return orig + (rot_m @ Vector((x * scale, y * scale, z * scale)))

    def D(x, y, z):
        return (rot_m @ Vector((x, y, z))).normalized()

    # --- A. SCULPTED SKULL, BROAD CHEEKBONES & ICONIC UP-TURNED RUYI SNOUT ---
    skull_spine = [
        W(-0.42, 0.00, 0.04),
        W(-0.18, 0.00, 0.11),
        W(0.08, 0.00, 0.15),   # Prominent regal brow dome
        W(0.32, 0.00, 0.07),   # Sculpted nasal bridge
        W(0.58, 0.00, 0.06),   # Broad upper muzzle
        W(0.78, 0.00, 0.12),   # Upturned snout
        W(0.90, 0.00, 0.21),   # Heroic Ruyi scroll nose crest!
    ]
    skull_radii = [0.27 * scale, 0.30 * scale, 0.27 * scale, 0.21 * scale, 0.20 * scale, 0.16 * scale, 0.10 * scale]
    _bm_add_uv_tube(bm, uv_layer, skull_spine, skull_radii, segs=16, mat_idx=0, cap_ends=True, u_rep=2.0, v_rep=2.5, oval_ratio=0.88)

    for sy in (-1.0, 1.0):
        # Broad muscular cheekbone + sculpted upper lip curtain wave
        _bm_add_uv_sphere(bm, uv_layer, W(0.02, sy * 0.23, -0.02), 0.25 * scale, 0.14 * scale, 0.16 * scale, segs=12, rings=8, mat_idx=0, rot_mat=rot_m)
        lip_pts = _eval_cubic_bezier(
            W(0.08, sy * 0.23, -0.07),
            W(0.32, sy * 0.25, -0.01),
            W(0.58, sy * 0.22, -0.09),
            W(0.80, sy * 0.14, 0.04),
            steps=10,
        )
        _bm_add_uv_tube(bm, uv_layer, lip_pts, [scale * (0.072 - 0.022 * k / 10.0) for k in range(11)], segs=10, mat_idx=0, u_rep=1.0, v_rep=2.0)

        # Iconic double-curled Ruyi nostril wing scroll at front of snout!
        nostril_scroll = _eval_cubic_bezier(
            W(0.64, sy * 0.14, 0.08),
            W(0.86, sy * 0.23, 0.15),
            W(0.95, sy * 0.18, 0.29),
            W(0.76, sy * 0.13, 0.28),
            steps=10,
        )
        _bm_add_uv_tube(bm, uv_layer, nostril_scroll, [scale * (0.062 * (1.0 - 0.44 * k / 10.0)) for k in range(11)], segs=10, mat_idx=0)
        # Deep sculpted nostril cavity
        _bm_add_uv_sphere(bm, uv_layer, W(0.77, sy * 0.145, 0.155), 0.044 * scale, 0.034 * scale, 0.040 * scale, segs=8, rings=6, mat_idx=5, rot_mat=rot_m)

    # 5 Plump Scalloped Nasal Bridge Armor Scales down top of muzzle
    for ni in range(5):
        nx = 0.20 + ni * 0.125
        nz = 0.24 - 0.014 * abs(ni - 2)
        _bm_add_dragon_scale(
            bm, uv_layer,
            W(nx, 0.0, nz), D(-1.0, 0.0, 0.22), D(0.0, 0.0, 1.0), D(0.0, 1.0, 0.0),
            length=0.16 * scale, width=0.18 * scale, thickness=0.052 * scale, mat_idx=0,
        )

    # --- B. PARTED SCULPTED LOWER JAW, WARM INNER MOUTH, TONGUE & PROMINENT IVORY FANGS ---
    jaw_pts = [
        W(0.04, 0.0, -0.14),
        W(0.28, 0.0, -0.25),
        W(0.52, 0.0, -0.26),
        W(0.71, 0.0, -0.18),
    ]
    jaw_radii = [0.165 * scale, 0.150 * scale, 0.128 * scale, 0.090 * scale]
    _bm_add_uv_tube(bm, uv_layer, jaw_pts, jaw_radii, segs=12, mat_idx=1, cap_ends=True, oval_ratio=0.72)

    _bm_add_uv_sphere(bm, uv_layer, W(0.36, 0.0, -0.10), 0.25 * scale, 0.15 * scale, 0.12 * scale, segs=10, rings=8, mat_idx=5, rot_mat=rot_m)
    tongue_pts = _eval_cubic_bezier(W(0.18, 0.0, -0.14), W(0.38, 0.0, -0.11), W(0.56, 0.0, -0.13), W(0.67, 0.0, -0.06), steps=8)
    _bm_add_uv_tube(bm, uv_layer, tongue_pts, [scale * (0.064 * (1.0 - 0.65 * k / 8.0)) for k in range(9)], segs=8, mat_idx=5, oval_ratio=0.55)

    for sy in (-1.0, 1.0):
        # Heroic Curved Pearly-White Upper Canine Fang (prominently peeking over jaw as in photo!)
        uf_pts = _eval_cubic_bezier(
            W(0.57, sy * 0.165, -0.03),
            W(0.61, sy * 0.185, -0.13),
            W(0.58, sy * 0.180, -0.21),
            W(0.52, sy * 0.160, -0.27),
            steps=7,
        )
        _bm_add_uv_tube(bm, uv_layer, uf_pts, [scale * (0.036 * (1.0 - 0.86 * k / 7.0)) for k in range(8)], segs=8, mat_idx=3)
        # Curved Lower Fang
        lf_pts = _eval_cubic_bezier(
            W(0.52, sy * 0.13, -0.20),
            W(0.56, sy * 0.14, -0.14),
            W(0.55, sy * 0.135, -0.09),
            W(0.51, sy * 0.125, -0.05),
            steps=5,
        )
        _bm_add_uv_tube(bm, uv_layer, lf_pts, [scale * (0.027 * (1.0 - 0.85 * k / 5.0)) for k in range(6)], segs=7, mat_idx=3)
        for ti in range(5):
            tx = 0.24 + ti * 0.065
            _bm_add_uv_tube(bm, uv_layer, [W(tx, sy * 0.15, -0.05), W(tx + 0.01, sy * 0.155, -0.12)], [0.019 * scale, 0.004 * scale], segs=6, mat_idx=3)
            _bm_add_uv_tube(bm, uv_layer, [W(tx, sy * 0.13, -0.19), W(tx + 0.01, sy * 0.132, -0.13)], [0.017 * scale, 0.004 * scale], segs=6, mat_idx=3)

    # --- C. GLOWING MOLTEN AMBER-GOLD EYES + ARMORED BROWS & EYELIDS ---
    for sy in (-1.0, 1.0):
        eye_c = W(0.20, sy * 0.230, 0.155)
        eye_rot = rot_m @ Matrix.Rotation(math.radians(sy * 78.0), 3, "Z") @ Matrix.Rotation(math.radians(90.0), 3, "Y")
        _bm_add_uv_sphere(bm, uv_layer, eye_c, 0.076 * scale, 0.076 * scale, 0.076 * scale, segs=14, rings=10, mat_idx=4, rot_mat=eye_rot)

        # Heavy sculpted upper brow ridge framing the radiant golden eye
        brow_pts = _eval_cubic_bezier(
            W(0.37, sy * 0.21, 0.19),
            W(0.24, sy * 0.29, 0.29),
            W(0.06, sy * 0.29, 0.27),
            W(-0.14, sy * 0.24, 0.18),
            steps=10,
        )
        _bm_add_uv_tube(bm, uv_layer, brow_pts, [scale * (0.052 + 0.034 * math.sin(math.pi * k / 10.0)) for k in range(11)], segs=10, mat_idx=0)
        lid_pts = _eval_cubic_bezier(
            W(0.33, sy * 0.22, 0.115),
            W(0.21, sy * 0.27, 0.080),
            W(0.10, sy * 0.26, 0.100),
            W(0.02, sy * 0.23, 0.145),
            steps=8,
        )
        _bm_add_uv_tube(bm, uv_layer, lid_pts, [scale * (0.028 * (0.7 + 0.3 * math.sin(math.pi * k / 8.0))) for k in range(9)], segs=8, mat_idx=0)

        # 6 Silky Sweeping Flame-Eyebrow Plumes curling UPWARD & BACK from the brow!
        for bi in range(6):
            bf = bi / 5.0
            br_root = W(0.30 - bf * 0.24, sy * (0.24 + 0.02 * bf), 0.26 + 0.03 * math.sin(bf * math.pi))
            br_len = scale * (0.34 + 0.22 * bf)
            _bm_add_sculpted_flame_lock(
                bm, uv_layer,
                br_root,
                br_root + D(-0.35, sy * 0.22, 0.88) * (br_len * 0.38),
                br_root + D(-0.68, sy * 0.16, 0.72) * (br_len * 0.74),
                br_root + D(-0.56, sy * 0.10, 0.86) * br_len,  # Delicate upward flame curl tip!
                width_base=0.048 * scale,
                thickness=0.020 * scale,
                steps=8,
                mat_idx=2,
                normal_bias=D(0.15, sy * 0.96, 0.20),
            )

    # --- D. TWIN SOARING MULTI-TINED PEARL-IVORY DEER ANTLERS & DRAGON EARS ---
    for sy in (-1.0, 1.0):
        # Tall graceful S-curved antlers rising proudly UPWARD above the flame crown (matching reference photo!)
        antler_pts = _eval_cubic_bezier(
            W(-0.02, sy * 0.15, 0.28),
            W(-0.14, sy * 0.22, 0.64),
            W(-0.36, sy * 0.19, 0.94),
            W(-0.46, sy * 0.14, 1.24),
            steps=12,
        )
        _bm_add_uv_tube(bm, uv_layer, antler_pts, [scale * (0.044 * (1.0 - 0.80 * (k / 12.0) ** 0.85)) for k in range(13)], segs=10, mat_idx=3, u_rep=1.0, v_rep=2.0)
        # Forward upward tine
        t1_r = antler_pts[4]
        t1_pts = _eval_cubic_bezier(
            t1_r,
            t1_r + D(0.22, sy * 0.12, 0.92) * (0.16 * scale),
            t1_r + D(0.16, sy * 0.10, 0.95) * (0.30 * scale),
            t1_r + D(0.06, sy * 0.06, 0.98) * (0.44 * scale),
            steps=8,
        )
        _bm_add_uv_tube(bm, uv_layer, t1_pts, [scale * (0.025 * (1.0 - 0.84 * k / 8.0)) for k in range(9)], segs=8, mat_idx=3)
        # Rear sweeping royal tine
        t2_r = antler_pts[7]
        t2_pts = _eval_cubic_bezier(
            t2_r,
            t2_r + D(-0.32, sy * 0.16, 0.88) * (0.14 * scale),
            t2_r + D(-0.44, sy * 0.12, 0.86) * (0.28 * scale),
            t2_r + D(-0.50, sy * 0.08, 0.88) * (0.38 * scale),
            steps=7,
        )
        _bm_add_uv_tube(bm, uv_layer, t2_pts, [scale * (0.020 * (1.0 - 0.84 * k / 7.0)) for k in range(8)], segs=7, mat_idx=3)

        # Sculpted leaf-shaped dragon ear
        ear_r = W(-0.14, sy * 0.25, 0.14)
        _bm_add_sculpted_flame_lock(
            bm, uv_layer,
            ear_r,
            ear_r + D(-0.42, sy * 0.50, 0.42) * (0.18 * scale),
            ear_r + D(-0.74, sy * 0.40, 0.50) * (0.32 * scale),
            ear_r + D(-0.86, sy * 0.26, 0.40) * (0.42 * scale),
            width_base=0.068 * scale,
            thickness=0.024 * scale,
            steps=7,
            mat_idx=0,
            normal_bias=D(0.2, sy * 0.95, 0.2),
        )

    # --- E. TWIN LONG DOUBLE-S FLOWING WHISKERS (RÂU RỒNG DÀI) ---
    for sy in (-1.0, 1.0):
        w_pts = _eval_cubic_bezier(
            W(0.68, sy * 0.18, 0.05),
            W(1.02, sy * 0.36, 0.16),
            W(0.72, sy * 0.40, -0.28),
            W(0.22, sy * 0.28, -0.58),
            steps=14,
        )
        _bm_add_uv_tube(bm, uv_layer, w_pts, [scale * (0.025 * (1.0 - 0.84 * (k / 14.0) ** 0.85)) for k in range(15)], segs=8, mat_idx=2)

    # --- F. SILKY 72-LOCK FLOWING FLAME-HAIR MANE HALO, CHEEK WAVES & CHIN BEARD ---
    # 1) Upper Crown & Forehead Licking Flame Waves (24 slender wavy upward-curling locks!)
    for i in range(24):
        row = i // 12         # 0 = front crown, 1 = taller outer back halo
        col = i % 12
        frac = col / 11.0
        ang_side = (frac - 0.5) * math.pi * 0.98
        ry = math.sin(ang_side) * (0.24 + 0.06 * row)
        rz = 0.22 + math.cos(ang_side) * (0.13 + 0.05 * row)
        rx = 0.02 - 0.18 * row + 0.08 * math.cos(ang_side) - 0.04 * (col % 2)
        m_root = W(rx, ry, rz)
        m_len = scale * (0.48 + 0.24 * row + 0.16 * math.sin(frac * math.pi) + 0.09 * ((i * 5) % 3))
        # Iconic reference photo curl: sweep back-up then flick UPWARD into delicate flame peaks!
        up_lift = 0.55 + 0.42 * math.cos(ang_side) + 0.10 * row
        sway_y = math.sin(ang_side) * 0.30
        _bm_add_sculpted_flame_lock(
            bm, uv_layer,
            m_root,
            m_root + D(-0.46, sway_y * 1.05, up_lift * 1.05) * (m_len * 0.36),
            m_root + D(-0.78, sway_y * 0.80, up_lift * 0.85) * (m_len * 0.72),
            m_root + D(-0.62, sway_y * 0.55, up_lift * 1.12 + 0.14 * math.sin(i * 1.9)) * m_len,
            width_base=scale * (0.058 + 0.014 * row),
            thickness=scale * (0.025 + 0.006 * row),
            steps=9,
            mat_idx=2,
            normal_bias=D(0.18, -0.94 if ry <= 0.08 else 0.88, 0.24),
        )

    # 2) Lush Layered Cheek & Jaw Wave Mane (28 densely overlapping silky S-wave locks!)
    for sy in (-1.0, 1.0):
        for ci in range(14):
            layer = ci // 7
            idx = ci % 7
            cf = idx / 6.0
            rx = 0.12 - cf * 0.28 - 0.12 * layer
            ry = sy * (0.24 + 0.05 * layer + 0.03 * math.sin(cf * math.pi))
            rz = 0.14 - cf * 0.36 + 0.03 * layer
            m_root = W(rx, ry, rz)
            m_len = scale * (0.46 + 0.22 * math.sin(cf * math.pi) + 0.14 * layer + 0.07 * (idx % 2))
            z_sweep = 0.16 - cf * 0.44
            wave_tip = 0.20 if (idx % 2 == 0) else -0.14
            _bm_add_sculpted_flame_lock(
                bm, uv_layer,
                m_root,
                m_root + D(-0.56, sy * 0.30, z_sweep + 0.16) * (m_len * 0.35),
                m_root + D(-0.88, sy * 0.20, z_sweep - 0.06) * (m_len * 0.72),
                m_root + D(-0.94, sy * 0.12, z_sweep + wave_tip) * m_len,
                width_base=scale * 0.056,
                thickness=scale * 0.025,
                steps=9,
                mat_idx=2,
                normal_bias=D(0.10, sy * 0.96, 0.15),
            )

    # 3) Regal Layered Goatee & Flowing Chin Beard (20 silky downward-sweeping locks!)
    for bi in range(20):
        bf = bi / 19.0
        bx = 0.66 - bf * 0.60
        by = (0.0 if bi % 3 == 0 else (-0.12 if bi % 3 == 1 else 0.12)) * (0.45 + 0.65 * bf)
        bz = -0.22 - 0.04 * math.sin(bf * math.pi)
        b_root = W(bx, by, bz)
        b_len = scale * (0.34 + 0.22 * math.sin(bf * math.pi) + 0.08 * (bi % 2))
        _bm_add_sculpted_flame_lock(
            bm, uv_layer,
            b_root,
            b_root + D(-0.14, by * 1.1, -0.94) * (b_len * 0.36),
            b_root + D(-0.52, by * 0.8, -0.82) * (b_len * 0.72),
            b_root + D(-0.78, by * 0.5, -0.60) * b_len,
            width_base=scale * 0.050,
            thickness=scale * 0.022,
            steps=8,
            mat_idx=2,
            normal_bias=D(0.22, -0.94, -0.12),
        )


# ==================== 4. ARTICULATED SCALY FORELEG & 4-TALONED CLAW ====================
def _bm_add_dragon_leg_and_claw(bm, uv_layer, shoulder, elbow, wrist, palm_dir, claw_scale=1.0, hold_pearl=False):
    sh, el, wr = Vector(shoulder), Vector(elbow), Vector(wrist)
    leg_pts = _eval_cubic_bezier(sh, (sh + el) * 0.5 + Vector((0.0, -0.06, 0.04)), el, wr, steps=12)
    leg_r = [claw_scale * (0.148 - 0.062 * (k / 12.0) ** 0.85) for k in range(13)]
    _bm_add_uv_tube(bm, uv_layer, leg_pts, leg_r, segs=10, mat_idx=0, cap_ends=True, u_rep=2.0, v_rep=2.5)

    for k in range(2, 11, 2):
        p = leg_pts[k]
        tang = (leg_pts[k + 1] - leg_pts[k - 1]).normalized()
        _, n, b = _make_frame(tang, Vector((0.0, -1.0, 0.0)))
        for ang_deg in (-65, -20, 25, 70):
            a = math.radians(ang_deg)
            out = (n * math.cos(a) + b * math.sin(a)).normalized()
            side = tang.cross(out).normalized()
            _bm_add_dragon_scale(
                bm, uv_layer,
                p + out * (leg_r[k] * 0.88), -tang, out, side,
                length=0.13 * claw_scale, width=0.095 * claw_scale, thickness=0.026 * claw_scale, mat_idx=0,
            )

    # 6 Silky Apricot-Gold Elbow Flame Plumes
    for fi in range(6):
        ff = fi / 5.0
        f_root = el + Vector((-0.04 * ff, -0.04, 0.04 - 0.07 * ff))
        f_len = claw_scale * (0.34 + 0.14 * math.sin(ff * math.pi))
        _bm_add_sculpted_flame_lock(
            bm, uv_layer,
            f_root,
            f_root + Vector((-0.44, -0.18, 0.14 - 0.34 * ff)) * f_len,
            f_root + Vector((-0.80, -0.12, -0.04 - 0.36 * ff)) * f_len,
            f_root + Vector((-0.96, -0.06, -0.14 - 0.28 * ff)) * f_len,
            width_base=0.046 * claw_scale,
            thickness=0.020 * claw_scale,
            steps=7,
            mat_idx=2,
            normal_bias=Vector((0.0, -1.0, 0.2)),
        )

    pd = Vector(palm_dir).normalized()
    _, pn, pb = _make_frame(pd, Vector((0.0, -1.0, 0.0)))
    _bm_add_uv_sphere(bm, uv_layer, wr + pd * (0.04 * claw_scale), 0.095 * claw_scale, 0.088 * claw_scale, 0.095 * claw_scale, segs=10, rings=8, mat_idx=0)

    finger_specs = [
        (-0.56, 0.34, 0.29),
        (-0.14, 0.46, 0.32),
        (0.28, 0.36, 0.30),
        (0.76, -0.18, 0.24),
    ]
    for s_off, n_off, flen in finger_specs:
        f_dir = (pd * 0.78 + pb * s_off + pn * n_off).normalized()
        curl_in = (-pn * 0.45 - pb * (s_off * 0.35) + pd * 0.55).normalized()
        p0 = wr + f_dir * (0.05 * claw_scale)
        p1 = p0 + f_dir * (flen * 0.52 * claw_scale)
        p2 = p1 + (f_dir * 0.45 + curl_in * 0.65).normalized() * (flen * 0.48 * claw_scale)
        _bm_add_uv_tube(bm, uv_layer, [p0, (p0 + p1) * 0.5, p1, p2], [0.038 * claw_scale, 0.034 * claw_scale, 0.028 * claw_scale, 0.020 * claw_scale], segs=8, mat_idx=0)
        t_tip = p2 + (curl_in * 0.85 - pd * 0.35).normalized() * (0.14 * claw_scale)
        t_mid = (p2 + t_tip) * 0.5 + f_dir * (0.03 * claw_scale)
        _bm_add_uv_tube(bm, uv_layer, [p2, t_mid, t_tip], [0.022 * claw_scale, 0.014 * claw_scale, 0.004 * claw_scale], segs=7, mat_idx=3)

    if hold_pearl:
        pearl_pos = wr + pd * (0.19 * claw_scale) + pn * (0.02 * claw_scale)
        _bm_add_uv_sphere(bm, uv_layer, pearl_pos, 0.165 * claw_scale, 0.155 * claw_scale, 0.165 * claw_scale, segs=18, rings=14, mat_idx=6)


# ==================== 5. MAIN ENTRYPOINT: BUILD ENTIRE V2 IMPERIAL GATE DRAGON ====================
def build_imperial_gate_dragon(y_gate=-13.50, collection=None):
    """
    Constructs and links the complete V2 museum-grade sculpted 3D Imperial Gate Dragon
    ('Gate_Imperial_Dragon_Masterpiece') matching every color and micro-detail of the photo!
    """
    if collection is None:
        collection = bpy.data.collections.get("ENTRANCE") or bpy.context.scene.collection

    old = bpy.data.objects.get("Gate_Imperial_Dragon_Masterpiece")
    if old is not None:
        bpy.data.objects.remove(old, do_unlink=True)

    mats_dict = _build_dragon_materials()
    mat_list = [
        mats_dict["scale"],        # 0: Velvety Alabaster-Ivory plump overlapping scales w/ warm champagne creases
        mats_dict["belly"],        # 1: Ribbed warm buttercream ventral belly scutes
        mats_dict["mane"],         # 2: Airbrushed Ivory -> Peach-Champagne -> Apricot-Gold flowing mane & flames
        mats_dict["horn"],         # 3: Pearl-Ivory Bone antlers, fangs & talons
        mats_dict["eye"],          # 4: Glowing Molten Amber-Gold dragon eyes
        mats_dict["mouth"],        # 5: Warm shadowed terracotta inner mouth & tongue
        mats_dict["pearl"],        # 6: Luminous cream-gold Dragon Pearl held by front claw
        mats_dict["cloud"],        # 7: Pure Alabaster Snow-White carved flat-relief Ruyi cloud scrolls
        mats_dict["pine"],         # 8: Delicate feathery drooping deep-emerald pine/fern collar
        mats_dict["bb_stem"],      # 9: Deep sage inner foliage stems for Baby's Breath base mounds
        mats_dict["bb_floret"],    # 10: Crisp 3D snow-white micro-floret tufts (Hoa Bi Trắng!)
    ]

    bm = bmesh.new()
    uv_layer = bm.loops.layers.uv.new("UVMap")

    # ------------------------------------------------------------------
    # A. 4-SEGMENT MULTI-COIL SERPENTINE BODY SPLINE (110 SMOOTH STATIONS!)
    # ------------------------------------------------------------------
    # Segment 1: Tight Lower-Left Spiral Tail Loop (elevated slightly so 100% visible above Baby's Breath!)
    seg1 = _eval_cubic_bezier(
        (-4.88, y_gate - 0.56, 1.32),   # Curled tail tip inside tight spiral
        (-5.42, y_gate - 0.62, 0.88),
        (-5.88, y_gate - 0.62, 1.92),   # Far-left outer spiral arc
        (-4.88, y_gate - 0.58, 1.88),   # Upper-left spiral crest
        steps=24,
    )
    # Segment 2: Mid-Left S-Sweep Rising High into Towering Upper-Left Back Arch!
    seg2 = _eval_cubic_bezier(
        (-4.88, y_gate - 0.58, 1.88),
        (-4.36, y_gate - 0.48, 1.44),
        (-4.48, y_gate - 0.52, 2.86),   # Steep regal climb up upper-left arch
        (-3.76, y_gate - 0.54, 3.38),   # Iconic High Upper Back Peak behind Head!
        steps=28,
    )
    # Segment 3: Sweeping Down Behind Clouds & Emerging BOLDLY IN FRONT as Foreground Lower-Right Scaled Coil!
    seg3 = _eval_cubic_bezier(
        (-3.76, y_gate - 0.54, 3.38),
        (-3.14, y_gate - 0.44, 3.10),
        (-3.46, y_gate - 0.88, 0.92),   # Sweeps BOLDLY IN FRONT of cloud bank!
        (-2.48, y_gate - 0.90, 1.24),   # Foreground lower-right scaled coil just like photo!
        steps=32,
    )
    # Segment 4: Rising Powerfully Through Emerald Pine Collar into Monumental Dragon Head!
    seg4 = _eval_cubic_bezier(
        (-2.48, y_gate - 0.90, 1.24),
        (-2.08, y_gate - 0.66, 2.02),
        (-2.36, y_gate - 0.72, 2.94),
        (-1.72, y_gate - 0.86, 3.38),   # Monumental Head Skull Pivot!
        steps=26,
    )

    body_pts = seg1[:-1] + seg2[:-1] + seg3[:-1] + seg4
    n_body = len(body_pts)

    body_radii = []
    for i in range(n_body):
        u = i / float(n_body - 1)
        r = (
            0.072
            + 0.168 * (u ** 0.46)
            + 0.036 * math.sin(u * math.pi * 2.2)
            - 0.025 * math.exp(-(((u - 0.92) / 0.09) ** 2))
        )
        body_radii.append(max(0.068, min(0.242, r)))

    # Plump smooth muscular core (matches velvety ivory scale tone -> ZERO dark gaps!)
    _bm_add_uv_tube(bm, uv_layer, body_pts, [r * 0.95 for r in body_radii], segs=16, mat_idx=0, cap_ends=True, u_rep=4.0, v_rep=22.0)

    # ------------------------------------------------------------------
    # B. ~1,200 TIGHTLY INTERLOCKING PLUMP 3D SCALES + BELLY SCUTES + SILKY FLAME FINS
    # ------------------------------------------------------------------
    prev_up = None
    for i in range(2, n_body - 2):
        p = body_pts[i]
        u = i / float(n_body - 1)
        tang = (body_pts[i + 1] - body_pts[i - 1]).normalized()
        dorsal = Vector((-tang.z, -0.18, tang.x))
        if dorsal.length < 1e-4:
            dorsal = Vector((0.0, -0.2, 1.0))
        dorsal.normalize()
        if 50 <= i <= 78:
            dorsal = Vector((tang.z, -0.22, -tang.x)).normalized()
        if prev_up is not None and dorsal.dot(prev_up) < -0.55 and not (48 <= i <= 80):
            dorsal = -dorsal
        prev_up = dorsal

        front_n = Vector((0.0, -1.0, 0.0))
        front_n = front_n - tang * front_n.dot(tang)
        if front_n.length < 1e-4:
            front_n = dorsal
        front_n.normalize()
        lat = tang.cross(front_n).normalized()
        r_loc = body_radii[i]

        # 1) Tightly Interlocking Velvety Rounded 3D Scales (11 per ring on thick coils, 8 on tail!)
        n_ring_scales = 11 if r_loc > 0.16 else 8
        stagger = 0.5 if (i % 2 == 1) else 0.0
        for si in range(n_ring_scales):
            frac_s = ((si + stagger) / float(n_ring_scales)) - 0.5
            ang = frac_s * math.radians(244.0)
            out_dir = (front_n * math.cos(ang) + lat * math.sin(ang)).normalized()
            side_dir = tang.cross(out_dir).normalized()
            sc_pos = p + out_dir * (r_loc * 0.90)
            sc_len = max(0.095, r_loc * 0.72)
            sc_wid = max(0.078, (2.0 * math.pi * r_loc / float(n_ring_scales)) * 1.24)
            _bm_add_dragon_scale(
                bm, uv_layer,
                sc_pos, -tang, out_dir, side_dir,
                length=sc_len, width=sc_wid, thickness=r_loc * 0.145, mat_idx=0,
            )

        # 2) Curved Cream-Ivory Belly Scutes along inner curve
        if i % 2 == 0:
            belly_out = (front_n * 0.44 - dorsal * 0.88).normalized()
            belly_side = tang.cross(belly_out).normalized()
            _bm_add_belly_scute(
                bm, uv_layer,
                p + belly_out * (r_loc * 0.80), tang, belly_out, belly_side,
                width=r_loc * 1.40, length=max(0.11, r_loc * 0.68), thickness=r_loc * 0.13, mat_idx=1,
            )

        # 3) Sleek Silky Airbrushed Apricot-Gold Dorsal Flame Fins along visible outer arcs!
        show_fin = (
            (3 <= i <= 26)        # Radial flame crown around lower-left spiral tail!
            or (32 <= i <= 54)    # Tall graceful licking flames on upper-left back arch!
            or (66 <= i <= 84)    # Bold foreground lower-right coil flame plumes!
            or (90 <= i <= 104)   # Neck flame plumes blending into head mane!
        )
        if show_fin and (i % 2 == 0 or (35 <= i <= 51)):
            if i <= 26:
                fin_dir = p - Vector((-5.16, y_gate - 0.58, 1.40))
                fin_dir.y = -0.16
                fin_dir.normalize()
            elif i <= 54:
                fin_dir = Vector((-0.42 + 0.52 * ((i - 32) / 22.0), -0.14, 0.94)).normalized()
            elif i <= 84:
                fin_dir = Vector((0.66, -0.22, -0.58)).normalized()
            else:
                fin_dir = Vector((-0.82, -0.16, 0.52)).normalized()

            pulse = 1.0 + 0.26 * math.sin(i * 1.75)
            fin_len = (0.34 + 0.24 * math.sin(u * math.pi)) * pulse
            if 36 <= i <= 50:
                fin_len *= 1.24
            f_root = p + fin_dir * (r_loc * 0.78)
            c1 = f_root + (fin_dir * 0.88 - tang * 0.18) * (fin_len * 0.40)
            c2 = f_root + (fin_dir * 0.96 - tang * 0.46) * (fin_len * 0.76)
            f_tip = f_root + (fin_dir * 0.78 - tang * 0.70 + Vector((0, 0, 0.18))) * fin_len
            _bm_add_sculpted_flame_lock(
                bm, uv_layer,
                f_root, c1, c2, f_tip,
                width_base=0.062 + 0.016 * (i % 2),
                thickness=0.026,
                steps=8,
                mat_idx=2,
                normal_bias=Vector((0.0, -1.0, 0.14)),
            )

    # Iconic Curled Triple Tail-Tip Flame Fan at far bottom-left spiral tip!
    tail_p = body_pts[1]
    for dx, dz, fl in ((-0.58, 0.48, 0.44), (-0.16, 0.68, 0.52), (0.34, 0.50, 0.42)):
        fd = Vector((dx, -0.18, dz)).normalized()
        _bm_add_sculpted_flame_lock(
            bm, uv_layer,
            tail_p,
            tail_p + fd * (fl * 0.45) + Vector((0.0, -0.05, 0.08)),
            tail_p + fd * (fl * 0.82) + Vector((0.08, -0.04, 0.06)),
            tail_p + fd * fl,
            width_base=0.058, thickness=0.024, steps=8, mat_idx=2,
            normal_bias=Vector((0.0, -1.0, 0.10)),
        )

    # ------------------------------------------------------------------
    # C. MONUMENTAL SCULPTED IMPERIAL DRAGON HEAD (V2 MASTERWORK!)
    # ------------------------------------------------------------------
    _build_imperial_dragon_head(
        bm, uv_layer,
        head_origin=(-1.72, y_gate - 0.86, 3.38),
        yaw_deg=-15.0,
        pitch_deg=2.0,
        scale=1.18,
    )

    # ------------------------------------------------------------------
    # D. HERO FORELEG + 4-TALONED CLAW HOLDING PEARL (BOLDLY IN FRONT OF WHITE CLOUDS!)
    # ------------------------------------------------------------------
    _bm_add_dragon_leg_and_claw(
        bm, uv_layer,
        shoulder=(-2.38, y_gate - 0.66, 2.74),
        elbow=(-2.06, y_gate - 0.88, 2.86),
        wrist=(-1.50, y_gate - 1.00, 2.50),
        palm_dir=(0.42, -0.34, -0.84),
        claw_scale=1.10,
        hold_pearl=True,
    )
    _bm_add_dragon_leg_and_claw(
        bm, uv_layer,
        shoulder=(-3.72, y_gate - 0.58, 1.92),
        elbow=(-4.16, y_gate - 0.72, 2.02),
        wrist=(-3.86, y_gate - 0.78, 1.60),
        palm_dir=(0.65, -0.35, -0.68),
        claw_scale=0.84,
        hold_pearl=False,
    )

    # ------------------------------------------------------------------
    # E. PURE ALABASTER SNOW-WHITE CARVED FLAT-RELIEF RUYI CLOUDS (ZERO BLOBS!)
    # ------------------------------------------------------------------
    hero_clouds = [
        ((-1.98, y_gate - 0.88, 2.02), 0.39, 1.38, 0.25, 1.0, 0.09),
        ((-2.44, y_gate - 0.84, 1.70), 0.43, 1.35, 1.20, -1.0, 0.09),
        ((-1.80, y_gate - 0.84, 1.54), 0.34, 1.32, -0.50, 1.0, 0.08),
        ((-2.28, y_gate - 0.80, 2.24), 0.30, 1.28, 0.85, -1.0, 0.08),
    ]
    mid_clouds = [
        ((-3.84, y_gate - 0.72, 1.94), 0.44, 1.38, 0.40, -1.0, 0.09),
        ((-4.28, y_gate - 0.68, 1.62), 0.40, 1.35, 1.65, 1.0, 0.08),
        ((-3.44, y_gate - 0.72, 1.66), 0.34, 1.32, -0.80, 1.0, 0.08),
        ((-3.94, y_gate - 0.66, 1.12), 0.38, 1.34, 0.90, -1.0, 0.08),
    ]
    for pos, rad, turns, sang, mx, dy in hero_clouds + mid_clouds:
        _bm_add_carved_ruyi_cloud(bm, uv_layer, pos, rad, turns=turns, start_ang=sang, mirror_x=mx, depth_y=dy, mat_idx=7)

    # ------------------------------------------------------------------
    # F. DELICATE FEATHERY DROOPING DEEP-EMERALD PINE/FERN COLLAR UNDER CHIN
    # ------------------------------------------------------------------
    pine_clusters = [
        ((-2.28, y_gate - 0.74, 2.94), 38, 0.62, 0.68),   # Soft lush dark-pine curtain directly under chin!
        ((-3.10, y_gate - 0.62, 2.50), 18, 0.44, 0.50),   # Subtle dark-emerald crevice accent behind neck
        ((-1.96, y_gate - 0.68, 1.16), 12, 0.36, 0.38),   # Delicate greenery peeking under front cloud
    ]
    for pc, cnt, spread_x, droop_z in pine_clusters:
        p_org = Vector(pc)
        for fi in range(cnt):
            ff = fi / float(max(1, cnt - 1))
            ang = (ff - 0.5) * math.pi * 1.18
            layer_y = -0.06 * (fi % 3)
            root = p_org + Vector((math.sin(ang) * spread_x * 0.55, layer_y, 0.08 * math.cos(ang * 2.0) - 0.04 * (fi % 2)))
            frond_len = droop_z * (0.64 + 0.46 * ((fi * 7) % 5) / 4.0)
            sway_x = math.sin(ang) * 0.20
            _bm_add_sculpted_flame_lock(
                bm, uv_layer,
                root,
                root + Vector((sway_x * 0.5, -0.10, -0.38)) * frond_len,
                root + Vector((sway_x * 0.8, -0.08, -0.78)) * frond_len,
                root + Vector((sway_x * 1.0, -0.02, -1.04)) * frond_len,
                width_base=0.028,
                thickness=0.011,
                steps=6,
                mat_idx=8,
                normal_bias=Vector((0.0, -1.0, 0.0)),
            )

    # ------------------------------------------------------------------
    # G. REAL 3D AIRY WHITE BABY'S BREATH (HOA BI TRẮNG) FLORAL MOUNDS AT BASE
    # ------------------------------------------------------------------
    bb_mounds = [
        ((-5.52, y_gate - 0.72, 0.42), 0.72, 0.50, 0.50, 101),
        ((-4.34, y_gate - 0.80, 0.44), 0.78, 0.54, 0.54, 202),
        ((-3.16, y_gate - 0.84, 0.42), 0.76, 0.54, 0.52, 303),
        ((-2.16, y_gate - 0.78, 0.40), 0.64, 0.48, 0.48, 404),
    ]
    for bc, rx, ry, rz, seed in bb_mounds:
        _bm_add_babys_breath_bush(bm, uv_layer, bc, rx, ry, rz, seed=seed, stem_mat=9, floret_mat=10)

    # Finalize clean Blender Mesh Object
    mesh = bpy.data.meshes.new("Gate_Imperial_Dragon_Masterpiece_Mesh")
    bm.normal_update()
    bm.to_mesh(mesh)
    bm.free()

    for mat in mat_list:
        mesh.materials.append(mat)

    obj = bpy.data.objects.new("Gate_Imperial_Dragon_Masterpiece", mesh)
    collection.objects.link(obj)
    obj.location = (0.0, 0.0, 0.0)

    tri_count = sum(max(1, len(p.vertices) - 2) for p in mesh.polygons)
    print(f"IMPERIAL_GATE_DRAGON_V2_BUILT verts={len(mesh.vertices)} polys={len(mesh.polygons)} tris={tri_count} mats={len(mat_list)}")
    return obj
