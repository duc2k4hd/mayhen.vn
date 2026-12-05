"""
MÂY HẸN — VIRTUAL WEDDING WORLD 3D (V2 PHOTOREALISTIC CITY-CENTER EDITION)
Master Scene Assembler, Spatial Collider Exporter, GLB Builder & Cycles Verification Renderer

Integrates:
  - 360-degree Downtown City Environment (`city_environment_builder.py`) with Central Wedding Plaza,
    ornamental perimeter fence, 4-side boulevards, trees, lamps, Bridal Flower Car, 24 Shophouses & 32 Skyscrapers
  - Hyper-Detailed Royal Crimson Pavilion (`wedding_assets_builder.py`):
    * 100% True Sculpted 3D White-Jade Dragon & Phoenix Gate (ZERO photo cutout!)
    * 4-Chord Space-Frame Aluminum Trusses (8 bays covering Foyer & Grand Banquet Hall)
    * Sheltered Foyer Pavilion (QR Check-in Reception Desk, 2K Vietnamese Kiosk, Photobooth + True 3D 囍 & Serif NT)
    * Multi-petal 3D roses, 8-arm S-curved crystal chandeliers, rippled silk canopies,
      16 draped-linen 5-star banquet tables, 160 bamboo-turned Chiavari chairs,
      5-tier cake, 30-glass champagne pyramid, 6 authentic Mâm Quả trays, full live band, pro speakers & coolers
  - Diverse Vietnamese Wedding Cast (`human_character_builder.py`) with relaxed natural postures,
    zero aisle blocking, zero table clipping, and time-of-day business phase tags
  - Exact `venue_colliders.json` synchronized millimeter-for-millimeter with the 3D scene!
"""

import json
import math
import os
import sys
import bpy
import bmesh

sys.path.append(os.path.dirname(os.path.abspath(__file__)))

from wedding_assets_builder import (
    link_exclusively,
    _finalize_bmesh_obj,
    _bm_add_box,
    _bm_add_cyl,
    build_real_floral_dome_mesh,
    build_real_floral_tower_mesh,
    build_sculpted_dragon_phoenix_gate,
    build_real_truss_bay_mesh,
    build_real_chandelier_mesh,
    build_real_tiffany_chair_mesh,
    build_real_banquet_table_mesh,
    add_true_3d_song_hy,
    add_serif_3d_nt_monogram,
    build_royal_wedding_cake_assembly,
    build_champagne_pyramid_assembly,
    build_vietnamese_mam_qua_table,
    build_live_band_and_event_gear,
    add_rippled_catenary_swag,
    build_royal_front_gable_facade,
    build_ballroom_crystal_rain_and_floral_halo,
    build_stage_3layer_royal_arch_and_sparks,
    build_foyer_luxury_wainscoting_gallery,
)
from city_environment_builder import build_city_center_environment
from human_character_builder import build_realistic_human


PROJECT_ROOT = r"d:\Project\Laravel\mayhen.vn"
TEX_DIR = os.path.join(PROJECT_ROOT, "Blender", "venues", "royal-crimson-marquee", "v1", "textures")
BLEND_OUT = os.path.join(PROJECT_ROOT, "Blender", "venues", "royal-crimson-marquee", "v1", "mayhen_royal_crimson_marquee_v1.blend")
GLB_OUT = os.path.join(PROJECT_ROOT, "public", "assets", "virtual-venues", "royal-crimson-marquee", "v1", "mayhen_royal_crimson_marquee_v1.glb")
COLLIDER_OUT = os.path.join(PROJECT_ROOT, "public", "assets", "virtual-venues", "royal-crimson-marquee", "v1", "venue_colliders.json")
RENDER_DIR = os.path.join(PROJECT_ROOT, "docs", "virtual-wedding-3d", "renders", "w03-pbr")


def reset_scene():
    bpy.ops.wm.read_factory_settings(use_empty=True)
    scene = bpy.context.scene
    scene.unit_settings.system = "METRIC"
    scene.unit_settings.scale_length = 1.0
    scene.unit_settings.length_unit = "METERS"
    scene.frame_start = 1
    scene.frame_end = 72
    scene.render.fps = 24
    # AgX / Filmic color management for photorealistic highlights & deep burgundy shadows
    try:
        scene.view_settings.view_transform = "AgX"
        scene.view_settings.look = "AgX - Medium High Contrast"
    except Exception:
        scene.view_settings.view_transform = "Filmic"
    scene.view_settings.exposure = 0.0
    return scene


def make_collection(name, parent=None):
    col = bpy.data.collections.new(name)
    if parent is None:
        bpy.context.scene.collection.children.link(col)
    else:
        parent.children.link(col)
    return col


def build_hierarchy():
    root = make_collection("MAYHEN_VIRTUAL_WEDDING")
    cols = {"ROOT": root}
    cols["REFERENCES"] = make_collection("REFERENCES", root)

    env = make_collection("ENVIRONMENT", root)
    cols["ENVIRONMENT"] = env
    for sub in ["GROUND", "EXTERIOR", "ARCHITECTURE", "ROOF_AND_STRUCTURE", "ENTRANCE"]:
        cols[sub] = make_collection(sub, env)

    cer = make_collection("CEREMONY", root)
    cols["CEREMONY"] = cer
    for sub in ["STAGE", "AISLE", "BACKDROP", "LED_SCREENS"]:
        cols[sub] = make_collection(sub, cer)

    din = make_collection("DINING", root)
    cols["DINING"] = din
    for sub in ["TABLES", "CHAIRS", "TABLEWARE", "DECORATIONS"]:
        cols[sub] = make_collection(sub, din)

    dec = make_collection("DECOR", root)
    cols["DECOR"] = dec
    for sub in ["FLOWERS", "FABRICS", "ORNAMENTS"]:
        cols[sub] = make_collection(sub, dec)

    cols["LIGHTING"] = make_collection("LIGHTING", root)

    chars = make_collection("CHARACTERS", root)
    cols["CHARACTERS"] = chars
    for sub in ["STAFF", "GUEST_NPCS", "CHARACTER_ANIMATIONS"]:
        cols[sub] = make_collection(sub, chars)

    for top in ["INTERACTION_ZONES", "COLLIDERS", "NAVIGATION", "CAMERAS", "WEB_EXPORT"]:
        cols[top] = make_collection(top, root)

    return cols


# ==================== FULL PBR MATERIAL FACTORY (ALBEDO + NORMAL + EMISSIVE) ====================
def create_pbr_materials():
    mats = {}

    def new_mat(name):
        mat = bpy.data.materials.new(name=name)
        nodes = mat.node_tree.nodes
        nodes.clear()
        output = nodes.new("ShaderNodeOutputMaterial")
        bsdf = nodes.new("ShaderNodeBsdfPrincipled")
        mat.node_tree.links.new(bsdf.outputs["BSDF"], output.inputs["Surface"])
        return mat, nodes, bsdf

    def attach_tex_set(mat, nodes, bsdf, albedo=None, normal=None, emissive=None, em_strength=0.0, uv_scale=(1.0, 1.0), norm_strength=1.0, clip=False):
        coord = nodes.new("ShaderNodeTexCoord")
        mapping = nodes.new("ShaderNodeMapping")
        mapping.inputs["Scale"].default_value = (uv_scale[0], uv_scale[1], 1.0)
        mat.node_tree.links.new(coord.outputs["UV"], mapping.inputs["Vector"])

        def load_node(fname, is_non_color=False):
            p = os.path.join(TEX_DIR, fname)
            if not os.path.exists(p):
                return None
            tn = nodes.new("ShaderNodeTexImage")
            tn.image = bpy.data.images.load(p)
            if is_non_color:
                tn.image.colorspace_settings.name = "Non-Color"
            if clip:
                tn.extension = "CLIP"
            mat.node_tree.links.new(mapping.outputs["Vector"], tn.inputs["Vector"])
            return tn

        alb_n = load_node(albedo, False) if albedo else None
        if alb_n:
            mat.node_tree.links.new(alb_n.outputs["Color"], bsdf.inputs["Base Color"])
        nrm_n = load_node(normal, True) if normal else None
        if nrm_n:
            nm = nodes.new("ShaderNodeNormalMap")
            nm.inputs["Strength"].default_value = norm_strength
            mat.node_tree.links.new(nrm_n.outputs["Color"], nm.inputs["Color"])
            mat.node_tree.links.new(nm.outputs["Normal"], bsdf.inputs["Normal"])
        em_n = load_node(emissive, False) if emissive else None
        if em_n and em_strength > 0:
            mat.node_tree.links.new(em_n.outputs["Color"], bsdf.inputs["Emission Color"])
            bsdf.inputs["Emission Strength"].default_value = em_strength
        elif alb_n and emissive == "__SELF__" and em_strength > 0:
            mat.node_tree.links.new(alb_n.outputs["Color"], bsdf.inputs["Emission Color"])
            bsdf.inputs["Emission Strength"].default_value = em_strength
        return alb_n

    # 1. Deep Royal Crimson Velvet & Pleated Burgundy Velvet (with fabric normal map!)
    m, n, b = new_mat("Mat_Crimson_Velvet")
    attach_tex_set(m, n, b, albedo="tex_velvet_burgundy.png", normal="tex_velvet_burgundy_normal.png", uv_scale=(2.0, 2.0), norm_strength=0.65)
    b.inputs["Roughness"].default_value = 0.84
    b.inputs["Sheen Weight"].default_value = 0.35
    b.inputs["Sheen Tint"].default_value = (0.72, 0.08, 0.14, 1.0)
    mats["Crimson_Velvet"] = m

    m, n, b = new_mat("Mat_Velvet_Burgundy")
    attach_tex_set(m, n, b, albedo="tex_velvet_burgundy.png", normal="tex_velvet_burgundy_normal.png", uv_scale=(1.0, 1.0), norm_strength=0.85)
    b.inputs["Roughness"].default_value = 0.82
    b.inputs["Sheen Weight"].default_value = 0.40
    mats["Velvet_Burgundy"] = m

    # 2. Ivory Satin Silk (with weave normal map!)
    m, n, b = new_mat("Mat_Ivory_Silk")
    attach_tex_set(m, n, b, albedo="tex_ivory_silk_albedo.png", normal="tex_ivory_silk_normal.png", uv_scale=(3.0, 3.0), norm_strength=0.45)
    b.inputs["Roughness"].default_value = 0.44
    b.inputs["Sheen Weight"].default_value = 0.80
    b.inputs["Subsurface Weight"].default_value = 0.10
    mats["Ivory_Silk"] = m

    # 3. White Chiavari / Tiffany Lacquer Resin
    m, n, b = new_mat("Mat_Tiffany_White")
    b.inputs["Base Color"].default_value = (0.95, 0.94, 0.92, 1.0)
    b.inputs["Roughness"].default_value = 0.24
    b.inputs["Specular IOR Level"].default_value = 0.65
    mats["Tiffany_White"] = m

    # 4. Starlight Blackout Velvet (Separate Emissive Star Map so background velvet stays true deep black!)
    m, n, b = new_mat("Mat_Starlight_Liner")
    attach_tex_set(m, n, b, albedo="tex_starlight_velvet.png", emissive="tex_starlight_emissive.png", em_strength=3.6, uv_scale=(4.0, 5.0))
    b.inputs["Roughness"].default_value = 0.92
    mats["Starlight_Liner"] = m

    # Outer White PVC Marquee Roof Skin (visible from city skyline overview!)
    m, n, b = new_mat("Mat_Marquee_PVC_White")
    b.inputs["Base Color"].default_value = (0.94, 0.93, 0.90, 1.0)
    b.inputs["Roughness"].default_value = 0.48
    mats["Marquee_PVC_White"] = m

    # 5. Royal Mirror-Gloss Red Runway + 5-Star Ballroom Damask Carpet + Exterior Garden Turf
    m, n, b = new_mat("Mat_Red_Carpet_Royal")
    attach_tex_set(m, n, b, albedo="tex_red_carpet_royal.png", normal="tex_red_carpet_normal.png", norm_strength=0.22)
    b.inputs["Metallic"].default_value = 0.14
    b.inputs["Roughness"].default_value = 0.14
    b.inputs["Specular IOR Level"].default_value = 0.85
    mats["Red_Carpet_Royal"] = m

    m, n, b = new_mat("Mat_Ballroom_Royal_Carpet")
    attach_tex_set(m, n, b, albedo="tex_ballroom_royal_carpet.png", normal="tex_ballroom_royal_carpet_normal.png", norm_strength=0.65)
    b.inputs["Roughness"].default_value = 0.86
    b.inputs["Sheen Weight"].default_value = 0.35
    mats["Ballroom_Royal_Carpet"] = m

    m, n, b = new_mat("Mat_Turf_Grass")
    attach_tex_set(m, n, b, albedo="tex_turf_albedo.png", normal="tex_turf_normal.png", norm_strength=0.80)
    b.inputs["Roughness"].default_value = 0.88
    mats["Turf_Grass"] = m

    # 6. Metals, Carved White Jade & Crystal Glass
    m, n, b = new_mat("Mat_Gold_Brass")
    b.inputs["Base Color"].default_value = (0.89, 0.72, 0.30, 1.0)
    b.inputs["Metallic"].default_value = 0.94
    b.inputs["Roughness"].default_value = 0.20
    mats["Gold_Brass"] = m

    m, n, b = new_mat("Mat_Truss_Silver")
    b.inputs["Base Color"].default_value = (0.78, 0.80, 0.84, 1.0)
    b.inputs["Metallic"].default_value = 0.90
    b.inputs["Roughness"].default_value = 0.28
    mats["Truss_Silver"] = m

    m, n, b = new_mat("Mat_Sculpted_White_Jade")
    # Warm pearl-ivory carving tone (prevents HDR Bloom whiteout so every dragon scale & phoenix feather pops in 3D!)
    b.inputs["Base Color"].default_value = (0.89, 0.86, 0.81, 1.0)
    b.inputs["Roughness"].default_value = 0.34
    b.inputs["Specular IOR Level"].default_value = 0.55
    b.inputs["Subsurface Weight"].default_value = 0.08
    mats["Sculpted_White_Jade"] = m

    m, n, b = new_mat("Mat_Crystal_Glass")
    b.inputs["Base Color"].default_value = (0.96, 0.98, 1.0, 1.0)
    b.inputs["Roughness"].default_value = 0.05
    b.inputs["Metallic"].default_value = 0.12
    b.inputs["IOR"].default_value = 1.54
    b.inputs["Transmission Weight"].default_value = 0.90
    b.inputs["Emission Color"].default_value = (1.0, 0.95, 0.84, 1.0)
    b.inputs["Emission Strength"].default_value = 0.28
    mats["Crystal_Glass"] = m

    m, n, b = new_mat("Mat_Chandelier_Bulb")
    b.inputs["Base Color"].default_value = (1.0, 0.94, 0.80, 1.0)
    b.inputs["Emission Color"].default_value = (1.0, 0.88, 0.62, 1.0)
    b.inputs["Emission Strength"].default_value = 9.0
    mats["Chandelier_Bulb"] = m

    m, n, b = new_mat("Mat_Monogram_Glow")
    b.inputs["Base Color"].default_value = (1.0, 0.97, 0.88, 1.0)
    b.inputs["Emission Color"].default_value = (1.0, 0.91, 0.72, 1.0)
    b.inputs["Emission Strength"].default_value = 4.5
    b.inputs["Roughness"].default_value = 0.22
    mats["Monogram_Glow"] = m

    m, n, b = new_mat("Mat_Spark_Gold_Glow")
    b.inputs["Base Color"].default_value = (1.0, 0.96, 0.82, 1.0)
    b.inputs["Emission Color"].default_value = (1.0, 0.84, 0.42, 1.0)
    b.inputs["Emission Strength"].default_value = 15.0
    b.inputs["Roughness"].default_value = 0.10
    mats["Spark_Gold_Glow"] = m

    # 7. Botanical Florals (Deep Ruby Roses, Ivory Cream Roses, Blush Blossoms, Emerald Foliage)
    for k, rgba, rough, sss in [
        ("Rose_Crimson", (0.28, 0.008, 0.022, 1.0), 0.62, 0.12),
        ("Rose_Cream", (0.97, 0.94, 0.89, 1.0), 0.58, 0.16),
        ("Blossom_Pink", (0.95, 0.70, 0.76, 1.0), 0.58, 0.18),
        ("Foliage_Green", (0.09, 0.24, 0.11, 1.0), 0.56, 0.08),
    ]:
        m, n, b = new_mat(f"Mat_{k}")
        b.inputs["Base Color"].default_value = rgba
        b.inputs["Roughness"].default_value = rough
        b.inputs["Subsurface Weight"].default_value = sss
        mats[k] = m

    # 8. Tableware, Stage Glossy Charcoal & Soft Alpha Gobo Projection!
    m, n, b = new_mat("Mat_Porcelain")
    b.inputs["Base Color"].default_value = (0.98, 0.98, 0.97, 1.0)
    b.inputs["Roughness"].default_value = 0.12
    mats["Porcelain"] = m

    m, n, b = new_mat("Mat_Drink_BlueCan")
    b.inputs["Base Color"].default_value = (0.08, 0.26, 0.68, 1.0)
    b.inputs["Metallic"].default_value = 0.82
    b.inputs["Roughness"].default_value = 0.24
    mats["Drink_BlueCan"] = m

    m, n, b = new_mat("Mat_Wood_Warm")
    b.inputs["Base Color"].default_value = (0.38, 0.22, 0.11, 1.0)
    b.inputs["Roughness"].default_value = 0.46
    mats["Wood_Warm"] = m

    m, n, b = new_mat("Mat_Stage_Charcoal")
    b.inputs["Base Color"].default_value = (0.055, 0.055, 0.065, 1.0)
    b.inputs["Roughness"].default_value = 0.34
    mats["Stage_Charcoal"] = m

    m, n, b = new_mat("Mat_Stage_Beam_Cone")
    b.inputs["Base Color"].default_value = (1.0, 0.96, 0.88, 1.0)
    b.inputs["Emission Color"].default_value = (1.0, 0.93, 0.80, 1.0)
    b.inputs["Emission Strength"].default_value = 0.35
    b.inputs["Alpha"].default_value = 0.025
    b.inputs["Roughness"].default_value = 1.0
    if hasattr(m, "blend_method"):
        m.blend_method = "BLEND"
    mats["Stage_Beam_Cone"] = m

    # Soft Translucent Floral/Starlight Gobo Light Projection (Replaces opaque white discs!)
    m, n, b = new_mat("Mat_Gobo_SoftAlpha")
    g_node = attach_tex_set(m, n, b, albedo="tex_gobo_alpha.png", emissive="__SELF__", em_strength=1.4, clip=True)
    if g_node:
        m.node_tree.links.new(g_node.outputs["Alpha"], b.inputs["Alpha"])
    b.inputs["Roughness"].default_value = 0.8
    if hasattr(m, "blend_method"):
        m.blend_method = "BLEND"
    mats["Gobo_SoftAlpha"] = m

    # 9. 2K Vietnamese Signage & Couple Portrait Materials
    def make_sign_mat(mat_key, mat_name, fname, em=0.25, rough=0.38):
        m, n, b = new_mat(mat_name)
        attach_tex_set(m, n, b, albedo=fname, emissive="__SELF__" if em > 0 else None, em_strength=em, clip=True)
        b.inputs["Roughness"].default_value = rough
        mats[mat_key] = m

    make_sign_mat("LED_Screen", "Mat_LED_Screen", "tex_led_idle_slate.png", em=2.2, rough=0.22)
    make_sign_mat("QR_Checkin_Standee", "Mat_QR_Checkin_Standee", "tex_qr_checkin_standee.png", em=0.55, rough=0.25)
    make_sign_mat("Welcome_Left", "Mat_Welcome_Left", "tex_welcome_left.png", em=0.20, rough=0.45)
    make_sign_mat("Welcome_Right", "Mat_Welcome_Right", "tex_welcome_right.png", em=0.20, rough=0.45)
    make_sign_mat("Gate_Monogram_Plaque", "Mat_Gate_Monogram_Plaque", "tex_gate_monogram_plaque.png", em=0.42, rough=0.30)
    make_sign_mat("Table_Menu", "Mat_Table_Menu", "tex_table_menu.png", em=0.05, rough=0.55)
    make_sign_mat("Table_Number", "Mat_Table_Number", "tex_table_number.png", em=0.12, rough=0.35)
    make_sign_mat("City_Billboard", "Mat_City_Billboard", "tex_city_billboard_01.png", em=1.8, rough=0.25)
    make_sign_mat("Marquee_Front_Fascia", "Mat_Marquee_Front_Fascia", "tex_marquee_front_fascia.png", em=1.15, rough=0.26)
    make_sign_mat("City_Boutique_Signs", "Mat_City_Boutique_Signs", "tex_city_boutique_signs.png", em=1.35, rough=0.24)
    make_sign_mat("Couple_Canvas", "Mat_Couple_Canvas", "tex_couple_canvas.png", em=0.24, rough=0.38)
    for wp_i in range(1, 7):
        make_sign_mat(f"Wedding_Photo_{wp_i:02d}", f"Mat_Wedding_Photo_{wp_i:02d}", f"tex_wedding_photo_{wp_i:02d}.png", em=0.24, rough=0.38)

    # 10. 360-Degree City-Center Architectural Materials (PBR Albedo + Normal + Night Emissive!)
    m, n, b = new_mat("Mat_Plaza_Granite")
    attach_tex_set(m, n, b, albedo="tex_plaza_granite_albedo.png", normal="tex_plaza_granite_normal.png", norm_strength=0.75)
    b.inputs["Roughness"].default_value = 0.42
    mats["Plaza_Granite"] = m

    m, n, b = new_mat("Mat_City_Asphalt")
    attach_tex_set(m, n, b, albedo="tex_city_asphalt_albedo.png", normal="tex_city_asphalt_normal.png", norm_strength=0.68)
    b.inputs["Roughness"].default_value = 0.36
    b.inputs["Specular IOR Level"].default_value = 0.65
    mats["City_Asphalt"] = m

    m, n, b = new_mat("Mat_City_Shopfront_Glass")
    attach_tex_set(m, n, b, albedo="tex_city_shopfront_albedo.png", emissive="tex_city_shopfront_emissive.png", em_strength=1.15)
    b.inputs["Metallic"].default_value = 0.22
    b.inputs["Roughness"].default_value = 0.14
    mats["City_Shopfront_Glass"] = m

    m, n, b = new_mat("Mat_City_Tower_Glass")
    attach_tex_set(m, n, b, albedo="tex_city_tower_albedo.png", normal="tex_city_tower_normal.png", emissive="tex_city_tower_emissive.png", em_strength=1.85, norm_strength=0.65)
    b.inputs["Metallic"].default_value = 0.65
    b.inputs["Roughness"].default_value = 0.16
    mats["City_Tower_Glass"] = m

    m, n, b = new_mat("Mat_City_Shophouse_Facade")
    attach_tex_set(m, n, b, albedo="tex_city_shophouse_albedo.png", normal="tex_city_shophouse_normal.png", emissive="tex_city_shophouse_emissive.png", em_strength=1.45, norm_strength=0.70)
    b.inputs["Roughness"].default_value = 0.58
    mats["City_Shophouse_Facade"] = m

    for k, rgba, met, rough, em_col, em_str in [
        ("City_Stone", (0.76, 0.72, 0.65, 1.0), 0.0, 0.66, None, 0.0),
        ("City_Iron_Dark", (0.06, 0.065, 0.075, 1.0), 0.85, 0.34, None, 0.0),
        ("City_Lamp_Glow", (1.0, 0.90, 0.68, 1.0), 0.0, 0.18, (1.0, 0.84, 0.52, 1.0), 6.5),
        ("Wood_Bark", (0.18, 0.12, 0.08, 1.0), 0.0, 0.90, None, 0.0),
        ("Tree_Canopy_Dark", (0.07, 0.19, 0.08, 1.0), 0.0, 0.78, None, 0.0),
        ("Tree_Canopy_Light", (0.12, 0.29, 0.11, 1.0), 0.0, 0.72, None, 0.0),
        ("Car_Paint_White", (0.95, 0.95, 0.96, 1.0), 0.35, 0.14, None, 0.0),
        ("Car_Paint_Black", (0.04, 0.045, 0.055, 1.0), 0.55, 0.14, None, 0.0),
        ("Car_Paint_Silver", (0.72, 0.74, 0.78, 1.0), 0.80, 0.18, None, 0.0),
        ("Car_Glass_Dark", (0.03, 0.05, 0.08, 1.0), 0.40, 0.06, None, 0.0),
        ("Car_Taillight", (0.95, 0.06, 0.06, 1.0), 0.0, 0.18, (1.0, 0.08, 0.05, 1.0), 5.5),
        ("Road_YellowLine", (0.92, 0.72, 0.12, 1.0), 0.0, 0.70, None, 0.0),
        ("NPC_Bridal_Gown", (0.98, 0.97, 0.95, 1.0), 0.0, 0.38, None, 0.0),
    ]:
        m, n, b = new_mat(f"Mat_{k}")
        b.inputs["Base Color"].default_value = rgba
        b.inputs["Metallic"].default_value = met
        b.inputs["Roughness"].default_value = rough
        if em_col and em_str > 0:
            b.inputs["Emission Color"].default_value = em_col
            b.inputs["Emission Strength"].default_value = em_str
        mats[k] = m

    return mats


# ==================== HELPER GEOMETRY BUILDERS ====================
def add_box(name, size, loc, rot=(0, 0, 0), mat=None, col=None):
    bpy.ops.mesh.primitive_cube_add(size=1.0, location=loc, rotation=rot)
    obj = bpy.context.active_object
    obj.name = name
    obj.scale = size
    bpy.ops.object.transform_apply(location=False, rotation=False, scale=True)
    if mat:
        obj.data.materials.append(mat)
    if col:
        link_exclusively(obj, col)
    return obj


def add_cylinder(name, radius, depth, loc, rot=(0, 0, 0), vertices=20, mat=None, col=None):
    bpy.ops.mesh.primitive_cylinder_add(radius=radius, depth=depth, location=loc, rotation=rot, vertices=vertices)
    obj = bpy.context.active_object
    obj.name = name
    for p in obj.data.polygons:
        p.use_smooth = True
    if mat:
        obj.data.materials.append(mat)
    if col:
        link_exclusively(obj, col)
    return obj


def add_planar_quad_z(name, width, length, loc, mat, col, u_repeat=1.0, v_repeat=1.0):
    mesh = bpy.data.meshes.new(name)
    obj = bpy.data.objects.new(name, mesh)
    col.objects.link(obj)
    hw, hl = width * 0.5, length * 0.5
    mesh.from_pydata([(-hw, -hl, 0.0), (hw, -hl, 0.0), (hw, hl, 0.0), (-hw, hl, 0.0)], [], [(0, 1, 2, 3)])
    uv_l = mesh.uv_layers.new(name="UVMap")
    for idx, uv in enumerate([(0, 0), (u_repeat, 0), (u_repeat, v_repeat), (0, v_repeat)]):
        uv_l.data[idx].uv = uv
    mesh.update()
    obj.location = loc
    if mat:
        obj.data.materials.append(mat)
    return obj


def add_textured_board_panel(name, width, height, loc, rot=(0, 0, 0), mat=None, frame_mat=None, col=None, thickness=0.045):
    parent_frame = None
    if frame_mat:
        parent_frame = add_box(f"{name}_Frame", (width + 0.07, thickness, height + 0.07), loc, rot, frame_mat, col)
    mesh = bpy.data.meshes.new(f"{name}_Surface")
    surf = bpy.data.objects.new(f"{name}_Surface", mesh)
    col.objects.link(surf)
    hw, hh = width * 0.5, height * 0.5
    yf = -(thickness * 0.5 + 0.004)
    mesh.from_pydata([(-hw, yf, -hh), (hw, yf, -hh), (hw, yf, hh), (-hw, yf, hh)], [], [(0, 1, 2, 3)])
    uv_l = mesh.uv_layers.new(name="UVMap")
    for i, uv in enumerate([(0, 0), (1, 0), (1, 1), (0, 1)]):
        uv_l.data[i].uv = uv
    mesh.update()
    if mat:
        surf.data.materials.append(mat)
    if parent_frame:
        surf.parent = parent_frame
    else:
        surf.location = loc
        surf.rotation_euler = rot
    return surf


def add_pleated_curtain(name, x0, x1, y_base, z0, z1, pleat_depth, pleat_count, mat, col):
    bm = bmesh.new()
    steps = max(16, pleat_count * 4)
    verts_b, verts_t = [], []
    for i in range(steps + 1):
        t = i / float(steps)
        x = x0 + (x1 - x0) * t
        y = y_base + math.sin(t * pleat_count * 2.0 * math.pi) * (pleat_depth * 0.5)
        verts_b.append(bm.verts.new((x, y, z0)))
        verts_t.append(bm.verts.new((x, y, z1)))
    uv_l = bm.loops.layers.uv.new("UVMap")
    for i in range(steps):
        f = bm.faces.new((verts_b[i], verts_b[i + 1], verts_t[i + 1], verts_t[i]))
        f.smooth = True
        u0 = (i / float(steps)) * max(1.0, abs(x1 - x0) * 0.35)
        u1 = ((i + 1) / float(steps)) * max(1.0, abs(x1 - x0) * 0.35)
        for lp, uv in zip(f.loops, [(u0, 0), (u1, 0), (u1, 1), (u0, 1)]):
            lp[uv_l].uv = uv
    return _finalize_bmesh_obj(name, bm, [mat], col, smooth=True)


def add_illuminated_crystal_floral_pedestal(name, loc_xy, mats, col_decor, col_flowers, floral_mesh, height=1.18):
    """Gold & illuminated crystal column topped with our instanced 28-rose multi-petal 3D floral dome."""
    px, py = loc_xy
    bm = bmesh.new()
    p_mats = [mats["Gold_Brass"], mats["Crystal_Glass"], mats["Chandelier_Bulb"]]
    _bm_add_box(bm, (0.42, 0.42, 0.055), (0, 0, 0.028), mat_idx=0)
    _bm_add_box(bm, (0.34, 0.34, 0.055), (0, 0, 0.082), mat_idx=0)
    for rx, ry in [(-0.13, -0.13), (0.13, -0.13), (-0.13, 0.13), (0.13, 0.13)]:
        _bm_add_cyl(bm, 0.013, 0.013, height - 0.16, segs=8, center=(rx, ry, 0.11 + (height - 0.16) * 0.5), mat_idx=0)
    _bm_add_cyl(bm, 0.105, 0.105, height - 0.18, segs=14, center=(0, 0, 0.11 + (height - 0.18) * 0.5), mat_idx=1)
    _bm_add_cyl(bm, 0.040, 0.040, height - 0.26, segs=10, center=(0, 0, 0.15 + (height - 0.26) * 0.5), mat_idx=2)
    _bm_add_box(bm, (0.40, 0.40, 0.055), (0, 0, height - 0.01), mat_idx=0)
    col_obj = _finalize_bmesh_obj(f"{name}_Stand", bm, p_mats, col_decor, smooth=True)
    col_obj.location = (px, py, 0.0)

    fl_obj = bpy.data.objects.new(f"{name}_3DRoseDome", floral_mesh)
    fl_obj.location = (px, py, height + 0.08)
    fl_obj.rotation_euler = (0.0, 0.0, (px + py) * 0.45)
    col_flowers.objects.link(fl_obj)


def add_gold_easel_wedding_portrait(name, loc_xyz, yaw_deg, width, height, photo_mat, mats, col, with_easel=True):
    lx, ly, lz = loc_xyz
    yaw_rad = math.radians(yaw_deg)
    sin_y, cos_y = math.sin(yaw_rad), math.cos(yaw_rad)
    # Local +Y (back of frame) maps to (-sin_y, +cos_y); Local -Y (front photo face) maps to (+sin_y, -cos_y)
    if with_easel:
        add_cylinder(f"{name}_EaselPole", 0.020, lz + height * 0.60, (lx, ly, (lz + height * 0.60) * 0.5), vertices=10, mat=mats["Gold_Brass"], col=col)
        add_box(f"{name}_EaselLedge", (width + 0.14, 0.11, 0.036), (lx, ly, lz - height * 0.5 - 0.03), (0, 0, yaw_rad), mat=mats["Gold_Brass"], col=col)
        # Rear kickstand leg strictly BEHIND frame (+Y local = (-sin_y, +cos_y)) leaning TOP toward frame, BOTTOM splayed backward!
        strut_len = lz + height * 0.28
        bx, by = lx - sin_y * 0.34, ly + cos_y * 0.34
        add_cylinder(f"{name}_EaselBackStrut", 0.016, strut_len, (bx, by, strut_len * 0.48), (math.radians(15), 0.0, yaw_rad), vertices=8, mat=mats["Gold_Brass"], col=col)

    board = add_textured_board_panel(name, width, height, (lx, ly, lz), (0, 0, yaw_rad), photo_mat, mats["Gold_Brass"], col, thickness=0.05)
    add_box(f"{name}_PicLightArm", (0.035, 0.20, 0.025), (lx, ly, lz + height * 0.5 + 0.06), (0, 0, yaw_rad), mat=mats["Gold_Brass"], col=col)
    # Picture light bar strictly IN FRONT of photo (-Y local = (+sin_y, -cos_y))
    add_cylinder(f"{name}_PicLightBar", 0.020, width * 0.52, (lx + sin_y * 0.12, ly - cos_y * 0.12, lz + height * 0.5 + 0.06), (0, math.radians(90), yaw_rad), vertices=10, mat=mats["Chandelier_Bulb"], col=col)
    return board


# ==================== MASTER V2 CITY-CENTER WEDDING SCENE BUILDER ====================
def build_w03_venue():
    scene = reset_scene()
    cols = build_hierarchy()
    mats = create_pbr_materials()

    # Pre-build Shared Hyper-Detailed Instanced Prototype Meshes
    proto_floral_mesh = build_real_floral_dome_mesh(mats)
    proto_chandelier_mesh = build_real_chandelier_mesh(mats)
    proto_truss_bay_mesh = build_real_truss_bay_mesh(mats, span=18.80, eave_h=4.60, ridge_h=6.50)
    proto_table_mesh = build_real_banquet_table_mesh(mats)
    proto_chair_mesh = build_real_tiffany_chair_mesh(mats)
    proto_stage_fl_l = build_real_floral_tower_mesh(mats, "Mesh_StageFloral_L", height=2.75, radius=0.44)
    proto_stage_fl_r = build_real_floral_tower_mesh(mats, "Mesh_StageFloral_R", height=2.95, radius=0.46)

    # 1. 360-DEGREE DOWNTOWN CITY-CENTER ENVIRONMENT & CENTRAL WEDDING PLAZA
    build_city_center_environment(mats, cols, proto_floral_mesh)

    # Continuous Mirror-Gloss Royal Crimson Runway + Twin 24K Gold & Warm LED Border Strips (Y=-28.6m -> +4.85m!)
    add_planar_quad_z("Floor_Royal_Red_Carpet", 2.20, 33.6, (0.0, -11.80, 0.018), mats["Red_Carpet_Royal"], cols["AISLE"], 1.0, 17.0)
    for lx_s in (-1.12, 1.12):
        add_box(f"Runway_GoldTrim_{'L' if lx_s < 0 else 'R'}", (0.055, 33.6, 0.018), (lx_s, -11.80, 0.018), mat=mats["Gold_Brass"], col=cols["AISLE"])
        add_box(f"Runway_LEDStrip_{'L' if lx_s < 0 else 'R'}", (0.020, 33.5, 0.012), (lx_s + (0.025 if lx_s < 0 else -0.025), -11.80, 0.024), mat=mats["Monogram_Glow"], col=cols["LIGHTING"])

    # 2. TRUE 4-CHORD ALUMINUM SPACE-FRAME TRUSS MARQUEE STRUCTURE (8 Bays: Sheltered Foyer Y=-20.5..-13.5 + Banquet Hall Y=-13.5..+12.0)
    bay_ys = [-20.5, -17.0, -13.5, -8.5, -3.5, 1.5, 6.8, 12.0]
    for idx, y_pos in enumerate(bay_ys):
        bay_o = bpy.data.objects.new(f"Marquee_SpaceFrameTruss_{idx+1:02d}", proto_truss_bay_mesh)
        bay_o.location = (0.0, y_pos, 0.0)
        cols["ROOF_AND_STRUCTURE"].objects.link(bay_o)

    # Longitudinal Aluminum Purlin Beams connecting all 8 truss bays (32.6m long)
    for x_p, z_p in [(-9.40, 4.60), (-4.70, 5.55), (0.0, 6.50), (4.70, 5.55), (9.40, 4.60)]:
        add_box(f"Marquee_Purlin_{int(x_p*10)}", (0.14, 32.8, 0.14), (x_p, -4.25, z_p), mat=mats["Truss_Silver"], col=cols["ROOF_AND_STRUCTURE"])

    rafter_ang = math.atan2(1.90, 9.40)
    rafter_len = math.hypot(9.40, 1.90) + 0.30

    # Outer White Luxury Event PVC Marquee Roof Shell + V4 Illuminated 24K Gold Ridge Crown & Architectural Roof Ribs!
    roof_outer_l = add_box("Roof_OuterPVC_Left", (rafter_len, 33.2, 0.045), (-4.70, -4.25, 5.66), (0.0, -rafter_ang, 0.0), mats["Marquee_PVC_White"], cols["ROOF_AND_STRUCTURE"])
    roof_outer_r = add_box("Roof_OuterPVC_Right", (rafter_len, 33.2, 0.045), (4.70, -4.25, 5.66), (0.0, rafter_ang, 0.0), mats["Marquee_PVC_White"], cols["ROOF_AND_STRUCTURE"])
    add_box("Roof_Exterior_GoldRidgeCrown", (0.28, 33.3, 0.16), (0.0, -4.25, 6.66), mat=mats["Gold_Brass"], col=cols["ROOF_AND_STRUCTURE"])
    add_box("Roof_Exterior_RidgeLED", (0.10, 33.1, 0.06), (0.0, -4.25, 6.76), mat=mats["Chandelier_Bulb"], col=cols["LIGHTING"])
    for ex_s in (-9.48, 9.48):
        add_box(f"Roof_Exterior_EaveGold_{'L' if ex_s < 0 else 'R'}", (0.14, 33.3, 0.12), (ex_s, -4.25, 4.70), mat=mats["Gold_Brass"], col=cols["ROOF_AND_STRUCTURE"])
        add_box(f"Roof_Exterior_EaveLED_{'L' if ex_s < 0 else 'R'}", (0.05, 33.1, 0.05), (ex_s + (-0.06 if ex_s < 0 else 0.06), -4.25, 4.66), mat=mats["Monogram_Glow"], col=cols["LIGHTING"])
    for rib_i, ry_pos in enumerate(bay_ys):
        add_box(f"Roof_Exterior_RibL_{rib_i:02d}", (rafter_len, 0.14, 0.09), (-4.70, ry_pos, 5.71), (0.0, -rafter_ang, 0.0), mats["Gold_Brass"], cols["ROOF_AND_STRUCTURE"])
        add_box(f"Roof_Exterior_RibR_{rib_i:02d}", (rafter_len, 0.14, 0.09), (4.70, ry_pos, 5.71), (0.0, rafter_ang, 0.0), mats["Gold_Brass"], cols["ROOF_AND_STRUCTURE"])

    # Interior Blackout Starlight Velvet Side/Back Walls & Pitched Ceiling Liner (Banquet Hall Y = -13.5..+12.0)
    add_box("Wall_Starlight_Left", (0.08, 25.5, 4.58), (-9.26, -0.75, 2.29), mat=mats["Starlight_Liner"], col=cols["ARCHITECTURE"])
    add_box("Wall_Starlight_Right", (0.08, 25.5, 4.58), (9.26, -0.75, 2.29), mat=mats["Starlight_Liner"], col=cols["ARCHITECTURE"])
    add_box("Wall_Starlight_Back", (18.6, 0.08, 6.40), (0.0, 12.02, 3.20), mat=mats["Starlight_Liner"], col=cols["ARCHITECTURE"])
    roof_star_l = add_box("Roof_Starlight_Left", (rafter_len - 0.1, 25.8, 0.03), (-4.68, -0.75, 5.56), (0.0, -rafter_ang, 0.0), mats["Starlight_Liner"], cols["ROOF_AND_STRUCTURE"])
    roof_star_r = add_box("Roof_Starlight_Right", (rafter_len - 0.1, 25.8, 0.03), (4.68, -0.75, 5.56), (0.0, rafter_ang, 0.0), mats["Starlight_Liner"], cols["ROOF_AND_STRUCTURE"])

    # Sealed Front Gable Tympanum above Dragon-Phoenix Gate (Y = -13.48) + Front Foyer Valance Fascia (Y = -20.55)
    for g_name, gy, g_mat in [
        ("Front_Gable_Tympanum", -13.48, mats["Starlight_Liner"]),
        ("Foyer_Front_Gable_PVC", -20.56, mats["Marquee_PVC_White"]),
    ]:
        bm_g = bmesh.new()
        gv = [
            bm_g.verts.new((-9.40, gy - 0.04, 4.52)), bm_g.verts.new((9.40, gy - 0.04, 4.52)), bm_g.verts.new((0.0, gy - 0.04, 6.55)),
            bm_g.verts.new((-9.40, gy + 0.04, 4.52)), bm_g.verts.new((9.40, gy + 0.04, 4.52)), bm_g.verts.new((0.0, gy + 0.04, 6.55)),
        ]
        for idxs in [(0, 1, 2), (3, 5, 4), (0, 3, 4, 1), (1, 4, 5, 2), (2, 5, 3, 0)]:
            bm_g.faces.new([gv[k] for k in idxs])
        _finalize_bmesh_obj(g_name, bm_g, [g_mat], cols["ROOF_AND_STRUCTURE"], smooth=False)

    # Foyer Side Luxury Burgundy Velvet Drapes + 5-Star Gold Wainscoting Gallery & Spotlighted Portraits!
    add_pleated_curtain("Foyer_SideCurtain_Left", -20.4, -13.5, 0.0, 0.0, 4.55, 0.14, 16, mats["Velvet_Burgundy"], cols["ARCHITECTURE"])
    f_sl = bpy.data.objects.get("Foyer_SideCurtain_Left")
    if f_sl:
        f_sl.rotation_euler = (0, 0, math.radians(90))
        f_sl.location = (-9.20, 0.0, 0.0)
    f_sr = add_pleated_curtain("Foyer_SideCurtain_Right", -20.4, -13.5, 0.0, 0.0, 4.55, 0.14, 16, mats["Velvet_Burgundy"], cols["ARCHITECTURE"])
    f_sr.rotation_euler = (0, 0, math.radians(90))
    f_sr.location = (9.20, 0.0, 0.0)
    build_foyer_luxury_wainscoting_gallery(mats, cols)
    for fg_i, (fg_y, fg_mat) in enumerate([(-18.7, mats["Wedding_Photo_01"]), (-16.8, mats["Couple_Canvas"]), (-14.9, mats["Wedding_Photo_06"])]):
        add_gold_easel_wedding_portrait(f"Foyer_GalleryPortrait_{fg_i+1}", (-8.94, fg_y, 2.52), 90.0, 1.12, 1.62, fg_mat, mats, cols["ENTRANCE"], with_easel=False)

    # V3 Royal Front Gable Facade (Crimson Scalloped Valance, 2K Facade Crest, Rose Crown & 46 Crystal Icicles!)
    build_royal_front_gable_facade(mats, cols, proto_floral_mesh, y_front=-20.58)

    # Foyer Ceiling Alternating Ivory Silk & Royal Burgundy Waves + 2 Real Hanging Crystal Chandeliers!
    for w_idx, fx_w in enumerate([-6.2, -3.1, 0.0, 3.1, 6.2]):
        f_mat = mats["Ivory_Silk"] if (w_idx % 2 == 0) else mats["Crimson_Velvet"]
        add_rippled_catenary_swag(f"Foyer_SilkWave_{int(fx_w*10)}", (fx_w, -20.3, 4.82), (fx_w, -13.6, 4.82), sag=0.58, width=1.68, mat=f_mat, col=cols["FABRICS"], along_y=True)
    for fc_i, (fcx, fcy) in enumerate([(0.0, -17.1), (5.5, -17.1)]):
        f_ch = bpy.data.objects.new(f"Foyer_3DCrystalChandelier_{fc_i+1:02d}", proto_chandelier_mesh)
        f_ch.location = (fcx, fcy, 3.92)
        f_ch.scale = (0.86, 0.86, 0.86)
        cols["LIGHTING"].objects.link(f_ch)

    # 3. 100% TRUE SCULPTED 3D WHITE-JADE DRAGON & PHOENIX GATE (Y = -13.50m)
    build_sculpted_dragon_phoenix_gate(mats, cols, proto_floral_mesh, proto_chandelier_mesh, y_gate=-13.50)

    # 4. SHELTERED FOYER RECEPTION & PHOTOBOOTH (PROPER WEDDING BUSINESS FLOW!)
    # 4a. Foyer Left: Quầy Lễ Tân Check-In QR & Bàn Gallery (X = -5.65, Y = -16.80)
    qr_x, qr_y = -5.65, -16.80
    add_box("Foyer_QR_CarpetPad", (5.40, 3.40, 0.018), (qr_x, qr_y, 0.009), mat=mats["Crimson_Velvet"], col=cols["ENTRANCE"])
    add_box("Foyer_QR_DeskBody", (2.85, 0.86, 0.86), (qr_x, qr_y, 0.43), mat=mats["Ivory_Silk"], col=cols["ENTRANCE"])
    add_box("Foyer_QR_DeskVelvet", (2.89, 0.88, 0.36), (qr_x, qr_y, 0.68), mat=mats["Crimson_Velvet"], col=cols["ENTRANCE"])
    add_box("Foyer_QR_DeskGoldTop", (2.94, 0.92, 0.045), (qr_x, qr_y, 0.87), mat=mats["Gold_Brass"], col=cols["ENTRANCE"])
    # Acrylic Lucky Money Box (Thùng Tiền Mừng Cưới) with Envelope Slot + Open Red Guestbook + Tablet
    add_box("Reception_LuckyMoneyBox", (0.46, 0.34, 0.40), (qr_x - 0.92, qr_y - 0.08, 1.09), mat=mats["Ivory_Silk"], col=cols["ENTRANCE"])
    add_box("Reception_LuckyBoxGoldTrim", (0.48, 0.36, 0.03), (qr_x - 0.92, qr_y - 0.08, 1.29), mat=mats["Gold_Brass"], col=cols["ENTRANCE"])
    add_box("Reception_LuckyBoxSlot", (0.18, 0.025, 0.015), (qr_x - 0.92, qr_y - 0.08, 1.308), mat=mats["Stage_Charcoal"], col=cols["ENTRANCE"])
    add_box("Reception_Guestbook", (0.44, 0.30, 0.032), (qr_x - 0.30, qr_y - 0.16, 0.908), mat=mats["Crimson_Velvet"], col=cols["ENTRANCE"])
    add_box("Reception_CheckinTablet", (0.28, 0.20, 0.22), (qr_x + 0.25, qr_y - 0.14, 0.99), (math.radians(-24), 0, 0), mats["Gold_Brass"], cols["ENTRANCE"])
    # Floral centerpiece on reception table
    rfl = bpy.data.objects.new("Reception_DeskFloral", proto_floral_mesh)
    rfl.location = (qr_x + 1.02, qr_y + 0.05, 1.00)
    rfl.scale = (0.78, 0.78, 0.78)
    cols["FLOWERS"].objects.link(rfl)
    # 5 Tabletop Gold-Framed Couple Photos
    for pf_i, pf_dx in enumerate([-1.25, -0.62, -0.10, 0.42, 0.82]):
        add_textured_board_panel(
            f"Reception_DeskPhoto_{pf_i+1}", 0.20, 0.29,
            (qr_x + pf_dx, qr_y + 0.22, 1.04), (0, 0, math.radians(-8 + pf_i * 4)),
            mats[f"Wedding_Photo_{(pf_i % 6) + 1:02d}"], mats["Gold_Brass"], cols["ENTRANCE"], thickness=0.018
        )
    # Standing Floor Mây Hẹn Smart QR Check-In Kiosk beside Reception Desk facing arriving guests!
    add_box("QR_Kiosk_Base", (0.76, 0.48, 0.56), (-3.55, -17.10, 0.28), (0, 0, math.radians(26)), mats["Gold_Brass"], cols["ENTRANCE"])
    qr_kiosk = add_textured_board_panel(
        "QR_Checkin_FloorKiosk", 0.84, 1.26, (-3.55, -17.10, 1.19), (0, 0, math.radians(26)),
        mats["QR_Checkin_Standee"], mats["Gold_Brass"], cols["ENTRANCE"], thickness=0.045
    )
    qr_kiosk["mayhen_interaction"] = "QR_CHECKIN_KIOSK"
    # Stepped Terracotta Welcome Boards ("LỄ TÂN HÔN" & "NHÀ CÓ HỶ") + A-Frame Portrait Easel (matching f05!)
    add_textured_board_panel("Welcome_Board_Left", 0.84, 1.50, (-3.65, -14.75, 0.82), (0, 0, math.radians(14)), mats["Welcome_Left"], mats["Gold_Brass"], cols["ENTRANCE"])
    add_textured_board_panel("Welcome_Board_Right", 0.88, 1.88, (-2.80, -14.55, 1.01), (0, 0, math.radians(10)), mats["Welcome_Right"], mats["Gold_Brass"], cols["ENTRANCE"])

    # 4b. Foyer Right: Khu Check-In Photobooth Hoàng Gia + TRUE 3D Song Hỷ (囍) + Serif NT Monogram!
    add_box("Photobooth_VelvetRiser", (5.20, 2.20, 0.12), (5.55, -16.10, 0.06), mat=mats["Stage_Charcoal"], col=cols["ENTRANCE"])
    add_box("Photobooth_RiserGoldTrim", (5.26, 2.26, 0.04), (5.55, -16.10, 0.11), mat=mats["Gold_Brass"], col=cols["ENTRANCE"])
    # True 3D Sculpted Song Hỷ '囍' Emblem & 3D Serif 'NT' Monogram (ZERO plain red box!)
    add_true_3d_song_hy("Foyer_True3D_SongHy", (3.55, -15.45, 0.86), -14.0, 1.38, mats, cols["ENTRANCE"])
    add_serif_3d_nt_monogram("Foyer_Photobooth_NT", (5.65, -15.38, 0.86), 1.18, mats, cols["ENTRANCE"], yaw_deg=-10.0)
    # Lush Multi-Petal Floral Towers flanking Photobooth!
    pb_fl_l = bpy.data.objects.new("Photobooth_FloralTower_L", proto_stage_fl_l)
    pb_fl_l.location = (7.75, -15.45, 0.12)
    pb_fl_l.scale = (0.95, 0.95, 0.92)
    cols["FLOWERS"].objects.link(pb_fl_l)
    for pf_x in [4.55, 5.65, 6.75]:
        pbf = bpy.data.objects.new(f"Photobooth_FloorRose_{int(pf_x*10)}", proto_floral_mesh)
        pbf.location = (pf_x, -15.35, 0.24)
        pbf.scale = (1.15, 0.90, 0.90)
        cols["FLOWERS"].objects.link(pbf)

    # 4c. Exterior Arrival Courtyard: Velvet Rope Stanchions, Illuminated Crystal Floral Columns & 4 Museum Photo Easels!
    for st_i, st_y in enumerate([-27.2, -24.8, -22.4, -20.0]):
        for side_s, sx in [("L", -1.45), ("R", 1.45)]:
            add_cylinder(f"Plaza_StanchionBase_{side_s}_{st_i}", 0.14, 0.03, (sx, st_y, 0.015), vertices=14, mat=mats["Gold_Brass"], col=cols["ORNAMENTS"])
            add_cylinder(f"Plaza_StanchionPost_{side_s}_{st_i}", 0.022, 0.86, (sx, st_y, 0.445), vertices=10, mat=mats["Gold_Brass"], col=cols["ORNAMENTS"])
            add_cylinder(f"Plaza_StanchionCap_{side_s}_{st_i}", 0.045, 0.045, (sx, st_y, 0.89), vertices=12, mat=mats["Gold_Brass"], col=cols["ORNAMENTS"])
        if st_i < 3:
            nxt_y = [-27.2, -24.8, -22.4, -20.0][st_i + 1]
            add_rippled_catenary_swag(f"Plaza_VelvetRope_L_{st_i}", (-1.45, st_y, 0.82), (-1.45, nxt_y, 0.82), 0.18, 0.042, mats["Crimson_Velvet"], cols["ORNAMENTS"], seg_len=10, seg_w=2, along_y=True)
            add_rippled_catenary_swag(f"Plaza_VelvetRope_R_{st_i}", (1.45, st_y, 0.82), (1.45, nxt_y, 0.82), 0.18, 0.042, mats["Crimson_Velvet"], cols["ORNAMENTS"], seg_len=10, seg_w=2, along_y=True)

    # Clear placement so NHÀ CÓ HỶ welcome board is 100% unobstructed from every foyer camera angle!
    for ext_i, (ext_x, ext_y) in enumerate([(2.15, -26.0), (2.15, -21.2), (2.05, -17.45)]):
        add_illuminated_crystal_floral_pedestal(f"Plaza_CrystalCol_L_{ext_i+1}", (-ext_x, ext_y), mats, cols["ORNAMENTS"], cols["FLOWERS"], proto_floral_mesh, height=1.20)
        add_illuminated_crystal_floral_pedestal(f"Plaza_CrystalCol_R_{ext_i+1}", (ext_x, ext_y), mats, cols["ORNAMENTS"], cols["FLOWERS"], proto_floral_mesh, height=1.20)

    # 4 Grand Gold-Framed Pre-Wedding Portraits neatly angled inward along Exterior Plaza Garden Wings!
    add_gold_easel_wedding_portrait("Plaza_GrandPortrait_L1", (-6.80, -25.40, 1.30), 46.0, 1.38, 2.04, mats["Wedding_Photo_02"], mats, cols["ENTRANCE"])
    add_gold_easel_wedding_portrait("Plaza_GrandPortrait_L2", (-6.80, -22.40, 1.30), 40.0, 1.38, 2.04, mats["Wedding_Photo_04"], mats, cols["ENTRANCE"])
    add_gold_easel_wedding_portrait("Plaza_GrandPortrait_R1", (6.80, -25.40, 1.30), -46.0, 1.38, 2.04, mats["Wedding_Photo_05"], mats, cols["ENTRANCE"])
    add_gold_easel_wedding_portrait("Plaza_GrandPortrait_R2", (6.80, -22.40, 1.30), -40.0, 1.38, 2.04, mats["Wedding_Photo_06"], mats, cols["ENTRANCE"])

    # 5. GRAND BANQUET HALL CEILING SILK CANOPY, 14-PETAL CRIMSON LOTUS DOME & 8 TRUE CRYSTAL CHANDELIERS
    dome_cx, dome_cy, dome_cz = 0.0, 0.40, 5.05
    # Visible 24K Gold Suspension Ring framing the Crimson Lotus Dome (matching f03!)
    bpy.ops.mesh.primitive_torus_add(major_segments=48, minor_segments=10, major_radius=2.68, minor_radius=0.032, location=(dome_cx, dome_cy, dome_cz + 0.18))
    ring_d = bpy.context.active_object
    ring_d.name = "Ceiling_LotusDome_GoldRing"
    for p in ring_d.data.polygons:
        p.use_smooth = True
    ring_d.data.materials.append(mats["Gold_Brass"])
    link_exclusively(ring_d, cols["ORNAMENTS"])

    for p_i in range(14):
        ang = (2.0 * math.pi * p_i) / 14.0
        ox, oy = dome_cx + math.cos(ang) * 2.66, dome_cy + math.sin(ang) * 2.66
        ix, iy = dome_cx + math.cos(ang) * 0.34, dome_cy + math.sin(ang) * 0.34
        add_rippled_catenary_swag(f"Ceiling_CrimsonDomePetal_{p_i:02d}", (ox, oy, dome_cz + 0.18), (ix, iy, dome_cz - 0.16), sag=0.56, width=0.68, mat=mats["Crimson_Velvet"], col=cols["FABRICS"], seg_len=14, seg_w=5)

    # Flowing Multi-Layered Rippled Silk Waves along Banquet Hall Ceiling (Y = -13.2 .. +8.4)
    wave_ys = [-13.2, -9.6, -6.0, -2.4, 1.2, 4.8, 8.4]
    for w_i in range(len(wave_ys) - 1):
        ya, yb = wave_ys[w_i], wave_ys[w_i + 1]
        for wx, wz, wsag, wmat in [
            (-1.60, 5.20, 0.72, mats["Ivory_Silk"]), (1.60, 5.20, 0.72, mats["Ivory_Silk"]),
            (-2.55, 5.00, 0.64, mats["Crimson_Velvet"]), (2.55, 5.00, 0.64, mats["Crimson_Velvet"]),
            (-3.60, 4.85, 0.56, mats["Ivory_Silk"]), (3.60, 4.85, 0.56, mats["Ivory_Silk"]),
        ]:
            add_rippled_catenary_swag(f"Ceiling_SilkWave_{w_i}_{int(wx*10)}", (wx, ya, wz), (wx, yb, wz), sag=wsag, width=0.84, mat=wmat, col=cols["FABRICS"], seg_len=14, seg_w=5, along_y=True)

    for s_i, sy in enumerate([-11.5, -7.8, -4.2, -0.6, 3.0, 6.6]):
        s_mat = mats["Ivory_Silk"] if (s_i % 2 == 0) else mats["Crimson_Velvet"]
        add_rippled_catenary_swag(f"Ceiling_SideSwag_L_{s_i}", (-2.6, sy, 4.92), (-9.15, sy, 4.42), 0.76, 0.90, s_mat, cols["FABRICS"], seg_len=14, seg_w=4)
        add_rippled_catenary_swag(f"Ceiling_SideSwag_R_{s_i}", (2.6, sy, 4.92), (9.15, sy, 4.42), 0.76, 0.90, s_mat, cols["FABRICS"], seg_len=14, seg_w=4)

    # 8 True 8-Arm Crystal Chandeliers inside Banquet Hall + Cycles Point Lights
    chan_lights = []
    for idx, c_loc in enumerate([
        (0.0, -9.2, 4.28), (0.0, 0.4, 4.24),
        (-4.9, -9.8, 4.12), (-4.9, -4.6, 4.12), (-4.9, 0.6, 4.12),
        (4.9, -9.8, 4.12), (4.9, -4.6, 4.12), (4.9, 0.6, 4.12),
    ]):
        ch_o = bpy.data.objects.new(f"Hall_CrystalChandelier_{idx+1:02d}", proto_chandelier_mesh)
        ch_o.location = c_loc
        ch_o.scale = (1.08, 1.08, 1.08) if c_loc[0] == 0.0 else (0.92, 0.92, 0.92)
        cols["LIGHTING"].objects.link(ch_o)
        ld = bpy.data.lights.new(f"Chandelier_Light_{idx+1:02d}", type="POINT")
        ld.energy = 360.0 if c_loc[0] == 0.0 else 240.0
        ld.color = (1.0, 0.91, 0.76)
        ld.shadow_soft_size = 0.48
        lo = bpy.data.objects.new(f"Chandelier_Light_{idx+1:02d}", ld)
        lo.location = (c_loc[0], c_loc[1], c_loc[2] - 0.35)
        cols["LIGHTING"].objects.link(lo)
        chan_lights.append(lo)

    # V3 Ballroom Crystal Rain Strands & Overhead Suspended 3D-Rose Floral Halo Ring!
    build_ballroom_crystal_rain_and_floral_halo(mats, cols, proto_floral_mesh)

    # 8 Illuminated Crystal & 3D-Rose Aisle Columns + 6 Monumental Wall Wedding Portraits!
    for int_i, int_y in enumerate([-10.5, -6.5, -2.5, 1.5]):
        add_illuminated_crystal_floral_pedestal(f"Hall_AisleCol_L_{int_i+1}", (-1.48, int_y), mats, cols["ORNAMENTS"], cols["FLOWERS"], proto_floral_mesh, height=1.22)
        add_illuminated_crystal_floral_pedestal(f"Hall_AisleCol_R_{int_i+1}", (1.48, int_y), mats, cols["ORNAMENTS"], cols["FLOWERS"], proto_floral_mesh, height=1.22)

    wall_portraits = [
        ("Hall_WallPortrait_L1", (-8.98, -9.80, 2.42), 90.0, mats["Wedding_Photo_02"]),
        ("Hall_WallPortrait_L2", (-8.98, -4.60, 2.42), 90.0, mats["Wedding_Photo_04"]),
        ("Hall_WallPortrait_L3", (-8.98, 0.60, 2.42), 90.0, mats["Couple_Canvas"]),
        ("Hall_WallPortrait_R1", (8.98, -9.80, 2.42), -90.0, mats["Wedding_Photo_05"]),
        ("Hall_WallPortrait_R2", (8.98, -4.60, 2.42), -90.0, mats["Wedding_Photo_06"]),
        ("Hall_WallPortrait_R3", (8.98, 0.60, 2.42), -90.0, mats["Wedding_Photo_01"]),
    ]
    for wp_n, wp_loc, wp_yaw, wp_mat in wall_portraits:
        add_gold_easel_wedding_portrait(wp_n, wp_loc, wp_yaw, 1.54, 2.28, wp_mat, mats, cols["ORNAMENTS"], with_easel=False)

    # 6. DINING HALL: 16 DRAPED-LINEN 5-STAR BANQUET TABLES & 160 BAMBOO-TURNED CHIAVARI CHAIRS!
    table_xs = [-6.65, -3.15, 3.15, 6.65]
    table_ys = [-10.40, -6.50, -2.60, 1.30]
    t_count = 0
    for ty in table_ys:
        for tx in table_xs:
            t_count += 1
            to = bpy.data.objects.new(f"Banquet_Table_{t_count:02d}", proto_table_mesh)
            to.location = (tx, ty, 0.0)
            cols["TABLES"].objects.link(to)
            for s_i in range(10):
                ang = (2.0 * math.pi * s_i) / 10.0
                cx = tx + math.cos(ang) * 1.04
                cy = ty + math.sin(ang) * 1.04
                co = bpy.data.objects.new(f"Tiffany_Chair_T{t_count:02d}_{s_i+1:02d}", proto_chair_mesh)
                co.location = (cx, cy, 0.0)
                # CRITICAL: Chair backrest is at local +Y; rotating by (ang - pi/2) points backrest OUTWARD so every chair faces INWARD toward the table!
                co.rotation_euler = (0.0, 0.0, ang - math.pi * 0.5)
                cols["CHAIRS"].objects.link(co)

    # 7. CEREMONY CATWALK, MAIN STAGE, CAKE, 30-GLASS CHAMPAGNE PYRAMID, MÂM QUẢ, BAND & DUAL LED 16:9
    add_box("Stage_Aisle_Step", (2.40, 0.52, 0.22), (0.0, 4.96, 0.11), mat=mats["Stage_Charcoal"], col=cols["STAGE"])
    add_box("Stage_Step_GoldStrip", (2.42, 0.04, 0.03), (0.0, 4.69, 0.21), mat=mats["Monogram_Glow"], col=cols["STAGE"])
    add_box("Stage_Catwalk_Runway", (2.80, 3.22, 0.45), (0.0, 6.84, 0.225), mat=mats["Stage_Charcoal"], col=cols["STAGE"])
    add_box("Stage_Main_Platform", (11.60, 3.45, 0.65), (0.0, 10.18, 0.325), mat=mats["Stage_Charcoal"], col=cols["STAGE"])
    add_box("Stage_Catwalk_GoldTrim_L", (0.06, 3.24, 0.055), (-1.40, 6.84, 0.44), mat=mats["Gold_Brass"], col=cols["STAGE"])
    add_box("Stage_Catwalk_GoldTrim_R", (0.06, 3.24, 0.055), (1.40, 6.84, 0.44), mat=mats["Gold_Brass"], col=cols["STAGE"])
    add_box("Stage_Platform_GoldFront", (11.64, 0.06, 0.065), (0.0, 8.44, 0.64), mat=mats["Gold_Brass"], col=cols["STAGE"])
    add_box("Stage_Platform_LEDStrip", (11.40, 0.03, 0.03), (0.0, 8.43, 0.58), mat=mats["Monogram_Glow"], col=cols["LIGHTING"])

    add_planar_quad_z("Stage_Catwalk_RedCarpet", 1.88, 3.60, (0.0, 7.05, 0.458), mats["Red_Carpet_Royal"], cols["STAGE"], 1.0, 2.0)

    # Soft Translucent Alpha-Blended Gobo Light Projections (replaces ugly solid white discs!)
    add_planar_quad_z("Stage_GoboLight_Catwalk", 1.85, 1.85, (0.0, 6.45, 0.464), mats["Gobo_SoftAlpha"], cols["LIGHTING"])
    add_planar_quad_z("Stage_GoboLight_Center", 2.05, 2.05, (0.0, 9.20, 0.658), mats["Gobo_SoftAlpha"], cols["LIGHTING"])

    # Lush 3D Multi-Petal Floral Borders lining Catwalk
    for hy in [5.55, 6.25, 6.95, 7.65]:
        for hx in [-1.22, 1.22]:
            cf = bpy.data.objects.new(f"Catwalk_3DRoseBorder_{int(hx*10)}_{int(hy*10)}", proto_floral_mesh)
            cf.location = (hx, hy, 0.56)
            cf.scale = (0.86, 0.94, 0.82)
            cf.rotation_euler = (0.0, 0.0, hy)
            cols["FLOWERS"].objects.link(cf)

    # Pleated Deep Burgundy Velvet Stage Backdrop + 24K Concentric Gold Halo Arch + Serif 3D 'NT' Monogram
    add_pleated_curtain("Stage_Backdrop_Left", -5.40, -1.70, 11.72, 0.65, 4.95, 0.14, 14, mats["Crimson_Velvet"], cols["BACKDROP"])
    add_pleated_curtain("Stage_Backdrop_Right", 1.70, 5.40, 11.72, 0.65, 4.95, 0.14, 14, mats["Crimson_Velvet"], cols["BACKDROP"])
    add_pleated_curtain("Stage_Backdrop_Center", -1.80, 1.80, 11.84, 0.65, 4.95, 0.10, 12, mats["Crimson_Velvet"], cols["BACKDROP"])
    add_serif_3d_nt_monogram("Stage_Monogram_NT", (0.0, 11.52, 3.68), 0.98, mats, cols["BACKDROP"])

    for ring_idx, (m_rad, m_thick) in enumerate([(1.78, 0.048), (1.62, 0.024)]):
        bpy.ops.mesh.primitive_torus_add(major_segments=56, minor_segments=14, major_radius=m_rad, minor_radius=m_thick, location=(0.0, 11.46, 2.58), rotation=(math.radians(90.0), 0.0, 0.0))
        ro = bpy.context.active_object
        ro.name = f"Stage_GoldHaloRing_{ring_idx+1}"
        for p in ro.data.polygons:
            p.use_smooth = True
        ro.data.materials.append(mats["Gold_Brass"])
        link_exclusively(ro, cols["BACKDROP"])

    # Asymmetric Real 3D Multi-Petal Stage Floral Towers framing center halo arch!
    sf_l = bpy.data.objects.new("Stage_3DFloralTower_Left", proto_stage_fl_l)
    sf_l.location = (-1.78, 11.20, 0.65)
    cols["FLOWERS"].objects.link(sf_l)
    sf_r = bpy.data.objects.new("Stage_3DFloralTower_Right", proto_stage_fl_r)
    sf_r.location = (1.78, 11.20, 0.65)
    cols["FLOWERS"].objects.link(sf_r)
    # Top arch floral crown cluster
    sf_top = bpy.data.objects.new("Stage_3DFloralCrown_Top", proto_floral_mesh)
    sf_top.location = (0.0, 11.34, 4.30)
    sf_top.scale = (1.20, 0.72, 0.92)
    cols["FLOWERS"].objects.link(sf_top)

    # V3 3-Layer Depth-Staggered Royal Stage Archways, Sheer Fairy-Light Curtain, Stage Floral Cloud & 4 Cold Spark Fountains!
    build_stage_3layer_royal_arch_and_sparks(mats, cols, proto_floral_mesh)

    # 2 Monumental Stage Couple Portraits
    add_gold_easel_wedding_portrait("Stage_GrandPortrait_Left", (-4.12, 11.28, 2.55), 8.0, 1.56, 2.32, mats["Wedding_Photo_02"], mats, cols["STAGE"], with_easel=False)
    add_gold_easel_wedding_portrait("Stage_GrandPortrait_Right", (4.12, 11.28, 2.55), -8.0, 1.56, 2.32, mats["Wedding_Photo_01"], mats, cols["STAGE"], with_easel=False)

    # 5-Tier Wedding Cake (Left), 30-Glass Crystal Champagne Pyramid (Right), 6 Authentic Mâm Quả Trays, Band & Event Gear!
    build_royal_wedding_cake_assembly((-3.45, 9.20, 0.65), mats, cols["STAGE"])
    build_champagne_pyramid_assembly((3.45, 9.20, 0.65), mats, cols["STAGE"])
    build_vietnamese_mam_qua_table((2.85, 7.55, 0.0), mats, cols["STAGE"])
    build_live_band_and_event_gear(mats, cols)

    # Dual 16:9 Stage LED Screens (3.10m x 1.74m) cleanly positioned above/beside outer speaker wings
    led_l = add_textured_board_panel("LED_Screen_Left_16x9", 3.10, 1.74, (-6.12, 10.35, 2.65), (0, 0, math.radians(15)), mats["LED_Screen"], mats["Gold_Brass"], cols["LED_SCREENS"], thickness=0.10)
    led_r = add_textured_board_panel("LED_Screen_Right_16x9", 3.10, 1.74, (6.12, 10.35, 2.65), (0, 0, math.radians(-15)), mats["LED_Screen"], mats["Gold_Brass"], cols["LED_SCREENS"], thickness=0.10)
    led_l["mayhen_screen_id"] = "LED_STAGE_LEFT"
    led_r["mayhen_screen_id"] = "LED_STAGE_RIGHT"

    # Stage Lighting Truss + 10 Warm Par Lamps + 4 Soft Volumetric Backlight Cones
    add_box("Stage_Light_Truss", (10.20, 0.22, 0.22), (0.0, 10.90, 4.82), mat=mats["Truss_Silver"], col=cols["LIGHTING"])
    for px in [-4.0, -3.1, -2.2, -1.3, -0.5, 0.5, 1.3, 2.2, 3.1, 4.0]:
        add_cylinder(f"Stage_ParCan_{int(px*10)}", 0.085, 0.14, (px, 10.82, 4.68), (math.radians(32), 0, 0), vertices=12, mat=mats["Stage_Charcoal"], col=cols["LIGHTING"])
        add_cylinder(f"Stage_ParLens_{int(px*10)}", 0.072, 0.02, (px, 10.76, 4.62), (math.radians(32), 0, 0), vertices=12, mat=mats["Chandelier_Bulb"], col=cols["LIGHTING"])
    for b_idx, (bx, rot_z) in enumerate([(-1.55, 8), (-0.50, 3), (0.50, -3), (1.55, -8)]):
        bpy.ops.mesh.primitive_cone_add(vertices=16, radius1=0.62, radius2=0.06, depth=4.35, location=(bx, 11.15, 2.75), rotation=(math.radians(8), 0, math.radians(rot_z)))
        cone = bpy.context.active_object
        cone.name = f"Stage_MovingBeam_{b_idx+1:02d}"
        cone.data.materials.append(mats["Stage_Beam_Cone"])
        cone.visible_shadow = False
        link_exclusively(cone, cols["LIGHTING"])

    # 8. DIVERSE VIETNAMESE WEDDING CAST (ZERO ZOMBIE HANDS, ZERO AISLE BLOCKING, ZERO TABLE CLIPPING, PHASE-TAGGED!)
    human_specs = [
        # Stage Ceremony Couple, Wedding MC & Live Band (Active during 12:00 Ceremony, 17:00 Sunset & 20:00 Gala!)
        {"name": "NPC_Ceremony_Bride", "role": "BRIDE", "loc": (-0.44, 9.45, 0.65), "yaw": 0.0, "phase": 0.0, "action": "BRIDE_POISED", "col": cols["STAFF"]},
        {"name": "NPC_Ceremony_Groom", "role": "GROOM", "loc": (0.44, 9.45, 0.65), "yaw": 0.0, "phase": 0.7, "action": "GROOM_POISED", "col": cols["STAFF"]},
        {"name": "NPC_Ceremony_MC", "role": "MC", "loc": (-1.58, 8.95, 0.65), "yaw": -18.0, "phase": 0.5, "action": "MC_HOST", "outfit": "BURGUNDY", "col": cols["STAFF"]},
        {"name": "NPC_Ceremony_Band_Drummer", "role": "DRUMMER", "loc": (2.25, 10.86, 0.65), "yaw": 6.0, "phase": 0.4, "action": "BAND_PLAY", "outfit": "CHARCOAL", "col": cols["STAFF"]},
        {"name": "NPC_Ceremony_Band_Keyboardist", "role": "KEYBOARD", "loc": (-2.40, 10.72, 0.65), "yaw": -8.0, "phase": 1.3, "action": "BAND_PLAY", "outfit": "NAVY", "col": cols["STAFF"]},
        {"name": "NPC_Ceremony_Band_Guitarist", "role": "GUITAR", "loc": (-3.32, 10.35, 0.65), "yaw": -16.0, "phase": 2.1, "action": "BAND_PLAY", "outfit": "BURGUNDY", "col": cols["STAFF"]},

        # Foyer Arrival Couple & Pro Wedding Photographer at Photobooth!
        {"name": "NPC_Arrival_Bride", "role": "BRIDE", "loc": (4.70, -16.65, 0.12), "yaw": -12.0, "phase": 0.3, "action": "BRIDE_POISED", "col": cols["GUEST_NPCS"]},
        {"name": "NPC_Arrival_Groom", "role": "GROOM", "loc": (5.55, -16.65, 0.12), "yaw": -14.0, "phase": 1.0, "action": "GROOM_POISED", "col": cols["GUEST_NPCS"]},
        {"name": "NPC_Always_Photographer", "role": "PHOTOGRAPHER", "loc": (4.65, -18.95, 0.015), "yaw": 168.0, "phase": 1.4, "action": "PHOTO_SHOOT", "outfit": "CHARCOAL", "col": cols["STAFF"]},

        # Waiters Walking Strictly Inside Clear Service Corridors (X = ±4.90m: 1.0m wide clear path between tables!)
        {"name": "NPC_Always_Waiter_L", "role": "WAITER_CARRY", "loc": (-4.90, -8.80, 0.015), "walk_target": (-4.90, -4.40, 0.015), "phase": 0.2, "action": "CARRY_WALK", "col": cols["STAFF"]},
        {"name": "NPC_Always_Waiter_R", "role": "WAITER_CARRY", "loc": (4.90, -4.40, 0.015), "walk_target": (4.90, -8.80, 0.015), "phase": 1.8, "action": "CARRY_WALK", "col": cols["STAFF"]},

        # Sheltered Foyer Receptionist at QR Desk, Guest Scanning QR & Portal Usher (NEVER blocking center carpet!)
        {"name": "NPC_Always_Receptionist_QR", "role": "RECEPTIONIST", "loc": (-5.55, -15.95, 0.015), "yaw": 0.0, "phase": 0.5, "action": "RECEPTION_GREET", "outfit": "CRIMSON", "col": cols["STAFF"]},
        {"name": "NPC_Always_Guest_QR", "role": "MALE_SUIT", "loc": (-4.55, -17.95, 0.015), "yaw": 152.0, "phase": 1.9, "action": "TALK_RELAXED", "outfit": "NAVY", "col": cols["GUEST_NPCS"]},
        {"name": "NPC_Always_Usher_Gate", "role": "USHER", "loc": (-2.05, -15.05, 0.015), "yaw": -28.0, "phase": 0.9, "action": "RECEPTION_GREET", "outfit": "GOLD", "col": cols["STAFF"]},

        # Courtyard Conversing Guests on Plaza Granite Wing (off-center so red carpet approach is 100% open!)
        {"name": "NPC_Always_Guest_Plaza_A", "role": "FEMALE_AODAI", "loc": (3.25, -23.50, 0.015), "yaw": -65.0, "phase": 0.6, "action": "TALK_RELAXED", "outfit": "PINK", "col": cols["GUEST_NPCS"]},
        {"name": "NPC_Always_Guest_Plaza_B", "role": "MALE_SUIT", "loc": (4.25, -23.10, 0.015), "yaw": 108.0, "phase": 2.1, "action": "TALK_RELAXED", "outfit": "BEIGE", "col": cols["GUEST_NPCS"]},

        # Seated Banquet Guests across 6 Prime Hall Tables (12 lively guests facing INWARD toward their dining tables!)
        # Row Y = -6.50 (Tables 6 & 7)
        {"name": "NPC_Ceremony_Seated_01", "role": "MALE_SHIRT", "loc": (-2.11, -6.50, 0.0), "yaw": -90.0, "phase": 0.4, "action": "TALK_SEATED", "outfit": "CHARCOAL", "col": cols["GUEST_NPCS"]},
        {"name": "NPC_Ceremony_Seated_02", "role": "FEMALE_AODAI", "loc": (-3.15, -5.46, 0.0), "yaw": 0.0, "phase": 1.2, "action": "TALK_SEATED", "outfit": "CRIMSON", "col": cols["GUEST_NPCS"]},
        {"name": "NPC_Ceremony_Seated_03", "role": "MALE_SUIT", "loc": (2.11, -6.50, 0.0), "yaw": 90.0, "phase": 2.1, "action": "TALK_SEATED", "outfit": "NAVY", "col": cols["GUEST_NPCS"]},
        {"name": "NPC_Ceremony_Seated_04", "role": "FEMALE_AODAI", "loc": (3.15, -5.46, 0.0), "yaw": 0.0, "phase": 2.8, "action": "TALK_SEATED", "outfit": "SAGE", "col": cols["GUEST_NPCS"]},
        # Row Y = -2.60 (Tables 10 & 11 — mid hall flanking runway!)
        {"name": "NPC_Ceremony_Seated_05", "role": "FEMALE_AODAI", "loc": (-2.11, -2.60, 0.0), "yaw": -90.0, "phase": 0.9, "action": "TALK_SEATED", "outfit": "GOLD", "col": cols["GUEST_NPCS"]},
        {"name": "NPC_Ceremony_Seated_06", "role": "MALE_SUIT", "loc": (-3.15, -1.56, 0.0), "yaw": 0.0, "phase": 1.7, "action": "TALK_SEATED", "outfit": "BEIGE", "col": cols["GUEST_NPCS"]},
        {"name": "NPC_Ceremony_Seated_07", "role": "FEMALE_AODAI", "loc": (2.11, -2.60, 0.0), "yaw": 90.0, "phase": 2.4, "action": "TALK_SEATED", "outfit": "PINK", "col": cols["GUEST_NPCS"]},
        {"name": "NPC_Ceremony_Seated_08", "role": "MALE_SHIRT", "loc": (3.15, -1.56, 0.0), "yaw": 0.0, "phase": 0.2, "action": "TALK_SEATED", "outfit": "NAVY", "col": cols["GUEST_NPCS"]},
        # Row Y = +1.30 (Tables 14 & 15 — VIP Front Row right in front of Ceremony Stage!)
        {"name": "NPC_Ceremony_Seated_09", "role": "MALE_SUIT", "loc": (-2.11, 1.30, 0.0), "yaw": -90.0, "phase": 1.1, "action": "TALK_SEATED", "outfit": "BURGUNDY", "col": cols["GUEST_NPCS"]},
        {"name": "NPC_Ceremony_Seated_10", "role": "FEMALE_AODAI", "loc": (-3.15, 2.34, 0.0), "yaw": 0.0, "phase": 1.9, "action": "TALK_SEATED", "outfit": "CRIMSON", "col": cols["GUEST_NPCS"]},
        {"name": "NPC_Ceremony_Seated_11", "role": "MALE_SUIT", "loc": (2.11, 1.30, 0.0), "yaw": 90.0, "phase": 2.6, "action": "TALK_SEATED", "outfit": "CHARCOAL", "col": cols["GUEST_NPCS"]},
        {"name": "NPC_Ceremony_Seated_12", "role": "FEMALE_AODAI", "loc": (3.15, 2.34, 0.0), "yaw": 0.0, "phase": 0.6, "action": "TALK_SEATED", "outfit": "GOLD", "col": cols["GUEST_NPCS"]},
    ]
    for h_spec in human_specs:
        build_realistic_human(h_spec, mats, h_spec["col"])

    # V4 EXACT CONTENT-HASH IMAGE DEDUPLICATION: Merge ONLY byte-identical packed/disk images (never mix distinct RPM face/outfit textures!)
    import hashlib
    def _img_content_hash(img):
        if img.packed_file is not None and img.packed_file.data:
            return ("packed", hashlib.sha256(img.packed_file.data).hexdigest())
        fp = bpy.path.abspath(img.filepath) if img.filepath else ""
        if fp and os.path.isfile(fp):
            with open(fp, "rb") as _f:
                return ("file", hashlib.sha256(_f.read()).hexdigest())
        return ("unique", img.name)

    canonical_imgs = {}
    img_keys = {}
    for img in list(bpy.data.images):
        key = _img_content_hash(img)
        img_keys[img.name] = key
        if key not in canonical_imgs:
            canonical_imgs[key] = img
    for mat in bpy.data.materials:
        if not mat.node_tree:
            continue
        for nd in mat.node_tree.nodes:
            if nd.type == "TEX_IMAGE" and nd.image:
                key = img_keys.get(nd.image.name)
                canon = canonical_imgs.get(key)
                if canon and canon != nd.image:
                    nd.image = canon
    for img in list(bpy.data.images):
        if img.users == 0:
            bpy.data.images.remove(img)

    # 9. EXPORT EXACT SPATIAL COLLIDERS & MOVEMENT BOUNDARIES (`venue_colliders.json`, WebGL Y-up: z = -y_blender)
    def bl_to_gl_aabb(cx, cy, sx, sy, label):
        return {
            "label": label,
            "minX": round(cx - sx * 0.5, 3),
            "maxX": round(cx + sx * 0.5, 3),
            "minZ": round(-(cy + sy * 0.5), 3),
            "maxZ": round(-(cy - sy * 0.5), 3),
        }

    colliders_data = {
        "version": 2,
        "playerRadius": 0.34,
        "eyeHeight": 1.62,
        # Hard movement boundary strictly inside the Ornamental Plaza Perimeter Fence & Hall Back Wall!
        "perimeter": {
            "minX": -13.30,
            "maxX": 13.30,
            "minZ": -11.35,   # Stage rear velvet wall (Y = +11.35)
            "maxZ": 28.15,    # Front Ornamental Plaza Gate Threshold (Y = -28.15)
        },
        "aabbs": [
            # Dragon-Phoenix Gate Velvet Wall (MUST pass through central 3.16m portal X ∈ [-1.52, +1.52]!)
            bl_to_gl_aabb(-5.45, -13.50, 7.80, 0.65, "Cổng Rồng Phượng (Cánh Trái)"),
            bl_to_gl_aabb(5.45, -13.50, 7.80, 0.65, "Cổng Rồng Phượng (Cánh Phải)"),
            # Banquet Hall Left & Right Starlight Side Walls (Y = -13.5 .. +12.0) + Foyer Side Curtains (Y = -20.5 .. -13.5)
            bl_to_gl_aabb(-9.35, -4.25, 0.45, 32.8, "Vách Trái Rạp Cưới"),
            bl_to_gl_aabb(9.35, -4.25, 0.45, 32.8, "Vách Phải Rạp Cưới"),
            # Reception QR Counter + Floor Kiosk + Welcome Boards
            bl_to_gl_aabb(-5.65, -16.80, 3.05, 1.05, "Quầy Lễ Tân & Hòm Mừng Cưới"),
            bl_to_gl_aabb(-3.55, -17.10, 0.92, 0.72, "Kiosk Quét Mã QR Check-In"),
            bl_to_gl_aabb(-3.25, -14.65, 1.85, 0.55, "Bảng Chào Lễ Tân Hôn"),
            # Photobooth Riser & Sculpted Song Hỷ / NT Backdrop
            bl_to_gl_aabb(5.55, -15.45, 5.10, 1.15, "Bục Photobooth Song Hỷ & NT"),
            # Stage Side Non-Stair Drop-Off Barriers (Force stepping onto Catwalk via front stairs at Y=4.7..5.3!)
            bl_to_gl_aabb(-3.60, 8.35, 4.40, 0.35, "Mép Sân Khấu Trái"),
            bl_to_gl_aabb(3.60, 8.35, 4.40, 0.35, "Mép Sân Khấu Phải"),
            # Stage Props (Cake, Champagne, Mâm Quả, Band Drum/Piano, Speakers, FOH Desk)
            bl_to_gl_aabb(-3.45, 9.20, 1.15, 1.05, "Bục Bánh Cưới 5 Tầng"),
            bl_to_gl_aabb(3.45, 9.20, 1.18, 1.05, "Tháp Ly Champagne"),
            bl_to_gl_aabb(2.85, 7.55, 1.90, 0.98, "Bàn 6 Tráp Mâm Quả"),
            bl_to_gl_aabb(2.25, 10.45, 1.45, 1.15, "Dàn Trống Ban Nhạc"),
            bl_to_gl_aabb(-2.45, 10.35, 1.45, 0.85, "Đàn Keyboard Ban Nhạc"),
            bl_to_gl_aabb(-6.85, 8.85, 0.95, 0.90, "Tháp Loa Trái"),
            bl_to_gl_aabb(6.85, 8.85, 0.95, 0.90, "Tháp Loa Phải"),
            bl_to_gl_aabb(-7.60, -12.60, 1.75, 0.85, "Bàn Kỹ Thuật Âm Thanh FOH"),
        ],
        "circles": [],
        "elevations": [
            {"minX": -5.75, "maxX": 5.75, "minZ": -11.40, "maxZ": -8.40, "height": 0.65, "label": "Sân Khấu Chính"},
            {"minX": -1.45, "maxX": 1.45, "minZ": -8.42, "maxZ": -5.20, "height": 0.45, "label": "Sàn Catwalk"},
            {"minX": -1.35, "maxX": 1.35, "minZ": -5.22, "maxZ": -4.65, "height": 0.22, "label": "Bậc Lên Catwalk"},
        ],
        "zones": [
            {"id": "plaza_gate", "label": "Cổng Quảng Trường Trung Tâm", "x": 0.0, "z": 25.4, "r": 4.2},
            {"id": "qr_checkin", "label": "Quầy Lễ Tân & Quét Mã QR Check-In", "x": -3.4, "z": 18.2, "r": 3.8},
            {"id": "photobooth", "label": "Khu Photobooth Song Hỷ & NT", "x": 3.4, "z": 18.2, "r": 3.8},
            {"id": "dragon_gate", "label": "Cổng Rồng Phượng Bạch Ngọc 3D", "x": 0.0, "z": 15.6, "r": 3.2},
            {"id": "banquet_hall", "label": "Đại Sảnh Tiệc Bầu Trời Sao", "x": 0.0, "z": 5.5, "r": 6.4},
            {"id": "ceremony_stage", "label": "Sân Khấu Nghi Lễ & Livestream LED", "x": 0.0, "z": -5.5, "r": 5.8},
        ],
    }

    # Add 16 Banquet Table + Chair Ring Circular Colliders (exact table centers, R = 1.36m)
    t_idx = 0
    for ty in table_ys:
        for tx in table_xs:
            t_idx += 1
            colliders_data["circles"].append({
                "x": round(tx, 3),
                "z": round(-ty, 3),
                "r": 1.36,
                "label": f"Bàn Tiệc {t_idx:02d}",
            })
    # Add Aisle Crystal Floral Pedestals + Plaza Gate Pillars + Outdoor Photo Easels
    for px, py in [
        (-2.15, -26.0), (2.15, -26.0), (-2.15, -21.2), (2.15, -21.2), (-2.15, -16.8), (2.15, -16.8),
        (-1.48, -10.5), (1.48, -10.5), (-1.48, -6.5), (1.48, -6.5), (-1.48, -2.5), (1.48, -2.5), (-1.48, 1.5), (1.48, 1.5),
    ]:
        colliders_data["circles"].append({"x": px, "z": -py, "r": 0.34, "label": "Trụ Hoa Pha Lê"})
    for px, py in [(-6.80, -25.4), (-6.80, -22.4), (6.80, -25.4), (6.80, -22.4)]:
        colliders_data["circles"].append({"x": px, "z": -py, "r": 0.72, "label": "Khung Ảnh Cưới"})

    os.makedirs(os.path.dirname(COLLIDER_OUT), exist_ok=True)
    with open(COLLIDER_OUT, "w", encoding="utf-8") as cf:
        json.dump(colliders_data, cf, ensure_ascii=False, indent=2)
    print("EXPORTED_COLLIDERS:", COLLIDER_OUT)

    # 10. COMPREHENSIVE CITY + PAVILION 5-TIMEFRAME LIGHTING SYSTEM
    world = bpy.data.worlds.new("W03_CityWedding_World")
    scene.world = world
    bg_node = world.node_tree.nodes.get("Background")

    sun_data = bpy.data.lights.new("Sun_City", type="SUN")
    sun_obj = bpy.data.objects.new("Sun_City", sun_data)
    cols["LIGHTING"].objects.link(sun_obj)

    fill_lights = []
    fill_specs = [
        ("Fill_Plaza_Entrance", (0.0, -25.0, 6.2), (math.radians(32), 0, 0), 420.0, 9.0),
        ("Fill_Foyer_Left_QR", (-5.4, -18.2, 4.10), (math.radians(35), 0, 0), 260.0, 5.2),
        ("Fill_Foyer_Right_PB", (5.4, -18.2, 4.10), (math.radians(35), 0, 0), 260.0, 5.2),
        ("Fill_DragonPhoenix_Gate", (0.0, -16.8, 3.85), (math.radians(58), 0, 0), 320.0, 8.0),
        ("Fill_Hall_South", (0.0, -9.5, 4.45), (0, 0, 0), 280.0, 7.5),
        ("Fill_Hall_Mid", (0.0, -3.5, 4.45), (0, 0, 0), 280.0, 7.5),
        ("Fill_Hall_North", (0.0, 2.5, 4.45), (0, 0, 0), 280.0, 7.5),
        ("Fill_Stage_Front", (0.0, 6.0, 4.40), (math.radians(36), 0, 0), 520.0, 6.5),
    ]
    for f_name, f_loc, f_rot, f_energy, f_size in fill_specs:
        ad = bpy.data.lights.new(f_name, type="AREA")
        ad.energy = f_energy
        ad.size = f_size
        ad.color = (1.0, 0.89, 0.74)
        ao = bpy.data.objects.new(f_name, ad)
        ao.location = f_loc
        ao.rotation_euler = f_rot
        cols["LIGHTING"].objects.link(ao)
        fill_lights.append((ao, f_energy))

    def apply_lighting_preset(preset_key):
        if preset_key == "DAWN_05H":
            bg_node.inputs["Color"].default_value = (0.16, 0.22, 0.40, 1.0)
            bg_node.inputs["Strength"].default_value = 0.65
            sun_data.energy = 1.6
            sun_data.color = (1.0, 0.70, 0.50)
            sun_obj.rotation_euler = (math.radians(78), math.radians(12), math.radians(35))
            scale_int = 0.70
        elif preset_key == "MORNING_08H":
            bg_node.inputs["Color"].default_value = (0.58, 0.78, 0.98, 1.0)
            bg_node.inputs["Strength"].default_value = 1.25
            sun_data.energy = 4.2
            sun_data.color = (1.0, 0.96, 0.88)
            sun_obj.rotation_euler = (math.radians(56), math.radians(15), math.radians(25))
            scale_int = 0.88
        elif preset_key == "NOON_12H":
            bg_node.inputs["Color"].default_value = (0.76, 0.88, 1.0, 1.0)
            bg_node.inputs["Strength"].default_value = 1.55
            sun_data.energy = 5.5
            sun_data.color = (1.0, 0.99, 0.96)
            sun_obj.rotation_euler = (math.radians(20), math.radians(6), math.radians(12))
            scale_int = 1.00
        elif preset_key == "SUNSET_17H":
            bg_node.inputs["Color"].default_value = (0.64, 0.30, 0.20, 1.0)
            bg_node.inputs["Strength"].default_value = 0.85
            sun_data.energy = 3.2
            sun_data.color = (1.0, 0.54, 0.24)
            sun_obj.rotation_euler = (math.radians(76), math.radians(-18), math.radians(-32))
            scale_int = 1.08
        else:  # NIGHT_20H (Vibrant Illuminated City-Center Gala Night!)
            bg_node.inputs["Color"].default_value = (0.032, 0.048, 0.095, 1.0)
            bg_node.inputs["Strength"].default_value = 0.42
            sun_data.energy = 0.45
            sun_data.color = (0.62, 0.74, 1.0)
            sun_obj.rotation_euler = (math.radians(48), math.radians(15), math.radians(-20))
            scale_int = 1.20

        for cl in chan_lights:
            cl.data.energy = (360.0 if cl.location.x == 0.0 else 240.0) * scale_int
        for ao, base_e in fill_lights:
            ao.data.energy = base_e * scale_int

    # 11. VERIFICATION CAMERAS (UNOBSTRUCTED CITY-CENTER OVERVIEW + PLAZA + DRAGON-PHOENIX GATE + FOYER + AISLE + STAGE + DINING DETAIL)
    camera_specs = [
        ("Cam_PBR_01_Overview", (-19.2, -43.2, 23.5), (math.radians(62), 0.0, math.radians(-26)), 20.0),
        ("Cam_PBR_02_Foyer_Entrance", (0.0, -23.4, 1.85), (math.radians(92.0), 0.0, 0.0), 18.0),
        ("Cam_PBR_03_Aisle_To_Stage", (0.0, -9.8, 1.65), (math.radians(91.0), 0.0, 0.0), 21.0),
        ("Cam_PBR_04_Gala_Stage_Close", (0.0, 2.2, 1.62), (math.radians(91.5), 0.0, 0.0), 20.0),
        ("Cam_PBR_05_Foyer_ReceptionQR", (-1.1, -20.2, 1.68), (math.radians(89.5), 0.0, math.radians(44)), 22.0),
        ("Cam_PBR_06_Dining_Table", (-1.2, -8.8, 1.48), (math.radians(78.0), 0.0, math.radians(38)), 26.0),
        ("Cam_PBR_07_City_Plaza_Front", (4.8, -40.5, 2.75), (math.radians(88.0), 0.0, math.radians(10)), 22.0),
    ]
    cam_objs = {}
    for cname, loc, rot, lens in camera_specs:
        cd = bpy.data.cameras.new(cname)
        cd.lens = lens
        cd.clip_end = 450.0
        co = bpy.data.objects.new(cname, cd)
        co.location = loc
        co.rotation_euler = rot
        cols["CAMERAS"].objects.link(co)
        cam_objs[cname] = co

    os.makedirs(os.path.dirname(BLEND_OUT), exist_ok=True)
    os.makedirs(os.path.dirname(GLB_OUT), exist_ok=True)
    os.makedirs(RENDER_DIR, exist_ok=True)

    scene.camera = cam_objs["Cam_PBR_02_Foyer_Entrance"]
    apply_lighting_preset("NIGHT_20H")
    bpy.ops.wm.save_as_mainfile(filepath=BLEND_OUT)
    print("SAVED_MASTER_BLEND:", BLEND_OUT)

    # Export WebGL2-Ready GLB with WebP Texture Compression (Shrinks 53MB -> ~15MB while keeping razor-sharp 2K quality!)
    try:
        bpy.ops.export_scene.gltf(
            filepath=GLB_OUT,
            export_format="GLB",
            export_image_format="WEBP",
            export_image_quality=86,
            export_apply=True,
            export_yup=True,
            export_materials="EXPORT",
            export_cameras=True,
            export_lights=False,
            export_animations=True,
        )
    except TypeError:
        bpy.ops.export_scene.gltf(
            filepath=GLB_OUT,
            export_format="GLB",
            export_apply=True,
            export_yup=True,
            export_materials="EXPORT",
            export_cameras=True,
            export_lights=False,
            export_animations=True,
        )
    print("EXPORTED_WEBGL_GLB:", GLB_OUT, f"({os.path.getsize(GLB_OUT)} bytes)")

    # Honest Business Logic for NIGHT_20H Cycles Renders:
    # Hide Morning-Arrival Foyer Couple (NPC_Arrival_*) during NIGHT_20H Ceremony/Gala so only ONE Bride & Groom appear (on Main Stage)!
    for obj in bpy.data.objects:
        if obj.name.startswith("NPC_Arrival_"):
            obj.hide_render = True

    # 12. RENDER CYCLES GPU CUDA VERIFICATION SHOTS (1280x720, 48 samples + OpenImageDenoise)
    scene.render.engine = "CYCLES"
    prefs = bpy.context.preferences.addons["cycles"].preferences
    try:
        prefs.compute_device_type = "CUDA"
        prefs.get_devices()
        for d in prefs.devices:
            d.use = True
        scene.cycles.device = "GPU"
    except Exception as exc:
        print("CUDA device note:", exc)

    scene.cycles.samples = 48
    scene.cycles.use_denoising = True
    scene.render.resolution_x = 1280
    scene.render.resolution_y = 720
    scene.render.image_settings.file_format = "PNG"
    scene.frame_set(12)

    apply_lighting_preset("NIGHT_20H")
    views_to_render = [
        ("Cam_PBR_01_Overview", "w03_01_overview.png", False),
        ("Cam_PBR_02_Foyer_Entrance", "w03_02_foyer_entrance.png", False),
        ("Cam_PBR_03_Aisle_To_Stage", "w03_03_aisle_to_stage.png", False),
        ("Cam_PBR_04_Gala_Stage_Close", "w03_04_stage_gala_night.png", False),
        ("Cam_PBR_05_Foyer_ReceptionQR", "w03_05_foyer_photobooth.png", False),
        ("Cam_PBR_06_Dining_Table", "w03_06_dining_table_detail.png", False),
        ("Cam_PBR_07_City_Plaza_Front", "w03_07_characters_closeup.png", False),
    ]
    for cam_name, fname, hide_roof in views_to_render:
        roof_outer_l.hide_render = hide_roof
        roof_outer_r.hide_render = hide_roof
        roof_star_l.hide_render = hide_roof
        roof_star_r.hide_render = hide_roof
        scene.camera = cam_objs[cam_name]
        scene.render.filepath = os.path.join(RENDER_DIR, fname)
        bpy.ops.render.render(write_still=True)
        print("RENDERED_VIEW:", fname)


if __name__ == "__main__":
    build_w03_venue()
