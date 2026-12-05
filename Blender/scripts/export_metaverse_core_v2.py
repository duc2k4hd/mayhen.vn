"""
Read-only Blender 5.2.3 export script for Mayhen Wedding Metaverse Core V2 GLB.
Does NOT save or alter the source .blend file!
Optimizations & Luxury Royal Ivory-Champagne Palace Redesign applied in memory before GLB export:
1. Removes the 12 static seated NPCs (which blocked real guests on banquet chairs)
   and redundant plaza/arrival clones, keeping the 8 core living wedding NPCs.
2. Expands the Grand Concert Stage (+76% dance floor: 13.40m x 5.25m, 3.40m wide catwalk/stairs).
3. Eliminates ALL black/dark-charcoal surfaces inside the wedding marquee, replacing them with
   a luminous Vietnamese 5-Star Royal Wedding Palace palette:
   - Pearl-Ivory Silk & Champagne-Gold Baroque Damask Walls (normal-mapped!)
   - Luminous Warm Ivory-Blush Satin Ceiling Canopy with subtle golden fairy micro-stars
   - Polished Italian Cream-Gold Marble Stage, Catwalk, Stairs & Photobooth Riser
   - Brushed Champagne-Gold Structural Trusses, Pearl-Ivory Event Speakers & Warm Antique Bronze trim
4. Adds rich surrounding luxury wedding architecture & botanical details around all 4 sides of the hall:
   - Full-length Neoclassical Ivory-Marble & 24K Gold Wainscoting, 20 Fluted Pilasters, Crown Cornice & Cove LED
   - 16 Classic 2-Arm Crystal & Brass Wall Sconces + 10 Illuminated Neoclassical Arched Palace Mirrors
   - Full-Width Pleated Crimson & Ivory Silk Stage-Wing Drapes behind both LED screens + Side Bay Drapes
   - Continuous Eave Floral & Crystal Icicle Fairy-Light Garlands + 24 Instanced 3D Rose Capital Clusters
   - 4 Illuminated Indoor Cherry-Blossom / Champagne Rose Canopy Trees in the hall corners
   - 6 Sculpted 24K Gold & Marble Pedestal Floral Urns along the side bays
   - 2 Luxury Champagne, Macaron & Wedding Dessert Side Consoles with crystal flutes & candelabras
   - 4 Extra Wing Crystal Chandeliers + 8 Overhead Golden Fairy-Light Canopy Festoons
5. Exports WebP (quality 78) glTF 2.0 binary to mayhen_royal_crimson_core_v2.glb.
"""

import math
import os
import sys
import bpy
import bmesh
import numpy as np
from mathutils import Vector, Matrix

SCRIPT_DIR = os.path.dirname(os.path.abspath(__file__))
if SCRIPT_DIR not in sys.path:
    sys.path.append(SCRIPT_DIR)

from wedding_assets_builder import (
    _finalize_bmesh_obj,
    _bm_add_box,
    _bm_add_cyl,
    _bm_add_lathe,
    _bm_add_tube_along_points,
)
from build_imperial_gate_dragon import (
    build_shared_sculpture_materials,
    build_imperial_gate_dragon,
)
from build_imperial_gate_phoenix import (
    build_imperial_gate_phoenix,
    retint_center_arch_garland_white,
)
from build_photobooth_studio import (
    fix_all_venue_easels_and_piclights,
    build_luxury_photobooth_studio,
)

OUT_GLB = r"d:\Project\Laravel\mayhen.vn\public\assets\virtual-venues\royal-crimson-marquee\v1\mayhen_royal_crimson_core_v2.glb"

KEEP_NPC_PREFIXES = (
    "NPC_Ceremony_Bride",
    "NPC_Ceremony_Groom",
    "NPC_Ceremony_MC",
    "NPC_Always_Waiter_L",
    "NPC_Always_Waiter_R",
    "NPC_Always_Photographer",
    "NPC_Always_Receptionist_QR",
    "NPC_Always_Usher_Gate",
)

removed_count = 0
to_remove = []
for obj in list(bpy.data.objects):
    if obj.name.startswith("NPC_"):
        if not any(obj.name.startswith(pref) for pref in KEEP_NPC_PREFIXES):
            to_remove.append(obj)

for obj in to_remove:
    bpy.data.objects.remove(obj, do_unlink=True)
    removed_count += 1

for _ in range(3):
    bpy.ops.outliner.orphans_purge(do_local_ids=True, do_linked_ids=True, do_recursive=True)


# ==================== 1. GRAND CONCERT STAGE EXPANSION (+76% DANCEABLE AREA) ====================
def _set_obj(name, loc=None, scale=None):
    obj = bpy.data.objects.get(name)
    if not obj:
        return None
    if loc is not None:
        obj.location = loc
    if scale is not None:
        obj.scale = scale
    return obj


_set_obj("Stage_Main_Platform", loc=(0.0, 9.28, 0.325), scale=(13.40 / 11.60, 5.25 / 3.45, 1.0))
_set_obj("Stage_Platform_GoldFront", loc=(0.0, 6.64, 0.64), scale=(13.44 / 11.64, 1.0, 1.0))
_set_obj("Stage_Platform_LEDStrip", loc=(0.0, 6.63, 0.58), scale=(13.20 / 11.40, 1.0, 1.0))
_set_obj("Stage_GoboLight_Center", loc=(0.0, 8.35, 0.658), scale=(1.35, 1.35, 1.0))

front_rose_xs = [-6.10, -5.20, -4.30, -3.40, -2.50, 2.50, 3.40, 4.30, 5.20, 6.10]
for idx, rx in enumerate(front_rose_xs):
    _set_obj(f"Stage_FrontEdge_3DRose_{idx:02d}", loc=(rx, 6.78, 0.72))

_set_obj("Stage_Catwalk_Runway", loc=(0.0, 5.46, 0.225), scale=(3.40 / 2.80, 2.42 / 3.22, 1.0))
_set_obj("Stage_Catwalk_GoldTrim_L", loc=(-1.70, 5.46, 0.44), scale=(1.0, 2.44 / 3.24, 1.0))
_set_obj("Stage_Catwalk_GoldTrim_R", loc=(1.70, 5.46, 0.44), scale=(1.0, 2.44 / 3.24, 1.0))
_set_obj("Stage_Catwalk_RedCarpet", loc=(0.0, 5.55, 0.458), scale=(2.30 / 1.88, 2.62 / 3.60, 1.0))
_set_obj("Stage_GoboLight_Catwalk", loc=(0.0, 5.45, 0.464))
_set_obj("Stage_Aisle_Step", loc=(0.0, 3.96, 0.11), scale=(3.40 / 2.40, 0.62 / 0.52, 1.0))
_set_obj("Stage_Step_GoldStrip", loc=(0.0, 3.65, 0.21), scale=(3.42 / 2.42, 1.0, 1.0))

cat_ys_old = [55, 62, 69, 76]
cat_ys_new = [4.55, 5.15, 5.75, 6.35]
for y_old, y_new in zip(cat_ys_old, cat_ys_new):
    _set_obj(f"Catwalk_3DRoseBorder_-12_{y_old}", loc=(-1.52, y_new, 0.56))
    _set_obj(f"Catwalk_3DRoseBorder_12_{y_old}", loc=(1.52, y_new, 0.56))

_set_obj("Stage_Royal_WeddingCake_5Tier", loc=(-5.15, 9.55, 0.65))
_set_obj("Stage_Champagne_Pyramid_30Glass", loc=(5.15, 9.55, 0.65))
_set_obj("Stage_MamQua_6Trays", loc=(5.35, 5.25, 0.0))
_set_obj("Stage_ProSpeakerTower_L", loc=(-7.38, 8.65, 0.0))
_set_obj("Stage_ProSpeakerTower_R", loc=(7.38, 8.65, 0.0))
_set_obj("Stage_ColdSpark_Unit_01", loc=(-1.68, 4.32, 0.45))
_set_obj("Stage_ColdSpark_Unit_02", loc=(1.68, 4.32, 0.45))
_set_obj("Stage_ColdSpark_Unit_03", loc=(-3.25, 6.76, 0.65))
_set_obj("Stage_ColdSpark_Unit_04", loc=(3.25, 6.76, 0.65))
_set_obj("Stage_SparkPlume_01", loc=(-1.68, 4.32, 0.45))
_set_obj("Stage_SparkPlume_02", loc=(1.68, 4.32, 0.45))
_set_obj("Stage_SparkPlume_03", loc=(-3.25, 6.76, 0.65))
_set_obj("Stage_SparkPlume_04", loc=(3.25, 6.76, 0.65))


# ==================== 2. ROYAL IVORY-CHAMPAGNE PALACE PROCEDURAL PBR TEXTURES & MATERIALS (ZERO BLACK!) ====================
def _make_blender_image(name, rgba_array, is_non_color=False):
    h, w, _ = rgba_array.shape
    img = bpy.data.images.new(name=name, width=w, height=h, alpha=True, float_buffer=False)
    flat = np.clip(rgba_array, 0.0, 1.0).astype(np.float32).reshape(-1)
    img.pixels.foreach_set(flat)
    if is_non_color:
        img.colorspace_settings.name = "Non-Color"
    img.pack()
    return img


def _height_to_normal(height_2d, strength=1.8):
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


def _new_pbr_mat(name, base_rgba=(0.95, 0.91, 0.84, 1.0), metallic=0.0, roughness=0.45, em_rgba=None, em_str=0.0, albedo_img=None, normal_img=None, emissive_img=None, uv_scale=(1.0, 1.0), norm_str=0.6):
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
        mapping = nodes.new("ShaderNodeMapping")
        mapping.inputs["Scale"].default_value = (uv_scale[0], uv_scale[1], 1.0)
        mat.node_tree.links.new(coord.outputs["UV"], mapping.inputs["Vector"])

        if albedo_img:
            tn = nodes.new("ShaderNodeTexImage")
            tn.image = albedo_img
            mat.node_tree.links.new(mapping.outputs["Vector"], tn.inputs["Vector"])
            mat.node_tree.links.new(tn.outputs["Color"], bsdf.inputs["Base Color"])

        if normal_img:
            tn = nodes.new("ShaderNodeTexImage")
            tn.image = normal_img
            nm = nodes.new("ShaderNodeNormalMap")
            nm.inputs["Strength"].default_value = norm_str
            mat.node_tree.links.new(mapping.outputs["Vector"], tn.inputs["Vector"])
            mat.node_tree.links.new(tn.outputs["Color"], nm.inputs["Color"])
            mat.node_tree.links.new(nm.outputs["Normal"], bsdf.inputs["Normal"])

        if emissive_img and em_str > 0.0:
            tn = nodes.new("ShaderNodeTexImage")
            tn.image = emissive_img
            mat.node_tree.links.new(mapping.outputs["Vector"], tn.inputs["Vector"])
            mat.node_tree.links.new(tn.outputs["Color"], bsdf.inputs["Emission Color"])
            bsdf.inputs["Emission Strength"].default_value = em_str

    return mat


def _build_luxury_interior_materials():
    # A. Warm Pearl-Ivory Pleated Silk & Champagne Baroque Damask Wall Texture (512x512)
    sz = 512
    yy, xx = np.mgrid[0:sz, 0:sz].astype(np.float32) / float(sz)
    pleat = 0.5 + 0.5 * np.sin(xx * 18.0 * 2.0 * math.pi)
    fine_weave = 0.5 + 0.5 * np.sin(xx * 96.0 * math.pi) * np.cos(yy * 72.0 * math.pi)
    # Elegant diamond damask wedding filigree motif
    du = np.abs(((xx * 4.0) % 1.0) - 0.5) * 2.0
    dv = np.abs(((yy * 4.0) % 1.0) - 0.5) * 2.0
    diamond = np.exp(-((du + dv - 0.82) ** 2) * 34.0)
    rosette = np.exp(-((du * du + dv * dv) * 18.0)) * (0.65 + 0.35 * np.cos(np.arctan2(dv + 1e-5, du + 1e-5) * 8.0))
    damask = np.clip(diamond * 0.65 + rosette * 0.85, 0.0, 1.0)

    # Warm champagne-ivory silk base (#F0DFC6) with rich warm gold-champagne damask (#D7B88A) — zero cool grey!
    albedo = np.ones((sz, sz, 4), dtype=np.float32)
    fold_shade = 0.90 + 0.10 * pleat + 0.015 * fine_weave
    albedo[:, :, 0] = fold_shade * (0.945 - 0.085 * damask)
    albedo[:, :, 1] = fold_shade * (0.865 - 0.125 * damask)
    albedo[:, :, 2] = fold_shade * (0.755 - 0.175 * damask)
    vert_glow = 0.95 + 0.05 * np.sin(yy * math.pi)
    albedo[:, :, :3] *= vert_glow[:, :, None]

    wall_height = pleat * 0.65 + damask * 0.28 + fine_weave * 0.08
    wall_alb_img = _make_blender_image("tex_royal_cream_wall_albedo", albedo, False)
    wall_nrm_img = _make_blender_image("tex_royal_cream_wall_normal", _height_to_normal(wall_height, 2.4), True)

    mat_cream_wall = _new_pbr_mat(
        "Mat_Royal_Cream_Wall",
        base_rgba=(0.94, 0.86, 0.75, 1.0),
        metallic=0.05,
        roughness=0.56,
        em_rgba=(0.94, 0.82, 0.66, 1.0),
        em_str=0.14,
        albedo_img=wall_alb_img,
        normal_img=wall_nrm_img,
        uv_scale=(5.0, 1.8),
        norm_str=0.58,
    )

    # B. Luminous Warm Champagne-Cream Satin Ceiling Canopy + Soft Golden Twinkling Fairy Micro-Stars (ZERO GREY/BLACK!)
    can_pleat = 0.5 + 0.5 * np.sin(xx * 14.0 * 2.0 * math.pi + np.sin(yy * 6.0 * math.pi) * 0.35)
    can_rib = 0.5 + 0.5 * np.cos(yy * 10.0 * 2.0 * math.pi)
    can_alb = np.ones((sz, sz, 4), dtype=np.float32)
    c_sh = 0.91 + 0.075 * can_pleat + 0.015 * can_rib
    can_alb[:, :, 0] = c_sh * 0.955
    can_alb[:, :, 1] = c_sh * 0.880
    can_alb[:, :, 2] = c_sh * 0.775

    # Soft warm self-glow silk canopy base (so downward-facing ceiling ALWAYS glows warm cream-champagne, NEVER grey!) + sparkling golden fairy dots
    rng = np.random.default_rng(20261205)
    em_arr = np.zeros((sz, sz, 4), dtype=np.float32)
    em_arr[:, :, 0] = 0.22 * c_sh
    em_arr[:, :, 1] = 0.175 * c_sh
    em_arr[:, :, 2] = 0.125 * c_sh
    em_arr[:, :, 3] = 1.0
    for _ in range(150):
        sx = int(rng.integers(6, sz - 6))
        sy = int(rng.integers(6, sz - 6))
        rad = float(rng.uniform(1.4, 2.8))
        bright = float(rng.uniform(0.65, 1.0))
        x0, x1 = max(0, sx - 5), min(sz, sx + 6)
        y0, y1 = max(0, sy - 5), min(sz, sy + 6)
        gy, gx = np.mgrid[y0:y1, x0:x1].astype(np.float32)
        d2 = ((gx - sx) ** 2 + (gy - sy) ** 2) / (rad * rad)
        glow = np.exp(-d2 * 1.6) * bright
        em_arr[y0:y1, x0:x1, 0] = np.clip(em_arr[y0:y1, x0:x1, 0] + glow * 0.78, 0.0, 1.0)
        em_arr[y0:y1, x0:x1, 1] = np.clip(em_arr[y0:y1, x0:x1, 1] + glow * 0.66, 0.0, 1.0)
        em_arr[y0:y1, x0:x1, 2] = np.clip(em_arr[y0:y1, x0:x1, 2] + glow * 0.40, 0.0, 1.0)

    can_alb_img = _make_blender_image("tex_champagne_canopy_albedo", can_alb, False)
    can_em_img = _make_blender_image("tex_champagne_canopy_emissive", em_arr, False)
    can_nrm_img = _make_blender_image("tex_champagne_canopy_normal", _height_to_normal(can_pleat * 0.7 + can_rib * 0.3, 1.6), True)

    mat_canopy = _new_pbr_mat(
        "Mat_Champagne_Canopy",
        base_rgba=(0.95, 0.88, 0.78, 1.0),
        metallic=0.0,
        roughness=0.58,
        em_str=1.05,
        albedo_img=can_alb_img,
        normal_img=can_nrm_img,
        emissive_img=can_em_img,
        uv_scale=(3.5, 4.5),
        norm_str=0.40,
    )

    # C. Polished Italian Calacatta Cream-Gold Marble for Grand Stage, Catwalk, Stairs & Photobooth Riser
    t1 = np.sin((xx * 3.5 + yy * 2.2) * 2.0 * math.pi + np.sin(yy * 5.0 * math.pi) * 1.6)
    t2 = np.sin((xx * 7.0 - yy * 4.5) * 2.0 * math.pi + np.cos(xx * 6.0 * math.pi) * 1.4)
    vein = np.exp(-((t1 * 0.65 + t2 * 0.35) ** 2) * 14.0)
    vein_fine = np.exp(-(((t2 * 0.7 - t1 * 0.3) - 0.25) ** 2) * 32.0)
    m_alb = np.ones((sz, sz, 4), dtype=np.float32)
    m_alb[:, :, 0] = 0.895 - 0.145 * vein - 0.065 * vein_fine
    m_alb[:, :, 1] = 0.845 - 0.185 * vein - 0.090 * vein_fine
    m_alb[:, :, 2] = 0.765 - 0.235 * vein - 0.125 * vein_fine
    m_alb_img = _make_blender_image("tex_stage_champagne_marble_albedo", m_alb, False)

    mat_stage_marble = _new_pbr_mat(
        "Mat_Stage_Champagne_Marble",
        base_rgba=(0.90, 0.84, 0.76, 1.0),
        metallic=0.06,
        roughness=0.26,
        albedo_img=m_alb_img,
        uv_scale=(3.0, 2.0),
    )

    # D. Illuminated Neoclassical Palace Arched Mirror / Frosted Champagne Lattice Window Glass
    w_alb = np.ones((256, 256, 4), dtype=np.float32)
    wy, wx = np.mgrid[0:256, 0:256].astype(np.float32) / 256.0
    glow_v = 0.76 + 0.24 * np.exp(-((wx - 0.5) ** 2) * 4.2) * (0.68 + 0.32 * wy)
    w_alb[:, :, 0] = glow_v * 0.96
    w_alb[:, :, 1] = glow_v * 0.87
    w_alb[:, :, 2] = glow_v * 0.72
    w_img = _make_blender_image("tex_palace_mirror_glow", w_alb, False)

    mat_palace_window = _new_pbr_mat(
        "Mat_Palace_Window_Glow",
        base_rgba=(0.95, 0.86, 0.72, 1.0),
        metallic=0.26,
        roughness=0.18,
        em_rgba=(0.98, 0.85, 0.64, 1.0),
        em_str=0.34,
        albedo_img=w_img,
    )

    # E. Soft Blush-Rose Silk Accent & Warm Cream-Marble Pilaster Material
    mat_blush_silk = _new_pbr_mat(
        "Mat_Blush_Rose_Silk",
        base_rgba=(0.90, 0.68, 0.70, 1.0),
        metallic=0.02,
        roughness=0.50,
    )
    mat_pearl_pilaster = _new_pbr_mat(
        "Mat_Pearl_Marble_Pilaster",
        base_rgba=(0.91, 0.85, 0.77, 1.0),
        metallic=0.04,
        roughness=0.34,
    )
    mat_speaker_mesh = _new_pbr_mat(
        "Mat_Speaker_Champagne_Mesh",
        base_rgba=(0.66, 0.58, 0.47, 1.0),
        metallic=0.52,
        roughness=0.38,
    )
    mat_tree_bark = _new_pbr_mat(
        "Mat_Blossom_Trunk_GoldWood",
        base_rgba=(0.56, 0.43, 0.31, 1.0),
        metallic=0.18,
        roughness=0.52,
    )

    return {
        "Royal_Cream_Wall": mat_cream_wall,
        "Champagne_Canopy": mat_canopy,
        "Stage_Marble": mat_stage_marble,
        "Palace_Window": mat_palace_window,
        "Blush_Silk": mat_blush_silk,
        "Pearl_Pilaster": mat_pearl_pilaster,
        "Speaker_Mesh": mat_speaker_mesh,
        "Blossom_Trunk": mat_tree_bark,
    }


new_mats = _build_luxury_interior_materials()


def _replace_obj_material(obj_name, new_mat, slot_idx=0):
    obj = bpy.data.objects.get(obj_name)
    if not obj or obj.type != "MESH" or not obj.data:
        return
    if len(obj.data.materials) == 0:
        obj.data.materials.append(new_mat)
    elif slot_idx < len(obj.data.materials):
        obj.data.materials[slot_idx] = new_mat


# Replace ALL pitch-black Starlight walls, pitched roof canopy & gable with Warm Pearl-Ivory Silk & Champagne Canopy!
for wall_n in ("Wall_Starlight_Left", "Wall_Starlight_Right", "Wall_Starlight_Back"):
    _replace_obj_material(wall_n, new_mats["Royal_Cream_Wall"], 0)

for ceil_n in ("Roof_Starlight_Left", "Roof_Starlight_Right", "Front_Gable_Tympanum"):
    _replace_obj_material(ceil_n, new_mats["Champagne_Canopy"], 0)

# Lift Roof_Exterior_RidgeLED slightly above outer PVC shell so zero bright white ridge seam leaks inside ceiling!
ridge_led = bpy.data.objects.get("Roof_Exterior_RidgeLED")
if ridge_led:
    ridge_led.location.z = 6.86

# Replace dark charcoal Stage, Catwalk, Stairs & Photobooth Riser with Polished Cream-Gold Marble!
for stage_n in ("Stage_Main_Platform", "Stage_Catwalk_Runway", "Stage_Aisle_Step", "Photobooth_VelvetRiser"):
    _replace_obj_material(stage_n, new_mats["Stage_Marble"], 0)

# Upgrade Speakers from black PA boxes to Luxury Pearl-Ivory & Champagne-Gold Event Speakers!
mat_tiffany = bpy.data.materials.get("Mat_Tiffany_White")
for sp_n in ("Stage_ProSpeakerTower_L", "Stage_ProSpeakerTower_R"):
    if mat_tiffany:
        _replace_obj_material(sp_n, mat_tiffany, 0)
    _replace_obj_material(sp_n, new_mats["Speaker_Mesh"], 1)

# Warm up Mat_Stage_Charcoal (par cans, FOH desk, cold spark housings, piano) from near-black to Antique Champagne-Bronze!
mat_charcoal = bpy.data.materials.get("Mat_Stage_Charcoal")
if mat_charcoal and mat_charcoal.node_tree:
    for nd in mat_charcoal.node_tree.nodes:
        if nd.type == "BSDF_PRINCIPLED":
            nd.inputs["Base Color"].default_value = (0.38, 0.30, 0.22, 1.0)
            nd.inputs["Metallic"].default_value = 0.55
            nd.inputs["Roughness"].default_value = 0.34

# Warm up Aluminum Space-Frame Trusses from cold industrial grey to Brushed Champagne Gold-Silver!
mat_truss = bpy.data.materials.get("Mat_Truss_Silver")
if mat_truss and mat_truss.node_tree:
    for nd in mat_truss.node_tree.nodes:
        if nd.type == "BSDF_PRINCIPLED":
            nd.inputs["Base Color"].default_value = (0.91, 0.84, 0.68, 1.0)
            nd.inputs["Metallic"].default_value = 0.78
            nd.inputs["Roughness"].default_value = 0.26


# ==================== 3. RICH SURROUNDING LUXURY WEDDING ARCHITECTURE, FLORALS & DETAILS ====================
col_arch = bpy.data.collections.get("ARCHITECTURE") or bpy.context.scene.collection
col_orn = bpy.data.collections.get("ORNAMENTS") or col_arch
col_fl = bpy.data.collections.get("FLOWERS") or col_arch
col_fab = bpy.data.collections.get("FABRICS") or col_arch
col_lgt = bpy.data.collections.get("LIGHTING") or col_arch

m_gold = bpy.data.materials.get("Mat_Gold_Brass")
m_bulb = bpy.data.materials.get("Mat_Chandelier_Bulb")
m_glow = bpy.data.materials.get("Mat_Monogram_Glow")
m_crystal = bpy.data.materials.get("Mat_Crystal_Glass")
m_ivory = bpy.data.materials.get("Mat_Ivory_Silk")
m_crimson = bpy.data.materials.get("Mat_Crimson_Velvet")
m_burgundy = bpy.data.materials.get("Mat_Velvet_Burgundy") or m_crimson
m_rose_red = bpy.data.materials.get("Mat_Rose_Crimson")
m_rose_cream = bpy.data.materials.get("Mat_Rose_Cream")
m_blossom = bpy.data.materials.get("Mat_Blossom_Pink")
m_foliage = bpy.data.materials.get("Mat_Foliage_Green")
m_porcelain = bpy.data.materials.get("Mat_Porcelain")

# Reuse existing hyper-detailed prototype meshes via zero-cost GPU instancing!
proto_floral_obj = bpy.data.objects.get("Hall_AisleCol_L_1_3DRoseDome")
proto_floral_mesh = proto_floral_obj.data if proto_floral_obj else None
proto_chandelier_obj = bpy.data.objects.get("Hall_CrystalChandelier_01")
proto_chandelier_mesh = proto_chandelier_obj.data if proto_chandelier_obj else None


def _add_pleated_curtain_bm(bm, x0, x1, y_base, z0, z1, pleat_depth, pleat_count, mat_idx, along_y=False, fixed_x=0.0):
    steps = max(12, pleat_count * 3)
    verts_b, verts_t = [], []
    for i in range(steps + 1):
        t = i / float(steps)
        wave = math.sin(t * pleat_count * 2.0 * math.pi) * (pleat_depth * 0.5)
        if along_y:
            py = x0 + (x1 - x0) * t
            px = fixed_x + wave
            verts_b.append(bm.verts.new((px, py, z0)))
            verts_t.append(bm.verts.new((px, py, z1)))
        else:
            px = x0 + (x1 - x0) * t
            py = y_base + wave
            verts_b.append(bm.verts.new((px, py, z0)))
            verts_t.append(bm.verts.new((px, py, z1)))
    uv_l = bm.loops.layers.uv.verify()
    for i in range(steps):
        f = bm.faces.new((verts_b[i], verts_b[i + 1], verts_t[i + 1], verts_t[i]))
        f.material_index = mat_idx
        f.smooth = True
        u0 = (i / float(steps)) * max(1.0, abs(x1 - x0) * 0.4)
        u1 = ((i + 1) / float(steps)) * max(1.0, abs(x1 - x0) * 0.4)
        for lp, uv in zip(f.loops, [(u0, 0.0), (u1, 0.0), (u1, 1.0), (u0, 1.0)]):
            lp[uv_l].uv = uv


# --- 3A. FULL-LENGTH NEOCLASSICAL WAINSCOTING, 20 FLUTED PILASTERS, CROWN CORNICE, COVE LED, 16 WALL SCONCES & 10 ARCHED PALACE MIRRORS ---
bm_hall = bmesh.new()
hall_mats = [
    new_mats["Pearl_Pilaster"],   # 0: Pearl-Marble Plinth, Pilaster Shaft & Cornice
    m_gold,                       # 1: 24K Gold Capitals, Moulding, Frames & Sconce Arms
    m_bulb,                       # 2: Warm Glowing Sconce Candle Shades & Cove Accents
    m_glow,                       # 3: Continuous Soft Champagne Cove LED Strip
    m_crystal,                    # 4: Crystal Prism Sconce Drops
    new_mats["Palace_Window"],    # 5: Luminous Arched Palace Mirror / Window Glass
]

pilaster_ys = [-13.10, -11.20, -8.40, -6.00, -3.20, -0.80, 1.95, 3.65, 6.80, 11.65]
sconce_ys = [-11.20, -8.40, -6.00, -3.20, -0.80, 1.95, 3.65, 6.80]
mirror_bay_ys = [-12.15, -2.00, 5.20, 8.35, 10.20]

for side_sign in (-1.0, 1.0):
    wx = side_sign * 9.18
    inw = -side_sign  # inward normal toward hall center X=0

    # Continuous Ivory-Marble Baseboard Plinth, Dado Rail, Crown Cornice & Warm Glowing Cove LED (Y = -13.4 .. +11.9)
    _bm_add_box(bm_hall, (0.14, 25.3, 0.30), (wx + inw * 0.04, -0.75, 0.15), mat_idx=0)
    _bm_add_box(bm_hall, (0.16, 25.3, 0.045), (wx + inw * 0.05, -0.75, 0.31), mat_idx=1)
    _bm_add_box(bm_hall, (0.13, 25.3, 0.065), (wx + inw * 0.05, -0.75, 1.06), mat_idx=1)
    _bm_add_box(bm_hall, (0.18, 25.3, 0.14), (wx + inw * 0.07, -0.75, 4.48), mat_idx=0)
    _bm_add_box(bm_hall, (0.20, 25.3, 0.055), (wx + inw * 0.08, -0.75, 4.39), mat_idx=1)
    _bm_add_box(bm_hall, (0.06, 25.2, 0.040), (wx + inw * 0.12, -0.75, 4.44), mat_idx=3)

    # 10 Grand Fluted Neoclassical Pilasters per side (20 total!)
    for py in pilaster_ys:
        # Base pedestal + fluted shaft + gold side beads + stepped Corinthian gold capital
        _bm_add_box(bm_hall, (0.24, 0.42, 0.36), (wx + inw * 0.08, py, 0.18), mat_idx=0)
        _bm_add_box(bm_hall, (0.26, 0.45, 0.05), (wx + inw * 0.09, py, 0.38), mat_idx=1)
        _bm_add_box(bm_hall, (0.18, 0.34, 3.82), (wx + inw * 0.07, py, 2.31), mat_idx=0)
        for dy_fl in (-0.12, 0.0, 0.12):
            _bm_add_box(bm_hall, (0.04, 0.028, 3.66), (wx + inw * 0.16, py + dy_fl, 2.30), mat_idx=1)
        _bm_add_box(bm_hall, (0.26, 0.46, 0.09), (wx + inw * 0.10, py, 4.24), mat_idx=1)
        _bm_add_box(bm_hall, (0.28, 0.52, 0.07), (wx + inw * 0.11, py, 4.33), mat_idx=0)

    # Recessed 24K Gold Lower Wainscoting Moulding Panels inside every bay!
    for bi in range(len(pilaster_ys) - 1):
        ya, yb = pilaster_ys[bi] + 0.32, pilaster_ys[bi + 1] - 0.32
        bay_len = yb - ya
        if bay_len < 0.70:
            continue
        yc = 0.5 * (ya + yb)
        _bm_add_box(bm_hall, (0.04, bay_len, 0.035), (wx + inw * 0.06, yc, 0.42), mat_idx=1)
        _bm_add_box(bm_hall, (0.04, bay_len, 0.035), (wx + inw * 0.06, yc, 0.96), mat_idx=1)
        _bm_add_box(bm_hall, (0.04, 0.035, 0.56), (wx + inw * 0.06, ya, 0.69), mat_idx=1)
        _bm_add_box(bm_hall, (0.04, 0.035, 0.56), (wx + inw * 0.06, yb, 0.69), mat_idx=1)

    # 8 Classic 2-Arm Crystal & 24K Brass Wall Sconces per side (16 total!)
    for sy in sconce_ys:
        sx_base = wx + inw * 0.17
        # Oval brass wall medallion backplate
        _bm_add_cyl(bm_hall, 0.085, 0.085, 0.035, segs=12, center=(sx_base, sy, 2.66), rot=(0, math.radians(90), 0), mat_idx=1)
        _bm_add_box(bm_hall, (0.04, 0.055, 0.30), (sx_base + inw * 0.01, sy, 2.66), mat_idx=1)
        # Twin graceful curved brass candle arms + glowing warm frosted candle shades + dangling crystal prisms!
        for dy_arm in (-0.16, 0.16):
            pts = [
                (sx_base + inw * 0.02, sy, 2.60),
                (sx_base + inw * 0.15, sy + dy_arm * 0.55, 2.54),
                (sx_base + inw * 0.20, sy + dy_arm, 2.68),
            ]
            _bm_add_tube_along_points(bm_hall, pts, [0.012, 0.011, 0.010], segs=6, mat_idx=1)
            cx_c = sx_base + inw * 0.20
            cy_c = sy + dy_arm
            # Brass candle saucer + glowing warm crystal lamp shade + dangling crystal teardrop
            _bm_add_cyl(bm_hall, 0.048, 0.032, 0.022, segs=10, center=(cx_c, cy_c, 2.69), mat_idx=1)
            _bm_add_lathe(bm_hall, [(0.032, 2.70), (0.058, 2.84), (0.040, 2.94), (0.008, 2.95)], segs=10, center=(cx_c, cy_c, 0.0), mat_idx=2)
            _bm_add_lathe(bm_hall, [(0.004, 2.52), (0.018, 2.59), (0.004, 2.66)], segs=6, center=(cx_c, cy_c, 0.0), mat_idx=4)

    # 5 Sculpted Neoclassical Arched Palace Mirrors / Illuminated Lattice Windows per side (10 total!)
    for my in mirror_bay_ys:
        mx = wx + inw * 0.07
        mw = 1.16
        z_bot = 1.26
        z_spring = 3.22
        arch_r = mw * 0.5
        # Soft luminous champagne mirror-glass panel (rectangular lower + arched upper fan)
        _bm_add_box(bm_hall, (0.03, mw - 0.04, z_spring - z_bot), (mx, my, 0.5 * (z_bot + z_spring)), mat_idx=5)
        # Upper arch glass fan
        n_arc = 14
        arc_pts_outer = []
        v_center = bm_hall.verts.new((mx + inw * 0.018, my, z_spring))
        arc_verts = []
        for ai in range(n_arc + 1):
            ang = math.pi * (ai / float(n_arc))
            ay = my + math.cos(ang) * (arch_r - 0.02)
            az = z_spring + math.sin(ang) * (arch_r - 0.02)
            arc_verts.append(bm_hall.verts.new((mx + inw * 0.018, ay, az)))
            arc_pts_outer.append((mx + inw * 0.04, my + math.cos(ang) * arch_r, z_spring + math.sin(ang) * arch_r))
        for ai in range(n_arc):
            f = bm_hall.faces.new((v_center, arc_verts[ai], arc_verts[ai + 1]) if side_sign < 0 else (v_center, arc_verts[ai + 1], arc_verts[ai]))
            f.material_index = 5
            f.smooth = True
        # Outer 24K Gold Arch Frame + Side Jambs + Bottom Sill
        _bm_add_tube_along_points(bm_hall, arc_pts_outer, [0.038] * len(arc_pts_outer), segs=6, mat_idx=1)
        _bm_add_box(bm_hall, (0.065, 0.055, z_spring - z_bot + 0.04), (mx + inw * 0.03, my - arch_r, 0.5 * (z_bot + z_spring)), mat_idx=1)
        _bm_add_box(bm_hall, (0.065, 0.055, z_spring - z_bot + 0.04), (mx + inw * 0.03, my + arch_r, 0.5 * (z_bot + z_spring)), mat_idx=1)
        _bm_add_box(bm_hall, (0.095, mw + 0.14, 0.065), (mx + inw * 0.04, my, z_bot), mat_idx=1)
        # Elegant Horizontal & Vertical Gold Mullion Bars + Arch Keystone Medallion!
        _bm_add_box(bm_hall, (0.045, mw - 0.02, 0.028), (mx + inw * 0.03, my, z_spring), mat_idx=1)
        _bm_add_box(bm_hall, (0.045, mw - 0.02, 0.022), (mx + inw * 0.03, my, 2.24), mat_idx=1)
        _bm_add_box(bm_hall, (0.045, 0.022, (z_spring + arch_r) - z_bot - 0.04), (mx + inw * 0.03, my, 0.5 * (z_bot + z_spring + arch_r)), mat_idx=1)
        _bm_add_cyl(bm_hall, 0.065, 0.065, 0.05, segs=10, center=(mx + inw * 0.045, my, z_spring + arch_r + 0.02), rot=(0, math.radians(90), 0), mat_idx=1)

# Interior Entrance Wall Luxury Wainscoting & 4 Brass Sconces flanking the inside of Dragon-Phoenix Gate (Y = -13.18)!
for side_sign in (-1.0, 1.0):
    _bm_add_box(bm_hall, (7.30, 0.12, 0.28), (side_sign * 5.45, -13.18, 0.14), mat_idx=0)
    _bm_add_box(bm_hall, (7.30, 0.14, 0.055), (side_sign * 5.45, -13.18, 1.06), mat_idx=1)
    _bm_add_box(bm_hall, (7.30, 0.16, 0.12), (side_sign * 5.45, -13.18, 4.46), mat_idx=0)
    _bm_add_box(bm_hall, (7.20, 0.06, 0.04), (side_sign * 5.45, -13.12, 4.42), mat_idx=3)
    for gx_s in (3.2, 6.2):
        sx = side_sign * gx_s
        _bm_add_cyl(bm_hall, 0.08, 0.08, 0.035, segs=10, center=(sx, -13.12, 2.68), rot=(math.radians(90), 0, 0), mat_idx=1)
        _bm_add_lathe(bm_hall, [(0.035, 2.68), (0.065, 2.84), (0.042, 2.95), (0.008, 2.96)], segs=10, center=(sx, -13.00, 0.0), mat_idx=2)

# Rear Stage Wing Gold Cornice & Illuminated Crown Arch Frames behind BOTH Left & Right LED Screens (Y = +11.80)!
_bm_add_box(bm_hall, (18.4, 0.18, 0.14), (0.0, 11.88, 4.94), mat_idx=1)
_bm_add_box(bm_hall, (18.2, 0.06, 0.045), (0.0, 11.82, 4.86), mat_idx=3)
for side_sign in (-1.0, 1.0):
    for rx_p in (5.35, 7.35, 9.05):
        _bm_add_box(bm_hall, (0.28, 0.18, 4.90), (side_sign * rx_p, 11.84, 2.45), mat_idx=0)
        _bm_add_box(bm_hall, (0.34, 0.22, 0.10), (side_sign * rx_p, 11.82, 4.82), mat_idx=1)
    # Soft backlit pearl-gold mirror panel flanking behind each LED wing
    _bm_add_box(bm_hall, (1.65, 0.04, 3.60), (side_sign * 8.20, 11.86, 2.65), mat_idx=5)
    _bm_add_box(bm_hall, (1.72, 0.08, 0.06), (side_sign * 8.20, 11.83, 4.46), mat_idx=1)
    _bm_add_box(bm_hall, (1.72, 0.08, 0.06), (side_sign * 8.20, 11.83, 0.85), mat_idx=1)

_finalize_bmesh_obj("Hall_LuxuryWainscoting_Pilasters_Mirrors", bm_hall, hall_mats, col_arch, smooth=True)


# --- 3B. FULL-WIDTH PLEATED IVORY & ROYAL CRIMSON SILK STAGE-WING & SIDE-BAY DRAPERIES ---
bm_drape = bmesh.new()
drape_mats = [m_ivory, m_crimson, new_mats["Blush_Silk"], m_gold]

# Rear stage wing curtains spanning FULL width behind Left & Right LED screens (eliminates empty dark rear corners!)
_add_pleated_curtain_bm(bm_drape, -9.15, -5.25, 11.78, 0.05, 4.88, 0.13, 10, mat_idx=0)
_add_pleated_curtain_bm(bm_drape, 5.25, 9.15, 11.78, 0.05, 4.88, 0.13, 10, mat_idx=0)
_add_pleated_curtain_bm(bm_drape, -9.18, -7.80, 11.66, 0.05, 4.86, 0.12, 4, mat_idx=1)
_add_pleated_curtain_bm(bm_drape, 7.80, 9.18, 11.66, 0.05, 4.86, 0.12, 4, mat_idx=1)

# Side-wall pleated silk accent drapes flanking every portrait & mirror bay with 24K gold tie-back bands!
side_drape_spans = [
    (-11.05, -10.58, 1), (-9.02, -8.55, 1),
    (-5.85, -5.38, 0), (-3.82, -3.35, 0),
    (-0.65, -0.18, 1), (1.38, 1.85, 1),
    (3.82, 4.42, 2), (6.00, 6.62, 2),
    (7.00, 7.62, 1), (10.95, 11.50, 1),
]
for side_sign in (-1.0, 1.0):
    dx_wall = side_sign * 9.04
    inw = -side_sign
    for y0, y1, m_i in side_drape_spans:
        _add_pleated_curtain_bm(bm_drape, y0, y1, 0.0, 0.30, 4.38, 0.09, 3, mat_idx=m_i, along_y=True, fixed_x=dx_wall)
        # 24K Gold tie-back sash band at waist height Z=1.65m
        _bm_add_box(bm_drape, (0.12, abs(y1 - y0) + 0.04, 0.055), (dx_wall + inw * 0.04, 0.5 * (y0 + y1), 1.65), mat_idx=3)

_finalize_bmesh_obj("Hall_LuxurySilkDrapes_Wings", bm_drape, drape_mats, col_fab, smooth=True)


# --- 3C. CONTINUOUS EAVE FLORAL GARLANDS, CRYSTAL FAIRY ICICLES & OVERHEAD CANOPY FESTOON LIGHTS ---
bm_eave = bmesh.new()
eave_mats = [m_foliage, m_gold, m_bulb, m_crystal, m_rose_cream, m_blossom]

for side_sign in (-1.0, 1.0):
    ex = side_sign * 8.95
    inw = -side_sign
    # Delicate golden-vine & foliage swag with sparkling crystal fairy-light icicle drops + real 3D rose clusters!
    for seg_i in range(len(pilaster_ys) - 1):
        ya, yb = pilaster_ys[seg_i], pilaster_ys[seg_i + 1]
        pts_g = []
        for k in range(9):
            t = k / 8.0
            gy = ya + (yb - ya) * t
            gz = 4.32 - 0.26 * math.sin(t * math.pi)
            pts_g.append((ex + inw * 0.04, gy, gz))
        _bm_add_tube_along_points(bm_eave, pts_g, [0.024 + 0.008 * math.sin(k * 0.9) for k in range(9)], segs=6, mat_idx=0)
        _bm_add_tube_along_points(bm_eave, [(p[0] + inw * 0.015, p[1], p[2] - 0.015) for p in pts_g], [0.010] * 9, segs=5, mat_idx=1)
        # Hanging golden fairy icicles
        for k in range(1, 8, 2):
            gx_f, gy_f, gz_f = pts_g[k]
            drop_l = 0.30 + 0.22 * abs(math.sin(seg_i * 1.7 + k))
            _bm_add_cyl(bm_eave, 0.004, 0.004, drop_l, segs=4, center=(gx_f, gy_f, gz_f - drop_l * 0.5), mat_idx=1)
            _bm_add_lathe(bm_eave, [(0.004, gz_f - drop_l - 0.026), (0.018, gz_f - drop_l), (0.004, gz_f - drop_l + 0.026)], segs=6, center=(gx_f, gy_f, 0.0), mat_idx=2)
        # Instanced multi-petal 3D rose cluster nestled right in the low center of every wide bay swag!
        if proto_floral_mesh and (yb - ya) >= 2.2:
            mid_pt = pts_g[4]
            fl_s = bpy.data.objects.new(f"Hall_EaveSwag_3DRose_{int(side_sign > 0)}_{seg_i:02d}", proto_floral_mesh)
            fl_s.location = (mid_pt[0] + inw * 0.06, mid_pt[1], mid_pt[2] - 0.04)
            fl_s.scale = (0.58, 0.58, 0.52)
            fl_s.rotation_euler = (0.0, math.radians(inw * 112.0), seg_i * 0.9)
            col_fl.objects.link(fl_s)

# 8 Sweeping Warm-Gold Fairy-Light Canopy Festoon Strands criss-crossing high under the Cream Silk Canopy!
festoon_ys = [-11.4, -7.8, -4.2, -0.6, 3.0, 6.4]
for fi, fy in enumerate(festoon_ys):
    pts_f = []
    for k in range(17):
        t = k / 16.0
        fx = -8.80 + 17.60 * t
        # Graceful W-double swag meeting at central ridge
        fz = 4.55 + 0.95 * math.sin(t * math.pi) - 0.28 * abs(math.sin(t * 2.0 * math.pi))
        pts_f.append((fx, fy, fz))
    _bm_add_tube_along_points(bm_eave, pts_f, [0.008] * len(pts_f), segs=4, mat_idx=1)
    for k in range(1, 16, 2):
        bx, by, bz = pts_f[k]
        _bm_add_lathe(bm_eave, [(0.005, bz - 0.032), (0.026, bz), (0.005, bz + 0.032)], segs=6, center=(bx, by, 0.0), mat_idx=2)

_finalize_bmesh_obj("Hall_EaveGarlands_And_FairyFestoons", bm_eave, eave_mats, col_lgt, smooth=True)


# --- 3D. 4 ROMANTIC INDOOR WEDDING BLOSSOM CANOPY TREES + 6 GOLD FLORAL PEDESTAL URNS ---
bm_trees = bmesh.new()
tree_mats = [
    new_mats["Blossom_Trunk"],  # 0: Sculpted Champagne-Wood Trunk & Branches
    m_gold,                     # 1: 24K Gold Planter Urn & Fairy Threads
    new_mats["Pearl_Pilaster"], # 2: Pearl Marble Planter Base
    m_blossom,                  # 3: Soft Blush Pink Cherry Blossoms
    m_rose_cream,               # 4: Ivory Pearl Blossoms
    m_foliage,                  # 5: Lush Emerald Leaves
    m_bulb,                     # 6: Warm Sparkling Fairy Droplet Lights
]

tree_coords = [(-8.55, -11.55), (8.55, -11.55), (-8.55, 6.35), (8.55, 6.35)]
for t_i, (tx, ty) in enumerate(tree_coords):
    inw_x = 1.0 if tx < 0 else -1.0
    # Sculpted 24K Gold & Pearl-Marble Royal Planter Pot
    _bm_add_lathe(
        bm_trees,
        [(0.28, 0.0), (0.30, 0.08), (0.22, 0.16), (0.24, 0.42), (0.34, 0.62), (0.36, 0.68), (0.30, 0.70)],
        segs=14,
        center=(tx, ty, 0.0),
        mat_idx=2,
    )
    _bm_add_cyl(bm_trees, 0.365, 0.365, 0.04, segs=14, center=(tx, ty, 0.66), mat_idx=1)

    # Graceful S-curved main trunk rising to Z=2.75m and leaning gently inward toward the hall
    trunk_pts = [
        (tx, ty, 0.66),
        (tx + inw_x * 0.06, ty + 0.05, 1.35),
        (tx + inw_x * 0.16, ty - 0.04, 2.05),
        (tx + inw_x * 0.28, ty + 0.03, 2.72),
    ]
    _bm_add_tube_along_points(bm_trees, trunk_pts, [0.11, 0.088, 0.068, 0.048], segs=8, mat_idx=0)

    # 5 Sweeping arching blossom branches crowned with REAL instanced multi-petal 3D Rose & Blossom bouquets!
    branch_dirs = [
        (inw_x * 0.88, 0.42, 3.55),
        (inw_x * 0.84, -0.48, 3.45),
        (inw_x * 0.42, 0.82, 3.35),
        (inw_x * 0.40, -0.82, 3.38),
        (inw_x * 0.22, 0.06, 3.76),
    ]
    base_top = trunk_pts[-1]
    for b_i, (bdx, bdy, bz_end) in enumerate(branch_dirs):
        mid = (base_top[0] + bdx * 0.52, base_top[1] + bdy * 0.52, 0.5 * (base_top[2] + bz_end) + 0.10)
        tip = (base_top[0] + bdx * 0.96, base_top[1] + bdy * 0.96, bz_end)
        _bm_add_tube_along_points(bm_trees, [base_top, mid, tip], [0.038, 0.025, 0.014], segs=6, mat_idx=0)
        # Fine secondary twig fork
        twig_tip = (mid[0] + bdx * 0.36 + (0.14 if b_i % 2 == 0 else -0.14), mid[1] + bdy * 0.28, mid[2] + 0.24)
        _bm_add_tube_along_points(bm_trees, [mid, twig_tip], [0.016, 0.009], segs=5, mat_idx=0)

        # Real multi-petal 3D Rose & Foliage floral canopy clusters blooming downward toward guests!
        if proto_floral_mesh:
            for c_idx, (c_pt, c_sc) in enumerate([(tip, 1.08), (twig_tip, 0.80)]):
                fl_t = bpy.data.objects.new(f"Hall_BlossomTree_{t_i+1}_Bloom_{b_i}_{c_idx}", proto_floral_mesh)
                fl_t.location = (c_pt[0], c_pt[1], c_pt[2] + 0.04)
                fl_t.scale = (c_sc * 1.15, c_sc * 1.15, c_sc * 0.82)
                fl_t.rotation_euler = (math.radians(164.0 if c_idx == 0 else 152.0), math.radians(inw_x * 18.0), (t_i + b_i) * 1.1)
                col_fl.objects.link(fl_t)
        # Delicate blush pink blossom buds dotted around branch tips + dangling warm crystal fairy drop!
        for sub_k, (ox, oy, oz) in enumerate([(0.18, 0.12, 0.08), (-0.16, -0.12, 0.06)]):
            _bm_add_lathe(bm_trees, [(0.01, tip[2] + oz - 0.08), (0.09, tip[2] + oz), (0.01, tip[2] + oz + 0.08)], segs=7, center=(tip[0] + ox, tip[1] + oy, 0.0), mat_idx=3)
        drop_h = 0.44 + 0.16 * (b_i % 3)
        _bm_add_cyl(bm_trees, 0.003, 0.003, drop_h, segs=4, center=(tip[0], tip[1], tip[2] - drop_h * 0.5), mat_idx=1)
        _bm_add_lathe(bm_trees, [(0.004, tip[2] - drop_h - 0.028), (0.020, tip[2] - drop_h), (0.004, tip[2] - drop_h + 0.028)], segs=6, center=(tip[0], tip[1], 0.0), mat_idx=6)

# 6 Sculpted 24K Gold & Pearl-Marble Side-Wall Pedestal Urns (outside banquet chair rings!)
urn_coords = [(-8.66, -8.40), (8.66, -8.40), (-8.66, -3.20), (8.66, -3.20), (-8.66, -0.80), (8.66, -0.80)]
for ux, uy in urn_coords:
    _bm_add_box(bm_trees, (0.42, 0.42, 0.06), (ux, uy, 0.03), mat_idx=1)
    _bm_add_cyl(bm_trees, 0.14, 0.16, 0.86, segs=12, center=(ux, uy, 0.49), mat_idx=2)
    _bm_add_box(bm_trees, (0.38, 0.38, 0.05), (ux, uy, 0.94), mat_idx=1)
    _bm_add_lathe(
        bm_trees,
        [(0.12, 0.96), (0.08, 1.04), (0.20, 1.18), (0.24, 1.28), (0.21, 1.30)],
        segs=12,
        center=(ux, uy, 0.0),
        mat_idx=1,
    )

_finalize_bmesh_obj("Hall_BlossomTrees_And_GoldUrns", bm_trees, tree_mats, col_fl, smooth=True)


# --- 3E. 2 LUXURY CHAMPAGNE, MACARON & WEDDING DESSERT SIDE CONSOLES (STAGE WINGS X = ±8.62, Y = +4.95) ---
bm_bar = bmesh.new()
bar_mats = [
    new_mats["Pearl_Pilaster"], # 0: Pearl-Ivory Neoclassical Console Body
    m_gold,                     # 1: 24K Gold Trim, Tiered Stands & Candelabras
    m_crimson,                  # 2: Royal Velvet Table Runner
    m_crystal,                  # 3: Crystal Champagne Flutes & Glass Domes
    m_porcelain,                # 4: Cream Macarons & Petit Fours
    m_blossom,                  # 5: Rose-Pink Macarons & Cupcakes
    m_bulb,                     # 6: Warm Candelabra Candle Flames
]

for side_sign in (-1.0, 1.0):
    bx = side_sign * 8.64
    by = 4.95
    inw = -side_sign

    # Sculpted console cabinet & gold-trimmed marble top
    _bm_add_box(bm_bar, (0.62, 2.08, 0.86), (bx, by, 0.43), mat_idx=0)
    _bm_add_box(bm_bar, (0.66, 2.14, 0.05), (bx, by, 0.885), mat_idx=1)
    _bm_add_box(bm_bar, (0.68, 0.72, 0.025), (bx, by, 0.915), mat_idx=2)
    # Front decorative gold moulding frame on console facade
    _bm_add_box(bm_bar, (0.03, 1.84, 0.04), (bx + inw * 0.31, by, 0.74), mat_idx=1)
    _bm_add_box(bm_bar, (0.03, 1.84, 0.04), (bx + inw * 0.31, by, 0.14), mat_idx=1)

    # Center 3-Tier Luxury Wedding Macaron & Dessert Tower
    _bm_add_cyl(bm_bar, 0.018, 0.022, 0.54, segs=10, center=(bx, by, 1.19), mat_idx=1)
    for t_z, t_r in [(0.96, 0.22), (1.16, 0.17), (1.35, 0.12)]:
        _bm_add_cyl(bm_bar, t_r, t_r, 0.020, segs=16, center=(bx, by, t_z), mat_idx=1)
        n_p = int(t_r * 34)
        for pi in range(max(5, n_p)):
            a = (2.0 * math.pi * pi) / max(5, n_p)
            pr = t_r * 0.68
            _bm_add_cyl(bm_bar, 0.026, 0.026, 0.032, segs=8, center=(bx + math.cos(a) * pr, by + math.sin(a) * pr, t_z + 0.026), mat_idx=(4 if pi % 2 == 0 else 5))

    # Flanking 3-Branch 24K Gold Candelabras with Glowing Candle Flames!
    for dy_c in (-0.72, 0.72):
        cy_c = by + dy_c
        _bm_add_lathe(bm_bar, [(0.085, 0.91), (0.022, 0.96), (0.018, 1.24), (0.036, 1.28)], segs=10, center=(bx, cy_c, 0.0), mat_idx=1)
        for dy_arm in (-0.11, 0.0, 0.11):
            z_top = 1.38 if dy_arm == 0.0 else 1.32
            if dy_arm != 0.0:
                _bm_add_tube_along_points(bm_bar, [(bx, cy_c, 1.18), (bx, cy_c + dy_arm * 0.6, 1.15), (bx, cy_c + dy_arm, z_top - 0.04)], [0.008, 0.008, 0.008], segs=5, mat_idx=1)
            _bm_add_cyl(bm_bar, 0.012, 0.012, 0.11, segs=8, center=(bx, cy_c + dy_arm, z_top + 0.04), mat_idx=4)
            _bm_add_lathe(bm_bar, [(0.004, z_top + 0.095), (0.016, z_top + 0.125), (0.003, z_top + 0.16)], segs=6, center=(bx, cy_c + dy_arm, 0.0), mat_idx=6)

    # 8 Gleaming Crystal Champagne Flutes arranged neatly on gold trays!
    for dy_g in (-0.42, -0.30, 0.30, 0.42):
        for dx_g in (-0.11, 0.11):
            _bm_add_lathe(
                bm_bar,
                [(0.028, 0.91), (0.005, 0.93), (0.005, 1.00), (0.026, 1.04), (0.024, 1.12)],
                segs=8,
                center=(bx + dx_g, by + dy_g, 0.0),
                mat_idx=3,
            )

_finalize_bmesh_obj("Hall_SideChampagne_DessertConsoles", bm_bar, bar_mats, col_orn, smooth=True)


# --- 3F. ZERO-COST INSTANCED 3D ROSE CLUSTERS & 4 EXTRA WING CRYSTAL CHANDELIERS ---
if proto_floral_mesh:
    # 1. Rose clusters blooming atop all 6 Gold Side-Wall Urns!
    for idx_u, (ux, uy) in enumerate(urn_coords):
        fl_u = bpy.data.objects.new(f"Hall_SideUrn_3DRose_{idx_u+1:02d}", proto_floral_mesh)
        fl_u.location = (ux, uy, 1.38)
        fl_u.scale = (0.86, 0.86, 0.86)
        fl_u.rotation_euler = (0.0, 0.0, idx_u * 1.1)
        col_fl.objects.link(fl_u)

    # 2. 16 Elevated 3D Rose Capitals crowning the 8 main pilasters along Left & Right walls!
    for side_idx, side_sign in enumerate((-1.0, 1.0)):
        inw = -side_sign
        for p_i, py in enumerate(sconce_ys):
            fl_p = bpy.data.objects.new(f"Hall_PilasterCapital_Rose_{side_idx}_{p_i:02d}", proto_floral_mesh)
            fl_p.location = (side_sign * 8.95, py, 4.16)
            fl_p.scale = (0.72, 0.72, 0.64)
            fl_p.rotation_euler = (0.0, math.radians(inw * 112.0), p_i * 0.7)
            col_fl.objects.link(fl_p)

    # 3. 2 Lush Stage-Wing Floral Arrangements flanking the Back LED Arches (X = ±8.20, Y = 11.45, Z = 0.82)
    for side_idx, sx in enumerate((-8.20, 8.20)):
        fl_w = bpy.data.objects.new(f"Stage_WingArch_3DRose_{side_idx+1}", proto_floral_mesh)
        fl_w.location = (sx, 11.40, 0.92)
        fl_w.scale = (1.05, 0.85, 0.95)
        col_fl.objects.link(fl_w)

    # 4. 2 Interior Dragon-Phoenix Gate Top Floral Swags (Y = -13.05, Z = 4.25)
    for side_idx, sx in enumerate((-3.20, 3.20)):
        fl_g = bpy.data.objects.new(f"Hall_InteriorGate_Rose_{side_idx+1}", proto_floral_mesh)
        fl_g.location = (sx, -13.02, 4.22)
        fl_g.scale = (0.92, 0.75, 0.82)
        fl_g.rotation_euler = (math.radians(-45.0), 0.0, 0.0)
        col_fl.objects.link(fl_g)

if proto_chandelier_mesh:
    # 4 Extra Hanging Crystal Chandeliers illuminating the Stage Side Wings & Rear Hall Corners!
    for idx_c, (cx, cy, cz) in enumerate([(-6.40, 5.20, 4.18), (6.40, 5.20, 4.18), (-6.40, -11.95, 4.18), (6.40, -11.95, 4.18)]):
        ch_w = bpy.data.objects.new(f"Hall_WingChandelier_{idx_c+1:02d}", proto_chandelier_mesh)
        ch_w.location = (cx, cy, cz)
        ch_w.scale = (0.76, 0.76, 0.76)
        col_lgt.objects.link(ch_w)


# ==================== 3G. PHOTO-ACCURATE VOLUMETRIC 3D IMPERIAL DRAGON & PHOENIX GATE ====================
# 1. Remove the old simplified Dragon & Phoenix mesh completely (both sides replaced by true volumetric 3D sculptures!)
old_dp_obj = bpy.data.objects.get("Gate_Sculpted_Dragon_Phoenix_3D")
if old_dp_obj is not None:
    bpy.data.objects.remove(old_dp_obj, do_unlink=True)

# 2. Remove old red rose blobs covering BOTH left Dragon & right Phoenix bases (replaced by authentic White Baby's Breath!)
for idx_r in range(5, 19):
    r_obj = bpy.data.objects.get(f"Gate_3DRoseCluster_{idx_r:02d}")
    if r_obj is not None:
        bpy.data.objects.remove(r_obj, do_unlink=True)

# 3. Shift ONLY parent frames (child *_Surface meshes inherit parent transform automatically — 0 offset!)
for obj_name, dx, dy in (
    ("Welcome_Board_Left_Frame", -3.95, -3.55),
    ("Welcome_Board_Right_Frame", -5.55, -4.15),
    ("Gate_CoupleCrest_Frame", -1.45, 0.0),
    ("Gate_Left_3DCrystalChandelier", -1.65, 0.0),
):
    so = bpy.data.objects.get(obj_name)
    if so is not None:
        so.location.x += dx
        so.location.y += dy

# 4. Build BOTH 100% pure sculpted 3D masterpieces (ZERO photo overlays!): Left Imperial Dragon + Right Snow-White Phoenix!
col_ent = bpy.data.collections.get("ENTRANCE") or col_arch
shared_gate_mats = build_shared_sculpture_materials()
build_imperial_gate_dragon(y_gate=-13.50, collection=col_ent, shared_mats=shared_gate_mats)
build_imperial_gate_phoenix(y_gate=-13.50, collection=col_ent, shared_mats=shared_gate_mats)
retint_center_arch_garland_white()

# ==================== 3H. ARCHITECTURALLY ACCURATE GALLERY EASELS & 5-STAR PHOTOBOOTH STUDIO ====================
fix_all_venue_easels_and_piclights()
build_luxury_photobooth_studio(new_mats=new_mats, proto_floral_mesh=proto_floral_mesh)


# ==================== 4. MOBILE VRAM NORMAL-MAP DOWNSCALE & GLB EXPORT ====================
resized_images = 0
for img in bpy.data.images:
    try:
        w, h = img.size[0], img.size[1]
        if w > 1024 or h > 1024:
            if "normal" in img.name.lower() or "asphalt" in img.name.lower() or "turf" in img.name.lower():
                img.scale(min(w, 1024), min(h, 1024))
                resized_images += 1
    except Exception:
        pass

bpy.ops.export_scene.gltf(
    filepath=OUT_GLB,
    export_format="GLB",
    export_yup=True,
    export_image_format="WEBP",
    export_image_quality=78,
    export_animations=True,
    export_skins=True,
    export_cameras=True,
    export_lights=False,
    export_texcoords=True,
    export_normals=True,
    export_materials="EXPORT",
)

size_mb = os.path.getsize(OUT_GLB) / (1024 * 1024)
print(f"METAVERSE_CORE_V2_ROYAL_CREAM_OK removed_objects={removed_count} resized_images={resized_images} size_mb={size_mb:.2f}")
