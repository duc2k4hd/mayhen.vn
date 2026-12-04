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
