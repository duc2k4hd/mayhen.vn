"""
MÂY HẸN — VIRTUAL WEDDING WORLD 3D
Renders the 5 distinct Time-of-Day lighting presets (05:00, 08:00, 12:00, 17:00, 20:00)
and generates the 3D Venue Walkthrough MP4 video from the master W03 .blend file.
"""

import math
import os
import subprocess
import sys
import bpy


PROJECT_ROOT = r"d:\Project\Laravel\mayhen.vn"
BLEND_PATH = os.path.join(
    PROJECT_ROOT,
    "Blender",
    "venues",
    "royal-crimson-marquee",
    "v1",
    "mayhen_royal_crimson_marquee_v1.blend",
)
RENDER_DIR = os.path.join(
    PROJECT_ROOT,
    "docs",
    "virtual-wedding-3d",
    "renders",
    "w03-pbr",
)
WALKTHROUGH_FRAMES_DIR = os.path.join(RENDER_DIR, "walkthrough_frames")
WALKTHROUGH_MP4 = os.path.join(RENDER_DIR, "w03_venue_walkthrough.mp4")
FFMPEG_BIN = r"C:\Users\DUC NOBI\AppData\Local\Microsoft\WinGet\Packages\Gyan.FFmpeg_Microsoft.Winget.Source_8wekyb3d8bbwe\ffmpeg-9.0.1-full_build\bin\ffmpeg.exe"


def main():
    bpy.ops.wm.open_mainfile(filepath=BLEND_PATH)
    scene = bpy.context.scene

    # Enable GPU Cycles
    scene.render.engine = "CYCLES"
    prefs = bpy.context.preferences.addons["cycles"].preferences
    try:
        prefs.compute_device_type = "CUDA"
        prefs.get_devices()
        for d in prefs.devices:
            d.use = True
        scene.cycles.device = "GPU"
    except Exception as exc:
        print("CUDA note:", exc)

    scene.cycles.samples = 36
    scene.cycles.use_denoising = True
    scene.render.resolution_x = 1280
    scene.render.resolution_y = 720
    scene.render.image_settings.file_format = "PNG"
    scene.frame_set(12)

    world = scene.world
    bg_node = world.node_tree.nodes.get("Background")
    sun_obj = bpy.data.objects.get("Sun_City")
    sun_data = sun_obj.data

    foyer_fills = [
        bpy.data.objects.get("Fill_Plaza_Entrance"),
        bpy.data.objects.get("Fill_Foyer_Left_QR"),
        bpy.data.objects.get("Fill_Foyer_Right_PB"),
        bpy.data.objects.get("Fill_DragonPhoenix_Gate"),
    ]
    hall_fills = [
        bpy.data.objects.get("Fill_Hall_South"),
        bpy.data.objects.get("Fill_Hall_Mid"),
        bpy.data.objects.get("Fill_Hall_North"),
    ]
    stage_fill = bpy.data.objects.get("Fill_Stage_Front")
    chan_lights = [o for o in bpy.data.objects if o.name.startswith("Chandelier_Light_") and o.type == "LIGHT"]

    city_emissive_mats = [
        bpy.data.materials.get("Mat_City_Tower_Glass"),
        bpy.data.materials.get("Mat_City_Shophouse_Facade"),
        bpy.data.materials.get("Mat_City_Shopfront_Glass"),
        bpy.data.materials.get("Mat_City_Lamp_Glow"),
    ]

    def set_city_night_glow(scale_val):
        for cm in city_emissive_mats:
            if not cm or not cm.use_nodes:
                continue
            bsdf = cm.node_tree.nodes.get("Principled BSDF")
            if bsdf and "Emission Strength" in bsdf.inputs:
                base_val = 2.6 if cm.name == "Mat_City_Lamp_Glow" else (1.3 if cm.name == "Mat_City_Shopfront_Glass" else 1.8)
                bsdf.inputs["Emission Strength"].default_value = base_val * scale_val

    def set_business_phase(phase_key):
        is_prep = phase_key == "DAWN_05H"
        is_arrival = phase_key == "MORNING_08H"
        is_ceremony = not is_prep and not is_arrival
        for obj in bpy.data.objects:
            if obj.name.startswith("NPC_Ceremony_"):
                obj.hide_render = not is_ceremony
            elif obj.name.startswith("NPC_Arrival_"):
                obj.hide_render = not is_arrival

    presets = [
        (
            "DAWN_05H",
            "w03_lighting_01_dawn_05h.png",
            (0.16, 0.22, 0.42, 1.0), 0.70,        # World sky: Cool pre-dawn indigo
            1.6, (1.0, 0.70, 0.50), (78, 12, 35), # Sun: Low rose-amber horizon
            170.0, (0.72, 0.80, 1.0),             # Plaza/Foyer fills
            180.0, (1.0, 0.86, 0.68),             # Hall fills
            200.0,                                # Chandeliers: prep mode
            320.0, (1.0, 0.88, 0.70),             # Stage fill
            0.85,                                 # City lights
        ),
        (
            "MORNING_08H",
            "w03_lighting_02_morning_08h.png",
            (0.58, 0.78, 0.98, 1.0), 1.30,        # World sky: Fresh morning blue
            4.2, (1.0, 0.96, 0.88), (56, 15, 25), # Sun: Crisp morning golden angle
            260.0, (1.0, 0.95, 0.86),             # Plaza/Foyer fills
            250.0, (1.0, 0.96, 0.90),             # Hall fills
            210.0,                                # Chandeliers
            420.0, (1.0, 0.94, 0.86),             # Stage fill
            0.18,                                 # City lights dim in daylight
        ),
        (
            "NOON_12H",
            "w03_lighting_03_noon_12h.png",
            (0.76, 0.88, 1.00, 1.0), 1.60,        # World sky: Bright high-noon sky
            5.5, (1.0, 0.99, 0.96), (20, 6, 12),  # Sun: Overhead bright daylight
            340.0, (0.98, 0.99, 1.00),            # Plaza/Foyer fills
            320.0, (0.98, 0.98, 1.00),            # Hall fills
            240.0,                                # Chandeliers
            500.0, (1.0, 0.98, 0.95),             # Stage fill
            0.08,                                 # City lights off at noon
        ),
        (
            "SUNSET_17H",
            "w03_lighting_04_sunset_17h.png",
            (0.72, 0.30, 0.18, 1.0), 0.90,        # World sky: Deep golden-hour sunset
            3.4, (1.0, 0.48, 0.20), (76, -18, -32),
            300.0, (1.0, 0.66, 0.40),             # Plaza/Foyer fills
            270.0, (1.0, 0.80, 0.58),             # Hall fills
            310.0,                                # Chandeliers ramping up
            520.0, (1.0, 0.84, 0.64),             # Stage fill
            0.95,                                 # City lights turning on
        ),
        (
            "NIGHT_20H",
            "w03_lighting_05_night_20h.png",
            (0.032, 0.048, 0.095, 1.0), 0.42,     # World sky: Deep night city gala
            0.45, (0.62, 0.74, 1.0), (48, 15, -20),
            360.0, (1.0, 0.89, 0.74),             # Plaza/Foyer warm gala wash
            320.0, (1.0, 0.88, 0.72),             # Hall fills
            420.0,                                # Chandeliers: Full sparkling gala power
            620.0, (1.0, 0.90, 0.74),             # Stage fill
            1.20,                                 # City lights vibrant night
        ),
    ]

    # Render 5-timeframe showcase from City Plaza Front so both City Skyline + Wedding Pavilion shift dramatically!
    walkthrough_only = "--walkthrough-only" in sys.argv
    lighting_only = "--lighting-only" in sys.argv
    scene.camera = bpy.data.objects.get("Cam_PBR_07_City_Plaza_Front") or bpy.data.objects.get("Cam_PBR_02_Foyer_Entrance")
    for (
        phase_key,
        fname,
        sky_col, sky_str,
        s_e, s_col, s_rot,
        foy_e, foy_col,
        hall_e, hall_col,
        chan_e,
        stg_e, stg_col,
        city_glow,
    ) in presets:
        if walkthrough_only and phase_key != "NIGHT_20H":
            continue
        set_business_phase(phase_key)
        set_city_night_glow(city_glow)
        bg_node.inputs["Color"].default_value = sky_col
        bg_node.inputs["Strength"].default_value = sky_str
        sun_data.energy = s_e
        sun_data.color = s_col
        sun_obj.rotation_euler = tuple(math.radians(a) for a in s_rot)

        for fo in foyer_fills:
            if fo:
                fo.data.energy = foy_e
                fo.data.color = foy_col
        for ho in hall_fills:
            if ho:
                ho.data.energy = hall_e
                ho.data.color = hall_col
        for co in chan_lights:
            co.data.energy = chan_e
        if stage_fill:
            stage_fill.data.energy = stg_e
            stage_fill.data.color = stg_col

        if not walkthrough_only:
            scene.render.filepath = os.path.join(RENDER_DIR, fname)
            bpy.ops.render.render(write_still=True)
            print("RENDERED_TIMEFRAME:", fname)

    if lighting_only:
        return

    # Render smooth 60-frame (24fps, 2.5s) Photorealistic Cycles GPU Walkthrough from City Plaza (-27.8m) -> Dragon-Phoenix Gate -> Aisle -> Stage (+3.5m)
    import shutil
    shutil.rmtree(WALKTHROUGH_FRAMES_DIR, ignore_errors=True)
    os.makedirs(WALKTHROUGH_FRAMES_DIR, exist_ok=True)
    walk_cam_d = bpy.data.cameras.new("Cam_Walkthrough")
    walk_cam_d.lens = 19.0
    walk_cam_d.clip_end = 450.0
    walk_cam_o = bpy.data.objects.new("Cam_Walkthrough", walk_cam_d)
    scene.collection.objects.link(walk_cam_o)
    scene.camera = walk_cam_o

    # Use Cycles GPU CUDA + OpenImageDenoise (fast, stable, zero EEVEE headless VRAM spikes, path-traced quality!)
    scene.render.engine = "CYCLES"
    scene.cycles.samples = 16
    scene.cycles.use_denoising = True
    scene.render.resolution_x = 960
    scene.render.resolution_y = 540

    total_frames = 60
    for f in range(1, total_frames + 1):
        scene.frame_set((f % 72) + 1)
        t = (f - 1) / float(total_frames - 1)
        smooth_t = t * t * (3.0 - 2.0 * t)
        cam_y = -27.8 + (3.5 - (-27.8)) * smooth_t
        cam_z = 1.66 + 0.05 * math.sin(t * math.pi)
        pitch_deg = 90.0 + 1.5 * math.sin(t * math.pi)
        walk_cam_o.location = (0.0, cam_y, cam_z)
        walk_cam_o.rotation_euler = (math.radians(pitch_deg), 0.0, 0.0)

        frame_path = os.path.join(WALKTHROUGH_FRAMES_DIR, f"frame_{f:03d}.png")
        scene.render.filepath = frame_path
        bpy.ops.render.render(write_still=True)

    # Encode MP4 via FFmpeg and clean up temporary frame PNGs
    if os.path.exists(FFMPEG_BIN):
        cmd = [
            FFMPEG_BIN,
            "-y",
            "-framerate", "24",
            "-i", os.path.join(WALKTHROUGH_FRAMES_DIR, "frame_%03d.png"),
            "-c:v", "libx264",
            "-pix_fmt", "yuv420p",
            "-crf", "20",
            WALKTHROUGH_MP4,
        ]
        subprocess.run(cmd, check=True)
        print("ENCODED_WALKTHROUGH_MP4:", WALKTHROUGH_MP4, os.path.getsize(WALKTHROUGH_MP4))
    shutil.rmtree(WALKTHROUGH_FRAMES_DIR, ignore_errors=True)


if __name__ == "__main__":
    main()
