"""
Read-only Blender 5.2.3 export script for Mayhen Wedding Metaverse Core V2 GLB.
Does NOT save or alter the source .blend file!
Optimizations applied in memory before GLB export:
1. Removes the 12 static seated NPCs (which blocked real guests on banquet chairs)
   and redundant plaza/arrival clones, keeping the 8 core living wedding NPCs
   (Bride, Groom, MC, 2 Waiters, Photographer, Receptionist, Usher).
2. Downscales oversized normal maps > 1024px to 1024px for mobile iOS/Android VRAM safety.
3. Exports WebP (quality 78) glTF 2.0 binary to mayhen_royal_crimson_core_v2.glb.
"""

import os
import bpy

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

# Purge orphan meshes/materials/actions left by removed NPCs
for _ in range(3):
    bpy.ops.outliner.orphans_purge(do_local_ids=True, do_linked_ids=True, do_recursive=True)

# === GRAND CONCERT STAGE EXPANSION (+76% danceable area: 13.40m wide x 5.25m deep, 3.40m wide catwalk & stairs) ===
def _set_obj(name, loc=None, scale=None):
    obj = bpy.data.objects.get(name)
    if not obj:
        return None
    if loc is not None:
        obj.location = loc
    if scale is not None:
        obj.scale = scale
    return obj

# 1. Expand Stage Main Platform: X ∈ [-6.70, +6.70], Blender Y ∈ [6.655, 11.905] (glTF Z ∈ [-11.905, -6.655]), height 0.65m
_set_obj("Stage_Main_Platform", loc=(0.0, 9.28, 0.325), scale=(13.40 / 11.60, 5.25 / 3.45, 1.0))
_set_obj("Stage_Platform_GoldFront", loc=(0.0, 6.64, 0.64), scale=(13.44 / 11.64, 1.0, 1.0))
_set_obj("Stage_Platform_LEDStrip", loc=(0.0, 6.63, 0.58), scale=(13.20 / 11.40, 1.0, 1.0))
_set_obj("Stage_GoboLight_Center", loc=(0.0, 8.35, 0.658), scale=(1.35, 1.35, 1.0))

# 2. Reposition 10 Stage Front Edge Rose Clusters along the wider front lip (leaving 3.60m wide central entry!)
front_rose_xs = [-6.10, -5.20, -4.30, -3.40, -2.50, 2.50, 3.40, 4.30, 5.20, 6.10]
for idx, rx in enumerate(front_rose_xs):
    _set_obj(f"Stage_FrontEdge_3DRose_{idx:02d}", loc=(rx, 6.78, 0.72))

# 3. Widen Catwalk & Grand Stairs (3.40m wide so groups can dance & walk up onto stage effortlessly!)
_set_obj("Stage_Catwalk_Runway", loc=(0.0, 5.46, 0.225), scale=(3.40 / 2.80, 2.42 / 3.22, 1.0))
_set_obj("Stage_Catwalk_GoldTrim_L", loc=(-1.70, 5.46, 0.44), scale=(1.0, 2.44 / 3.24, 1.0))
_set_obj("Stage_Catwalk_GoldTrim_R", loc=(1.70, 5.46, 0.44), scale=(1.0, 2.44 / 3.24, 1.0))
_set_obj("Stage_Catwalk_RedCarpet", loc=(0.0, 5.55, 0.458), scale=(2.30 / 1.88, 2.62 / 3.60, 1.0))
_set_obj("Stage_GoboLight_Catwalk", loc=(0.0, 5.45, 0.464))
_set_obj("Stage_Aisle_Step", loc=(0.0, 3.96, 0.11), scale=(3.40 / 2.40, 0.62 / 0.52, 1.0))
_set_obj("Stage_Step_GoldStrip", loc=(0.0, 3.65, 0.21), scale=(3.42 / 2.42, 1.0, 1.0))

# 4. Align Catwalk Rose Borders cleanly along widened 3.40m catwalk edges
cat_ys_old = [55, 62, 69, 76]
cat_ys_new = [4.55, 5.15, 5.75, 6.35]
for y_old, y_new in zip(cat_ys_old, cat_ys_new):
    _set_obj(f"Catwalk_3DRoseBorder_-12_{y_old}", loc=(-1.52, y_new, 0.56))
    _set_obj(f"Catwalk_3DRoseBorder_12_{y_old}", loc=(1.52, y_new, 0.56))

# 5. Shift Cake, Champagne Pyramid, Mâm Quả, Speakers & Cold Spark Fountains cleanly to open up a massive center dance floor!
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

# Downscale oversized normal maps > 1024px in memory to save mobile VRAM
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
print(f"METAVERSE_CORE_V2_OK removed_objects={removed_count} resized_images={resized_images} size_mb={size_mb:.2f}")
