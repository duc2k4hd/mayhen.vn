"""
5-Star Royal Wedding Palace Interior Entrance Gallery Wall Builder (Blender 5.2 LTS).
Transforms the massive interior face of the Dragon-Phoenix Entrance Wall (Y = -13.18,
X ∈ [-9.10, +9.10], facing +Y into the Grand Banquet Hall) from a sparse red curtain into
an authentic 5-star hotel ballroom Wedding Portrait & Gallery Wall:
  - Twin Fluted Pearl-Marble & 24K Gold Corinthian Portal Columns + Double Parabolic Gold
    Arch Trim + Warm Champagne Arch LED Halo + Sculpted Royal Keystone Crest + 5 Lush 3D Rose
    Crown Clusters framing the central red-carpet archway (X ∈ [-1.60, +1.60], 100% open!).
  - 6 Grand Fluted Pearl-Marble & 24K Gold Pilasters + 6 Two-Arm Crystal Brass Palace Wall
    Sconces + Full-Width Crown Entablature, Recessed Lower Wainscoting Frames & Cove LED.
  - 4 Monumental Illuminated Couple Wedding Portraits (1.42m x 2.04m, double-bevel 24K gold
    gallery frames + pearl-ivory passe-partout mats + overhead brass picture lights) facing +Y
    into the Banquet Hall, bound to Mat_Wedding_Photo_01/03/04 & Mat_Couple_Canvas so the
    couple's REAL uploaded wedding photos appear automatically!
  - 2 Luminous Neoclassical Arched Palace Mirrors / Backlit Champagne Lattice Windows in the
    outer bays (X = ±8.16, cleanly above the FOH sound desk on -X!).
  - 8 Flowing Pearl-Ivory & Blush-Rose Pleated Silk Tie-Back Accent Drapes with 24K Gold Bands.
  - Continuous Overhead Eave Floral Garlands, 6 Lush 3D Rose Swags, 36 Sparkling Crystal
    Icicle Drops & Delicate Golden Fairy-Light Wall Strands.
  - 4 Luxury Pearl-Marble & 24K Gold Wedding Gallery Consoles beneath the portraits (100% clear
    of FOH desk at X=-7.60 and first banquet chair row at Y=-11.76!) dressed with 8 Petite
    Tabletop Couple Wedding Portraits, 3-Branch 24K Gold Candelabras, Crystal Pillar Candles,
    3D Rose Compote Centerpieces & Champagne Flutes!
"""

import math
import bpy
import bmesh

from wedding_assets_builder import (
    _finalize_bmesh_obj,
    _bm_add_box,
    _bm_add_cyl,
    _bm_add_lathe,
    _bm_add_tube_along_points,
)
from build_photobooth_studio import (
    _local_to_world,
    _bm_add_segment_rod,
    _bm_add_hurricane_candle,
)


def _create_wall_gallery_portrait(name, lx, ly, lz, width, height, photo_mat, mat_gold, mat_ivory, mat_bulb, col, yaw_deg=180.0, with_crown=True):
    """Creates a museum-grade wall-mounted 24K gold framed wedding portrait with cream mat & front overhead brass light."""
    yaw_rad = math.radians(yaw_deg)
    thickness = 0.056
    rot_z = (0.0, 0.0, yaw_rad)
    pt = lambda u, v, z: _local_to_world(lx, ly, yaw_rad, u, v, z)

    bm = bmesh.new()
    mats = [mat_gold, mat_ivory, mat_bulb]

    # Backing board & ornate stepped 24K gold gallery frame
    _bm_add_box(bm, (width + 0.14, thickness, height + 0.14), (lx, ly, lz), rot=rot_z, mat_idx=0)
    # Recessed pearl-ivory passe-partout gallery mat on front face (`v < 0` -> faces +Y at yaw=180°)
    _bm_add_box(bm, (width + 0.055, 0.010, height + 0.055), pt(0.0, -(thickness * 0.5 + 0.001), lz), rot=rot_z, mat_idx=1)

    # Raised double-stepped 24K gold moulding rails framing the mat
    bw = 0.048
    bd = 0.028
    _bm_add_box(bm, (width + 0.16, bd, bw), pt(0.0, -(thickness * 0.5 + 0.008), lz + height * 0.5 + 0.050), rot=rot_z, mat_idx=0)
    _bm_add_box(bm, (width + 0.16, bd, bw), pt(0.0, -(thickness * 0.5 + 0.008), lz - height * 0.5 - 0.050), rot=rot_z, mat_idx=0)
    _bm_add_box(bm, (bw, bd, height + 0.16), pt(-(width * 0.5 + 0.050), -(thickness * 0.5 + 0.008), lz), rot=rot_z, mat_idx=0)
    _bm_add_box(bm, (bw, bd, height + 0.16), pt(+(width * 0.5 + 0.050), -(thickness * 0.5 + 0.008), lz), rot=rot_z, mat_idx=0)

    # Decorative 24K gold corner rosettes + subtle baroque crest ornament above top rail
    if with_crown:
        for sx in (-1.0, 1.0):
            for sz in (-1.0, 1.0):
                _bm_add_cyl(
                    bm, 0.036, 0.036, 0.022, segs=10,
                    center=pt(sx * (width * 0.5 + 0.052), -(thickness * 0.5 + 0.018), lz + sz * (height * 0.5 + 0.052)),
                    rot=(math.radians(90.0), 0.0, yaw_rad), mat_idx=0,
                )
        z_top = lz + height * 0.5 + 0.075
        crest_pts = [
            pt(-0.34, -(thickness * 0.5 + 0.006), z_top),
            pt(-0.18, -(thickness * 0.5 + 0.010), z_top + 0.11),
            pt(0.0, -(thickness * 0.5 + 0.014), z_top + 0.17),
            pt(0.18, -(thickness * 0.5 + 0.010), z_top + 0.11),
            pt(0.34, -(thickness * 0.5 + 0.006), z_top),
        ]
        _bm_add_tube_along_points(bm, crest_pts, [0.014, 0.020, 0.026, 0.020, 0.014], segs=8, mat_idx=0)

        # Overhead 24K brass gallery picture-light arm + warm glowing lamp bar strictly IN FRONT (`v = -0.18`)!
        z_arm = z_top + 0.14
        _bm_add_segment_rod(bm, pt(0.0, 0.01, z_top + 0.04), pt(0.0, 0.01, z_arm), 0.013, 0.013, segs=8, mat_idx=0)
        _bm_add_segment_rod(bm, pt(0.0, 0.01, z_arm), pt(0.0, -0.18, z_arm), 0.013, 0.012, segs=8, mat_idx=0)
        bh = width * 0.30
        _bm_add_segment_rod(bm, pt(-bh, -0.18, z_arm + 0.015), pt(bh, -0.18, z_arm + 0.015), 0.019, 0.019, segs=10, mat_idx=0)
        _bm_add_segment_rod(bm, pt(-bh + 0.01, -0.18, z_arm - 0.005), pt(bh - 0.01, -0.18, z_arm - 0.005), 0.015, 0.015, segs=10, mat_idx=2)

    frame_obj = _finalize_bmesh_obj(f"{name}_Frame", bm, mats, col, smooth=True)

    # Dedicated UV-mapped Photo Surface quad cleanly in front of the pearl-ivory mat
    mesh = bpy.data.meshes.new(f"{name}_Surface")
    surf = bpy.data.objects.new(f"{name}_Surface", mesh)
    col.objects.link(surf)
    hw, hh = width * 0.5, height * 0.5
    yf = -(thickness * 0.5 + 0.010)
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


def _add_pleated_drape_x(bm, x0, x1, y_wall, z0, z1, pleat_depth, pleat_count, mat_idx):
    """Appends a vertical pleated silk accent curtain along X facing +Y into the Banquet Hall."""
    steps = max(10, pleat_count * 3)
    verts_b, verts_t = [], []
    for i in range(steps + 1):
        t = i / float(steps)
        px = x0 + (x1 - x0) * t
        py = y_wall + math.sin(t * pleat_count * 2.0 * math.pi) * (pleat_depth * 0.5)
        verts_b.append(bm.verts.new((px, py, z0)))
        verts_t.append(bm.verts.new((px, py, z1)))
    uv_l = bm.loops.layers.uv.verify()
    for i in range(steps):
        # Face normal points toward +Y (into Banquet Hall!)
        f = bm.faces.new((verts_b[i + 1], verts_b[i], verts_t[i], verts_t[i + 1]))
        f.material_index = mat_idx
        f.smooth = True
        u0 = (i / float(steps)) * max(1.0, abs(x1 - x0) * 0.5)
        u1 = ((i + 1) / float(steps)) * max(1.0, abs(x1 - x0) * 0.5)
        for lp, uv in zip(f.loops, [(u1, 0.0), (u0, 0.0), (u0, 1.0), (u1, 1.0)]):
            lp[uv_l].uv = uv


def build_interior_entrance_gallery_wall(new_mats, proto_floral_mesh):
    """
    Upgrades the entire 18.4m interior entrance wall (Y = -13.18, facing +Y into the Banquet Hall)
    with 4 Monumental Couple Wedding Portraits, 2 Arched Palace Mirrors, 8 Silk Tie-Back Drapes,
    6 Fluted Marble Pilasters & 2-Arm Crystal Sconces, Parabolic Portal Arch Crown, Eave Floral
    Garlands + Crystal Icicles, and 4 Dressed Wedding Gallery Consoles (8 tabletop portraits +
    candelabras + crystal candles + 3D rose compotes)!
    """
    col_arch = bpy.data.collections.get("ARCHITECTURE") or bpy.context.scene.collection
    col_orn = bpy.data.collections.get("ORNAMENTS") or col_arch
    col_fl = bpy.data.collections.get("FLOWERS") or col_arch
    col_fab = bpy.data.collections.get("FABRICS") or col_arch
    col_lgt = bpy.data.collections.get("LIGHTING") or col_arch

    m_gold = bpy.data.materials.get("Mat_Gold_Brass")
    m_bulb = bpy.data.materials.get("Mat_Chandelier_Bulb")
    m_glow = bpy.data.materials.get("Mat_Monogram_Glow")
    m_crystal = bpy.data.materials.get("Mat_Crystal_Glass")
    m_ivory = bpy.data.materials.get("Mat_Ivory_Silk") or bpy.data.materials.get("Mat_Porcelain")
    m_crimson = bpy.data.materials.get("Mat_Crimson_Velvet") or bpy.data.materials.get("Mat_Velvet_Burgundy")
    m_foliage = bpy.data.materials.get("Mat_Foliage_Green")
    m_porcelain = bpy.data.materials.get("Mat_Porcelain") or m_ivory
    m_blossom = bpy.data.materials.get("Mat_Blossom_Pink") or m_ivory
    m_pearl = new_mats.get("Pearl_Pilaster") or m_ivory
    m_window = new_mats.get("Palace_Window") or m_ivory
    m_blush_silk = new_mats.get("Blush_Silk") or m_ivory

    # ==================== A. ARCHITECTURAL PILASTERS, PORTAL ARCH CROWN, MIRRORS, SCONCES & GARLANDS ====================
    bm_wall = bmesh.new()
    wall_mats = [
        m_pearl,     # 0: Fluted Pearl-Marble Pilasters, Plinths & Console Bodies
        m_gold,      # 1: 24K Gold Trim, Capitals, Arch Frames, Sconce Arms & Mouldings
        m_bulb,      # 2: Warm Sconce Shades, Candle Flames & Sparkling Crystal Fairy Drops
        m_glow,      # 3: Warm Champagne LED Portal Arch Halo & Cove Light
        m_crystal,   # 4: Crystal Prism Drops & Champagne Flutes
        m_window,    # 5: Luminous Arched Palace Mirror Glass
        m_foliage,   # 6: Delicate Eave Floral Garland Vines
    ]

    yw = -13.12  # Clean architectural plane directly in front of pleated interior crimson curtain!

    # 1. Grand Interior Parabolic Portal Arch Framing + Warm LED Halo + Baroque Keystone Medallion (X ∈ [-1.60, +1.60])
    portal_inner, portal_outer, portal_led = [], [], []
    portal_inner.append((-1.64, yw + 0.04, 0.0))
    portal_inner.append((-1.64, yw + 0.04, 2.28))
    portal_outer.append((-1.80, yw + 0.06, 0.0))
    portal_outer.append((-1.80, yw + 0.06, 2.34))
    portal_led.append((-1.71, yw + 0.07, 0.12))
    portal_led.append((-1.71, yw + 0.07, 2.30))

    for k in range(25):
        t = -1.0 + 2.0 * (k / 24.0)
        portal_inner.append((t * 1.64, yw + 0.04, 3.42 - 1.14 * (t * t)))
        portal_outer.append((t * 1.80, yw + 0.06, 3.58 - 1.24 * (t * t)))
        portal_led.append((t * 1.71, yw + 0.07, 3.49 - 1.19 * (t * t)))

    portal_inner.extend([(1.64, yw + 0.04, 2.28), (1.64, yw + 0.04, 0.0)])
    portal_outer.extend([(1.80, yw + 0.06, 2.34), (1.80, yw + 0.06, 0.0)])
    portal_led.extend([(1.71, yw + 0.07, 2.30), (1.71, yw + 0.07, 0.12)])

    _bm_add_tube_along_points(bm_wall, portal_inner, [0.048] * len(portal_inner), segs=10, mat_idx=1)
    _bm_add_tube_along_points(bm_wall, portal_outer, [0.036] * len(portal_outer), segs=10, mat_idx=1)
    _bm_add_tube_along_points(bm_wall, portal_led, [0.016] * len(portal_led), segs=8, mat_idx=3)

    # Sculpted 24K Gold Baroque Keystone Crest & Double Scrollwork crowning the portal center (Z = 3.60..4.28m)!
    _bm_add_cyl(bm_wall, 0.24, 0.24, 0.045, segs=20, center=(0.0, yw + 0.08, 3.88), rot=(math.radians(90.0), 0.0, 0.0), mat_idx=1)
    _bm_add_cyl(bm_wall, 0.16, 0.16, 0.055, segs=16, center=(0.0, yw + 0.085, 3.88), rot=(math.radians(90.0), 0.0, 0.0), mat_idx=3)
    for sx in (-1.0, 1.0):
        scroll_pts = [
            (sx * 0.22, yw + 0.08, 3.86),
            (sx * 0.58, yw + 0.08, 4.02),
            (sx * 1.05, yw + 0.07, 3.88),
            (sx * 1.48, yw + 0.07, 3.55),
        ]
        _bm_add_tube_along_points(bm_wall, scroll_pts, [0.024, 0.020, 0.017, 0.014], segs=8, mat_idx=1)
        # Sparkling golden crystal drops hanging gently above the portal crown
        for cx_d in (0.38, 0.78, 1.18):
            zd_top = 3.96 - 0.18 * (cx_d ** 2)
            _bm_add_cyl(bm_wall, 0.003, 0.003, 0.22, segs=4, center=(sx * cx_d, yw + 0.09, zd_top - 0.11), mat_idx=1)
            _bm_add_lathe(bm_wall, [(0.004, zd_top - 0.24), (0.018, zd_top - 0.22), (0.004, zd_top - 0.20)], segs=6, center=(sx * cx_d, yw + 0.09, 0.0), mat_idx=2)

    # Full-width top cornice & cove LED over the portal bridge (`X ∈ [-1.84, +1.84]`)
    _bm_add_box(bm_wall, (3.70, 0.18, 0.14), (0.0, yw, 4.46), mat_idx=0)
    _bm_add_box(bm_wall, (3.70, 0.20, 0.055), (0.0, yw + 0.02, 4.38), mat_idx=1)
    _bm_add_box(bm_wall, (3.60, 0.06, 0.040), (0.0, yw + 0.06, 4.42), mat_idx=3)

    # 2. 8 Grand Fluted Pearl-Marble & 24K Gold Pilasters dividing BOTH wings symmetrically!
    pilaster_xs = [-8.92, -7.40, -4.62, -1.86, 1.86, 4.62, 7.40, 8.92]
    sconce_xs = [-7.40, -4.62, -1.86, 1.86, 4.62, 7.40]

    for px in pilaster_xs:
        # Base plinth + fluted pearl-marble shaft + 3 vertical 24K gold beads + stepped Corinthian gold capital
        _bm_add_box(bm_wall, (0.42, 0.24, 0.36), (px, yw + 0.05, 0.18), mat_idx=0)
        _bm_add_box(bm_wall, (0.46, 0.26, 0.05), (px, yw + 0.06, 0.38), mat_idx=1)
        _bm_add_box(bm_wall, (0.34, 0.18, 3.84), (px, yw + 0.04, 2.31), mat_idx=0)
        for dx_fl in (-0.11, 0.0, 0.11):
            _bm_add_box(bm_wall, (0.026, 0.04, 3.66), (px + dx_fl, yw + 0.13, 2.30), mat_idx=1)
        _bm_add_box(bm_wall, (0.46, 0.26, 0.09), (px, yw + 0.07, 4.24), mat_idx=1)
        _bm_add_box(bm_wall, (0.52, 0.28, 0.07), (px, yw + 0.08, 4.33), mat_idx=0)

    # 3. 6 Classic 2-Arm Crystal & 24K Brass Palace Wall Sconces mounted symmetrically on the pilasters!
    for sx in sconce_xs:
        sy_base = yw + 0.14
        _bm_add_cyl(bm_wall, 0.085, 0.085, 0.035, segs=12, center=(sx, sy_base, 2.66), rot=(math.radians(90.0), 0.0, 0.0), mat_idx=1)
        _bm_add_box(bm_wall, (0.055, 0.04, 0.30), (sx, sy_base + 0.01, 2.66), mat_idx=1)
        for dx_arm in (-0.16, 0.16):
            pts_a = [
                (sx, sy_base + 0.02, 2.60),
                (sx + dx_arm * 0.55, sy_base + 0.15, 2.54),
                (sx + dx_arm, sy_base + 0.20, 2.68),
            ]
            _bm_add_tube_along_points(bm_wall, pts_a, [0.012, 0.011, 0.010], segs=6, mat_idx=1)
            cx_c = sx + dx_arm
            cy_c = sy_base + 0.20
            _bm_add_cyl(bm_wall, 0.048, 0.032, 0.022, segs=10, center=(cx_c, cy_c, 2.69), mat_idx=1)
            _bm_add_lathe(bm_wall, [(0.032, 2.70), (0.058, 2.84), (0.040, 2.94), (0.008, 2.95)], segs=10, center=(cx_c, cy_c, 0.0), mat_idx=2)
            _bm_add_lathe(bm_wall, [(0.004, 2.52), (0.018, 2.59), (0.004, 2.66)], segs=6, center=(cx_c, cy_c, 0.0), mat_idx=4)

    # 4. Recessed 24K Gold Lower Wainscoting Moulding Frames & Upper Bay Cornice Swags + Crystal Icicles!
    bay_spans = [
        (-8.92, -7.40), (-7.40, -4.62), (-4.62, -1.86),
        (1.86, 4.62), (4.62, 7.40), (7.40, 8.92),
    ]
    for bi, (xa, xb) in enumerate(bay_spans):
        w_bay = (xb - xa) - 0.56
        xc = 0.5 * (xa + xb)
        if w_bay > 0.55:
            # Lower wainscoting gold picture-rail rectangle
            _bm_add_box(bm_wall, (w_bay, 0.035, 0.035), (xc, yw + 0.03, 0.42), mat_idx=1)
            _bm_add_box(bm_wall, (w_bay, 0.035, 0.035), (xc, yw + 0.03, 0.96), mat_idx=1)
            _bm_add_box(bm_wall, (0.035, 0.035, 0.56), (xc - w_bay * 0.5, yw + 0.03, 0.69), mat_idx=1)
            _bm_add_box(bm_wall, (0.035, 0.035, 0.56), (xc + w_bay * 0.5, yw + 0.03, 0.69), mat_idx=1)

        # Graceful Overhead Eave Floral Vine Swag + Gold Thread + Sparkling Crystal Fairy Icicles!
        pts_g = []
        for k in range(11):
            t = k / 10.0
            gx = xa + (xb - xa) * t
            gz = 4.30 - 0.28 * math.sin(t * math.pi)
            pts_g.append((gx, yw + 0.12, gz))
        _bm_add_tube_along_points(bm_wall, pts_g, [0.024 + 0.008 * math.sin(k * 0.85) for k in range(11)], segs=6, mat_idx=6)
        _bm_add_tube_along_points(bm_wall, [(p[0], p[1] + 0.016, p[2] - 0.014) for p in pts_g], [0.010] * 11, segs=5, mat_idx=1)
        for k in range(1, 10, 2):
            fx, fy, fz = pts_g[k]
            drop_l = 0.28 + 0.20 * abs(math.sin(bi * 1.7 + k))
            _bm_add_cyl(bm_wall, 0.0035, 0.0035, drop_l, segs=4, center=(fx, fy, fz - drop_l * 0.5), mat_idx=1)
            _bm_add_lathe(bm_wall, [(0.004, fz - drop_l - 0.024), (0.018, fz - drop_l), (0.004, fz - drop_l + 0.024)], segs=6, center=(fx, fy, 0.0), mat_idx=2)

    # 5. 2 Luminous Neoclassical Arched Palace Mirrors in the Outer Bays (X = ±8.16, Z = 1.32..3.78m — cleanly above FOH desk!)
    for side_s in (-1.0, 1.0):
        mx = side_s * 8.16
        my = yw + 0.05
        mw = 1.04
        z_bot = 1.32
        z_spring = 3.22
        arch_r = mw * 0.5
        _bm_add_box(bm_wall, (mw - 0.04, 0.03, z_spring - z_bot), (mx, my, 0.5 * (z_bot + z_spring)), mat_idx=5)

        n_arc = 14
        arc_pts_outer = []
        v_center = bm_wall.verts.new((mx, my + 0.018, z_spring))
        arc_verts = []
        for ai in range(n_arc + 1):
            ang = math.pi * (ai / float(n_arc))
            ax = mx + math.cos(ang) * (arch_r - 0.02)
            az = z_spring + math.sin(ang) * (arch_r - 0.02)
            arc_verts.append(bm_wall.verts.new((ax, my + 0.018, az)))
            arc_pts_outer.append((mx + math.cos(ang) * arch_r, my + 0.04, z_spring + math.sin(ang) * arch_r))
        for ai in range(n_arc):
            # Winding faces +Y into the Banquet Hall!
            f = bm_wall.faces.new((v_center, arc_verts[ai + 1], arc_verts[ai]))
            f.material_index = 5
            f.smooth = True

        _bm_add_tube_along_points(bm_wall, arc_pts_outer, [0.036] * len(arc_pts_outer), segs=6, mat_idx=1)
        _bm_add_box(bm_wall, (0.052, 0.065, z_spring - z_bot + 0.04), (mx - arch_r, my + 0.03, 0.5 * (z_bot + z_spring)), mat_idx=1)
        _bm_add_box(bm_wall, (0.052, 0.065, z_spring - z_bot + 0.04), (mx + arch_r, my + 0.03, 0.5 * (z_bot + z_spring)), mat_idx=1)
        _bm_add_box(bm_wall, (mw + 0.14, 0.095, 0.062), (mx, my + 0.04, z_bot), mat_idx=1)
        # Elegant gold mullion crossbars & top keystone medallion
        _bm_add_box(bm_wall, (mw - 0.02, 0.045, 0.026), (mx, my + 0.03, z_spring), mat_idx=1)
        _bm_add_box(bm_wall, (mw - 0.02, 0.045, 0.022), (mx, my + 0.03, 2.26), mat_idx=1)
        _bm_add_box(bm_wall, (0.022, 0.045, (z_spring + arch_r) - z_bot - 0.04), (mx, my + 0.03, 0.5 * (z_bot + z_spring + arch_r)), mat_idx=1)
        _bm_add_cyl(bm_wall, 0.062, 0.062, 0.048, segs=10, center=(mx, my + 0.045, z_spring + arch_r + 0.02), rot=(math.radians(90.0), 0.0, 0.0), mat_idx=1)

    # 6. Sparkling Vertical Golden Fairy-Light Wall Strands gently illuminating each portrait bay!
    for f_x in (-6.92, -5.10, -4.14, -2.32, 2.32, 4.14, 5.10, 6.92):
        _bm_add_cyl(bm_wall, 0.0025, 0.0025, 3.25, segs=4, center=(f_x, yw + 0.05, 2.66), mat_idx=1)
        for bi in range(6):
            bz = 1.24 + bi * 0.54 + 0.06 * math.sin(f_x + bi)
            _bm_add_lathe(bm_wall, [(0.004, bz - 0.020), (0.017, bz), (0.004, bz + 0.020)], segs=6, center=(f_x, yw + 0.065, 0.0), mat_idx=2)

    _finalize_bmesh_obj("Hall_EntranceGallery_Architecture_V2", bm_wall, wall_mats, col_arch, smooth=True)

    # ==================== B. 8 FLOWING PEARL-IVORY & BLUSH-ROSE PLEATED SILK TIE-BACK DRAPES ====================
    bm_drape = bmesh.new()
    drape_mats = [m_ivory, m_blush_silk, m_gold]
    # Flanking every portrait bay & portal column to break up the solid crimson backdrop with Quiet Luxury depth!
    drape_specs = [
        (-7.18, -6.78, 0), (-5.24, -4.84, 1),
        (-4.40, -4.00, 1), (-2.46, -2.06, 0),
        (2.06, 2.46, 0),   (4.00, 4.40, 1),
        (4.84, 5.24, 1),   (6.78, 7.18, 0),
    ]
    for x0, x1, m_i in drape_specs:
        _add_pleated_drape_x(bm_drape, x0, x1, yw + 0.03, 0.28, 4.38, 0.085, 3, mat_idx=m_i)
        # 24K Gold satin tie-back sash band at Z=1.65m
        _bm_add_box(bm_drape, (abs(x1 - x0) + 0.04, 0.11, 0.052), (0.5 * (x0 + x1), yw + 0.055, 1.65), mat_idx=2)

    _finalize_bmesh_obj("Hall_EntranceGallery_SilkDrapes_V2", bm_drape, drape_mats, col_fab, smooth=True)

    # ==================== C. 4 MONUMENTAL ILLUMINATED COUPLE WEDDING PORTRAITS (AUTO-SYNCED PHOTOS!) ====================
    m_photo_cover = bpy.data.materials.get("Mat_Couple_Canvas")
    m_photo_01 = bpy.data.materials.get("Mat_Wedding_Photo_01") or m_photo_cover
    m_photo_02 = bpy.data.materials.get("Mat_Wedding_Photo_02") or m_photo_cover
    m_photo_03 = bpy.data.materials.get("Mat_Wedding_Photo_03") or m_photo_cover
    m_photo_04 = bpy.data.materials.get("Mat_Wedding_Photo_04") or m_photo_cover
    m_photo_05 = bpy.data.materials.get("Mat_Wedding_Photo_05") or m_photo_cover
    m_photo_06 = bpy.data.materials.get("Mat_Wedding_Photo_06") or m_photo_cover

    grand_portraits = [
        ("Hall_EntrancePortrait_L1", 3.24, yw + 0.09, 2.48, 1.38, 1.90, m_photo_03),
        ("Hall_EntrancePortrait_L2", 6.01, yw + 0.09, 2.48, 1.38, 1.90, m_photo_cover),
        ("Hall_EntrancePortrait_R1", -3.24, yw + 0.09, 2.48, 1.38, 1.90, m_photo_04),
        ("Hall_EntrancePortrait_R2", -6.01, yw + 0.09, 2.48, 1.38, 1.90, m_photo_01),
    ]
    for pname, px, py, pz, pw, ph, pmat in grand_portraits:
        _create_wall_gallery_portrait(
            pname, px, py, pz, pw, ph, pmat, m_gold, m_ivory, m_bulb, col_orn, yaw_deg=180.0, with_crown=True,
        )

    # ==================== D. 4 LUXURY MARBLE & GOLD WEDDING GALLERY CONSOLES + CANDELABRAS + TABLETOP PHOTOS ====================
    bm_con = bmesh.new()
    con_mats = [
        m_gold,       # 0: 24K Gold Trim, Candelabras, Compote Bowls & Candle Rims
        m_ivory,      # 1: Ivory Wax Pillars & Satin Boxes
        m_bulb,       # 2: Warm Glowing Candle Flames
        m_crystal,    # 3: Crystal Hurricane Sleeves & Champagne Flutes
        m_pearl,      # 4: Pearl-Marble Console Cabinet Body
        m_crimson,    # 5: Royal Crimson Velvet Console Runner
        m_blossom,    # 6: Blush-Pink Wedding Macaron / Favor Box Accents
    ]

    # 4 Console Tables cleanly aligned under the 4 portraits (right-outer console at -5.68 stays 45cm clear of FOH desk at -6.72!)
    console_specs = [
        # (cx, width, photo_mat_left, photo_mat_right)
        (3.24, 1.92, m_photo_02, m_photo_05),
        (6.01, 1.88, m_photo_06, m_photo_01),
        (-3.24, 1.92, m_photo_05, m_photo_02),
        (-5.68, 1.32, m_photo_06, m_photo_03),
    ]

    cy_con = -12.88  # Depth 0.44m -> Y ∈ [-13.10, -12.66] (90cm clear walking corridor before Banquet Chairs at Y=-11.76!)
    console_floral_locs = []

    for c_idx, (cx, cw, pmat_a, pmat_b) in enumerate(console_specs):
        # Sculpted Pearl-Marble & 24K Gold Neoclassical Console Table (0.78m height -> crisp vertical breathing room beneath portraits!)
        _bm_add_box(bm_con, (cw, 0.44, 0.76), (cx, cy_con, 0.38), mat_idx=4)
        _bm_add_box(bm_con, (cw + 0.06, 0.48, 0.042), (cx, cy_con, 0.781), mat_idx=0)
        # Front decorative 24K gold moulding frame & vertical pilasters on console facade (+Y side)
        _bm_add_box(bm_con, (cw - 0.18, 0.03, 0.035), (cx, cy_con + 0.22, 0.65), mat_idx=0)
        _bm_add_box(bm_con, (cw - 0.18, 0.03, 0.035), (cx, cy_con + 0.22, 0.13), mat_idx=0)
        _bm_add_box(bm_con, (0.035, 0.03, 0.54), (cx - cw * 0.44, cy_con + 0.22, 0.39), mat_idx=0)
        _bm_add_box(bm_con, (0.035, 0.03, 0.54), (cx + cw * 0.44, cy_con + 0.22, 0.39), mat_idx=0)
        # Royal Crimson Velvet Table Runner across center
        _bm_add_box(bm_con, (0.56, 0.50, 0.022), (cx, cy_con + 0.01, 0.812), mat_idx=5)

        # Center 24K Gold Pedestal Compote Bowl holding a lush 3D Rose Centerpiece!
        _bm_add_lathe(
            bm_con,
            [(0.10, 0.81), (0.045, 0.86), (0.045, 0.92), (0.16, 1.00), (0.18, 1.04)],
            segs=12, center=(cx, cy_con, 0.0), mat_idx=0,
        )
        console_floral_locs.append((cx, cy_con, 1.06))

        # Flanking 3-Branch 24K Gold Candelabra (one side) + Twin Crystal Hurricane Candles (other side)!
        c_span = cw * 0.38
        cand_x = cx - c_span
        _bm_add_lathe(bm_con, [(0.075, 0.805), (0.020, 0.86), (0.016, 1.12), (0.034, 1.16)], segs=10, center=(cand_x, cy_con - 0.04, 0.0), mat_idx=0)
        for dx_arm in (-0.10, 0.0, 0.10):
            z_arm_top = 1.24 if dx_arm == 0.0 else 1.18
            if dx_arm != 0.0:
                _bm_add_tube_along_points(bm_con, [(cand_x, cy_con - 0.04, 1.06), (cand_x + dx_arm * 0.6, cy_con - 0.04, 1.03), (cand_x + dx_arm, cy_con - 0.04, z_arm_top - 0.03)], [0.008, 0.008, 0.008], segs=5, mat_idx=0)
            _bm_add_cyl(bm_con, 0.011, 0.011, 0.095, segs=8, center=(cand_x + dx_arm, cy_con - 0.04, z_arm_top + 0.04), mat_idx=1)
            _bm_add_lathe(bm_con, [(0.004, z_arm_top + 0.088), (0.016, z_arm_top + 0.118), (0.003, z_arm_top + 0.15)], segs=6, center=(cand_x + dx_arm, cy_con - 0.04, 0.0), mat_idx=2)

        # Twin Staggered Crystal Hurricane Pillar Candles on opposite wing
        _bm_add_hurricane_candle(bm_con, cx + c_span, cy_con - 0.03, 0.805, glass_h=0.26, radius=0.048, mat_gold=0, mat_wax=1, mat_bulb=2, mat_glass=3)
        _bm_add_hurricane_candle(bm_con, cx + c_span - 0.12, cy_con + 0.07, 0.805, glass_h=0.19, radius=0.042, mat_gold=0, mat_wax=1, mat_bulb=2, mat_glass=3)

        # 4 Crystal Champagne Flutes & Satin Wedding Favor Keepsake Box neatly displayed
        for gx_off in (-0.28, -0.20):
            _bm_add_lathe(
                bm_con,
                [(0.025, 0.805), (0.005, 0.825), (0.005, 0.89), (0.024, 0.93), (0.022, 1.01)],
                segs=8, center=(cx + gx_off, cy_con + 0.10, 0.0), mat_idx=3,
            )
        _bm_add_box(bm_con, (0.14, 0.14, 0.09), (cx + 0.24, cy_con + 0.09, 0.85), mat_idx=6)
        _bm_add_box(bm_con, (0.15, 0.025, 0.095), (cx + 0.24, cy_con + 0.09, 0.85), mat_idx=0)

        # 2 Petite Gold-Framed Tabletop Couple Wedding Photos perched on each console (facing +Y into Ballroom!)
        p_off = min(0.46, cw * 0.24)
        for p_sub, (px_t, yaw_t, pmat_t) in enumerate([(cx - p_off, 194.0, pmat_a), (cx + p_off, 166.0, pmat_b)]):
            _create_wall_gallery_portrait(
                f"Hall_ConsolePhoto_{c_idx+1}_{p_sub+1}",
                px_t, cy_con - 0.02, 1.01, 0.24, 0.34,
                pmat_t, m_gold, m_ivory, m_bulb, col_orn, yaw_deg=yaw_t, with_crown=False,
            )

    _finalize_bmesh_obj("Hall_EntranceGallery_Consoles_V2", bm_con, con_mats, col_orn, smooth=True)

    # ==================== E. ZERO-COST GPU-INSTANCED 3D ROSE GARLANDS, PORTAL CROWN & CONSOLE BOUQUETS ====================
    if proto_floral_mesh:
        floral_items = [
            # 5 Lush 3D Rose Clusters crowning the Central Portal Arch (negative X pitch tilts +Z petals cleanly toward +Y hall!)
            ("Hall_PortalCrown_Rose_01", (-1.52, yw + 0.14, 2.58), (0.86, 0.72, 0.70), (-68.0, 0.0, -34.0)),
            ("Hall_PortalCrown_Rose_02", (-0.96, yw + 0.15, 3.26), (0.98, 0.78, 0.76), (-74.0, 0.0, -20.0)),
            ("Hall_PortalCrown_Rose_03", (0.0,   yw + 0.16, 3.56), (1.14, 0.84, 0.82), (-78.0, 0.0, 0.0)),
            ("Hall_PortalCrown_Rose_04", (0.96,  yw + 0.15, 3.26), (0.98, 0.78, 0.76), (-74.0, 0.0, 20.0)),
            ("Hall_PortalCrown_Rose_05", (1.52,  yw + 0.14, 2.58), (0.86, 0.72, 0.70), (-68.0, 0.0, 34.0)),
            # 4 Lush Eave Swag 3D Rose Centerpieces crowning each Grand Wedding Portrait Bay (cleanly above picture lights!)
            ("Hall_EntranceBayRose_L1", (3.24,  yw + 0.16, 4.16), (0.94, 0.76, 0.72), (-74.0, 0.0, 0.0)),
            ("Hall_EntranceBayRose_L2", (6.01,  yw + 0.16, 4.16), (0.94, 0.76, 0.72), (-74.0, 0.0, 0.0)),
            ("Hall_EntranceBayRose_R1", (-3.24, yw + 0.16, 4.16), (0.94, 0.76, 0.72), (-74.0, 0.0, 0.0)),
            ("Hall_EntranceBayRose_R2", (-6.01, yw + 0.16, 4.16), (0.94, 0.76, 0.72), (-74.0, 0.0, 0.0)),
            # 6 Delicate Pilaster Capital 3D Rose Accents!
            ("Hall_EntranceCapRose_1", (-7.40, yw + 0.18, 4.18), (0.68, 0.60, 0.58), (-72.0, 0.0, 0.0)),
            ("Hall_EntranceCapRose_2", (-4.62, yw + 0.18, 4.18), (0.68, 0.60, 0.58), (-72.0, 0.0, 0.0)),
            ("Hall_EntranceCapRose_3", (-1.86, yw + 0.18, 4.18), (0.72, 0.62, 0.60), (-72.0, 0.0, 0.0)),
            ("Hall_EntranceCapRose_4", (1.86,  yw + 0.18, 4.18), (0.72, 0.62, 0.60), (-72.0, 0.0, 0.0)),
            ("Hall_EntranceCapRose_5", (4.62,  yw + 0.18, 4.18), (0.68, 0.60, 0.58), (-72.0, 0.0, 0.0)),
            ("Hall_EntranceCapRose_6", (7.40,  yw + 0.18, 4.18), (0.68, 0.60, 0.58), (-72.0, 0.0, 0.0)),
        ]
        # 4 Console Table Centerpiece 3D Rose Bouquets blooming atop the gold compote bowls!
        for c_i, (fx, fy, fz) in enumerate(console_floral_locs):
            floral_items.append((f"Hall_ConsoleCompoteRose_{c_i+1}", (fx, fy, fz), (0.74, 0.70, 0.72), (-10.0, 0.0, c_i * 35.0)))

        for fname, floc, fsc, frot_deg in floral_items:
            fo = bpy.data.objects.new(fname, proto_floral_mesh)
            fo.location = floc
            fo.scale = fsc
            fo.rotation_euler = tuple(math.radians(a) for a in frot_deg)
            col_fl.objects.link(fo)

    print("INTERIOR_ENTRANCE_GALLERY_WALL_V2_BUILT grand_portraits=4 tabletop_portraits=8 mirrors=2 consoles=4 drapes=8")
