"""Chụp nhanh một GLB để xem, tốn ít RAM (đo được đỉnh ~400 MB với role_bride_royal.glb).

  blender -b --factory-startup -t 2 --python Blender/scripts/snapshot_glb.py -- <file.glb> <anh.png>
"""

import sys

import bpy

glb, out = sys.argv[sys.argv.index("--") + 1 :]

bpy.ops.wm.read_factory_settings(use_empty=True)
bpy.context.preferences.edit.use_global_undo = False
bpy.ops.import_scene.gltf(filepath=glb)

scene = bpy.context.scene
camera = bpy.data.objects.new("camera", bpy.data.cameras.new("camera"))
scene.collection.objects.link(camera)
scene.camera = camera
camera.location = (0, -3.6, 1.0)
camera.rotation_euler = (1.5708, 0, 0)

# Workbench không tính ánh sáng nên nhẹ hơn EEVEE và Cycles nhiều.
scene.render.engine = "BLENDER_WORKBENCH"
scene.display.shading.color_type = "TEXTURE"
scene.display.render_aa = "FXAA"
scene.render.resolution_x = 360
scene.render.resolution_y = 480
scene.render.filepath = out
bpy.ops.render.render(write_still=True)
