"""
Luxury 5-Star Wedding Photobooth Studio & Architecturally Accurate Gallery Easels (Blender 5.2 LTS).
100% Pure 3D Geometry + Procedural PBR Materials + Couple-Synced Wedding Photo Slots:
  1. Fixes ALL 4 Outdoor Plaza Wedding Portrait Easels (Plaza_GrandPortrait_L1/L2/R1/R2):
     - Angles portraits invitingly inward toward guests walking along the central red carpet.
     - Replaces broken/inverted single back-sticks with museum-grade 3-Legged 24K Gold Tripod
       A-Frame Easels where the rear kickstand is firmly hinged to the UPPER BACK of the frame
       and splays cleanly BACKWARD (+Y local) onto the granite floor behind the frame!
     - Pulls ALL buried picture-light bars (Plaza, Foyer, Hall, Stage) cleanly IN FRONT of each
       wedding portrait (`+sin(yaw)*dist` instead of inverted `-sin(yaw)*dist`).
  2. Upgrades the Foyer Photobooth Riser (X ∈ [2.95, 8.15], Y ∈ [-17.20, -15.00]) into an
     editorial 5-star Wedding Photo Studio Set cleanly visible inside the DSLR camera frame while
     keeping the multi-guest standing area (X ∈ [3.9, 7.1], Y ∈ [-17.6, -16.4]) 100% open:
     - Luminous Pearl-Ivory Calacatta Marble Riser + Warm Champagne LED Perimeter Strip
     - Grand Double-Ring 24K Golden Floral & Fairy-Light Wedding Arch + Elevated Couple Monogram
     - 3 Illuminated Luxury Wedding Portrait Easels + 1 Tabletop Portrait on Fluted Marble Pedestal
       bound to Mat_Couple_Canvas & Mat_Wedding_Photo_01/03/05 (auto-syncs couple's uploaded photos!)
     - Sculpted 3D Illuminated Champagne-Gold "LOVE" Marquee Sign with glowing warm bulbs
     - Fluted Ivory-Marble & 24K Gold Floral Pedestals + 6 Crystal Glass Hurricane Pillar Candles
     - Golden Crystal Fairy-Light Curtain along the right burgundy velvet wing + 3D Rose Accents
"""

import math
import bpy
import bmesh
import numpy as np
from mathutils import Vector, Matrix

from wedding_assets_builder import (
    _finalize_bmesh_obj,
    _bm_add_box,
    _bm_add_cyl,
    _bm_add_lathe,
    _bm_add_tube_along_points,
)


def _local_to_world(lx, ly, yaw_rad, u, v, z):
    """Maps portrait-local (u=right, v=back[+]/front[-], z=worldZ) to Blender world (x, y, z)."""
    cy = math.cos(yaw_rad)
    sy = math.sin(yaw_rad)
    return (
        lx + u * cy - v * sy,
        ly + u * sy + v * cy,
        z,
    )


def _bm_add_segment_rod(bm, p0, p1, r0, r1=None, segs=8, mat_idx=0):
    """Builds a crisp cylindrical 3D rod/tube from exact world start p0 to exact world end p1."""
    if r1 is None:
        r1 = r0
    _bm_add_tube_along_points(bm, [p0, p1], [r0, r1], segs=segs, mat_idx=mat_idx)


def _bm_add_aframe_tripod_easel(bm, lx, ly, lz, yaw_rad, width, height, z_floor=0.0, mat_gold=0, mat_bulb=1, include_piclight=True):
    """
    Appends a 100% physically accurate 3-Legged 24K Gold Gallery Tripod A-Frame Easel
    strictly BEHIND the portrait frame (local +v) with rear kickstand hinged at the UPPER BACK
    and splaying cleanly backward onto the floor — NEVER reversed or floating!
    """
    pt = lambda u, v, z: _local_to_world(lx, ly, yaw_rad, u, v, z)

    z_bot = lz - height * 0.5
    z_top = lz + height * 0.5
    z_ledge = z_bot - 0.032
    z_crest = z_top + 0.14
    rear_splay = max(0.56, min(0.76, (z_top - z_floor) * 0.31))

    # 1. Two angled front A-frame tripod legs cradling the portrait frame from behind
    u_top = min(width * 0.22, 0.24)
    u_bot = min(width * 0.42, 0.52)
    for side in (-1.0, 1.0):
        p_foot = pt(side * u_bot, 0.032, z_floor + 0.012)
        p_crest = pt(side * u_top, 0.048, z_crest)
        _bm_add_segment_rod(bm, p_foot, p_crest, 0.022, 0.018, segs=10, mat_idx=mat_gold)
        # Decorative brass foot pad on floor & top finial cap
        _bm_add_cyl(bm, 0.036, 0.030, 0.024, segs=10, center=pt(side * u_bot, 0.032, z_floor + 0.012), mat_idx=mat_gold)
        _bm_add_cyl(bm, 0.024, 0.012, 0.055, segs=10, center=pt(side * u_top, 0.048, z_crest + 0.026), mat_idx=mat_gold)

    # 2. Horizontal top & mid-lower crossbars tying the two front legs solidly behind the board
    _bm_add_segment_rod(bm, pt(-u_top - 0.03, 0.048, z_crest - 0.04), pt(u_top + 0.03, 0.048, z_crest - 0.04), 0.016, 0.016, segs=8, mat_idx=mat_gold)
    z_mid_bar = z_floor + (z_ledge - z_floor) * 0.55 if (z_ledge - z_floor) > 0.28 else z_ledge + 0.30
    u_mid = u_bot + (u_top - u_bot) * max(0.0, min(1.0, (z_mid_bar - z_floor) / max(0.1, z_crest - z_floor)))
    _bm_add_segment_rod(bm, pt(-u_mid, 0.040, z_mid_bar), pt(u_mid, 0.040, z_mid_bar), 0.014, 0.014, segs=8, mat_idx=mat_gold)

    # 3. Sculpted lower portrait support ledge with front lip cradling the frame bottom
    rot_z = (0.0, 0.0, yaw_rad)
    _bm_add_box(bm, (width + 0.14, 0.125, 0.036), pt(0.0, 0.006, z_ledge), rot=rot_z, mat_idx=mat_gold)
    _bm_add_box(bm, (width + 0.14, 0.024, 0.052), pt(0.0, -0.048, z_ledge + 0.014), rot=rot_z, mat_idx=mat_gold)

    # 4. REAR KICKSTAND LEG — hinged firmly at UPPER BACK (v=+0.055, z=z_crest-0.06) and splayed BACKWARD to floor (v=+rear_splay, z=z_floor)!
    z_hinge = z_crest - 0.06
    p_rear_top = pt(0.0, 0.056, z_hinge)
    p_rear_foot = pt(0.0, rear_splay, z_floor + 0.012)
    _bm_add_segment_rod(bm, p_rear_top, p_rear_foot, 0.018, 0.021, segs=10, mat_idx=mat_gold)
    # Hinge bracket block at upper back + brass foot pad on floor
    _bm_add_box(bm, (0.075, 0.055, 0.065), pt(0.0, 0.052, z_hinge), rot=rot_z, mat_idx=mat_gold)
    _bm_add_cyl(bm, 0.036, 0.030, 0.024, segs=10, center=p_rear_foot, mat_idx=mat_gold)

    # 5. Horizontal stability tie-strut connecting front frame crossbar cleanly to rear kickstand leg!
    z_tie = z_floor + (z_hinge - z_floor) * 0.34
    t_tie = (z_tie - z_floor) / max(0.1, z_hinge - z_floor)
    v_rear_at_tie = rear_splay * (1.0 - t_tie) + 0.056 * t_tie
    _bm_add_segment_rod(bm, pt(0.0, 0.042, z_tie), pt(0.0, v_rear_at_tie, z_tie), 0.011, 0.011, segs=8, mat_idx=mat_gold)

    # 6. Overhead 24K brass gallery picture-light arm & warm glowing lamp bar strictly IN FRONT (v = -0.15) of photo!
    if include_piclight:
        z_arm = z_top + 0.065
        _bm_add_segment_rod(bm, pt(0.0, 0.020, z_top + 0.02), pt(0.0, 0.020, z_arm), 0.013, 0.013, segs=8, mat_idx=mat_gold)
        _bm_add_segment_rod(bm, pt(0.0, 0.020, z_arm), pt(0.0, -0.155, z_arm), 0.013, 0.012, segs=8, mat_idx=mat_gold)
        bar_half = width * 0.27
        # Slim gold hood above bulb + warm glowing light tube facing down onto portrait
        _bm_add_segment_rod(bm, pt(-bar_half, -0.155, z_arm + 0.014), pt(bar_half, -0.155, z_arm + 0.014), 0.018, 0.018, segs=10, mat_idx=mat_gold)
        _bm_add_segment_rod(bm, pt(-bar_half + 0.01, -0.155, z_arm - 0.004), pt(bar_half - 0.01, -0.155, z_arm - 0.004), 0.015, 0.015, segs=10, mat_idx=mat_bulb)


def _create_framed_wedding_portrait(name, lx, ly, lz, yaw_deg, width, height, photo_mat, mat_gold, mat_ivory, mat_bulb, col, z_floor=0.12, with_easel=True):
    """Creates a museum-grade double-moulded 24K gold framed wedding portrait with cream mat + proper A-frame easel."""
    yaw_rad = math.radians(yaw_deg)
    thickness = 0.052

    # 1. Outer ornate 24K Gold Frame + Recessed Pearl-Ivory Passe-Partout Mat + Proper A-Frame Easel
    bm = bmesh.new()
    mats = [mat_gold, mat_ivory, mat_bulb]
    rot_z = (0.0, 0.0, yaw_rad)
    pt = lambda u, v, z: _local_to_world(lx, ly, yaw_rad, u, v, z)

    # Backing board & stepped gold gallery frame perimeter
    _bm_add_box(bm, (width + 0.12, thickness, height + 0.12), (lx, ly, lz), rot=rot_z, mat_idx=0)
    # Recessed cream-ivory passe-partout gallery mat on front face
    _bm_add_box(bm, (width + 0.05, 0.010, height + 0.05), pt(0.0, -(thickness * 0.5 + 0.001), lz), rot=rot_z, mat_idx=1)
    # 4 Raised outer gold bevel moulding rails framing the mat
    bw = 0.044
    bd = 0.024
    _bm_add_box(bm, (width + 0.14, bd, bw), pt(0.0, -(thickness * 0.5 + 0.006), lz + height * 0.5 + 0.046), rot=rot_z, mat_idx=0)
    _bm_add_box(bm, (width + 0.14, bd, bw), pt(0.0, -(thickness * 0.5 + 0.006), lz - height * 0.5 - 0.046), rot=rot_z, mat_idx=0)
    _bm_add_box(bm, (bw, bd, height + 0.14), pt(-(width * 0.5 + 0.046), -(thickness * 0.5 + 0.006), lz), rot=rot_z, mat_idx=0)
    _bm_add_box(bm, (bw, bd, height + 0.14), pt(+(width * 0.5 + 0.046), -(thickness * 0.5 + 0.006), lz), rot=rot_z, mat_idx=0)

    if with_easel:
        _bm_add_aframe_tripod_easel(
            bm, lx, ly, lz, yaw_rad, width + 0.06, height + 0.06,
            z_floor=z_floor, mat_gold=0, mat_bulb=2, include_piclight=True,
        )
    else:
        # Tabletop frame with tiny folded rear kickstand strictly behind frame (+v)
        _bm_add_segment_rod(bm, pt(0.0, 0.032, lz + height * 0.22), pt(0.0, 0.17, z_floor), 0.009, 0.009, segs=6, mat_idx=0)

    frame_obj = _finalize_bmesh_obj(f"{name}_Frame", bm, mats, col, smooth=True)

    # 2. Dedicated UV-mapped Photo Surface quad cleanly in front of the cream mat (`v = -(thickness*0.5 + 0.009)`)
    mesh = bpy.data.meshes.new(f"{name}_Surface")
    surf = bpy.data.objects.new(f"{name}_Surface", mesh)
    col.objects.link(surf)
    hw, hh = width * 0.5, height * 0.5
    yf = -(thickness * 0.5 + 0.009)
    mesh.from_pydata([(-hw, yf, -hh), (hw, yf, -hh), (hw, yf, hh), (-hw, yf, hh)], [], [(0, 1, 2, 3)])
    uv_l = mesh.uv_layers.new(name="UVMap")
    for i, uv in enumerate([(0, 0), (1, 0), (1, 1), (0, 1)]):
        uv_l.data[i].uv = uv
    mesh.update()
    if photo_mat:
        surf.data.materials.append(photo_mat)
    surf.location = (lx, ly, lz)
    surf.rotation_euler = (0.0, 0.0, yaw_rad)
    return frame_obj, surf


# ==================== 1. FIX ALL REVERSED EASELS & BURIED PICTURE LIGHTS ====================
def fix_all_venue_easels_and_piclights():
    """
    1. Rebuilds all 4 Outdoor Plaza Portrait Easels (Plaza_GrandPortrait_L1/L2/R1/R2) with:
       - Inviting inward-angled yaw (+46°/+40° left, -46°/-40° right) toward red carpet guests,
       - True 3-legged 24K Gold Tripod A-Frame Easels whose rear kickstand leg is properly
         hinged at the UPPER BACK and splayed BACKWARD onto the granite floor!
    2. Fixes buried picture-light bars on Hall_WallPortrait_*, Foyer_GalleryPortrait_* and Stage_GrandPortrait_*.
    """
    col_ent = bpy.data.collections.get("ENTRANCE") or bpy.context.scene.collection
    m_gold = bpy.data.materials.get("Mat_Gold_Brass")
    m_bulb = bpy.data.materials.get("Mat_Chandelier_Bulb")

    plaza_specs = [
        ("Plaza_GrandPortrait_L1", (-6.80, -25.40, 1.30), 46.0, 1.38, 2.04),
        ("Plaza_GrandPortrait_L2", (-6.80, -22.40, 1.30), 40.0, 1.38, 2.04),
        ("Plaza_GrandPortrait_R1", (6.80, -25.40, 1.30), -46.0, 1.38, 2.04),
        ("Plaza_GrandPortrait_R2", (6.80, -22.40, 1.30), -40.0, 1.38, 2.04),
    ]

    bm_easels = bmesh.new()
    fixed_plaza = 0
    for name, (lx, ly, lz), yaw_deg, w, h in plaza_specs:
        yaw_rad = math.radians(yaw_deg)
        # Rotate parent Frame ONLY (child *_Surface inherits exact transform automatically!)
        frame_obj = bpy.data.objects.get(f"{name}_Frame")
        if frame_obj:
            frame_obj.location = (lx, ly, lz)
            frame_obj.rotation_euler = (0.0, 0.0, yaw_rad)
            fixed_plaza += 1

        # Remove broken legacy single-stick easel parts & misaligned piclights
        for suf in ("_EaselPole", "_EaselLedge", "_EaselBackStrut", "_PicLightArm", "_PicLightBar"):
            old = bpy.data.objects.get(f"{name}{suf}")
            if old:
                bpy.data.objects.remove(old, do_unlink=True)

        # Build crisp, architecturally accurate 3-legged A-frame tripod easel + front picture light!
        _bm_add_aframe_tripod_easel(
            bm_easels, lx, ly, lz, yaw_rad, w, h,
            z_floor=0.0, mat_gold=0, mat_bulb=1, include_piclight=True,
        )

    _finalize_bmesh_obj("Plaza_GrandPortrait_AFrameEasels_V2", bm_easels, [m_gold, m_bulb], col_ent, smooth=True)

    # Fix inverted `-sin(yaw)` PicLightBar offsets on Wall / Foyer / Stage portraits (pulls buried bars out in FRONT!)
    fixed_lights = 0
    for obj in bpy.data.objects:
        if not obj.name.endswith("_PicLightBar"):
            continue
        base_name = obj.name[:-len("_PicLightBar")]
        frame = bpy.data.objects.get(f"{base_name}_Frame")
        if not frame:
            continue
        yaw_rad = frame.rotation_euler.z
        lx, ly, lz = frame.location.x, frame.location.y, obj.location.z
        # Local front is (0, -0.12) -> world (+sin(yaw)*0.12, -cos(yaw)*0.12)
        obj.location.x = lx + math.sin(yaw_rad) * 0.12
        obj.location.y = ly - math.cos(yaw_rad) * 0.12
        fixed_lights += 1

    print(f"EASEL_AND_PICLIGHT_FIX_OK fixed_plaza_easels={fixed_plaza} fixed_piclights={fixed_lights}")


# ==================== 2. 5-STAR LUXURY PHOTOBOOTH STUDIO SET ====================
def _build_photobooth_marble_material():
    """Creates a luminous warm pearl-ivory Calacatta marble material with refined champagne veins (no harsh dark specular blotches!)."""
    sz = 512
    yy, xx = np.mgrid[0:sz, 0:sz].astype(np.float32) / float(sz)
    t1 = np.sin((xx * 3.0 + yy * 2.0) * 2.0 * math.pi + np.sin(yy * 4.5 * math.pi) * 1.5)
    t2 = np.sin((xx * 6.0 - yy * 3.8) * 2.0 * math.pi + np.cos(xx * 5.0 * math.pi) * 1.2)
    vein = np.exp(-((t1 * 0.65 + t2 * 0.35) ** 2) * 16.0)
    vein_gold = np.exp(-(((t2 * 0.7 - t1 * 0.3) - 0.22) ** 2) * 38.0)

    alb = np.ones((sz, sz, 4), dtype=np.float32)
    alb[:, :, 0] = 0.965 - 0.085 * vein - 0.035 * vein_gold
    alb[:, :, 1] = 0.942 - 0.105 * vein - 0.055 * vein_gold
    alb[:, :, 2] = 0.900 - 0.145 * vein - 0.095 * vein_gold

    img = bpy.data.images.new(name="tex_photobooth_pearl_marble", width=sz, height=sz, alpha=True, float_buffer=False)
    img.pixels.foreach_set(np.clip(alb, 0.0, 1.0).astype(np.float32).reshape(-1))
    img.pack()

    mat = bpy.data.materials.new(name="Mat_Photobooth_PearlMarble")
    nodes = mat.node_tree.nodes
    nodes.clear()
    out = nodes.new("ShaderNodeOutputMaterial")
    bsdf = nodes.new("ShaderNodeBsdfPrincipled")
    mat.node_tree.links.new(bsdf.outputs["BSDF"], out.inputs["Surface"])

    bsdf.inputs["Base Color"].default_value = (0.96, 0.94, 0.90, 1.0)
    bsdf.inputs["Metallic"].default_value = 0.03
    bsdf.inputs["Roughness"].default_value = 0.42  # Soft luxury satin sheen — zero harsh oval light glare!
    bsdf.inputs["Emission Color"].default_value = (0.98, 0.93, 0.85, 1.0)
    bsdf.inputs["Emission Strength"].default_value = 0.09

    coord = nodes.new("ShaderNodeTexCoord")
    mapping = nodes.new("ShaderNodeMapping")
    mapping.inputs["Scale"].default_value = (2.6, 1.4, 1.0)
    tex = nodes.new("ShaderNodeTexImage")
    tex.image = img
    mat.node_tree.links.new(coord.outputs["UV"], mapping.inputs["Vector"])
    mat.node_tree.links.new(mapping.outputs["Vector"], tex.inputs["Vector"])
    mat.node_tree.links.new(tex.outputs["Color"], bsdf.inputs["Base Color"])
    return mat


def _bm_add_3d_love_marquee(bm, center_xyz, yaw_deg, letter_h, mat_gold=0, mat_bulb=2):
    """Builds a sculpted 3D Champagne-Gold Illuminated 'LOVE' Marquee Sign with glowing warm bulbs!"""
    cx, cy, cz = center_xyz
    yaw_rad = math.radians(yaw_deg)
    pt = lambda u, v, z: _local_to_world(cx, cy, yaw_rad, u, v, cz + z)
    rot_z = (0.0, 0.0, yaw_rad)

    depth = 0.085
    bar = letter_h * 0.165
    lw = letter_h * 0.62
    gap = letter_h * 0.16
    total_w = 4 * lw + 3 * gap

    # Sleek marble-gold base plinth under all 4 letters
    _bm_add_box(bm, (total_w + 0.14, depth + 0.06, 0.036), pt(0.0, 0.0, 0.018), rot=rot_z, mat_idx=mat_gold)

    z0 = 0.036
    # Helper to place a letter stroke box + embedded glowing warm marquee bulbs along its front face!
    def stroke(u_mid, z_mid, su, sz, bulbs_u=1, bulbs_z=1):
        _bm_add_box(bm, (su, depth, sz), pt(u_mid, 0.0, z0 + z_mid), rot=rot_z, mat_idx=mat_gold)
        for bi in range(bulbs_u):
            bu = u_mid if bulbs_u == 1 else (u_mid - su * 0.34 + su * 0.68 * (bi / float(bulbs_u - 1)))
            for bj in range(bulbs_z):
                bz = z_mid if bulbs_z == 1 else (z_mid - sz * 0.36 + sz * 0.72 * (bj / float(bulbs_z - 1)))
                bpos = pt(bu, -(depth * 0.5 + 0.008), z0 + bz)
                _bm_add_lathe(
                    bm,
                    [(0.004, bpos[2] - 0.016), (0.016, bpos[2]), (0.004, bpos[2] + 0.016)],
                    segs=6, center=(bpos[0], bpos[1], 0.0), mat_idx=mat_bulb,
                )

    x_starts = [-total_w * 0.5 + lw * 0.5 + i * (lw + gap) for i in range(4)]

    # 'L'
    xl = x_starts[0]
    stroke(xl - lw * 0.35, letter_h * 0.50, bar, letter_h, 1, 4)
    stroke(xl + lw * 0.06, bar * 0.50, lw * 0.88, bar, 3, 1)

    # 'O' (true sculpted 3D ring + 10 perimeter marquee bulbs!)
    xo = x_starts[1]
    orad = letter_h * 0.43
    n_o = 18
    o_pts = []
    for k in range(n_o + 1):
        ang = (2.0 * math.pi * k) / n_o
        o_pts.append(pt(xo + math.cos(ang) * orad * 0.84, 0.0, z0 + letter_h * 0.50 + math.sin(ang) * orad))
    _bm_add_tube_along_points(bm, o_pts, [bar * 0.55] * len(o_pts), segs=8, mat_idx=mat_gold)
    for k in range(10):
        ang = (2.0 * math.pi * k) / 10.0
        bp = pt(xo + math.cos(ang) * orad * 0.84, -(depth * 0.45), z0 + letter_h * 0.50 + math.sin(ang) * orad)
        _bm_add_lathe(bm, [(0.004, bp[2] - 0.015), (0.015, bp[2]), (0.004, bp[2] + 0.015)], segs=6, center=(bp[0], bp[1], 0.0), mat_idx=mat_bulb)

    # 'V'
    xv = x_starts[2]
    p_vb = pt(xv, 0.0, z0 + bar * 0.55)
    p_vl = pt(xv - lw * 0.40, 0.0, z0 + letter_h - bar * 0.35)
    p_vr = pt(xv + lw * 0.40, 0.0, z0 + letter_h - bar * 0.35)
    _bm_add_segment_rod(bm, p_vl, p_vb, bar * 0.56, bar * 0.52, segs=8, mat_idx=mat_gold)
    _bm_add_segment_rod(bm, p_vr, p_vb, bar * 0.56, bar * 0.52, segs=8, mat_idx=mat_gold)
    for sgn in (-1.0, 1.0):
        for frac in (0.18, 0.52, 0.86):
            bp = pt(xv + sgn * lw * 0.40 * frac, -(depth * 0.45), z0 + bar * 0.55 + (letter_h - bar * 0.90) * frac)
            _bm_add_lathe(bm, [(0.004, bp[2] - 0.015), (0.015, bp[2]), (0.004, bp[2] + 0.015)], segs=6, center=(bp[0], bp[1], 0.0), mat_idx=mat_bulb)

    # 'E'
    xe = x_starts[3]
    stroke(xe - lw * 0.35, letter_h * 0.50, bar, letter_h, 1, 4)
    stroke(xe + lw * 0.06, letter_h - bar * 0.50, lw * 0.86, bar, 3, 1)
    stroke(xe + lw * 0.02, letter_h * 0.50, lw * 0.74, bar * 0.92, 2, 1)
    stroke(xe + lw * 0.06, bar * 0.50, lw * 0.86, bar, 3, 1)


def _bm_add_hurricane_candle(bm, cx, cy, z_base, glass_h, radius, mat_gold=0, mat_wax=1, mat_bulb=2, mat_glass=3):
    """Adds a luxury 24K gold-rimmed crystal pillar candle stand with visible ivory wax pillar & warm glowing flame."""
    # Sculpted 24K gold pedestal base & slender stem ring
    _bm_add_cyl(bm, radius + 0.020, radius + 0.026, 0.020, segs=14, center=(cx, cy, z_base + 0.010), mat_idx=mat_gold)
    _bm_add_cyl(bm, radius * 0.42, radius * 0.56, 0.036, segs=12, center=(cx, cy, z_base + 0.036), mat_idx=mat_gold)
    # Frosted crystal lower chalice cup (stops cleanly below wax rim so wax & flame shine unobstructed!)
    cup_h = glass_h * 0.54
    _bm_add_cyl(bm, radius, radius * 0.88, cup_h, segs=14, center=(cx, cy, z_base + 0.052 + cup_h * 0.5), mat_idx=mat_glass)
    _bm_add_cyl(bm, radius + 0.008, radius + 0.008, 0.014, segs=14, center=(cx, cy, z_base + 0.052 + cup_h), mat_idx=mat_gold)
    # Tall ivory wax pillar emerging gracefully above the crystal cup
    wax_h = glass_h * 0.88
    _bm_add_cyl(bm, radius * 0.68, radius * 0.70, wax_h, segs=12, center=(cx, cy, z_base + 0.052 + wax_h * 0.5), mat_idx=mat_wax)
    # Bright glowing teardrop candle flame crowning the top of the ivory wax pillar!
    zf = z_base + 0.054 + wax_h
    _bm_add_lathe(
        bm,
        [(0.004, zf), (0.022, zf + 0.028), (0.015, zf + 0.058), (0.003, zf + 0.084)],
        segs=8, center=(cx, cy, 0.0), mat_idx=mat_bulb,
    )


def _bm_add_fluted_marble_pedestal(bm, cx, cy, z_base, height, radius, mat_gold=0, mat_marble=4):
    """Adds a neoclassical fluted ivory-marble & 24K gold luxury studio pedestal."""
    # Stepped square gold & marble plinth base
    _bm_add_box(bm, (radius * 2.45, radius * 2.45, 0.042), (cx, cy, z_base + 0.021), mat_idx=mat_gold)
    _bm_add_box(bm, (radius * 2.15, radius * 2.15, 0.055), (cx, cy, z_base + 0.068), mat_idx=mat_marble)
    # Fluted column core + 8 fine 24K gold vertical flutes
    shaft_h = max(0.20, height - 0.16)
    z_sc = z_base + 0.095 + shaft_h * 0.5
    _bm_add_cyl(bm, radius * 0.92, radius * 0.96, shaft_h, segs=16, center=(cx, cy, z_sc), mat_idx=mat_marble)
    for fi in range(8):
        ang = (2.0 * math.pi * fi) / 8.0
        fx = cx + math.cos(ang) * (radius * 0.94)
        fy = cy + math.sin(ang) * (radius * 0.94)
        _bm_add_cyl(bm, 0.011, 0.011, shaft_h - 0.04, segs=6, center=(fx, fy, z_sc), mat_idx=mat_gold)
    # Capital ring & top marble/gold platter
    _bm_add_box(bm, (radius * 2.20, radius * 2.20, 0.045), (cx, cy, z_base + height - 0.045), mat_idx=mat_marble)
    _bm_add_box(bm, (radius * 2.38, radius * 2.38, 0.026), (cx, cy, z_base + height - 0.013), mat_idx=mat_gold)


def build_luxury_photobooth_studio(new_mats, proto_floral_mesh):
    """
    Transforms the Foyer Right Photobooth Riser into an editorial 5-star Wedding Photo Studio Set
    with framed couple wedding portraits, a grand double-ring 24K golden floral & fairy-light arch,
    elevated couple monogram, 3D illuminated LOVE sign, fluted marble pedestals & crystal candles!
    """
    col_ent = bpy.data.collections.get("ENTRANCE") or bpy.context.scene.collection
    col_fl = bpy.data.collections.get("FLOWERS") or col_ent
    col_lgt = bpy.data.collections.get("LIGHTING") or col_ent

    m_gold = bpy.data.materials.get("Mat_Gold_Brass")
    m_ivory = bpy.data.materials.get("Mat_Ivory_Silk") or bpy.data.materials.get("Mat_Porcelain")
    m_bulb = bpy.data.materials.get("Mat_Chandelier_Bulb")
    m_glow = bpy.data.materials.get("Mat_Monogram_Glow")
    m_crystal = bpy.data.materials.get("Mat_Crystal_Glass")
    m_foliage = bpy.data.materials.get("Mat_Foliage_Green")
    m_pearl = new_mats.get("Pearl_Pilaster") or m_ivory
    m_pb_marble = _build_photobooth_marble_material()

    # 1. Upgrade Photobooth Riser surface to Luminous Pearl-Ivory Calacatta Marble & tuck Gold Trim cleanly around sides!
    #    (CRITICAL: Photobooth_RiserGoldTrim previously had top Z=0.13m > Riser top Z=0.12m, covering the marble with brown-gold brass!)
    riser = bpy.data.objects.get("Photobooth_VelvetRiser")
    if riser and riser.type == "MESH" and riser.data:
        if len(riser.data.materials) == 0:
            riser.data.materials.append(m_pb_marble)
        else:
            riser.data.materials[0] = m_pb_marble
    riser_trim = bpy.data.objects.get("Photobooth_RiserGoldTrim")
    if riser_trim:
        riser_trim.location.z = 0.088

    # 2. Elevate Couple Monogram (Foyer_Photobooth_NT) from hip height (Z=0.86m) cleanly into the Golden Arch crown (Z=2.44m)!
    nt_obj = bpy.data.objects.get("Foyer_Photobooth_NT")
    if nt_obj:
        nt_obj.location = (5.55, -15.17, 2.44)
        nt_obj.rotation_euler = (0.0, 0.0, math.radians(-3.0))

    # 3. Harmonize existing Song Hỷ ('囍') & Floral Tower so they frame left & outer-right cleanly without clipping portraits!
    sh_obj = bpy.data.objects.get("Foyer_True3D_SongHy")
    if sh_obj:
        sh_obj.location = (4.34, -15.52, 0.64)
        sh_obj.rotation_euler = (0.0, 0.0, math.radians(-8.0))
        sh_obj.scale = (0.68, 0.68, 0.68)

    fl_tower = bpy.data.objects.get("Photobooth_FloralTower_L")
    if fl_tower:
        fl_tower.location = (8.18, -15.26, 0.12)
        fl_tower.scale = (0.98, 0.98, 0.96)

    # Neatly nestle the 3 existing floor rose bouquets along the Golden Arch base & backdrop line
    for name_r, new_loc, new_sc in (
        ("Photobooth_FloorRose_45", (4.70, -15.24, 0.22), (1.02, 0.82, 0.82)),
        ("Photobooth_FloorRose_56", (5.55, -15.18, 0.22), (1.10, 0.85, 0.85)),
        ("Photobooth_FloorRose_67", (6.40, -15.24, 0.22), (1.02, 0.82, 0.82)),
    ):
        ro = bpy.data.objects.get(name_r)
        if ro:
            ro.location = new_loc
            ro.scale = new_sc

    # 4. BUILD MAIN SCULPTED STUDIO ARCHITECTURE:
    #    - Grand Double-Ring 24K Golden Floral & Fairy-Light Wedding Arch (X=5.55, Y=-15.22, Z=0.12..3.06m)
    #    - Warm Champagne LED Perimeter Rim around Photobooth Riser
    #    - 2 Fluted Ivory-Marble & 24K Gold Pedestals
    #    - 3D Illuminated Champagne-Gold "LOVE" Marquee Sign
    #    - 6 Glowing Glass Hurricane Pillar Candles
    #    - Sparkling Vertical Golden Crystal Fairy-Light Curtain along the Right Burgundy Velvet Wing!
    m_crimson = bpy.data.materials.get("Mat_Crimson_Velvet") or bpy.data.materials.get("Mat_Velvet_Burgundy") or m_gold
    bm_studio = bmesh.new()
    studio_mats = [
        m_gold,      # 0: Brushed 24K Gold
        m_ivory,     # 1: Ivory Wax / Silk
        m_bulb,      # 2: Warm Glowing Bulbs / Flames / Fairy Drops
        m_crystal,   # 3: Hurricane Crystal Glass Sleeves
        m_pearl,     # 4: Fluted Pearl-Marble Pedestals & Arch Plinths
        m_glow,      # 5: Warm Champagne LED Halo & Riser Rim
        m_foliage,   # 6: Delicate Arch Garland Vines
        m_crimson,   # 7: Royal Crimson-Velvet Monogram Seal Backing (high-contrast pop against snow-white Phoenix!)
    ]

    # 4A. Grand Double-Ring 24K Golden Arch (anchored firmly on twin marble plinths at Z=0.12m, towering to Z=3.18m!)
    arch_cx, arch_cy, arch_cz = 5.55, -15.18, 1.54
    r_outer, r_inner, r_led = 1.64, 1.50, 1.57
    # Sculpted Royal Crimson-Velvet & 24K Gold Circular Crest Backing Plaque directly behind the couple's glowing Monogram (Z=2.44m)!
    _bm_add_cyl(bm_studio, 0.44, 0.44, 0.022, segs=32, center=(5.55, -15.135, 2.44), rot=(math.radians(90.0), 0.0, math.radians(-3.0)), mat_idx=7)
    # Delicate 24K gold circular bezel ring + suspension rod tying crest medallion cleanly to top of Golden Arch!
    med_pts = []
    for mk in range(33):
        ang = (2.0 * math.pi * mk) / 32.0
        med_pts.append((5.55 + math.cos(ang) * 0.455, -15.148, 2.44 + math.sin(ang) * 0.455))
    _bm_add_tube_along_points(bm_studio, med_pts, [0.018] * len(med_pts), segs=8, mat_idx=0)
    _bm_add_segment_rod(bm_studio, (5.55, -15.15, 2.895), (5.55, -15.18, 3.04), 0.012, 0.012, segs=6, mat_idx=0)
    # Arc sweep from -58° (right foot on riser at Z=0.14m) through +90° (top crown at Z=3.06m) to +238° (left foot on riser at Z=0.14m)
    n_arc = 44
    ang_start = math.radians(-58.0)
    ang_end = math.radians(238.0)
    pts_outer, pts_inner, pts_led = [], [], []
    for k in range(n_arc + 1):
        ang = ang_start + (ang_end - ang_start) * (k / float(n_arc))
        ca, sa = math.cos(ang), math.sin(ang)
        pts_outer.append((arch_cx + ca * r_outer, arch_cy, arch_cz + sa * r_outer))
        pts_inner.append((arch_cx + ca * r_inner, arch_cy, arch_cz + sa * r_inner))
        pts_led.append((arch_cx + ca * r_led, arch_cy - 0.015, arch_cz + sa * r_led))

    _bm_add_tube_along_points(bm_studio, pts_outer, [0.032] * len(pts_outer), segs=10, mat_idx=0)
    _bm_add_tube_along_points(bm_studio, pts_inner, [0.020] * len(pts_inner), segs=8, mat_idx=0)
    _bm_add_tube_along_points(bm_studio, pts_led, [0.014] * len(pts_led), segs=8, mat_idx=5)

    # Radial 24K gold lattice spokes uniting outer & inner arch rings every 20°!
    for k in range(0, n_arc + 1, 3):
        _bm_add_segment_rod(bm_studio, pts_inner[k], pts_outer[k], 0.010, 0.010, segs=6, mat_idx=0)

    # Sculpted twin marble-gold anchor plinths grounding left & right feet of the Golden Arch on the riser (Z=0.12m)
    for foot_pt in (pts_outer[0], pts_outer[-1]):
        _bm_add_box(bm_studio, (0.34, 0.28, 0.08), (foot_pt[0], arch_cy, 0.16), mat_idx=4)
        _bm_add_box(bm_studio, (0.38, 0.32, 0.025), (foot_pt[0], arch_cy, 0.205), mat_idx=0)

    # Delicate hanging golden crystal fairy strands cascading down the UPPER crown of the Golden Arch (clear above heads!)
    for fi in range(11):
        u_f = -1.05 + 2.10 * (fi / 10.0)
        z_arch_top = arch_cz + math.sqrt(max(0.05, r_inner * r_inner - u_f * u_f)) - 0.02
        strand_len = 0.24 + 0.22 * (1.0 - abs(u_f) / 1.15) * (0.65 + 0.35 * math.cos(fi * 1.9))
        # Ensure hanging bulbs stay gracefully high (Z >= 2.35m in center, >= 2.05m at edges)
        z_end = max(2.26 if abs(u_f) < 0.72 else 1.98, z_arch_top - strand_len)
        if z_arch_top - z_end > 0.09:
            sx = arch_cx + u_f
            sy = arch_cy - 0.03
            _bm_add_cyl(bm_studio, 0.003, 0.003, z_arch_top - z_end, segs=4, center=(sx, sy, 0.5 * (z_arch_top + z_end)), mat_idx=0)
            _bm_add_lathe(bm_studio, [(0.004, z_end - 0.022), (0.018, z_end), (0.004, z_end + 0.022)], segs=6, center=(sx, sy, 0.0), mat_idx=2)

    # Soft foliage garland vines hugging both upper shoulders of the Golden Arch
    for ang_a, ang_b in [(math.radians(15.0), math.radians(72.0)), (math.radians(108.0), math.radians(165.0))]:
        vine_pts = []
        for k in range(12):
            ang = ang_a + (ang_b - ang_a) * (k / 11.0)
            vine_pts.append((arch_cx + math.cos(ang) * (r_outer + 0.03), arch_cy - 0.03, arch_cz + math.sin(ang) * (r_outer + 0.03)))
        _bm_add_tube_along_points(bm_studio, vine_pts, [0.030 + 0.012 * math.sin(k * 0.9) for k in range(12)], segs=6, mat_idx=6)

    # 4B. Warm Champagne LED Front & Side Rim Strips along the Photobooth Riser edge!
    _bm_add_box(bm_studio, (5.24, 0.028, 0.024), (5.55, -17.21, 0.105), mat_idx=5)
    _bm_add_box(bm_studio, (0.028, 2.22, 0.024), (2.94, -16.10, 0.105), mat_idx=5)
    _bm_add_box(bm_studio, (0.028, 2.22, 0.024), (8.16, -16.10, 0.105), mat_idx=5)

    # 4C. Two Fluted Ivory-Marble & 24K Gold Luxury Pedestals (zero overlap with portraits or guest pose spots!)
    _bm_add_fluted_marble_pedestal(bm_studio, 3.38, -16.58, 0.12, height=0.62, radius=0.135, mat_gold=0, mat_marble=4)
    _bm_add_fluted_marble_pedestal(bm_studio, 6.62, -15.56, 0.12, height=0.78, radius=0.145, mat_gold=0, mat_marble=4)

    # 4D. Sculpted 3D Illuminated Champagne-Gold "LOVE" Marquee Sign on the right-wing foreground edge (100% clear of pose spots!)
    _bm_add_3d_love_marquee(bm_studio, (7.24, -16.38, 0.12), yaw_deg=-22.0, letter_h=0.36, mat_gold=0, mat_bulb=2)

    # 4E. 6 Glowing Crystal Glass Hurricane Pillar Candles flanking Left & Right corners of the Photobooth Riser!
    candle_specs = [
        # (x, y, z_base, glass_h, radius)
        (3.68, -16.56, 0.12, 0.34, 0.062),
        (3.86, -16.38, 0.12, 0.24, 0.054),
        (3.38, -16.46, 0.74, 0.22, 0.048),  # Perched atop Left Front Fluted Marble Pedestal
        (6.46, -15.58, 0.90, 0.22, 0.048),  # Perched atop Right Fluted Marble Pedestal next to mini photo
        (7.78, -16.56, 0.12, 0.36, 0.066),
        (7.98, -16.38, 0.12, 0.25, 0.054),
    ]
    for cx, cy, zb, gh, cr in candle_specs:
        _bm_add_hurricane_candle(bm_studio, cx, cy, zb, gh, cr, mat_gold=0, mat_wax=1, mat_bulb=2, mat_glass=3)

    # 4F. Sparkling Golden Fairy-Light Bokeh Curtain draping down the Right Burgundy Velvet Wall (X = 8.98, Y = -18.3..-14.6)!
    # Turns the empty dark-red right edge of every DSLR snapshot into a warm, glowing luxury fairy-light backdrop!
    _bm_add_box(bm_studio, (0.04, 3.80, 0.04), (8.98, -16.45, 3.88), mat_idx=0)
    for si in range(13):
        sy = -18.25 + 3.60 * (si / 12.0)
        z_bot_s = 0.65 + 0.32 * abs(math.sin(si * 1.3))
        _bm_add_cyl(bm_studio, 0.0025, 0.0025, 3.88 - z_bot_s, segs=4, center=(8.98, sy, 0.5 * (3.88 + z_bot_s)), mat_idx=0)
        # 5 glowing golden crystal droplets spaced along each fairy-light strand
        for bi in range(5):
            bz = z_bot_s + (3.65 - z_bot_s) * (bi / 4.0) + 0.08 * math.sin(si + bi)
            _bm_add_lathe(
                bm_studio,
                [(0.004, bz - 0.022), (0.019, bz), (0.004, bz + 0.022)],
                segs=6, center=(8.96, sy, 0.0), mat_idx=2,
            )

    _finalize_bmesh_obj("Photobooth_LuxuryStudio_Set_V2", bm_studio, studio_mats, col_ent, smooth=True)

    # 5. THREE GRAND ILLUMINATED WEDDING PORTRAIT EASELS + 1 TABLETOP PORTRAIT (SYNCED TO REAL COUPLE PHOTOS!)
    m_photo_cover = bpy.data.materials.get("Mat_Couple_Canvas")
    m_photo_01 = bpy.data.materials.get("Mat_Wedding_Photo_01") or m_photo_cover
    m_photo_03 = bpy.data.materials.get("Mat_Wedding_Photo_03") or m_photo_cover
    m_photo_05 = bpy.data.materials.get("Mat_Wedding_Photo_05") or m_photo_cover

    # Portrait 1: Right-Center Hero Standing Easel (BIG centerpiece on the right half of every Photobooth photo!)
    _create_framed_wedding_portrait(
        "Photobooth_CouplePortrait_HeroR",
        lx=7.42, ly=-15.72, lz=1.34, yaw_deg=-24.0, width=1.06, height=1.56,
        photo_mat=m_photo_cover, mat_gold=m_gold, mat_ivory=m_ivory, mat_bulb=m_bulb,
        col=col_ent, z_floor=0.12, with_easel=True,
    )
    # Portrait 2: Left-Wing Standing Gallery Easel (balances Song Hỷ & Phoenix tail on the left side!)
    _create_framed_wedding_portrait(
        "Photobooth_CouplePortrait_WingL",
        lx=3.42, ly=-15.72, lz=1.24, yaw_deg=22.0, width=0.84, height=1.24,
        photo_mat=m_photo_01, mat_gold=m_gold, mat_ivory=m_ivory, mat_bulb=m_bulb,
        col=col_ent, z_floor=0.12, with_easel=True,
    )
    # Portrait 3: Far-Right Companion Easel in front of the glowing Fairy-Light Burgundy Curtain!
    _create_framed_wedding_portrait(
        "Photobooth_CouplePortrait_WingR",
        lx=8.44, ly=-16.34, lz=1.24, yaw_deg=-46.0, width=0.90, height=1.32,
        photo_mat=m_photo_03, mat_gold=m_gold, mat_ivory=m_ivory, mat_bulb=m_bulb,
        col=col_ent, z_floor=0.0, with_easel=True,
    )
    # Portrait 4: Petite Tabletop Framed Couple Photo perched gracefully atop the Right Fluted Marble Pedestal!
    _create_framed_wedding_portrait(
        "Photobooth_TabletopPortrait_PedR",
        lx=6.66, ly=-15.56, lz=1.14, yaw_deg=-18.0, width=0.30, height=0.42,
        photo_mat=m_photo_05, mat_gold=m_gold, mat_ivory=m_ivory, mat_bulb=m_bulb,
        col=col_ent, z_floor=0.90, with_easel=False,
    )

    # 6. ZERO-COST GPU-INSTANCED 3D MULTI-PETAL ROSE ARRANGEMENTS CROWNING THE ARCH, PEDESTALS & RISER CORNERS!
    if proto_floral_mesh:
        floral_placements = [
            # Golden Arch asymmetrical crown & shoulder blooms — +X pitch tilts +Z roses cleanly toward -Y (DSLR camera)!
            ("Photobooth_ArchRose_CrownTop", (5.55, -15.22, 3.12), (1.06, 0.88, 0.72), (76.0, 0.0, 0.0)),
            ("Photobooth_ArchRose_UpperR", (6.70, -15.24, 2.68), (1.06, 0.88, 0.76), (72.0, 0.0, -30.0)),
            ("Photobooth_ArchRose_MidR", (7.06, -15.24, 1.94), (0.86, 0.78, 0.68), (68.0, 0.0, -56.0)),
            ("Photobooth_ArchRose_UpperL", (4.40, -15.24, 2.68), (0.98, 0.86, 0.72), (72.0, 0.0, 30.0)),
            # Lush bouquet atop Left Front Fluted Marble Pedestal!
            ("Photobooth_PedestalRose_L", (3.38, -16.64, 0.80), (0.82, 0.78, 0.78), (12.0, 0.0, 25.0)),
            # Romantic corner floral swags anchoring Front-Left & Front-Right corners of the Photobooth Riser!
            ("Photobooth_CornerRose_FL", (3.16, -16.96, 0.22), (0.96, 0.82, 0.82), (10.0, 0.0, 40.0)),
            ("Photobooth_CornerRose_FR", (7.92, -16.88, 0.22), (1.04, 0.84, 0.84), (10.0, 0.0, -35.0)),
            # Floral top-corner accent on the Right-Center Hero Portrait Frame (roses angled toward camera!)
            ("Photobooth_PortraitAccent_HeroR", (7.84, -15.96, 2.06), (0.58, 0.56, 0.50), (66.0, 0.0, -24.0)),
            # Floral top-corner accent on the Left-Wing Portrait Frame (roses angled toward camera!)
            ("Photobooth_PortraitAccent_WingL", (3.08, -15.92, 1.82), (0.52, 0.50, 0.46), (66.0, 0.0, 22.0)),
        ]
        for fname, floc, fsc, frot_deg in floral_placements:
            fo = bpy.data.objects.new(fname, proto_floral_mesh)
            fo.location = floc
            fo.scale = fsc
            fo.rotation_euler = tuple(math.radians(a) for a in frot_deg)
            col_fl.objects.link(fo)

    print("LUXURY_PHOTOBOOTH_STUDIO_V2_BUILT portraits=4 arch_rings=2 candles=6 pedestals=2 marquee=LOVE")
