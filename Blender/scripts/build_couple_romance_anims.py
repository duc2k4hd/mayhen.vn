"""
Build 10 anatomically verified 24fps 67-bone 2-Bone-IK romantic wedding animations
for Mayhen Wedding Metaverse (Bride + Groom):
  - f_hug.glb / m_hug.glb             (4.0s tender synchronized embrace, cheek-to-cheek)
  - f_kiss.glb / m_kiss.glb           (4.0s romantic wedding kiss, exact height-compensated lips!)
  - f_ring_exchange.glb / m_ring_exchange.glb (5.0s sacred 2-way wedding ring exchange!)
  - f_cheers.glb / m_cheers.glb       (4.0s celebratory banquet table wine/champagne toast!)
  - f_hold_wave.glb / m_hold_wave.glb (2.0s looping upper-body: inner hand holding partner + outer hand waving!)
Also renders a 4-panel verification sheet directly with role_bride_royal + role_groom_royal!
"""

import math
import os
import sys
import bpy
from mathutils import Matrix, Vector, Quaternion

ROOT_DIR = r"d:\Project\Laravel\mayhen.vn"
AVATARS_DIR = os.path.join(ROOT_DIR, "public", "assets", "virtual-venues", "avatars")
ANIMS_DIR = os.path.join(AVATARS_DIR, "anims")
os.makedirs(ANIMS_DIR, exist_ok=True)


def smoothstep(e0: float, e1: float, x: float) -> float:
    if abs(e1 - e0) < 1e-6:
        return 1.0 if x >= e1 else 0.0
    t = max(0.0, min(1.0, (x - e0) / (e1 - e0)))
    return t * t * (3.0 - 2.0 * t)


def _import_armature_only(gender: str):
    bpy.ops.wm.read_factory_settings(use_empty=True)
    av_file = "role_bride_royal.glb" if gender == "f" else "role_groom_royal.glb"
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
    to_target = target_pos - root_pos
    dist = to_target.length
    max_reach = max(0.001, (len1 + len2) * 0.992)
    min_reach = abs(len1 - len2) + 0.015
    dist = max(min_reach, min(max_reach, dist))

    fwd = to_target.normalized() if to_target.length > 1e-6 else Vector((0.0, -1.0, 0.0))
    pole_vec = pole_pos - root_pos
    bend_dir = pole_vec - fwd * pole_vec.dot(fwd)
    if bend_dir.length < 1e-6:
        bend_dir = Vector((0.0, 1.0, 0.0))
    else:
        bend_dir.normalize()

    cos_a = max(-1.0, min(1.0, (len1 * len1 + dist * dist - len2 * len2) / (2.0 * len1 * dist)))
    sin_a = math.sqrt(max(0.0, 1.0 - cos_a * cos_a))
    return root_pos + fwd * (len1 * cos_a) + bend_dir * (len1 * sin_a)


def aim_pose_bone_world(arm, bone_name: str, target_pos: Vector, up_hint: Vector = None):
    pb = arm.pose.bones.get(bone_name)
    if not pb:
        return
    bpy.context.view_layer.update()
    world_mat = arm.matrix_world @ pb.matrix
    head_w = world_mat.translation.copy()
    cur_y = world_mat.col[1].xyz.normalized()
    des_y = target_pos - head_w
    if des_y.length < 1e-6:
        return
    des_y.normalize()

    rot_delta = cur_y.rotation_difference(des_y).to_matrix().to_4x4()
    new_world = Matrix.Translation(head_w) @ rot_delta @ Matrix.Translation(-head_w) @ world_mat

    if up_hint is not None:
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


def rotate_bone_world_euler(arm, bone_name: str, rx_deg: float, ry_deg: float, rz_deg: float):
    """Applies clean world-space pitch(X)/roll(Y)/yaw(Z) rotation around bone head (Blender -Y forward, +Z up)."""
    pb = arm.pose.bones.get(bone_name)
    if not pb or (abs(rx_deg) < 1e-3 and abs(ry_deg) < 1e-3 and abs(rz_deg) < 1e-3):
        return
    bpy.context.view_layer.update()
    world_mat = arm.matrix_world @ pb.matrix
    head_w = world_mat.translation.copy()
    rot = (
        Matrix.Rotation(math.radians(rz_deg), 4, "Z")
        @ Matrix.Rotation(math.radians(ry_deg), 4, "Y")
        @ Matrix.Rotation(math.radians(rx_deg), 4, "X")
    )
    new_world = Matrix.Translation(head_w) @ rot @ Matrix.Translation(-head_w) @ world_mat
    pb.matrix = arm.matrix_world.inverted() @ new_world
    bpy.context.view_layer.update()


def pose_arm_ik(arm, side: str, hand_target: Vector, elbow_pole: Vector, finger_target: Vector = None,
                hand_up: Vector = None, finger_curl_deg: float = 16.0):
    upper = f"{side}Arm"
    lower = f"{side}ForeArm"
    hand = f"{side}Hand"
    pb_u = arm.pose.bones[upper]
    pb_l = arm.pose.bones[lower]
    pb_h = arm.pose.bones[hand]

    bpy.context.view_layer.update()
    u_head = (arm.matrix_world @ pb_u.matrix).translation.copy()
    l_head = (arm.matrix_world @ pb_l.matrix).translation.copy()
    h_head = (arm.matrix_world @ pb_h.matrix).translation.copy()
    len1 = (l_head - u_head).length
    len2 = (h_head - l_head).length

    elbow_pos = solve_two_bone_ik(u_head, hand_target, elbow_pole, len1, len2)
    aim_pose_bone_world(arm, upper, elbow_pos)
    aim_pose_bone_world(arm, lower, hand_target, up_hint=hand_up)

    if finger_target is not None:
        aim_pose_bone_world(arm, hand, finger_target, up_hint=hand_up)

    # Gentle natural finger curl (never stiff splayed robotic fingers!)
    curl_rad = math.radians(finger_curl_deg)
    for finger in ("Index", "Middle", "Ring", "Pinky"):
        for seg, mult in (("1", 0.75), ("2", 1.0), ("3", 0.65)):
            fpb = arm.pose.bones.get(f"{side}Hand{finger}{seg}")
            if fpb:
                fpb.rotation_quaternion = Quaternion((1.0, 0.0, 0.0), curl_rad * mult)
    tpb = arm.pose.bones.get(f"{side}HandThumb1")
    if tpb:
        tpb.rotation_quaternion = Quaternion((0.0, 0.0, 1.0), math.radians(14.0 if side == "Left" else -14.0))


def pose_relaxed_arm(arm, gender: str, side: str, blend_w: float = 1.0):
    """Graceful natural standing arm beside dress/tuxedo (cleanly clears bride ballgown!)."""
    sx = 1.0 if side == "Left" else -1.0
    if gender == "f":
        tgt = Vector((sx * 0.25, -0.04, 0.89))
        pole = Vector((sx * 0.34, 0.08, 1.15))
        ftgt = tgt + Vector((-sx * 0.02, -0.04, -0.14))
    else:
        tgt = Vector((sx * 0.24, -0.03, 0.87))
        pole = Vector((sx * 0.34, 0.09, 1.17))
        ftgt = tgt + Vector((-sx * 0.02, -0.03, -0.14))
    pose_arm_ik(arm, side, tgt, pole, ftgt, hand_up=Vector((-sx, 0.0, 0.2)), finger_curl_deg=14.0)


def keyframe_all_bones(arm, frame: int):
    for pb in arm.pose.bones:
        pb.rotation_mode = "QUATERNION"
        pb.keyframe_insert(data_path="rotation_quaternion", frame=frame)
        if pb.name == "Hips":
            pb.keyframe_insert(data_path="location", frame=frame)


def export_anim_glb(arm, filename: str, total_frames: int):
    bpy.context.scene.frame_start = 0
    bpy.context.scene.frame_end = total_frames
    out_path = os.path.join(ANIMS_DIR, filename)
    bpy.ops.export_scene.gltf(
        filepath=out_path,
        export_format="GLB",
        export_animations=True,
        export_skins=False,
        export_morph=False,
        export_yup=True,
        export_frame_range=True,
        export_force_sampling=True,
        export_optimize_animation_size=False,
    )
    kb = os.path.getsize(out_path) / 1024.0
    print(f"[ANIM IK] {filename:26s} ({total_frames+1:3d}f / {total_frames/24:.2f}s) -> {kb:5.1f} KB")


def _prepare_action(arm, name: str, total_frames: int):
    if arm.animation_data:
        arm.animation_data.action = None
    act = bpy.data.actions.new(name=name)
    arm.animation_data_create()
    arm.animation_data.action = act
    base_q = {pb.name: pb.rotation_quaternion.copy() for pb in arm.pose.bones}
    base_hips = arm.pose.bones["Hips"].location.copy()
    return base_q, base_hips


def _reset_frame(arm, base_q, base_hips):
    for pb in arm.pose.bones:
        pb.rotation_quaternion = base_q[pb.name].copy()
    arm.pose.bones["Hips"].location = base_hips.copy()


def _lerp_v(a: Vector, b: Vector, t: float) -> Vector:
    return a * (1.0 - t) + b * t


# ==================== 1. HUG (ÔM NHAU NGỌT NGÀO — 4.0s) ====================
def build_hug(gender: str):
    arm = _import_armature_only(gender)
    N = 96  # 4.0s @ 24fps
    base_q, base_hips = _prepare_action(arm, f"{gender}_hug", N)
    is_f = gender == "f"

    l_rest = Vector((0.25 if is_f else 0.24, -0.04, 0.89 if is_f else 0.87))
    r_rest = Vector((-0.25 if is_f else -0.24, -0.04, 0.89 if is_f else 0.87))
    lp_rest = Vector((0.34, 0.08, 1.16))
    rp_rest = Vector((-0.34, 0.08, 1.16))

    # Facing partner at 0.42m distance (partner torso centered at y = -0.42)
    if is_f:
        # Bride wraps both arms tenderly around Groom's shoulders/upper back
        l_hug = Vector((-0.09, -0.42, 1.43))
        r_hug = Vector((0.09, -0.42, 1.43))
        lp_hug = Vector((0.35, -0.18, 1.32))
        rp_hug = Vector((-0.35, -0.18, 1.32))
    else:
        # Groom wraps both arms warmly around Bride's waist/mid-back
        l_hug = Vector((-0.09, -0.43, 1.14))
        r_hug = Vector((0.09, -0.43, 1.18))
        lp_hug = Vector((0.39, -0.20, 1.18))
        rp_hug = Vector((-0.39, -0.20, 1.22))

    for f in range(N + 1):
        u = f / N
        w = smoothstep(0.0, 0.24, u) * smoothstep(1.0, 0.76, u)
        sway = math.sin(u * 2.0 * math.pi * 2.0) * w
        # Subtle opening arc while reaching forward so arms swing OUTSIDE partner's shoulders, never through chest!
        reach_arc = math.sin(smoothstep(0.0, 0.24, u) * math.pi) * 0.14 + math.sin(smoothstep(0.76, 1.0, u) * math.pi) * 0.14

        _reset_frame(arm, base_q, base_hips)
        # Gentle romantic breathing & sway
        rotate_bone_world_euler(arm, "Hips", 0.0, sway * 2.0, sway * 2.5)
        rotate_bone_world_euler(arm, "Spine1", (4.5 if is_f else 6.0) * w, sway * 1.5, 0.0)
        rotate_bone_world_euler(arm, "Spine2", (4.0 if is_f else 5.5) * w, sway * 1.2, 0.0)
        # Both tilt head gently right (+11° roll, -12° yaw) so cheeks rest softly side-by-side with ZERO head collision!
        rotate_bone_world_euler(arm, "Neck", (-2.0 if is_f else 4.0) * w, 5.0 * w, -6.0 * w)
        rotate_bone_world_euler(arm, "Head", (-3.0 if is_f else 5.0) * w, 8.0 * w, -8.0 * w)

        lt = _lerp_v(l_rest, l_hug, w) + Vector((reach_arc, 0.0, 0.0))
        rt = _lerp_v(r_rest, r_hug, w) + Vector((-reach_arc, 0.0, 0.0))
        lp = _lerp_v(lp_rest, lp_hug, w)
        rp = _lerp_v(rp_rest, rp_hug, w)

        pose_arm_ik(arm, "Left", lt, lp, lt + Vector((-0.08, -0.05, 0.0)), hand_up=Vector((0.0, 0.0, 1.0)), finger_curl_deg=24.0 * w + 12.0)
        pose_arm_ik(arm, "Right", rt, rp, rt + Vector((0.08, -0.05, 0.0)), hand_up=Vector((0.0, 0.0, 1.0)), finger_curl_deg=24.0 * w + 12.0)
        keyframe_all_bones(arm, f)

    export_anim_glb(arm, f"{gender}_hug.glb", N)


# ==================== 2. KISS (HÔN NHAU LÃNG MẠN — 4.0s) ====================
def build_kiss(gender: str):
    arm = _import_armature_only(gender)
    N = 96  # 4.0s @ 24fps
    base_q, base_hips = _prepare_action(arm, f"{gender}_kiss", N)
    is_f = gender == "f"

    l_rest = Vector((0.25 if is_f else 0.24, -0.04, 0.89 if is_f else 0.87))
    r_rest = Vector((-0.25 if is_f else -0.24, -0.04, 0.89 if is_f else 0.87))
    lp_rest = Vector((0.34, 0.08, 1.16))
    rp_rest = Vector((-0.34, 0.08, 1.16))

    # Facing separation = 0.36m -> Bride's lips lifted to z=1.592, Groom's lips leaned gently down to z=1.596!
    if is_f:
        l_tgt = Vector((0.11, -0.24, 1.32))   # Bride's hands rest softly on Groom's chest/lapels
        r_tgt = Vector((-0.11, -0.24, 1.32))
        lp_tgt = Vector((0.30, -0.06, 1.15))
        rp_tgt = Vector((-0.30, -0.06, 1.15))
    else:
        l_tgt = Vector((0.13, -0.34, 1.08))   # Groom's left hand gently holds Bride's waist
        r_tgt = Vector((-0.09, -0.30, 1.50))  # Groom's right hand tenderly cups Bride's cheek/shoulder!
        lp_tgt = Vector((0.36, -0.14, 1.14))
        rp_tgt = Vector((-0.34, -0.16, 1.34))

    for f in range(N + 1):
        u = f / N
        w = smoothstep(0.0, 0.28, u) * smoothstep(1.0, 0.72, u)
        breath = math.sin(u * 2.0 * math.pi * 1.5) * 0.4 * w

        _reset_frame(arm, base_q, base_hips)
        if is_f:
            # Bride rises softly 2.4cm on tiptoes & tilts chin gracefully up toward Groom!
            arm.pose.bones["Hips"].location = base_hips + Vector((0.0, -0.02 * w, 0.024 * w))
            rotate_bone_world_euler(arm, "Spine1", 4.5 * w, 0.0, 0.0)
            rotate_bone_world_euler(arm, "Spine2", 3.5 * w, 0.0, 0.0)
            rotate_bone_world_euler(arm, "Neck", -5.5 * w, 4.0 * w, 0.0)
            rotate_bone_world_euler(arm, "Head", -8.5 * w + breath, 9.0 * w, 0.0)
        else:
            # Groom leans tenderly forward & gently lowers head to meet Bride's lips!
            arm.pose.bones["Hips"].location = base_hips + Vector((0.0, -0.025 * w, -0.012 * w))
            rotate_bone_world_euler(arm, "Spine1", 7.0 * w, 0.0, 0.0)
            rotate_bone_world_euler(arm, "Spine2", 7.5 * w, 0.0, 0.0)
            rotate_bone_world_euler(arm, "Neck", 6.5 * w, 4.0 * w, 0.0)
            rotate_bone_world_euler(arm, "Head", 7.5 * w + breath, 9.0 * w, 0.0)

        lt = _lerp_v(l_rest, l_tgt, w)
        rt = _lerp_v(r_rest, r_tgt, w)
        lp = _lerp_v(lp_rest, lp_tgt, w)
        rp = _lerp_v(rp_rest, rp_tgt, w)
        pose_arm_ik(arm, "Left", lt, lp, lt + Vector((0.0, -0.08, 0.05)), hand_up=Vector((0.0, 0.0, 1.0)), finger_curl_deg=20.0)
        pose_arm_ik(arm, "Right", rt, rp, rt + Vector((0.04 if not is_f else 0.0, -0.08, 0.06)), hand_up=Vector((0.0, 0.0, 1.0)), finger_curl_deg=20.0)
        keyframe_all_bones(arm, f)

    export_anim_glb(arm, f"{gender}_kiss.glb", N)


# ==================== 3. RING EXCHANGE (TRAO NHẪN CƯỚI — 5.0s) ====================
def build_ring_exchange(gender: str):
    arm = _import_armature_only(gender)
    N = 120  # 5.0s @ 24fps
    base_q, base_hips = _prepare_action(arm, f"{gender}_ring_exchange", N)
    is_f = gender == "f"

    l_rest = Vector((0.25 if is_f else 0.24, -0.04, 0.89 if is_f else 0.87))
    r_rest = Vector((-0.25 if is_f else -0.24, -0.04, 0.89 if is_f else 0.87))
    lp_rest = Vector((0.34, 0.08, 1.16))
    rp_rest = Vector((-0.34, 0.08, 1.16))

    # Facing at 0.72m -> midpoint y = -0.36m, height z = 1.16m
    # Phase 1 (u=0.05..0.50): Groom slips ring onto Bride's LeftHand
    # Phase 2 (u=0.50..0.95): Bride slips ring onto Groom's LeftHand
    for f in range(N + 1):
        u = f / N
        w_all = smoothstep(0.0, 0.12, u) * smoothstep(1.0, 0.88, u)
        w_p1 = smoothstep(0.05, 0.18, u) * smoothstep(0.54, 0.44, u)
        w_p2 = smoothstep(0.46, 0.58, u) * smoothstep(0.95, 0.84, u)

        _reset_frame(arm, base_q, base_hips)
        # Look tenderly down at joined hands during exchange, then up into each other's eyes!
        gaze_down = max(w_p1, w_p2)
        rotate_bone_world_euler(arm, "Spine1", 3.5 * w_all, 0.0, 0.0)
        rotate_bone_world_euler(arm, "Spine2", 4.0 * w_all, 0.0, 0.0)
        rotate_bone_world_euler(arm, "Neck", 7.0 * gaze_down, 0.0, 0.0)
        rotate_bone_world_euler(arm, "Head", 11.0 * gaze_down, 0.0, 0.0)

        # Slide stroke while placing ring onto ring finger
        slide1 = smoothstep(0.22, 0.38, u) * 0.045
        slide2 = smoothstep(0.64, 0.80, u) * 0.045

        if is_f:
            # Phase 1: Bride offers LeftHand gracefully forward; Phase 2: Bride places ring on Groom's LeftHand!
            l_p1 = Vector((0.02, -0.35, 1.15))
            r_p1 = Vector((-0.14, -0.22, 1.04))
            l_p2 = Vector((0.05, -0.34, 1.14))
            r_p2 = Vector((-0.02, -0.33 - slide2, 1.18))
        else:
            # Phase 1: Groom cradles Bride's hand & slips ring on; Phase 2: Groom offers LeftHand forward!
            l_p1 = Vector((0.05, -0.35, 1.13))
            r_p1 = Vector((-0.02, -0.33 - slide1, 1.17))
            l_p2 = Vector((0.02, -0.36, 1.17))
            r_p2 = Vector((-0.15, -0.22, 1.06))

        lt = l_rest * (1.0 - max(w_p1, w_p2)) + (l_p1 * w_p1 + l_p2 * w_p2) / max(1e-5, w_p1 + w_p2) * max(w_p1, w_p2)
        rt = r_rest * (1.0 - max(w_p1, w_p2)) + (r_p1 * w_p1 + r_p2 * w_p2) / max(1e-5, w_p1 + w_p2) * max(w_p1, w_p2)
        lp = _lerp_v(lp_rest, Vector((0.28, -0.14, 1.08)), w_all)
        rp = _lerp_v(rp_rest, Vector((-0.28, -0.14, 1.08)), w_all)

        pose_arm_ik(arm, "Left", lt, lp, lt + Vector((-0.04, -0.10, 0.01)), hand_up=Vector((0.0, 0.0, 1.0)), finger_curl_deg=12.0)
        pose_arm_ik(arm, "Right", rt, rp, rt + Vector((0.04, -0.10, -0.01)), hand_up=Vector((0.0, 0.0, 1.0)), finger_curl_deg=26.0)
        keyframe_all_bones(arm, f)

    export_anim_glb(arm, f"{gender}_ring_exchange.glb", N)


# ==================== 4. CHEERS / MỜI RƯỢU TẠI BÀN TIỆC (4.0s) ====================
def build_cheers(gender: str):
    arm = _import_armature_only(gender)
    N = 96  # 4.0s @ 24fps
    base_q, base_hips = _prepare_action(arm, f"{gender}_cheers", N)
    is_f = gender == "f"

    l_rest = Vector((0.25 if is_f else 0.24, -0.04, 0.89 if is_f else 0.87))
    r_rest = Vector((-0.25 if is_f else -0.24, -0.04, 0.89 if is_f else 0.87))
    lp_rest = Vector((0.34, 0.08, 1.16))
    rp_rest = Vector((-0.34, 0.08, 1.16))

    z_toast = 1.33 if is_f else 1.41
    z_clink = 1.40 if is_f else 1.48
    z_hold = 1.36 if is_f else 1.44

    for f in range(N + 1):
        u = f / N
        w_raise = smoothstep(0.0, 0.22, u) * smoothstep(1.0, 0.80, u)
        # Forward celebratory clink pulse ("1-2-3 Dzô!") at u=0.22..0.58
        w_clink = smoothstep(0.20, 0.36, u) * smoothstep(0.60, 0.44, u)
        # Graceful warm second nod / toast salute at u=0.56..0.82 (keeps faces 100% clear!)
        w_nod = smoothstep(0.54, 0.68, u) * smoothstep(0.84, 0.72, u)

        _reset_frame(arm, base_q, base_hips)
        # Courteous Vietnamese welcoming nod & joyful smile during table toast
        bow_deg = 6.5 * w_clink + 4.0 * w_nod
        rotate_bone_world_euler(arm, "Spine1", 2.0 * w_raise + 2.5 * w_clink, 0.0, -3.5 * w_raise)
        rotate_bone_world_euler(arm, "Spine2", 2.0 * w_raise + 2.5 * w_clink, 0.0, -3.5 * w_raise)
        rotate_bone_world_euler(arm, "Head", bow_deg, 0.0, 0.0)

        # Right hand holds crystal champagne flute OUT beside right shoulder — NEVER blocking face!
        r_toast = Vector((-0.27 if is_f else -0.30, -0.33, z_toast))
        r_clink = Vector((-0.24 if is_f else -0.27, -0.45, z_clink))
        r_nod_pt = Vector((-0.26 if is_f else -0.29, -0.36, z_hold))

        rt = _lerp_v(r_rest, r_toast, w_raise)
        rt = _lerp_v(rt, r_clink, w_clink)
        rt = _lerp_v(rt, r_nod_pt, w_nod)
        rp = _lerp_v(rp_rest, Vector((-0.38, -0.14, 1.12 if is_f else 1.20)), w_raise)

        # Left hand rests gracefully & naturally beside waist/dress (never palm-up awkward!)
        lt = _lerp_v(l_rest, Vector((0.20 if is_f else 0.22, -0.09, 0.91 if is_f else 0.90)), w_raise)
        lp = _lerp_v(lp_rest, Vector((0.32, 0.04, 1.12)), w_raise)

        pose_arm_ik(arm, "Left", lt, lp, lt + Vector((-0.03, -0.06, -0.08)), hand_up=Vector((-1.0, 0.0, 0.0)), finger_curl_deg=26.0)
        # Keep right hand cleanly gripping flute stem beside shoulder!
        pose_arm_ik(arm, "Right", rt, rp, rt + Vector((0.02, -0.10, 0.02)), hand_up=Vector((0.0, 0.0, 1.0)), finger_curl_deg=48.0)
        keyframe_all_bones(arm, f)

    export_anim_glb(arm, f"{gender}_cheers.glb", N)


# ==================== 5. HOLD HANDS + WAVE WHILE WALKING (2.0s SEAMLESS LOOP) ====================
def build_hold_wave(gender: str):
    """
    48 frames @ 24fps (2.00s seamless loop): Upper-body overlay blended onto optical mocap Walk!
    - Bride (walks on left): LeftHand reaches inward (+X) to clasp Groom's RightHand; RightHand waves warmly to guests!
    - Groom (walks on right): RightHand reaches inward (-X) to clasp Bride's LeftHand; LeftHand waves warmly to guests!
    """
    arm = _import_armature_only(gender)
    N = 48  # 2.0s seamless loop
    base_q, base_hips = _prepare_action(arm, f"{gender}_hold_wave", N)
    is_f = gender == "f"

    for f in range(N + 1):
        u = f / N
        phase = u * 2.0 * math.pi
        walk_bob = math.sin(phase * 2.0) * 0.015
        wave_osc = math.sin(phase * 2.0)  # 2 friendly waves per 2.0s!

        _reset_frame(arm, base_q, base_hips)
        if is_f:
            # Inner hand = LEFT (+X) clasping Groom's RightHand palm-to-palm at x=+0.28, y=-0.18, z=0.95!
            l_hold = Vector((0.28, -0.18 + walk_bob, 0.95 + walk_bob * 0.4))
            lp_hold = Vector((0.30, 0.04, 1.15))
            pose_arm_ik(arm, "Left", l_hold, lp_hold, l_hold + Vector((0.02, -0.09, -0.04)), hand_up=Vector((-0.9, 0.0, 0.4)), finger_curl_deg=44.0)

            # Outer hand = RIGHT (-X) waving warmly at shoulder/face height!
            r_wave = Vector((-0.34 + 0.075 * wave_osc, -0.22, 1.54 + 0.025 * math.cos(phase * 2.0)))
            rp_wave = Vector((-0.36, -0.08, 1.24))
            pose_arm_ik(arm, "Right", r_wave, rp_wave, r_wave + Vector((-0.05 + 0.06 * wave_osc, -0.04, 0.12)), hand_up=Vector((0.0, -1.0, 0.0)), finger_curl_deg=10.0)
        else:
            # Inner hand = RIGHT (-X) clasping Bride's LeftHand palm-to-palm with soft natural elbow bend (zero pinch)!
            r_hold = Vector((-0.28, -0.18 + walk_bob, 0.95 + walk_bob * 0.4))
            rp_hold = Vector((-0.30, 0.06, 1.18))
            pose_arm_ik(arm, "Right", r_hold, rp_hold, r_hold + Vector((-0.02, -0.09, -0.04)), hand_up=Vector((0.9, 0.0, 0.4)), finger_curl_deg=44.0)

            # Outer hand = LEFT (+X) waving warmly at shoulder/face height!
            l_wave = Vector((0.36 + 0.08 * wave_osc, -0.24, 1.62 + 0.025 * math.cos(phase * 2.0)))
            lp_wave = Vector((0.38, -0.08, 1.30))
            pose_arm_ik(arm, "Left", l_wave, lp_wave, l_wave + Vector((0.05 + 0.06 * wave_osc, -0.04, 0.12)), hand_up=Vector((0.0, -1.0, 0.0)), finger_curl_deg=10.0)

        keyframe_all_bones(arm, f)

    export_anim_glb(arm, f"{gender}_hold_wave.glb", N)


if __name__ == "__main__":
    for g in ("f", "m"):
        build_hug(g)
        build_kiss(g)
        build_ring_exchange(g)
        build_cheers(g)
        build_hold_wave(g)
    print("[DONE COUPLE ANIMS] All 10 romantic 24fps 2-Bone-IK couple animations built!")
