"""
MÂY HẸN — 3D WEDDING METAVERSE PROPS BUILDER (Blender 5.2)
Builds lightweight, high-luxury PBR GLB props:
  1. props/dj_booth.glb      (Illuminated Royal Wedding DJ Turntable Console + Dual Decks + Neon EQ)
  2. props/serving_tray.glb  (5-Star Silver Banquet Serving Tray + Domed Cloche + Wine Carafe)
"""
import os
import math
import bpy
import bmesh
from mathutils import Matrix

OUT_PROPS = r"d:\Project\Laravel\mayhen.vn\public\assets\virtual-venues\avatars\props"
os.makedirs(OUT_PROPS, exist_ok=True)


def _mat(name, base_rgba, metallic=0.0, roughness=0.4, emission_rgb=None, emission_strength=0.0, alpha=1.0):
    m = bpy.data.materials.new(name)
    m.use_nodes = True
    bsdf = m.node_tree.nodes["Principled BSDF"]
    bsdf.inputs["Base Color"].default_value = base_rgba
    bsdf.inputs["Metallic"].default_value = metallic
    bsdf.inputs["Roughness"].default_value = roughness
    if emission_rgb is not None and emission_strength > 0.0:
        bsdf.inputs["Emission Color"].default_value = (*emission_rgb, 1.0)
        bsdf.inputs["Emission Strength"].default_value = emission_strength
    if alpha < 0.99:
        bsdf.inputs["Alpha"].default_value = alpha
        m.blend_method = "BLEND"
    return m


def _box(bm, sx, sy, sz, tx, ty, tz, mat_idx):
    ret = bmesh.ops.create_cube(bm, size=1.0)
    for v in ret["verts"]:
        v.co.x = v.co.x * sx + tx
        v.co.y = v.co.y * sy + ty
        v.co.z = v.co.z * sz + tz
    for v in ret["verts"]:
        for f in v.link_faces:
            f.material_index = mat_idx


def _cyl(bm, r1, r2, h, segs, tx, ty, tz, mat_idx):
    ret = bmesh.ops.create_cone(
        bm, cap_ends=True, cap_tris=False, segments=segs,
        radius1=r1, radius2=r2, depth=h,
        matrix=Matrix.Translation((tx, ty, tz))
    )
    for v in ret["verts"]:
        for f in v.link_faces:
            f.material_index = mat_idx


def build_dj_booth():
    """
    Origin (0, 0, 0) sits flush on Stage Floor (Y=0 in glTF).
    Front panel faces -Y in Blender (+Z in glTF toward audience), DJ stands behind at +Y (z = -0.55 behind booth).
    Width = 1.66m, Depth = 0.72m, Deck Height = 1.00m.
    """
    bpy.ops.wm.read_factory_settings(use_empty=True)
    bm = bmesh.new()

    m_obsidian = _mat("DJ_ObsidianGloss", (0.035, 0.032, 0.045, 1.0), metallic=0.25, roughness=0.20)
    m_gold = _mat("DJ_GoldTrim", (0.94, 0.76, 0.30, 1.0), metallic=0.92, roughness=0.18)
    m_neon_cyan = _mat("DJ_NeonCyan", (0.12, 0.92, 1.0, 1.0), metallic=0.1, roughness=0.12, emission_rgb=(0.14, 0.92, 1.0), emission_strength=1.65)
    m_neon_pink = _mat("DJ_NeonMagenta", (0.98, 0.16, 0.62, 1.0), metallic=0.1, roughness=0.12, emission_rgb=(1.0, 0.18, 0.68), emission_strength=1.65)
    m_neon_gold = _mat("DJ_NeonGold", (1.0, 0.80, 0.25, 1.0), metallic=0.1, roughness=0.12, emission_rgb=(1.0, 0.78, 0.22), emission_strength=1.40)
    m_metal = _mat("DJ_BrushedMetal", (0.72, 0.74, 0.78, 1.0), metallic=0.88, roughness=0.22)
    mats = [m_obsidian, m_gold, m_neon_cyan, m_neon_pink, m_neon_gold, m_metal]

    # Main luxury booth chassis + angled front facade
    _box(bm, 1.62, 0.66, 0.96, 0.0, 0.0, 0.48, 0)
    # Top tabletop slab + gold bevel trim
    _box(bm, 1.70, 0.74, 0.05, 0.0, 0.0, 0.985, 0)
    _box(bm, 1.72, 0.76, 0.024, 0.0, 0.0, 1.015, 1)
    # Bottom royal gold plinth frame
    _box(bm, 1.68, 0.72, 0.06, 0.0, 0.0, 0.03, 1)

    # Vertical gold side pillars framing the front LED screen
    _box(bm, 0.045, 0.04, 0.92, -0.78, -0.335, 0.50, 1)
    _box(bm, 0.045, 0.04, 0.92, 0.78, -0.335, 0.50, 1)
    _box(bm, 1.60, 0.035, 0.035, 0.0, -0.338, 0.93, 2)
    _box(bm, 1.60, 0.035, 0.035, 0.0, -0.338, 0.09, 3)

    # 11 Glowing LED Graphic Equalizer Bars across the front facade (-Y faces audience!)
    eq_heights = [0.28, 0.48, 0.66, 0.42, 0.74, 0.58, 0.76, 0.46, 0.64, 0.44, 0.30]
    for i, h in enumerate(eq_heights):
        x = -0.60 + i * 0.12
        mi = 2 if i % 3 == 0 else (3 if i % 3 == 1 else 4)
        _box(bm, 0.065, 0.028, h, x, -0.342, 0.14 + h * 0.5, mi)

    # Dual Pro CDJ Turntable Decks + Jog Wheels on top surface (z = 1.028)
    for sx in (-0.42, 0.42):
        _box(bm, 0.38, 0.42, 0.05, sx, -0.02, 1.045, 0)
        _cyl(bm, 0.135, 0.135, 0.028, 24, sx, -0.04, 1.078, 5)
        _cyl(bm, 0.142, 0.142, 0.012, 24, sx, -0.04, 1.072, 2 if sx < 0 else 3)
        _cyl(bm, 0.045, 0.045, 0.032, 16, sx, -0.04, 1.084, 0)

    # Center 4-Channel DJ Mixer + Glowing Pads
    _box(bm, 0.36, 0.42, 0.055, 0.0, -0.02, 1.048, 0)
    for ch in range(4):
        fx = -0.11 + ch * 0.073
        _box(bm, 0.016, 0.09, 0.014, fx, 0.04, 1.082, 5)
        _box(bm, 0.026, 0.014, 0.022, fx, 0.02 + (ch % 2) * 0.03, 1.092, 4)
        _box(bm, 0.022, 0.10, 0.008, fx, -0.11, 1.080, 2 if ch < 2 else 3)

    # Tilted DJ Laptop Stand on far right of console
    _box(bm, 0.24, 0.18, 0.016, 0.68, 0.10, 1.13, 5)
    _box(bm, 0.22, 0.014, 0.15, 0.68, 0.02, 1.21, 2)

    bmesh.ops.recalc_face_normals(bm, faces=bm.faces)
    mesh = bpy.data.meshes.new("RoyalDjBooth")
    bm.to_mesh(mesh)
    bm.free()
    for m in mats:
        mesh.materials.append(m)
    obj = bpy.data.objects.new("RoyalDjBooth", mesh)
    bpy.context.collection.objects.link(obj)
    out_path = os.path.join(OUT_PROPS, "dj_booth.glb")
    bpy.ops.export_scene.gltf(filepath=out_path, export_format="GLB", export_yup=True)
    print(f"[PROP] dj_booth.glb -> {os.path.getsize(out_path)/1024:.1f} KB")


def build_serving_tray():
    """
    Origin (0, 0, 0) sits right on the Waiter's upturned palm (glTF +Y up).
    Diameter = 0.40m gleaming silver tray + domed gourmet cloche + ruby wine carafe!
    """
    bpy.ops.wm.read_factory_settings(use_empty=True)
    bm = bmesh.new()

    m_silver = _mat("Tray_Silver", (0.90, 0.91, 0.94, 1.0), metallic=0.95, roughness=0.14)
    m_gold = _mat("Tray_Gold", (0.94, 0.78, 0.32, 1.0), metallic=0.92, roughness=0.18)
    m_cloche = _mat("Tray_Cloche", (0.94, 0.94, 0.96, 1.0), metallic=0.96, roughness=0.10)
    m_bottle = _mat("Tray_WineBottle", (0.14, 0.03, 0.05, 1.0), metallic=0.15, roughness=0.12)
    mats = [m_silver, m_gold, m_cloche, m_bottle]

    # Round silver platter + raised gold lip
    _cyl(bm, 0.21, 0.22, 0.014, 28, 0.0, 0.0, 0.008, 0)
    _cyl(bm, 0.222, 0.225, 0.012, 28, 0.0, 0.0, 0.018, 1)

    # Domed gourmet banquet cloche cover slightly off-center + gold top finial knob
    rings = []
    segs = 22
    profile = [(0.016, 0.135), (0.045, 0.132), (0.085, 0.116), (0.118, 0.086), (0.138, 0.045), (0.148, 0.006)]
    for z, r in profile:
        rings.append([bm.verts.new((-0.03 + r * math.cos(2 * math.pi * i / segs), r * math.sin(2 * math.pi * i / segs), z)) for i in range(segs)])
    for j in range(len(rings) - 1):
        for i in range(segs):
            f = bm.faces.new((rings[j][i], rings[j][(i + 1) % segs], rings[j + 1][(i + 1) % segs], rings[j + 1][i]))
            f.material_index = 2
    _cyl(bm, 0.018, 0.014, 0.022, 14, -0.03, 0.0, 0.158, 1)

    # Vintage wedding champagne/wine bottle beside cloche
    _cyl(bm, 0.034, 0.034, 0.13, 18, 0.125, 0.02, 0.080, 3)
    _cyl(bm, 0.034, 0.014, 0.055, 18, 0.125, 0.02, 0.172, 3)
    _cyl(bm, 0.014, 0.013, 0.055, 16, 0.125, 0.02, 0.225, 1)

    bmesh.ops.recalc_face_normals(bm, faces=bm.faces)
    mesh = bpy.data.meshes.new("BanquetServingTray")
    bm.to_mesh(mesh)
    bm.free()
    for m in mats:
        mesh.materials.append(m)
    obj = bpy.data.objects.new("BanquetServingTray", mesh)
    bpy.context.collection.objects.link(obj)
    out_path = os.path.join(OUT_PROPS, "serving_tray.glb")
    bpy.ops.export_scene.gltf(filepath=out_path, export_format="GLB", export_yup=True)
    print(f"[PROP] serving_tray.glb -> {os.path.getsize(out_path)/1024:.1f} KB")


def build_pro_dslr_camera():
    """
    Professional Full-Frame Wedding DSLR Camera + 70-200mm Telephoto Lens + Top Speedlight Flash!
    Origin (0, 0, 0) sits at center of camera body.
    Lens aims toward -Y in Blender (+Z in glTF, character forward!), +Z is Up in Blender (+Y in glTF).
    """
    bpy.ops.wm.read_factory_settings(use_empty=True)
    bm = bmesh.new()

    m_body = _mat("Cam_MagnesiumBlack", (0.028, 0.028, 0.032, 1.0), metallic=0.35, roughness=0.34)
    m_grip = _mat("Cam_RubberGrip", (0.018, 0.018, 0.020, 1.0), metallic=0.02, roughness=0.72)
    m_metal = _mat("Cam_BrushedMetal", (0.72, 0.74, 0.78, 1.0), metallic=0.92, roughness=0.20)
    m_red_ring = _mat("Cam_RedLRing", (0.86, 0.08, 0.08, 1.0), metallic=0.45, roughness=0.22, emission_rgb=(0.65, 0.06, 0.06), emission_strength=0.22)
    m_glass = _mat("Cam_LensSapphire", (0.04, 0.12, 0.28, 1.0), metallic=0.65, roughness=0.05, emission_rgb=(0.08, 0.22, 0.45), emission_strength=0.28)
    m_flash = _mat("Cam_SpeedlightDiffuser", (0.98, 0.96, 0.90, 1.0), metallic=0.05, roughness=0.14, emission_rgb=(1.0, 0.97, 0.88), emission_strength=0.75)
    m_lcd = _mat("Cam_RearLcd", (0.14, 0.20, 0.28, 1.0), metallic=0.10, roughness=0.12, emission_rgb=(0.24, 0.36, 0.50), emission_strength=0.42)
    mats = [m_body, m_grip, m_metal, m_red_ring, m_glass, m_flash, m_lcd]

    # 1. Main Full-Frame DSLR Body + Ergonomic Right-Hand Grip (Blender -X is photographer's right!)
    _box(bm, 0.154, 0.068, 0.116, 0.0, 0.0, 0.0, 0)
    # Right-hand vertical grip bulge + silver mode dial + red-ring shutter button
    _box(bm, 0.038, 0.082, 0.114, -0.064, -0.012, -0.002, 1)
    _cyl(bm, 0.013, 0.013, 0.014, 16, -0.052, -0.022, 0.064, 2)
    _cyl(bm, 0.009, 0.009, 0.009, 14, -0.062, -0.032, 0.064, 3)
    # Left mode dial
    _cyl(bm, 0.014, 0.014, 0.015, 16, 0.048, -0.004, 0.064, 2)

    # 2. Pentaprism Viewfinder Housing + Eyepiece (+Y rear toward eye!)
    _box(bm, 0.064, 0.064, 0.034, 0.0, 0.002, 0.070, 0)
    _box(bm, 0.032, 0.022, 0.024, 0.0, 0.038, 0.066, 1)
    # Glowing rear LCD monitor facing photographer (+Y)
    _box(bm, 0.082, 0.006, 0.058, 0.008, 0.035, -0.012, 6)

    # 3. Hot-Shoe Mounted Pro Speedlight Flash Unit on top of pentaprism!
    _box(bm, 0.038, 0.032, 0.012, 0.0, 0.002, 0.092, 2)
    _box(bm, 0.056, 0.046, 0.072, 0.0, 0.000, 0.132, 0)
    _box(bm, 0.068, 0.058, 0.044, 0.0, -0.018, 0.184, 0)
    # Glowing frosted white flash diffuser window pointing straight forward (-Y)!
    _box(bm, 0.058, 0.010, 0.034, 0.0, -0.048, 0.184, 5)

    # 4. Pro 70-200mm Telephoto Lens Barrel along -Y (rotate cylinders +90° around X!)
    def _lens_cyl(r1, r2, length, y_center, mat_i, segs=24, cap=True):
        ret = bmesh.ops.create_cone(
            bm, cap_ends=cap, cap_tris=False, segments=segs,
            radius1=r1, radius2=r2, depth=length,
            matrix=Matrix.Translation((0.0, y_center, -0.004)) @ Matrix.Rotation(math.pi * 0.5, 4, "X")
        )
        for v in ret["verts"]:
            for f in v.link_faces:
                f.material_index = mat_i

    _lens_cyl(0.042, 0.042, 0.018, -0.040, 2)  # Chrome lens mount ring
    _lens_cyl(0.040, 0.042, 0.052, -0.074, 0)  # Rear lens barrel
    _lens_cyl(0.043, 0.043, 0.038, -0.118, 1)  # Ribbed zoom grip ring
    _lens_cyl(0.042, 0.045, 0.034, -0.152, 0)  # Mid lens barrel
    _lens_cyl(0.047, 0.047, 0.010, -0.172, 3)  # Iconic Red Luxury L-Series Ring!
    _lens_cyl(0.046, 0.052, 0.038, -0.194, 1, cap=False)  # Open Hollow Flared Lens Hood!
    _lens_cyl(0.039, 0.039, 0.008, -0.179, 4)  # Deep Sapphire Front Optical Glass Element (visible inside hood!)
    _lens_cyl(0.016, 0.016, 0.004, -0.184, 5)  # Subtle Optical Glass Specular Reflection Core

    bmesh.ops.recalc_face_normals(bm, faces=bm.faces)
    mesh = bpy.data.meshes.new("ProWeddingDSLR")
    bm.to_mesh(mesh)
    bm.free()
    for m in mats:
        mesh.materials.append(m)
    obj = bpy.data.objects.new("ProWeddingDSLR", mesh)
    bpy.context.collection.objects.link(obj)
    out_path = os.path.join(OUT_PROPS, "pro_dslr_camera.glb")
    bpy.ops.export_scene.gltf(filepath=out_path, export_format="GLB", export_yup=True)
    print(f"[PROP] pro_dslr_camera.glb -> {os.path.getsize(out_path)/1024:.1f} KB")


def build_wireless_mic():
    """
    Luxury Stage Wireless Microphone for Ceremony MC!
    Origin (0, 0, 0) at hand grip center, capsule top along +Z (Blender) -> +Y (glTF).
    """
    bpy.ops.wm.read_factory_settings(use_empty=True)
    bm = bmesh.new()

    m_handle = _mat("Mic_Obsidian", (0.032, 0.032, 0.038, 1.0), metallic=0.45, roughness=0.28)
    m_gold = _mat("Mic_GoldRing", (0.94, 0.78, 0.34, 1.0), metallic=0.92, roughness=0.16)
    m_grille = _mat("Mic_SilverMesh", (0.86, 0.87, 0.90, 1.0), metallic=0.95, roughness=0.22)
    m_led = _mat("Mic_PowerLed", (0.12, 0.95, 0.45, 1.0), metallic=0.10, roughness=0.15, emission_rgb=(0.14, 0.98, 0.48), emission_strength=1.5)
    mats = [m_handle, m_gold, m_grille, m_led]

    _cyl(bm, 0.015, 0.018, 0.19, 18, 0.0, 0.0, 0.0, 0)
    _cyl(bm, 0.019, 0.019, 0.012, 18, 0.0, 0.0, 0.088, 1)
    _cyl(bm, 0.016, 0.016, 0.010, 18, 0.0, 0.0, -0.092, 1)
    _box(bm, 0.008, 0.006, 0.014, 0.0, -0.018, 0.020, 3)
    # Rounded capsule grille sphere
    cap = bmesh.ops.create_uvsphere(bm, u_segments=18, v_segments=12, radius=0.027, matrix=Matrix.Translation((0.0, 0.0, 0.118)))
    for v in cap["verts"]:
        for f in v.link_faces:
            f.material_index = 2
    _cyl(bm, 0.0275, 0.0275, 0.006, 18, 0.0, 0.0, 0.118, 1)

    bmesh.ops.recalc_face_normals(bm, faces=bm.faces)
    mesh = bpy.data.meshes.new("WirelessStageMic")
    bm.to_mesh(mesh)
    bm.free()
    for m in mats:
        mesh.materials.append(m)
    obj = bpy.data.objects.new("WirelessStageMic", mesh)
    bpy.context.collection.objects.link(obj)
    out_path = os.path.join(OUT_PROPS, "wireless_mic.glb")
    bpy.ops.export_scene.gltf(filepath=out_path, export_format="GLB", export_yup=True)
    print(f"[PROP] wireless_mic.glb -> {os.path.getsize(out_path)/1024:.1f} KB")


if __name__ == "__main__":
    build_dj_booth()
    build_serving_tray()
    build_pro_dslr_camera()
    build_wireless_mic()
    print("[DONE PROPS] DJ Booth, Serving Tray, Pro DSLR Camera & Wireless Mic built!")
