"""
MÂY HẸN — VIRTUAL WEDDING WORLD 3D (V2 PHOTOREALISTIC CITY-CENTER EDITION)
Vietnamese Luxury Wedding Character & Natural Human Pose Builder (Blender 5.2)

Fixes ALL W03 character issues:
  1. Uses diverse ReadyPlayerMe avatars with Wolf3D_Beard/Glasses/Headwear cleanly removed
     and dark Vietnamese hair + tailored Vietnamese wedding attire (Áo Dài, evening gowns, 3-piece suits).
  2. Fixes A-pose arm adduction (ry = ±27° down alongside torso) so EVERY character has natural,
     relaxed human posture — ZERO "zombie raised-hands" poses!
  3. Upgrades Bride with a pleated wavy satin A-line ballgown, flowing translucent tulle veil,
     and a real multi-petal 3D rose bouquet held cleanly in both hands.
  4. Equips Band musicians with real 3D drumsticks, stage guitar, and hands accurately aligned to the 61-key piano.
  5. Places Waiters strictly inside clear service corridors (zero table/chair clipping!) with tray aligned to hand.
"""

import math
import os
import bpy
import bmesh
import mathutils
from mathutils import Vector, Matrix

from wedding_assets_builder import (
    _finalize_bmesh_obj,
    _bm_add_cyl,
    _bm_add_box,
    _bm_add_lathe,
    _bm_add_tube_along_points,
    _bm_append_rose_flower,
    _bm_append_leaf,
)


RPM_DIR = r"d:\Project\Laravel\mayhen.vn\Blender\characters\rpm"


def _link_only(obj, col):
    for c in list(obj.users_collection):
        c.objects.unlink(obj)
    col.objects.link(obj)


def _rot_bone_arm_space(arm, bname, rx=0.0, ry=0.0, rz=0.0):
    """Applies an Armature-space Euler rotation (degrees) cleanly to a PoseBone regardless of bone roll."""
    pb = arm.pose.bones.get(bname)
    if not pb:
        return
    rot_arm = mathutils.Euler(
        (math.radians(rx), math.radians(ry), math.radians(rz)), "XYZ"
    ).to_matrix()
    rest_rot = pb.bone.matrix_local.to_3x3()
    local_rot = rest_rot.inverted() @ rot_arm @ rest_rot
    pb.rotation_mode = "QUATERNION"
    pb.rotation_quaternion = local_rot.to_quaternion()


def _bake_shape_keys_to_mesh(mesh_obj, smile_val=0.58, open_val=0.14):
    if not mesh_obj.data.shape_keys or not mesh_obj.data.shape_keys.key_blocks:
        return
    kb = mesh_obj.data.shape_keys.key_blocks
    basis = kb[0]
    smile_kb = kb.get("mouthSmile")
    open_kb = kb.get("mouthOpen")

    for v_idx, v in enumerate(mesh_obj.data.vertices):
        co = Vector(basis.data[v_idx].co)
        if smile_kb:
            co += (smile_kb.data[v_idx].co - basis.data[v_idx].co) * smile_val
        if open_kb:
            co += (open_kb.data[v_idx].co - basis.data[v_idx].co) * open_val
        v.co = co

    mesh_obj.shape_key_clear()
    mesh_obj.data.update()


def _tint_material_copy(mesh_obj, new_mat_name, base_rgba, roughness=0.45, sheen=0.65, metallic=0.0):
    mat = bpy.data.materials.new(name=new_mat_name)
    nodes = mat.node_tree.nodes
    nodes.clear()
    out = nodes.new("ShaderNodeOutputMaterial")
    bsdf = nodes.new("ShaderNodeBsdfPrincipled")
    mat.node_tree.links.new(bsdf.outputs["BSDF"], out.inputs["Surface"])
    bsdf.inputs["Base Color"].default_value = base_rgba
    bsdf.inputs["Roughness"].default_value = roughness
    bsdf.inputs["Metallic"].default_value = metallic
    bsdf.inputs["Sheen Weight"].default_value = sheen
    mesh_obj.data.materials.clear()
    mesh_obj.data.materials.append(mat)


def _build_pleated_bridal_skirt_obj(name, mat_gown, col):
    """Sculpted wavy satin floor-length A-line bridal ballgown with 18 natural vertical drape folds."""
    bm = bmesh.new()
    segs = 36
    z_rings = [
        (0.005, 0.56, 0.048),  # Sweeping pleated floor hem
        (0.22, 0.46, 0.036),
        (0.46, 0.35, 0.025),
        (0.70, 0.25, 0.014),
        (0.92, 0.165, 0.004),  # Fitted bridal waist
    ]
    rings = []
    for rz, rr, amp in z_rings:
        ring = []
        for s in range(segs):
            ang = (2.0 * math.pi * s) / segs
            # Slight bridal train elongation toward +Y (behind bride!)
            train = 0.16 * max(0.0, math.sin(ang)) * (1.0 - rz / 0.92)
            r = rr + train + amp * math.sin(ang * 12.0)
            ring.append(bm.verts.new((math.cos(ang) * r, math.sin(ang) * r, rz)))
        rings.append(ring)
    for ri in range(len(rings) - 1):
        ra, rb = rings[ri], rings[ri + 1]
        for s in range(segs):
            sn = (s + 1) % segs
            f = bm.faces.new((ra[s], ra[sn], rb[sn], rb[s]))
            f.smooth = True
    return _finalize_bmesh_obj(name, bm, [mat_gown], col, smooth=True)


def _build_bridal_veil_obj(name, mat_veil, col):
    """Graceful flowing translucent ivory tulle bridal veil cascading behind bride's head & shoulders."""
    bm = bmesh.new()
    rows = []
    for iz in range(10):
        t = iz / 9.0
        z = 1.62 - t * 1.18
        y = 0.09 + t * 0.34 + 0.06 * math.sin(t * math.pi)
        w = 0.11 + t * 0.34
        row = []
        for ix in range(9):
            u = (ix / 8.0) - 0.5
            x = u * 2.0 * w
            ripple = 0.025 * math.sin(u * 6.0 * math.pi) * t
            row.append(bm.verts.new((x, y + ripple, z)))
        rows.append(row)
    for iz in range(9):
        for ix in range(8):
            f = bm.faces.new((rows[iz][ix], rows[iz][ix + 1], rows[iz + 1][ix + 1], rows[iz + 1][ix]))
            f.smooth = True
    return _finalize_bmesh_obj(name, bm, [mat_veil], col, smooth=True)


def _build_bridal_bouquet_obj(name, mats, col):
    """Real multi-petal 3D bridal rose bouquet wrapped in satin ribbon (replaces white sphere!)."""
    bm = bmesh.new()
    mat_list = [mats["Rose_Cream"], mats["Rose_Crimson"], mats["Foliage_Green"], mats["Ivory_Silk"]]
    # Wrapped satin stem handle
    _bm_add_cyl(bm, 0.022, 0.032, 0.14, segs=10, center=(0, 0, -0.08), mat_idx=3)
    for l_i in range(8):
        la = (2.0 * math.pi * l_i) / 8.0
        _bm_append_leaf(bm, (math.cos(la) * 0.06, math.sin(la) * 0.06, 0.0), (math.cos(la), math.sin(la), 0.15), length=0.11, width=0.042, arch=0.02, mat_idx=2)
    for r_i in range(9):
        ang = r_i * 2.39996
        rad = 0.075 if r_i < 6 else 0.032
        z = 0.02 if r_i < 6 else 0.065
        pos = Vector((math.cos(ang) * rad, math.sin(ang) * rad, z))
        nrm = Vector((math.cos(ang) * 0.6, math.sin(ang) * 0.6, 0.85)).normalized()
        _bm_append_rose_flower(bm, pos, nrm, radius=0.042, mat_idx=(1 if r_i % 3 == 0 else 0), yaw=ang)
    return _finalize_bmesh_obj(name, bm, mat_list, col, smooth=True)


def _build_stage_guitar_obj(name, mats, col):
    """Sculpted 3D Acoustic-Electric Stage Guitar for Band Guitarist."""
    bm = bmesh.new()
    mat_list = [mats["Wood_Warm"], mats["Stage_Charcoal"], mats["Gold_Brass"]]
    # Lower & Upper Guitar Body Bouts
    _bm_add_cyl(bm, 0.18, 0.18, 0.065, segs=18, center=(0.0, 0.0, -0.10), rot=(math.radians(90), 0, 0), mat_idx=0)
    _bm_add_cyl(bm, 0.135, 0.135, 0.065, segs=18, center=(0.0, 0.0, 0.10), rot=(math.radians(90), 0, 0), mat_idx=0)
    _bm_add_cyl(bm, 0.055, 0.055, 0.072, segs=14, center=(0.0, -0.004, 0.03), rot=(math.radians(90), 0, 0), mat_idx=1)
    # Guitar Neck, Fretboard & Headstock
    _bm_add_box(bm, (0.048, 0.026, 0.56), (0.0, 0.0, 0.48), mat_idx=1)
    _bm_add_box(bm, (0.075, 0.024, 0.14), (0.0, 0.0, 0.81), mat_idx=0)
    _bm_add_box(bm, (0.08, 0.014, 0.025), (0.0, -0.038, -0.10), mat_idx=2)
    return _finalize_bmesh_obj(name, bm, mat_list, col, smooth=True)


def _build_serving_tray_obj(name, mats, col):
    """Silver-gold serving tray loaded with 3 stemmed crystal glasses & covered porcelain dish."""
    bm = bmesh.new()
    mat_list = [mats["Gold_Brass"], mats["Crystal_Glass"], mats["Porcelain"]]
    _bm_add_lathe(bm, [(0.01, 0.0), (0.21, 0.0), (0.225, 0.018), (0.215, 0.022), (0.195, 0.008), (0.01, 0.008)], segs=22, mat_idx=0)
    _bm_add_lathe(bm, [(0.01, 0.009), (0.068, 0.009), (0.075, 0.055), (0.045, 0.078), (0.01, 0.084)], segs=14, center=(0.0, 0.03, 0.0), mat_idx=2)
    for gx, gy in [(-0.095, -0.065), (0.095, -0.065), (0.0, -0.105)]:
        _bm_add_lathe(
            bm,
            [(0.024, 0.009), (0.004, 0.016), (0.004, 0.062), (0.026, 0.085), (0.028, 0.125), (0.024, 0.125)],
            segs=10,
            center=(gx, gy, 0.0),
            mat_idx=1,
        )
    return _finalize_bmesh_obj(name, bm, mat_list, col, smooth=True)


def _build_wireless_mic_obj(name, mats, col):
    """Sculpted 3D Pro Wireless Microphone with gold mesh capsule & matte handle for Wedding MC."""
    bm = bmesh.new()
    mat_list = [mats["Stage_Charcoal"], mats["Gold_Brass"], mats["Truss_Silver"]]
    _bm_add_cyl(bm, 0.015, 0.019, 0.19, segs=12, center=(0, 0, 0.0), mat_idx=0)
    _bm_add_cyl(bm, 0.020, 0.020, 0.014, segs=12, center=(0, 0, 0.095), mat_idx=1)
    _bm_add_lathe(bm, [(0.018, 0.102), (0.029, 0.122), (0.028, 0.145), (0.005, 0.162)], segs=12, mat_idx=2)
    return _finalize_bmesh_obj(name, bm, mat_list, col, smooth=True)


def _build_dslr_camera_obj(name, mats, col):
    """Sculpted 3D Pro DSLR Wedding Camera with telephoto lens, gold ring & hot-shoe flash."""
    bm = bmesh.new()
    mat_list = [mats["Stage_Charcoal"], mats["Gold_Brass"], mats["Crystal_Glass"], mats["Chandelier_Bulb"]]
    _bm_add_box(bm, (0.15, 0.085, 0.105), (0, 0, 0), mat_idx=0)
    _bm_add_box(bm, (0.06, 0.055, 0.032), (0, 0, 0.065), mat_idx=0)  # Pentaprism viewfinder
    _bm_add_box(bm, (0.055, 0.055, 0.095), (0, 0.005, 0.125), mat_idx=0)  # Speedlite flash body
    _bm_add_box(bm, (0.050, 0.015, 0.032), (0, -0.028, 0.152), mat_idx=3)  # Flash head lens
    # Telephoto 70-200mm lens barrel facing -Y
    _bm_add_cyl(bm, 0.042, 0.038, 0.16, segs=16, center=(0, -0.115, -0.005), rot=(math.radians(90), 0, 0), mat_idx=0)
    _bm_add_cyl(bm, 0.043, 0.043, 0.012, segs=16, center=(0, -0.172, -0.005), rot=(math.radians(90), 0, 0), mat_idx=1)
    _bm_add_cyl(bm, 0.035, 0.035, 0.010, segs=14, center=(0, -0.194, -0.005), rot=(math.radians(90), 0, 0), mat_idx=2)
    return _finalize_bmesh_obj(name, bm, mat_list, col, smooth=True)


def build_realistic_human(spec, mats, col):
    """
    Imports a diverse ReadyPlayerMe 3D human model, strips beards/glasses for a refined
    Vietnamese wedding look, applies natural relaxed human poses (ZERO zombie arms!),
    attaches high-detail wedding attire/props, and keyframes a 72-frame smooth loop.
    """
    name = spec["name"]
    role = spec["role"]
    loc = spec["loc"]
    yaw_deg = spec.get("yaw", 0.0)
    phase = spec.get("phase", 0.0)
    action = spec.get("action", "TALK_RELAXED")
    walk_target = spec.get("walk_target", None)
    outfit_color = spec.get("outfit", "DEFAULT")
    avatar_override = spec.get("avatar", None)

    # Diverse clean-face avatar pool (skip cyberpunk face-paint avatar_a, bald avatar_d, hoodie avatar_b!)
    if avatar_override:
        glb_file = avatar_override
    elif role == "GROOM":
        glb_file = "rpm_char_1.glb"
    elif role == "BRIDE":
        glb_file = "rpm_avatar_c.glb"
    elif role == "WAITER_CARRY":
        glb_file = "rpm_char_2.glb"
    elif role in ("RECEPTIONIST", "USHER", "FEMALE_AODAI"):
        glb_file = "rpm_avatar_c.glb"
    elif role == "MALE_SHIRT":
        glb_file = "rpm_char_2.glb"
    else:
        glb_file = "rpm_char_1.glb" if (outfit_color in ("NAVY", "CHARCOAL", "BURGUNDY")) else "rpm_char_2.glb"

    if walk_target:
        dx = walk_target[0] - loc[0]
        dy = walk_target[1] - loc[1]
        if abs(dx) > 0.01 or abs(dy) > 0.01:
            yaw_deg = math.degrees(math.atan2(dx, -dy))

    before = set(bpy.data.objects)
    bpy.ops.import_scene.gltf(filepath=os.path.join(RPM_DIR, glb_file))
    new_objs = [o for o in bpy.data.objects if o not in before]

    arm = None
    meshes = {}
    for o in list(new_objs):
        # Cleanly remove Western beards, sunglasses, caps & helper icospheres!
        if (
            o.name.startswith("Icosphere")
            or "Glasses" in o.name
            or "Headwear" in o.name
            or "Beard" in o.name
        ):
            bpy.data.objects.remove(o, do_unlink=True)
            continue
        if o.type == "ARMATURE":
            arm = o
            arm.name = f"{name}_Armature"
            _link_only(arm, col)
        elif o.type == "MESH":
            base_key = o.name.split(".")[0]
            o.name = f"{name}_{base_key}"
            meshes[base_key] = o
            _link_only(o, col)
            if base_key in ("Wolf3D_Head", "Wolf3D_Teeth"):
                open_v = 0.20 if ("TALK" in action) else 0.08
                _bake_shape_keys_to_mesh(o, smile_val=0.62, open_val=open_v)
            elif o.data.shape_keys:
                o.shape_key_clear()

    is_seated = (action == "TALK_SEATED") or (role == "DRUMMER")
    # Calibrated seat drop so hips sit directly on the 0.48m Tiffany chair cushion!
    z_offset = -0.39 if is_seated else 0.0
    # CRITICAL: Switch from glTF QUATERNION mode to XYZ Euler so yaw_deg actually rotates the character!
    arm.rotation_mode = "XYZ"
    arm.location = (loc[0], loc[1], loc[2] + z_offset)
    arm.rotation_euler = (0.0, 0.0, math.radians(yaw_deg))

    # Apply Authentic Vietnamese Deep Jet-Black / Espresso Hair (high roughness, low spec so it never looks grey/silver!)
    if "Wolf3D_Hair" in meshes:
        hair_tint = (0.036, 0.020, 0.015, 1.0) if (outfit_color in ("SAGE", "GOLD")) else (0.012, 0.010, 0.010, 1.0)
        _tint_material_copy(meshes["Wolf3D_Hair"], f"{name}_VN_HairMat", hair_tint, roughness=0.72, sheen=0.12)

    # Role-Specific Tailored Wedding Attire & Sculpted Props
    if role == "BRIDE":
        if "Wolf3D_Outfit_Top" in meshes:
            _tint_material_copy(meshes["Wolf3D_Outfit_Top"], f"{name}_BridalBodice", (0.98, 0.97, 0.95, 1.0), 0.34, 0.85)
        skirt = _build_pleated_bridal_skirt_obj(f"{name}_PleatedBridalSkirt", mats["NPC_Bridal_Gown"], col)
        skirt.parent = arm
        skirt.location = (0.0, 0.01, 0.01)

        veil = _build_bridal_veil_obj(f"{name}_BridalVeil", mats["Ivory_Silk"], col)
        veil.parent = arm
        veil.location = (0.0, 0.0, 0.0)

        bouquet = _build_bridal_bouquet_obj(f"{name}_3DRoseBouquet", mats, col)
        bouquet.parent = arm
        bouquet.location = (0.0, -0.24, 1.04)
        bouquet.rotation_euler = (math.radians(-22), 0.0, 0.0)

    elif role == "GROOM":
        if "Wolf3D_Outfit_Top" in meshes:
            _tint_material_copy(meshes["Wolf3D_Outfit_Top"], f"{name}_GroomTuxTop", (0.045, 0.048, 0.062, 1.0), 0.52, 0.45)
        if "Wolf3D_Outfit_Bottom" in meshes:
            _tint_material_copy(meshes["Wolf3D_Outfit_Bottom"], f"{name}_GroomTuxPants", (0.040, 0.042, 0.055, 1.0), 0.56, 0.35)
        # Groom Lapel Rose Boutonniere
        bm_bt = bmesh.new()
        _bm_append_rose_flower(bm_bt, (0, 0, 0), (0, -1, 0.2), radius=0.026, mat_idx=0)
        bout = _finalize_bmesh_obj(f"{name}_Boutonniere", bm_bt, [mats["Rose_Crimson"]], col, smooth=True)
        bout.parent = arm
        bout.location = (0.095, -0.145, 1.38)

    elif role in ("RECEPTIONIST", "USHER", "FEMALE_AODAI"):
        palette = {
            "CRIMSON": ((0.54, 0.032, 0.075, 1.0), (0.95, 0.92, 0.87, 1.0)),
            "GOLD": ((0.76, 0.58, 0.32, 1.0), (0.74, 0.56, 0.30, 1.0)),
            "PINK": ((0.78, 0.28, 0.38, 1.0), (0.95, 0.92, 0.88, 1.0)),
            "SAGE": ((0.20, 0.36, 0.28, 1.0), (0.18, 0.33, 0.25, 1.0)),
            "BURGUNDY": ((0.36, 0.024, 0.055, 1.0), (0.34, 0.022, 0.052, 1.0)),
        }
        top_rgba, bot_rgba = palette.get(outfit_color, palette["CRIMSON"])
        if "Wolf3D_Outfit_Top" in meshes:
            _tint_material_copy(meshes["Wolf3D_Outfit_Top"], f"{name}_DressTopMat", top_rgba, 0.38, 0.82)
        if "Wolf3D_Outfit_Bottom" in meshes:
            _tint_material_copy(meshes["Wolf3D_Outfit_Bottom"], f"{name}_DressBotMat", bot_rgba, 0.42, 0.72)

    elif role in ("MALE_SUIT", "DRUMMER", "KEYBOARD", "GUITAR", "MC", "PHOTOGRAPHER"):
        suit_pal = {
            "NAVY": (0.06, 0.085, 0.16, 1.0),
            "CHARCOAL": (0.08, 0.082, 0.09, 1.0),
            "BEIGE": (0.58, 0.52, 0.44, 1.0),
            "BURGUNDY": (0.28, 0.04, 0.06, 1.0),
        }
        if outfit_color in suit_pal:
            if "Wolf3D_Outfit_Top" in meshes:
                _tint_material_copy(meshes["Wolf3D_Outfit_Top"], f"{name}_SuitTop", suit_pal[outfit_color], 0.58, 0.40)
            if "Wolf3D_Outfit_Bottom" in meshes:
                _tint_material_copy(meshes["Wolf3D_Outfit_Bottom"], f"{name}_SuitBot", suit_pal[outfit_color], 0.62, 0.30)

        if role == "GUITAR":
            gtr = _build_stage_guitar_obj(f"{name}_StageGuitar", mats, col)
            gtr.parent = arm
            gtr.location = (0.05, -0.22, 1.08)
            gtr.rotation_euler = (math.radians(-8), math.radians(-58), math.radians(10))
        elif role == "DRUMMER":
            # Wooden drumsticks held in both hands!
            for s_lbl, sx in [("L", 0.20), ("R", -0.20)]:
                bm_st = bmesh.new()
                _bm_add_cyl(bm_st, 0.006, 0.008, 0.36, segs=8, center=(0, 0, 0), rot=(math.radians(78), 0, 0), mat_idx=0)
                st_o = _finalize_bmesh_obj(f"{name}_Drumstick_{s_lbl}", bm_st, [mats["Wood_Warm"]], col, smooth=True)
                st_o.parent = arm
                st_o.location = (sx, -0.34, 1.20)
        elif role == "MC":
            mic = _build_wireless_mic_obj(f"{name}_WirelessMic", mats, col)
            mic.parent = arm
            mic.location = (-0.11, -0.24, 1.32)
            mic.rotation_euler = (math.radians(-26), math.radians(12), 0.0)
        elif role == "PHOTOGRAPHER":
            cam_p = _build_dslr_camera_obj(f"{name}_ProDSLR", mats, col)
            cam_p.parent = arm
            cam_p.location = (0.0, -0.26, 1.48)
            cam_p.rotation_euler = (math.radians(4), 0.0, 0.0)

    elif action == "CARRY_WALK":
        # Crisp white dress shirt + tailored dark charcoal waiter slacks
        if "Wolf3D_Outfit_Top" in meshes:
            _tint_material_copy(meshes["Wolf3D_Outfit_Top"], f"{name}_WaiterShirt", (0.95, 0.95, 0.96, 1.0), 0.55, 0.30)
        if "Wolf3D_Outfit_Bottom" in meshes:
            _tint_material_copy(meshes["Wolf3D_Outfit_Bottom"], f"{name}_WaiterPants", (0.09, 0.095, 0.11, 1.0), 0.65, 0.20)
        tray = _build_serving_tray_obj(f"{name}_ServingTray", mats, col)
        tray.parent = arm
        # Positioned right on Waiter's bent right forearm/palm (-0.24, -0.34, 1.13)!
        tray.location = (-0.24, -0.34, 1.13)

    # ==================== NATURAL RELAXED 72-FRAME HUMAN KEYFRAME ANIMATION ====================
    # Note: In RPM rest pose, LeftArm (+X) & RightArm (-X) are 30° abducted.
    # Applying LeftArm ry = +27° and RightArm ry = -27° brings arms smoothly DOWN alongside the torso!
    frames = [1, 10, 19, 28, 37, 46, 55, 64, 72]
    for f in frames:
        bpy.context.scene.frame_set(f)
        t_norm = (f - 1) / 71.0
        cyc = t_norm * 4.0 * math.pi + phase
        slow = t_norm * 2.0 * math.pi + phase

        if action in ("WALK", "CARRY_WALK"):
            if walk_target:
                walk_wave = 0.5 - 0.5 * math.cos(t_norm * 2.0 * math.pi)
                rx = loc[0] + (walk_target[0] - loc[0]) * walk_wave
                ry = loc[1] + (walk_target[1] - loc[1]) * walk_wave
                arm.location = (rx, ry, loc[2] + 0.015 * abs(math.cos(cyc)))
                turn_add = 180.0 if (t_norm > 0.5) else 0.0
                arm.rotation_euler = (0.0, 0.0, math.radians(yaw_deg + turn_add))
                arm.keyframe_insert(data_path="location", frame=f)
                arm.keyframe_insert(data_path="rotation_euler", frame=f)

            _rot_bone_arm_space(arm, "LeftUpLeg", rx=-22.0 * math.sin(cyc), ry=0, rz=0)
            _rot_bone_arm_space(arm, "RightUpLeg", rx=22.0 * math.sin(cyc), ry=0, rz=0)
            _rot_bone_arm_space(arm, "LeftLeg", rx=8.0 + max(0.0, 30.0 * math.cos(cyc)), ry=0, rz=0)
            _rot_bone_arm_space(arm, "RightLeg", rx=8.0 + max(0.0, -30.0 * math.cos(cyc)), ry=0, rz=0)
            _rot_bone_arm_space(arm, "Spine1", rx=-1.5, ry=1.8 * math.sin(cyc), rz=3.0 * math.cos(cyc))
            _rot_bone_arm_space(arm, "Head", rx=1.8 * math.sin(cyc), ry=0, rz=4.0 * math.sin(slow))

            if action == "CARRY_WALK":
                # Right arm bent cleanly at elbow supporting serving tray; Left arm relaxed down at side!
                _rot_bone_arm_space(arm, "RightArm", rx=-16.0, ry=-26.0, rz=0)
                _rot_bone_arm_space(arm, "RightForeArm", rx=-64.0, ry=0, rz=6.0)
                _rot_bone_arm_space(arm, "LeftArm", rx=14.0 * math.sin(cyc), ry=28.0, rz=0)
                _rot_bone_arm_space(arm, "LeftForeArm", rx=-10.0 - 6.0 * max(0.0, -math.sin(cyc)), ry=0, rz=0)
            else:
                _rot_bone_arm_space(arm, "LeftArm", rx=16.0 * math.sin(cyc), ry=28.0, rz=0)
                _rot_bone_arm_space(arm, "RightArm", rx=-16.0 * math.sin(cyc), ry=-28.0, rz=0)
                _rot_bone_arm_space(arm, "LeftForeArm", rx=-10.0 - 8.0 * max(0.0, -math.sin(cyc)), ry=0, rz=0)
                _rot_bone_arm_space(arm, "RightForeArm", rx=-10.0 - 8.0 * max(0.0, math.sin(cyc)), ry=0, rz=0)

        elif action == "BRIDE_POISED":
            # Graceful bridal posture: both arms lowered along sides, forearms curving softly inward to hold bouquet at waist!
            _rot_bone_arm_space(arm, "LeftUpLeg", rx=-1.0, ry=0, rz=1.5)
            _rot_bone_arm_space(arm, "RightUpLeg", rx=1.0, ry=0, rz=-1.5)
            _rot_bone_arm_space(arm, "LeftLeg", rx=2.0, ry=0, rz=0)
            _rot_bone_arm_space(arm, "RightLeg", rx=2.0, ry=0, rz=0)
            _rot_bone_arm_space(arm, "Spine1", rx=-1.5 + 1.2 * math.sin(slow), ry=0, rz=2.8 * math.cos(slow))
            _rot_bone_arm_space(arm, "Head", rx=2.5 * math.sin(slow), ry=1.5 * math.cos(slow), rz=8.0 * math.sin(slow))
            _rot_bone_arm_space(arm, "LeftArm", rx=-14.0, ry=27.0, rz=-6.0)
            _rot_bone_arm_space(arm, "LeftForeArm", rx=-44.0, ry=0, rz=-28.0)
            _rot_bone_arm_space(arm, "RightArm", rx=-14.0, ry=-27.0, rz=6.0)
            _rot_bone_arm_space(arm, "RightForeArm", rx=-44.0, ry=0, rz=28.0)

        elif action == "GROOM_POISED":
            # Dignified formal Groom stance: arms relaxed naturally downward, subtle polite wave/nod
            _rot_bone_arm_space(arm, "LeftUpLeg", rx=-1.0, ry=0, rz=2.0)
            _rot_bone_arm_space(arm, "RightUpLeg", rx=1.0, ry=0, rz=-2.0)
            _rot_bone_arm_space(arm, "LeftLeg", rx=2.0, ry=0, rz=0)
            _rot_bone_arm_space(arm, "RightLeg", rx=2.0, ry=0, rz=0)
            _rot_bone_arm_space(arm, "Spine1", rx=-1.0 + 1.2 * math.sin(slow), ry=0, rz=2.5 * math.sin(slow))
            _rot_bone_arm_space(arm, "Head", rx=3.0 * math.sin(slow), ry=0, rz=-7.0 * math.cos(slow))
            # Left arm relaxed neatly down at side; Right arm gently curved in front of tailored suit waist
            _rot_bone_arm_space(arm, "LeftArm", rx=-4.0, ry=29.0, rz=0)
            _rot_bone_arm_space(arm, "LeftForeArm", rx=-14.0, ry=0, rz=-6.0)
            _rot_bone_arm_space(arm, "RightArm", rx=-12.0 - 4.0 * math.sin(slow), ry=-28.0, rz=4.0)
            _rot_bone_arm_space(arm, "RightForeArm", rx=-38.0 - 8.0 * math.sin(slow), ry=0, rz=22.0)

        elif action == "RECEPTION_GREET":
            # Polite Vietnamese receptionist: left arm relaxed at side, right hand gently welcoming guests
            _rot_bone_arm_space(arm, "Spine1", rx=-3.0 - 3.5 * max(0.0, math.sin(slow)), ry=0, rz=3.0 * math.cos(slow))
            _rot_bone_arm_space(arm, "Head", rx=4.5 * math.sin(slow), ry=0, rz=9.0 * math.cos(slow))
            _rot_bone_arm_space(arm, "LeftArm", rx=-8.0, ry=29.0, rz=0)
            _rot_bone_arm_space(arm, "LeftForeArm", rx=-22.0, ry=0, rz=-16.0)
            _rot_bone_arm_space(arm, "RightArm", rx=-18.0 - 10.0 * max(0.0, math.sin(slow)), ry=-26.0, rz=0)
            _rot_bone_arm_space(arm, "RightForeArm", rx=-36.0 - 12.0 * max(0.0, math.sin(slow)), ry=0, rz=12.0)

        elif action == "TALK_SEATED":
            # Relaxed seated guest: knees bent cleanly 88°, arms tucked naturally in front of torso/lap
            _rot_bone_arm_space(arm, "LeftUpLeg", rx=-86.0, ry=0, rz=4.0)
            _rot_bone_arm_space(arm, "RightUpLeg", rx=-86.0, ry=0, rz=-4.0)
            _rot_bone_arm_space(arm, "LeftLeg", rx=86.0, ry=0, rz=0)
            _rot_bone_arm_space(arm, "RightLeg", rx=86.0, ry=0, rz=0)
            _rot_bone_arm_space(arm, "Spine1", rx=-2.5 + 1.5 * math.sin(slow), ry=0, rz=3.5 * math.cos(slow))
            _rot_bone_arm_space(arm, "Head", rx=3.5 * math.sin(cyc), ry=1.5 * math.cos(slow), rz=9.0 * math.sin(slow))
            _rot_bone_arm_space(arm, "LeftArm", rx=-10.0, ry=29.0, rz=-4.0)
            _rot_bone_arm_space(arm, "LeftForeArm", rx=-38.0, ry=0, rz=-22.0)
            _rot_bone_arm_space(arm, "RightArm", rx=-12.0 - 5.0 * max(0.0, math.sin(slow)), ry=-29.0, rz=4.0)
            _rot_bone_arm_space(arm, "RightForeArm", rx=-40.0 - 8.0 * max(0.0, math.sin(slow)), ry=0, rz=22.0)

        elif action == "BAND_PLAY":
            if is_seated:
                _rot_bone_arm_space(arm, "LeftUpLeg", rx=-82.0, ry=0, rz=12.0)
                _rot_bone_arm_space(arm, "RightUpLeg", rx=-82.0, ry=0, rz=-12.0)
                _rot_bone_arm_space(arm, "LeftLeg", rx=82.0, ry=0, rz=0)
                _rot_bone_arm_space(arm, "RightLeg", rx=82.0, ry=0, rz=0)
            _rot_bone_arm_space(arm, "Spine1", rx=-3.0 * math.sin(cyc), ry=2.0 * math.cos(slow), rz=0)
            _rot_bone_arm_space(arm, "Head", rx=5.5 * math.sin(cyc), ry=0, rz=6.0 * math.cos(slow))
            if role == "GUITAR":
                _rot_bone_arm_space(arm, "LeftArm", rx=-22.0, ry=24.0, rz=-8.0)
                _rot_bone_arm_space(arm, "LeftForeArm", rx=-54.0, ry=0, rz=-22.0)
                _rot_bone_arm_space(arm, "RightArm", rx=-16.0, ry=-26.0, rz=6.0)
                _rot_bone_arm_space(arm, "RightForeArm", rx=-52.0 - 14.0 * math.sin(cyc), ry=0, rz=24.0)
            else:
                _rot_bone_arm_space(arm, "LeftArm", rx=-24.0 - 6.0 * math.sin(cyc), ry=26.0, rz=0)
                _rot_bone_arm_space(arm, "LeftForeArm", rx=-46.0 - 10.0 * math.cos(cyc), ry=0, rz=-8.0)
                _rot_bone_arm_space(arm, "RightArm", rx=-24.0 + 6.0 * math.sin(cyc), ry=-26.0, rz=0)
                _rot_bone_arm_space(arm, "RightForeArm", rx=-46.0 + 10.0 * math.cos(cyc), ry=0, rz=8.0)

        elif action == "MC_HOST":
            # Charismatic Wedding MC: Right hand holds wireless mic near chest/chin; Left hand gestures warmly toward Bride & Groom!
            _rot_bone_arm_space(arm, "Spine1", rx=-2.0 + 1.5 * math.sin(slow), ry=0, rz=4.5 * math.sin(slow))
            _rot_bone_arm_space(arm, "Head", rx=3.0 * math.sin(cyc), ry=0, rz=10.0 * math.cos(slow))
            _rot_bone_arm_space(arm, "RightArm", rx=-26.0, ry=-24.0, rz=8.0)
            _rot_bone_arm_space(arm, "RightForeArm", rx=-78.0, ry=0, rz=24.0)
            _rot_bone_arm_space(arm, "LeftArm", rx=-16.0 - 8.0 * max(0.0, math.sin(slow)), ry=24.0, rz=-4.0)
            _rot_bone_arm_space(arm, "LeftForeArm", rx=-34.0 - 14.0 * max(0.0, math.sin(slow)), ry=0, rz=-14.0)

        elif action == "PHOTO_SHOOT":
            # Pro Wedding Photographer holding DSLR up to eye taking portraits at Foyer Photobooth!
            _rot_bone_arm_space(arm, "LeftUpLeg", rx=-8.0, ry=0, rz=3.0)
            _rot_bone_arm_space(arm, "RightUpLeg", rx=4.0, ry=0, rz=-3.0)
            _rot_bone_arm_space(arm, "LeftLeg", rx=12.0, ry=0, rz=0)
            _rot_bone_arm_space(arm, "RightLeg", rx=6.0, ry=0, rz=0)
            _rot_bone_arm_space(arm, "Spine1", rx=-6.0 + 1.5 * math.sin(slow), ry=0, rz=3.0 * math.sin(slow))
            _rot_bone_arm_space(arm, "Head", rx=4.0, ry=0, rz=2.0 * math.cos(slow))
            _rot_bone_arm_space(arm, "LeftArm", rx=-44.0, ry=20.0, rz=-10.0)
            _rot_bone_arm_space(arm, "LeftForeArm", rx=-76.0, ry=0, rz=-30.0)
            _rot_bone_arm_space(arm, "RightArm", rx=-44.0, ry=-20.0, rz=10.0)
            _rot_bone_arm_space(arm, "RightForeArm", rx=-76.0, ry=0, rz=30.0)

        else:  # TALK_RELAXED — Natural standing guest (arms DOWN at sides, subtle one-hand conversational gesture!)
            _rot_bone_arm_space(arm, "LeftUpLeg", rx=-1.5 * math.sin(slow), ry=0, rz=2.0)
            _rot_bone_arm_space(arm, "RightUpLeg", rx=1.5 * math.sin(slow), ry=0, rz=-2.0)
            _rot_bone_arm_space(arm, "LeftLeg", rx=3.0, ry=0, rz=0)
            _rot_bone_arm_space(arm, "RightLeg", rx=3.0, ry=0, rz=0)
            _rot_bone_arm_space(arm, "Spine1", rx=-1.5 * math.sin(slow), ry=1.5 * math.cos(slow), rz=4.0 * math.sin(slow))
            _rot_bone_arm_space(arm, "Head", rx=4.0 * math.sin(cyc), ry=2.0 * math.cos(slow), rz=11.0 * math.cos(slow))
            # Left arm hangs naturally relaxed along hip; Right arm gently moves near waist while speaking!
            _rot_bone_arm_space(arm, "LeftArm", rx=-4.0 - 3.0 * math.sin(slow), ry=29.0, rz=0)
            _rot_bone_arm_space(arm, "LeftForeArm", rx=-12.0, ry=0, rz=-5.0)
            _rot_bone_arm_space(arm, "RightArm", rx=-12.0 - 8.0 * max(0.0, math.sin(slow)), ry=-27.0, rz=0)
            _rot_bone_arm_space(arm, "RightForeArm", rx=-32.0 - 16.0 * max(0.0, math.sin(slow)), ry=0, rz=14.0)

        for bname in ("LeftUpLeg", "RightUpLeg", "LeftLeg", "RightLeg", "Spine1", "Head", "LeftArm", "LeftForeArm", "RightArm", "RightForeArm"):
            pb = arm.pose.bones.get(bname)
            if pb:
                pb.keyframe_insert(data_path="rotation_quaternion", frame=f)

    return arm
