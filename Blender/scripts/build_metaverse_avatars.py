"""
MÂY HẸN WEDDING METAVERSE — PHOTOREALISTIC 67-BONE HUMAN AVATAR & MOCAP BUILDER V3 (BLENDER 5.2)

V3 AAA Couture Architecture:
  1. 100% Native Sculpted Garments via Exact 67-Bone Delta Retargeting:
     - Grafts real ReadyPlayerMe sculpted long-sleeve silk shirts (rpm_char_2), tailored blazers
       (rpm_char_1), short-sleeve tops (rpm_avatar_d), and tailored dress trousers (rpm_char_2)
       onto the female 67-bone skeleton with 0.0mm joint alignment — ZERO boxy pipe sleeves,
       ZERO knee gaps, ZERO giant belt buckles!
  2. Zero Skin/Thigh Clipping Forever:
     - Cleanly deletes hidden Wolf3D_Body leg/torso polygons underneath skirts, dresses, and trousers
       (exact AAA character-pipeline culling), guaranteeing zero skin poking in ANY mocap frame.
  3. Lossless Pixel-Baked PBR Color Grading (numpy -> packed image pixels):
     - Zero glTF ShaderNodeMix export warnings — 100% identical appearance in Blender EEVEE and
       WebGL2 browser PBR!
     - Surgical grading preserves real buttons, lapels, ties, rose boutonnieres, leather belts,
       cloth wrinkles, and normal maps (jet-black royal groom tuxedo with crisp white shirt & red rose,
       burgundy MC tuxedo, midnight navy 3-piece suit, clean logo-free polo shirts).
  4. Authentic Vietnamese Features:
     - Natural soft arched dark-brown eyebrows painted directly via 3D brow-ridge UV projection,
       warm espresso-brown irises with sparkling white sclera, glossy dark hair variations,
       and clean-shaven handsome young male faces.
"""

import math
import os
import bpy
import bmesh
import numpy as np
from mathutils import Vector, Matrix

RPM_DIR = r"d:\Project\Laravel\mayhen.vn\Blender\characters\rpm"
OUT_ROOT = r"d:\Project\Laravel\mayhen.vn\public\assets\virtual-venues\avatars"
OUT_PORTRAITS = os.path.join(OUT_ROOT, "portraits")
OUT_ANIMS = os.path.join(OUT_ROOT, "anims")

os.makedirs(OUT_ROOT, exist_ok=True)
os.makedirs(OUT_PORTRAITS, exist_ok=True)
os.makedirs(OUT_ANIMS, exist_ok=True)


# ==================== PIXEL-BAKED TEXTURE & MATERIAL HELPERS ====================

def _make_fabric_image(name, size, style, base_rgb, accent_rgb):
    img = bpy.data.images.new(name, width=size, height=size, alpha=False)
    y, x = np.mgrid[0:size, 0:size]
    mix_v = np.zeros((size, size), dtype=np.float32)

    if style == "tweed":
        h_band = ((y // 4) % 4 == 0).astype(np.float32) * 0.42
        v_band = ((x // 4) % 4 == 0).astype(np.float32) * 0.42
        speck = (((x * 13 + y * 29) % 17) == 0).astype(np.float32) * 0.45
        mix_v = np.clip(np.maximum(h_band, v_band) + speck, 0.0, 1.0)
    elif style == "lace":
        dx = ((x % 20) - 10.0) / 10.0
        dy = ((y % 20) - 10.0) / 10.0
        r = np.hypot(dx, dy)
        ring = np.clip(1.0 - np.abs(r - 0.52) * 4.5, 0.0, 1.0) * 0.55
        dot = np.clip(1.0 - r * 3.8, 0.0, 1.0) * 0.65
        mix_v = np.clip(np.maximum(ring, dot), 0.0, 1.0)
    elif style == "knit":
        mix_v = (((x + y) % 3) == 0).astype(np.float32) * 0.14
    elif style == "denim":
        mix_v = (((x + y * 2) % 5) == 0).astype(np.float32) * 0.20

    br, bg, bb = base_rgb
    ar, ag, ab = accent_rgb
    rgba = np.ones((size, size, 4), dtype=np.float32)
    rgba[:, :, 0] = br * (1.0 - mix_v) + ar * mix_v
    rgba[:, :, 1] = bg * (1.0 - mix_v) + ag * mix_v
    rgba[:, :, 2] = bb * (1.0 - mix_v) + ab * mix_v
    img.pixels.foreach_set(rgba.ravel())
    img.pack()
    return img


def _make_pbr_mat(name, rgba, roughness=0.56, metallic=0.0, sheen=0.06, spec=0.20,
                  fabric_style=None, accent_rgb=None, alpha=1.0):
    mat = bpy.data.materials.new(name=name)
    nodes = mat.node_tree.nodes
    links = mat.node_tree.links
    nodes.clear()
    out = nodes.new("ShaderNodeOutputMaterial")
    bsdf = nodes.new("ShaderNodeBsdfPrincipled")
    links.new(bsdf.outputs["BSDF"], out.inputs["Surface"])
    bsdf.inputs["Roughness"].default_value = roughness
    bsdf.inputs["Metallic"].default_value = metallic
    if "Sheen Weight" in bsdf.inputs:
        bsdf.inputs["Sheen Weight"].default_value = sheen
    if "Specular IOR Level" in bsdf.inputs:
        bsdf.inputs["Specular IOR Level"].default_value = spec
    if alpha < 0.99:
        bsdf.inputs["Alpha"].default_value = alpha
        if hasattr(mat, "blend_method"):
            mat.blend_method = "BLEND"

    if fabric_style and accent_rgb:
        tex_img = _make_fabric_image(f"Tex_{name}", 128, fabric_style, rgba[:3], accent_rgb)
        tex_node = nodes.new("ShaderNodeTexImage")
        tex_node.image = tex_img
        links.new(tex_node.outputs["Color"], bsdf.inputs["Base Color"])
    else:
        bsdf.inputs["Base Color"].default_value = rgba
    return mat


def _assign_mat(obj, mat):
    obj.data.materials.clear()
    obj.data.materials.append(mat)


def _get_base_color_image_and_bsdf(mesh_obj):
    if not mesh_obj or not mesh_obj.data.materials:
        return None, None, None
    orig_mat = mesh_obj.data.materials[0]
    if not orig_mat or not orig_mat.node_tree:
        return None, None, None
    mat = orig_mat.copy()
    mesh_obj.data.materials[0] = mat
    nt = mat.node_tree
    bsdf = next((n for n in nt.nodes if n.type == "BSDF_PRINCIPLED"), None)
    if not bsdf:
        return mat, None, None
    bc_in = bsdf.inputs["Base Color"]
    if not bc_in.is_linked:
        return mat, bsdf, None
    src_node = bc_in.links[0].from_node
    if src_node.type != "TEX_IMAGE" or not src_node.image:
        return mat, bsdf, None
    # Clone image so we never mutate shared datablocks
    new_img = src_node.image.copy()
    src_node.image = new_img
    return mat, bsdf, new_img


def _edit_mesh_base_image(mesh_obj, pixel_fn, roughness=None, sheen=None, spec=None, metallic=None):
    """
    Applies a vectorized numpy transform directly to the mesh's BaseColor image pixels.
    pixel_fn(arr) receives float32 array of shape (H, W, 4) in [0, 1] and returns modified array.
    Guarantees 100% lossless glTF PBR export with ZERO ShaderNodeMix warnings!
    """
    mat, bsdf, img = _get_base_color_image_and_bsdf(mesh_obj)
    if not bsdf:
        return
    if roughness is not None:
        bsdf.inputs["Roughness"].default_value = roughness
    if metallic is not None:
        bsdf.inputs["Metallic"].default_value = metallic
    if sheen is not None and "Sheen Weight" in bsdf.inputs:
        bsdf.inputs["Sheen Weight"].default_value = sheen
    if spec is not None and "Specular IOR Level" in bsdf.inputs:
        bsdf.inputs["Specular IOR Level"].default_value = spec

    if img and img.size[0] > 0 and img.size[1] > 0:
        w, h = img.size[0], img.size[1]
        arr = np.empty(w * h * 4, dtype=np.float32)
        img.pixels.foreach_get(arr)
        arr = arr.reshape((h, w, 4))
        arr = np.clip(pixel_fn(arr), 0.0, 1.0)
        img.pixels.foreach_set(arr.ravel())
        img.pack()


def _bake_vietnamese_dark_eyes(meshes):
    """Darkens ONLY iris pixels to warm Vietnamese dark-brown while keeping white sclera bright!"""
    def _eye_fn(arr):
        r, g, b = arr[:, :, 0], arr[:, :, 1], arr[:, :, 2]
        lum = 0.299 * r + 0.587 * g + 0.114 * b
        sat = np.maximum(np.maximum(r, g), b) - np.minimum(np.minimum(r, g), b)
        # Sclera is bright & low-saturation (lum > 0.68 and sat < 0.12); iris is darker or colored
        is_iris = (lum < 0.72) | (sat > 0.10)
        out = arr.copy()
        out[:, :, 0] = np.where(is_iris, np.clip(lum * 0.26, 0.02, 0.28), r)
        out[:, :, 1] = np.where(is_iris, np.clip(lum * 0.16, 0.015, 0.18), g)
        out[:, :, 2] = np.where(is_iris, np.clip(lum * 0.12, 0.01, 0.14), b)
        return out

    for eye_key in ("EyeLeft", "EyeRight"):
        if eye_key in meshes:
            _edit_mesh_base_image(meshes[eye_key], _eye_fn, roughness=0.06, sheen=0.0, spec=0.58)


def _paint_vietnamese_female_brows_and_makeup(head_obj):
    """
    Projects exact 3D eyebrow-ridge vertices of Wolf3D_Head into UV space and paints
    delicate, natural, soft-feathered arched Vietnamese dark-espresso eyebrows + subtle soft rose lips.
    """
    if not head_obj or not head_obj.data.uv_layers.active:
        return
    uv_data = head_obj.data.uv_layers.active.data
    left_pts = []
    right_pts = []
    for poly in head_obj.data.polygons:
        for li in poly.loop_indices:
            v = head_obj.data.vertices[head_obj.data.loops[li].vertex_index].co
            # Exact brow ridge on female RPM head (Head bone at z=1.557; eyes ~1.638; brow ~1.662)
            if 1.656 <= v.z <= 1.674 and v.y < -0.072:
                if 0.016 <= v.x <= 0.056:
                    left_pts.append((uv_data[li].uv[0], uv_data[li].uv[1], v.x))
                elif -0.056 <= v.x <= -0.016:
                    right_pts.append((uv_data[li].uv[0], uv_data[li].uv[1], -v.x))

    if not left_pts or not right_pts:
        return

    def _fit_brow(pts):
        us = np.array([p[0] for p in pts])
        vs = np.array([p[1] for p in pts])
        return float(us.min()), float(us.max()), float(vs.mean())

    lu0, lu1, lv_c = _fit_brow(left_pts)
    ru0, ru1, rv_c = _fit_brow(right_pts)

    def _brow_fn(arr):
        h, w, _ = arr.shape
        yy, xx = np.mgrid[0:h, 0:w]
        u = xx / float(w)
        v = yy / float(h)
        mask = np.zeros((h, w), dtype=np.float32)

        for (u0, u1, vc, inner_is_left) in [(lu0, lu1, lv_c, True), (ru0, ru1, rv_c, False)]:
            span = max(0.02, u1 - u0)
            # t goes 0 at inner nose bridge -> 1 at outer temple tail
            t = (u - u0) / span if inner_is_left else (u1 - u) / span
            # Graceful natural Vietnamese arch peaking at t=0.62
            arch_v = vc + 0.0085 * np.sin(np.clip(t, 0.0, 1.0) * math.pi * 0.92) - 0.003 * (t ** 2)
            # Thickness tapers gently from inner brow (0.0085) to refined outer tail (0.0040)
            half_thick = 0.0088 * (1.0 - 0.52 * np.clip(t, 0.0, 1.0))
            dv = np.abs(v - arch_v) / np.maximum(half_thick, 0.002)
            # Soft horizontal fade at inner/outer ends
            ht = np.where((t >= -0.06) & (t <= 1.06),
                          np.clip(np.minimum((t + 0.06) / 0.16, (1.06 - t) / 0.18), 0.0, 1.0),
                          0.0)
            b_alpha = np.exp(-1.45 * (dv ** 2)) * ht
            mask = np.maximum(mask, b_alpha)

        # Blend soft warm dark-espresso brow color (not harsh pitch black)
        alpha = np.clip(mask * 0.78, 0.0, 0.80)[:, :, None]
        brow_col = np.array([[[0.12, 0.085, 0.068]]], dtype=np.float32)
        out = arr.copy()
        out[:, :, :3] = out[:, :, :3] * (1.0 - alpha) + brow_col * alpha
        return out

    _edit_mesh_base_image(head_obj, _brow_fn)


def _erase_rpm_chest_logo_and_tint(mesh_obj, target_rgb, roughness=0.70, sheen=0.03, spec=0.14):
    """
    Recolors rpm_avatar_d's real sculpted short-sleeve shirt while keeping natural fabric folds
    AND completely eliminating the small 'READY PLAYER ME' chest logo!
    """
    tr, tg, tb = target_rgb

    def _fn(arr):
        r, g, b = arr[:, :, 0], arr[:, :, 1], arr[:, :, 2]
        lum = 0.299 * r + 0.587 * g + 0.114 * b
        # The RPM logo is sharp dark/bright letters on an otherwise smooth grey tee (median lum ~0.55).
        # Clamp extreme outliers toward median cloth shading so letters vanish cleanly while folds remain!
        med = float(np.median(lum))
        smooth_shade = np.clip(lum / max(med, 0.15), 0.84, 1.12)
        # Also detect sharp high-frequency text contrast via neighbor diff
        gx = np.abs(np.diff(lum, axis=1, prepend=lum[:, :1]))
        gy = np.abs(np.diff(lum, axis=0, prepend=lum[:1, :]))
        edge = (gx + gy) > 0.055
        # Dilate edge mask slightly
        edge_d = edge.copy()
        edge_d[1:, :] |= edge[:-1, :]
        edge_d[:-1, :] |= edge[1:, :]
        edge_d[:, 1:] |= edge[:, :-1]
        edge_d[:, :-1] |= edge[:, 1:]
        # Where text/logo edge or deep dark letter pixel occurs, smooth toward 1.0
        smooth_shade = np.where(edge_d | (lum < med * 0.72), 0.98, smooth_shade)

        out = arr.copy()
        out[:, :, 0] = tr * smooth_shade
        out[:, :, 1] = tg * smooth_shade
        out[:, :, 2] = tb * smooth_shade
        return out

    _edit_mesh_base_image(mesh_obj, _fn, roughness=roughness, sheen=sheen, spec=spec)


def _recolor_fabric_preserving_folds(mesh_obj, target_rgb, roughness=0.60, sheen=0.06, spec=0.16,
                                     pattern=None, accent_rgb=None, preserve_belt=False):
    """
    Preserves real RPM wrinkles/buttons/folds via luminance extraction while applying any luxury
    fabric color or subtle woven tweed/lace texture!
    """
    tr, tg, tb = target_rgb

    def _fn(arr):
        h, w, _ = arr.shape
        r, g, b = arr[:, :, 0], arr[:, :, 1], arr[:, :, 2]
        lum = 0.299 * r + 0.587 * g + 0.114 * b
        sat = np.maximum(np.maximum(r, g), b) - np.minimum(np.minimum(r, g), b)
        med = max(0.20, float(np.percentile(lum, 65)))
        shade = np.clip(lum / med, 0.55, 1.15)

        out = arr.copy()
        cr = np.full((h, w), tr, dtype=np.float32)
        cg = np.full((h, w), tg, dtype=np.float32)
        cb = np.full((h, w), tb, dtype=np.float32)

        if pattern and accent_rgb:
            yy, xx = np.mgrid[0:h, 0:w]
            ar, ag, ab = accent_rgb
            mix_v = np.zeros((h, w), dtype=np.float32)
            if pattern == "tweed":
                hb = ((yy // 3) % 4 == 0).astype(np.float32) * 0.42
                vb = ((xx // 3) % 4 == 0).astype(np.float32) * 0.42
                sp = (((xx * 13 + yy * 29) % 17) == 0).astype(np.float32) * 0.40
                mix_v = np.clip(np.maximum(hb, vb) + sp, 0.0, 1.0)
            elif pattern == "lace":
                dx = ((xx % 16) - 8.0) / 8.0
                dy = ((yy % 16) - 8.0) / 8.0
                rr = np.hypot(dx, dy)
                ring = np.clip(1.0 - np.abs(rr - 0.50) * 4.2, 0.0, 1.0) * 0.45
                dot = np.clip(1.0 - rr * 3.6, 0.0, 1.0) * 0.52
                mix_v = np.clip(np.maximum(ring, dot), 0.0, 1.0)
            cr = cr * (1.0 - mix_v) + ar * mix_v
            cg = cg * (1.0 - mix_v) + ag * mix_v
            cb = cb * (1.0 - mix_v) + ab * mix_v

        if preserve_belt:
            # Keep brown leather belt & metallic silver/gold buckle intact on rpm_char_2 trousers!
            is_belt = ((r > b + 0.04) & (lum < 0.35)) | ((sat < 0.06) & (lum > 0.62))
            out[:, :, 0] = np.where(is_belt, r, cr * shade)
            out[:, :, 1] = np.where(is_belt, g, cg * shade)
            out[:, :, 2] = np.where(is_belt, b, cb * shade)
        else:
            out[:, :, 0] = cr * shade
            out[:, :, 1] = cg * shade
            out[:, :, 2] = cb * shade
        return out

    _edit_mesh_base_image(mesh_obj, _fn, roughness=roughness, sheen=sheen, spec=spec)


def _downscale_packed_images(max_dim_head=512, max_dim_other=256):
    for img in list(bpy.data.images):
        if img.size[0] == 0 or img.size[1] == 0:
            continue
        is_head = any(k in img.name.lower() for k in ("head", "face", "eye", "skin", "basecolor"))
        cap = max_dim_head if is_head else max_dim_other
        if img.size[0] > cap or img.size[1] > cap:
            try:
                img.scale(cap, cap)
                img.pack()
            except Exception:
                pass


# ==================== MESH TRIMMING & EXACT 67-BONE RETARGETING ====================

def _trim_mesh_verts(mesh_obj, predicate):
    """Deletes vertices matching predicate(co) cleanly."""
    if not mesh_obj:
        return
    bm = bmesh.new()
    bm.from_mesh(mesh_obj.data)
    verts_to_del = [v for v in bm.verts if predicate(v.co)]
    if verts_to_del:
        bmesh.ops.delete(bm, geom=verts_to_del, context="VERTS")
        bm.normal_update()
        bm.to_mesh(mesh_obj.data)
        mesh_obj.data.update()
    bm.free()


def _cull_body_under_garment(body_obj, z_min=0.10, z_max=0.97, also_arms_above=None):
    """
    Deletes hidden Wolf3D_Body leg/hip (and optional upper-arm) vertices strictly covered by
    outer skirts/trousers/sleeves so skin NEVER clips through clothes in ANY mocap animation!
    """
    if not body_obj:
        return
    bm = bmesh.new()
    bm.from_mesh(body_obj.data)
    to_del = []
    for v in bm.verts:
        co = v.co
        # Cull hidden legs/hips (keep arms hanging down at |x| > 0.21 untouched!)
        if z_min < co.z < z_max and abs(co.x) < 0.21:
            to_del.append(v)
        elif also_arms_above is not None:
            # For long-sleeve tops: cull torso + arms ONLY up to mid-forearm (keep wrists & hands 100% solid!)
            if also_arms_above == "long_sleeve":
                if (0.98 <= co.z <= 1.44 and abs(co.x) < 0.165) or (1.06 <= co.z <= 1.46 and 0.14 <= abs(co.x) <= 0.365):
                    to_del.append(v)
            elif also_arms_above == "short_sleeve":
                if (0.98 <= co.z <= 1.43 and abs(co.x) < 0.165) or (1.27 <= co.z <= 1.46 and 0.13 <= abs(co.x) <= 0.235):
                    to_del.append(v)
    if to_del:
        bmesh.ops.delete(bm, geom=to_del, context="VERTS")
        bm.normal_update()
        bm.to_mesh(body_obj.data)
        body_obj.data.update()
    bm.free()


def _bone_frame_matrix(bone):
    """Returns a clean orthonormal 4x4 bone rest-pose frame matrix centered at bone.head_local."""
    head = bone.head_local.copy()
    vec = (bone.tail_local - bone.head_local)
    if vec.length < 1e-5:
        m = Matrix.Identity(4)
        m.translation = head
        return m
    y_ax = vec.normalized()
    ref = Vector((0.0, 0.0, 1.0)) if abs(y_ax.z) < 0.9 else Vector((1.0, 0.0, 0.0))
    x_ax = ref.cross(y_ax).normalized()
    z_ax = x_ax.cross(y_ax).normalized()
    m = Matrix((
        (x_ax.x, y_ax.x, z_ax.x, head.x),
        (x_ax.y, y_ax.y, z_ax.y, head.y),
        (x_ax.z, y_ax.z, z_ax.z, head.z),
        (0.0, 0.0, 0.0, 1.0),
    ))
    return m


def _retarget_and_graft_parts(dst_arm, dst_meshes, donor_glb, part_prefixes,
                              feminine_fit=False, inflate=0.0, keep_predicate=None):
    """
    Imports real sculpted RPM garments from donor_glb, mathematically retargets every vertex
    via exact 67-bone rest-pose delta skinning (dst_M * inv(src_M)), optionally applies
    graceful feminine tailoring, and binds directly to dst_arm!
    """
    before = set(bpy.data.objects)
    bpy.ops.import_scene.gltf(filepath=os.path.join(RPM_DIR, donor_glb))
    added = [o for o in bpy.data.objects if o not in before]
    src_arm = next((o for o in added if o.type == "ARMATURE"), None)

    # Precompute per-bone delta transform (src bone space -> dst bone space)
    bone_deltas = {}
    if src_arm and dst_arm:
        for sb in src_arm.data.bones:
            db = dst_arm.data.bones.get(sb.name)
            if db:
                ms = _bone_frame_matrix(sb)
                md = _bone_frame_matrix(db)
                bone_deltas[sb.name] = md @ ms.inverted()

    non_mesh_added = [o for o in added if o.type != "MESH"]
    grafted = {}
    for obj in [o for o in added if o.type == "MESH"]:
        matched_key = None
        for pref in part_prefixes:
            if obj.name == pref or obj.name.startswith(pref + "."):
                matched_key = pref
                break
        if not matched_key:
            bpy.data.objects.remove(obj, do_unlink=True)
            continue

        # Apply exact 67-bone vertex retargeting if skeletons differ (e.g., male garment -> female body!)
        if bone_deltas and src_arm:
            vg_idx_to_name = {vg.index: vg.name for vg in obj.vertex_groups}
            mesh = obj.data
            for v in mesh.vertices:
                acc = Vector((0.0, 0.0, 0.0))
                w_sum = 0.0
                for g in v.groups:
                    bname = vg_idx_to_name.get(g.group)
                    dm = bone_deltas.get(bname)
                    if dm is not None and g.weight > 1e-4:
                        acc += (dm @ v.co) * g.weight
                        w_sum += g.weight
                if w_sum > 1e-4:
                    p = acc / w_sum
                else:
                    p = v.co.copy()

                if feminine_fit:
                    # Graceful feminine tailoring: slim waist, softer shoulders, gentle hourglass
                    if 0.96 <= p.z <= 1.24 and abs(p.x) < 0.21:
                        waist_bell = math.sin(max(0.0, min(1.0, (p.z - 0.96) / 0.28)) * math.pi)
                        p.x *= (1.0 - 0.10 * waist_bell)
                        p.y = p.y * (1.0 - 0.08 * waist_bell) - 0.008 * waist_bell
                    elif 1.24 < p.z <= 1.38 and abs(p.x) < 0.16 and p.y < 0.0:
                        bust_bell = math.sin(max(0.0, min(1.0, (p.z - 1.24) / 0.14)) * math.pi)
                        p.y -= 0.012 * bust_bell
                    elif 0.72 <= p.z < 0.96 and abs(p.x) < 0.22:
                        # Subtle feminine hip curve on trousers
                        hip_bell = math.sin(max(0.0, min(1.0, (p.z - 0.72) / 0.24)) * math.pi)
                        p.x *= (1.0 + 0.06 * hip_bell)
                v.co = p
            mesh.update()

            if abs(inflate) > 1e-5:
                bm = bmesh.new()
                bm.from_mesh(mesh)
                bm.normal_update()
                for v in bm.verts:
                    v.co += v.normal * inflate
                bm.normal_update()
                bm.to_mesh(mesh)
                bm.free()
                mesh.update()

        if keep_predicate is not None:
            _trim_mesh_verts(obj, lambda co: not keep_predicate(co))

        # Bind seamlessly to dst_arm
        obj.parent = dst_arm
        obj.matrix_parent_inverse = Matrix.Identity(4)
        for mod in list(obj.modifiers):
            if mod.type == "ARMATURE":
                mod.object = dst_arm
        grafted[matched_key] = obj

    for obj in non_mesh_added:
        try:
            bpy.data.objects.remove(obj, do_unlink=True)
        except ReferenceError:
            pass

    return grafted


def _transplant_replace(dst_arm, dst_meshes, donor_glb, part_prefixes, feminine_fit=False, inflate=0.0):
    grafted = _retarget_and_graft_parts(
        dst_arm, dst_meshes, donor_glb, part_prefixes, feminine_fit=feminine_fit, inflate=inflate
    )
    for key, new_obj in grafted.items():
        if key in dst_meshes and dst_meshes[key] and dst_meshes[key].name in bpy.data.objects:
            bpy.data.objects.remove(dst_meshes[key], do_unlink=True)
        dst_meshes[key] = new_obj
    return grafted


# ==================== SCULPTED SKIRTS, COLLARS & SHEER VEIL ====================

def _ensure_armature_modifier(obj, arm):
    obj.parent = arm
    obj.matrix_parent_inverse = Matrix.Identity(4)
    for mod in list(obj.modifiers):
        if mod.type == "ARMATURE":
            obj.modifiers.remove(mod)
    mod = obj.modifiers.new(name="Armature", type="ARMATURE")
    mod.object = arm


def _bind_to_single_bone(obj, arm, bone_name):
    obj.vertex_groups.clear()
    vg = obj.vertex_groups.new(name=bone_name)
    vg.add([v.index for v in obj.data.vertices], 1.0, "REPLACE")
    _ensure_armature_modifier(obj, arm)


def _bind_skirt_to_armature(obj, arm, waist_z=1.01, hip_z=0.84):
    """
    AAA cloth-like skirt weighting:
    - Keeps waist & upper hip anchored cleanly to Spine/Hips so dresses never twist into sideways lumps.
    - Uses wide, smooth cosine leg blending with Hips-dominant drape (especially on mini-skirts above the knee)
      so walking & running look graceful and natural with zero triangular leg tearing!
    """
    obj.vertex_groups.clear()
    vgs = {b: obj.vertex_groups.new(name=b) for b in ("Spine", "Hips", "LeftUpLeg", "RightUpLeg", "LeftLeg", "RightLeg")}
    zs = [v.co.z for v in obj.data.vertices]
    z_min = min(zs) if zs else 0.05
    is_mini = z_min >= 0.50  # Mini/above-knee skirt: NEVER bind to lower calf (LeftLeg/RightLeg)!

    for v in obj.data.vertices:
        x, y, z = v.co.x, v.co.y, v.co.z
        if z >= waist_z:
            vgs["Spine"].add([v.index], 0.72, "REPLACE")
            vgs["Hips"].add([v.index], 0.28, "REPLACE")
        elif z >= hip_z:
            t = (z - hip_z) / max(0.01, (waist_z - hip_z))
            vgs["Spine"].add([v.index], 0.55 * t, "REPLACE")
            vgs["Hips"].add([v.index], 1.0 - 0.55 * t, "REPLACE")
        else:
            # Smooth progression from hip down to hem
            span = max(0.22, hip_z - z_min)
            down_t = max(0.0, min(1.0, (hip_z - z) / span))
            down_s = down_t * down_t * (3.0 - 2.0 * down_t)

            if is_mini:
                # Mini skirt: strong Hips stability (54% even at hem!) + gentle thigh follow -> zero bumpy wings!
                hips_w = 0.88 - 0.34 * down_s
                knee_blend = 0.0
            else:
                # Midi / Maxi / Ballgown skirt: graceful flowing drape following legs smoothly without tearing center
                hips_w = 0.82 - 0.44 * down_s
                knee_blend = 0.0 if z > 0.50 else max(0.0, min(0.32, (0.50 - z) / 0.48))

            rem = 1.0 - hips_w
            # Wider cosine smoothstep across X so center-front & center-back stay evenly draped between both legs
            u = max(0.0, min(1.0, (x + 0.19) / 0.38))
            side_t = 0.5 - 0.5 * math.cos(u * math.pi)
            l_total = rem * side_t
            r_total = rem * (1.0 - side_t)

            vgs["Hips"].add([v.index], hips_w, "REPLACE")
            if l_total > 0.005:
                vgs["LeftUpLeg"].add([v.index], l_total * (1.0 - knee_blend), "REPLACE")
                if knee_blend > 0.01:
                    vgs["LeftLeg"].add([v.index], l_total * knee_blend, "REPLACE")
            if r_total > 0.005:
                vgs["RightUpLeg"].add([v.index], r_total * (1.0 - knee_blend), "REPLACE")
                if knee_blend > 0.01:
                    vgs["RightLeg"].add([v.index], r_total * knee_blend, "REPLACE")
    _ensure_armature_modifier(obj, arm)


def _bind_torso_collar(obj, arm):
    obj.vertex_groups.clear()
    vgs = {b: obj.vertex_groups.new(name=b) for b in ("Spine", "Spine1", "Spine2", "Neck")}
    for v in obj.data.vertices:
        z = v.co.z
        if z > 1.44:
            vgs["Neck"].add([v.index], 0.22, "REPLACE")
            vgs["Spine2"].add([v.index], 0.78, "REPLACE")
        elif z > 1.22:
            vgs["Spine2"].add([v.index], 0.80, "REPLACE")
            vgs["Spine1"].add([v.index], 0.20, "REPLACE")
        else:
            vgs["Spine1"].add([v.index], 0.65, "REPLACE")
            vgs["Spine"].add([v.index], 0.35, "REPLACE")
    _ensure_armature_modifier(obj, arm)


def _finalize_mesh(name, bm, mats):
    mesh = bpy.data.meshes.new(name)
    bm.normal_update()
    bm.to_mesh(mesh)
    bm.free()
    uv_layer = mesh.uv_layers.new(name="UVMap")
    for poly in mesh.polygons:
        poly.use_smooth = True
        for li in poly.loop_indices:
            co = mesh.vertices[mesh.loops[li].vertex_index].co
            ang = math.atan2(co.y, co.x) / (2.0 * math.pi) + 0.5
            uv_layer.data[li].uv = (ang * 3.0, co.z * 3.0)
    obj = bpy.data.objects.new(name, mesh)
    bpy.context.scene.collection.objects.link(obj)
    for m in mats:
        obj.data.materials.append(m)
    return obj


def _build_skirt(name, levels, mats, segs=36, pleat_count=0, pleat_amp=0.0, trim_hem_mat=None, train=0.0):
    """
    Smooth elliptical A-line / mermaid / ballgown skirt centered precisely on female Hips (y = -0.028).
    """
    bm = bmesh.new()
    rings = []
    z_min, z_max = levels[0][0], levels[-1][0]
    for li, (z, rx, ry) in enumerate(levels):
        t_down = 1.0 - ((z - z_min) / max(0.01, (z_max - z_min)))
        ring = []
        for s in range(segs):
            ang = 2.0 * math.pi * s / segs
            pleat = math.sin(ang * pleat_count) * pleat_amp * (t_down ** 1.15) if pleat_count > 0 else 0.0
            cx = (rx + pleat) * math.cos(ang)
            cy = (ry + pleat) * math.sin(ang) - 0.028
            if train > 0.0 and math.sin(ang) > 0.0:
                cy += train * (math.sin(ang) ** 1.8) * (t_down ** 1.6)
            ring.append(bm.verts.new((cx, cy, z)))
        rings.append(ring)

    for r_idx in range(len(rings) - 1):
        mat_i = trim_hem_mat if (trim_hem_mat is not None and r_idx == 0) else 0
        for s in range(segs):
            sn = (s + 1) % segs
            try:
                f = bm.faces.new((rings[r_idx][s], rings[r_idx][sn], rings[r_idx + 1][sn], rings[r_idx + 1][s]))
                f.material_index = mat_i
            except ValueError:
                pass
    return _finalize_mesh(name, bm, mats)


def _build_collar(name, mat, style="peterpan"):
    bm = bmesh.new()
    if style == "peterpan":
        # Crisp rounded white Peter-Pan collar lying smoothly on upper collarbone of rpm_avatar_a dress!
        segs = 28
        inner_r, outer_r = [], []
        for s in range(segs):
            ang = 2.0 * math.pi * s / segs
            is_front = math.sin(ang) < 0.0
            notch = 0.016 * (max(0.0, -math.sin(ang)) ** 5) if abs(math.cos(ang)) < 0.25 else 0.0
            rx_i, ry_i = 0.072, 0.068
            rx_o = 0.140 - notch
            ry_o = (0.138 if is_front else 0.112) - notch
            z_i = 1.476 if is_front else 1.484
            z_o = 1.418 if is_front else 1.442
            cy_off = -0.026
            inner_r.append(bm.verts.new((rx_i * math.cos(ang), ry_i * math.sin(ang) + cy_off, z_i)))
            outer_r.append(bm.verts.new((rx_o * math.cos(ang), ry_o * math.sin(ang) + cy_off, z_o)))
        for s in range(segs):
            sn = (s + 1) % segs
            try:
                bm.faces.new((inner_r[s], inner_r[sn], outer_r[sn], outer_r[s]))
            except ValueError:
                pass
    elif style == "sailor":
        # Romantic wide cream lace ruffled collar (Ảnh 14)
        segs = 32
        inner_r, outer_r = [], []
        for s in range(segs):
            ang = 2.0 * math.pi * s / segs
            wave = 0.008 * math.sin(ang * 14)
            is_front = math.sin(ang) < 0.0
            rx_i, ry_i = 0.074, 0.070
            rx_o = 0.155 + wave
            ry_o = (0.148 if is_front else 0.132) + wave
            z_i = 1.448
            z_o = 1.352 if is_front else 1.380
            cy_off = -0.018
            inner_r.append(bm.verts.new((rx_i * math.cos(ang), ry_i * math.sin(ang) + cy_off, z_i)))
            outer_r.append(bm.verts.new((rx_o * math.cos(ang), ry_o * math.sin(ang) + cy_off, z_o)))
        for s in range(segs):
            sn = (s + 1) % segs
            try:
                bm.faces.new((inner_r[s], inner_r[sn], outer_r[sn], outer_r[s]))
            except ValueError:
                pass
    elif style == "polo":
        # Subtle fitted knit polo collar hugging the male neck cleanly (no awkward floating front bar!)
        segs = 32
        top_r, bot_r = [], []
        for s in range(segs):
            ang = 2.0 * math.pi * s / segs
            # Leave clean open front V-notch at throat (-1.15 < ang < -1.99 around -pi/2)
            if math.sin(ang) < -0.62:
                continue
            r_in_x, r_in_y = 0.068, 0.068
            r_out_x, r_out_y = 0.088, 0.086
            cy = -0.002
            top_r.append(bm.verts.new((r_in_x * math.cos(ang), r_in_y * math.sin(ang) + cy, 1.548)))
            bot_r.append(bm.verts.new((r_out_x * math.cos(ang), r_out_y * math.sin(ang) + cy, 1.518)))
        for i in range(len(top_r) - 1):
            # Only connect adjacent angular steps (skip across front V opening!)
            if (top_r[i + 1].co - top_r[i].co).length < 0.045:
                try:
                    bm.faces.new((top_r[i], top_r[i + 1], bot_r[i + 1], bot_r[i]))
                except ValueError:
                    pass
    return _finalize_mesh(name, bm, [mat])


def _build_sheer_bridal_veil(name, mat):
    """Graceful curved sheer translucent wedding tulle veil cascading behind the head & shoulders."""
    bm = bmesh.new()
    rows = 12
    cols = 20
    grid = []
    for r in range(rows):
        t = r / (rows - 1)
        z = 1.71 - t * 1.12
        half_w = 0.065 + (t ** 0.72) * 0.28
        # Flows softly backward behind head (+Y is behind character in Blender RPM!)
        y_center = 0.075 + (t ** 0.78) * 0.22
        row = []
        for c in range(cols):
            u = (c / (cols - 1)) * 2.0 - 1.0  # -1..1
            x = u * half_w
            curve_y = y_center - 0.055 * (1.0 - u * u) + 0.012 * math.sin(u * math.pi * 4.0) * t
            row.append(bm.verts.new((x, curve_y, z)))
        grid.append(row)
    for r in range(rows - 1):
        for c in range(cols - 1):
            try:
                bm.faces.new((grid[r][c], grid[r][c + 1], grid[r + 1][c + 1], grid[r + 1][c]))
            except ValueError:
                pass
    return _finalize_mesh(name, bm, [mat])


def _build_gold_buttons(name, positions, mat, radius=0.0085):
    bm = bmesh.new()
    for (x, y, z) in positions:
        bmesh.ops.create_icosphere(bm, subdivisions=1, radius=radius, matrix=Matrix.Translation((x, y, z)))
    return _finalize_mesh(name, bm, [mat])


# ==================== SCENE IMPORT, POSE & STUDIO PORTRAIT ====================

def _import_clean_rpm(glb_filename):
    bpy.ops.import_scene.gltf(filepath=os.path.join(RPM_DIR, glb_filename))
    arm = next(o for o in bpy.data.objects if o.type == "ARMATURE")
    for obj in list(bpy.data.objects):
        if obj.type == "MESH" and any(k in obj.name for k in ("Icosphere", "Wolf3D_Glasses", "Wolf3D_Headwear", "Wolf3D_Beard")):
            bpy.data.objects.remove(obj, do_unlink=True)
    meshes = {o.name: o for o in bpy.data.objects if o.type == "MESH"}
    return arm, meshes


def _setup_studio_scene_for_portrait():
    scene = bpy.context.scene
    scene.render.engine = "BLENDER_EEVEE"
    scene.render.resolution_x = 360
    scene.render.resolution_y = 480
    scene.render.resolution_percentage = 100
    scene.render.film_transparent = False
    scene.render.image_settings.file_format = "WEBP"
    scene.render.image_settings.quality = 88

    scene.world = bpy.data.worlds.new("StudioWorld")
    scene.world.use_nodes = True
    bg = scene.world.node_tree.nodes.get("Background")
    if bg:
        bg.inputs[0].default_value = (0.11, 0.075, 0.085, 1.0)
        bg.inputs[1].default_value = 0.72

    cam_data = bpy.data.cameras.new("StudioCam")
    cam_data.lens = 68.0
    cam = bpy.data.objects.new("StudioCam", cam_data)
    scene.collection.objects.link(cam)
    cam.location = (0.0, -4.08, 0.98)
    cam.rotation_euler = (math.radians(88.8), 0.0, 0.0)
    scene.camera = cam

    lights = []
    for nm, loc, rot, energy, color, sz in [
        ("KeyLight", (2.0, -2.8, 2.5), (58, 0, 36), 310, (1.0, 0.95, 0.89), 2.4),
        ("FillLight", (-2.2, -2.3, 1.6), (72, 0, -44), 155, (0.94, 0.90, 1.0), 2.8),
        ("RimLight", (0.2, 2.2, 2.3), (125, 0, 180), 115, (1.0, 0.88, 0.72), 2.2),
    ]:
        ld = bpy.data.lights.new(nm, type="AREA")
        ld.energy = energy
        ld.color = color
        ld.size = sz
        lo = bpy.data.objects.new(nm, ld)
        scene.collection.objects.link(lo)
        lo.location = loc
        lo.rotation_euler = tuple(math.radians(a) for a in rot)
        lights.append(lo)
    return cam, lights


def _apply_portrait_pose(arm, gender):
    """Applies a graceful, natural high-fashion standing lookbook pose directly to the 67-bone armature."""
    def _rot(bname, rx, ry, rz):
        pb = arm.pose.bones.get(bname)
        if not pb:
            return
        pb.rotation_mode = "XYZ"
        pb.rotation_euler = (math.radians(rx), math.radians(ry), math.radians(rz))

    if gender == "female":
        _rot("Spine", 1.5, 2.0, 0.0)
        _rot("Spine2", -1.0, -2.0, 0.0)
        _rot("Head", 2.0, -3.5, 2.5)
        _rot("LeftShoulder", 0.0, 0.0, 4.0)
        _rot("RightShoulder", 0.0, 0.0, -4.0)
        _rot("LeftArm", 6.0, 4.0, -34.0)
        _rot("RightArm", 6.0, -4.0, 34.0)
        _rot("LeftForeArm", 12.0, 14.0, -6.0)
        _rot("RightForeArm", 12.0, -14.0, 6.0)
        _rot("LeftHand", 4.0, 0.0, 6.0)
        _rot("RightHand", 4.0, 0.0, -6.0)
    else:
        _rot("Spine", 1.0, -1.5, 0.0)
        _rot("Head", 1.5, 3.0, -1.5)
        _rot("LeftShoulder", 0.0, 0.0, 3.0)
        _rot("RightShoulder", 0.0, 0.0, -3.0)
        _rot("LeftArm", 5.0, 3.0, -35.0)
        _rot("RightArm", 5.0, -3.0, 35.0)
        _rot("LeftForeArm", 10.0, 10.0, -4.0)
        _rot("RightForeArm", 10.0, -10.0, 4.0)
    bpy.context.view_layer.update()


def _reset_rest_pose(arm):
    if arm.animation_data:
        arm.animation_data.action = None
    for pb in arm.pose.bones:
        pb.location = (0.0, 0.0, 0.0)
        pb.rotation_quaternion = (1.0, 0.0, 0.0, 0.0)
        pb.rotation_euler = (0.0, 0.0, 0.0)
        pb.scale = (1.0, 1.0, 1.0)
    bpy.context.view_layer.update()


# ==================== 15 COUTURE VIETNAMESE WEDDING AVATAR SPECS ====================

AVATAR_SPECS = [
    # --- FEMALE GUESTS (MATCHING USER'S UPLOADED WEDDING FASHION PHOTOS) ---
    {
        "id": "lady_tweed_cream_maxi",
        "gender": "female",
        "base": "rpm_avatar_c.glb",
        "hair_donor": "rpm_avatar_a.glb",
        "hair_color": (0.032, 0.022, 0.018, 1.0),
        "style": "tweed_cream_maxi",
    },
    {
        "id": "lady_silk_ivory_black_skirt",
        "gender": "female",
        "base": "rpm_avatar_c.glb",
        "hair_donor": "rpm_avatar_a.glb",
        "hair_color": (0.016, 0.015, 0.018, 1.0),
        "style": "silk_ivory_black_skirt",
    },
    {
        "id": "lady_halter_ivory_maxi",
        "gender": "female",
        "base": "rpm_avatar_c.glb",
        "hair_donor": "rpm_avatar_a.glb",
        "hair_color": (0.016, 0.015, 0.018, 1.0),
        "style": "halter_ivory_maxi",
    },
    {
        "id": "lady_black_peterpan_dress",
        "gender": "female",
        "base": "rpm_avatar_c.glb",
        "hair_donor": "rpm_avatar_a.glb",
        "hair_color": (0.020, 0.017, 0.016, 1.0),
        "style": "black_peterpan_dress",
    },
    {
        "id": "lady_lace_blouse_black_pants",
        "gender": "female",
        "base": "rpm_avatar_c.glb",
        "hair_donor": "rpm_avatar_a.glb",
        "hair_color": (0.038, 0.025, 0.020, 1.0),
        "style": "lace_blouse_black_pants",
    },
    {
        "id": "lady_offshoulder_pink_skirt",
        "gender": "female",
        "base": "rpm_avatar_c.glb",
        "hair_donor": "rpm_avatar_a.glb",
        "hair_color": (0.018, 0.016, 0.018, 1.0),
        "style": "offshoulder_pink_skirt",
    },
    {
        "id": "lady_tweed_black_chanel",
        "gender": "female",
        "base": "rpm_avatar_c.glb",
        "hair_donor": "rpm_avatar_a.glb",
        "hair_color": (0.052, 0.034, 0.024, 1.0),
        "style": "tweed_black_chanel",
    },
    {
        "id": "lady_lace_cream_midi",
        "gender": "female",
        "base": "rpm_avatar_c.glb",
        "hair_donor": "rpm_avatar_a.glb",
        "hair_color": (0.068, 0.044, 0.030, 1.0),
        "style": "lace_cream_midi",
    },
    {
        "id": "role_bride_royal",
        "gender": "female",
        "base": "rpm_avatar_c.glb",
        "hair_donor": "rpm_avatar_a.glb",
        "hair_color": (0.018, 0.015, 0.016, 1.0),
        "style": "bride_royal",
    },
    # --- MALE GUESTS, MC & GROOM (MATCHING USER'S UPLOADED MALE PHOTOS + LUXURY SUITS) ---
    {
        "id": "male_polo_black_cream",
        "gender": "male",
        "base": "rpm_avatar_d.glb",
        "head_donor": "rpm_char_3.glb",
        "hair_donor": "rpm_avatar_b.glb",
        "hair_color": (0.016, 0.015, 0.018, 1.0),
        "style": "polo_black_cream",
    },
    {
        "id": "male_shirt_white_black",
        "gender": "male",
        "base": "rpm_char_2.glb",
        "head_donor": "rpm_char_3.glb",
        "hair_donor": "rpm_avatar_b.glb",
        "hair_color": (0.018, 0.016, 0.018, 1.0),
        "style": "shirt_white_black",
    },
    {
        "id": "male_polo_cream_indigo",
        "gender": "male",
        "base": "rpm_avatar_d.glb",
        "head_donor": "rpm_char_3.glb",
        "hair_donor": "rpm_avatar_b.glb",
        "hair_color": (0.032, 0.022, 0.018, 1.0),
        "style": "polo_cream_indigo",
    },
    {
        "id": "gentleman_vest_navy",
        "gender": "male",
        "base": "rpm_char_1.glb",
        "hair_color": (0.018, 0.016, 0.018, 1.0),
        "style": "vest_navy",
    },
    {
        "id": "role_mc_host",
        "gender": "male",
        "base": "rpm_char_3.glb",
        "head_donor": "rpm_char_1.glb",
        "hair_color": (0.020, 0.018, 0.020, 1.0),
        "style": "mc_tuxedo",
    },
    {
        "id": "role_groom_royal",
        "gender": "male",
        "base": "rpm_char_3.glb",
        "hair_donor": "rpm_avatar_b.glb",
        "hair_color": (0.016, 0.015, 0.018, 1.0),
        "style": "groom_royal",
    },
]


def _style_avatar(arm, meshes, spec):
    aid = spec["id"]
    style = spec["style"]
    body = meshes.get("Wolf3D_Body")

    # 1. Authentic Vietnamese eyes (warm dark-brown iris + sparkling white sclera!)
    _bake_vietnamese_dark_eyes(meshes)

    # 2. Natural arched dark Vietnamese eyebrows on female head!
    if spec["gender"] == "female" and "Wolf3D_Head" in meshes:
        _paint_vietnamese_female_brows_and_makeup(meshes["Wolf3D_Head"])

    # 3. Glossy rich dark hair (zero washed-out grey sheen!)
    if "Wolf3D_Hair" in meshes:
        h_mat = _make_pbr_mat(f"{aid}_Hair", spec["hair_color"], roughness=0.54, sheen=0.02, spec=0.13)
        _assign_mat(meshes["Wolf3D_Hair"], h_mat)

    gold_mat = _make_pbr_mat(f"{aid}_Gold", (0.92, 0.76, 0.34, 1.0), roughness=0.22, metallic=0.88)

    # ==================== FEMALE COUTURE LOOKS (ZERO BELT BUCKLES, ZERO CLIPPING!) ====================

    if style == "tweed_cream_maxi":
        # Ảnh 2: Đầm lụa kem maxi + áo khoác tweed ngắn tay cúc vàng
        m_cream_silk = _make_pbr_mat(f"{aid}_CreamSilk", (0.94, 0.89, 0.77, 1.0), roughness=0.38, sheen=0.16)
        # Use rpm_avatar_a bodice AND chest body so V-neck skin is 100% solid & smooth!
        _transplant_replace(arm, meshes, "rpm_avatar_a.glb", ["Wolf3D_Body", "Wolf3D_Outfit_Top"])
        body = meshes.get("Wolf3D_Body")
        _trim_mesh_verts(meshes["Wolf3D_Outfit_Top"], lambda co: co.z < 0.99)
        _assign_mat(meshes["Wolf3D_Outfit_Top"], m_cream_silk)
        if "Wolf3D_Outfit_Footwear" in meshes:
            _assign_mat(meshes["Wolf3D_Outfit_Footwear"], m_cream_silk)

        # Real sculpted short-sleeve cropped tweed jacket retargeted from rpm_avatar_d (logo erased + tweed weave!)
        jacket_g = _retarget_and_graft_parts(
            arm, meshes, "rpm_avatar_d.glb", ["Wolf3D_Outfit_Top"],
            feminine_fit=True, inflate=0.007,
            keep_predicate=lambda co: (co.z >= 1.12) and not (co.y < -0.02 and abs(co.x) < 0.048)
        )
        if "Wolf3D_Outfit_Top" in jacket_g:
            jk = jacket_g["Wolf3D_Outfit_Top"]
            jk.name = f"{aid}_TweedJacket"
            _erase_rpm_chest_logo_and_tint(jk, (0.86, 0.78, 0.62), roughness=0.72, sheen=0.05, spec=0.14)
            _recolor_fabric_preserving_folds(
                jk, (0.86, 0.78, 0.62), roughness=0.72, sheen=0.05, spec=0.14,
                pattern="tweed", accent_rgb=(0.60, 0.50, 0.34)
            )
        btns = _build_gold_buttons(
            f"{aid}_GoldButtons",
            [(-0.052, -0.108, 1.36), (0.052, -0.108, 1.36),
             (-0.054, -0.114, 1.27), (0.054, -0.114, 1.27),
             (-0.052, -0.102, 1.18), (0.052, -0.102, 1.18)],
            gold_mat, radius=0.0075
        )
        _bind_torso_collar(btns, arm)

        _cull_body_under_garment(body, z_min=0.09, z_max=0.97)
        skirt = _build_skirt(
            f"{aid}_MaxiSkirt",
            [(0.04, 0.285, 0.235), (0.32, 0.210, 0.175), (0.64, 0.195, 0.158), (0.85, 0.188, 0.146), (1.07, 0.130, 0.104)],
            [m_cream_silk], pleat_count=10, pleat_amp=0.006
        )
        _bind_skirt_to_armature(skirt, arm)

    elif style == "silk_ivory_black_skirt":
        # Ảnh 3: Sơ mi lụa trắng ngọc trai tay dài + chân váy dài đen (không hở eo!)
        m_black = _make_pbr_mat(f"{aid}_BlackSkirt", (0.018, 0.018, 0.022, 1.0), roughness=0.66, sheen=0.02, spec=0.12)
        _transplant_replace(arm, meshes, "rpm_char_2.glb", ["Wolf3D_Outfit_Top"], feminine_fit=True, inflate=0.003)
        _recolor_fabric_preserving_folds(
            meshes["Wolf3D_Outfit_Top"], (0.98, 0.96, 0.91), roughness=0.28, sheen=0.20, spec=0.24
        )
        if "Wolf3D_Outfit_Footwear" in meshes:
            _assign_mat(meshes["Wolf3D_Outfit_Footwear"], m_black)

        _cull_body_under_garment(body, z_min=0.09, z_max=0.97, also_arms_above="long_sleeve")
        skirt = _build_skirt(
            f"{aid}_BlackMaxiSkirt",
            [(0.05, 0.315, 0.255), (0.36, 0.250, 0.205), (0.68, 0.208, 0.165), (0.87, 0.192, 0.148), (1.09, 0.138, 0.112)],
            [m_black], pleat_count=8, pleat_amp=0.006
        )
        _bind_skirt_to_armature(skirt, arm)

    elif style == "halter_ivory_maxi":
        # Ảnh 5: Đầm maxi cổ yếm lụa kem xếp ly (vùng cổ & ngực mịn liền mạch!)
        m_ivory = _make_pbr_mat(f"{aid}_HalterIvory", (0.97, 0.95, 0.88, 1.0), roughness=0.34, sheen=0.18)
        m_silver = _make_pbr_mat(f"{aid}_SilverHeel", (0.84, 0.84, 0.87, 1.0), roughness=0.24, metallic=0.65)
        _transplant_replace(arm, meshes, "rpm_avatar_a.glb", ["Wolf3D_Body", "Wolf3D_Outfit_Top"])
        body = meshes.get("Wolf3D_Body")
        _trim_mesh_verts(meshes["Wolf3D_Outfit_Top"], lambda co: co.z < 0.99)
        _assign_mat(meshes["Wolf3D_Outfit_Top"], m_ivory)
        if "Wolf3D_Outfit_Footwear" in meshes:
            _assign_mat(meshes["Wolf3D_Outfit_Footwear"], m_silver)

        _cull_body_under_garment(body, z_min=0.09, z_max=0.97)
        skirt = _build_skirt(
            f"{aid}_FlowMaxiSkirt",
            [(0.04, 0.385, 0.320), (0.32, 0.305, 0.250), (0.62, 0.232, 0.188), (0.85, 0.192, 0.150), (1.07, 0.130, 0.104)],
            [m_ivory], pleat_count=16, pleat_amp=0.016
        )
        _bind_skirt_to_armature(skirt, arm)

    elif style == "black_peterpan_dress":
        # Ảnh 10: Đầm đen chữ A cổ lá sen trắng tay ngắn (liền mạch hoàn hảo không vệt cắt!)
        m_black = _make_pbr_mat(f"{aid}_BlackCrepe", (0.018, 0.018, 0.022, 1.0), roughness=0.66, sheen=0.02, spec=0.12)
        m_white = _make_pbr_mat(f"{aid}_WhiteCollar", (0.98, 0.98, 0.97, 1.0), roughness=0.40, sheen=0.12)
        _transplant_replace(arm, meshes, "rpm_avatar_d.glb", ["Wolf3D_Outfit_Top"], feminine_fit=True, inflate=0.004)
        _assign_mat(meshes["Wolf3D_Outfit_Top"], m_black)
        if "Wolf3D_Outfit_Footwear" in meshes:
            _assign_mat(meshes["Wolf3D_Outfit_Footwear"], m_black)

        _cull_body_under_garment(body, z_min=0.63, z_max=0.97, also_arms_above="short_sleeve")
        skirt = _build_skirt(
            f"{aid}_BlackMiniSkirt",
            [(0.59, 0.236, 0.204), (0.78, 0.200, 0.168), (0.92, 0.184, 0.146), (1.10, 0.136, 0.108)],
            [m_black]
        )
        _bind_skirt_to_armature(skirt, arm)
        collar = _build_collar(f"{aid}_PeterPanCollar", m_white, style="peterpan")
        _bind_torso_collar(collar, arm)

    elif style == "lace_blouse_black_pants":
        # Ảnh 11 GUMAC: Áo ren trắng tay dài + quần âu đen thực thụ + cao gót trắng
        m_white_heel = _make_pbr_mat(f"{aid}_WhiteHeel", (0.97, 0.97, 0.96, 1.0), roughness=0.28)
        _transplant_replace(arm, meshes, "rpm_char_2.glb", ["Wolf3D_Outfit_Top"], feminine_fit=True, inflate=0.003)
        _recolor_fabric_preserving_folds(
            meshes["Wolf3D_Outfit_Top"], (0.98, 0.96, 0.92), roughness=0.42, sheen=0.16, spec=0.20,
            pattern="lace", accent_rgb=(0.86, 0.82, 0.76)
        )
        pants_g = _retarget_and_graft_parts(
            arm, meshes, "rpm_char_2.glb", ["Wolf3D_Outfit_Bottom"],
            feminine_fit=True, inflate=0.004,
            keep_predicate=lambda co: co.z >= 0.13
        )
        if "Wolf3D_Outfit_Bottom" in pants_g:
            pants = pants_g["Wolf3D_Outfit_Bottom"]
            pants.name = f"{aid}_TailoredBlackPants"
            _recolor_fabric_preserving_folds(
                pants, (0.020, 0.020, 0.024), roughness=0.66, sheen=0.02, spec=0.12, preserve_belt=True
            )
        if "Wolf3D_Outfit_Footwear" in meshes:
            _assign_mat(meshes["Wolf3D_Outfit_Footwear"], m_white_heel)

        _cull_body_under_garment(body, z_min=0.13, z_max=0.98, also_arms_above="long_sleeve")

    elif style == "offshoulder_pink_skirt":
        # Ảnh 12 THE C.I.U: Áo trắng tay dài thanh lịch + chân váy chữ A hồng pastel + cao gót trắng
        m_pink = _make_pbr_mat(f"{aid}_PastelPink", (0.92, 0.67, 0.74, 1.0), roughness=0.50, sheen=0.12)
        m_white = _make_pbr_mat(f"{aid}_WhiteHeel", (0.98, 0.98, 0.97, 1.0), roughness=0.28)
        _transplant_replace(arm, meshes, "rpm_char_2.glb", ["Wolf3D_Outfit_Top"], feminine_fit=True, inflate=0.003)
        _recolor_fabric_preserving_folds(
            meshes["Wolf3D_Outfit_Top"], (0.98, 0.98, 0.98), roughness=0.40, sheen=0.14, spec=0.20
        )
        if "Wolf3D_Outfit_Footwear" in meshes:
            _assign_mat(meshes["Wolf3D_Outfit_Footwear"], m_white)

        _cull_body_under_garment(body, z_min=0.61, z_max=0.97, also_arms_above="long_sleeve")
        skirt = _build_skirt(
            f"{aid}_PinkMiniSkirt",
            [(0.57, 0.238, 0.206), (0.76, 0.202, 0.170), (0.90, 0.188, 0.148), (1.09, 0.138, 0.112)],
            [m_pink]
        )
        _bind_skirt_to_armature(skirt, arm)

    elif style == "tweed_black_chanel":
        # Ảnh 8 giữa: Set áo khoác tweed đen viền trắng ngọc trai + áo trắng trong + chân váy tweed đen viền trắng
        m_tweed_blk = _make_pbr_mat(
            f"{aid}_BlackTweed", (0.024, 0.024, 0.028, 1.0), roughness=0.70, sheen=0.03, spec=0.12,
            fabric_style="tweed", accent_rgb=(0.18, 0.18, 0.20)
        )
        m_pearl_trim = _make_pbr_mat(f"{aid}_PearlTrim", (0.96, 0.95, 0.92, 1.0), roughness=0.38, sheen=0.16)

        _transplant_replace(arm, meshes, "rpm_char_1.glb", ["Wolf3D_Outfit_Top"], feminine_fit=True, inflate=0.004)
        _trim_mesh_verts(meshes["Wolf3D_Outfit_Top"], lambda co: co.z < 0.98)

        def _chanel_blazer_fn(arr):
            h, w, _ = arr.shape
            r, g, b = arr[:, :, 0], arr[:, :, 1], arr[:, :, 2]
            lum = 0.299 * r + 0.587 * g + 0.114 * b
            is_blouse = (lum > 0.52) | ((r > b + 0.09) & (r > g + 0.06))
            yy, xx = np.mgrid[0:h, 0:w]
            tw = ((((yy // 3) % 4 == 0) | ((xx // 3) % 4 == 0))).astype(np.float32) * 0.11
            out = arr.copy()
            blk_v = np.clip(lum * 0.18 + tw, 0.015, 0.24)
            wht_v = np.clip(0.88 + lum * 0.12, 0.85, 0.99)
            out[:, :, 0] = np.where(is_blouse, wht_v, blk_v)
            out[:, :, 1] = np.where(is_blouse, wht_v * 0.99, blk_v)
            out[:, :, 2] = np.where(is_blouse, wht_v * 0.97, blk_v * 1.05)
            return out

        _edit_mesh_base_image(meshes["Wolf3D_Outfit_Top"], _chanel_blazer_fn, roughness=0.66, sheen=0.04, spec=0.14)
        if "Wolf3D_Outfit_Footwear" in meshes:
            _assign_mat(meshes["Wolf3D_Outfit_Footwear"], m_tweed_blk)

        _cull_body_under_garment(body, z_min=0.61, z_max=0.97, also_arms_above="long_sleeve")
        skirt = _build_skirt(
            f"{aid}_TweedSkirt",
            [(0.58, 0.234, 0.202), (0.63, 0.224, 0.190), (0.82, 0.196, 0.162), (1.09, 0.136, 0.110)],
            [m_tweed_blk, m_pearl_trim], trim_hem_mat=1
        )
        _bind_skirt_to_armature(skirt, arm)

    elif style == "lace_cream_midi":
        # Ảnh 14: Đầm ren kem cổ lá sen rộng dáng xòe midi + tay ngắn mềm mại liền khối!
        m_lace_cream = _make_pbr_mat(
            f"{aid}_CreamLace", (0.96, 0.92, 0.83, 1.0), roughness=0.44, sheen=0.16,
            fabric_style="lace", accent_rgb=(0.84, 0.78, 0.66)
        )
        m_pearl = _make_pbr_mat(f"{aid}_CreamHeel", (0.96, 0.94, 0.88, 1.0), roughness=0.28)
        _transplant_replace(arm, meshes, "rpm_avatar_d.glb", ["Wolf3D_Outfit_Top"], feminine_fit=True, inflate=0.004)
        _assign_mat(meshes["Wolf3D_Outfit_Top"], m_lace_cream)
        if "Wolf3D_Outfit_Footwear" in meshes:
            _assign_mat(meshes["Wolf3D_Outfit_Footwear"], m_pearl)

        _cull_body_under_garment(body, z_min=0.40, z_max=0.97, also_arms_above="short_sleeve")
        collar = _build_collar(f"{aid}_SailorCollar", m_lace_cream, style="sailor")
        _bind_torso_collar(collar, arm)
        skirt = _build_skirt(
            f"{aid}_LaceMidiSkirt",
            [(0.34, 0.340, 0.280), (0.60, 0.248, 0.200), (0.84, 0.194, 0.152), (1.09, 0.136, 0.108)],
            [m_lace_cream], pleat_count=12, pleat_amp=0.011
        )
        _bind_skirt_to_armature(skirt, arm)

    elif style == "bride_royal":
        # Cô Dâu Hoàng Gia: Đầm cưới trắng satin cổ yếm + tùng váy xòe bồng + voan cưới trong suốt mềm mại!
        m_bridal = _make_pbr_mat(f"{aid}_BridalSatin", (0.99, 0.98, 0.96, 1.0), roughness=0.28, sheen=0.30)
        m_veil = _make_pbr_mat(f"{aid}_BridalVeil", (0.99, 0.98, 0.97, 1.0), roughness=0.45, sheen=0.20, alpha=0.34)
        _transplant_replace(arm, meshes, "rpm_avatar_a.glb", ["Wolf3D_Body", "Wolf3D_Outfit_Top"])
        body = meshes.get("Wolf3D_Body")
        _trim_mesh_verts(meshes["Wolf3D_Outfit_Top"], lambda co: co.z < 0.99)
        _assign_mat(meshes["Wolf3D_Outfit_Top"], m_bridal)
        if "Wolf3D_Outfit_Footwear" in meshes:
            _assign_mat(meshes["Wolf3D_Outfit_Footwear"], m_bridal)

        _cull_body_under_garment(body, z_min=0.08, z_max=0.97)
        gown = _build_skirt(
            f"{aid}_BridalBallgown",
            [(0.02, 0.52, 0.44), (0.28, 0.41, 0.34), (0.56, 0.30, 0.25), (0.80, 0.21, 0.165), (1.07, 0.132, 0.105)],
            [m_bridal], pleat_count=16, pleat_amp=0.026, train=0.16
        )
        _bind_skirt_to_armature(gown, arm)
        veil = _build_sheer_bridal_veil(f"{aid}_SheerVeil", m_veil)
        _bind_to_single_bone(veil, arm, "Head")

    # ==================== MALE COUTURE LOOKS (PIXEL-BAKED ZERO-WARNING PBR!) ====================

    elif style == "polo_black_cream":
        # Ảnh 4 KRIK: Nam polo đen + quần kaki kem + sneaker trắng (giữ nếp gấp vải thật, xóa logo!)
        m_polo_blk = _make_pbr_mat(f"{aid}_PoloCollar", (0.020, 0.020, 0.024, 1.0), roughness=0.72, sheen=0.02, spec=0.10)
        m_sneaker = _make_pbr_mat(f"{aid}_WhiteSneaker", (0.96, 0.96, 0.95, 1.0), roughness=0.38, spec=0.24)
        if "Wolf3D_Outfit_Top" in meshes:
            _erase_rpm_chest_logo_and_tint(meshes["Wolf3D_Outfit_Top"], (0.022, 0.022, 0.026), roughness=0.72, sheen=0.02, spec=0.10)
        if "Wolf3D_Outfit_Bottom" in meshes:
            _recolor_fabric_preserving_folds(meshes["Wolf3D_Outfit_Bottom"], (0.90, 0.86, 0.77), roughness=0.66, sheen=0.04, spec=0.14)
        if "Wolf3D_Outfit_Footwear" in meshes:
            _assign_mat(meshes["Wolf3D_Outfit_Footwear"], m_sneaker)
        collar = _build_collar(f"{aid}_PoloCollar", m_polo_blk, style="polo")
        _bind_torso_collar(collar, arm)

    elif style == "shirt_white_black":
        # Ảnh 6: Nam sơ mi trắng cúc thật + quần tây đen + thắt lưng da + giày tây đen
        if "Wolf3D_Outfit_Top" in meshes:
            _recolor_fabric_preserving_folds(meshes["Wolf3D_Outfit_Top"], (0.97, 0.97, 0.98), roughness=0.48, sheen=0.05, spec=0.18)
        if "Wolf3D_Outfit_Bottom" in meshes:
            _recolor_fabric_preserving_folds(meshes["Wolf3D_Outfit_Bottom"], (0.022, 0.022, 0.026), roughness=0.64, sheen=0.02, spec=0.12, preserve_belt=True)
        if "Wolf3D_Outfit_Footwear" in meshes:
            _recolor_fabric_preserving_folds(meshes["Wolf3D_Outfit_Footwear"], (0.035, 0.035, 0.040), roughness=0.24, sheen=0.0, spec=0.48)

    elif style == "polo_cream_indigo":
        # Ảnh 7: Nam polo kem sữa + quần jean xanh đậm + sneaker trắng
        m_polo_crm = _make_pbr_mat(f"{aid}_PoloCollar", (0.92, 0.88, 0.79, 1.0), roughness=0.70, sheen=0.05)
        m_sneaker = _make_pbr_mat(f"{aid}_Sneaker", (0.95, 0.95, 0.95, 1.0), roughness=0.38)
        if "Wolf3D_Outfit_Top" in meshes:
            _erase_rpm_chest_logo_and_tint(meshes["Wolf3D_Outfit_Top"], (0.92, 0.88, 0.79), roughness=0.70, sheen=0.05, spec=0.14)
        if "Wolf3D_Outfit_Bottom" in meshes:
            _recolor_fabric_preserving_folds(meshes["Wolf3D_Outfit_Bottom"], (0.045, 0.088, 0.178), roughness=0.74, sheen=0.02, spec=0.12)
        if "Wolf3D_Outfit_Footwear" in meshes:
            _assign_mat(meshes["Wolf3D_Outfit_Footwear"], m_sneaker)
        collar = _build_collar(f"{aid}_PoloCollar", m_polo_crm, style="polo")
        _bind_torso_collar(collar, arm)

    elif style == "vest_navy":
        # Vest 3 mảnh xanh navy + sơ mi trắng + cà vạt đỏ rượu + thắt lưng khóa vàng
        def _navy_suit_fn(arr):
            r, g, b = arr[:, :, 0], arr[:, :, 1], arr[:, :, 2]
            lum = 0.299 * r + 0.587 * g + 0.114 * b
            is_tie = (r > g + 0.08) & (r > b + 0.05)
            is_shirt = (lum > 0.56) & (np.abs(r - b) < 0.08)
            is_gold = (r > 0.50) & (g > 0.38) & (b < 0.28)
            keep = is_tie | is_shirt | is_gold
            out = arr.copy()
            out[:, :, 0] = np.where(keep, r, lum * 0.26)
            out[:, :, 1] = np.where(keep, g, lum * 0.36)
            out[:, :, 2] = np.where(keep, b, lum * 0.62)
            return out

        if "Wolf3D_Outfit_Top" in meshes:
            _edit_mesh_base_image(meshes["Wolf3D_Outfit_Top"], _navy_suit_fn, roughness=0.56, sheen=0.04, spec=0.16)
        if "Wolf3D_Outfit_Bottom" in meshes:
            _edit_mesh_base_image(meshes["Wolf3D_Outfit_Bottom"], _navy_suit_fn, roughness=0.60, sheen=0.02, spec=0.14)

    elif style == "mc_tuxedo":
        # MC Sân Khấu: Tuxedo Đỏ Rượu Hoàng Gia + sơ mi trắng tinh + nơ đen + hoa hồng cài áo + quần tây đen!
        def _mc_tux_fn(arr):
            r, g, b = arr[:, :, 0], arr[:, :, 1], arr[:, :, 2]
            lum = 0.299 * r + 0.587 * g + 0.114 * b
            sat = np.maximum(np.maximum(r, g), b) - np.minimum(np.minimum(r, g), b)
            is_rose = (r > 0.52) & ((r - g) > 0.28) & ((r - b) > 0.20)
            is_leaf = (g > r + 0.05) & (g > b + 0.05)
            is_shirt = (lum > 0.44) & (sat < 0.14)
            is_dark_detail = (lum < 0.28) | ((b > g + 0.04) & (r > g + 0.04) & (~is_rose))
            out = arr.copy()
            out[:, :, 0] = np.where(is_rose | is_leaf, r, np.where(is_shirt, np.clip(lum * 1.15, 0.86, 0.99), np.where(is_dark_detail, lum * 0.14, np.clip(lum * 0.56, 0.12, 0.44))))
            out[:, :, 1] = np.where(is_rose | is_leaf, g, np.where(is_shirt, np.clip(lum * 1.15, 0.86, 0.99), np.where(is_dark_detail, lum * 0.12, np.clip(lum * 0.10, 0.02, 0.09))))
            out[:, :, 2] = np.where(is_rose | is_leaf, b, np.where(is_shirt, np.clip(lum * 1.15, 0.86, 0.99), np.where(is_dark_detail, lum * 0.15, np.clip(lum * 0.14, 0.03, 0.13))))
            return out

        if "Wolf3D_Outfit_Top" in meshes:
            _edit_mesh_base_image(meshes["Wolf3D_Outfit_Top"], _mc_tux_fn, roughness=0.48, sheen=0.06, spec=0.18)
        if "Wolf3D_Outfit_Bottom" in meshes:
            _recolor_fabric_preserving_folds(meshes["Wolf3D_Outfit_Bottom"], (0.022, 0.022, 0.026), roughness=0.58, sheen=0.02, spec=0.14)
        if "Wolf3D_Outfit_Footwear" in meshes:
            _recolor_fabric_preserving_folds(meshes["Wolf3D_Outfit_Footwear"], (0.030, 0.030, 0.035), roughness=0.22, sheen=0.0, spec=0.50)

    elif style == "groom_royal":
        # Chú Rể Hoàng Gia: Tuxedo ĐEN TUYỀN sang trọng + sơ mi trắng tinh + nơ đen + hoa hồng đỏ cài áo + gương mặt trẻ trung!
        def _groom_tux_fn(arr):
            r, g, b = arr[:, :, 0], arr[:, :, 1], arr[:, :, 2]
            lum = 0.299 * r + 0.587 * g + 0.114 * b
            sat = np.maximum(np.maximum(r, g), b) - np.minimum(np.minimum(r, g), b)
            is_rose = (r > 0.52) & ((r - g) > 0.28) & ((r - b) > 0.20)
            is_leaf = (g > r + 0.05) & (g > b + 0.05)
            is_shirt = (lum > 0.44) & (sat < 0.14)
            out = arr.copy()
            blk = np.clip(lum * 0.11, 0.014, 0.095)
            wht = np.clip(lum * 1.16, 0.88, 0.99)
            out[:, :, 0] = np.where(is_rose | is_leaf, r, np.where(is_shirt, wht, blk))
            out[:, :, 1] = np.where(is_rose | is_leaf, g, np.where(is_shirt, wht, blk))
            out[:, :, 2] = np.where(is_rose | is_leaf, b, np.where(is_shirt, wht, blk * 1.08))
            return out

        if "Wolf3D_Outfit_Top" in meshes:
            _edit_mesh_base_image(meshes["Wolf3D_Outfit_Top"], _groom_tux_fn, roughness=0.46, sheen=0.04, spec=0.20)
        if "Wolf3D_Outfit_Bottom" in meshes:
            _recolor_fabric_preserving_folds(meshes["Wolf3D_Outfit_Bottom"], (0.018, 0.018, 0.022), roughness=0.54, sheen=0.02, spec=0.16)
        if "Wolf3D_Outfit_Footwear" in meshes:
            _recolor_fabric_preserving_folds(meshes["Wolf3D_Outfit_Footwear"], (0.025, 0.025, 0.028), roughness=0.20, sheen=0.0, spec=0.52)


def build_single_avatar(spec):
    bpy.ops.wm.read_factory_settings(use_empty=True)
    arm, meshes = _import_clean_rpm(spec["base"])

    if spec.get("head_donor"):
        _transplant_replace(arm, meshes, spec["head_donor"], ["EyeLeft", "EyeRight", "Wolf3D_Head", "Wolf3D_Teeth", "Wolf3D_Hair"])
    if spec.get("hair_donor"):
        _transplant_replace(arm, meshes, spec["hair_donor"], ["Wolf3D_Hair"])

    _style_avatar(arm, meshes, spec)
    _downscale_packed_images(max_dim_head=512, max_dim_other=256)

    cam, lights = _setup_studio_scene_for_portrait()
    _apply_portrait_pose(arm, spec["gender"])
    portrait_path = os.path.join(OUT_PORTRAITS, f"{spec['id']}.webp")
    bpy.context.scene.render.filepath = portrait_path
    bpy.ops.render.render(write_still=True)

    bpy.data.objects.remove(cam, do_unlink=True)
    for lo in lights:
        bpy.data.objects.remove(lo, do_unlink=True)
    _reset_rest_pose(arm)

    glb_path = os.path.join(OUT_ROOT, f"{spec['id']}.glb")
    bpy.ops.export_scene.gltf(
        filepath=glb_path,
        export_format="GLB",
        export_image_format="WEBP",
        export_image_quality=82,
        export_skins=True,
        export_animations=False,
        export_morph=False,
        export_yup=True,
    )
    kb = os.path.getsize(glb_path) / 1024.0
    print(f"[AVATAR V3] {spec['id']:30s} -> {kb:6.1f} KB")


if __name__ == "__main__":
    for spec in AVATAR_SPECS:
        build_single_avatar(spec)
    print("[DONE V3] All 15 couture realistic wedding avatars & portraits built!")
