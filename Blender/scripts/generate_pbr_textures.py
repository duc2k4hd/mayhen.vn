"""
MÂY HẸN — VIRTUAL WEDDING WORLD 3D (V2 PHOTOREALISTIC CITY-CENTER EDITION)
Procedural PBR Surface & Architectural Texture Generator (Blender 5.2 Python + NumPy)

Generates high-resolution 100% local Albedo, Normal, and Emissive maps for both:
  1. The Royal Crimson Wedding Pavilion (velvet, silk, royal carpet, turf, starlight, soft gobo, framed couple photos)
  2. The 360-degree City-Center Environment (asphalt road, granite plaza pavers, glass skyscrapers, neoclassical shophouses)

Note: High-res Vietnamese typography signage (LED idle slate, QR standee, welcome boards, menu, gate plaque)
is generated separately by `generate_signage_textures.mjs` using real Vietnamese fonts at 2K resolution.
"""

import os
import math
import numpy as np
import bpy


TEX_DIR = r"d:\Project\Laravel\mayhen.vn\Blender\venues\royal-crimson-marquee\v1\textures"
PHOTO_SRC_DIR = r"d:\Project\Laravel\mayhen.vn\resources\views\client\invitations\vom-troi-may-ao-cuoi\assets\images"


def save_rgba_png(filename, arr_rgba):
    """Saves an (H, W, 4) float32 [0..1] array (top-to-bottom row order) as PNG via Blender."""
    os.makedirs(TEX_DIR, exist_ok=True)
    h, w, _ = arr_rgba.shape
    flipped = np.flipud(np.clip(arr_rgba, 0.0, 1.0)).astype(np.float32)
    img = bpy.data.images.new(name=filename, width=w, height=h, alpha=True)
    img.pixels.foreach_set(flipped.ravel())
    path = os.path.join(TEX_DIR, filename)
    img.filepath_raw = path
    img.file_format = "PNG"
    img.save()
    bpy.data.images.remove(img)
    print(f"SAVED_PBR_TEXTURE: {filename} ({w}x{h})")
    return path


def height_to_normal(height_map, strength=1.0):
    """Converts a tileable 2D height field [0..1] into a tangent-space RGB normal map."""
    gx = (np.roll(height_map, -1, axis=1) - np.roll(height_map, 1, axis=1)) * 0.5
    gy = (np.roll(height_map, -1, axis=0) - np.roll(height_map, 1, axis=0)) * 0.5
    nx = -gx * strength
    ny = -gy * strength
    nz = np.ones_like(nx)
    nlen = np.sqrt(nx * nx + ny * ny + nz * nz) + 1e-8
    h, w = height_map.shape
    out = np.ones((h, w, 4), dtype=np.float32)
    out[:, :, 0] = (nx / nlen) * 0.5 + 0.5
    out[:, :, 1] = (ny / nlen) * 0.5 + 0.5
    out[:, :, 2] = (nz / nlen) * 0.5 + 0.5
    return out


def smooth_box_blur(arr, passes=2):
    out = arr.copy()
    for _ in range(passes):
        out = (
            out * 0.40
            + (np.roll(out, 1, 0) + np.roll(out, -1, 0) + np.roll(out, 1, 1) + np.roll(out, -1, 1)) * 0.15
        )
    return out


def draw_rect(canvas, x0, y0, x1, y1, color):
    h, w, _ = canvas.shape
    xa, xb = max(0, int(x0)), min(w, int(x1))
    ya, yb = max(0, int(y0)), min(h, int(y1))
    if xa < xb and ya < yb:
        canvas[ya:yb, xa:xb, :3] = color[:3]


def draw_border(canvas, x0, y0, x1, y1, thickness, color):
    draw_rect(canvas, x0, y0, x1, y0 + thickness, color)
    draw_rect(canvas, x0, y1 - thickness, x1, y1, color)
    draw_rect(canvas, x0, y0, x0 + thickness, y1, color)
    draw_rect(canvas, x1 - thickness, y0, x1, y1, color)


def resize_bilinear(arr, out_h, out_w):
    """High-quality bilinear image resize (eliminates pixelated nearest-neighbor artifacts on portraits)."""
    in_h, in_w, ch = arr.shape
    y = np.linspace(0, in_h - 1, out_h, dtype=np.float32)
    x = np.linspace(0, in_w - 1, out_w, dtype=np.float32)
    y0 = np.floor(y).astype(np.int32)
    x0 = np.floor(x).astype(np.int32)
    y1 = np.minimum(y0 + 1, in_h - 1)
    x1 = np.minimum(x0 + 1, in_w - 1)
    wy = (y - y0)[:, None, None]
    wx = (x - x0)[None, :, None]

    top = arr[y0[:, None], x0[None, :], :] * (1.0 - wx) + arr[y0[:, None], x1[None, :], :] * wx
    bot = arr[y1[:, None], x0[None, :], :] * (1.0 - wx) + arr[y1[:, None], x1[None, :], :] * wx
    return (top * (1.0 - wy) + bot * wy).astype(np.float32)


def load_image_top_down(filepath):
    b_img = bpy.data.images.load(filepath)
    w_i, h_i = b_img.size[0], b_img.size[1]
    raw = np.empty(w_i * h_i * 4, dtype=np.float32)
    b_img.pixels.foreach_get(raw)
    bpy.data.images.remove(b_img)
    return np.flipud(raw.reshape((h_i, w_i, 4))).copy()


def build_all_pbr_textures():
    rng = np.random.default_rng(20261204)

    # 1. Deep Obsidian Starlight Blackout Velvet (1024x1024) — Zero grey stripes, natural twinkling stars!
    h, w = 1024, 1024
    yy, xx = np.mgrid[0:h, 0:w]
    micro_grain = rng.normal(0.0, 0.004, (h, w)).astype(np.float32)
    soft_fold = 0.005 * np.sin(xx * (2.0 * math.pi / 128.0)) + 0.003 * np.sin(xx * (2.0 * math.pi / 42.666))
    velvet_star = np.zeros((h, w, 4), dtype=np.float32)
    velvet_star[:, :, 0] = np.clip(0.012 + soft_fold * 0.5 + micro_grain, 0.004, 0.04)
    velvet_star[:, :, 1] = np.clip(0.014 + soft_fold * 0.6 + micro_grain, 0.005, 0.045)
    velvet_star[:, :, 2] = np.clip(0.024 + soft_fold * 0.8 + micro_grain, 0.008, 0.065)
    velvet_star[:, :, 3] = 1.0

    star_em = np.zeros((h, w, 4), dtype=np.float32)
    star_em[:, :, 3] = 1.0
    for count, col_rgb, rad, boost in [
        (420, (1.00, 0.94, 0.80), 1, 0.95),
        (160, (0.55, 0.76, 1.00), 1, 0.85),
        (85, (1.00, 0.97, 0.88), 2, 1.00),
    ]:
        sy = rng.integers(4, h - 4, size=count)
        sx = rng.integers(4, w - 4, size=count)
        for dy in range(-rad, rad + 1):
            for dx in range(-rad, rad + 1):
                falloff = math.exp(-(dx * dx + dy * dy) / max(0.7, rad * 0.85)) * boost
                for c in range(3):
                    velvet_star[sy + dy, sx + dx, c] = np.maximum(velvet_star[sy + dy, sx + dx, c], col_rgb[c] * falloff)
                    star_em[sy + dy, sx + dx, c] = np.maximum(star_em[sy + dy, sx + dx, c], col_rgb[c] * falloff)
    save_rgba_png("tex_starlight_velvet.png", velvet_star)
    save_rgba_png("tex_starlight_emissive.png", star_em)

    # 2. Event Artificial Turf Albedo & Normal Map (512x512) — Multi-tone grass fiber realism
    th, tw = 512, 512
    ty, tx = np.mgrid[0:th, 0:tw]
    fine_n = rng.normal(0.0, 1.0, (th, tw)).astype(np.float32)
    med_n = smooth_box_blur(fine_n, 3)
    blade_n = fine_n * 0.55 + med_n * 0.45
    mower_stripe = 0.018 * np.sin(tx * (2.0 * math.pi / 256.0))
    turf = np.ones((th, tw, 4), dtype=np.float32)
    turf[:, :, 0] = np.clip(0.085 + 0.022 * blade_n + mower_stripe * 0.4, 0.03, 0.24)
    turf[:, :, 1] = np.clip(0.245 + 0.055 * blade_n + mower_stripe, 0.11, 0.44)
    turf[:, :, 2] = np.clip(0.075 + 0.018 * blade_n + mower_stripe * 0.3, 0.02, 0.18)
    save_rgba_png("tex_turf_albedo.png", turf)
    save_rgba_png("tex_turf_normal.png", height_to_normal(blade_n * 0.5 + 0.5, strength=3.4))

    # 3. Royal Mirror-Gloss Crimson Runway Runner with Double 24K Gold Greek-Key Inlay (1024x1024) + Normal
    rc_h, rc_w = 1024, 1024
    ry_g, rx_g = np.mgrid[0:rc_h, 0:rc_w]
    pile = rng.normal(0.0, 0.010, (rc_h, rc_w)).astype(np.float32)
    weave_h = 0.5 + 0.14 * np.sin(rx_g * 0.9) * np.cos(ry_g * 0.9) + pile * 3.5
    rc = np.ones((rc_h, rc_w, 4), dtype=np.float32)
    # Rich royal crimson lacquer/velvet center with delicate golden damask trellis
    rc[:, :, 0] = np.clip(0.38 + pile, 0.24, 0.50)
    rc[:, :, 1] = np.clip(0.018 + np.abs(pile) * 0.18, 0.008, 0.045)
    rc[:, :, 2] = np.clip(0.032 + np.abs(pile) * 0.18, 0.012, 0.065)

    # Intricate champagne-gold baroque damask diamond inlay inside runway center
    d_x = np.abs(((rx_g % 128) / 128.0) - 0.5) * 2.0
    d_y = np.abs(((ry_g % 128) / 128.0) - 0.5) * 2.0
    trellis = ((np.abs((d_x + d_y) - 0.95) < 0.045) | ((d_x * d_x + d_y * d_y) < 0.018)).astype(np.float32)
    center_mask = ((rx_g > 142) & (rx_g < 882)).astype(np.float32)
    rc[:, :, 0] += trellis * center_mask * 0.18
    rc[:, :, 1] += trellis * center_mask * 0.12
    rc[:, :, 2] += trellis * center_mask * 0.045

    ivory_b = (0.97, 0.93, 0.84)
    gold_b = (0.90, 0.74, 0.34)
    crimson_b = (0.28, 0.012, 0.025)
    for bx0, bx1 in [(28, 128), (896, 996)]:
        draw_rect(rc, bx0, 0, bx1, rc_h, gold_b)
        draw_rect(rc, bx0 + 10, 0, bx1 - 10, rc_h, ivory_b)
        draw_rect(rc, bx0 + 20, 0, bx1 - 20, rc_h, crimson_b)
        draw_rect(rc, bx0 + 28, 0, bx1 - 28, rc_h, gold_b)
        for ky in range(0, rc_h, 32):
            draw_rect(rc, bx0 + 22, ky + 6, bx1 - 22, ky + 14, ivory_b)
            draw_rect(rc, bx0 + 32, ky + 18, bx1 - 32, ky + 26, crimson_b)
    save_rgba_png("tex_red_carpet_royal.png", rc)
    save_rgba_png("tex_red_carpet_normal.png", height_to_normal(weave_h, strength=1.5))

    # 3b. 5-Star Grand Ballroom Royal Damask Carpet (Deep Wine/Champagne Floral Medallion, 1024x1024) + Normal
    bc_h, bc_w = 1024, 1024
    by_c, bx_c = np.mgrid[0:bc_h, 0:bc_w]
    c_pile = rng.normal(0.0, 0.012, (bc_h, bc_w)).astype(np.float32)
    u_t = ((bx_c % 256) - 128.0) / 128.0
    v_t = ((by_c % 256) - 128.0) / 128.0
    rad_c = np.sqrt(u_t * u_t + v_t * v_t)
    ang_c = np.arctan2(v_t, u_t)
    medallion = (
        (np.abs(rad_c - 0.52 - 0.08 * np.cos(ang_c * 8.0)) < 0.045)
        | (np.abs(rad_c - 0.24 - 0.05 * np.cos(ang_c * 8.0)) < 0.038)
        | ((np.abs(np.abs(u_t) + np.abs(v_t) - 1.0) < 0.04))
    ).astype(np.float32)
    medallion_soft = smooth_box_blur(medallion, 2)
    bc = np.ones((bc_h, bc_w, 4), dtype=np.float32)
    # Warm champagne-ivory royal hotel ballroom carpet with subtle burgundy & gold woven medallions!
    bc[:, :, 0] = np.clip(0.24 + 0.17 * medallion_soft + c_pile, 0.14, 0.56)
    bc[:, :, 1] = np.clip(0.065 + 0.13 * medallion_soft + c_pile * 0.6, 0.03, 0.34)
    bc[:, :, 2] = np.clip(0.080 + 0.055 * medallion_soft + c_pile * 0.5, 0.03, 0.22)
    save_rgba_png("tex_ballroom_royal_carpet.png", bc)
    bc_hmap = 0.5 + 0.32 * medallion_soft + c_pile * 5.0
    save_rgba_png("tex_ballroom_royal_carpet_normal.png", height_to_normal(bc_hmap, strength=2.2))

    # 4. Deep Royal Burgundy Velvet Curtain Albedo & Fabric Normal Map (1024x1024)
    bv_h, bv_w = 1024, 1024
    by_g, bx_g = np.mgrid[0:bv_h, 0:bv_w]
    p1 = 0.5 + 0.5 * np.sin(bx_g * (2.0 * math.pi / 64.0))
    p2 = 0.5 + 0.5 * np.sin(bx_g * (2.0 * math.pi / 23.27) + 0.9)
    micro = rng.normal(0.0, 0.008, (bv_h, bv_w)).astype(np.float32)
    fold_h = p1 * 0.65 + p2 * 0.25 + micro * 3.0
    v_grad = 1.0 - 0.16 * (by_g / float(bv_h))
    bv = np.ones((bv_h, bv_w, 4), dtype=np.float32)
    bv[:, :, 0] = np.clip((0.28 + 0.16 * (p1 ** 1.5) + 0.04 * p2 + micro) * v_grad, 0.10, 0.48)
    bv[:, :, 1] = np.clip((0.015 + 0.022 * p1 + np.abs(micro) * 0.2) * v_grad, 0.006, 0.05)
    bv[:, :, 2] = np.clip((0.032 + 0.035 * p1 + np.abs(micro) * 0.2) * v_grad, 0.012, 0.08)
    save_rgba_png("tex_velvet_burgundy.png", bv)
    save_rgba_png("tex_velvet_burgundy_normal.png", height_to_normal(fold_h, strength=3.6))

    # 5. Luxury Ivory Satin Silk Albedo & Fine Weave Normal Map (512x512)
    sh, sw = 512, 512
    sy, sx = np.mgrid[0:sh, 0:sw]
    silk_wave = 0.5 + 0.35 * np.sin(sx * (2.0 * math.pi / 32.0)) + 0.15 * np.cos(sy * (2.0 * math.pi / 16.0))
    silk_micro = rng.normal(0.0, 0.006, (sh, sw)).astype(np.float32)
    silk = np.ones((sh, sw, 4), dtype=np.float32)
    silk[:, :, 0] = np.clip(0.95 + 0.025 * silk_wave + silk_micro, 0.88, 0.99)
    silk[:, :, 1] = np.clip(0.92 + 0.025 * silk_wave + silk_micro, 0.85, 0.97)
    silk[:, :, 2] = np.clip(0.86 + 0.020 * silk_wave + silk_micro, 0.78, 0.92)
    save_rgba_png("tex_ivory_silk_albedo.png", silk)
    save_rgba_png("tex_ivory_silk_normal.png", height_to_normal(silk_wave + silk_micro * 4.0, strength=1.5))

    # 6. City Plaza Luxury Granite Paver Tiles (1024x1024) + Normal Map
    gh, gw = 1024, 1024
    gy, gx = np.mgrid[0:gh, 0:gw]
    tile_sz = 128
    tx_i = (gx // tile_sz)
    ty_i = (gy // tile_sz)
    lx_t = gx % tile_sz
    ly_t = gy % tile_sz
    grout = (lx_t < 4) | (ly_t < 4)
    checker = ((tx_i + ty_i) % 2).astype(np.float32)
    tile_var = (((tx_i * 37 + ty_i * 73) % 11) / 11.0 - 0.5) * 0.045
    speckle = rng.normal(0.0, 0.024, (gh, gw)).astype(np.float32)
    speckle_s = smooth_box_blur(speckle, 1)

    base_tone = 0.68 + 0.07 * checker + tile_var + speckle_s
    granite = np.ones((gh, gw, 4), dtype=np.float32)
    granite[:, :, 0] = np.where(grout, 0.34, np.clip(base_tone * 1.02, 0.42, 0.85))
    granite[:, :, 1] = np.where(grout, 0.33, np.clip(base_tone * 0.99, 0.40, 0.82))
    granite[:, :, 2] = np.where(grout, 0.31, np.clip(base_tone * 0.94, 0.37, 0.78))
    save_rgba_png("tex_plaza_granite_albedo.png", granite)
    granite_h = np.where(grout, 0.15, 0.80 + speckle_s * 3.0)
    save_rgba_png("tex_plaza_granite_normal.png", height_to_normal(granite_h, strength=4.2))

    # 7. City Urban Asphalt Road (1024x1024) + Normal Map
    ah, aw = 1024, 1024
    ay, ax = np.mgrid[0:ah, 0:aw]
    aggr_hi = rng.normal(0.0, 1.0, (ah, aw)).astype(np.float32)
    aggr_lo = smooth_box_blur(aggr_hi, 4)
    asph_n = aggr_hi * 0.45 + aggr_lo * 0.55
    tire_wear = 0.03 * np.exp(-((ax - 280) / 85.0) ** 2) + 0.03 * np.exp(-((ax - 744) / 85.0) ** 2)
    asphalt = np.ones((ah, aw, 4), dtype=np.float32)
    asphalt[:, :, 0] = np.clip(0.145 + 0.022 * asph_n - tire_wear, 0.07, 0.24)
    asphalt[:, :, 1] = np.clip(0.150 + 0.022 * asph_n - tire_wear, 0.07, 0.25)
    asphalt[:, :, 2] = np.clip(0.165 + 0.024 * asph_n - tire_wear, 0.08, 0.27)
    save_rgba_png("tex_city_asphalt_albedo.png", asphalt)
    save_rgba_png("tex_city_asphalt_normal.png", height_to_normal(asph_n * 0.5 + 0.5, strength=3.0))

    # 8. City Skyscraper Glass Curtain-Wall Albedo + Realistic Banded Office Emissive + Normal (1024x1024)
    bh, bw = 1024, 1024
    by, bx = np.mgrid[0:bh, 0:bw]
    col_w, row_h = 64, 64
    c_idx = bx // col_w
    r_idx = by // row_h
    cx_m = bx % col_w
    cy_m = by % row_h
    mullion = (cx_m < 6) | (cx_m >= col_w - 4) | (cy_m < 14) | (cy_m >= row_h - 4)

    # Realistic horizontal office suite clusters (28% warmly lit, 12% cool office lit, 60% dark glass reflecting sky!)
    suite_idx = c_idx // 3
    floor_hash = ((r_idx * 41 + suite_idx * 173 + (r_idx ^ suite_idx) * 29) % 100)
    win_var = ((c_idx * 19 + r_idx * 73) % 10)
    is_lit_warm = (floor_hash < 24) & (win_var < 8) & (~mullion)
    is_lit_cool = (floor_hash >= 24) & (floor_hash < 34) & (win_var < 7) & (~mullion)
    is_lit_dim = (floor_hash >= 34) & (floor_hash < 46) & (win_var < 6) & (~mullion)
    blind_grad = 0.60 + 0.40 * (cy_m / float(row_h))

    tower_alb = np.ones((bh, bw, 4), dtype=np.float32)
    tower_alb[:, :, 0] = np.where(mullion, 0.11, 0.12 + 0.05 * blind_grad)
    tower_alb[:, :, 1] = np.where(mullion, 0.13, 0.17 + 0.06 * blind_grad)
    tower_alb[:, :, 2] = np.where(mullion, 0.17, 0.25 + 0.08 * blind_grad)
    save_rgba_png("tex_city_tower_albedo.png", tower_alb)

    tower_em = np.zeros((bh, bw, 4), dtype=np.float32)
    tower_em[:, :, 3] = 1.0
    tower_em[:, :, 0] = np.where(is_lit_warm, 0.96 * blind_grad, np.where(is_lit_cool, 0.56 * blind_grad, np.where(is_lit_dim, 0.28, 0.0)))
    tower_em[:, :, 1] = np.where(is_lit_warm, 0.72 * blind_grad, np.where(is_lit_cool, 0.74 * blind_grad, np.where(is_lit_dim, 0.22, 0.0)))
    tower_em[:, :, 2] = np.where(is_lit_warm, 0.36 * blind_grad, np.where(is_lit_cool, 0.94 * blind_grad, np.where(is_lit_dim, 0.14, 0.0)))
    save_rgba_png("tex_city_tower_emissive.png", tower_em)
    tower_h = np.where(mullion, 0.85, 0.25)
    save_rgba_png("tex_city_tower_normal.png", height_to_normal(tower_h, strength=3.2))

    # 9b. Ground-Floor Luxury Boutique Shopfront Windows (Framed dark iron mullions + cozy amber cafe glow, zero blown white!)
    sf_h, sf_w = 512, 1024
    sfy, sfx = np.mgrid[0:sf_h, 0:sf_w]
    pane_x = sfx % 128
    sf_frame = (pane_x < 10) | (pane_x > 118) | (sfy < 24) | (sfy > sf_h - 32) | ((sfy > 140) & (sfy < 152))
    sf_vgrad = np.clip(0.35 + 0.65 * (1.0 - sfy / float(sf_h)), 0.2, 1.0)
    sf_alb = np.ones((sf_h, sf_w, 4), dtype=np.float32)
    sf_alb[:, :, 0] = np.where(sf_frame, 0.08, 0.36 * sf_vgrad)
    sf_alb[:, :, 1] = np.where(sf_frame, 0.07, 0.24 * sf_vgrad)
    sf_alb[:, :, 2] = np.where(sf_frame, 0.08, 0.14 * sf_vgrad)
    save_rgba_png("tex_city_shopfront_albedo.png", sf_alb)

    sf_em = np.zeros((sf_h, sf_w, 4), dtype=np.float32)
    sf_em[:, :, 3] = 1.0
    sf_em[:, :, 0] = np.where(sf_frame, 0.0, 0.78 * sf_vgrad)
    sf_em[:, :, 1] = np.where(sf_frame, 0.0, 0.52 * sf_vgrad)
    sf_em[:, :, 2] = np.where(sf_frame, 0.0, 0.24 * sf_vgrad)
    save_rgba_png("tex_city_shopfront_emissive.png", sf_em)

    # 9. Neoclassical Shophouse / Boutique Hotel Facade Albedo & Warm Window Emissive (1024x1024)
    sh_h, sh_w = 1024, 1024
    sy_s, sx_s = np.mgrid[0:sh_h, 0:sh_w]
    f_col = sx_s // 128
    f_row = sy_s // 170
    flx = sx_s % 128
    fly = sy_s % 170
    in_win = (flx > 26) & (flx < 102) & (fly > 28) & (fly < 142)
    in_frame = ((flx > 20) & (flx < 108) & (fly > 22) & (fly < 148)) & (~in_win)
    in_mullion = in_win & ((np.abs(flx - 64) < 3) | (np.abs(fly - 85) < 3))
    in_glass = in_win & (~in_mullion)
    cornice = (fly < 12) | (fly > 162)
    plaster_n = rng.normal(0.0, 0.014, (sh_h, sh_w)).astype(np.float32)

    sh_alb = np.ones((sh_h, sh_w, 4), dtype=np.float32)
    sh_alb[:, :, 0] = np.where(in_glass, 0.16, np.where(in_frame | cornice, 0.88, 0.78 + plaster_n))
    sh_alb[:, :, 1] = np.where(in_glass, 0.18, np.where(in_frame | cornice, 0.84, 0.73 + plaster_n))
    sh_alb[:, :, 2] = np.where(in_glass, 0.22, np.where(in_frame | cornice, 0.76, 0.65 + plaster_n))
    save_rgba_png("tex_city_shophouse_albedo.png", sh_alb)

    sh_hash = ((f_col * 131 + f_row * 57) % 10)
    sh_lit = in_glass & (sh_hash < 6)
    sh_em = np.zeros((sh_h, sh_w, 4), dtype=np.float32)
    sh_em[:, :, 3] = 1.0
    sh_em[:, :, 0] = np.where(sh_lit, 1.00, 0.0)
    sh_em[:, :, 1] = np.where(sh_lit, 0.78, 0.0)
    sh_em[:, :, 2] = np.where(sh_lit, 0.44, 0.0)
    save_rgba_png("tex_city_shophouse_emissive.png", sh_em)
    sh_depth = np.where(in_glass, 0.15, np.where(in_frame | cornice, 0.90, 0.55 + plaster_n * 2.0))
    save_rgba_png("tex_city_shophouse_normal.png", height_to_normal(sh_depth, strength=3.5))

    # 10. Soft Translucent Floral/Starlight Gobo Projection Texture (512x512 RGBA — replaces solid white disc!)
    gb_s = 512
    gby, gbx = np.mgrid[0:gb_s, 0:gb_s]
    gx_n = (gbx - gb_s * 0.5) / (gb_s * 0.5)
    gy_n = (gby - gb_s * 0.5) / (gb_s * 0.5)
    rad = np.sqrt(gx_n * gx_n + gy_n * gy_n)
    ang = np.arctan2(gy_n, gx_n)
    petals = 0.5 + 0.5 * np.cos(ang * 12.0)
    rings = 0.5 + 0.5 * np.cos(rad * 16.0 * math.pi)
    pattern = np.clip((petals * 0.55 + rings * 0.45) * np.exp(-rad * rad * 3.4), 0.0, 1.0)
    pattern *= np.clip((1.0 - rad) * 2.2, 0.0, 1.0)
    gobo = np.zeros((gb_s, gb_s, 4), dtype=np.float32)
    gobo[:, :, 0] = 1.00
    gobo[:, :, 1] = 0.93
    gobo[:, :, 2] = 0.76
    gobo[:, :, 3] = np.clip(pattern * 0.65, 0.0, 0.65)
    save_rgba_png("tex_gobo_alpha.png", gobo)

    # 11. Real Wedding Couple Portraits (High-Quality Bilinear Resize + Museum Gold/Ivory Mat)
    def frame_wedding_photo(src_arr, out_h, out_w):
        in_h, in_w, _ = src_arr.shape
        target_aspect = out_w / float(out_h)
        in_aspect = in_w / float(in_h)
        if in_aspect > target_aspect:
            new_w = int(in_h * target_aspect)
            x0 = (in_w - new_w) // 2
            cropped = src_arr[:, x0:x0 + new_w, :]
        else:
            new_h = int(in_w / target_aspect)
            y0 = max(0, int((in_h - new_h) * 0.22))
            cropped = src_arr[y0:y0 + new_h, :, :]
        out = resize_bilinear(cropped, out_h, out_w)
        out[:, :, :3] = np.clip((out[:, :, :3] - 0.5) * 1.06 + 0.51, 0.0, 1.0)
        out[:, :, 3] = 1.0
        draw_border(out, 0, 0, out_w, out_h, 16, (0.86, 0.70, 0.36))
        draw_border(out, 16, 16, out_w - 16, out_h - 16, 12, (0.98, 0.96, 0.91))
        draw_border(out, 28, 28, out_w - 28, out_h - 28, 3, (0.76, 0.58, 0.28))
        return out

    photo_map = [
        ("tex_couple_canvas.png", "hero-couple.webp", 960, 640),
        ("tex_wedding_photo_01.png", "ceremony-couple.webp", 1080, 720),
        ("tex_wedding_photo_02.png", "save-date.webp", 1080, 720),
        ("tex_wedding_photo_03.png", "gallery-03.webp", 720, 1080),
        ("tex_wedding_photo_04.png", "envelope-couple.webp", 1080, 720),
        ("tex_wedding_photo_05.png", "gallery-02.webp", 1080, 720),
        ("tex_wedding_photo_06.png", "footer-couple.webp", 1080, 720),
    ]
    for out_name, src_name, oh, ow in photo_map:
        src_path = os.path.join(PHOTO_SRC_DIR, src_name)
        if os.path.exists(src_path):
            raw_img = load_image_top_down(src_path)
            save_rgba_png(out_name, frame_wedding_photo(raw_img, oh, ow))


if __name__ == "__main__":
    build_all_pbr_textures()
