"""
MÂY HẸN — VIRTUAL WEDDING WORLD 3D (V2 PHOTOREALISTIC CITY-CENTER EDITION)
360-Degree Downtown Cityscape, Central Wedding Plaza, Perimeter Fence, Trees, Street Lamps & Bridal Cars

Transforms the previously floating venue in an empty void into a living Central City Wedding Plaza:
  - Granite-paved Central Wedding Plaza (28.4m x 44.0m) with landscaped garden borders
  - Ornamental stone & wrought-iron perimeter fence with warm globe lanterns & boxwood hedges
    (visually & physically defines the player movement boundary!)
  - 4-side surrounding granite sidewalks, 2-way asphalt boulevards with crosswalks & lane markings
  - 24 multi-branch layered urban street trees & 18 classic double-arm European street lamps
  - Sculpted Pearl-White Luxury Bridal Flower Car (Xe Hoa Cưới with hood roses & satin ribbons) + 6 guest cars
  - Ring 1: 24 Neoclassical Shophouses & Boutique Hotels with balconies, awnings & lit ground arcades
  - Ring 2: 32 Modern Glass Skyscrapers & Central Landmark Spire Tower spanning 360° skyline (38m..112m)
"""

import math
import bpy
import bmesh
from mathutils import Vector, Euler, Matrix

from wedding_assets_builder import (
    _finalize_bmesh_obj,
    _bm_add_box,
    _bm_add_cyl,
    _bm_add_lathe,
    _bm_add_tube_along_points,
    _bm_append_rose_flower,
    _bm_append_leaf,
    _eval_cubic_bezier,
)


def _add_uv_quad(name, width, length, loc, mat, col, u_rep=1.0, v_rep=1.0):
    mesh = bpy.data.meshes.new(name)
    obj = bpy.data.objects.new(name, mesh)
    col.objects.link(obj)
    hw, hl = width * 0.5, length * 0.5
    mesh.from_pydata([(-hw, -hl, 0.0), (hw, -hl, 0.0), (hw, hl, 0.0), (-hw, hl, 0.0)], [], [(0, 1, 2, 3)])
    uv_l = mesh.uv_layers.new(name="UVMap")
    for idx, uv in enumerate([(0, 0), (u_rep, 0), (u_rep, v_rep), (0, v_rep)]):
        uv_l.data[idx].uv = uv
    mesh.update()
    obj.location = loc
    obj.data.materials.append(mat)
    return obj


def _bm_add_uv_box(bm, uv_layer, size, center, mat_idx=0, u_scale=0.12, v_scale=0.12, top_mat_idx=None):
    """Adds an architectural box with crisp world-scaled box-projected UVs on all 4 vertical facades."""
    sx, sy, sz = size
    cx, cy, cz = center
    hx, hy, hz = sx * 0.5, sy * 0.5, sz * 0.5
    corners = [
        (cx - hx, cy - hy, cz - hz),  # 0
        (cx + hx, cy - hy, cz - hz),  # 1
        (cx + hx, cy + hy, cz - hz),  # 2
        (cx - hx, cy + hy, cz - hz),  # 3
        (cx - hx, cy - hy, cz + hz),  # 4
        (cx + hx, cy - hy, cz + hz),  # 5
        (cx + hx, cy + hy, cz + hz),  # 6
        (cx - hx, cy + hy, cz + hz),  # 7
    ]
    vs = [bm.verts.new(p) for p in corners]
    faces_spec = [
        ((0, 1, 5, 4), sx * u_scale, sz * v_scale, mat_idx),  # South (-Y)
        ((1, 2, 6, 5), sy * u_scale, sz * v_scale, mat_idx),  # East (+X)
        ((2, 3, 7, 6), sx * u_scale, sz * v_scale, mat_idx),  # North (+Y)
        ((3, 0, 4, 7), sy * u_scale, sz * v_scale, mat_idx),  # West (-X)
        ((4, 5, 6, 7), sx * u_scale, sy * u_scale, top_mat_idx if top_mat_idx is not None else mat_idx),  # Roof
    ]
    for idxs, u_max, v_max, mi in faces_spec:
        f = bm.faces.new([vs[k] for k in idxs])
        f.material_index = mi
        f.smooth = False
        for lp, uv in zip(f.loops, [(0, 0), (u_max, 0), (u_max, v_max), (0, v_max)]):
            lp[uv_layer].uv = uv


# ==================== 1. REALISTIC MULTI-BRANCH LEAFY URBAN STREET TREE ====================
def build_urban_street_tree_mesh(mats):
    """
    Photorealistic ArchViz Urban Street Tree:
    Tapered wooden trunk, 6 branching limbs, 12 secondary twigs & 210 crisp layered angled
    foliage leaf-blades in 2 natural emerald/olive leaf tones — ZERO Play-Doh spheres!
    """
    bm = bmesh.new()
    mat_list = [mats["Wood_Bark"], mats["Tree_Canopy_Dark"], mats["Tree_Canopy_Light"], mats["City_Stone"]]

    # Stone sidewalk tree-pit border + dark soil bed
    _bm_add_box(bm, (1.42, 1.42, 0.14), (0, 0, 0.07), mat_idx=3)
    _bm_add_box(bm, (1.16, 1.16, 0.16), (0, 0, 0.08), mat_idx=0)

    # Slightly curved tapered wooden trunk (Z = 0.05 .. 2.75m)
    trunk_pts = [(0.0, 0.0, 0.05), (0.04, -0.02, 0.95), (-0.03, 0.03, 1.95), (0.02, 0.0, 2.78)]
    _bm_add_tube_along_points(bm, trunk_pts, [0.21, 0.15, 0.12, 0.09], segs=8, mat_idx=0)

    # 6 spreading primary limbs + 12 secondary fork twigs
    twig_anchors = [Vector((0.0, 0.0, 4.75)), Vector((0.0, 0.0, 4.10))]
    for b_i in range(6):
        ang = (2.0 * math.pi * b_i) / 6.0 + 0.28
        ca, sa = math.cos(ang), math.sin(ang)
        p0 = Vector((0.0, 0.0, 2.25 + 0.18 * (b_i % 3)))
        p1 = Vector((ca * 0.72, sa * 0.72, 3.20 + 0.12 * (b_i % 2)))
        p2 = Vector((ca * 1.48, sa * 1.48, 3.98 + 0.25 * (b_i % 3)))
        _bm_add_tube_along_points(bm, [p0, p1, p2], [0.078, 0.048, 0.022], segs=6, mat_idx=0)
        twig_anchors.append(p1)
        twig_anchors.append(p2)
        for sub_s in (-1.0, 1.0):
            ang2 = ang + sub_s * 0.52
            p3 = p1 + Vector((math.cos(ang2) * 0.85, math.sin(ang2) * 0.85, 0.65 + 0.20 * (b_i % 2)))
            _bm_add_tube_along_points(bm, [p1, p3], [0.036, 0.015], segs=5, mat_idx=0)
            twig_anchors.append(p3)

    # 216 crisp individual angled botanical leaf-sprays radiating around every twig!
    golden = 2.3999632
    for a_idx, anc in enumerate(twig_anchors):
        leaves_per_twig = 9 if a_idx >= 2 else 14
        for k in range(leaves_per_twig):
            la = (a_idx * 1.7) + k * golden
            elev = -0.35 + (k / float(leaves_per_twig)) * 1.15
            rad = 0.28 + 0.48 * ((k * 37 + a_idx * 13) % 10) / 10.0
            ldir = Vector((math.cos(la), math.sin(la), elev)).normalized()
            l_base = anc + ldir * (rad * 0.45)
            m_leaf = 2 if (l_base.z > 4.05 or k % 3 == 0) else 1
            _bm_append_leaf(
                bm,
                l_base,
                ldir,
                length=0.42 + 0.18 * ((k + a_idx) % 3),
                width=0.22 + 0.08 * (k % 2),
                arch=0.075,
                mat_idx=m_leaf,
            )

    return _finalize_bmesh_obj("Mesh_City_StreetTree_V2", bm, mat_list, col=None, smooth=False)


# ==================== 2. CLASSIC DOUBLE-ARM EUROPEAN STREET LAMP ====================
def build_street_lamp_mesh(mats):
    bm = bmesh.new()
    mat_list = [mats["City_Iron_Dark"], mats["Gold_Brass"], mats["City_Lamp_Glow"]]
    # Fluted decorative cast-iron pedestal + tapered pole (H = 5.3m)
    _bm_add_lathe(
        bm,
        [(0.24, 0.0), (0.22, 0.35), (0.16, 0.55), (0.14, 1.10), (0.095, 1.25), (0.068, 3.60), (0.055, 5.15), (0.09, 5.25), (0.015, 5.45)],
        segs=12,
        mat_idx=0,
    )
    _bm_add_lathe(bm, [(0.17, 0.54), (0.175, 0.58), (0.16, 0.62)], segs=12, mat_idx=1)
    # Twin S-Curved Arms + Hexagonal Warm Lanterns
    for sign in (-1.0, 1.0):
        a_pts = _eval_cubic_bezier(
            (0.0, 0.0, 4.75),
            (sign * 0.45, 0.0, 5.25),
            (sign * 0.85, 0.0, 5.30),
            (sign * 1.02, 0.0, 4.96),
            steps=10,
        )
        _bm_add_tube_along_points(bm, a_pts, [0.022] * len(a_pts), segs=6, mat_idx=0)
        # Warm glowing hexagonal lantern housing + cap
        lx, lz = sign * 1.02, 4.76
        _bm_add_lathe(bm, [(0.11, lz - 0.14), (0.16, lz + 0.10), (0.14, lz + 0.14)], segs=6, center=(lx, 0, 0), mat_idx=2)
        _bm_add_lathe(bm, [(0.19, lz + 0.12), (0.12, lz + 0.22), (0.02, lz + 0.30)], segs=6, center=(lx, 0, 0), mat_idx=0)
        _bm_add_lathe(bm, [(0.02, lz - 0.22), (0.12, lz - 0.14)], segs=6, center=(lx, 0, 0), mat_idx=1)

    return _finalize_bmesh_obj("Mesh_City_StreetLamp_V2", bm, mat_list, col=None, smooth=True)


# ==================== 3. SCULPTED LUXURY SEDAN & BRIDAL FLOWER CAR ====================
def build_luxury_sedan_mesh(mats, body_mat, mesh_name="Mesh_Luxury_Sedan", is_bridal=False):
    """
    Sleek 4.9m Luxury Sedan (Mercedes S-Class / Maybach proportions) facing +X:
    Sculpted hood, sloped windshield, curved greenhouse cabin, alloy wheels, LED headlights/taillights,
    and optional Bridal Heart Rose Arrangement & Twin Burgundy Silk Ribbons on hood!
    """
    bm = bmesh.new()
    mat_list = [
        body_mat,                 # 0: Metallic car paint
        mats["Car_Glass_Dark"],   # 1: Reflective dark cabin glass
        mats["Stage_Charcoal"],   # 2: Tires, underbody, trim
        mats["Truss_Silver"],     # 3: Chrome grille, alloy rims, door handles
        mats["Chandelier_Bulb"],  # 4: Bright LED Headlights
        mats["Car_Taillight"],    # 5: Glowing Red LED Taillights
        mats["Rose_Crimson"],     # 6: Bridal car hood roses
        mats["Crimson_Velvet"],   # 7: Bridal satin ribbons
        mats["Foliage_Green"],    # 8: Bridal foliage
    ]

    # Lower sculpted body shell (length 4.86m along X: -2.43..+2.43, width 1.92m along Y: -0.96..+0.96)
    # Build sleek longitudinal cross-section profile swept cleanly across Y
    body_profile_xz = [
        (-2.40, 0.26), (-2.44, 0.56), (-2.38, 0.88), (-1.65, 0.96),   # Rear bumper -> trunk deck
        (-0.98, 1.44), (0.45, 1.45),                                   # Roofline
        (1.12, 0.96), (2.28, 0.84), (2.44, 0.62), (2.42, 0.24),       # Hood -> front bumper
    ]
    # Build main lower body (Z = 0.24..0.94) + narrower tapered cabin greenhouse (Z = 0.92..1.45)
    _bm_add_box(bm, (4.76, 1.88, 0.56), (0.0, 0.0, 0.54), mat_idx=0)
    # Tapered aerodynamic hood & trunk bevels
    _bm_add_box(bm, (1.42, 1.82, 0.16), (1.64, 0.0, 0.84), (0, math.radians(5.5), 0), mat_idx=0)
    _bm_add_box(bm, (1.10, 1.82, 0.18), (-1.82, 0.0, 0.85), (0, math.radians(-4.0), 0), mat_idx=0)

    # Greenhouse cabin (tapered glass & pillars)
    gh_verts = [
        # Bottom ring (Z = 0.88)
        (-1.52, -0.86, 0.88), (1.16, -0.86, 0.88), (1.16, 0.86, 0.88), (-1.52, 0.86, 0.88),
        # Top roof ring (Z = 1.44)
        (-0.96, -0.68, 1.44), (0.48, -0.68, 1.44), (0.48, 0.68, 1.44), (-0.96, 0.68, 1.44),
    ]
    gv = [bm.verts.new(p) for p in gh_verts]
    for idxs, mi in [
        ((0, 1, 5, 4), 1),  # Right side glass
        ((2, 3, 7, 6), 1),  # Left side glass
        ((1, 2, 6, 5), 1),  # Windshield
        ((3, 0, 4, 7), 1),  # Rear glass
        ((4, 5, 6, 7), 0),  # Painted roof panel
    ]:
        f = bm.faces.new([gv[k] for k in idxs])
        f.material_index = mi
        f.smooth = False

    # Chrome Maybach Vertical-Slat Grille + Trim Strip + Sleek LED Headlights (+X) & Taillights (-X)
    _bm_add_box(bm, (0.06, 0.88, 0.28), (2.39, 0.0, 0.54), mat_idx=2)
    for gy_s in [-0.36, -0.24, -0.12, 0.0, 0.12, 0.24, 0.36]:
        _bm_add_box(bm, (0.09, 0.028, 0.28), (2.40, gy_s, 0.54), mat_idx=3)
    _bm_add_box(bm, (0.09, 0.92, 0.03), (2.40, 0.0, 0.68), mat_idx=3)
    _bm_add_box(bm, (0.09, 0.92, 0.03), (2.40, 0.0, 0.40), mat_idx=3)
    # Lower chrome bumper lip & side sill chrome trim
    _bm_add_box(bm, (0.08, 1.72, 0.035), (2.40, 0.0, 0.30), mat_idx=3)
    for sy in (-0.95, 0.95):
        _bm_add_box(bm, (2.45, 0.03, 0.035), (0.0, sy, 0.34), mat_idx=3)
    for sy in (-0.68, 0.68):
        _bm_add_box(bm, (0.09, 0.36, 0.11), (2.39, sy, 0.64), mat_idx=4)  # Sleek LED Headlights
        _bm_add_box(bm, (0.09, 0.42, 0.11), (-2.39, sy, 0.72), mat_idx=5)  # LED Taillights
    for sy in (-0.98, 0.98):
        _bm_add_box(bm, (0.14, 0.18, 0.09), (0.85, sy, 0.95), mat_idx=0)  # Side mirrors

    # 4 Rubber Tires + Multi-Spoke Silver Alloy Rims
    for wx in (-1.48, 1.48):
        for wy in (-0.92, 0.92):
            _bm_add_cyl(bm, 0.34, 0.34, 0.24, segs=20, center=(wx, wy, 0.34), rot=(math.radians(90), 0, 0), mat_idx=2)
            _bm_add_cyl(bm, 0.23, 0.23, 0.255, segs=16, center=(wx, wy, 0.34), rot=(math.radians(90), 0, 0), mat_idx=3)
            _bm_add_cyl(bm, 0.16, 0.16, 0.265, segs=10, center=(wx, wy, 0.34), rot=(math.radians(90), 0, 0), mat_idx=2)
            _bm_add_cyl(bm, 0.06, 0.06, 0.275, segs=10, center=(wx, wy, 0.34), rot=(math.radians(90), 0, 0), mat_idx=3)

    # Bridal Wedding Car: Real Multi-Petal 3D Crimson Rose Heart Bouquet & Twin Satin V-Ribbons!
    if is_bridal:
        for k in range(16):
            t = (2.0 * math.pi * k) / 16.0
            hx = 0.34 * (16.0 * (math.sin(t) ** 3)) / 16.0
            hy = 0.34 * (13.0 * math.cos(t) - 5.0 * math.cos(2 * t) - 2.0 * math.cos(3 * t) - math.cos(4 * t)) / 16.0
            _bm_append_rose_flower(bm, (1.66 + hy * 0.85, hx, 0.94), (0.08, 0.0, 1.0), radius=0.055, mat_idx=6, yaw=t)
            if k % 2 == 0:
                _bm_append_leaf(bm, (1.66 + hy * 0.82, hx, 0.92), (hy, hx, 0.15), length=0.12, width=0.048, arch=0.02, mat_idx=8)
        for sy in (-1.0, 1.0):
            r_pts = [(2.34, 0.0, 0.82), (1.65, sy * 0.48, 0.92), (0.85, sy * 0.96, 0.97)]
            _bm_add_tube_along_points(bm, r_pts, [0.024, 0.026, 0.024], segs=6, mat_idx=7)

    return _finalize_bmesh_obj(mesh_name, bm, mat_list, col=None, smooth=True)


# ==================== 4. MAIN 360° CITY-CENTER & WEDDING PLAZA BUILDER ====================
def build_city_center_environment(mats, cols, floral_mesh):
    """
    Constructs the entire 360-degree Downtown City Environment with the Royal Wedding Plaza
    as the architectural centerpiece, including physical perimeter fences, streets, sidewalks,
    trees, street lamps, bridal flower car, neoclassical shophouses & high-rise skyscrapers.
    """
    col_gnd = cols["GROUND"]
    col_ext = cols["EXTERIOR"]

    # 1. Endless Urban Ground Plane (420m x 420m at Z = -0.20m) — ZERO BLACK VOID IN 360°!
    _add_uv_quad("City_Master_GroundPlane", 420.0, 420.0, (0.0, -7.0, -0.20), mats["City_Asphalt"], col_gnd, 85.0, 85.0)

    # 2. 4-Side Surrounding Asphalt City Boulevards (Z = -0.18m) & Crisp Road Markings
    _add_uv_quad("City_Road_SouthBlvd", 140.0, 12.5, (0.0, -38.6, -0.175), mats["City_Asphalt"], col_gnd, 32.0, 3.0)
    _add_uv_quad("City_Road_NorthSt", 140.0, 11.5, (0.0, 24.2, -0.175), mats["City_Asphalt"], col_gnd, 32.0, 3.0)
    _add_uv_quad("City_Road_WestAve", 12.0, 82.0, (-23.6, -7.0, -0.175), mats["City_Asphalt"], col_gnd, 3.0, 20.0)
    _add_uv_quad("City_Road_EastAve", 12.0, 82.0, (23.6, -7.0, -0.175), mats["City_Asphalt"], col_gnd, 3.0, 20.0)

    # White Zebra Crosswalk right outside Wedding Plaza Entrance + Yellow Dashed Centerlines!
    bm_mk = bmesh.new()
    mk_mats = [mats["Porcelain"], mats["Road_YellowLine"]]
    # South Boulevard Zebra Crossing (X = -3.8..+3.8, Y = -37.2..-40.4)
    for zx in [-3.4, -2.55, -1.70, -0.85, 0.0, 0.85, 1.70, 2.55, 3.4]:
        _bm_add_box(bm_mk, (0.44, 3.20, 0.012), (zx, -38.8, -0.168), mat_idx=0)
    # Dashed yellow centerlines along South, North, West & East Avenues
    for dx in range(-60, 62, 6):
        if abs(dx) > 5:
            _bm_add_box(bm_mk, (3.2, 0.18, 0.012), (dx, -38.6, -0.168), mat_idx=1)
        _bm_add_box(bm_mk, (3.2, 0.18, 0.012), (dx, 24.2, -0.168), mat_idx=1)
    for dy in range(-32, 20, 6):
        _bm_add_box(bm_mk, (0.18, 3.2, 0.012), (-23.6, dy, -0.168), mat_idx=1)
        _bm_add_box(bm_mk, (0.18, 3.2, 0.012), (23.6, dy, -0.168), mat_idx=1)
    _finalize_bmesh_obj("City_Road_Markings", bm_mk, mk_mats, col_gnd, smooth=False)

    # 3. Granite Sidewalk Belt (Z = -0.04m, outer X = ±17.6m, Y = -32.4..+18.4m) + Raised Curb
    bm_sw = bmesh.new()
    uv_sw = bm_sw.loops.layers.uv.new("UVMap")
    _bm_add_uv_box(bm_sw, uv_sw, (35.2, 50.8, 0.14), (0.0, -7.0, -0.11), mat_idx=0, u_scale=0.38, v_scale=0.38)
    _finalize_bmesh_obj("City_Plaza_SidewalkDeck", bm_sw, [mats["Plaza_Granite"]], col_gnd, smooth=False)

    # 4. Central Wedding Plaza Raised Granite Deck (X ∈ [-14.2, +14.2], Y ∈ [-29.0, +15.0], Z = 0.00m)
    _add_uv_quad("Plaza_Granite_MainFloor", 28.4, 44.0, (0.0, -7.0, 0.002), mats["Plaza_Granite"], col_gnd, 12.0, 18.0)
    # Manicured Event Turf Strips along Plaza Garden Edges + Banquet Hall Wings
    _add_uv_quad("Plaza_GardenTurf_Left", 3.8, 42.0, (-11.7, -7.0, 0.008), mats["Turf_Grass"], col_gnd, 3.5, 24.0)
    _add_uv_quad("Plaza_GardenTurf_Right", 3.8, 42.0, (11.7, -7.0, 0.008), mats["Turf_Grass"], col_gnd, 3.5, 24.0)
    _add_uv_quad("Hall_Interior_TurfFloor", 18.6, 26.0, (0.0, -0.7, 0.008), mats["Turf_Grass"], col_gnd, 11.0, 15.0)

    # 5. ORNAMENTAL STONE & WROUGHT-IRON PERIMETER FENCE (Visual & Physical Movement Boundary!)
    bm_fn = bmesh.new()
    fn_mats = [mats["City_Stone"], mats["City_Iron_Dark"], mats["Gold_Brass"], mats["City_Lamp_Glow"], mats["Tree_Canopy_Dark"]]

    def add_fence_pier(px, py, grand=False):
        w_p = 0.68 if grand else 0.36
        h_p = 2.45 if grand else 1.28
        _bm_add_box(bm_fn, (w_p, w_p, h_p), (px, py, h_p * 0.5), mat_idx=0)
        _bm_add_box(bm_fn, (w_p + 0.10, w_p + 0.10, 0.08), (px, py, h_p + 0.03), mat_idx=2)
        if grand:
            # Classical Golden Urn on top of Grand Plaza Entrance Pillars
            _bm_add_lathe(
                bm_fn,
                [(0.18, h_p + 0.07), (0.12, h_p + 0.22), (0.28, h_p + 0.52), (0.32, h_p + 0.68), (0.24, h_p + 0.72)],
                segs=16,
                center=(px, py, 0.0),
                mat_idx=2,
            )
            # Warm Wall Sconce Lantern on front face of Grand Pillar
            _bm_add_cyl(bm_fn, 0.11, 0.08, 0.26, segs=8, center=(px, py - w_p * 0.55, 1.75), mat_idx=3)
        else:
            # Warm Frosted Globe Garden Lantern on regular fence piers
            _bm_add_cyl(bm_fn, 0.04, 0.06, 0.10, segs=8, center=(px, py, h_p + 0.10), mat_idx=1)
            _bm_add_lathe(
                bm_fn,
                [(0.03, h_p + 0.14), (0.12, h_p + 0.23), (0.12, h_p + 0.32), (0.02, h_p + 0.39)],
                segs=12,
                center=(px, py, 0.0),
                mat_idx=3,
            )

    def add_fence_span(p_a, p_b):
        va, vb = Vector(p_a), Vector(p_b)
        d = vb - va
        L = d.length
        yaw = math.atan2(d.y, d.x)
        mid = (va + vb) * 0.5
        # Low stone plinth wall (H = 0.36m)
        _bm_add_box(bm_fn, (L, 0.24, 0.36), (mid.x, mid.y, 0.18), (0, 0, yaw), mat_idx=0)
        # Upper & lower wrought-iron horizontal rails
        _bm_add_box(bm_fn, (L, 0.05, 0.05), (mid.x, mid.y, 1.12), (0, 0, yaw), mat_idx=1)
        _bm_add_box(bm_fn, (L, 0.05, 0.04), (mid.x, mid.y, 0.42), (0, 0, yaw), mat_idx=1)
        # Vertical wrought-iron balusters with gold spear tips!
        n_bal = max(4, int(L / 0.22))
        for k in range(1, n_bal):
            t = k / float(n_bal)
            bp = va.lerp(vb, t)
            _bm_add_cyl(bm_fn, 0.011, 0.011, 0.78, segs=6, center=(bp.x, bp.y, 0.78), mat_idx=1)
            _bm_add_cyl(bm_fn, 0.018, 0.002, 0.075, segs=6, center=(bp.x, bp.y, 1.19), mat_idx=2)
        # Sculpted Boxwood Hedge tucked neatly inside the fence line
        inward = Vector((-d.y, d.x, 0.0)).normalized()
        # Ensure hedge sits inward toward (0, -7)
        if (mid + inward - Vector((0, -7, 0))).length > (mid - inward - Vector((0, -7, 0))).length:
            inward = -inward
        h_pos = mid + inward * 0.42
        _bm_add_box(bm_fn, (L - 0.35, 0.52, 0.72), (h_pos.x, h_pos.y, 0.36), (0, 0, yaw), mat_idx=4)

    # South Front Fence (Split by Grand Entrance Gateway X = -3.35 .. +3.35)
    south_l = [(-14.0, -28.8), (-10.45, -28.8), (-6.90, -28.8), (-3.35, -28.8)]
    south_r = [(3.35, -28.8), (6.90, -28.8), (10.45, -28.8), (14.0, -28.8)]
    for i in range(len(south_l)):
        add_fence_pier(*south_l[i], grand=(i == len(south_l) - 1))
        if i < len(south_l) - 1:
            add_fence_span((south_l[i][0], south_l[i][1], 0), (south_l[i + 1][0], south_l[i + 1][1], 0))
    for i in range(len(south_r)):
        add_fence_pier(*south_r[i], grand=(i == 0))
        if i < len(south_r) - 1:
            add_fence_span((south_r[i][0], south_r[i][1], 0), (south_r[i + 1][0], south_r[i + 1][1], 0))

    # West & East Perimeter Fences (Y = -28.8 .. +14.8)
    side_ys = [-28.8, -24.44, -20.08, -15.72, -11.36, -7.0, -2.64, 1.72, 6.08, 10.44, 14.8]
    for sx in (-14.0, 14.0):
        for i in range(len(side_ys)):
            if i > 0:  # corner pier already placed at south
                add_fence_pier(sx, side_ys[i], grand=False)
            if i < len(side_ys) - 1:
                add_fence_span((sx, side_ys[i], 0), (sx, side_ys[i + 1], 0))
    # North Perimeter Fence (Y = +14.8, X = -14.0 .. +14.0)
    north_xs = [-14.0, -10.5, -7.0, -3.5, 0.0, 3.5, 7.0, 10.5, 14.0]
    for i in range(len(north_xs)):
        if 0 < i < len(north_xs) - 1:
            add_fence_pier(north_xs[i], 14.8, grand=False)
        if i < len(north_xs) - 1:
            add_fence_span((north_xs[i], 14.8, 0), (north_xs[i + 1], 14.8, 0))

    _finalize_bmesh_obj("Plaza_Ornamental_PerimeterFence", bm_fn, fn_mats, col_ext, smooth=True)

    # Top the 2 Grand Entrance Pillars with lush 3D multi-petal crimson rose domes!
    for gx in (-3.35, 3.35):
        urn_fl = bpy.data.objects.new(f"Plaza_GateUrnFloral_{'L' if gx < 0 else 'R'}", floral_mesh)
        urn_fl.location = (gx, -28.80, 3.22)
        urn_fl.scale = (1.35, 1.35, 1.25)
        cols["FLOWERS"].objects.link(urn_fl)

    # 6. Instanced Urban Street Trees & Classic Double-Arm Street Lamps along all 4 Sidewalks!
    tree_mesh = build_urban_street_tree_mesh(mats)
    lamp_mesh = build_street_lamp_mesh(mats)

    tree_coords = [
        # South Boulevard Sidewalk (flanking entrance cleanly)
        (-16.0, -30.8), (-10.2, -30.8), (-5.8, -30.8), (5.8, -30.8), (10.2, -30.8), (16.0, -30.8),
        # West & East Avenue Sidewalks
        (-16.0, -22.5), (-16.0, -13.5), (-16.0, -4.5), (-16.0, 4.5), (-16.0, 13.5),
        (16.0, -22.5), (16.0, -13.5), (16.0, -4.5), (16.0, 4.5), (16.0, 13.5),
        # North Street Sidewalk + Far-Side Boulevard Trees
        (-11.0, 16.8), (-3.5, 16.8), (3.5, 16.8), (11.0, 16.8),
        (-24.0, -46.2), (-10.0, -46.2), (10.0, -46.2), (24.0, -46.2),
    ]
    for ti, (tx, ty) in enumerate(tree_coords):
        to = bpy.data.objects.new(f"City_StreetTree_{ti+1:02d}", tree_mesh)
        sc = 0.88 + 0.24 * ((ti * 7) % 5) / 4.0
        to.location = (tx, ty, -0.04)
        to.rotation_euler = (0.0, 0.0, ti * 1.15)
        to.scale = (sc, sc, sc)
        col_ext.objects.link(to)

    lamp_coords = [
        (-13.2, -31.2, 0), (-4.2, -31.2, 0), (4.2, -31.2, 0), (13.2, -31.2, 0),
        (-16.4, -26.5, 90), (-16.4, -17.5, 90), (-16.4, -8.5, 90), (-16.4, 0.5, 90), (-16.4, 9.5, 90),
        (16.4, -26.5, 90), (16.4, -17.5, 90), (16.4, -8.5, 90), (16.4, 0.5, 90), (16.4, 9.5, 90),
        (-12.5, 17.2, 0), (0.0, 17.2, 0), (12.5, 17.2, 0),
        (-16.0, -45.5, 0), (0.0, -45.5, 0), (16.0, -45.5, 0),
    ]
    for li, (lx, ly, lyaw) in enumerate(lamp_coords):
        lo = bpy.data.objects.new(f"City_StreetLamp_{li+1:02d}", lamp_mesh)
        lo.location = (lx, ly, -0.04)
        lo.rotation_euler = (0.0, 0.0, math.radians(lyaw))
        col_ext.objects.link(lo)

    # 7. Luxury Pearl-White Bridal Flower Car (Xe Hoa Cưới) + 6 Guest Sedans along City Curbs!
    bridal_car_mesh = build_luxury_sedan_mesh(mats, mats["Car_Paint_White"], "Mesh_Bridal_FlowerCar", is_bridal=True)
    bc_o = bpy.data.objects.new("City_Bridal_FlowerCar_VIP", bridal_car_mesh)
    bc_o.location = (-1.6, -34.2, -0.175)
    bc_o.rotation_euler = (0.0, 0.0, math.radians(0.0))
    col_ext.objects.link(bc_o)

    sedan_dark_mesh = build_luxury_sedan_mesh(mats, mats["Car_Paint_Black"], "Mesh_Guest_Sedan_Black", is_bridal=False)
    sedan_champ_mesh = build_luxury_sedan_mesh(mats, mats["Car_Paint_Silver"], "Mesh_Guest_Sedan_Silver", is_bridal=False)
    guest_cars = [
        (-9.6, -34.2, 0.0, sedan_dark_mesh),
        (8.8, -34.2, 0.0, sedan_champ_mesh),
        (16.0, -34.2, 0.0, sedan_dark_mesh),
        (-19.5, -18.5, 90.0, sedan_champ_mesh),
        (-19.5, -6.0, 90.0, sedan_dark_mesh),
        (19.5, -15.5, -90.0, sedan_dark_mesh),
        (19.5, -2.5, -90.0, sedan_champ_mesh),
    ]
    for ci, (cx, cy, cyaw, cmesh) in enumerate(guest_cars):
        co = bpy.data.objects.new(f"City_GuestSedan_{ci+1:02d}", cmesh)
        co.location = (cx, cy, -0.175)
        co.rotation_euler = (0.0, 0.0, math.radians(cyaw))
        col_ext.objects.link(co)

    # 8. RING 1: 24 NEOCLASSICAL SHOPHOUSES & BOUTIQUE HOTELS SURROUNDING ALL 4 SIDES OF THE WEDDING PLAZA!
    # Combined into one ultra-fast GPU batched mesh for crisp 60+ FPS WebGL rendering!
    bm_sh = bmesh.new()
    uv_sh = bm_sh.loops.layers.uv.new("UVMap")
    sh_mats = [
        mats["City_Shophouse_Facade"],  # 0: Lit neoclassical windows + plaster
        mats["City_Stone"],             # 1: Ground arcade, cornices, parapets, balconies
        mats["City_Iron_Dark"],         # 2: Storefront mullions, balcony railings
        mats["Crimson_Velvet"],         # 3: Boutique cafe awnings
        mats["City_Shopfront_Glass"],   # 4: Subtle warm amber boutique showcase glass (zero white blowout!)
    ]

    # Define cohesive street-facing shophouse blocks across all 4 boulevards (X, Y, W, D, H)
    shophouse_specs = [
        # West Avenue front row (facing East toward plaza, X ≈ -37m)
        (-37.0, -32.0, 12.0, 11.0, 19.5), (-37.0, -19.5, 12.0, 11.5, 24.0),
        (-37.0, -6.5, 12.0, 12.0, 17.5), (-37.0, 6.5, 12.0, 11.5, 22.5),
        (-37.0, 19.0, 12.0, 11.0, 18.5),
        # East Avenue front row (facing West toward plaza, X ≈ +37m)
        (37.0, -32.0, 12.0, 11.0, 21.0), (37.0, -19.5, 12.0, 11.5, 18.0),
        (37.0, -6.5, 12.0, 12.0, 25.0), (37.0, 6.5, 12.0, 11.5, 19.5),
        (37.0, 19.0, 12.0, 11.0, 23.0),
        # North Street front row (behind stage, visible over marquee & high shots, Y ≈ +38m)
        (-24.0, 38.5, 13.0, 12.0, 22.0), (-10.0, 38.5, 13.0, 12.0, 27.5),
        (4.0, 38.5, 13.0, 12.0, 24.5), (18.0, 38.5, 13.0, 12.0, 20.5),
        (32.0, 38.5, 13.0, 12.0, 26.0),
        # South Boulevard opposite row (visible when turning back from venue / from inside foyer, Y ≈ -54m)
        (-32.0, -54.0, 13.0, 12.0, 20.0), (-18.0, -54.0, 13.0, 12.0, 24.0),
        (-4.0, -54.0, 13.0, 12.0, 18.5), (10.0, -54.0, 13.0, 12.0, 25.5),
        (24.0, -54.0, 13.0, 12.0, 21.5), (38.0, -54.0, 13.0, 12.0, 19.0),
    ]
    for s_idx, (bx, by, bw, bd, bh) in enumerate(shophouse_specs):
        # Ground-floor stone podium with warm illuminated shopfront strip (Z = -0.18 .. +4.2m)
        _bm_add_uv_box(bm_sh, uv_sh, (bw, bd, 4.4), (bx, by, 2.02), mat_idx=1, u_scale=0.15, v_scale=0.15)
        _bm_add_box(bm_sh, (bw + 0.16, bd + 0.16, 0.34), (bx, by, 4.25), mat_idx=1)  # Podium cornice
        # Warm glowing boutique showcase windows on ground floor + dark architectural mullions
        _bm_add_box(bm_sh, (bw + 0.06, bd - 2.2, 2.55), (bx, by, 1.85), mat_idx=4)
        _bm_add_box(bm_sh, (bw - 2.2, bd + 0.06, 2.55), (bx, by, 1.85), mat_idx=4)
        for m_off in (-3.0, 0.0, 3.0):
            _bm_add_box(bm_sh, (bw + 0.12, 0.14, 2.65), (bx, by + m_off, 1.85), mat_idx=2)
            _bm_add_box(bm_sh, (0.14, bd + 0.12, 2.65), (bx + m_off, by, 1.85), mat_idx=2)
        # Burgundy boutique awning ribbon above shopfront
        _bm_add_box(bm_sh, (bw + 0.55, bd + 0.55, 0.32), (bx, by, 3.65), mat_idx=3)
        # Upper Neoclassical facade floors (Z = 4.3 .. bh)
        upper_h = bh - 4.3
        _bm_add_uv_box(bm_sh, uv_sh, (bw - 0.3, bd - 0.3, upper_h), (bx, by, 4.3 + upper_h * 0.5), mat_idx=0, u_scale=0.11, v_scale=0.095, top_mat_idx=1)
        # Protruding classical balcony ledges & roof crown cornice
        for fl_z in range(8, int(bh) - 1, 4):
            _bm_add_box(bm_sh, (bw + 0.38, bd + 0.38, 0.22), (bx, by, float(fl_z)), mat_idx=1)
        _bm_add_box(bm_sh, (bw + 0.55, bd + 0.55, 0.55), (bx, by, bh + 0.20), mat_idx=1)
        # Rooftop parapet & small mechanical penthouse
        _bm_add_box(bm_sh, (bw * 0.45, bd * 0.45, 2.2), (bx, by, bh + 1.45), mat_idx=1)

    _finalize_bmesh_obj("City_Ring1_Neoclassical_Shophouses", bm_sh, sh_mats, col_ext, smooth=False)

    # 9. RING 2: 32 MODERN DOWNTOWN GLASS SKYSCRAPERS & SIGNATURE CENTRAL LANDMARK TOWER (360° SKYLINE!)
    bm_tw = bmesh.new()
    uv_tw = bm_tw.loops.layers.uv.new("UVMap")
    tw_mats = [
        mats["City_Tower_Glass"],  # 0: Curtain wall glass + illuminated night windows
        mats["City_Stone"],        # 1: Architectural concrete/aluminum structural ribs
        mats["Gold_Brass"],        # 2: Illuminated tower crown bands
        mats["City_Lamp_Glow"],    # 3: Warm architectural roof crown strip
        mats["Car_Taillight"],     # 4: Aviation red beacon light on spire tips
    ]

    # Full 360-degree skyline ring placed at R = 64m .. 132m (guaranteed visible in every camera direction!)
    skyscrapers = [
        # North Skyline (Grand backdrop rising majestically behind the wedding marquee!)
        (-58, 66, 20, 18, 64), (-32, 74, 22, 18, 78), (-4, 82, 24, 22, 108),  # Central Landmark Tower!
        (26, 72, 20, 18, 84), (54, 68, 22, 18, 68), (82, 62, 20, 20, 56),
        (-86, 60, 22, 18, 58), (-46, 108, 24, 22, 92), (16, 114, 26, 22, 96), (68, 102, 24, 20, 74),
        # East Skyline (Right side panorama)
        (68, 28, 18, 20, 66), (72, 2, 22, 20, 82), (68, -26, 20, 18, 72), (74, -56, 22, 20, 62),
        (104, 16, 24, 22, 88), (106, -18, 24, 22, 76), (102, -52, 22, 20, 68),
        # West Skyline (Left side panorama)
        (-68, 28, 18, 20, 70), (-72, 2, 22, 20, 86), (-68, -26, 20, 18, 64), (-74, -56, 22, 20, 74),
        (-104, 16, 24, 22, 94), (-106, -18, 24, 22, 80), (-102, -52, 22, 20, 66),
        # South Skyline (Behind entrance boulevard)
        (-54, -84, 20, 18, 66), (-26, -88, 22, 20, 78), (4, -92, 24, 20, 88),
        (34, -86, 22, 18, 72), (62, -82, 20, 18, 60),
        (-38, -118, 24, 22, 84), (20, -122, 26, 22, 92),
    ]
    for idx_t, (tx, ty, tw, td, th) in enumerate(skyscrapers):
        # Main lower tower shaft (75% height)
        h1 = th * 0.72
        _bm_add_uv_box(bm_tw, uv_tw, (tw, td, h1), (tx, ty, h1 * 0.5 - 0.18), mat_idx=0, u_scale=0.065, v_scale=0.055, top_mat_idx=1)
        # Architectural setback upper tier (remaining 28% height)
        h2 = th * 0.28
        _bm_add_uv_box(bm_tw, uv_tw, (tw * 0.74, td * 0.74, h2), (tx, ty, h1 + h2 * 0.5 - 0.18), mat_idx=0, u_scale=0.065, v_scale=0.055, top_mat_idx=1)
        # Glowing Architectural Crown Ring at top of every skyscraper (makes city night skyline dazzling!)
        _bm_add_box(bm_tw, (tw * 0.76, td * 0.76, 0.85), (tx, ty, th - 0.55), mat_idx=3)
        _bm_add_box(bm_tw, (tw * 0.78, td * 0.78, 0.55), (tx, ty, h1 - 0.18), mat_idx=2)
        # Tall spires & red aviation beacon on tallest landmark skyscrapers
        if th >= 82:
            _bm_add_cyl(bm_tw, 0.65, 0.12, 14.0, segs=8, center=(tx, ty, th + 6.8), mat_idx=1)
            _bm_add_cyl(bm_tw, 0.35, 0.35, 0.70, segs=8, center=(tx, ty, th + 14.0), mat_idx=4)

    _finalize_bmesh_obj("City_Ring2_Downtown_Skyscrapers", bm_tw, tw_mats, col_ext, smooth=False)

    # 10. Luxury Downtown Billboard mounted on North-East Corner Boutique Building
    bb_bm = bmesh.new()
    _bm_add_box(bb_bm, (10.4, 0.35, 5.4), (0, 0, 0), mat_idx=0)
    bb_frame = _finalize_bmesh_obj("City_Plaza_RooftopBillboard_Frame", bb_bm, [mats["Gold_Brass"]], col_ext, smooth=False)
    bb_frame.location = (32.0, 32.2, 28.8)
    bb_frame.rotation_euler = (0, 0, math.radians(-22))

    bb_m = bpy.data.meshes.new("City_Plaza_RooftopBillboard_Surf")
    bb_m.from_pydata([(-5.0, -0.20, -2.5), (5.0, -0.20, -2.5), (5.0, -0.20, 2.5), (-5.0, -0.20, 2.5)], [], [(0, 1, 2, 3)])
    bb_uv = bb_m.uv_layers.new(name="UVMap")
    for li, uv in enumerate([(0, 0), (1, 0), (1, 1), (0, 1)]):
        bb_uv.data[li].uv = uv
    bb_m.update()
    bb_s = bpy.data.objects.new("City_Plaza_RooftopBillboard_Surf", bb_m)
    bb_s.data.materials.append(mats["City_Billboard"])
    bb_s.parent = bb_frame
    col_ext.objects.link(bb_s)
