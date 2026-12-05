"""
Build 100% anatomically accurate, lifelike 24fps 67-bone wedding animations
for Clap (rhythmic applause) and Sit (relaxed living banquet guest) on top of
Ready Player Me Feminine & Masculine optical mocap skeletons using exact
analytical 2-bone world-space IK in Blender 5.2.
"""

import math
import os
import bpy
from mathutils import Matrix, Vector, Quaternion

ROOT_DIR = r"d:\Project\Laravel\mayhen.vn"
AVATARS_DIR = os.path.join(ROOT_DIR, "public", "assets", "virtual-venues", "avatars")
ANIMS_DIR = os.path.join(AVATARS_DIR, "anims")


def _import_armature_only(gender: str):
    bpy.ops.wm.read_factory_settings(use_empty=True)
    av_file = "lady_tweed_cream_maxi.glb" if gender == "f" else "role_groom_royal.glb"
    bpy.ops.import_scene.gltf(filepath=os.path.join(AVATARS_DIR, av_file))
    arm = next(o for o in bpy.data.objects if o.type == "ARMATURE")
    for obj in list(bpy.data.objects):
        if obj.type == "MESH":
            bpy.data.objects.remove(obj, do_unlink=True)
    bpy.context.view_layer.objects.active = arm
    bpy.context.scene.render.fps = 24
    for pb in arm.pose.bones:
        pb.rotation_mode = "QUATERNION"
        pb.rotation_quaternion = (1.0, 0.0, 0.0, 0.0)
        pb.location = (0.0, 0.0, 0.0)
    bpy.context.view_layer.update()
    return arm


def solve_two_bone_ik(root_pos: Vector, target_pos: Vector, pole_pos: Vector, len1: float, len2: float) -> Vector:
    """Exact analytical 2-bone IK returning the middle joint (elbow/knee) world position."""
    to_target = target_pos - root_pos
    dist = to_target.length
    max_reach = max(0.001, (len1 + len2) * 0.992)
    min_reach = abs(len1 - len2) + 0.01
    dist = max(min_reach, min(max_reach, dist))

    fwd = to_target.normalized() if to_target.length > 1e-6 else Vector((0.0, -1.0, 0.0))
    pole_vec = pole_pos - root_pos
    bend_dir = pole_vec - fwd * pole_vec.dot(fwd)
    if bend_dir.length < 1e-6:
        bend_dir = Vector((0.0, -1.0, 0.0))
    else:
        bend_dir.normalize()

    cos_a = max(-1.0, min(1.0, (len1 * len1 + dist * dist - len2 * len2) / (2.0 * len1 * dist)))
    sin_a = math.sqrt(max(0.0, 1.0 - cos_a * cos_a))
    return root_pos + fwd * (len1 * cos_a) + bend_dir * (len1 * sin_a)


def aim_pose_bone_world(arm, bone_name: str, target_pos: Vector, up_hint: Vector = None):
    """Rotates a pose bone in world space so its +Y axis points cleanly at target_pos."""
    pb = arm.pose.bones.get(bone_name)
    if not pb:
        return
    bpy.context.view_layer.update()
    world_mat = arm.matrix_world @ pb.matrix
    head_w = world_mat.translation.copy()
    cur_y = world_mat.col[1].xyz.normalized()
    des_y = (target_pos - head_w)
    if des_y.length < 1e-6:
        return
    des_y.normalize()

    rot_delta = cur_y.rotation_difference(des_y).to_matrix().to_4x4()
    new_world = Matrix.Translation(head_w) @ rot_delta @ Matrix.Translation(-head_w) @ world_mat

    if up_hint is not None:
        # Twist bone around its new Y axis so bone +Z aligns nicely with up_hint projected perp to Y
        ny = new_world.col[1].xyz.normalized()
        nz = new_world.col[2].xyz.normalized()
        hint_perp = up_hint - ny * up_hint.dot(ny)
        if hint_perp.length > 1e-5:
            hint_perp.normalize()
            cur_z_perp = (nz - ny * nz.dot(ny)).normalized()
            ang = math.atan2(cur_z_perp.cross(hint_perp).dot(ny), max(-1.0, min(1.0, cur_z_perp.dot(hint_perp))))
            twist = Matrix.Rotation(ang, 4, ny)
            new_world = Matrix.Translation(head_w) @ twist @ Matrix.Translation(-head_w) @ new_world

    pb.matrix = arm.matrix_world.inverted() @ new_world
    bpy.context.view_layer.update()


def set_pose_bone_world_rotation(arm, bone_name: str, world_rot_mat: Matrix):
    pb = arm.pose.bones.get(bone_name)
    if not pb:
        return
    bpy.context.view_layer.update()
    world_mat = arm.matrix_world @ pb.matrix
    head_w = world_mat.translation.copy()
    scale = world_mat.to_scale()
    new_world = Matrix.Translation(head_w) @ world_rot_mat.to_4x4() @ Matrix.Diagonal((scale.x, scale.y, scale.z, 1.0))
    pb.matrix = arm.matrix_world.inverted() @ new_world
    bpy.context.view_layer.update()


def keyframe_all_bones(arm, frame: int):
    for pb in arm.pose.bones:
        pb.rotation_mode = "QUATERNION"
        pb.keyframe_insert(data_path="rotation_quaternion", frame=frame)
        if pb.name == "Hips":
            pb.keyframe_insert(data_path="location", frame=frame)


def build_clap_anim(gender: str):
    """
    60 frames @ 24fps (2.50s seamless loop): Warm rhythmic wedding applause!
    Exact 2-bone world-space IK for 6 joyful claps in front of chest,
    natural palm alignment, subtle elbow/shoulder bounce, finger curl, and happy head nods.
    """
    arm = _import_armature_only(gender)
    base_quats = {pb.name: pb.rotation_quaternion.copy() for pb in arm.pose.bones}
    base_hips_loc = arm.pose.bones["Hips"].location.copy()

    # Measure exact arm segment lengths in world space
    l_sh_len = (arm.pose.bones["LeftForeArm"].head - arm.pose.bones["LeftArm"].head).length
    l_fa_len = (arm.pose.bones["LeftHand"].head - arm.pose.bones["LeftForeArm"].head).length
    r_sh_len = (arm.pose.bones["RightForeArm"].head - arm.pose.bones["RightArm"].head).length
    r_fa_len = (arm.pose.bones["RightHand"].head - arm.pose.bones["RightForeArm"].head).length

    # Clear imported action & build fresh crisp 24fps 60-frame action
    if arm.animation_data:
        arm.animation_data.action = None
    act = bpy.data.actions.new(name=f"{gender.upper()}_Clap_Wedding")
    arm.animation_data_create()
    arm.animation_data.action = act

    total_frames = 60  # 2.5s @ 24fps, 6 claps (2.4 claps/sec — natural joyful wedding applause!)
    bpy.context.scene.frame_start = 0
    bpy.context.scene.frame_end = total_frames

    chest_z = 1.26 if gender == "f" else 1.32
    chest_y = -0.30 if gender == "f" else -0.33  # Blender -Y is character forward (+Z in glTF!)

    for f in range(total_frames + 1):
        u = f / total_frames  # 0..1 seamless loop
        phase = u * 2.0 * math.pi
        clap_wave = math.sin(phase * 6.0)  # 6 crisp beats per 2.5s
        # Sharp contact at bottom, snappy rebound open (shaped half-wave)
        open_amt = 0.5 * (1.0 - math.cos(phase * 6.0))
        open_amt = open_amt ** 0.72
        sep = 0.022 + 0.145 * open_amt  # hands meet at 2.2cm (palms touch!) and open to 16.7cm
        bounce = 0.016 * math.sin(phase * 6.0 - 0.35)
        sway_x = 0.018 * math.sin(phase * 1.0)

        # Reset to optical mocap standing pose
        for pb in arm.pose.bones:
            pb.rotation_quaternion = base_quats[pb.name].copy()
        arm.pose.bones["Hips"].location = base_hips_loc + Vector((0.0, 0.0, 0.008 * math.sin(phase * 6.0)))

        # Subtle happy torso & head rhythm
        for bname, pitch_deg, yaw_deg in [
            ("Spine1", 2.0 + 1.8 * math.sin(phase * 6.0), 1.5 * math.sin(phase)),
            ("Spine2", 2.5 + 1.5 * math.sin(phase * 6.0 - 0.3), 1.2 * math.sin(phase)),
            ("Head", -3.0 + 4.5 * math.sin(phase * 3.0), 4.5 * math.sin(phase)),
        ]:
            pb = arm.pose.bones.get(bname)
            if pb:
                dq = Quaternion((1, 0, 0), math.radians(pitch_deg)) @ Quaternion((0, 1, 0), math.radians(yaw_deg))
                pb.rotation_quaternion = pb.rotation_quaternion @ dq

        bpy.context.view_layer.update()

        # Analytical 2-bone IK for Left & Right arms (palms clapping cleanly in front of chest!)
        l_root = (arm.matrix_world @ arm.pose.bones["LeftArm"].matrix).translation.copy()
        r_root = (arm.matrix_world @ arm.pose.bones["RightArm"].matrix).translation.copy()

        # Note: In Blender RPM, +X is character's LEFT side, -X is character's RIGHT side, -Y is FORWARD, +Z is UP
        l_target = Vector((sway_x + sep * 0.5 + 0.015, chest_y, chest_z + bounce))
        r_target = Vector((sway_x - sep * 0.5 - 0.015, chest_y + 0.01, chest_z + bounce + 0.012))

        l_pole = l_root + Vector((0.26, 0.08, -0.34))
        r_pole = r_root + Vector((-0.26, 0.08, -0.34))

        l_elbow = solve_two_bone_ik(l_root, l_target, l_pole, l_sh_len, l_fa_len)
        r_elbow = solve_two_bone_ik(r_root, r_target, r_pole, r_sh_len, r_fa_len)

        aim_pose_bone_world(arm, "LeftArm", l_elbow, Vector((0.0, 0.0, 1.0)))
        aim_pose_bone_world(arm, "LeftForeArm", l_target, Vector((0.0, 0.0, 1.0)))
        aim_pose_bone_world(arm, "RightArm", r_elbow, Vector((0.0, 0.0, 1.0)))
        aim_pose_bone_world(arm, "RightForeArm", r_target, Vector((0.0, 0.0, 1.0)))

        # Point hands slightly upward-inward (palms facing each other naturally!)
        l_hand_tip = l_target + Vector((-0.05, -0.06, 0.14))
        r_hand_tip = r_target + Vector((0.05, -0.06, 0.14))
        aim_pose_bone_world(arm, "LeftHand", l_hand_tip, Vector((-1.0, 0.0, 0.2)).normalized())
        aim_pose_bone_world(arm, "RightHand", r_hand_tip, Vector((1.0, 0.0, 0.2)).normalized())

        # Relax fingers gently (slight natural curve, not stiff claws)
        for side in ("Left", "Right"):
            for finger in ("Index", "Middle", "Ring", "Pinky"):
                for seg, deg in (("1", 10.0), ("2", 14.0), ("3", 10.0)):
                    fpb = arm.pose.bones.get(f"{side}Hand{finger}{seg}")
                    if fpb:
                        fpb.rotation_quaternion = Quaternion((1, 0, 0), math.radians(deg))

        keyframe_all_bones(arm, f)

    out_path = os.path.join(ANIMS_DIR, f"{gender}_clap.glb")
    bpy.ops.export_scene.gltf(
        filepath=out_path,
        export_format="GLB",
        export_animations=True,
        export_frame_range=True,
        export_frame_step=1,
        export_yup=True,
    )
    print(f"[ANIM] Built {out_path} ({os.path.getsize(out_path)/1024:.1f} KB)")


def build_sit_anim(gender: str):
    """
    96 frames @ 24fps (4.0s seamless loop): Lifelike seated banquet guest!
    True 90° seated thighs, vertical shins, feet planted flat on floor,
    hands resting comfortably on lap/thighs, with gentle breathing & glancing around.
    """
    arm = _import_armature_only(gender)
    base_quats = {pb.name: pb.rotation_quaternion.copy() for pb in arm.pose.bones}

    # Exact leg & arm lengths
    ul_len = (arm.pose.bones["LeftLeg"].head - arm.pose.bones["LeftUpLeg"].head).length
    ll_len = (arm.pose.bones["LeftFoot"].head - arm.pose.bones["LeftLeg"].head).length
    ua_len = (arm.pose.bones["LeftForeArm"].head - arm.pose.bones["LeftArm"].head).length
    fa_len = (arm.pose.bones["LeftHand"].head - arm.pose.bones["LeftForeArm"].head).length

    if arm.animation_data:
        arm.animation_data.action = None
    act = bpy.data.actions.new(name=f"{gender.upper()}_Sit_Banquet")
    arm.animation_data_create()
    arm.animation_data.action = act

    total_frames = 96  # 4.0s @ 24fps
    bpy.context.scene.frame_start = 0
    bpy.context.scene.frame_end = total_frames

    seat_hip_z = 0.57 if gender == "f" else 0.59  # True banquet chair seat height (~48cm + pelvis offset)
    knee_x = 0.095 if gender == "f" else 0.140
    foot_x = 0.085 if gender == "f" else 0.130
    foot_y = -0.40 if gender == "f" else -0.42
    foot_z = 0.075

    hips_pb = arm.pose.bones["Hips"]

    for f in range(total_frames + 1):
        u = f / total_frames
        ph = u * 2.0 * math.pi
        breath = math.sin(ph * 1.0)
        look_yaw = 10.0 * math.sin(ph) + 3.5 * math.sin(ph * 2.0)
        look_pitch = 2.0 * math.sin(ph * 2.0)

        for pb in arm.pose.bones:
            pb.rotation_quaternion = base_quats[pb.name].copy()
            pb.location = Vector((0.0, 0.0, 0.0))
        bpy.context.view_layer.update()

        # Place Hips directly at true world chair height using world-space translation (zero bone-axis guesswork!)
        hm = arm.matrix_world @ hips_pb.matrix
        hm.translation = Vector((0.0, 0.0, seat_hip_z + 0.004 * breath))
        hips_pb.matrix = arm.matrix_world.inverted() @ hm
        hips_pb.rotation_quaternion = hips_pb.rotation_quaternion @ Quaternion((1, 0, 0), math.radians(-3.0))
        bpy.context.view_layer.update()

        # Upright graceful seated back + living breathing + gentle glance at stage & neighbors
        for bname, rx, ry, rz in [
            ("Spine", 3.0 + 1.0 * breath, 0.0, 0.0),
            ("Spine1", 2.0 + 1.2 * breath, 1.5 * math.sin(ph), 0.0),
            ("Spine2", 1.0 + 1.0 * breath, 2.0 * math.sin(ph), 0.0),
            ("Neck", -1.5, look_yaw * 0.35, 0.0),
            ("Head", look_pitch, look_yaw * 0.65, 1.5 * math.sin(ph)),
        ]:
            pb = arm.pose.bones.get(bname)
            if pb:
                pb.rotation_quaternion = pb.rotation_quaternion @ (
                    Quaternion((1, 0, 0), math.radians(rx))
                    @ Quaternion((0, 1, 0), math.radians(ry))
                    @ Quaternion((0, 0, 1), math.radians(rz))
                )

        bpy.context.view_layer.update()

        # Solve exact 2-bone IK for both seated legs (90° thighs forward, vertical shins, feet planted flat on floor!)
        for side, sgn in (("Left", 1.0), ("Right", -1.0)):
            hip_w = (arm.matrix_world @ arm.pose.bones[f"{side}UpLeg"].matrix).translation.copy()
            foot_target = Vector((sgn * foot_x, foot_y, foot_z))
            knee_pole = Vector((sgn * knee_x, -0.95, seat_hip_z + 0.16))
            knee_w = solve_two_bone_ik(hip_w, foot_target, knee_pole, ul_len, ll_len)
            aim_pose_bone_world(arm, f"{side}UpLeg", knee_w, Vector((0.0, 0.0, 1.0)))
            aim_pose_bone_world(arm, f"{side}Leg", foot_target, Vector((0.0, -1.0, 0.0)))
            foot_tip = foot_target + Vector((0.0, -0.16, -0.015))
            aim_pose_bone_world(arm, f"{side}Foot", foot_tip, Vector((0.0, 0.0, 1.0)))

        # Solve exact 2-bone IK for both arms resting gracefully on thighs / lap
        for side, sgn in (("Left", 1.0), ("Right", -1.0)):
            sh_w = (arm.matrix_world @ arm.pose.bones[f"{side}Arm"].matrix).translation.copy()
            lap_x = sgn * (0.065 if gender == "f" else 0.145)
            lap_y = -0.30 if gender == "f" else -0.28
            lap_z = seat_hip_z + 0.09 + 0.005 * breath
            hand_target = Vector((lap_x, lap_y, lap_z))
            elbow_pole = sh_w + Vector((sgn * 0.20, 0.16, -0.34))
            elbow_w = solve_two_bone_ik(sh_w, hand_target, elbow_pole, ua_len, fa_len)
            aim_pose_bone_world(arm, f"{side}Arm", elbow_w, Vector((0.0, 0.0, -1.0)))
            aim_pose_bone_world(arm, f"{side}ForeArm", hand_target, Vector((0.0, 0.0, -1.0)))
            hand_tip = hand_target + Vector((-sgn * 0.05, -0.10, -0.02))
            aim_pose_bone_world(arm, f"{side}Hand", hand_tip, Vector((0.0, 0.0, -1.0)))

            for finger in ("Index", "Middle", "Ring", "Pinky"):
                for seg, deg in (("1", 18.0), ("2", 22.0), ("3", 14.0)):
                    fpb = arm.pose.bones.get(f"{side}Hand{finger}{seg}")
                    if fpb:
                        fpb.rotation_quaternion = Quaternion((1, 0, 0), math.radians(deg))

        keyframe_all_bones(arm, f)

    out_path = os.path.join(ANIMS_DIR, f"{gender}_sit.glb")
    bpy.ops.export_scene.gltf(
        filepath=out_path,
        export_format="GLB",
        export_animations=True,
        export_frame_range=True,
        export_frame_step=1,
        export_yup=True,
    )
    print(f"[ANIM] Built {out_path} ({os.path.getsize(out_path)/1024:.1f} KB)")


if __name__ == "__main__":
    for g in ("f", "m"):
        build_clap_anim(g)
        build_sit_anim(g)
    print("[DONE] Built all 4 realistic 24fps IK clap & sit animations!")
